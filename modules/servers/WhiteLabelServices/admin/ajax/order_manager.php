<?php

require_once __DIR__ . '/../includes/wls_bootstrap.php';

$whmcsRoot = wls_find_whmcs_root_dir(__DIR__);
if ($whmcsRoot === null || !is_file($whmcsRoot . DIRECTORY_SEPARATOR . 'init.php')) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => 'error', 'message' => 'WHMCS init.php not found']);
    exit;
}
require $whmcsRoot . DIRECTORY_SEPARATOR . 'init.php';

use WHMCS\Database\Capsule;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, private');

wls_require_admin(true);
wls_require_admin_csrf(true);

$modulePath = dirname(__DIR__, 2) . '/WhiteLabelServices.php';
if (is_file($modulePath) && !function_exists('WhiteLabelServices_MetaData')) {
    require_once $modulePath;
}
require_once dirname(__DIR__, 2) . '/lib/TokenManager.php';
require_once dirname(__DIR__, 2) . '/lib/WlsCatalogHelper.php';
require_once dirname(__DIR__, 2) . '/lib/WlsAuditLog.php';

$action = isset($_POST['action']) ? trim((string) $_POST['action']) : 'list';

function wls_om_get_server_params() {
    $server = Capsule::table('tblservers')
        ->where('type', 'WhiteLabelServices')
        ->where('disabled', 0)
        ->orderBy('active', 'desc')
        ->first();
    if (!$server) {
        return null;
    }
    return [
        'serverid' => (int) $server->id,
        'serverhostname' => (string) $server->hostname,
        'serverusername' => (string) $server->username,
        'serverpassword' => decrypt((string) $server->password),
    ];
}

function wls_om_fetch_portal_services(&$apiMeta) {
    $apiMeta = [
        'connected' => false,
        'error' => '',
        'server_host' => '',
        'fetched_at' => date('Y-m-d H:i:s'),
        'count' => 0,
    ];
    $serverParams = wls_om_get_server_params();
    if (!$serverParams) {
        $apiMeta['error'] = 'No active WhiteLabelServices server configured in WHMCS.';
        return [];
    }
    $apiMeta['server_host'] = $serverParams['serverhostname'];

    $token = WhiteLabelServices_getToken($serverParams);
    if (!$token) {
        $apiMeta['error'] = 'Could not authenticate with WLS Portal API.';
        return [];
    }

    $apiBase = WhiteLabelServices_getApiBaseUrl($serverParams);
    $byId = [];
    $apiMeta['truncated'] = false;
    for ($pg = 1; $pg <= 15; $pg++) {
        $pageUrl = $apiBase . '/api/service' . ($pg > 1 ? ('?page=' . $pg) : '');
        $res = WhiteLabelServices_ApiRequestWithTokenRefresh($pageUrl, $token, $serverParams, 'GET', null);
        if (!is_array($res) || !empty($res['_error'])) {
            if ($pg === 1) {
                $apiMeta['error'] = is_array($res) && !empty($res['message'])
                    ? (string) $res['message']
                    : 'Failed to load services from WLS Portal API.';
                return [];
            }
            $apiMeta['truncated'] = true;
            break;
        }
        $rawList = [];
        if (isset($res['services']) && is_array($res['services'])) {
            $rawList = $res['services'];
        } elseif (isset($res['service']) && is_array($res['service'])) {
            $rawList = $res['service'];
        }
        if (empty($rawList)) {
            break;
        }
        $added = 0;
        foreach ($rawList as $item) {
            if (!is_array($item) || empty($item['id'])) {
                continue;
            }
            $pid = (string) $item['id'];
            if (isset($byId[$pid])) {
                continue;
            }
            $byId[$pid] = [
                'id' => $pid,
                'domain' => (string) ($item['domain'] ?? ''),
                'name' => (string) ($item['name'] ?? ''),
                'category' => (string) ($item['category'] ?? ''),
                'status' => (string) ($item['status'] ?? ''),
                'billingcycle' => (string) ($item['billingcycle'] ?? ''),
                'next_due' => (string) ($item['next_due'] ?? ''),
                'total' => (string) ($item['total'] ?? ''),
                'cancellation_request' => !empty($item['cancellation_request']),
            ];
            $added++;
        }
        $totalPages = (int) ($res['total_pages'] ?? $res['pages'] ?? 0);
        if ($pg === 15 && ($totalPages > 15 || ($totalPages === 0 && $added > 0))) {
            $apiMeta['truncated'] = true;
        }
        if ($added === 0 || ($totalPages > 0 && $pg >= $totalPages)) {
            break;
        }
    }

    $apiMeta['connected'] = true;
    $apiMeta['count'] = count($byId);
    return $byId;
}

function wls_om_normalize_status($status) {
    $s = strtolower(trim((string) $status));
    if ($s === 'canceled') {
        return 'cancelled';
    }
    return $s;
}

function wls_om_build_service_params($serviceId) {
    $svc = Capsule::table('tblhosting')->where('id', (int) $serviceId)->first();
    if (!$svc) {
        return null;
    }
    $server = null;
    if (!empty($svc->server)) {
        $server = Capsule::table('tblservers')->where('id', (int) $svc->server)->first();
    }
    if (!$server) {
        $server = Capsule::table('tblservers')
            ->where('type', 'WhiteLabelServices')
            ->where('disabled', 0)
            ->orderBy('active', 'desc')
            ->first();
    }
    if (!$server) {
        return null;
    }
    return [
        'serviceid' => (int) $svc->id,
        'userid' => (int) $svc->userid,
        'domain' => (string) ($svc->domain ?? ''),
        'status' => (string) ($svc->domainstatus ?? ''),
        'pid' => (int) ($svc->packageid ?? 0),
        'serverid' => (int) $server->id,
        'serverhostname' => (string) $server->hostname,
        'serverusername' => (string) $server->username,
        'serverpassword' => decrypt((string) $server->password),
    ];
}

