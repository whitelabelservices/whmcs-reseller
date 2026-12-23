<?php

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

use WHMCS\Database\Capsule;

class WlsResellerProgram {
    const RESELLER_EXCLUSIVE_CATEGORY_ID = 77;
    const RESELLER_EXCLUSIVE_PRODUCTS_KEY = 'reseller_exclusive_product_ids';
    const CACHE_PREFIX = 'reseller_api_cache_';
    const CACHE_BUCKETS = ['status', 'plans', 'services', 'history', 'packages'];
    const CACHE_MAX_BYTES = 60000;
    const STATUS_TTL = 600;   // 10 min
    const PLANS_TTL = 900;    // 15 min
    const SERVICES_TTL = 600; // 10 min
    const HISTORY_TTL = 600;  // 10 min
    const PACKAGES_TTL = 600; // 10 min

    const ALLOWED_PANELS = ['whmcs', 'wisecp', 'own', 'none'];
    const TERMINAL_AUTH_CODES = ['owner_only', 'wronglogin', 'invalid_brand_host', 'program_not_available'];

    public static function isResellerExclusiveCategory($categoryId) {
        return ((int) $categoryId) === self::RESELLER_EXCLUSIVE_CATEGORY_ID;
    }

    /**
     * Persist and query WHMCS product IDs imported from reseller-exclusive category #77
     * so they stay flagged non-discountable and isolated from retail upgrade ladders.
     */
    public static function getResellerExclusiveProductIds() {
        try {
            if (!Capsule::schema()->hasTable('mod_wls_settings')) {
                return [];
            }
            $raw = Capsule::table('mod_wls_settings')
                ->where('setting_key', self::RESELLER_EXCLUSIVE_PRODUCTS_KEY)
                ->value('setting_value');
            if (!is_string($raw) || $raw === '') {
                return [];
            }
            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) {
                return [];
            }
            $out = [];
            foreach ($decoded as $pid => $meta) {
                if (is_numeric($pid) && (int) $pid > 0) {
                    $out[(int) $pid] = is_array($meta) ? $meta : ['wls_id' => (string) $meta, 'category_id' => self::RESELLER_EXCLUSIVE_CATEGORY_ID];
                } elseif (is_numeric($meta) && (int) $meta > 0) {
                    $out[(int) $meta] = ['wls_id' => '', 'category_id' => self::RESELLER_EXCLUSIVE_CATEGORY_ID];
                }
            }
            return $out;
        } catch (Throwable $e) {
            return [];
        }
    }

    public static function markProductResellerExclusive($whmcsProductId, $wlsProductId = '') {
        $pid = (int) $whmcsProductId;
        if ($pid <= 0) {
            return false;
        }
        try {
            if (!Capsule::schema()->hasTable('mod_wls_settings')) {
                return false;
            }
            $map = self::getResellerExclusiveProductIds();
            $map[$pid] = [
                'wls_id' => (string) $wlsProductId,
                'category_id' => self::RESELLER_EXCLUSIVE_CATEGORY_ID,
                'marked_at' => date('Y-m-d H:i:s'),
            ];
            $encoded = json_encode($map, JSON_UNESCAPED_UNICODE);
            if ($encoded === false) {
                return false;
            }
            Capsule::table('mod_wls_settings')->updateOrInsert(
                ['setting_key' => self::RESELLER_EXCLUSIVE_PRODUCTS_KEY],
                ['setting_value' => $encoded, 'updated_at' => date('Y-m-d H:i:s')]
            );
            return true;
        } catch (Throwable $e) {
            if (function_exists('WLS_debugLog')) {
                WLS_debugLog('WlsResellerProgram::markProductResellerExclusive error: ' . $e->getMessage());
            }
            return false;
        }
    }

    public static function isProductResellerExclusive($whmcsProductId) {
        $pid = (int) $whmcsProductId;
        if ($pid <= 0) {
            return false;
        }
        $map = self::getResellerExclusiveProductIds();
        return isset($map[$pid]);
    }

    /**
     * Resolve active WLS server params cleanly.
     */
    public static function resolveServerParams(array $params = []) {
        if (!empty($params['serverid']) && (int) $params['serverid'] > 0
            && !empty($params['serverhostname'])
            && isset($params['serverusername'])
            && isset($params['serverpassword']) && (string) $params['serverpassword'] !== '') {
            return $params;
        }
        try {
            $server = Capsule::table('tblservers')
                ->where('type', 'WhiteLabelServices')
                ->where('disabled', 0)
                ->orderBy('active', 'desc')
                ->first();
            if (!$server) {
                return $params;
            }
            $password = '';
            if (!empty($server->password) && function_exists('decrypt')) {
                try {
                    $password = decrypt((string) $server->password);
                } catch (Throwable $e) {
                    $password = '';
                }
            }
            return array_merge($params, [
                'serverid' => (int) $server->id,
                'serverhostname' => (string) $server->hostname,
                'serverusername' => (string) $server->username,
                'serverpassword' => $password,
            ]);
        } catch (Throwable $e) {
            return $params;
        }
    }

    /**
     * Check whether an API response array contains an error field or error codes.
     */
    public static function extractErrorCodes($decoded) {
        if (!is_array($decoded) || empty($decoded['error'])) {
            return [];
        }
        $errs = is_array($decoded['error']) ? $decoded['error'] : [$decoded['error']];
        $codes = [];
        foreach ($errs as $e) {
            if (is_string($e) && trim($e) !== '') {
                $codes[] = trim($e);
            } elseif (is_scalar($e) && (string) $e !== '') {
                $codes[] = (string) $e;
            } elseif (is_array($e)) {
                $codes[] = isset($e['code']) && is_scalar($e['code']) ? (string) $e['code'] : 'api_error';
            }
        }
        return $codes;
    }

    /**
     * Check if response carries a retryable token error (never retries terminal account errors).
     */
    public static function isAuthError($httpCode, $decoded) {
        $codes = array_map('strtolower', self::extractErrorCodes($decoded));
        foreach (self::TERMINAL_AUTH_CODES as $term) {
            if (in_array($term, $codes, true)) {
                return false;
            }
        }
        if (in_array('unauthorized', $codes, true) || in_array('invalid_token', $codes, true)) {
            return true;
        }
        return ((int) $httpCode === 401);
    }

    /**
     * Human-readable error message mapping for documented Reseller API error codes.
     */
    public static function humanizeError(array $codes, $lang = 'en', $fallback = '') {
        $isTr = ($lang === 'tr');
        $map = [
            'unauthorized' => $isTr ? 'Oturum jetonu geçersiz veya süresi dolmuş.' : 'API token is invalid or expired.',
            'invalid_token' => $isTr ? 'Oturum jetonu geçersiz veya süresi dolmuş.' : 'API token is invalid or expired.',
            'wronglogin' => $isTr ? 'API kullanıcı adı veya parola hatalı.' : 'API username or password is incorrect.',
            'owner_only' => $isTr ? 'Bu alan yalnızca hesap sahibi bilgileriyle kullanılabilir (alt kullanıcı erişemez).' : 'Only the account owner credentials can access the Reseller API.',
            'invalid_brand_host' => $isTr ? 'Hesap bu portal adresine ait değil.' : 'Account does not belong to this portal hostname.',
            'program_not_available' => $isTr ? 'Bayilik programı bu hesapta kullanılamıyor.' : 'The reseller program is not available for this account.',
            'already_reseller' => $isTr ? 'Bu hesap zaten aktif bir bayi.' : 'This account is already an active reseller.',
            'already_applied' => $isTr ? 'Bekleyen bir bayilik başvurunuz zaten bulunuyor.' : 'A reseller application is already pending review.',
            'wait_before_applying_again' => $isTr ? 'Yeniden başvuru için bekleme süresi henüz dolmadı.' : 'Please wait until the re-application cooldown date.',
            'on_hold' => $isTr ? 'Hesabınız şu an incelemede. Lütfen destek talebi açın.' : 'Your account is currently on hold. Please open a support ticket.',
            'invalid_form' => $isTr ? 'Form alanları geçersiz. Lütfen bilgilerinizi kontrol edin.' : 'Invalid application form fields.',
            'about_too_short' => $isTr ? 'Açıklama alanı en az 10 karakter olmalıdır.' : 'The description must be at least 10 characters.',
            'text_too_long' => $isTr ? 'Girilen metin izin verilen karakter sınırını aşıyor.' : 'One of the fields exceeds the maximum length.',
            'busy' => $isTr ? 'Sistem kısa süreli meşgul. Birkaç saniye sonra tekrar deneyin.' : 'The system is temporarily busy. Please try again shortly.',
            'internal_error' => $isTr ? 'Beklenmeyen bir portal hatası oluştu.' : 'An unexpected portal error occurred.',
        ];
        foreach ($codes as $code) {
            $k = strtolower((string) $code);
            if (isset($map[$k])) {
                return $map[$k];
            }
        }
        if ($fallback !== '') {
            return $fallback;
        }
        return !empty($codes) ? implode(', ', $codes) : ($isTr ? 'Bayilik API isteği başarısız.' : 'Reseller API request failed.');
    }

    /**
     * Validate POST /reseller/apply input strictly before sending.
     */
    public static function validateApplyInput(array $input) {
        $rawAbout = $input['about'] ?? '';
        $rawPanel = $input['panel'] ?? 'whmcs';
        $rawSite = $input['site'] ?? '';
        if (!is_scalar($rawAbout) || !is_scalar($rawPanel) || !is_scalar($rawSite)) {
            return ['ok' => false, 'error_code' => 'invalid_form'];
        }
        $about = trim((string) $rawAbout);
        $panel = strtolower(trim((string) $rawPanel));
        $site = trim((string) $rawSite);

        $aboutLen = function_exists('mb_strlen') ? mb_strlen($about, 'UTF-8') : strlen($about);
        $siteLen = function_exists('mb_strlen') ? mb_strlen($site, 'UTF-8') : strlen($site);

        if ($aboutLen < 10) {
            return ['ok' => false, 'error_code' => 'about_too_short'];
        }
        if ($aboutLen > 1000) {
            return ['ok' => false, 'error_code' => 'text_too_long'];
        }
        if (!in_array($panel, self::ALLOWED_PANELS, true)) {
            return ['ok' => false, 'error_code' => 'invalid_form'];
        }
        if ($siteLen > 190) {
            return ['ok' => false, 'error_code' => 'text_too_long'];
        }

        $payload = [
            'about' => $about,
            'panel' => $panel,
        ];
        if ($site !== '') {
            $payload['site'] = $site;
        }
        return ['ok' => true, 'payload' => $payload];
    }

    private static function cacheKey($serverId, $bucket) {
        $sid = max(0, (int) $serverId);
        return self::CACHE_PREFIX . $sid . '_' . preg_replace('/[^a-z0-9_]/i', '', (string) $bucket);
    }

    private static function readCache($serverId, $bucket, $ttl) {
        try {
            if (!Capsule::schema()->hasTable('mod_wls_settings')) {
                return null;
            }
            $raw = Capsule::table('mod_wls_settings')
                ->where('setting_key', self::cacheKey($serverId, $bucket))
                ->value('setting_value');
            if (!is_string($raw) || $raw === '') {
                return null;
            }
            $decoded = json_decode($raw, true);
            if (!is_array($decoded) || !isset($decoded['ts']) || !isset($decoded['data'])) {
                return null;
            }
            if ((time() - (int) $decoded['ts']) >= (int) $ttl) {
                return null;
            }
            return $decoded['data'];
        } catch (Throwable $e) {
            return null;
        }
    }

    private static function writeCache($serverId, $bucket, $data) {
        try {
            if (!Capsule::schema()->hasTable('mod_wls_settings')) {
                return;
            }
            $encoded = json_encode(['ts' => time(), 'data' => $data], JSON_UNESCAPED_UNICODE);
            if ($encoded === false) {
                return;
            }
            // mod_wls_settings.setting_value is TEXT (64 KB); skip oversized payloads rather than silently truncating
            if (strlen($encoded) > self::CACHE_MAX_BYTES) {
                if (function_exists('WLS_debugLog')) {
                    WLS_debugLog("WlsResellerProgram::writeCache skipped '{$bucket}' (" . strlen($encoded) . ' bytes exceeds 60KB limit)');
                }
                return;
            }
            Capsule::table('mod_wls_settings')->updateOrInsert(
                ['setting_key' => self::cacheKey($serverId, $bucket)],
                ['setting_value' => $encoded, 'updated_at' => date('Y-m-d H:i:s')]
            );
        } catch (Throwable $e) {
            if (function_exists('WLS_debugLog')) {
                WLS_debugLog('WlsResellerProgram::writeCache error: ' . $e->getMessage());
            }
        }
    }

    /**
     * Clear explicit cache buckets for a specific server_id (avoids SQL LIKE '_' wildcard wiping server 10-19).
     */
    public static function clearCache($serverId = null, $clearAll = false) {
        try {
            if (!Capsule::schema()->hasTable('mod_wls_settings')) {
                return;
            }
            $sid = (int) $serverId;
            if ($sid > 0) {
                $keys = [];
                foreach (self::CACHE_BUCKETS as $b) {
                    $keys[] = self::cacheKey($sid, $b);
                }
                Capsule::table('mod_wls_settings')->whereIn('setting_key', $keys)->delete();
            } elseif ($clearAll === true) {
                $escapedPrefix = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], self::CACHE_PREFIX);
                Capsule::table('mod_wls_settings')->whereRaw("setting_key LIKE ? ESCAPE '\\\\'", [$escapedPrefix . '%'])->delete();
            }
        } catch (Throwable $e) {
            if (function_exists('WLS_debugLog')) {
                WLS_debugLog('WlsResellerProgram::clearCache error: ' . $e->getMessage());
            }
        }
    }

    /**
     * Low-level Reseller API request with strict TLS, telemetry headers,
     * error-array inspection (even on HTTP 200), and single retry on token expiry.
     */
    public static function apiCall(array $params, $method, $subPath, $payload = null, $opTag = 'reseller') {
        $sp = self::resolveServerParams($params);
        if (empty($sp['serverid']) || empty($sp['serverhostname'])) {
            return [
                'ok' => false,
                'http_code' => 0,
                'error_codes' => ['no_server'],
                'error' => 'No active WLS server configured.',
                'data' => null,
            ];
        }
        $token = WLSTokenManager::getToken($sp);
        if (!$token) {
            return [
                'ok' => false,
                'http_code' => 401,
                'error_codes' => ['unauthorized'],
                'error' => 'Failed to authenticate with API server.',
                'data' => null,
            ];
        }

        $base = rtrim(class_exists('WLSTokenManager') ? WLSTokenManager::getApiBaseUrl($sp) : (function_exists('WhiteLabelServices_getApiBaseUrl') ? WhiteLabelServices_getApiBaseUrl($sp) : ''), '/');
        if ($base === '') {
            return [
                'ok' => false,
                'http_code' => 0,
                'error_codes' => ['no_server'],
                'error' => 'API base URL could not be resolved.',
                'data' => null,
            ];
        }
        $url = $base . '/api/reseller' . $subPath;

        $jsonBody = null;
        if ($payload !== null) {
            $jsonBody = json_encode($payload, JSON_UNESCAPED_UNICODE);
            if ($jsonBody === false) {
                return [
                    'ok' => false,
                    'http_code' => 0,
                    'error_codes' => ['invalid_form'],
                    'error' => 'Failed to encode request payload as UTF-8 JSON.',
                    'data' => null,
                ];
            }
        }

        $exec = function ($bearer) use ($url, $method, $jsonBody, $opTag) {
            $ch = curl_init($url);
            if ($ch === false) {
                return [0, '', 'Failed to initialize HTTP client'];
            }
            $headers = [
                'Authorization: Bearer ' . $bearer,
                'Accept: application/json',
            ];
            if ($jsonBody !== null) {
                $headers[] = 'Content-Type: application/json';
            }
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CUSTOMREQUEST => strtoupper((string) $method),
                CURLOPT_TIMEOUT => 30,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_FOLLOWLOCATION => false,
            ]);
            if (defined('CURLPROTO_HTTPS')) {
                curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS);
            }
            if (class_exists('WlsTelemetry')) {
                WlsTelemetry::applyCurlHeaders($ch, $headers, 'reseller_' . $opTag);
            } else {
                curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            }
            if ($jsonBody !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonBody);
            }
            $raw = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);
            return [$code, is_string($raw) ? $raw : '', (string) $curlErr];
        };

        [$httpCode, $raw, $curlErr] = $exec($token);
        if ($curlErr !== '') {
            return [
                'ok' => false,
                'http_code' => 0,
                'error_codes' => ['connection_error'],
                'error' => 'Connection error: ' . $curlErr,
                'data' => null,
            ];
        }

        $decoded = ($raw !== '') ? json_decode($raw, true) : null;
        if (self::isAuthError($httpCode, $decoded)) {
            WLSTokenManager::clearToken((int) $sp['serverid']);
            $freshToken = WLSTokenManager::getToken($sp, true);
            if ($freshToken) {
                [$httpCode, $raw, $curlErr] = $exec($freshToken);
                if ($curlErr !== '') {
                    return [
                        'ok' => false,
                        'http_code' => 0,
                        'error_codes' => ['connection_error'],
                        'error' => 'Connection error: ' . $curlErr,
                        'data' => null,
                    ];
                }
                $decoded = ($raw !== '') ? json_decode($raw, true) : null;
            }
        }

        if (!is_array($decoded)) {
            return [
                'ok' => false,
                'http_code' => $httpCode,
                'error_codes' => ['invalid_response'],
                'error' => 'Invalid JSON response from API (HTTP ' . $httpCode . ')',
                'data' => null,
            ];
        }

        $errCodes = self::extractErrorCodes($decoded);
        $hasSuccessFlag = array_key_exists('success', $decoded);
        $isSuccess = ($httpCode >= 200 && $httpCode < 300)
            && empty($decoded['error'])
            && empty($errCodes)
            && ($hasSuccessFlag && $decoded['success'] === true);

        if (!$isSuccess) {
            return [
                'ok' => false,
                'http_code' => $httpCode,
                'error_codes' => $errCodes,
                'error' => !empty($errCodes) ? implode(', ', $errCodes) : ('API error (HTTP ' . $httpCode . ')'),
                'data' => $decoded,
            ];
        }

        return [
            'ok' => true,
            'http_code' => $httpCode,
            'error_codes' => [],
            'error' => '',
            'data' => $decoded,
        ];
    }

    private static function cachedGet($bucket, $subPath, $ttl, $force = false, array $params = []) {
        $sp = self::resolveServerParams($params);
        $sid = (int) ($sp['serverid'] ?? 0);
        if (!$force && $sid > 0) {
            $cached = self::readCache($sid, $bucket, $ttl);
            if (is_array($cached)) {
                return ['ok' => true, 'cached' => true, 'error_codes' => [], 'error' => '', 'data' => $cached];
            }
        }
        $res = self::apiCall($sp, 'GET', $subPath, null, $bucket);
        $res['cached'] = false;
        if (!empty($res['ok']) && $sid > 0 && is_array($res['data'])) {
            self::writeCache($sid, $bucket, $res['data']);
        }
        return $res;
    }

    public static function getStatus($force = false, array $params = []) {
        return self::cachedGet('status', '', self::STATUS_TTL, $force, $params);
    }

    public static function getPlans($force = false, array $params = []) {
        return self::cachedGet('plans', '/plans', self::PLANS_TTL, $force, $params);
    }

    public static function getServices($force = false, array $params = []) {
        return self::cachedGet('services', '/services', self::SERVICES_TTL, $force, $params);
    }

    public static function getHistory($force = false, array $params = []) {
        return self::cachedGet('history', '/history', self::HISTORY_TTL, $force, $params);
    }

    public static function getPackages($force = false, array $params = []) {
        return self::cachedGet('packages', '/packages', self::PACKAGES_TTL, $force, $params);
    }

    public static function apply(array $input, array $params = []) {
        $check = self::validateApplyInput($input);
        if (empty($check['ok'])) {
            return [
                'ok' => false,
                'http_code' => 422,
                'error_codes' => [$check['error_code']],
                'error' => $check['error_code'],
                'data' => null,
            ];
        }
        $sp = self::resolveServerParams($params);
        $res = self::apiCall($sp, 'POST', '/apply', $check['payload'], 'apply');
        if (!empty($res['ok'])) {
            $sid = (int) ($sp['serverid'] ?? 0);
            if ($sid > 0) {
                // Only invalidate cache; let the next GET /reseller repopulate the complete status payload
                self::clearCache($sid);
            }
        }
        return $res;
    }

    /**
     * Read cached status summary ONLY (never blocks dashboard rendering on live HTTP).
     */
    public static function getCachedSummary(array $params = []) {
        $sp = self::resolveServerParams($params);
        $sid = (int) ($sp['serverid'] ?? 0);
        if ($sid <= 0) {
            return null;
        }
        $data = self::readCache($sid, 'status', self::STATUS_TTL * 3); // allow soft-stale read up to 30m
        if (!is_array($data)) {
            return null;
        }
        return $data;
    }

    /**
     * Resolve the active reseller tier discount (verified: /api/category and /api/order return un-discounted list prices).
     * When a global WHMCS promo_code is configured, coupons REPLACE (never stack with) reseller discounts,
     * so callers receive effective_rate = 0 and promo_override = true as a conservative margin safeguard.
     */
    public static function getActiveDiscountInfo(array $params = [], $allowLiveFetch = false) {
        $info = [
            'active' => false,
            'rate' => 0.0,
            'effective_rate' => 0.0,
            'plan_key' => '',
            'plan_name' => '',
            'promo_override' => false,
            'promo_code' => '',
        ];
        $statusData = self::getCachedSummary($params);
        if (!is_array($statusData) && $allowLiveFetch) {
            $res = self::getStatus(false, $params);
            if (!empty($res['ok']) && is_array($res['data'] ?? null)) {
                $statusData = $res['data'];
            }
        }
        if (is_array($statusData)
            && strtolower((string) ($statusData['status'] ?? '')) === 'active'
            && is_array($statusData['plan'] ?? null)
            && !empty($statusData['plan']['discount_active'])) {
            $rate = (float) ($statusData['plan']['discount_rate'] ?? 0);
            if ($rate > 0 && $rate <= 100) {
                $info['active'] = true;
                $info['rate'] = $rate;
                $info['effective_rate'] = $rate;
                $info['plan_key'] = (string) ($statusData['plan']['key'] ?? '');
                $info['plan_name'] = (string) ($statusData['plan']['name'] ?? strtoupper($info['plan_key']));
            }
        }
        if ($info['active']) {
            try {
                if (Capsule::schema()->hasTable('mod_wls_settings')) {
                    $promo = trim((string) Capsule::table('mod_wls_settings')->where('setting_key', 'promo_code')->value('setting_value'));
                    if ($promo !== '') {
                        $info['promo_override'] = true;
                        $info['promo_code'] = $promo;
                        $info['effective_rate'] = 0.0;
                    }
                }
            } catch (Throwable $e) {
            }
        }
        return $info;
    }

    /**
     * Apply reseller tier discount to a list price (NEVER applies to reseller-exclusive catid #77).
     */
    public static function applyDiscountToPrice($listPrice, $discountRate, $isResellerExclusive = false) {
        $p = (float) $listPrice;
        if ($isResellerExclusive || $p <= 0) {
            return $p;
        }
        $r = (float) $discountRate;
        if ($r <= 0 || $r > 100) {
            return $p;
        }
        return max(0.0, $p * (1.0 - ($r / 100.0)));
    }
}
