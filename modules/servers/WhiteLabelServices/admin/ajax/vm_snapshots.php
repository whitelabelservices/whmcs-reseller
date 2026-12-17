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

$modulePath = dirname(__DIR__, 2) . '/WhiteLabelServices.php';
if (is_file($modulePath) && !function_exists('WhiteLabelServices_MetaData')) {
    require_once $modulePath;
}
require_once dirname(__DIR__, 2) . '/lib/WlsVmSnapshots.php';

try {
    $action = trim((string) ($_POST['action'] ?? 'list'));
    $serviceId = (int) ($_POST['service_id'] ?? 0);
    if ($serviceId <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Valid service_id is required']);
        exit;
    }

    if ($action === 'task_status') {
        $taskId = (string) ($_POST['task_id'] ?? '');
        $res = WlsVmSnapshots::getTaskStatus($serviceId, $taskId);
        echo json_encode([
            'status' => !empty($res['ok']) ? 'success' : 'error',
            'data' => $res,
            'message' => (string) ($res['error'] ?? ''),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $params = WhiteLabelServices_BuildModuleParamsFromHostingId($serviceId);
    if (!$params) {
        echo json_encode(['status' => 'error', 'message' => 'WLS service #' . $serviceId . ' not found']);
        exit;
    }

    if ($action === 'list') {
        $force = !empty($_POST['force']) && $_POST['force'] !== '0';
        $res = WlsVmSnapshots::listSnapshots($params, true, $force);
        echo json_encode([
            'status' => !empty($res['ok']) ? 'success' : 'error',
            'data' => $res,
            'message' => (string) ($res['error'] ?? ''),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'create') {
        $snapName = (string) ($_POST['snapname'] ?? '');
        $desc = (string) ($_POST['description'] ?? '');
        $vmstate = !empty($_POST['vmstate']) && $_POST['vmstate'] !== '0' && $_POST['vmstate'] !== 'false';
        $res = WlsVmSnapshots::createSnapshot($params, $snapName, $desc, $vmstate, true);
        echo json_encode([
            'status' => !empty($res['ok']) ? 'success' : 'error',
            'data' => $res,
            'message' => (string) ($res['message'] ?? $res['error'] ?? ''),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'rollback') {
        $snapName = (string) ($_POST['snapname'] ?? '');
        $res = WlsVmSnapshots::rollbackSnapshot($params, $snapName, true);
        echo json_encode([
            'status' => !empty($res['ok']) ? 'success' : 'error',
            'data' => $res,
            'message' => (string) ($res['message'] ?? $res['error'] ?? ''),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'delete') {
        $snapName = (string) ($_POST['snapname'] ?? '');
        $res = WlsVmSnapshots::deleteSnapshot($params, $snapName, true);
        echo json_encode([
            'status' => !empty($res['ok']) ? 'success' : 'error',
            'data' => $res,
            'message' => (string) ($res['message'] ?? $res['error'] ?? ''),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode(['status' => 'error', 'message' => 'Unknown snapshot action']);
} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
