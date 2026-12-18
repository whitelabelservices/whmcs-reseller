<?php

if (!defined('CLIENTAREA')) {
    define('CLIENTAREA', true);
}

$whmcsRoot = dirname(__DIR__, 3);
if (!is_file($whmcsRoot . DIRECTORY_SEPARATOR . 'init.php')) {
    http_response_code(500);
    echo 'WHMCS init.php not found';
    exit;
}

chdir($whmcsRoot);
require_once $whmcsRoot . DIRECTORY_SEPARATOR . 'init.php';
require_once __DIR__ . '/lib/wls_client_auth.php';

header('Cache-Control: no-store, no-cache, must-revalidate, private');
header('Pragma: no-cache');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');

try {
    $serviceId = (int) ($_GET['serviceid'] ?? 0);
    if ($serviceId <= 0) {
        http_response_code(400);
        throw new RuntimeException('Invalid service ID');
    }

    wls_assert_client_owns_wls_service($serviceId, true);

    $params = WhiteLabelServices_BuildModuleParamsFromHostingId($serviceId);
    if (!$params) {
        http_response_code(404);
        throw new RuntimeException('Service not found');
    }

    if (class_exists('WlsFeaturePolicy') && !WlsFeaturePolicy::isAllowed('can_console', (int) ($params['packageid'] ?? 0))) {
        http_response_code(403);
        throw new RuntimeException('Console access is disabled for this plan');
    }

    if (class_exists('WLSTokenManager')) {
        $vps = WLSTokenManager::getVPSDetails($serviceId);
        if ($vps) {
            $vmStatusNorm = strtolower(trim((string) ($vps->vm_status ?? '')));
            $vmIsRunning = ($vmStatusNorm === 'running') || ($vmStatusNorm === '' && !empty($vps->vm_powered));
            if (!$vmIsRunning) {
                http_response_code(409);
                throw new RuntimeException('Server is currently stopped. Please start the server before opening the console.');
            }
        }
    }

    WhiteLabelServices_renderConsolePage($params);
} catch (Throwable $e) {
    while (ob_get_level()) {
        ob_end_clean();
    }
    header('Cache-Control: no-store, no-cache, must-revalidate, private');
    header('Referrer-Policy: no-referrer');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; frame-ancestors 'self'");
    header('Content-Type: text/html; charset=utf-8');
    if (http_response_code() === 200) {
        http_response_code(403);
    }
    if (function_exists('WLS_debugLog')) {
        WLS_debugLog('Console access error: ' . (string) $e->getMessage());
    }
    $safePublicErrors = [
        'Invalid service ID',
        'Authentication required',
        'Insufficient permissions to manage products',
        'Service not found or access denied',
        'Service is not active',
        'Service not found',
        'Console access is disabled for this plan',
        'Server is currently stopped. Please start the server before opening the console.',
    ];
    $publicMsg = in_array((string) $e->getMessage(), $safePublicErrors, true)
        ? (string) $e->getMessage()
        : 'Console is currently unavailable. Please retry or contact support.';
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Console</title></head>'
        . '<body style="font-family:sans-serif;padding:2rem;background:#0f172a;color:#e2e8f0;">'
        . '<h2>Console unavailable</h2><p>' . htmlspecialchars($publicMsg, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p></body></html>';
}
