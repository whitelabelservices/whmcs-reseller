<?php

header('Content-Type: application/json; charset=utf-8');

if (empty($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest') {
    http_response_code(403);
    die(json_encode(['status' => 'error', 'message' => 'Direct access not allowed']));
}

require_once dirname(__DIR__) . '/includes/wls_bootstrap.php';

$whmcsRoot = wls_find_whmcs_root_dir(__DIR__);
$initPath = $whmcsRoot ? ($whmcsRoot . DIRECTORY_SEPARATOR . 'init.php') : '';

if ($whmcsRoot === null || !is_file($initPath)) {
    http_response_code(500);
    die(json_encode(['status' => 'error', 'message' => 'WHMCS not found']));
}

require $initPath;

use WHMCS\Database\Capsule;

wls_require_admin(true);
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

require_once dirname(dirname(__DIR__)) . '/lib/TokenManager.php';

try {
    $server = Capsule::table('tblservers')
        ->where('type', 'WhiteLabelServices')
        ->where('disabled', 0)
        ->orderBy('active', 'desc')
        ->first();

    if (!$server) {
        throw new Exception("Aktif WLS sunucusu bulunamadı.");
    }

    $params = [
        'serverhostname' => $server->hostname,
        'serverusername' => $server->username,
        'serverpassword' => decrypt($server->password),
        'serverid' => $server->id
    ];

    $token = WLSTokenManager::getToken($params);
    if (!$token) {
        throw new Exception("API token alınamadı.");
    }
    $apiBaseUrl = WLSTokenManager::getApiBaseUrl();

    $invoicesData = wls_api_call($apiBaseUrl . '/api/invoice', $token);

    $invoices = [];
    if (isset($invoicesData['invoices']) && is_array($invoicesData['invoices'])) {
        $count = 0;
        foreach ($invoicesData['invoices'] as $inv) {
            if ($count >= 10) break;
            $invoices[] = [
                'id' => $inv['id'] ?? $inv['invoice_id'] ?? '-',
                'total' => ($inv['total'] ?? '0') . ' ' . ($inv['currency'] ?? 'USD'),
                'status' => $inv['status'] ?? 'Unknown',
                'date' => $inv['date'] ?? $inv['created_at'] ?? '-'
            ];
            $count++;
        }
    }

    $endpointUrl = 'https://' . preg_replace('#^https?://#i', '', rtrim((string) $server->hostname, '/'));
    echo json_encode(['status' => 'success', 'invoices' => $invoices, 'endpoint_url' => $endpointUrl]);

} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

function wls_api_call($url, $token) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    WlsTelemetry::applyCurlHeaders($ch, ['Authorization: Bearer ' . $token, 'Accept: application/json'], 'admin_invoices');
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    if (defined('CURLPROTO_HTTPS')) { curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS); }

    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

    $response = curl_exec($ch);
    $errno = curl_errno($ch);
    $error = curl_error($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($errno) throw new Exception("API connection failed: $error");
    if ($httpCode >= 400) throw new Exception("API Error ($httpCode)");

    return json_decode($response, true) ?: [];
}
