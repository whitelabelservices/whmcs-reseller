<?php

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

use WHMCS\Database\Capsule;

class WlsLang {
    public static function resolveWhmcsClientLanguage(array $params = []) {
        $candidates = [];
        if (!empty($_SESSION['Language']) && is_string($_SESSION['Language'])) {
            $candidates[] = $_SESSION['Language'];
        }
        if (!empty($params['clientsdetails']['language']) && is_string($params['clientsdetails']['language'])) {
            $candidates[] = $params['clientsdetails']['language'];
        }
        try {
            if (class_exists('WHMCS\Database\Capsule')) {
                $sysLang = Capsule::table('tblconfiguration')->where('setting', 'Language')->value('value');
                if (is_string($sysLang) && $sysLang !== '') {
                    $candidates[] = $sysLang;
                }
            }
        } catch (Throwable $e) {
        }

        foreach ($candidates as $raw) {
            $clean = preg_replace('/[^a-z0-9_-]/', '', strtolower(trim((string) $raw)));
            if ($clean !== '') {
                return $clean;
            }
        }
        return 'english';
    }

    public static function loadClientStrings(array $params = [], $forcedLang = null) {
        $langDir = dirname(__DIR__) . '/lang';
        $strings = [];

        $enFile = $langDir . '/english.php';
        if (is_file($enFile)) {
            $loaded = include $enFile;
            if (is_array($loaded)) {
                $strings = $loaded;
            }
        }

        $langSlug = is_string($forcedLang) && $forcedLang !== ''
            ? preg_replace('/[^a-z0-9_-]/', '', strtolower(trim($forcedLang)))
            : self::resolveWhmcsClientLanguage($params);

        if ($langSlug !== '' && $langSlug !== 'english') {
            $langFile = $langDir . '/' . $langSlug . '.php';
            if (is_file($langFile)) {
                $loaded = include $langFile;
                if (is_array($loaded)) {
                    $strings = array_merge($strings, $loaded);
                }
            }
        }

        // Allow WHMCS native lang/overrides/*.php overrides via $_LANG['wls_<key>']
        global $_LANG;
        if (isset($_LANG) && is_array($_LANG)) {
            foreach ($strings as $k => $v) {
                $overrideKey = 'wls_' . $k;
                if (isset($_LANG[$overrideKey]) && is_string($_LANG[$overrideKey]) && $_LANG[$overrideKey] !== '') {
                    $strings[$k] = $_LANG[$overrideKey];
                }
            }
        }

        return [
            'language' => $langSlug !== '' ? $langSlug : 'english',
            'strings' => $strings,
        ];
    }
}
