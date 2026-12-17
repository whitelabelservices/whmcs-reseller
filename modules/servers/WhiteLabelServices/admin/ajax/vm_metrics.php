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
require_once dirname(__DIR__, 2) . '/lib/WlsVmMetrics.php';

try {
    $serviceId = (int) ($_POST['service_id'] ?? $_GET['service_id'] ?? 0);
    if ($serviceId <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Valid service_id is required']);
        exit;
    }
    $timeframe = WlsVmMetrics::sanitizeTimeframe($_POST['timeframe'] ?? $_GET['timeframe'] ?? 'hour');
    $cf = WlsVmMetrics::sanitizeCf($_POST['cf'] ?? $_GET['cf'] ?? 'AVERAGE');

    $params = WhiteLabelServices_BuildModuleParamsFromHostingId($serviceId);
    if (!$params) {
        echo json_encode(['status' => 'error', 'message' => 'WLS service #' . $serviceId . ' not found']);
        exit;
    }

    $data = WlsVmMetrics::fetchMetrics($params, $timeframe, $cf, true);
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }

    if (empty($data['ok'])) {
        echo json_encode([
            'status' => 'error',
            'message' => (string) ($data['error'] ?? 'Could not load VM performance metrics'),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode([
        'status' => 'success',
        'data' => $data,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}
