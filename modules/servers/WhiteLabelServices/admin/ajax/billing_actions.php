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

use WHMCS\Database\Capsule;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, private');

wls_require_admin(true);
wls_require_admin_csrf(true);
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

require_once dirname(__DIR__, 2) . '/WhiteLabelServices.php';
require_once dirname(__DIR__, 2) . '/lib/TokenManager.php';
require_once dirname(__DIR__, 2) . '/lib/WlsAuditLog.php';

$action = trim((string) ($_POST['action'] ?? ''));

try {
    $server = Capsule::table('tblservers')
        ->where('type', 'WhiteLabelServices')
        ->where('disabled', 0)
        ->orderBy('active', 'desc')
        ->first();
    if (!$server) {
        throw new Exception('No active WhiteLabelServices server found.');
    }
    $params = [
        'serverid' => (int) $server->id,
        'serverhostname' => (string) $server->hostname,
        'serverusername' => (string) $server->username,
        'serverpassword' => decrypt((string) $server->password),
    ];
    $token = WLSTokenManager::getToken($params);
    if (!$token) {
        throw new Exception('Failed to authenticate with WLS Portal API.');
    }
    $base = rtrim(WhiteLabelServices_getApiBaseUrl($params), '/');

    if ($action === 'runway_forecast') {
        $bal = WhiteLabelServices_ApiRequestWithTokenRefresh($base . '/api/balance', $token, $params, 'GET', null);
        $allServices = [];
        $seenSvcIds = [];
        for ($pg = 1; $pg <= 15; $pg++) {
            $pgResp = WhiteLabelServices_ApiRequestWithTokenRefresh($base . '/api/service' . ($pg > 1 ? ('?page=' . $pg) : ''), $token, $params, 'GET', null);
            $batch = is_array($pgResp['services'] ?? null) ? $pgResp['services'] : [];
            if (empty($batch)) break;
            $added = 0;
            foreach ($batch as $item) {
                $sidKey = (string) ($item['id'] ?? '');
                if ($sidKey !== '' && !isset($seenSvcIds[$sidKey])) {
                    $seenSvcIds[$sidKey] = true;
                    $allServices[] = $item;
                    $added++;
                }
            }
            $tp = (int) ($pgResp['total_pages'] ?? $pgResp['pages'] ?? 0);
            if ($added === 0 || ($tp > 0 && $pg >= $tp)) break;
        }
        $svcResp = ['services' => $allServices];

        $allInvoices = [];
        $seenInvIds = [];
        for ($pg = 1; $pg <= 10; $pg++) {
            $pgResp = WhiteLabelServices_ApiRequestWithTokenRefresh($base . '/api/invoice' . ($pg > 1 ? ('?page=' . $pg) : ''), $token, $params, 'GET', null);
            $batch = is_array($pgResp['invoices'] ?? null) ? $pgResp['invoices'] : [];
            if (empty($batch)) break;
            $added = 0;
            foreach ($batch as $item) {
                $iidKey = (string) ($item['id'] ?? '');
                if ($iidKey !== '' && !isset($seenInvIds[$iidKey])) {
                    $seenInvIds[$iidKey] = true;
                    $allInvoices[] = $item;
                    $added++;
                }
            }
            $tp = (int) ($pgResp['total_pages'] ?? $pgResp['pages'] ?? 0);
            if ($added === 0 || ($tp > 0 && $pg >= $tp)) break;
        }
        $invResp = ['invoices' => $allInvoices];

        $credit = (float) ($bal['details']['acc_credit'] ?? 0);
        $currency = (string) ($bal['details']['currency'] ?? 'USD');

        // Cache live snapshot for WHMCS Admin Home Widget (5-min freshness)
        try {
            WLSTokenManager::ensureTablesExist();
            Capsule::table('mod_wls_settings')->updateOrInsert(
                ['setting_key' => 'wls_widget_cache_json'],
                ['setting_value' => json_encode([
                    'cached_at' => time(),
                    'credit' => $credit,
                    'currency' => $currency,
                    'wls_active' => 0,
                ]), 'updated_at' => date('Y-m-d H:i:s')]
            );
        } catch (Throwable $e) {
        }

        $unpaidCount = 0;
        $unpaidTotal = 0.0;
        foreach (($invResp['invoices'] ?? []) as $inv) {
            if (strtolower((string) ($inv['status'] ?? '')) === 'unpaid') {
                $unpaidCount++;
                $unpaidTotal += (float) ($inv['total'] ?? 0);
            }
        }

        $nowTs = time();
        $due7 = 0.0; $due14 = 0.0; $due30 = 0.0;
        $cnt7 = 0; $cnt14 = 0; $cnt30 = 0;
        $upcoming = [];
        $activeCount = 0;

        foreach (($svcResp['services'] ?? []) as $s) {
            $st = strtolower((string) ($s['status'] ?? ''));
            if ($st !== 'active') continue;
            $activeCount++;
            if (!empty($s['cancellation_request'])) continue;
            $dueStr = trim((string) ($s['next_due'] ?? $s['expires'] ?? ''));
            $dueTs = $dueStr !== '' ? strtotime($dueStr) : false;
            $amt = (float) ($s['total'] ?? 0);
            if ($dueTs && $amt > 0) {
                $daysLeft = (int) floor(($dueTs - $nowTs) / 86400);
                if ($daysLeft <= 7) { $due7 += $amt; $cnt7++; }
                if ($daysLeft <= 14) { $due14 += $amt; $cnt14++; }
                if ($daysLeft <= 30) { $due30 += $amt; $cnt30++; }
                if ($daysLeft <= 45) {
                    $upcoming[] = [
                        'wls_id' => (string) ($s['id'] ?? ''),
                        'domain' => (string) ($s['domain'] ?? ''),
                        'name' => (string) ($s['name'] ?? ''),
                        'next_due' => $dueStr,
                        'days_left' => $daysLeft,
                        'total' => round($amt, 2),
                    ];
                }
            }
        }

        // Update widget cache with real active count
        try {
            Capsule::table('mod_wls_settings')->updateOrInsert(
                ['setting_key' => 'wls_widget_cache_json'],
                ['setting_value' => json_encode([
                    'cached_at' => time(),
                    'credit' => $credit,
                    'currency' => $currency,
                    'wls_active' => $activeCount,
                    'unpaid_total' => round($unpaidTotal, 2),
                    'due_14d' => round($due14, 2),
                ]), 'updated_at' => date('Y-m-d H:i:s')]
            );
        } catch (Throwable $e) {
        }

        usort($upcoming, function ($a, $b) {
            return $a['days_left'] <=> $b['days_left'];
        });

        // Calculate exact runway days by simulating balance depletion across upcoming obligations
        $rem = $credit - $unpaidTotal;
        $runwayDays = 90;
        if ($rem < 0) {
            $runwayDays = 0;
        } else {
            foreach ($upcoming as $u) {
                $rem -= $u['total'];
                if ($rem < 0) {
                    $runwayDays = max(0, (int) $u['days_left']);
                    break;
                }
            }
        }

        $shortfall14 = max(0.0, round(($unpaidTotal + $due14) - $credit, 2));
        $shortfall30 = max(0.0, round(($unpaidTotal + $due30) - $credit, 2));

        echo json_encode([
            'status' => 'success',
            'credit' => round($credit, 2),
            'currency' => $currency,
            'unpaid_count' => $unpaidCount,
            'unpaid_total' => round($unpaidTotal, 2),
            'due_7d' => round($due7, 2),
            'due_14d' => round($due14, 2),
            'due_30d' => round($due30, 2),
            'cnt_7d' => $cnt7,
            'cnt_14d' => $cnt14,
            'cnt_30d' => $cnt30,
            'runway_days' => $runwayDays,
            'shortfall_14d' => $shortfall14,
            'shortfall_30d' => $shortfall30,
            'upcoming' => array_slice($upcoming, 0, 8),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'invoice_detail') {
        $invId = wls_sanitize_api_segment($_POST['invoice_id'] ?? '', true);
        if ($invId === '') throw new Exception('Invalid invoice ID');
        $d = WhiteLabelServices_ApiRequestWithTokenRefresh($base . '/api/invoice/' . rawurlencode($invId), $token, $params, 'GET', null);
        if (!is_array($d)) throw new Exception('Could not load invoice details');
        echo json_encode(['status' => 'success', 'data' => $d], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'pay_with_credit') {
        $invId = wls_sanitize_api_segment($_POST['invoice_id'] ?? '', true);
        if ($invId === '') throw new Exception('Invalid invoice ID');
        $body = [];
        if (isset($_POST['amount']) && is_numeric($_POST['amount']) && (float) $_POST['amount'] > 0) {
            $body['amount'] = round((float) $_POST['amount'], 2);
        }
        $res = WhiteLabelServices_ApiCall($base . '/api/invoice/' . rawurlencode($invId) . '/credit', $token, 'POST', empty($body) ? (object) [] : $body, 'invoice_credit');
        if (!$res['ok']) {
            throw new Exception($res['api_error'] ?: $res['curl_error'] ?: ('HTTP ' . (int) ($res['http_code'] ?? 0)));
        }
        WlsAuditLog::record(0, 'invoice_credit', 'ok', 'Paid WLS Invoice #' . $invId . ' using wallet credit');
        echo json_encode([
            'status' => 'success',
            'message' => 'Invoice #' . $invId . ' paid using wallet credit.',
            'data' => $res['body'] ?? null,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'create_pay_link') {
        $invId = wls_sanitize_api_segment($_POST['invoice_id'] ?? '', true);
        if ($invId === '') throw new Exception('Invalid invoice ID');
        $ttl = max(60, min(43200, (int) ($_POST['ttl_minutes'] ?? 1440)));
        $payload = [
            'id' => (int) $invId,
            'scope' => 'share_link',
            'ttl_minutes' => $ttl,
            'return_to' => 'web',
        ];
        $res = WhiteLabelServices_ApiCall($base . '/api/invoice/' . rawurlencode($invId) . '/pay-link', $token, 'POST', $payload, 'invoice_pay_link');
        if (!$res['ok']) {
            throw new Exception($res['api_error'] ?: $res['curl_error'] ?: ('HTTP ' . (int) ($res['http_code'] ?? 0)));
        }
        $dec = is_array($res['body'] ?? null) ? $res['body'] : [];
        $payUrl = (string) ($dec['pay_url'] ?? $dec['url'] ?? $dec['link'] ?? ($dec['data']['url'] ?? ''));
        WlsAuditLog::record(0, 'invoice_pay_link', 'ok', 'Created share pay-link for WLS Invoice #' . $invId);
        echo json_encode([
            'status' => 'success',
            'pay_url' => $payUrl,
            'data' => $dec,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'revoke_pay_link') {
        $invId = wls_sanitize_api_segment($_POST['invoice_id'] ?? '', true);
        if ($invId === '') throw new Exception('Invalid invoice ID');
        $res = WhiteLabelServices_ApiCall($base . '/api/invoice/' . rawurlencode($invId) . '/pay-link/revoke', $token, 'POST', ['id' => (int) $invId], 'invoice_pay_link_revoke');
        if (!$res['ok']) {
            throw new Exception($res['api_error'] ?: $res['curl_error'] ?: ('HTTP ' . (int) ($res['http_code'] ?? 0)));
        }
        WlsAuditLog::record(0, 'invoice_pay_link_revoke', 'ok', 'Revoked share pay-links for WLS Invoice #' . $invId);
        echo json_encode(['status' => 'success', 'message' => 'Active pay-links revoked for invoice #' . $invId], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'get_cycles') {
        $wlsId = wls_sanitize_api_segment($_POST['wls_service_id'] ?? '', true);
        if ($wlsId === '') throw new Exception('Invalid WLS service ID');
        $d = WhiteLabelServices_ApiRequestWithTokenRefresh($base . '/api/service/' . rawurlencode($wlsId) . '/cycle', $token, $params, 'GET', null);
        if (!is_array($d)) throw new Exception('Could not load billing cycles');
        echo json_encode(['status' => 'success', 'data' => $d], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'change_cycle') {
        $wlsId = wls_sanitize_api_segment($_POST['wls_service_id'] ?? '', true);
        $serviceId = (int) ($_POST['service_id'] ?? 0);
        if ($wlsId === '' && $serviceId > 0) {
            $lookedUp = Capsule::table('mod_wls_vps')->where('id', $serviceId)->value('wls_service_id');
            $wlsId = wls_sanitize_api_segment($lookedUp ?? '', true);
        }
        $cycle = strtolower(trim((string) ($_POST['cycle'] ?? '')));
        if ($wlsId === '' || !in_array($cycle, ['m', 'q', 's', 'a', 'b', 't'], true)) {
            throw new Exception('Valid WLS Service ID and billing cycle (m/q/s/a/b/t) are required.');
        }
        $res = WhiteLabelServices_ApiCall($base . '/api/service/' . rawurlencode($wlsId) . '/cycle', $token, 'POST', ['id' => (int) $wlsId, 'cycle' => $cycle], 'change_cycle');
        if (!$res['ok']) {
            throw new Exception($res['api_error'] ?: $res['curl_error'] ?: ('HTTP ' . (int) ($res['http_code'] ?? 0)));
        }
        WlsAuditLog::record($serviceId, 'change_cycle', 'ok', 'Changed WLS #' . $wlsId . ' billing cycle to ' . strtoupper($cycle));
        echo json_encode(['status' => 'success', 'message' => 'WLS billing cycle updated to ' . strtoupper($cycle), 'data' => $res['body'] ?? null], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'quote_simulate') {
        $wlsProductId = wls_sanitize_api_segment($_POST['product_id'] ?? '', true);
        $cycle = strtolower(trim((string) ($_POST['cycle'] ?? 'm')));
        if ($wlsProductId === '' || !in_array($cycle, ['m', 'q', 's', 'a', 'b', 't'], true)) {
            throw new Exception('Valid WLS product ID and cycle are required.');
        }
        $fees = WhiteLabelServices_ApiRequestWithTokenRefresh($base . '/api/payment/fees', $token, $params, 'GET', null);
        $quotePayload = [
            'output' => 'short',
            'items' => [[
                'type' => 'product',
                'product_id' => (int) $wlsProductId,
                'domain' => 'quote-preview.example',
                'cycle' => $cycle,
            ]],
        ];
        $qRes = WhiteLabelServices_ApiCall($base . '/api/quote', $token, 'POST', $quotePayload, 'quote_sim');
        $dec = is_array($qRes['body'] ?? null) ? $qRes['body'] : [];
        $sum = is_array($dec['summary'] ?? null) ? $dec['summary'] : [];
        $firstItem = (is_array($dec['items'] ?? null) && !empty($dec['items'][0]) && is_array($dec['items'][0])) ? $dec['items'][0] : [];
        $firstProd = is_array($firstItem['product'] ?? null) ? $firstItem['product'] : [];

        $subtotal = (float) ($sum['subtotal'] ?? $sum['cost'] ?? $firstProd['price'] ?? 0);
        $setupFee = (float) ($sum['setup_fee'] ?? $firstProd['setup'] ?? 0);
        $discount = (float) ($sum['discount'] ?? 0);
        $taxTotal = 0.0;
        $taxParts = [];
        if (!empty($sum['tax']) && is_array($sum['tax'])) {
            foreach ($sum['tax'] as $tx) {
                if (!is_array($tx)) continue;
                $tAmt = (float) ($tx['tax'] ?? 0);
                $taxTotal += $tAmt;
                $tName = trim((string) ($tx['name'] ?? 'Tax'));
                $tRate = isset($tx['value']) ? (string) $tx['value'] : '';
                $taxParts[] = $tName . ($tRate !== '' ? (' ' . $tRate . '%') : '');
            }
        }
        $recurringPrice = 0.0;
        if (!empty($sum['recurring']) && is_array($sum['recurring']) && isset($sum['recurring'][0]['price'])) {
            $recurringPrice = (float) $sum['recurring'][0]['price'];
        }
        $grossTotal = round(max(0.0, $subtotal + $setupFee - $discount + $taxTotal), 2);
        if ($grossTotal <= 0 && $recurringPrice > 0) {
            $grossTotal = round($recurringPrice, 2);
        }
        if ($grossTotal <= 0) {
            $grossTotal = round((float) ($sum['credit'] ?? 0) + (float) ($sum['total'] ?? 0), 2);
        }

        $parsed = [
            'subtotal' => round($subtotal, 2),
            'setup_fee' => round($setupFee, 2),
            'discount' => round($discount, 2),
            'tax_total' => round($taxTotal, 2),
            'tax_label' => implode(', ', $taxParts),
            'gross_total' => $grossTotal,
            'recurring_price' => round($recurringPrice > 0 ? $recurringPrice : $grossTotal, 2),
            'out_of_stock' => !empty($firstProd['out_of_stock']),
            'product_name' => (string) ($firstProd['name'] ?? ''),
            'valid' => !empty($firstItem) ? !empty($firstItem['valid']) : ($grossTotal > 0),
            'errors' => is_array($firstItem['error'] ?? null) ? $firstItem['error'] : [],
        ];

        echo json_encode([
            'status' => 'success',
            'parsed' => $parsed,
            'quote' => $dec,
            'payments' => is_array($fees['payments'] ?? null) ? $fees['payments'] : [],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'upgrade_estimate') {
        $wlsId = wls_sanitize_api_segment($_POST['wls_service_id'] ?? '', true);
        if ($wlsId === '') throw new Exception('Invalid WLS service ID');
        $opts = WhiteLabelServices_ApiRequestWithTokenRefresh($base . '/api/service/' . rawurlencode($wlsId) . '/upgrade', $token, $params, 'GET', null);
        $estimate = null;
        if (!empty($_POST['package']) || !empty($_POST['cycle'])) {
            $postData = [
                'id' => (int) $wlsId,
                'resources' => (object) [],
                'send' => false,
            ];
            if (!empty($_POST['package'])) $postData['package'] = (int) $_POST['package'];
            if (!empty($_POST['cycle'])) $postData['cycle'] = strtolower(trim((string) $_POST['cycle']));
            $estRes = WhiteLabelServices_ApiCall($base . '/api/service/' . rawurlencode($wlsId) . '/upgrade', $token, 'POST', $postData, 'upgrade_estimate');
            $estimate = $estRes['body'] ?? null;
        }
        echo json_encode([
            'status' => 'success',
            'options' => $opts,
            'estimate' => $estimate,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode(['status' => 'error', 'message' => 'Unknown billing action']);
} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
