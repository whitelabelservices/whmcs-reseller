<?php

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

use WHMCS\Database\Capsule;

require_once __DIR__ . '/TokenManager.php';
require_once __DIR__ . '/WlsClusterConsole.php';
require_once __DIR__ . '/WlsAuditLog.php';

/**
 * White-Label Proxmox VE Snapshot Management Engine.
 * - Multi-location cluster & live-node discovery via WlsClusterConsole
 * - Live Proxmox RBAC permission detection (VM.Audit, VM.Snapshot, VM.Snapshot.Rollback)
 * - Strict server-side snapshot quota enforcement (WLS min 1 + WHMCS/Portal snapshot_limit)
 * - Atomic per-service lock preventing concurrent double-create quota bypass
 * - Opaque task_id proxy hiding Proxmox node/user UPID strings from end-user browsers
 */
class WlsVmSnapshots {
    const SESSION_TTL = 900; // 15 minutes
    const HARD_MAX_QUOTA = 100;

    public static function sanitizeSnapshotName($raw) {
        $name = trim((string) $raw);
        if ($name === '' || strcasecmp($name, 'current') === 0) {
            return '';
        }
        // Proxmox requires: starts with letter, 2-40 chars, alphanumeric / _ / -
        if (!preg_match('/^[a-zA-Z][a-zA-Z0-9_-]{1,39}$/', $name)) {
            return '';
        }
        return $name;
    }

