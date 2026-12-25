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
require_once dirname(dirname(__DIR__)) . '/lib/WlsCatalogHelper.php';
require_once dirname(dirname(__DIR__)) . '/lib/WlsResellerProgram.php';
require_once dirname(dirname(__DIR__)) . '/WhiteLabelServices.php';

$action = $_POST['action'] ?? 'get_products';
if (in_array($action, ['update_price', 'create_product', 'sync_config_options', 'auto_link_upgrades', 'sync_description', 'ack_description'], true)) {
    wls_require_admin_csrf(true);
}

try {
    $server = Capsule::table('tblservers')
        ->where('type', 'WhiteLabelServices')
        ->where('disabled', 0)
        ->orderBy('active', 'desc')
        ->first();

    if (!$server) {
        throw new Exception('Aktif WLS sunucusu bulunamadı.');
    }

    $defaultCurrency = Capsule::table('tblcurrencies')->where('default', 1)->first();
    if (!$defaultCurrency) {
        $defaultCurrency = Capsule::table('tblcurrencies')->orderBy('id', 'asc')->first();
    }
    $defaultCurrencyId = $defaultCurrency ? (int) $defaultCurrency->id : 1;
    $defaultCurrencyCode = $defaultCurrency ? strtoupper(trim((string) ($defaultCurrency->code ?? 'USD'))) : 'USD';
    if ($defaultCurrencyCode === 'TL') {
        $defaultCurrencyCode = 'TRY';
    }
    $defaultCurrencyRate = ($defaultCurrency && (float) $defaultCurrency->rate > 0) ? (float) $defaultCurrency->rate : 1.0;

    // Build full currency-rate map from WHMCS tblcurrencies (never silently treat missing USD as 1:1 with TRY/EUR)
    $allCurrenciesRaw = Capsule::table('tblcurrencies')->get();
    $allCurrenciesList = is_array($allCurrenciesRaw) ? $allCurrenciesRaw : (is_object($allCurrenciesRaw) && method_exists($allCurrenciesRaw, 'all') ? $allCurrenciesRaw->all() : []);
    $currencyRatesByCode = [];
    foreach ($allCurrenciesList as $cRow) {
        $cCode = strtoupper(trim((string) ($cRow->code ?? '')));
        if ($cCode === 'TL') {
            $cCode = 'TRY';
        }
        $cRate = (float) ($cRow->rate ?? 0);
        if ($cCode !== '' && $cRate > 0) {
            $currencyRatesByCode[$cCode] = $cRate;
        }
    }
    $hasUsdCurrency = isset($currencyRatesByCode['USD']) || $defaultCurrencyCode === 'USD';
    $usdRate = isset($currencyRatesByCode['USD']) ? $currencyRatesByCode['USD'] : $defaultCurrencyRate;
    $usdToDefaultRate = $hasUsdCurrency ? ($defaultCurrencyRate / max(0.000001, $usdRate)) : 1.0;

    $currencyToDefaultRates = [];
    foreach ($currencyRatesByCode as $cCode => $cRate) {
        $currencyToDefaultRates[$cCode] = round($defaultCurrencyRate / max(0.000001, $cRate), 8);
    }
    $currencyToDefaultRates[$defaultCurrencyCode] = 1.0;

    $resolveSourceToDefaultRate = function ($sourceCode) use ($currencyRatesByCode, $defaultCurrencyCode, $defaultCurrencyRate) {
        $src = strtoupper(trim((string) $sourceCode));
        if ($src === 'TL') {
            $src = 'TRY';
        }
        if ($src === '' || $src === '-') {
            return null;
        }
        if ($src === $defaultCurrencyCode) {
            return 1.0;
        }
        if (isset($currencyRatesByCode[$src]) && $currencyRatesByCode[$src] > 0) {
            return $defaultCurrencyRate / $currencyRatesByCode[$src];
        }
        return null;
    };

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

    if ($action === 'get_categories') {
        $categoriesResp = wls_api_call($apiBaseUrl . '/api/category', $token);
        $supportedSlugs = ['clouds', 'vps', 'cloud', 'cloud-server', 'cloud-vps', 'containers', 'container'];
        $filtered = [];
        $seenIds = [];
        $hasResellerCat = false;

        $markSubTree = function (array $nodes) use (&$markSubTree, &$hasResellerCat, $supportedSlugs) {
            $out = [];
            foreach ($nodes as $node) {
                if (!is_array($node)) {
                    continue;
                }
                $ncid = (int) ($node['id'] ?? 0);
                $nslug = strtolower(trim((string) ($node['slug'] ?? '')));
                $nIsRs = WlsResellerProgram::isResellerExclusiveCategory($ncid);
                if ($nIsRs) {
                    $hasResellerCat = true;
                }
                $node['wls_supported'] = in_array($nslug, $supportedSlugs, true) || $nIsRs;
                $node['is_reseller_exclusive'] = $nIsRs;
                $node['discount_eligible'] = !$nIsRs;
                if (!empty($node['subcategories']) && is_array($node['subcategories'])) {
                    $node['subcategories'] = $markSubTree($node['subcategories']);
                }
                $out[] = $node;
            }
            return $out;
        };

        $collectSupported = function (array $nodes) use (&$collectSupported, &$filtered, &$seenIds, &$hasResellerCat, $markSubTree, $supportedSlugs) {
            foreach ($nodes as $cat) {
                if (!is_array($cat)) {
                    continue;
                }
                $cid = (int) ($cat['id'] ?? 0);
                $slug = strtolower(trim((string) ($cat['slug'] ?? '')));
                $isResellerCat = WlsResellerProgram::isResellerExclusiveCategory($cid);
                $isSupported = in_array($slug, $supportedSlugs, true) || $isResellerCat;
                if ($isSupported) {
                    if ($cid > 0 && isset($seenIds[$cid])) {
                        continue;
                    }
                    if ($cid > 0) {
                        $seenIds[$cid] = true;
                    }
                    if ($isResellerCat) {
                        $hasResellerCat = true;
                    }
                    $cat['wls_supported'] = true;
                    $cat['is_reseller_exclusive'] = $isResellerCat;
                    $cat['discount_eligible'] = !$isResellerCat;
                    if (!empty($cat['subcategories']) && is_array($cat['subcategories'])) {
                        $cat['subcategories'] = $markSubTree($cat['subcategories']);
                    }
                    $filtered[] = $cat;
                } elseif (!empty($cat['subcategories']) && is_array($cat['subcategories'])) {
                    // Promote supported subcategories (including #77) even when parent slug is unsupported
                    $collectSupported($cat['subcategories']);
                }
            }
        };

        $collectSupported(is_array($categoriesResp['categories'] ?? null) ? $categoriesResp['categories'] : []);

        // Always expose reseller-exclusive category #77 as its own selectable listing even if omitted from /api/category
        if (!$hasResellerCat) {
            $filtered[] = [
                'id' => WlsResellerProgram::RESELLER_EXCLUSIVE_CATEGORY_ID,
                'name' => 'Reseller Exclusive VPS',
                'slug' => 'reseller-vps',
                'wls_supported' => true,
                'is_reseller_exclusive' => true,
                'discount_eligible' => false,
            ];
        }
        echo json_encode([
            'status' => 'success',
            'reseller_exclusive_category_id' => WlsResellerProgram::RESELLER_EXCLUSIVE_CATEGORY_ID,
            'categories' => ['categories' => !empty($filtered) ? $filtered : ($categoriesResp['categories'] ?? [])],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'get_products') {
        $wlsProducts = [];
        $rawCategoryId = $_POST['category_id'] ?? null;
        $categoryId = ($rawCategoryId !== null && $rawCategoryId !== '') ? wls_sanitize_api_segment($rawCategoryId, true) : null;
        $selectedCategorySlug = '';

        try {
            $categoriesResponse = wls_api_call($apiBaseUrl . '/api/category', $token);
            $categories = $categoriesResponse['categories'] ?? [];

            if (!$categoryId) {
                $prioritySlugs = ['clouds', 'vps', 'cloud', 'cloud-server', 'cloud-vps', 'containers', 'container'];
                $findCatBySlug = function (array $nodes, $targetSlug) use (&$findCatBySlug) {
                    foreach ($nodes as $node) {
                        if (!is_array($node)) {
                            continue;
                        }
                        if (strtolower(trim((string) ($node['slug'] ?? ''))) === $targetSlug) {
                            return ['id' => (string) ($node['id'] ?? ''), 'slug' => (string) ($node['slug'] ?? '')];
                        }
                        if (!empty($node['subcategories']) && is_array($node['subcategories'])) {
                            $found = $findCatBySlug($node['subcategories'], $targetSlug);
                            if ($found !== null) {
                                return $found;
                            }
                        }
                    }
                    return null;
                };
                foreach ($prioritySlugs as $targetSlug) {
                    $found = $findCatBySlug(is_array($categories) ? $categories : [], $targetSlug);
                    if ($found !== null && $found['id'] !== '') {
                        $categoryId = $found['id'];
                        $selectedCategorySlug = $found['slug'];
                        break;
                    }
                }
                if (!$categoryId && !empty($categories)) {
                    $firstCat = reset($categories);
                    $categoryId = (string) ($firstCat['id'] ?? '');
                    $selectedCategorySlug = (string) ($firstCat['slug'] ?? '');
                }
            } else {
                $findCatSlugById = function (array $nodes, $targetId) use (&$findCatSlugById) {
                    foreach ($nodes as $node) {
                        if (!is_array($node)) {
                            continue;
                        }
                        if ((string) ($node['id'] ?? '') === (string) $targetId) {
                            return (string) ($node['slug'] ?? '');
                        }
                        if (!empty($node['subcategories']) && is_array($node['subcategories'])) {
                            $found = $findCatSlugById($node['subcategories'], $targetId);
                            if ($found !== '') {
                                return $found;
                            }
                        }
                    }
                    return '';
                };
                $selectedCategorySlug = $findCatSlugById(is_array($categories) ? $categories : [], $categoryId);
            }

            if ($categoryId) {
                $safeCatId = wls_sanitize_api_segment($categoryId, true);
                $isSelectedResellerCat = WlsResellerProgram::isResellerExclusiveCategory($safeCatId);
                $wlsResponse = $safeCatId !== '' ? wls_api_call($apiBaseUrl . '/api/category/' . rawurlencode($safeCatId) . '/product', $token) : [];
                if (!empty($wlsResponse['products']) && is_array($wlsResponse['products'])) {
                    foreach ($wlsResponse['products'] as $prod) {
                        $name = (string) ($prod['name'] ?? 'Unknown');
                        $description = (string) ($prod['description'] ?? '');
                        $priceInfo = WlsCatalogHelper::extractPriceInfo($prod);
                        $locCode = WlsCatalogHelper::detectLocationCode($name, $description);
                        $locMeta = WlsCatalogHelper::getLocationMeta($locCode);
                        $series = $isSelectedResellerCat ? 'reseller' : WlsCatalogHelper::detectSeries($name, $selectedCategorySlug);
                        $specs = WlsCatalogHelper::extractSpecsSummary($description);

                        $wlsProducts[(string) $prod['id']] = [
                            'id' => $prod['id'],
                            'name' => $name,
                            'price' => $priceInfo['price'],
                            'currency' => $priceInfo['currency'],
                            'price_cycle' => $priceInfo['cycle'],
                            'category_id' => (int) $safeCatId,
                            'is_reseller_exclusive' => $isSelectedResellerCat,
                            'discount_eligible' => !$isSelectedResellerCat,
                            'location_code' => $locCode,
                            'location' => $locMeta['short'],
                            'location_flag' => $locMeta['flag'],
                            'series' => $series,
                            'specs' => $specs,
                            'description' => $description,
                        ];
                    }
                }
            }
        } catch (Throwable $e) {
        }

        $wlsApiIdx = WhiteLabelServices_SemanticKeyToConfigOptionIndex('wls_api_product');
        $wlsApiCol = $wlsApiIdx ? WhiteLabelServices_ConfigOptionFieldName($wlsApiIdx) : 'configoption1';
        $whmcsProducts = Capsule::table('tblproducts')
            ->select(
                'tblproducts.id',
                'tblproducts.name',
                'tblproducts.description',
                'tblproducts.gid',
                'tblproducts.hidden',
                Capsule::raw('`tblproducts`.`' . $wlsApiCol . '` as wls_id'),
                'tblproductgroups.name as group_name',
                'tblpricing.monthly',
                'tblpricing.annually',
                'tblpricing.currency'
            )
            ->leftJoin('tblproductgroups', 'tblproducts.gid', '=', 'tblproductgroups.id')
            ->leftJoin('tblpricing', function ($join) use ($defaultCurrencyId) {
                $join->on('tblproducts.id', '=', 'tblpricing.relid')
                    ->where('tblpricing.type', '=', 'product')
                    ->where('tblpricing.currency', '=', $defaultCurrencyId);
            })
            ->where('tblproducts.servertype', 'WhiteLabelServices')
            ->orderBy('tblproducts.gid', 'asc')
            ->orderBy('tblproducts.id', 'asc')
            ->get();

        $ackHashes = [];
        try {
            if (Capsule::schema()->hasTable('mod_wls_settings')) {
                $ackRaw = Capsule::table('mod_wls_settings')->where('setting_key', 'product_desc_ack_hashes')->value('setting_value');
                $ackDecoded = is_string($ackRaw) && $ackRaw !== '' ? json_decode($ackRaw, true) : null;
                if (is_array($ackDecoded)) {
                    $ackHashes = $ackDecoded;
                }
            }
        } catch (Throwable $ackErr) {
        }

        $uiReqLang = (($_POST['lang'] ?? 'en') === 'tr') ? 'tr' : 'en';
        $persistedRsIds = WlsResellerProgram::getResellerExclusiveProductIds();
        $resellerDiscInfo = WlsResellerProgram::getActiveDiscountInfo($params, true);
        $effDiscRate = (float) ($resellerDiscInfo['effective_rate'] ?? 0.0);
        $matchedWlsIds = [];
        $matched = [];
        $matchedCounts = ['all' => 0, 'tr' => 0, 'de' => 0, 'us' => 0];
        $resellerMatchedCounts = ['all' => 0, 'tr' => 0, 'de' => 0, 'us' => 0];

        foreach ($whmcsProducts as $p) {
            $extractedId = WhiteLabelServices_ExtractProductId((string) ($p->wls_id ?? ''));
            $wlsId = $extractedId !== '' ? $extractedId : trim((string) ($p->wls_id ?? ''));
            if ($wlsId !== '') {
                $matchedWlsIds[(string) $wlsId] = true;
            }

            $wlsInfo = isset($wlsProducts[(string) $wlsId]) ? $wlsProducts[(string) $wlsId] : null;
            $locCode = $wlsInfo ? $wlsInfo['location_code'] : WlsCatalogHelper::detectLocationCode($p->name, (string) ($p->group_name ?? ''));
            $locMeta = WlsCatalogHelper::getLocationMeta($locCode);
            $priceCycle = $wlsInfo ? $wlsInfo['price_cycle'] : (((float) ($p->monthly ?? -1) < 0 && (float) ($p->annually ?? -1) >= 0) ? 'a' : 'm');
            $currentPrice = ($priceCycle === 'a' && (float) ($p->monthly ?? -1) < 0)
                ? max(0.0, (float) ($p->annually ?? 0))
                : max(0.0, (float) ($p->monthly ?? 0));

            $localDesc = (string) ($p->description ?? '');
            $apiDesc = $wlsInfo ? (string) ($wlsInfo['description'] ?? '') : '';
            $localSpecs = WlsCatalogHelper::extractSpecsSummary($localDesc);
            $apiSpecs = $wlsInfo ? ($wlsInfo['specs'] ?? []) : [];
            $localHash = WlsCatalogHelper::descriptionHash($localDesc);
            $apiHash = $apiDesc !== '' ? WlsCatalogHelper::descriptionHash($apiDesc) : '';
            $ackHash = (string) ($ackHashes[(string) $p->id] ?? '');
            $specDiff = ($wlsInfo && $apiDesc !== '') ? WlsCatalogHelper::diffSpecs($localSpecs, $apiSpecs) : [];
            $hasMarker = WlsCatalogHelper::hasSpecsMarker($localDesc);
            $descChanged = ($apiHash !== '' && $apiHash !== $localHash && $ackHash !== $apiHash);

            $matchedCounts['all']++;
            if (isset($matchedCounts[$locCode])) {
                $matchedCounts[$locCode]++;
            }

            $wlsListPrice = $wlsInfo ? (float) $wlsInfo['price'] : 0.0;
            $wlsCurr = $wlsInfo ? (string) $wlsInfo['currency'] : '-';
            $srcToDefRate = $wlsInfo ? $resolveSourceToDefaultRate($wlsCurr) : null;

            $isPersistedRs = isset($persistedRsIds[(int) $p->id]);
            $isItemRs = $wlsInfo ? (!empty($wlsInfo['is_reseller_exclusive']) || $isPersistedRs) : $isPersistedRs;
            $resolvedCatId = $wlsInfo ? (int) ($wlsInfo['category_id'] ?? $categoryId) : ($isPersistedRs ? WlsResellerProgram::RESELLER_EXCLUSIVE_CATEGORY_ID : 0);

            // Live verified: /api/category and /api/order return un-discounted list prices.
            // Apply active reseller tier discount ONLY to non-#77 products when no promo_code overrides it.
            $itemDiscRate = (!$isItemRs && $wlsInfo && $effDiscRate > 0) ? $effDiscRate : 0.0;
            $wlsNetPrice = $wlsInfo ? WlsResellerProgram::applyDiscountToPrice($wlsListPrice, $itemDiscRate, $isItemRs) : 0.0;
            $costListDefault = ($wlsInfo && $srcToDefRate !== null) ? round($wlsListPrice * $srcToDefRate, 6) : null;
            $costDefault = ($wlsInfo && $srcToDefRate !== null) ? round($wlsNetPrice * $srcToDefRate, 6) : null;

            $matchedCounts['all']++;
            if (isset($matchedCounts[$locCode])) {
                $matchedCounts[$locCode]++;
            }
            if ($isItemRs) {
                $resellerMatchedCounts['all']++;
                if (isset($resellerMatchedCounts[$locCode])) {
                    $resellerMatchedCounts[$locCode]++;
                }
            }

            $matched[] = [
                'whmcs_id' => (int) $p->id,
                'whmcs_name' => (string) $p->name,
                'whmcs_group_id' => (int) ($p->gid ?? 0),
                'whmcs_group_name' => (string) ($p->group_name ?? '-'),
                'whmcs_hidden' => (int) ($p->hidden ?? 0),
                'current_price' => $currentPrice,
                'price_cycle' => $priceCycle,
                'currency' => $p->currency ?: $defaultCurrencyId,
                'wls_id' => $wlsId,
                'wls_name' => $wlsInfo ? $wlsInfo['name'] : ($uiReqLang === 'tr' ? 'Kategori Dışı / Bulunamadı' : 'Out of category / Not found'),
                'wls_list_price' => round($wlsListPrice, 2),
                'wls_price' => round($wlsNetPrice, 2),
                'reseller_discount_rate' => $itemDiscRate,
                'wls_currency' => $wlsCurr,
                'category_id' => $resolvedCatId,
                'is_reseller_exclusive' => $isItemRs,
                'discount_eligible' => !$isItemRs,
                'source_to_default_rate' => $srcToDefRate !== null ? round($srcToDefRate, 8) : null,
                'cost_list_default' => $costListDefault,
                'cost_default' => $costDefault,
                'location_code' => $locCode,
                'wls_location' => $locMeta['short'],
                'location_flag' => $locMeta['flag'],
                'series' => $wlsInfo ? $wlsInfo['series'] : WlsCatalogHelper::detectSeries($p->name),
                'specs' => $wlsInfo ? $apiSpecs : $localSpecs,
                'local_specs' => $localSpecs,
                'spec_diff' => $specDiff,
                'has_spec_diff' => !empty($specDiff),
                'description_changed' => $descChanged,
                'description_has_marker' => $hasMarker,
                'local_description' => $localDesc,
                'wls_description' => $apiDesc,
                'local_hash' => $localHash,
                'api_hash' => $apiHash,
            ];
        }

        $unmatched = [];
        $unmatchedCounts = ['all' => 0, 'tr' => 0, 'de' => 0, 'us' => 0];
        foreach ($wlsProducts as $wlsId => $wls) {
            if (!isset($matchedWlsIds[(string) $wlsId])) {
                $lc = $wls['location_code'];
                $unmatchedCounts['all']++;
                if (isset($unmatchedCounts[$lc])) {
                    $unmatchedCounts[$lc]++;
                }
                $uSrcRate = $resolveSourceToDefaultRate($wls['currency']);
                $uIsRs = !empty($wls['is_reseller_exclusive']);
                $uListPrice = (float) $wls['price'];
                $uDiscRate = (!$uIsRs && $effDiscRate > 0) ? $effDiscRate : 0.0;
                $uNetPrice = WlsResellerProgram::applyDiscountToPrice($uListPrice, $uDiscRate, $uIsRs);
                $unmatched[] = [
                    'wls_id' => $wls['id'],
                    'wls_name' => $wls['name'],
                    'wls_list_price' => round($uListPrice, 2),
                    'wls_price' => round($uNetPrice, 2),
                    'reseller_discount_rate' => $uDiscRate,
                    'wls_currency' => $wls['currency'],
                    'category_id' => (int) ($wls['category_id'] ?? $categoryId),
                    'is_reseller_exclusive' => $uIsRs,
                    'discount_eligible' => !empty($wls['discount_eligible']),
                    'source_to_default_rate' => $uSrcRate !== null ? round($uSrcRate, 8) : null,
                    'cost_list_default' => $uSrcRate !== null ? round($uListPrice * $uSrcRate, 6) : null,
                    'cost_default' => $uSrcRate !== null ? round($uNetPrice * $uSrcRate, 6) : null,
                    'price_cycle' => $wls['price_cycle'],
                    'location_code' => $lc,
                    'wls_location' => $wls['location'],
                    'location_flag' => $wls['location_flag'],
                    'series' => $wls['series'],
                    'specs' => $wls['specs'],
                    'wls_description' => $wls['description'] ?? '',
                ];
            }
        }

        $hasGroupSlug = Capsule::schema()->hasColumn('tblproductgroups', 'slug');
        $rawGroups = Capsule::table('tblproductgroups')
            ->select($hasGroupSlug ? ['id', 'name', 'slug'] : ['id', 'name'])
            ->orderBy('order', 'asc')
            ->orderBy('id', 'asc')
            ->get();
        $whmcsGroups = is_array($rawGroups) ? $rawGroups : (is_object($rawGroups) && method_exists($rawGroups, 'all') ? $rawGroups->all() : []);

        $isCatResellerExclusive = WlsResellerProgram::isResellerExclusiveCategory($categoryId);
        $resellerTierInfo = null;
        if (!empty($resellerDiscInfo['active'])) {
            $resellerTierInfo = [
                'plan_key' => $resellerDiscInfo['plan_key'],
                'plan_name' => $resellerDiscInfo['plan_name'],
                'discount_rate' => $resellerDiscInfo['rate'],
                'effective_discount_rate' => $resellerDiscInfo['effective_rate'],
                'discount_active' => true,
                'promo_override' => !empty($resellerDiscInfo['promo_override']),
                'promo_code' => (string) ($resellerDiscInfo['promo_code'] ?? ''),
            ];
        }

        echo json_encode([
            'status' => 'success',
            'selected_category_id' => $categoryId,
            'selected_category_slug' => $selectedCategorySlug,
            'is_reseller_exclusive_category' => $isCatResellerExclusive,
            'reseller_exclusive_category_id' => WlsResellerProgram::RESELLER_EXCLUSIVE_CATEGORY_ID,
            'discount_eligible' => !$isCatResellerExclusive,
            'reseller_tier' => $resellerTierInfo,
            'default_currency_code' => $defaultCurrencyCode,
            'has_usd_currency' => $hasUsdCurrency,
            'usd_to_default_rate' => $hasUsdCurrency ? round($usdToDefaultRate, 6) : null,
            'currency_to_default_rates' => $currencyToDefaultRates,
            'locations' => WlsCatalogHelper::getLocations(),
            'location_counts' => [
                'matched' => $matchedCounts,
                'matched_reseller' => $resellerMatchedCounts,
                'unmatched' => $unmatchedCounts,
            ],
            'whmcs_groups' => $whmcsGroups,
            'matched' => $matched,
            'unmatched' => $unmatched,
            'products' => $matched,
        ]);
        exit;
    }

    if ($action === 'update_price') {
        if (!$hasUsdCurrency) {
            throw new Exception('WLS toptan maliyetleri USD bazlıdır. Fiyat güncellemeden önce WHMCS > Sistem Ayarları > Para Birimleri altında USD tanımlayın ve güncel kurunu girin.');
        }
        $items = $_POST['items'] ?? [];
        $margin = isset($_POST['margin']) && is_numeric($_POST['margin']) ? (float) $_POST['margin'] : 20.0;

        if (!is_array($items)) {
            throw new Exception('Geçersiz veri');
        }

        $count = 0;
        $marginMult = 1.0 + ($margin / 100.0);
        $currencies = Capsule::table('tblcurrencies')->get();
        $updDiscInfo = WlsResellerProgram::getActiveDiscountInfo($params, true);
        $updEffDiscRate = (float) ($updDiscInfo['effective_rate'] ?? 0.0);
        $updExclusiveIds = WlsResellerProgram::getResellerExclusiveProductIds();

        foreach ($items as $item) {
            $whmcsId = (int) ($item['whmcs_id'] ?? 0);
            $newPrice = (float) ($item['new_price'] ?? -1);
            $wlsId = wls_sanitize_api_segment($item['wls_id'] ?? '', true);
            $priceCycle = (string) ($item['price_cycle'] ?? 'm');

            if ($whmcsId > 0 && $newPrice >= 0) {
                $isWlsProduct = Capsule::table('tblproducts')
                    ->where('id', $whmcsId)
                    ->where('servertype', 'WhiteLabelServices')
                    ->exists();
                if (!$isWlsProduct) {
                    continue;
                }
                $isItemExclusive = isset($updExclusiveIds[$whmcsId]);
                $costMult = (!$isItemExclusive && $updEffDiscRate > 0) ? (1.0 - ($updEffDiscRate / 100.0)) : 1.0;
                $periods = [];
                if ($wlsId !== '') {
                    try {
                        $productDetails = wls_api_call($apiBaseUrl . '/api/order/' . rawurlencode($wlsId), $token);
                        if (isset($productDetails['product']['config']['product'])) {
                            foreach ($productDetails['product']['config']['product'] as $configItem) {
                                if (($configItem['id'] ?? '') === 'cycle' && isset($configItem['items'])) {
                                    foreach ($configItem['items'] as $periodItem) {
                                        $periods[$periodItem['value']] = (float) ($periodItem['price'] ?? 0);
                                    }
                                }
                            }
                        }
                    } catch (Throwable $e) {
                    }
                }

                foreach ($currencies as $curr) {
                    $currRate = ((float) ($curr->rate ?? 1.0)) > 0 ? (float) $curr->rate : 1.0;
                    $defMult = ((int) $curr->id === $defaultCurrencyId) ? 1.0 : ($currRate / $defaultCurrencyRate);
                    $usdMult = $currRate / $usdRate;
                    $updateData = [];

                    if ($priceCycle === 'a' && !isset($periods['m'])) {
                        $updateData['annually'] = number_format(round($newPrice * $defMult, 2), 2, '.', '');
                    } else {
                        $updateData['monthly'] = number_format(round($newPrice * $defMult, 2), 2, '.', '');
                    }

                    if (!empty($periods)) {
                        // Round ONLY after reseller discount, margin, and FX conversion (prevents intermediate USD rounding drift)
                        if (isset($periods['q'])) $updateData['quarterly'] = number_format(round((float) $periods['q'] * $costMult * $marginMult * $usdMult, 2), 2, '.', '');
                        if (isset($periods['s'])) $updateData['semiannually'] = number_format(round((float) $periods['s'] * $costMult * $marginMult * $usdMult, 2), 2, '.', '');
                        if (isset($periods['a']) && !isset($updateData['annually'])) $updateData['annually'] = number_format(round((float) $periods['a'] * $costMult * $marginMult * $usdMult, 2), 2, '.', '');
                        if (isset($periods['b'])) $updateData['biennially'] = number_format(round((float) $periods['b'] * $costMult * $marginMult * $usdMult, 2), 2, '.', '');
                        if (isset($periods['t'])) $updateData['triennially'] = number_format(round((float) $periods['t'] * $costMult * $marginMult * $usdMult, 2), 2, '.', '');
                    }

                    $pricingExists = Capsule::table('tblpricing')
                        ->where('type', 'product')
                        ->where('relid', $whmcsId)
                        ->where('currency', $curr->id)
                        ->exists();
                    if ($pricingExists) {
                        Capsule::table('tblpricing')
                            ->where('type', 'product')
                            ->where('relid', $whmcsId)
                            ->where('currency', $curr->id)
                            ->update($updateData);
                    } else {
                        Capsule::table('tblpricing')->insert(array_merge([
                            'type' => 'product',
                            'currency' => $curr->id,
                            'relid' => $whmcsId,
                            'msetupfee' => '0.00',
                            'qsetupfee' => '0.00',
                            'ssetupfee' => '0.00',
                            'asetupfee' => '0.00',
                            'bsetupfee' => '0.00',
                            'tsetupfee' => '0.00',
                            'monthly' => '-1.00',
                            'quarterly' => '-1.00',
                            'semiannually' => '-1.00',
                            'annually' => '-1.00',
                            'biennially' => '-1.00',
                            'triennially' => '-1.00',
                        ], $updateData));
                    }
                }
                $count++;
            }
        }

        echo json_encode(['status' => 'success', 'message' => "$count ürün güncellendi (tüm dönemler ve para birimleri)."]);
        exit;
    }

    if ($action === 'create_product') {
        if (!$hasUsdCurrency) {
            throw new Exception('WLS toptan maliyetleri USD bazlıdır. Ürün içe aktarmadan önce WHMCS > Sistem Ayarları > Para Birimleri altında USD tanımlayın ve güncel kurunu girin.');
        }
        $wlsId = wls_sanitize_api_segment($_POST['wls_id'] ?? '', true);
        $customName = trim((string) ($_POST['name'] ?? ''));
        $margin = isset($_POST['margin']) && is_numeric($_POST['margin']) ? max(0.0, min(500.0, (float) $_POST['margin'])) : 20.0;
        $groupMode = (string) ($_POST['group_mode'] ?? 'by_location');
        $targetGroupId = (int) ($_POST['target_group_id'] ?? 0);
        $brandPrefix = trim((string) ($_POST['brand_prefix'] ?? ''));
        $stripLocPrefix = !empty($_POST['strip_loc_prefix']) && $_POST['strip_loc_prefix'] !== '0';
        $hiddenFlag = (!empty($_POST['hidden']) && $_POST['hidden'] !== '0') ? 1 : 0;
        $reqCatId = (int) ($_POST['category_id'] ?? 0);
        $reqLocCode = strtolower(trim((string) ($_POST['location'] ?? '')));
        $isResellerImport = !empty($_POST['is_reseller_exclusive']) || WlsResellerProgram::isResellerExclusiveCategory($reqCatId) || ($groupMode === 'reseller');
        $sysWhmcsLang = preg_replace('/[^a-z0-9_-]/', '', strtolower(trim((string) Capsule::table('tblconfiguration')->where('setting', 'Language')->value('value'))));
        if ($sysWhmcsLang === '') {
            $sysWhmcsLang = 'english';
        }
        $requestedLang = strtolower(trim((string) ($_POST['lang'] ?? '')));
        // Prefer WHMCS system language so primary group name matches store default; if admin switched panel to TR while store is English, dynamic translations still serve both
        $primaryLangSlug = $sysWhmcsLang;
        if ($primaryLangSlug === 'english' && $requestedLang === 'tr') {
            // Keep store default primary, dynamic translations handle Turkish automatically
            $primaryLangSlug = 'english';
        }

        if ($wlsId === '') {
            throw new Exception('WLS ID gerekli');
        }

        // Prevent duplicate import for the same WLS product ID
        $apiSlotCheck = WhiteLabelServices_SemanticKeyToConfigOptionIndex('wls_api_product');
        $apiColCheck = $apiSlotCheck ? WhiteLabelServices_ConfigOptionFieldName($apiSlotCheck) : 'configoption1';
        $existingProducts = Capsule::table('tblproducts')
            ->select('id', 'name', Capsule::raw('`' . $apiColCheck . '` as wls_id'))
            ->where('servertype', 'WhiteLabelServices')
            ->get();
        foreach ($existingProducts as $ep) {
            $epId = WhiteLabelServices_ExtractProductId((string) ($ep->wls_id ?? ''));
            if ($epId !== '' && (string) $epId === (string) $wlsId) {
                throw new Exception("Bu WLS ürünü zaten mevcut (#{$ep->id} - {$ep->name}).");
            }
        }

        $productDetails = wls_api_call($apiBaseUrl . '/api/order/' . rawurlencode($wlsId), $token);
        if (!isset($productDetails['product'])) {
            throw new Exception("Ürün detayları API'den alınamadı");
        }

        $prod = $productDetails['product'];
        $rawApiName = (string) ($prod['name'] ?? 'Unknown Product');
        $description = (string) ($prod['description'] ?? '');
        if (!$isResellerImport && WlsResellerProgram::isResellerExclusiveCategory((int) ($prod['category_id'] ?? 0))) {
            $isResellerImport = true;
        }
        if (in_array($reqLocCode, ['tr', 'de', 'us'], true)) {
            $locCode = $reqLocCode;
        } else {
            $locCode = WlsCatalogHelper::detectLocationCode($customName !== '' ? $customName : $rawApiName, $description);
            if ($locCode === 'tr' && $customName !== '' && $customName !== $rawApiName) {
                $locCode = WlsCatalogHelper::detectLocationCode($rawApiName, $description);
            }
        }
        $locMeta = WlsCatalogHelper::getLocationMeta($locCode);
        $series = $isResellerImport ? 'reseller' : WlsCatalogHelper::detectSeries($rawApiName);

        if ($brandPrefix !== '' || $stripLocPrefix) {
            $productName = WlsCatalogHelper::formatBrandedName($customName !== '' ? $customName : $rawApiName, $brandPrefix, $stripLocPrefix);
        } else {
            $productName = $customName !== '' ? $customName : $rawApiName;
        }

        $periods = [];
        if (isset($prod['config']['product']) && is_array($prod['config']['product'])) {
            foreach ($prod['config']['product'] as $configItem) {
                if (($configItem['id'] ?? '') === 'cycle' && isset($configItem['items'])) {
                    foreach ($configItem['items'] as $item) {
                        $periods[$item['value']] = [
                            'price' => (float) ($item['price'] ?? 0),
                            'setup' => (float) ($item['setup'] ?? 0),
                        ];
                    }
                }
            }
        }

        // Resolve target WHMCS Product Group (location-aware, single, or user-selected existing group)
        $groupId = 0;
        $resolvedGroupName = '';
        if ($groupMode === 'existing' && $targetGroupId > 0) {
            $existingGrp = Capsule::table('tblproductgroups')->where('id', $targetGroupId)->first();
            if ($existingGrp) {
                $groupId = (int) $existingGrp->id;
                $resolvedGroupName = (string) $existingGrp->name;
            }
        }

        if ($groupId <= 0) {
            if ($groupMode === 'reseller' || ($isResellerImport && $groupMode !== 'single')) {
                $targetSlug = 'reseller-vps';
                $groupTranslations = [
                    'english' => ['Reseller Exclusive VPS', 'Base-Priced VPS Packages for Resellers'],
                    'turkish' => ['Bayilere Özel VPS', 'Bayiler İçin Sabit Temel Fiyatlı VPS Paketleri'],
                    'german' => ['Reseller-Exklusive VPS', 'Basispreis-VPS-Pakete für Wiederverkäufer'],
                    'french' => ['VPS Exclusifs Revendeurs', 'Forfaits VPS à tarif revendeur'],
                    'spanish' => ['VPS Exclusivos Revendedores', 'Paquetes VPS a precio base para revendedores'],
                    'russian' => ['VPS для реселлеров', 'Специальные пакеты VPS для реселлеров'],
                    'arabic' => ['VPS حصري للموزعين', 'باقات VPS بأسعار أساسية للموزعين'],
                    'azerbaijani' => ['Satıcılara Xüsusi VPS', 'Satıcılar üçün əsas qiymətli VPS paketləri'],
                ];
            } elseif ($groupMode === 'single') {
                $targetSlug = 'cloud-vps';
                $groupTranslations = [
                    'english' => ['Cloud Servers', 'High-Performance NVMe Cloud Servers'],
                    'turkish' => ['Cloud Sunucular', 'Yüksek Performanslı NVMe Cloud Sunucular'],
                    'german' => ['Cloud-Server', 'Leistungsstarke NVMe-Cloud-Server'],
                    'french' => ['Serveurs Cloud', 'Serveurs Cloud NVMe haute performance'],
                    'spanish' => ['Servidores Cloud', 'Servidores Cloud NVMe de alto rendimiento'],
                    'russian' => ['Облачные серверы', 'Высокопроизводительные NVMe облачные серверы'],
                    'arabic' => ['خوادم سحابية', 'خوادم سحابية NVMe عالية الأداء'],
                    'azerbaijani' => ['Bulud Serverlər', 'Yüksək performanslı NVMe bulud serverlər'],
                ];
            } else {
                // Default: by_location (localized across all WHMCS languages via tbldynamic_translations)
                $targetSlug = ($series === 'lxc') ? $locMeta['lxc_group_slug'] : $locMeta['group_slug'];
                $groupTranslations = WlsCatalogHelper::getGroupTranslations($locCode, $series);
            }

            $primaryPair = isset($groupTranslations[$primaryLangSlug])
                ? $groupTranslations[$primaryLangSlug]
                : $groupTranslations['english'];
            $targetName = $primaryPair[0];
            $targetHeadline = $primaryPair[1];

            $allCandidateNames = [];
            foreach ($groupTranslations as $pair) {
                $allCandidateNames[] = $pair[0];
            }

            $hasGroupSlug = Capsule::schema()->hasColumn('tblproductgroups', 'slug');
            $groupQuery = Capsule::table('tblproductgroups');
            if ($hasGroupSlug) {
                $groupQuery->where('slug', $targetSlug)->orWhereIn('name', $allCandidateNames);
            } else {
                $groupQuery->whereIn('name', $allCandidateNames);
            }
            $group = $groupQuery->first();

            if (!$group) {
                $grpInsert = [
                    'name' => $targetName,
                    'headline' => $targetHeadline,
                    'tagline' => '',
                    'orderfrmtpl' => '',
                    'disabledgateways' => '',
                    'hidden' => 0,
                    'order' => (int) ($locMeta['sort'] ?? 0),
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ];
                if ($hasGroupSlug) {
                    $grpInsert['slug'] = $targetSlug;
                }
                $groupId = (int) Capsule::table('tblproductgroups')->insertGetId($grpInsert);
                $resolvedGroupName = $targetName;
            } else {
                $groupId = (int) $group->id;
                $resolvedGroupName = (string) $group->name;
            }
            wls_seed_product_group_translations($groupId, $groupTranslations);
        }

        $welcomeEmailId = 0;
        $emailTemplate = Capsule::table('tblemailtemplates')
            ->where('name', 'LIKE', '%Dedicated%VPS%Welcome%')
            ->orWhere('name', 'LIKE', '%VPS%Server%Welcome%')
            ->first();
        if ($emailTemplate) {
            $welcomeEmailId = (int) $emailTemplate->id;
        }

        $serverGroupId = 0;
        $serverGroups = Capsule::table('tblservergroupsrel')
            ->where('serverid', $server->id)
            ->first();
        if ($serverGroups) {
            $serverGroupId = (int) $serverGroups->groupid;
        }

        $productInsert = [
            'type' => 'server',
            'gid' => $groupId,
            'name' => $productName,
            'description' => WlsCatalogHelper::wrapSpecsMarker($description),
            'hidden' => $hiddenFlag,
            'showdomainoptions' => 0,
            'welcomeemail' => $welcomeEmailId,
            'stockcontrol' => 0,
            'qty' => 0,
            'proratabilling' => 0,
            'proratadate' => 0,
            'proratachargenextmonth' => 0,
            'paytype' => 'recurring',
            'allowqty' => 0,
            'subdomain' => '',
            'autosetup' => 'payment',
            'servertype' => 'WhiteLabelServices',
            'servergroup' => $serverGroupId,
            'tax' => 0,
            'order' => 0,
            'retired' => 0,
            'is_featured' => 0,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        $apiSlot = WhiteLabelServices_SemanticKeyToConfigOptionIndex('wls_api_product');
        $formConfigSlot = WhiteLabelServices_SemanticKeyToConfigOptionIndex('wls_form_config');
        $encodedFormConfig = '';
        if (isset($prod['config']['forms']) && is_array($prod['config']['forms']) && !empty($prod['config']['forms'])) {
            $formsMap = [];
            foreach ($prod['config']['forms'] as $fk => $fItem) {
                if (is_array($fItem) && isset($fItem['id'])) {
                    $formsMap[(string) $fItem['id']] = $fItem;
                } else {
                    $formsMap[(string) $fk] = $fItem;
                }
            }
            $tmpJson = json_encode($formsMap, JSON_UNESCAPED_UNICODE);
            if (is_string($tmpJson) && WhiteLabelServices_IsValidStoredFormConfigJsonString($tmpJson)) {
                $encodedFormConfig = $tmpJson;
            }
        }
        for ($i = 1; $i <= 24; $i++) {
            $cf = WhiteLabelServices_ConfigOptionFieldName($i);
            if ($apiSlot !== null && $i === $apiSlot) {
                $productInsert[$cf] = $wlsId;
            } elseif ($formConfigSlot !== null && $i === $formConfigSlot) {
                $productInsert[$cf] = $encodedFormConfig;
            } else {
                $productInsert[$cf] = '';
            }
        }
        $productId = (int) Capsule::table('tblproducts')->insertGetId($productInsert);
        if ($isResellerImport) {
            WlsResellerProgram::markProductResellerExclusive($productId, $wlsId);
        }

        $marginMult = 1.0 + ($margin / 100.0);
        $createDiscInfo = WlsResellerProgram::getActiveDiscountInfo($params, true);
        $createDiscRate = (!$isResellerImport && !empty($createDiscInfo['effective_rate'])) ? (float) $createDiscInfo['effective_rate'] : 0.0;
        $costMult = $createDiscRate > 0 ? (1.0 - ($createDiscRate / 100.0)) : 1.0;

        $currencies = Capsule::table('tblcurrencies')->get();
        foreach ($currencies as $curr) {
            $currRate = ((float) ($curr->rate ?? 1.0)) > 0 ? (float) $curr->rate : 1.0;
            $rateMult = $currRate / $usdRate;
            // Round ONLY after reseller discount (non-#77 only), margin, and FX conversion
            $conv = function ($val, $applyDisc = true) use ($costMult, $marginMult, $rateMult) {
                $dm = $applyDisc ? $costMult : 1.0;
                return round((float) $val * $dm * $marginMult * $rateMult, 2);
            };

            $monthly = isset($periods['m']) ? $conv($periods['m']['price']) : -1;
            $quarterly = isset($periods['q']) ? $conv($periods['q']['price']) : -1;
            $semiannually = isset($periods['s']) ? $conv($periods['s']['price']) : -1;
            $annually = isset($periods['a']) ? $conv($periods['a']['price']) : -1;
            $biennially = isset($periods['b']) ? $conv($periods['b']['price']) : -1;
            $triennially = isset($periods['t']) ? $conv($periods['t']['price']) : -1;

            $msetup = isset($periods['m']) ? $conv($periods['m']['setup'], false) : 0;
            $qsetup = isset($periods['q']) ? $conv($periods['q']['setup'], false) : 0;
            $ssetup = isset($periods['s']) ? $conv($periods['s']['setup'], false) : 0;
            $asetup = isset($periods['a']) ? $conv($periods['a']['setup'], false) : 0;
            $bsetup = isset($periods['b']) ? $conv($periods['b']['setup'], false) : 0;
            $tsetup = isset($periods['t']) ? $conv($periods['t']['setup'], false) : 0;

            Capsule::table('tblpricing')->insert([
                'type' => 'product',
                'currency' => $curr->id,
                'relid' => $productId,
                'msetupfee' => number_format($msetup, 2, '.', ''),
                'qsetupfee' => number_format($qsetup, 2, '.', ''),
                'ssetupfee' => number_format($ssetup, 2, '.', ''),
                'asetupfee' => number_format($asetup, 2, '.', ''),
                'bsetupfee' => number_format($bsetup, 2, '.', ''),
                'tsetupfee' => number_format($tsetup, 2, '.', ''),
                'monthly' => number_format($monthly, 2, '.', ''),
                'quarterly' => number_format($quarterly, 2, '.', ''),
                'semiannually' => number_format($semiannually, 2, '.', ''),
                'annually' => number_format($annually, 2, '.', ''),
                'biennially' => number_format($biennially, 2, '.', ''),
                'triennially' => number_format($triennially, 2, '.', ''),
            ]);
        }

        $syncRes = wls_build_product_config_options($productId, $productName, $prod, $margin, $currencies, $defaultCurrencyId, $usdRate);
        wls_auto_link_upgrade_ladders();

        echo json_encode([
            'status' => 'success',
            'message' => "Ürün oluşturuldu: $productName (ID: $productId, Grup: $resolvedGroupName) - {$syncRes['count']} configurable option eklendi",
            'product_id' => $productId,
            'group_id' => $groupId,
            'group_name' => $resolvedGroupName,
            'location_code' => $locCode,
            'config_options' => $syncRes['count'],
            'config_group_id' => $syncRes['group_id'],
        ]);
        exit;
    }

    if ($action === 'auto_link_upgrades') {
        $linked = wls_auto_link_upgrade_ladders();
        echo json_encode([
            'status' => 'success',
            'linked_products' => $linked['products'],
            'linked_pairs' => $linked['pairs'],
            'message' => "Aynı lokasyon yükseltme merdiveni bağlandı: {$linked['products']} ürün, {$linked['pairs']} yükseltme bağlantısı.",
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'sync_config_options') {
        if (!$hasUsdCurrency) {
            throw new Exception('WLS toptan maliyetleri USD bazlıdır. Seçenek fiyatlarını senkronlamadan önce WHMCS > Sistem Ayarları > Para Birimleri altında USD tanımlayın ve güncel kurunu girin.');
        }
        $whmcsId = (int) ($_POST['whmcs_id'] ?? 0);
        $wlsId = wls_sanitize_api_segment($_POST['wls_id'] ?? '', true);
        $margin = isset($_POST['margin']) && is_numeric($_POST['margin']) ? (float) $_POST['margin'] : 20.0;

        if ($whmcsId <= 0 || $wlsId === '') {
            throw new Exception('Geçersiz ürün ID');
        }

        $whmcsProd = Capsule::table('tblproducts')->where('id', $whmcsId)->where('servertype', 'WhiteLabelServices')->first();
        if (!$whmcsProd) {
            throw new Exception('WHMCS ürünü bulunamadı');
        }

        $productDetails = wls_api_call($apiBaseUrl . '/api/order/' . rawurlencode($wlsId), $token);
        if (!isset($productDetails['product'])) {
            throw new Exception("Ürün yapılandırması API'den alınamadı");
        }

        $currencies = Capsule::table('tblcurrencies')->get();
        if (isset($productDetails['product']['config']['forms']) && is_array($productDetails['product']['config']['forms'])) {
            $formsMap = [];
            foreach ($productDetails['product']['config']['forms'] as $fk => $fItem) {
                if (is_array($fItem) && isset($fItem['id'])) {
                    $formsMap[(string) $fItem['id']] = $fItem;
                } else {
                    $formsMap[(string) $fk] = $fItem;
                }
            }
            $tmpJson = json_encode($formsMap, JSON_UNESCAPED_UNICODE);
            $fcCol = WhiteLabelServices_FormConfigStorageColumnName();
            if ($fcCol && is_string($tmpJson) && WhiteLabelServices_IsValidStoredFormConfigJsonString($tmpJson)) {
                Capsule::table('tblproducts')->where('id', $whmcsId)->update([$fcCol => $tmpJson]);
            }
        }
        $syncRes = wls_build_product_config_options($whmcsId, (string) $whmcsProd->name, $productDetails['product'], $margin, $currencies, $defaultCurrencyId, $usdRate, true);

        echo json_encode([
            'status' => 'success',
            'message' => "{$whmcsProd->name}: {$syncRes['count']} configurable option senkronize edildi.",
            'config_options' => $syncRes['count'],
            'config_group_id' => $syncRes['group_id'],
        ]);
        exit;
    }

    if ($action === 'sync_description') {
        $whmcsId = (int) ($_POST['whmcs_id'] ?? 0);
        $wlsId = wls_sanitize_api_segment($_POST['wls_id'] ?? '', true);
        $mode = strtolower(trim((string) ($_POST['mode'] ?? 'replace')));
        if (!in_array($mode, ['replace', 'marker'], true)) {
            $mode = 'replace';
        }
        if ($whmcsId <= 0 || $wlsId === '') {
            throw new Exception('Geçersiz ürün ID');
        }

        $whmcsProd = Capsule::table('tblproducts')->where('id', $whmcsId)->where('servertype', 'WhiteLabelServices')->first();
        if (!$whmcsProd) {
            throw new Exception('WHMCS ürünü bulunamadı');
        }

        $productDetails = wls_api_call($apiBaseUrl . '/api/order/' . rawurlencode($wlsId), $token);
        if (!isset($productDetails['product'])) {
            throw new Exception("Ürün açıklaması API'den alınamadı");
        }

        $apiDesc = (string) ($productDetails['product']['description'] ?? '');
        $currentDesc = (string) ($whmcsProd->description ?? '');
        $applyRes = WlsCatalogHelper::applyDescriptionUpdate($currentDesc, $apiDesc, $mode);
        if (empty($applyRes['ok'])) {
            if (($applyRes['reason'] ?? '') === 'no_marker') {
                throw new Exception('Bu ürün açıklamasında korumalı <!-- wls:specs --> bloğu bulunamadı. Birebir değiştirme seçeneğini kullanabilirsiniz.');
            }
            throw new Exception('API ürün açıklaması boş döndü.');
        }

        $nowSql = date('Y-m-d H:i:s');
        // Back up previous description before overwriting so resellers can recover custom copy
        try {
            if (Capsule::schema()->hasTable('mod_wls_settings')) {
                Capsule::table('mod_wls_settings')->updateOrInsert(
                    ['setting_key' => 'product_desc_backup_' . $whmcsId],
                    ['setting_value' => $currentDesc, 'updated_at' => $nowSql]
                );
            }
        } catch (Throwable $bkErr) {
        }

        Capsule::table('tblproducts')->where('id', $whmcsId)->update([
            'description' => $applyRes['html'],
            'updated_at' => $nowSql,
        ]);

        // Mark this API version as acknowledged
        $newApiHash = WlsCatalogHelper::descriptionHash($apiDesc);
        try {
            if (Capsule::schema()->hasTable('mod_wls_settings') && $newApiHash !== '') {
                $ackRaw = Capsule::table('mod_wls_settings')->where('setting_key', 'product_desc_ack_hashes')->value('setting_value');
                $ackMap = is_string($ackRaw) && $ackRaw !== '' ? json_decode($ackRaw, true) : [];
                if (!is_array($ackMap)) {
                    $ackMap = [];
                }
                $ackMap[(string) $whmcsId] = $newApiHash;
                Capsule::table('mod_wls_settings')->updateOrInsert(
                    ['setting_key' => 'product_desc_ack_hashes'],
                    ['setting_value' => json_encode($ackMap), 'updated_at' => $nowSql]
                );
            }
        } catch (Throwable $ackSaveErr) {
        }

        if (class_exists('WlsAuditLog')) {
            WlsAuditLog::record(0, 'catalog_desc_sync', 'ok', "Product #{$whmcsId} ({$whmcsProd->name}) description updated ({$mode}) from WLS #{$wlsId}");
        }

        echo json_encode([
            'status' => 'success',
            'mode' => $applyRes['mode'],
            'whmcs_id' => $whmcsId,
            'description' => $applyRes['html'],
            'api_hash' => $newApiHash,
            'specs' => WlsCatalogHelper::extractSpecsSummary($applyRes['html']),
            'message' => $applyRes['mode'] === 'marker'
                ? "{$whmcsProd->name}: Yalnız özellik bloğu güncellendi (özel metniniz korundu)."
                : "{$whmcsProd->name}: Ürün açıklaması API'den güncellendi (önceki metin yedeklendi).",
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'ack_description') {
        $whmcsId = (int) ($_POST['whmcs_id'] ?? 0);
        $apiHash = strtolower(trim((string) ($_POST['api_hash'] ?? '')));
        if ($whmcsId <= 0 || !preg_match('/^[a-f0-9]{64}$/', $apiHash)) {
            throw new Exception('Geçersiz ürün veya hash');
        }
        $whmcsProd = Capsule::table('tblproducts')->where('id', $whmcsId)->where('servertype', 'WhiteLabelServices')->first();
        if (!$whmcsProd) {
            throw new Exception('WHMCS ürünü bulunamadı');
        }
        $nowSql = date('Y-m-d H:i:s');
        if (Capsule::schema()->hasTable('mod_wls_settings')) {
            $ackRaw = Capsule::table('mod_wls_settings')->where('setting_key', 'product_desc_ack_hashes')->value('setting_value');
            $ackMap = is_string($ackRaw) && $ackRaw !== '' ? json_decode($ackRaw, true) : [];
            if (!is_array($ackMap)) {
                $ackMap = [];
            }
            $ackMap[(string) $whmcsId] = $apiHash;
            Capsule::table('mod_wls_settings')->updateOrInsert(
                ['setting_key' => 'product_desc_ack_hashes'],
                ['setting_value' => json_encode($ackMap), 'updated_at' => $nowSql]
            );
        }
        echo json_encode([
            'status' => 'success',
            'whmcs_id' => $whmcsId,
            'api_hash' => $apiHash,
            'message' => "{$whmcsProd->name}: Bu değişiklik yoksayıldı (yeni bir değişiklik olana kadar uyarı gösterilmez).",
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    throw new Exception('Geçersiz işlem');
} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

function wls_auto_link_upgrade_ladders() {
    $productsLinked = 0;
    $pairsCreated = 0;
    try {
        if (!Capsule::schema()->hasTable('tblproduct_upgrade_products')) {
            return ['products' => 0, 'pairs' => 0];
        }
        $defaultCurr = Capsule::table('tblcurrencies')->where('default', 1)->first()
            ?: Capsule::table('tblcurrencies')->orderBy('id', 'asc')->first();
        $currId = $defaultCurr ? (int) $defaultCurr->id : 1;

        $rawProds = Capsule::table('tblproducts')
            ->where('servertype', 'WhiteLabelServices')
            ->where('retired', 0)
            ->get();
        $prods = is_array($rawProds) ? $rawProds : (is_object($rawProds) && method_exists($rawProds, 'all') ? $rawProds->all() : []);
        $resellerExclusiveIds = class_exists('WlsResellerProgram') ? WlsResellerProgram::getResellerExclusiveProductIds() : [];

        $buckets = [];
        foreach ($prods as $p) {
            // Keep reseller-exclusive (#77) packages strictly isolated from retail upgrade ladders
            if (isset($resellerExclusiveIds[(int) $p->id])) {
                continue;
            }
            $loc = WlsCatalogHelper::detectLocationCode((string) $p->name, (string) ($p->description ?? ''));
            $isLxc = (stripos((string) $p->name, 'lxc') !== false || stripos((string) $p->name, 'container') !== false);
            $bucketKey = $loc . '|' . ($isLxc ? 'lxc' : 'vds');
            $pr = Capsule::table('tblpricing')->where('type', 'product')->where('relid', (int) $p->id)->where('currency', $currId)->first();
            $sortPrice = 0.0;
            if ($pr) {
                $m = (float) ($pr->monthly ?? -1);
                $a = (float) ($pr->annually ?? -1);
                $sortPrice = $m > 0 ? $m : ($a > 0 ? ($a / 12.0) : 0.0);
            }
            $buckets[$bucketKey][] = ['id' => (int) $p->id, 'price' => $sortPrice];
        }

        $hasCfgUpgradeCol = Capsule::schema()->hasColumn('tblproducts', 'configoptionsupgrade');
        $hasPkgUpgradeCol = Capsule::schema()->hasColumn('tblproducts', 'upgradepackages');

        // Enable configurable-options upgrades on every WLS product that has config option groups linked
        if ($hasCfgUpgradeCol) {
            foreach ($prods as $p) {
                $hasLinks = Capsule::table('tblproductconfiglinks')->where('pid', (int) $p->id)->exists();
                if ($hasLinks && empty($p->configoptionsupgrade)) {
                    Capsule::table('tblproducts')->where('id', (int) $p->id)->update(['configoptionsupgrade' => 1]);
                }
            }
        }

        foreach ($buckets as $bucketKey => $list) {
            if (count($list) < 2) continue;
            usort($list, function ($a, $b) {
                if ($a['price'] == $b['price']) return $a['id'] <=> $b['id'];
                return $a['price'] <=> $b['price'];
            });
            $count = count($list);
            for ($i = 0; $i < $count; $i++) {
                $srcId = (int) $list[$i]['id'];
                $srcPrice = (float) $list[$i]['price'];
                $targets = [];
                for ($j = $i + 1; $j < $count; $j++) {
                    // Upgrade-only ladder: never allow downgrades to lower or equal-priced packages
                    if ((float) $list[$j]['price'] > $srcPrice) {
                        $targets[] = (int) $list[$j]['id'];
                    }
                }
                Capsule::table('tblproduct_upgrade_products')->where('product_id', $srcId)->delete();
                foreach ($targets as $tid) {
                    Capsule::table('tblproduct_upgrade_products')->insert([
                        'product_id' => $srcId,
                        'upgrade_product_id' => $tid,
                    ]);
                    $pairsCreated++;
                }
                if ($hasPkgUpgradeCol) {
                    Capsule::table('tblproducts')->where('id', $srcId)->update(['upgradepackages' => !empty($targets) ? 1 : 0]);
                }
                if (!empty($targets)) {
                    $productsLinked++;
                }
            }
        }
    } catch (Throwable $e) {
    }
    return ['products' => $productsLinked, 'pairs' => $pairsCreated];
}

function wls_build_product_config_options($productId, $productName, array $prod, $margin, $currencies, $defaultCurrencyId, $defaultCurrencyRate, $reuseExistingGroup = false) {
    $forms = isset($prod['config']['forms']) && is_array($prod['config']['forms']) ? $prod['config']['forms'] : [];
    if (empty($forms)) {
        return ['count' => 0, 'group_id' => null];
    }

    $configGroupId = null;
    if ($reuseExistingGroup) {
        $existingLink = Capsule::table('tblproductconfiglinks')->where('pid', $productId)->first();
        if ($existingLink) {
            // Check if this config group is exclusively used by this product
            $linkCount = Capsule::table('tblproductconfiglinks')->where('gid', $existingLink->gid)->count();
            if ($linkCount === 1) {
                $configGroupId = (int) $existingLink->gid;
            }
        }
    }

    if (!$configGroupId) {
        $configGroupId = (int) Capsule::table('tblproductconfiggroups')->insertGetId([
            'name' => $productName . ' Options',
            'description' => 'Configurable options for ' . $productName,
        ]);
        Capsule::table('tblproductconfiglinks')->insert([
            'gid' => $configGroupId,
            'pid' => $productId,
        ]);
    }

    // Map existing options by normalized optionname when reusing group (never delete options linked to active hosting!)
    $existingOptionsByName = [];
    if ($reuseExistingGroup) {
        $existingOpts = Capsule::table('tblproductconfigoptions')->where('gid', $configGroupId)->get();
        foreach ($existingOpts as $eo) {
            $existingOptionsByName[strtolower(trim((string) $eo->optionname))] = $eo;
        }
    }

    $supportedTypes = ['select', 'slider', 'qty', 'sliderinput'];
    $configOptionCount = 0;

    foreach ($forms as $form) {
        $fieldType = (string) ($form['type'] ?? '');
        $fieldTitle = trim((string) ($form['title'] ?? ''));
        $metadata = isset($form['metadata']) && is_array($form['metadata']) ? $form['metadata'] : [];
        $metaVar = strtolower(trim((string) ($metadata['variable'] ?? '')));
        $config = isset($form['config']) && is_array($form['config']) ? $form['config'] : [];
        $items = isset($form['items']) && is_array($form['items']) ? $form['items'] : [];

        if (!in_array($fieldType, $supportedTypes, true) || $fieldTitle === '') {
            continue;
        }

        // Special handling for IP Address (ipamlimit) when 1 IP is included free (dontchargedefault=1):
        // Use WHMCS Dropdown (optiontype=1) so "1 IP Address (Included)" = $0.00, "2 IP Addresses" = 1x unit, etc.
        $initialVal = (int) ($config['initialval'] ?? $config['minvalue'] ?? 0);
        $minVal = (int) ($config['minvalue'] ?? 0);
        $maxVal = (int) ($config['maxvalue'] ?? 100);
        $isIncludedIpDropdown = ($metaVar === 'ipamlimit')
            && in_array($fieldType, ['slider', 'qty', 'sliderinput'], true)
            && !empty($config['dontchargedefault'])
            && $initialVal >= 1
            && $maxVal >= $initialVal
            && ($maxVal - $initialVal) <= 20;

        if ($isIncludedIpDropdown) {
            $configOptionCount++;
            $displayName = $fieldTitle; // "IP Address"
            $normNew = strtolower(trim($displayName));
            $normLegacy = strtolower('Additional ' . $fieldTitle);

            $existingOpt = null;
            if (isset($existingOptionsByName[$normNew])) {
                $existingOpt = $existingOptionsByName[$normNew];
            } elseif (isset($existingOptionsByName[$normLegacy])) {
                $existingOpt = $existingOptionsByName[$normLegacy];
            }

            $wasQtyOption = ($existingOpt && (int) $existingOpt->optiontype === 4);

            if ($existingOpt) {
                $optionId = (int) $existingOpt->id;
                Capsule::table('tblproductconfigoptions')
                    ->where('id', $optionId)
                    ->update([
                        'optionname' => $displayName,
                        'optiontype' => 1,
                        'qtyminimum' => 0,
                        'qtymaximum' => 0,
                        'order' => $configOptionCount,
                    ]);
            } else {
                $optionId = (int) Capsule::table('tblproductconfigoptions')->insertGetId([
                    'gid' => $configGroupId,
                    'optionname' => $displayName,
                    'optiontype' => 1,
                    'qtyminimum' => 0,
                    'qtymaximum' => 0,
                    'order' => $configOptionCount,
                    'hidden' => 0,
                ]);
            }

            $unitPrice = 0.0;
            $unitSetup = 0.0;
            if (!empty($items)) {
                $firstItem = reset($items);
                $unitPrice = (float) ($firstItem['unit_price'] ?? $firstItem['price'] ?? 0);
                $unitSetup = (float) ($firstItem['setup'] ?? 0);
            }
            $sellingPrice = round($unitPrice * (1 + $margin / 100), 2);
            $sellingSetup = round($unitSetup * (1 + $margin / 100), 2);

            $rawExistingSubs = Capsule::table('tblproductconfigoptionssub')
                ->where('configid', $optionId)
                ->orderBy('sortorder', 'asc')
                ->orderBy('id', 'asc')
                ->get();
            $existingSubs = is_array($rawExistingSubs) ? $rawExistingSubs : (is_object($rawExistingSubs) && method_exists($rawExistingSubs, 'all') ? $rawExistingSubs->all() : []);

            $existingSubsByCount = [];
            $legacySingleSub = null;
            foreach ($existingSubs as $es) {
                if (preg_match('/^\s*(\d+)\b/', (string) $es->optionname, $m)) {
                    $existingSubsByCount[(int) $m[1]] = $es;
                } elseif ($legacySingleSub === null) {
                    $legacySingleSub = $es;
                }
            }

            $subIdByCount = [];
            $sortOrder = 0;
            for ($ipCount = max(1, $minVal); $ipCount <= $maxVal; $ipCount++) {
                $sortOrder++;
                $extraUnits = max(0, $ipCount - $initialVal);
                $subLabel = ($ipCount <= $initialVal)
                    ? ($ipCount . ' IP Address (Included)')
                    : ($ipCount . ' IP Addresses');
                $subPrice = round($extraUnits * $sellingPrice, 2);
                $subSetup = $extraUnits > 0 ? round($extraUnits * $sellingSetup, 2) : 0.0;

                if (isset($existingSubsByCount[$ipCount])) {
                    $subId = (int) $existingSubsByCount[$ipCount]->id;
                    Capsule::table('tblproductconfigoptionssub')
                        ->where('id', $subId)
                        ->update(['optionname' => $subLabel, 'sortorder' => $sortOrder, 'hidden' => 0]);
                } elseif ($ipCount === $initialVal && $legacySingleSub !== null) {
                    // Preserve existing sub ID for included 1-IP tier so existing tblhostingconfigoptions stay valid
                    $subId = (int) $legacySingleSub->id;
                    Capsule::table('tblproductconfigoptionssub')
                        ->where('id', $subId)
                        ->update(['optionname' => $subLabel, 'sortorder' => $sortOrder, 'hidden' => 0]);
                    $legacySingleSub = null;
                } else {
                    $subId = (int) Capsule::table('tblproductconfigoptionssub')->insertGetId([
                        'configid' => $optionId,
                        'optionname' => $subLabel,
                        'sortorder' => $sortOrder,
                        'hidden' => 0,
                    ]);
                }

                $subIdByCount[$ipCount] = $subId;
                wls_upsert_configoption_pricing($subId, $subPrice, $subSetup, $currencies, $defaultCurrencyId, $defaultCurrencyRate);
            }

            // Migrate any existing tblhostingconfigoptions rows that used the old qty option
            if ($wasQtyOption && !empty($subIdByCount)) {
                $hostingRows = Capsule::table('tblhostingconfigoptions')->where('configid', $optionId)->get();
                foreach ($hostingRows as $hr) {
                    $oldQty = (int) ($hr->qty ?? 0);
                    $targetCount = ($oldQty > 1) ? min($maxVal, $oldQty) : $initialVal;
                    $targetSubId = $subIdByCount[$targetCount] ?? ($subIdByCount[$initialVal] ?? (int) $hr->optionid);
                    Capsule::table('tblhostingconfigoptions')
                        ->where('id', $hr->id)
                        ->update(['optionid' => $targetSubId, 'qty' => 0]);
                }
            }
            continue;
        }

        $optionType = 1; // Dropdown
        $qtyMinimum = 0;
        $qtyMaximum = 0;
        $includedQty = 0;

        if (in_array($fieldType, ['slider', 'qty', 'sliderinput'], true)) {
            $optionType = 4; // Quantity

            if (!empty($config['dontchargedefault']) && $initialVal > 0) {
                $includedQty = $initialVal;
                $qtyMinimum = 0;
                $qtyMaximum = max(0, $maxVal - $includedQty);
            } else {
                $qtyMinimum = $minVal;
                $qtyMaximum = $maxVal;
            }
        }

        $displayName = $includedQty > 0
            ? ('Additional ' . $fieldTitle . ' (' . $includedQty . ' Included)')
            : $fieldTitle;
        $configOptionCount++;
        $normKey = strtolower(trim($displayName));
        $legacyAdditionalKey = strtolower(trim('Additional ' . $fieldTitle));
        $legacyPrefix = $legacyAdditionalKey . ' (';

        $matchedExistingOpt = null;
        if (isset($existingOptionsByName[$normKey])) {
            $matchedExistingOpt = $existingOptionsByName[$normKey];
        } elseif ($includedQty > 0 && isset($existingOptionsByName[$legacyAdditionalKey])) {
            $matchedExistingOpt = $existingOptionsByName[$legacyAdditionalKey];
        } elseif ($includedQty > 0) {
            foreach ($existingOptionsByName as $eName => $eObj) {
                if (strpos($eName, $legacyPrefix) === 0) {
                    $matchedExistingOpt = $eObj;
                    break;
                }
            }
        }

        if ($matchedExistingOpt) {
            $optionId = (int) $matchedExistingOpt->id;
            Capsule::table('tblproductconfigoptions')
                ->where('id', $optionId)
                ->update([
                    'optionname' => $displayName,
                    'optiontype' => $optionType,
                    'qtyminimum' => $qtyMinimum,
                    'qtymaximum' => $qtyMaximum,
                    'order' => $configOptionCount,
                ]);
        } else {
            $optionId = (int) Capsule::table('tblproductconfigoptions')->insertGetId([
                'gid' => $configGroupId,
                'optionname' => $displayName,
                'optiontype' => $optionType,
                'qtyminimum' => $qtyMinimum,
                'qtymaximum' => $qtyMaximum,
                'order' => $configOptionCount,
                'hidden' => 0,
            ]);
        }

        $existingSubsByName = [];
        if ($reuseExistingGroup) {
            $existingSubs = Capsule::table('tblproductconfigoptionssub')->where('configid', $optionId)->get();
            foreach ($existingSubs as $es) {
                $existingSubsByName[strtolower(trim((string) $es->optionname))] = $es;
            }
        }

        if ($fieldType === 'select') {
            $subOrder = 0;
            foreach ($items as $item) {
                $itemTitle = trim((string) ($item['title'] ?? ''));
                if ($itemTitle === '') {
                    continue;
                }
                $subOrder++;
                $itemPrice = (float) ($item['price'] ?? $item['unit_price'] ?? 0);
                $itemSetup = (float) ($item['setup'] ?? 0);
                $sellingPrice = round($itemPrice * (1 + $margin / 100), 2);
                $sellingSetup = round($itemSetup * (1 + $margin / 100), 2);

                $subKey = strtolower($itemTitle);
                if (isset($existingSubsByName[$subKey])) {
                    $subId = (int) $existingSubsByName[$subKey]->id;
                    Capsule::table('tblproductconfigoptionssub')->where('id', $subId)->update(['sortorder' => $subOrder, 'hidden' => 0]);
                } else {
                    $subId = (int) Capsule::table('tblproductconfigoptionssub')->insertGetId([
                        'configid' => $optionId,
                        'optionname' => $itemTitle,
                        'sortorder' => $subOrder,
                        'hidden' => 0,
                    ]);
                }
                wls_upsert_configoption_pricing($subId, $sellingPrice, $sellingSetup, $currencies, $defaultCurrencyId, $defaultCurrencyRate);
            }
        } else {
            $unitPrice = 0.0;
            $unitSetup = 0.0;
            if (!empty($items)) {
                $firstItem = reset($items);
                $unitPrice = (float) ($firstItem['unit_price'] ?? $firstItem['price'] ?? 0);
                $unitSetup = (float) ($firstItem['setup'] ?? 0);
            }
            $sellingPrice = round($unitPrice * (1 + $margin / 100), 2);
            $sellingSetup = round($unitSetup * (1 + $margin / 100), 2);

            if ($metaVar === 'additional_storage') {
                $subDisplayLabel = 'GB';
            } elseif ($includedQty > 0) {
                $subDisplayLabel = 'Extra ' . $fieldTitle;
            } else {
                $subDisplayLabel = $fieldTitle;
            }
            $subKey = strtolower($subDisplayLabel);
            $legacySubKey = strtolower($fieldTitle);
            if (isset($existingSubsByName[$subKey])) {
                $subId = (int) $existingSubsByName[$subKey]->id;
            } elseif (isset($existingSubsByName[$legacySubKey])) {
                $subId = (int) $existingSubsByName[$legacySubKey]->id;
                Capsule::table('tblproductconfigoptionssub')->where('id', $subId)->update(['optionname' => $subDisplayLabel]);
            } elseif (!empty($existingSubsByName)) {
                $firstSub = reset($existingSubsByName);
                $subId = (int) $firstSub->id;
                Capsule::table('tblproductconfigoptionssub')->where('id', $subId)->update(['optionname' => $subDisplayLabel]);
            } else {
                $subId = (int) Capsule::table('tblproductconfigoptionssub')->insertGetId([
                    'configid' => $optionId,
                    'optionname' => $subDisplayLabel,
                    'sortorder' => 1,
                    'hidden' => 0,
                ]);
            }
            wls_upsert_configoption_pricing($subId, $sellingPrice, $sellingSetup, $currencies, $defaultCurrencyId, $defaultCurrencyRate);
        }
    }

    if ($configOptionCount > 0) {
        try {
            if (Capsule::schema()->hasColumn('tblproducts', 'configoptionsupgrade')) {
                Capsule::table('tblproducts')->where('id', (int) $productId)->update(['configoptionsupgrade' => 1]);
            }
        } catch (Throwable $e) {
        }
    }

    return ['count' => $configOptionCount, 'group_id' => $configGroupId];
}

function wls_upsert_configoption_pricing($subId, $sellingPrice, $sellingSetup, $currencies, $defaultCurrencyId, $usdRate) {
    $baseUsdRate = ((float) $usdRate > 0) ? (float) $usdRate : 1.0;
    foreach ($currencies as $curr) {
        $currRate = ((float) ($curr->rate ?? 1.0)) > 0 ? (float) $curr->rate : 1.0;
        $rateMult = $currRate / $baseUsdRate;
        $cPrice = round($sellingPrice * $rateMult, 2);
        $cSetup = round($sellingSetup * $rateMult, 2);

        $row = [
            'msetupfee' => number_format($cSetup, 2, '.', ''),
            'qsetupfee' => number_format($cSetup, 2, '.', ''),
            'ssetupfee' => number_format($cSetup, 2, '.', ''),
            'asetupfee' => number_format($cSetup, 2, '.', ''),
            'bsetupfee' => number_format($cSetup, 2, '.', ''),
            'tsetupfee' => number_format($cSetup, 2, '.', ''),
            'monthly' => number_format($cPrice, 2, '.', ''),
            'quarterly' => number_format(round($cPrice * 3, 2), 2, '.', ''),
            'semiannually' => number_format(round($cPrice * 6, 2), 2, '.', ''),
            'annually' => number_format(round($cPrice * 12, 2), 2, '.', ''),
            'biennially' => number_format(round($cPrice * 24, 2), 2, '.', ''),
            'triennially' => number_format(round($cPrice * 36, 2), 2, '.', ''),
        ];

        $exists = Capsule::table('tblpricing')
            ->where('type', 'configoptions')
            ->where('currency', $curr->id)
            ->where('relid', $subId)
            ->exists();

        if ($exists) {
            Capsule::table('tblpricing')
                ->where('type', 'configoptions')
                ->where('currency', $curr->id)
                ->where('relid', $subId)
                ->update($row);
        } else {
            Capsule::table('tblpricing')->insert(array_merge([
                'type' => 'configoptions',
                'currency' => $curr->id,
                'relid' => $subId,
            ], $row));
        }
    }
}

function wls_seed_product_group_translations($groupId, array $translationsByLang) {
    try {
        if ($groupId <= 0 || empty($translationsByLang) || !Capsule::schema()->hasTable('tbldynamic_translations')) {
            return;
        }
        $now = date('Y-m-d H:i:s');
        foreach ($translationsByLang as $langName => $pair) {
            if (!is_array($pair) || count($pair) < 2) {
                continue;
            }
            $entries = [
                ['product_group.{id}.name', (string) $pair[0]],
                ['product_group.{id}.headline', (string) $pair[1]],
            ];
            foreach ($entries as $entry) {
                list($relType, $text) = $entry;
                if ($text === '') {
                    continue;
                }
                $exists = Capsule::table('tbldynamic_translations')
                    ->where('related_type', $relType)
                    ->where('related_id', $groupId)
                    ->where('language', $langName)
                    ->exists();
                if (!$exists) {
                    Capsule::table('tbldynamic_translations')->insert([
                        'related_type' => $relType,
                        'related_id' => $groupId,
                        'language' => $langName,
                        'translation' => $text,
                        'input_type' => 'text',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    } catch (Throwable $e) {
    }
}

function wls_api_call($url, $token) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    WlsTelemetry::applyCurlHeaders($ch, ['Authorization: Bearer ' . $token, 'Accept: application/json'], 'admin_pricing');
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
