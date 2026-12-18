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
if (in_array($action, ['ack', 'ack_all'], true)) {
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
            $data = wls_api_call($apiBaseUrl . '/api/notifications', $token);
            echo json_encode(['status' => 'success', 'data' => $data]);
            break;

        case 'new':
            $data = wls_api_call($apiBaseUrl . '/api/notifications/new', $token);
            echo json_encode(['status' => 'success', 'data' => $data]);
            break;

        case 'ack':
            $id = wls_sanitize_api_segment($_POST['id'] ?? '', false);
            if ($id === '') throw new Exception("Geçerli Notification ID gerekli.");
            $data = wls_api_call($apiBaseUrl . '/api/notifications/' . rawurlencode($id) . '/ack', $token, 'PUT');
            echo json_encode(['status' => 'success', 'data' => $data]);
            break;

        case 'ack_all':
            $list = wls_api_call($apiBaseUrl . '/api/notifications', $token);
            $notifications = $list['notifications'] ?? (is_array($list) ? $list : []);
            if (!is_array($notifications)) {
                $notifications = [];
            }
            $marked = 0;
            foreach ($notifications as $notification) {
                if (!is_array($notification) || empty($notification['id'])) {
                    continue;
                }
                $notifId = wls_sanitize_api_segment($notification['id'], false);
                if ($notifId === '') {
                    continue;
                }
                $seen = $notification['seen'] ?? null;
                if ($seen === '0' || $seen === 0 || $seen === null || $seen === false) {
                    wls_api_call($apiBaseUrl . '/api/notifications/' . rawurlencode($notifId) . '/ack', $token, 'PUT');
                    $marked++;
                }
            }
            echo json_encode(['status' => 'success', 'marked' => $marked]);
            break;

        case 'news':
            $data = wls_api_call($apiBaseUrl . '/api/news', $token);
            echo json_encode(['status' => 'success', 'data' => $data]);
            break;

        case 'news_detail':
            $id = wls_sanitize_api_segment($_POST['id'] ?? $_GET['id'] ?? '', false);
            if ($id === '') throw new Exception("Geçerli News ID gerekli.");
            $data = wls_api_call($apiBaseUrl . '/api/news/' . rawurlencode($id), $token);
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
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    if (defined('CURLPROTO_HTTPS')) { curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS); }

    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

    if ($method == 'PUT') {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
    }
    WlsTelemetry::applyCurlHeaders($ch, [
        'Authorization: Bearer ' . $token,
        'Accept: application/json'
    ], 'admin_notifications');

    $response = curl_exec($ch);
    $errno = curl_errno($ch);
    $error = curl_error($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($errno) throw new Exception("API connection failed: $error");
    if ($httpCode >= 400) throw new Exception("API Error ($httpCode)");

    return json_decode($response, true) ?: [];
}
