<?php

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

use WHMCS\Database\Capsule;

 
if (!class_exists('WlsTelemetry')) {
    require_once __DIR__ . '/lib/WlsTelemetry.php';
}
if (!class_exists('WLSTokenManager')) {
    require_once __DIR__ . '/lib/TokenManager.php';
}
if (!class_exists('WlsClusterConsole')) {
    require_once __DIR__ . '/lib/WlsClusterConsole.php';
}
if (!class_exists('WlsCapabilities')) {
    require_once __DIR__ . '/lib/WlsCapabilities.php';
}
if (!class_exists('WlsCatalogHelper')) {
    require_once __DIR__ . '/lib/WlsCatalogHelper.php';
}
if (!class_exists('WlsLang')) {
    require_once __DIR__ . '/lib/WlsLang.php';
}
if (!class_exists('WlsAuditLog')) {
    require_once __DIR__ . '/lib/WlsAuditLog.php';
}
if (!class_exists('WlsNotifier')) {
    require_once __DIR__ . '/lib/WlsNotifier.php';
}
if (!class_exists('WlsFeaturePolicy')) {
    require_once __DIR__ . '/lib/WlsFeaturePolicy.php';
}
if (!class_exists('WlsVmMetrics')) {
    require_once __DIR__ . '/lib/WlsVmMetrics.php';
}
if (!class_exists('WlsCloudFirewall')) {
    require_once __DIR__ . '/lib/WlsCloudFirewall.php';
}
if (!class_exists('WlsVmBackups')) {
    require_once __DIR__ . '/lib/WlsVmBackups.php';
}
if (!class_exists('WlsVmSnapshots')) {
    require_once __DIR__ . '/lib/WlsVmSnapshots.php';
}
if (!class_exists('WlsClientUiConfig')) {
    require_once __DIR__ . '/lib/WlsClientUiConfig.php';
}
if (!class_exists('WlsClientBanners')) {
    require_once __DIR__ . '/lib/WlsClientBanners.php';
}
if (!class_exists('WlsUpdater')) {
    require_once __DIR__ . '/lib/WlsUpdater.php';
}


 
define('WLS_RESULT_SUCCESS', 'wls_success');            
define('WLS_RESULT_RESCHEDULED', 'wls_rescheduled');    
define('WLS_RESULT_FAILED', 'wls_failed');              

 

 





function WLS_redactLogSecrets($message) {
    if (class_exists('WLSTokenManager') && method_exists('WLSTokenManager', 'redactSecrets')) {
        return WLSTokenManager::redactSecrets($message);
    }
    $str = (string) $message;
    $patterns = [
        '/("(?:password|serverpassword|rootpassword|access_token|refresh_token|refresh|token|ticket|pve_ticket|vnc_ticket|PVEAuthCookie|CSRFPreventionToken|telegram_bot_token|custom_webhook_secret)"\s*:\s*")((?:[^"\\\\]|\\\\.)*)("|$)/i' => '$1[REDACTED]$3',
        '/(\[(?:password|serverpassword|rootpassword|access_token|refresh_token|refresh|token|ticket|pve_ticket|vnc_ticket|PVEAuthCookie|CSRFPreventionToken|telegram_bot_token|custom_webhook_secret)\]\s*=>\s*)[^\r\n]*/i' => '$1[REDACTED]',
        '/(Authorization:\s*Bearer\s+)[^\s"\'\r\n]+/i' => '$1[REDACTED]',
        '/(CSRFPreventionToken:\s*)[^\s"\'\r\n]+/i' => '$1[REDACTED]',
        '/((?:password|serverpassword|rootpassword|access_token|refresh_token|refresh|token|ticket|vnc_ticket|pve_ticket|PVEAuthCookie|CSRFPreventionToken|telegram_bot_token|custom_webhook_secret)=)[^&\s"\'\r\n]+/i' => '$1[REDACTED]',
    ];
    foreach ($patterns as $regex => $replacement) {
        $res = @preg_replace($regex, $replacement, $str);
        if ($res !== null) {
            $str = $res;
        }
    }
    return $str;
}

function WLS_debugLog($message, $force = false) {
    static $debugMode = null;
    
    if ($debugMode === null) {
        try {
            $setting = Capsule::table('mod_wls_settings')
                ->where('setting_key', 'debug_mode')
                ->first();
            $debugMode = $setting && intval($setting->setting_value) === 1;
        } catch (Throwable $e) {
            $debugMode = false;
        }
    }
    
    if ($debugMode || $force) {
        logActivity("WLS: " . WLS_redactLogSecrets($message));
    }
}

function WhiteLabelServices_MetaData()
{
    return array(
        'DisplayName' => 'WhiteLabelServices VPS Module',
        'APIVersion' => '1.1',
        'RequiresServer' => true,
        'DefaultNonSSLPort' => '80',
        'DefaultSSLPort' => '443',
        'AdminSingleSignOnLabel' => 'Login to Panel as Admin',
        'NoEditNameservers' => true,
        'NoEditPassword' => true,
        'NoEditDomain' => true,
        'NoEditUsername' => true,
        'NoSSLOption' => true,
        'NoEditHostname' => false,
        'ServiceFeatures' => array(
            'changePassword' => false,  
        ),
        'Description' => 'WhiteLabelServices VPS Module provides complete integration for managing VPS services. <br><br><strong>Features:</strong><br>- Service Provisioning<br>- Integrated Admin Dashboard (Statistics, Tickets, Pricing)<br>- API Driven',
        'Author' => 'WhiteLabelServices',
        'Language' => 'english',
        'Homepage' => 'https://whitelabelservices.us',
        'Category' => 'Server',
    );
}

function WhiteLabelServices_TestConnection(array $params)
{
    try {
        $username = isset($params['serverusername']) ? trim((string) $params['serverusername']) : '';
        $password = isset($params['serverpassword']) ? (string) $params['serverpassword'] : '';
        if ($username === '' || $password === '') {
            return [
                'success' => false,
                'error' => 'API username and password are required',
            ];
        }

        if (!isset($params['serverhostname']) || trim((string) $params['serverhostname']) === '') {
            return [
                'success' => false,
                'error' => 'Server hostname is required',
            ];
        }

        $apiBaseUrl = WhiteLabelServices_getApiBaseUrl($params);
        $result = WLSTokenManager::validateClientLogin($params, $apiBaseUrl);

        if (!$result['success']) {
            return [
                'success' => false,
                'error' => $result['error'] ?? 'Authentication failed',
            ];
        }

        if (!empty($params['serverid'])) {
            $serverId = (int) $params['serverid'];
            WLSTokenManager::clearToken($serverId);
            if (!empty($result['token']) && !empty($result['refresh'])) {
                WLSTokenManager::updateTokens($serverId, $result['token'], $result['refresh']);
            } elseif (!WLSTokenManager::loginWithPassword($params, $apiBaseUrl)) {
                return [
                    'success' => false,
                    'error' => 'Invalid API login response',
                ];
            }
        }

        return [
            'success' => true,
            'error' => '',
        ];
    } catch (Throwable $e) {
        WLS_debugLog('Connection Error: ' . $e->getMessage());
        return [
            'success' => false,
            'error' => 'Connection error: ' . $e->getMessage(),
        ];
    }
}

function WhiteLabelServices_getToken($params, $forceRefresh = false) {
    return WLSTokenManager::getToken($params, $forceRefresh);
}

 


function WhiteLabelServices_buildPortalSsoRedirectUrl(array $params, $wlsServiceId = null) {
    $token = WLSTokenManager::getToken($params);
    if (!$token) {
        throw new Exception('Failed to obtain API token');
    }
    $base = rtrim(WhiteLabelServices_getApiBaseUrl($params), '/');
    $query = 'access_token=' . rawurlencode($token);
    if ($wlsServiceId) {
        return $base . '/clientarea/service/' . (int) $wlsServiceId . '/?' . $query;
    }
    return $base . '/clientarea/?' . $query;
}

function WhiteLabelServices_ServiceSingleSignOn(array $params) {
    return [
        'success' => false,
        'errorMsg' => 'Client Single Sign-On is disabled for security reasons.',
    ];
}

function WhiteLabelServices_AdminSingleSignOn(array $params) {
    try {
        return [
            'success' => true,
            'redirectTo' => WhiteLabelServices_buildPortalSsoRedirectUrl($params),
        ];
    } catch (Throwable $e) {
        return [
            'success' => false,
            'errorMsg' => $e->getMessage(),
        ];
    }
}

 
function WhiteLabelServices_getApiBaseUrl($params = null) {
     
    if (is_array($params) && !empty($params['serverhostname'])) {
        $h = trim((string) $params['serverhostname']);
        if ($h !== '') {
            $h = preg_replace('#^https?://#i', '', $h);
            return 'https://' . rtrim($h, '/');
        }
    }
    
     
    try {
        $server = Capsule::table('tblservers')
            ->where('type', 'WhiteLabelServices')
            ->where('disabled', 0)
            ->orderBy('active', 'desc')
            ->first();
        
        if ($server && !empty($server->hostname)) {
            $h = trim((string) $server->hostname);
            if ($h !== '') {
                $h = preg_replace('#^https?://#i', '', $h);
                return 'https://' . rtrim($h, '/');
            }
        }
    } catch (Throwable $e) {
        WLS_debugLog("getApiBaseUrl Error: " . $e->getMessage());
    }
    
     
    return 'https://portal.WLS.com';
}

 
function WhiteLabelServices_ExtractProductId($selectedOption) {
     
    if (empty($selectedOption)) {
        WLS_debugLog("Debug - ExtractProductId: Empty input");
        return false;
    }
    
     
    if (preg_match('/\((\d+)\)/', $selectedOption, $matches)) {
        WLS_debugLog("Debug - ExtractProductId found ID from parentheses: " . $matches[1]);
        return $matches[1];
    }
    
     
    if (is_numeric($selectedOption)) {
        WLS_debugLog("Debug - ExtractProductId found numeric ID: " . $selectedOption);
        return intval($selectedOption);
    }
    
     
    if (preg_match('/id[:\s]*(\d+)/i', $selectedOption, $matches)) {
        WLS_debugLog("Debug - ExtractProductId found ID from prefix: " . $matches[1]);
        return $matches[1];
    }
    
    WLS_debugLog("Debug - ExtractProductId failed to extract ID from: " . $selectedOption);
    return false;
}

 


function WhiteLabelServices_ModuleSemanticConfigKeys() {
    return array('wls_api_product', 'wls_promo_code', 'wls_form_config');
}

function WhiteLabelServices_SemanticKeyToConfigOptionIndex($semanticKey) {
    $keys = WhiteLabelServices_ModuleSemanticConfigKeys();
    $idx = array_search($semanticKey, $keys, true);
    return $idx === false ? null : ($idx + 1);
}

function WhiteLabelServices_ConfigOptionFieldName($index) {
    return 'configoption' . (int) $index;
}

function WhiteLabelServices_GetRawConfigOptionNFromSource($source, $n) {
    $field = WhiteLabelServices_ConfigOptionFieldName($n);
    if (is_array($source)) {
        return array_key_exists($field, $source) ? $source[$field] : null;
    }
    if (is_object($source) && isset($source->{$field})) {
        return $source->{$field};
    }
    return null;
}

function WhiteLabelServices_GetParamModuleOptionBySemantic($params, $semanticKey, $default = '') {
    if (!is_array($params)) {
        return $default;
    }
    $n = WhiteLabelServices_SemanticKeyToConfigOptionIndex($semanticKey);
    if ($n === null) {
        return $default;
    }
    $field = WhiteLabelServices_ConfigOptionFieldName($n);
    return array_key_exists($field, $params) ? $params[$field] : $default;
}

function WhiteLabelServices_GetProductModuleOptionBySemantic($product, $semanticKey, $default = '') {
    $n = WhiteLabelServices_SemanticKeyToConfigOptionIndex($semanticKey);
    if ($n === null) {
        return $default;
    }
    $field = WhiteLabelServices_ConfigOptionFieldName($n);
    if (is_object($product) && isset($product->{$field})) {
        return $product->{$field};
    }
    if (is_array($product) && array_key_exists($field, $product)) {
        return $product[$field];
    }
    return $default;
}

function WhiteLabelServices_IsValidStoredFormConfigJsonString($jsonString) {
    if (!is_string($jsonString) || trim($jsonString) === '') {
        return false;
    }
    $decoded = json_decode($jsonString, true);
    if (!is_array($decoded) || $decoded === array()) {
        return false;
    }
    $first = reset($decoded);
    if (!is_array($first)) {
        return false;
    }
    return isset($first['id'], $first['type'], $first['title']);
}

function WhiteLabelServices_ResolveWlsApiProductRaw($source) {
    $sem = WhiteLabelServices_GetProductModuleOptionBySemantic($source, 'wls_api_product', '');
    $sem = trim((string) $sem);
    if ($sem !== '' && WhiteLabelServices_ExtractProductId($sem)) {
        return $sem;
    }
    for ($i = 1; $i <= 24; $i++) {
        $v = WhiteLabelServices_GetRawConfigOptionNFromSource($source, $i);
        if ($v === null || $v === '') {
            continue;
        }
        $s = trim((string) $v);
        if ($s !== '' && WhiteLabelServices_ExtractProductId($s)) {
            return $s;
        }
    }
    return '';
}

function WhiteLabelServices_ResolveFormConfigJsonString($source) {
    $try = array();
    $sem = WhiteLabelServices_GetProductModuleOptionBySemantic($source, 'wls_form_config', '');
    $sem = is_string($sem) ? trim($sem) : '';
    if ($sem !== '') {
        $try[] = $sem;
    }
    $legacy8 = WhiteLabelServices_GetRawConfigOptionNFromSource($source, 8);
    if (is_string($legacy8) && trim($legacy8) !== '') {
        $try[] = trim($legacy8);
    }
    foreach ($try as $s) {
        if (WhiteLabelServices_IsValidStoredFormConfigJsonString($s)) {
            return $s;
        }
    }
    for ($i = 1; $i <= 24; $i++) {
        $s = WhiteLabelServices_GetRawConfigOptionNFromSource($source, $i);
        if (!is_string($s) || trim($s) === '') {
            continue;
        }
        $t = trim($s);
        if ($t === '' || $t[0] !== '{') {
            continue;
        }
        if (WhiteLabelServices_IsValidStoredFormConfigJsonString($t)) {
            return $t;
        }
    }
    return '';
}

function WhiteLabelServices_DecodeFormConfigFromSource($source) {
    $s = WhiteLabelServices_ResolveFormConfigJsonString($source);
    if ($s === '') {
        return null;
    }
    $d = json_decode($s, true);
    return is_array($d) ? $d : null;
}

function WhiteLabelServices_ResolvePromoCodeFromParams($params) {
    if (!is_array($params)) {
        return '';
    }
    $p = trim((string) WhiteLabelServices_GetParamModuleOptionBySemantic($params, 'wls_promo_code', ''));
    if ($p !== '') {
        return $p;
    }
    $productRaw = WhiteLabelServices_ResolveWlsApiProductRaw($params);
    $formStr = WhiteLabelServices_ResolveFormConfigJsonString($params);
    for ($i = 1; $i <= 24; $i++) {
        $v = WhiteLabelServices_GetRawConfigOptionNFromSource($params, $i);
        if ($v === null || $v === '') {
            continue;
        }
        $t = trim((string) $v);
        if ($t === '' || strcasecmp($t, 'on') === 0) {
            continue;
        }
        if ($productRaw !== '' && $t === $productRaw) {
            continue;
        }
        if ($formStr !== '' && $t === $formStr) {
            continue;
        }
        if (WhiteLabelServices_ExtractProductId($t)) {
            continue;
        }
        if (strlen($t) > 1 && $t[0] === '{') {
            continue;
        }
        if (strlen($t) <= 128 && strpos($t, "\n") === false) {
            return $t;
        }
    }
    return '';
}

function WhiteLabelServices_ProductHasWlsSetup($product) {
    $raw = WhiteLabelServices_ResolveWlsApiProductRaw($product);
    if ($raw === '' || !WhiteLabelServices_ExtractProductId($raw)) {
        return false;
    }
    return WhiteLabelServices_DecodeFormConfigFromSource($product) !== null;
}

function WhiteLabelServices_ParamsMergeProductConfigOptions($product, array $base = array()) {
    if (!$product || !is_object($product)) {
        return $base;
    }
    for ($i = 1; $i <= 24; $i++) {
        $f = WhiteLabelServices_ConfigOptionFieldName($i);
        if (isset($product->{$f})) {
            $base[$f] = $product->{$f};
        }
    }
    return $base;
}

 


function WhiteLabelServices_BuildModuleParamsFromHostingId($serviceId) {
    $serviceId = (int) $serviceId;
    if ($serviceId < 1) {
        return null;
    }
    $service = Capsule::table('tblhosting')->where('id', $serviceId)->first();
    if (!$service) {
        return null;
    }
    $product = Capsule::table('tblproducts')->where('id', $service->packageid)->first();
    if (!$product || $product->servertype !== 'WhiteLabelServices') {
        return null;
    }
    $params = WhiteLabelServices_ParamsMergeProductConfigOptions($product, [
        'serviceid' => $serviceId,
        'packageid' => (int) $service->packageid,
        'pid' => (int) $service->packageid,
        'domain' => $service->domain,
        'status' => (string) ($service->domainstatus ?? ''),
        'billingcycle' => $service->billingcycle,
    ]);
    $customFields = [];
    $customFieldValues = Capsule::table('tblcustomfieldsvalues')
        ->join('tblcustomfields', 'tblcustomfieldsvalues.fieldid', '=', 'tblcustomfields.id')
        ->where('tblcustomfieldsvalues.relid', $serviceId)
        ->where('tblcustomfields.type', 'product')
        ->select('tblcustomfields.fieldname', 'tblcustomfieldsvalues.value')
        ->get();
    foreach ($customFieldValues as $field) {
        $customFields[$field->fieldname] = $field->value;
    }
    $params['customfields'] = $customFields;
    $configOptions = [];
    $configValues = Capsule::table('tblhostingconfigoptions')
        ->join('tblproductconfigoptions', 'tblhostingconfigoptions.configid', '=', 'tblproductconfigoptions.id')
        ->leftJoin('tblproductconfigoptionssub', 'tblhostingconfigoptions.optionid', '=', 'tblproductconfigoptionssub.id')
        ->where('tblhostingconfigoptions.relid', $serviceId)
        ->select(
            'tblproductconfigoptions.optionname',
            'tblproductconfigoptions.optiontype',
            'tblhostingconfigoptions.qty',
            'tblproductconfigoptionssub.optionname as value'
        )
        ->get();
    foreach ($configValues as $option) {
        $optType = (int) ($option->optiontype ?? 0);
        if ($optType === 4) {
            $configOptions[$option->optionname] = (int) ($option->qty ?? 0);
        } elseif ($optType === 3) {
            $configOptions[$option->optionname] = ((int) ($option->qty ?? 0) > 0) ? (($option->value ?? '') !== '' ? $option->value : 'Yes') : 'None';
        } else {
            $configOptions[$option->optionname] = $option->value ?? '';
        }
    }
    $params['configoptions'] = $configOptions;
    $server = null;
    if (!empty($service->server)) {
        $server = Capsule::table('tblservers')
            ->where('id', (int) $service->server)
            ->where('type', 'WhiteLabelServices')
            ->where('disabled', 0)
            ->first();
    }
    if (!$server) {
        $server = Capsule::table('tblservers')
            ->where('type', 'WhiteLabelServices')
            ->where('disabled', 0)
            ->orderBy('active', 'desc')
            ->first();
    }
    if ($server) {
        $params['serverid'] = $server->id;
        $params['serverhostname'] = $server->hostname;
        $params['serverusername'] = $server->username;
        $params['serverpassword'] = decrypt($server->password);
    }
    return $params;
}

function WhiteLabelServices_FormConfigStorageColumnName() {
    $n = WhiteLabelServices_SemanticKeyToConfigOptionIndex('wls_form_config');
    return $n === null ? 'configoption3' : WhiteLabelServices_ConfigOptionFieldName($n);
}

 
function WhiteLabelServices_ConfigOptions() {
    try {
         
        $server = Capsule::table('tblservers')
            ->where('type', 'WhiteLabelServices')
            ->where('disabled', 0)
            ->orderBy('active', 'desc')
            ->first();
        
        $options = [];
        
        if (!$server) {
            WLS_debugLog("ConfigOptions - No active server found");
        } else {
            WLS_debugLog("ConfigOptions - Server found: " . $server->hostname);
            
            $params = [
                'serverid' => $server->id,
                'serverhostname' => $server->hostname,
                'serverusername' => $server->username,
                'serverpassword' => decrypt($server->password)
            ];
            
            $token = WLSTokenManager::getToken($params);
            
            if (!$token) {
                WLS_debugLog("ConfigOptions - Token could not be retrieved");
            } else {
                WLS_debugLog("ConfigOptions - Token retrieved successfully");
                $apiBaseUrl = 'https://' . $server->hostname;
                
                 
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $apiBaseUrl . '/api/category');
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                WlsTelemetry::applyCurlHeaders($ch, ['Authorization: Bearer ' . $token], 'portal_api');
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
                curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
                if (defined('CURLPROTO_HTTPS')) { curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS); }
                curl_setopt($ch, CURLOPT_TIMEOUT, 30);
                $response = curl_exec($ch);
                $curlError = curl_error($ch);
                curl_close($ch);
                
                if ($curlError) {
                    WLS_debugLog("ConfigOptions - cURL Error: " . $curlError);
                }
                
                WLS_debugLog("ConfigOptions - Category API Response: " . substr($response, 0, 300));
                
                $categories = json_decode($response, true);
                
                if ($categories && isset($categories['categories'])) {
                    WLS_debugLog("ConfigOptions - Found " . count($categories['categories']) . " categories");
                    
                     
                    $allowedSlugs = ['clouds', 'vps', 'cloud', 'cloud-server', 'cloud-vps', 'containers', 'container'];
                    $groupedByLoc = ['tr' => [], 'de' => [], 'us' => []];
                    $catsToFetch = [];
                    $seenCatIds = [];

                    $collectConfigCats = function (array $nodes) use (&$collectConfigCats, &$catsToFetch, &$seenCatIds, $allowedSlugs) {
                        foreach ($nodes as $node) {
                            if (!is_array($node)) {
                                continue;
                            }
                            $nid = isset($node['id']) ? (string) $node['id'] : '';
                            $nslug = strtolower(trim((string) ($node['slug'] ?? '')));
                            if ($nid !== '' && ((int) $nid === 77 || in_array($nslug, $allowedSlugs, true))) {
                                if (!isset($seenCatIds[$nid])) {
                                    $seenCatIds[$nid] = true;
                                    $catsToFetch[] = ['id' => $nid, 'name' => (string) ($node['name'] ?? ''), 'slug' => $nslug];
                                }
                            }
                            if (!empty($node['subcategories']) && is_array($node['subcategories'])) {
                                $collectConfigCats($node['subcategories']);
                            }
                        }
                    };
                    $collectConfigCats(is_array($categories['categories']) ? $categories['categories'] : []);

                    foreach ($catsToFetch as $cat) {
                        $catId = $cat['id'];

                        $ch2 = curl_init();
                        curl_setopt($ch2, CURLOPT_URL, $apiBaseUrl . '/api/category/' . rawurlencode((string) $catId) . '/product');
                        curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
                        WlsTelemetry::applyCurlHeaders($ch2, ['Authorization: Bearer ' . $token], 'portal_api');
                        curl_setopt($ch2, CURLOPT_SSL_VERIFYPEER, true);
                        curl_setopt($ch2, CURLOPT_SSL_VERIFYHOST, 2);
                        curl_setopt($ch2, CURLOPT_FOLLOWLOCATION, false);
                        if (defined('CURLPROTO_HTTPS')) { curl_setopt($ch2, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS); }

                        curl_setopt($ch2, CURLOPT_TIMEOUT, 30);
                        $prodResponse = curl_exec($ch2);
                        curl_close($ch2);

                        $prodData = json_decode($prodResponse, true);

                        $products = [];
                        if ($prodData && isset($prodData['products'])) {
                            $products = $prodData['products'];
                        } elseif ($prodData && isset($prodData['category']['products'])) {
                            $products = $prodData['category']['products'];
                        } elseif ($prodData && isset($prodData['items'])) {
                            $products = $prodData['items'];
                        }

                        foreach ($products as $prod) {
                            if (isset($prod['id']) && isset($prod['name'])) {
                                $locCode = WlsCatalogHelper::detectLocationCode($prod['name'], $prod['description'] ?? '');
                                $locTag = strtoupper($locCode);
                                if (!isset($groupedByLoc[$locCode])) {
                                    $groupedByLoc[$locCode] = [];
                                }
                                $groupedByLoc[$locCode][$prod['id']] = '[' . $locTag . '] ' . $prod['name'] . ' (' . $prod['id'] . ')';
                            }
                        }
                    }
                    foreach (array_keys($groupedByLoc) as $lc) {
                        foreach ($groupedByLoc[$lc] as $pid => $plabel) {
                            $options[$pid] = $plabel;
                        }
                    }
                } else {
                    WLS_debugLog("ConfigOptions - No categories found in response");
                }
            }
        }
        
        WLS_debugLog("ConfigOptions - Total products found: " . count($options));
        
         
        $adminLang = $_SESSION['adminlang'] ?? 'english';
        
         
        $lang = [
            'english' => [
                'select_product' => 'API Product',
                'select_placeholder' => '-- Select Product --',
                'no_server' => '-- Configure server connection first --',
                'product_desc' => 'Select the API product that this WHMCS product will provision',
                'promo_code' => 'Promo Code',
                'promo_desc' => 'Promotion code for this product (leave empty to use global setting)',
                'form_config' => 'Form Config',
                'form_desc' => 'API form configuration (auto-filled)',
            ],
            'turkish' => [
                'select_product' => 'API Ürünü',
                'select_placeholder' => '-- Ürün Seçin --',
                'no_server' => '-- Önce sunucu bağlantısı yapın --',
                'product_desc' => 'Bu WHMCS ürününün oluşturacağı API ürününü seçin',
                'promo_code' => 'Promosyon Kodu',
                'promo_desc' => 'Bu ürün için kullanılacak promosyon kodu (boş bırakılırsa genel ayar kullanılır)',
                'form_config' => 'Form Yapılandırması',
                'form_desc' => 'API form yapılandırması (otomatik doldurulur)',
            ],
        ];
        
         
        $t = $lang['english'];
        if (isset($lang[$adminLang])) {
            $t = $lang[$adminLang];
        }
        
         
        if (empty($options)) {
            $options = ['' => $t['no_server']];
        } else {
            $options = ['' => $t['select_placeholder']] + $options;
        }

         
        
        return [
            $t['select_product'] => [
                'Type' => 'dropdown',
                'Options' => $options,
                'Description' => $t['product_desc'],
            ],
            $t['promo_code'] => [
                'Type' => 'text',
                'Size' => 25,
                'Default' => '',
                'Description' => $t['promo_desc'],
            ],
            $t['form_config'] => [
                'Type' => 'textarea',
                'Rows' => 3,
                'Cols' => 50,
                'Default' => '',
                'Description' => $t['form_desc'],
            ],
        ];
        
    } catch (Throwable $e) {
        WLS_debugLog("ConfigOptions Error: " . $e->getMessage());
        return [
            'Product Selection' => [
                'Type' => 'dropdown',
                'Options' => ['' => 'Error: ' . $e->getMessage()],
                'Description' => 'Product selection loaded from WLS API',
            ],
        ];
    }
}

 


function WhiteLabelServices_FetchOrderProductConfig($apiBaseUrl, $token, $wlsProductId) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, rtrim($apiBaseUrl, '/') . '/api/order/' . $wlsProductId);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    WlsTelemetry::applyCurlHeaders($ch, [
        'Accept: application/json',
        'Authorization: Bearer ' . $token,
    ], 'portal_api');
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    if (defined('CURLPROTO_HTTPS')) {
        curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS);
    }
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    $configResponse = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($httpCode !== 200) {
        WLS_debugLog('FetchOrderProductConfig HTTP ' . $httpCode . ' ' . substr((string) $configResponse, 0, 300));
        return null;
    }
    $decoded = json_decode($configResponse, true);
    return is_array($decoded) ? $decoded : null;
}

function WhiteLabelServices_IsOsTemplateOrderForm($form) {
    if (!is_array($form)) {
        return false;
    }
    $meta = isset($form['metadata']) && is_array($form['metadata']) ? $form['metadata'] : [];
    if (!empty($meta['key']) && strtolower((string) $meta['key']) === 'template') {
        return true;
    }
    if (!empty($meta['variable']) && strtolower((string) $meta['variable']) === 'os') {
        return true;
    }
    if (!empty($meta['category']) && strtolower((string) $meta['category']) === 'template') {
        return true;
    }
    $title = isset($form['title']) ? strtolower((string) $form['title']) : '';
    return ($title !== '' && strpos($title, 'os') !== false && strpos($title, 'template') !== false);
}

function WhiteLabelServices_NormalizeOsLabel($s) {
    return strtolower(trim(preg_replace('/\s+/', ' ', (string) $s)));
}


function WhiteLabelServices_ResolveOsTemplateItemIdFromForm($form, $customerOsLabel) {
    $want = WhiteLabelServices_NormalizeOsLabel($customerOsLabel);
    if ($want === '') {
        return null;
    }
    if (!empty($form['items']) && is_array($form['items'])) {
        foreach ($form['items'] as $item) {
            if (!is_array($item) || !isset($item['id'])) {
                continue;
            }
            $t = WhiteLabelServices_NormalizeOsLabel(isset($item['title']) ? $item['title'] : '');
            if ($t !== '' && $t === $want) {
                return (int) $item['id'];
            }
        }
    }
    if (!empty($form['metadata']['items']) && is_array($form['metadata']['items'])) {
        foreach ($form['metadata']['items'] as $mid => $row) {
            if (!is_array($row)) {
                continue;
            }
            $name = WhiteLabelServices_NormalizeOsLabel(isset($row['name']) ? $row['name'] : '');
            if ($name !== '' && $name === $want) {
                return (int) $mid;
            }
        }
    }
    if (!empty($form['textvalue']) && is_array($form['textvalue'])) {
        foreach ($form['textvalue'] as $tid => $label) {
            if (WhiteLabelServices_NormalizeOsLabel($label) === $want) {
                return (int) $tid;
            }
        }
    }
    if (!empty($form['items']) && is_array($form['items'])) {
        foreach ($form['items'] as $item) {
            if (!is_array($item) || !isset($item['id'], $item['title'])) {
                continue;
            }
            $t = WhiteLabelServices_NormalizeOsLabel($item['title']);
            if ($t !== '' && (strpos($want, $t) !== false || strpos($t, $want) !== false)) {
                return (int) $item['id'];
            }
        }
    }
    return null;
}


 


function WhiteLabelServices_generateFieldNameFromApiForm($form) {
    if (!is_array($form)) {
        return '';
    }
    $sim = array(
        'id' => isset($form['id']) ? $form['id'] : 0,
        'type' => isset($form['type']) ? $form['type'] : '',
        'metadata' => array(),
    );
    if (isset($form['metadata']) && is_array($form['metadata'])) {
        $sim['metadata'] = $form['metadata'];
    } elseif (!empty($form['variable'])) {
        $sim['metadata'] = array('variable' => $form['variable']);
    }
    return WhiteLabelServices_generateFieldName($sim);
}

 


function WhiteLabelServices_StoredFormConfigToApiFormShape($row) {
    if (!is_array($row)) {
        return array('id' => 0, 'type' => '', 'title' => '', 'metadata' => array());
    }
    $meta = isset($row['metadata']) && is_array($row['metadata']) ? $row['metadata'] : array();
    if (!empty($row['variable'])) {
        $meta['variable'] = $row['variable'];
    }
    return array(
        'id' => isset($row['id']) ? $row['id'] : 0,
        'type' => isset($row['type']) ? $row['type'] : '',
        'title' => isset($row['title']) ? $row['title'] : '',
        'metadata' => $meta,
    );
}

function WhiteLabelServices_ConfigOptionKeyExactMatchOrderForm($form, $optionName) {
    $opt = WhiteLabelServices_NormalizeOsLabel($optionName);
    $title = WhiteLabelServices_NormalizeOsLabel(isset($form['title']) ? $form['title'] : '');
    return ($opt !== '' && $title !== '' && $opt === $title);
}

 


function WhiteLabelServices_ConfigOptionKeyFuzzyMatchOrderForm($form, $optionName) {
    if (WhiteLabelServices_ConfigOptionKeyExactMatchOrderForm($form, $optionName)) {
        return false;
    }
    $opt = WhiteLabelServices_NormalizeOsLabel($optionName);
    if ($opt === '') {
        return false;
    }
    $meta = isset($form['metadata']) && is_array($form['metadata']) ? $form['metadata'] : array();
    $variable = isset($meta['variable']) ? strtolower((string) $meta['variable']) : '';

    $varHints = array(
        'ipamlimit' => array('ip address', 'additional ip', ' ip '),
        'additional_storage' => array('storage'),
        'backuplimit' => array('backup'),
        'snapshot_limit' => array('snapshot'),
        'cpu_cores' => array('cpu', 'core', 'vcpu'),
        'memory' => array('ram', 'memory'),
        'disk_size' => array('disk size', 'disk', 'nvme'),
    );
    if ($variable !== '' && isset($varHints[$variable])) {
        foreach ($varHints[$variable] as $hint) {
            if (strpos($opt, $hint) !== false) {
                return true;
            }
        }
    }

    $title = WhiteLabelServices_NormalizeOsLabel(isset($form['title']) ? $form['title'] : '');
    if ($title !== '') {
        $short = strlen($opt) < strlen($title) ? $opt : $title;
        $long = strlen($opt) < strlen($title) ? $title : $opt;
        if (strlen($short) >= 5 && strpos($long, $short) !== false) {
            return true;
        }
    }
    return false;
}

function WhiteLabelServices_ConfigOptionKeyMatchesOrderForm($form, $optionName) {
    return WhiteLabelServices_ConfigOptionKeyExactMatchOrderForm($form, $optionName)
        || WhiteLabelServices_ConfigOptionKeyFuzzyMatchOrderForm($form, $optionName);
}

 


function WhiteLabelServices_CollectOrderFormRawValueCandidates($form, $params) {
    $out = array();
    if (!is_array($params)) {
        return $out;
    }
    $exactVals = array();
    $fuzzyVals = array();
    if (!empty($params['configoptions']) && is_array($params['configoptions'])) {
        foreach ($params['configoptions'] as $optName => $val) {
            if ($val === '' || $val === null || $val === 'None') {
                continue;
            }
            $optStr = (string) $optName;
            if (WhiteLabelServices_ConfigOptionKeyExactMatchOrderForm($form, $optStr)) {
                $exactVals[] = $val;
            } elseif (WhiteLabelServices_ConfigOptionKeyFuzzyMatchOrderForm($form, $optStr)) {
                $fuzzyVals[] = $val;
            }
        }
        $out = array_merge($exactVals, $fuzzyVals);
    }
    $fieldKey = WhiteLabelServices_generateFieldNameFromApiForm($form);
    if ($fieldKey !== '' && !empty($params['customfields']) && is_array($params['customfields'])) {
        if (isset($params['customfields'][$fieldKey]) && $params['customfields'][$fieldKey] !== '' && $params['customfields'][$fieldKey] !== null) {
            $out[] = $params['customfields'][$fieldKey];
        }
    }
    return $out;
}

function WhiteLabelServices_ParseQuantityFromWhmcsOption($raw) {
    $raw = trim((string) $raw);
    if ($raw === '' || strcasecmp($raw, 'None') === 0) {
        return null;
    }
    if (preg_match('/x\s*(\d+)/i', $raw, $m)) {
        return (int) $m[1];
    }
    if (preg_match('/^(\d+)$/', $raw, $m)) {
        return (int) $m[1];
    }
    if (preg_match('/(\d+)/', $raw, $m)) {
        return (int) $m[1];
    }
    return null;
}

 


function WhiteLabelServices_GetOrderFormLineItemId($form) {
    if (!is_array($form)) {
        return '';
    }
    if (isset($form['firstItemId']) && $form['firstItemId'] !== '' && $form['firstItemId'] !== null) {
        return (string) $form['firstItemId'];
    }
    if (!empty($form['items']) && is_array($form['items'])) {
        $it = reset($form['items']);
        if (is_array($it) && isset($it['id'])) {
            return (string) $it['id'];
        }
    }
    return '';
}

function WhiteLabelServices_FormValueQtyForItem($form, $itemIdStr) {
    if ($itemIdStr === '' || empty($form['value']) || !is_array($form['value'])) {
        return null;
    }
    if (isset($form['value'][$itemIdStr])) {
        return (int) $form['value'][$itemIdStr];
    }
    $intKey = (int) $itemIdStr;
    if (isset($form['value'][$intKey])) {
        return (int) $form['value'][$intKey];
    }
    $first = reset($form['value']);
    return is_numeric($first) ? (int) $first : null;
}

function WhiteLabelServices_ClampOrderFormQty($form, $qty) {
    $cfg = isset($form['config']) && is_array($form['config']) ? $form['config'] : array();
    $min = isset($cfg['minvalue']) && $cfg['minvalue'] !== '' ? (int) $cfg['minvalue'] : null;
    $max = isset($cfg['maxvalue']) && $cfg['maxvalue'] !== '' ? (int) $cfg['maxvalue'] : null;
    if ($min !== null) {
        $qty = max($min, $qty);
    }
    if ($max !== null) {
        $qty = min($max, $qty);
    }
    return $qty;
}

 


function WhiteLabelServices_GetQtyForSliderOrQtyForm($form, $params) {
    foreach (WhiteLabelServices_CollectOrderFormRawValueCandidates($form, $params) as $raw) {
        $q = WhiteLabelServices_ParseQuantityFromWhmcsOption($raw);
        if ($q !== null) {
            return $q;
        }
    }
    return null;
}

 


function WhiteLabelServices_GetCustomerOsSelectionLabelForOrder($params, $productConfig = null) {
    if (!empty($params['customfields']) && is_array($params['customfields']) && isset($params['customfields']['os'])) {
        $v = trim((string) $params['customfields']['os']);
        if ($v !== '') {
            return $v;
        }
    }
    if ($productConfig && isset($productConfig['product']['config']['forms']) && is_array($productConfig['product']['config']['forms'])
        && !empty($params['configoptions']) && is_array($params['configoptions'])) {
        foreach ($productConfig['product']['config']['forms'] as $f) {
            if (!WhiteLabelServices_IsOsTemplateOrderForm($f)) {
                continue;
            }
            foreach ($params['configoptions'] as $optName => $optVal) {
                if ($optVal === '' || $optVal === null || $optVal === 'None') {
                    continue;
                }
                if (WhiteLabelServices_ConfigOptionKeyMatchesOrderForm($f, (string) $optName)) {
                    return is_string($optVal) ? trim($optVal) : (string) $optVal;
                }
            }
        }
    }
    $customerOs = '';
    if (!empty($params['customfields']) && is_array($params['customfields'])) {
        foreach ($params['customfields'] as $fname => $fval) {
            if ($fval === '' || $fval === null) {
                continue;
            }
            $fn = strtolower((string) $fname);
            if (strpos($fn, 'os') !== false || strpos($fn, 'template') !== false || strpos($fn, 'operating') !== false) {
                $customerOs = trim((string) $fval);
                break;
            }
        }
    }
    if ($customerOs === '' && !empty($params['configoptions']) && is_array($params['configoptions'])) {
        foreach ($params['configoptions'] as $optName => $optVal) {
            if ($optVal === '' || $optVal === null || $optVal === 'None') {
                continue;
            }
            $on = strtolower((string) $optName);
            if (strpos($on, 'os') !== false || strpos($on, 'template') !== false || strpos($on, 'operating') !== false) {
                $customerOs = is_string($optVal) ? trim($optVal) : (string) $optVal;
                break;
            }
        }
    }
    return $customerOs;
}


function WhiteLabelServices_MergeOrderCustomFromOrderConfig(&$orderPayload, $productConfig, $params) {
    if (!isset($productConfig['product']['config']['forms']) || !is_array($productConfig['product']['config']['forms'])) {
        return;
    }
    $customerOs = WhiteLabelServices_GetCustomerOsSelectionLabelForOrder($params, $productConfig);
    foreach ($productConfig['product']['config']['forms'] as $form) {
        $formId = isset($form['id']) ? (string) $form['id'] : '';
        if ($formId === '') {
            continue;
        }
        $formType = isset($form['type']) ? $form['type'] : '';

        if (WhiteLabelServices_IsOsTemplateOrderForm($form)) {
            $itemId = null;
            if ($customerOs !== '') {
                $itemId = WhiteLabelServices_ResolveOsTemplateItemIdFromForm($form, $customerOs);
            }
            if ($itemId === null && isset($form['firstItemId'])) {
                $itemId = (int) $form['firstItemId'];
            }
            if ($itemId === null && !empty($form['items']) && is_array($form['items'])) {
                $fi = reset($form['items']);
                if (is_array($fi) && isset($fi['id'])) {
                    $itemId = (int) $fi['id'];
                }
            }
            if ($itemId !== null) {
                $orderPayload['custom'][$formId] = array((string) $itemId => 1);
                WLS_debugLog('Order custom OS form ' . $formId . ' item ' . $itemId . ' (customer: "' . $customerOs . '")');
            }
            continue;
        }

        if ($formType === 'servergroupselector' || $formType === 'servicegroupselector') {
            $sgItemId = null;
            if (isset($form['firstItemId']) && $form['firstItemId'] !== '') {
                $sgItemId = (string) $form['firstItemId'];
            } elseif (!empty($form['items']) && is_array($form['items'])) {
                $firstSg = reset($form['items']);
                if (is_array($firstSg) && isset($firstSg['id'])) {
                    $sgItemId = (string) $firstSg['id'];
                }
            }
            if ($sgItemId !== null) {
                $sgVal = ($formType === 'servergroupselector') ? 1 : 'main';
                $orderPayload['custom'][$formId] = array($sgItemId => $sgVal);
                WLS_debugLog('CreateAccount - ' . $formType . ': ' . $formId . '[' . $sgItemId . ']=' . $sgVal);
            }
        } elseif (in_array($formType, array('select', 'sshkeyselect'), true)) {
            $selectedItemId = null;
            $formTitle = strtolower(trim((string) ($form['title'] ?? '')));
            $formVar = strtolower(trim((string) ($form['metadata']['variable'] ?? $form['variable'] ?? '')));
            $customerVal = '';
            foreach (['configoptions', 'customfields'] as $srcKey) {
                if (empty($params[$srcKey]) || !is_array($params[$srcKey])) {
                    continue;
                }
                foreach ($params[$srcKey] as $k => $v) {
                    $kl = strtolower(trim(explode('|', (string) $k)[0]));
                    if (($formTitle !== '' && $kl === $formTitle) || ($formVar !== '' && $kl === $formVar)) {
                        $customerVal = trim((string) $v);
                        break 2;
                    }
                }
            }
            if ($customerVal !== '' && !empty($form['items']) && is_array($form['items'])) {
                $cvLower = strtolower($customerVal);
                foreach ($form['items'] as $it) {
                    if (!is_array($it) || !isset($it['id'])) {
                        continue;
                    }
                    $itTitle = strtolower(trim((string) ($it['title'] ?? $it['name'] ?? '')));
                    if ($itTitle !== '' && ($itTitle === $cvLower || strpos($itTitle, $cvLower) !== false || strpos($cvLower, $itTitle) !== false)) {
                        $selectedItemId = (string) $it['id'];
                        break;
                    }
                }
            }
            if ($selectedItemId === null && isset($form['firstItemId'])) {
                $selectedItemId = (string) $form['firstItemId'];
            } elseif ($selectedItemId === null && !empty($form['items']) && is_array($form['items'])) {
                $firstItem = reset($form['items']);
                if (is_array($firstItem) && isset($firstItem['id'])) {
                    $selectedItemId = (string) $firstItem['id'];
                }
            }
            if ($selectedItemId !== null && $selectedItemId !== '') {
                $orderPayload['custom'][$formId] = array($selectedItemId => 1);
                WLS_debugLog('CreateAccount - ' . $formType . ': ' . $formId . '[' . $selectedItemId . ']=1');
            }
        } elseif ($formType === 'multicheckbox') {
            if (!empty($form['items']) && is_array($form['items'])) {
                $checked = [];
                foreach ($form['items'] as $it) {
                    if (!is_array($it) || !isset($it['id'])) {
                        continue;
                    }
                    $itTitle = strtolower(trim((string) ($it['title'] ?? $it['name'] ?? '')));
                    if ($itTitle === '') {
                        continue;
                    }
                    foreach (['configoptions', 'customfields'] as $srcKey) {
                        if (empty($params[$srcKey]) || !is_array($params[$srcKey])) {
                            continue;
                        }
                        foreach ($params[$srcKey] as $k => $v) {
                            $kl = strtolower(trim(explode('|', (string) $k)[0]));
                            if ($kl === $itTitle && !empty($v) && strtolower((string) $v) !== 'no' && (string) $v !== '0') {
                                $checked[(string) $it['id']] = 1;
                            }
                        }
                    }
                }
                if (!empty($checked)) {
                    $orderPayload['custom'][$formId] = $checked;
                }
            }
        } elseif (in_array($formType, array('slider', 'qty', 'sliderinput'), true)) {
            $itemIdStr = WhiteLabelServices_GetOrderFormLineItemId($form);
            if ($itemIdStr === '') {
                continue;
            }
            $qty = WhiteLabelServices_GetQtyForSliderOrQtyForm($form, $params);
            if ($qty !== null) {
                // If WHMCS option is "Additional <X>" and Portal API includes default free qty, add included qty
                $cfg = isset($form['config']) && is_array($form['config']) ? $form['config'] : array();
                $includedQty = (!empty($cfg['dontchargedefault']) && isset($cfg['initialval'])) ? (int) $cfg['initialval'] : 0;
                if ($includedQty > 0 && !empty($params['configoptions']) && is_array($params['configoptions'])) {
                    foreach ($params['configoptions'] as $optName => $optVal) {
                        if (WhiteLabelServices_ConfigOptionKeyMatchesOrderForm($form, (string) $optName)) {
                            $optLower = strtolower(trim((string) $optName));
                            if (strpos($optLower, 'additional ') === 0 || strpos($optLower, 'ek ') === 0) {
                                $qty = $includedQty + $qty;
                            }
                            break;
                        }
                    }
                }
            }
            if ($qty === null) {
                $qty = WhiteLabelServices_FormValueQtyForItem($form, $itemIdStr);
            }
            if ($qty === null) {
                continue;
            }
            $qty = WhiteLabelServices_ClampOrderFormQty($form, $qty);
            $orderPayload['custom'][$formId] = array($itemIdStr => $qty);
            WLS_debugLog('Order custom ' . $formType . ' form ' . $formId . ' [' . $itemIdStr . ']=' . $qty);
        }
    }
}

 






function WhiteLabelServices_ParseOrderApiError($httpCode, $rawResponse, $decoded, $promoCode = '', $promoSource = '') {
    $codes = [];
    if (is_array($decoded)) {
        if (isset($decoded['error'])) {
            if (is_array($decoded['error'])) {
                foreach ($decoded['error'] as $e) {
                    if (is_scalar($e) && trim((string) $e) !== '') {
                        $codes[] = trim((string) $e);
                    }
                }
            } elseif (is_scalar($decoded['error']) && trim((string) $decoded['error']) !== '') {
                $codes[] = trim((string) $decoded['error']);
            }
        }
        if (isset($decoded['errors']) && is_array($decoded['errors'])) {
            foreach ($decoded['errors'] as $e) {
                if (is_scalar($e) && trim((string) $e) !== '') {
                    $codes[] = trim((string) $e);
                } elseif (is_array($e)) {
                    foreach ($e as $sub) {
                        if (is_scalar($sub) && trim((string) $sub) !== '') {
                            $codes[] = trim((string) $sub);
                        }
                    }
                }
            }
        }
        if (empty($codes) && !empty($decoded['message']) && is_scalar($decoded['message'])) {
            $codes[] = trim((string) $decoded['message']);
        }
    }

    $joined = !empty($codes) ? implode(', ', $codes) : trim(substr((string) $rawResponse, 0, 200));
    $primaryCode = !empty($codes) ? $codes[0] : ('http_' . (int) $httpCode);
    $joinedLower = strtolower($joined);

    $isCouponError = (strpos($joinedLower, 'coupon') !== false || strpos($joinedLower, 'promo') !== false);
    $sourceLabel = $promoSource !== '' ? $promoSource : 'Global/Product';
    $promoLabel = $promoCode !== '' ? ("'" . $promoCode . "' (" . $sourceLabel . ")") : '(empty)';

    if ($isCouponError) {
        if (strpos($joinedLower, 'not_applicable') !== false) {
            $human = "Promosyon kodu {$promoLabel} bu ürün veya fatura dönemi için geçerli değil ({$joined}). WLS Panel > Ayarlar'dan promosyon kodunu kontrol edin, bu üründe kuponu kapatmak için ürün Modül Ayarlarına 'NONE' yazın veya 'Kupon geçersizse kuponsuz devam et' seçeneğini açın.";
        } elseif (strpos($joinedLower, 'expired') !== false) {
            $human = "Promosyon kodunun {$promoLabel} süresi dolmuş ({$joined}). WLS Panel > Ayarlar'dan güncelleyin veya temizleyin.";
        } elseif (strpos($joinedLower, 'not_found') !== false || strpos($joinedLower, 'invalid') !== false) {
            $human = "Promosyon kodu {$promoLabel} geçersiz veya portalda bulunamadı ({$joined}).";
        } elseif (strpos($joinedLower, 'limit') !== false || strpos($joinedLower, 'max') !== false) {
            $human = "Promosyon kodu {$promoLabel} kullanım limitine ulaşmış ({$joined}).";
        } else {
            $human = "Promosyon kodu {$promoLabel} uygulanamadı ({$joined}).";
        }
    } elseif (strpos($joinedLower, 'insufficient') !== false || strpos($joinedLower, 'not_enough') !== false || strpos($joinedLower, 'credit') !== false || strpos($joinedLower, 'balance') !== false || strpos($joinedLower, 'funds') !== false) {
        $human = "Portal bayi bakiyesi yetersiz ({$joined}). WLS Panel > Bakiye Yükle üzerinden kredi ekleyip siparişi tekrar oluşturun.";
    } elseif (strpos($joinedLower, 'stock') !== false) {
        $human = "Seçili ürün veya lokasyonda şu anda stok bulunmuyor ({$joined}).";
    } elseif (strpos($joinedLower, 'cycle') !== false || strpos($joinedLower, 'period') !== false) {
        $human = "Seçili fatura dönemi bu ürün için portalda desteklenmiyor ({$joined}).";
    } elseif (strpos($joinedLower, 'domain') !== false || strpos($joinedLower, 'hostname') !== false) {
        $human = "Hostname/domain formatı portal tarafından reddedildi ({$joined}).";
    } else {
        $human = "Portal Sipariş Hatası (HTTP " . (int) $httpCode . "): " . ($joined !== '' ? $joined : 'Bilinmeyen hata');
    }

    return [
        'is_coupon_error' => $isCouponError,
        'code' => $primaryCode,
        'codes' => $codes,
        'raw' => $joined,
        'http_code' => (int) $httpCode,
        'human_message' => $human,
    ];
}

function WhiteLabelServices_SubmitPortalOrder($apiBaseUrl, $token, $wlsProductId, array $orderPayload, $promoSource = '', $serviceId = 0) {
    $execute = function (array $payload, $telemetryAction) use ($apiBaseUrl, $token, $wlsProductId) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, rtrim($apiBaseUrl, '/') . '/api/order/' . rawurlencode((string) $wlsProductId));
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        WlsTelemetry::applyCurlHeaders($ch, [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Bearer ' . $token,
        ], $telemetryAction);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        if (defined('CURLPROTO_HTTPS')) { curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS); }

        curl_setopt($ch, CURLOPT_TIMEOUT, 60);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 20);

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($curlError) {
            throw new Exception("cURL Error: " . $curlError);
        }

        $decoded = json_decode((string) $response, true);
        if (function_exists('logModuleCall')) {
            $safePayload = WLS_redactLogSecrets(json_encode($payload, JSON_UNESCAPED_UNICODE));
            $safeRespRaw = WLS_redactLogSecrets((string) $response);
            $safeDecoded = is_array($decoded) ? json_decode(WLS_redactLogSecrets(json_encode($decoded, JSON_UNESCAPED_UNICODE)), true) : $safeRespRaw;
            logModuleCall(
                'WhiteLabelServices',
                $telemetryAction,
                $safePayload,
                $safeRespRaw,
                $safeDecoded
            );
        }
        return ['http_code' => $httpCode, 'raw' => (string) $response, 'decoded' => $decoded];
    };

    $usedPromo = isset($orderPayload['promocode']) ? trim((string) $orderPayload['promocode']) : '';
    $res = $execute($orderPayload, 'order_create');
    WLS_debugLog("SubmitPortalOrder - API Response (HTTP {$res['http_code']}): " . substr($res['raw'], 0, 500));

    $hasApiError = ($res['http_code'] >= 400)
        || (is_array($res['decoded']) && (isset($res['decoded']['error']) || !empty($res['decoded']['errors'])));

    if ($hasApiError) {
        $parsed = WhiteLabelServices_ParseOrderApiError($res['http_code'], $res['raw'], $res['decoded'], $usedPromo, $promoSource);

        // Optional graceful fallback when coupon is rejected and reseller enabled promo_fallback_retry
        $allowFallback = ((string) WhiteLabelServices_getModuleSetting('promo_fallback_retry', '0') === '1');
        if ($parsed['is_coupon_error'] && $usedPromo !== '' && $allowFallback) {
            $warnMsg = "WLS: Service #{$serviceId} - Kupon ('{$usedPromo}') uygulanamadı ({$parsed['raw']}); 'promo_fallback_retry' aktif olduğu için sipariş kuponsuz tekrar deneniyor.";
            if (function_exists('logActivity')) {
                logActivity($warnMsg);
            }
            WLS_debugLog($warnMsg);

            $retryPayload = $orderPayload;
            unset($retryPayload['promocode']);
            $retryRes = $execute($retryPayload, 'order_create_no_promo');
            WLS_debugLog("SubmitPortalOrder (no-promo retry) - API Response (HTTP {$retryRes['http_code']}): " . substr($retryRes['raw'], 0, 500));

            $retryHasError = ($retryRes['http_code'] >= 400)
                || (is_array($retryRes['decoded']) && (isset($retryRes['decoded']['error']) || !empty($retryRes['decoded']['errors'])));
            if ($retryHasError) {
                $retryParsed = WhiteLabelServices_ParseOrderApiError($retryRes['http_code'], $retryRes['raw'], $retryRes['decoded'], '', '');
                throw new Exception($retryParsed['human_message']);
            }
            if (!is_array($retryRes['decoded'])) {
                throw new Exception("Invalid API response after coupon fallback retry (HTTP {$retryRes['http_code']})");
            }
            $retryRes['decoded']['_coupon_fallback_used'] = true;
            $retryRes['decoded']['_skipped_coupon'] = $usedPromo;
            $retryRes['decoded']['_skipped_coupon_error'] = $parsed['raw'];
            if (function_exists('logActivity')) {
                logActivity("WLS: Service #{$serviceId} - Kupon ('{$usedPromo}') atlanarak sipariş kuponsuz oluşturuldu (Order #" . ($retryRes['decoded']['order_num'] ?? 'N/A') . ").");
            }
            return $retryRes['decoded'];
        }

        if (function_exists('logActivity')) {
            logActivity("WLS: Service #{$serviceId} - " . $parsed['human_message']);
        }
        throw new Exception($parsed['human_message']);
    }

    if (!is_array($res['decoded'])) {
        throw new Exception("Invalid JSON response from portal order API (HTTP {$res['http_code']})");
    }

    return $res['decoded'];
}

function WhiteLabelServices_CreateAccount(array $params) {
    $createLock = null;
    $serviceIdInt = (int) ($params['serviceid'] ?? 0);
    try {
        WLS_debugLog("CreateAccount - Starting provisioning for service: " . $serviceIdInt);

        // Concurrency & idempotency guard: prevent duplicate portal orders / double-billing
        if ($serviceIdInt > 0) {
            WLSTokenManager::ensureTablesExist();
            $createLock = WLSTokenManager::acquireCronLock('wls_create_' . $serviceIdInt, 180);
            if (!$createLock) {
                $msg = 'Provisioning is already in progress for service #' . $serviceIdInt . '. Please wait a moment and try again.';
                WLS_debugLog('CreateAccount - Blocked concurrent run: ' . $msg, true);
                return $msg;
            }
            $existingVps = Capsule::table('mod_wls_vps')->where('id', $serviceIdInt)->first();
            if ($existingVps && !empty($existingVps->wls_service_id)) {
                $existingStatus = strtolower((string) ($existingVps->service_status ?: ($existingVps->status ?: '')));
                if (!in_array($existingStatus, ['terminated', 'cancelled', 'canceled', 'fraud'], true)) {
                    $msg = 'Service #' . $serviceIdInt . ' is already linked to active/pending WLS service #' . $existingVps->wls_service_id . '. Detach in Order Manager before re-provisioning.';
                    WLS_debugLog('CreateAccount - Blocked duplicate order: ' . $msg, true);
                    return $msg;
                }
            }
        }
        
         
        $token = WLSTokenManager::getToken($params);
        if (!$token) {
            throw new Exception("Failed to obtain API token");
        }
        
        $wlsProductRaw = WhiteLabelServices_ResolveWlsApiProductRaw($params);
        $wlsProductId = WhiteLabelServices_ExtractProductId($wlsProductRaw);
        if (!$wlsProductId) {
            throw new Exception('Invalid WLS product selection (no API product in module options): ' . $wlsProductRaw);
        }
        
        WLS_debugLog("CreateAccount - WLS Product ID: " . $wlsProductId);
        
         
        $apiBaseUrl = WhiteLabelServices_getApiBaseUrl($params);
        
         
        $cycleMap = [
            'Monthly' => 'm',
            'Quarterly' => 'q',
            'Semi-Annually' => 's',
            'Annually' => 'a',
            'Biennially' => 'b',
            'Triennially' => 't',
            'Free Account' => 'm',
            'One Time' => 'm',
        ];
        $cycle = $cycleMap[$params['billingcycle']] ?? 'm';
        
         
        $domainVal = $params['domain'] ?: 'vps-' . $params['serviceid'] . '-' . time();
        $orderPayload = [
            'product_id' => (int) $wlsProductId,
            'domain' => $domainVal,
            'hostname' => $domainVal,
            'cycle' => $cycle,
            'pay_method' => '120',
            'custom' => [],
        ];
        
        $promoSource = '';
        $productPromo = WhiteLabelServices_ResolvePromoCodeFromParams($params);
        $promo = '';
        if ($productPromo !== '') {
            if (in_array(strtoupper($productPromo), ['NONE', 'OFF', '-', 'DISABLED'], true)) {
                $promo = '';
                $promoSource = 'Product Opt-Out';
            } else {
                $promo = $productPromo;
                $promoSource = 'Product Setting';
            }
        } else {
            $globalPromo = trim((string) WhiteLabelServices_getModuleSetting('promo_code', ''));
            if ($globalPromo !== '' && !in_array(strtoupper($globalPromo), ['NONE', 'OFF', '-', 'DISABLED'], true)) {
                $promo = $globalPromo;
                $promoSource = 'Global WLS Settings';
            }
        }
        if ($promo !== '') {
            $orderPayload['promocode'] = $promo;
        }
        
        $productConfig = WhiteLabelServices_FetchOrderProductConfig($apiBaseUrl, $token, $wlsProductId);
        if (!$productConfig) {
            throw new Exception('Could not load product order configuration from API (GET /api/order/' . $wlsProductId . ')');
        }
        if (isset($productConfig['product']['config']['forms'])) {
            WLS_debugLog('CreateAccount - Found ' . count($productConfig['product']['config']['forms']) . ' forms from API');
        }
        WhiteLabelServices_MergeOrderCustomFromOrderConfig($orderPayload, $productConfig, $params);
        
        WLS_debugLog("CreateAccount - Order payload: " . json_encode($orderPayload));
        
        $result = WhiteLabelServices_SubmitPortalOrder(
            $apiBaseUrl,
            $token,
            $wlsProductId,
            $orderPayload,
            $promoSource,
            (int) ($params['serviceid'] ?? 0)
        );
        
        if (!$result || !isset($result['items'])) {
            throw new Exception("Invalid API response - missing items");
        }
        
         
        $wlsServiceId = null;
        $items = $result['items'];
        
         
        if (isset($items['id'])) {
            $items = [$items];
        }
        
         
        foreach ($items as $item) {
            if (isset($item['type']) && $item['type'] === 'Hosting') {
                $wlsServiceId = $item['id'];
                break;
            }
        }
        
         
        if (!$wlsServiceId && !empty($items)) {
            $firstItem = reset($items);
            $wlsServiceId = $firstItem['id'] ?? null;
        }
        
        if (!$wlsServiceId) {
            throw new Exception("Could not extract service ID from API response");
        }
        
        WLS_debugLog("CreateAccount - Order created! Order #" . ($result['order_num'] ?? 'N/A') . ", Service ID: " . $wlsServiceId);

         
        try {
            if (!empty($params['serviceid'])) {
                $labelValue = (string) $params['serviceid'];  
                $labelUrl   = rtrim($apiBaseUrl, '/') . '/api/service/' . $wlsServiceId . '/label?label=' . urlencode($labelValue);

                 
                $labelResponse = WhiteLabelServices_APIRequest($labelUrl, $token, 'POST', ['label' => $labelValue]);
                WLS_debugLog("CreateAccount - Service label set to WHMCS service ID: " . $labelValue);
            } else {
                WLS_debugLog("CreateAccount - serviceid not found in params, skipping label update");
            }
        } catch (Throwable $e) {
            WLS_debugLog("CreateAccount - Failed to set service label: " . $e->getMessage());
        }
        
         
        Capsule::table('mod_wls_vps')->updateOrInsert(
            ['id' => $params['serviceid']],
            [
                'wls_service_id' => $wlsServiceId,
                'wls_vm_id' => null,
                'vm_built' => 0,
                'vm_powered' => 0,
                'vm_status' => 'pending',
                'service_status' => 'Pending',
                'ipv4' => null,
                'ipv6' => null,
                'check_attempts' => 0,
                'last_check_at' => null,
                'timeout_notified_at' => null,
                'order_number' => $result['order_num'] ?? '',
                'invoice_id' => $result['invoice_id'] ?? '',
                'status' => 'Pending',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]
        );
        
         
        Capsule::table('tblhosting')
            ->where('id', $params['serviceid'])
            ->update([
                'username' => 'wls_' . $wlsServiceId,
            ]);
        
         
        WhiteLabelServices_ScheduleVMCheck($params, $wlsServiceId, $token, $apiBaseUrl);
        
         
        try {
            $service = Capsule::table('tblhosting')
                ->where('id', $params['serviceid'])
                ->first();
            
            if ($service && $service->orderid) {
                $otherPendingHosting = Capsule::table('tblhosting')
                    ->where('orderid', $service->orderid)
                    ->where('id', '!=', (int) $params['serviceid'])
                    ->where('domainstatus', 'Pending')
                    ->exists();
                $otherPendingDomains = Capsule::table('tbldomains')
                    ->where('orderid', $service->orderid)
                    ->where('status', 'Pending')
                    ->exists();
                if (!$otherPendingHosting && !$otherPendingDomains) {
                    Capsule::table('tblorders')
                        ->where('id', $service->orderid)
                        ->update(['status' => 'Active']);
                    WLS_debugLog("CreateAccount - Order #" . $service->orderid . " marked as Active");
                }
            }
        } catch (Throwable $e) {
             
            WLS_debugLog("CreateAccount - Order status update failed: " . $e->getMessage());
        }
        
        return 'success';
        
    } catch (Throwable $e) {
        WLS_debugLog("CreateAccount Error: " . $e->getMessage());
        return $e->getMessage();
    } finally {
        if ($createLock && $serviceIdInt > 0) {
            WLSTokenManager::releaseCronLock('wls_create_' . $serviceIdInt, $createLock);
        }
    }
}

 


function WhiteLabelServices_ScheduleVMCheck($params, $wlsServiceId, $token, $apiBaseUrl) {
     
    try {
        WhiteLabelServices_AddToQueue('check_vm_status', [
            'service_id' => $params['serviceid'],
            'wls_service_id' => $wlsServiceId,
            'api_base_url' => $apiBaseUrl,
        ], 1);  
        
        WLS_debugLog("- Scheduled VM status check for service: " . $wlsServiceId);
    } catch (Throwable $e) {
        WLS_debugLog("- Failed to schedule VM check: " . $e->getMessage());
    }
}

 







function WhiteLabelServices_ProcessVMStatusCheck($params, $queueData) {
    try {
        $token = WLSTokenManager::getToken($params);
        if (!$token) {
            throw new Exception("Failed to obtain API token");
        }
        
        $wlsServiceId = $queueData['wls_service_id'];
        $whmcsServiceId = $queueData['service_id'];
        $apiBaseUrl = $queueData['api_base_url'] ?? WhiteLabelServices_getApiBaseUrl($params);
        $retryCount = ($queueData['retry_count'] ?? 0) + 1;
        $stage = $queueData['stage'] ?? 'check_service';
        
        WLS_debugLog("VMCheck - Stage: $stage, Retry: $retryCount, WLS Service: $wlsServiceId");
        
         
        if ($retryCount >= 60) {
            WLS_debugLog("VMCheck - FAILED after 60 attempts for service: $wlsServiceId", true);
            sendAdminNotification('system', 'WLS Service Provisioning Failed', 
                "Service ID $wlsServiceId did not complete provisioning after 60 attempts.\n" .
                "WHMCS Service ID: $whmcsServiceId\n" .
                "Stage: $stage"
            );
            return "Provisioning failed after $retryCount attempts. Please check provider panel.";
        }
        
         
        if ($stage === 'check_service') {
            $serviceData = WhiteLabelServices_ApiRequestWithTokenRefresh($apiBaseUrl . '/api/service/' . $wlsServiceId, $token, $params);
            
            if (!$serviceData || !isset($serviceData['service'])) {
                throw new \Exception("Invalid service response from API");
            }
            
            $service = $serviceData['service'];
            $status = $service['status'] ?? 'Unknown';
            
            WLS_debugLog("VMCheck - Service status: $status");
            
            if ($status !== 'Active') {
                $statusLower = strtolower(trim((string) $status));
                if (in_array($statusLower, ['cancelled', 'canceled', 'terminated', 'fraud'], true)) {
                    $normalized = ($statusLower === 'canceled') ? 'Cancelled' : ucfirst($statusLower);
                    Capsule::table('mod_wls_vps')
                        ->where('id', $whmcsServiceId)
                        ->update([
                            'status' => $normalized,
                            'service_status' => $normalized,
                            'last_check_at' => date('Y-m-d H:i:s'),
                            'updated_at' => date('Y-m-d H:i:s'),
                        ]);
                    if (function_exists('logActivity')) {
                        logActivity("WLS: Service #{$whmcsServiceId} (WLS #{$wlsServiceId}) portalda '{$normalized}' durumunda olduğu için aktivasyon takibi sonlandırıldı.");
                    }
                    WLS_debugLog("VMCheck - Stopping polling for service $whmcsServiceId; portal status is $normalized");
                    return WLS_RESULT_SUCCESS;
                }

                Capsule::table('mod_wls_vps')
                    ->where('id', $whmcsServiceId)
                    ->update([
                        'service_status' => (string) $status,
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);

                if (isset($params['queueid'])) {
                    WLSTokenManager::addQueueData($params['queueid'], array_merge($queueData, [
                        'retry_count' => $retryCount,
                        'stage' => 'check_service'
                    ]));
                }
                return WLS_RESULT_RESCHEDULED;
            }
            
             
            $hostingActivate = ['domainstatus' => 'Active'];
            if (!empty($service['domain'])) {
                $hostingActivate['domain'] = (string) $service['domain'];
            }
            Capsule::table('tblhosting')
                ->where('id', $whmcsServiceId)
                ->update($hostingActivate);
            
            WLS_debugLog("VMCheck - Service Active, WHMCS service $whmcsServiceId activated");
            
             
            $queueData['stage'] = 'get_vm_id';
            $queueData['retry_count'] = 0;
        }
        
         
        if ($stage === 'get_vm_id' || $queueData['stage'] === 'get_vm_id') {
            $vmsData = WhiteLabelServices_ApiRequestWithTokenRefresh($apiBaseUrl . '/api/service/' . $wlsServiceId . '/vms', $token, $params);
            
            if (!$vmsData || !isset($vmsData['vms']) || empty($vmsData['vms'])) {
                 
                if (isset($params['queueid'])) {
                    WLSTokenManager::addQueueData($params['queueid'], array_merge($queueData, [
                        'retry_count' => $retryCount,
                        'stage' => 'get_vm_id'
                    ]));
                }
                return WLS_RESULT_RESCHEDULED;
            }
            
             
            $firstVm = reset($vmsData['vms']);
            $vmId = $firstVm['vmid'] ?? $firstVm['id'] ?? null;
            
            if (!$vmId) {
                throw new Exception("Could not extract VM ID from VMs response");
            }
            
            WLS_debugLog("VMCheck - Found VM ID: $vmId");
            
             
            $queueData['wls_vm_id'] = $vmId;
            $queueData['stage'] = 'check_vm_details';
            $queueData['retry_count'] = 0;
        }
        
         
        if ($queueData['stage'] === 'check_vm_details') {
            $vmId = $queueData['wls_vm_id'] ?? null;
            
             
            if (!$vmId) {
                WLS_debugLog("VMCheck - No VM ID in queue, fetching from VMs API...");
                
                $vmsData = WhiteLabelServices_ApiRequestWithTokenRefresh($apiBaseUrl . '/api/service/' . $wlsServiceId . '/vms', $token, $params);
                
                if ($vmsData && isset($vmsData['vms']) && !empty($vmsData['vms'])) {
                     
                    $firstVmKey = array_key_first($vmsData['vms']);
                    $firstVm = $vmsData['vms'][$firstVmKey];
                    $vmId = $firstVm['id'] ?? $firstVmKey ?? null;
                    
                    if ($vmId) {
                        WLS_debugLog("VMCheck - Discovered VM ID: $vmId, saving to database");
                        
                         
                        Capsule::table('mod_wls_vps')
                            ->where('id', $whmcsServiceId)
                            ->update(['wls_vm_id' => $vmId]);
                        
                         
                        $queueData['wls_vm_id'] = $vmId;
                    }
                }
                
                if (!$vmId) {
                    WLS_debugLog("VMCheck - Could not discover VM ID, waiting...");
                    if (isset($params['queueid'])) {
                        WLSTokenManager::addQueueData($params['queueid'], array_merge($queueData, [
                            'retry_count' => $retryCount,
                            'stage' => 'get_vm_id'
                        ]));
                    }
                    return WLS_RESULT_RESCHEDULED;
                }
            }
            
            $apiUrl = $apiBaseUrl . '/api/service/' . $wlsServiceId . '/vms/' . $vmId;
            WLS_debugLog("VMCheck - Calling API URL: " . $apiUrl);
            
            $vmData = WhiteLabelServices_ApiRequestWithTokenRefresh($apiUrl, $token, $params);
            
            WLS_debugLog("VMCheck - API Response: " . substr(json_encode($vmData), 0, 500));
            
             
            $vm = null;
            if (isset($vmData['vm'])) {
                $vm = $vmData['vm'];
            } elseif (isset($vmData['vms'][$vmId])) {
                $vm = $vmData['vms'][$vmId];
            } elseif (isset($vmData['vms']) && is_array($vmData['vms'])) {
                 
                $vm = reset($vmData['vms']);
            }
            
            if (!$vm) {
                if (is_array($vmData) && WhiteLabelServices_ApiPayloadIndicatesVmGone($vmData)) {
                    WLS_debugLog("VMCheck - VM gone on API; checking portal service /api/service/$wlsServiceId");
                    WhiteLabelServices_ReconcileWlsServiceFromPortal($whmcsServiceId, $wlsServiceId, $token, $apiBaseUrl);
                    $hosting = Capsule::table('tblhosting')->where('id', $whmcsServiceId)->first();
                    $ds = $hosting && isset($hosting->domainstatus) ? $hosting->domainstatus : '';
                    if ($ds === 'Terminated' || $ds === 'Cancelled') {
                        return WLS_RESULT_SUCCESS;
                    }
                    if (isset($params['queueid'])) {
                        WLSTokenManager::addQueueData($params['queueid'], array_merge($queueData, array(
                            'retry_count' => $retryCount,
                            'stage' => 'get_vm_id',
                            'wls_vm_id' => null,
                        )));
                    }
                    return WLS_RESULT_RESCHEDULED;
                }
                throw new Exception("Invalid VM details response");
            }
            
            $vmBuilt = $vm['built'] ?? false;
            $vmStatus = $vm['status'] ?? 'unknown';
            $vmLocked = $vm['locked'] ?? true;
            
            WLS_debugLog("VMCheck - VM $vmId: built=$vmBuilt, status=$vmStatus, locked=$vmLocked");
            
             
            if (!$vmBuilt || $vmStatus !== 'running') {
                 
                if (isset($params['queueid'])) {
                    WLSTokenManager::addQueueData($params['queueid'], array_merge($queueData, [
                        'retry_count' => $retryCount,
                        'stage' => 'check_vm_details'
                    ]));
                }
                return WLS_RESULT_RESCHEDULED;
            }
            
             
            $username = $vm['username'] ?? 'root';
            $password = $vm['password'] ?? '';
            $ipv4 = $vm['ipv4'] ?? '';
            $ipv6 = $vm['ipv6'] ?? '';
            $memory = $vm['memory'] ?? '';
            $cores = $vm['cores'] ?? '';
            $disk = $vm['disk'] ?? '';
            $templateName = $vm['template_name'] ?? '';
            $label = $vm['label'] ?? '';
            
            WLS_debugLog("VMCheck - VM Ready! IP: $ipv4, Username: $username");
            
             
            Capsule::table('mod_wls_vps')->updateOrInsert(
                ['id' => $whmcsServiceId],
                [
                    'wls_service_id' => $wlsServiceId,
                    'wls_vm_id' => $vmId,
                    'status' => 'Active',
                    'service_status' => 'Active',
                    'vm_status' => $vmStatus,
                    'vm_built' => true,
                    'vm_powered' => ($vmStatus === 'running'),
                    'ipv4' => $ipv4,
                    'ipv6' => $ipv6,
                    'all_ips' => json_encode(['ipv4' => $ipv4, 'ipv6' => $ipv6]),
                    'username' => $username,
                    'password' => WLSTokenManager::encryptSecret($password),
                    'memory' => intval($memory),
                    'disk' => intval($disk),
                    'cores' => intval($cores),
                    'template' => $templateName,
                    'mac_address' => $vm['mac'] ?? '',
                    'vm_created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]
            );
            
             
             
            $updateResult = localAPI('UpdateClientProduct', [
                'serviceid' => $whmcsServiceId,
                'serviceusername' => $username,
                'servicepassword' => $password,
                'dedicatedip' => $ipv4,
                'assignedips' => $ipv6 ? "$ipv4\n$ipv6" : $ipv4,
            ]);
            
            if ($updateResult['result'] !== 'success') {
                WLS_debugLog("VMCheck - Failed to update service via localAPI: " . ($updateResult['message'] ?? 'Unknown error'));
                 
                Capsule::table('tblhosting')
                    ->where('id', $whmcsServiceId)
                    ->update([
                        'username' => $username,
                        'dedicatedip' => $ipv4,
                        'assignedips' => $ipv6 ? "$ipv4\n$ipv6" : $ipv4,
                    ]);
            }
            
            WLS_debugLog("VMCheck - SUCCESS! WHMCS service $whmcsServiceId fully provisioned");
            
            return WLS_RESULT_SUCCESS;
        }
        
        return WLS_RESULT_SUCCESS;
        
    } catch (\Throwable $e) {
        WLS_debugLog("VMCheck ERROR (Service $whmcsServiceId): " . $e->getMessage(), true);
        
         
        if (isset($params['queueid'])) {
            Capsule::table('tblmodulequeue')
                ->where('id', $params['queueid'])
                ->update(['last_attempt_error' => $e->getMessage()]);
        }
        
        return "VM Check Error: " . $e->getMessage();
    }
}

 


function WhiteLabelServices_WlsEnsureApiServerParams(&$params) {
    if (!empty($params['serverid']) && !empty($params['serverusername']) && !empty($params['serverpassword'])) {
        return true;
    }
    $server = Capsule::table('tblservers')
        ->where('type', 'WhiteLabelServices')
        ->where('disabled', 0)->orderBy('active', 'desc')
        ->first();
    if (!$server) {
        return false;
    }
    $params['serverid'] = $server->id;
    $params['serverusername'] = $server->username;
    $params['serverpassword'] = decrypt($server->password);
    return true;
}

 


function WhiteLabelServices_IsApiAuthErrorResponse($decoded) {
    if (!is_array($decoded) || empty($decoded['error'])) {
        return false;
    }
    $err = $decoded['error'];
    if (is_string($err)) {
        $e = strtolower($err);
        return ($e === 'unauthorized' || $e === 'token_expired');
    }
    if (!is_array($err)) {
        return false;
    }
    foreach ($err as $code) {
        $c = strtolower((string) $code);
        if ($c === 'unauthorized' || $c === 'token_expired') {
            return true;
        }
    }
    return false;
}

 


function WhiteLabelServices_ApiRequestWithTokenRefresh($url, &$token, &$params, $method = 'GET', $data = null) {
    $res = WhiteLabelServices_ApiCall($url, $token, $method, $data, 'api_request');
    $httpCode = (int) ($res['http_code'] ?? 0);
    $decoded = $res['body'] ?? null;

    // Only clear token and retry on explicit HTTP 401 or JSON auth error — NEVER retry non-idempotent POST/PUT/DELETE on timeout or 5xx!
    $isAuthError = ($httpCode === 401) || WhiteLabelServices_IsApiAuthErrorResponse($decoded);
    if ($isAuthError) {
        WLS_debugLog('ApiRequestWithTokenRefresh - Auth error (HTTP ' . $httpCode . '), clearing cache and forcing new token');
        if (WhiteLabelServices_WlsEnsureApiServerParams($params) && !empty($params['serverid'])) {
            WLSTokenManager::clearToken($params['serverid']);
            $newToken = WLSTokenManager::getToken($params, true);
            if ($newToken) {
                $token = $newToken;
                $res = WhiteLabelServices_ApiCall($url, $token, $method, $data, 'api_request');
                $httpCode = (int) ($res['http_code'] ?? 0);
                $decoded = $res['body'] ?? null;
            }
        }
    }

    if (!empty($res['curl_error']) || $httpCode < 200 || $httpCode > 299) {
        return null;
    }
    return $decoded;
}

 


function WhiteLabelServices_APIRequest($url, $token, $method = 'GET', $data = null, $returnErrorBody = false, $telemetryAction = null) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    WlsTelemetry::applyCurlHeaders($ch, [
        'Accept: application/json',
        'Content-Type: application/json',
        'Authorization: Bearer ' . $token
    ], $telemetryAction ?: 'api_request');
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    if (defined('CURLPROTO_HTTPS')) {
        curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS);
    }
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    
    if ($method === 'POST' && $data) {
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
     
    if ($curlError) {
        WLS_debugLog("API Request Error - CURL Error: " . $curlError);
    }
    WLS_debugLog("API Request - URL: " . $url . " HTTP Code: " . $httpCode);
    
    if ($httpCode !== 200) {
        $safeResp = is_string($response) ? substr(WLS_redactLogSecrets($response), 0, 500) : '';
        WLS_debugLog("API Request Failed - HTTP " . $httpCode . " Response: " . $safeResp);
        if ($returnErrorBody) {
            $decoded = is_string($response) ? json_decode($response, true) : null;
            return [
                '_error' => true,
                '_http_code' => $httpCode,
                'message' => is_array($decoded) ? ($decoded['message'] ?? $decoded['error'] ?? json_encode($decoded)) : $safeResp,
            ];
        }
        return null;
    }
    
     
    WLS_debugLog("API Request Success - Raw Response (first 500 chars): " . substr($response, 0, 500));
    
    $decoded = json_decode($response, true);
    if ($decoded === null && json_last_error() !== JSON_ERROR_NONE) {
        WLS_debugLog("API Request - JSON decode error: " . json_last_error_msg());
    }
    
    return $decoded;
}

 
function WhiteLabelServices_ApiCall($url, $token, $method = 'GET', $data = null, $telemetryAction = null) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    WlsTelemetry::applyCurlHeaders($ch, [
        'Accept: application/json',
        'Content-Type: application/json',
        'Authorization: Bearer ' . $token,
    ], $telemetryAction ?: 'api_call');
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    if (defined('CURLPROTO_HTTPS')) {
        curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS);
    }
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

    $method = strtoupper($method);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if ($data !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, is_string($data) ? $data : json_encode($data));
        }
    } elseif ($method !== 'GET') {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        if ($data !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, is_string($data) ? $data : json_encode($data));
        }
    }

    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    $decoded = is_string($response) ? json_decode($response, true) : null;
    $apiError = null;
    if (is_array($decoded)) {
        if (!empty($decoded['error'])) {
            $err = $decoded['error'];
            $apiError = is_array($err) ? implode(', ', array_map('strval', $err)) : (string) $err;
        } elseif (isset($decoded['status']) && strtolower((string) $decoded['status']) === 'error') {
            $apiError = (string) ($decoded['message'] ?? 'API error');
        }
    }

    return [
        'ok' => ($httpCode >= 200 && $httpCode <= 299) && !$curlError && !$apiError,
        'http_code' => $httpCode,
        'body' => $decoded,
        'decoded' => $decoded,
        'raw' => $response,
        'curl_error' => $curlError ?: null,
        'api_error' => $apiError,
    ];
}

function WhiteLabelServices_getModuleSetting($key, $default = '') {
    static $hasSettingsTable = null;
    try {
        if ($hasSettingsTable === null) {
            $hasSettingsTable = Capsule::schema()->hasTable('mod_wls_settings');
        }
        if (!$hasSettingsTable) {
            return $default;
        }
        $row = Capsule::table('mod_wls_settings')->where('setting_key', $key)->first();
        return ($row && $row->setting_value !== null && $row->setting_value !== '') ? $row->setting_value : $default;
    } catch (Throwable $e) {
        return $default;
    }
}

function WhiteLabelServices_pveApiUrl($host, $port, $path) {
    $host = trim($host);
    $port = (int) $port;
    if ($port <= 0 || $port === 443) {
        return 'https://' . $host . $path;
    }
    return 'https://' . $host . ':' . $port . $path;
}

function WhiteLabelServices_pveApiRequest($host, $port, $method, $path, $options = []) {
    static $pvePinCache = [];
    $cleanHost = strtolower(trim((string) $host));
    $cleanPort = (int) $port;
    if ($cleanPort <= 0) {
        $cleanPort = 443;
    }
    if ($cleanHost === '' || !in_array($cleanPort, [443, 8006], true)) {
        return ['ok' => false, 'http_code' => 0, 'body' => null, 'raw' => '', 'curl_error' => 'Blocked PVE target host or port'];
    }
    if (!class_exists('WlsNotifier') && is_file(__DIR__ . '/lib/WlsNotifier.php')) {
        require_once __DIR__ . '/lib/WlsNotifier.php';
    }
    $pinIp = isset($options['resolve_ip']) ? trim((string) $options['resolve_ip']) : '';
    if ($pinIp !== '' && class_exists('WlsNotifier') && !WlsNotifier::isPublicRoutableIp($pinIp)) {
        return ['ok' => false, 'http_code' => 0, 'body' => null, 'raw' => '', 'curl_error' => 'Blocked non-public PVE IP'];
    }
    if ($pinIp === '' && class_exists('WlsNotifier')) {
        if (filter_var($cleanHost, FILTER_VALIDATE_IP)) {
            if (!WlsNotifier::isPublicRoutableIp($cleanHost)) {
                return ['ok' => false, 'http_code' => 0, 'body' => null, 'raw' => '', 'curl_error' => 'Blocked non-public PVE IP'];
            }
            $pinIp = $cleanHost;
        } elseif (isset($pvePinCache[$cleanHost])) {
            $pinIp = $pvePinCache[$cleanHost];
        } else {
            $resolved = [];
            $v4 = @gethostbynamel($cleanHost);
            if (is_array($v4)) {
                foreach ($v4 as $ip) { $resolved[] = $ip; }
            }
            if (function_exists('dns_get_record') && defined('DNS_AAAA')) {
                $aaaa = @dns_get_record($cleanHost, DNS_AAAA);
                if (is_array($aaaa)) {
                    foreach ($aaaa as $rec) {
                        if (!empty($rec['ipv6'])) { $resolved[] = (string) $rec['ipv6']; }
                    }
                }
            }
            $resolved = array_values(array_unique($resolved));
            if (empty($resolved)) {
                return ['ok' => false, 'http_code' => 0, 'body' => null, 'raw' => '', 'curl_error' => 'DNS resolution failed'];
            }
            foreach ($resolved as $ip) {
                if (!WlsNotifier::isPublicRoutableIp($ip)) {
                    return ['ok' => false, 'http_code' => 0, 'body' => null, 'raw' => '', 'curl_error' => 'Blocked non-public PVE IP'];
                }
                if ($pinIp === '' && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                    $pinIp = $ip;
                }
            }
            if ($pinIp === '') {
                $pinIp = $resolved[0];
            }
            $pvePinCache[$cleanHost] = $pinIp;
        }
    }

    $url = WhiteLabelServices_pveApiUrl($cleanHost, $cleanPort, $path);
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    if (defined('CURLPROTO_HTTPS')) {
        curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS);
    }
    if ($pinIp !== '' && defined('CURLOPT_RESOLVE') && !filter_var($cleanHost, FILTER_VALIDATE_IP)) {
        $pinFmt = (strpos($pinIp, ':') !== false) ? ('[' . $pinIp . ']') : $pinIp;
        curl_setopt($ch, CURLOPT_RESOLVE, [$cleanHost . ':' . $cleanPort . ':' . $pinFmt]);
    }
    $timeout = isset($options['timeout']) ? (int) $options['timeout'] : 15;
    $connectTimeout = isset($options['connect_timeout']) ? (int) $options['connect_timeout'] : 8;
    curl_setopt($ch, CURLOPT_TIMEOUT, $timeout > 0 ? $timeout : 15);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $connectTimeout > 0 ? $connectTimeout : 8);
    curl_setopt($ch, CURLOPT_USERAGENT, WlsTelemetry::getUserAgent());

    $headers = ['Accept: application/json'];
    if (!empty($options['cookie'])) {
        $headers[] = 'Cookie: PVEAuthCookie=' . $options['cookie'];
    }
    if (!empty($options['csrf'])) {
        $headers[] = 'CSRFPreventionToken: ' . $options['csrf'];
    }
    if (!empty($options['content_type'])) {
        $headers[] = 'Content-Type: ' . $options['content_type'];
    }

    $method = strtoupper($method);
    $bodyVal = $options['body'] ?? null;
    if (is_array($bodyVal) && (empty($options['content_type']) || stripos((string) $options['content_type'], 'application/x-www-form-urlencoded') !== false)) {
        $bodyVal = http_build_query($bodyVal);
        if (empty($options['content_type'])) {
            $headers[] = 'Content-Type: application/x-www-form-urlencoded';
        }
    }
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $bodyVal ?? '');
    } elseif ($method !== 'GET') {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        if ($bodyVal !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $bodyVal);
        }
    }

    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    return [
        'ok' => ($httpCode >= 200 && $httpCode <= 299) && !$curlError,
        'http_code' => $httpCode,
        'body' => is_string($response) ? json_decode($response, true) : null,
        'raw' => $response,
        'curl_error' => $curlError ?: null,
    ];
}

 






function WhiteLabelServices_ensureConsoleParams(array $params) {
    $serviceId = (int) ($params['serviceid'] ?? 0);
    if ($serviceId > 0 && empty($params['serverpassword'])) {
        $built = WhiteLabelServices_BuildModuleParamsFromHostingId($serviceId);
        if ($built) {
            return array_merge($built, $params);
        }
    }
    return $params;
}

function WhiteLabelServices_fetchPortalPveCredentials(array $params, $wlsServiceId) {
    $params = WhiteLabelServices_ensureConsoleParams($params);
    $token = WLSTokenManager::getToken($params);
    if (!$token) {
        WLS_debugLog('Console portal creds - failed to get API token');
        return null;
    }

    $apiBaseUrl = rtrim(WhiteLabelServices_getApiBaseUrl($params), '/');
    $response = WhiteLabelServices_APIRequest($apiBaseUrl . '/api/service/' . (int) $wlsServiceId, $token, 'GET');
    if (!is_array($response)) {
        WLS_debugLog('Console portal creds - invalid API response for service ' . $wlsServiceId);
        return null;
    }

    $service = $response['service'] ?? null;
    if (!is_array($service)) {
        WLS_debugLog('Console portal creds - missing service object for ' . $wlsServiceId);
        return null;
    }

    $username = trim((string) ($service['username'] ?? ''));
    $password = (string) ($service['password'] ?? '');
    if ($username === '' || $password === '') {
        WLS_debugLog('Console portal creds - empty username/password for service ' . $wlsServiceId);
        return null;
    }

    if (stripos($username, '@pve') === false) {
        $username .= '@pve';
    }

    return [
        'username' => $username,
        'password' => $password,
    ];
}

function WhiteLabelServices_buildProxmoxConsoleUrl($pveHost, $pvePort, $vmid, $node, $vmName = '') {
    $url = WhiteLabelServices_pveApiUrl($pveHost, $pvePort, '/')
        . '?console=kvm&novnc=1&vmid=' . (int) $vmid;
    if ($vmName !== '') {
        $url .= '&vmname=' . rawurlencode($vmName);
    }
    return $url
        . '&node=' . rawurlencode($node)
        . '&resize=off&cmd=';
}

 



function WhiteLabelServices_prepareVmConsole(array $params) {
    $params = WhiteLabelServices_ensureConsoleParams($params);
    $vpsDetails = WLSTokenManager::getVPSDetails((int) ($params['serviceid'] ?? 0));
    if ($vpsDetails && empty($vpsDetails->wls_vm_id)) {
        WhiteLabelServices_EnsureWlsVmId($params, $vpsDetails);
    }
    return WlsClusterConsole::prepareConsoleSession($params);
}

function WhiteLabelServices_renderConsoleLaunchPage(array $params) {
    WhiteLabelServices_renderConsolePage($params);
}

function WhiteLabelServices_renderConsolePage(array $params) {
    while (ob_get_level()) {
        ob_end_clean();
    }

    header('Cache-Control: no-store, no-cache, must-revalidate, private');
    header('Pragma: no-cache');
    header('Referrer-Policy: no-referrer');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');

    $langBundle = class_exists('WlsLang') ? WlsLang::loadClientStrings($params) : ['language' => 'english', 'strings' => []];
    $activeLang = (string) ($langBundle['language'] ?? 'english');
    $L = is_array($langBundle['strings'] ?? null) ? $langBundle['strings'] : [];
    $langCodes = [
        'turkish' => 'tr', 'english' => 'en', 'azerbaijani' => 'az', 'german' => 'de',
        'french' => 'fr', 'spanish' => 'es', 'russian' => 'ru', 'arabic' => 'ar',
    ];
    $htmlLang = $langCodes[$activeLang] ?? 'en';
    $isRtl = ($htmlLang === 'ar');
    $e = function ($s) {
        return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    };
    $cspNonce = base64_encode(random_bytes(16));

    $renderConsoleError = function ($detailText) use ($htmlLang, $isRtl, $L, $e) {
        header("Content-Security-Policy: default-src 'self'; script-src 'none'; style-src 'unsafe-inline'; object-src 'none'; frame-ancestors 'self'");
        http_response_code(503);
        header('Content-Type: text/html; charset=utf-8');
        $title = $L['console'] ?? 'Console';
        $heading = $L['console_unavailable_title'] ?? 'Console temporarily unavailable';
        $retry = $L['retry'] ?? 'Retry';
        echo '<!DOCTYPE html><html lang="' . $htmlLang . '"' . ($isRtl ? ' dir="rtl"' : '') . '><head><meta charset="utf-8"><title>' . $e($title) . '</title></head>'
            . '<body style="font-family:sans-serif;padding:2rem;background:#0f172a;color:#e2e8f0;">'
            . '<h2>' . $e($heading) . '</h2><p>' . $e($detailText) . '</p>'
            . '<p><a href="" style="display:inline-block;padding:8px 16px;border-radius:6px;background:#2563eb;color:#fff;text-decoration:none;font-weight:600;">' . $e($retry) . '</a></p>'
            . '</body></html>';
        exit;
    };

    $session = WhiteLabelServices_prepareVmConsole($params);

    if (isset($session['error'])) {
        if (function_exists('WLS_debugLog')) {
            WLS_debugLog('Console prepare error (service #' . (int) ($params['serviceid'] ?? 0) . '): ' . (string) $session['error']);
        }
        $renderConsoleError($L['console_unavailable_msg'] ?? 'Unable to open the console right now. Please try again in a moment or contact support.');
    }

    // White-label local noVNC + WebSocket tunnel only (never redirect customer to upstream host or put tickets in URL)
    $tunnel = WlsClusterConsole::createVncTunnelSession($session);
    if (!empty($tunnel['ok']) && !empty($tunnel['ws_url'])) {
        WlsAuditLog::record((int) ($params['serviceid'] ?? 0), 'console_open', 'ok', 'Cluster ' . ($session['cluster_id'] ?? '') . ' / ' . ($session['node'] ?? ''));
    }
    if (empty($tunnel['ok']) || empty($tunnel['ws_url'])) {
        if (function_exists('WLS_debugLog')) {
            WLS_debugLog('Console WS tunnel failed (service #' . (int) ($params['serviceid'] ?? 0) . '): ' . (string) ($tunnel['error'] ?? 'unknown'));
        }
        WlsAuditLog::record((int) ($params['serviceid'] ?? 0), 'console_open', 'error', 'Console tunnel unavailable');
        $renderConsoleError($L['console_tunnel_unavailable_msg'] ?? 'Unable to establish a secure console session right now. Please retry in a few seconds.');
    }

    // Build strict nonce + host-pinned connect-src CSP
    $connectSources = ["'self'"];
    foreach ([(string) $tunnel['ws_url'], (string) ($tunnel['fallback_ws_url'] ?? '')] as $wsCandidate) {
        if ($wsCandidate !== '') {
            $wp = @parse_url($wsCandidate);
            $wScheme = strtolower((string) ($wp['scheme'] ?? ''));
            $wHost = strtolower((string) ($wp['host'] ?? ''));
            if ($wScheme === 'wss' && $wHost !== '' && preg_match('/^[a-z0-9.-]+$/', $wHost)) {
                $wOrigin = 'wss://' . $wHost . (!empty($wp['port']) ? (':' . (int) $wp['port']) : '');
                if (!in_array($wOrigin, $connectSources, true)) {
                    $connectSources[] = $wOrigin;
                }
            }
        }
    }
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-" . $cspNonce . "'; style-src 'self' 'unsafe-inline'; connect-src " . implode(' ', $connectSources) . "; img-src 'self' data: blob:; object-src 'none'; frame-ancestors 'self'");

    // Resolve WHMCS base path so noVNC assets work in root or subfolder WHMCS installs
    $basePath = '';
    try {
        $sysUrl = Capsule::table('tblconfiguration')->where('setting', 'SystemURL')->value('value');
        if (is_string($sysUrl) && $sysUrl !== '') {
            $parsedPath = parse_url($sysUrl, PHP_URL_PATH);
            if (is_string($parsedPath)) {
                $basePath = rtrim($parsedPath, '/');
            }
        }
    } catch (Throwable $ex) {
    }
    $novncRfbUrl = $basePath . '/modules/servers/WhiteLabelServices/assets/novnc/core/rfb.js';

    $serverLabel = trim((string) ($params['domain'] ?? ''));
    if ($serverLabel === '') {
        $serverLabel = 'Server #' . (int) ($params['serviceid'] ?? 0);
    }

    $ui = [
        'title' => $serverLabel . ' — ' . ($L['console'] ?? 'Console'),
        'connecting' => $L['console_connecting'] ?? 'Connecting...',
        'connected' => $L['console_connected'] ?? 'Connected',
        'disconnected' => $L['console_disconnected'] ?? 'Disconnected',
        'reconnect' => $L['console_reconnect'] ?? 'Reconnect',
        'ctrl_alt_del' => $L['console_cad'] ?? 'Ctrl+Alt+Del',
        'paste' => $L['console_type_text'] ?? 'Type Text',
        'paste_prompt' => $L['console_paste_prompt'] ?? 'Paste text or password to type into the console (ASCII):',
        'scale_fit' => $L['console_scale_fit'] ?? 'Fit Screen',
        'scale_native' => $L['console_scale_native'] ?? '1:1',
        'fullscreen' => $L['console_fullscreen'] ?? 'Fullscreen',
        'conn_lost' => $L['console_conn_lost'] ?? 'Console connection closed. Click Reconnect to start a fresh session.',
    ];

    $bootConfig = json_encode([
        'wsUrl' => (string) $tunnel['ws_url'],
        'fallbackWsUrl' => (string) ($tunnel['fallback_ws_url'] ?? ''),
        'vncTicket' => (string) $tunnel['vnc_ticket'],
        'rfbModuleUrl' => $novncRfbUrl,
        'ui' => $ui,
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html>
<html lang="' . $htmlLang . '"' . ($isRtl ? ' dir="rtl"' : '') . '>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>' . $e($ui['title']) . '</title>
<style>
  *, *::before, *::after { box-sizing: border-box; }
  html, body {
    margin: 0; padding: 0; width: 100%; height: 100%;
    background: #0b0f19; color: #e2e8f0;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    overflow: hidden;
    display: flex; flex-direction: column;
  }
  .wls-cbar {
    height: 46px; flex-shrink: 0;
    background: #111827; border-bottom: 1px solid #1f2937;
    display: flex; align-items: center; justify-content: space-between;
    padding: 0 14px; gap: 12px; user-select: none;
  }
  .wls-cbar-left { display: flex; align-items: center; gap: 10px; min-width: 0; }
  .wls-cbar-host {
    font-weight: 600; font-size: 14px; color: #f8fafc;
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
  }
  .wls-cstatus {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 600;
    background: rgba(245, 158, 11, 0.16); color: #fcd34d; border: 1px solid rgba(245, 158, 11, 0.35);
    white-space: nowrap;
  }
  .wls-cstatus.ok { background: rgba(16, 185, 129, 0.16); color: #6ee7b7; border-color: rgba(16, 185, 129, 0.35); }
  .wls-cstatus.err { background: rgba(239, 68, 68, 0.16); color: #fca5a5; border-color: rgba(239, 68, 68, 0.35); }
  .wls-cdot { width: 8px; height: 8px; border-radius: 50%; background: currentColor; }
  .wls-cbar-right { display: flex; align-items: center; gap: 8px; flex-wrap: nowrap; }
  .wls-cbtn {
    background: #1f2937; color: #e2e8f0; border: 1px solid #374151;
    border-radius: 7px; padding: 6px 11px; font-size: 12px; font-weight: 600;
    cursor: pointer; transition: background 0.15s, border-color 0.15s; white-space: nowrap;
  }
  .wls-cbtn:hover:not(:disabled) { background: #374151; border-color: #4b5563; }
  .wls-cbtn:disabled { opacity: 0.45; cursor: not-allowed; }
  .wls-cbtn-primary { background: #2563eb; border-color: #3b82f6; color: #fff; }
  .wls-cbtn-primary:hover:not(:disabled) { background: #1d4ed8; }
  .wls-cstage {
    position: relative; flex: 1 1 auto; width: 100%; height: calc(100% - 46px);
    background: #000; overflow: hidden; display: flex; align-items: center; justify-content: center;
  }
  #wls-vnc-screen { width: 100%; height: 100%; }
  .wls-coverlay {
    position: absolute; inset: 0; background: rgba(11, 15, 25, 0.86);
    display: flex; flex-direction: column; align-items: center; justify-content: center;
    gap: 14px; text-align: center; padding: 24px; z-index: 10;
  }
  .wls-coverlay.hidden { display: none; }
  .wls-cspinner {
    width: 38px; height: 38px; border-radius: 50%;
    border: 3px solid rgba(255,255,255,0.18); border-top-color: #3b82f6;
    animation: wlsSpin 0.8s linear infinite;
  }
  @keyframes wlsSpin { to { transform: rotate(360deg); } }
  .wls-cmsg { max-width: 440px; font-size: 14px; color: #cbd5e1; line-height: 1.5; }
  @media (max-width: 640px) {
    .wls-cbar { padding: 0 8px; }
    .wls-cbtn { padding: 5px 8px; font-size: 11px; }
  }
</style>
</head>
<body>
  <div class="wls-cbar">
    <div class="wls-cbar-left">
      <span class="wls-cbar-host">' . $e($serverLabel) . '</span>
      <span class="wls-cstatus" id="cStatus"><span class="wls-cdot"></span><span id="cStatusText">' . $e($ui['connecting']) . '</span></span>
    </div>
    <div class="wls-cbar-right">
      <button type="button" class="wls-cbtn" id="btnCad" disabled>' . $e($ui['ctrl_alt_del']) . '</button>
      <button type="button" class="wls-cbtn" id="btnPaste" disabled>' . $e($ui['paste']) . '</button>
      <button type="button" class="wls-cbtn" id="btnScale" disabled>' . $e($ui['scale_fit']) . '</button>
      <button type="button" class="wls-cbtn" id="btnFs">' . $e($ui['fullscreen']) . '</button>
      <button type="button" class="wls-cbtn wls-cbtn-primary" id="btnReconnect">' . $e($ui['reconnect']) . '</button>
    </div>
  </div>
  <div class="wls-cstage">
    <div id="wls-vnc-screen"></div>
    <div class="wls-coverlay" id="cOverlay">
      <div class="wls-cspinner" id="cSpinner"></div>
      <div class="wls-cmsg" id="cOverlayMsg">' . $e($ui['connecting']) . '</div>
      <button type="button" class="wls-cbtn wls-cbtn-primary" id="btnOverlayReconnect" style="display:none;">' . $e($ui['reconnect']) . '</button>
    </div>
  </div>
  <script type="module" nonce="' . $e($cspNonce) . '">
    const cfg = ' . $bootConfig . ';
    const statusBadge = document.getElementById("cStatus");
    const statusText = document.getElementById("cStatusText");
    const overlay = document.getElementById("cOverlay");
    const overlayMsg = document.getElementById("cOverlayMsg");
    const spinner = document.getElementById("cSpinner");
    const btnCad = document.getElementById("btnCad");
    const btnPaste = document.getElementById("btnPaste");
    const btnScale = document.getElementById("btnScale");
    const btnFs = document.getElementById("btnFs");
    const btnReconnect = document.getElementById("btnReconnect");
    const btnOverlayReconnect = document.getElementById("btnOverlayReconnect");
    const screenEl = document.getElementById("wls-vnc-screen");

    let rfb = null;
    let connectedOnce = false;
    let scaled = true;

    function setState(kind, label) {
      statusBadge.className = "wls-cstatus" + (kind === "ok" ? " ok" : kind === "err" ? " err" : "");
      statusText.textContent = label;
    }

    function showDisconnected(msg) {
      spinner.style.display = "none";
      overlayMsg.textContent = msg;
      btnOverlayReconnect.style.display = "inline-block";
      overlay.classList.remove("hidden");
      btnCad.disabled = true;
      btnPaste.disabled = true;
      btnScale.disabled = true;
    }

    btnReconnect.addEventListener("click", () => location.reload());
    btnOverlayReconnect.addEventListener("click", () => location.reload());
    btnFs.addEventListener("click", () => {
      const target = document.documentElement;
      if (!document.fullscreenElement && target.requestFullscreen) {
        target.requestFullscreen().catch(() => {});
      } else if (document.fullscreenElement && document.exitFullscreen) {
        document.exitFullscreen().catch(() => {});
      }
    });

    btnCad.addEventListener("click", () => { if (rfb) { rfb.sendCtrlAltDel(); rfb.focus(); } });
    btnScale.addEventListener("click", () => {
      if (!rfb) return;
      scaled = !scaled;
      rfb.scaleViewport = scaled;
      btnScale.textContent = scaled ? cfg.ui.scale_fit : cfg.ui.scale_native;
      rfb.focus();
    });
    btnPaste.addEventListener("click", () => {
      if (!rfb) return;
      const rawText = window.prompt(cfg.ui.paste_prompt, "");
      if (!rawText) return;
      const text = rawText.replace(/\r\n/g, "\n").replace(/\r/g, "\n");
      for (let i = 0; i < text.length; i++) {
        const ch = text.charCodeAt(i);
        if (ch === 10) {
          rfb.sendKey(0xff0d);
        } else if (ch >= 32 && ch <= 126) {
          rfb.sendKey(ch);
        }
      }
      rfb.focus();
    });

    let triedFallback = false;

    function connectVnc(RFB, targetUrl) {
      rfb = new RFB(screenEl, targetUrl, {
        credentials: { password: cfg.vncTicket },
        wsProtocols: ["binary"]
      });
      rfb.scaleViewport = true;
      rfb.resizeSession = false;
      rfb.background = "#000000";

      rfb.addEventListener("connect", () => {
        connectedOnce = true;
        setState("ok", cfg.ui.connected);
        overlay.classList.add("hidden");
        btnCad.disabled = false;
        btnPaste.disabled = false;
        btnScale.disabled = false;
        rfb.focus();
      });

      rfb.addEventListener("disconnect", (ev) => {
        if (!connectedOnce && !triedFallback && cfg.fallbackWsUrl && targetUrl !== cfg.fallbackWsUrl) {
          triedFallback = true;
          try { screenEl.innerHTML = ""; } catch (e) {}
          connectVnc(RFB, cfg.fallbackWsUrl);
          return;
        }
        setState("err", cfg.ui.disconnected);
        showDisconnected(cfg.ui.conn_lost);
      });

      rfb.addEventListener("securityfailure", (ev) => {
        setState("err", cfg.ui.disconnected);
        showDisconnected(cfg.ui.conn_lost);
      });
    }

    try {
      const mod = await import(cfg.rfbModuleUrl);
      const RFB = mod.default;
      connectVnc(RFB, cfg.wsUrl);
    } catch (err) {
      setState("err", cfg.ui.disconnected);
      showDisconnected(cfg.ui.conn_lost);
    }
  </script>
</body>
</html>';
    exit;
}

function WhiteLabelServices_getWhmcsHostname() {
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $host = '';
    try {
        if (class_exists('WHMCS\\Database\\Capsule')) {
            $systemUrl = Capsule::table('tblconfiguration')
                ->where('setting', 'SystemURL')
                ->value('value');
            if ($systemUrl) {
                $host = (string) parse_url($systemUrl, PHP_URL_HOST);
            }
        }
    } catch (Throwable $e) {
         
    }

    if ($host === '') {
        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
    }

    $cached = strtolower(preg_replace('/:\d+$/', '', $host));
    return $cached;
}

function WhiteLabelServices_getConsoleCookieDomain($pveHost) {
    $manual = trim(WhiteLabelServices_getModuleSetting('pve_cookie_domain', ''));
    if ($manual !== '') {
        return ltrim($manual, '.');
    }

    return WhiteLabelServices_sharedCookieDomain(
        WhiteLabelServices_getWhmcsHostname(),
        strtolower($pveHost)
    );
}

function WhiteLabelServices_getEmbeddedConsoleUrl(array $params) {
    $serviceId = (int) ($params['serviceid'] ?? 0);
    $base = '';
    try {
        if (class_exists('App') && method_exists('App', 'getSystemURL')) {
            $base = rtrim((string) \App::getSystemURL(), '/');
        }
    } catch (Throwable $e) {
    }
    if ($base === '') {
        try {
            $sys = Capsule::table('tblconfiguration')->where('setting', 'SystemURL')->value('value');
            $base = $sys ? rtrim((string) $sys, '/') : '';
        } catch (Throwable $e) {
        }
    }

    $path = '/modules/servers/WhiteLabelServices/console.php?serviceid=' . $serviceId;
    return [
        'url' => $base !== '' ? ($base . $path) : ltrim($path, '/'),
        'mode' => 'embedded',
    ];
}

function WhiteLabelServices_getLauncherConsoleUrl(array $params) {
    $serviceId = (int) ($params['serviceid'] ?? 0);
    $token = isset($_REQUEST['token']) ? (string) $_REQUEST['token'] : '';

    return [
        'url' => 'clientarea.php?action=productdetails&id=' . $serviceId
            . '&customAction=launchConsole&token=' . rawurlencode($token),
        'mode' => 'launcher',
    ];
}

function WhiteLabelServices_getVmConsoleUrl(array $params) {
    $serviceId = (int) ($params['serviceid'] ?? 0);
    $vpsDetails = WLSTokenManager::getVPSDetails($serviceId);
    if (!$vpsDetails || (empty($vpsDetails->wls_vm_id) && empty($vpsDetails->wls_service_id))) {
        return ['error' => 'VM not found for this service'];
    }

    return WhiteLabelServices_getEmbeddedConsoleUrl($params);
}

 




function WhiteLabelServices_sharedCookieDomain($hostA, $hostB) {
    if ($hostA === '' || $hostB === ''
        || filter_var($hostA, FILTER_VALIDATE_IP) || filter_var($hostB, FILTER_VALIDATE_IP)) {
        return null;
    }

    $a = array_reverse(explode('.', $hostA));
    $b = array_reverse(explode('.', $hostB));
    $common = [];
    $max = min(count($a), count($b));
    for ($i = 0; $i < $max; $i++) {
        if ($a[$i] !== $b[$i]) {
            break;
        }
        $common[] = $a[$i];
    }

    if (count($common) < 2) {
        return null;
    }

    return implode('.', array_reverse($common));
}

function WhiteLabelServices_AdminProductConfigFieldsSave($vars) {
    try {
        WLS_debugLog("Debug - AdminProductConfigFieldsSave triggered with vars: " . print_r($vars, true));

        if (!isset($vars['pid']) || empty($vars['pid'])) {
            WLS_debugLog("Debug - No PID found in vars");
            return;
        }

         
        $product = Capsule::table('tblproducts')
            ->where('id', $vars['pid'])
            ->first();

        if (!$product) {
            WLS_debugLog("Debug - Product not found: " . $vars['pid']);
            return;
        }

         
        if ($product->servertype !== 'WhiteLabelServices') {
            WLS_debugLog("Debug - Product is not WLS type: " . $product->servertype);
            return;
        }

        $mergeOpts = array();
        for ($i = 1; $i <= 24; $i++) {
            $f = WhiteLabelServices_ConfigOptionFieldName($i);
            $mergeOpts[$f] = $vars[$f] ?? ($product->{$f} ?? '');
        }
        $selectedProduct = WhiteLabelServices_ResolveWlsApiProductRaw($mergeOpts);
        if ($selectedProduct === '') {
            WLS_debugLog("Debug - No product selected");
            return;
        }

        $productId = WhiteLabelServices_ExtractProductId($selectedProduct);
        if (!$productId) {
            WLS_debugLog("Debug - Could not extract product ID from: " . $selectedProduct);
            return;
        }
        WLS_debugLog("Debug - Extracted product ID: " . $productId);

         
        $server = Capsule::table('tblservers')
            ->where('type', 'WhiteLabelServices')
            ->where('disabled', 0)
            ->orderBy('active', 'desc')
            ->first();

        if (!$server) {
            WLS_debugLog("Debug - No active WLS server found");
            return;
        }

        $params = array(
            'serverid' => $server->id,
            'serverusername' => $server->username,
            'serverpassword' => decrypt($server->password),
            'pid' => $vars['pid'],
        );
        for ($i = 1; $i <= 24; $i++) {
            $f = WhiteLabelServices_ConfigOptionFieldName($i);
            $params[$f] = $vars[$f] ?? ($product->{$f} ?? '');
        }

         
        $token = WhiteLabelServices_getToken($params);
        if (!$token) {
            WLS_debugLog("Debug - Failed to get API token");
            return;
        }

         
        $apiBaseUrl = WhiteLabelServices_getApiBaseUrl($params);
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $apiBaseUrl . "/api/order/" . $productId);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        WlsTelemetry::applyCurlHeaders($ch, [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Bearer ' . $token
        ], 'portal_api');
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        if (defined('CURLPROTO_HTTPS')) { curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS); }

        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        
        if (curl_errno($ch)) {
            WLS_debugLog("Debug - API Error: " . curl_error($ch));
            curl_close($ch);
            return;
        }
        
        curl_close($ch);

        if ($httpCode !== 200) {
            WLS_debugLog("Debug - API request failed with code " . $httpCode . " Response: " . $response);
            return;
        }

        $data = json_decode($response, true);
        if (!$data || !isset($data['product']) || !isset($data['product']['config']['forms'])) {
            WLS_debugLog("Debug - Invalid API response structure");
            return;
        }

        $forms = $data['product']['config']['forms'];
        WLS_debugLog("Debug - Found " . count($forms) . " forms in API response");

         
        $deletedCount = Capsule::table('tblcustomfields')
            ->where('type', 'product')
            ->where('relid', $vars['pid'])
            ->delete();
        
        WLS_debugLog("Debug - Deleted " . $deletedCount . " existing custom fields");

         
        $formConfig = [];
        $createdFields = 0;

         
        foreach ($forms as $form) {
            WLS_debugLog("Debug - Processing form: " . $form['title'] . " (ID: " . $form['id'] . ", Type: " . $form['type'] . ")");

             
            $formConfig[$form['id']] = [
                'id' => $form['id'],
                'type' => $form['type'],
                'title' => $form['title'],
                'variable' => $form['metadata']['variable'] ?? '',
                'required' => $form['required'] ?? false,
                'sort_order' => $form['metadata']['sort_order'] ?? 0,
                'config' => isset($form['config']) && is_array($form['config']) ? $form['config'] : [],
                'items' => []
            ];

             
            if (isset($form['items']) && is_array($form['items'])) {
                foreach ($form['items'] as $item) {
                    $formConfig[$form['id']]['items'][$item['id']] = [
                        'id' => $item['id'],
                        'title' => $item['title'],
                        'value' => $item['value'] ?? null,
                        'price' => $item['price'] ?? 0,
                        'unit_price' => $item['unit_price'] ?? 0,
                        'selected' => $item['selected'] ?? false
                    ];
                }
            }

             
            $isEnabled = WhiteLabelServices_isFormEnabled($form, $params);
            
            if (!$isEnabled) {
                WLS_debugLog("Debug - Form disabled for custom field, skipping: " . $form['title'] . " (variable: " . ($form['metadata']['variable'] ?? 'none') . ")");
                continue;
            }

             
            $fieldData = WhiteLabelServices_createCustomFieldData($form, $vars['pid']);
            
            if ($fieldData) {
                try {
                    $customFieldId = Capsule::table('tblcustomfields')->insertGetId($fieldData);
                    
                    if ($customFieldId) {
                        $createdFields++;
                        WLS_debugLog("Debug - Created custom field: " . $fieldData['fieldname'] . " (ID: " . $customFieldId . ")");
                    } else {
                        WLS_debugLog("Debug - Failed to create custom field: " . $fieldData['fieldname']);
                    }
                } catch (Throwable $e) {
                    WLS_debugLog("Debug - Error creating custom field: " . $e->getMessage());
                }
            }
        }

        $formCol = WhiteLabelServices_FormConfigStorageColumnName();
        Capsule::table('tblproducts')
            ->where('id', $vars['pid'])
            ->update(array(
                $formCol => json_encode($formConfig),
            ));

        WLS_debugLog("Debug - Process completed. Created " . $createdFields . " custom fields. Form config saved.");

         
        $configResult = WhiteLabelServices_CreateConfigurableOptions($vars['pid'], $formConfig);
        if ($configResult) {
            WLS_debugLog("Debug - Configurable options created successfully");
            
             
            WhiteLabelServices_UpdateConfigurableOptionsPricing($vars['pid'], $formConfig);
        } else {
            WLS_debugLog("Debug - Failed to create configurable options");
        }

    } catch (Throwable $e) {
        WLS_debugLog("Error in AdminProductConfigFieldsSave: " . $e->getMessage() . "\n" . $e->getTraceAsString());
    }
}

 
function WhiteLabelServices_isFormEnabled($form, $params) {
    $formType = $form['type'] ?? '';
    $formVariable = $form['metadata']['variable'] ?? '';

    if ($formVariable === 'os' || $formType === 'serverselector') {
        return true;
    }
    return false;
}

function WhiteLabelServices_generateFieldName($form) {
    $variable = $form['metadata']['variable'] ?? '';
    $type = $form['type'];
    
      $variableMap = [
        'os' => 'os',
        'ipamlimit' => 'ip_address',
        'additional_storage' => 'additional_storage',
        'backuplimit' => 'backups',
        'snapshot_limit' => 'snapshots',
    ];
    
     
    if (!empty($variable) && isset($variableMap[$variable])) {
        return $variableMap[$variable];
    }
    
     
    if ($type === 'serverselector') {
        return 'location';
    } elseif ($type === 'multicheckbox') {
        return 'addons';
    }
    
     
    return 'custom_' . $form['id'];
}

 
 
 
 
 
 
 

 



function WhiteLabelServices_RecordCronHeartbeat() {
    try {
        WLSTokenManager::ensureTablesExist();
        if (Capsule::schema()->hasTable('mod_wls_settings')) {
            Capsule::table('mod_wls_settings')->updateOrInsert(
                ['setting_key' => 'wls_last_cron_at'],
                ['setting_value' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]
            );
        }
    } catch (Throwable $e) {
    }
}

function WhiteLabelServices_CheckLowBalanceAlert() {
    $lockToken = null;
    try {
        WLSTokenManager::ensureTablesExist();
        if (!Capsule::schema()->hasTable('mod_wls_settings')) {
            return;
        }
        $lockToken = WLSTokenManager::acquireCronLock('wls_low_balance_alert', 120);
        if (!$lockToken) {
            return;
        }

        $rawPluck = Capsule::table('mod_wls_settings')
            ->whereIn('setting_key', ['low_balance_threshold', 'wls_last_balance_check_at', 'wls_low_balance_notified'])
            ->pluck('setting_value', 'setting_key');
        $settingsRows = is_array($rawPluck) ? $rawPluck : (is_object($rawPluck) && method_exists($rawPluck, 'all') ? $rawPluck->all() : []);

        $threshold = array_key_exists('low_balance_threshold', $settingsRows)
            ? max(0.0, (float) $settingsRows['low_balance_threshold'])
            : 25.0;
        if ($threshold <= 0.0) {
            if (((int) ($settingsRows['wls_low_balance_notified'] ?? 0)) === 1) {
                Capsule::table('mod_wls_settings')->updateOrInsert(
                    ['setting_key' => 'wls_low_balance_notified'],
                    ['setting_value' => '0', 'updated_at' => date('Y-m-d H:i:s')]
                );
            }
            return;
        }

        // Throttle balance check to once per 60 minutes
        $lastCheckRaw = (string) ($settingsRows['wls_last_balance_check_at'] ?? '');
        if ($lastCheckRaw !== '' && strtotime($lastCheckRaw) && (time() - strtotime($lastCheckRaw)) < 3600) {
            return;
        }

        $server = Capsule::table('tblservers')
            ->where('type', 'WhiteLabelServices')
            ->where('disabled', 0)
            ->orderBy('active', 'desc')
            ->first();
        if (!$server) {
            return;
        }

        $params = [
            'serverid' => (int) $server->id,
            'serverhostname' => (string) $server->hostname,
            'serverusername' => (string) $server->username,
            'serverpassword' => decrypt((string) $server->password),
        ];

        $token = WLSTokenManager::getToken($params);
        if (!$token) {
            return;
        }
        $apiBase = WhiteLabelServices_getApiBaseUrl($params);
        $bal = WhiteLabelServices_ApiRequestWithTokenRefresh($apiBase . '/api/balance', $token, $params, 'GET', null);

        if (!is_array($bal) || !isset($bal['details']['acc_credit'])) {
            WLS_debugLog('LowBalanceAlert - Failed to read balance from portal API; will retry on next cron.');
            return;
        }

        Capsule::table('mod_wls_settings')->updateOrInsert(
            ['setting_key' => 'wls_last_balance_check_at'],
            ['setting_value' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]
        );

        $credit = (float) $bal['details']['acc_credit'];
        $currency = (string) ($bal['details']['currency'] ?? 'USD');
        $alreadyNotified = ((int) ($settingsRows['wls_low_balance_notified'] ?? 0)) === 1;

        if ($credit < $threshold && !$alreadyNotified) {
            $msg = sprintf(
                'WLS Low Reseller Balance Alert: Current credit is %.2f %s (below configured threshold of %.2f %s). Please top up via WLS Panel -> Add Funds so automatic orders and renewals do not fail.',
                $credit,
                $currency,
                $threshold,
                $currency
            );
            if (function_exists('logActivity')) {
                logActivity($msg);
            }
            if (class_exists('WlsNotifier')) {
                WlsNotifier::notify('low_balance', 'WLS Low Reseller Balance Warning', $msg, 'warning', ['credit' => $credit, 'threshold' => $threshold, 'currency' => $currency], 3600);
            }
            $notifiedOk = true;
            if (function_exists('sendAdminNotification')) {
                try {
                    sendAdminNotification('system', 'WLS Low Reseller Balance Warning', '<p>' . htmlspecialchars($msg, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>');
                } catch (Throwable $mailErr) {
                    $notifiedOk = false;
                    WLS_debugLog('LowBalanceAlert - Failed to send admin notification: ' . $mailErr->getMessage(), true);
                }
            }
            if ($notifiedOk) {
                Capsule::table('mod_wls_settings')->updateOrInsert(
                    ['setting_key' => 'wls_low_balance_notified'],
                    ['setting_value' => '1', 'updated_at' => date('Y-m-d H:i:s')]
                );
            }
        } elseif ($credit >= $threshold && $alreadyNotified) {
            Capsule::table('mod_wls_settings')->updateOrInsert(
                ['setting_key' => 'wls_low_balance_notified'],
                ['setting_value' => '0', 'updated_at' => date('Y-m-d H:i:s')]
            );
        }
    } catch (Throwable $e) {
        WLS_debugLog('CheckLowBalanceAlert error: ' . $e->getMessage());
    } finally {
        if ($lockToken) {
            WLSTokenManager::releaseCronLock('wls_low_balance_alert', $lockToken);
        }
    }
}

function WhiteLabelServices_IsAutoTicketForwardEnabled() {
    try {
        if (!Capsule::schema()->hasTable('mod_wls_settings')) {
            return false;
        }
        $val = Capsule::table('mod_wls_settings')
            ->where('setting_key', 'auto_forward_tickets')
            ->value('setting_value');
        return ((int) $val) === 1;
    } catch (Throwable $e) {
        return false;
    }
}

function WhiteLabelServices_CreatePortalTicketIfWLS($vars) {
    try {
        if (!WhiteLabelServices_IsAutoTicketForwardEnabled()) {
            return;
        }
        $ticketId = (int) (isset($vars['ticketid']) ? $vars['ticketid'] : 0);
        $subject = isset($vars['subject']) ? $vars['subject'] : '';
        $message = isset($vars['message']) ? $vars['message'] : '';
        if (!$ticketId || $subject === '') {
            return;
        }

        WLSTokenManager::ensureTablesExist();
        $ticket = Capsule::table('tbltickets')->where('id', $ticketId)->first();
        if (!$ticket) {
            return;
        }

        $hostingId = 0;
        if (isset($ticket->service) && is_string($ticket->service) && preg_match('/^S(\d+)$/', trim($ticket->service), $m)) {
            $hostingId = (int) $m[1];
        }
        if (!$hostingId && isset($ticket->relid)) {
            $hostingId = (int) $ticket->relid;
        }
        if (!$hostingId) {
            return;
        }

        $hosting = Capsule::table('tblhosting')->where('id', $hostingId)->first();
        if (!$hosting) {
            return;
        }
        $status = isset($hosting->domainstatus) ? trim((string) $hosting->domainstatus) : '';
        if (strtolower($status) !== 'active') {
            return;
        }
        $product = Capsule::table('tblproducts')->where('id', $hosting->packageid)->first();
        if (!$product || $product->servertype !== 'WhiteLabelServices') {
            return;
        }

        $added = WLSTokenManager::addTicketTask($ticketId, $hostingId, $subject, $message);
        if ($added) {
            WLS_debugLog("CreatePortalTicketIfWLS - Ticket task added Pending for WHMCS ticket #" . $ticketId . ", hosting #" . $hostingId);
        }
    } catch (Throwable $e) {
        WLS_debugLog("CreatePortalTicketIfWLS error: " . $e->getMessage());
    }
}

 



function WhiteLabelServices_GetCancelForwardMode() {
    try {
        if (!Capsule::schema()->hasTable('mod_wls_settings')) {
            return 'manual';
        }
        $val = strtolower(trim((string) Capsule::table('mod_wls_settings')
            ->where('setting_key', 'cancel_forward_mode')
            ->value('setting_value')));
        if (in_array($val, ['auto', 'manual', 'disabled'], true)) {
            return $val;
        }
    } catch (Throwable $e) {
    }
    return 'manual';
}

function WhiteLabelServices_AddCancelTaskIfWLS($vars) {
    try {
        if (WhiteLabelServices_GetCancelForwardMode() === 'disabled') {
            return;
        }
        $relid = (int) (isset($vars['relid']) ? $vars['relid'] : 0);
        $reason = isset($vars['reason']) ? (string) $vars['reason'] : '';
        $type = isset($vars['type']) ? (string) $vars['type'] : '';
        if (!$relid) {
            return;
        }
        $hosting = Capsule::table('tblhosting')->where('id', $relid)->first();
        if (!$hosting) {
            return;
        }
        $product = Capsule::table('tblproducts')->where('id', $hosting->packageid)->first();
        if (!$product || $product->servertype !== 'WhiteLabelServices') {
            return;
        }
        WLSTokenManager::ensureTablesExist();
        $vps = Capsule::table('mod_wls_vps')->where('id', $relid)->first();
        if (!$vps || empty($vps->wls_service_id)) {
            return;
        }
        $immediate = (stripos($type, 'immediate') !== false || strtolower($type) === 'immediate');
        $added = WLSTokenManager::addCancelTask($relid, $vps->wls_service_id, $immediate, $reason);
        if ($added) {
            WLS_debugLog("AddCancelTaskIfWLS - Cancel task added Pending for service #" . $relid . ", wls_service_id " . $vps->wls_service_id);
            if (class_exists('WlsNotifier')) {
                $modeLabel = WhiteLabelServices_GetCancelForwardMode();
                WlsNotifier::notify(
                    'cancel_request',
                    'New Cancellation Request — Service #' . $relid,
                    'WHMCS Service #' . $relid . ' (WLS #' . $vps->wls_service_id . ') requested ' . ($immediate ? 'Immediate' : 'End of Period') . ' cancellation. Mode: ' . strtoupper($modeLabel) . ($reason !== '' ? ("\nReason: " . substr($reason, 0, 200)) : ''),
                    'warning',
                    ['service_id' => $relid, 'wls_service_id' => $vps->wls_service_id, 'mode' => $modeLabel],
                    60
                );
            }
        }
    } catch (Throwable $e) {
        WLS_debugLog("AddCancelTaskIfWLS error: " . $e->getMessage());
    }
}

 


function WhiteLabelServices_ProcessTicketTasks() {
    $processed = 0;
    $lockToken = null;
    try {
        if (!WhiteLabelServices_IsAutoTicketForwardEnabled()) {
            return 0;
        }
        WLSTokenManager::ensureTablesExist();
        $lockToken = WLSTokenManager::acquireCronLock('wls_ticket_tasks', 120);
        if (!$lockToken) {
            return 0;
        }
        $tasks = WLSTokenManager::getPendingTicketTasks(50);
        if (empty($tasks) || count($tasks) === 0) {
            return 0;
        }

        $server = Capsule::table('tblservers')->where('type', 'WhiteLabelServices')->where('disabled', 0)->orderBy('active', 'desc')->first();
        if (!$server) {
            if (function_exists('logActivity')) {
                logActivity('WLS: ProcessTicketTasks - No active WLS server found');
            }
            return 0;
        }
        $params = [
            'serverid' => $server->id,
            'serverhostname' => $server->hostname,
            'serverusername' => $server->username,
            'serverpassword' => decrypt($server->password),
        ];
        $token = WLSTokenManager::getToken($params);
        if (!$token) {
            if (function_exists('logActivity')) {
                logActivity('WLS: ProcessTicketTasks - Failed to get API token');
            }
            return 0;
        }

        $apiBaseUrl = rtrim(WhiteLabelServices_getApiBaseUrl($params), '/');
        $deptId = 1;
        try {
            $setting = Capsule::table('mod_wls_settings')->where('setting_key', 'portal_ticket_dept_id')->first();
            if ($setting && is_numeric(trim(isset($setting->setting_value) ? $setting->setting_value : ''))) {
                $deptId = (int) trim($setting->setting_value);
            }
        } catch (Throwable $e) {}

        foreach ($tasks as $task) {
            // Atomic claim prevents duplicate portal ticket creation under concurrent crons; stamp processed_at for accurate 15m stale recovery
            $claimed = Capsule::table('mod_wls_ticket_tasks')
                ->where('id', (int) $task->id)
                ->where('status', 'Pending')
                ->update([
                    'status' => 'Processing',
                    'processed_at' => date('Y-m-d H:i:s'),
                ]);
            if ($claimed === 0) {
                continue;
            }
            $prevErr = (string) ($task->error_message ?? '');
            $retryNum = 0;
            if (preg_match('/^\[retry-(\d+)\]/', $prevErr, $rm)) {
                $retryNum = (int) $rm[1];
            }

            $errMsg = '';
            try {
                $payload = [
                    'dept_id' => $deptId,
                    'subject' => isset($task->subject) ? $task->subject : '',
                    'body' => isset($task->message) ? $task->message : '',
                ];
                $url = $apiBaseUrl . '/api/tickets';
                $response = WhiteLabelServices_APIRequestTicket($url, $token, $payload);
                $httpCode = is_array($response) ? (int) ($response['_http_code'] ?? 200) : 0;
                if ($httpCode === 401 || WhiteLabelServices_IsApiAuthErrorResponse($response)) {
                    WLSTokenManager::clearToken($params['serverid']);
                    $freshTok = WLSTokenManager::getToken($params, true);
                    if ($freshTok) {
                        $token = $freshTok;
                        $response = WhiteLabelServices_APIRequestTicket($url, $token, $payload);
                        $httpCode = is_array($response) ? (int) ($response['_http_code'] ?? 200) : 0;
                    }
                }

                if (is_array($response) && !empty($response['_error'])) {
                    $rawMsg = isset($response['message']) ? $response['message'] : ('HTTP ' . $httpCode);
                    $errMsg = is_array($rawMsg) ? json_encode($rawMsg) : (string) $rawMsg;
                    $errMsg = substr($errMsg, 0, 1000);
                    $isTransient = ($httpCode === 0 || $httpCode === 429 || $httpCode >= 500);
                    if ($isTransient && $retryNum < 3) {
                        WLSTokenManager::setTicketTaskStatus($task->id, 'Pending', null, '[retry-' . ($retryNum + 1) . '] ' . $errMsg);
                    } else {
                        WLSTokenManager::setTicketTaskStatus($task->id, 'Failed', null, $errMsg);
                    }
                    if (function_exists('logActivity')) {
                        logActivity('WLS: ProcessTicketTasks - Task #' . $task->id . ' (WHMCS ticket #' . (isset($task->whmcs_ticket_id) ? $task->whmcs_ticket_id : '') . ') failed: ' . $errMsg);
                    }
                } elseif ($response === null) {
                    $errMsg = 'API request failed (CURL/connection or invalid response)';
                    if ($retryNum < 3) {
                        WLSTokenManager::setTicketTaskStatus($task->id, 'Pending', null, '[retry-' . ($retryNum + 1) . '] ' . $errMsg);
                    } else {
                        WLSTokenManager::setTicketTaskStatus($task->id, 'Failed', null, $errMsg);
                    }
                    if (function_exists('logActivity')) {
                        logActivity('WLS: ProcessTicketTasks - Task #' . $task->id . ' failed: ' . $errMsg);
                    }
                } else {
                    $portalTicketId = null;
                    if (is_array($response)) {
                        if (isset($response['ticket'])) {
                            $portalTicketId = is_array($response['ticket'])
                                ? ($response['ticket']['ticket_number'] ?? $response['ticket']['id'] ?? null)
                                : $response['ticket'];
                        } elseif (isset($response['ticket_number'])) {
                            $portalTicketId = $response['ticket_number'];
                        }
                    }
                    if ($portalTicketId !== null && $portalTicketId !== '') {
                        WLSTokenManager::setTicketTaskStatus($task->id, 'Completed', (string) $portalTicketId, null);
                        $processed++;
                        continue;
                    }
                    $errMsg = 'Portal did not return ticket id (response: ' . (is_array($response) ? json_encode($response) : (string) $response) . ')';
                    $errMsg = is_string($errMsg) ? substr($errMsg, 0, 1000) : substr(json_encode($errMsg), 0, 1000);
                    WLSTokenManager::setTicketTaskStatus($task->id, 'Failed', null, $errMsg);
                    if (function_exists('logActivity')) {
                        logActivity('WLS: ProcessTicketTasks - Task #' . $task->id . ' failed: ' . $errMsg);
                    }
                }
            } catch (Throwable $e) {
                $errMsg = $e->getMessage();
                WLSTokenManager::setTicketTaskStatus($task->id, 'Failed', null, $errMsg);
                if (function_exists('logActivity')) {
                    logActivity('WLS: ProcessTicketTasks - Task #' . $task->id . ' exception: ' . $errMsg);
                }
                WLS_debugLog('ProcessTicketTasks task #' . $task->id . ' exception: ' . $errMsg);
            }
        }
    } catch (Throwable $e) {
        $msg = $e->getMessage();
        WLS_debugLog('ProcessTicketTasks error: ' . $msg);
        if (function_exists('logActivity')) {
            logActivity('WLS: ProcessTicketTasks fatal: ' . $msg);
        }
    } finally {
        if ($lockToken) {
            WLSTokenManager::releaseCronLock('wls_ticket_tasks', $lockToken);
        }
    }
    return $processed;
}

/**
 * Two-Way Ticket Bridge: Poll WLS Portal for NOC/Staff replies on forwarded tickets
 * and append them strictly as private WHMCS Admin Notes (100% white-label isolated).
 */
function WhiteLabelServices_SyncPortalTicketReplies() {
    $syncedNotes = 0;
    $lockToken = null;
    try {
        WLSTokenManager::ensureTablesExist();
        if (!Capsule::schema()->hasTable('mod_wls_ticket_tasks') || !Capsule::schema()->hasTable('mod_wls_settings')) {
            return 0;
        }
        $lockToken = WLSTokenManager::acquireCronLock('wls_ticket_reply_sync', 120);
        if (!$lockToken) {
            return 0;
        }

        // Throttle to once per 5 minutes
        $lastRunRaw = Capsule::table('mod_wls_settings')->where('setting_key', 'wls_ticket_reply_sync_at')->value('setting_value');
        if ($lastRunRaw && strtotime((string) $lastRunRaw) && (time() - strtotime((string) $lastRunRaw)) < 300) {
            return 0;
        }

        $tasks = Capsule::table('mod_wls_ticket_tasks as tt')
            ->join('tbltickets as t', 't.id', '=', 'tt.whmcs_ticket_id')
            ->where('tt.status', 'Completed')
            ->whereNotNull('tt.portal_ticket_id')
            ->where('tt.portal_ticket_id', '!=', '')
            ->where('t.status', '!=', 'Closed')
            ->select('tt.id as task_id', 'tt.whmcs_ticket_id', 'tt.portal_ticket_id', 't.tid as ticket_mask', 't.title as ticket_subject')
            ->orderBy('tt.id', 'desc')
            ->limit(15)
            ->get();

        Capsule::table('mod_wls_settings')->updateOrInsert(
            ['setting_key' => 'wls_ticket_reply_sync_at'],
            ['setting_value' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]
        );

        if (!$tasks || count($tasks) === 0) {
            return 0;
        }

        $server = Capsule::table('tblservers')->where('type', 'WhiteLabelServices')->where('disabled', 0)->orderBy('active', 'desc')->first();
        if (!$server) {
            return 0;
        }
        $params = [
            'serverid' => (int) $server->id,
            'serverhostname' => (string) $server->hostname,
            'serverusername' => (string) $server->username,
            'serverpassword' => decrypt((string) $server->password),
        ];
        $token = WLSTokenManager::getToken($params);
        if (!$token) {
            return 0;
        }
        $apiBase = rtrim(WhiteLabelServices_getApiBaseUrl($params), '/');

        $adminUser = (string) Capsule::table('tbladmins')->where('disabled', 0)->orderBy('id', 'asc')->value('username');
        if ($adminUser === '') {
            $adminUser = 'System';
        }

        foreach ($tasks as $task) {
            $portalTicketId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $task->portal_ticket_id);
            if ($portalTicketId === '') {
                continue;
            }
            $resp = WhiteLabelServices_ApiRequestWithTokenRefresh(
                $apiBase . '/api/tickets/' . rawurlencode($portalTicketId),
                $token,
                $params,
                'GET',
                null
            );
            if (!is_array($resp) || empty($resp['replies']) || !is_array($resp['replies'])) {
                continue;
            }

            $stateKey = 'wls_ticket_synced_replies_' . (int) $task->task_id;
            $rawSynced = Capsule::table('mod_wls_settings')->where('setting_key', $stateKey)->value('setting_value');
            $syncedHashes = $rawSynced ? json_decode((string) $rawSynced, true) : [];
            if (!is_array($syncedHashes)) {
                $syncedHashes = [];
            }

            $dirty = false;
            foreach ($resp['replies'] as $reply) {
                if (!is_array($reply)) {
                    continue;
                }
                $rType = strtolower(trim((string) ($reply['type'] ?? '')));
                if ($rType !== 'admin' && $rType !== 'staff') {
                    continue;
                }
                $rBody = trim((string) ($reply['body'] ?? ''));
                if ($rBody === '') {
                    continue;
                }
                $rDate = (string) ($reply['date'] ?? date('Y-m-d H:i:s'));
                $rHash = !empty($reply['id'])
                    ? ('id:' . (string) $reply['id'])
                    : ('h:' . md5($rDate . '|' . $rBody));

                if (in_array($rHash, $syncedHashes, true)) {
                    continue;
                }

                $noteMessage = sprintf(
                    "[WLS NOC Private Reply — Portal Ticket #%s | %s]\n%s\n\n(Synced automatically as a private admin note; end-user does not see this.)",
                    $portalTicketId,
                    $rDate,
                    $rBody
                );

                $noteAdded = false;
                if (function_exists('localAPI')) {
                    try {
                        $apiRes = localAPI('AddTicketNote', [
                            'ticketid' => (int) $task->whmcs_ticket_id,
                            'message' => $noteMessage,
                        ], $adminUser);
                        if (is_array($apiRes) && ($apiRes['result'] ?? '') === 'success') {
                            $noteAdded = true;
                        }
                    } catch (Throwable $e) {
                        WLS_debugLog('SyncPortalTicketReplies localAPI error: ' . $e->getMessage());
                    }
                }
                if (!$noteAdded) {
                    try {
                        Capsule::table('tblticketnotes')->insert([
                            'ticketid' => (int) $task->whmcs_ticket_id,
                            'admin' => $adminUser,
                            'date' => date('Y-m-d H:i:s'),
                            'message' => $noteMessage,
                        ]);
                        $noteAdded = true;
                    } catch (Throwable $e) {
                        WLS_debugLog('SyncPortalTicketReplies DB insert error: ' . $e->getMessage());
                    }
                }

                if ($noteAdded) {
                    $syncedHashes[] = $rHash;
                    if (count($syncedHashes) > 100) {
                        $syncedHashes = array_slice($syncedHashes, -100);
                    }
                    $dirty = true;
                    $syncedNotes++;
                    if (class_exists('WlsNotifier')) {
                        WlsNotifier::notify(
                            'ticket_reply',
                            'WLS NOC Replied on Ticket #' . ($task->ticket_mask ?: $task->whmcs_ticket_id),
                            'Portal Ticket #' . $portalTicketId . ' received a new staff reply (added as private WHMCS Admin Note): ' . substr($rBody, 0, 260),
                            'info',
                            ['whmcs_ticket_id' => (int) $task->whmcs_ticket_id, 'portal_ticket_id' => $portalTicketId],
                            60
                        );
                    }
                }
            }

            if ($dirty) {
                Capsule::table('mod_wls_settings')->updateOrInsert(
                    ['setting_key' => $stateKey],
                    ['setting_value' => json_encode(array_values($syncedHashes)), 'updated_at' => date('Y-m-d H:i:s')]
                );
            }
        }
    } catch (Throwable $e) {
        WLS_debugLog('SyncPortalTicketReplies error: ' . $e->getMessage());
    } finally {
        if ($lockToken) {
            WLSTokenManager::releaseCronLock('wls_ticket_reply_sync', $lockToken);
        }
    }
    return $syncedNotes;
}

 



function WhiteLabelServices_APIRequestTicket($url, $token, $data) {
    if (is_string($data)) {
        $data = json_decode($data, true);
        $data = is_array($data) ? $data : [];
    }
    $deptId = isset($data['dept_id']) ? (int) $data['dept_id'] : 5;
    $subject = isset($data['subject']) ? (string) $data['subject'] : '';
    $bodyContent = isset($data['body']) ? (string) $data['body'] : (isset($data['message']) ? (string) $data['message'] : '');
    $bodyString = '{"dept_id":' . $deptId . ',"subject":' . json_encode($subject) . ',"body":' . json_encode($bodyContent) . '}';
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $bodyString);
    WlsTelemetry::applyCurlHeaders($ch, [
        'Accept: application/json',
        'Content-Type: application/json',
        'Authorization: Bearer ' . $token
    ], 'portal_api');
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    if (defined('CURLPROTO_HTTPS')) {
        curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS);
    }
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        WLS_debugLog('APIRequestTicket CURL Error: ' . $curlError);
        return ['_error' => true, '_http_code' => 0, 'message' => 'CURL: ' . $curlError];
    }
    if ($httpCode < 200 || $httpCode > 299) {
        $decoded = is_string($response) ? json_decode($response, true) : null;
        $msg = is_array($decoded) && (isset($decoded['message']) || isset($decoded['error'])) ? (isset($decoded['message']) ? $decoded['message'] : $decoded['error']) : substr($response, 0, 500);
        WLS_debugLog('APIRequestTicket HTTP ' . $httpCode . ': ' . $msg);
        return ['_error' => true, '_http_code' => $httpCode, 'message' => $msg ?: ('HTTP ' . $httpCode)];
    }
    $decoded = is_string($response) ? json_decode($response, true) : null;
    return is_array($decoded) ? $decoded : null;
}

 


function WhiteLabelServices_ExecuteCancelTaskById($taskId) {
    try {
        WLSTokenManager::ensureTablesExist();
        $taskId = (int) $taskId;
        $task = Capsule::table('mod_wls_cancel_tasks')->where('id', $taskId)->first();
        if (!$task) {
            return ['ok' => false, 'message' => 'Cancellation task not found'];
        }

        // Atomic idempotency claim: only Pending/Failed tasks can be submitted to WLS
        $claimed = Capsule::table('mod_wls_cancel_tasks')
            ->where('id', $taskId)
            ->whereIn('status', ['Pending', 'Failed'])
            ->update([
                'status' => 'Processing',
                'processed_at' => date('Y-m-d H:i:s'),
            ]);
        if ($claimed === 0) {
            return ['ok' => false, 'message' => 'Cancellation task #' . $taskId . ' was already processed (status: ' . (string) ($task->status ?? 'unknown') . ').'];
        }

        // Prefer the service's assigned WHMCS server; fall back to primary active WLS server
        $server = null;
        $svcRow = Capsule::table('tblhosting')->where('id', (int) $task->service_id)->first();
        if ($svcRow && !empty($svcRow->server)) {
            $server = Capsule::table('tblservers')->where('id', (int) $svcRow->server)->where('type', 'WhiteLabelServices')->first();
        }
        if (!$server) {
            $server = Capsule::table('tblservers')->where('type', 'WhiteLabelServices')->where('disabled', 0)->orderBy('active', 'desc')->first();
        }
        if (!$server) {
            WLSTokenManager::setCancelTaskStatus($taskId, 'Failed', 'No active WLS server configured');
            return ['ok' => false, 'message' => 'No active WLS server configured'];
        }
        $params = [
            'serverid' => (int) $server->id,
            'serverhostname' => (string) $server->hostname,
            'serverusername' => (string) $server->username,
            'serverpassword' => decrypt((string) $server->password),
        ];
        $apiBaseUrl = rtrim(WhiteLabelServices_getApiBaseUrl($params), '/');
        $wlsId = (int) $task->wls_service_id;
        $immediate = !empty($task->immediate);
        $reason = isset($task->reason) ? (string) $task->reason : '';
        $url = $apiBaseUrl . '/api/service/' . $wlsId . '/cancel';
        $payload = ['immediate' => $immediate, 'reason' => $reason];
        $bodyString = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($bodyString === false) {
            $bodyString = json_encode(['immediate' => $immediate, 'reason' => '']);
        }

        $doCancelPost = function ($tok) use ($url, $bodyString) {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $bodyString);
            WlsTelemetry::applyCurlHeaders($ch, [
                'Accept: application/json',
                'Content-Type: application/json',
                'Authorization: Bearer ' . $tok,
            ], 'portal_api');
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
            if (defined('CURLPROTO_HTTPS')) {
                curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS);
            }
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            $resp = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_error($ch);
            curl_close($ch);
            $dec = is_string($resp) ? json_decode($resp, true) : null;
            return ['http' => $code, 'raw' => $resp, 'decoded' => is_array($dec) ? $dec : null, 'curl_error' => $err];
        };

        $token = WLSTokenManager::getToken($params);
        if (!$token) {
            WLSTokenManager::setCancelTaskStatus($taskId, 'Failed', 'Could not authenticate with WLS API');
            return ['ok' => false, 'message' => 'Could not authenticate with WLS API'];
        }

        $res = $doCancelPost($token);
        if ($res['http'] === 401 || WhiteLabelServices_IsApiAuthErrorResponse($res['decoded'])) {
            WLSTokenManager::clearToken((int) $params['serverid']);
            $token = WLSTokenManager::getToken($params, true);
            if ($token) {
                $res = $doCancelPost($token);
            }
        }

        if (!empty($res['curl_error'])) {
            WLSTokenManager::setCancelTaskStatus($taskId, 'Failed', 'CURL: ' . $res['curl_error']);
            if (class_exists('WlsAuditLog')) {
                WlsAuditLog::record((int) $task->service_id, 'cancel_wls', 'error', 'CURL: ' . $res['curl_error']);
            }
            return ['ok' => false, 'message' => 'CURL: ' . $res['curl_error']];
        }

        $hasBodyError = is_array($res['decoded']) && (
            !empty($res['decoded']['error'])
            || (isset($res['decoded']['success']) && $res['decoded']['success'] === false)
        );
        if ($res['http'] >= 200 && $res['http'] <= 299 && !$hasBodyError) {
            WLSTokenManager::setCancelTaskStatus($taskId, 'Completed', null);
            if (class_exists('WlsAuditLog')) {
                WlsAuditLog::record((int) $task->service_id, 'cancel_wls', 'ok', 'Cancellation sent to WLS #' . $wlsId . ($immediate ? ' (Immediate)' : ' (End of Period)'));
            }
            return ['ok' => true, 'message' => 'Cancellation submitted to WLS #' . $wlsId];
        }

        $errMsg = '';
        if ($hasBodyError) {
            $errVal = $res['decoded']['error'] ?? ($res['decoded']['message'] ?? '');
            $errMsg = is_array($errVal) ? implode('; ', array_map('strval', $errVal)) : (string) $errVal;
        }
        if ($errMsg === '') {
            $errMsg = is_string($res['raw']) && $res['raw'] !== '' ? substr($res['raw'], 0, 500) : ('HTTP ' . $res['http']);
        }
        WLSTokenManager::setCancelTaskStatus($taskId, 'Failed', $errMsg);
        if (class_exists('WlsAuditLog')) {
            WlsAuditLog::record((int) $task->service_id, 'cancel_wls', 'error', $errMsg);
        }
        return ['ok' => false, 'message' => $errMsg];
    } catch (Throwable $e) {
        return ['ok' => false, 'message' => $e->getMessage()];
    }
}

function WhiteLabelServices_ProcessCancelTasks() {
    $processed = 0;
    $lockToken = null;
    try {
        if (WhiteLabelServices_GetCancelForwardMode() !== 'auto') {
            return 0;
        }
        WLSTokenManager::ensureTablesExist();
        $lockToken = WLSTokenManager::acquireCronLock('wls_cancel_tasks', 120);
        if (!$lockToken) {
            return 0;
        }
        $tasks = WLSTokenManager::getPendingCancelTasks(50);
        if (empty($tasks) || count($tasks) === 0) {
            return 0;
        }
        foreach ($tasks as $task) {
            $res = WhiteLabelServices_ExecuteCancelTaskById((int) $task->id);
            if (!empty($res['ok'])) {
                $processed++;
            }
        }
    } catch (Throwable $e) {
        WLS_debugLog('ProcessCancelTasks error: ' . $e->getMessage());
    } finally {
        if ($lockToken) {
            WLSTokenManager::releaseCronLock('wls_cancel_tasks', $lockToken);
        }
    }
    return $processed;
}

 
function WhiteLabelServices_ClientArea($params) {
    if (!function_exists('wls_verify_client_csrf')) {
        require_once __DIR__ . '/lib/wls_client_auth.php';
    }

    $requestedAction = isset($_REQUEST['customAction']) && is_string($_REQUEST['customAction']) ? trim($_REQUEST['customAction']) : '';

    if ($requestedAction === 'launchConsole' || $requestedAction === 'showConsole') {
        if (strtolower((string) ($params['status'] ?? '')) !== 'active') {
            http_response_code(403);
            exit('Service is not active');
        }
        try {
            wls_assert_client_owns_wls_service((int) ($params['serviceid'] ?? 0), true);
        } catch (Throwable $e) {
            http_response_code(403);
            exit(htmlspecialchars($e->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
        }
        $consolePolicyPid = (int) ($params['pid'] ?? $params['packageid'] ?? 0);
        if (class_exists('WlsFeaturePolicy') && !WlsFeaturePolicy::isAllowed('can_console', $consolePolicyPid)) {
            http_response_code(403);
            exit('Console access is disabled for this plan.');
        }
        $vpsChk = WLSTokenManager::getVPSDetails((int) ($params['serviceid'] ?? 0));
        if ($vpsChk && strtolower(trim((string) ($vpsChk->vm_status ?? ''))) === 'stopped') {
            $langBundle = class_exists('WlsLang') ? WlsLang::loadClientStrings($params) : ['strings' => []];
            $langArr = is_array($langBundle['strings'] ?? null) ? $langBundle['strings'] : [];
            $msg = (string) ($langArr['console_requires_running'] ?? 'Please power on the server before opening the console.');
            http_response_code(409);
            header('Content-Type: text/html; charset=utf-8');
            echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Console</title></head><body style="margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#0f172a;color:#e2e8f0;font-family:system-ui,-apple-system,sans-serif;padding:24px;"><div style="max-width:440px;text-align:center;background:#1e293b;border:1px solid #334155;border-radius:14px;padding:28px;"><h2 style="margin:0 0 10px;font-size:1.15rem;">' . htmlspecialchars((string) ($langArr['status_stopped'] ?? 'Stopped'), ENT_QUOTES, 'UTF-8') . '</h2><p style="margin:0;color:#94a3b8;font-size:0.92rem;line-height:1.5;">' . htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') . '</p></div></body></html>';
            exit;
        }
        WhiteLabelServices_renderConsolePage($params);
    }

    if (isset($_REQUEST['ajax']) && $_REQUEST['ajax'] == 1) {
        while (ob_get_level()) {
            ob_end_clean();
        }

        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, private');
        header('Pragma: no-cache');
        header('X-Content-Type-Options: nosniff');

        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'error' => 'Method not allowed']);
            die();
        }

        if (!wls_verify_client_csrf()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Invalid or expired security token. Please refresh the page.']);
            die();
        }

        $requestedAction = isset($_POST['customAction']) && is_string($_POST['customAction'])
            ? trim($_POST['customAction'])
            : $requestedAction;

        $requireActiveForAction = ($requestedAction !== 'getVMData');
        try {
            wls_assert_client_owns_wls_service((int) ($params['serviceid'] ?? 0), $requireActiveForAction);
        } catch (Throwable $e) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            die();
        }

        $policyPid = (int) ($params['pid'] ?? $params['packageid'] ?? 0);
        $actionPolicyMap = [
            'reset' => 'can_reset',
            'rebuild' => 'can_rebuild',
            'getTemplates' => 'can_rebuild',
            'updateRDNS' => 'can_rdns',
            'addInterface' => 'can_interfaces',
            'deleteInterface' => 'can_interfaces',
            'addNetworkInterface' => 'can_interfaces',
            'deleteNetworkInterface' => 'can_interfaces',
            'updateLabel' => 'can_hostname',
            'getConsole' => 'can_console',
            'getVMMetrics' => 'can_metrics',
            'listSnapshots' => 'can_snapshots',
            'createSnapshot' => 'can_snapshots',
            'rollbackSnapshot' => 'can_snapshots',
            'deleteSnapshot' => 'can_snapshots',
            'getSnapshotTask' => 'can_snapshots',
            'listBackups' => 'can_backups',
            'createBackup' => 'can_backups',
            'restoreBackup' => 'can_backups',
            'deleteBackup' => 'can_backups',
            'getBackupTask' => 'can_backups',
            'getFirewall' => 'can_firewall',
            'enableFirewall' => 'can_firewall',
            'addFirewallRule' => 'can_firewall',
            'deleteFirewallRule' => 'can_firewall',
            'reapplyFirewall' => 'can_firewall',
            'disableFirewall' => 'can_firewall',
        ];
        if (isset($actionPolicyMap[$requestedAction]) && class_exists('WlsFeaturePolicy') && !WlsFeaturePolicy::isAllowed($actionPolicyMap[$requestedAction], $policyPid)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'This action is disabled by your hosting plan policy.']);
            die();
        }

        $response = ['success' => false, 'error' => 'Invalid action'];

        switch ($requestedAction) {
            case 'getVMData':
                $svcId = (int) $params['serviceid'];
                $hostingRow = Capsule::table('tblhosting')->where('id', $svcId)->first();
                $vpsDetails = WLSTokenManager::getVPSDetails($svcId);
                $hStatus = $hostingRow ? (string) ($hostingRow->domainstatus ?? '') : '';
                if ($vpsDetails) {
                    $vmSt = strtolower((string) ($vpsDetails->vm_status ?? 'unknown'));
                    $isReady = (strtolower($hStatus) === 'active')
                        && !empty($vpsDetails->vm_built)
                        && $vmSt !== '' && $vmSt !== 'unknown'
                        && !in_array($vmSt, ['creating', 'pending', 'provisioning'], true);
                    $stage = 'allocating';
                    if ($isReady) {
                        $stage = 'ready';
                    } elseif (!empty($vpsDetails->wls_vm_id)) {
                        $stage = 'installing';
                    }
                    $response = [
                        'success' => true,
                        'data' => [
                            'service_status' => $hStatus,
                            'ready' => $isReady,
                            'stage' => $stage,
                            'vm_status' => $vmSt,
                            'vm_built' => !empty($vpsDetails->vm_built),
                            'vm_powered' => !empty($vpsDetails->vm_powered),
                            'ipv4' => $vpsDetails->ipv4 ?? '',
                            'ipv6' => $vpsDetails->ipv6 ?? '',
                            'cores' => $vpsDetails->cores ?? 0,
                            'memory' => $vpsDetails->memory ?? 0,
                            'disk' => $vpsDetails->disk ?? 0,
                            'template' => $vpsDetails->template ?? '',
                            'last_sync' => $vpsDetails->last_sync ?? '',
                        ],
                    ];
                } else {
                    $response = [
                        'success' => true,
                        'data' => [
                            'service_status' => $hStatus,
                            'ready' => false,
                            'stage' => 'queued',
                            'vm_status' => 'pending',
                            'vm_built' => false,
                        ],
                    ];
                }
                break;

            case 'start':
            case 'stop':
            case 'shutdown':
            case 'reboot':
            case 'reset':
                $result = WhiteLabelServices_handleVMAction($params, $requestedAction);
                if (isset($result['error'])) {
                    WlsAuditLog::record((int) ($params['serviceid'] ?? 0), 'vm_' . $requestedAction, 'error', (string) $result['error']);
                    $response = ['success' => false, 'error' => $result['error']];
                } else {
                    WlsAuditLog::record((int) ($params['serviceid'] ?? 0), 'vm_' . $requestedAction, 'ok', 'Power action triggered');
                    $response = ['success' => true, 'message' => $result['message'] ?? 'Action completed'];
                }
                break;

            case 'rebuild':
                $template = isset($_POST['template']) && is_string($_POST['template']) ? trim($_POST['template']) : '';
                if ($template === '') {
                    $response = ['success' => false, 'error' => 'Template is required'];
                    break;
                }
                $result = WhiteLabelServices_rebuildVM($params, $template);
                if (isset($result['error'])) {
                    WlsAuditLog::record((int) ($params['serviceid'] ?? 0), 'vm_rebuild', 'error', (string) $result['error']);
                    $response = ['success' => false, 'error' => $result['error']];
                } else {
                    WlsAuditLog::record((int) ($params['serviceid'] ?? 0), 'vm_rebuild', 'ok', 'Template: ' . $template);
                    $response = [
                        'success' => true,
                        'message' => 'Rebuild started',
                        'vm_status' => $result['vm_status'] ?? 'rebuilding',
                    ];
                }
                break;

            case 'getTemplates':
                $result = WhiteLabelServices_getTemplates($params);
                if (isset($result['error'])) {
                    $response = ['success' => false, 'error' => $result['error']];
                } else {
                    $response = [
                        'success' => true,
                        'templates' => $result['templates'] ?? [],
                        'linux' => $result['linux'] ?? [],
                        'windows' => $result['windows'] ?? [],
                    ];
                }
                break;

            case 'updateRDNS':
                $rdns = isset($_POST['rdns']) && is_string($_POST['rdns']) ? trim($_POST['rdns']) : '';
                $ip = isset($_POST['ip']) && is_string($_POST['ip']) ? trim($_POST['ip']) : '';
                $result = WhiteLabelServices_updateRDNS($params, $rdns, $ip);
                if (isset($result['error'])) {
                    WlsAuditLog::record((int) ($params['serviceid'] ?? 0), 'update_rdns', 'error', (string) $result['error']);
                    $response = ['success' => false, 'error' => $result['error']];
                } else {
                    WlsAuditLog::record((int) ($params['serviceid'] ?? 0), 'update_rdns', 'ok', ($ip ?: 'primary') . ' -> ' . $rdns);
                    $response = ['success' => true, 'message' => 'rDNS updated for ' . ($ip ?: 'primary IP')];
                }
                break;

            case 'updateLabel':
                $label = isset($_POST['label']) && is_string($_POST['label']) ? trim($_POST['label']) : '';
                $result = WhiteLabelServices_updateLabel($params, $label);
                if (isset($result['error'])) {
                    WlsAuditLog::record((int) ($params['serviceid'] ?? 0), 'update_hostname', 'error', (string) $result['error']);
                    $response = ['success' => false, 'error' => $result['error']];
                } else {
                    WlsAuditLog::record((int) ($params['serviceid'] ?? 0), 'update_hostname', 'ok', 'Hostname -> ' . ($result['label'] ?? $label));
                    $response = [
                        'success' => true,
                        'message' => 'Hostname updated',
                        'label' => $result['label'] ?? $label,
                        'vm_status' => $result['vm_status'] ?? null,
                    ];
                }
                break;

            case 'getConsole':
                $result = WhiteLabelServices_getVmConsoleUrl($params);
                if (isset($result['error'])) {
                    $response = ['success' => false, 'error' => $result['error']];
                } else {
                    $response = ['success' => true, 'mode' => $result['mode'] ?? 'url', 'url' => $result['url']];
                }
                break;

            case 'addNetworkInterface':
                $result = WhiteLabelServices_addNetworkInterface($params);
                if (isset($result['error'])) {
                    $response = ['success' => false, 'error' => $result['error']];
                } else {
                    $response = ['success' => true, 'message' => 'Network interface added'];
                }
                break;

            case 'deleteNetworkInterface':
                $rawInterface = '';
                if (isset($_POST['interfaceName']) && is_string($_POST['interfaceName'])) {
                    $rawInterface = trim($_POST['interfaceName']);
                } elseif (isset($_POST['interface']) && is_string($_POST['interface'])) {
                    $rawInterface = trim($_POST['interface']);
                }
                if ($rawInterface === '') {
                    $response = ['success' => false, 'error' => 'Interface name is required'];
                    break;
                }
                if (strtolower($rawInterface) === 'net0') {
                    $response = ['success' => false, 'error' => 'Cannot delete primary interface (net0)'];
                    break;
                }
                $interfaceName = wls_validate_interface_name($rawInterface);
                if ($interfaceName === '') {
                    http_response_code(400);
                    $response = ['success' => false, 'error' => 'Invalid network interface name'];
                    break;
                }
                $result = WhiteLabelServices_deleteNetworkInterface($params, $interfaceName);
                if (isset($result['error'])) {
                    $response = ['success' => false, 'error' => $result['error']];
                } else {
                    $response = ['success' => true, 'message' => 'Network interface deleted'];
                }
                break;

            case 'syncVMData':
                $result = WhiteLabelServices_SyncVMFromAPI($params);
                if (isset($result['error'])) {
                    $response = ['success' => false, 'error' => $result['error']];
                } else {
                    $response = ['success' => true, 'message' => 'VM data synchronized'];
                }
                break;

            case 'getVMStatus':
                $syncResult = WhiteLabelServices_SyncVMFromAPI($params);

                $vpsDetails = WLSTokenManager::getVPSDetails((int) $params['serviceid']);
                $vmStatus = strtolower(trim((string) ($vpsDetails->vm_status ?? 'unknown')));

                $lockedStates = ['rebuild', 'rebuilding', 'creating', 'resetting', 'reset', 'rebooting', 'shutdown', 'stopping', 'starting', 'backup', 'snapshot', 'restore', 'updating'];
                $isLocked = in_array($vmStatus, $lockedStates, true);

                $response = [
                    'success' => true,
                    'sync_ok' => empty($syncResult['error']),
                    'vm_status' => $vmStatus,
                    'locked' => $isLocked,
                    'ip_address' => $vpsDetails->ipv4 ?? '',
                    'template' => $vpsDetails->template ?? '',
                ];
                break;

            case 'getVMMetrics':
                $pidForPolicy = (int) ($params['pid'] ?? $params['packageid'] ?? 0);
                if (class_exists('WlsFeaturePolicy') && !WlsFeaturePolicy::isAllowed('can_metrics', $pidForPolicy)) {
                    $response = ['success' => false, 'error' => 'Performance graphs are disabled for this package.'];
                    break;
                }
                if (strtolower((string) ($params['status'] ?? '')) !== 'active') {
                    $response = ['success' => false, 'error' => 'Performance metrics are available for active services only.'];
                    break;
                }
                $tf = WlsVmMetrics::sanitizeTimeframe($_POST['timeframe'] ?? $_GET['timeframe'] ?? 'hour');
                $cf = WlsVmMetrics::sanitizeCf($_POST['cf'] ?? $_GET['cf'] ?? 'AVERAGE');
                $metricsData = WlsVmMetrics::fetchMetrics($params, $tf, $cf, false);
                if (!empty($metricsData['ok'])) {
                    $response = ['success' => true, 'data' => $metricsData];
                } else {
                    $response = ['success' => false, 'error' => 'Telemetry temporarily unavailable'];
                }
                break;

            case 'listSnapshots':
                $pidForPolicy = (int) ($params['pid'] ?? $params['packageid'] ?? 0);
                if (class_exists('WlsFeaturePolicy') && !WlsFeaturePolicy::isAllowed('can_snapshots', $pidForPolicy)) {
                    $response = ['success' => false, 'error' => 'Snapshots are disabled for this package.'];
                    break;
                }
                if (strtolower((string) ($params['status'] ?? '')) !== 'active') {
                    $response = ['success' => false, 'error' => 'Snapshots are available for active services only.'];
                    break;
                }
                $forceRef = !empty($_POST['force']) && $_POST['force'] !== '0';
                $snapData = WlsVmSnapshots::listSnapshots($params, false, $forceRef);
                if (!empty($snapData['ok'])) {
                    $response = ['success' => true, 'data' => $snapData];
                } else {
                    $response = ['success' => false, 'error' => (string) ($snapData['error'] ?? 'Unable to load snapshots')];
                }
                break;

            case 'createSnapshot':
                $pidForPolicy = (int) ($params['pid'] ?? $params['packageid'] ?? 0);
                if (class_exists('WlsFeaturePolicy') && !WlsFeaturePolicy::isAllowed('can_snapshots', $pidForPolicy)) {
                    $response = ['success' => false, 'error' => 'Snapshots are disabled for this package.'];
                    break;
                }
                if (strtolower((string) ($params['status'] ?? '')) !== 'active') {
                    $response = ['success' => false, 'error' => 'Service is not active.'];
                    break;
                }
                $sName = (string) ($_POST['snapname'] ?? '');
                $sDesc = (string) ($_POST['description'] ?? '');
                $sRam = !empty($_POST['vmstate']) && $_POST['vmstate'] !== '0' && $_POST['vmstate'] !== 'false';
                $cRes = WlsVmSnapshots::createSnapshot($params, $sName, $sDesc, $sRam, false);
                if (!empty($cRes['ok'])) {
                    $response = ['success' => true, 'data' => $cRes];
                } else {
                    $response = ['success' => false, 'code' => $cRes['code'] ?? '', 'error' => (string) ($cRes['error'] ?? 'Snapshot creation failed')];
                }
                break;

            case 'rollbackSnapshot':
                $pidForPolicy = (int) ($params['pid'] ?? $params['packageid'] ?? 0);
                if (class_exists('WlsFeaturePolicy') && !WlsFeaturePolicy::isAllowed('can_snapshots', $pidForPolicy)) {
                    $response = ['success' => false, 'error' => 'Snapshots are disabled for this package.'];
                    break;
                }
                if (strtolower((string) ($params['status'] ?? '')) !== 'active') {
                    $response = ['success' => false, 'error' => 'Service is not active.'];
                    break;
                }
                $sName = (string) ($_POST['snapname'] ?? '');
                $rRes = WlsVmSnapshots::rollbackSnapshot($params, $sName, false);
                if (!empty($rRes['ok'])) {
                    $response = ['success' => true, 'data' => $rRes];
                } else {
                    $response = ['success' => false, 'code' => $rRes['code'] ?? '', 'error' => (string) ($rRes['error'] ?? 'Snapshot restore failed')];
                }
                break;

            case 'deleteSnapshot':
                $pidForPolicy = (int) ($params['pid'] ?? $params['packageid'] ?? 0);
                if (class_exists('WlsFeaturePolicy') && !WlsFeaturePolicy::isAllowed('can_snapshots', $pidForPolicy)) {
                    $response = ['success' => false, 'error' => 'Snapshots are disabled for this package.'];
                    break;
                }
                if (strtolower((string) ($params['status'] ?? '')) !== 'active') {
                    $response = ['success' => false, 'error' => 'Service is not active.'];
                    break;
                }
                $sName = (string) ($_POST['snapname'] ?? '');
                $dRes = WlsVmSnapshots::deleteSnapshot($params, $sName, false);
                if (!empty($dRes['ok'])) {
                    $response = ['success' => true, 'data' => $dRes];
                } else {
                    $response = ['success' => false, 'code' => $dRes['code'] ?? '', 'error' => (string) ($dRes['error'] ?? 'Snapshot deletion failed')];
                }
                break;

            case 'getSnapshotTask':
                $tId = (string) ($_POST['task_id'] ?? '');
                $tRes = WlsVmSnapshots::getTaskStatus((int) ($params['serviceid'] ?? 0), $tId);
                if (!empty($tRes['ok'])) {
                    $response = ['success' => true, 'data' => $tRes];
                } else {
                    $response = ['success' => false, 'error' => (string) ($tRes['error'] ?? 'Task lookup failed')];
                }
                break;

            case 'listBackups':
                if (strtolower((string) ($params['status'] ?? '')) !== 'active') {
                    $response = ['success' => false, 'error' => 'Backups are available for active services only.'];
                    break;
                }
                $forceBkp = !empty($_POST['force']) && $_POST['force'] !== '0';
                $bkpData = WlsVmBackups::listBackups($params, false, $forceBkp);
                if (!empty($bkpData['ok'])) {
                    $response = ['success' => true, 'data' => $bkpData];
                } else {
                    $response = ['success' => false, 'error' => (string) ($bkpData['error'] ?? 'Unable to load backups')];
                }
                break;

            case 'createBackup':
                if (strtolower((string) ($params['status'] ?? '')) !== 'active') {
                    $response = ['success' => false, 'error' => 'Service is not active.'];
                    break;
                }
                $bMode = (string) ($_POST['mode'] ?? 'snapshot');
                $bNote = (string) ($_POST['note'] ?? '');
                $bcRes = WlsVmBackups::createBackup($params, $bMode, $bNote, false);
                if (!empty($bcRes['ok'])) {
                    $response = ['success' => true, 'data' => $bcRes];
                } else {
                    $response = ['success' => false, 'code' => $bcRes['code'] ?? '', 'error' => (string) ($bcRes['error'] ?? 'Backup creation failed')];
                }
                break;

            case 'restoreBackup':
                if (strtolower((string) ($params['status'] ?? '')) !== 'active') {
                    $response = ['success' => false, 'error' => 'Service is not active.'];
                    break;
                }
                $bId = (string) ($_POST['backup_id'] ?? '');
                $brRes = WlsVmBackups::restoreBackup($params, $bId, false);
                if (!empty($brRes['ok'])) {
                    $response = ['success' => true, 'data' => $brRes];
                } else {
                    $response = ['success' => false, 'code' => $brRes['code'] ?? '', 'error' => (string) ($brRes['error'] ?? 'Backup restore failed')];
                }
                break;

            case 'deleteBackup':
                if (strtolower((string) ($params['status'] ?? '')) !== 'active') {
                    $response = ['success' => false, 'error' => 'Service is not active.'];
                    break;
                }
                $bId = (string) ($_POST['backup_id'] ?? '');
                $bdRes = WlsVmBackups::deleteBackup($params, $bId, false);
                if (!empty($bdRes['ok'])) {
                    $response = ['success' => true, 'data' => $bdRes];
                } else {
                    $response = ['success' => false, 'code' => $bdRes['code'] ?? '', 'error' => (string) ($bdRes['error'] ?? 'Backup deletion failed')];
                }
                break;

            case 'getBackupTask':
                $btId = (string) ($_POST['task_id'] ?? '');
                $btRes = WlsVmBackups::getTaskStatus((int) ($params['serviceid'] ?? 0), $btId);
                if (!empty($btRes['ok'])) {
                    $response = ['success' => true, 'data' => $btRes];
                } else {
                    $response = ['success' => false, 'error' => (string) ($btRes['error'] ?? 'Task lookup failed')];
                }
                break;

            case 'getFirewall':
                if (strtolower((string) ($params['status'] ?? '')) !== 'active') {
                    $response = ['success' => false, 'error' => 'Cloud Firewall is available for active services only.'];
                    break;
                }
                $fwRes = WlsCloudFirewall::getClientServiceFirewall($params);
                if (!empty($fwRes['ok'])) {
                    $response = ['success' => true, 'data' => $fwRes['data']];
                } else {
                    $response = ['success' => false, 'error' => (string) ($fwRes['error'] ?? 'Unable to load Cloud Firewall')];
                }
                break;

            case 'enableFirewall':
                if (strtolower((string) ($params['status'] ?? '')) !== 'active') {
                    $response = ['success' => false, 'error' => 'Service is not active.'];
                    break;
                }
                $fwTpl = trim((string) ($_POST['template'] ?? 'basic'));
                $enRes = WlsCloudFirewall::clientEnableFirewall($params, $fwTpl);
                if (!empty($enRes['ok'])) {
                    $response = ['success' => true, 'data' => $enRes, 'message' => (string) ($enRes['message'] ?? 'Cloud Firewall enabled.')];
                } else {
                    $response = ['success' => false, 'code' => $enRes['error_code'] ?? '', 'error' => (string) ($enRes['error'] ?? 'Failed to enable Cloud Firewall')];
                }
                break;

            case 'addFirewallRule':
                if (strtolower((string) ($params['status'] ?? '')) !== 'active') {
                    $response = ['success' => false, 'error' => 'Service is not active.'];
                    break;
                }
                $arRes = WlsCloudFirewall::clientAddRule($params, [
                    'family' => $_POST['family'] ?? 4,
                    'preset' => $_POST['preset'] ?? '',
                    'port' => $_POST['port'] ?? '',
                    'source_type' => $_POST['source_type'] ?? 'any',
                    'source' => $_POST['source'] ?? '',
                    'note' => $_POST['note'] ?? '',
                ]);
                if (!empty($arRes['ok'])) {
                    $response = ['success' => true, 'data' => $arRes, 'message' => (string) ($arRes['message'] ?? 'Rule added.')];
                } else {
                    $response = ['success' => false, 'code' => $arRes['error_code'] ?? '', 'error' => (string) ($arRes['error'] ?? 'Failed to add rule')];
                }
                break;

            case 'deleteFirewallRule':
                if (strtolower((string) ($params['status'] ?? '')) !== 'active') {
                    $response = ['success' => false, 'error' => 'Service is not active.'];
                    break;
                }
                $drRes = WlsCloudFirewall::clientDeleteRule($params, (int) ($_POST['rule_id'] ?? 0));
                if (!empty($drRes['ok'])) {
                    $response = ['success' => true, 'data' => $drRes, 'message' => (string) ($drRes['message'] ?? 'Rule deleted.')];
                } else {
                    $response = ['success' => false, 'code' => $drRes['error_code'] ?? '', 'error' => (string) ($drRes['error'] ?? 'Failed to delete rule')];
                }
                break;

            case 'reapplyFirewall':
                if (strtolower((string) ($params['status'] ?? '')) !== 'active') {
                    $response = ['success' => false, 'error' => 'Service is not active.'];
                    break;
                }
                $raRes = WlsCloudFirewall::clientReapplyFirewall($params);
                if (!empty($raRes['ok'])) {
                    $response = ['success' => true, 'data' => $raRes, 'message' => (string) ($raRes['message'] ?? 'Firewall reapplied.')];
                } else {
                    $response = ['success' => false, 'code' => $raRes['error_code'] ?? '', 'error' => (string) ($raRes['error'] ?? 'Failed to reapply firewall')];
                }
                break;

            case 'disableFirewall':
                if (strtolower((string) ($params['status'] ?? '')) !== 'active') {
                    $response = ['success' => false, 'error' => 'Service is not active.'];
                    break;
                }
                $disRes = WlsCloudFirewall::clientDisableFirewall($params);
                if (!empty($disRes['ok'])) {
                    $response = ['success' => true, 'data' => $disRes, 'message' => (string) ($disRes['message'] ?? 'Firewall disabled.')];
                } else {
                    $response = ['success' => false, 'code' => $disRes['error_code'] ?? '', 'error' => (string) ($disRes['error'] ?? 'Failed to disable firewall')];
                }
                break;
        }

        echo json_encode($response);
        die();
    }

    try {
        $serviceIdInt = (int) ($params['serviceid'] ?? 0);
        $serviceStatus = $params['status'] ?? 'Active';
        $vpsDetails = WLSTokenManager::getVPSDetails($serviceIdInt);

        // If DB still holds a transient operation status (e.g. rebuilding/starting/stopping),
        // refresh once from the live API so completed operations clear immediately on page load.
        if ($vpsDetails && strtolower((string) $serviceStatus) === 'active') {
            $cachedVmStatus = strtolower(trim((string) ($vpsDetails->vm_status ?? '')));
            $transientStates = ['rebuild', 'rebuilding', 'creating', 'resetting', 'reset', 'rebooting', 'shutdown', 'stopping', 'starting', 'backup', 'snapshot', 'restore', 'updating'];
            if (in_array($cachedVmStatus, $transientStates, true)) {
                try {
                    WhiteLabelServices_SyncVMFromAPI($params);
                    $freshVps = WLSTokenManager::getVPSDetails($serviceIdInt);
                    if ($freshVps) {
                        $vpsDetails = $freshVps;
                    }
                } catch (Throwable $e) {
                }
            }
        }

        // Fetch product name and detect location for white-label customer display
        $productName = '';
        $unpaidInvoiceId = 0;
        try {
            $hostingInfo = Capsule::table('tblhosting as h')
                ->leftJoin('tblproducts as p', 'p.id', '=', 'h.packageid')
                ->where('h.id', $serviceIdInt)
                ->select('p.name as product_name', 'p.description as product_desc', 'h.regdate')
                ->first();
            if ($hostingInfo) {
                $productName = (string) ($hostingInfo->product_name ?? '');
            }
            if (strtolower((string) $serviceStatus) === 'pending' && (!$vpsDetails || empty($vpsDetails->wls_service_id))) {
                $unpaidInv = Capsule::table('tblinvoiceitems as ii')
                    ->join('tblinvoices as i', 'i.id', '=', 'ii.invoiceid')
                    ->where('ii.relid', $serviceIdInt)
                    ->where('ii.type', 'Hosting')
                    ->where('i.status', 'Unpaid')
                    ->orderBy('i.id', 'desc')
                    ->value('i.id');
                if ($unpaidInv) {
                    $unpaidInvoiceId = (int) $unpaidInv;
                }
            }
        } catch (Throwable $e) {
        }

        $locCode = 'tr';
        if ($vpsDetails && !empty($vpsDetails->pve_cluster_id)) {
            $cidLower = strtolower((string) $vpsDetails->pve_cluster_id);
            if (strpos($cidLower, 'de') === 0) $locCode = 'de';
            elseif (strpos($cidLower, 'us') === 0) $locCode = 'us';
            else $locCode = 'tr';
        } else {
            $locCode = WlsCatalogHelper::detectLocationCode($productName, '');
        }
        $locMeta = WlsCatalogHelper::getLocationMeta($locCode);

        $provisioningStage = 'queued';
        $provisioningElapsedMin = 0;
        if ($unpaidInvoiceId > 0) {
            $provisioningStage = 'unpaid';
        } elseif ($vpsDetails && !empty($vpsDetails->wls_service_id)) {
            $provisioningStage = !empty($vpsDetails->wls_vm_id) ? 'installing' : 'allocating';
            if (!empty($vpsDetails->created_at)) {
                $ts = strtotime((string) $vpsDetails->created_at);
                if ($ts) {
                    $provisioningElapsedMin = max(0, (int) floor((time() - $ts) / 60));
                }
            }
        }

        $langBundle = WlsLang::loadClientStrings($params);
        $wlsLangStrings = $langBundle['strings'];
        $wlsActiveLang = $langBundle['language'];
        $wlsLangJson = json_encode($wlsLangStrings, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        $templateVars = [
            'serviceid' => $serviceIdInt,
            'domain' => $params['domain'] ?? '',
            'username' => $params['username'] ?? '',
            'password' => $params['password'] ?? '',
            'dedicatedip' => $params['dedicatedip'] ?? '',
            'serviceStatus' => $serviceStatus,
            'productName' => $productName,
            'unpaidInvoiceId' => $unpaidInvoiceId,
            'provisioningStage' => $provisioningStage,
            'provisioningElapsedMin' => $provisioningElapsedMin,
            'locationMeta' => $locMeta,
            'wlsClientBanners' => class_exists('WlsClientBanners') ? WlsClientBanners::getActiveForLocation($locMeta['code'] ?? 'tr') : [],
            'wlsLang' => $wlsLangStrings,
            'wlsActiveLang' => $wlsActiveLang,
            'wlsLangJson' => $wlsLangJson !== false ? $wlsLangJson : '{}',
        ];
        
        if ($vpsDetails) {
             
            $rdnsResult = WhiteLabelServices_getRDNS($params);
            $rdnsValue = ($rdnsResult['success'] ?? false) ? ($rdnsResult['rdns'] ?? '') : '';
            $rawAllRdns = ($rdnsResult['success'] ?? false) ? ($rdnsResult['all_rdns'] ?? []) : [];
            $allRdns = [];
            if (is_array($rawAllRdns)) {
                foreach ($rawAllRdns as $rk => $rv) {
                    if (is_array($rv)) {
                        $allRdns[$rk] = [
                            'ip' => (string) ($rv['ip'] ?? $rk),
                            'rdns' => (string) ($rv['rdns'] ?? $rv['ptrcontent'] ?? ''),
                            'ptrname' => (string) ($rv['ptrname'] ?? ''),
                        ];
                    } else {
                        $allRdns[$rk] = [
                            'ip' => (string) $rk,
                            'rdns' => (string) $rv,
                            'ptrname' => '',
                        ];
                    }
                }
            }
            
             
            $networkIps = [];
            $vmInterfaces = json_decode($vpsDetails->vm_interfaces ?? '{}', true);
            if (!empty($vmInterfaces)) {
                foreach ($vmInterfaces as $iface) {
                    if (isset($iface['ip']) && is_array($iface['ip'])) {
                        foreach ($iface['ip'] as $ipInfo) {
                            $networkIps[] = [
                                'ip' => $ipInfo['ipaddress'] ?? $ipInfo['ip'] ?? '',
                                'type' => $ipInfo['type'] ?? 'ipv4',
                                'mask' => $ipInfo['mask'] ?? '',
                                'gateway' => $ipInfo['gateway'] ?? '',
                                'network' => $ipInfo['network'] ?? '',
                                'main' => $ipInfo['main'] ?? 0,
                            ];
                        }
                    }
                }
            }
            
            $vmResourcesDecoded = !empty($vpsDetails->vm_resources) ? json_decode((string) $vpsDetails->vm_resources, true) : [];
            $vmBandwidthDecoded = !empty($vpsDetails->vm_bandwidth) ? json_decode((string) $vpsDetails->vm_bandwidth, true) : [];
            $vmStorageDecoded = !empty($vpsDetails->vm_storage) ? json_decode((string) $vpsDetails->vm_storage, true) : [];
            if (!is_array($vmResourcesDecoded)) {
                $vmResourcesDecoded = [];
            }
            if (!is_array($vmBandwidthDecoded)) {
                $vmBandwidthDecoded = [];
            }
            if (!is_array($vmStorageDecoded)) {
                $vmStorageDecoded = [];
            }

            $uptimeFormatted = '';
            $uptimeSec = (int) ($vmResourcesDecoded['uptime'] ?? 0);
            if ($uptimeSec > 0) {
                $days = (int) floor($uptimeSec / 86400);
                $hours = (int) floor(($uptimeSec % 86400) / 3600);
                $mins = (int) floor(($uptimeSec % 3600) / 60);
                $parts = [];
                if ($days > 0) $parts[] = $days . 'd';
                if ($hours > 0 || $days > 0) $parts[] = $hours . 'h';
                $parts[] = $mins . 'm';
                $uptimeFormatted = implode(' ', $parts);
            }

            $templateName = (string) ($vpsDetails->template ?? '');
            $tplLower = strtolower($templateName);
            $isWindows = (strpos($tplLower, 'windows') !== false);
            $osIcon = 'fab fa-linux';
            if ($isWindows) {
                $osIcon = 'fab fa-windows';
            } elseif (strpos($tplLower, 'ubuntu') !== false) {
                $osIcon = 'fab fa-ubuntu';
            } elseif (strpos($tplLower, 'centos') !== false) {
                $osIcon = 'fab fa-centos';
            } elseif (strpos($tplLower, 'alma') !== false) {
                $osIcon = 'fab fa-redhat';
            } elseif (strpos($tplLower, 'rocky') !== false || strpos($tplLower, 'fedora') !== false) {
                $osIcon = 'fab fa-fedora';
            }

            $memoryMb = (float) ($vpsDetails->memory ?? 0);
            $memoryGb = $memoryMb > 0 ? round($memoryMb / 1024, 2) : 0;

            $bwInBytes = (int) ($vmBandwidthDecoded['data_received'] ?? 0);
            $bwOutBytes = (int) ($vmBandwidthDecoded['data_sent'] ?? 0);
            $bwTotalBytes = $bwInBytes + $bwOutBytes;

            $vmStatusStr = strtolower(trim((string) ($vpsDetails->vm_status ?? 'unknown')));
            if ($vmStatusStr === '') {
                $vmStatusStr = 'unknown';
            }
            $statusLower = $vmStatusStr;
            $lockedStatesList = ['rebuild', 'rebuilding', 'creating', 'resetting', 'reset', 'rebooting', 'shutdown', 'stopping', 'starting', 'backup', 'snapshot', 'restore', 'updating'];
            $isVmLocked = in_array($statusLower, $lockedStatesList, true);

            $templateVars['vmInfo'] = [
                'vm_id' => $vpsDetails->wls_vm_id ?? '',
                'vm_status' => $vmStatusStr,
                'vm_built' => (bool) ($vpsDetails->vm_built ?? false),
                'vm_power' => (bool) ($vpsDetails->vm_powered ?? false),
                'ip_address' => $vpsDetails->ipv4 ?? ($params['dedicatedip'] ?? ''),
                'username' => $vpsDetails->username ?? 'root',
                'password' => $vpsDetails->password ?? '',
                'memory' => $vpsDetails->memory ?? 0,
                'memory_gb' => $memoryGb,
                'disk' => $vpsDetails->disk ?? 0,
                'cores' => $vpsDetails->cores ?? 0,
                'template' => $templateName,
                'is_windows' => $isWindows,
                'os_icon' => $osIcon,
                'uptime' => $uptimeFormatted,
                'uptime_seconds' => $uptimeSec,
                'rdns' => $rdnsValue,
                'all_rdns' => $allRdns,
                'all_rdns_count' => is_array($allRdns) ? count($allRdns) : 0,
                'ipv6' => $vpsDetails->ipv6 ?? '',
                'all_ips' => json_decode((string) ($vpsDetails->all_ips ?? '{}'), true) ?: [],
                'network_ips' => $networkIps,
                'interfaces' => is_array($vmInterfaces) ? $vmInterfaces : [],
                'interfaces_count' => is_array($vmInterfaces) ? count($vmInterfaces) : 0,
                'storage' => $vmStorageDecoded,
                'storage_count' => count($vmStorageDecoded),
                'bandwidth_in' => $bwInBytes > 0 ? formatBytes($bwInBytes) : '0 B',
                'bandwidth_out' => $bwOutBytes > 0 ? formatBytes($bwOutBytes) : '0 B',
                'bandwidth_total' => $bwTotalBytes > 0 ? formatBytes($bwTotalBytes) : '0 B',
                'has_bandwidth' => $bwTotalBytes > 0,
                'is_locked' => $isVmLocked,
                'location_code' => $locMeta['code'],
                'location_flag' => $locMeta['flag'],
                'location_flag_svg' => $locMeta['flag_svg'] ?? '',
                'location_short' => $locMeta['short'],
                'last_sync' => (string) ($vpsDetails->last_sync ?? ''),
                'product_name' => $productName,
                'label' => $params['domain'] ?? '',
            ];

            $templateVars['wlsCapabilities'] = WlsCapabilities::getForService($params, $vpsDetails, false);
            $templateVars['isVMLocked'] = $isVmLocked;

            $transitional = $vmStatusStr === '' || $statusLower === 'unknown'
                || in_array($statusLower, ['creating', 'pending', 'provisioning'], true);
            $templateVars['showVMDetails'] = !empty($vmStatusStr) && !$transitional
                && (!empty($vpsDetails->vm_built) || !empty($vpsDetails->wls_vm_id));
            
             
            $templateVars['availableTemplates'] = [];
            $templateVars['osFamilies'] = [];
            $templateVars['linuxFamilies'] = [];
            $templateVars['windowsFamilies'] = [];
        } else {
            $templateVars['showVMDetails'] = false;
            $templateVars['availableTemplates'] = [];
            $templateVars['osFamilies'] = [];
            $templateVars['linuxFamilies'] = [];
            $templateVars['windowsFamilies'] = [];
        }
        
         
        $templateVars['hasCancelRequest'] = false;
        if (Capsule::schema()->hasTable('mod_wls_cancel_tasks')) {
            $hasCancel = Capsule::table('mod_wls_cancel_tasks')
                ->where('service_id', $params['serviceid'])
                ->whereIn('status', ['Pending', 'Completed'])
                ->exists();
            $templateVars['hasCancelRequest'] = (bool) $hasCancel;
        }
        
        $wlsUiCfg = WlsClientUiConfig::get();
        $templateVars['wlsUiConfig'] = $wlsUiCfg;
        $templateVars['wlsUiCssVars'] = WlsClientUiConfig::toInlineStyle($wlsUiCfg);
        $templateVars['wlsIsRtl'] = in_array(strtolower((string) ($templateVars['wlsActiveLang'] ?? '')), ['arabic', 'hebrew', 'farsi', 'persian'], true);
        if (empty($templateVars['wlsCapabilities']) || !is_array($templateVars['wlsCapabilities'])) {
            $templateVars['wlsCapabilities'] = WlsCapabilities::getForService($params, $vpsDetails ?? null, false);
        }

        return [
            'tabOverviewReplacementTemplate' => 'templates/clientarea.tpl',
            'templateVariables' => $templateVars,
        ];
        
    } catch (Throwable $e) {
        return [
            'tabOverviewReplacementTemplate' => '',
            'templateVariables' => [
                'error' => $e->getMessage(),
            ],
        ];
    }
}

 




function WhiteLabelServices_ParseVmsList($vmsPayload) {
    if (!is_array($vmsPayload)) {
        return [];
    }

    $vms = $vmsPayload['vms'] ?? $vmsPayload;
    if (!is_array($vms) || empty($vms)) {
        return [];
    }

    $result = [];
    foreach ($vms as $key => $vm) {
        if (!is_array($vm)) {
            continue;
        }
        $id = (int) ($vm['id'] ?? $vm['vmid'] ?? $key);
        if ($id > 0) {
            $result[$id] = $vm;
        }
    }

    return $result;
}

 


function WhiteLabelServices_ResolveWlsVmId($vmsPayload, $preferredId = null) {
    $vms = WhiteLabelServices_ParseVmsList($vmsPayload);
    if (empty($vms)) {
        return null;
    }

    $preferredId = (int) $preferredId;
    if ($preferredId > 0 && isset($vms[$preferredId])) {
        return $preferredId;
    }

    return (int) array_key_first($vms);
}

 


function WhiteLabelServices_BuildStorageFromVm(array $vm) {
    if (isset($vm['storage']) && is_array($vm['storage']) && count($vm['storage']) > 0) {
        return $vm['storage'];
    }

    $disks = [];
    if (isset($vm['disk']) && $vm['disk'] !== '' && $vm['disk'] !== null) {
        $sizeGb = is_numeric($vm['disk']) ? (int) $vm['disk'] : (int) preg_replace('/\D/', '', (string) $vm['disk']);
        if ($sizeGb > 0) {
            $disks['ide0'] = [
                'name' => 'ide0',
                'size_gb' => $sizeGb,
                'bootable' => true,
                'type' => 'disk',
                'format' => 'raw',
                'mp' => '/',
            ];
        }
    }

    if (!empty($vm['additional_storage']) && is_array($vm['additional_storage'])) {
        foreach ($vm['additional_storage'] as $idx => $extra) {
            if (!is_array($extra)) {
                continue;
            }
            $key = (string) ($extra['name'] ?? $extra['id'] ?? ('scsi' . ($idx + 1)));
            $sizeGb = (int) ($extra['size_gb'] ?? $extra['size'] ?? $extra['disk'] ?? 0);
            if ($sizeGb <= 0) {
                continue;
            }
            $disks[$key] = [
                'name' => $key,
                'size_gb' => $sizeGb,
                'bootable' => !empty($extra['bootable']),
                'type' => $extra['type'] ?? 'disk',
                'format' => $extra['format'] ?? 'raw',
            ];
        }
    }

    return $disks;
}

 


function WhiteLabelServices_EnsureWlsVmId(array $params, $vpsDetails = null) {
    if (!$vpsDetails) {
        $vpsDetails = Capsule::table('mod_wls_vps')
            ->where('id', $params['serviceid'])
            ->first();
    }

    if (!$vpsDetails || empty($vpsDetails->wls_service_id)) {
        return null;
    }

    if (!empty($vpsDetails->wls_vm_id)) {
        return (int) $vpsDetails->wls_vm_id;
    }

    $token = WhiteLabelServices_getToken($params);
    if (!$token) {
        return null;
    }

    $apiBaseUrl = WhiteLabelServices_getApiBaseUrl($params);
    $vmsUrl = rtrim($apiBaseUrl, '/') . '/api/service/' . $vpsDetails->wls_service_id . '/vms';
    $vmsResponse = WhiteLabelServices_APIRequest($vmsUrl, $token, 'GET');
    $vmId = WhiteLabelServices_ResolveWlsVmId($vmsResponse);

    if ($vmId) {
        Capsule::table('mod_wls_vps')
            ->where('id', $params['serviceid'])
            ->update([
                'wls_vm_id' => $vmId,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        WLS_debugLog('EnsureWlsVmId - resolved VM id ' . $vmId . ' for WHMCS #' . $params['serviceid']);
    }

    return $vmId;
}

 


function WhiteLabelServices_ApiPayloadIndicatesVmGone($decoded) {
    if (!is_array($decoded) || empty($decoded['error'])) {
        return false;
    }
    $err = $decoded['error'];
    $parts = is_array($err) ? $err : array($err);
    foreach ($parts as $m) {
        $s = strtolower(trim((string) $m));
        if ($s === '') {
            continue;
        }
        if (strpos($s, 'not found') !== false && strpos($s, 'vm') !== false) {
            return true;
        }
    }
    return false;
}

 


function WhiteLabelServices_ReconcileWlsServiceFromPortal($whmcsServiceId, $wlsServiceId, $token, $apiBaseUrl = null, $params = null) {
    try {
        $base = $apiBaseUrl ? rtrim($apiBaseUrl, '/') : rtrim(WhiteLabelServices_getApiBaseUrl(), '/');
        $url = $base . '/api/service/' . rawurlencode((string) $wlsServiceId);
        $svcRes = WhiteLabelServices_ApiCall($url, $token, 'GET', null, 'reconcile_service');
        if (is_array($params) && ((int) ($svcRes['http_code'] ?? 0) === 401 || WhiteLabelServices_IsApiAuthErrorResponse($svcRes['body'] ?? null))) {
            if (!empty($params['serverid'])) {
                WLSTokenManager::clearToken((int) $params['serverid']);
            }
            $freshToken = WLSTokenManager::getToken($params, true);
            if ($freshToken) {
                $token = $freshToken;
                $svcRes = WhiteLabelServices_ApiCall($url, $token, 'GET', null, 'reconcile_service');
            }
        }
        $httpCode = (int) ($svcRes['http_code'] ?? 0);
        $data = is_array($svcRes['body'] ?? null) ? $svcRes['body'] : null;
        // Never wipe local VM mapping on transient network / 401 / 429 / 5xx errors
        if (!empty($svcRes['curl_error']) || $httpCode !== 200 || !$data || empty($data['service']) || !is_array($data['service'])) {
            WLS_debugLog('ReconcileWlsService - transient or invalid response (HTTP ' . $httpCode . ') for WLS ' . $wlsServiceId . '; preserving existing VM link');
            return false;
        }
        $svc = $data['service'];
        $st = isset($svc['status']) ? trim((string) $svc['status']) : '';
        $stLower = strtolower($st);
        $vpsUpdate = array(
            'service_status' => $st,
            'last_sync' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        );
        $hostingStatus = null;
        if ($stLower !== '' && (strpos($stLower, 'termin') !== false || strpos($stLower, 'cancel') !== false)) {
            $vpsUpdate['wls_vm_id'] = null;
            $vpsUpdate['vm_status'] = 'terminated';
            $vpsUpdate['vm_built'] = 0;
            $vpsUpdate['vm_powered'] = 0;
            $vpsUpdate['status'] = 'Terminated';
            $hostingStatus = 'Terminated';
        } elseif (strpos($stLower, 'suspend') !== false) {
            $vpsUpdate['vm_status'] = 'suspended';
            $hostingStatus = 'Suspended';
        } else {
            $vmsUrl = $base . '/api/service/' . rawurlencode((string) $wlsServiceId) . '/vms';
            $vmsRes = WhiteLabelServices_ApiCall($vmsUrl, $token, 'GET', null, 'reconcile_vms');
            if (!empty($vmsRes['curl_error']) || (int) ($vmsRes['http_code'] ?? 0) !== 200 || !is_array($vmsRes['body'] ?? null)) {
                WLS_debugLog('ReconcileWlsService - /vms transient failure (HTTP ' . (int) ($vmsRes['http_code'] ?? 0) . ') for WLS ' . $wlsServiceId . '; preserving existing wls_vm_id');
                Capsule::table('mod_wls_vps')->where('id', $whmcsServiceId)->update($vpsUpdate);
                return false;
            }
            $vmsData = $vmsRes['body'];
            $discoveredVmId = WhiteLabelServices_ResolveWlsVmId($vmsData);

            if ($discoveredVmId) {
                $vpsUpdate['wls_vm_id'] = $discoveredVmId;
                $parsedVms = WhiteLabelServices_ParseVmsList($vmsData);
                $vmEntry = $parsedVms[$discoveredVmId] ?? null;
                if (is_array($vmEntry)) {
                    if (isset($vmEntry['status'])) {
                        $vpsUpdate['vm_status'] = $vmEntry['status'];
                    }
                    if (isset($vmEntry['power'])) {
                        $vpsUpdate['vm_powered'] = $vmEntry['power'] ? 1 : 0;
                    }
                    if (isset($vmEntry['built'])) {
                        $vpsUpdate['vm_built'] = $vmEntry['built'] ? 1 : 0;
                    }
                    if (isset($vmEntry['ipv4'])) {
                        $vpsUpdate['ipv4'] = $vmEntry['ipv4'];
                    }
                    if (isset($vmEntry['disk'])) {
                        $vpsUpdate['disk'] = $vmEntry['disk'];
                    }
                    $storage = WhiteLabelServices_BuildStorageFromVm($vmEntry);
                    if (!empty($storage)) {
                        $vpsUpdate['vm_storage'] = json_encode($storage);
                    }
                }
            } else {
                $vpsUpdate['wls_vm_id'] = null;
                $vpsUpdate['vm_status'] = 'unknown';
            }
        }
        Capsule::table('mod_wls_vps')->where('id', $whmcsServiceId)->update($vpsUpdate);
        if ($hostingStatus !== null) {
            Capsule::table('tblhosting')->where('id', $whmcsServiceId)->update(array('domainstatus' => $hostingStatus));
            if (function_exists('logActivity')) {
                logActivity('WLS: Service #' . $whmcsServiceId . ' -> ' . $hostingStatus . ' (portal WLS ' . $wlsServiceId . ' status: ' . $st . ')');
            }
        }
        WLS_debugLog('ReconcileWlsService - WHMCS #' . $whmcsServiceId . ' portal status: ' . $st);
        return true;
    } catch (Throwable $e) {
        WLS_debugLog('ReconcileWlsService Error: ' . $e->getMessage());
        return false;
    }
}

 
function WhiteLabelServices_SyncVMFromAPI($params) {
    try {
         
        $token = WhiteLabelServices_getToken($params);
        if (!$token) {
            return ['error' => 'Could not get API token'];
        }
        
        $apiBaseUrl = WhiteLabelServices_getApiBaseUrl($params);
        
         
        $vpsDetails = Capsule::table('mod_wls_vps')
            ->where('id', $params['serviceid'])
            ->first();
            
        if (!$vpsDetails) {
            return ['error' => 'VPS record not found'];
        }
        
        $wlsServiceId = $vpsDetails->wls_service_id;
        $wlsVmId = $vpsDetails->wls_vm_id;
        
        if (!$wlsServiceId) {
            return ['error' => 'WLS Service ID not found'];
        }
        
        if (!$wlsVmId) {
            $wlsVmId = WhiteLabelServices_EnsureWlsVmId($params, $vpsDetails);
        }
        
        if (!$wlsVmId) {
            WLS_debugLog('SyncVMFromAPI - No VM id (empty /vms list); reconciling portal service ' . $wlsServiceId);
            WhiteLabelServices_ReconcileWlsServiceFromPortal($params['serviceid'], $wlsServiceId, $token, $apiBaseUrl, $params);
            return ['success' => true, 'reconciled' => 'no_vm_id'];
        }
        
         
        $vmUrl = rtrim($apiBaseUrl, '/') . '/api/service/' . rawurlencode((string) $wlsServiceId) . '/vms/' . rawurlencode((string) $wlsVmId);
        WLS_debugLog("Sync Debug - API URL: " . $vmUrl);
        
        $vmRes = WhiteLabelServices_ApiCall($vmUrl, $token, 'GET', null, 'sync_vm');
        if ((int) ($vmRes['http_code'] ?? 0) === 401 || WhiteLabelServices_IsApiAuthErrorResponse($vmRes['body'] ?? null)) {
            if (!empty($params['serverid'])) {
                WLSTokenManager::clearToken((int) $params['serverid']);
            }
            $freshToken = WLSTokenManager::getToken($params, true);
            if ($freshToken) {
                $token = $freshToken;
                $vmRes = WhiteLabelServices_ApiCall($vmUrl, $token, 'GET', null, 'sync_vm');
            }
        }
        $vmHttp = (int) ($vmRes['http_code'] ?? 0);
        $vmData = is_array($vmRes['body'] ?? null) ? $vmRes['body'] : null;

        // Only reconcile/clear VM link on explicit 404 or VM-not-found error; never on transient 5xx/429/401/network errors
        $vmGone = ($vmHttp === 404) || (is_array($vmData) && WhiteLabelServices_ApiPayloadIndicatesVmGone($vmData));
        if ($vmGone) {
            WLS_debugLog('SyncVMFromAPI - VM gone (HTTP ' . $vmHttp . '); reconciling via GET /api/service/' . $wlsServiceId);
            WhiteLabelServices_ReconcileWlsServiceFromPortal($params['serviceid'], $wlsServiceId, $token, $apiBaseUrl, $params);
            return ['success' => true, 'reconciled' => 'service_endpoint'];
        }
        if (!empty($vmRes['curl_error']) || $vmHttp !== 200 || !is_array($vmData)) {
            $errMsg = (string) ($vmRes['api_error'] ?: $vmRes['curl_error'] ?: ('Transient API error (HTTP ' . $vmHttp . ')'));
            WLS_debugLog('SyncVMFromAPI - Transient failure for service #' . $params['serviceid'] . ': ' . $errMsg);
            return ['error' => $errMsg];
        }
        
        $vm = $vmData['vm'] ?? $vmData['data'] ?? $vmData;
        
        $updateData = [
            'wls_vm_id' => $wlsVmId,
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        
        if (isset($vm['status'])) {
            $updateData['vm_status'] = $vm['status'];
        }
        if (isset($vm['template_name'])) {
            $updateData['template'] = $vm['template_name'];
        }
        if (isset($vm['cpus'])) {
            $updateData['cores'] = $vm['cpus'];
        } elseif (isset($vm['cores'])) {
            $updateData['cores'] = $vm['cores'];
        }
        if (isset($vm['memory'])) {
            $updateData['memory'] = $vm['memory'];
        }
        if (isset($vm['disk'])) {
            $updateData['disk'] = $vm['disk'];
        }
        if (isset($vm['username'])) {
            $updateData['username'] = $vm['username'];
        }
        $rawVmPassword = null;
        if (isset($vm['password'])) {
            $rawVmPassword = (string) $vm['password'];
            $updateData['password'] = WLSTokenManager::encryptSecret($rawVmPassword);
        }
        if (isset($vm['ipv4']) && is_string($vm['ipv4'])) {
            $updateData['ipv4'] = trim($vm['ipv4']);
        } elseif (isset($vm['ip']) && is_string($vm['ip'])) {
            $updateData['ipv4'] = trim($vm['ip']);
        } elseif (isset($vm['ip']) && is_array($vm['ip'])) {
            foreach ($vm['ip'] as $ipItem) {
                if (is_array($ipItem) && !empty($ipItem['ipaddress'])) {
                    if (!empty($ipItem['main']) || empty($updateData['ipv4'])) {
                        $updateData['ipv4'] = trim((string) $ipItem['ipaddress']);
                        if (!empty($ipItem['main'])) break;
                    }
                }
            }
        }
        if (isset($vm['ipv6'])) {
            $updateData['ipv6'] = $vm['ipv6'];
        }
        if (isset($vm['power'])) {
            $updateData['vm_powered'] = $vm['power'] ? 1 : 0;
        }
        if (isset($vm['mac'])) {
            $updateData['mac_address'] = $vm['mac'];
        }

        $storage = WhiteLabelServices_BuildStorageFromVm($vm);
        if (!empty($storage)) {
            $updateData['vm_storage'] = json_encode($storage);
        }
        if (isset($vm['interfaces']) && is_array($vm['interfaces']) && count($vm['interfaces']) > 0) {
            $updateData['vm_interfaces'] = json_encode($vm['interfaces']);
        }
        if (isset($vm['bandwidth']) && is_array($vm['bandwidth'])) {
            $updateData['vm_bandwidth'] = json_encode($vm['bandwidth']);
        }
        if (isset($vm['ip']) && is_array($vm['ip'])) {
            $allIps = [];
            foreach ($vm['ip'] as $ipId => $ipInfo) {
                if (!is_array($ipInfo)) {
                    continue;
                }
                $allIps[] = [
                    'id' => $ipId,
                    'ip' => $ipInfo['ipaddress'] ?? $ipInfo['ip'] ?? '',
                    'main' => $ipInfo['main'] ?? 0,
                ];
            }
            if (!empty($allIps)) {
                $updateData['all_ips'] = json_encode($allIps);
            }
        }

        $updateData['last_sync'] = date('Y-m-d H:i:s');
        
         
        if (isset($vm['built'])) {
            $updateData['vm_built'] = $vm['built'] ? 1 : 0;
        } elseif (isset($updateData['vm_status'])) {
            $stable = ['running', 'stopped', 'shutoff', 'paused', 'active'];
            if (in_array(strtolower((string) $updateData['vm_status']), $stable, true)) {
                $updateData['vm_built'] = 1;
            }
        }

         
        Capsule::table('mod_wls_vps')
            ->where('id', $params['serviceid'])
            ->update($updateData);
        
         
        $hostingUpdate = [];
        if (isset($updateData['ipv4'])) {
            $hostingUpdate['dedicatedip'] = $updateData['ipv4'];
        }
        if (isset($updateData['username'])) {
            $hostingUpdate['username'] = $updateData['username'];
        }
        if ($rawVmPassword !== null && $rawVmPassword !== '') {
            $hostingUpdate['password'] = encrypt($rawVmPassword);
        }
         
        if (isset($vm['label']) && $vm['label'] !== '') {
            $hostingUpdate['domain'] = $vm['label'];
        } elseif (isset($vm['hostname']) && $vm['hostname'] !== '') {
            $hostingUpdate['domain'] = $vm['hostname'];
        }
        
        if (!empty($hostingUpdate)) {
            Capsule::table('tblhosting')
                ->where('id', $params['serviceid'])
                ->update($hostingUpdate);
        }
        
        WLS_debugLog("- Synced VM data for service " . $params['serviceid']);
        
        return ['success' => true];
        
    } catch (Throwable $e) {
        WLS_debugLog("- Sync VM Error: " . $e->getMessage());
        return ['error' => $e->getMessage()];
    }
}

 
function WhiteLabelServices_ConfigureProductAddons($params) {
    try {
         
        $formConfig = WhiteLabelServices_DecodeFormConfigFromSource($params);
        if (!$formConfig) {
            return [];
        }

         
        $customFields = [];
        $result = Capsule::table('tblcustomfields')
            ->where('type', 'product')
            ->where('relid', $params['pid'])
            ->get();

        foreach ($result as $field) {
            $customFields[$field->fieldname] = [
                'id' => $field->id,
                'name' => $field->fieldname,
                'type' => $field->fieldtype,
                'description' => $field->description,
                'options' => explode(',', $field->fieldoptions)
            ];
        }

        return [
            'templatefile' => 'templates/configureproduct',
            'vars' => [
                'formConfig' => $formConfig,
                'customFields' => $customFields,
            ],
        ];
    } catch (Throwable $e) {
        WLS_debugLog("Configure Error: " . $e->getMessage());
        return [];
    }
}

function WhiteLabelServices_SuspendAccount(array $params) {
    try {
        WLS_debugLog("Suspend - Stopping VM for service: " . (int) ($params['serviceid'] ?? 0));

        $token = WLSTokenManager::getToken($params);
        if (!$token) {
            throw new Exception("Failed to obtain API token");
        }

        $vpsDetails = WLSTokenManager::getVPSDetails($params['serviceid']);
        if (!$vpsDetails || !$vpsDetails->wls_service_id || !$vpsDetails->wls_vm_id) {
            throw new Exception("Linked WLS service or VM not found");
        }

        $apiBaseUrl = rtrim(WhiteLabelServices_getApiBaseUrl($params), '/');
        $url = $apiBaseUrl . "/api/service/" . rawurlencode((string) $vpsDetails->wls_service_id)
            . "/vms/" . rawurlencode((string) $vpsDetails->wls_vm_id) . "/stop";

        $res = WhiteLabelServices_ApiCall($url, $token, 'POST', null, 'suspend_stop');
        if ((int) ($res['http_code'] ?? 0) === 401 || WhiteLabelServices_IsApiAuthErrorResponse($res['body'] ?? null)) {
            if (!empty($params['serverid'])) {
                WLSTokenManager::clearToken((int) $params['serverid']);
            }
            $freshToken = WLSTokenManager::getToken($params, true);
            if ($freshToken) {
                $res = WhiteLabelServices_ApiCall($url, $freshToken, 'POST', null, 'suspend_stop');
            }
        }
        if (!$res['ok']) {
            $errText = $res['api_error'] ?: $res['curl_error'] ?: ('API Error: HTTP ' . (int) ($res['http_code'] ?? 0));
            if (stripos((string) $errText, 'already') === false && stripos((string) $errText, 'stopped') === false) {
                throw new Exception($errText);
            }
        }

        WLSTokenManager::updateVPSDetails($params['serviceid'], [
            'status' => 'suspended',
            'vm_status' => 'stopped',
            'vm_powered' => 0,
        ]);

        WLS_debugLog("Suspend - VM stopped and service suspended successfully: " . $params['serviceid']);
        return 'success';
    } catch (Throwable $e) {
        WLS_debugLog("Suspend Error: " . $e->getMessage());
        return $e->getMessage();
    }
}

function WhiteLabelServices_UnsuspendAccount(array $params) {
    try {
        WLS_debugLog("Unsuspend - Starting VM for service: " . (int) ($params['serviceid'] ?? 0));

        $token = WLSTokenManager::getToken($params);
        if (!$token) {
            throw new Exception("Failed to obtain API token");
        }

        $vpsDetails = WLSTokenManager::getVPSDetails($params['serviceid']);
        if (!$vpsDetails || !$vpsDetails->wls_service_id || !$vpsDetails->wls_vm_id) {
            throw new Exception("Linked WLS service or VM not found");
        }

        $apiBaseUrl = rtrim(WhiteLabelServices_getApiBaseUrl($params), '/');
        $url = $apiBaseUrl . "/api/service/" . rawurlencode((string) $vpsDetails->wls_service_id)
            . "/vms/" . rawurlencode((string) $vpsDetails->wls_vm_id) . "/start";

        $res = WhiteLabelServices_ApiCall($url, $token, 'POST', null, 'unsuspend_start');
        if ((int) ($res['http_code'] ?? 0) === 401 || WhiteLabelServices_IsApiAuthErrorResponse($res['body'] ?? null)) {
            if (!empty($params['serverid'])) {
                WLSTokenManager::clearToken((int) $params['serverid']);
            }
            $freshToken = WLSTokenManager::getToken($params, true);
            if ($freshToken) {
                $res = WhiteLabelServices_ApiCall($url, $freshToken, 'POST', null, 'unsuspend_start');
            }
        }
        if (!$res['ok']) {
            $errText = $res['api_error'] ?: $res['curl_error'] ?: ('API Error: HTTP ' . (int) ($res['http_code'] ?? 0));
            if (stripos((string) $errText, 'already') === false && stripos((string) $errText, 'running') === false) {
                throw new Exception($errText);
            }
        }

        WLSTokenManager::updateVPSDetails($params['serviceid'], [
            'status' => 'active',
            'vm_status' => 'running',
            'vm_powered' => 1,
        ]);

        WLS_debugLog("Unsuspend - VM started and service unsuspended successfully: " . $params['serviceid']);
        return 'success';
    } catch (Throwable $e) {
        WLS_debugLog("Unsuspend Error: " . $e->getMessage());
        return $e->getMessage();
    }
}

function WhiteLabelServices_Renew(array $params) {
    try {
        WLS_debugLog("Renew - Renewing WLS service: " . (int) ($params['serviceid'] ?? 0));

        $token = WLSTokenManager::getToken($params);
        if (!$token) {
            throw new Exception("Failed to obtain API token");
        }

        $vpsDetails = WLSTokenManager::getVPSDetails($params['serviceid']);
        if (!$vpsDetails || !$vpsDetails->wls_service_id) {
            throw new Exception("Linked WLS service not found");
        }

        $apiBaseUrl = rtrim(WhiteLabelServices_getApiBaseUrl($params), '/');
        $url = $apiBaseUrl . "/api/service/" . rawurlencode((string) $vpsDetails->wls_service_id) . "/renew";
        $res = WhiteLabelServices_ApiCall($url, $token, 'POST', ['id' => (int) $vpsDetails->wls_service_id], 'service_renew');
        if ((int) ($res['http_code'] ?? 0) === 401 || WhiteLabelServices_IsApiAuthErrorResponse($res['body'] ?? null)) {
            if (!empty($params['serverid'])) {
                WLSTokenManager::clearToken((int) $params['serverid']);
            }
            $freshToken = WLSTokenManager::getToken($params, true);
            if ($freshToken) {
                $res = WhiteLabelServices_ApiCall($url, $freshToken, 'POST', ['id' => (int) $vpsDetails->wls_service_id], 'service_renew');
            }
        }

        if (!$res['ok']) {
            $errText = $res['api_error'] ?: $res['curl_error'] ?: ('API Error: HTTP ' . (int) ($res['http_code'] ?? 0));
            throw new Exception($errText);
        }

        WLS_debugLog("Renew - Renewal requested successfully for service: " . $params['serviceid']);
        if (class_exists('WlsAuditLog')) {
            WlsAuditLog::record((int) $params['serviceid'], 'renew_wls', 'ok', 'Renewal invoice generated on WLS #' . $vpsDetails->wls_service_id);
        }
        return 'success';
    } catch (Throwable $e) {
        WLS_debugLog("Renew Error: " . $e->getMessage());
        return $e->getMessage();
    }
}

function WhiteLabelServices_HandlePaidHostingRenewal($invoiceId, $serviceId) {
    try {
        $invoiceId = (int) $invoiceId;
        $serviceId = (int) $serviceId;
        if ($invoiceId <= 0 || $serviceId <= 0) {
            return false;
        }
        WLSTokenManager::ensureTablesExist();
        if (!Capsule::schema()->hasTable('mod_wls_settings')) {
            return false;
        }
        $autoRenew = (int) Capsule::table('mod_wls_settings')
            ->where('setting_key', 'auto_renew_on_paid')
            ->value('setting_value');
        if ($autoRenew !== 1) {
            return false;
        }

        // Atomic idempotency claim via PRIMARY KEY insert to prevent TOCTOU double-renewals
        $dedupeKey = 'wls_autorenew_inv_' . $invoiceId . '_' . $serviceId;
        try {
            Capsule::table('mod_wls_settings')->insert([
                'setting_key' => $dedupeKey,
                'setting_value' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (Throwable $dupEx) {
            return false;
        }

        // Skip initial order invoices (renew existing active or suspended built VMs!)
        $hosting = Capsule::table('tblhosting')->where('id', $serviceId)->first();
        if (!$hosting || !in_array(strtolower((string) ($hosting->domainstatus ?? '')), ['active', 'suspended'], true)) {
            Capsule::table('mod_wls_settings')->where('setting_key', $dedupeKey)->delete();
            return false;
        }
        $product = Capsule::table('tblproducts')->where('id', (int) $hosting->packageid)->first();
        if (!$product || $product->servertype !== 'WhiteLabelServices') {
            Capsule::table('mod_wls_settings')->where('setting_key', $dedupeKey)->delete();
            return false;
        }
        $vps = Capsule::table('mod_wls_vps')->where('id', $serviceId)->first();
        if (!$vps || empty($vps->wls_service_id) || empty($vps->vm_built)) {
            Capsule::table('mod_wls_settings')->where('setting_key', $dedupeKey)->delete();
            return false;
        }
        // Check if this invoice was the original initial order invoice
        $isInitialOrder = Capsule::table('tblorders')
            ->where('invoiceid', $invoiceId)
            ->where('id', (int) ($hosting->orderid ?? 0))
            ->exists();
        if ($isInitialOrder) {
            Capsule::table('mod_wls_settings')->where('setting_key', $dedupeKey)->delete();
            return false;
        }

        $params = WhiteLabelServices_BuildModuleParamsFromHostingId($serviceId);
        if (!$params) {
            Capsule::table('mod_wls_settings')->where('setting_key', $dedupeKey)->delete();
            return false;
        }
        $token = WLSTokenManager::getToken($params);
        if (!$token) {
            Capsule::table('mod_wls_settings')->where('setting_key', $dedupeKey)->delete();
            return false;
        }
        $apiBaseUrl = rtrim(WhiteLabelServices_getApiBaseUrl($params), '/');
        $wlsId = (int) $vps->wls_service_id;

        $renewRes = WhiteLabelServices_ApiCall($apiBaseUrl . '/api/service/' . $wlsId . '/renew', $token, 'POST', ['id' => $wlsId], 'auto_renew');
        if ((int) ($renewRes['http_code'] ?? 0) === 401 || WhiteLabelServices_IsApiAuthErrorResponse($renewRes['body'] ?? null)) {
            if (!empty($params['serverid'])) {
                WLSTokenManager::clearToken((int) $params['serverid']);
            }
            $freshToken = WLSTokenManager::getToken($params, true);
            if ($freshToken) {
                $token = $freshToken;
                $renewRes = WhiteLabelServices_ApiCall($apiBaseUrl . '/api/service/' . $wlsId . '/renew', $token, 'POST', ['id' => $wlsId], 'auto_renew');
            }
        }
        if (!$renewRes['ok']) {
            // Release dedupe lock on transient failure so retry is possible
            if (!empty($renewRes['curl_error']) || (int) ($renewRes['http_code'] ?? 0) >= 500 || (int) ($renewRes['http_code'] ?? 0) === 429) {
                Capsule::table('mod_wls_settings')->where('setting_key', $dedupeKey)->delete();
            }
            $err = (string) ($renewRes['api_error'] ?: $renewRes['curl_error'] ?: 'Renew API failed');
            WlsAuditLog::record($serviceId, 'auto_renew', 'error', 'WHMCS Inv #' . $invoiceId . ': ' . $err);
            WlsNotifier::notify('auto_renew', 'Auto-Renew Failed — Service #' . $serviceId, "WHMCS Inv #{$invoiceId} (WLS #{$wlsId}): {$err}", 'error', ['service_id' => $serviceId, 'invoice_id' => $invoiceId], 60);
            return false;
        }

        $renewBody = is_array($renewRes['body'] ?? null) ? $renewRes['body'] : [];
        $wlsInvoiceId = (int) ($renewBody['invoice_id'] ?? $renewBody['invoice']['id'] ?? 0);
        $creditCap = (float) (Capsule::table('mod_wls_settings')->where('setting_key', 'auto_apply_credit_cap')->value('setting_value') ?? 100);
        $settledNote = 'WLS renewal invoice generated';

        if ($wlsInvoiceId > 0 && $creditCap > 0) {
            $invDetail = WhiteLabelServices_ApiRequestWithTokenRefresh($apiBaseUrl . '/api/invoice/' . $wlsInvoiceId, $token, $params, 'GET', null);
            $invTotal = (float) ($invDetail['invoice']['total'] ?? $invDetail['total'] ?? 0);
            if ($invTotal > 0 && $invTotal <= $creditCap) {
                $credRes = WhiteLabelServices_ApiCall($apiBaseUrl . '/api/invoice/' . $wlsInvoiceId . '/credit', $token, 'POST', (object) [], 'auto_renew_credit');
                if ((int) ($credRes['http_code'] ?? 0) === 401 || WhiteLabelServices_IsApiAuthErrorResponse($credRes['body'] ?? null)) {
                    if (!empty($params['serverid'])) {
                        WLSTokenManager::clearToken((int) $params['serverid']);
                    }
                    $freshTok = WLSTokenManager::getToken($params, true);
                    if ($freshTok) {
                        $token = $freshTok;
                        $credRes = WhiteLabelServices_ApiCall($apiBaseUrl . '/api/invoice/' . $wlsInvoiceId . '/credit', $token, 'POST', (object) [], 'auto_renew_credit');
                    }
                }
                if ($credRes['ok']) {
                    $settledNote = "WLS Inv #{$wlsInvoiceId} (\${$invTotal}) settled automatically with wallet credit";
                } else {
                    $settledNote = "WLS Inv #{$wlsInvoiceId} created, auto-credit failed: " . (string) ($credRes['api_error'] ?: 'check balance');
                }
            } elseif ($invTotal > $creditCap) {
                $settledNote = "WLS Inv #{$wlsInvoiceId} (\${$invTotal}) exceeds auto-credit cap (\${$creditCap}); pay manually";
            }
        }

        WlsAuditLog::record($serviceId, 'auto_renew', 'ok', "WHMCS Inv #{$invoiceId} -> {$settledNote}");
        WlsNotifier::notify('auto_renew', 'Auto-Renew Processed — Service #' . $serviceId, "WHMCS Inv #{$invoiceId} (WLS #{$wlsId}): {$settledNote}", 'success', ['service_id' => $serviceId, 'wls_invoice_id' => $wlsInvoiceId], 30);
        return true;
    } catch (Throwable $e) {
        WLS_debugLog('HandlePaidHostingRenewal error: ' . $e->getMessage());
        return false;
    }
}

function WhiteLabelServices_TerminateAccount(array $params) {
    $serviceId = (int) ($params['serviceid'] ?? 0);
    try {
        WLS_debugLog("Terminate - Terminating service: " . $serviceId);

        $token = WLSTokenManager::getToken($params);
        if (!$token) {
            throw new Exception("Failed to obtain API token");
        }

        $vpsDetails = WLSTokenManager::getVPSDetails($serviceId);
        if (!$vpsDetails || !$vpsDetails->wls_service_id) {
            WLS_debugLog("Terminate - No VPS details found, assuming already terminated");
            return 'success';
        }

        $apiBaseUrl = rtrim(WhiteLabelServices_getApiBaseUrl($params), '/');

        // Detach/clean Cloud Firewall BEFORE deleting VM/cancelling service so the server is still listed in /api/cloudfirewall/servers
        if (class_exists('WlsCloudFirewall')) {
            try {
                WlsCloudFirewall::cleanupOnServiceTerminate($params, $serviceId);
            } catch (Throwable $fwE) {
                WLS_debugLog('Terminate - CloudFirewall cleanup warning: ' . $fwE->getMessage());
            }
        }

        // Cancel the service FIRST before deleting the VM so a failed /cancel never leaves a destroyed VM billing upstream.
        $cancelUrl = $apiBaseUrl . "/api/service/" . rawurlencode((string) $vpsDetails->wls_service_id) . "/cancel";
        $payload = [
            'immediate' => true,
            'reason' => 'Service terminated via WHMCS'
        ];
        $res = WhiteLabelServices_ApiCall($cancelUrl, $token, 'POST', $payload, 'terminate_cancel');
        if ((int) ($res['http_code'] ?? 0) === 401 || WhiteLabelServices_IsApiAuthErrorResponse($res['body'] ?? null)) {
            if (!empty($params['serverid'])) {
                WLSTokenManager::clearToken((int) $params['serverid']);
            }
            $token = WLSTokenManager::getToken($params, true);
            if ($token) {
                $res = WhiteLabelServices_ApiCall($cancelUrl, $token, 'POST', $payload, 'terminate_cancel');
            }
        }

        $httpCode = (int) ($res['http_code'] ?? 0);
        if (!empty($res['curl_error'])) {
            throw new Exception('Connection error: ' . $res['curl_error']);
        }
        $resBody = is_array($res['body'] ?? null) ? $res['body'] : null;
        $hasBodyErr = is_array($resBody) && (
            !empty($resBody['error'])
            || (isset($resBody['success']) && $resBody['success'] === false)
        );
        $rawBodyLower = strtolower((string) ($res['raw'] ?? ''));
        $errText = (string) ($res['api_error'] ?: ('API Error: HTTP ' . $httpCode));
        $errLower = strtolower($errText);
        $isNonServiceNotFound = (
            strpos($errLower, 'user not found') !== false
            || strpos($errLower, 'endpoint not found') !== false
            || strpos($errLower, 'route not found') !== false
            || strpos($errLower, 'method not found') !== false
            || strpos($errLower, 'token not found') !== false
            || strpos($errLower, 'page not found') !== false
            || strpos($errLower, 'api not found') !== false
            || strpos($rawBodyLower, '<html') !== false
        );
        $serviceAlreadyGone = !$isNonServiceNotFound && (
            strpos($errLower, 'already cancel') !== false
            || strpos($errLower, 'already terminat') !== false
            || strpos($errLower, 'service not found') !== false
            || strpos($errLower, 'account not found') !== false
            || strpos($errLower, 'service is cancel') !== false
            || strpos($errLower, 'service is terminat') !== false
            || strpos($errLower, 'no such service') !== false
            || ($httpCode === 404)
        );

        if ($httpCode !== 200 || $hasBodyErr) {
            if (!$serviceAlreadyGone) {
                throw new Exception($errText);
            }
            WLS_debugLog("Terminate - Upstream confirmed WLS #" . $vpsDetails->wls_service_id . " already terminated/cancelled (" . $errText . ")");
        }

        // Only delete VM after /cancel succeeded (or service confirmed already cancelled/terminated)
        if ($vpsDetails->wls_vm_id && !$serviceAlreadyGone) {
            $delUrl = $apiBaseUrl . "/api/service/" . rawurlencode((string) $vpsDetails->wls_service_id) . "/vms/" . rawurlencode((string) $vpsDetails->wls_vm_id);
            $delRes = WhiteLabelServices_ApiCall($delUrl, $token, 'DELETE', null, 'terminate_vm');
            if (!$delRes['ok'] && (int) ($delRes['http_code'] ?? 0) !== 404) {
                WLS_debugLog("Terminate - Post-cancel VM deletion returned HTTP " . (int) ($delRes['http_code'] ?? 0));
            }
        }

        WLSTokenManager::deleteVPSDetails($serviceId);
        if (class_exists('WlsAuditLog')) {
            WlsAuditLog::record($serviceId, 'terminate_wls', 'ok', 'Terminated WLS #' . $vpsDetails->wls_service_id);
        }

        WLS_debugLog("Terminate - Service terminated successfully: " . $serviceId);
        return 'success';

    } catch (Throwable $e) {
        if (class_exists('WlsAuditLog')) {
            WlsAuditLog::record($serviceId, 'terminate_wls', 'error', $e->getMessage());
        }
        WLS_debugLog("Terminate Error: " . $e->getMessage());
        return $e->getMessage();
    }
}

function WhiteLabelServices_ChangePassword(array $params) {
    try {
        WLS_debugLog("Debug - ChangePassword called for service: " . $params['serviceid']);
        
         
        return 'success';
        
    } catch (Throwable $e) {
        WLS_debugLog("ChangePassword Error: " . $e->getMessage());
        return $e->getMessage();
    }
}

 



function WhiteLabelServices_ChangePackage(array $params) {
    try {
        WLS_debugLog("ChangePackage - Called for service " . ($params['serviceid'] ?? '?'), true);
        $serviceId = (int) ($params['serviceid'] ?? 0);
        if (!$serviceId) {
            WLS_debugLog("ChangePackage - Missing serviceid");
            return 'Service ID is required';
        }

        WLSTokenManager::ensureTablesExist();
        $vps = Capsule::table('mod_wls_vps')->where('id', $serviceId)->first();
        if (!$vps || empty($vps->wls_service_id)) {
            WLS_debugLog("ChangePackage - No WLS service for WHMCS service " . $serviceId);
            return 'WLS service not found for this service';
        }

        $hosting = Capsule::table('tblhosting')->where('id', $serviceId)->first();
        $newPid = (int) ($params['pid'] ?? $params['packageid'] ?? 0);
        if (!$newPid) {
            $newPid = $hosting ? (int) $hosting->packageid : 0;
        }

        // WHMCS may pass the initial hosting order ID (or 0) instead of tblupgrades.orderid.
        // Normalize against tblhosting.orderid and resolve the canonical upgrade order/id when available.
        $orderId = (int) ($params['orderid'] ?? 0);
        $upgradeId = 0;
        if ($hosting && $orderId > 0 && (int) ($hosting->orderid ?? 0) === $orderId) {
            $orderId = 0;
        }
        try {
            $recentUpgrade = Capsule::table('tblupgrades')
                ->where('relid', $serviceId)
                ->orderBy('id', 'desc')
                ->first();
            if ($recentUpgrade) {
                $ruOrderId = (int) ($recentUpgrade->orderid ?? 0);
                $ruDate = strtotime((string) ($recentUpgrade->date ?? ''));
                $isRecent = ($ruDate === false || $ruDate >= (time() - 86400));
                if ($orderId === 0 && $isRecent) {
                    $upgradeId = (int) ($recentUpgrade->id ?? 0);
                    if ($ruOrderId > 0) {
                        $orderId = $ruOrderId;
                    }
                } elseif ($orderId > 0 && $ruOrderId === $orderId) {
                    $upgradeId = (int) ($recentUpgrade->id ?? 0);
                }
            }
        } catch (Throwable $ue) {
            WLS_debugLog("ChangePackage - tblupgrades lookup warning: " . $ue->getMessage());
        }

        $data = array(
            'service_id' => $serviceId,
            'package_id' => $newPid,
            'billingcycle' => $params['billingcycle'] ?? '',
        );
        if ($upgradeId > 0) {
            $data['upgrade_id'] = $upgradeId;
        }
        for ($i = 1; $i <= 24; $i++) {
            $f = WhiteLabelServices_ConfigOptionFieldName($i);
            $data[$f] = $params[$f] ?? '';
        }

        // Delegate canonical deduplication (by upgrade_id / order_id / unnumbered merge) to addUpgradeTask
        $added = WLSTokenManager::addUpgradeTask($serviceId, $orderId, 'upgrade', $data);
        if (!$added) {
            WLS_debugLog("ChangePackage - Failed to add upgrade task for service " . $serviceId);
            return 'Failed to create upgrade task';
        }

        WLS_debugLog("ChangePackage - Upgrade task processed for service " . $serviceId . ", order " . $orderId . ", upgrade " . $upgradeId . ", package " . $newPid);
        return 'success';
    } catch (Throwable $e) {
        WLS_debugLog("ChangePackage Error: " . $e->getMessage());
        return $e->getMessage();
    }
}

 



function WhiteLabelServices_SyncVMData(array $params) {
    try {
        $serviceId = $params['serviceid'];
        WLS_debugLog("Debug - SyncVMData called for service: " . $serviceId);
        
         
        $result = WhiteLabelServices_SyncVMFromAPI($params);
        
        if (isset($result['error'])) {
            WLS_debugLog("SyncVMData Error: " . $result['error']);
            return $result['error'];
        }
        
        WLS_debugLog("SyncVMData Success - Service: " . $serviceId);
        return 'success';
        
    } catch (Throwable $e) {
        WLS_debugLog("SyncVMData Error: " . $e->getMessage());
        return $e->getMessage();
    }
}

function WhiteLabelServices_AdminServicesTabFields($params) {
    try {
        $serviceId = (int) $params['serviceid'];
        $e = function ($val) {
            return htmlspecialchars((string) ($val ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        };
        
        $vmInfo = WLSTokenManager::getVPSDetails($serviceId);

        if (!$vmInfo) {
            return [
                'VM Information' => '<div class="alert alert-warning">No VM information found.</div>'
            ];
        }

         
        $vmInterfaces = json_decode($vmInfo->vm_interfaces, true) ?: [];
        $vmStorage = json_decode($vmInfo->vm_storage, true) ?: [];
        $vmResources = json_decode($vmInfo->vm_resources, true) ?: [];
        $vmBandwidth = json_decode($vmInfo->vm_bandwidth, true) ?: [];
        
         
        $dataReceivedBytes = isset($vmBandwidth['data_received']) ? intval($vmBandwidth['data_received']) : 0;
        $dataSentBytes = isset($vmBandwidth['data_sent']) ? intval($vmBandwidth['data_sent']) : 0;
        $totalTrafficBytes = $dataReceivedBytes + $dataSentBytes;
        
        $dataReceived = formatBytes($dataReceivedBytes);
        $dataSent = formatBytes($dataSentBytes);
        $totalTraffic = formatBytes($totalTrafficBytes);
        
         
        $trafficLimitBytes = 4398046511104;
        $isOverLimit = $totalTrafficBytes > $trafficLimitBytes;
        $trafficWarning = '';

         
                $statusClass = '';
        switch ($vmInfo->vm_status) {
            case 'running':
                $statusClass = 'success';
                                break;
            case 'stopped':
                $statusClass = 'danger';
                                break;
            case 'pending':
                    case 'provisioning':
                $statusClass = 'warning';
                        break;
                default:
                $statusClass = 'info';
        }

         
        $uptime = '';
        if (isset($vmResources['uptime'])) {
            $uptimeSeconds = intval($vmResources['uptime']);
            $days = floor($uptimeSeconds / 86400);
            $hours = floor(($uptimeSeconds % 86400) / 3600);
            $minutes = floor(($uptimeSeconds % 3600) / 60);
            
            if ($days > 0) $uptime .= $days . ' days ';
            if ($hours > 0) $uptime .= $hours . ' hours ';
            if ($minutes > 0) $uptime .= $minutes . ' minutes';
            
            if (empty($uptime)) $uptime = 'Just started';
        } else {
            $uptime = 'N/A';
        }

         
        $template = strtolower($vmInfo->template ?? '');
        if (strpos($template, 'windows') !== false) {
            $displayUsername = 'administrator';
        } elseif (strpos($template, 'mikrotik') !== false) {
            $displayUsername = 'admin';
        } else {
            $displayUsername = 'root';
        }

         
        $pwdHiddenId = 'pwd-hidden-' . $serviceId;
        $pwdVisibleId = 'pwd-visible-' . $serviceId;
        
         
        $output = '
        <style>
             
            #btnChange_Password { display: none !important; }
            
            .vm-box {
                background: #fff;
                border: 1px solid #ddd;
                border-radius: 4px;
                padding: 20px;
                margin-bottom: 20px;
            }
            .vm-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-bottom: 20px;
                padding-bottom: 15px;
                border-bottom: 1px solid #eee;
            }
            .vm-status {
                padding: 8px 15px;
                border-radius: 4px;
                font-weight: bold;
                text-transform: uppercase;
            }
            .vm-controls {
                margin: 20px 0;
                padding: 15px;
                background: #f8f9fa;
                border-radius: 4px;
            }
            .vm-controls button {
                margin-right: 10px;
                margin-bottom: 10px;
            }
            .vm-info-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
                gap: 20px;
            }
            .vm-info-item {
                padding: 10px;
                background: #f8f9fa;
                border-radius: 4px;
            }
            .vm-info-label {
                font-weight: bold;
                color: #666;
                margin-bottom: 5px;
            }
            .vm-info-value {
                color: #333;
            }
            .vm-refresh {
                margin-left: auto;
            }
            .password-toggle {
                background: none;
                border: none;
                color: #666;
                cursor: pointer;
                padding: 0 5px;
            }
            .password-toggle:hover {
                color: #333;
            }
        </style>
        
        <div class="vm-box">
            <div class="vm-header">
                <h3>
                    <i class="fas fa-server"></i> 
                    VM Information
                    <span class="label label-' . $e($statusClass) . ' vm-status">' . $e(ucfirst((string) ($vmInfo->vm_status ?? ''))) . '</span>
                </h3>
            </div>
        
            <div class="vm-info-grid">
                <div class="vm-info-item">
                    <div class="vm-info-label">WLS Product ID</div>
                    <div class="vm-info-value">' . $e($vmInfo->wls_service_id ?? '') . '</div>
                </div>
                <div class="vm-info-item">
                    <div class="vm-info-label">Main IPv4</div>
                    <div class="vm-info-value">' . $e($vmInfo->ipv4 ?? '') . '</div>
                </div>
                <div class="vm-info-item">
                    <div class="vm-info-label">Main IPv6</div>
                    <div class="vm-info-value">' . (!empty($vmInfo->ipv6) ? $e($vmInfo->ipv6) : 'Not Assigned') . '</div>
                </div>
                <div class="vm-info-item">
                    <div class="vm-info-label">MAC Address</div>
                    <div class="vm-info-value">' . $e($vmInfo->mac_address ?? '') . '</div>
                </div>
                <div class="vm-info-item">
                    <div class="vm-info-label">Template</div>
                    <div class="vm-info-value">' . $e($vmInfo->template ?? '') . '</div>
                </div>
                <div class="vm-info-item">
                    <div class="vm-info-label">Uptime</div>
                    <div class="vm-info-value">' . $e($uptime) . '</div>
                </div>
                <div class="vm-info-item">
                    <div class="vm-info-label">Username</div>
                    <div class="vm-info-value">' . $e($displayUsername) . '</div>
                </div>
                <div class="vm-info-item">
                    <div class="vm-info-label">Password</div>
                    <div class="vm-info-value">
                        <span id="' . $e($pwdHiddenId) . '">••••••••</span>
                        <span id="' . $e($pwdVisibleId) . '" style="display:none">' . $e($vmInfo->password ?? '') . '</span>
                        <button type="button" class="password-toggle" onclick="togglePassword(\'' . $serviceId . '\', event)">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="vm-info-item">
                    <div class="vm-info-label">CPU Cores</div>
                    <div class="vm-info-value">' . $e($vmInfo->cores ?? '') . '</div>
                </div>
                <div class="vm-info-item">
                    <div class="vm-info-label">Memory</div>
                    <div class="vm-info-value">' . $e($vmInfo->memory ?? '') . ' MB</div>
                </div>
                <div class="vm-info-item">
                    <div class="vm-info-label">Disk</div>
                    <div class="vm-info-value">' . $e($vmInfo->disk ?? '') . ' GB</div>
                </div>
                <div class="vm-info-item" style="grid-column: span 3;">
                    <div class="vm-info-label">Network Traffic</div>
                    <div class="vm-info-value" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px;">
                        <div>
                            <small style="color: #666;">Downloaded</small><br>
                            <strong style="color: #28a745;"><i class="fas fa-arrow-down"></i> ' . $dataReceived . '</strong>
                        </div>
                        <div>
                            <small style="color: #666;">Uploaded</small><br>
                            <strong style="color: #dc3545;"><i class="fas fa-arrow-up"></i> ' . $dataSent . '</strong>
                        </div>
                        <div>
                            <small style="color: #666;">Total Traffic</small><br>
                            <strong style="color: ' . ($isOverLimit ? '#dc3545' : '#007bff') . ';"><i class="fas fa-exchange-alt"></i> ' . $totalTraffic . ' ' . ($isOverLimit ? '<i class="fas fa-exclamation-triangle" style="color:#dc3545;" title="Traffic limit exceeded"></i>' : '') . '</strong>
                        </div>
                    </div>
                    ' . ($isOverLimit ? '
                    <div style="margin-top: 15px; padding: 12px 15px; background: linear-gradient(135deg, #fff5f5 0%, #fed7d7 100%); border: 1px solid #feb2b2; border-radius: 6px; border-left: 4px solid #dc3545;">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <i class="fas fa-exclamation-triangle" style="color: #dc3545; font-size: 1.2rem;"></i>
                            <div>
                                <strong style="color: #c53030;">Fair-Use Traffic Warning (&gt; 4 TB)</strong>
                                <p style="margin: 5px 0 0 0; color: #742a2a; font-size: 0.9rem;">
                                    Total monthly traffic has exceeded 4 TB. Network port rate limiting may apply under fair-use policy.
                                </p>
                            </div>
                        </div>
                    </div>' : '') . '
                </div>
            </div>';

        // Recent Service Action Audit Log (Last 5) + Order Manager deep link + Live VM Performance Telemetry
        $sysUrlTab = rtrim((string) Capsule::table('tblconfiguration')->where('setting', 'SystemURL')->value('value'), '/');
        $omTabUrl = $sysUrlTab . '/modules/servers/WhiteLabelServices/admin/order_manager.php';
        $wlsAdminCsrf = '';
        $bootstrapFile = __DIR__ . '/admin/includes/wls_bootstrap.php';
        if (is_file($bootstrapFile)) {
            require_once $bootstrapFile;
            if (function_exists('wls_admin_csrf_token')) {
                $wlsAdminCsrf = wls_admin_csrf_token();
            }
        }
        $metricsChartJsUrl = $sysUrlTab . '/modules/servers/WhiteLabelServices/assets/wls-metrics-charts.js?v=1.0.0';
        $metricsAjaxUrl = $sysUrlTab . '/modules/servers/WhiteLabelServices/admin/ajax/vm_metrics.php';
        $hasLiveVm = !empty($vmInfo->wls_vm_id) && !empty($vmInfo->wls_service_id);

        $telemetryHtml = '';
        if ($hasLiveVm) {
            $telemetryHtml = '
            <style>
                .wls-adm-perf { margin-top: 16px; border: 1px solid #e2e8f0; border-radius: 12px; background: #ffffff; overflow: hidden; box-shadow: 0 4px 16px -10px rgba(15,23,42,0.12); }
                .wls-adm-perf-head { display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; padding:14px 18px; background:#f8fafc; border-bottom:1px solid #e2e8f0; }
                .wls-adm-perf-title { display:flex; align-items:center; gap:10px; font-size:14px; font-weight:700; color:#0f172a; }
                .wls-adm-perf-icon { width:32px; height:32px; border-radius:8px; background:linear-gradient(135deg,#6366f1,#8b5cf6); color:#fff; display:inline-flex; align-items:center; justify-content:center; font-size:13px; }
                .wls-adm-perf-body { padding:16px 18px; }
                .wls-adm-perf .wls-tf-pills { display:inline-flex; padding:2px; border-radius:8px; background:#e2e8f0; gap:2px; }
                .wls-adm-perf .wls-tf-pill { border:0; background:transparent; color:#475569; font-size:11px; font-weight:600; padding:5px 9px; border-radius:6px; cursor:pointer; }
                .wls-adm-perf .wls-tf-pill.active { background:#ffffff; color:#4f46e5; box-shadow:0 1px 4px rgba(15,23,42,0.10); }
                .wls-adm-perf .wls-metrics-kpis { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px; margin-bottom:14px; }
                .wls-adm-perf .wls-mkpi-card { background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:12px 14px; }
                .wls-adm-perf .wls-mkpi-head { display:flex; align-items:center; justify-content:space-between; margin-bottom:6px; }
                .wls-adm-perf .wls-mkpi-label { font-size:11px; font-weight:700; text-transform:uppercase; color:#64748b; display:inline-flex; align-items:center; gap:5px; }
                .wls-adm-perf .wls-mkpi-pill { font-size:10px; font-weight:700; padding:2px 7px; border-radius:999px; background:#e2e8f0; color:#334155; }
                .wls-adm-perf .wls-mkpi-val { font-size:18px; font-weight:800; color:#0f172a; line-height:1.25; font-variant-numeric:tabular-nums; }
                .wls-adm-perf .wls-mkpi-unit { font-size:12px; font-weight:600; color:#64748b; }
                .wls-adm-perf .wls-mkpi-bar { height:5px; border-radius:999px; background:#e2e8f0; overflow:hidden; margin:8px 0 6px; }
                .wls-adm-perf .wls-mkpi-bar-fill { height:100%; border-radius:999px; }
                .wls-adm-perf .wls-mkpi-sub { font-size:11px; color:#64748b; font-variant-numeric:tabular-nums; }
                .wls-adm-perf .wls-metrics-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:14px; }
                .wls-adm-perf .wls-chart-card { background:#ffffff; border:1px solid #e2e8f0; border-radius:11px; padding:14px; }
                .wls-adm-perf .wls-chart-card-head { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px; margin-bottom:10px; }
                .wls-adm-perf .wls-chart-title { display:inline-flex; align-items:center; gap:7px; font-size:13px; font-weight:700; color:#0f172a; }
                .wls-adm-perf .wls-chart-dot { width:8px; height:8px; border-radius:50%; display:inline-block; }
                .wls-adm-perf .wls-chart-legend { display:inline-flex; gap:10px; font-size:11px; color:#64748b; font-variant-numeric:tabular-nums; }
                .wls-adm-perf .wls-chart-canvas-wrap { position:relative; width:100%; min-height:195px; }
                .wls-adm-perf .wls-chart-tooltip { position:absolute; pointer-events:none; z-index:30; padding:8px 11px; border-radius:9px; border:1px solid rgba(255,255,255,0.14); min-width:150px; box-shadow:0 12px 24px -8px rgba(15,23,42,0.45); }
                @media (max-width: 1100px) { .wls-adm-perf .wls-metrics-kpis { grid-template-columns:repeat(2,minmax(0,1fr)); } .wls-adm-perf .wls-metrics-grid { grid-template-columns:1fr; } }
            </style>
            <div class="wls-adm-perf" id="wlsAdmPerfCard-' . $serviceId . '">
                <div class="wls-adm-perf-head">
                    <div class="wls-adm-perf-title">
                        <span class="wls-adm-perf-icon"><i class="fas fa-chart-area"></i></span>
                        <span>Live VM Performance Telemetry</span>
                        <span id="wlsAdmPerfMeta-' . $serviceId . '" class="label label-info" style="display:none;font-weight:600;"></span>
                    </div>
                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                        <div class="wls-tf-pills" id="wlsAdmTf-' . $serviceId . '">
                            <button type="button" class="wls-tf-pill active" data-tf="hour" onclick="wlsAdmSetTf(' . $serviceId . ',\'hour\')">1H</button>
                            <button type="button" class="wls-tf-pill" data-tf="day" onclick="wlsAdmSetTf(' . $serviceId . ',\'day\')">24H</button>
                            <button type="button" class="wls-tf-pill" data-tf="week" onclick="wlsAdmSetTf(' . $serviceId . ',\'week\')">7D</button>
                            <button type="button" class="wls-tf-pill" data-tf="month" onclick="wlsAdmSetTf(' . $serviceId . ',\'month\')">30D</button>
                            <button type="button" class="wls-tf-pill" data-tf="year" onclick="wlsAdmSetTf(' . $serviceId . ',\'year\')">1Y</button>
                        </div>
                        <div class="wls-tf-pills" id="wlsAdmCf-' . $serviceId . '">
                            <button type="button" class="wls-tf-pill active" data-cf="AVERAGE" onclick="wlsAdmSetCf(' . $serviceId . ',\'AVERAGE\')">Avg</button>
                            <button type="button" class="wls-tf-pill" data-cf="MAX" onclick="wlsAdmSetCf(' . $serviceId . ',\'MAX\')">Peak</button>
                        </div>
                        <button type="button" class="btn btn-default btn-xs" id="wlsAdmPerfBtn-' . $serviceId . '" onclick="wlsAdmLoadMetrics(' . $serviceId . ', true)">
                            <i class="fas fa-sync-alt"></i> Refresh
                        </button>
                    </div>
                </div>
                <div class="wls-adm-perf-body" id="wlsAdmPerfBody-' . $serviceId . '">
                    <div style="text-align:center;padding:34px 12px;color:#64748b;">
                        <i class="fas fa-spinner fa-spin" style="font-size:18px;color:#6366f1;"></i>
                        <div style="margin-top:8px;font-size:12px;">Loading live hypervisor telemetry...</div>
                    </div>
                </div>
            </div>';
        }

        $auditRows = class_exists('WlsAuditLog') ? WlsAuditLog::recentForService((int) $params['serviceid'], 5) : [];
        $auditHtml = '';
        if (!empty($auditRows)) {
            $auditHtml .= '<div style="margin-top:14px;padding:12px 14px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:6px;">';
            $auditHtml .= '<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">'
                . '<strong style="font-size:12px;color:#334155;"><i class="fas fa-history"></i> Recent WLS Audit Log (Last 5)</strong>'
                . '<a href="' . $e($omTabUrl) . '" target="_blank" rel="noopener noreferrer" class="btn btn-default btn-xs"><i class="fas fa-exchange-alt"></i> Open Order Manager</a>'
                . '</div>';
            foreach ($auditRows as $al) {
                $stBadge = ($al['status'] === 'error')
                    ? '<span class="label label-danger">ERR</span>'
                    : '<span class="label label-success">OK</span>';
                $auditHtml .= '<div style="font-size:12px;padding:4px 0;border-top:1px solid #e2e8f0;display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;">'
                    . '<span>' . $stBadge . ' <strong>' . $e($al['action']) . '</strong> — ' . $e($al['detail']) . '</span>'
                    . '<span style="color:#64748b;">' . $e($al['actor_label'] . ' · ' . $al['created_at']) . '</span>'
                    . '</div>';
            }
            $auditHtml .= '</div>';
        } else {
            $auditHtml = '<div style="margin-top:12px;"><a href="' . $e($omTabUrl) . '" target="_blank" rel="noopener noreferrer" class="btn btn-default btn-xs"><i class="fas fa-exchange-alt"></i> Open in WLS Order Manager</a></div>';
        }
        $output .= $telemetryHtml . $auditHtml . '
        </div>

        <script src="' . $e($metricsChartJsUrl) . '"></script>
        <script>
        var wlsAdminTabCsrf = ' . json_encode($wlsAdminCsrf) . ';
        var wlsAdminMetricsUrl = ' . json_encode($metricsAjaxUrl) . ';
        var wlsAdmTfState = "hour";
        var wlsAdmCfState = "AVERAGE";

        function wlsAdmSetTf(sid, tf) {
            wlsAdmTfState = tf;
            var wrap = document.getElementById("wlsAdmTf-" + sid);
            if (wrap) {
                wrap.querySelectorAll(".wls-tf-pill").forEach(function(b) {
                    b.classList.toggle("active", b.getAttribute("data-tf") === tf);
                });
            }
            wlsAdmLoadMetrics(sid, true);
        }

        function wlsAdmSetCf(sid, cf) {
            wlsAdmCfState = cf;
            var wrap = document.getElementById("wlsAdmCf-" + sid);
            if (wrap) {
                wrap.querySelectorAll(".wls-tf-pill").forEach(function(b) {
                    b.classList.toggle("active", b.getAttribute("data-cf") === cf);
                });
            }
            wlsAdmLoadMetrics(sid, true);
        }

        function wlsAdmLoadMetrics(sid, showSpinner) {
            var body = document.getElementById("wlsAdmPerfBody-" + sid);
            if (!body) return;
            var btn = document.getElementById("wlsAdmPerfBtn-" + sid);
            if (btn) {
                btn.disabled = true;
                var ic = btn.querySelector("i");
                if (ic) ic.className = "fas fa-sync-alt fa-spin";
            }
            if (showSpinner) {
                body.innerHTML = "<div style=\"text-align:center;padding:34px 12px;color:#64748b;\"><i class=\"fas fa-spinner fa-spin\" style=\"font-size:18px;color:#6366f1;\"></i></div>";
            }
            var xhr = new XMLHttpRequest();
            xhr.open("POST", wlsAdminMetricsUrl, true);
            xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
            xhr.setRequestHeader("X-Requested-With", "XMLHttpRequest");
            xhr.setRequestHeader("X-CSRF-Token", wlsAdminTabCsrf);
            xhr.onreadystatechange = function() {
                if (xhr.readyState !== 4) return;
                if (btn) {
                    btn.disabled = false;
                    var ic2 = btn.querySelector("i");
                    if (ic2) ic2.className = "fas fa-sync-alt";
                }
                if (xhr.status === 200) {
                    try {
                        var res = JSON.parse(xhr.responseText);
                        if (res && res.status === "success" && res.data && window.WlsMetricsCharts) {
                            var meta = res.data.admin_meta || null;
                            var badge = document.getElementById("wlsAdmPerfMeta-" + sid);
                            if (badge && meta && meta.node) {
                                badge.textContent = (meta.cluster_id ? (meta.cluster_id + " / ") : "") + meta.node + " · " + (meta.vm_type || "qemu").toUpperCase() + " #" + meta.vmid;
                                badge.style.display = "inline-block";
                            }
                            window.WlsMetricsCharts.renderDashboard(body, res.data, { theme: "light" });
                            return;
                        }
                        body.innerHTML = "<div class=\"alert alert-warning\" style=\"margin:0;\">" + ((res && res.message) ? res.message.replace(/</g, "&lt;") : "Telemetry unavailable") + "</div>";
                        return;
                    } catch (e) {}
                }
                body.innerHTML = "<div class=\"alert alert-danger\" style=\"margin:0;\">Could not connect to telemetry endpoint.</div>";
            };
            xhr.send("service_id=" + encodeURIComponent(sid) + "&timeframe=" + encodeURIComponent(wlsAdmTfState) + "&cf=" + encodeURIComponent(wlsAdmCfState) + "&token=" + encodeURIComponent(wlsAdminTabCsrf));
        }

        if (document.getElementById("wlsAdmPerfBody-' . $serviceId . '")) {
            setTimeout(function() { wlsAdmLoadMetrics(' . $serviceId . ', false); }, 150);
        }

        function refreshVMInfo(serviceId) {
            var refreshBtn = document.querySelector(".vm-refresh i");
            if (refreshBtn) refreshBtn.className = "fas fa-sync-alt fa-spin";
            var omEndpoint = ' . json_encode($sysUrlTab . '/modules/servers/WhiteLabelServices/admin/ajax/order_manager.php') . ';
            WHMCS.http.jqClient.post(omEndpoint, {
                action: "sync_vm",
                service_id: serviceId,
                token: wlsAdminTabCsrf
            }, function(data) {
                if (data && data.status === "success") {
                    window.location.reload();
                } else {
                    alert("Error: " + ((data && data.message) ? data.message : "Sync failed"));
                    if (refreshBtn) refreshBtn.className = "fas fa-sync-alt";
                }
            }, "json").fail(function() {
                alert("Connection error occurred");
                if (refreshBtn) refreshBtn.className = "fas fa-sync-alt";
            });
        }
        </script>';

        return [
            'VM Information' => $output
        ];
        
    } catch (Throwable $e) {
        return [
            'VM Information' => '<div class="alert alert-danger">Error: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</div>'
        ];
    }
}

 
function WhiteLabelServices_CreateConfigurableOptions($productId, $formConfig) {
    try {
        WLS_debugLog("Debug - Creating configurable options for product: " . $productId);
        
         
        $existingLinks = Capsule::table('tblproductconfiglinks')
            ->where('pid', $productId)
            ->get();

        // Unlink ONLY this product first so shared groups linked to other products are NEVER wiped.
        Capsule::table('tblproductconfiglinks')
            ->where('pid', $productId)
            ->delete();

        foreach ($existingLinks as $link) {
            $otherLinks = Capsule::table('tblproductconfiglinks')
                ->where('gid', $link->gid)
                ->count();
            if ($otherLinks > 0) {
                WLS_debugLog("Debug - Preserving shared config group ID " . $link->gid . " (linked to " . $otherLinks . " other product(s))");
                continue;
            }

            $optionIds = Capsule::table('tblproductconfigoptions')
                ->where('gid', $link->gid)
                ->pluck('id');
            $optIdArr = is_array($optionIds) ? $optionIds : (method_exists($optionIds, 'all') ? $optionIds->all() : []);

            if (!empty($optIdArr)) {
                $subIds = Capsule::table('tblproductconfigoptionssub')
                    ->whereIn('configid', $optIdArr)
                    ->pluck('id');
                $subIdArr = is_array($subIds) ? $subIds : (method_exists($subIds, 'all') ? $subIds->all() : []);

                // Delete tblpricing BEFORE tblproductconfigoptionssub so relids are still known (no orphan pricing rows).
                if (!empty($subIdArr)) {
                    Capsule::table('tblpricing')
                        ->where('type', 'configoptions')
                        ->whereIn('relid', $subIdArr)
                        ->delete();
                }

                Capsule::table('tblproductconfigoptionssub')
                    ->whereIn('configid', $optIdArr)
                    ->delete();
            }

            Capsule::table('tblproductconfigoptions')
                ->where('gid', $link->gid)
                ->delete();

            Capsule::table('tblproductconfiggroups')
                ->where('id', $link->gid)
                ->delete();
        }

        WLS_debugLog("Debug - Cleared existing unshared configurable options");

        // Precompute margin & currency FX rates once (base prices from API are USD).
        $marginPct = (float) WhiteLabelServices_getModuleSetting('default_margin', '25');
        if ($marginPct < 0) {
            $marginPct = 0.0;
        }
        $currencies = Capsule::table('tblcurrencies')->get();
        $defaultCurrCode = 'USD';
        $usdRate = null;
        foreach ($currencies as $c) {
            $code = strtoupper(trim((string) ($c->code ?? '')));
            if ($code === 'TL') $code = 'TRY';
            if (!empty($c->default)) {
                $defaultCurrCode = $code !== '' ? $code : 'USD';
            }
            if ($code === 'USD' && (float) ($c->rate ?? 0) > 0) {
                $usdRate = (float) $c->rate;
            }
        }
        $hasUsdCurrency = ($usdRate !== null || $defaultCurrCode === 'USD');
        if ($usdRate === null) {
            $usdRate = 1.0;
        }
        $insertConfigPricing = function ($subId, $usdCost) use ($currencies, $usdRate, $marginPct, $hasUsdCurrency, $productId) {
            if (!$hasUsdCurrency) {
                WLS_debugLog("CreateConfigurableOptions - Skipped tblpricing insert for sub #{$subId} (product #{$productId}): USD currency is missing from tblcurrencies.");
                return;
            }
            $marginMult = 1.0 + ($marginPct / 100.0);
            foreach ($currencies as $currency) {
                $curRate = (float) ($currency->rate ?? 1.0);
                if ($curRate <= 0) {
                    $curRate = 1.0;
                }
                // Round ONLY after margin AND FX conversion
                $converted = round(max(0.0, (float) $usdCost) * $marginMult * ($curRate / $usdRate), 2);
                Capsule::table('tblpricing')->insert([
                    'type' => 'configoptions',
                    'currency' => $currency->id,
                    'relid' => $subId,
                    'msetupfee' => 0,
                    'qsetupfee' => 0,
                    'ssetupfee' => 0,
                    'asetupfee' => 0,
                    'bsetupfee' => 0,
                    'tsetupfee' => 0,
                    'monthly' => $converted,
                    'quarterly' => round($converted * 3, 2),
                    'semiannually' => round($converted * 6, 2),
                    'annually' => round($converted * 12, 2),
                    'biennially' => round($converted * 24, 2),
                    'triennially' => round($converted * 36, 2)
                ]);
            }
        };
        
        $groupOrder = 1;
        
        foreach ($formConfig as $formId => $form) {
             
            $hasPaidOptions = false;
            if (isset($form['items'])) {
                foreach ($form['items'] as $item) {
                    if ($item['unit_price'] > 0) {
                        $hasPaidOptions = true;
                    break;
                    }
                }
            }
            
            if (!$hasPaidOptions) {
                continue;  
            }
            
            WLS_debugLog("Debug - Processing paid form for configurable options: " . $form['title']);

             
            $groupId = Capsule::table('tblproductconfiggroups')->insertGetId([
                'name' => $form['title'],
                'description' => $form['title']
            ]);
            
             
            Capsule::table('tblproductconfiglinks')->insert([
                'gid' => $groupId,
                'pid' => $productId
            ]);
            
            WLS_debugLog("Debug - Created config group: " . $form['title'] . " (ID: " . $groupId . ")");
            
            $formVariable = $form['variable'] ?? ($form['metadata']['variable'] ?? '');
            $qtyMin = 0;
            $qtyMax = 0;
            if (($form['type'] ?? '') === 'slider' && $formVariable === 'ipamlimit') {
                $qtyMin = 1;
            }

             
            $optionId = Capsule::table('tblproductconfigoptions')->insertGetId([
                'gid' => $groupId,
                'optionname' => $form['title'],
                'optiontype' => 1,  
                'qtyminimum' => $qtyMin,
                'qtymaximum' => $qtyMax,
                'order' => 1,
                'hidden' => 0
            ]);
            
            WLS_debugLog("Debug - Created config option: " . $form['title'] . " (ID: " . $optionId . ")");
            
             
            $subOrder = 1;
            
             
            switch ($form['type']) {
                case 'slider':
                     
                    if (isset($form['items']) && count($form['items']) > 0) {
                        $item = reset($form['items']);
                        $unitPrice = (float) ($item['unit_price'] ?? 0);

                        $min = 0;
                        $max = 10;
                        $step = 1;
                        $unit = ' Option';

                        switch ($formVariable) {
                            case 'ipamlimit':
                                $min = 1; $max = 3; $unit = ' IP';
                                break;
                            case 'additional_storage':
                                $min = 0; $max = 250; $step = 25; $unit = ' GB';
                                break;
                            case 'backuplimit':
                                $min = 0; $max = 30; $unit = ' Backup';
                                break;
                            case 'snapshot_limit':
                                $min = 0; $max = 10; $unit = ' Snapshot';
                                break;
                        }

                        // Honor explicit API-supplied slider range metadata when present
                        $cfgMeta = is_array($form['config'] ?? null) ? $form['config'] : (is_array($form['metadata'] ?? null) ? $form['metadata'] : []);
                        if (isset($cfgMeta['min']) && is_numeric($cfgMeta['min'])) {
                            $min = (int) $cfgMeta['min'];
                        }
                        if (isset($cfgMeta['max']) && is_numeric($cfgMeta['max']) && (int) $cfgMeta['max'] >= $min) {
                            $max = (int) $cfgMeta['max'];
                        }
                        if (isset($cfgMeta['step']) && is_numeric($cfgMeta['step']) && (int) $cfgMeta['step'] > 0) {
                            $step = (int) $cfgMeta['step'];
                        }

                        for ($i = $min; $i <= $max; $i += $step) {
                            $price = ($formVariable === 'ipamlimit')
                                ? (($i <= 1) ? 0 : ($i - 1) * $unitPrice)
                                : (($i == 0) ? 0 : $i * $unitPrice);

                            $subId = Capsule::table('tblproductconfigoptionssub')->insertGetId([
                                'configid' => $optionId,
                                'optionname' => $i . $unit,
                                'sortorder' => $subOrder++,
                                'hidden' => 0
                            ]);

                            $insertConfigPricing($subId, $price);
                        }
                    }
                    break;
                    
                case 'multicheckbox':
                     
                    if (isset($form['items'])) {
                         
                        $noneSubId = Capsule::table('tblproductconfigoptionssub')->insertGetId([
                            'configid' => $optionId,
                            'optionname' => 'None',
                            'sortorder' => $subOrder++,
                            'hidden' => 0
                        ]);

                        $insertConfigPricing($noneSubId, 0.0);

                        foreach ($form['items'] as $item) {
                            $subId = Capsule::table('tblproductconfigoptionssub')->insertGetId([
                                'configid' => $optionId,
                                'optionname' => $item['title'],
                                'sortorder' => $subOrder++,
                                'hidden' => 0
                            ]);

                            $insertConfigPricing($subId, (float) ($item['unit_price'] ?? 0));
                        }
                    }
                    break;
            }
        }
        
        WLS_debugLog("Debug - Configurable options created successfully");
        return true;
        
    } catch (Throwable $e) {
        WLS_debugLog("Error creating configurable options: " . $e->getMessage());
        return false;
    }
}

 
function WhiteLabelServices_UpdateConfigurableOptionsPricing($productId, $formConfig) {
    try {
        WLS_debugLog("Debug - Updating configurable options pricing for product: " . $productId);
        
         
        $links = Capsule::table('tblproductconfiglinks')
            ->where('pid', $productId)
            ->get();
            
        foreach ($links as $link) {
            $group = Capsule::table('tblproductconfiggroups')
                ->where('id', $link->gid)
                ->first();
                
            if (!$group) continue;

            // Match either by legacy per-form group name OR per-option optionname (catalog-imported "$productName Options" groups)
            $groupMatchingForm = null;
            foreach ($formConfig as $form) {
                if (isset($form['title']) && strcasecmp(trim((string) $form['title']), trim((string) $group->name)) === 0) {
                    $groupMatchingForm = $form;
                    break;
                }
            }

            $options = Capsule::table('tblproductconfigoptions')
                ->where('gid', $link->gid)
                ->get();
                
            foreach ($options as $option) {
                $matchingForm = $groupMatchingForm;
                if (!$matchingForm) {
                    $optClean = trim((string) preg_replace('/\s*\([^)]*(?:included|dahil)[^)]*\)\s*/i', '', (string) ($option->optionname ?? '')));
                    $optParts = explode('|', $optClean);
                    $optLabel = trim((string) end($optParts));
                    $optKey = trim((string) $optParts[0]);
                    foreach ($formConfig as $form) {
                        $fTitle = trim((string) ($form['title'] ?? ''));
                        $fVar = trim((string) ($form['metadata']['variable'] ?? $form['variable'] ?? ''));
                        if (
                            ($fTitle !== '' && (strcasecmp($fTitle, $optClean) === 0 || strcasecmp($fTitle, $optLabel) === 0 || strcasecmp($fTitle, $optKey) === 0))
                            || ($fVar !== '' && strcasecmp($fVar, $optKey) === 0)
                        ) {
                            $matchingForm = $form;
                            break;
                        }
                    }
                }
                if (!$matchingForm) continue;

                WLS_debugLog("Debug - Updating pricing for option: " . ($option->optionname ?? '') . " (group: " . $group->name . ")");

                $subOptions = Capsule::table('tblproductconfigoptionssub')
                    ->where('configid', $option->id)
                    ->get();
                    
                foreach ($subOptions as $subOption) {
                     
                    $newPrice = WhiteLabelServices_CalculateOptionPrice($matchingForm, $subOption->optionname);
                    
                    if ($newPrice !== null) {
                        $marginPct = (float) WhiteLabelServices_getModuleSetting('default_margin', '25');
                        if ($marginPct < 0) {
                            $marginPct = 0.0;
                        }
                        $currencies = Capsule::table('tblcurrencies')->get();
                        $defaultCurrCode = 'USD';
                        $usdRate = null;
                        foreach ($currencies as $c) {
                            $code = strtoupper(trim((string) ($c->code ?? '')));
                            if ($code === 'TL') $code = 'TRY';
                            if (!empty($c->default)) {
                                $defaultCurrCode = $code !== '' ? $code : 'USD';
                            }
                            if ($code === 'USD' && (float) ($c->rate ?? 0) > 0) {
                                $usdRate = (float) $c->rate;
                            }
                        }
                        if ($usdRate === null && $defaultCurrCode !== 'USD') {
                            WLS_debugLog("UpdateConfigurableOptionsPricing - Aborted for product #{$productId}: USD currency is missing from tblcurrencies (refusing 1:1 USD-to-{$defaultCurrCode} write).");
                            return false;
                        }
                        if ($usdRate === null) {
                            $usdRate = 1.0;
                        }
                        $marginMult = 1.0 + ($marginPct / 100.0);

                        foreach ($currencies as $currency) {
                            $curRate = (float) ($currency->rate ?? 1.0);
                            if ($curRate <= 0) {
                                $curRate = 1.0;
                            }
                            // Round ONLY after margin AND FX conversion
                            $converted = round((float) $newPrice * $marginMult * ($curRate / $usdRate), 2);
                            Capsule::table('tblpricing')
                                ->where('type', 'configoptions')
                                ->where('currency', $currency->id)
                                ->where('relid', $subOption->id)
                                ->update([
                                    'monthly' => $converted,
                                    'quarterly' => round($converted * 3, 2),
                                    'semiannually' => round($converted * 6, 2),
                                    'annually' => round($converted * 12, 2),
                                    'biennially' => round($converted * 24, 2),
                                    'triennially' => round($converted * 36, 2)
                                ]);
                        }

                        WLS_debugLog("Debug - Updated pricing for: " . $subOption->optionname . " (margin " . $marginPct . "%)");
                    }
                }
            }
        }
        
        WLS_debugLog("Debug - Pricing update completed for product: " . $productId);
        return true;
        
    } catch (Throwable $e) {
        WLS_debugLog("Error updating pricing: " . $e->getMessage());
        return false;
    }
}

 
function WhiteLabelServices_CalculateOptionPrice($form, $optionName) {
    try {
        $formVariable = $form['variable'] ?? ($form['metadata']['variable'] ?? '');
        
        switch ($form['type']) {
                case 'slider':
                 
                if (isset($form['items']) && count($form['items']) > 0) {
                    $item = reset($form['items']);  
                    $unitPrice = $item['unit_price'];
                    
                     
                    if (preg_match('/(\d+)/', $optionName, $matches)) {
                        $quantity = intval($matches[1]);
                        
                         
                        switch ($formVariable) {
                            case 'ipamlimit':
                                return ($quantity <= 1) ? 0 : ($quantity - 1) * $unitPrice;
                            case 'additional_storage':
                            case 'backuplimit':
                            case 'snapshot_limit':
                                return ($quantity == 0) ? 0 : $quantity * $unitPrice;
                        }
                    }
                    }
                    break;
                    
                case 'multicheckbox':
                 
                if ($optionName === 'None') {
                    return 0;
                }
                
                 
                if (isset($form['items'])) {
                    foreach ($form['items'] as $item) {
                        if (strpos($optionName, $item['title']) !== false) {
                            return $item['unit_price'];
                        }
                    }
                    }
                    break;
            }

        return null;  
        
    } catch (Throwable $e) {
        WLS_debugLog("Error calculating price: " . $e->getMessage());
        return null;
    }
}

 
function WhiteLabelServices_DailyPriceUpdate() {
    try {
        WLS_debugLog("Debug - Daily price update started");
        
         
        $products = Capsule::table('tblproducts')
            ->where('servertype', 'WhiteLabelServices')
            ->get();

        $updatedCount = 0;

        foreach ($products as $product) {
            if (!WhiteLabelServices_ProductHasWlsSetup($product)) {
                continue;
            }
            if (WhiteLabelServices_UpdateSingleProductPricing($product)) {
                $updatedCount++;
            }
        }
        
        WLS_debugLog("Debug - Daily price update completed. Updated " . $updatedCount . " products.");
        return $updatedCount;
        
    } catch (Throwable $e) {
        WLS_debugLog("Error in daily price update: " . $e->getMessage());
        return false;
    }
}

 
function WhiteLabelServices_UpdateSingleProductPricing($product) {
    try {
        $formConfig = WhiteLabelServices_DecodeFormConfigFromSource($product);
        if (!$formConfig) {
            return false;
        }
        
         
        $server = Capsule::table('tblservers')
            ->where('type', 'WhiteLabelServices')
            ->where('disabled', 0)
            ->orderBy('active', 'desc')
            ->first();
            
        if (!$server) return false;
        
        $params = [
            'serverid' => $server->id,
            'serverusername' => $server->username,
            'serverpassword' => decrypt($server->password)
        ];
        
        $token = WhiteLabelServices_getToken($params);
        if (!$token) return false;
        
        $apiProductId = WhiteLabelServices_ExtractProductId(WhiteLabelServices_ResolveWlsApiProductRaw($product));
        if (!$apiProductId) {
            return false;
        }
        
         
        $updatedFormConfig = WhiteLabelServices_FetchProductConfig($apiProductId, $token);
        if (!$updatedFormConfig) return false;
        
        $formCol = WhiteLabelServices_FormConfigStorageColumnName();
        Capsule::table('tblproducts')
            ->where('id', $product->id)
            ->update(array(
                $formCol => json_encode($updatedFormConfig),
            ));
            
         
        WhiteLabelServices_UpdateConfigurableOptionsPricing($product->id, $updatedFormConfig);
        
        WLS_debugLog("Debug - Updated pricing for product: " . $product->name . " (ID: " . $product->id . ")");
        return true;
        
    } catch (Throwable $e) {
        WLS_debugLog("Error updating single product pricing: " . $e->getMessage());
        return false;
    }
}

 
function WhiteLabelServices_FetchProductConfig($productId, $token) {
    try {
        $apiBaseUrl = WhiteLabelServices_getApiBaseUrl();
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $apiBaseUrl . "/api/order/" . $productId);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        WlsTelemetry::applyCurlHeaders($ch, [
            'Authorization: Bearer ' . $token
        ], 'portal_api');
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        if (defined('CURLPROTO_HTTPS')) { curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS); }

        curl_setopt($ch, CURLOPT_TIMEOUT, 30);  
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200) return false;
        
        $data = json_decode($response, true);
        if (!$data || !isset($data['product']['config']['forms'])) return false;
        
         
        $formConfig = [];
        foreach ($data['product']['config']['forms'] as $form) {
            $formConfig[$form['id']] = [
                'id' => $form['id'],
                'type' => $form['type'],
                'title' => $form['title'],
                'variable' => $form['metadata']['variable'] ?? '',
                'required' => $form['required'] ?? false,
                'sort_order' => $form['metadata']['sort_order'] ?? 0,
                'config' => isset($form['config']) && is_array($form['config']) ? $form['config'] : [],
                'items' => []
            ];
            
            if (isset($form['items']) && is_array($form['items'])) {
                foreach ($form['items'] as $item) {
                    $formConfig[$form['id']]['items'][$item['id']] = [
                        'id' => $item['id'],
                        'title' => $item['title'],
                        'value' => $item['value'] ?? null,
                        'price' => $item['price'] ?? 0,
                        'unit_price' => $item['unit_price'] ?? 0,
                        'selected' => $item['selected'] ?? false
                    ];
                }
            }
        }
        
        return $formConfig;
        
    } catch (Throwable $e) {
        WLS_debugLog("Error fetching product config: " . $e->getMessage());
        return false;
    }
}

 


function WhiteLabelServices_ApplyMappingToUpgradeResources(array &$resources, array $mapping, array $formConfig) {
    $formId = (string) ($mapping['form_id'] ?? '');
    $itemId = (string) ($mapping['item_id'] ?? '');
    if ($formId === '' || $itemId === '') {
        return;
    }

    $formType = '';
    foreach ($formConfig as $form) {
        if ((string) ($form['id'] ?? '') === $formId) {
            $formType = (string) ($form['type'] ?? '');
            break;
        }
    }

    if (in_array($formType, ['slider', 'qty', 'sliderinput'], true)) {
        $resources[$formId] = (string) (int) ($mapping['quantity'] ?? 1);
        return;
    }

    if ($formType === 'servicegroupselector') {
        $resources[$formId] = [$itemId => 'main'];
        return;
    }

    $qty = $mapping['quantity'] ?? 1;
    if (is_numeric($qty) && (int) $qty > 1) {
        $resources[$formId] = [$itemId => (string) (int) $qty];
        return;
    }

    $resources[$formId] = $itemId;
}

 


function WhiteLabelServices_BuildUpgradeResourcesFromParams(array $params, $packageProductId = null) {
    $source = $params;
    if ($packageProductId) {
        $product = Capsule::table('tblproducts')->where('id', (int) $packageProductId)->first();
        if ($product) {
            $source = WhiteLabelServices_ParamsMergeProductConfigOptions($product, $params);
        }
    }

    $formConfig = WhiteLabelServices_DecodeFormConfigFromSource($source);
    if (!$formConfig || !is_array($formConfig)) {
        // Live API fallback + auto-cache into product's wls_form_config column
        try {
            $wlsProdRaw = WhiteLabelServices_ResolveWlsApiProductRaw($source);
            $wlsProdId = WhiteLabelServices_ExtractProductId($wlsProdRaw);
            if ($wlsProdId) {
                $sp = function_exists('WhiteLabelServices_ensureConsoleParams')
                    ? WhiteLabelServices_ensureConsoleParams($source)
                    : $source;
                $liveToken = WLSTokenManager::getToken($sp);
                $liveBase = $liveToken ? rtrim(WhiteLabelServices_getApiBaseUrl($sp), '/') : '';
                $liveCfg = ($liveToken && $liveBase !== '')
                    ? WhiteLabelServices_FetchOrderProductConfig($liveBase, $liveToken, $wlsProdId)
                    : null;
                if (is_array($liveCfg) && !empty($liveCfg['product']['config']['forms']) && is_array($liveCfg['product']['config']['forms'])) {
                    $formsMap = [];
                    foreach ($liveCfg['product']['config']['forms'] as $k => $fItem) {
                        if (is_array($fItem) && isset($fItem['id'])) {
                            $formsMap[(string) $fItem['id']] = $fItem;
                        } else {
                            $formsMap[(string) $k] = $fItem;
                        }
                    }
                    $formConfig = $formsMap;
                    $targetPid = $packageProductId ? (int) $packageProductId : (int) ($source['packageid'] ?? $source['pid'] ?? 0);
                    $fcCol = WhiteLabelServices_FormConfigStorageColumnName();
                    if ($targetPid > 0 && $fcCol) {
                        $encodedFc = json_encode($formsMap, JSON_UNESCAPED_UNICODE);
                        if (is_string($encodedFc) && WhiteLabelServices_IsValidStoredFormConfigJsonString($encodedFc)) {
                            Capsule::table('tblproducts')->where('id', $targetPid)->update([$fcCol => $encodedFc]);
                        }
                    }
                }
            }
        } catch (Throwable $e) {
            WLS_debugLog('BuildUpgradeResources - Live formConfig fallback error: ' . $e->getMessage());
        }
    }
    if (!$formConfig || !is_array($formConfig)) {
        WLS_debugLog('BuildUpgradeResources - No form config for service ' . ($params['serviceid'] ?? '?'));
        return [];
    }

    $resources = [];

    if (!empty($params['customfields']) && is_array($params['customfields'])) {
        foreach ($params['customfields'] as $fieldName => $fieldValue) {
            if ($fieldValue === '' || $fieldValue === null) {
                continue;
            }
            $mapping = WhiteLabelServices_MapCustomFieldToItemId($formConfig, $fieldName, $fieldValue);
            if ($mapping) {
                WhiteLabelServices_ApplyMappingToUpgradeResources($resources, $mapping, $formConfig);
            }
        }
    }

    if (!empty($params['configoptions']) && is_array($params['configoptions'])) {
        foreach ($params['configoptions'] as $optionName => $selectedValue) {
            if ($selectedValue === '' || $selectedValue === null || $selectedValue === 'None') {
                continue;
            }

            $quantity = $selectedValue;
            if (preg_match('/(\d+)/', (string) $selectedValue, $matches)) {
                $quantity = (int) $matches[1];
            }

            $mapping = WhiteLabelServices_MapConfigurableOptionToItemId($formConfig, $optionName, $quantity, (string) $selectedValue);
            if ($mapping) {
                WhiteLabelServices_ApplyMappingToUpgradeResources($resources, $mapping, $formConfig);
            }
        }
    }

    WLS_debugLog('BuildUpgradeResources - service ' . ($params['serviceid'] ?? '?') . ': ' . json_encode($resources));
    return $resources;
}

 


function WhiteLabelServices_FetchLiveUpgradeMeta($apiBaseUrl, $token, $wlsServiceId, array $params = []) {
    $out = [
        'ok' => false,
        'allowed_packages' => [],
        'resources_by_id' => [],
    ];
    $sid = (int) $wlsServiceId;
    if ($sid <= 0 || !$token || $apiBaseUrl === '') {
        return $out;
    }
    try {
        $url = rtrim((string) $apiBaseUrl, '/') . '/api/service/' . $sid . '/upgrade';
        if (!empty($params)) {
            $resp = WhiteLabelServices_ApiRequestWithTokenRefresh($url, $token, $params, 'GET', null);
        } else {
            $resp = WhiteLabelServices_APIRequest($url, $token, 'GET', null, false, 'service_upgrade_meta');
        }
        if (!is_array($resp) || !empty($resp['error'])) {
            return $out;
        }
        $out['ok'] = true;
        if (isset($resp['package']) && is_array($resp['package'])) {
            foreach ($resp['package'] as $pkg) {
                if (is_array($pkg) && isset($pkg['id']) && (int) $pkg['id'] > 0) {
                    $out['allowed_packages'][] = (int) $pkg['id'];
                }
            }
        }
        if (isset($resp['resources']) && is_array($resp['resources'])) {
            foreach ($resp['resources'] as $res) {
                if (!is_array($res) || !isset($res['id'])) continue;
                $fid = (string) $res['id'];
                $out['resources_by_id'][$fid] = [
                    'id' => $fid,
                    'type' => (string) ($res['type'] ?? ''),
                    'min' => isset($res['min']) && is_numeric($res['min']) ? (int) $res['min'] : null,
                    'max' => isset($res['max']) && is_numeric($res['max']) ? (int) $res['max'] : null,
                    'current_value' => isset($res['current_value']) ? (string) $res['current_value'] : null,
                ];
            }
        }
    } catch (Throwable $e) {
        WLS_debugLog('FetchLiveUpgradeMeta warning for WLS #' . $sid . ': ' . $e->getMessage());
    }
    return $out;
}

function WhiteLabelServices_BuildServiceUpgradePostData($wlsServiceId, array $serviceParams, array $options = [], &$metaOut = null) {
    $metaOut = [
        'target_package_id' => null,
        'current_package_id' => null,
        'package_rejected_reason' => '',
    ];
    $packageProductId = isset($options['package_product_id']) ? (int) $options['package_product_id'] : 0;
    $billingCycle = $options['billing_cycle'] ?? ($serviceParams['billingcycle'] ?? '');
    $liveMeta = (isset($options['live_upgrade_meta']) && is_array($options['live_upgrade_meta']))
        ? $options['live_upgrade_meta']
        : null;

    if ($liveMeta === null && !empty($options['api_base']) && !empty($options['token'])) {
        $liveMeta = WhiteLabelServices_FetchLiveUpgradeMeta($options['api_base'], $options['token'], $wlsServiceId, $serviceParams);
    }

    $resources = WhiteLabelServices_BuildUpgradeResourcesFromParams(
        $serviceParams,
        $packageProductId > 0 ? $packageProductId : null
    );

    $targetPackageId = null;
    if (isset($options['wls_package_id']) && $options['wls_package_id'] !== null && $options['wls_package_id'] !== false && $options['wls_package_id'] !== '') {
        $targetPackageId = (int) $options['wls_package_id'];
    } elseif ($packageProductId > 0) {
        $product = Capsule::table('tblproducts')->where('id', $packageProductId)->first();
        if ($product) {
            $mappedPackage = WhiteLabelServices_ExtractProductId(WhiteLabelServices_ResolveWlsApiProductRaw($product));
            if ($mappedPackage) {
                $targetPackageId = (int) $mappedPackage;
            }
        }
    }

    $currentWlsPkg = (int) WhiteLabelServices_ExtractProductId(WhiteLabelServices_ResolveWlsApiProductRaw($serviceParams));
    $metaOut['target_package_id'] = $targetPackageId;
    $metaOut['current_package_id'] = $currentWlsPkg > 0 ? $currentWlsPkg : null;

    $includePackage = false;
    if ($targetPackageId && $targetPackageId > 0) {
        if ($liveMeta && !empty($liveMeta['ok'])) {
            // Only send 'package' when target package is an allowed DIFFERENT upgrade package
            // (upstream portal rejects sending the service's current package with 'invalid_package')
            $includePackage = in_array($targetPackageId, $liveMeta['allowed_packages'], true);
            if (!$includePackage && ($currentWlsPkg <= 0 || $targetPackageId !== $currentWlsPkg)) {
                $metaOut['package_rejected_reason'] = 'Target WLS package #' . $targetPackageId
                    . ' is not in allowed upgrade packages for service #' . (int) $wlsServiceId
                    . ' (allowed: ' . (empty($liveMeta['allowed_packages']) ? 'none' : implode(', ', $liveMeta['allowed_packages'])) . ')';
            }
        } else {
            // Fallback when live upgrade metadata is unreachable: only send 'package' if target != current package
            $includePackage = ($currentWlsPkg <= 0 || $targetPackageId !== $currentWlsPkg);
        }
    }

    // Reconcile resources against live WLS upgrade constraints (min/max/current_value):
    // Prevents invalid_resource_* errors from stale WHMCS values below WLS min or unchanged resources.
    if ($liveMeta && !empty($liveMeta['ok']) && !empty($liveMeta['resources_by_id']) && is_array($resources)) {
        $reconciled = [];
        foreach ($resources as $fid => $val) {
            $fidStr = (string) $fid;
            if (!isset($liveMeta['resources_by_id'][$fidStr])) {
                // On package change, form IDs belong to the target package; keep them as-is
                if ($includePackage) {
                    $reconciled[$fidStr] = $val;
                }
                continue;
            }
            $meta = $liveMeta['resources_by_id'][$fidStr];
            $cleanVal = $val;
            if (is_scalar($cleanVal) && is_numeric($cleanVal)) {
                $num = (int) $cleanVal;
                if ($meta['min'] !== null && $num < $meta['min']) {
                    $num = $meta['min'];
                }
                if ($meta['max'] !== null && $num > $meta['max']) {
                    $num = $meta['max'];
                }
                $cleanVal = (string) $num;
            }
            // For config-options-only upgrades (same package), only send resources that actually changed
            if (!$includePackage && $meta['current_value'] !== null && is_scalar($cleanVal)) {
                if ((string) $cleanVal === (string) $meta['current_value']) {
                    continue;
                }
            }
            $reconciled[$fidStr] = $cleanVal;
        }
        $resources = $reconciled;
    }

    $postData = [
        'id' => (int) $wlsServiceId,
        'resources' => empty($resources) ? (object) [] : $resources,
        'send' => true,
    ];

    if ($includePackage) {
        $postData['package'] = (int) $targetPackageId;
        if ($billingCycle !== '') {
            $postData['cycle'] = WhiteLabelServices_ConvertBillingCycle($billingCycle);
        }
    }

    return $postData;
}

 
function WhiteLabelServices_ProcessUpdateTasks() {
    $lockToken = null;
    try {
        WLSTokenManager::ensureTablesExist();
        $lockToken = WLSTokenManager::acquireCronLock('wls_update_tasks', 240);
        if (!$lockToken) {
            return 0;
        }
        $tasks = WLSTokenManager::getPendingUpdateTasks(50);
        if (empty($tasks) || count($tasks) === 0) return 0;

        $server = Capsule::table('tblservers')
            ->where('type', 'WhiteLabelServices')
            ->where('disabled', 0)
            ->orderBy('active', 'desc')
            ->first();
        if (!$server) {
            WLS_debugLog("ProcessUpdateTasks - No active WLS server found");
            return 0;
        }

        $params = [
            'serverid' => (int) $server->id,
            'serverhostname' => (string) $server->hostname,
            'serverusername' => (string) $server->username,
            'serverpassword' => decrypt((string) $server->password),
        ];

        $token = WLSTokenManager::getToken($params);
        if (!$token) {
            WLS_debugLog("ProcessUpdateTasks - Failed to get API token");
            return 0;
        }
        $apiBaseUrl = rtrim(WhiteLabelServices_getApiBaseUrl($params), '/');
        $processed = 0;

        foreach ($tasks as $task) {
            // Atomic claim prevents duplicate upgrade calls under overlapping cron runs
            $claimed = Capsule::table('mod_wls_update_tasks')
                ->where('id', (int) $task->id)
                ->where('status', 'paid')
                ->update(['status' => 'processing', 'updated_at' => date('Y-m-d H:i:s')]);
            if ($claimed === 0) {
                continue;
            }
            $retryNum = 0;
            if (preg_match('/^\[retry-(\d+)\]/', (string) ($task->last_error ?? ''), $rm)) {
                $retryNum = (int) $rm[1];
            }

            $whmcsServiceId = (int) $task->service_id;
            $vps = Capsule::table('mod_wls_vps')->where('id', $whmcsServiceId)->first();
            if (!$vps || empty($vps->wls_service_id)) {
                WLSTokenManager::setUpdateTaskStatus($task->id, 'failed', 'WLS service ID not found for WHMCS service ' . $whmcsServiceId);
                continue;
            }

            $payload = $task->payload ? json_decode($task->payload, true) : [];
            if (!is_array($payload)) {
                $payload = [];
            }

            $serviceParams = WhiteLabelServices_BuildModuleParamsFromHostingId($whmcsServiceId);
            if (!$serviceParams) {
                WLSTokenManager::setUpdateTaskStatus($task->id, 'failed', 'Could not load WHMCS service params for service ' . $whmcsServiceId);
                continue;
            }

            $upgradeMeta = null;
            $postData = WhiteLabelServices_BuildServiceUpgradePostData(
                (int) $vps->wls_service_id,
                $serviceParams,
                [
                    'package_product_id' => (int) ($serviceParams['packageid'] ?? 0),
                    'billing_cycle' => $serviceParams['billingcycle'] ?? '',
                    'wls_package_id' => $payload['package'] ?? null,
                    'api_base' => $apiBaseUrl,
                    'token' => $token,
                ],
                $upgradeMeta
            );

            if (!empty($upgradeMeta['package_rejected_reason'])) {
                $errStr = (string) $upgradeMeta['package_rejected_reason'];
                WLSTokenManager::setUpdateTaskStatus($task->id, 'failed', $errStr);
                if (class_exists('WlsAuditLog')) {
                    WlsAuditLog::record($whmcsServiceId, 'upgrade_wls', 'error', $errStr);
                }
                if (class_exists('WlsNotifier')) {
                    WlsNotifier::notify('failed_upgrade', 'WLS Upgrade Failed — Service #' . $whmcsServiceId, 'Update task #' . $task->id . ' rejected: ' . $errStr, 'error', ['service_id' => $whmcsServiceId, 'task_id' => $task->id], 300);
                }
                continue;
            }

            $hasResChanges = is_array($postData['resources'] ?? null) && !empty($postData['resources']);
            if (empty($postData['package']) && !$hasResChanges) {
                WLSTokenManager::setUpdateTaskStatus($task->id, 'completed');
                WLS_debugLog('ProcessUpdateTasks - No package or resource delta on WLS #' . $vps->wls_service_id . '; marked completed.');
                $processed++;
                continue;
            }

            $url = $apiBaseUrl . '/api/service/' . (int) $vps->wls_service_id . '/upgrade';
            $apiRes = WhiteLabelServices_ApiCall($url, $token, 'POST', $postData, 'upgrade_wls');
            if ((int) ($apiRes['http_code'] ?? 0) === 401 || WhiteLabelServices_IsApiAuthErrorResponse($apiRes['body'] ?? null)) {
                WLSTokenManager::clearToken($params['serverid']);
                $freshTok = WLSTokenManager::getToken($params, true);
                if ($freshTok) {
                    $token = $freshTok;
                    $apiRes = WhiteLabelServices_ApiCall($url, $token, 'POST', $postData, 'upgrade_wls');
                }
            }
            $httpCode = (int) ($apiRes['http_code'] ?? 0);
            $isTransient = !empty($apiRes['curl_error']) || $httpCode === 0 || $httpCode === 429 || $httpCode >= 500;
            if ($isTransient) {
                $errMsg = (string) ($apiRes['curl_error'] ?: ('HTTP ' . $httpCode));
                if ($retryNum < 5) {
                    WLSTokenManager::setUpdateTaskStatus($task->id, 'paid', '[retry-' . ($retryNum + 1) . '] ' . $errMsg);
                } else {
                    WLSTokenManager::setUpdateTaskStatus($task->id, 'failed', 'API request failed after 5 retries: ' . $errMsg);
                    if (class_exists('WlsAuditLog')) {
                        WlsAuditLog::record($whmcsServiceId, 'upgrade_wls', 'error', 'API request failed (update task #' . $task->id . '): ' . $errMsg);
                    }
                }
                continue;
            }

            $responseData = is_array($apiRes['body'] ?? null) ? $apiRes['body'] : [];
            $hasErr = !$apiRes['ok'] || !empty($responseData['error']) || (isset($responseData['success']) && $responseData['success'] === false);
            if ($hasErr) {
                $errVal = $responseData['message'] ?? $responseData['error'] ?? ($apiRes['api_error'] ?: ('HTTP ' . $httpCode));
                $errStr = is_array($errVal) ? implode('; ', array_map('strval', $errVal)) : (string) $errVal;
                WLSTokenManager::setUpdateTaskStatus($task->id, 'failed', $errStr);
                if (class_exists('WlsAuditLog')) {
                    WlsAuditLog::record($whmcsServiceId, 'upgrade_wls', 'error', $errStr);
                }
                if (class_exists('WlsNotifier')) {
                    WlsNotifier::notify('failed_upgrade', 'WLS Upgrade Failed — Service #' . $whmcsServiceId, 'Upgrade task #' . $task->id . ' failed: ' . $errStr, 'error', ['service_id' => $whmcsServiceId, 'task_id' => $task->id], 300);
                }
                continue;
            }

            WLSTokenManager::setUpdateTaskStatus($task->id, 'completed');
            if (class_exists('WlsAuditLog')) {
                WlsAuditLog::record($whmcsServiceId, 'upgrade_wls', 'ok', 'Upgrade applied to WLS #' . $vps->wls_service_id);
            }
            $processed++;
        }

        return $processed;
    } catch (Throwable $e) {
        WLS_debugLog("ProcessUpdateTasks Error: " . $e->getMessage());
        return 0;
    } finally {
        if ($lockToken) {
            WLSTokenManager::releaseCronLock('wls_update_tasks', $lockToken);
        }
    }
}

function WhiteLabelServices_ProcessUpgradeTasks() {
    $lockToken = null;
    try {
        WLSTokenManager::ensureTablesExist();
        $lockToken = WLSTokenManager::acquireCronLock('wls_upgrade_tasks', 240);
        if (!$lockToken) {
            return 0;
        }
        $tasks = WLSTokenManager::getPendingUpgradeTasks(50);
        if (empty($tasks) || count($tasks) === 0) return 0;

        $server = Capsule::table('tblservers')
            ->where('type', 'WhiteLabelServices')
            ->where('disabled', 0)
            ->orderBy('active', 'desc')
            ->first();
        if (!$server) {
            WLS_debugLog("ProcessUpgradeTasks - No active WLS server found");
            return 0;
        }

        $params = [
            'serverid' => (int) $server->id,
            'serverhostname' => (string) $server->hostname,
            'serverusername' => (string) $server->username,
            'serverpassword' => decrypt((string) $server->password),
        ];

        $token = WLSTokenManager::getToken($params);
        if (!$token) {
            WLS_debugLog("ProcessUpgradeTasks - Failed to get API token");
            return 0;
        }
        $apiBaseUrl = rtrim(WhiteLabelServices_getApiBaseUrl($params), '/');
        $processed = 0;

        foreach ($tasks as $task) {
            $claimed = Capsule::table('mod_wls_upgrade_tasks')
                ->where('id', (int) $task->id)
                ->where('status', 'Pending')
                ->update(['status' => 'Processing', 'updated_at' => date('Y-m-d H:i:s')]);
            if ($claimed === 0) {
                continue;
            }
            $retryNum = 0;
            if (preg_match('/^\[retry-(\d+)\]/', (string) ($task->last_error ?? ''), $rm)) {
                $retryNum = (int) $rm[1];
            }

            $whmcsServiceId = (int) $task->service_id;
            $vps = Capsule::table('mod_wls_vps')->where('id', $whmcsServiceId)->first();
            if (!$vps || empty($vps->wls_service_id)) {
                WLSTokenManager::setUpgradeTaskStatus($task->id, 'Failed', 'WLS service ID not found for service ' . $whmcsServiceId);
                continue;
            }

            $data = $task->data ? json_decode($task->data, true) : [];
            if (!is_array($data)) {
                $data = [];
            }

            $packageId = (int) ($data['package_id'] ?? 0);
            $wlsPackageId = null;
            if ($packageId) {
                $product = Capsule::table('tblproducts')->where('id', $packageId)->first();
                if ($product) {
                    $wlsPackageId = WhiteLabelServices_ExtractProductId(WhiteLabelServices_ResolveWlsApiProductRaw($product));
                }
            }

            $serviceParams = WhiteLabelServices_BuildModuleParamsFromHostingId($whmcsServiceId);
            if (!$serviceParams) {
                WLSTokenManager::setUpgradeTaskStatus($task->id, 'Failed', 'Could not load WHMCS service params for service ' . $whmcsServiceId);
                continue;
            }

            $upgradeMeta = null;
            $postData = WhiteLabelServices_BuildServiceUpgradePostData(
                (int) $vps->wls_service_id,
                $serviceParams,
                [
                    'package_product_id' => $packageId ?: (int) ($serviceParams['packageid'] ?? 0),
                    'billing_cycle' => $data['billingcycle'] ?? ($serviceParams['billingcycle'] ?? ''),
                    'wls_package_id' => $wlsPackageId,
                    'api_base' => $apiBaseUrl,
                    'token' => $token,
                ],
                $upgradeMeta
            );

            if (!empty($upgradeMeta['package_rejected_reason'])) {
                $errStr = (string) $upgradeMeta['package_rejected_reason'];
                WLSTokenManager::setUpgradeTaskStatus($task->id, 'Failed', $errStr);
                if (class_exists('WlsAuditLog')) {
                    WlsAuditLog::record($whmcsServiceId, 'upgrade_wls', 'error', $errStr);
                }
                if (class_exists('WlsNotifier')) {
                    WlsNotifier::notify('failed_upgrade', 'WLS Upgrade Failed — Service #' . $whmcsServiceId, 'Upgrade task #' . $task->id . ' rejected: ' . $errStr, 'error', ['service_id' => $whmcsServiceId, 'task_id' => $task->id], 300);
                }
                continue;
            }

            $hasResChanges = is_array($postData['resources'] ?? null) && !empty($postData['resources']);
            if (empty($postData['package']) && !$hasResChanges) {
                WLSTokenManager::setUpgradeTaskStatus($task->id, 'Completed');
                WLS_debugLog('ProcessUpgradeTasks - No package or resource delta on WLS #' . $vps->wls_service_id . '; marked completed.');
                $processed++;
                continue;
            }

            $url = $apiBaseUrl . '/api/service/' . (int) $vps->wls_service_id . '/upgrade';
            $apiRes = WhiteLabelServices_ApiCall($url, $token, 'POST', $postData, 'upgrade_wls');
            if ((int) ($apiRes['http_code'] ?? 0) === 401 || WhiteLabelServices_IsApiAuthErrorResponse($apiRes['body'] ?? null)) {
                WLSTokenManager::clearToken($params['serverid']);
                $freshTok = WLSTokenManager::getToken($params, true);
                if ($freshTok) {
                    $token = $freshTok;
                    $apiRes = WhiteLabelServices_ApiCall($url, $token, 'POST', $postData, 'upgrade_wls');
                }
            }
            $httpCode = (int) ($apiRes['http_code'] ?? 0);
            $isTransient = !empty($apiRes['curl_error']) || $httpCode === 0 || $httpCode === 429 || $httpCode >= 500;
            if ($isTransient) {
                $errMsg = (string) ($apiRes['curl_error'] ?: ('HTTP ' . $httpCode));
                if ($retryNum < 5) {
                    WLSTokenManager::setUpgradeTaskStatus($task->id, 'Pending', '[retry-' . ($retryNum + 1) . '] ' . $errMsg);
                } else {
                    WLSTokenManager::setUpgradeTaskStatus($task->id, 'Failed', 'API request failed after 5 retries: ' . $errMsg);
                    if (class_exists('WlsAuditLog')) {
                        WlsAuditLog::record($whmcsServiceId, 'upgrade_wls', 'error', 'API request failed (upgrade task #' . $task->id . '): ' . $errMsg);
                    }
                }
                continue;
            }

            $responseData = is_array($apiRes['body'] ?? null) ? $apiRes['body'] : [];
            $hasErr = !$apiRes['ok'] || !empty($responseData['error']) || (isset($responseData['success']) && $responseData['success'] === false);
            if ($hasErr) {
                $errVal = $responseData['message'] ?? $responseData['error'] ?? ($apiRes['api_error'] ?: ('HTTP ' . $httpCode));
                $errStr = is_array($errVal) ? implode('; ', array_map('strval', $errVal)) : (string) $errVal;
                WLSTokenManager::setUpgradeTaskStatus($task->id, 'Failed', $errStr);
                if (class_exists('WlsAuditLog')) {
                    WlsAuditLog::record($whmcsServiceId, 'upgrade_wls', 'error', $errStr);
                }
                if (class_exists('WlsNotifier')) {
                    WlsNotifier::notify('failed_upgrade', 'WLS Upgrade Failed — Service #' . $whmcsServiceId, 'Upgrade task #' . $task->id . ' failed: ' . $errStr, 'error', ['service_id' => $whmcsServiceId, 'task_id' => $task->id], 300);
                }
                continue;
            }

            WLSTokenManager::setUpgradeTaskStatus($task->id, 'Completed');
            if (class_exists('WlsAuditLog')) {
                WlsAuditLog::record($whmcsServiceId, 'upgrade_wls', 'ok', 'Upgrade applied to WLS #' . $vps->wls_service_id);
            }
            // Immediately refresh local mod_wls_vps specs (cores/RAM/disk) so client & admin see upgraded resources right away
            try {
                $syncParams = WhiteLabelServices_BuildModuleParamsFromHostingId($whmcsServiceId);
                if ($syncParams) {
                    WhiteLabelServices_SyncVMFromAPI($syncParams);
                }
            } catch (Throwable $syncErr) {
                WLS_debugLog('ProcessUpgradeTasks post-upgrade sync warning for #' . $whmcsServiceId . ': ' . $syncErr->getMessage());
            }
            $processed++;
        }

        return $processed;
    } catch (Throwable $e) {
        WLS_debugLog("ProcessUpgradeTasks Error: " . $e->getMessage());
        return 0;
    } finally {
        if ($lockToken) {
            WLSTokenManager::releaseCronLock('wls_upgrade_tasks', $lockToken);
        }
    }
}

function WhiteLabelServices_ManualPriceUpdate($productId = null) {
    try {
        WLS_debugLog("Debug - Manual price update started" . ($productId ? " for product: " . $productId : ""));
        
        $query = Capsule::table('tblproducts')
            ->where('servertype', 'WhiteLabelServices');
            
        if ($productId) {
            $query->where('id', $productId);
        }
        
        $products = $query->get();
        $updatedCount = 0;
        
        foreach ($products as $product) {
            if (!WhiteLabelServices_ProductHasWlsSetup($product)) {
                continue;
            }
            if (WhiteLabelServices_UpdateSingleProductPricing($product)) {
                $updatedCount++;
            }
        }

        WLS_debugLog("Debug - Manual price update completed. Updated " . $updatedCount . " products.");
        return $updatedCount;
        
    } catch (Throwable $e) {
        WLS_debugLog("Error in manual price update: " . $e->getMessage());
        return false;
    }
}

 
function WhiteLabelServices_MapCustomFieldToItemId($formConfig, $fieldName, $fieldValue) {
    try {
         
        $targetForm = null;
        foreach ($formConfig as $form) {
             
            $simulatedForm = [
                'id' => $form['id'],
                'type' => $form['type'],
                'title' => $form['title'],
                'metadata' => [
                    'variable' => $form['variable'] ?? ''
                ]
            ];
            
            $expectedFieldName = WhiteLabelServices_generateFieldName($simulatedForm);
            if ($expectedFieldName === $fieldName) {
                $targetForm = $form;
                    break;
            }
        }
        
        if (!$targetForm) {
            WLS_debugLog("Debug - Form not found for field: " . $fieldName);
            return null;
        }
        
         
        $normalizedValue = preg_replace('/[,\s]+/', ' ', trim($fieldValue));
        
         
        if (isset($targetForm['items'])) {
            foreach ($targetForm['items'] as $item) {
                $normalizedItemTitle = preg_replace('/[,\s]+/', ' ', trim($item['title']));
                if ($normalizedItemTitle === $normalizedValue) {
                    WLS_debugLog("Debug - Mapped field: " . $fieldName . " = " . $fieldValue . " -> Form:" . $targetForm['id'] . ", Item:" . $item['id']);
        return [
                        'form_id' => $targetForm['id'],
                        'item_id' => $item['id']
                    ];
                }
            }
        }
        
        WLS_debugLog("Debug - Item not found for value: " . $fieldValue . " in form: " . $targetForm['title']);
        return null;
        
    } catch (Throwable $e) {
        WLS_debugLog("Error mapping custom field: " . $e->getMessage());
        return null;
    }
}

 
function WhiteLabelServices_MapConfigurableOptionToItemId($formConfig, $optionName, $quantity, $rawSelectedValue = null) {
    try {
        $targetForm = null;
        foreach ($formConfig as $form) {
            $apiShape = WhiteLabelServices_StoredFormConfigToApiFormShape($form);
            if (WhiteLabelServices_ConfigOptionKeyExactMatchOrderForm($apiShape, $optionName)) {
                $targetForm = $form;
                break;
            }
        }
        if (!$targetForm) {
            foreach ($formConfig as $form) {
                $apiShape = WhiteLabelServices_StoredFormConfigToApiFormShape($form);
                if (WhiteLabelServices_ConfigOptionKeyFuzzyMatchOrderForm($apiShape, $optionName)) {
                    $targetForm = $form;
                    break;
                }
            }
        }

        if (!$targetForm) {
            WLS_debugLog("Debug - Form not found for configurable option: " . $optionName);
            return null;
        }
        
        $formVariable = $targetForm['variable'] ?? '';
        
        switch ($targetForm['type']) {
            case 'slider':
            case 'qty':
            case 'sliderinput':
                if (isset($targetForm['items']) && count($targetForm['items']) > 0) {
                    $item = reset($targetForm['items']);
                    $finalQty = is_numeric($quantity) ? (int) $quantity : 0;
                    $cfg = isset($targetForm['config']) && is_array($targetForm['config']) ? $targetForm['config'] : [];
                    $includedQty = (!empty($cfg['dontchargedefault']) && isset($cfg['initialval'])) ? max(0, (int) $cfg['initialval']) : 0;
                    $minVal = isset($cfg['minvalue']) ? (int) $cfg['minvalue'] : 0;
                    $optLower = strtolower(trim((string) $optionName));
                    $isAdditionalOpt = (strpos($optLower, 'additional ') === 0 || strpos($optLower, 'ek ') === 0 || strpos($optLower, 'extra ') === 0);

                    if ($includedQty === 0 && $isAdditionalOpt && preg_match('/\(\s*(\d+)\s+(?:included|dahil)\b/i', (string) $optionName, $incM)) {
                        $includedQty = (int) $incM[1];
                    }
                    if ($includedQty > 0 && $isAdditionalOpt) {
                        $finalQty = $includedQty + max(0, $finalQty);
                    } elseif ($minVal > 0 && $finalQty < $minVal) {
                        $finalQty = $minVal;
                    }
                    return [
                        'form_id' => $targetForm['id'],
                        'item_id' => $item['id'],
                        'quantity' => $finalQty
                    ];
                }
                    break;

            case 'select':
                // Never send OS Template changes through resource upgrades (OS changes use Rebuild)
                $apiShapeForOs = WhiteLabelServices_StoredFormConfigToApiFormShape($targetForm);
                if (strtolower((string) $formVariable) === 'os' || WhiteLabelServices_IsOsTemplateOrderForm($apiShapeForOs)) {
                    return null;
                }
                $matchVal = $rawSelectedValue !== null ? trim((string) $rawSelectedValue) : trim((string) $quantity);
                if ($matchVal !== '' && isset($targetForm['items']) && is_array($targetForm['items'])) {
                    $normMatch = WhiteLabelServices_NormalizeOsLabel($matchVal);
                    foreach ($targetForm['items'] as $item) {
                        $itemTitle = trim((string) ($item['title'] ?? ''));
                        if ($itemTitle !== '' && (strcasecmp($itemTitle, $matchVal) === 0 || WhiteLabelServices_NormalizeOsLabel($itemTitle) === $normMatch)) {
                            return [
                                'form_id' => $targetForm['id'],
                                'item_id' => $item['id'],
                                'quantity' => 1
                            ];
                        }
                    }
                }
                break;

            case 'multicheckbox':
                $matchStr = $rawSelectedValue !== null ? trim((string) $rawSelectedValue) : trim((string) $quantity);
                if (strcasecmp($matchStr, 'None') === 0 || $matchStr === '' || $matchStr === '0') {
                    if (isset($targetForm['items']) && count($targetForm['items']) > 0) {
                        $firstItem = reset($targetForm['items']);
                        return [
                            'form_id' => $targetForm['id'],
                            'item_id' => $firstItem['id'],
                            'quantity' => 0
                        ];
                    }
                } else {
                    if (isset($targetForm['items'])) {
                        foreach ($targetForm['items'] as $item) {
                            $itemTitle = (string) ($item['title'] ?? '');
                            if ($itemTitle !== '' && stripos($matchStr, $itemTitle) !== false) {
                                return [
                                    'form_id' => $targetForm['id'],
                                    'item_id' => $item['id'],
                                    'quantity' => 1
                                ];
                            }
                        }
                    }
                }
                break;
        }
        
        WLS_debugLog("Debug - Could not map configurable option: " . $optionName . " = " . $quantity);
        return null;
        
    } catch (Throwable $e) {
        WLS_debugLog("Error mapping configurable option: " . $e->getMessage());
        return null;
    }
}

 
function WhiteLabelServices_ConvertBillingCycle($whmcsCycle) {
    $cycleMap = [
        'Monthly' => 'm',
        'Quarterly' => 'q',
        'Semi-Annually' => 's',
        'Annually' => 'a',
        'Biennially' => 'b',
        'Triennially' => 't',
        'Free Account' => 'm',
        'One Time' => 'm',
    ];

    return $cycleMap[$whmcsCycle] ?? 'm';
}

 
function WhiteLabelServices_BuildOrderPayload($params) {
    try {
        WLS_debugLog("Debug - Building order payload for service: " . $params['serviceid']);
        
        $formConfig = WhiteLabelServices_DecodeFormConfigFromSource($params);

        $productId = WhiteLabelServices_ExtractProductId(WhiteLabelServices_ResolveWlsApiProductRaw($params));
        
         
        $domainVal = !empty($params['domain']) ? $params['domain'] : 'wls-vm-' . time() . '-' . $params['serviceid'];
        $payload = [
            'product_id' => $productId,
            'domain' => $domainVal,
            'hostname' => $domainVal,
            'cycle' => WhiteLabelServices_ConvertBillingCycle($params['billingcycle'] ?? 'monthly'),
            'pay_method' => '120',  
            'custom' => []
        ];
        
        $promoCode = WhiteLabelServices_ResolvePromoCodeFromParams($params);
        if ($promoCode === '') {
             
            try {
                $promoSetting = Capsule::table('mod_wls_settings')
                    ->where('setting_key', 'promo_code')
                    ->first();
                if ($promoSetting && !empty($promoSetting->setting_value)) {
                    $promoCode = trim($promoSetting->setting_value);
                }
            } catch (Throwable $e) {
                 
            }
        }
        
        if (!empty($promoCode)) {
            $payload['promocode'] = $promoCode;
            WLS_debugLog("Debug - Promocode added: " . $promoCode);
        }
        
         
        if (!$formConfig) {
            WLS_debugLog("Debug - No form config found, using basic payload");
            return $payload;
        }
        
         
        if (!empty($params['customfields'])) {
            foreach ($params['customfields'] as $fieldName => $fieldValue) {
                if (empty($fieldValue)) continue;
                
                $mapping = WhiteLabelServices_MapCustomFieldToItemId($formConfig, $fieldName, $fieldValue);
                if ($mapping) {
                    $payload['custom'][$mapping['form_id']] = [
                        $mapping['item_id'] => 1
                    ];
                    WLS_debugLog("Debug - Mapped custom field: " . $fieldName . " = " . $fieldValue . " -> Form:" . $mapping['form_id'] . ", Item:" . $mapping['item_id']);
                }
            }
        }
        
         
        if (!empty($params['configoptions'])) {
            foreach ($params['configoptions'] as $optionName => $selectedValue) {
                if (empty($selectedValue) || $selectedValue === 'None') {
                    continue;  
                }
                
                 
                $quantity = $selectedValue;
                if (preg_match('/(\d+)/', $selectedValue, $matches)) {
                    $quantity = intval($matches[1]);
                } else {
                    $quantity = $selectedValue;
                }
                
                $mapping = WhiteLabelServices_MapConfigurableOptionToItemId($formConfig, $optionName, $quantity, (string) $selectedValue);
                if ($mapping) {
                    $payload['custom'][$mapping['form_id']] = [
                        $mapping['item_id'] => $mapping['quantity']
                    ];
                    WLS_debugLog("Debug - Mapped configurable option: " . $optionName . " = " . $selectedValue . " -> Form:" . $mapping['form_id'] . ", Item:" . $mapping['item_id'] . ", Qty:" . $mapping['quantity']);
                }
            }
        }
        
        WLS_debugLog("Debug - Order payload built: " . json_encode($payload));
        return $payload;
        
    } catch (Throwable $e) {
        WLS_debugLog("Error building order payload: " . $e->getMessage());
        return null;
    }
}

 
function WhiteLabelServices_ProcessPendingOrders() {
    try {
        WLS_debugLog("Debug - Processing pending orders");
        
         
        $pendingServices = Capsule::table('tblhosting')
            ->where('domainstatus', 'Active')
            ->whereIn('packageid', function($query) {
                $query->select('id')
                      ->from('tblproducts')
                      ->where('servertype', 'WhiteLabelServices');
            })
            ->get();
            
        WLS_debugLog("Debug - Found " . count($pendingServices) . " active WLS services to check");
        
        $processedCount = 0;
        
        foreach ($pendingServices as $service) {
             
            $vpsDetails = WLSTokenManager::getVPSDetails($service->id);
            
             
            if ($vpsDetails && $vpsDetails->wls_service_id && 
                (!$vpsDetails->vm_status || $vpsDetails->vm_status !== 'running' || 
                 !$vpsDetails->vm_built)) {
                // Skip if ProcessPendingVMChecks already checked this service recently
                if (!empty($vpsDetails->last_check_at)) {
                    $lastCheckTs = strtotime((string) $vpsDetails->last_check_at);
                    if ($lastCheckTs && (time() - $lastCheckTs) < 60) {
                        continue;
                    }
                }
                 
                $server = Capsule::table('tblservers')
                    ->where('type', 'WhiteLabelServices')
                    ->where('disabled', 0)
                    ->orderBy('active', 'desc')
                    ->first();
                    
                if (!$server) continue;
                
                $params = [
                    'serverid' => $server->id,
                    'serverusername' => $server->username,
                    'serverpassword' => decrypt($server->password)
                ];
                
                $token = WhiteLabelServices_getToken($params);
                if (!$token) continue;
                
                 
                $vmParams = ['serviceid' => $service->id];
                $vmResult = WhiteLabelServices_check_vm_status($vmParams);
                if ($vmResult === 'success' || $vmResult === true) {
                    $processedCount++;
                    WLS_debugLog("Debug - Processed VM status for service: " . $service->id);
                }
            }
        }
        
        WLS_debugLog("Debug - Finished processing pending orders. Processed: " . $processedCount);
        return $processedCount;
        
    } catch (Throwable $e) {
        WLS_debugLog("ProcessPendingOrders Error: " . $e->getMessage());
        return 0;
    }
}

 
function WhiteLabelServices_CheckServiceStatus($serviceId, $token) {
    return WLSTokenManager::checkServiceStatus($serviceId, $token);
}

 
function WhiteLabelServices_getVMList($serviceId, $token) {
    return WLSTokenManager::getVMList($serviceId, $token);
}

 
function WhiteLabelServices_getVMDetails($whmcsServiceId, $vmId, $token) {
    try {
         
        WLS_debugLog("Debug - Getting VM details for WHMCS Service ID: " . $whmcsServiceId);
        
         
        $vpsDetails = WLSTokenManager::getVPSDetails($whmcsServiceId);
        if (!$vpsDetails) {
            throw new Exception("VPS record not found (WHMCS Service ID: " . $whmcsServiceId . ")");
        }

         
        if (!$vpsDetails->wls_service_id) {
            throw new Exception("WLS Service ID not found (WHMCS Service ID: " . $whmcsServiceId . ")");
        }

        $apiBaseUrl = WhiteLabelServices_getApiBaseUrl();
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $apiBaseUrl . "/api/service/" . $vpsDetails->wls_service_id . "/vms/" . $vmId);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        WlsTelemetry::applyCurlHeaders($ch, [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Bearer ' . $token
        ], 'portal_api');
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        if (defined('CURLPROTO_HTTPS')) { curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS); }

        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        
        if (curl_errno($ch)) {
            throw new Exception("CURL Error: " . curl_error($ch));
        }
        
        curl_close($ch);
        
        if ($httpCode !== 200) {
            throw new Exception("API Error: HTTP " . $httpCode);
        }
        
        return json_decode($response, true);
        
    } catch (Throwable $e) {
        WLS_debugLog("getVMDetails Error: " . $e->getMessage());
        return null;
    }
}

 

 
function WhiteLabelServices_AddToQueue($action, $data, $priority = 1, $scheduledAt = null) {
    try {
         
        if ($action === 'check_vm_status') {
            WLS_debugLog("Queue - Skipping WHMCS module queue for check_vm_status, will be handled by custom cron loop");
            return 0;
        }
         
        $lastAttempt = date('Y-m-d H:i:s');
        if ($scheduledAt && $scheduledAt > time()) {
            $lastAttempt = date('Y-m-d H:i:s', $scheduledAt);
        }
        
         
        $moduleQueueId = Capsule::table('tblmodulequeue')->insertGetId([
            'service_type' => 'hosting',
            'service_id' => $data['service_id'] ?? 0,
            'module_name' => 'WhiteLabelServices',
            'module_action' => $action,
            'last_attempt' => $lastAttempt,
            'last_attempt_error' => '',
            'num_retries' => 0,
            'completed' => 0,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ]);
        
         
        WLSTokenManager::addQueueData($moduleQueueId, $data);
        
        WLS_debugLog("Queue - Added task to WHMCS module queue: " . $action . " (ID: " . $moduleQueueId . ")" . ($lastAttempt ? " scheduled for: " . $lastAttempt : ""));
        return $moduleQueueId;
        
    } catch (Throwable $e) {
        WLS_debugLog("Queue Error - Failed to add task to WHMCS queue: " . $e->getMessage());
        return false;
    }
}

 



function WhiteLabelServices_GetProvisioningCheckIntervalSeconds($ageSeconds, $alertThresholdHours = 24) {
    $age = max(0, (int) $ageSeconds);
    $alertSeconds = max(3600, (int) $alertThresholdHours * 3600);
    if ($age < 1800) {
        return 0; // First 30 minutes: check on every cron run
    }
    if ($age < 21600) {
        return 300; // 30 minutes - 6 hours: every 5 minutes
    }
    if ($age < $alertSeconds) {
        return 900; // 6 hours - alert threshold: every 15 minutes
    }
    return 3600; // Beyond alert threshold: every 1 hour (keeps watching without flooding API)
}

function WhiteLabelServices_ProcessPendingVMChecks() {
    $lockToken = null;
    try {
        WLSTokenManager::ensureTablesExist();
        $lockToken = WLSTokenManager::acquireCronLock('wls_pending_vm_checks', 240);
        if (!$lockToken) {
            return 0;
        }

        $alertHours = (int) WhiteLabelServices_getModuleSetting('provisioning_alert_hours', '24');
        if ($alertHours < 1) {
            $alertHours = 24;
        } elseif ($alertHours > 168) {
            $alertHours = 168;
        }
        $alertSeconds = $alertHours * 3600;

        $pending = Capsule::table('mod_wls_vps as v')
            ->join('tblhosting as h', 'h.id', '=', 'v.id')
            ->join('tblproducts as p', 'p.id', '=', 'h.packageid')
            ->where('p.servertype', 'WhiteLabelServices')
            ->whereNotIn('h.domainstatus', ['Cancelled', 'Terminated', 'Fraud'])
            ->where(function ($q) {
                $q->whereNull('v.status')
                    ->orWhereNotIn('v.status', ['Cancelled', 'Terminated', 'Fraud']);
            })
            ->where(function ($q) {
                $q->whereIn('v.status', ['Pending', 'provisioning'])
                    ->orWhereNull('v.vm_built')
                    ->orWhere('v.vm_built', '=', 0);
            })
            ->select('v.*')
            ->orderByRaw("COALESCE(v.last_check_at, '1970-01-01 00:00:00') ASC")
            ->limit(50)
            ->get();

        if (!$pending || count($pending) === 0) {
            return 0;
        }

        $processed = 0;
        $nowTs = time();
        $nowSql = date('Y-m-d H:i:s', $nowTs);

        foreach ($pending as $row) {
            $serviceId = (int) ($row->id ?? 0);
            if ($serviceId <= 0 || empty($row->wls_service_id)) {
                continue;
            }

            $createdTs = !empty($row->created_at) ? strtotime((string) $row->created_at) : $nowTs;
            $ageSeconds = $createdTs ? max(0, $nowTs - $createdTs) : 0;
            $minInterval = WhiteLabelServices_GetProvisioningCheckIntervalSeconds($ageSeconds, $alertHours);

            if ($minInterval > 0 && !empty($row->last_check_at)) {
                $lastCheckTs = strtotime((string) $row->last_check_at);
                if ($lastCheckTs && ($nowTs - $lastCheckTs) < $minInterval) {
                    continue;
                }
            }

            $attempts = (int) ($row->check_attempts ?? 0) + 1;
            Capsule::table('mod_wls_vps')
                ->where('id', $serviceId)
                ->update([
                    'last_check_at' => $nowSql,
                    'check_attempts' => $attempts,
                ]);

            WLS_debugLog("VMCheck Cron - Running check_vm_status for service: {$serviceId} (attempt #{$attempts}, age=" . round($ageSeconds / 60, 1) . "m)");

            $result = WhiteLabelServices_check_vm_status(['serviceid' => $serviceId], true);

            // One-time admin alert if provisioning exceeds configured alert threshold
            if ($result === WLS_RESULT_RESCHEDULED && $ageSeconds >= $alertSeconds && empty($row->timeout_notified_at)) {
                $freshRow = Capsule::table('mod_wls_vps')->where('id', $serviceId)->first();
                $elapsedHours = round($ageSeconds / 3600, 1);
                $portalStatus = (string) (($freshRow->service_status ?? '') ?: (($freshRow->status ?? '') ?: ($row->service_status ?: 'Pending')));
                $alertBody = "WLS Provisioning Delayed ({$elapsedHours} saat / {$attempts} kontrol)\n"
                    . "WHMCS Service ID: #{$serviceId}\n"
                    . "WLS Service ID: #{$row->wls_service_id}\n"
                    . "Portal Durumu: {$portalStatus}\n"
                    . "Sistem saatlik aralıklarla otomatik izlemeye devam edecektir. Sağlayıcı panelinden siparişi kontrol edebilirsiniz.";

                if (function_exists('sendAdminNotification')) {
                    try {
                        sendAdminNotification('system', 'WLS Provisioning Delayed - Service #' . $serviceId, $alertBody);
                    } catch (Throwable $notifyErr) {
                        WLS_debugLog('VMCheck Cron - Admin notification error: ' . $notifyErr->getMessage());
                    }
                }
                if (function_exists('logActivity')) {
                    logActivity("WLS: Aktivasyon gecikme uyarısı - Service #{$serviceId} (WLS #{$row->wls_service_id}) {$elapsedHours} saattir tamamlanmadı (Durum: {$portalStatus}, {$attempts} kontrol). Saatlik izlemeye geçildi.");
                }
                if (class_exists('WlsNotifier')) {
                    WlsNotifier::notify('delayed_provision', 'WLS Provisioning Delayed — Service #' . $serviceId, $alertBody, 'warning', ['service_id' => $serviceId, 'wls_service_id' => $row->wls_service_id], 3600);
                }
                Capsule::table('mod_wls_vps')
                    ->where('id', $serviceId)
                    ->update(['timeout_notified_at' => $nowSql]);
            }

            if ($result === 'success' || $result === WLS_RESULT_SUCCESS || stripos((string) $result, 'failed') === false) {
                $processed++;
            }
        }

        return $processed;

    } catch (Throwable $e) {
        WLS_debugLog("Error in ProcessPendingVMChecks: " . $e->getMessage());
        return 0;
    } finally {
        if ($lockToken) {
            WLSTokenManager::releaseCronLock('wls_pending_vm_checks', $lockToken);
        }
    }
}

 



function WhiteLabelServices_QueuePowerAction($params, $action) {
    try {
        $serviceId = $params['serviceid'];
        
         
        $vpsDetails = Capsule::table('mod_wls_vps')
            ->where('id', $serviceId)
            ->first();
            
        if (!$vpsDetails || empty($vpsDetails->wls_service_id) || empty($vpsDetails->wls_vm_id)) {
            return ['error' => 'VM not provisioned yet'];
        }
        
         
        $queueData = [
            'service_id' => $serviceId,
            'wls_service_id' => $vpsDetails->wls_service_id,
            'wls_vm_id' => $vpsDetails->wls_vm_id,
            'action' => $action,
            'requested_at' => date('Y-m-d H:i:s'),
            'requested_by' => 'clientarea'
        ];
        
         
        $queueId = WhiteLabelServices_AddToQueue('power_' . $action, $queueData);
        
        if (!$queueId) {
             
            WLS_debugLog("Queue - Failed to queue, executing directly: " . $action);
            return WhiteLabelServices_handleVMAction($params, $action);
        }
        
         
        $statusMap = [
            'start' => 'starting',
            'stop' => 'stopping',
            'shutdown' => 'shutting_down',
            'reboot' => 'rebooting',
            'reset' => 'resetting'
        ];
        
        Capsule::table('mod_wls_vps')
            ->where('id', $serviceId)
            ->update([
                'vm_status' => $statusMap[$action] ?? 'pending',
                'updated_at' => date('Y-m-d H:i:s')
            ]);
        
        WLS_debugLog("Queue - Power action queued: " . $action . " for service " . $serviceId . " (Queue ID: " . $queueId . ")");
        
        return [
            'success' => true,
            'message' => ucfirst($action) . ' command queued. Please wait...',
            'queue_id' => $queueId
        ];
        
    } catch (Throwable $e) {
        WLS_debugLog("Queue Error - Power action: " . $e->getMessage());
        return ['error' => $e->getMessage()];
    }
}

 



function WhiteLabelServices_QueueRebuild($params, $template) {
    try {
        $serviceId = $params['serviceid'];
        
         
        $vpsDetails = Capsule::table('mod_wls_vps')
            ->where('id', $serviceId)
            ->first();
            
        if (!$vpsDetails || empty($vpsDetails->wls_service_id) || empty($vpsDetails->wls_vm_id)) {
            return ['error' => 'VM not provisioned yet'];
        }
        
         
        $queueData = [
            'service_id' => $serviceId,
            'wls_service_id' => $vpsDetails->wls_service_id,
            'wls_vm_id' => $vpsDetails->wls_vm_id,
            'template' => $template,
            'requested_at' => date('Y-m-d H:i:s'),
            'requested_by' => 'clientarea'
        ];
        
         
        $queueId = WhiteLabelServices_AddToQueue('rebuild', $queueData);
        
        if (!$queueId) {
             
            WLS_debugLog("Queue - Failed to queue rebuild, executing directly");
            return WhiteLabelServices_rebuildVM($params, $template);
        }
        
         
        Capsule::table('mod_wls_vps')
            ->where('id', $serviceId)
            ->update([
                'vm_status' => 'rebuilding',
                'vm_built' => false,
                'template' => $template,
                'updated_at' => date('Y-m-d H:i:s')
            ]);
        
        WLS_debugLog("Queue - Rebuild queued for service " . $serviceId . " with template: " . $template . " (Queue ID: " . $queueId . ")");
        
        return [
            'success' => true,
            'message' => 'Rebuild queued. This may take several minutes...',
            'queue_id' => $queueId
        ];
        
    } catch (Throwable $e) {
        WLS_debugLog("Queue Error - Rebuild: " . $e->getMessage());
        return ['error' => $e->getMessage()];
    }
}

 
function WhiteLabelServices_ProcessQueue() {
    try {
         
        $cronLockToken = WLSTokenManager::acquireCronLock('wls_queue_process', 120);
        if (!$cronLockToken) {
            WLS_debugLog("Queue - Already running, skipping this execution");
            return 0;
        }
        
        WLS_debugLog("Queue - Processing WHMCS module queue tasks");
        
         
        // INNER JOIN mod_wls_queue_data so native WHMCS module failure rows never starve WLS custom tasks
        $tasks = Capsule::table('tblmodulequeue')
            ->join('mod_wls_queue_data', 'tblmodulequeue.id', '=', 'mod_wls_queue_data.queue_id')
            ->where('tblmodulequeue.module_name', 'WhiteLabelServices')
            ->where('tblmodulequeue.completed', 0)
            ->orderBy('tblmodulequeue.created_at', 'asc')
            ->limit(15)
            ->select('tblmodulequeue.*')
            ->get();
            
        if (empty($tasks) || count($tasks) == 0) {
            WLS_debugLog("Queue - No pending tasks found in WHMCS module queue");
            return 0;
        }
        
        WLS_debugLog("Queue - Found " . count($tasks) . " pending tasks in WHMCS module queue");
        $processedCount = 0;
        
        foreach ($tasks as $task) {
            try {
                 
                $taskLockToken = WLSTokenManager::lockQueueData($task->id);
                if (!$taskLockToken) {
                    WLS_debugLog("Queue - Task " . $task->id . " is locked by another process, skipping");
                    continue;
                }
                
                 
                Capsule::table('tblmodulequeue')
                    ->where('id', $task->id)
                    ->update([
                        'last_attempt' => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s')
                    ]);
                
                 
                $data = WLSTokenManager::getQueueData($task->id, $taskLockToken);
                
                if (!$data) {
                    WLS_debugLog("Queue - No data found for task: " . $task->id);
                     
                    Capsule::table('tblmodulequeue')
                        ->where('id', $task->id)
                        ->update([
                            'completed' => 1,
                            'last_attempt_error' => 'No data found for task',
                            'updated_at' => date('Y-m-d H:i:s')
                        ]);
                    WLSTokenManager::deleteQueueData($task->id);
                    continue;
                }
                
                $result = false;
                
                 
                switch ($task->module_action) {
                    case 'process_order':
                        $result = WhiteLabelServices_ProcessOrderTask($data);
                        break;
                    case 'check_vm_status':
                         
                        $whmcsServiceId = $data['service_id'] ?? 0;
                        if ($whmcsServiceId) {
                            $service = Capsule::table('tblhosting')->where('id', $whmcsServiceId)->first();
                            if ($service) {
                                $product = Capsule::table('tblproducts')->where('id', $service->packageid)->first();
                                $serverParams = [];
                                if ($product && $product->servertype === 'WhiteLabelServices') {
                                     
                                    $server = Capsule::table('tblservers')
                                        ->where('type', 'WhiteLabelServices')
                                        ->where('disabled', 0)
                                        ->orderBy('active', 'desc')
                                        ->first();
                                    
                                    if ($server) {
                                         
                                        $serverParams = WhiteLabelServices_ParamsMergeProductConfigOptions($product, array(
                                            'serviceid' => $whmcsServiceId,
                                            'queueid' => $task->id,
                                            'serverid' => $server->id,
                                            'serverusername' => $server->username,
                                            'serverpassword' => decrypt($server->password),
                                        ));
                                    } else {
                                        WLS_debugLog("Queue - No active WLS server found for check_vm_status");
                                        $result = false;
                                        break;
                                    }
                                }
                                $result = WhiteLabelServices_ProcessVMStatusCheck($serverParams, $data);
                            } else {
                                WLS_debugLog("Queue - Service not found for check_vm_status: $whmcsServiceId");
                                $result = false;
                            }
                        } else {
                            WLS_debugLog("Queue - No service_id in check_vm_status data");
                            $result = false;
                        }
                        break;
                    case 'CreateAccount':
                         
                        $result = WhiteLabelServices_ProcessOrderTask($data);
                        break;
                    
                     
                    case 'power_start':
                    case 'power_stop':
                    case 'power_shutdown':
                    case 'power_reboot':
                    case 'power_reset':
                        $result = WhiteLabelServices_ProcessPowerActionTask($data);
                        break;
                    
                     
                    case 'rebuild':
                        $result = WhiteLabelServices_ProcessRebuildTask($data);
                        break;
                        
                    default:
                        WLS_debugLog("Queue - Unknown action: " . $task->module_action);
                         
                        Capsule::table('tblmodulequeue')
                            ->where('id', $task->id)
                            ->update([
                                'completed' => 1,
                                'last_attempt_error' => 'Unknown action: ' . $task->module_action,
                                'updated_at' => date('Y-m-d H:i:s')
                            ]);
                        WLSTokenManager::deleteQueueData($task->id);
                        continue 2;
                }
                
                 
                if ($result === WLS_RESULT_SUCCESS || $result === true) {
                     
                    Capsule::table('tblmodulequeue')
                        ->where('id', $task->id)
                        ->update([
                            'completed' => 1,
                            'updated_at' => date('Y-m-d H:i:s')
                        ]);
                    
                     
                    WLSTokenManager::deleteQueueData($task->id);
                    
                    $processedCount++;
                    WLS_debugLog("Queue - Task completed: " . $task->module_action . " (ID: " . $task->id . ")");
                } elseif ($result === WLS_RESULT_RESCHEDULED) {
                    // Keep task open (completed=0) and release its queue lock so the next cron cycle continues polling
                    $reschedCount = ((int) ($task->num_retries ?? 0)) + 1;
                    if ($reschedCount >= 120) {
                        Capsule::table('tblmodulequeue')
                            ->where('id', $task->id)
                            ->update([
                                'completed' => 1,
                                'num_retries' => $reschedCount,
                                'last_attempt_error' => 'Provisioning poll timeout after 120 cycles',
                                'updated_at' => date('Y-m-d H:i:s')
                            ]);
                        WLSTokenManager::deleteQueueData($task->id);
                    } else {
                        Capsule::table('mod_wls_queue_data')
                            ->where('queue_id', $task->id)
                            ->update([
                                'lock_token' => null,
                                'locked_at' => null,
                            ]);
                        Capsule::table('tblmodulequeue')
                            ->where('id', $task->id)
                            ->update([
                                'num_retries' => $reschedCount,
                                'last_attempt_error' => '',
                                'updated_at' => date('Y-m-d H:i:s')
                            ]);
                    }
                    WLS_debugLog("Queue - Task rescheduled (cycle {$reschedCount}): " . $task->module_action . " (ID: " . $task->id . ")");
                } else {
                     
                    $retryCount = ($task->num_retries ?? 0) + 1;
                    if ($retryCount >= 5) {
                         
                        Capsule::table('tblmodulequeue')
                            ->where('id', $task->id)
                            ->update([
                                'completed' => 1,
                                'num_retries' => $retryCount,
                                'last_attempt_error' => 'Failed after 5 retries',
                                'updated_at' => date('Y-m-d H:i:s')
                            ]);
                        WLSTokenManager::deleteQueueData($task->id);
                        WLS_debugLog("Queue - Task failed after 5 retries: " . $task->module_action . " (ID: " . $task->id . ")");
                    } else {
                         
                        Capsule::table('mod_wls_queue_data')
                            ->where('queue_id', $task->id)
                            ->update([
                                'lock_token' => null,
                                'locked_at' => null
                            ]);
                        
                        Capsule::table('tblmodulequeue')
                            ->where('id', $task->id)
                            ->update([
                                'num_retries' => $retryCount,
                                'last_attempt_error' => 'Retry ' . $retryCount . '/5',
                                'updated_at' => date('Y-m-d H:i:s')
                            ]);
                        WLS_debugLog("Queue - Task retry " . $retryCount . "/5: " . $task->module_action . " (ID: " . $task->id . ")");
                    }
                }
                
            } catch (Throwable $e) {
                WLS_debugLog("Queue Error processing task " . $task->id . ": " . $e->getMessage());
                
                 
                Capsule::table('tblmodulequeue')
                    ->where('id', $task->id)
                    ->update([
                        'completed' => 1,
                        'last_attempt_error' => $e->getMessage(),
                        'updated_at' => date('Y-m-d H:i:s')
                    ]);
                WLSTokenManager::deleteQueueData($task->id);
            }
        }
        
         
        WLS_debugLog("Queue - Processed " . $processedCount . " tasks successfully from WHMCS module queue");
        return $processedCount;
        
    } catch (Throwable $e) {
        WLS_debugLog("Queue Error: " . $e->getMessage());
        return false;
    } finally {
        if (!empty($cronLockToken)) {
            WLSTokenManager::releaseCronLock('wls_queue_process', $cronLockToken);
        }
    }
}

 
function WhiteLabelServices_ProcessOrderTask($data) {
    try {
        $serviceId = $data['service_id'];
        $wlsProductId = $data['WLS_product_id'];
        $payload = $data['payload'];
        
        WLS_debugLog("Queue - Processing order for service: " . $serviceId);
        
         
        $server = Capsule::table('tblservers')
            ->where('type', 'WhiteLabelServices')
            ->where('disabled', 0)
            ->orderBy('active', 'desc')
            ->first();

        if (!$server) {
            WLS_debugLog("Queue - No active WLS server found");
            return false;
        }

        $params = [
            'serverid' => $server->id,
            'serverusername' => $server->username,
            'serverpassword' => decrypt($server->password)
        ];
        
        $token = WhiteLabelServices_getToken($params);
        if (!$token) {
            WLS_debugLog("Queue - Failed to get API token");
            return false;
        }

         
        $apiBaseUrl = WhiteLabelServices_getApiBaseUrl($params);
        try {
            $orderData = WhiteLabelServices_SubmitPortalOrder(
                $apiBaseUrl,
                $token,
                $wlsProductId,
                is_array($payload) ? $payload : [],
                'Queue Payload',
                (int) $serviceId
            );
        } catch (Throwable $orderErr) {
            $errMsg = $orderErr->getMessage();
            WLS_debugLog("Queue - Order Error: " . $errMsg);
            WLSTokenManager::updateVPSDetails($serviceId, [
                'status' => 'error',
                'last_sync' => date('Y-m-d H:i:s'),
            ]);
            $service = Capsule::table('tblhosting')->where('id', $serviceId)->first();
            if ($service) {
                $notes = json_decode((string) $service->notes, true);
                if (!is_array($notes)) {
                    $notes = [];
                }
                $notes['WLS_status'] = 'error';
                $notes['error_message'] = $errMsg;
                $notes['last_attempt'] = date('Y-m-d H:i:s');
                $notes['queue_status'] = 'failed';
                Capsule::table('tblhosting')
                    ->where('id', $serviceId)
                    ->update(['notes' => json_encode($notes)]);
            }
            return false;
        }

        if (!$orderData || !isset($orderData['order_num']) || !isset($orderData['invoice_id'])) {
            WLS_debugLog("Queue - Invalid order response");
            return false;
        }
        
         
        $updateData = [
            'status' => 'completed',
            'order_num' => $orderData['order_num'],
            'invoice_id' => $orderData['invoice_id'],
            'total' => $orderData['total'] ?? '0.00',
            'completed_date' => date('Y-m-d H:i:s'),
            'last_check' => date('Y-m-d H:i:s')
        ];
            
             
            if (isset($orderData['items']) && is_array($orderData['items'])) {
                foreach ($orderData['items'] as $item) {
                    if (isset($item['id'])) {
                    $updateData['wls_service_id'] = $item['id'];
                    $updateData['status'] = 'provisioning';
                
                 
                WhiteLabelServices_AddToQueue('check_vm_status', [
                    'service_id' => $serviceId,
                    'wls_service_id' => $item['id']
                ]);
                
                WLS_debugLog("Queue - Order completed, added VM status check to queue");
                    break;
            }
            }
        }
        
         
        WLSTokenManager::updateVPSDetails($serviceId, $updateData);
        
        WLS_debugLog("Queue - Order processed successfully for service: " . $serviceId);
        
         
        if (function_exists('sendAdminNotification')) {
            sendAdminNotification(
                'system',
                'WLS VM Order Completed',
                'A WLS VM order has been completed successfully.<br>' .
                'Service ID: ' . (int) $serviceId . '<br>' .
                'Order Number: ' . htmlspecialchars((string) ($orderData['order_num'] ?? ''), ENT_QUOTES, 'UTF-8') . '<br>' .
                'Invoice ID: ' . htmlspecialchars((string) ($orderData['invoice_id'] ?? ''), ENT_QUOTES, 'UTF-8') . '<br>' .
                'Total: $' . htmlspecialchars((string) ($orderData['total'] ?? '0.00'), ENT_QUOTES, 'UTF-8')
            );
        }
        
        return true;
        
    } catch (Throwable $e) {
        WLS_debugLog("Queue - Error processing order: " . $e->getMessage());
        return false;
    }
}

 
function WhiteLabelServices_CheckVMStatusTask($data) {
    try {
        $serviceId = $data['service_id'];
        $wlsServiceId = $data['wls_service_id'];
        
        WLS_debugLog("Queue - Checking VM status for service: " . $serviceId);
        
         
        $server = Capsule::table('tblservers')
            ->where('type', 'WhiteLabelServices')
            ->where('disabled', 0)
            ->orderBy('active', 'desc')
            ->first();
            
        if (!$server) {
            return false;
        }
        
        $params = [
            'serverid' => $server->id,
            'serverusername' => $server->username,
            'serverpassword' => decrypt($server->password)
        ];
        
        $token = WhiteLabelServices_getToken($params);
        if (!$token) {
            return false;
        }
        
         
        $serviceStatus = WhiteLabelServices_CheckServiceStatus($wlsServiceId, $token);
        if (!$serviceStatus || !isset($serviceStatus['service'])) {
            WLS_debugLog("Queue - Failed to get service status");
            return false;
        }
        
         
        $updateData = [
            'status' => $serviceStatus['service']['status'],
            'last_check' => date('Y-m-d H:i:s')
        ];
        
         
        if ($serviceStatus['service']['status'] === 'Active') {
            $vmList = WhiteLabelServices_getVMList($wlsServiceId, $token);
            if ($vmList && isset($vmList['vms']) && !empty($vmList['vms'])) {
                foreach ($vmList['vms'] as $vmId => $vm) {
                    $updateData['wls_vm_id'] = $vmId;
                    $updateData['vm_status'] = $vm['status'];
                    $updateData['vm_built'] = $vm['built'] ? true : false;
                    $updateData['vm_power'] = $vm['power'] ? true : false;
                    
                     
                    if ($vm['status'] === 'running' && $vm['built']) {
                        $vmDetails = WhiteLabelServices_getVMDetails($serviceId, $vmId, $token);
                        if ($vmDetails && isset($vmDetails['vm'])) {
                            $vmData = $vmDetails['vm'];
                            
                             
                            $updateData['vm_ip'] = $vmData['ipv4'] ?? '';
                            $updateData['vm_username'] = $vmData['username'] ?? '';
                            $updateData['vm_password'] = $vmData['password'] ?? '';
                            $updateData['vm_memory'] = $vmData['memory'] ?? '';
                            $updateData['vm_disk'] = $vmData['disk'] ?? '';
                            $updateData['vm_cores'] = $vmData['cores'] ?? '';
                            $updateData['vm_template'] = $vmData['template_name'] ?? '';
                            $updateData['vm_mac'] = $vmData['mac'] ?? '';
                            $updateData['vm_uptime'] = $vmData['uptime'] ?? 0;
                            
                             
                            if (isset($vmData['storage']) && is_array($vmData['storage'])) {
                                $updateData['vm_storage'] = json_encode($vmData['storage']);
                            }
                            
                             
                            if (isset($vmData['interfaces']) && is_array($vmData['interfaces'])) {
                                $updateData['vm_interfaces'] = json_encode($vmData['interfaces']);
                            }
                            
                             
                            if (isset($vmData['ip']) && is_array($vmData['ip'])) {
                                $allIps = [];
                                foreach ($vmData['ip'] as $ipId => $ipInfo) {
                                    $allIps[] = [
                                        'id' => $ipId,
                                        'ip' => $ipInfo['ipaddress'],
                                        'main' => $ipInfo['main']
                                    ];
                                }
                                $updateData['vm_all_ips'] = json_encode($allIps);
                            }
                            
                             
                            $hostingData = [];
                            
                            if (!empty($vmData['username'])) {
                                $hostingData['username'] = $vmData['username'];
                            }
                            if (!empty($vmData['password'])) {
                                $hostingData['password'] = encrypt($vmData['password']);
                            }
                            if (!empty($vmData['ipv4'])) {
                                $hostingData['dedicatedip'] = $vmData['ipv4'];
                                $hostingData['assignedips'] = $vmData['ipv4'];
                            }
                            
                            if (!empty($hostingData)) {
        Capsule::table('tblhosting')
            ->where('id', $serviceId)
                                ->update($hostingData);
                        }
                    }
                    }
                    break;  
                }
            }
        }
        
         
        WLSTokenManager::updateVPSDetails($serviceId, $updateData);
        
        return true;
        
    } catch (Throwable $e) {
        WLS_debugLog("Queue - Error checking VM status: " . $e->getMessage());
        return false;
    }
}

 



function WhiteLabelServices_ProcessPowerActionTask($data) {
    try {
        $serviceId = $data['service_id'];
        $wlsServiceId = $data['wls_service_id'];
        $vmId = $data['wls_vm_id'];
        $action = $data['action'];
        
        WLS_debugLog("Queue - Processing power action: " . $action . " for service " . $serviceId);
        
         
        $server = Capsule::table('tblservers')
            ->where('type', 'WhiteLabelServices')
            ->where('disabled', 0)
            ->orderBy('active', 'desc')
            ->first();
            
        if (!$server) {
            WLS_debugLog("Queue - No active server found");
            return false;
        }
        
        $apiParams = [
            'serverid' => $server->id,
            'serverusername' => $server->username,
            'serverpassword' => decrypt($server->password)
        ];
        
        $token = WhiteLabelServices_getToken($apiParams);
        if (!$token) {
            WLS_debugLog("Queue - Failed to get API token");
            return false;
        }
        
         
        $apiBaseUrl = WhiteLabelServices_getApiBaseUrl($apiParams);
        $apiUrl = $apiBaseUrl . "/api/service/{$wlsServiceId}/vms/{$vmId}/{$action}";
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $apiUrl);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        WlsTelemetry::applyCurlHeaders($ch, [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Bearer ' . $token
        ], 'portal_api');
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        if (defined('CURLPROTO_HTTPS')) { curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS); }

        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        
        if (curl_errno($ch)) {
            $error = curl_error($ch);
            curl_close($ch);
            WLS_debugLog("Queue - Power action CURL error: " . $error);
            return false;
        }
        
        curl_close($ch);
        
        $result = json_decode($response, true);
        
        if ($httpCode === 200 && isset($result['status']) && $result['status'] === true) {
            WLS_debugLog("Queue - Power action executed successfully: " . $action);
            
             
            sleep(2);
            
             
            WhiteLabelServices_CheckVMStatusTask([
                'service_id' => $serviceId,
                'wls_service_id' => $wlsServiceId
            ]);
            
            return true;
        }
        
        $errorMsg = isset($result['error']) ? implode(', ', (array)$result['error']) : 'Unknown error';
        WLS_debugLog("Queue - Power action failed: " . $errorMsg . " (HTTP " . $httpCode . ")");
        
         
        Capsule::table('mod_wls_vps')
            ->where('id', $serviceId)
            ->update([
                'vm_status' => 'error',
                'updated_at' => date('Y-m-d H:i:s')
            ]);
        
        return false;
        
    } catch (Throwable $e) {
        WLS_debugLog("Queue - Power action error: " . $e->getMessage());
        return false;
    }
}

 



function WhiteLabelServices_ProcessRebuildTask($data) {
    try {
        $serviceId = $data['service_id'];
        $wlsServiceId = $data['wls_service_id'];
        $vmId = $data['wls_vm_id'];
        $template = $data['template'];
        
        WLS_debugLog("Queue - Processing rebuild for service " . $serviceId . " with template: " . $template);
        
         
        $server = Capsule::table('tblservers')
            ->where('type', 'WhiteLabelServices')
            ->where('disabled', 0)
            ->orderBy('active', 'desc')
            ->first();
            
        if (!$server) {
            WLS_debugLog("Queue - No active server found");
            return false;
        }
        
        $apiParams = [
            'serverid' => $server->id,
            'serverusername' => $server->username,
            'serverpassword' => decrypt($server->password)
        ];
        
        $token = WhiteLabelServices_getToken($apiParams);
        if (!$token) {
            WLS_debugLog("Queue - Failed to get API token");
            return false;
        }
        
         
        $apiBaseUrl = WhiteLabelServices_getApiBaseUrl($apiParams);
        $apiUrl = $apiBaseUrl . "/api/service/{$wlsServiceId}/vms/{$vmId}/rebuild?template=" . urlencode($template);
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $apiUrl);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        WlsTelemetry::applyCurlHeaders($ch, [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Bearer ' . $token
        ], 'portal_api');
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        if (defined('CURLPROTO_HTTPS')) { curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS); }

        curl_setopt($ch, CURLOPT_TIMEOUT, 120);  
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 30);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        
        if (curl_errno($ch)) {
            $error = curl_error($ch);
            curl_close($ch);
            WLS_debugLog("Queue - Rebuild CURL error: " . $error);
            return false;
        }
        
        curl_close($ch);
        
        $result = json_decode($response, true);
        
        if ($httpCode === 200 || $httpCode === 202) {
            WLS_debugLog("Queue - Rebuild started successfully");
            
             
            Capsule::table('mod_wls_vps')
                ->where('id', $serviceId)
                ->update([
                    'vm_status' => 'rebuilding',
                    'vm_built' => false,
                    'template' => $template,
                    'updated_at' => date('Y-m-d H:i:s')
                ]);
            
             
            WhiteLabelServices_AddToQueue('check_vm_status', [
                'service_id' => $serviceId,
                'wls_service_id' => $wlsServiceId
            ], 5);  
            
            return true;
        }
        
        $errorMsg = isset($result['message']) ? $result['message'] : 'Unknown error';
        WLS_debugLog("Queue - Rebuild failed: " . $errorMsg . " (HTTP " . $httpCode . ")");
        
         
        Capsule::table('mod_wls_vps')
            ->where('id', $serviceId)
            ->update([
                'vm_status' => 'error',
                'updated_at' => date('Y-m-d H:i:s')
            ]);
        
        return false;
        
    } catch (Throwable $e) {
        WLS_debugLog("Queue - Rebuild error: " . $e->getMessage());
        return false;
    }
}

 




 
function WhiteLabelServices_power_start(array $params) {
    WLS_debugLog("Queue - power_start called for service: " . $params['serviceid']);
    return WhiteLabelServices_executePowerAction($params, 'start');
}

 
function WhiteLabelServices_power_stop(array $params) {
    WLS_debugLog("Queue - power_stop called for service: " . $params['serviceid']);
    return WhiteLabelServices_executePowerAction($params, 'stop');
}

 
function WhiteLabelServices_power_shutdown(array $params) {
    WLS_debugLog("Queue - power_shutdown called for service: " . $params['serviceid']);
    return WhiteLabelServices_executePowerAction($params, 'shutdown');
}

 
function WhiteLabelServices_power_reboot(array $params) {
    WLS_debugLog("Queue - power_reboot called for service: " . $params['serviceid']);
    return WhiteLabelServices_executePowerAction($params, 'reboot');
}

 
function WhiteLabelServices_power_reset(array $params) {
    WLS_debugLog("Queue - power_reset called for service: " . $params['serviceid']);
    return WhiteLabelServices_executePowerAction($params, 'reset');
}

 
function WhiteLabelServices_rebuild(array $params) {
    WLS_debugLog("Queue - rebuild called for service: " . $params['serviceid']);
    
     
    $template = $params['template'] ?? '';
    
    if (empty($template)) {
         
        $service = Capsule::table('tblhosting')->where('id', $params['serviceid'])->first();
        if ($service) {
            $notes = json_decode($service->notes, true) ?: [];
            $template = $notes['rebuild_template'] ?? '';
        }
    }
    
    if (empty($template)) {
        return 'Template not specified';
    }
    
    $result = WhiteLabelServices_rebuildVM($params, $template);
    
    if (isset($result['error'])) {
        return $result['error'];
    }
    
    return 'success';
}

 



function WhiteLabelServices_executePowerAction($params, $action) {
    try {
        $serviceId = $params['serviceid'];
        
         
        $vpsDetails = Capsule::table('mod_wls_vps')
            ->where('id', $serviceId)
            ->first();
            
        if (!$vpsDetails || empty($vpsDetails->wls_service_id) || empty($vpsDetails->wls_vm_id)) {
            return 'VM not provisioned yet';
        }
        
        $wlsServiceId = $vpsDetails->wls_service_id;
        $vmId = $vpsDetails->wls_vm_id;
        
         
        $server = Capsule::table('tblservers')
            ->where('type', 'WhiteLabelServices')
            ->where('disabled', 0)
            ->orderBy('active', 'desc')
            ->first();
            
        if (!$server) {
            return 'No active WLS server found';
        }
        
        $apiParams = [
            'serverid' => $server->id,
            'serverusername' => $server->username,
            'serverpassword' => decrypt($server->password)
        ];
        
        $token = WhiteLabelServices_getToken($apiParams);
        if (!$token) {
            return 'Failed to get API token';
        }
        
         
        $apiBaseUrl = WhiteLabelServices_getApiBaseUrl($apiParams);
        $apiUrl = $apiBaseUrl . "/api/service/{$wlsServiceId}/vms/{$vmId}/{$action}";
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $apiUrl);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        WlsTelemetry::applyCurlHeaders($ch, [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Bearer ' . $token
        ], 'portal_api');
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        if (defined('CURLPROTO_HTTPS')) { curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS); }

        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        
        if (curl_errno($ch)) {
            $error = curl_error($ch);
            curl_close($ch);
            return 'CURL error: ' . $error;
        }
        
        curl_close($ch);
        
        $result = json_decode($response, true);
        
        if ($httpCode === 200 && isset($result['status']) && $result['status'] === true) {
            WLS_debugLog("Queue - Power action {$action} executed successfully for service {$serviceId}");
            
             
            $statusMap = [
                'start' => 'running',
                'stop' => 'stopped',
                'shutdown' => 'stopped',
                'reboot' => 'running',
                'reset' => 'running'
            ];
            
            Capsule::table('mod_wls_vps')
                ->where('id', $serviceId)
                ->update([
                    'vm_status' => $statusMap[$action] ?? 'unknown',
                    'updated_at' => date('Y-m-d H:i:s')
                ]);
            
            return 'success';
        }
        
        $errorMsg = isset($result['error']) ? implode(', ', (array)$result['error']) : 'Unknown error';
        return "API error: {$errorMsg} (HTTP {$httpCode})";
        
    } catch (Throwable $e) {
        WLS_debugLog("Queue - Power action error: " . $e->getMessage());
        return $e->getMessage();
    }
}

 
function WhiteLabelServices_AdminCustomButtonArray() {
    return [
        "Sync VM Data" => "refresh",
        "Start VM" => "start",
        "Stop VM" => "stop",
        "Shutdown VM" => "shutdown",
        "Reboot VM" => "reboot",
        "Reset VM" => "reset"
    ];
}

 
function WhiteLabelServices_refresh(array $params) {
    try {
        $serviceId = (int) ($params['serviceid'] ?? 0);
        WLS_debugLog("Refresh - Starting refresh for service: " . $serviceId);
        if ($serviceId <= 0) {
            return 'Invalid service ID';
        }
        $syncRes = WhiteLabelServices_SyncVMFromAPI($params);
        if (!empty($syncRes['error'])) {
            return (string) $syncRes['error'];
        }
        return 'success';
    } catch (Throwable $e) {
        WLS_debugLog("Refresh Error: " . $e->getMessage());
        return $e->getMessage();
    }
}

 
function WhiteLabelServices_start(array $params) {
    $result = WhiteLabelServices_powerAction($params, 'start');
    sleep(2);  
    WhiteLabelServices_refresh($params);  
    return $result;
}

function WhiteLabelServices_stop(array $params) {
    $result = WhiteLabelServices_powerAction($params, 'stop');
    sleep(2);
    WhiteLabelServices_refresh($params);
    return $result;
}

function WhiteLabelServices_shutdown(array $params) {
    $result = WhiteLabelServices_powerAction($params, 'shutdown');
    sleep(2);
    WhiteLabelServices_refresh($params);
    return $result;
}

function WhiteLabelServices_reboot(array $params) {
    $result = WhiteLabelServices_powerAction($params, 'reboot');
    sleep(2);
    WhiteLabelServices_refresh($params);
    return $result;
}

function WhiteLabelServices_reset(array $params) {
    $result = WhiteLabelServices_powerAction($params, 'reset');
    sleep(2);
    WhiteLabelServices_refresh($params);
    return $result;
}

 
function WhiteLabelServices_powerAction(array $params, string $action, bool $isRetry = false) {
    try {
        WLS_debugLog("Power - {$action} for service: " . $params['serviceid'] . ($isRetry ? " (retry)" : ""));
        
         
        $vpsDetails = WLSTokenManager::getVPSDetails($params['serviceid']);
        if (!$vpsDetails || !$vpsDetails->wls_vm_id) {
            throw new Exception('VM ID not found');
        }
        
         
        $server = Capsule::table('tblservers')
            ->where('type', 'WhiteLabelServices')
            ->where('disabled', 0)
            ->orderBy('active', 'desc')
            ->first();
            
        if (!$server) {
            throw new Exception('No active WLS server found');
        }
        
        $apiParams = [
            'serverid' => $server->id,
            'serverusername' => $server->username,
            'serverpassword' => decrypt($server->password)
        ];
        
         
        if ($isRetry) {
            WLSTokenManager::clearToken($server->id);
        }
        
        $token = WhiteLabelServices_getToken($apiParams);
        if (!$token) {
            throw new Exception('Failed to get API token');
        }
        
         
        $vmId = $vpsDetails->wls_vm_id;
        $serviceId = $vpsDetails->wls_service_id;
        $apiHost = rtrim($server->hostname, '/');
        $apiUrl = "https://{$apiHost}/api/service/{$serviceId}/vms/{$vmId}/{$action}";
        
        WLS_debugLog("Power - Calling API: {$apiUrl}");
        
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $apiUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => '{}',
            CURLOPT_HTTPHEADER => WlsTelemetry::getHeaders([
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json',
                'Accept: application/json'
            ], 'portal_api'),
            CURLOPT_USERAGENT => WlsTelemetry::getUserAgent(),
            CURLOPT_TIMEOUT => 60,
            CURLOPT_CONNECTTIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_FOLLOWLOCATION => false
        ]);
        if (defined('CURLPROTO_HTTPS')) {
            curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS);
        }
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        if ($curlError) {
            WLS_debugLog("Power - cURL Error: {$curlError}", true);  
            throw new Exception("Connection error: {$curlError}");
        }
        
        $responseData = json_decode($response, true);
        WLS_debugLog("Power - Response: " . $response);
        
         
        if (!$isRetry && isset($responseData['error']) && is_array($responseData['error'])) {
            $errors = $responseData['error'];
            if (in_array('token_expired', $errors) || in_array('unauthorized', $errors)) {
                WLS_debugLog("Power - Token expired, refreshing and retrying...");
                return WhiteLabelServices_powerAction($params, $action, true);
            }
        }
        
         
        if ($httpCode >= 200 && $httpCode < 300 && isset($responseData['status']) && $responseData['status'] === true) {
            WLS_debugLog("Power - {$action} successful for VM: {$vmId}");
            return 'success';
        } else {
            $errorMsg = $responseData['message'] ?? (is_array($responseData['error'] ?? null) ? implode(', ', $responseData['error']) : ($responseData['error'] ?? "HTTP {$httpCode}"));
            throw new Exception($errorMsg);
        }
        
    } catch (Throwable $e) {
        WLS_debugLog("Power Error - {$action}: " . $e->getMessage(), true);  
        return $e->getMessage();
    }
}

 
function WhiteLabelServices_synchronizeService(array $params) {
    try {
        WLS_debugLog("Sync - Starting synchronization for service: " . $params['serviceid']);
        
         
        $vpsDetails = WLSTokenManager::getVPSDetails($params['serviceid']);
        if (!$vpsDetails || !$vpsDetails->wls_service_id) {
            throw new Exception('Service not found');
        }
        
         
        $server = Capsule::table('tblservers')
            ->where('type', 'WhiteLabelServices')
            ->where('disabled', 0)
            ->orderBy('active', 'desc')
            ->first();
            
        if (!$server) {
            throw new Exception('No active WLS server found');
        }
        
        $apiParams = [
            'serverid' => $server->id,
            'serverusername' => $server->username,
            'serverpassword' => decrypt($server->password)
        ];
        
        $token = WhiteLabelServices_getToken($apiParams);
        if (!$token) {
            throw new Exception('Failed to get API token');
        }
        
         
        $serviceStatus = WhiteLabelServices_CheckServiceStatus($vpsDetails->wls_service_id, $token);
        if (!$serviceStatus || !isset($serviceStatus['service'])) {
            throw new Exception('Failed to get service status from WLS API');
        }
        
         
        $updateData = [
            'service_status' => $serviceStatus['service']['status'],
            'last_check' => date('Y-m-d H:i:s')
        ];
        
        $syncMessage = 'Service synchronized successfully';
        $vmUpdated = false;
        
         
        if ($serviceStatus['service']['status'] === 'Active') {
            $vmList = WhiteLabelServices_getVMList($vpsDetails->wls_service_id, $token);
            if ($vmList && isset($vmList['vms']) && !empty($vmList['vms'])) {
                foreach ($vmList['vms'] as $vmId => $vm) {
                    $updateData['wls_vm_id'] = $vmId;
                    $updateData['vm_status'] = $vm['status'];
                    $updateData['vm_built'] = $vm['built'] ? true : false;
                    $updateData['vm_power'] = $vm['power'] ? true : false;
                    
                     
                    if ($vm['status'] === 'running' && $vm['built']) {
                        $vmDetails = WhiteLabelServices_getVMDetails($params['serviceid'], $vmId, $token);
                        if ($vmDetails && isset($vmDetails['vm'])) {
                            $vmData = $vmDetails['vm'];
                            
                            $updateData['vm_ip'] = $vmData['ipv4'] ?? '';
                            $updateData['vm_username'] = $vmData['username'] ?? '';
                            $updateData['vm_password'] = $vmData['password'] ?? '';
                            $updateData['vm_memory'] = $vmData['memory'] ?? '';
                            $updateData['vm_disk'] = $vmData['disk'] ?? '';
                            $updateData['vm_cores'] = $vmData['cores'] ?? '';
                            $updateData['vm_template'] = $vmData['template_name'] ?? '';
                            $updateData['vm_mac'] = $vmData['mac'] ?? '';
                            $updateData['vm_uptime'] = $vmData['uptime'] ?? 0;
                            
                             
                            if (isset($vmData['storage']) && is_array($vmData['storage'])) {
                                $updateData['vm_storage'] = json_encode($vmData['storage']);
                            }
                            
                             
                            if (isset($vmData['interfaces']) && is_array($vmData['interfaces'])) {
                                $updateData['vm_interfaces'] = json_encode($vmData['interfaces']);
                            }
                            
                             
                            if (isset($vmData['ip']) && is_array($vmData['ip'])) {
                                $allIps = [];
                                foreach ($vmData['ip'] as $ipId => $ipInfo) {
                                    $allIps[] = [
                                        'id' => $ipId,
                                        'ip' => $ipInfo['ipaddress'],
                                        'main' => $ipInfo['main']
                                    ];
                                }
                                $updateData['vm_all_ips'] = json_encode($allIps);
                            }
                            
                             
                            $hostingData = [];
                            
                            if (!empty($vmData['username'])) {
                                $hostingData['username'] = $vmData['username'];
                            }
                            if (!empty($vmData['password'])) {
                                $hostingData['password'] = encrypt($vmData['password']);
                            }
                            if (!empty($vmData['ipv4'])) {
                                $hostingData['dedicatedip'] = $vmData['ipv4'];
                                $hostingData['assignedips'] = $vmData['ipv4'];
                            }
                            
                            if (!empty($hostingData)) {
                            Capsule::table('tblhosting')
                                ->where('id', $params['serviceid'])
                                    ->update($hostingData);
                            }
                                
                            $vmUpdated = true;
                            $syncMessage = 'Service and VM details synchronized successfully. VM is running and active.';
                        }
                    } else {
                        $syncMessage = 'Service synchronized. VM status: ' . $vm['status'] . ', Built: ' . ($vm['built'] ? 'Yes' : 'No');
                    }
                    
                    break;  
                }
            } else {
                $syncMessage = 'Service synchronized. No VMs found for this service.';
            }
        } else {
            $syncMessage = 'Service synchronized. Service status: ' . $serviceStatus['service']['status'];
        }
        
         
        WLSTokenManager::updateVPSDetails($params['serviceid'], $updateData);
        
        return 'success';
        
    } catch (Throwable $e) {
        WLS_debugLog("Sync Error: " . $e->getMessage());
        return $e->getMessage();
    }
}

 
function WhiteLabelServices_checkVMStatusButton(array $params) {
    try {
        $serviceId = (int) ($params['serviceid'] ?? 0);
        if ($serviceId <= 0) {
            return 'No service ID provided.';
        }

        WLSTokenManager::ensureTablesExist();
        $wlsData = WLSTokenManager::getVPSDetails($serviceId);
        if (!$wlsData || empty($wlsData->wls_service_id)) {
            return 'WLS service ID not found. Service may not be provisioned yet.';
        }

        $rawResult = WhiteLabelServices_check_vm_status($params, true);
        $updatedVps = WLSTokenManager::getVPSDetails($serviceId);

        if ($rawResult === WLS_RESULT_SUCCESS) {
            $vmStatus = (string) ($updatedVps->vm_status ?? 'unknown');
            $vmBuilt = !empty($updatedVps->vm_built);
            if ($vmStatus === 'running' && $vmBuilt) {
                return 'success';
            }
            return 'VM status: ' . $vmStatus . ', Built: ' . ($vmBuilt ? 'Yes' : 'No');
        }
        if ($rawResult === WLS_RESULT_RESCHEDULED) {
            $svcStatus = (string) (($updatedVps->service_status ?? '') ?: ($updatedVps->status ?? 'Pending'));
            return 'Provisioning still in progress (Portal status: ' . $svcStatus . ').';
        }

        return is_string($rawResult) && $rawResult !== '' ? $rawResult : 'VM status check failed.';
    } catch (\Throwable $e) {
        WLS_debugLog("Fatal error in checkVMStatusButton: " . $e->getMessage(), true);
        return 'Check failed: ' . $e->getMessage();
    }
}

 
function WhiteLabelServices_createCustomFieldData($form, $productId) {
            $fieldType = '';
    $fieldOptions = [];
    $fieldName = WhiteLabelServices_generateFieldName($form);

            switch ($form['type']) {
                case 'serverselector':
                    $fieldType = 'dropdown';
             
                    foreach ($form['items'] as $item) {
                        if ($item['selected']) {
                     
                    $normalizedTitle = preg_replace('/[,\s]+/', ' ', trim($item['title']));
                    $fieldOptions[] = $normalizedTitle;
                    break;
                }
            }
             
            if (empty($fieldOptions) && !empty($form['items'])) {
                        $firstItem = reset($form['items']);
                $normalizedTitle = preg_replace('/[,\s]+/', ' ', trim($firstItem['title']));
                $fieldOptions[] = $normalizedTitle;
            }
                    break;

                case 'select':
                    $fieldType = 'dropdown';
                    if ($form['metadata']['variable'] === 'os') {
                 
                $centosAdded = false;
                        foreach ($form['items'] as $item) {
                            if (stripos($item['title'], 'CentOS 7') !== false) {
                        $fieldOptions[] = $item['title'];
                        $centosAdded = true;
                                break;
                            }
                        }
                 
                        foreach ($form['items'] as $item) {
                            if (stripos($item['title'], 'CentOS 7') === false) {
                        $fieldOptions[] = $item['title'];
                            }
                        }
                 
                if (!$centosAdded && !empty($form['items'])) {
                            $firstItem = reset($form['items']);
                    array_unshift($fieldOptions, $firstItem['title']);
                }
            } else {
                 
                    foreach ($form['items'] as $item) {
                    $fieldOptions[] = $item['title'];
                }
            }
                    break;

                case 'slider':
                    $fieldType = 'dropdown';
            $min = intval($form['config']['minvalue'] ?? 0);
            $max = intval($form['config']['maxvalue'] ?? 10);
                    $step = intval($form['config']['step'] ?? 1);
            
             
            if ($form['metadata']['variable'] === 'ipamlimit') {
                $min = max(1, $min);  
                for ($i = $min; $i <= $max; $i += $step) {
                    $fieldOptions[] = $i . ' IP';
                }
            } else {
                 
                    for ($i = $min; $i <= $max; $i += $step) {
                        $unit = '';
                        switch ($form['metadata']['variable']) {
                            case 'additional_storage':
                                $unit = ' GB';
                                break;
                            case 'backuplimit':
                                $unit = ' Backup';
                                break;
                    }
                    $fieldOptions[] = $i . $unit;
                }
            }
                                break;
            
        case 'multicheckbox':
            $fieldType = 'dropdown';
             
            foreach ($form['items'] as $item) {
                $price = $item['unit_price'] > 0 ? ' ($' . number_format($item['unit_price'], 2) . '/mo)' : '';
                $fieldOptions[] = $item['title'] . $price;
            }
            break;
            
        default:
            WLS_debugLog("Debug - Unknown form type: " . $form['type']);
            return null;
    }
    
    if (empty($fieldOptions)) {
        WLS_debugLog("Debug - No field options generated for form: " . $form['title']);
        return null;
    }
    
    return [
                        'type' => 'product',
        'relid' => $productId,
                        'fieldname' => $fieldName,
                        'fieldtype' => $fieldType,
                        'description' => $form['title'],
        'fieldoptions' => implode(',', $fieldOptions),
        'regexpr' => '',
        'adminonly' => '',
        'required' => ($form['required'] || 
                      in_array($form['metadata']['variable'], ['os', 'ipamlimit', 'additional_storage', 'backuplimit']) || 
                      $form['type'] === 'serverselector') ? 'on' : '',
                        'showorder' => 'on',
                        'showinvoice' => 'on',
        'sortorder' => intval($form['metadata']['sort_order'] ?? 0),
    ];
}

 
function WhiteLabelServices_ResolveServerApiParams(array $params) {
    $server = null;
    $sid = (int) ($params['serverid'] ?? 0);
    if ($sid > 0) {
        $server = Capsule::table('tblservers')
            ->where('id', $sid)
            ->where('type', 'WhiteLabelServices')
            ->where('disabled', 0)
            ->first();
    }
    if (!$server) {
        $server = Capsule::table('tblservers')
            ->where('type', 'WhiteLabelServices')
            ->where('disabled', 0)
            ->orderBy('active', 'desc')
            ->first();
    }
    if (!$server) {
        return null;
    }
    return [
        'serverid' => (int) $server->id,
        'serverhostname' => (string) $server->hostname,
        'serverusername' => (string) $server->username,
        'serverpassword' => decrypt((string) $server->password),
    ];
}

function WhiteLabelServices_handleVMAction($params, $action) {
    try {
        WLS_debugLog("VM Action - Starting action: " . $action . " for service: " . (int) ($params['serviceid'] ?? 0));

        $vpsDetails = WLSTokenManager::getVPSDetails($params['serviceid']);
        if (!$vpsDetails || !$vpsDetails->wls_service_id || !$vpsDetails->wls_vm_id) {
            WLS_debugLog("VM Action - Missing service or VM ID");
            return ['error' => 'VM not provisioned yet'];
        }

        $initialStatus = $vpsDetails->vm_status;
        $apiParams = WhiteLabelServices_ResolveServerApiParams($params);
        if (!$apiParams) {
            return ['error' => 'No active WLS server found'];
        }

        $token = WhiteLabelServices_getToken($apiParams);
        if (!$token) {
            return ['error' => 'Failed to get API token'];
        }

        $actionMap = [
            'start' => 'start',
            'stop' => 'stop',
            'shutdown' => 'shutdown',
            'reboot' => 'reboot',
            'reset' => 'reset',
        ];
        if (!isset($actionMap[$action])) {
            return ['error' => 'Invalid action'];
        }

        $apiAction = $actionMap[$action];
        $apiBaseUrl = rtrim(WhiteLabelServices_getApiBaseUrl($apiParams), '/');
        $apiUrl = $apiBaseUrl . "/api/service/" . rawurlencode((string) $vpsDetails->wls_service_id)
            . "/vms/" . rawurlencode((string) $vpsDetails->wls_vm_id) . "/{$apiAction}";

        $res = WhiteLabelServices_ApiCall($apiUrl, $token, 'POST', null, 'vm_action_' . $apiAction);
        if ((int) ($res['http_code'] ?? 0) === 401 || WhiteLabelServices_IsApiAuthErrorResponse($res['body'] ?? null)) {
            WLSTokenManager::clearToken((int) $apiParams['serverid']);
            $freshToken = WhiteLabelServices_getToken($apiParams, true);
            if ($freshToken) {
                $res = WhiteLabelServices_ApiCall($apiUrl, $freshToken, 'POST', null, 'vm_action_' . $apiAction);
            }
        }

        if (!empty($res['curl_error'])) {
            WLS_debugLog("VM Action Error - CURL error: " . $res['curl_error']);
            return ['error' => 'Temporary connection error. Please try again shortly.'];
        }

        $httpCode = (int) ($res['http_code'] ?? 0);
        $result = is_array($res['body'] ?? null) ? $res['body'] : [];

        if ($httpCode === 200 && isset($result['status'])) {
            if ($result['status'] === true) {
                WLS_debugLog("VM Action - {$action} command sent successfully for service: " . $params['serviceid']);
                sleep(3);
                try {
                    WhiteLabelServices_SyncVMFromAPI($params);
                } catch (Throwable $syncError) {
                    WLS_debugLog("VM Action - Sync error (non-fatal): " . $syncError->getMessage());
                }

                $updatedVpsDetails = WLSTokenManager::getVPSDetails($params['serviceid']);
                $newStatus = $updatedVpsDetails ? $updatedVpsDetails->vm_status : $initialStatus;

                return [
                    'success' => true,
                    'message' => "VM {$action} command sent successfully",
                    'vm_status' => $newStatus,
                    'needs_refresh' => true,
                ];
            } else {
                $rawErr = $result['error'] ?? ($result['message'] ?? 'Unknown error');
                $errorMessage = is_array($rawErr) ? implode(', ', array_map('strval', $rawErr)) : (string) $rawErr;
                WLS_debugLog("VM Action Error - API returned error: " . $errorMessage);
                return ['error' => "Failed to {$action} VM: " . $errorMessage];
            }
        }

        WLS_debugLog("VM Action Error - {$action} failed for service: " . $params['serviceid'] . " (HTTP {$httpCode})");
        return ['error' => "Failed to {$action} VM: Server returned HTTP " . $httpCode];
    } catch (Throwable $e) {
        WLS_debugLog("VM Action Error: " . $e->getMessage());
        return ['error' => 'Unable to complete server power action right now. Please try again shortly.'];
    }
}

function WhiteLabelServices_addNetworkInterface($params) {
    try {
        WLS_debugLog("Network - Add interface called for service: " . (int) ($params['serviceid'] ?? 0));

        $vpsDetails = WLSTokenManager::getVPSDetails($params['serviceid']);
        if (!$vpsDetails || !$vpsDetails->wls_service_id || !$vpsDetails->wls_vm_id) {
            WLS_debugLog("Network - Missing VPS details for service: " . $params['serviceid']);
            return ['error' => 'VM not provisioned yet'];
        }

        $wlsServiceId = (string) $vpsDetails->wls_service_id;
        $vmId = (string) $vpsDetails->wls_vm_id;
        $apiParams = WhiteLabelServices_ResolveServerApiParams($params);
        if (!$apiParams) {
            WLS_debugLog("Network - No active WLS server found");
            return ['error' => 'No active WLS server found'];
        }

        $token = WhiteLabelServices_getToken($apiParams);
        if (!$token) {
            WLS_debugLog("Network - Failed to get API token");
            return ['error' => 'Failed to get API token'];
        }

        $apiBaseUrl = rtrim(WhiteLabelServices_getApiBaseUrl($apiParams), '/');
        $apiUrl = $apiBaseUrl . "/api/service/" . rawurlencode($wlsServiceId) . "/vms/" . rawurlencode($vmId) . "/interfaces";

        $res = WhiteLabelServices_ApiCall($apiUrl, $token, 'POST', null, 'network_add_interface');
        if ((int) ($res['http_code'] ?? 0) === 401 || WhiteLabelServices_IsApiAuthErrorResponse($res['body'] ?? null)) {
            WLSTokenManager::clearToken((int) $apiParams['serverid']);
            $freshToken = WhiteLabelServices_getToken($apiParams, true);
            if ($freshToken) {
                $res = WhiteLabelServices_ApiCall($apiUrl, $freshToken, 'POST', null, 'network_add_interface');
            }
        }

        if (!empty($res['curl_error'])) {
            WLS_debugLog("Network - cURL Error: " . $res['curl_error']);
            return ['error' => 'Temporary connection error. Please try again shortly.'];
        }

        $httpCode = (int) ($res['http_code'] ?? 0);
        $result = is_array($res['body'] ?? null) ? $res['body'] : [];
        if ($httpCode === 200) {
            if (!empty($result['status'])) {
                WLS_debugLog("Network - Interface added successfully for service: " . $params['serviceid']);
                return ['success' => 'Network interface added successfully'];
            }
            WLS_debugLog("Network - API returned success but invalid response structure");
            return ['error' => 'Invalid API response'];
        }

        $errorMessage = !empty($res['api_error']) ? (string) $res['api_error'] : (isset($result['message']) ? (string) $result['message'] : 'Unknown API error');
        WLS_debugLog("Network Error - Add interface failed for service: " . $params['serviceid'] . " (HTTP {$httpCode}): " . $errorMessage);
        return ['error' => 'Failed to add network interface: ' . $errorMessage];
    } catch (Throwable $e) {
        WLS_debugLog("Network Error: " . $e->getMessage());
        return ['error' => 'Unable to add network interface right now. Please try again shortly.'];
    }
}

function WhiteLabelServices_deleteNetworkInterface($params, $interfaceId) {
    try {
        WLS_debugLog("Network - Delete interface called for service: " . (int) ($params['serviceid'] ?? 0) . ", interface: " . $interfaceId);

        $vpsDetails = WLSTokenManager::getVPSDetails($params['serviceid']);
        if (!$vpsDetails || !$vpsDetails->wls_service_id || !$vpsDetails->wls_vm_id) {
            WLS_debugLog("Network - Missing VPS details for service: " . $params['serviceid']);
            return ['error' => 'VM not provisioned yet'];
        }

        if (empty($interfaceId)) {
            return ['error' => 'Interface ID is required'];
        }
        if ($interfaceId === 'net0' || $interfaceId === '0') {
            return ['error' => 'Cannot delete primary network interface (net0)'];
        }
        if (!preg_match('/^net[1-9][0-9]*$/', (string) $interfaceId)) {
            return ['error' => 'Invalid network interface name'];
        }

        $apiParams = WhiteLabelServices_ResolveServerApiParams($params);
        if (!$apiParams) {
            WLS_debugLog("Network - No active WLS server found");
            return ['error' => 'No active WLS server found'];
        }

        $token = WhiteLabelServices_getToken($apiParams);
        if (!$token) {
            WLS_debugLog("Network - Failed to get API token");
            return ['error' => 'Failed to get API token'];
        }

        $wlsServiceId = (string) $vpsDetails->wls_service_id;
        $vmId = (string) $vpsDetails->wls_vm_id;
        $apiBaseUrl = rtrim(WhiteLabelServices_getApiBaseUrl($apiParams), '/');
        $apiUrl = $apiBaseUrl . "/api/service/" . rawurlencode($wlsServiceId) . "/vms/" . rawurlencode($vmId) . "/interfaces/" . rawurlencode((string) $interfaceId);

        $res = WhiteLabelServices_ApiCall($apiUrl, $token, 'DELETE', null, 'network_delete_interface');
        if ((int) ($res['http_code'] ?? 0) === 401 || WhiteLabelServices_IsApiAuthErrorResponse($res['body'] ?? null)) {
            WLSTokenManager::clearToken((int) $apiParams['serverid']);
            $freshToken = WhiteLabelServices_getToken($apiParams, true);
            if ($freshToken) {
                $res = WhiteLabelServices_ApiCall($apiUrl, $freshToken, 'DELETE', null, 'network_delete_interface');
            }
        }

        if (!empty($res['curl_error'])) {
            WLS_debugLog("Network - cURL Error: " . $res['curl_error']);
            return ['error' => 'Temporary connection error. Please try again shortly.'];
        }

        $httpCode = (int) ($res['http_code'] ?? 0);
        $result = is_array($res['body'] ?? null) ? $res['body'] : [];
        if ($httpCode === 200) {
            if (!empty($result['status'])) {
                WLS_debugLog("Network - Interface {$interfaceId} deleted successfully for service: " . $params['serviceid']);
                return ['success' => 'Network interface deleted successfully'];
            }
            WLS_debugLog("Network - API returned success but invalid response structure");
            return ['error' => 'Invalid API response'];
        }

        $errorMessage = !empty($res['api_error']) ? (string) $res['api_error'] : (isset($result['message']) ? (string) $result['message'] : 'Unknown API error');
        WLS_debugLog("Network Error - Delete interface {$interfaceId} failed for service: " . $params['serviceid'] . " (HTTP {$httpCode}): " . $errorMessage);
        return ['error' => 'Failed to delete network interface: ' . $errorMessage];
    } catch (Throwable $e) {
        WLS_debugLog("Network Error: " . $e->getMessage());
        return ['error' => 'Unable to delete network interface right now. Please try again shortly.'];
    }
}

 
function WhiteLabelServices_process_order($params) {
    try {
        WLS_debugLog("Debug - process_order function called for service: " . (int) ($params['serviceid'] ?? 0));
        
         
        $serviceId = $params['serviceid'] ?? null;
        if (!$serviceId) {
            WLS_debugLog("Error - No service ID provided to process_order");
            return 'No service ID provided';
        }
        
         
        $service = Capsule::table('tblhosting')->where('id', $serviceId)->first();
        if (!$service) {
            WLS_debugLog("Error - Service not found: " . $serviceId);
            return 'Service not found';
        }
        
         
        $notes = json_decode($service->notes, true) ?: [];
        
         
        $queueData = null;
        foreach ($notes as $key => $value) {
            if (strpos($key, 'queue_data_') === 0 && is_array($value)) {
                $queueData = $value;
                break;
            }
        }
        
        if (!$queueData) {
            WLS_debugLog("Error - No queue data found for service: " . $serviceId);
            return 'No queue data found';
        }
        
         
        $result = WhiteLabelServices_ProcessOrderTask($queueData);
        
        if ($result) {
            WLS_debugLog("Debug - process_order completed successfully for service: " . $serviceId);
            return 'success';
        } else {
            WLS_debugLog("Error - process_order failed for service: " . $serviceId);
            return 'Process order failed';
        }
        
    } catch (Throwable $e) {
        WLS_debugLog("Error in process_order function: " . $e->getMessage());
        return $e->getMessage();
    }
}

 
function WhiteLabelServices_check_vm_status($params, $returnRawResult = false) {
    try {
         
        WLSTokenManager::ensureTablesExist();
        
         
        $serviceId = $params['serviceid'] ?? null;
        if (!$serviceId) {
            WLS_debugLog("check_vm_status - No service ID provided");
            return 'No service ID provided';
        }
        
         
        $wlsData = Capsule::table('mod_wls_vps')
            ->where('id', $serviceId)
            ->first();
        
        if (!$wlsData) {
            WLS_debugLog("check_vm_status - No WLS data found for service: $serviceId");
            return 'No WLS data found';
        }
        
         
        $wlsServiceId = $wlsData->wls_service_id ?? null;
        if (!$wlsServiceId) {
            WLS_debugLog("check_vm_status - No WLS service ID for service: $serviceId");
            return 'No WLS service ID found';
        }
        
         
        if (empty($params['serverusername']) || empty($params['serverpassword'])) {
            $server = Capsule::table('tblservers')
                ->where('type', 'WhiteLabelServices')
                ->where('disabled', 0)->orderBy('active', 'desc')
                ->first();
            
            if ($server) {
                $params['serverid'] = $server->id;
                $params['serverusername'] = $server->username;
                $params['serverpassword'] = decrypt($server->password);
            } else {
                WLS_debugLog("check_vm_status - No active WLS server found");
                return 'No active WLS server found';
            }
        }
        
         
        $queueData = [
            'service_id' => $serviceId,
            'wls_service_id' => $wlsServiceId,
            'wls_vm_id' => $wlsData->wls_vm_id ?? null,
            'api_base_url' => WLSTokenManager::getApiBaseUrl(),
            'stage' => $wlsData->vm_built ? 'check_vm_details' : 'check_service',
            'retry_count' => 0,
        ];
        
        WLS_debugLog("check_vm_status - Processing service $serviceId with WLS ID $wlsServiceId");
        
         
        $result = WhiteLabelServices_ProcessVMStatusCheck($params, $queueData);

        if ($returnRawResult) {
            return $result;
        }

        if ($result === WLS_RESULT_SUCCESS) {
            return 'success';
        } elseif ($result === WLS_RESULT_RESCHEDULED) {
            return 'success';
        } else {
            return $result ?: 'VM status check failed';
        }

    } catch (Throwable $e) {
        WLS_debugLog("Error in check_vm_status: " . $e->getMessage());
        return $e->getMessage();
    }
}

 
function WhiteLabelServices_ProcessOrder($params) {
    return WhiteLabelServices_process_order($params);
}

function WhiteLabelServices_CheckVMStatus($params) {
    return WhiteLabelServices_check_vm_status($params);
}

 
function WhiteLabelServices_ModuleQueueAction($action, $params) {
    try {
        WLS_debugLog("Debug - ModuleQueueAction called: " . $action . " for service: " . (int) ($params['serviceid'] ?? 0));
        
        switch ($action) {
            case 'process_order':
            case 'ProcessOrder':
                return WhiteLabelServices_process_order($params);
                
            case 'check_vm_status':
            case 'CheckVMStatus':
                return WhiteLabelServices_check_vm_status($params);
                
            default:
                WLS_debugLog("Error - Unknown module queue action: " . $action);
                return 'Unknown action: ' . $action;
        }
        
    } catch (Throwable $e) {
        WLS_debugLog("Error in ModuleQueueAction: " . $e->getMessage());
        return $e->getMessage();
    }
}

 
function WhiteLabelServices_updateVMInfoAfterPowerAction($params) {
    try {
        WLS_debugLog("Debug - Updating VM info after power action for service: " . $params['serviceid']);
        
         
        $vpsDetails = WLSTokenManager::getVPSDetails($params['serviceid']);
        if (!$vpsDetails || !$vpsDetails->wls_service_id || !$vpsDetails->wls_vm_id) {
            WLS_debugLog("Debug - Missing service or VM ID for update");
            return false;
        }
        
         
        $server = Capsule::table('tblservers')
            ->where('type', 'WhiteLabelServices')
            ->where('disabled', 0)
            ->orderBy('active', 'desc')
            ->first();
            
        if (!$server) {
            WLS_debugLog("Debug - No active WLS server found for update");
            return false;
        }
        
        $apiParams = [
            'serverid' => $server->id,
            'serverusername' => $server->username,
            'serverpassword' => decrypt($server->password)
        ];
        
        $token = WhiteLabelServices_getToken($apiParams);
        if (!$token) {
            WLS_debugLog("Debug - Failed to get API token for update");
            return false;
        }
        
         
        $vmDetails = WhiteLabelServices_getVMDetails($params['serviceid'], $vpsDetails->wls_vm_id, $token);
        if ($vmDetails && isset($vmDetails['vm'])) {
            $vmData = $vmDetails['vm'];
            
             
            $updateData = [
                'vm_status' => $vmData['status'] ?? $vpsDetails->vm_status,
                'vm_power' => $vmData['power'] ?? $vpsDetails->vm_power,
                'vm_built' => $vmData['built'] ?? $vpsDetails->vm_built,
                'last_check' => date('Y-m-d H:i:s')
            ];
            
             
            if (isset($vmData['status']) && $vmData['status'] === 'running') {
                $updateData['ipv4'] = $vmData['ipv4'] ?? $vpsDetails->ipv4;
                $updateData['username'] = $vmData['username'] ?? $vpsDetails->username;
                $updateData['password'] = $vmData['password'] ?? $vpsDetails->password;
                $updateData['memory'] = $vmData['memory'] ?? $vpsDetails->memory;
                $updateData['disk'] = $vmData['disk'] ?? $vpsDetails->disk;
                $updateData['cores'] = $vmData['cores'] ?? $vpsDetails->cores;
                $updateData['template'] = $vmData['template_name'] ?? $vpsDetails->template;
                $updateData['mac_address'] = $vmData['mac'] ?? $vpsDetails->mac_address;
                $updateData['vm_uptime'] = $vmData['uptime'] ?? $vpsDetails->vm_uptime;
                
                 
                if (isset($vmData['storage']) && is_array($vmData['storage'])) {
                    $updateData['vm_storage'] = json_encode($vmData['storage']);
                }
                
                 
                if (isset($vmData['interfaces']) && is_array($vmData['interfaces'])) {
                    $updateData['vm_interfaces'] = json_encode($vmData['interfaces']);
                }
                
                 
                if (isset($vmData['ip']) && is_array($vmData['ip'])) {
                    $allIps = [];
                    foreach ($vmData['ip'] as $ipId => $ipInfo) {
                        $allIps[] = [
                            'id' => $ipId,
                            'ip' => $ipInfo['ipaddress'],
                            'main' => $ipInfo['main']
                        ];
                    }
                    $updateData['vm_all_ips'] = json_encode($allIps);
                }
            }
            
             
            WLSTokenManager::updateVPSDetails($params['serviceid'], $updateData);
                
            WLS_debugLog("Debug - VM info updated successfully after power action. New status: " . ($vmData['status'] ?? 'unknown'));
            return true;
        } else {
            WLS_debugLog("Debug - Failed to get VM details for update");
            return false;
        }
        
    } catch (Throwable $e) {
        WLS_debugLog("Error updating VM info after power action: " . $e->getMessage());
        return false;
    }
}

 
function WhiteLabelServices_updateLabel($params, $label) {
    try {
         
        $label = trim((string) $label);
        if ($label === '' || strlen($label) > 253) {
            return ['error' => 'Hostname is required'];
        }
        if (!preg_match('/^(?=.{1,253}$)(?:[a-zA-Z0-9](?:[a-zA-Z0-9\-]{0,61}[a-zA-Z0-9])?)(?:\.(?:[a-zA-Z0-9](?:[a-zA-Z0-9\-]{0,61}[a-zA-Z0-9])?))*$/', $label)) {
            return ['error' => 'Invalid hostname format'];
        }

        $vpsDetails = WLSTokenManager::getVPSDetails($params['serviceid']);
        if (!$vpsDetails || !$vpsDetails->wls_service_id || !$vpsDetails->wls_vm_id) {
            return ['error' => 'VM details not found'];
        }
        
        $serviceId = $vpsDetails->wls_service_id;
        $vmId = $vpsDetails->wls_vm_id;
        
        $token = WhiteLabelServices_getToken($params);
        if (!$token) {
            return ['error' => 'Could not get API token'];
        }
        
         
        $server = Capsule::table('tblservers')
            ->where('type', 'WhiteLabelServices')
            ->where('disabled', 0)
            ->orderBy('active', 'desc')
            ->first();
            
        if (!$server) {
            return ['error' => 'No active WLS server found'];
        }
        
        $apiBaseUrl = rtrim($server->hostname, '/');
         
        if (strpos($apiBaseUrl, 'http://') !== 0 && strpos($apiBaseUrl, 'https://') !== 0) {
            $apiBaseUrl = 'https://' . $apiBaseUrl;
        }
        
         
        $apiBaseUrl = rtrim(WhiteLabelServices_getApiBaseUrl($params), '/');
        $encodedLabel = rawurlencode($label);

        $attempts = [
            WhiteLabelServices_ApiCall(
                $apiBaseUrl . '/api/service/' . $serviceId . '/vms/' . $vmId . '/hostname?hostname=' . $encodedLabel,
                $token,
                'POST',
                ['hostname' => $label]
            ),
            WhiteLabelServices_ApiCall(
                $apiBaseUrl . '/api/service/' . $serviceId . '/label?label=' . $encodedLabel,
                $token,
                'POST',
                ['label' => $label]
            ),
        ];

        $success = false;
        $lastError = 'Hostname update failed';
        foreach ($attempts as $attempt) {
            if ($attempt['ok']) {
                $success = true;
                break;
            }
            if ($attempt['api_error']) {
                $lastError = $attempt['api_error'];
            } elseif ($attempt['curl_error']) {
                WLS_debugLog('Label Update cURL error: ' . $attempt['curl_error']);
                $lastError = 'Temporary connection error. Please try again shortly.';
            } elseif ($attempt['http_code']) {
                $lastError = 'Hostname update failed (HTTP ' . $attempt['http_code'] . ')';
            }
        }

        if (!$success) {
            WLS_debugLog('Label Update failed for service ' . $params['serviceid'] . ': ' . $lastError);
            return ['error' => $lastError];
        }

        Capsule::table('tblhosting')
            ->where('id', $params['serviceid'])
            ->update(['domain' => $label]);

        WLS_debugLog('Label Update - Success for service ' . $params['serviceid'] . ' - New hostname: ' . $label);

        WhiteLabelServices_SyncVMFromAPI($params);
        $fresh = WLSTokenManager::getVPSDetails($params['serviceid']);

        return [
            'success' => true,
            'label' => $label,
            'vm_status' => $fresh->vm_status ?? null,
        ];
        
    } catch (Throwable $e) {
        WLS_debugLog("Label Update Error: " . $e->getMessage());
        return ['error' => 'Unable to update hostname right now. Please try again shortly.'];
    }
}

 
function WhiteLabelServices_getTemplates($params) {
    try {
        WLS_debugLog("Debug - Getting templates for service: " . $params['serviceid']);
        
         
        $vpsDetails = WLSTokenManager::getVPSDetails($params['serviceid']);
        if (!$vpsDetails || !$vpsDetails->wls_service_id) {
            WLS_debugLog("Error - No WLS service ID found for templates");
            return [];
        }
        
        $serviceId = $vpsDetails->wls_service_id;
        
         
        $server = Capsule::table('tblservers')
            ->where('type', 'WhiteLabelServices')
            ->where('disabled', 0)
            ->orderBy('active', 'desc')
            ->first();

        if (!$server) {
            WLS_debugLog("Error - No active WLS server found");
            return [];
        }
        
        $apiParams = [
            'serverid' => $server->id,
            'serverusername' => $server->username,
            'serverpassword' => decrypt($server->password)
        ];
        
        $token = WhiteLabelServices_getToken($apiParams);
        if (!$token) {
            WLS_debugLog("Error - Could not get token for templates");
            return [];
        }
        
         
        $apiBaseUrl = WhiteLabelServices_getApiBaseUrl($params);
        $url = $apiBaseUrl . "/api/service/{$serviceId}/templates";
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        WlsTelemetry::applyCurlHeaders($ch, [
            'Authorization: Bearer ' . $token,
            'Content-Type: application/json'
        ], 'portal_api');
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        if (defined('CURLPROTO_HTTPS')) {
            curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS);
        }
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200) {
            WLS_debugLog("Error - Templates API returned HTTP " . $httpCode . ": " . $response);
            return ['templates' => [], 'grouped' => ['linux' => [], 'windows' => []]];
        }
        
        $data = json_decode($response, true);
        if (!$data || !isset($data['templates'])) {
            WLS_debugLog("Error - Invalid templates response: " . $response);
            return ['templates' => [], 'grouped' => ['linux' => [], 'windows' => []]];
        }
        
         
        $templates = $data['templates'];
        $osFamilies = [];
        
         
        $familyRules = [
            'Ubuntu' => ['match' => 'ubuntu', 'icon' => 'fab fa-ubuntu', 'color' => '#E95420', 'isWindows' => false],
            'Debian' => ['match' => 'debian', 'icon' => 'fab fa-linux', 'color' => '#A81D33', 'isWindows' => false],
            'AlmaLinux' => ['match' => 'alma', 'icon' => 'fab fa-redhat', 'color' => '#FF6B35', 'isWindows' => false],
            'RockyLinux' => ['match' => 'rocky', 'icon' => 'fas fa-mountain', 'color' => '#10B981', 'isWindows' => false],
            'CentOS' => ['match' => 'centos', 'icon' => 'fab fa-centos', 'color' => '#262577', 'isWindows' => false],
            'Mikrotik' => ['match' => 'mikrotik', 'icon' => 'fas fa-network-wired', 'color' => '#293239', 'isWindows' => false],
            'Windows' => ['match' => 'windows', 'icon' => 'fab fa-windows', 'color' => '#0078D4', 'isWindows' => true],
        ];
        
        foreach ($templates as $template) {
            $name = $template['name'] ?? '';
            $nameLower = strtolower($name);
            $familyKey = 'Other';
            $familyInfo = ['icon' => 'fab fa-linux', 'color' => '#FCC624', 'isWindows' => false];
            
             
            foreach ($familyRules as $family => $rule) {
                if (strpos($nameLower, $rule['match']) !== false) {
                    $familyKey = $family;
                    $familyInfo = $rule;
                    break;
                }
            }
            
             
            if (!isset($osFamilies[$familyKey])) {
                $osFamilies[$familyKey] = [
                    'name' => $familyKey,
                    'icon' => $familyInfo['icon'],
                    'color' => $familyInfo['color'],
                    'isWindows' => $familyInfo['isWindows'],
                    'versions' => []
                ];
            }
            
             
            $osFamilies[$familyKey]['versions'][] = [
                'id' => $template['id'],
                'name' => $name,
                'size_gb' => $template['size_gb'] ?? 0
            ];
        }
        
         
        $linux = [];
        $windows = [];
        foreach ($osFamilies as $key => $family) {
            if ($family['isWindows']) {
                $windows[$key] = $family;
            } else {
                $linux[$key] = $family;
            }
        }
        
        WLS_debugLog("Debug - Found " . count($templates) . " templates in " . count($osFamilies) . " OS families");
        
        return [
            'templates' => $templates,
            'osFamilies' => $osFamilies,
            'linux' => $linux,
            'windows' => $windows
        ];
        
    } catch (Throwable $e) {
        WLS_debugLog("Error getting templates: " . $e->getMessage());
        return ['templates' => [], 'grouped' => ['linux' => [], 'windows' => []]];
    }
}

 
function WhiteLabelServices_getOSGroup($templateName) {
    $name = strtolower($templateName);
    
    if (strpos($name, 'ubuntu') !== false) return 'Ubuntu';
    if (strpos($name, 'debian') !== false) return 'Debian';
    if (strpos($name, 'centos') !== false) return 'CentOS';
    if (strpos($name, 'almalinux') !== false || strpos($name, 'alma') !== false) return 'AlmaLinux';
    if (strpos($name, 'rocky') !== false) return 'Rocky Linux';
    if (strpos($name, 'fedora') !== false) return 'Fedora';
    if (strpos($name, 'windows') !== false) return 'Windows';
    if (strpos($name, 'mikrotik') !== false) return 'MikroTik';
    
    return 'Other';
}

 
function WhiteLabelServices_getOSIcon($osGroup) {
    $icons = [
        'Ubuntu' => 'fab fa-ubuntu',
        'Debian' => 'fas fa-server',
        'CentOS' => 'fab fa-centos',
        'AlmaLinux' => 'fab fa-redhat',
        'Rocky Linux' => 'fab fa-redhat',
        'Fedora' => 'fab fa-fedora',
        'Windows' => 'fab fa-windows',
        'MikroTik' => 'fas fa-network-wired',
        'Other' => 'fab fa-linux'
    ];
    
    return $icons[$osGroup] ?? 'fab fa-linux';
}

 
function WhiteLabelServices_getOSColor($osGroup) {
    $colors = [
        'Ubuntu' => '#E95420',
        'Debian' => '#A81D33',
        'CentOS' => '#932279',
        'AlmaLinux' => '#FF6B35',
        'Rocky Linux' => '#10B981',
        'Fedora' => '#294172',
        'Windows' => '#0078D4',
        'MikroTik' => '#293462',
        'Other' => '#FCC624'
    ];
    
    return $colors[$osGroup] ?? '#667eea';
}

 
function WhiteLabelServices_rebuildVM($params, $templateId) {
    try {
        WLS_debugLog("Debug - Rebuilding VM for service: " . $params['serviceid'] . " with template: " . $templateId);
        
         
        $vpsDetails = WLSTokenManager::getVPSDetails($params['serviceid']);
        if (!$vpsDetails || !$vpsDetails->wls_service_id || !$vpsDetails->wls_vm_id) {
            return ['error' => 'VM information not found'];
        }
        
        $serviceId = $vpsDetails->wls_service_id;
        $vmId = $vpsDetails->wls_vm_id;
        
         
        $token = WhiteLabelServices_getToken($params);
        if (!$token) {
            return ['error' => 'Authentication failed'];
        }
        
         
        $apiBaseUrl = WhiteLabelServices_getApiBaseUrl($params);
        $url = $apiBaseUrl . "/api/service/{$serviceId}/vms/{$vmId}/rebuild";
        
        $postData = json_encode([
            'template' => $templateId
        ]);
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
        WlsTelemetry::applyCurlHeaders($ch, [
            'Authorization: Bearer ' . $token,
            'Content-Type: application/json'
        ], 'portal_api');
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        if (defined('CURLPROTO_HTTPS')) {
            curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS);
        }
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        WLS_debugLog("Debug - Rebuild API response: HTTP " . $httpCode . " - " . $response);
        
        if ($httpCode === 200 || $httpCode === 202) {
            $existingNotesRaw = Capsule::table('tblhosting')
                ->where('id', (int) $params['serviceid'])
                ->value('notes');
            $orderData = is_string($existingNotesRaw) && $existingNotesRaw !== ''
                ? json_decode($existingNotesRaw, true)
                : [];
            if (!is_array($orderData)) {
                $orderData = [];
            }
            $orderData['WLS_vm_status'] = 'rebuilding';
            $orderData['rebuild_started'] = date('Y-m-d H:i:s');
            $orderData['rebuild_template'] = $templateId;
            
            Capsule::table('tblhosting')
                ->where('id', (int) $params['serviceid'])
                ->update(['notes' => json_encode($orderData)]);
            
            Capsule::table('mod_wls_vps')
                ->where('id', (int) $params['serviceid'])
                ->update([
                    'vm_status' => 'rebuilding',
                    'updated_at' => date('Y-m-d H:i:s')
                ]);
            
            WLS_debugLog("Debug - VM status updated to 'rebuilding' for service: " . $params['serviceid']);
            
            return ['success' => true, 'vm_status' => 'rebuilding'];
        } else {
            $errorData = json_decode($response, true);
            $errorMessage = $errorData['message'] ?? 'Rebuild request failed';
            return ['error' => $errorMessage];
        }
        
    } catch (Throwable $e) {
        WLS_debugLog("Error rebuilding VM: " . $e->getMessage());
        return ['error' => 'Unable to start OS reinstallation right now. Please try again shortly.'];
    }
}

 
function WhiteLabelServices_getProducts($params) {
    return WLSTokenManager::getProducts($params);
}

if (!function_exists('formatBytes')) {
    function formatBytes($bytes) {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max((float) $bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = (int) min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);
        return round($bytes, 2) . ' ' . $units[$pow];
    }
}



 


function WhiteLabelServices_getRDNS($params) {
    try {
         
        $wlsData = Capsule::table('mod_wls_vps')
            ->where('id', $params['serviceid'])
            ->first();
        
        if (!$wlsData || empty($wlsData->wls_service_id)) {
            return ['error' => 'WLS Service ID not found'];
        }
        
        $wlsServiceId = $wlsData->wls_service_id;
        $token = WLSTokenManager::getToken($params);
        
        if (!$token) {
            return ['error' => 'Failed to get API token'];
        }
        
         
        $server = Capsule::table('tblservers')
            ->where('type', 'WhiteLabelServices')
            ->where('disabled', 0)
            ->orderBy('active', 'desc')
            ->first();
            
        if (!$server) {
            return ['error' => 'No active WLS server found'];
        }
        
        $apiBaseUrl = rtrim(WhiteLabelServices_getApiBaseUrl($params), '/');
        $url = $apiBaseUrl . '/api/service/' . rawurlencode((string) $wlsServiceId) . '/rdns';
        
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPGET => true,
            CURLOPT_HTTPHEADER => WlsTelemetry::getHeaders([
                'Authorization: Bearer ' . $token,
                'Accept: application/json'
            ], 'portal_api'),
            CURLOPT_USERAGENT => WlsTelemetry::getUserAgent(),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30
        ]);
        if (defined('CURLPROTO_HTTPS')) {
            curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS);
        }
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 200) {
            $data = json_decode($response, true);
             
            if (isset($data['rdns']) && is_array($data['rdns'])) {
                 
                $allRdns = [];
                foreach ($data['rdns'] as $ip => $rdnsData) {
                    $allRdns[$ip] = [
                        'ip' => $ip,
                        'rdns' => $rdnsData['ptrcontent'] ?? '',
                        'ptrname' => $rdnsData['ptrname'] ?? ''
                    ];
                }
                 
                $primaryIp = $wlsData->ipv4 ?? $params['dedicatedip'] ?? '';
                $primaryRdns = isset($allRdns[$primaryIp]) ? $allRdns[$primaryIp]['rdns'] : '';
                return ['success' => true, 'rdns' => $primaryRdns, 'all_rdns' => $allRdns];
            }
            return ['success' => true, 'rdns' => '', 'all_rdns' => []];
        }
        
        $error = json_decode($response, true);
        return ['error' => $error['message'] ?? 'Failed to get rDNS'];
        
    } catch (Throwable $e) {
        WLS_debugLog("rDNS Fetch Error: " . $e->getMessage());
        return ['error' => 'Unable to fetch rDNS records right now.'];
    }
}

 





function WhiteLabelServices_updateRDNS($params, $rdns, $specificIp = '') {
    try {
         
        $wlsData = Capsule::table('mod_wls_vps')
            ->where('id', $params['serviceid'])
            ->first();
        
        if (!$wlsData || empty($wlsData->wls_service_id)) {
            return ['error' => 'WLS Service ID not found'];
        }
        
        $wlsServiceId = $wlsData->wls_service_id;
        $token = WLSTokenManager::getToken($params);
        
        if (!$token) {
            return ['error' => 'Failed to get API token'];
        }
        
         
        $server = Capsule::table('tblservers')
            ->where('type', 'WhiteLabelServices')
            ->where('disabled', 0)
            ->orderBy('active', 'desc')
            ->first();
            
        if (!$server) {
            return ['error' => 'No active WLS server found'];
        }
        
        $apiBaseUrl = rtrim(WhiteLabelServices_getApiBaseUrl($params), '/');
        $url = $apiBaseUrl . '/api/service/' . rawurlencode((string) $wlsServiceId) . '/rdns';
        
         
        $ip = !empty($specificIp) ? trim((string) $specificIp) : trim((string) ($wlsData->ipv4 ?? $params['dedicatedip'] ?? ''));

        if ($ip === '' || !filter_var($ip, FILTER_VALIDATE_IP)) {
            return ['error' => 'Invalid IP address'];
        }

        // Strict IP ownership allowlist: only permit IPs actually assigned to this service
        $allowedIps = [];
        foreach ([$wlsData->ipv4 ?? '', $wlsData->ipv6 ?? '', $params['dedicatedip'] ?? ''] as $cand) {
            $cand = trim((string) $cand);
            if ($cand !== '' && filter_var($cand, FILTER_VALIDATE_IP)) {
                $allowedIps[strtolower($cand)] = true;
            }
        }
        if (!empty($wlsData->all_ips)) {
            $allIpsArr = json_decode((string) $wlsData->all_ips, true);
            if (is_array($allIpsArr)) {
                foreach ($allIpsArr as $entry) {
                    $c = is_array($entry) ? trim((string) ($entry['ipaddress'] ?? $entry['ip'] ?? '')) : trim((string) $entry);
                    if ($c !== '' && filter_var($c, FILTER_VALIDATE_IP)) {
                        $allowedIps[strtolower($c)] = true;
                    }
                }
            }
        }
        if (!empty($wlsData->vm_interfaces)) {
            $ifaces = json_decode((string) $wlsData->vm_interfaces, true);
            if (is_array($ifaces)) {
                foreach ($ifaces as $iface) {
                    if (!is_array($iface)) continue;
                    foreach (['ip', 'ips', 'ipv4', 'ipv6'] as $k) {
                        if (empty($iface[$k])) continue;
                        if (is_string($iface[$k]) && filter_var(trim($iface[$k]), FILTER_VALIDATE_IP)) {
                            $allowedIps[strtolower(trim($iface[$k]))] = true;
                        } elseif (is_array($iface[$k])) {
                            foreach ($iface[$k] as $sub) {
                                $c = is_array($sub) ? trim((string) ($sub['ipaddress'] ?? $sub['ip'] ?? '')) : trim((string) $sub);
                                if ($c !== '' && filter_var($c, FILTER_VALIDATE_IP)) {
                                    $allowedIps[strtolower($c)] = true;
                                }
                            }
                        }
                    }
                }
            }
        }
        if (!isset($allowedIps[strtolower($ip)])) {
            return ['error' => 'IP address does not belong to this service'];
        }

        $rdns = trim((string) $rdns);
        $rdnsClean = rtrim($rdns, '.');
        if ($rdnsClean === '' || strlen($rdnsClean) > 253 || !preg_match('/^[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?(?:\.[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?)+$/', $rdnsClean)) {
            return ['error' => 'Invalid rDNS hostname format'];
        }
        $rdns = $rdnsClean;

        WLS_debugLog("rDNS Update - URL: " . $url . " IP: " . $ip . " Hostname: " . $rdns);

        $postData = json_encode([
            'id' => (string) $wlsServiceId,
            $ip => $rdns,
        ], JSON_UNESCAPED_SLASHES);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
        WlsTelemetry::applyCurlHeaders($ch, [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Bearer ' . $token
        ], 'portal_api');
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        if (defined('CURLPROTO_HTTPS')) {
            curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS);
        }
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_TIMEOUT, 20);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        if ($curlError) {
            WLS_debugLog("rDNS Update - CURL Error: " . $curlError);
            return ['error' => 'Connection error'];
        }
        
        WLS_debugLog("rDNS Update - Response Code: " . $httpCode . " Response: " . $response);
        
        if ($httpCode === 200) {
            WLS_debugLog("- rDNS updated for service " . $params['serviceid'] . ": " . $rdns);
            return ['success' => true];
        }
        
        $error = json_decode($response, true);
        return ['error' => $error['message'] ?? $error['error'] ?? 'rDNS update failed (HTTP ' . $httpCode . ')'];
        
    } catch (Throwable $e) {
        WLS_debugLog("rDNS Update Error: " . $e->getMessage());
        return ['error' => 'Unable to update rDNS right now. Please try again shortly.'];
    }
}

 



function WhiteLabelServices_performRebuild($params, $templateId) {
    try {
        WLS_debugLog("Rebuild - Starting rebuild for service " . $params['serviceid'] . " with template: " . $templateId);
        
         
        $wlsData = Capsule::table('mod_wls_vps')
            ->where('id', $params['serviceid'])
            ->first();
        
        if (!$wlsData || empty($wlsData->wls_service_id)) {
            WLS_debugLog("Rebuild Error - No WLS service ID found for service " . $params['serviceid']);
            return ['error' => 'WLS Service ID not found'];
        }
        
        if (empty($wlsData->wls_vm_id)) {
            WLS_debugLog("Rebuild Error - No VM ID found for service " . $params['serviceid']);
            return ['error' => 'VM ID not found'];
        }
        
        $wlsServiceId = $wlsData->wls_service_id;
        $vmId = $wlsData->wls_vm_id;
        
        WLS_debugLog("Rebuild - Service ID: " . $wlsServiceId . ", VM ID: " . $vmId);
        
        $token = WLSTokenManager::getToken($params);
        
        if (!$token) {
            WLS_debugLog("Rebuild Error - Failed to get API token");
            return ['error' => 'Failed to get API token'];
        }
        
        $baseUrl = WLSTokenManager::getApiBaseUrl($params);
        $url = $baseUrl . '/api/service/' . $wlsServiceId . '/vms/' . $vmId . '/rebuild';
        
        WLS_debugLog("Rebuild - Calling API: " . $url);
        
         
        $postData = json_encode(['template' => $templateId]);
        
        WLS_debugLog("Rebuild - POST data: " . $postData);
        
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $postData,
            CURLOPT_HTTPHEADER => WlsTelemetry::getHeaders([
                'Authorization: Bearer ' . $token,
                'Accept: application/json',
                'Content-Type: application/json'
            ], 'portal_api'),
            CURLOPT_USERAGENT => WlsTelemetry::getUserAgent(),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 60
        ]);
        if (defined('CURLPROTO_HTTPS')) {
            curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS);
        }
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        WLS_debugLog("Rebuild - HTTP Code: " . $httpCode . ", Response: " . substr($response, 0, 500));
        
        if ($curlError) {
            WLS_debugLog("Rebuild - CURL Error: " . $curlError);
            return ['error' => 'Temporary connection error. Please try again shortly.'];
        }
        
        $responseData = json_decode($response, true);
        
         
        if ($httpCode === 200 && isset($responseData['status']) && $responseData['status'] == 1) {
             
            Capsule::table('mod_wls_vps')
                ->where('id', $params['serviceid'])
                ->update([
                    'vm_status' => 'rebuilding',
                    'updated_at' => date('Y-m-d H:i:s')
                ]);
            
            WLS_debugLog("- Rebuild initiated for service " . $params['serviceid'] . " with template: " . $templateId);
            
             
            WhiteLabelServices_AddToQueue('check_vm_status', [
                'service_id' => $params['serviceid'],
                'wls_service_id' => $wlsServiceId,
                'wls_vm_id' => $vmId,
                'attempt' => 1,
                'action' => 'rebuild_check',
                'stage' => 'check_vm_details'
            ]);
            
            return [
                'success' => true, 
                'message' => 'Rebuild initiated successfully',
                'locked' => true,
                'vm_status' => 'rebuilding'
            ];
        }
        
        $errorMsg = $responseData['message'] ?? $responseData['error'] ?? 'Rebuild failed';
        WLS_debugLog("- Rebuild failed for service " . $params['serviceid'] . ": " . $errorMsg);
        return ['error' => $errorMsg];
        
    } catch (Throwable $e) {
        WLS_debugLog("- Rebuild exception for service " . $params['serviceid'] . ": " . $e->getMessage());
        return ['error' => 'Unable to start OS reinstallation right now. Please try again shortly.'];
    }
}

 



function WhiteLabelServices_SyncAllVMData() {
    $syncLockToken = null;
    try {
        $syncLockToken = WLSTokenManager::acquireCronLock('wls_vm_sync', 300);
        if (!$syncLockToken) {
            return 0;
        }
        
        WLS_debugLog("Sync - Starting VM data sync for all active services");
        
        $services = Capsule::table('tblhosting')
            ->join('tblproducts', 'tblhosting.packageid', '=', 'tblproducts.id')
            ->leftJoin('mod_wls_vps', 'mod_wls_vps.id', '=', 'tblhosting.id')
            ->whereIn('tblhosting.domainstatus', ['Active', 'Suspended'])
            ->where('tblproducts.servertype', 'WhiteLabelServices')
            ->whereNotNull('mod_wls_vps.wls_service_id')
            ->orderByRaw('CASE WHEN mod_wls_vps.last_sync IS NULL THEN 0 ELSE 1 END ASC')
            ->orderBy('mod_wls_vps.last_sync', 'asc')
            ->limit(40)
            ->select('tblhosting.*')
            ->get();
        
        if (empty($services) || count($services) == 0) {
            WLS_debugLog("Sync - No active WLS services found");
            return 0;
        }
        
        WLS_debugLog("Sync - Found " . count($services) . " active services to sync");
        
        $server = Capsule::table('tblservers')
            ->where('type', 'WhiteLabelServices')
            ->where('disabled', 0)
            ->orderBy('active', 'desc')
            ->first();
            
        if (!$server) {
            WLS_debugLog("Sync - No active WLS server found");
            return 0;
        }
        
        $params = [
            'serverid' => $server->id,
            'serverhostname' => $server->hostname,
            'serverusername' => $server->username,
            'serverpassword' => decrypt($server->password)
        ];
        
        $token = WhiteLabelServices_getToken($params);
        if (!$token) {
            WLS_debugLog("Sync - Failed to get API token");
            return 0;
        }
        
        $syncedCount = 0;
        
        foreach ($services as $service) {
            try {
                $vpsDetails = WLSTokenManager::getVPSDetails($service->id);
                if (!$vpsDetails || !$vpsDetails->wls_service_id) {
                    continue;
                }
                if ($vpsDetails->last_sync) {
                    $lastSync = strtotime($vpsDetails->last_sync);
                    if ($lastSync && (time() - $lastSync) < 300) {
                        continue;
                    }
                }
                $vmParams = array_merge($params, array('serviceid' => $service->id));
                $syncResult = WhiteLabelServices_SyncVMFromAPI($vmParams);
                if (!empty($syncResult['success'])) {
                    $syncedCount++;
                    WLS_debugLog("Sync - Synced service: " . $service->id . (isset($syncResult['reconciled']) ? ' (' . $syncResult['reconciled'] . ')' : ''));
                } else {
                    // Advance last_sync even on error so failing rows cycle to the back instead of head-of-line blocking healthy VMs
                    try {
                        Capsule::table('mod_wls_vps')->where('id', (int) $service->id)->update(['last_sync' => date('Y-m-d H:i:s')]);
                    } catch (Throwable $touchErr) {}
                }
                usleep(100000);
            } catch (Throwable $e) {
                WLS_debugLog("Sync Error for service " . $service->id . ": " . $e->getMessage());
                try {
                    Capsule::table('mod_wls_vps')->where('id', (int) $service->id)->update(['last_sync' => date('Y-m-d H:i:s')]);
                } catch (Throwable $touchErr) {}
                continue;
            }
        }
        
        WLS_debugLog("Sync - Completed. Synced " . $syncedCount . " VM(s)");
        return $syncedCount;
        
    } catch (Throwable $e) {
        WLS_debugLog("Sync Error: " . $e->getMessage());
        return 0;
    } finally {
        if ($syncLockToken) {
            WLSTokenManager::releaseCronLock('wls_vm_sync', $syncLockToken);
        }
    }
}

function WhiteLabelServices_RunFxDriftGuard() {
    try {
        WLSTokenManager::ensureTablesExist();
        if (!Capsule::schema()->hasTable('mod_wls_settings')) {
            return;
        }
        $rawPluck = Capsule::table('mod_wls_settings')
            ->whereIn('setting_key', ['fx_drift_alert_pct', 'fx_auto_reprice_mode', 'fx_floor_margin', 'wls_fx_baseline_json'])
            ->pluck('setting_value', 'setting_key');
        $cfg = is_array($rawPluck) ? $rawPluck : (is_object($rawPluck) && method_exists($rawPluck, 'all') ? $rawPluck->all() : []);

        $mode = strtolower(trim((string) ($cfg['fx_auto_reprice_mode'] ?? 'notify')));
        if ($mode === 'disabled') {
            return;
        }
        $thresholdPct = isset($cfg['fx_drift_alert_pct']) ? (float) $cfg['fx_drift_alert_pct'] : 3.0;
        $floorMargin = isset($cfg['fx_floor_margin']) ? (float) $cfg['fx_floor_margin'] : 15.0;
        if ($thresholdPct <= 0.0) {
            return;
        }

        $rawCurr = Capsule::table('tblcurrencies')->get();
        $currRows = is_array($rawCurr) ? $rawCurr : (is_object($rawCurr) && method_exists($rawCurr, 'all') ? $rawCurr->all() : []);
        $currentRates = [];
        foreach ($currRows as $c) {
            $code = strtoupper(trim((string) ($c->code ?? '')));
            $rate = (float) ($c->rate ?? 1.0);
            if ($code !== '' && $rate > 0) {
                $currentRates[$code] = ['id' => (int) $c->id, 'rate' => $rate];
            }
        }
        if (empty($currentRates)) {
            return;
        }

        if (!isset($currentRates['USD'])) {
            WLS_debugLog('RunFxDriftGuard skipped: USD currency is missing from tblcurrencies.');
            return;
        }
        $usdInfo = $currentRates['USD'];
        $usdId = (int) ($usdInfo['id'] ?? 1);
        $usdRate = max(0.000001, (float) ($usdInfo['rate'] ?? 1.0));

        // Track USD-relative exchange rate (units of currency per 1 USD) so non-USD default currencies (e.g. TRY rate=1.0) also detect FX drift
        $usdRelativeRates = [];
        foreach ($currentRates as $code => $info) {
            $usdRelativeRates[$code] = $info['rate'] / $usdRate;
        }

        $baseline = !empty($cfg['wls_fx_baseline_json']) ? json_decode((string) $cfg['wls_fx_baseline_json'], true) : null;
        if (!is_array($baseline) || empty($baseline)) {
            Capsule::table('mod_wls_settings')->updateOrInsert(
                ['setting_key' => 'wls_fx_baseline_json'],
                ['setting_value' => json_encode($usdRelativeRates), 'updated_at' => date('Y-m-d H:i:s')]
            );
            return;
        }

        $drifts = [];
        foreach ($currentRates as $code => $info) {
            if ((int) $info['id'] === $usdId) continue;
            if (!isset($baseline[$code]) || (float) $baseline[$code] <= 0) continue;
            $oldR = (float) $baseline[$code];
            $newR = (float) $usdRelativeRates[$code];
            $pct = abs(($newR - $oldR) / $oldR) * 100.0;
            if ($pct >= $thresholdPct) {
                $drifts[$code] = ['old' => round($oldR, 6), 'new' => round($newR, 6), 'pct' => round($pct, 2), 'id' => $info['id'], 'mult' => $newR];
            }
        }

        if (empty($drifts)) {
            return;
        }

        $repricedCount = 0;
        if ($mode === 'auto' && $floorMargin >= 0) {
            $rawPids = Capsule::table('tblproducts')->where('servertype', 'WhiteLabelServices')->pluck('id');
            $pids = is_array($rawPids) ? $rawPids : (is_object($rawPids) && method_exists($rawPids, 'all') ? $rawPids->all() : []);
            $cycleCols = ['monthly', 'quarterly', 'semiannually', 'annually', 'biennially', 'triennially'];

            // Reprice WLS products AND their linked configurable option sub-items from the USD retail anchor
            // ($basePricing already includes the reseller's USD markup — never double-apply fx_floor_margin on top of USD retail).
            $repriceTarget = function ($type, $relId) use ($usdId, $drifts, $cycleCols, $floorMargin, &$repricedCount) {
                $basePricing = Capsule::table('tblpricing')->where('type', $type)->where('relid', (int) $relId)->where('currency', $usdId)->first();
                if (!$basePricing) return;
                foreach ($drifts as $code => $dr) {
                    if ((int) $dr['id'] === $usdId) continue;
                    $existingRow = Capsule::table('tblpricing')->where('type', $type)->where('relid', (int) $relId)->where('currency', (int) $dr['id'])->first();
                    if (!$existingRow) continue;
                    $mult = (float) $dr['mult'];
                    $upd = [];
                    foreach ($cycleCols as $col) {
                        $val = (float) ($basePricing->{$col} ?? -1);
                        if ($val > 0) {
                            $conv = $val * $mult;
                            $curLocal = (float) ($existingRow->{$col} ?? 0);
                            // On local currency weakening ($conv > $curLocal), track exact USD retail parity ($conv).
                            // On local currency strengthening ($conv < $curLocal), when fx_floor_margin > 0 avoid cutting existing local price below current floor.
                            $targetVal = ($floorMargin > 0 && $curLocal > $conv && $dr['new'] < $dr['old'])
                                ? $curLocal
                                : $conv;
                            if ($type === 'product' && $targetVal < 1000.0) {
                                $psych = floor($targetVal) + 0.99;
                                if ($psych < $targetVal) $psych += 1.00;
                                $finalVal = $psych;
                            } else {
                                $finalVal = ceil($targetVal * 100.0) / 100.0;
                            }
                            $upd[$col] = number_format($finalVal, 2, '.', '');
                        }
                    }
                    if (!empty($upd)) {
                        Capsule::table('tblpricing')->where('type', $type)->where('relid', (int) $relId)->where('currency', (int) $dr['id'])->update($upd);
                        $repricedCount++;
                    }
                }
            };

            foreach ($pids as $pid) {
                $repriceTarget('product', (int) $pid);
            }
            if (!empty($pids)) {
                $rawGids = Capsule::table('tblproductconfiglinks')->whereIn('pid', $pids)->pluck('gid');
                $gids = is_array($rawGids) ? $rawGids : (is_object($rawGids) && method_exists($rawGids, 'all') ? $rawGids->all() : []);
                if (!empty($gids)) {
                    $rawOptIds = Capsule::table('tblproductconfigoptions')->whereIn('gid', $gids)->pluck('id');
                    $optIds = is_array($rawOptIds) ? $rawOptIds : (is_object($rawOptIds) && method_exists($rawOptIds, 'all') ? $rawOptIds->all() : []);
                    if (!empty($optIds)) {
                        $rawSubIds = Capsule::table('tblproductconfigoptionssub')->whereIn('configid', $optIds)->pluck('id');
                        $subIds = is_array($rawSubIds) ? $rawSubIds : (is_object($rawSubIds) && method_exists($rawSubIds, 'all') ? $rawSubIds->all() : []);
                        foreach ($subIds as $sid) {
                            $repriceTarget('configoptions', (int) $sid);
                        }
                    }
                }
            }
        }

        $lines = [];
        foreach ($drifts as $code => $dr) {
            $lines[] = "{$code}/USD: {$dr['old']} -> {$dr['new']} ({$dr['pct']}% drift)";
        }
        $msg = 'FX Rate Drift Detected: ' . implode(', ', $lines) . ($repricedCount > 0 ? " | Auto-repriced {$repricedCount} product/option currency row(s)." : ' | Mode: Notify Only (check Products Manager / P&L).');
        if (function_exists('logActivity')) {
            logActivity('WLS: ' . $msg);
        }
        if (class_exists('WlsNotifier')) {
            WlsNotifier::notify('fx_drift', 'WLS FX Exchange Rate Drift Alert', $msg, 'warning', ['drifts' => $drifts, 'repriced' => $repricedCount], 21600);
        }
        if (function_exists('sendAdminNotification')) {
            try {
                sendAdminNotification('system', 'WLS FX Rate Drift Alert', '<p>' . htmlspecialchars($msg, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>');
            } catch (Throwable $e) {
            }
        }

        // Refresh baseline after alerting/repricing
        Capsule::table('mod_wls_settings')->updateOrInsert(
            ['setting_key' => 'wls_fx_baseline_json'],
            ['setting_value' => json_encode($usdRelativeRates), 'updated_at' => date('Y-m-d H:i:s')]
        );
    } catch (Throwable $e) {
        WLS_debugLog('RunFxDriftGuard error: ' . $e->getMessage());
    }
}

/**
 * Daily catalog spec/description drift checker (traffic quota, CPU, RAM, disk, port, etc.).
 * Modes (mod_wls_settings.catalog_spec_sync_mode):
 *   - 'notify'   (default): alert via WlsNotifier + WlsAuditLog; never overwrite reseller copy
 *   - 'marker'            : auto-update only <!-- wls:specs -->...<!-- /wls:specs --> blocks, alert for unmarked ones
 *   - 'disabled'          : skip check
 */
function WhiteLabelServices_RunCatalogSpecSync() {
    try {
        WLSTokenManager::ensureTablesExist();
        if (!Capsule::schema()->hasTable('mod_wls_settings')) {
            return 0;
        }
        if (!class_exists('WlsCatalogHelper')) {
            $helperPath = __DIR__ . '/lib/WlsCatalogHelper.php';
            if (is_file($helperPath)) {
                require_once $helperPath;
            } else {
                return 0;
            }
        }

        $rawCfg = Capsule::table('mod_wls_settings')
            ->whereIn('setting_key', ['catalog_spec_sync_mode', 'product_desc_ack_hashes', 'product_desc_notified_hashes'])
            ->pluck('setting_value', 'setting_key');
        $cfg = is_array($rawCfg) ? $rawCfg : (is_object($rawCfg) && method_exists($rawCfg, 'all') ? $rawCfg->all() : []);

        $mode = strtolower(trim((string) ($cfg['catalog_spec_sync_mode'] ?? 'notify')));
        if (!in_array($mode, ['notify', 'marker', 'disabled'], true)) {
            $mode = 'notify';
        }
        if ($mode === 'disabled') {
            return 0;
        }

        $ackHashes = (!empty($cfg['product_desc_ack_hashes']) && is_string($cfg['product_desc_ack_hashes']))
            ? (json_decode($cfg['product_desc_ack_hashes'], true) ?: [])
            : [];
        $notifiedHashes = (!empty($cfg['product_desc_notified_hashes']) && is_string($cfg['product_desc_notified_hashes']))
            ? (json_decode($cfg['product_desc_notified_hashes'], true) ?: [])
            : [];
        if (!is_array($ackHashes)) {
            $ackHashes = [];
        }
        if (!is_array($notifiedHashes)) {
            $notifiedHashes = [];
        }

        $server = Capsule::table('tblservers')
            ->where('type', 'WhiteLabelServices')
            ->where('disabled', 0)
            ->orderBy('active', 'desc')
            ->first();
        if (!$server) {
            return 0;
        }
        $params = [
            'serverid' => (int) $server->id,
            'serverhostname' => (string) $server->hostname,
            'serverusername' => (string) $server->username,
            'serverpassword' => decrypt((string) $server->password),
        ];
        $token = WLSTokenManager::getToken($params);
        if (!$token) {
            return 0;
        }
        $apiBaseUrl = rtrim(WhiteLabelServices_getApiBaseUrl($params), '/');

        // Build live product description map from supported categories (only a handful of HTTP calls)
        $catRes = WhiteLabelServices_ApiCall($apiBaseUrl . '/api/category', $token, 'GET', null, 'catalog_spec_sync');
        $categories = is_array($catRes['body']['categories'] ?? null) ? $catRes['body']['categories'] : [];
        $supportedSlugs = ['clouds', 'vps', 'cloud', 'cloud-server', 'cloud-vps', 'containers', 'container'];
        $catIdsToScan = [];
        foreach ($categories as $cat) {
            $slug = strtolower((string) ($cat['slug'] ?? ''));
            $cid = isset($cat['id']) ? (string) $cat['id'] : '';
            if ($cid !== '' && ((int) $cid === 77 || in_array($slug, $supportedSlugs, true))) {
                $catIdsToScan[$cid] = true;
            }
            if (!empty($cat['subcategories']) && is_array($cat['subcategories'])) {
                foreach ($cat['subcategories'] as $sub) {
                    $subSlug = strtolower((string) ($sub['slug'] ?? ''));
                    $subId = isset($sub['id']) ? (string) $sub['id'] : '';
                    if ($subId !== '' && ((int) $subId === 77 || in_array($subSlug, $supportedSlugs, true))) {
                        $catIdsToScan[$subId] = true;
                    }
                }
            }
        }
        // Always poll reseller-exclusive category #77 even if omitted from /api/category
        $catIdsToScan['77'] = true;
        $liveById = [];
        foreach (array_keys($catIdsToScan) as $cid) {
            $prodRes = WhiteLabelServices_ApiCall($apiBaseUrl . '/api/category/' . rawurlencode($cid) . '/product', $token, 'GET', null, 'catalog_spec_sync');
            $prods = is_array($prodRes['body']['products'] ?? null) ? $prodRes['body']['products'] : [];
            foreach ($prods as $prod) {
                if (isset($prod['id']) && isset($prod['description'])) {
                    $liveById[(string) $prod['id']] = (string) $prod['description'];
                }
            }
        }
        if (empty($liveById)) {
            return 0;
        }

        $wlsApiIdx = WhiteLabelServices_SemanticKeyToConfigOptionIndex('wls_api_product');
        $wlsApiCol = $wlsApiIdx ? WhiteLabelServices_ConfigOptionFieldName($wlsApiIdx) : 'configoption1';
        $whmcsProds = Capsule::table('tblproducts')
            ->select('id', 'name', 'description', Capsule::raw('`' . $wlsApiCol . '` as wls_id'))
            ->where('servertype', 'WhiteLabelServices')
            ->where('retired', 0)
            ->get();

        $nowSql = date('Y-m-d H:i:s');
        $autoUpdated = [];
        $pendingAlerts = [];
        $notifiedDirty = false;
        $ackDirty = false;

        foreach ($whmcsProds as $p) {
            $pid = (int) $p->id;
            $wlsId = (string) WhiteLabelServices_ExtractProductId((string) ($p->wls_id ?? ''));
            if ($wlsId === '' || !isset($liveById[$wlsId])) {
                continue;
            }
            $localDesc = (string) ($p->description ?? '');
            $apiDesc = $liveById[$wlsId];
            $localHash = WlsCatalogHelper::descriptionHash($localDesc);
            $apiHash = WlsCatalogHelper::descriptionHash($apiDesc);
            if ($apiHash === '' || $apiHash === $localHash || ($ackHashes[(string) $pid] ?? '') === $apiHash) {
                continue;
            }

            $localSpecs = WlsCatalogHelper::extractSpecsSummary($localDesc);
            $apiSpecs = WlsCatalogHelper::extractSpecsSummary($apiDesc);
            $diffs = WlsCatalogHelper::diffSpecs($localSpecs, $apiSpecs);
            $diffParts = [];
            foreach ($diffs as $df) {
                $diffParts[] = $df['label_en'] . ': ' . ($df['old'] !== '' ? $df['old'] : '—') . ' → ' . ($df['new'] !== '' ? $df['new'] : '—');
            }
            $summaryLine = $p->name . ' (#' . $pid . '): ' . (!empty($diffParts) ? implode(', ', $diffParts) : 'description text updated');

            if ($mode === 'marker' && WlsCatalogHelper::hasSpecsMarker($localDesc)) {
                $applied = WlsCatalogHelper::applyDescriptionUpdate($localDesc, $apiDesc, 'marker');
                if (!empty($applied['ok'])) {
                    Capsule::table('mod_wls_settings')->updateOrInsert(
                        ['setting_key' => 'product_desc_backup_' . $pid],
                        ['setting_value' => $localDesc, 'updated_at' => $nowSql]
                    );
                    Capsule::table('tblproducts')->where('id', $pid)->update([
                        'description' => $applied['html'],
                        'updated_at' => $nowSql,
                    ]);
                    $ackHashes[(string) $pid] = $apiHash;
                    $ackDirty = true;
                    $autoUpdated[] = $summaryLine;
                    continue;
                }
            }

            // Deduplicate repeated daily alerts for the exact same upstream hash
            if (($notifiedHashes[(string) $pid] ?? '') !== $apiHash) {
                $pendingAlerts[] = $summaryLine;
                $notifiedHashes[(string) $pid] = $apiHash;
                $notifiedDirty = true;
            }
        }

        if ($ackDirty) {
            Capsule::table('mod_wls_settings')->updateOrInsert(
                ['setting_key' => 'product_desc_ack_hashes'],
                ['setting_value' => json_encode($ackHashes), 'updated_at' => $nowSql]
            );
        }
        if ($notifiedDirty) {
            Capsule::table('mod_wls_settings')->updateOrInsert(
                ['setting_key' => 'product_desc_notified_hashes'],
                ['setting_value' => json_encode($notifiedHashes), 'updated_at' => $nowSql]
            );
        }

        if (!empty($autoUpdated)) {
            $msg = 'Catalog Specs Auto-Updated (marker block only): ' . implode(' | ', $autoUpdated);
            if (class_exists('WlsAuditLog')) {
                WlsAuditLog::record(0, 'catalog_desc_sync', 'ok', $msg);
            }
            if (class_exists('WlsNotifier')) {
                WlsNotifier::notify('catalog_spec_change', 'WLS Catalog Specs Updated', $msg, 'info', ['count' => count($autoUpdated)], 3600);
            }
        }
        if (!empty($pendingAlerts)) {
            $msg = 'Upstream Catalog Spec/Description Changes Detected: ' . implode(' | ', $pendingAlerts);
            if (class_exists('WlsAuditLog')) {
                WlsAuditLog::record(0, 'catalog_desc_sync', 'info', $msg);
            }
            if (class_exists('WlsNotifier')) {
                WlsNotifier::notify('catalog_spec_change', 'WLS Product Specs Changed (' . count($pendingAlerts) . ')', $msg, 'warning', ['count' => count($pendingAlerts)], 3600);
            }
        }

        return count($autoUpdated) + count($pendingAlerts);
    } catch (Throwable $e) {
        WLS_debugLog('RunCatalogSpecSync error: ' . $e->getMessage());
        return 0;
    }
}
