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
require_once dirname(dirname(__DIR__)) . '/lib/WlsTelemetry.php';

$action = $_POST['action'] ?? 'info';
if ($action === 'create') {
    wls_require_admin_csrf(true);
}

try {
    $server = Capsule::table('tblservers')
        ->where('type', 'WhiteLabelServices')
        ->where('disabled', 0)
        ->orderBy('active', 'desc')
        ->first();

    if (!$server) {
        throw new Exception('Active WLS server not found.');
    }

    $params = [
        'serverhostname' => $server->hostname,
        'serverusername' => $server->username,
        'serverpassword' => decrypt($server->password),
        'serverid' => $server->id,
    ];

    $token = WLSTokenManager::getToken($params);
    if (!$token) {
        throw new Exception('Failed to authenticate with WLS API.');
    }
    $apiBaseUrl = WLSTokenManager::getApiBaseUrl();

    if ($action === 'info') {
        $ch = curl_init($apiBaseUrl . '/api/addfunds');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        if (defined('CURLPROTO_HTTPS')) { curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS); }

        curl_setopt($ch, CURLOPT_TIMEOUT, 20);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        WlsTelemetry::applyCurlHeaders($ch, [
            'Authorization: Bearer ' . $token,
            'Accept: application/json',
        ], 'admin_addfunds_info');

        $raw = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            throw new Exception('Connection error: ' . $err);
        }
        $data = json_decode($raw, true);
        if ($httpCode < 200 || $httpCode >= 300 || !is_array($data)) {
            $errMsg = (is_array($data) && !empty($data['error']))
                ? (is_array($data['error']) ? implode(', ', $data['error']) : (string) $data['error'])
                : ('API error (HTTP ' . $httpCode . ')');
            throw new Exception($errMsg);
        }

        // Normalize gateways list (supports both [{id,name}] and {id: name})
        $gateways = [];
        $rawGateways = $data['gateways'] ?? [];
        if (is_array($rawGateways)) {
            foreach ($rawGateways as $k => $g) {
                if (is_array($g) && isset($g['id'])) {
                    $gateways[] = [
                        'id' => (string) $g['id'],
                        'name' => (string) ($g['name'] ?? $g['title'] ?? $g['id']),
                    ];
                } elseif (is_string($g) || is_numeric($g)) {
                    $gateways[] = [
                        'id' => (string) $k,
                        'name' => (string) $g,
                    ];
                }
            }
        }

        echo json_encode([
            'status' => 'success',
            'min_amount' => isset($data['min_amount']) ? (float) $data['min_amount'] : 1.0,
            'max_amount' => isset($data['max_amount']) ? (float) $data['max_amount'] : 1000.0,
            'gateways' => $gateways,
            'endpoint_url' => $apiBaseUrl,
        ]);
        exit;
    }

    if ($action === 'create') {
        $amount = round((float) ($_POST['amount'] ?? 0), 2);
        $gateway = trim((string) ($_POST['gateway'] ?? ''));

        if ($amount <= 0) {
            throw new Exception('Invalid amount.');
        }
        if ($gateway === '' || !preg_match('/^[0-9]+$/', $gateway)) {
            throw new Exception('Please select a valid payment gateway.');
        }

        $payload = json_encode([
            'amount' => $amount,
            'gateway' => (int) $gateway,
        ]);

        $ch = curl_init($apiBaseUrl . '/api/addfunds');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        if (defined('CURLPROTO_HTTPS')) { curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS); }

        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        WlsTelemetry::applyCurlHeaders($ch, [
            'Authorization: Bearer ' . $token,
            'Content-Type: application/json',
            'Accept: application/json',
        ], 'admin_addfunds_create');

        $raw = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            throw new Exception('Connection error: ' . $err);
        }
        $data = json_decode($raw, true);
        if ($httpCode < 200 || $httpCode >= 300 || !is_array($data)) {
            $errMsg = (is_array($data) && !empty($data['error']))
                ? (is_array($data['error']) ? implode(', ', $data['error']) : (string) $data['error'])
                : ('API error (HTTP ' . $httpCode . ')');
            throw new Exception($errMsg);
        }

        if (!empty($data['error'])) {
            $errMsg = is_array($data['error']) ? implode(', ', $data['error']) : (string) $data['error'];
            throw new Exception($errMsg);
        }

        $invoiceId = $data['invoice_id'] ?? $data['id'] ?? null;
        $invoiceUrl = $invoiceId ? (rtrim($apiBaseUrl, '/') . '/clientarea/invoice/' . rawurlencode((string) $invoiceId) . '/') : '';

        echo json_encode([
            'status' => 'success',
            'invoice_id' => $invoiceId,
            'invoice_url' => $invoiceUrl,
        ]);
        exit;
    }

    throw new Exception('Invalid action.');
} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
