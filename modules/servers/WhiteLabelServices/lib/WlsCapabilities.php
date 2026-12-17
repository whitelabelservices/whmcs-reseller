<?php

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

require_once __DIR__ . '/WlsTelemetry.php';
require_once __DIR__ . '/TokenManager.php';

class WlsCapabilities {
    const CACHE_TTL = 21600; // 6 hours

    public static function defaults() {
        return [
            'can_console' => true,
            'can_metrics' => true,
            'can_reset' => true,
            'can_power' => true,
            'can_rebuild' => true,
            'can_hostname' => true,
            'can_rdns' => true,
            'can_interfaces' => true,
            'can_ippool' => true,
            'can_resize' => true,
            'can_renew' => true,
            'can_cycle' => true,
            'can_resources' => true,
            'can_suspend_api' => false,
            'can_snapshots' => true,
            'can_firewall' => true,
            'can_backups' => true,
            'can_usage' => false,
            'can_traffic' => false,
            'can_tasks' => false,
            'can_password' => false,
            'can_sshkeys' => false,
            'can_media' => false,
            'can_boot' => false,
            'can_disks' => false,
            'can_console_api' => false,
        ];
    }

    public static function parseMethods(array $methodsList) {
        $routes = [];
        foreach ($methodsList as $item) {
            if (!is_array($item) || empty($item['route'])) {
                continue;
            }
            $method = strtoupper((string) ($item['method'] ?? 'GET'));
            $route = strtolower((string) $item['route']);
            $route = preg_replace('/@[a-z0-9_]+|\{[a-z0-9_]+\}/', '*', $route);
            $route = '/' . ltrim($route, '/');
            $routes[$method . ' ' . $route] = true;
        }

        if (empty($routes)) {
            return self::defaults();
        }

        $has = function ($method, $pattern) use ($routes) {
            return isset($routes[strtoupper($method) . ' ' . strtolower($pattern)]);
        };

        return [
            'can_power' => $has('POST', '/service/*/vms/*/start') && $has('POST', '/service/*/vms/*/stop'),
            'can_rebuild' => $has('POST', '/service/*/vms/*/rebuild'),
            'can_hostname' => $has('POST', '/service/*/vms/*/hostname') || $has('POST', '/service/*/label'),
            'can_rdns' => $has('GET', '/service/*/rdns') && $has('POST', '/service/*/rdns'),
            'can_interfaces' => $has('POST', '/service/*/vms/*/interfaces') || $has('GET', '/service/*/vms/*/interfaces'),
            'can_ippool' => $has('GET', '/service/*/vms/*/ippool'),
            'can_resize' => $has('PUT', '/service/*/vms/*'),
            'can_renew' => $has('POST', '/service/*/renew'),
            'can_cycle' => $has('GET', '/service/*/cycle'),
            'can_resources' => $has('GET', '/service/*/resources'),
            'can_suspend_api' => $has('POST', '/service/*/vms/*/suspend'),
            'can_snapshots' => true,
            'can_firewall' => true,
            'can_backups' => true,
            'can_usage' => $has('GET', '/service/*/vms/*/usage'),
            'can_traffic' => $has('GET', '/service/*/traffic'),
            'can_tasks' => $has('GET', '/service/*/tasks'),
            'can_password' => $has('POST', '/service/*/vms/*/password'),
            'can_sshkeys' => $has('POST', '/service/*/vms/*/sshkeys'),
            'can_media' => $has('PUT', '/service/*/vms/*/media'),
            'can_boot' => $has('PUT', '/service/*/vms/*/boot'),
            'can_disks' => $has('PUT', '/service/*/vms/*/disks'),
            'can_console_api' => $has('POST', '/service/*/vms/*/console'),
        ];
    }

    private static function applyPolicy(array $caps, array $params) {
        if (!class_exists('WlsFeaturePolicy')) {
            $fp = __DIR__ . '/WlsFeaturePolicy.php';
            if (is_file($fp)) require_once $fp;
        }
        if (class_exists('WlsFeaturePolicy')) {
            $pid = (int) ($params['pid'] ?? $params['packageid'] ?? 0);
            $policy = WlsFeaturePolicy::getEffectivePolicy($pid);
            foreach ($policy as $k => $allowed) {
                if (!$allowed) {
                    $caps[$k] = false;
                }
            }
        }
        return $caps;
    }

    public static function getForService(array $params, $vpsDetails = null, $forceRefresh = false) {
        $serviceId = (int) ($params['serviceid'] ?? 0);
        if (!$vpsDetails && $serviceId > 0) {
            $vpsDetails = WLSTokenManager::getVPSDetails($serviceId);
        }
        if (!$vpsDetails || empty($vpsDetails->wls_service_id)) {
            return self::applyPolicy(self::defaults(), $params);
        }

        if (!$forceRefresh && !empty($vpsDetails->service_methods) && !empty($vpsDetails->methods_synced_at)) {
            $syncedTs = strtotime((string) $vpsDetails->methods_synced_at);
            if ($syncedTs && (time() - $syncedTs) < self::CACHE_TTL) {
                $cached = json_decode((string) $vpsDetails->service_methods, true);
                if (is_array($cached)) {
                    $merged = array_merge(self::defaults(), $cached);
                    // Console, Metrics, and Snapshots are powered via PVE cluster API,
                    // not upstream UserAPI /methods; keep enabled unless WlsFeaturePolicy denies them.
                    $merged['can_console'] = true;
                    $merged['can_metrics'] = true;
                    $merged['can_snapshots'] = true;
                    $merged['can_backups'] = true;
                    $merged['can_firewall'] = true;
                    return self::applyPolicy($merged, $params);
                }
            }
        }

        try {
            $token = WLSTokenManager::getToken($params);
            if (!$token || !function_exists('WhiteLabelServices_getApiBaseUrl') || !function_exists('WhiteLabelServices_APIRequest')) {
                return self::applyPolicy(self::defaults(), $params);
            }
            $base = rtrim(WhiteLabelServices_getApiBaseUrl($params), '/');
            $resp = WhiteLabelServices_APIRequest(
                $base . '/api/service/' . (int) $vpsDetails->wls_service_id . '/methods',
                $token,
                'GET',
                null,
                false,
                'service_methods'
            );
            if (is_array($resp) && isset($resp['methods']) && is_array($resp['methods'])) {
                $caps = self::parseMethods($resp['methods']);
                if ($serviceId > 0) {
                    WLSTokenManager::updateVPSDetails($serviceId, [
                        'service_methods' => json_encode($caps),
                        'methods_synced_at' => date('Y-m-d H:i:s'),
                    ]);
                }
                return self::applyPolicy(array_merge(self::defaults(), $caps), $params);
            }
        } catch (Throwable $e) {
        }

        return self::applyPolicy(self::defaults(), $params);
    }
}
