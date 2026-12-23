<?php

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

use WHMCS\Database\Capsule;

require_once __DIR__ . '/TokenManager.php';
require_once __DIR__ . '/WlsTelemetry.php';
require_once __DIR__ . '/WlsAuditLog.php';

/**
 * WhiteLabelServices Cloud Firewall Engine (User API v1.1.0).
 *
 * Bridges all 13 native /api/cloudfirewall/* endpoints for:
 *  1) Reseller Admin Fleet Management (groups, rules, server attachments, quota overview)
 *  2) End-User Client Area Per-Service Firewall Management with strict multi-tenant
 *     isolation (mod_wls_firewall_groups), real browser IP resolution for "My IP",
 *     read-only fallback for reseller-managed shared groups, and zero cross-tenant leakage.
 */
class WlsCloudFirewall {
    const TABLE_GROUPS = 'mod_wls_firewall_groups';

    /** @var array */
    private static $metaCache = [];

    public static function ensureTable() {
        try {
            if (!Capsule::schema()->hasTable(self::TABLE_GROUPS)) {
                Capsule::schema()->create(self::TABLE_GROUPS, function ($table) {
                    $table->increments('id');
                    $table->integer('whmcs_userid')->default(0)->index();
                    $table->integer('whmcs_service_id')->default(0)->index();
                    $table->integer('wls_group_id')->unique();
                    $table->string('group_name', 80)->default('');
                    $table->string('template', 32)->default('basic');
                    $table->timestamp('created_at')->nullable();
                    $table->timestamp('updated_at')->nullable();
                });
            }
        } catch (Throwable $e) {
            if (function_exists('WLS_debugLog')) {
                WLS_debugLog('WlsCloudFirewall::ensureTable warning: ' . $e->getMessage());
            }
        }
    }

    /**
     * Check whether an IPv4/IPv6 address belongs to any CIDR in the list.
     */
    public static function ipInCidrs($ip, array $cidrs) {
        $ipBin = @inet_pton(trim((string) $ip));
        if ($ipBin === false) {
            return false;
        }
        $ipLen = strlen($ipBin);
        foreach ($cidrs as $cidr) {
            $cidr = trim((string) $cidr);
            if ($cidr === '') {
                continue;
            }
            if (strpos($cidr, '/') === false) {
                $subnetBin = @inet_pton($cidr);
                if ($subnetBin !== false && $subnetBin === $ipBin) {
                    return true;
                }
                continue;
            }
            [$subnet, $bits] = explode('/', $cidr, 2);
            $subnetBin = @inet_pton(trim($subnet));
            if ($subnetBin === false || strlen($subnetBin) !== $ipLen || !is_numeric($bits)) {
                continue;
            }
            $bits = (int) $bits;
            $maxBits = $ipLen * 8;
            if ($bits < 0 || $bits > $maxBits) {
                continue;
            }
            $fullBytes = intdiv($bits, 8);
            $remBits = $bits % 8;
            if ($fullBytes > 0 && substr($ipBin, 0, $fullBytes) !== substr($subnetBin, 0, $fullBytes)) {
                continue;
            }
            if ($remBits > 0) {
                $mask = (0xFF << (8 - $remBits)) & 0xFF;
                if ((ord($ipBin[$fullBytes]) & $mask) !== (ord($subnetBin[$fullBytes]) & $mask)) {
                    continue;
                }
            }
            return true;
        }
        return false;
    }

    /**
     * Default trusted reverse-proxy & Cloudflare CIDR ranges.
     */
    public static function getTrustedProxyCidrs() {
        $cidrs = [
            // Local / private reverse proxies (nginx, HAProxy, Docker, etc.)
            '127.0.0.0/8',
            '10.0.0.0/8',
            '172.16.0.0/12',
            '192.168.0.0/16',
            '::1/128',
            'fc00::/7',
            // Cloudflare IPv4
            '173.245.48.0/20',
            '103.21.244.0/22',
            '103.22.200.0/22',
            '103.31.4.0/22',
            '141.101.64.0/18',
            '108.162.192.0/18',
            '190.93.240.0/20',
            '188.114.96.0/20',
            '197.234.240.0/22',
            '198.41.128.0/17',
            '162.158.0.0/15',
            '104.16.0.0/13',
            '104.24.0.0/14',
            '172.64.0.0/13',
            '131.0.72.0/22',
            // Cloudflare IPv6
            '2400:cb00::/32',
            '2606:4700::/32',
            '2803:f800::/32',
            '2405:b500::/32',
            '2405:8100::/32',
            '2a06:98c0::/29',
            '2c0f:f248::/32',
        ];
        try {
            if (class_exists('WHMCS\\Database\\Capsule') && Capsule::schema()->hasTable('mod_wls_settings')) {
                $custom = Capsule::table('mod_wls_settings')->where('setting_key', 'trusted_proxy_cidrs')->value('setting_value');
                if (is_string($custom) && trim($custom) !== '') {
                    foreach (preg_split('/[\s,;]+/', trim($custom)) as $entry) {
                        if ($entry !== '') {
                            $cidrs[] = $entry;
                        }
                    }
                }
            }
        } catch (Throwable $e) {
            // Fall back to default trusted proxy list
        }
        return $cidrs;
    }

