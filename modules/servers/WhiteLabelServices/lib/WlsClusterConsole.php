<?php

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

use WHMCS\Database\Capsule;

require_once __DIR__ . '/WlsTelemetry.php';
require_once __DIR__ . '/TokenManager.php';

class WlsClusterConsole {
    const CACHE_KEY = 'wls_clusters_cache_json';
    const CACHE_TTL = 300; // 5 minutes

    public static function getConfigEndpoint() {
        return rtrim((string) WLS_CONFIG_ENDPOINT, '/');
    }

    public static function sanitizeHostname($raw) {
        $val = trim((string) $raw);
        if ($val === '') {
            return '';
        }
        $val = preg_replace('~^(?:https?|wss?)://~i', '', $val);
        $val = preg_replace('~[/?#].*$~', '', $val);
        $val = preg_replace('~:\d+$~', '', $val);
        $val = strtolower(trim($val, " \t\n\r\0\x0B."));
        if ($val === '' || strlen($val) > 253) {
            return '';
        }
        if (!preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $val)) {
            return '';
        }
        return $val;
    }

    public static function getConsoleCustomDomain() {
        try {
            if (Capsule::schema()->hasTable('mod_wls_settings')) {
                $custom = Capsule::table('mod_wls_settings')
                    ->where('setting_key', 'console_custom_domain')
                    ->value('setting_value');
                return self::sanitizeHostname($custom);
            }
        } catch (Throwable $e) {
        }
        return '';
    }

    public static function getConsoleWsHost() {
        $custom = self::getConsoleCustomDomain();
        if ($custom !== '') {
            return $custom;
        }
        $parsed = parse_url(self::getConfigEndpoint(), PHP_URL_HOST);
        return is_string($parsed) && $parsed !== '' ? strtolower($parsed) : 'whmcs.whitelabelservices.us';
    }

    public static function createVncTunnelSession(array $session) {
        $apiHost = trim((string) ($session['pve_host'] ?? ''));
        $apiPort = (int) ($session['pve_port'] ?? 443);
        $node = trim((string) ($session['node'] ?? ''));
        $vmid = (int) ($session['vmid'] ?? 0);
        $vmType = (isset($session['vm_type']) && strtolower((string) $session['vm_type']) === 'lxc') ? 'lxc' : 'qemu';
        $pveTicket = (string) ($session['pve_ticket'] ?? '');
        $pveCsrf = (string) ($session['pve_csrf'] ?? '');
        $clusterId = trim((string) ($session['cluster_id'] ?? ''));

        if ($apiHost === '' || $node === '' || $vmid <= 0 || $pveTicket === '' || $clusterId === '') {
            return ['ok' => false, 'error' => 'Incomplete console session parameters'];
        }

        // Step 1: Request WebSocket VNC proxy ticket from Proxmox cluster
        $proxyPath = '/api2/json/nodes/' . rawurlencode($node) . '/' . $vmType . '/' . $vmid . '/vncproxy';
        $proxyResp = WhiteLabelServices_pveApiRequest($apiHost, $apiPort, 'POST', $proxyPath, [
            'body' => 'websocket=1',
            'content_type' => 'application/x-www-form-urlencoded',
            'cookie' => $pveTicket,
            'csrf' => $pveCsrf,
            'resolve_ip' => (string) ($session['pinned_ip'] ?? ''),
            'timeout' => 12,
            'connect_timeout' => 5,
        ]);

        $vncPort = (int) ($proxyResp['body']['data']['port'] ?? 0);
        $vncTicket = (string) ($proxyResp['body']['data']['ticket'] ?? '');
        if (!$proxyResp['ok'] || $vncPort < 5900 || $vncTicket === '') {
            return [
                'ok' => false,
                'error' => 'Proxmox vncproxy failed (HTTP ' . ($proxyResp['http_code'] ?? 0) . ')',
            ];
        }

        // Step 2: Seal session into a 90s Worker-encrypted token via central Cloudflare Worker
        $sessionEndpoint = self::getConfigEndpoint() . '/v1/console/session';
        $ch = curl_init($sessionEndpoint);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
            'cluster_id' => $clusterId,
            'node' => $node,
            'vmid' => (string) $vmid,
            'vm_type' => $vmType,
            'vnc_port' => $vncPort,
            'vnc_ticket' => $vncTicket,
            'pve_ticket' => $pveTicket,
        ]));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        if (defined('CURLPROTO_HTTPS')) {
            curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS);
        }
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        WlsTelemetry::applyCurlHeaders($ch, [
            'Content-Type: application/json',
            'Accept: application/json',
        ], 'console_ws_session');

        $raw = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($raw === false || $httpCode !== 200) {
            return [
                'ok' => false,
                'error' => 'Console tunnel broker failed (HTTP ' . $httpCode . ($curlErr ? ' ' . $curlErr : '') . ')',
            ];
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || empty($decoded['ok']) || empty($decoded['token'])) {
            return [
                'ok' => false,
                'error' => 'Invalid console tunnel token response: ' . (string) ($decoded['error'] ?? 'unknown'),
            ];
        }

        $customDomain = self::getConsoleCustomDomain();
        $wsHost = self::getConsoleWsHost();
        $defaultParsed = parse_url(self::getConfigEndpoint(), PHP_URL_HOST);
        $defaultWsHost = (is_string($defaultParsed) && $defaultParsed !== '') ? strtolower($defaultParsed) : 'whmcs.whitelabelservices.us';
        $wsPath = (isset($decoded['ws_path']) && is_string($decoded['ws_path']) && $decoded['ws_path'] !== '')
            ? '/' . ltrim($decoded['ws_path'], '/')
            : '/v1/console/ws';
        $tokenQuery = '?token=' . rawurlencode((string) $decoded['token']);
        $fallbackWsUrl = ($customDomain !== '' && strcasecmp($wsHost, $defaultWsHost) !== 0)
            ? ('wss://' . $defaultWsHost . $wsPath . $tokenQuery)
            : '';

        return [
            'ok' => true,
            'ws_url' => 'wss://' . $wsHost . $wsPath . $tokenQuery,
            'fallback_ws_url' => $fallbackWsUrl,
            'ws_host' => $wsHost,
            'custom_domain_active' => ($customDomain !== ''),
            'vnc_ticket' => $vncTicket,
            'expires_in' => (int) ($decoded['expires_in'] ?? 90),
            'vm_type' => $vmType,
        ];
    }

    public static function getDefaultFallbackClusters() {
        return [
            [
                'id' => 'tr-ist-1',
                'name' => 'Istanbul TR Cluster 1',
                'location' => 'tr',
                'api_host' => 'console.whitelabelservices.us',
                'api_port' => 443,
                'redirect_url' => 'https://console.whitelabelservices.us/console-redirect',
                'console_mode' => 'redirect',
                'priority' => 10,
                'enabled' => true,
            ],
        ];
    }

    public static function fetchClustersFromRegistry($forceRefresh = false) {
        if (!$forceRefresh) {
            $cached = self::readCachedClusters();
            if ($cached !== null) {
                return $cached;
            }
        }

        $url = self::getConfigEndpoint() . '/v1/clusters';
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        if (defined('CURLPROTO_HTTPS')) {
            curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS);
        }
        curl_setopt($ch, CURLOPT_TIMEOUT, 6);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 4);
        WlsTelemetry::applyCurlHeaders($ch, ['Accept: application/json'], 'clusters_registry');

        $raw = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($raw !== false && $httpCode === 200) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && !empty($decoded['clusters']) && is_array($decoded['clusters'])) {
                self::writeCachedClusters($decoded['clusters']);
                return $decoded['clusters'];
            }
        } else {
            if (function_exists('WLS_debugLog')) {
                WLS_debugLog('Cluster registry fetch failed: HTTP ' . $httpCode . ($err ? ' err=' . $err : ''));
            }
        }

        // Fall back to stale cache if available, then hardcoded safe default
        $stale = self::readCachedClusters(true);
        if ($stale !== null) {
            return $stale;
        }
        return self::getDefaultFallbackClusters();
    }

    public static function resolveCandidateClusters(array $hints, $forceRefresh = false) {
        // Prefer live server-side ranking from Cloudflare Worker /v1/resolve-cluster
        $url = self::getConfigEndpoint() . '/v1/resolve-cluster';
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($hints));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        if (defined('CURLPROTO_HTTPS')) {
            curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS);
        }
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
        WlsTelemetry::applyCurlHeaders($ch, [
            'Content-Type: application/json',
            'Accept: application/json',
        ], 'resolve_cluster');

        $raw = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw !== false && $httpCode === 200) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && !empty($decoded['candidates']) && is_array($decoded['candidates'])) {
                return $decoded['candidates'];
            }
        }

        // Fallback: score cached/fetched clusters locally
        $clusters = self::fetchClustersFromRegistry($forceRefresh);
        return self::rankClustersLocally($clusters, $hints);
    }

    private static function rankClustersLocally(array $clusters, array $hints) {
        $scored = [];
        foreach ($clusters as $c) {
            if (!is_array($c) || (isset($c['enabled']) && $c['enabled'] === false)) {
                continue;
            }
            $score = 0;
            $match = isset($c['match']) && is_array($c['match']) ? $c['match'] : [];

            if (!empty($hints['cached_cluster_id']) && ($c['id'] ?? '') === $hints['cached_cluster_id']) {
                $score += 1000;
            }

            $hintSids = isset($hints['server_ids']) && is_array($hints['server_ids']) ? array_map('intval', $hints['server_ids']) : [];
            $clusterSids = isset($match['server_ids']) && is_array($match['server_ids']) ? array_map('intval', $match['server_ids']) : [];
            if (!empty($hintSids) && !empty(array_intersect($hintSids, $clusterSids))) {
                $score += 500;
            }

            $ip = trim((string) ($hints['ipv4'] ?? ''));
            if ($ip !== '' && !empty($match['ip_prefixes']) && is_array($match['ip_prefixes'])) {
                foreach ($match['ip_prefixes'] as $prefix) {
                    if (is_string($prefix) && $prefix !== '' && strpos($ip, $prefix) === 0) {
                        $score += 400;
                        break;
                    }
                }
            }

            $pid = (int) ($hints['product_id'] ?? 0);
            $clusterPids = isset($match['product_ids']) && is_array($match['product_ids']) ? array_map('intval', $match['product_ids']) : [];
            if ($pid > 0 && in_array($pid, $clusterPids, true)) {
                $score += 200;
            }

            $pname = strtolower(trim((string) ($hints['product_name'] ?? '')));
            if ($pname !== '' && !empty($match['product_prefixes']) && is_array($match['product_prefixes'])) {
                foreach ($match['product_prefixes'] as $pref) {
                    if (is_string($pref) && $pref !== '' && strpos($pname, strtolower($pref)) === 0) {
                        $score += 150;
                        break;
                    }
                }
            }

            $locText = strtolower(trim(($hints['location'] ?? '') . ' ' . ($hints['product_name'] ?? '')));
            if ($locText !== '' && !empty($match['location_keywords']) && is_array($match['location_keywords'])) {
                foreach ($match['location_keywords'] as $kw) {
                    if (is_string($kw) && $kw !== '' && strpos($locText, strtolower($kw)) !== false) {
                        $score += 100;
                        break;
                    }
                }
            }

            $c['score'] = $score;
            $scored[] = $c;
        }

        usort($scored, function ($a, $b) {
            if (($b['score'] ?? 0) !== ($a['score'] ?? 0)) {
                return ($b['score'] ?? 0) - ($a['score'] ?? 0);
            }
            return ((int) ($a['priority'] ?? 100)) - ((int) ($b['priority'] ?? 100));
        });

        return $scored;
    }

    private static function readCachedClusters($allowStale = false) {
        try {
            if (!Capsule::schema()->hasTable('mod_wls_settings')) {
                return null;
            }
            $row = Capsule::table('mod_wls_settings')
                ->where('setting_key', self::CACHE_KEY)
                ->first();
            if (!$row || empty($row->setting_value)) {
                return null;
            }
            $payload = json_decode((string) $row->setting_value, true);
            if (!is_array($payload) || empty($payload['clusters']) || !is_array($payload['clusters'])) {
                return null;
            }
            $cachedAt = (int) ($payload['cached_at'] ?? 0);
            if (!$allowStale && (time() - $cachedAt) > self::CACHE_TTL) {
                return null;
            }
            return $payload['clusters'];
        } catch (Throwable $e) {
            return null;
        }
    }

    private static function writeCachedClusters(array $clusters) {
        try {
            WLSTokenManager::ensureTablesExist();
            Capsule::table('mod_wls_settings')->updateOrInsert(
                ['setting_key' => self::CACHE_KEY],
                [
                    'setting_value' => json_encode([
                        'cached_at' => time(),
                        'clusters' => $clusters,
                    ]),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]
            );
        } catch (Throwable $e) {
        }
    }

    public static function extractServiceHints(array $params, $vpsDetails) {
        $serviceId = (int) ($params['serviceid'] ?? 0);
        $hints = [
            'cached_cluster_id' => isset($vpsDetails->pve_cluster_id) ? (string) $vpsDetails->pve_cluster_id : '',
            'ipv4' => isset($vpsDetails->ipv4) ? (string) $vpsDetails->ipv4 : '',
            'server_ids' => [],
            'product_id' => 0,
            'product_name' => '',
            'location' => '',
        ];

        // Extract server_ids from stored vm_interfaces JSON
        if (!empty($vpsDetails->vm_interfaces)) {
            $ifaces = json_decode((string) $vpsDetails->vm_interfaces, true);
            if (is_array($ifaces)) {
                $sids = [];
                foreach ($ifaces as $iface) {
                    if (!is_array($iface) || empty($iface['ip']) || !is_array($iface['ip'])) {
                        continue;
                    }
                    foreach ($iface['ip'] as $ipRow) {
                        if (is_array($ipRow) && !empty($ipRow['server_id'])) {
                            $sids[(int) $ipRow['server_id']] = true;
                        }
                    }
                }
                $hints['server_ids'] = array_keys($sids);
            }
        }

        // Extract WHMCS product name and WLS product ID
        if ($serviceId > 0) {
            try {
                $row = Capsule::table('tblhosting as h')
                    ->join('tblproducts as p', 'p.id', '=', 'h.packageid')
                    ->where('h.id', $serviceId)
                    ->select('p.*')
                    ->first();
                if ($row) {
                    $hints['product_name'] = (string) ($row->name ?? '');
                    if (function_exists('WhiteLabelServices_ResolveWlsApiProductRaw') && function_exists('WhiteLabelServices_ExtractProductId')) {
                        $rawPid = WhiteLabelServices_ResolveWlsApiProductRaw($row);
                        $hints['product_id'] = (int) WhiteLabelServices_ExtractProductId($rawPid);
                    }
                }
            } catch (Throwable $e) {
            }
        }

        return $hints;
    }

    public static function fetchCredentialCandidates(array $params, $wlsServiceId, $vpsDetails = null) {
        $candidates = [];

        if (function_exists('WhiteLabelServices_ensureConsoleParams')) {
            $params = WhiteLabelServices_ensureConsoleParams($params);
        }

        $token = WLSTokenManager::getToken($params);
        if ($token && function_exists('WhiteLabelServices_getApiBaseUrl') && function_exists('WhiteLabelServices_APIRequest')) {
            $apiBaseUrl = rtrim(WhiteLabelServices_getApiBaseUrl($params), '/');
            $response = WhiteLabelServices_APIRequest($apiBaseUrl . '/api/service/' . (int) $wlsServiceId, $token, 'GET', null, false, 'console_creds');
            $service = (is_array($response) && isset($response['service']) && is_array($response['service']))
                ? $response['service']
                : null;
            if ($service) {
                $username = trim((string) ($service['username'] ?? ''));
                $passwords = [];
                if (isset($service['password']) && (string) $service['password'] !== '') {
                    $passwords[] = (string) $service['password'];
                }
                if (isset($service['rootpassword']) && (string) $service['rootpassword'] !== ''
                    && !in_array((string) $service['rootpassword'], $passwords, true)) {
                    $passwords[] = (string) $service['rootpassword'];
                }
                if ($username !== '' && !empty($passwords)) {
                    foreach ($passwords as $pass) {
                        $candidates[] = [
                            'username' => $username,
                            'password' => $pass,
                            'source' => 'portal',
                        ];
                    }
                }
            }
        }

        if ($vpsDetails && !empty($vpsDetails->username) && !empty($vpsDetails->password)) {
            $candidates[] = [
                'username' => trim((string) $vpsDetails->username),
                'password' => (string) $vpsDetails->password,
                'source' => 'local',
            ];
        }

        $normalized = [];
        $seen = [];
        foreach ($candidates as $c) {
            $user = trim((string) ($c['username'] ?? ''));
            $pass = (string) ($c['password'] ?? '');
            if ($user === '' || $pass === '') {
                continue;
            }
            if (stripos($user, '@') === false) {
                $user .= '@pve';
            }
            $key = strtolower($user) . "\0" . $pass;
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $normalized[] = [
                'username' => $user,
                'password' => $pass,
                'source' => $c['source'] ?? 'unknown',
            ];
        }

        return $normalized;
    }

    public static function prepareConsoleSession(array $params) {
        $serviceId = (int) ($params['serviceid'] ?? 0);
        if ($serviceId <= 0) {
            return ['error' => 'Invalid service ID'];
        }

        $vpsDetails = WLSTokenManager::getVPSDetails($serviceId);
        if ((!$vpsDetails || empty($vpsDetails->wls_vm_id)) && $vpsDetails && !empty($vpsDetails->wls_service_id) && function_exists('WhiteLabelServices_EnsureWlsVmId')) {
            try {
                WhiteLabelServices_EnsureWlsVmId($params);
                $vpsDetails = WLSTokenManager::getVPSDetails($serviceId);
            } catch (Throwable $e) {
            }
        }
        if (!$vpsDetails || empty($vpsDetails->wls_vm_id) || empty($vpsDetails->wls_service_id)) {
            return ['error' => 'VM not found for this service'];
        }

        $vmid = (int) $vpsDetails->wls_vm_id;
        $credList = self::fetchCredentialCandidates($params, (int) $vpsDetails->wls_service_id, $vpsDetails);
        if (empty($credList)) {
            return ['error' => 'Could not load Proxmox console credentials from portal API'];
        }

        $hints = self::extractServiceHints($params, $vpsDetails);
        $clusters = self::resolveCandidateClusters($hints);
        if (empty($clusters)) {
            return ['error' => 'No Proxmox console clusters configured'];
        }

        $lastError = 'Could not authenticate to any Proxmox console cluster';
        $firstRateLimitError = null;
        $triedEndpoints = [];
        $matchedCluster = null;
        $matchedPort = 443;
        $matchedPinnedIp = '';
        $ticket = null;
        $csrf = '';
        $node = null;
        $vmType = 'qemu';
        $pveUser = '';

        if (!class_exists('WlsNotifier') && is_file(__DIR__ . '/WlsNotifier.php')) {
            require_once __DIR__ . '/WlsNotifier.php';
        }
        foreach ($clusters as $cluster) {
            $apiHost = strtolower(trim((string) ($cluster['api_host'] ?? '')));
            $apiPort = (int) ($cluster['api_port'] ?? 443);
            if ($apiHost === '' || !preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)+$/i', $apiHost)) {
                continue;
            }
            // Restrict PVE cluster ports to standard HTTPS / Proxmox API ports
            if (!in_array($apiPort, [443, 8006], true)) {
                $apiPort = 443;
            }
            // Deduplicate identical proxy endpoints (e.g. us-nyc-1 and us-nyc-2 sharing console-nyc:443)
            $endpointKey = $apiHost . ':' . $apiPort;
            if (isset($triedEndpoints[$endpointKey])) {
                continue;
            }
            $triedEndpoints[$endpointKey] = true;
            // SSRF guard: validate both literal IPs and ALL A + AAAA records via binary inet_pton() check and pin IP
            $pinnedIp = null;
            if (filter_var($apiHost, FILTER_VALIDATE_IP)) {
                if (!WlsNotifier::isPublicRoutableIp($apiHost)) {
                    continue;
                }
                $pinnedIp = $apiHost;
            } else {
                $resolved = [];
                $v4 = @gethostbynamel($apiHost);
                if (is_array($v4)) {
                    foreach ($v4 as $ip) {
                        $resolved[] = $ip;
                    }
                }
                if (function_exists('dns_get_record') && defined('DNS_AAAA')) {
                    $aaaa = @dns_get_record($apiHost, DNS_AAAA);
                    if (is_array($aaaa)) {
                        foreach ($aaaa as $rec) {
                            if (!empty($rec['ipv6'])) {
                                $resolved[] = (string) $rec['ipv6'];
                            }
                        }
                    }
                }
                $resolved = array_values(array_unique($resolved));
                if (empty($resolved)) {
                    continue;
                }
                $safeHost = true;
                foreach ($resolved as $ip) {
                    if (!WlsNotifier::isPublicRoutableIp($ip)) {
                        $safeHost = false;
                        break;
                    }
                    if ($pinnedIp === null && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                        $pinnedIp = $ip;
                    }
                }
                if (!$safeHost) {
                    continue;
                }
                if ($pinnedIp === null) {
                    $pinnedIp = $resolved[0];
                }
            }

            foreach ($credList as $creds) {
                $login = WhiteLabelServices_pveApiRequest($apiHost, $apiPort, 'POST', '/api2/json/access/ticket', [
                    'body' => http_build_query([
                        'username' => $creds['username'],
                        'password' => $creds['password'],
                    ]),
                    'content_type' => 'application/x-www-form-urlencoded',
                    'resolve_ip' => $pinnedIp,
                    'timeout' => 8,
                    'connect_timeout' => 4,
                ]);

                if (!$login['ok'] || empty($login['body']['data']['ticket'])) {
                    $httpCode = (int) ($login['http_code'] ?? 0);
                    $detail = 'HTTP ' . $httpCode;
                    if (!empty($login['curl_error'])) {
                        $detail .= ' curl=' . $login['curl_error'];
                    }
                    if ($httpCode === 429) {
                        $rateMsg = 'Console auth rate-limited on ' . $apiHost . ' (HTTP 429). Please retry in a few seconds.';
                        $lastError = $rateMsg;
                        if ($firstRateLimitError === null) {
                            $firstRateLimitError = $rateMsg;
                        }
                        // Stop hammering this rate-limited endpoint with remaining credentials
                        break;
                    }
                    $lastError = 'Console auth failed on ' . $apiHost . ' (' . $detail . ')';
                    // If the cluster itself is unreachable or returning 5xx, skip directly to next cluster
                    if ($httpCode === 0 || $httpCode >= 500) {
                        break;
                    }
                    continue;
                }

                $candidateTicket = (string) $login['body']['data']['ticket'];
                $candidateCsrf = (string) ($login['body']['data']['CSRFPreventionToken'] ?? '');

                // Verify this exact VMID exists on this cluster and resolve exact Proxmox node
                $resources = WhiteLabelServices_pveApiRequest($apiHost, $apiPort, 'GET', '/api2/json/cluster/resources?type=vm', [
                    'cookie' => $candidateTicket,
                    'csrf' => $candidateCsrf,
                    'resolve_ip' => $pinnedIp,
                    'timeout' => 8,
                    'connect_timeout' => 4,
                ]);

                if (!$resources['ok'] || empty($resources['body']['data']) || !is_array($resources['body']['data'])) {
                    $resHttp = (int) ($resources['http_code'] ?? 0);
                    if ($resHttp === 429) {
                        $rateMsg = 'Console API rate-limited on ' . $apiHost . ' (HTTP 429). Please retry in a few seconds.';
                        $lastError = $rateMsg;
                        if ($firstRateLimitError === null) {
                            $firstRateLimitError = $rateMsg;
                        }
                        break;
                    }
                    $lastError = 'Could not list VMs on cluster ' . $apiHost;
                    continue;
                }

                $foundNode = null;
                $foundType = 'qemu';
                foreach ($resources['body']['data'] as $item) {
                    if (is_array($item) && (int) ($item['vmid'] ?? 0) === $vmid) {
                        $foundNode = (string) ($item['node'] ?? '');
                        if (isset($item['type']) && strtolower((string) $item['type']) === 'lxc') {
                            $foundType = 'lxc';
                        }
                        break;
                    }
                }

                if ($foundNode !== null && $foundNode !== '') {
                    $matchedCluster = $cluster;
                    $matchedPort = $apiPort;
                    $matchedPinnedIp = (string) ($pinnedIp ?? '');
                    $ticket = $candidateTicket;
                    $csrf = $candidateCsrf;
                    $node = $foundNode;
                    $vmType = $foundType;
                    $pveUser = $creds['username'];
                    break 2;
                }

                $lastError = 'VM #' . $vmid . ' not found on cluster ' . $apiHost;
            }
        }

        if (!$matchedCluster || !$ticket || !$node) {
            $finalError = ($firstRateLimitError !== null) ? $firstRateLimitError : $lastError;
            if (function_exists('WLS_debugLog')) {
                WLS_debugLog('Multi-cluster console failed for service ' . $serviceId . ' (vmid=' . $vmid . '): ' . $finalError);
            }
            return ['error' => $finalError];
        }

        // Persist resolved cluster_id & node on mod_wls_vps for instant next lookup
        try {
            WLSTokenManager::updateVPSDetails($serviceId, [
                'pve_cluster_id' => (string) ($matchedCluster['id'] ?? ''),
                'pve_node' => $node,
            ]);
        } catch (Throwable $e) {
        }

        $apiHost = strtolower(trim((string) $matchedCluster['api_host']));
        $apiPort = in_array((int) $matchedPort, [443, 8006], true) ? (int) $matchedPort : 443;
        // Never emit ticket-bearing redirect URLs to end-user browsers
        $redirectUrl = '';

        if (function_exists('WLS_debugLog')) {
            WLS_debugLog('Console resolved: service=' . $serviceId . ' cluster=' . ($matchedCluster['id'] ?? $apiHost) . ' node=' . $node . ' vmid=' . $vmid . ' user=' . $pveUser);
        }

        return [
            'cluster_id' => (string) ($matchedCluster['id'] ?? ''),
            'cluster_name' => (string) ($matchedCluster['name'] ?? ''),
            'pve_host' => $apiHost,
            'pve_port' => $apiPort,
            'pinned_ip' => $matchedPinnedIp,
            'node' => $node,
            'vmid' => $vmid,
            'vm_type' => $vmType,
            'pve_ticket' => $ticket,
            'pve_csrf' => $csrf,
            'redirect_url' => $redirectUrl,
        ];
    }
}
