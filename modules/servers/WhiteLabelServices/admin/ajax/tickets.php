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

require_once dirname(dirname(__DIR__)) . '/lib/TokenManager.php';

$action = $_POST['action'] ?? $_GET['action'] ?? 'list';
if (in_array($action, ['reply', 'create', 'close'], true)) {
    wls_require_admin_csrf(true);
}

try {
    $server = Capsule::table('tblservers')
        ->where('type', 'WhiteLabelServices')
        ->where('disabled', 0)
        ->orderBy('active', 'desc')
        ->first();

    if (!$server) throw new Exception("Aktif WLS sunucusu bulunamadı.");

    $params = [
        'serverhostname' => $server->hostname,
        'serverusername' => $server->username,
        'serverpassword' => decrypt($server->password),
        'serverid' => $server->id
    ];

    $token = WLSTokenManager::getToken($params);
    if (!$token) throw new Exception("API token alınamadı.");
    $apiBaseUrl = WLSTokenManager::getApiBaseUrl();

    switch ($action) {
        case 'list':
            $data = wls_api_call($apiBaseUrl . '/api/tickets', $token);
            echo json_encode(['status' => 'success', 'data' => $data]);
            break;

        case 'view':
            $ticketId = wls_sanitize_api_segment($_POST['id'] ?? $_GET['id'] ?? '', false);
            if ($ticketId === '') throw new Exception("Geçerli Ticket ID gerekli.");
            $data = wls_api_call($apiBaseUrl . '/api/tickets/' . rawurlencode($ticketId), $token);
            echo json_encode(['status' => 'success', 'data' => $data]);
            break;

        case 'reply':
            $ticketId = wls_sanitize_api_segment($_POST['id'] ?? '', false);
            $message = isset($_POST['message']) && is_string($_POST['message']) ? trim($_POST['message']) : '';
            if ($ticketId === '' || $message === '') throw new Exception("Ticket ID ve mesaj gerekli.");
            $data = wls_api_call($apiBaseUrl . '/api/tickets/' . rawurlencode($ticketId), $token, 'POST', ['body' => $message]);
            echo json_encode(['status' => 'success', 'data' => $data]);
            break;

        case 'create':
            $deptId = wls_sanitize_api_segment($_POST['dept_id'] ?? '', true);
            $subject = isset($_POST['subject']) && is_string($_POST['subject']) ? trim($_POST['subject']) : '';
            $message = isset($_POST['message']) && is_string($_POST['message']) ? trim($_POST['message']) : '';
            if ($deptId === '' || $subject === '' || $message === '') throw new Exception("Tüm alanlar gerekli.");
            $data = wls_api_call($apiBaseUrl . '/api/tickets', $token, 'POST', [
                'dept_id' => $deptId, 'subject' => $subject, 'body' => $message
            ]);
            echo json_encode(['status' => 'success', 'data' => $data]);
            break;

        case 'departments':
            $data = wls_api_call($apiBaseUrl . '/api/ticket/departments', $token);
            echo json_encode(['status' => 'success', 'data' => $data]);
            break;

        case 'close':
            $ticketId = wls_sanitize_api_segment($_POST['id'] ?? '', false);
            if ($ticketId === '') throw new Exception("Geçerli Ticket ID gerekli.");
            $data = wls_api_call($apiBaseUrl . '/api/tickets/' . rawurlencode($ticketId) . '/close', $token, 'PUT');
            echo json_encode(['status' => 'success', 'data' => $data]);
            break;

        default:
            echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
    }

} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

function wls_api_call($url, $token, $method = 'GET', $data = []) {
    $ch = curl_init();

    if ($method == 'GET' && !empty($data)) $url .= '?' . http_build_query($data);

    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

    if ($method == 'POST') {
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        WlsTelemetry::applyCurlHeaders($ch, [
            'Authorization: Bearer ' . $token,
            'Accept: application/json',
            'Content-Type: application/x-www-form-urlencoded'
        ], 'admin_tickets');
    } elseif ($method == 'PUT') {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
        WlsTelemetry::applyCurlHeaders($ch, [
            'Authorization: Bearer ' . $token,
            'Accept: application/json'
        ], 'admin_tickets');
    } else {
        WlsTelemetry::applyCurlHeaders($ch, [
            'Authorization: Bearer ' . $token,
            'Accept: application/json'
        ], 'admin_tickets');
    }

    $response = curl_exec($ch);
    $errno = curl_errno($ch);
    $error = curl_error($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($errno) throw new Exception("API connection failed: $error");
    if ($httpCode >= 400) throw new Exception("API Error ($httpCode)");

    return json_decode($response, true) ?: [];
}
