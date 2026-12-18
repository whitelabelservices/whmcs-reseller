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
        throw new Exception("API Token alınamadı.");
    }

    $apiBaseUrl = WLSTokenManager::getApiBaseUrl();

    $whmcsActive = Capsule::table('tblhosting')
        ->join('tblproducts', 'tblhosting.packageid', '=', 'tblproducts.id')
        ->where('tblproducts.servertype', 'WhiteLabelServices')
        ->where('tblhosting.domainstatus', 'Active')
        ->count();

    $wlsActive = 0;
    $creditRaw = 0.0;
    $credit = '0.00';
    $debt = '0.00';
    $currency = 'USD';
    $pendingTickets = 0;
    $balanceFetched = false;

    try {
        $balanceData = wls_api_call($apiBaseUrl . '/api/balance', $token);
        if (isset($balanceData['details'])) {
            $creditRaw = (float) ($balanceData['details']['acc_credit'] ?? 0);
            $credit = number_format($creditRaw, 2);
            $debt = number_format((float) ($balanceData['details']['acc_balance'] ?? 0), 2);
            $currency = $balanceData['details']['currency'] ?? 'USD';
            $balanceFetched = true;
        }
    } catch (Throwable $e) {
    }

    $lowBalanceThreshold = 25.0;
    try {
        if (Capsule::schema()->hasTable('mod_wls_settings')) {
            $thr = Capsule::table('mod_wls_settings')
                ->where('setting_key', 'low_balance_threshold')
                ->value('setting_value');
            if ($thr !== null && $thr !== '') {
                $lowBalanceThreshold = max(0.0, (float) $thr);
            }
        }
    } catch (Throwable $e) {
    }
    $lowBalanceAlert = $balanceFetched && ($lowBalanceThreshold > 0) && ($creditRaw < $lowBalanceThreshold);

    try {
        $seenSids = [];
        for ($pg = 1; $pg <= 15; $pg++) {
            $servicesData = wls_api_call($apiBaseUrl . '/api/service' . ($pg > 1 ? ('?page=' . $pg) : ''), $token);
            $batch = (isset($servicesData['services']) && is_array($servicesData['services'])) ? $servicesData['services'] : [];
            if (empty($batch)) break;
            $added = 0;
            foreach ($batch as $svc) {
                $sidKey = (string) ($svc['id'] ?? '');
                if ($sidKey !== '' && isset($seenSids[$sidKey])) continue;
                if ($sidKey !== '') $seenSids[$sidKey] = true;
                $added++;
                if (isset($svc['status']) && $svc['status'] == 'Active') $wlsActive++;
            }
            $tp = (int) ($servicesData['total_pages'] ?? $servicesData['pages'] ?? 0);
            if ($added === 0 || ($tp > 0 && $pg >= $tp)) break;
        }
    } catch (Throwable $e) {
    }

    try {
        $ticketsData = wls_api_call($apiBaseUrl . '/api/tickets', $token);
        if (isset($ticketsData['tickets']) && is_array($ticketsData['tickets'])) {
            foreach ($ticketsData['tickets'] as $ticket) {
                if (isset($ticket['status']) && $ticket['status'] != 'Closed') $pendingTickets++;
            }
        }
    } catch (Throwable $e) {
    }

    $endpointUrl = 'https://' . preg_replace('#^https?://#i', '', rtrim((string) $server->hostname, '/'));

    echo json_encode([
        'status' => 'success',
        'wls_active' => $wlsActive,
        'whmcs_active' => $whmcsActive,
        'credit' => $credit . ' ' . $currency,
        'credit_raw' => $creditRaw,
        'currency' => $currency,
        'low_balance_threshold' => $lowBalanceThreshold,
        'low_balance_alert' => $lowBalanceAlert,
        'debt' => $debt . ' ' . $currency,
        'tickets' => $pendingTickets,
        'endpoint_url' => $endpointUrl
    ]);

} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

function wls_api_call($url, $token) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    WlsTelemetry::applyCurlHeaders($ch, [
        'Authorization: Bearer ' . $token,
        'Accept: application/json'
    ], 'admin_stats');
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

    if ($errno) {
        throw new Exception("API connection failed: $error");
    }
    if ($httpCode >= 400) {
        throw new Exception("API Error ($httpCode)");
    }

    return json_decode($response, true) ?: [];
}
