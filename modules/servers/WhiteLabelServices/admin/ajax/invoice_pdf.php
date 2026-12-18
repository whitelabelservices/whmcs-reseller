<?php


require_once dirname(__DIR__) . '/includes/wls_bootstrap.php';

$whmcsRoot = wls_find_whmcs_root_dir(__DIR__);
$initPath = $whmcsRoot ? ($whmcsRoot . DIRECTORY_SEPARATOR . 'init.php') : '';

if ($whmcsRoot === null || !is_file($initPath)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    die('WHMCS not found');
}

require $initPath;

use WHMCS\Database\Capsule;

wls_require_admin(false);

require_once dirname(dirname(__DIR__)) . '/lib/TokenManager.php';
require_once dirname(dirname(__DIR__)) . '/lib/WlsTelemetry.php';

$invoiceId = wls_sanitize_api_segment($_GET['id'] ?? '', true);
if ($invoiceId === '') {
    http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');
    die('Invalid invoice ID');
}

try {
    $server = Capsule::table('tblservers')
        ->where('type', 'WhiteLabelServices')
        ->where('disabled', 0)
        ->orderBy('active', 'desc')
        ->first();

    if (!$server) {
        throw new Exception('Active WLS server not found');
    }

    $params = [
        'serverhostname' => $server->hostname,
        'serverusername' => $server->username,
        'serverpassword' => decrypt($server->password),
        'serverid' => $server->id,
    ];

    $token = WLSTokenManager::getToken($params);
    if (!$token) {
        throw new Exception('Failed to authenticate with WLS API');
    }
    $apiBaseUrl = WLSTokenManager::getApiBaseUrl();

    $ch = curl_init($apiBaseUrl . '/api/invoice/' . rawurlencode($invoiceId) . '/pdf');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    if (defined('CURLPROTO_HTTPS')) { curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS); }

    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    WlsTelemetry::applyCurlHeaders($ch, [
        'Authorization: Bearer ' . $token,
        'Accept: application/json',
    ], 'admin_invoice_pdf');

    $raw = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($raw === false) {
        throw new Exception('Connection error: ' . $err);
    }
    if ($httpCode < 200 || $httpCode >= 300) {
        throw new Exception('Failed to retrieve invoice PDF (HTTP ' . $httpCode . ')');
    }

    $decoded = json_decode($raw, true);
    $pdfBase64 = is_array($decoded) ? ($decoded['invoice'] ?? $decoded['pdf'] ?? '') : '';
    if (!is_string($pdfBase64) || $pdfBase64 === '') {
        throw new Exception('Invoice PDF payload is empty');
    }

    $pdfBinary = base64_decode($pdfBase64, true);
    if ($pdfBinary === false || strlen($pdfBinary) < 100) {
        throw new Exception('Invalid invoice PDF data');
    }

    if (ob_get_level()) {
        ob_end_clean();
    }
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="wls-invoice-' . $invoiceId . '.pdf"');
    header('Content-Length: ' . strlen($pdfBinary));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store, max-age=0');
    echo $pdfBinary;
    exit;
} catch (Throwable $e) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Error: ' . $e->getMessage();
    exit;
}
