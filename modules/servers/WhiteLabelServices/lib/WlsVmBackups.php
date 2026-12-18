<?php

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

use WHMCS\Database\Capsule;

require_once __DIR__ . '/TokenManager.php';
require_once __DIR__ . '/WlsClusterConsole.php';
require_once __DIR__ . '/WlsAuditLog.php';

/**
 * White-Label Proxmox VE Backup Management Engine.
 * - Multi-location cluster & live-node discovery via WlsClusterConsole
 * - Live Proxmox RBAC detection (VM.Audit, VM.Backup, VM.Allocate + Datastore.Audit/AllocateSpace)
 * - Automatic active backup storage discovery (PBS / NFS / CIFS / Dir) with strict vmid isolation
 * - Strict server-side backup quota enforcement (per-product included + WHMCS Backups + Portal backuplimit)
 * - Atomic per-service lock preventing concurrent double-create quota bypass
 * - Opaque backup_id & task_id proxies hiding Proxmox storage names, node names, and UPIDs from end-users
 */
class WlsVmBackups {
    const SESSION_TTL = 900; // 15 minutes
    const HARD_MAX_QUOTA = 100;

    public static function sanitizeNote($raw) {
        $note = trim((string) $raw);
        $note = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $note);
        // Strip braces { } to prevent Proxmox notes-template token injection
        $note = preg_replace('/[{}]/', '', $note);
        if (strlen($note) > 160) {
            $note = substr($note, 0, 160);
        }
        return trim($note);
    }

    public static function sanitizeMode($raw) {
        $m = strtolower(trim((string) $raw));
        return in_array($m, ['snapshot', 'suspend', 'stop'], true) ? $m : 'snapshot';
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

    private static function pveCallWithRetry(array $params, $method, $fullPath, array $extraOpts = [], $forceFreshSession = false) {
        $serviceId = (int) ($params['serviceid'] ?? 0);
        $sess = self::getPveSession($params, $forceFreshSession);
        if (!empty($sess['error'])) {
            return ['ok' => false, 'http_code' => 0, 'error' => $sess['error'], 'session' => null];
        }

        $resolvedPath = str_replace(
            ['{node}', '{vm_type}', '{vmid}'],
            [rawurlencode($sess['node']), $sess['vm_type'], (int) $sess['vmid']],
            $fullPath
        );

        $opts = array_merge([
            'cookie' => $sess['pve_ticket'],
            'csrf' => $sess['pve_csrf'],
            'timeout' => 20,
            'connect_timeout' => 5,
        ], $extraOpts);

        $resp = WhiteLabelServices_pveApiRequest($sess['pve_host'], $sess['pve_port'], $method, $resolvedPath, $opts);
        $httpCode = (int) ($resp['http_code'] ?? 0);
        $rawBody = (string) ($resp['raw'] ?? '');
        $isNodeReloc = ($httpCode === 500 && (
            strtoupper((string) $method) === 'GET'
            || stripos($rawBody, 'does not exist') !== false
            || stripos($rawBody, 'no such') !== false
        ));

        $isIdempotent = in_array(strtoupper((string) $method), ['GET', 'HEAD', 'OPTIONS'], true);
        $shouldRetry = ($httpCode === 401) || $isNodeReloc || ($isIdempotent && in_array($httpCode, [404, 596], true));

        if (!$resp['ok'] && !$forceFreshSession && $shouldRetry) {
            self::clearPveSession($serviceId);
            $sess = self::getPveSession($params, true);
            if (!empty($sess['error'])) {
                return ['ok' => false, 'http_code' => $httpCode, 'error' => $sess['error'], 'session' => null];
            }
            $resolvedPath = str_replace(
                ['{node}', '{vm_type}', '{vmid}'],
                [rawurlencode($sess['node']), $sess['vm_type'], (int) $sess['vmid']],
                $fullPath
            );
            $opts['cookie'] = $sess['pve_ticket'];
            $opts['csrf'] = $sess['pve_csrf'];
            $resp = WhiteLabelServices_pveApiRequest($sess['pve_host'], $sess['pve_port'], $method, $resolvedPath, $opts);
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
     * Live Proxmox VE RBAC & backup storage discovery.
     * Fails closed whenever VM.Backup or Datastore.Audit / Datastore.AllocateSpace is absent.
     */
    public static function discoverPermissionsAndStorages(array $sess) {
        $vmid = (int) ($sess['vmid'] ?? 0);
        $node = (string) ($sess['node'] ?? '');
        $opts = [
            'cookie' => $sess['pve_ticket'],
            'csrf' => $sess['pve_csrf'],
            'timeout' => 10,
            'connect_timeout' => 4,
        ];

        $result = [
            'permissions' => [
                'checked' => false,
                'has_vm_audit' => false,
                'has_vm_backup' => false,
                'has_vm_allocate' => false,
                'has_storage_audit' => false,
                'has_storage_allocate' => false,
                'can_list' => false,
                'can_create' => false,
                'can_restore' => false,
                'can_delete' => false,
                'storage_ready' => false,
            ],
            'storages' => [],
            'writable_storage' => null,
        ];

        if ($vmid <= 0 || $node === '') {
            return $result;
        }

        // 1. Fetch full ACL map for this PVE user (covers /vms/{vmid} AND /storage/{name})
        $aclResp = WhiteLabelServices_pveApiRequest($sess['pve_host'], $sess['pve_port'], 'GET', '/api2/json/access/permissions', $opts);
        $aclData = (!empty($aclResp['ok']) && is_array($aclResp['body']['data'] ?? null)) ? $aclResp['body']['data'] : [];

        $vmPath = '/vms/' . $vmid;
        $vmMap = isset($aclData[$vmPath]) && is_array($aclData[$vmPath]) ? $aclData[$vmPath] : [];
        if (empty($vmMap)) {
            $vmPermResp = WhiteLabelServices_pveApiRequest($sess['pve_host'], $sess['pve_port'], 'GET', '/api2/json/access/permissions?path=' . rawurlencode($vmPath), $opts);
            if (!empty($vmPermResp['ok']) && is_array($vmPermResp['body']['data'][$vmPath] ?? null)) {
                $vmMap = $vmPermResp['body']['data'][$vmPath];
            }
        }

        $rootMap = isset($aclData['/']) && is_array($aclData['/']) ? $aclData['/'] : [];
        $allStoragesMap = isset($aclData['/storage']) && is_array($aclData['/storage']) ? $aclData['/storage'] : [];

        $hasVmAudit = !empty($vmMap['VM.Audit']) || !empty($rootMap['VM.Audit']);
        $hasVmBackup = !empty($vmMap['VM.Backup']) || !empty($rootMap['VM.Backup']);
        $hasVmAllocate = !empty($vmMap['VM.Allocate']) || !empty($rootMap['VM.Allocate']);

        $result['permissions']['checked'] = !empty($aclResp['ok']);
        $result['permissions']['has_vm_audit'] = $hasVmAudit;
        $result['permissions']['has_vm_backup'] = $hasVmBackup;
        $result['permissions']['has_vm_allocate'] = $hasVmAllocate;

        // 2. Discover active backup-capable storages on this node + ALWAYS probe default storage 'backup'
        $stResp = WhiteLabelServices_pveApiRequest(
            $sess['pve_host'],
            $sess['pve_port'],
            'GET',
            '/api2/json/nodes/' . rawurlencode($node) . '/storage?content=backup',
            $opts
        );
        $stRaw = (!empty($stResp['ok']) && is_array($stResp['body']['data'] ?? null)) ? $stResp['body']['data'] : [];

        // Ensure 'backup' storage (standard across all clusters) is always explicitly checked even when
        // /nodes/{node}/storage?content=backup returns empty or omits pool-inherited storages
        $seenBackupStorage = false;
        foreach ($stRaw as $st) {
            if (is_array($st) && strtolower((string) ($st['storage'] ?? '')) === 'backup') {
                $seenBackupStorage = true;
                break;
            }
        }
        if (!$seenBackupStorage) {
            $bkpAclResp = WhiteLabelServices_pveApiRequest(
                $sess['pve_host'],
                $sess['pve_port'],
                'GET',
                '/api2/json/access/permissions?path=' . rawurlencode('/storage/backup'),
                $opts
            );
            $bkpPathMap = (!empty($bkpAclResp['ok']) && is_array($bkpAclResp['body']['data']['/storage/backup'] ?? null))
                ? $bkpAclResp['body']['data']['/storage/backup']
                : [];
            if (!empty($bkpPathMap)) {
                $aclData['/storage/backup'] = $bkpPathMap;
            }

            $bkpStatusResp = WhiteLabelServices_pveApiRequest(
                $sess['pve_host'],
                $sess['pve_port'],
                'GET',
                '/api2/json/nodes/' . rawurlencode($node) . '/storage/backup/status',
                $opts
            );
            $bkpStatusData = (!empty($bkpStatusResp['ok']) && is_array($bkpStatusResp['body']['data'] ?? null))
                ? $bkpStatusResp['body']['data']
                : null;

            // Only include 'backup' storage when Proxmox actually confirms it exists and is active/enabled on this node
            $bkpIsActive = is_array($bkpStatusData)
                && (!isset($bkpStatusData['active']) || !empty($bkpStatusData['active']))
                && (!isset($bkpStatusData['enabled']) || !empty($bkpStatusData['enabled']));

            if ($bkpIsActive) {
                $stRaw[] = [
                    'storage' => 'backup',
                    'type' => (string) ($bkpStatusData['type'] ?? ''),
                    'active' => (int) ($bkpStatusData['active'] ?? 1),
                    'enabled' => (int) ($bkpStatusData['enabled'] ?? 1),
                    'avail' => isset($bkpStatusData['avail']) ? (int) $bkpStatusData['avail'] : 0,
                    'total' => isset($bkpStatusData['total']) ? (int) $bkpStatusData['total'] : 0,
                ];
            }
        }

        $bestWritable = null;
        $bestAvail = -1;
        $hasAnyDeleteAcl = false;

        foreach ($stRaw as $st) {
            if (!is_array($st) || empty($st['storage'])) {
                continue;
            }
            $sName = (string) $st['storage'];
            $isActive = !isset($st['active']) || !empty($st['active']);
            $isEnabled = !isset($st['enabled']) || !empty($st['enabled']);
            if (!$isActive || !$isEnabled) {
                continue;
            }
            $sPath = '/storage/' . $sName;
            $sMap = isset($aclData[$sPath]) && is_array($aclData[$sPath]) ? $aclData[$sPath] : [];
            if (empty($sMap)) {
                $perStAcl = WhiteLabelServices_pveApiRequest(
                    $sess['pve_host'],
                    $sess['pve_port'],
                    'GET',
                    '/api2/json/access/permissions?path=' . rawurlencode($sPath),
                    $opts
                );
                if (!empty($perStAcl['ok']) && is_array($perStAcl['body']['data'][$sPath] ?? null)) {
                    $sMap = $perStAcl['body']['data'][$sPath];
                }
            }
            $canAudit = !empty($sMap['Datastore.Audit']) || !empty($allStoragesMap['Datastore.Audit']) || !empty($rootMap['Datastore.Audit']);
            $canAllocSpace = !empty($sMap['Datastore.AllocateSpace']) || !empty($allStoragesMap['Datastore.AllocateSpace']) || !empty($rootMap['Datastore.AllocateSpace']);
            $canAllocFull = !empty($sMap['Datastore.Allocate']) || !empty($allStoragesMap['Datastore.Allocate']) || !empty($rootMap['Datastore.Allocate']);
            // Proxmox DELETE /storage/{storage}/content/{volid} requires Datastore.Allocate (full), not merely Datastore.AllocateSpace
            if ($canAllocFull) {
                $hasAnyDeleteAcl = true;
            }

            $avail = isset($st['avail']) ? (int) $st['avail'] : 0;
            $entry = [
                'storage' => $sName,
                'type' => strtolower((string) ($st['type'] ?? '')),
                'avail' => $avail,
                'total' => isset($st['total']) ? (int) $st['total'] : 0,
                'can_audit' => $canAudit || $canAllocSpace || $canAllocFull,
                'can_allocate' => $canAllocSpace || $canAllocFull,
                'can_delete_acl' => $canAllocFull,
            ];
            $result['storages'][] = $entry;

            if ($canAllocSpace || $canAllocFull) {
                if (strtolower($sName) === 'backup') {
                    $bestWritable = $entry;
                    $bestAvail = PHP_INT_MAX;
                } elseif ($avail > $bestAvail) {
                    $bestAvail = $avail;
                    $bestWritable = $entry;
                }
            }
        }

        $hasStorAudit = false;
        foreach ($result['storages'] as $stEntry) {
            if (!empty($stEntry['can_audit'])) {
                $hasStorAudit = true;
                break;
            }
        }
        $hasStorAlloc = ($bestWritable !== null);

        $result['writable_storage'] = $bestWritable;
        $result['permissions']['has_storage_audit'] = $hasStorAudit;
        $result['permissions']['has_storage_allocate'] = $hasStorAlloc;
        $result['permissions']['storage_ready'] = $hasStorAudit;
        $result['permissions']['can_list'] = $hasVmAudit && ($hasStorAudit || $hasStorAlloc);
        $result['permissions']['can_create'] = $hasVmBackup && $hasStorAlloc;
        $result['permissions']['can_delete'] = $hasVmBackup && $hasAnyDeleteAcl;
        $result['permissions']['can_restore'] = $hasVmBackup && $hasVmAllocate && ($hasStorAudit || $hasStorAlloc);

        return $result;
    }

    /**
     * Resolve per-product included free backup count from cached wls_form_config
     * (backuplimit form with dontchargedefault=1 & initialval >= 1). Defaults to 0.
     */
    private static function resolveProductIncludedBackups($productId) {
        $included = 0;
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
                            if ($var === 'backuplimit' || strpos($title, 'backup') !== false) {
                                $cfg = isset($f['config']) && is_array($f['config']) ? $f['config'] : [];
                                if (!empty($cfg['dontchargedefault']) && isset($cfg['initialval']) && (int) $cfg['initialval'] >= 1) {
                                    return (int) $cfg['initialval'];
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
     * Resolve authoritative backup quota for a WHMCS service:
     * - Reads per-product free included backups from wls_form_config (default 0)
     * - Adds paid "Backups" / "Additional Backups" configurable option on service's CURRENT package
     * - Cross-checks live WLS Portal /api/service/{id} forms[variable=backuplimit]
     */
    public static function resolveBackupQuota(array $params, $forcePortalFetch = false) {
        $serviceId = (int) ($params['serviceid'] ?? 0);
        $baseQuota = 0;
        $whmcsExtra = 0;
        $whmcsExplicitTotal = 0;
        $hasWhmcsOption = false;
        $portalLimit = 0;

        if ($serviceId > 0) {
            try {
                $hosting = Capsule::table('tblhosting')->where('id', $serviceId)->first(['id', 'packageid']);
                $currentPid = $hosting ? (int) $hosting->packageid : (int) ($params['pid'] ?? $params['packageid'] ?? 0);

                if ($currentPid > 0) {
                    $baseQuota = max(0, self::resolveProductIncludedBackups($currentPid));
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
                            if (strpos($optName, 'backup') === false && strpos($optName, 'yedek') === false) {
                                continue;
                            }
                            $hasWhmcsOption = true;
                            if (preg_match('/\(\s*(\d+)\s+(?:included|dahil)\b/i', (string) ($row->optionname ?? ''), $incM)) {
                                $baseQuota = max($baseQuota, (int) $incM[1]);
                            }
                            $optType = (int) ($row->optiontype ?? 0);
                            $isAdditional = (strpos($optName, 'additional') !== false || strpos($optName, 'ek ') !== false || strpos($optName, 'extra') !== false);

                            if ($optType === 4) {
                                $q = max(0, (int) ($row->qty ?? 0));
                                if ($isAdditional) {
                                    $whmcsExtra += $q;
                                } else {
                                    $whmcsExplicitTotal = max($whmcsExplicitTotal, $q);
                                }
                            } elseif ($optType === 1 || $optType === 2) {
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

        // Cross-check WLS Portal service forms (variable === 'backuplimit') with 5-min session cache
        $portalCacheKey = 'wls_bkp_portal_limit_' . $serviceId;
        $hasCachedPortal = false;
        if (!$forcePortalFetch && session_status() === PHP_SESSION_ACTIVE && isset($_SESSION[$portalCacheKey]) && is_array($_SESSION[$portalCacheKey])) {
            $age = time() - (int) ($_SESSION[$portalCacheKey]['at'] ?? 0);
            if ($age >= 0 && $age <= 300) {
                $portalLimit = max(0, (int) ($_SESSION[$portalCacheKey]['limit'] ?? 0));
                $hasCachedPortal = true;
            }
        }

        if (!$hasCachedPortal && $serviceId > 0) {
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
                        $svcRes = WhiteLabelServices_APIRequest($apiBase . '/api/service/' . $wlsServiceId, $token, 'GET', null, false, 'backup_quota');
                        $forms = (is_array($svcRes) && isset($svcRes['service']['forms']) && is_array($svcRes['service']['forms']))
                            ? $svcRes['service']['forms']
                            : [];
                        foreach ($forms as $f) {
                            if (!is_array($f)) continue;
                            $var = strtolower((string) ($f['variable'] ?? ''));
                            $fname = strtolower((string) ($f['name'] ?? ''));
                            if ($var === 'backuplimit' || strpos($fname, 'backup') !== false) {
                                $qty = isset($f['qty']) ? (int) $f['qty'] : 0;
                                if ($qty <= 0 && !empty($f['items']) && is_array($f['items'])) {
                                    $firstItem = reset($f['items']);
                                    if (is_array($firstItem)) {
                                        $qty = max((int) ($firstItem['qty'] ?? 0), (int) ($firstItem['data'] ?? 0));
                                    }
                                }
                                $portalLimit = max(0, $qty);
                                break;
                            }
                        }
                        if (is_array($svcRes) && isset($svcRes['service']) && session_status() === PHP_SESSION_ACTIVE) {
                            $_SESSION[$portalCacheKey] = ['limit' => $portalLimit, 'at' => time()];
                        }
                    }
                }
            } catch (Throwable $e) {
            }
        }

        $whmcsTotal = max($baseQuota + $whmcsExtra, $whmcsExplicitTotal);
        $limit = max($whmcsTotal, $portalLimit);
        $limit = min(self::HARD_MAX_QUOTA, max(0, $limit));

        return [
            'limit' => $limit,
            'base' => $baseQuota,
            'whmcs_extra' => $whmcsExtra,
            'portal_limit' => $portalLimit,
            'source' => $portalLimit > $whmcsTotal ? 'portal' : ($hasWhmcsOption ? 'whmcs' : 'default'),
        ];
    }

    /**
     * Strict ownership verification: backup archive MUST belong exclusively to $vmid.
     */
    private static function volidBelongsToVm($volid, $itemVmid, $expectedVmid) {
        $expectedVmid = (int) $expectedVmid;
        if ($expectedVmid <= 0) {
            return false;
        }
        if ($itemVmid !== null && (int) $itemVmid !== $expectedVmid) {
            return false;
        }
        $v = (string) $volid;
        // Standard vzdump filename: ...vzdump-qemu-9368294-... or ...vzdump-lxc-9368294-...
        if (preg_match('/vzdump-(?:qemu|lxc)-' . $expectedVmid . '-/i', $v)) {
            return true;
        }
        // PBS volid: storage:backup/vm/9368294/... or storage:backup/ct/9368294/...
        if (preg_match('#:backup/(?:vm|ct)/' . $expectedVmid . '/#i', $v)) {
            return true;
        }
        return false;
    }

    private static function makeOpaqueBackupId($serviceId, $vmid, $storage, $volid) {
        return 'bkp_' . substr(hash('sha256', $serviceId . '|' . $vmid . '|' . $storage . '|' . $volid), 0, 20);
    }

    private static function storeBackupMap($serviceId, array $map) {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['wls_bkp_map_' . (int) $serviceId] = [
                'at' => time(),
                'items' => $map,
            ];
        }
    }

    private static function resolveOpaqueBackup($serviceId, $backupId) {
        if (!preg_match('/^bkp_[a-f0-9]{20}$/', (string) $backupId)) {
            return null;
        }
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return null;
        }
        $slot = $_SESSION['wls_bkp_map_' . (int) $serviceId] ?? null;
        if (!is_array($slot) || empty($slot['items'][$backupId]) || !is_array($slot['items'][$backupId])) {
            return null;
        }
        return $slot['items'][$backupId];
    }

    private static function registerOpaqueTask($serviceId, array $sess, $upid, $action = 'backup') {
        $taskId = 'bkpt_' . bin2hex(random_bytes(12));
        if (session_status() === PHP_SESSION_ACTIVE) {
            if (!isset($_SESSION['wls_bkp_tasks']) || !is_array($_SESSION['wls_bkp_tasks'])) {
                $_SESSION['wls_bkp_tasks'] = [];
            }
            $now = time();
            foreach ($_SESSION['wls_bkp_tasks'] as $k => $v) {
                if (!is_array($v) || ($now - (int) ($v['created_at'] ?? 0)) > 7200) {
                    unset($_SESSION['wls_bkp_tasks'][$k]);
                }
            }
            $_SESSION['wls_bkp_tasks'][$taskId] = [
                'service_id' => (int) $serviceId,
                'pve_host' => $sess['pve_host'],
                'pve_port' => (int) $sess['pve_port'],
                'node' => $sess['node'],
                'pve_ticket' => $sess['pve_ticket'],
                'pve_csrf' => $sess['pve_csrf'],
                'upid' => (string) $upid,
                'action' => (string) $action,
                'created_at' => $now,
            ];
        }
        return $taskId;
    }

    private static function formatBytes($bytes) {
        $b = max(0, (float) $bytes);
        if ($b >= 1073741824) return round($b / 1073741824, 2) . ' GB';
        if ($b >= 1048576) return round($b / 1048576, 1) . ' MB';
        if ($b >= 1024) return round($b / 1024, 0) . ' KB';
        return (int) $b . ' B';
    }

    /**
     * Collect all backups belonging strictly to this VM across all active backup storages.
     */
    private static function fetchVmBackupsRaw($serviceId, array $sess, array $storages) {
        $vmid = (int) $sess['vmid'];
        $node = (string) $sess['node'];
        $opts = [
            'cookie' => $sess['pve_ticket'],
            'csrf' => $sess['pve_csrf'],
            'timeout' => 15,
            'connect_timeout' => 5,
        ];

        $list = [];
        $opaqueMap = [];
        $allOk = true;

        foreach ($storages as $st) {
            $sName = (string) ($st['storage'] ?? '');
            if ($sName === '' || empty($st['can_audit'])) continue;

            $resp = WhiteLabelServices_pveApiRequest(
                $sess['pve_host'],
                $sess['pve_port'],
                'GET',
                '/api2/json/nodes/' . rawurlencode($node) . '/storage/' . rawurlencode($sName) . '/content?content=backup&vmid=' . $vmid,
                $opts
            );
            if (empty($resp['ok']) || !is_array($resp['body']['data'] ?? null)) {
                $allOk = false;
                continue;
            }

            foreach ($resp['body']['data'] as $item) {
                if (!is_array($item) || empty($item['volid'])) continue;
                $volid = (string) $item['volid'];
                $itemVmid = isset($item['vmid']) ? (int) $item['vmid'] : null;

                // Mandatory strict ownership filter
                if (!self::volidBelongsToVm($volid, $itemVmid, $vmid)) {
                    continue;
                }

                $ctime = isset($item['ctime']) ? (int) $item['ctime'] : 0;
                $size = isset($item['size']) ? (int) $item['size'] : 0;
                $format = (string) ($item['format'] ?? '');
                $notes = isset($item['notes']) ? trim((string) $item['notes']) : '';
                $protected = !empty($item['protected']);

                $bkpId = self::makeOpaqueBackupId($serviceId, $vmid, $sName, $volid);
                $opaqueMap[$bkpId] = [
                    'storage' => $sName,
                    'storage_type' => (string) ($st['type'] ?? 'dir'),
                    'volid' => $volid,
                    'vmid' => $vmid,
                    'protected' => $protected,
                    'can_allocate' => !empty($st['can_allocate']),
                    'can_delete_acl' => !empty($st['can_delete_acl']),
                ];

                $displayLabel = $ctime > 0 ? ('backup-' . date('Ymd-Hi', $ctime)) : ('backup-' . substr($bkpId, 4, 8));

                $list[] = [
                    'backup_id' => $bkpId,
                    'label' => $displayLabel,
                    'ctime' => $ctime,
                    'ctime_iso' => $ctime > 0 ? date('Y-m-d H:i', $ctime) : '',
                    'size' => $size,
                    'size_human' => self::formatBytes($size),
                    'format' => $format,
                    'notes' => $notes,
                    'protected' => $protected,
                ];
            }
        }

        usort($list, function ($a, $b) {
            return (int) ($b['ctime'] ?? 0) <=> (int) ($a['ctime'] ?? 0);
        });

        self::storeBackupMap($serviceId, $opaqueMap);
        return ['list' => $list, 'map' => $opaqueMap, 'all_ok' => $allOk];
    }

    /**
     * List backups + live RBAC permissions + quota for Client Area or Admin Order Manager.
     */
    public static function listBackups(array $params, $isAdmin = false, $forceRefresh = false) {
        $serviceId = (int) ($params['serviceid'] ?? 0);
        $quotaInfo = self::resolveBackupQuota($params, $forceRefresh);

        $sess = self::getPveSession($params, $forceRefresh);
        if (!empty($sess['error'])) {
            return ['ok' => false, 'error' => $isAdmin ? $sess['error'] : 'Backups temporarily unavailable.'];
        }

        // Check VM current status/lock (fail-closed if status/current probe fails)
        $stCall = self::pveCallWithRetry($params, 'GET', '/api2/json/nodes/{node}/{vm_type}/{vmid}/status/current', ['timeout' => 8]);
        $vmLock = 'status_unavailable';
        $vmStatus = 'unknown';
        if (!empty($stCall['ok']) && is_array($stCall['body']['data'] ?? null)) {
            $vmLock = (string) ($stCall['body']['data']['lock'] ?? '');
            $vmStatus = (string) ($stCall['body']['data']['status'] ?? 'unknown');
            if (!empty($stCall['session'])) {
                $sess = $stCall['session'];
            }
        }

        $disc = self::discoverPermissionsAndStorages($sess);
        $perms = $disc['permissions'];
        $storages = $disc['storages'];

        $backups = [];
        if ($perms['can_list'] && !empty($storages)) {
            $fetched = self::fetchVmBackupsRaw($serviceId, $sess, $storages);
            $backups = $fetched['list'];
        }

        $used = count($backups);
        $limit = (int) $quotaInfo['limit'];
        $remaining = max(0, $limit - $used);

        $out = [
            'ok' => true,
            'backups' => $backups,
            'quota' => [
                'used' => $used,
                'limit' => $limit,
                'remaining' => $remaining,
                'can_create_more' => ($perms['can_create'] && $limit > 0 && $remaining > 0 && $vmLock === ''),
                'source' => $quotaInfo['source'],
            ],
            'permissions' => [
                'can_list' => $perms['can_list'],
                'can_create' => $perms['can_create'],
                'can_restore' => $perms['can_restore'],
                'can_delete' => $perms['can_delete'],
                'storage_ready' => $perms['storage_ready'],
                'has_vm_backup' => $perms['has_vm_backup'],
                'write_supported' => $perms['can_create'] || $perms['can_restore'] || $perms['can_delete'],
            ],
            'vm_status' => $vmStatus,
            'vm_lock' => $vmLock,
            'vm_locked' => ($vmLock !== ''),
            'service_id' => $serviceId,
        ];

        if ($isAdmin) {
            $out['cluster_id'] = $sess['cluster_id'];
            $out['cluster_name'] = $sess['cluster_name'];
            $out['node'] = $sess['node'];
            $out['vmid'] = (int) $sess['vmid'];
            $out['storage_count'] = count($storages);
            $out['writable_storage'] = $disc['writable_storage'] ? $disc['writable_storage']['storage'] : null;
        }

        return $out;
    }

    /**
     * Create a new VM backup with atomic lock, live RBAC check, and strict server-side quota enforcement.
     */
    public static function createBackup(array $params, $mode = 'snapshot', $note = '', $isAdmin = false) {
        $serviceId = (int) ($params['serviceid'] ?? 0);
        if ($serviceId <= 0) {
            return ['ok' => false, 'code' => 'invalid_service', 'error' => 'Invalid service ID.'];
        }

        $cleanMode = self::sanitizeMode($mode);
        $cleanNote = self::sanitizeNote($note);

        // Atomic per-service lock prevents concurrent double-create quota bypass
        $lockKey = 'wls_bkp_op_' . $serviceId;
        $lockToken = WLSTokenManager::acquireCronLock($lockKey, 90);
        if (!$lockToken) {
            return ['ok' => false, 'code' => 'busy', 'error' => 'Another backup operation is already in progress. Please wait.'];
        }

        try {
            // Validate & refresh PVE session/node first (handles expired tickets & live-migrated VMs)
            $stCall = self::pveCallWithRetry($params, 'GET', '/api2/json/nodes/{node}/{vm_type}/{vmid}/status/current', ['timeout' => 8]);
            if (empty($stCall['ok']) || empty($stCall['session'])) {
                return ['ok' => false, 'code' => 'session_error', 'error' => $isAdmin ? (string) ($stCall['error'] ?? 'Hypervisor session unavailable') : 'Backup service temporarily unavailable.'];
            }
            $sess = $stCall['session'];
            $vmLock = is_array($stCall['body']['data'] ?? null) ? (string) ($stCall['body']['data']['lock'] ?? '') : '';
            if ($vmLock !== '') {
                return ['ok' => false, 'code' => 'vm_locked', 'error' => 'Server is currently busy with another operation (' . $vmLock . '). Please wait and try again.'];
            }

            // Check active vzdump tasks on this VM to prevent async quota-bypass double submits
            $actTasks = WhiteLabelServices_pveApiRequest(
                $sess['pve_host'],
                $sess['pve_port'],
                'GET',
                '/api2/json/nodes/' . rawurlencode($sess['node']) . '/tasks?vmid=' . (int) $sess['vmid'] . '&typefilter=vzdump&source=active',
                ['cookie' => $sess['pve_ticket'], 'csrf' => $sess['pve_csrf'], 'timeout' => 8]
            );
            if (!empty($actTasks['ok']) && is_array($actTasks['body']['data'] ?? null) && count($actTasks['body']['data']) > 0) {
                return ['ok' => false, 'code' => 'busy', 'error' => 'A backup is already running for this server. Please wait for it to finish.'];
            }

            $disc = self::discoverPermissionsAndStorages($sess);
            $perms = $disc['permissions'];
            if (!$perms['storage_ready'] || !$disc['writable_storage']) {
                return ['ok' => false, 'code' => 'storage_unavailable', 'error' => 'Backup storage is not enabled for this server yet.'];
            }
            if (!$perms['can_create']) {
                return ['ok' => false, 'code' => 'permission_denied', 'error' => 'Backup creation is not enabled for this server yet.'];
            }

            // Re-verify live quota BEFORE sending vzdump
            $quota = self::resolveBackupQuota($params, true);
            $limit = (int) $quota['limit'];
            if ($limit <= 0) {
                return ['ok' => false, 'code' => 'no_quota', 'error' => 'You do not have an active backup allowance for this server yet.'];
            }

            $fetched = self::fetchVmBackupsRaw($serviceId, $sess, $disc['storages']);
            if (empty($fetched['all_ok'])) {
                return ['ok' => false, 'code' => 'storage_error', 'error' => 'Unable to verify existing backups right now. Please retry shortly.'];
            }
            $used = count($fetched['list']);
            if ($used >= $limit) {
                WlsAuditLog::record($serviceId, 'backup_create', 'denied', "Quota reached ({$used}/{$limit})", $isAdmin ? 'admin' : 'client');
                return ['ok' => false, 'code' => 'quota_exceeded', 'error' => "Backup quota reached ({$used}/{$limit}). Delete an existing backup or upgrade your quota."];
            }

            $targetStorage = $disc['writable_storage'];
            $stType = strtolower((string) ($targetStorage['type'] ?? ''));
            $postFields = [
                'vmid' => (int) $sess['vmid'],
                'storage' => (string) $targetStorage['storage'],
                'mode' => $cleanMode,
            ];
            if ($stType !== '' && $stType !== 'pbs') {
                $postFields['compress'] = 'zstd';
            }
            if ($cleanNote !== '') {
                $postFields['notes-template'] = $cleanNote;
            }

            $call = self::pveCallWithRetry(
                $params,
                'POST',
                '/api2/json/nodes/{node}/vzdump',
                [
                    'body' => http_build_query($postFields),
                    'content_type' => 'application/x-www-form-urlencoded',
                    'timeout' => 30,
                ]
            );

            if (!$call['ok']) {
                $code = (int) $call['http_code'];
                $errCode = $code === 403 ? 'permission_denied' : 'create_failed';
                $msg = $code === 403
                    ? 'Backup creation is not permitted on this cluster.'
                    : 'Unable to start backup right now. Please try again shortly.';
                WlsAuditLog::record($serviceId, 'backup_create', 'error', "HTTP {$code}", $isAdmin ? 'admin' : 'client');
                return ['ok' => false, 'code' => $errCode, 'error' => $msg];
            }

            $upid = is_string($call['body']['data'] ?? null) ? $call['body']['data'] : '';
            $taskId = $upid !== '' ? self::registerOpaqueTask($serviceId, $call['session'] ?: $sess, $upid, 'create') : '';

            WlsAuditLog::record($serviceId, 'backup_create', 'ok', "Mode: {$cleanMode}" . ($cleanNote !== '' ? " ({$cleanNote})" : ''), $isAdmin ? 'admin' : 'client');
            return [
                'ok' => true,
                'task_id' => $taskId,
                'mode' => $cleanMode,
            ];
        } finally {
            WLSTokenManager::releaseCronLock($lockKey, $lockToken);
        }
    }

    /**
     * Restore a VM in-place from an owned backup (resolved strictly via opaque backup_id).
     */
    public static function restoreBackup(array $params, $backupId, $isAdmin = false) {
        $serviceId = (int) ($params['serviceid'] ?? 0);
        if ($serviceId <= 0) {
            return ['ok' => false, 'code' => 'invalid_service', 'error' => 'Invalid service ID.'];
        }

        $lockKey = 'wls_bkp_op_' . $serviceId;
        $lockToken = WLSTokenManager::acquireCronLock($lockKey, 120);
        if (!$lockToken) {
            return ['ok' => false, 'code' => 'busy', 'error' => 'Another backup operation is already in progress.'];
        }

        try {
            $stCall = self::pveCallWithRetry($params, 'GET', '/api2/json/nodes/{node}/{vm_type}/{vmid}/status/current', ['timeout' => 8]);
            if (empty($stCall['ok']) || empty($stCall['session'])) {
                return ['ok' => false, 'code' => 'session_error', 'error' => 'Backup service temporarily unavailable.'];
            }
            $sess = $stCall['session'];
            $vmData = is_array($stCall['body']['data'] ?? null) ? $stCall['body']['data'] : [];
            if (!empty($vmData['lock'])) {
                return ['ok' => false, 'code' => 'vm_locked', 'error' => 'Server is busy with another task. Please wait and try again.'];
            }
            $curStatus = strtolower(trim((string) ($vmData['status'] ?? '')));
            if ($curStatus !== 'stopped') {
                return ['ok' => false, 'code' => 'vm_running', 'error' => 'Please stop (shut down) your server completely before restoring a full backup.'];
            }

            $disc = self::discoverPermissionsAndStorages($sess);
            if (!$disc['permissions']['can_restore']) {
                return ['ok' => false, 'code' => 'permission_denied', 'error' => 'Backup restore is not permitted for this server.'];
            }

            // Always refresh map from live Proxmox if session map is missing
            $target = self::resolveOpaqueBackup($serviceId, $backupId);
            if (!$target) {
                self::fetchVmBackupsRaw($serviceId, $sess, $disc['storages']);
                $target = self::resolveOpaqueBackup($serviceId, $backupId);
            }
            if (!$target || !self::volidBelongsToVm($target['volid'], $target['vmid'], (int) $sess['vmid'])) {
                return ['ok' => false, 'code' => 'not_found', 'error' => 'Backup archive not found for this server.'];
            }

            $vmType = ($sess['vm_type'] === 'lxc') ? 'lxc' : 'qemu';
            if ($vmType === 'lxc') {
                $postFields = [
                    'vmid' => (int) $sess['vmid'],
                    'ostemplate' => (string) $target['volid'],
                    'restore' => 1,
                    'force' => 1,
                ];
                $cfgCall = self::pveCallWithRetry($params, 'GET', '/api2/json/nodes/{node}/lxc/{vmid}/config', ['timeout' => 8]);
                if (!empty($cfgCall['ok']) && !empty($cfgCall['body']['data']['rootfs']) && preg_match('/^([^:,]+):/', (string) $cfgCall['body']['data']['rootfs'], $rfm)) {
                    $postFields['storage'] = $rfm[1];
                }
            } else {
                $postFields = [
                    'vmid' => (int) $sess['vmid'],
                    'archive' => (string) $target['volid'],
                    'force' => 1,
                ];
                $cfgCall = self::pveCallWithRetry($params, 'GET', '/api2/json/nodes/{node}/qemu/{vmid}/config', ['timeout' => 8]);
                if (!empty($cfgCall['ok']) && is_array($cfgCall['body']['data'] ?? null)) {
                    foreach (['scsi0', 'virtio0', 'sata0', 'nvme0', 'ide0', 'scsi1'] as $diskKey) {
                        $diskVal = (string) ($cfgCall['body']['data'][$diskKey] ?? '');
                        if ($diskVal === '' || stripos($diskVal, 'media=cdrom') !== false) {
                            continue;
                        }
                        if (preg_match('/^([^:,]+):/', $diskVal, $dm) && strtolower($dm[1]) !== 'none') {
                            $postFields['storage'] = $dm[1];
                            break;
                        }
                    }
                }
            }

            $call = self::pveCallWithRetry(
                $params,
                'POST',
                '/api2/json/nodes/{node}/' . $vmType,
                [
                    'body' => http_build_query($postFields),
                    'content_type' => 'application/x-www-form-urlencoded',
                    'timeout' => 30,
                ]
            );

            if (!$call['ok']) {
                $code = (int) $call['http_code'];
                $msg = $code === 403
                    ? 'Backup restore is not permitted on this cluster.'
                    : 'Unable to restore backup right now. Make sure no other task is running.';
                WlsAuditLog::record($serviceId, 'backup_restore', 'error', "HTTP {$code}", $isAdmin ? 'admin' : 'client');
                return ['ok' => false, 'code' => $code === 403 ? 'permission_denied' : 'restore_failed', 'error' => $msg];
            }

            $upid = is_string($call['body']['data'] ?? null) ? $call['body']['data'] : '';
            $taskId = $upid !== '' ? self::registerOpaqueTask($serviceId, $call['session'] ?: $sess, $upid, 'restore') : '';

            WlsAuditLog::record($serviceId, 'backup_restore', 'ok', 'Restore initiated (' . substr((string) $backupId, 0, 12) . ')', $isAdmin ? 'admin' : 'client');
            return [
                'ok' => true,
                'task_id' => $taskId,
            ];
        } finally {
            WLSTokenManager::releaseCronLock($lockKey, $lockToken);
        }
    }

    /**
     * Delete an owned backup archive (resolved strictly via opaque backup_id).
     */
    public static function deleteBackup(array $params, $backupId, $isAdmin = false) {
        $serviceId = (int) ($params['serviceid'] ?? 0);
        if ($serviceId <= 0) {
            return ['ok' => false, 'code' => 'invalid_service', 'error' => 'Invalid service ID.'];
        }

        $lockKey = 'wls_bkp_op_' . $serviceId;
        $lockToken = WLSTokenManager::acquireCronLock($lockKey, 60);
        if (!$lockToken) {
            return ['ok' => false, 'code' => 'busy', 'error' => 'Another backup operation is already in progress.'];
        }

        try {
            $stCall = self::pveCallWithRetry($params, 'GET', '/api2/json/nodes/{node}/{vm_type}/{vmid}/status/current', ['timeout' => 8]);
            if (empty($stCall['ok']) || empty($stCall['session'])) {
                return ['ok' => false, 'code' => 'session_error', 'error' => 'Backup service temporarily unavailable.'];
            }
            $sess = $stCall['session'];

            $disc = self::discoverPermissionsAndStorages($sess);
            if (!$disc['permissions']['can_delete']) {
                return ['ok' => false, 'code' => 'permission_denied', 'error' => 'Backup deletion is not permitted for this server.'];
            }

            $target = self::resolveOpaqueBackup($serviceId, $backupId);
            if (!$target) {
                self::fetchVmBackupsRaw($serviceId, $sess, $disc['storages']);
                $target = self::resolveOpaqueBackup($serviceId, $backupId);
            }
            if (!$target || !self::volidBelongsToVm($target['volid'], $target['vmid'], (int) $sess['vmid'])) {
                return ['ok' => false, 'code' => 'not_found', 'error' => 'Backup archive not found for this server.'];
            }
            if (!empty($target['protected'])) {
                return ['ok' => false, 'code' => 'protected', 'error' => 'This backup is protected and cannot be deleted.'];
            }
            if (array_key_exists('can_delete_acl', $target) && empty($target['can_delete_acl'])) {
                return ['ok' => false, 'code' => 'permission_denied', 'error' => 'Backup deletion is not permitted on this backup storage.'];
            }

            $delPath = '/api2/json/nodes/{node}/storage/' . rawurlencode($target['storage']) . '/content/' . rawurlencode($target['volid']);
            $call = self::pveCallWithRetry($params, 'DELETE', $delPath, ['timeout' => 25]);

            if (!$call['ok']) {
                $code = (int) $call['http_code'];
                WlsAuditLog::record($serviceId, 'backup_delete', 'error', "HTTP {$code}", $isAdmin ? 'admin' : 'client');
                return ['ok' => false, 'code' => $code === 403 ? 'permission_denied' : 'delete_failed', 'error' => 'Unable to delete backup right now.'];
            }

            $upid = is_string($call['body']['data'] ?? null) ? $call['body']['data'] : '';
            $taskId = $upid !== '' ? self::registerOpaqueTask($serviceId, $call['session'] ?: $sess, $upid, 'delete') : '';

            WlsAuditLog::record($serviceId, 'backup_delete', 'ok', 'Deleted (' . substr((string) $backupId, 0, 12) . ')', $isAdmin ? 'admin' : 'client');
            return [
                'ok' => true,
                'task_id' => $taskId,
                'done' => ($taskId === ''),
            ];
        } finally {
            WLSTokenManager::releaseCronLock($lockKey, $lockToken);
        }
    }

    /**
     * Poll an opaque backup task_id without exposing Proxmox node/user UPID strings.
     */
    public static function getTaskStatus($serviceId, $taskId) {
        if (!preg_match('/^bkpt_[a-f0-9]{24}$/', (string) $taskId)) {
            return ['ok' => false, 'error' => 'Invalid task ID'];
        }
        if (session_status() !== PHP_SESSION_ACTIVE || empty($_SESSION['wls_bkp_tasks'][$taskId])) {
            return ['ok' => true, 'done' => true, 'status' => 'unknown', 'success' => false, 'error_summary' => ''];
        }
        $meta = $_SESSION['wls_bkp_tasks'][$taskId];
        if ((int) ($meta['service_id'] ?? 0) !== (int) $serviceId) {
            return ['ok' => false, 'error' => 'Task access denied'];
        }

        $resp = WhiteLabelServices_pveApiRequest(
            $meta['pve_host'],
            (int) $meta['pve_port'],
            'GET',
            '/api2/json/nodes/' . rawurlencode($meta['node']) . '/tasks/' . rawurlencode($meta['upid']) . '/status',
            ['cookie' => $meta['pve_ticket'], 'csrf' => $meta['pve_csrf'], 'timeout' => 8]
        );
        if ((int) ($resp['http_code'] ?? 0) === 401 && function_exists('WhiteLabelServices_BuildModuleParamsFromHostingId')) {
            // Long-running backup outlived its 2h PVE ticket -> refresh ticket transparently
            $freshParams = WhiteLabelServices_BuildModuleParamsFromHostingId((int) $serviceId);
            if ($freshParams) {
                self::clearPveSession((int) $serviceId);
                $freshSess = self::getPveSession($freshParams, true);
                if (empty($freshSess['error']) && !empty($freshSess['pve_ticket'])) {
                    $_SESSION['wls_bkp_tasks'][$taskId]['pve_ticket'] = $freshSess['pve_ticket'];
                    $_SESSION['wls_bkp_tasks'][$taskId]['pve_csrf'] = $freshSess['pve_csrf'];
                    $resp = WhiteLabelServices_pveApiRequest(
                        $meta['pve_host'],
                        (int) $meta['pve_port'],
                        'GET',
                        '/api2/json/nodes/' . rawurlencode($meta['node']) . '/tasks/' . rawurlencode($meta['upid']) . '/status',
                        ['cookie' => $freshSess['pve_ticket'], 'csrf' => $freshSess['pve_csrf'], 'timeout' => 8]
                    );
                }
            }
        }
        if (empty($resp['ok']) || !is_array($resp['body']['data'] ?? null)) {
            $failCnt = (int) ($_SESSION['wls_bkp_tasks'][$taskId]['poll_fails'] ?? 0) + 1;
            $_SESSION['wls_bkp_tasks'][$taskId]['poll_fails'] = $failCnt;
            if ($failCnt >= 6) {
                unset($_SESSION['wls_bkp_tasks'][$taskId]);
                return ['ok' => true, 'done' => true, 'status' => 'unknown', 'success' => false, 'error_summary' => 'Task status polling timed out. Refresh to check the backup list.'];
            }
            return ['ok' => true, 'done' => false, 'status' => 'running'];
        }
        $_SESSION['wls_bkp_tasks'][$taskId]['poll_fails'] = 0;

        $d = $resp['body']['data'];
        $st = (string) ($d['status'] ?? 'running');
        $done = ($st === 'stopped');
        $exit = trim((string) ($d['exitstatus'] ?? ''));
        $isWarningOk = (stripos($exit, 'WARNINGS:') === 0);
        $ok = $done ? (strcasecmp($exit, 'OK') === 0 || $isWarningOk) : true;
        $errSummary = '';
        if ($done && !$ok) {
            // Strip any internal node/storage/IP paths from error message
            $errSummary = 'Backup operation failed on hypervisor.';
            if (stripos($exit, 'no space') !== false || stripos($exit, 'quota') !== false) {
                $errSummary = 'Backup storage capacity limit reached.';
            } elseif (stripos($exit, 'lock') !== false) {
                $errSummary = 'Server is busy with another task. Please retry shortly.';
            }
            unset($_SESSION['wls_bkp_tasks'][$taskId]);
        } elseif ($done) {
            unset($_SESSION['wls_bkp_tasks'][$taskId]);
        }

        return [
            'ok' => true,
            'done' => $done,
            'status' => $st,
            'success' => $ok,
            'error_summary' => $errSummary,
        ];
    }
}