    /**
     * Resolve the end-user's real browser IP (never the WHMCS web server IP).
     * Forwarded headers are ONLY trusted when REMOTE_ADDR belongs to a trusted proxy CIDR.
     */
    public static function detectClientIp() {
        $remote = isset($_SERVER['REMOTE_ADDR']) ? trim((string) $_SERVER['REMOTE_ADDR']) : '';
        $trustedCidrs = self::getTrustedProxyCidrs();
        $isTrustedProxy = ($remote !== '' && self::ipInCidrs($remote, $trustedCidrs));

        if ($isTrustedProxy) {
            // Prefer Cloudflare's single connecting-IP header when present
            if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
                $cfIp = trim((string) $_SERVER['HTTP_CF_CONNECTING_IP']);
                if (filter_var($cfIp, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return ['ip' => $cfIp, 'family' => 4];
                }
                if (filter_var($cfIp, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return ['ip' => $cfIp, 'family' => 6];
                }
            }
            // Walk X-Forwarded-For from right to left and return the first non-trusted public IP
            // (prevents attackers from prepending a spoofed leftmost X-Forwarded-For value)
            if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
                $parts = array_reverse(explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR']));
                foreach ($parts as $rawPart) {
                    $ip = trim($rawPart);
                    if ($ip === '' || self::ipInCidrs($ip, $trustedCidrs)) {
                        continue;
                    }
                    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                        return ['ip' => $ip, 'family' => 4];
                    }
                    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                        return ['ip' => $ip, 'family' => 6];
                    }
                }
            }
        }

