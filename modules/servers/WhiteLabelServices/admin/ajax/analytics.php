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
require_once dirname(__DIR__, 2) . '/lib/WlsCatalogHelper.php';

function wls_cycle_to_months($cycle) {
    $c = strtolower(trim((string) $cycle));
    if ($c === 'm' || $c === 'monthly') return 1.0;
    if ($c === 'q' || $c === 'quarterly') return 3.0;
    if ($c === 's' || $c === 'semi-annually' || $c === 'semiannually') return 6.0;
    if ($c === 'a' || $c === 'annually') return 12.0;
    if ($c === 'b' || $c === 'biennially') return 24.0;
    if ($c === 't' || $c === 'triennially') return 36.0;
    if ($c === 'free' || $c === 'free account' || $c === 'one time' || $c === 'onetime') return 0.0;
    return 1.0;
}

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

    // Currency map to normalize WHMCS revenue into USD (or WLS base currency)
    $currencies = [];
    $usdRate = 1.0;
    $hasUsdCurrency = false;
    $rawCurr = Capsule::table('tblcurrencies')->get();
    $currList = is_array($rawCurr) ? $rawCurr : (is_object($rawCurr) && method_exists($rawCurr, 'all') ? $rawCurr->all() : []);
    foreach ($currList as $c) {
        $rate = ((float) ($c->rate ?? 1.0)) > 0 ? (float) $c->rate : 1.0;
        $code = strtoupper(trim((string) ($c->code ?? 'USD')));
        $currencies[(int) $c->id] = ['code' => $code, 'rate' => $rate];
        if ($code === 'USD') {
            $usdRate = $rate;
            $hasUsdCurrency = true;
        }
    }

    $portalById = [];
    $portalTruncated = false;
    for ($pg = 1; $pg <= 15; $pg++) {
        $pageUrl = $base . '/api/service' . ($pg > 1 ? ('?page=' . $pg) : '');
        $svcResp = WhiteLabelServices_ApiRequestWithTokenRefresh($pageUrl, $token, $params, 'GET', null);
        if (!is_array($svcResp) || !empty($svcResp['_error'])) {
            if ($pg === 1) {
                throw new Exception('Failed to fetch wholesale service costs from WLS Portal API.');
            }
            $portalTruncated = true;
            break;
        }
        $batch = is_array($svcResp['services'] ?? null) ? $svcResp['services'] : [];
        if (empty($batch)) {
            break;
        }
        $added = 0;
        foreach ($batch as $ws) {
            if (isset($ws['id']) && !isset($portalById[(string) $ws['id']])) {
                $portalById[(string) $ws['id']] = $ws;
                $added++;
            }
        }
        $totalPages = (int) ($svcResp['total_pages'] ?? $svcResp['pages'] ?? 0);
        if ($pg === 15 && ($totalPages > 15 || ($totalPages === 0 && $added > 0))) {
            $portalTruncated = true;
        }
        if ($added === 0 || ($totalPages > 0 && $pg >= $totalPages)) {
            break;
        }
    }

    $rawRows = Capsule::table('tblhosting as h')
        ->join('tblproducts as p', 'p.id', '=', 'h.packageid')
        ->leftJoin('tblclients as c', 'c.id', '=', 'h.userid')
        ->leftJoin('mod_wls_vps as v', 'v.id', '=', 'h.id')
        ->where('p.servertype', 'WhiteLabelServices')
        ->where('h.domainstatus', 'Active')
        ->select([
            'h.id as service_id',
            'h.domain',
            'h.amount',
            'h.billingcycle',
            'h.nextduedate',
            'p.id as product_id',
            'p.name as product_name',
            'c.currency as client_currency',
            'v.wls_service_id',
            'v.pve_cluster_id',
        ])
        ->selectRaw("COALESCE(CONCAT(c.firstname, ' ', c.lastname), '') as client_name")
        ->get();
    $rows = is_array($rawRows) ? $rawRows : (is_object($rawRows) && method_exists($rawRows, 'all') ? $rawRows->all() : []);

    $totalMrr = 0.0;
    $totalCost = 0.0;
    $byLocation = [
        'tr' => ['code' => 'tr', 'count' => 0, 'mrr' => 0.0, 'cost' => 0.0],
        'de' => ['code' => 'de', 'count' => 0, 'mrr' => 0.0, 'cost' => 0.0],
        'us' => ['code' => 'us', 'count' => 0, 'mrr' => 0.0, 'cost' => 0.0],
    ];
    $byPlan = [];
    $services = [];
    $unprofitableCount = 0;

    foreach ($rows as $r) {
        $cid = (int) ($r->client_currency ?? 1);
        $cInfo = $currencies[$cid] ?? ['code' => 'USD', 'rate' => 1.0];
        $monthsWhmcs = wls_cycle_to_months($r->billingcycle);
        $rawAmt = (float) ($r->amount ?? 0);
        // Convert client currency -> USD using WHMCS currency rates
        $amtUsd = ($cInfo['rate'] > 0) ? ($rawAmt * ($usdRate / $cInfo['rate'])) : $rawAmt;
        $revMonthly = ($monthsWhmcs > 0.0) ? ($amtUsd / $monthsWhmcs) : 0.0;

        $wlsId = trim((string) ($r->wls_service_id ?? ''));
        $ws = ($wlsId !== '' && isset($portalById[$wlsId])) ? $portalById[$wlsId] : null;
        $costMonthly = 0.0;
        if ($ws) {
            $wlsMonths = wls_cycle_to_months($ws['billingcycle'] ?? 'm');
            $costMonthly = ($wlsMonths > 0.0) ? (((float) ($ws['total'] ?? 0)) / $wlsMonths) : 0.0;
        }

        $profitMonthly = $revMonthly - $costMonthly;
        $marginPct = ($costMonthly > 0) ? (($profitMonthly / $costMonthly) * 100.0) : 0.0;
        if ($costMonthly > 0 && $profitMonthly < 0) {
            $unprofitableCount++;
        }

        $locCode = WlsCatalogHelper::detectLocationCode((string) $r->product_name, (string) ($r->pve_cluster_id ?? ''));
        if (!isset($byLocation[$locCode])) $locCode = 'tr';
        $byLocation[$locCode]['count']++;
        $byLocation[$locCode]['mrr'] += $revMonthly;
        $byLocation[$locCode]['cost'] += $costMonthly;

        $pKey = (string) $r->product_id;
        if (!isset($byPlan[$pKey])) {
            $byPlan[$pKey] = ['product_id' => (int) $r->product_id, 'name' => (string) $r->product_name, 'loc' => $locCode, 'count' => 0, 'mrr' => 0.0, 'cost' => 0.0];
        }
        $byPlan[$pKey]['count']++;
        $byPlan[$pKey]['mrr'] += $revMonthly;
        $byPlan[$pKey]['cost'] += $costMonthly;

        $totalMrr += $revMonthly;
        $totalCost += $costMonthly;

        $services[] = [
            'service_id' => (int) $r->service_id,
            'domain' => (string) ($r->domain ?: '—'),
            'client_name' => (string) ($r->client_name ?: '—'),
            'product_name' => (string) $r->product_name,
            'location' => $locCode,
            'wls_service_id' => $wlsId,
            'whmcs_cycle' => (string) $r->billingcycle,
            'whmcs_amount' => round($rawAmt, 2),
            'whmcs_currency' => $cInfo['code'],
            'mrr_usd' => round($revMonthly, 2),
            'cost_usd' => round($costMonthly, 2),
            'profit_usd' => round($profitMonthly, 2),
            'margin_pct' => round($marginPct, 1),
        ];
    }

    // Sort services by lowest profit first so unprofitable services surface immediately
    usort($services, function ($a, $b) {
        return $a['profit_usd'] <=> $b['profit_usd'];
    });

    $planList = array_values($byPlan);
    foreach ($planList as &$pl) {
        $pl['profit'] = round($pl['mrr'] - $pl['cost'], 2);
        $pl['margin_pct'] = $pl['cost'] > 0 ? round((($pl['mrr'] - $pl['cost']) / $pl['cost']) * 100, 1) : 0.0;
        $pl['mrr'] = round($pl['mrr'], 2);
        $pl['cost'] = round($pl['cost'], 2);
    }
    unset($pl);
    usort($planList, function ($a, $b) {
        return $b['mrr'] <=> $a['mrr'];
    });

    foreach ($byLocation as &$bl) {
        $bl['profit'] = round($bl['mrr'] - $bl['cost'], 2);
        $bl['margin_pct'] = $bl['cost'] > 0 ? round((($bl['mrr'] - $bl['cost']) / $bl['cost']) * 100, 1) : 0.0;
        $bl['mrr'] = round($bl['mrr'], 2);
        $bl['cost'] = round($bl['cost'], 2);
    }
    unset($bl);

    $netProfit = $totalMrr - $totalCost;
    $avgMargin = $totalCost > 0 ? (($netProfit / $totalCost) * 100.0) : 0.0;

    // Also include installed WLS products list for Quote Simulator dropdown
    $rawProds = Capsule::table('tblproducts')
        ->where('servertype', 'WhiteLabelServices')
        ->orderBy('name', 'asc')
        ->get();
    $prodList = is_array($rawProds) ? $rawProds : (is_object($rawProds) && method_exists($rawProds, 'all') ? $rawProds->all() : []);
    $simProducts = [];
    foreach ($prodList as $pr) {
        $wid = WhiteLabelServices_ExtractProductId(WhiteLabelServices_ResolveWlsApiProductRaw($pr));
        if ($wid) {
            $simProducts[] = ['whmcs_id' => (int) $pr->id, 'wls_id' => (int) $wid, 'name' => (string) $pr->name];
        }
    }

    echo json_encode([
        'status' => 'success',
        'has_usd_currency' => $hasUsdCurrency,
        'portal_truncated' => $portalTruncated,
        'summary' => [
            'active_services' => count($services),
            'total_mrr_usd' => round($totalMrr, 2),
            'total_cost_usd' => round($totalCost, 2),
            'net_profit_usd' => round($netProfit, 2),
            'avg_margin_pct' => round($avgMargin, 1),
            'unprofitable_count' => $unprofitableCount,
        ],
        'by_location' => array_values($byLocation),
        'by_plan' => $planList,
        'services' => $services,
        'sim_products' => $simProducts,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
