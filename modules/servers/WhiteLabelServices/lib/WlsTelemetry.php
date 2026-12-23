<?php

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

use WHMCS\Database\Capsule;

if (!defined('WLS_MODULE_VERSION')) {
    define('WLS_MODULE_VERSION', '1.2.2');
}

if (!defined('WLS_CONFIG_ENDPOINT')) {
    define('WLS_CONFIG_ENDPOINT', 'https://whmcs.whitelabelservices.us');
}

class WlsTelemetry {
    private static $whmcsVersion = null;
    private static $installId = null;

    public static function getModuleVersion() {
        return WLS_MODULE_VERSION;
    }

    public static function getPhpVersion() {
        return PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;
    }

    public static function getWhmcsVersion() {
        if (self::$whmcsVersion !== null) {
            return self::$whmcsVersion;
        }
        $ver = 'unknown';
        try {
            if (class_exists('WHMCS\Database\Capsule')) {
                $raw = Capsule::table('tblconfiguration')
                    ->where('setting', 'Version')
                    ->value('value');
                if (is_string($raw) && trim($raw) !== '') {
                    // Strip "-release.1" suffix cleanly to keep header concise (e.g. "8.7.3")
                    $ver = preg_replace('/-release\.\d+$/i', '', trim($raw));
                }
            }
        } catch (Throwable $e) {
        }
        self::$whmcsVersion = $ver;
        return self::$whmcsVersion;
    }

    public static function getInstallId() {
        if (self::$installId !== null) {
            return self::$installId;
        }
        $seed = '';
        try {
            if (class_exists('WHMCS\Database\Capsule')) {
                $url = Capsule::table('tblconfiguration')
                    ->where('setting', 'SystemURL')
                    ->value('value');
                if (is_string($url) && trim($url) !== '') {
                    $seed = strtolower(rtrim(trim($url), '/'));
                }
            }
        } catch (Throwable $e) {
        }
        if ($seed === '') {
            $seed = (string) ($_SERVER['HTTP_HOST'] ?? php_uname('n') ?: 'whmcs');
        }
        self::$installId = substr(hash('sha256', 'wls-whmcs:' . $seed), 0, 16);
        return self::$installId;
    }

    public static function getUserAgent() {
        return sprintf(
            'WhiteLabelServices-WHMCS/%s (WHMCS/%s; PHP/%s)',
            self::getModuleVersion(),
            self::getWhmcsVersion(),
            self::getPhpVersion()
        );
    }

    public static function getHeaders(array $extra = [], $action = null) {
        $base = [
            'X-WLS-Client: whmcs-reseller',
            'X-WLS-Module-Version: ' . self::getModuleVersion(),
            'X-WLS-WHMCS-Version: ' . self::getWhmcsVersion(),
            'X-WLS-PHP-Version: ' . self::getPhpVersion(),
            'X-WLS-Install-ID: ' . self::getInstallId(),
        ];

        if (is_string($action) && $action !== '') {
            $cleanAction = preg_replace('/[^A-Za-z0-9._:-]/', '', $action);
            if ($cleanAction !== '') {
                $base[] = 'X-WLS-Action: ' . $cleanAction;
            }
        }

        // Merge with caller headers, preserving caller overrides if any
        $merged = [];
        $seen = [];
        foreach (array_merge($extra, $base) as $line) {
            if (!is_string($line) || strpos($line, ':') === false) {
                continue;
            }
            $name = strtolower(trim(substr($line, 0, strpos($line, ':'))));
            if ($name === '' || isset($seen[$name])) {
                continue;
            }
            $seen[$name] = true;
            $merged[] = $line;
        }
        return $merged;
    }

    public static function applyCurlHeaders($ch, array $headers = [], $action = null) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, self::getHeaders($headers, $action));
        curl_setopt($ch, CURLOPT_USERAGENT, self::getUserAgent());
    }
}