try {
    WLSTokenManager::ensureTablesExist();

    if ($action === 'list') {
        $apiMeta = [];
        $portalById = wls_om_fetch_portal_services($apiMeta);

        $adminBase = wls_get_admin_base_url();

        // Fetch WHMCS Module Queue unresolved errors per service_id
        $moduleQueueErrors = [];
        try {
            if (Capsule::schema()->hasTable('tblmodulequeue')) {
                $mqRows = Capsule::table('tblmodulequeue')
                    ->where('service_type', 'service')
                    ->where('completed', 0)
                    ->orderBy('id', 'desc')
                    ->get(['service_id', 'module_action', 'last_attempt_error', 'last_attempt']);
                foreach ($mqRows as $mq) {
                    $sid = (int) $mq->service_id;
                    if (!isset($moduleQueueErrors[$sid])) {
                        $moduleQueueErrors[$sid] = [
                            'action' => (string) ($mq->module_action ?? ''),
                            'error' => (string) ($mq->last_attempt_error ?? ''),
                            'last_attempt' => (string) ($mq->last_attempt ?? ''),
                        ];
                    }
                }
            }
        } catch (Throwable $e) {
        }

        // Fetch WLS internal queue entries
        $wlsQueuedServices = [];
        try {
            if (Capsule::schema()->hasTable('mod_wls_queue_data')) {
                $qRows = Capsule::table('mod_wls_queue_data')->get(['queue_id', 'data', 'created_at']);
                foreach ($qRows as $qr) {
                    $dec = json_decode((string) ($qr->data ?? ''), true);
                    if (is_array($dec) && !empty($dec['service_id'])) {
                        $wlsQueuedServices[(int) $dec['service_id']] = [
                            'queue_id' => (string) ($qr->queue_id ?? ''),
                            'stage' => (string) ($dec['stage'] ?? 'queued'),
                            'created_at' => (string) ($qr->created_at ?? ''),
                        ];
                    }
                }
            }
        } catch (Throwable $e) {
        }

        $hostingRows = Capsule::table('tblhosting as h')
            ->join('tblproducts as p', 'p.id', '=', 'h.packageid')
            ->leftJoin('tblclients as c', 'c.id', '=', 'h.userid')
            ->leftJoin('tblorders as o', 'o.id', '=', 'h.orderid')
            ->leftJoin('tblinvoices as inv', 'inv.id', '=', 'o.invoiceid')
            ->leftJoin('mod_wls_vps as v', 'v.id', '=', 'h.id')
            ->where('p.servertype', 'WhiteLabelServices')
            ->select([
                'h.id as service_id',
                'h.userid',
                'h.orderid',
                'h.packageid',
                'h.domain',
                'h.dedicatedip',
                'h.domainstatus',
                'h.billingcycle',
                'h.amount',
                'h.nextduedate',
                'h.regdate',
                'p.name as product_name',
                'o.ordernum',
                'o.status as order_status',
                'o.invoiceid as order_invoice_id',
                'inv.status as invoice_status',
                'v.wls_service_id',
                'v.wls_vm_id',
                'v.status as vps_row_status',
                'v.vm_status',
                'v.vm_built',
                'v.vm_powered',
                'v.ipv4 as vps_ipv4',
                'v.ipv6 as vps_ipv6',
                'v.cores',
                'v.memory',
                'v.disk',
                'v.template',
                'v.pve_cluster_id',
                'v.pve_node',
                'v.last_sync',
                'v.last_check_at',
                'v.check_attempts',
                'v.timeout_notified_at',
            ])
            ->selectRaw("COALESCE(CONCAT(c.firstname, ' ', c.lastname), '') as client_name")
            ->selectRaw("COALESCE(c.email, '') as client_email")
            ->orderBy('h.id', 'desc')
            ->limit(300)
            ->get();
        $hostingRows = is_array($hostingRows) ? $hostingRows : (is_object($hostingRows) && method_exists($hostingRows, 'all') ? $hostingRows->all() : []);

        $linkedPortalIds = [];
        // Load ALL linked WLS IDs across the entire mod_wls_vps table (not just the paginated 300 rows)
        // so resellers with 300+ services never get false orphan flags
        if (Capsule::schema()->hasTable('mod_wls_vps')) {
            $allLinkedRaw = Capsule::table('mod_wls_vps')
                ->whereNotNull('wls_service_id')
                ->where('wls_service_id', '!=', '')
                ->pluck('wls_service_id');
            $allLinkedList = is_array($allLinkedRaw) ? $allLinkedRaw : (is_object($allLinkedRaw) && method_exists($allLinkedRaw, 'all') ? $allLinkedRaw->all() : []);
            foreach ($allLinkedList as $lid) {
                $lidStr = trim((string) $lid);
                if ($lidStr !== '') {
                    $linkedPortalIds[$lidStr] = true;
                }
            }
        }
        $items = [];
        $summary = [
            'total_whmcs' => count($hostingRows),
            'total_portal' => $apiMeta['count'],
            'synced' => 0,
            'provisioning' => 0,
            'mismatch' => 0,
            'unlinked' => 0,
            'renewal_risk' => 0,
            'orphan_portal' => 0,
            'active_whmcs' => 0,
        ];

        foreach ($hostingRows as $r) {
            $sid = (int) $r->service_id;
            $uid = (int) $r->userid;
            $wlsSid = trim((string) ($r->wls_service_id ?? ''));
            $wlsVmId = trim((string) ($r->wls_vm_id ?? ''));
            $whmcsStatus = (string) ($r->domainstatus ?? '');
            $whmcsNorm = wls_om_normalize_status($whmcsStatus);
            if ($whmcsNorm === 'active') {
                $summary['active_whmcs']++;
            }

            $portalMatch = null;
            if ($wlsSid !== '' && isset($portalById[$wlsSid])) {
                $portalMatch = $portalById[$wlsSid];
                $linkedPortalIds[$wlsSid] = true;
            } elseif ($wlsSid !== '') {
                $linkedPortalIds[$wlsSid] = true;
            }

            $locCode = WlsCatalogHelper::detectLocationCode((string) ($r->product_name ?? ''), (string) ($r->pve_cluster_id ?? ''));
            $locMeta = WlsCatalogHelper::getLocationMeta($locCode);

            $mqErr = $moduleQueueErrors[$sid] ?? null;
            $queueInfo = $wlsQueuedServices[$sid] ?? null;
            $vmStatus = strtolower(trim((string) ($r->vm_status ?? '')));
            $vmBuilt = !empty($r->vm_built);

            // Diagnose link & automation health
            $health = 'synced';
            $issues = [];

            if ($wlsSid === '') {
                if (in_array($whmcsNorm, ['cancelled', 'terminated', 'fraud'], true)) {
                    $health = 'closed_unlinked';
                } else {
                    $health = 'unlinked';
                    if (strtolower((string) ($r->invoice_status ?? '')) === 'unpaid') {
                        $issues[] = 'unpaid_invoice';
                    } else {
                        $issues[] = 'missing_wls_link';
                    }
                }
            } else {
                // Linked to a WLS Service ID
                if ($apiMeta['connected'] && empty($apiMeta['truncated']) && $portalMatch === null) {
                    if (!in_array($whmcsNorm, ['cancelled', 'terminated', 'fraud'], true)) {
                        $health = 'mismatch';
                        $issues[] = 'missing_on_portal';
                    } else {
                        $health = 'synced';
                    }
                } elseif ($portalMatch !== null) {
                    $portalNorm = wls_om_normalize_status($portalMatch['status']);
                    if ($whmcsNorm !== $portalNorm) {
                        // Pending in WHMCS while Pending/Active on Portal = provisioning
                        if ($whmcsNorm === 'pending' && in_array($portalNorm, ['pending', 'active'], true)) {
                            $health = 'provisioning';
                            $issues[] = 'awaiting_activation';
                        } else {
                            $health = 'mismatch';
                            $issues[] = 'status_mismatch:' . $whmcsStatus . '!=' . $portalMatch['status'];
                        }
                    } elseif ($whmcsNorm === 'active' && (!$vmBuilt || $wlsVmId === '' || in_array($vmStatus, ['', 'unknown', 'creating', 'pending', 'rebuild', 'rebuilding'], true))) {
                        $health = 'provisioning';
                        $issues[] = 'vm_not_ready';
                    }
                } elseif ($whmcsNorm === 'pending' || ($whmcsNorm === 'active' && !$vmBuilt)) {
                    $health = 'provisioning';
                    $issues[] = 'vm_not_ready';
                }
            }

            if ($mqErr !== null) {
                $issues[] = 'module_queue_error';
                if ($health === 'synced') {
                    $health = 'mismatch';
                }
            }

            // Renewal Risk & Due-Date Drift check for Active services
            $renewalRisk = false;
            $dueDriftDays = null;
            $wlsDaysLeft = null;
            if ($portalMatch !== null && $whmcsNorm === 'active') {
                $whmcsDueRaw = trim((string) ($r->nextduedate ?? ''));
                $wlsDueRaw = trim((string) ($portalMatch['next_due'] ?? ''));
                $whmcsTs = ($whmcsDueRaw !== '' && $whmcsDueRaw !== '0000-00-00') ? strtotime($whmcsDueRaw) : false;
                $wlsTs = ($wlsDueRaw !== '' && $wlsDueRaw !== '0000-00-00') ? strtotime($wlsDueRaw) : false;
                if ($wlsTs !== false) {
                    $wlsDaysLeft = (int) floor(($wlsTs - strtotime(date('Y-m-d'))) / 86400);
                    if ($wlsDaysLeft <= 3) {
                        $renewalRisk = true;
                        $issues[] = 'renewal_due_soon:' . $wlsDaysLeft;
                    }
                    if ($whmcsTs !== false) {
                        $dueDriftDays = (int) abs(round(($whmcsTs - $wlsTs) / 86400));
                        if ($dueDriftDays >= 3) {
                            $renewalRisk = true;
                            $issues[] = 'due_drift:' . $dueDriftDays;
                        }
                    }
                }
            }
            if ($renewalRisk) {
                $summary['renewal_risk']++;
            }

            if ($health === 'synced' || $health === 'closed_unlinked') {
                $summary['synced']++;
            } elseif ($health === 'provisioning') {
                $summary['provisioning']++;
            } elseif ($health === 'mismatch') {
                $summary['mismatch']++;
            } elseif ($health === 'unlinked') {
                $summary['unlinked']++;
            }

            $items[] = [
                'service_id' => $sid,
                'user_id' => $uid,
                'order_id' => (int) ($r->orderid ?? 0),
                'order_num' => (string) ($r->ordernum ?? ''),
                'order_status' => (string) ($r->order_status ?? ''),
                'invoice_id' => (int) ($r->order_invoice_id ?? 0),
                'invoice_status' => (string) ($r->invoice_status ?? ''),
                'client_name' => trim((string) ($r->client_name ?? '')),
                'client_email' => (string) ($r->client_email ?? ''),
                'product_name' => (string) ($r->product_name ?? ''),
                'domain' => (string) ($r->domain ?? ''),
                'whmcs_status' => $whmcsStatus,
                'billingcycle' => (string) ($r->billingcycle ?? ''),
                'amount' => (string) ($r->amount ?? ''),
                'nextduedate' => (string) ($r->nextduedate ?? ''),
                'regdate' => (string) ($r->regdate ?? ''),
                'dedicatedip' => (string) ($r->dedicatedip ?? ''),
                'location' => [
                    'code' => $locCode,
                    'flag' => $locMeta['flag'] ?? '',
                    'short' => $locMeta['short'] ?? strtoupper($locCode),
                ],
                'wls' => [
                    'service_id' => $wlsSid,
                    'vm_id' => $wlsVmId,
                    'vm_status' => $vmStatus !== '' ? $vmStatus : '—',
                    'vm_built' => $vmBuilt,
                    'ipv4' => (string) ($r->vps_ipv4 ?? ''),
                    'ipv6' => (string) ($r->vps_ipv6 ?? ''),
                    'cores' => (int) ($r->cores ?? 0),
                    'memory' => (int) ($r->memory ?? 0),
                    'disk' => (int) ($r->disk ?? 0),
                    'template' => (string) ($r->template ?? ''),
                    'cluster_id' => (string) ($r->pve_cluster_id ?? ''),
                    'node' => (string) ($r->pve_node ?? ''),
                    'last_sync' => (string) ($r->last_sync ?? ''),
                    'check_attempts' => (int) ($r->check_attempts ?? 0),
                    'last_check_at' => (string) ($r->last_check_at ?? ''),
                    'portal' => $portalMatch,
                ],
                'automation' => [
                    'health' => $health,
                    'issues' => $issues,
                    'renewal_risk' => $renewalRisk,
                    'due_drift_days' => $dueDriftDays,
                    'wls_days_left' => $wlsDaysLeft,
                    'queue' => $queueInfo,
                    'module_queue_error' => $mqErr,
                ],
                'links' => [
                    'whmcs_service' => $uid > 0 ? ($adminBase . '/clientsservices.php?userid=' . $uid . '&id=' . $sid) : '',
                    'whmcs_order' => !empty($r->orderid) ? ($adminBase . '/orders.php?action=view&id=' . (int) $r->orderid) : '',
                ],
            ];
        }

        // Collect Orphan WLS Portal services (present on WLS API, not linked in WHMCS)
        $closedStatuses = ['cancelled', 'canceled', 'terminated', 'fraud'];
        $orphanOpen = [];
        $orphanClosed = [];
        foreach ($portalById as $pid => $pSvc) {
            if (!isset($linkedPortalIds[$pid])) {
                $stNorm = wls_om_normalize_status($pSvc['status'] ?? '');
                $pSvc['is_closed'] = in_array($stNorm, $closedStatuses, true);
                if ($pSvc['is_closed']) {
                    $orphanClosed[] = $pSvc;
                } else {
                    $orphanOpen[] = $pSvc;
                }
            }
        }
        $orphanPortal = array_merge($orphanOpen, $orphanClosed);
        $summary['orphan_portal'] = count($orphanPortal);
        $summary['orphan_open'] = count($orphanOpen);
        $summary['orphan_closed'] = count($orphanClosed);

        echo json_encode([
            'status' => 'success',
            'api' => $apiMeta,
            'summary' => $summary,
            'items' => $items,
            'orphan_portal' => $orphanPortal,
            'all_portal_services' => array_values($portalById),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'sync_vm') {
        $serviceId = (int) ($_POST['service_id'] ?? 0);
        if ($serviceId <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid service ID']);
            exit;
        }
        $params = wls_om_build_service_params($serviceId);
        if (!$params) {
            echo json_encode(['status' => 'error', 'message' => 'Service or active WLS server not found']);
            exit;
        }
        $res = WhiteLabelServices_SyncVMFromAPI($params);
        if (!empty($res['error'])) {
            WlsAuditLog::record($serviceId, 'sync_vm', 'error', (string) $res['error']);
            echo json_encode(['status' => 'error', 'message' => (string) $res['error']]);
            exit;
        }
        WlsAuditLog::record($serviceId, 'sync_vm', 'ok', 'Synced VM data from live WLS API');
        echo json_encode(['status' => 'success', 'message' => 'VM & WLS service synchronized from live API.']);
        exit;
    }

    if ($action === 'check_provision') {
        $serviceId = (int) ($_POST['service_id'] ?? 0);
        if ($serviceId <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid service ID']);
            exit;
        }
        $res = WhiteLabelServices_check_vm_status(['serviceid' => $serviceId]);
        $ok = ($res === 'success' || $res === true || (is_array($res) && !empty($res['success'])));
        $msg = is_string($res) ? $res : (is_array($res) && !empty($res['message']) ? (string) $res['message'] : ($ok ? 'Provisioning check executed.' : 'Provisioning check failed.'));
        if (class_exists('WlsAuditLog')) {
            WlsAuditLog::record($serviceId, 'check_provision', $ok ? 'ok' : 'error', $msg);
        }
        echo json_encode([
            'status' => $ok ? 'success' : 'error',
            'message' => $msg,
        ]);
        exit;
    }

    if ($action === 'link_service') {
        $serviceId = (int) ($_POST['service_id'] ?? 0);
        $wlsServiceId = trim((string) ($_POST['wls_service_id'] ?? ''));
        if ($serviceId <= 0 || !preg_match('/^\d{1,12}$/', $wlsServiceId)) {
            echo json_encode(['status' => 'error', 'message' => 'Valid WHMCS Service ID and numeric WLS Service ID are required.']);
            exit;
        }

        $hosting = Capsule::table('tblhosting as h')
            ->join('tblproducts as p', 'p.id', '=', 'h.packageid')
            ->where('h.id', $serviceId)
            ->where('p.servertype', 'WhiteLabelServices')
            ->select('h.*')
            ->first();
        if (!$hosting) {
            echo json_encode(['status' => 'error', 'message' => 'WhiteLabelServices WHMCS service not found.']);
            exit;
        }

        // Prevent accidental duplicate binding to two active WHMCS services
        $dup = Capsule::table('mod_wls_vps')
            ->where('wls_service_id', $wlsServiceId)
            ->where('id', '!=', $serviceId)
            ->first();
        if ($dup) {
            echo json_encode(['status' => 'error', 'message' => 'WLS Service #' . $wlsServiceId . ' is already linked to WHMCS Service #' . (int) $dup->id . '.']);
            exit;
        }

        $exists = Capsule::table('mod_wls_vps')->where('id', $serviceId)->exists();
        if ($exists) {
            Capsule::table('mod_wls_vps')->where('id', $serviceId)->update([
                'wls_service_id' => $wlsServiceId,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        } else {
            Capsule::table('mod_wls_vps')->insert([
                'id' => $serviceId,
                'wls_service_id' => $wlsServiceId,
                'status' => 'Active',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }

        $params = wls_om_build_service_params($serviceId);
        $syncNote = '';
        if ($params) {
            $syncRes = WhiteLabelServices_SyncVMFromAPI($params);
            if (!empty($syncRes['error'])) {
                $syncNote = ' (Sync warning: ' . $syncRes['error'] . ')';
            }
        }

        WlsAuditLog::record($serviceId, 'link_service', 'ok', 'Linked to WLS #' . $wlsServiceId . $syncNote);
        echo json_encode([
            'status' => 'success',
            'message' => 'WHMCS #' . $serviceId . ' linked to WLS #' . $wlsServiceId . ' and synced' . $syncNote,
        ]);
        exit;
    }

    if ($action === 'unlink_service') {
        $serviceId = (int) ($_POST['service_id'] ?? 0);
        if ($serviceId <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid service ID']);
            exit;
        }
        $oldWlsId = (string) (Capsule::table('mod_wls_vps')->where('id', $serviceId)->value('wls_service_id') ?? '');

        // Remove WLS link mapping so WHMCS automation no longer touches the WLS service
        Capsule::table('mod_wls_vps')->where('id', $serviceId)->delete();

        // Remove any pending WLS provisioning queue entries for this WHMCS service
        try {
            if (Capsule::schema()->hasTable('mod_wls_queue_data')) {
                $qRows = Capsule::table('mod_wls_queue_data')->get(['id', 'data']);
                foreach ($qRows as $qr) {
                    $dec = json_decode((string) ($qr->data ?? ''), true);
                    if (is_array($dec) && (int) ($dec['service_id'] ?? 0) === $serviceId) {
                        Capsule::table('mod_wls_queue_data')->where('id', (int) $qr->id)->delete();
                    }
                }
            }
        } catch (Throwable $e) {
        }

        // Clean legacy WLS_* keys from tblhosting.notes without touching unrelated admin notes
        try {
            $rawNotes = Capsule::table('tblhosting')->where('id', $serviceId)->value('notes');
            if (is_string($rawNotes) && $rawNotes !== '') {
                $decNotes = json_decode($rawNotes, true);
                if (is_array($decNotes)) {
                    foreach (array_keys($decNotes) as $k) {
                        if (stripos((string) $k, 'WLS_') === 0 || in_array($k, ['rebuild_started', 'rebuild_template'], true)) {
                            unset($decNotes[$k]);
                        }
                    }
                    Capsule::table('tblhosting')->where('id', $serviceId)->update([
                        'notes' => empty($decNotes) ? '' : json_encode($decNotes),
                    ]);
                }
            }
        } catch (Throwable $e) {
        }

        if (function_exists('logActivity')) {
            logActivity('WLS Order Manager: Detached WHMCS Service #' . $serviceId . ($oldWlsId !== '' ? (' from WLS Service #' . $oldWlsId) : ''));
        }
        WlsAuditLog::record($serviceId, 'detach_link', 'ok', 'Detached from WLS #' . ($oldWlsId ?: 'none'));

        echo json_encode([
            'status' => 'success',
            'message' => 'WHMCS #' . $serviceId . ' detached from WLS integration' . ($oldWlsId !== '' ? (' (WLS #' . $oldWlsId . ')') : '') . '. Live server untouched.',
        ]);
        exit;
    }

    if ($action === 'audit_log') {
        $serviceId = (int) ($_POST['service_id'] ?? 0);
        echo json_encode([
            'status' => 'success',
            'logs' => $serviceId > 0 ? WlsAuditLog::recentForService($serviceId, 12) : [],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'trigger_create') {
        $serviceId = (int) ($_POST['service_id'] ?? 0);
        if ($serviceId <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid service ID']);
            exit;
        }
        $existingLink = Capsule::table('mod_wls_vps')->where('id', $serviceId)->value('wls_service_id');
        if (!empty($existingLink)) {
            echo json_encode(['status' => 'error', 'message' => 'Service is already linked to WLS #' . $existingLink]);
            exit;
        }
        $params = WhiteLabelServices_BuildModuleParamsFromHostingId($serviceId);
        if (!$params) {
            echo json_encode(['status' => 'error', 'message' => 'Could not build module params for service #' . $serviceId]);
            exit;
        }
        $res = WhiteLabelServices_CreateAccount($params);
        if ($res === 'success') {
            WlsAuditLog::record($serviceId, 'order_create', 'ok', 'Triggered via Order Manager');
            echo json_encode(['status' => 'success', 'message' => 'WLS order created successfully for WHMCS #' . $serviceId]);
        } else {
            WlsAuditLog::record($serviceId, 'order_create', 'error', (string) $res);
            echo json_encode(['status' => 'error', 'message' => (string) $res]);
        }
        exit;
    }

    if ($action === 'renew_wls') {
        $serviceId = (int) ($_POST['service_id'] ?? 0);
        $params = $serviceId > 0 ? WhiteLabelServices_BuildModuleParamsFromHostingId($serviceId) : null;
        if (!$params) {
            echo json_encode(['status' => 'error', 'message' => 'Service not found']);
            exit;
        }
        $res = WhiteLabelServices_Renew($params);
        if ($res === 'success') {
            WlsAuditLog::record($serviceId, 'renew_wls', 'ok', 'Manual renewal sent to WLS via Order Manager');
            echo json_encode(['status' => 'success', 'message' => 'Renewal submitted to WLS for WHMCS #' . $serviceId]);
        } else {
            WlsAuditLog::record($serviceId, 'renew_wls', 'error', (string) $res);
            echo json_encode(['status' => 'error', 'message' => (string) $res]);
        }
        exit;
    }

    if ($action === 'reconcile_status') {
        $serviceId = (int) ($_POST['service_id'] ?? 0);
        $params = $serviceId > 0 ? WhiteLabelServices_BuildModuleParamsFromHostingId($serviceId) : null;
        if (!$params) {
            echo json_encode(['status' => 'error', 'message' => 'Service not found']);
            exit;
        }
        $whmcsStatus = strtolower((string) ($params['status'] ?? ''));
        if ($whmcsStatus === 'suspended') {
            $res = WhiteLabelServices_SuspendAccount($params);
            $actName = 'reconcile_suspend';
        } elseif ($whmcsStatus === 'active') {
            $res = WhiteLabelServices_UnsuspendAccount($params);
            $actName = 'reconcile_unsuspend';
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Status reconciliation supports Active or Suspended services.']);
            exit;
        }
        if ($res === 'success') {
            WlsAuditLog::record($serviceId, $actName, 'ok', 'Aligned WLS power state to WHMCS status (' . $whmcsStatus . ')');
            echo json_encode(['status' => 'success', 'message' => 'WLS status aligned with WHMCS (' . $whmcsStatus . ').']);
        } else {
            WlsAuditLog::record($serviceId, $actName, 'error', (string) $res);
            echo json_encode(['status' => 'error', 'message' => (string) $res]);
        }
        exit;
    }

    if ($action === 'bulk_sync') {
        $rawIds = isset($_POST['service_ids']) ? $_POST['service_ids'] : [];
        if (is_string($rawIds)) {
            $rawIds = array_filter(array_map('trim', explode(',', $rawIds)));
        }
        if (!is_array($rawIds) || empty($rawIds)) {
            echo json_encode(['status' => 'error', 'message' => 'No service IDs selected']);
            exit;
        }
        $ids = array_slice(array_values(array_unique(array_filter(array_map('intval', $rawIds)))), 0, 25);
        $synced = 0;
        $failed = 0;
        $errors = [];
        foreach ($ids as $sid) {
            try {
                $params = WhiteLabelServices_BuildModuleParamsFromHostingId($sid);
                if (!$params) {
                    $failed++;
                    $errors[] = '#' . $sid . ': not found';
                    continue;
                }
                $syncRes = WhiteLabelServices_SyncVMFromAPI($params);
                $ok = is_array($syncRes) && !empty($syncRes['success']);
                if ($ok) {
                    $synced++;
                    WlsAuditLog::record($sid, 'bulk_sync', 'ok', 'Bulk VM sync from Order Manager');
                } else {
                    $failed++;
                    $errDetail = is_array($syncRes) && !empty($syncRes['error']) ? (string) $syncRes['error'] : 'sync failed';
                    $errors[] = '#' . $sid . ': ' . $errDetail;
                    WlsAuditLog::record($sid, 'bulk_sync', 'error', 'Bulk VM sync failed: ' . $errDetail);
                }
            } catch (Throwable $ex) {
                $failed++;
                $errors[] = '#' . $sid . ': ' . $ex->getMessage();
                WlsAuditLog::record($sid, 'bulk_sync', 'error', $ex->getMessage());
            }
        }
        echo json_encode([
            'status' => $synced > 0 || $failed === 0 ? 'success' : 'error',
            'synced' => $synced,
            'failed' => $failed,
            'errors' => $errors,
            'message' => sprintf('Bulk sync finished: %d synced, %d failed.', $synced, $failed),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'bulk_reconcile') {
        $rawIds = isset($_POST['service_ids']) ? $_POST['service_ids'] : [];
        if (is_string($rawIds)) {
            $rawIds = array_filter(array_map('trim', explode(',', $rawIds)));
        }
        if (!is_array($rawIds) || empty($rawIds)) {
            echo json_encode(['status' => 'error', 'message' => 'No service IDs selected']);
            exit;
        }
        $ids = array_slice(array_values(array_unique(array_filter(array_map('intval', $rawIds)))), 0, 25);
        $okCount = 0;
        $failed = 0;
        $skipped = 0;
        $errors = [];
        foreach ($ids as $sid) {
            try {
                $params = WhiteLabelServices_BuildModuleParamsFromHostingId($sid);
                if (!$params) {
                    $failed++;
                    $errors[] = '#' . $sid . ': not found';
                    continue;
                }
                $st = strtolower((string) ($params['status'] ?? ''));
                if ($st === 'suspended') {
                    $res = WhiteLabelServices_SuspendAccount($params);
                    $actName = 'bulk_reconcile_suspend';
                } elseif ($st === 'active') {
                    $res = WhiteLabelServices_UnsuspendAccount($params);
                    $actName = 'bulk_reconcile_unsuspend';
                } else {
                    $skipped++;
                    continue;
                }
                if ($res === 'success') {
                    $okCount++;
                    WlsAuditLog::record($sid, $actName, 'ok', 'Bulk reconcile aligned to ' . $st);
                } else {
                    $failed++;
                    $errors[] = '#' . $sid . ': ' . (string) $res;
                    WlsAuditLog::record($sid, $actName, 'error', (string) $res);
                }
            } catch (Throwable $ex) {
                $failed++;
                $errors[] = '#' . $sid . ': ' . $ex->getMessage();
            }
        }
        echo json_encode([
            'status' => $okCount > 0 || $failed === 0 ? 'success' : 'error',
            'aligned' => $okCount,
            'skipped' => $skipped,
            'failed' => $failed,
            'errors' => $errors,
            'message' => sprintf('Bulk reconcile finished: %d aligned, %d skipped, %d failed.', $okCount, $skipped, $failed),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'import_targets') {
        $clients = Capsule::table('tblclients')
            ->select('id', 'firstname', 'lastname', 'companyname', 'email', 'status')
            ->where('status', '!=', 'Closed')
            ->orderBy('id', 'desc')
            ->limit(250)
            ->get();
        $clientList = [];
        foreach ($clients as $c) {
            $name = trim(((string) $c->firstname) . ' ' . ((string) $c->lastname));
            if ($name === '') {
                $name = (string) ($c->companyname ?: ('Client #' . $c->id));
            }
            $clientList[] = [
                'id' => (int) $c->id,
                'name' => $name,
                'email' => (string) $c->email,
            ];
        }

        $products = Capsule::table('tblproducts')
            ->select('id', 'name', 'configoption1')
            ->where('servertype', 'WhiteLabelServices')
            ->orderBy('id', 'asc')
            ->get();
        $prodList = [];
        foreach ($products as $p) {
            $prodList[] = [
                'id' => (int) $p->id,
                'name' => (string) $p->name,
                'wls_product_id' => (string) ($p->configoption1 ?? ''),
            ];
        }

        echo json_encode([
            'status' => 'success',
            'clients' => $clientList,
            'products' => $prodList,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'import_orphan') {
        $wlsServiceId = wls_sanitize_api_segment($_POST['wls_service_id'] ?? '', true);
        $clientId = (int) ($_POST['client_id'] ?? 0);
        $productId = (int) ($_POST['product_id'] ?? 0);
        $domain = trim((string) ($_POST['domain'] ?? ''));
        $amount = max(0.0, (float) ($_POST['amount'] ?? 0));
        $billingCycle = trim((string) ($_POST['billingcycle'] ?? 'Monthly'));
        $nextDue = trim((string) ($_POST['nextduedate'] ?? ''));

        if ($wlsServiceId === '' || $clientId <= 0 || $productId <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'WLS Service ID, Client, and Product are required.']);
            exit;
        }
        $allowedCycles = ['Monthly', 'Quarterly', 'Semi-Annually', 'Annually', 'Biennially', 'Triennially', 'Free Account', 'One Time'];
        if (!in_array($billingCycle, $allowedCycles, true)) {
            $billingCycle = 'Monthly';
        }
        if ($nextDue === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $nextDue)) {
            $nextDue = date('Y-m-d', strtotime('+1 month'));
        }

        $clientRow = Capsule::table('tblclients')->where('id', $clientId)->first();
        if (!$clientRow) {
            echo json_encode(['status' => 'error', 'message' => 'Selected WHMCS client not found.']);
            exit;
        }
        $productRow = Capsule::table('tblproducts')
            ->where('id', $productId)
            ->where('servertype', 'WhiteLabelServices')
            ->first();
        if (!$productRow) {
            echo json_encode(['status' => 'error', 'message' => 'Selected WHMCS product is not a WhiteLabelServices product.']);
            exit;
        }

        WLSTokenManager::ensureTablesExist();
        $alreadyLinked = Capsule::table('mod_wls_vps')->where('wls_service_id', $wlsServiceId)->first();
        if ($alreadyLinked) {
            echo json_encode(['status' => 'error', 'message' => 'WLS #' . $wlsServiceId . ' is already linked to WHMCS #' . $alreadyLinked->id]);
            exit;
        }

        $serverParams = wls_om_get_server_params();
        $serverId = $serverParams ? (int) $serverParams['serverid'] : 0;

        // Guard: never import an already Cancelled / Terminated / Fraud WLS service as Active in WHMCS
        if ($serverParams) {
            $chkTok = WLSTokenManager::getToken($serverParams);
            if ($chkTok) {
                $chkApi = WhiteLabelServices_getApiBaseUrl($serverParams);
                $chkRes = WhiteLabelServices_ApiRequestWithTokenRefresh(
                    $chkApi . '/api/service/' . rawurlencode($wlsServiceId),
                    $chkTok,
                    $serverParams,
                    'GET',
                    null
                );
                $liveStatus = '';
                if (is_array($chkRes)) {
                    $liveStatus = (string) ($chkRes['service']['status'] ?? $chkRes['status'] ?? '');
                }
                if (in_array(wls_om_normalize_status($liveStatus), ['cancelled', 'terminated', 'fraud'], true)) {
                    echo json_encode(['status' => 'error', 'message' => 'WLS #' . $wlsServiceId . ' is already ' . $liveStatus . ' and cannot be imported as an Active WHMCS service.']);
                    exit;
                }
            }
        }

        $paymentMethod = Capsule::table('tblpaymentgateways')->where('setting', 'visible')->where('value', 'on')->value('gateway');
        if (!$paymentMethod) {
            $paymentMethod = Capsule::table('tblpaymentgateways')->value('gateway') ?: 'banktransfer';
        }

        $today = date('Y-m-d');
        $newServiceId = (int) Capsule::table('tblhosting')->insertGetId([
            'userid' => $clientId,
            'orderid' => 0,
            'packageid' => $productId,
            'server' => $serverId,
            'regdate' => $today,
            'domain' => substr($domain !== '' ? $domain : ('vps-' . $wlsServiceId . '.local'), 0, 255),
            'paymentmethod' => (string) $paymentMethod,
            'firstpaymentamount' => $amount,
            'amount' => $amount,
            'billingcycle' => $billingCycle,
            'nextduedate' => $nextDue,
            'nextinvoicedate' => $nextDue,
            'domainstatus' => 'Active',
            'username' => '',
            'password' => '',
            'notes' => 'Imported from Orphan WLS Service #' . $wlsServiceId . ' via WLS Order Manager on ' . date('Y-m-d H:i:s'),
        ]);

        Capsule::table('mod_wls_vps')->insert([
            'id' => $newServiceId,
            'wls_service_id' => $wlsServiceId,
            'vm_status' => 'pending',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $syncOk = false;
        $params = WhiteLabelServices_BuildModuleParamsFromHostingId($newServiceId);
        if ($params) {
            $syncRes = WhiteLabelServices_SyncVMFromAPI($params);
            $syncOk = is_array($syncRes) && !empty($syncRes['success']);
        }

        WlsAuditLog::record($newServiceId, 'import_orphan', 'ok', 'Imported WLS #' . $wlsServiceId . ' for client #' . $clientId . ' (sync=' . ($syncOk ? 'ok' : 'pending') . ')');

        echo json_encode([
            'status' => 'success',
            'service_id' => $newServiceId,
            'synced' => $syncOk,
            'message' => 'Imported WLS #' . $wlsServiceId . ' as WHMCS Service #' . $newServiceId . ($syncOk ? ' and synced VM data.' : '.'),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'cancel_orphan') {
        $wlsServiceId = wls_sanitize_api_segment($_POST['wls_service_id'] ?? '', true);
        $immediate = !empty($_POST['immediate']) && $_POST['immediate'] !== '0' && $_POST['immediate'] !== 'false';
        if ($wlsServiceId === '') {
            echo json_encode(['status' => 'error', 'message' => 'Valid numeric WLS Service ID is required.']);
            exit;
        }
        $linked = Capsule::table('mod_wls_vps')->where('wls_service_id', $wlsServiceId)->first();
        if ($linked) {
            echo json_encode(['status' => 'error', 'message' => 'WLS #' . $wlsServiceId . ' is linked to WHMCS #' . $linked->id . '. Cancel it from WHMCS or Cancellations instead.']);
            exit;
        }
        $serverParams = wls_om_get_server_params();
        if (!$serverParams) {
            echo json_encode(['status' => 'error', 'message' => 'No active WLS server configured.']);
            exit;
        }
        $token = WLSTokenManager::getToken($serverParams);
        if (!$token) {
            echo json_encode(['status' => 'error', 'message' => 'Failed to authenticate with WLS Portal API.']);
            exit;
        }
        $apiBase = WhiteLabelServices_getApiBaseUrl($serverParams);

        // Guard: check live portal status first — never send cancellation for already Cancelled/Terminated/Fraud services
        $chkRes = WhiteLabelServices_ApiRequestWithTokenRefresh(
            $apiBase . '/api/service/' . rawurlencode($wlsServiceId),
            $token,
            $serverParams,
            'GET',
            null
        );
        if (is_array($chkRes)) {
            $svcObj = is_array($chkRes['service'] ?? null) ? $chkRes['service'] : $chkRes;
            $liveStatus = (string) ($svcObj['status'] ?? '');
            $liveNorm = wls_om_normalize_status($liveStatus);
            if (in_array($liveNorm, ['cancelled', 'terminated', 'fraud'], true)) {
                echo json_encode(['status' => 'error', 'message' => 'WLS #' . $wlsServiceId . ' is already ' . ($liveStatus ?: 'closed') . '. No cancellation request is needed.']);
                exit;
            }
            if (!empty($svcObj['cancellation_request'])) {
                echo json_encode(['status' => 'error', 'message' => 'A cancellation request already exists for WLS #' . $wlsServiceId . '.']);
                exit;
            }
        }

        $payload = [
            'id' => (int) $wlsServiceId,
            'immediate' => $immediate ? 1 : 0,
            'reason' => 'Orphan service cancelled by reseller admin via WLS Order Manager',
        ];
        $cancelUrl = $apiBase . '/api/service/' . rawurlencode($wlsServiceId) . '/cancel';
        $call = WhiteLabelServices_ApiCall($cancelUrl, $token, 'POST', $payload, 'cancel_orphan');
        if ((int) ($call['http_code'] ?? 0) === 401 || WhiteLabelServices_IsApiAuthErrorResponse($call['body'] ?? null)) {
            WLSTokenManager::clearToken((int) $serverParams['serverid']);
            $freshTok = WLSTokenManager::getToken($serverParams, true);
            if ($freshTok) {
                $call = WhiteLabelServices_ApiCall($cancelUrl, $freshTok, 'POST', $payload, 'cancel_orphan');
            }
        }
        if (empty($call['ok'])) {
            $errMsg = !empty($call['api_error'])
                ? (string) $call['api_error']
                : (!empty($call['curl_error']) ? (string) $call['curl_error'] : ('Failed to cancel WLS #' . $wlsServiceId . ' (HTTP ' . (int) ($call['http_code'] ?? 0) . ')'));
            WlsAuditLog::record(0, 'cancel_orphan', 'error', 'WLS #' . $wlsServiceId . ': ' . $errMsg);
            echo json_encode(['status' => 'error', 'message' => $errMsg]);
            exit;
        }
        WlsAuditLog::record(0, 'cancel_orphan', 'ok', 'Cancelled orphan WLS #' . $wlsServiceId . ' (' . ($immediate ? 'immediate' : 'end_of_period') . ')');
        echo json_encode([
            'status' => 'success',
            'message' => 'Cancellation submitted for orphan WLS #' . $wlsServiceId . '.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode(['status' => 'error', 'message' => 'Unknown action']);
} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
