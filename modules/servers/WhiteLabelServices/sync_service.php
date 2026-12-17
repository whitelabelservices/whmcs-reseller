<?php

if (!defined('CLIENTAREA')) {
    define('CLIENTAREA', true);
}

$whmcsRoot = dirname(__DIR__, 3);
if (!is_file($whmcsRoot . DIRECTORY_SEPARATOR . 'init.php')) {
    http_response_code(500);
    exit('WHMCS init.php not found');
}

require_once $whmcsRoot . DIRECTORY_SEPARATOR . 'init.php';
require_once __DIR__ . '/lib/wls_client_auth.php';
require_once __DIR__ . '/admin/includes/wls_bootstrap.php';

header('Cache-Control: no-store, no-cache, must-revalidate, private');
header('X-Content-Type-Options: nosniff');

$serviceId = 0;
$baseUrl = wls_get_system_url();
$clientAreaBase = ($baseUrl !== '' ? $baseUrl : '') . '/clientarea.php';

try {
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
        http_response_code(405);
        throw new Exception('Method not allowed');
    }

    if (!wls_verify_client_csrf()) {
        http_response_code(403);
        throw new Exception('Invalid security token');
    }

    $serviceId = isset($_POST['serviceid']) ? (int) $_POST['serviceid'] : 0;
    if ($serviceId <= 0) {
        http_response_code(400);
        throw new Exception('Invalid service ID');
    }

    $vpsDetails = wls_assert_client_owns_wls_service($serviceId, true);
    if (!$vpsDetails || empty($vpsDetails->wls_service_id)) {
        throw new Exception('Service not found');
    }

    $params = WhiteLabelServices_BuildModuleParamsFromHostingId($serviceId);
    if (!$params) {
        throw new Exception('Failed to load service configuration');
    }

    $ok = WhiteLabelServices_SyncVMFromAPI($params);
    if ($ok !== true && $ok !== 'success') {
        throw new Exception(is_string($ok) ? $ok : 'Failed to synchronize VM data');
    }

    header('Location: ' . $clientAreaBase . '?action=productdetails&id=' . $serviceId . '&success=1&message=' . rawurlencode('Service synchronized successfully'));
    exit;
} catch (Throwable $e) {
    logActivity('WLS Sync Error: ' . $e->getMessage());
    $redirectId = $serviceId > 0 ? $serviceId : (int) ($_POST['serviceid'] ?? 0);
    if ($redirectId > 0) {
        header('Location: ' . $clientAreaBase . '?action=productdetails&id=' . $redirectId . '&error=1&message=' . rawurlencode($e->getMessage()));
        exit;
    }
    if (http_response_code() === 200) {
        http_response_code(400);
    }
    echo wls_e($e->getMessage());
}
