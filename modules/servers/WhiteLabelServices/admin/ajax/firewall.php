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

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, private');

wls_require_admin(true);
wls_require_admin_csrf(true);
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

use WHMCS\Database\Capsule;

require_once dirname(__DIR__, 2) . '/WhiteLabelServices.php';
require_once dirname(__DIR__, 2) . '/lib/WlsCloudFirewall.php';

function wls_fw_admin_build_service_map() {
    $map = [];
    try {
        $rows = Capsule::table('mod_wls_vps as v')
            ->leftJoin('tblhosting as h', 'h.id', '=', 'v.id')
            ->leftJoin('tblclients as c', 'c.id', '=', 'h.userid')
            ->whereNotNull('v.wls_service_id')
            ->where('v.wls_service_id', '>', 0)
            ->select(
                'v.id as whmcs_service_id',
                'v.wls_service_id',
                'h.userid',
                'h.domain',
                'h.domainstatus',
                'c.firstname',
                'c.lastname',
                'c.companyname'
            )
            ->get();
        foreach ($rows as $r) {
            $clientName = trim(((string) ($r->firstname ?? '')) . ' ' . ((string) ($r->lastname ?? '')));
            if (!empty($r->companyname)) {
                $clientName .= ($clientName !== '' ? ' (' . $r->companyname . ')' : $r->companyname);
            }
            $map[(int) $r->wls_service_id] = [
                'whmcs_service_id' => (int) $r->whmcs_service_id,
                'whmcs_userid' => (int) ($r->userid ?? 0),
                'whmcs_domain' => (string) ($r->domain ?? ''),
                'whmcs_status' => (string) ($r->domainstatus ?? ''),
                'client_name' => $clientName,
            ];
        }
    } catch (Throwable $e) {
    }
    return $map;
}

function wls_fw_admin_ownership_map() {
    WlsCloudFirewall::ensureTable();
    $map = [];
    try {
        $rows = Capsule::table(WlsCloudFirewall::TABLE_GROUPS)->get();
        foreach ($rows as $r) {
            $map[(int) $r->wls_group_id] = [
                'whmcs_service_id' => (int) $r->whmcs_service_id,
                'whmcs_userid' => (int) $r->whmcs_userid,
                'template' => (string) ($r->template ?? ''),
            ];
        }
    } catch (Throwable $e) {
    }
    return $map;
}