    public static function sanitizeExistingSnapshotName($raw) {
        $name = trim((string) $raw);
        if ($name === '' || strcasecmp($name, 'current') === 0) {
            return '';
        }
        if (!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9._-]{0,39}$/', $name)) {
            return '';
        }
        return $name;
    }

    public static function sanitizeDescription($raw) {
        $desc = trim((string) $raw);
        $desc = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $desc);
        if (strlen($desc) > 200) {
            $desc = substr($desc, 0, 200);
        }
        return $desc;
    }

    private static function getPveSession(array $params, $forceRefresh = false) {
        $serviceId = (int) ($params['serviceid'] ?? 0);
        if ($serviceId <= 0) {
            return ['error' => 'Invalid service ID'];
        }
        $sessKey = 'wls_pve_metrics_sess_' . $serviceId;
        if (!$forceRefresh && session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION[$sessKey]) && is_array($_SESSION[$sessKey])) {
            $s = $_SESSION[$sessKey];
            $age = time() - (int) ($s['cached_at'] ?? 0);
            if ($age >= 0 && $age <= self::SESSION_TTL && !empty($s['pve_host']) && !empty($s['node']) && !empty($s['vmid']) && !empty($s['pve_ticket'])) {
                return $s;
            }
            unset($_SESSION[$sessKey]);
        }

        $sess = WlsClusterConsole::prepareConsoleSession($params);
        if (!is_array($sess) || !empty($sess['error'])) {
            return ['error' => is_array($sess) && !empty($sess['error']) ? (string) $sess['error'] : 'Hypervisor session unavailable'];
        }

        $stored = [
            'cached_at' => time(),
            'cluster_id' => (string) ($sess['cluster_id'] ?? ''),
            'cluster_name' => (string) ($sess['cluster_name'] ?? ''),
            'pve_host' => (string) ($sess['pve_host'] ?? ''),
            'pve_port' => (int) ($sess['pve_port'] ?? 443),
            'pinned_ip' => (string) ($sess['pinned_ip'] ?? ''),
            'node' => (string) ($sess['node'] ?? ''),
            'vmid' => (int) ($sess['vmid'] ?? 0),
            'vm_type' => ($sess['vm_type'] ?? 'qemu') === 'lxc' ? 'lxc' : 'qemu',
            'pve_ticket' => (string) ($sess['pve_ticket'] ?? ''),
            'pve_csrf' => (string) ($sess['pve_csrf'] ?? ''),
        ];
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION[$sessKey] = $stored;
        }
        return $stored;
    }

    private static function clearPveSession($serviceId) {
        if (session_status() === PHP_SESSION_ACTIVE) {
            unset($_SESSION['wls_pve_metrics_sess_' . (int) $serviceId]);
        }
    }

    private static function pveCallWithRetry(array $params, $method, $relativePath, array $extraOpts = [], $forceFreshSession = false) {
        $serviceId = (int) ($params['serviceid'] ?? 0);
        $sess = self::getPveSession($params, $forceFreshSession);
        if (!empty($sess['error'])) {
            return ['ok' => false, 'http_code' => 0, 'error' => $sess['error'], 'session' => null];
        }

        $vmBase = '/api2/json/nodes/' . rawurlencode($sess['node']) . '/' . $sess['vm_type'] . '/' . (int) $sess['vmid'];
        $fullPath = (strpos($relativePath, '/api2/') === 0) ? $relativePath : ($vmBase . $relativePath);

        $opts = array_merge([
            'cookie' => $sess['pve_ticket'],
            'csrf' => $sess['pve_csrf'],
            'timeout' => 15,
            'connect_timeout' => 5,
        ], $extraOpts);

        $resp = WhiteLabelServices_pveApiRequest($sess['pve_host'], $sess['pve_port'], $method, $fullPath, $opts);
        $httpCode = (int) ($resp['http_code'] ?? 0);
        $rawBody = (string) ($resp['raw'] ?? '');
        $isNodeReloc = ($httpCode === 500 && (
            strtoupper((string) $method) === 'GET'
            || stripos($rawBody, 'does not exist') !== false
            || stripos($rawBody, 'no such') !== false
        ));

        // Retry once with fresh cluster/node discovery on auth expiry (401) or node migration; never retry non-idempotent POST on 596 timeout
        $isIdempotent = in_array(strtoupper((string) $method), ['GET', 'HEAD', 'OPTIONS'], true);
        $shouldRetry = ($httpCode === 401) || $isNodeReloc || ($isIdempotent && in_array($httpCode, [404, 596], true));
        if (!$resp['ok'] && !$forceFreshSession && $shouldRetry) {
            self::clearPveSession($serviceId);
            $sess = self::getPveSession($params, true);
            if (!empty($sess['error'])) {
                return ['ok' => false, 'http_code' => $httpCode, 'error' => $sess['error'], 'session' => null];
            }
            $vmBase = '/api2/json/nodes/' . rawurlencode($sess['node']) . '/' . $sess['vm_type'] . '/' . (int) $sess['vmid'];
            $fullPath = (strpos($relativePath, '/api2/') === 0) ? $relativePath : ($vmBase . $relativePath);
            $opts['cookie'] = $sess['pve_ticket'];
            $opts['csrf'] = $sess['pve_csrf'];
            $resp = WhiteLabelServices_pveApiRequest($sess['pve_host'], $sess['pve_port'], $method, $fullPath, $opts);
        }

        return [
            'ok' => !empty($resp['ok']),
            'http_code' => (int) ($resp['http_code'] ?? 0),
            'body' => $resp['body'] ?? null,
            'raw' => $resp['raw'] ?? '',
            'curl_error' => $resp['curl_error'] ?? '',
            'session' => $sess,
        ];
    }

    /**
     * Check live Proxmox VE RBAC permissions on /vms/{vmid}.
     * Always fails closed when privileges are not present.
     */
    public static function fetchPermissions(array $params, array $sess) {
        $vmid = (int) ($sess['vmid'] ?? 0);
        $perms = [
            'can_list' => false,
            'can_create' => false,
            'can_rollback' => false,
            'can_delete' => false,
            'checked' => false,
        ];
        if ($vmid <= 0) {
            return $perms;
        }
        $resp = WhiteLabelServices_pveApiRequest(
            $sess['pve_host'],
            $sess['pve_port'],
            'GET',
            '/api2/json/access/permissions?path=' . rawurlencode('/vms/' . $vmid),
            [
                'cookie' => $sess['pve_ticket'],
                'csrf' => $sess['pve_csrf'],
                'timeout' => 8,
                'connect_timeout' => 4,
            ]
        );
        if (!empty($resp['ok']) && is_array($resp['body']['data'] ?? null)) {
            $vmKey = '/vms/' . $vmid;
            $map = isset($resp['body']['data'][$vmKey]) && is_array($resp['body']['data'][$vmKey])
                ? $resp['body']['data'][$vmKey]
                : [];
            $perms['checked'] = true;
            $perms['can_list'] = !empty($map['VM.Audit']);
            $perms['can_create'] = !empty($map['VM.Snapshot']);
            $perms['can_delete'] = !empty($map['VM.Snapshot']);
            $perms['can_rollback'] = !empty($map['VM.Snapshot.Rollback']);
        }
        return $perms;
    }

    /**
     * Resolve per-product included free snapshot count from cached wls_form_config
     * (snapshot_limit form with dontchargedefault=1 & initialval >= 1). Defaults to 1.
     */
    private static function resolveProductIncludedSnapshots($productId) {
        $included = 1;
        $productId = (int) $productId;
        if ($productId <= 0) {
            return $included;
        }
        try {
            $col = function_exists('WhiteLabelServices_FormConfigStorageColumnName')
                ? WhiteLabelServices_FormConfigStorageColumnName()
                : 'wls_form_config';
            if ($col && Capsule::schema()->hasColumn('tblproducts', $col)) {
                $raw = Capsule::table('tblproducts')->where('id', $productId)->value($col);
                if (is_string($raw) && $raw !== '') {
                    $forms = json_decode($raw, true);
                    if (is_array($forms)) {
                        foreach ($forms as $f) {
                            if (!is_array($f)) continue;
                            $var = strtolower((string) ($f['metadata']['variable'] ?? $f['variable'] ?? ''));
                            $title = strtolower((string) ($f['title'] ?? ''));
                            if ($var === 'snapshot_limit' || strpos($title, 'snapshot') !== false) {
                                $cfg = isset($f['config']) && is_array($f['config']) ? $f['config'] : [];
                                if (!empty($cfg['dontchargedefault']) && isset($cfg['initialval']) && (int) $cfg['initialval'] >= 1) {
                                    return (int) $cfg['initialval'];
                                }
                                if (isset($cfg['minvalue']) && (int) $cfg['minvalue'] >= 1) {
                                    return (int) $cfg['minvalue'];
                                }
                            }
                        }
                    }
                }
            }
        } catch (Throwable $e) {
        }
        return $included;
    }

    /**
     * Resolve authoritative snapshot quota for a WHMCS service:
     * - Reads per-product free included snapshot allowance from wls_form_config (min 1)
     * - Adds any paid "Additional Snapshots" configurable option on the service's CURRENT package
     * - Cross-checks live WLS Portal /api/service/{id} forms[variable=snapshot_limit]
     */
    public static function resolveSnapshotQuota(array $params, $forcePortalFetch = false) {
        $serviceId = (int) ($params['serviceid'] ?? 0);
        $baseQuota = 1;
        $whmcsExtra = 0;
        $whmcsExplicitTotal = 0;
        $hasWhmcsOption = false;
        $portalLimit = 0;

        if ($serviceId > 0) {
            try {
                $hosting = Capsule::table('tblhosting')->where('id', $serviceId)->first(['id', 'packageid']);
                $currentPid = $hosting ? (int) $hosting->packageid : (int) ($params['pid'] ?? $params['packageid'] ?? 0);

                if ($currentPid > 0) {
                    $baseQuota = max(1, self::resolveProductIncludedSnapshots($currentPid));
                    $linkedGids = Capsule::table('tblproductconfiglinks')
                        ->where('pid', $currentPid)
                        ->pluck('gid');
                    $gidArr = is_array($linkedGids)
                        ? $linkedGids
                        : (is_object($linkedGids) && method_exists($linkedGids, 'all') ? $linkedGids->all() : []);

                    if (!empty($gidArr)) {
                        $rawRows = Capsule::table('tblhostingconfigoptions as hco')
                            ->join('tblproductconfigoptions as pco', 'pco.id', '=', 'hco.configid')
                            ->leftJoin('tblproductconfigoptionssub as sub', 'sub.id', '=', 'hco.optionid')
                            ->where('hco.relid', $serviceId)
                            ->whereIn('pco.gid', $gidArr)
                            ->select('pco.optionname', 'pco.optiontype', 'pco.qtyminimum', 'hco.qty', 'sub.optionname as subname')
                            ->get();
                        $rows = is_array($rawRows)
                            ? $rawRows
                            : (is_object($rawRows) && method_exists($rawRows, 'all') ? $rawRows->all() : []);

                        foreach ($rows as $row) {
                            $optName = strtolower(trim((string) ($row->optionname ?? '')));
                            if (strpos($optName, 'snapshot') === false) {
                                continue;
                            }
                            $hasWhmcsOption = true;
                            if (preg_match('/\(\s*(\d+)\s+(?:included|dahil)\b/i', (string) ($row->optionname ?? ''), $incM)) {
                                $baseQuota = max($baseQuota, (int) $incM[1]);
                            }
                            $optType = (int) ($row->optiontype ?? 0);
                            $isAdditional = (strpos($optName, 'additional') !== false || strpos($optName, 'ek ') !== false || strpos($optName, 'extra') !== false);

                            if ($optType === 4) {
                                // Quantity slider
                                $q = max(0, (int) ($row->qty ?? 0));
                                if ($isAdditional) {
                                    $whmcsExtra += $q;
                                } else {
                                    $whmcsExplicitTotal = max($whmcsExplicitTotal, $q);
                                }
                            } elseif ($optType === 1 || $optType === 2) {
                                // Dropdown / Radio (e.g., "3 Snapshots" or "1 Snapshot (Included)")
                                $sub = (string) ($row->subname ?? '');
                                if (preg_match('/(\d+)/', $sub, $m)) {
                                    $num = (int) $m[1];
                                    if ($isAdditional) {
                                        $whmcsExtra += $num;
                                    } else {
                                        $whmcsExplicitTotal = max($whmcsExplicitTotal, $num);
                                    }
                                }
                            } elseif ($optType === 3) {
                                // Yes/No checkbox
                                if ((int) ($row->qty ?? 0) > 0) {
                                    $whmcsExtra += 1;
                                }
                            }
                        }
                    }
                }
            } catch (Throwable $e) {
            }
        }

        // Cross-check WLS Portal service forms (variable === 'snapshot_limit') with 5-min session cache
        $portalCacheKey = 'wls_snap_portal_limit_' . $serviceId;
        $hasCachedPortal = false;
        if (!$forcePortalFetch && session_status() === PHP_SESSION_ACTIVE && isset($_SESSION[$portalCacheKey]) && is_array($_SESSION[$portalCacheKey])) {
            $age = time() - (int) ($_SESSION[$portalCacheKey]['at'] ?? 0);
            if ($age >= 0 && $age <= 300) {
                $portalLimit = (int) ($_SESSION[$portalCacheKey]['limit'] ?? 0);
                $hasCachedPortal = true;
            }
        }

        if (!$hasCachedPortal && $serviceId > 0) {
            $fetchedOk = false;
            try {
                $vps = WLSTokenManager::getVPSDetails($serviceId);
                $wlsServiceId = $vps && !empty($vps->wls_service_id) ? (int) $vps->wls_service_id : 0;
                if ($wlsServiceId > 0) {
                    $sp = function_exists('WhiteLabelServices_ensureConsoleParams')
                        ? WhiteLabelServices_ensureConsoleParams($params)
                        : $params;
                    $token = WLSTokenManager::getToken($sp);
                    if ($token && function_exists('WhiteLabelServices_getApiBaseUrl') && function_exists('WhiteLabelServices_APIRequest')) {
                        $apiBase = rtrim(WhiteLabelServices_getApiBaseUrl($sp), '/');
                        $svcRes = WhiteLabelServices_APIRequest($apiBase . '/api/service/' . $wlsServiceId, $token, 'GET', null, false, 'snapshot_quota');
                        if (is_array($svcRes) && isset($svcRes['service'])) {
                            $fetchedOk = true;
                        }
                        $forms = (is_array($svcRes) && isset($svcRes['service']['forms']) && is_array($svcRes['service']['forms']))
                            ? $svcRes['service']['forms']
                            : [];
                        foreach ($forms as $f) {
                            if (!is_array($f)) continue;
                            $var = strtolower(trim((string) ($f['variable'] ?? '')));
                            $fname = strtolower(trim((string) ($f['name'] ?? '')));
                            if ($var === 'snapshot_limit' || strpos($var, 'snapshot') !== false || $fname === 'snapshots') {
                                $q = isset($f['qty']) && is_numeric($f['qty']) ? (int) $f['qty'] : 0;
                                if ($q <= 0 && !empty($f['items']) && is_array($f['items'])) {
                                    foreach ($f['items'] as $it) {
                                        if (is_array($it) && isset($it['qty']) && is_numeric($it['qty']) && (int) $it['qty'] > 0) {
                                            $q = (int) $it['qty'];
                                            break;
                                        }
                                        if (is_array($it) && isset($it['data']) && is_numeric($it['data']) && (int) $it['data'] > 0) {
                                            $q = (int) $it['data'];
                                            break;
                                        }
                                    }
                                }
                                if ($q > 0) {
                                    $portalLimit = $q;
                                    break;
                                }
                            }
                        }
                    }
                }
            } catch (Throwable $e) {
            }

            if ($fetchedOk && session_status() === PHP_SESSION_ACTIVE) {
                $_SESSION[$portalCacheKey] = ['at' => time(), 'limit' => $portalLimit];
            }
        }

        // Compute authoritative effective limit:
        // Base is always >= 1. WHMCS total = max(explicitTotal, 1 + whmcsExtra).
        $whmcsLimit = max($baseQuota + $whmcsExtra, $whmcsExplicitTotal);
        if ($portalLimit > 0 && $whmcsExtra === 0 && $whmcsExplicitTotal === 0) {
            $effective = max($baseQuota, $portalLimit);
            $source = 'portal';
        } elseif ($portalLimit > 0 && $whmcsLimit > $portalLimit) {
            // Customer upgraded in WHMCS; honor WHMCS paid order if higher, or keep in sync
            $effective = $whmcsLimit;
            $source = 'whmcs_order';
        } else {
            $effective = max($baseQuota, $whmcsLimit, $portalLimit);
            $source = $hasWhmcsOption ? 'whmcs_and_portal' : 'default_min';
        }

        $effective = max(1, min(self::HARD_MAX_QUOTA, (int) $effective));

        return [
            'limit' => $effective,
            'base' => $baseQuota,
            'whmcs_extra' => $whmcsExtra,
            'portal_limit' => $portalLimit,
            'source' => $source,
        ];
    }

    private static function parseSnapshotList(array $rawList) {
        $snapshots = [];
        $currentParent = '';
        foreach ($rawList as $item) {
            if (!is_array($item)) continue;
            $name = trim((string) ($item['name'] ?? ''));
            if ($name === '') continue;
            if ($name === 'current') {
                $currentParent = trim((string) ($item['parent'] ?? ''));
                continue;
            }
            $snapshots[] = [
                'name' => $name,
                'description' => (string) ($item['description'] ?? ''),
                'snaptime' => isset($item['snaptime']) && is_numeric($item['snaptime']) ? (int) $item['snaptime'] : 0,
                'snaptime_iso' => (isset($item['snaptime']) && is_numeric($item['snaptime']) && (int) $item['snaptime'] > 0)
                    ? date('Y-m-d H:i:s', (int) $item['snaptime'])
                    : '',
                'vmstate' => !empty($item['vmstate']),
                'parent' => trim((string) ($item['parent'] ?? '')),
                'is_current_parent' => false,
            ];
        }

        foreach ($snapshots as &$sn) {
            if ($currentParent !== '' && $sn['name'] === $currentParent) {
                $sn['is_current_parent'] = true;
            }
        }
        unset($sn);

        // Newest first
        usort($snapshots, function ($a, $b) {
            return $b['snaptime'] <=> $a['snaptime'];
        });

        return $snapshots;
    }

    private static function registerOpaqueTask($serviceId, array $sess, $upid, $actionLabel) {
        $taskId = bin2hex(random_bytes(12));
        if (session_status() === PHP_SESSION_ACTIVE) {
            if (!isset($_SESSION['wls_snap_tasks']) || !is_array($_SESSION['wls_snap_tasks'])) {
                $_SESSION['wls_snap_tasks'] = [];
            }
            // Keep max 20 recent task entries in session
            if (count($_SESSION['wls_snap_tasks']) > 20) {
                $_SESSION['wls_snap_tasks'] = array_slice($_SESSION['wls_snap_tasks'], -15, null, true);
            }
            $_SESSION['wls_snap_tasks'][$taskId] = [
                'service_id' => (int) $serviceId,
                'pve_host' => (string) $sess['pve_host'],
                'pve_port' => (int) $sess['pve_port'],
                'node' => (string) $sess['node'],
                'pve_ticket' => (string) $sess['pve_ticket'],
                'pve_csrf' => (string) $sess['pve_csrf'],
                'upid' => (string) $upid,
                'action' => (string) $actionLabel,
                'created_at' => time(),
            ];
        }
        return $taskId;
    }

    /**
     * List snapshots + live PVE RBAC capabilities + quota breakdown.
     */
    public static function listSnapshots(array $params, $includeAdminMeta = false, $forceRefresh = false) {
        $serviceId = (int) ($params['serviceid'] ?? 0);
        if ($serviceId <= 0) {
            return ['ok' => false, 'error' => 'Invalid service ID'];
        }

        $res = self::pveCallWithRetry($params, 'GET', '/snapshot', [], $forceRefresh);
        if (!$res['ok'] || empty($res['session'])) {
            return [
                'ok' => false,
                'error' => $includeAdminMeta
                    ? ('Could not load snapshots from hypervisor (HTTP ' . (int) ($res['http_code'] ?? 0) . (!empty($res['error']) ? ' - ' . $res['error'] : '') . ')')
                    : 'Snapshot service is temporarily unavailable.',
            ];
        }

        $sess = $res['session'];
        $perms = self::fetchPermissions($params, $sess);
        $rawList = is_array($res['body']['data'] ?? null) ? $res['body']['data'] : [];
        $snapshots = self::parseSnapshotList($rawList);
        $quota = self::resolveSnapshotQuota($params, $forceRefresh);

        $used = count($snapshots);
        $limit = (int) $quota['limit'];
        $remaining = max(0, $limit - $used);

        // Also check if VM currently has an active Proxmox lock
        $vmLock = '';
        $cur = WhiteLabelServices_pveApiRequest($sess['pve_host'], $sess['pve_port'], 'GET', '/api2/json/nodes/' . rawurlencode($sess['node']) . '/' . $sess['vm_type'] . '/' . (int) $sess['vmid'] . '/status/current', [
            'cookie' => $sess['pve_ticket'],
            'csrf' => $sess['pve_csrf'],
            'timeout' => 8,
            'connect_timeout' => 4,
        ]);
        if (!empty($cur['ok'])) {
            if (!empty($cur['body']['data']['lock'])) {
                $vmLock = (string) $cur['body']['data']['lock'];
            }
        } else {
            // Fail closed when current VM status/lock cannot be verified
            $vmLock = 'status_unavailable';
        }

        $out = [
            'ok' => true,
            'vm_type' => $sess['vm_type'],
            'supports_vmstate' => ($sess['vm_type'] === 'qemu'),
            'vm_locked' => ($vmLock !== ''),
            'vm_lock_reason' => $vmLock,
            'permissions' => [
                'checked' => !empty($perms['checked']),
                'can_list' => $perms['can_list'],
                'can_create' => $perms['can_create'],
                'can_rollback' => $perms['can_rollback'],
                'can_delete' => $perms['can_delete'],
                'write_supported' => ($perms['can_create'] || $perms['can_rollback'] || $perms['can_delete']),
            ],
            'quota' => [
                'used' => $used,
                'limit' => $limit,
                'remaining' => $remaining,
                'can_create_more' => ($perms['can_create'] && $remaining > 0 && $vmLock === ''),
            ],
            'snapshots' => $snapshots,
        ];

        if ($includeAdminMeta) {
            $out['quota']['base'] = $quota['base'];
            $out['quota']['whmcs_extra'] = $quota['whmcs_extra'];
            $out['quota']['portal_limit'] = $quota['portal_limit'];
            $out['quota']['source'] = $quota['source'];
            $out['admin_meta'] = [
                'cluster_id' => (string) ($sess['cluster_id'] ?? ''),
                'node' => (string) ($sess['node'] ?? ''),
                'vm_type' => (string) ($sess['vm_type'] ?? 'qemu'),
                'vmid' => (int) ($sess['vmid'] ?? 0),
            ];
        }

        return $out;
    }

    /**
     * Create a new VM snapshot with strict server-side quota + atomic lock + permission verification.
     */
    public static function createSnapshot(array $params, $snapNameRaw, $descriptionRaw = '', $includeRam = false, $isAdmin = false) {
        $serviceId = (int) ($params['serviceid'] ?? 0);
        if ($serviceId <= 0) {
            return ['ok' => false, 'error' => 'Invalid service ID'];
        }

        $snapName = self::sanitizeSnapshotName($snapNameRaw);
        if ($snapName === '') {
            return [
                'ok' => false,
                'code' => 'invalid_name',
                'error' => 'Snapshot name must start with a letter and contain 2–40 alphanumeric, dash, or underscore characters.',
            ];
        }
        $description = self::sanitizeDescription($descriptionRaw);

        // Acquire per-service atomic lock to prevent parallel double-click quota bypass
        $lockName = 'wls_snap_create_' . $serviceId;
        $lockToken = WLSTokenManager::acquireCronLock($lockName, 30);
        if (!$lockToken) {
            return [
                'ok' => false,
                'code' => 'busy',
                'error' => 'Another snapshot operation is already in progress for this server. Please wait a few seconds.',
            ];
        }

        try {
            // 1. Fetch fresh live snapshot list, permissions & fresh quota (sanitized for non-admin!)
            $state = self::listSnapshots($params, $isAdmin, true);
            if (empty($state['ok'])) {
                return ['ok' => false, 'error' => (string) ($state['error'] ?? 'Could not reach hypervisor')];
            }

            if (empty($state['permissions']['checked'])) {
                return [
                    'ok' => false,
                    'code' => 'transient_error',
                    'error' => 'Could not verify snapshot permissions right now. Please retry shortly.',
                ];
            }
            if (empty($state['permissions']['can_create'])) {
                return [
                    'ok' => false,
                    'code' => 'permission_denied',
                    'error' => $isAdmin
                        ? 'Proxmox role for this VM does not have VM.Snapshot permission yet.'
                        : 'Snapshot creation is not enabled on this server cluster yet.',
                ];
            }

            if (!empty($state['vm_locked'])) {
                return [
                    'ok' => false,
                    'code' => 'vm_locked',
                    'error' => 'Server is currently busy with another operation (' . $state['vm_lock_reason'] . '). Please try again shortly.',
                ];
            }

            // 2. Strict server-side quota verification
            $used = (int) ($state['quota']['used'] ?? 0);
            $limit = (int) ($state['quota']['limit'] ?? 1);
            if ($used >= $limit) {
                return [
                    'ok' => false,
                    'code' => 'quota_exceeded',
                    'error' => sprintf('Snapshot quota reached (%d / %d). Delete an existing snapshot or upgrade your snapshot limit.', $used, $limit),
                ];
            }

            // 3. Reject duplicate name
            foreach (($state['snapshots'] ?? []) as $sn) {
                if (strcasecmp((string) ($sn['name'] ?? ''), $snapName) === 0) {
                    return [
                        'ok' => false,
                        'code' => 'duplicate_name',
                        'error' => 'A snapshot with this name already exists. Please choose a different name.',
                    ];
                }
            }

            // 4. Issue Proxmox POST /snapshot
            $postFields = [
                'snapname' => $snapName,
            ];
            if ($description !== '') {
                $postFields['description'] = $description;
            }
            if (!empty($state['supports_vmstate'])) {
                $postFields['vmstate'] = $includeRam ? 1 : 0;
            }

            $res = self::pveCallWithRetry($params, 'POST', '/snapshot', [
                'body' => http_build_query($postFields),
                'content_type' => 'application/x-www-form-urlencoded',
                'timeout' => 25,
            ]);

            if (!$res['ok']) {
                $httpCode = (int) ($res['http_code'] ?? 0);
                if ($httpCode === 403) {
                    return [
                        'ok' => false,
                        'code' => 'permission_denied',
                        'error' => 'Snapshot permission denied by hypervisor.',
                    ];
                }
                WlsAuditLog::record($serviceId, 'snapshot_create', 'error', 'Failed creating "' . $snapName . '" (HTTP ' . $httpCode . ')');
                return [
                    'ok' => false,
                    'error' => $isAdmin
                        ? ('Proxmox snapshot create failed (HTTP ' . $httpCode . ')')
                        : 'Failed to create snapshot. Please try again in a moment.',
                ];
            }

            $upid = is_string($res['body']['data'] ?? null) ? trim((string) $res['body']['data']) : '';
            $taskId = ($upid !== '' && !empty($res['session']))
                ? self::registerOpaqueTask($serviceId, $res['session'], $upid, 'create')
                : '';

            WlsAuditLog::record($serviceId, 'snapshot_create', 'ok', 'Created snapshot "' . $snapName . '"' . ($includeRam && !empty($state['supports_vmstate']) ? ' (+RAM)' : ''));

            return [
                'ok' => true,
                'snapname' => $snapName,
                'task_id' => $taskId,
                'message' => 'Snapshot "' . $snapName . '" creation started.',
            ];
        } finally {
            WLSTokenManager::releaseCronLock($lockName, $lockToken);
        }
    }

    /**
     * Rollback / restore VM to an existing snapshot.
     */
    public static function rollbackSnapshot(array $params, $snapNameRaw, $isAdmin = false) {
        $serviceId = (int) ($params['serviceid'] ?? 0);
        if ($serviceId <= 0) {
            return ['ok' => false, 'error' => 'Invalid service ID'];
        }
        $snapName = self::sanitizeExistingSnapshotName($snapNameRaw);
        if ($snapName === '') {
            return ['ok' => false, 'code' => 'invalid_name', 'error' => 'Invalid snapshot name'];
        }

        $lockName = 'wls_snap_create_' . $serviceId;
        $lockToken = WLSTokenManager::acquireCronLock($lockName, 30);
        if (!$lockToken) {
            return ['ok' => false, 'code' => 'busy', 'error' => 'Another snapshot operation is already in progress.'];
        }

        try {
            $state = self::listSnapshots($params, $isAdmin, false);
            if (empty($state['ok'])) {
                return ['ok' => false, 'error' => (string) ($state['error'] ?? 'Hypervisor unavailable')];
            }
            if (empty($state['permissions']['checked'])) {
                return [
                    'ok' => false,
                    'code' => 'transient_error',
                    'error' => $isAdmin
                        ? 'Could not verify Proxmox permissions right now (transient hypervisor error). Please retry.'
                        : 'Unable to verify server permissions right now. Please try again in a moment.',
                ];
            }
            if (empty($state['permissions']['can_rollback'])) {
                return [
                    'ok' => false,
                    'code' => 'permission_denied',
                    'error' => $isAdmin
                        ? 'Proxmox role does not have VM.Snapshot.Rollback permission.'
                        : 'Snapshot restore is not enabled on this server cluster yet.',
                ];
            }
            if (!empty($state['vm_locked'])) {
                return ['ok' => false, 'code' => 'vm_locked', 'error' => 'Server is currently busy (' . $state['vm_lock_reason'] . ').'];
            }

            $exists = false;
            foreach (($state['snapshots'] ?? []) as $sn) {
                if ((string) ($sn['name'] ?? '') === $snapName) {
                    $exists = true;
                    break;
                }
            }
            if (!$exists) {
                return ['ok' => false, 'code' => 'not_found', 'error' => 'Snapshot not found on this server.'];
            }

            $res = self::pveCallWithRetry($params, 'POST', '/snapshot/' . rawurlencode($snapName) . '/rollback', [
                'body' => '',
                'content_type' => 'application/x-www-form-urlencoded',
                'timeout' => 25,
            ]);

            if (!$res['ok']) {
                $httpCode = (int) ($res['http_code'] ?? 0);
                WlsAuditLog::record($serviceId, 'snapshot_rollback', 'error', 'Failed rollback to "' . $snapName . '" (HTTP ' . $httpCode . ')');
                return [
                    'ok' => false,
                    'code' => $httpCode === 403 ? 'permission_denied' : 'failed',
                    'error' => $isAdmin ? ('Proxmox rollback failed (HTTP ' . $httpCode . ')') : 'Snapshot restore failed. Please try again.',
                ];
            }

            $upid = is_string($res['body']['data'] ?? null) ? trim((string) $res['body']['data']) : '';
            $taskId = ($upid !== '' && !empty($res['session']))
                ? self::registerOpaqueTask($serviceId, $res['session'], $upid, 'rollback')
                : '';

            WlsAuditLog::record($serviceId, 'snapshot_rollback', 'ok', 'Restored VM to snapshot "' . $snapName . '"');

            return [
                'ok' => true,
                'snapname' => $snapName,
                'task_id' => $taskId,
                'message' => 'Restoring server to snapshot "' . $snapName . '".',
            ];
        } finally {
            WLSTokenManager::releaseCronLock($lockName, $lockToken);
        }
    }

    /**
     * Delete an existing snapshot from the VM.
     */
    public static function deleteSnapshot(array $params, $snapNameRaw, $isAdmin = false) {
        $serviceId = (int) ($params['serviceid'] ?? 0);
        if ($serviceId <= 0) {
            return ['ok' => false, 'error' => 'Invalid service ID'];
        }
        $snapName = self::sanitizeExistingSnapshotName($snapNameRaw);
        if ($snapName === '') {
            return ['ok' => false, 'code' => 'invalid_name', 'error' => 'Invalid snapshot name'];
        }

        $lockName = 'wls_snap_create_' . $serviceId;
        $lockToken = WLSTokenManager::acquireCronLock($lockName, 30);
        if (!$lockToken) {
            return ['ok' => false, 'code' => 'busy', 'error' => 'Another snapshot operation is already in progress.'];
        }

        try {
            $state = self::listSnapshots($params, $isAdmin, false);
            if (empty($state['ok'])) {
                return ['ok' => false, 'error' => (string) ($state['error'] ?? 'Hypervisor unavailable')];
            }
            if (empty($state['permissions']['checked'])) {
                return [
                    'ok' => false,
                    'code' => 'transient_error',
                    'error' => $isAdmin
                        ? 'Could not verify Proxmox permissions right now (transient hypervisor error). Please retry.'
                        : 'Unable to verify server permissions right now. Please try again in a moment.',
                ];
            }
            if (empty($state['permissions']['can_delete'])) {
                return [
                    'ok' => false,
                    'code' => 'permission_denied',
                    'error' => $isAdmin
                        ? 'Proxmox role does not have VM.Snapshot permission.'
                        : 'Snapshot deletion is not enabled on this server cluster yet.',
                ];
            }
            if (!empty($state['vm_locked'])) {
                return ['ok' => false, 'code' => 'vm_locked', 'error' => 'Server is currently busy (' . $state['vm_lock_reason'] . ').'];
            }

            $exists = false;
            foreach (($state['snapshots'] ?? []) as $sn) {
                if ((string) ($sn['name'] ?? '') === $snapName) {
                    $exists = true;
                    break;
                }
            }
            if (!$exists) {
                return ['ok' => false, 'code' => 'not_found', 'error' => 'Snapshot not found on this server.'];
            }

            $res = self::pveCallWithRetry($params, 'DELETE', '/snapshot/' . rawurlencode($snapName), [
                'timeout' => 25,
            ]);

            if (!$res['ok']) {
                $httpCode = (int) ($res['http_code'] ?? 0);
                WlsAuditLog::record($serviceId, 'snapshot_delete', 'error', 'Failed deleting "' . $snapName . '" (HTTP ' . $httpCode . ')');
                return [
                    'ok' => false,
                    'code' => $httpCode === 403 ? 'permission_denied' : 'failed',
                    'error' => $isAdmin ? ('Proxmox snapshot delete failed (HTTP ' . $httpCode . ')') : 'Failed to delete snapshot. Please try again.',
                ];
            }

            $upid = is_string($res['body']['data'] ?? null) ? trim((string) $res['body']['data']) : '';
            $taskId = ($upid !== '' && !empty($res['session']))
                ? self::registerOpaqueTask($serviceId, $res['session'], $upid, 'delete')
                : '';

            WlsAuditLog::record($serviceId, 'snapshot_delete', 'ok', 'Deleted snapshot "' . $snapName . '"');

            return [
                'ok' => true,
                'snapname' => $snapName,
                'task_id' => $taskId,
                'message' => 'Deleting snapshot "' . $snapName . '".',
            ];
        } finally {
            WLSTokenManager::releaseCronLock($lockName, $lockToken);
        }
    }

    /**
     * Poll an opaque snapshot task ID without ever leaking Proxmox node or UPID strings.
     */
    public static function getTaskStatus($serviceId, $taskIdRaw) {
        $taskId = preg_replace('/[^a-f0-9]/i', '', (string) $taskIdRaw);
        if ($taskId === '' || session_status() !== PHP_SESSION_ACTIVE || empty($_SESSION['wls_snap_tasks'][$taskId])) {
            return [
                'ok' => true,
                'done' => true,
                'succeeded' => false,
                'status' => 'expired',
                'error_summary' => 'Task tracking expired; refresh the snapshot list to verify completion.',
            ];
        }
        $meta = $_SESSION['wls_snap_tasks'][$taskId];
        if ((int) ($meta['service_id'] ?? 0) !== (int) $serviceId) {
            return ['ok' => false, 'error' => 'Task does not belong to this service'];
        }

        $path = '/api2/json/nodes/' . rawurlencode($meta['node']) . '/tasks/' . rawurlencode($meta['upid']) . '/status';
        $resp = WhiteLabelServices_pveApiRequest($meta['pve_host'], (int) $meta['pve_port'], 'GET', $path, [
            'cookie' => $meta['pve_ticket'],
            'csrf' => $meta['pve_csrf'],
            'timeout' => 8,
            'connect_timeout' => 4,
        ]);

        // Refresh PVE ticket transparently on 401 expiry during long snapshot ops
        if (empty($resp['ok']) && (int) ($resp['http_code'] ?? 0) === 401 && function_exists('WhiteLabelServices_BuildModuleParamsFromHostingId')) {
            self::clearPveSession((int) $serviceId);
            $freshParams = WhiteLabelServices_BuildModuleParamsFromHostingId((int) $serviceId);
            if (is_array($freshParams)) {
                $fresh = self::getPveSession($freshParams, true);
                if (empty($fresh['error']) && !empty($fresh['pve_ticket'])) {
                    $_SESSION['wls_snap_tasks'][$taskId]['pve_ticket'] = (string) $fresh['pve_ticket'];
                    $_SESSION['wls_snap_tasks'][$taskId]['pve_csrf'] = (string) ($fresh['pve_csrf'] ?? '');
                    if (!empty($fresh['pinned_ip'])) {
                        $_SESSION['wls_snap_tasks'][$taskId]['pinned_ip'] = (string) $fresh['pinned_ip'];
                    }
                    $resp = WhiteLabelServices_pveApiRequest($meta['pve_host'], (int) $meta['pve_port'], 'GET', $path, [
                        'cookie' => (string) $fresh['pve_ticket'],
                        'csrf' => (string) ($fresh['pve_csrf'] ?? ''),
                        'resolve_ip' => (string) ($fresh['pinned_ip'] ?? ($meta['pinned_ip'] ?? '')),
                        'timeout' => 8,
                        'connect_timeout' => 4,
                    ]);
                }
            }
        }

        if (empty($resp['ok']) || !is_array($resp['body']['data'] ?? null)) {
            $fails = (int) ($_SESSION['wls_snap_tasks'][$taskId]['poll_fails'] ?? 0) + 1;
            $_SESSION['wls_snap_tasks'][$taskId]['poll_fails'] = $fails;
            if ($fails >= 5) {
                unset($_SESSION['wls_snap_tasks'][$taskId]);
                return [
                    'ok' => true,
                    'done' => true,
                    'succeeded' => false,
                    'status' => 'expired',
                    'error_summary' => 'Task status polling timed out; refresh to verify snapshot state.',
                ];
            }
            return ['ok' => true, 'done' => false, 'succeeded' => false, 'status' => 'running'];
        }
        $_SESSION['wls_snap_tasks'][$taskId]['poll_fails'] = 0;

        $d = $resp['body']['data'];
        $status = strtolower((string) ($d['status'] ?? 'running'));
        $exitStatus = trim((string) ($d['exitstatus'] ?? ''));
        $done = ($status === 'stopped');
        $succeeded = $done && ($exitStatus === 'OK');

        if ($done) {
            unset($_SESSION['wls_snap_tasks'][$taskId]);
        }

        return [
            'ok' => true,
            'done' => $done,
            'succeeded' => $succeeded,
            'status' => $status,
            'action' => (string) ($meta['action'] ?? ''),
            'error_summary' => ($done && !$succeeded) ? 'Snapshot task ended with an error.' : '',
        ];
    }
}