        if ($remote !== '') {
            if (filter_var($remote, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                return ['ip' => $remote, 'family' => 4];
            }
            if (filter_var($remote, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
                return ['ip' => $remote, 'family' => 6];
            }
        }
        return ['ip' => '', 'family' => 4];
    }

    /**
     * Resolve active WLS server params for Admin or Client context.
     */
    public static function resolveServerParams(array $params = []) {
        if (!empty($params['serverhostname']) && !empty($params['serverusername']) && !empty($params['serverpassword'])) {
            return $params;
        }
        if (function_exists('WhiteLabelServices_ensureConsoleParams') && !empty($params)) {
            $ensured = WhiteLabelServices_ensureConsoleParams($params);
            if (!empty($ensured['serverhostname'])) {
                return $ensured;
            }
        }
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
    }

    /**
     * Low-level Cloud Firewall API request with telemetry headers, strict TLS,
     * and automatic single retry on 401 token expiry.
     */
    public static function apiCall(array $params, $method, $subPath, $payload = null, $opTag = 'general') {
        $sp = self::resolveServerParams($params);
        $token = WLSTokenManager::getToken($sp);
        if (!$token) {
            return [
                'ok' => false,
                'http_code' => 401,
                'error_code' => 'auth_failed',
                'error' => 'Failed to authenticate with API server.',
                'data' => null,
            ];
        }
        $base = rtrim(WhiteLabelServices_getApiBaseUrl($sp), '/');
        $url = $base . '/api/cloudfirewall' . $subPath;

        $exec = function ($bearer) use ($url, $method, $payload, $opTag) {
            $ch = curl_init($url);
            $headers = [
                'Authorization: Bearer ' . $bearer,
                'Accept: application/json',
            ];
            if ($payload !== null) {
                $headers[] = 'Content-Type: application/json';
            }
            $respHeaders = [];
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CUSTOMREQUEST => strtoupper((string) $method),
                CURLOPT_TIMEOUT => 30,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
                CURLOPT_HEADERFUNCTION => function ($curl, $line) use (&$respHeaders) {
                    $p = explode(':', $line, 2);
                    if (count($p) === 2) {
                        $respHeaders[strtolower(trim($p[0]))] = trim($p[1]);
                    }
                    return strlen($line);
                },
            ]);
            if (class_exists('WlsTelemetry')) {
                WlsTelemetry::applyCurlHeaders($ch, $headers, 'cfw_' . $opTag);
            } else {
                curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            }
            if ($payload !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_UNICODE));
            }
            $raw = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);
            return [$code, $raw, $curlErr, $respHeaders];
        };

        $activeToken = $token;
        list($code, $raw, $curlErr, $respHeaders) = $exec($activeToken);

        if ($code === 401) {
            if (!empty($sp['serverid'])) {
                WLSTokenManager::clearToken((int) $sp['serverid']);
            }
            $fresh = WLSTokenManager::getToken($sp, true);
            if (is_string($fresh) && $fresh !== '') {
                $activeToken = $fresh;
                list($code, $raw, $curlErr, $respHeaders) = $exec($activeToken);
            }
        }

        // Single polite retry on transient 503 busy lock (capped at 1.5s)
        if ($code === 503) {
            usleep(1200000);
            list($code, $raw, $curlErr, $respHeaders) = $exec($activeToken);
        }
        if ($code === 429) {
            $retryAfter = isset($respHeaders['retry-after']) ? (int) $respHeaders['retry-after'] : 60;
            return [
                'ok' => false,
                'http_code' => 429,
                'error_code' => 'slow_down',
                'retry_after' => max(1, $retryAfter),
                'error' => 'Rate limit reached. Please wait a moment before trying again.',
                'data' => null,
            ];
        }

        if ($raw === false || $code === 0) {
            if (function_exists('WLS_debugLog') && $curlErr !== '') {
                WLS_debugLog('WlsCloudFirewall network error (' . $opTag . '): ' . $curlErr);
            }
            return [
                'ok' => false,
                'http_code' => 0,
                'error_code' => 'network_error',
                'error' => 'Cloud Firewall service is temporarily unreachable. Please retry shortly.',
                'data' => null,
            ];
        }

        $decoded = json_decode((string) $raw, true);
        if (!is_array($decoded)) {
            return [
                'ok' => false,
                'http_code' => $code,
                'error_code' => 'invalid_response',
                'error' => 'Invalid response from Cloud Firewall API (HTTP ' . $code . ').',
                'data' => null,
            ];
        }

        if ($code >= 200 && $code < 300 && empty($decoded['error'])) {
            return [
                'ok' => true,
                'http_code' => $code,
                'error_code' => null,
                'error' => null,
                'data' => $decoded,
            ];
        }

        $errCode = 'api_error';
        if (isset($decoded['error']) && is_array($decoded['error']) && !empty($decoded['error'][0])) {
            $errCode = (string) $decoded['error'][0];
        } elseif (isset($decoded['error']) && is_string($decoded['error'])) {
            $errCode = $decoded['error'];
        }
        $errMsg = !empty($decoded['message'])
            ? (string) $decoded['message']
            : ('Firewall operation failed (' . $errCode . ')');

        return [
            'ok' => false,
            'http_code' => $code,
            'error_code' => $errCode,
            'error' => $errMsg,
            'data' => $decoded,
        ];
    }

    /* =========================================================================
     * 13 NATIVE ENDPOINT WRAPPERS (Used by Admin Console & Client Wrapper)
     * ========================================================================= */

    public static function getMeta(array $params = [], $forceRefresh = false) {
        $sp = self::resolveServerParams($params);
        $cacheKey = (string) ((int) ($sp['serverid'] ?? 0));
        if (!$forceRefresh && isset(self::$metaCache[$cacheKey])) {
            return self::$metaCache[$cacheKey];
        }
        $res = self::apiCall($sp, 'GET', '/meta', null, 'meta');
        if ($res['ok'] && is_array($res['data'])) {
            self::$metaCache[$cacheKey] = $res;
        }
        return $res;
    }

    public static function listServers(array $params = []) {
        return self::apiCall($params, 'GET', '/servers', null, 'servers');
    }

    public static function listGroups(array $params = []) {
        return self::apiCall($params, 'GET', '/groups', null, 'groups');
    }

    public static function getGroup(array $params, $groupId) {
        $gid = (int) $groupId;
        if ($gid <= 0) {
            return ['ok' => false, 'http_code' => 422, 'error_code' => 'invalid_group', 'error' => 'Invalid group ID', 'data' => null];
        }
        return self::apiCall($params, 'GET', '/groups/' . $gid, null, 'group_detail');
    }

    public static function createGroup(array $params, $name, $description = '', $template = 'basic') {
        $payload = [
            'name' => trim((string) $name),
            'description' => trim((string) $description),
            'template' => trim((string) $template) !== '' ? trim((string) $template) : 'basic',
        ];
        return self::apiCall($params, 'POST', '/groups', $payload, 'group_create');
    }

    public static function updateGroup(array $params, $groupId, $name, $description = null) {
        $gid = (int) $groupId;
        if ($gid <= 0) {
            return ['ok' => false, 'http_code' => 422, 'error_code' => 'invalid_group', 'error' => 'Invalid group ID', 'data' => null];
        }
        $payload = ['name' => trim((string) $name)];
        if ($description !== null) {
            $payload['description'] = trim((string) $description);
        }
        return self::apiCall($params, 'PUT', '/groups/' . $gid, $payload, 'group_update');
    }

    public static function deleteGroup(array $params, $groupId) {
        $gid = (int) $groupId;
        if ($gid <= 0) {
            return ['ok' => false, 'http_code' => 422, 'error_code' => 'invalid_group', 'error' => 'Invalid group ID', 'data' => null];
        }
        $res = self::apiCall($params, 'DELETE', '/groups/' . $gid, null, 'group_delete');
        if ($res['ok']) {
            self::ensureTable();
            try {
                Capsule::table(self::TABLE_GROUPS)->where('wls_group_id', $gid)->delete();
            } catch (Throwable $e) {
            }
        }
        return $res;
    }

    public static function addRule(array $params, $groupId, array $rule) {
        $gid = (int) $groupId;
        if ($gid <= 0) {
            return ['ok' => false, 'http_code' => 422, 'error_code' => 'invalid_group', 'error' => 'Invalid group ID', 'data' => null];
        }
        $srcType = strtolower(trim((string) ($rule['source_type'] ?? 'any')));
        if (!in_array($srcType, ['any', 'myip', 'cidr'], true)) {
            $srcType = 'any';
        }
        $payload = [
            'family' => ((int) ($rule['family'] ?? 4) === 6) ? 6 : 4,
            'preset' => trim((string) ($rule['preset'] ?? '')),
            'source_type' => $srcType,
        ];
        if (isset($rule['port']) && trim((string) $rule['port']) !== '') {
            $payload['port'] = trim((string) $rule['port']);
        }
        if ($payload['source_type'] === 'cidr') {
            $payload['source'] = trim((string) ($rule['source'] ?? ''));
        }
        if (isset($rule['note']) && trim((string) $rule['note']) !== '') {
            $payload['note'] = mb_substr(trim((string) $rule['note']), 0, 64);
        }
        return self::apiCall($params, 'POST', '/groups/' . $gid . '/rules', $payload, 'rule_add');
    }

    public static function deleteRule(array $params, $groupId, $ruleId) {
        $gid = (int) $groupId;
        $rid = (int) $ruleId;
        if ($gid <= 0 || $rid <= 0) {
            return ['ok' => false, 'http_code' => 422, 'error_code' => 'invalid_id', 'error' => 'Invalid group or rule ID', 'data' => null];
        }
        return self::apiCall($params, 'DELETE', '/groups/' . $gid . '/rules/' . $rid, null, 'rule_delete');
    }

    public static function attachServer(array $params, $groupId, $wlsServiceId) {
        $gid = (int) $groupId;
        $wsid = (int) $wlsServiceId;
        if ($gid <= 0 || $wsid <= 0) {
            return ['ok' => false, 'http_code' => 422, 'error_code' => 'invalid_id', 'error' => 'Invalid group or service ID', 'data' => null];
        }
        return self::apiCall($params, 'POST', '/groups/' . $gid . '/servers/' . $wsid, null, 'server_attach');
    }

    public static function detachServer(array $params, $groupId, $wlsServiceId) {
        $gid = (int) $groupId;
        $wsid = (int) $wlsServiceId;
        if ($gid <= 0 || $wsid <= 0) {
            return ['ok' => false, 'http_code' => 422, 'error_code' => 'invalid_id', 'error' => 'Invalid group or service ID', 'data' => null];
        }
        return self::apiCall($params, 'DELETE', '/groups/' . $gid . '/servers/' . $wsid, null, 'server_detach');
    }

    public static function reapplyServer(array $params, $groupId, $wlsServiceId) {
        $gid = (int) $groupId;
        $wsid = (int) $wlsServiceId;
        if ($gid <= 0 || $wsid <= 0) {
            return ['ok' => false, 'http_code' => 422, 'error_code' => 'invalid_id', 'error' => 'Invalid group or service ID', 'data' => null];
        }
        return self::apiCall($params, 'POST', '/groups/' . $gid . '/servers/' . $wsid . '/reapply', null, 'server_reapply');
    }

    public static function createAndAttach(array $params, $wlsServiceId, $name, $template = 'basic') {
        $wsid = (int) $wlsServiceId;
        if ($wsid <= 0) {
            return ['ok' => false, 'http_code' => 422, 'error_code' => 'invalid_id', 'error' => 'Invalid service ID', 'data' => null];
        }
        $payload = [
            'name' => trim((string) $name),
            'template' => trim((string) $template) !== '' ? trim((string) $template) : 'basic',
        ];
        return self::apiCall($params, 'POST', '/servers/' . $wsid . '/create-attach', $payload, 'create_attach');
    }

    /* =========================================================================
     * CLIENT-SCOPED MULTI-TENANT ISOLATION LAYER (Zero IDOR / Zero Leakage)
     * ========================================================================= */

    private static function resolveWlsServiceForWhmcs($whmcsServiceId) {
        $vps = WLSTokenManager::getVPSDetails((int) $whmcsServiceId);
        if (!$vps || empty($vps->wls_service_id)) {
            return null;
        }
        $hosting = Capsule::table('tblhosting')->where('id', (int) $whmcsServiceId)->first(['id', 'userid', 'domain', 'domainstatus']);
        return [
            'whmcs_service_id' => (int) $whmcsServiceId,
            'whmcs_userid' => $hosting ? (int) $hosting->userid : 0,
            'domain' => $hosting ? (string) $hosting->domain : '',
            'status' => $hosting ? (string) $hosting->domainstatus : '',
            'wls_service_id' => (int) $vps->wls_service_id,
        ];
    }

    private static function findServerEntry(array $params, $wlsServiceId) {
        $srvRes = self::listServers($params);
        if (!$srvRes['ok']) {
            return ['ok' => false, 'error' => $srvRes['error'], 'error_code' => $srvRes['error_code'], 'server' => null];
        }
        $list = isset($srvRes['data']['servers']) && is_array($srvRes['data']['servers']) ? $srvRes['data']['servers'] : [];
        foreach ($list as $row) {
            if ((int) ($row['service_id'] ?? 0) === (int) $wlsServiceId) {
                return ['ok' => true, 'error' => null, 'error_code' => null, 'server' => $row];
            }
        }
        return ['ok' => true, 'error' => null, 'error_code' => null, 'server' => null];
    }

    /**
     * Determine whether this WHMCS service has exclusive write ownership of its attached WLS group.
     * Shared groups (links_count > 1 or owned by another service/admin) fall back to Read-Only.
     */
    private static function isDedicatedClientGroup($whmcsServiceId, $whmcsUserId, $wlsGroupId, array $groupDetail) {
        self::ensureTable();
        $linksCount = (int) ($groupDetail['links_count'] ?? count($groupDetail['links'] ?? []));
        if ($linksCount > 1) {
            return false;
        }
        $row = Capsule::table(self::TABLE_GROUPS)->where('wls_group_id', (int) $wlsGroupId)->first();
        if ($row) {
            return ((int) $row->whmcs_service_id === (int) $whmcsServiceId)
                && ((int) $row->whmcs_userid === (int) $whmcsUserId);
        }
        // Group not yet in local ownership table: if exclusively attached to THIS single WLS service (links_count === 1),
        // treat as managed unless created via clientEnableFirewall (admin-created groups stay read-only unless adopted).
        return false;
    }

    /**
     * Fetch sanitized, tenant-isolated Cloud Firewall state for a single WHMCS Client Area service.
     * NEVER exposes other customers' groups, links, candidates, or upstream hostnames.
     */
    public static function getClientServiceFirewall(array $params) {
        self::ensureTable();
        $serviceId = (int) ($params['serviceid'] ?? 0);
        $ctx = self::resolveWlsServiceForWhmcs($serviceId);
        if (!$ctx) {
            return ['ok' => false, 'error' => 'Server record not found.'];
        }

        $metaRes = self::getMeta($params);
        $meta = ($metaRes['ok'] && is_array($metaRes['data'])) ? $metaRes['data'] : [];
        $clientIpInfo = self::detectClientIp();

        $srvLookup = self::findServerEntry($params, $ctx['wls_service_id']);
        if (!$srvLookup['ok']) {
            return ['ok' => false, 'error' => $srvLookup['error'] ?: 'Unable to load firewall status.'];
        }
        $srv = $srvLookup['server'];

        $baseOut = [
            'client_ip' => $clientIpInfo['ip'],
            'client_family' => $clientIpInfo['family'],
            'server_usable' => $srv ? !empty($srv['usable']) : false,
            'protected' => false,
            'shared_managed' => false,
            'can_edit' => false,
            'link_state' => null,
            'link_state_label' => null,
            'link_message' => null,
            'can_reapply' => false,
            'smtp_open' => false,
            'policy' => $meta['policy'] ?? [
                'direction' => 'in',
                'action' => 'ACCEPT',
                'default_inbound' => 'DROP',
                'smtp_outbound_blocked' => true,
                'smtp_port' => 25,
            ],
            'limits' => [
                'max_rules' => (int) ($meta['limits']['max_rules'] ?? 50),
            ],
            'presets' => isset($meta['presets']) && is_array($meta['presets']) ? $meta['presets'] : [],
            'templates' => isset($meta['templates']) && is_array($meta['templates']) ? $meta['templates'] : [],
            'group' => null,
        ];

        $linkedGid = ($srv && !empty($srv['linked_group_id'])) ? (int) $srv['linked_group_id'] : 0;
        if ($linkedGid <= 0) {
            // Only clean local ownership row when /servers explicitly returned this server as unlinked
            if ($srv !== null) {
                try {
                    Capsule::table(self::TABLE_GROUPS)->where('whmcs_service_id', $serviceId)->delete();
                } catch (Throwable $e) {
                }
            }
            return ['ok' => true, 'data' => $baseOut];
        }

        $grpRes = self::getGroup($params, $linkedGid);
        if (!$grpRes['ok'] || empty($grpRes['data']['group']) || !is_array($grpRes['data']['group'])) {
            return ['ok' => false, 'error' => $grpRes['error'] ?: 'Unable to load firewall rules.'];
        }
        $g = $grpRes['data']['group'];

        // Find only THIS service's link metadata (never expose other servers' links!)
        $myLink = null;
        if (!empty($g['links']) && is_array($g['links'])) {
            foreach ($g['links'] as $lk) {
                if ((int) ($lk['service_id'] ?? 0) === $ctx['wls_service_id']) {
                    $myLink = $lk;
                    break;
                }
            }
        }

        $dedicated = self::isDedicatedClientGroup($serviceId, $ctx['whmcs_userid'], $linkedGid, $g);

        $baseOut['protected'] = true;
        $baseOut['shared_managed'] = !$dedicated;
        $baseOut['can_edit'] = $dedicated;
        $baseOut['link_state'] = $myLink ? (string) ($myLink['state'] ?? 'active') : (string) ($srv['link_state'] ?? 'active');
        $baseOut['link_state_label'] = $myLink ? (string) ($myLink['state_label'] ?? '') : '';
        $baseOut['link_message'] = $myLink && !empty($myLink['message']) ? (string) $myLink['message'] : null;
        $baseOut['can_reapply'] = $myLink ? !empty($myLink['can_reapply']) : in_array($baseOut['link_state'], ['error', 'warning'], true);
        $baseOut['smtp_open'] = $myLink ? !empty($myLink['smtp_open']) : false;

        $baseOut['group'] = [
            'revision' => (int) ($g['revision'] ?? 1),
            'updated_at' => (string) ($g['updated_at'] ?? ''),
            'rules_count' => (int) ($g['rules_count'] ?? 0),
            'can_add_rule' => $dedicated && !empty($g['can_add_rule']),
            'no_ssh' => !empty($g['no_ssh']),
            'locked_rules' => isset($g['locked_rules']) && is_array($g['locked_rules']) ? $g['locked_rules'] : [],
            'rules' => [
                'ipv4' => isset($g['rules']['ipv4']) && is_array($g['rules']['ipv4']) ? $g['rules']['ipv4'] : [],
                'ipv6' => isset($g['rules']['ipv6']) && is_array($g['rules']['ipv6']) ? $g['rules']['ipv6'] : [],
            ],
        ];

        return ['ok' => true, 'data' => $baseOut];
    }

    public static function clientEnableFirewall(array $params, $template = 'basic') {
        self::ensureTable();
        $serviceId = (int) ($params['serviceid'] ?? 0);
        $ctx = self::resolveWlsServiceForWhmcs($serviceId);
        if (!$ctx) {
            return ['ok' => false, 'error' => 'Server record not found.'];
        }
        $allowedTemplates = ['basic', 'web', 'windows', 'empty'];
        $tpl = in_array($template, $allowedTemplates, true) ? $template : 'basic';

        // Security guard: never allow client to override an existing admin-managed / already-attached group
        $existingSrv = self::findServerEntry($params, $ctx['wls_service_id']);
        if (!$existingSrv['ok']) {
            return ['ok' => false, 'error' => 'Unable to verify current firewall status. Please try again.'];
        }
        if (!empty($existingSrv['server']['linked_group_id'])) {
            return ['ok' => false, 'error' => 'This server is already attached to a firewall group.', 'error_code' => 'already_linked'];
        }

        $cleanHost = preg_replace('/[^a-zA-Z0-9._-]/', '', (string) $ctx['domain']);
        $groupName = 'svc-' . $serviceId . ($cleanHost !== '' ? ('-' . $cleanHost) : '');
        $groupName = mb_substr($groupName, 0, 64);

        $res = self::createAndAttach($params, $ctx['wls_service_id'], $groupName, $tpl);
        if (!$res['ok']) {
            WlsAuditLog::record($serviceId, 'firewall_enable', 'error', (string) ($res['error'] ?? 'Failed'), 'client');
            return ['ok' => false, 'error' => $res['error'], 'error_code' => $res['error_code']];
        }

        $wlsGid = (int) ($res['data']['group_id'] ?? 0);
        if ($wlsGid > 0) {
            try {
                Capsule::table(self::TABLE_GROUPS)->updateOrInsert(
                    ['wls_group_id' => $wlsGid],
                    [
                        'whmcs_userid' => $ctx['whmcs_userid'],
                        'whmcs_service_id' => $serviceId,
                        'group_name' => $groupName,
                        'template' => $tpl,
                        'created_at' => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]
                );
            } catch (Throwable $e) {
            }
        }

        WlsAuditLog::record($serviceId, 'firewall_enable', 'ok', 'Template: ' . $tpl . ' (group #' . $wlsGid . ')', 'client');
        return [
            'ok' => true,
            'message' => (string) ($res['data']['message'] ?? 'Firewall enabled.'),
            'queued' => !empty($res['data']['queued']),
            'state' => (string) ($res['data']['state'] ?? 'active'),
        ];
    }

    private static function requireClientOwnedGroup(array $params) {
        $serviceId = (int) ($params['serviceid'] ?? 0);
        $ctx = self::resolveWlsServiceForWhmcs($serviceId);
        if (!$ctx) {
            return ['ok' => false, 'error' => 'Server record not found.'];
        }
        $srvLookup = self::findServerEntry($params, $ctx['wls_service_id']);
        if (!$srvLookup['ok'] || empty($srvLookup['server']['linked_group_id'])) {
            return ['ok' => false, 'error' => 'Cloud Firewall is not enabled on this server.'];
        }
        $gid = (int) $srvLookup['server']['linked_group_id'];
        $grpRes = self::getGroup($params, $gid);
        if (!$grpRes['ok'] || empty($grpRes['data']['group'])) {
            return ['ok' => false, 'error' => $grpRes['error'] ?: 'Firewall group not found.'];
        }
        if (!self::isDedicatedClientGroup($serviceId, $ctx['whmcs_userid'], $gid, $grpRes['data']['group'])) {
            return ['ok' => false, 'error' => 'This firewall profile is managed by your administrator and cannot be modified here.'];
        }
        return ['ok' => true, 'ctx' => $ctx, 'group_id' => $gid, 'group' => $grpRes['data']['group']];
    }

    public static function clientAddRule(array $params, array $input) {
        $own = self::requireClientOwnedGroup($params);
        if (!$own['ok']) {
            return $own;
        }
        $serviceId = $own['ctx']['whmcs_service_id'];
        $gid = $own['group_id'];

        $family = ((int) ($input['family'] ?? 4) === 6) ? 6 : 4;
        $sourceType = strtolower(trim((string) ($input['source_type'] ?? 'any')));
        if (!in_array($sourceType, ['any', 'myip', 'cidr'], true)) {
            $sourceType = 'any';
        }
        $source = trim((string) ($input['source'] ?? ''));

        // Critical: translate "myip" using the END-USER'S real browser IP (never the WHMCS server IP!)
        if ($sourceType === 'myip') {
            $ipInfo = self::detectClientIp();
            if ($ipInfo['ip'] === '') {
                return ['ok' => false, 'error' => 'Could not detect your IP address. Please enter a CIDR address manually.'];
            }
            if ($ipInfo['family'] !== $family) {
                return [
                    'ok' => false,
                    'error' => $family === 6
                        ? 'Your current connection is IPv4; switch rule family to IPv4 or enter an IPv6 address manually.'
                        : 'Your current connection is IPv6; switch rule family to IPv6 or enter an IPv4 address manually.',
                ];
            }
            $sourceType = 'cidr';
            $source = $ipInfo['ip'] . ($family === 6 ? '/128' : '/32');
        }

        $ruleData = [
            'family' => $family,
            'preset' => trim((string) ($input['preset'] ?? '')),
            'port' => trim((string) ($input['port'] ?? '')),
            'source_type' => $sourceType,
            'source' => $source,
            'note' => trim((string) ($input['note'] ?? '')),
        ];

        $res = self::addRule($params, $gid, $ruleData);
        if (!$res['ok']) {
            WlsAuditLog::record($serviceId, 'firewall_rule_add', 'error', (string) ($res['error'] ?? 'Failed'), 'client');
            return ['ok' => false, 'error' => $res['error'], 'error_code' => $res['error_code']];
        }

        $desc = 'IPv' . $family . ' ' . $ruleData['preset'] . ($ruleData['port'] !== '' ? (':' . $ruleData['port']) : '') . ' from ' . ($sourceType === 'cidr' ? $source : 'any');
        WlsAuditLog::record($serviceId, 'firewall_rule_add', 'ok', $desc, 'client');

        return [
            'ok' => true,
            'rule' => $res['data']['rule'] ?? null,
            'synced' => !empty($res['data']['synced']),
            'queued' => !empty($res['data']['queued']),
            'smtp_warning' => !empty($res['data']['smtp_warning']),
            'message' => (string) ($res['data']['message'] ?? 'Rule added.'),
        ];
    }

    public static function clientDeleteRule(array $params, $ruleId) {
        $own = self::requireClientOwnedGroup($params);
        if (!$own['ok']) {
            return $own;
        }
        $serviceId = $own['ctx']['whmcs_service_id'];
        $gid = $own['group_id'];
        $rid = (int) $ruleId;
        if ($rid <= 0) {
            return ['ok' => false, 'error' => 'Invalid rule ID.'];
        }

        $res = self::deleteRule($params, $gid, $rid);
        if (!$res['ok']) {
            WlsAuditLog::record($serviceId, 'firewall_rule_del', 'error', (string) ($res['error'] ?? 'Failed'), 'client');
            return ['ok' => false, 'error' => $res['error'], 'error_code' => $res['error_code']];
        }

        WlsAuditLog::record($serviceId, 'firewall_rule_del', 'ok', 'Rule #' . $rid . ' deleted', 'client');
        return [
            'ok' => true,
            'queued' => !empty($res['data']['queued']),
            'message' => (string) ($res['data']['message'] ?? 'Rule deleted.'),
        ];
    }

    public static function clientReapplyFirewall(array $params) {
        $serviceId = (int) ($params['serviceid'] ?? 0);
        $ctx = self::resolveWlsServiceForWhmcs($serviceId);
        if (!$ctx) {
            return ['ok' => false, 'error' => 'Server record not found.'];
        }
        $srvLookup = self::findServerEntry($params, $ctx['wls_service_id']);
        if (!$srvLookup['ok'] || empty($srvLookup['server']['linked_group_id'])) {
            return ['ok' => false, 'error' => 'Cloud Firewall is not enabled on this server.'];
        }
        $gid = (int) $srvLookup['server']['linked_group_id'];
        $res = self::reapplyServer($params, $gid, $ctx['wls_service_id']);
        if (!$res['ok']) {
            WlsAuditLog::record($serviceId, 'firewall_reapply', 'error', (string) ($res['error'] ?? 'Failed'), 'client');
            return ['ok' => false, 'error' => $res['error'], 'error_code' => $res['error_code']];
        }
        WlsAuditLog::record($serviceId, 'firewall_reapply', 'ok', 'Reapplied group #' . $gid, 'client');
        return [
            'ok' => true,
            'state' => (string) ($res['data']['state'] ?? 'active'),
            'queued' => !empty($res['data']['queued']),
            'message' => (string) ($res['data']['message'] ?? 'Firewall reapplied.'),
        ];
    }

    public static function clientDisableFirewall(array $params) {
        $own = self::requireClientOwnedGroup($params);
        if (!$own['ok']) {
            return $own;
        }
        $serviceId = $own['ctx']['whmcs_service_id'];
        $gid = $own['group_id'];

        // Deleting the dedicated 1:1 group automatically detaches the VM AND frees a reseller group slot (max 50)
        $res = self::deleteGroup($params, $gid);
        if (!$res['ok']) {
            WlsAuditLog::record($serviceId, 'firewall_disable', 'error', (string) ($res['error'] ?? 'Failed'), 'client');
            return ['ok' => false, 'error' => $res['error'], 'error_code' => $res['error_code']];
        }

        WlsAuditLog::record($serviceId, 'firewall_disable', 'ok', 'Disabled & removed group #' . $gid, 'client');
        return [
            'ok' => true,
            'queued' => !empty($res['data']['queued']),
            'message' => (string) ($res['data']['message'] ?? 'Firewall disabled.'),
        ];
    }

    /**
     * Best-effort cleanup during WHMCS TerminateAccount so terminated VMs don't exhaust
     * the reseller's 50-group Cloud Firewall quota.
     */
    public static function cleanupOnServiceTerminate(array $params, $whmcsServiceId) {
        self::ensureTable();
        $sid = (int) $whmcsServiceId;
        if ($sid <= 0) {
            return;
        }
        try {
            $ctx = self::resolveWlsServiceForWhmcs($sid);
            $wlsSid = $ctx ? (int) $ctx['wls_service_id'] : 0;
            $row = Capsule::table(self::TABLE_GROUPS)->where('whmcs_service_id', $sid)->first();

            // Fail-closed: only consider deleting groups explicitly owned by this WHMCS service in TABLE_GROUPS.
            // Admin-created / shared groups are only detached, NEVER deleted automatically.
            $gid = ($row && (int) $row->wls_group_id > 0) ? (int) $row->wls_group_id : 0;
            if ($gid <= 0 && $wlsSid > 0) {
                $srvLookup = self::findServerEntry($params, $wlsSid);
                if (!empty($srvLookup['ok']) && !empty($srvLookup['server']['linked_group_id'])) {
                    $sharedGid = (int) $srvLookup['server']['linked_group_id'];
                    self::detachServer($params, $sharedGid, $wlsSid);
                }
                return;
            }

            if ($gid > 0) {
                $grp = self::getGroup($params, $gid);
                // FAIL CLOSED: if getGroup() fails, do NOT delete group (could be shared or active!)
                if (empty($grp['ok']) || empty($grp['data']['group']) || !is_array($grp['data']['group'])) {
                    if ($wlsSid > 0) {
                        self::detachServer($params, $gid, $wlsSid);
                    }
                    return;
                }
                $gData = $grp['data']['group'];
                $links = isset($gData['links']) && is_array($gData['links']) ? $gData['links'] : [];
                $linksCnt = (int) ($gData['links_count'] ?? count($links));

                // Verify that NO OTHER server is linked to this group before deleting
                $hasOtherServer = false;
                foreach ($links as $lk) {
                    $lkSid = (int) ($lk['service_id'] ?? 0);
                    if ($lkSid > 0 && ($wlsSid <= 0 || $lkSid !== $wlsSid)) {
                        $hasOtherServer = true;
                        break;
                    }
                }

                if (!$hasOtherServer && $linksCnt <= 1) {
                    $delRes = self::deleteGroup($params, $gid);
                    if (!empty($delRes['ok']) && $row) {
                        Capsule::table(self::TABLE_GROUPS)->where('id', $row->id)->delete();
                    }
                } else {
                    if ($wlsSid > 0) {
                        self::detachServer($params, $gid, $wlsSid);
                    }
                    if ($row) {
                        Capsule::table(self::TABLE_GROUPS)->where('id', $row->id)->delete();
                    }
                }
            }
        } catch (Throwable $e) {
            if (function_exists('WLS_debugLog')) {
                WLS_debugLog('WlsCloudFirewall::cleanupOnServiceTerminate warning: ' . $e->getMessage());
            }
        }
    }
}