try {
    $action = trim((string) ($_POST['action'] ?? $_GET['action'] ?? 'overview'));
    $sp = WlsCloudFirewall::resolveServerParams([]);
    $adminIpInfo = WlsCloudFirewall::detectClientIp();

    if ($action === 'overview') {
        $metaRes = WlsCloudFirewall::getMeta($sp);
        $grpRes = WlsCloudFirewall::listGroups($sp);
        $srvRes = WlsCloudFirewall::listServers($sp);

        if (!$grpRes['ok']) {
            echo json_encode(['status' => 'error', 'message' => $grpRes['error'] ?: 'Failed to load firewall groups']);
            exit;
        }

        $svcMap = wls_fw_admin_build_service_map();
        $ownMap = wls_fw_admin_ownership_map();

        $groups = isset($grpRes['data']['groups']) && is_array($grpRes['data']['groups']) ? $grpRes['data']['groups'] : [];
        foreach ($groups as &$g) {
            $gid = (int) ($g['id'] ?? 0);
            $g['whmcs_owner'] = $ownMap[$gid] ?? null;
        }
        unset($g);

        $servers = ($srvRes['ok'] && isset($srvRes['data']['servers']) && is_array($srvRes['data']['servers']))
            ? $srvRes['data']['servers']
            : [];
        foreach ($servers as &$s) {
            $wsid = (int) ($s['service_id'] ?? 0);
            $s['whmcs'] = $svcMap[$wsid] ?? null;
        }
        unset($s);

        echo json_encode([
            'status' => 'success',
            'admin_ip' => $adminIpInfo['ip'],
            'admin_family' => $adminIpInfo['family'],
            'meta' => $metaRes['ok'] ? $metaRes['data'] : null,
            'groups' => $groups,
            'can_create' => !empty($grpRes['data']['can_create']),
            'stats' => $grpRes['data']['stats'] ?? ['groups' => count($groups), 'rules' => 0, 'linked' => 0, 'unprotected' => 0],
            'limits' => $grpRes['data']['limits'] ?? ['max_groups' => 50, 'max_rules' => 50, 'max_links' => 200],
            'servers' => $servers,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'group_detail') {
        $gid = (int) ($_POST['group_id'] ?? 0);
        $res = WlsCloudFirewall::getGroup($sp, $gid);
        if (!$res['ok']) {
            echo json_encode(['status' => 'error', 'message' => $res['error']]);
            exit;
        }
        $svcMap = wls_fw_admin_build_service_map();
        $ownMap = wls_fw_admin_ownership_map();
        $g = $res['data']['group'] ?? [];
        if (isset($g['links']) && is_array($g['links'])) {
            foreach ($g['links'] as &$lk) {
                $lk['whmcs'] = $svcMap[(int) ($lk['service_id'] ?? 0)] ?? null;
            }
            unset($lk);
        }
        if (isset($g['candidates']) && is_array($g['candidates'])) {
            foreach ($g['candidates'] as &$cd) {
                $cd['whmcs'] = $svcMap[(int) ($cd['service_id'] ?? 0)] ?? null;
            }
            unset($cd);
        }
        $g['whmcs_owner'] = $ownMap[$gid] ?? null;

        echo json_encode(['status' => 'success', 'group' => $g], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'create_group') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $desc = trim((string) ($_POST['description'] ?? ''));
        $tpl = trim((string) ($_POST['template'] ?? 'basic'));
        $res = WlsCloudFirewall::createGroup($sp, $name, $desc, $tpl);
        if (!$res['ok']) {
            echo json_encode(['status' => 'error', 'code' => $res['error_code'], 'message' => $res['error']]);
            exit;
        }
        echo json_encode([
            'status' => 'success',
            'message' => (string) ($res['data']['message'] ?? 'Group created.'),
            'group' => $res['data']['group'] ?? null,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'update_group') {
        $gid = (int) ($_POST['group_id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $desc = array_key_exists('description', $_POST) ? trim((string) $_POST['description']) : null;
        $res = WlsCloudFirewall::updateGroup($sp, $gid, $name, $desc);
        if (!$res['ok']) {
            echo json_encode(['status' => 'error', 'code' => $res['error_code'], 'message' => $res['error']]);
            exit;
        }
        echo json_encode([
            'status' => 'success',
            'message' => (string) ($res['data']['message'] ?? 'Group updated.'),
            'group' => $res['data']['group'] ?? null,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'delete_group') {
        $gid = (int) ($_POST['group_id'] ?? 0);
        $res = WlsCloudFirewall::deleteGroup($sp, $gid);
        if (!$res['ok']) {
            echo json_encode(['status' => 'error', 'code' => $res['error_code'], 'message' => $res['error']]);
            exit;
        }
        echo json_encode([
            'status' => 'success',
            'message' => (string) ($res['data']['message'] ?? 'Group deleted.'),
            'queued' => !empty($res['data']['queued']),
            'detached_links' => (int) ($res['data']['detached_links'] ?? 0),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'add_rule') {
        $gid = (int) ($_POST['group_id'] ?? 0);
        $family = ((int) ($_POST['family'] ?? 4) === 6) ? 6 : 4;
        $sourceType = strtolower(trim((string) ($_POST['source_type'] ?? 'any')));
        if (!in_array($sourceType, ['any', 'myip', 'cidr'], true)) {
            $sourceType = 'any';
        }
        $source = trim((string) ($_POST['source'] ?? ''));

        if ($sourceType === 'myip') {
            if ($adminIpInfo['ip'] === '') {
                echo json_encode(['status' => 'error', 'message' => 'Could not detect your browser IP address.']);
                exit;
            }
            if ($adminIpInfo['family'] !== $family) {
                echo json_encode(['status' => 'error', 'message' => 'Your browser IP family does not match the selected rule IPv4/IPv6 family.']);
                exit;
            }
            $sourceType = 'cidr';
            $source = $adminIpInfo['ip'] . ($family === 6 ? '/128' : '/32');
        }

        $res = WlsCloudFirewall::addRule($sp, $gid, [
            'family' => $family,
            'preset' => $_POST['preset'] ?? '',
            'port' => $_POST['port'] ?? '',
            'source_type' => $sourceType,
            'source' => $source,
            'note' => $_POST['note'] ?? '',
        ]);
        if (!$res['ok']) {
            echo json_encode(['status' => 'error', 'code' => $res['error_code'], 'message' => $res['error']]);
            exit;
        }
        echo json_encode([
            'status' => 'success',
            'message' => (string) ($res['data']['message'] ?? 'Rule added.'),
            'rule' => $res['data']['rule'] ?? null,
            'smtp_warning' => !empty($res['data']['smtp_warning']),
            'queued' => !empty($res['data']['queued']),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'delete_rule') {
        $gid = (int) ($_POST['group_id'] ?? 0);
        $rid = (int) ($_POST['rule_id'] ?? 0);
        $res = WlsCloudFirewall::deleteRule($sp, $gid, $rid);
        if (!$res['ok']) {
            echo json_encode(['status' => 'error', 'code' => $res['error_code'], 'message' => $res['error']]);
            exit;
        }
        echo json_encode([
            'status' => 'success',
            'message' => (string) ($res['data']['message'] ?? 'Rule deleted.'),
            'queued' => !empty($res['data']['queued']),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'attach_server') {
        $gid = (int) ($_POST['group_id'] ?? 0);
        $wsid = (int) ($_POST['wls_service_id'] ?? 0);
        $res = WlsCloudFirewall::attachServer($sp, $gid, $wsid);
        if (!$res['ok']) {
            echo json_encode(['status' => 'error', 'code' => $res['error_code'], 'message' => $res['error']]);
            exit;
        }
        $svcMap = wls_fw_admin_build_service_map();
        if (isset($svcMap[$wsid])) {
            $whSid = (int) $svcMap[$wsid]['whmcs_service_id'];
            // Clear stale client ownership if server moved to a different group
            try {
                Capsule::table(WlsCloudFirewall::TABLE_GROUPS)
                    ->where('whmcs_service_id', $whSid)
                    ->where('wls_group_id', '!=', $gid)
                    ->delete();
            } catch (Throwable $e) {
            }
            WlsAuditLog::record($whSid, 'firewall_attach', 'ok', 'Admin attached group #' . $gid, 'admin');
        }
        echo json_encode([
            'status' => 'success',
            'message' => (string) ($res['data']['message'] ?? 'Server attached.'),
            'state' => (string) ($res['data']['state'] ?? 'active'),
            'queued' => !empty($res['data']['queued']),
            'already_linked' => !empty($res['data']['already_linked']),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'detach_server') {
        $gid = (int) ($_POST['group_id'] ?? 0);
        $wsid = (int) ($_POST['wls_service_id'] ?? 0);
        $res = WlsCloudFirewall::detachServer($sp, $gid, $wsid);
        if (!$res['ok']) {
            echo json_encode(['status' => 'error', 'code' => $res['error_code'], 'message' => $res['error']]);
            exit;
        }
        $svcMap = wls_fw_admin_build_service_map();
        if (isset($svcMap[$wsid])) {
            $whSid = (int) $svcMap[$wsid]['whmcs_service_id'];
            try {
                Capsule::table(WlsCloudFirewall::TABLE_GROUPS)
                    ->where('whmcs_service_id', $whSid)
                    ->where('wls_group_id', $gid)
                    ->delete();
            } catch (Throwable $e) {
            }
            WlsAuditLog::record($whSid, 'firewall_detach', 'ok', 'Admin detached group #' . $gid, 'admin');
        }
        echo json_encode([
            'status' => 'success',
            'message' => (string) ($res['data']['message'] ?? 'Server detached.'),
            'queued' => !empty($res['data']['queued']),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'reapply_server') {
        $gid = (int) ($_POST['group_id'] ?? 0);
        $wsid = (int) ($_POST['wls_service_id'] ?? 0);
        $res = WlsCloudFirewall::reapplyServer($sp, $gid, $wsid);
        if (!$res['ok']) {
            echo json_encode(['status' => 'error', 'code' => $res['error_code'], 'message' => $res['error']]);
            exit;
        }
        $svcMap = wls_fw_admin_build_service_map();
        if (isset($svcMap[$wsid])) {
            WlsAuditLog::record($svcMap[$wsid]['whmcs_service_id'], 'firewall_reapply', 'ok', 'Admin reapplied group #' . $gid, 'admin');
        }
        echo json_encode([
            'status' => 'success',
            'message' => (string) ($res['data']['message'] ?? 'Firewall reapplied.'),
            'state' => (string) ($res['data']['state'] ?? 'active'),
            'queued' => !empty($res['data']['queued']),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'create_attach') {
        $wsid = (int) ($_POST['wls_service_id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $tpl = trim((string) ($_POST['template'] ?? 'basic'));
        $res = WlsCloudFirewall::createAndAttach($sp, $wsid, $name, $tpl);
        if (!$res['ok']) {
            echo json_encode(['status' => 'error', 'code' => $res['error_code'], 'message' => $res['error']]);
            exit;
        }
        $svcMap = wls_fw_admin_build_service_map();
        $newGid = (int) ($res['data']['group_id'] ?? 0);
        if (isset($svcMap[$wsid])) {
            WlsAuditLog::record($svcMap[$wsid]['whmcs_service_id'], 'firewall_enable', 'ok', 'Admin quick-protected with group #' . $newGid . ' (' . $tpl . ')', 'admin');
        }
        echo json_encode([
            'status' => 'success',
            'message' => (string) ($res['data']['message'] ?? 'Group created and attached.'),
            'group_id' => $newGid,
            'state' => (string) ($res['data']['state'] ?? 'active'),
            'queued' => !empty($res['data']['queued']),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode(['status' => 'error', 'message' => 'Unknown action']);
} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
