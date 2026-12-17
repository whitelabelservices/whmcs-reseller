<?php

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

use WHMCS\Database\Capsule;

class WlsFeaturePolicy {
    const GLOBAL_KEY = 'feature_policy_global';
    const PID_PREFIX = 'feature_policy_pid_';

    public static function defaultFlags() {
        return [
            'can_console' => true,
            'can_rebuild' => true,
            'can_rdns' => true,
            'can_interfaces' => true,
            'can_hostname' => true,
            'can_reset' => true,
            'can_metrics' => true,
            'can_snapshots' => true,
            'can_backups' => true,
            'can_firewall' => true,
        ];
    }

    public static function getGlobalPolicy() {
        $defaults = self::defaultFlags();
        try {
            if (!Capsule::schema()->hasTable('mod_wls_settings')) {
                return $defaults;
            }
            $raw = Capsule::table('mod_wls_settings')
                ->where('setting_key', self::GLOBAL_KEY)
                ->value('setting_value');
            if (!is_string($raw) || trim($raw) === '') {
                return $defaults;
            }
            $dec = json_decode($raw, true);
            if (!is_array($dec)) {
                return $defaults;
            }
            foreach ($defaults as $k => $v) {
                if (array_key_exists($k, $dec)) {
                    $defaults[$k] = (bool) $dec[$k];
                }
            }
        } catch (Throwable $e) {
        }
        return $defaults;
    }

    public static function saveGlobalPolicy(array $flags) {
        if (class_exists('WLSTokenManager')) {
            WLSTokenManager::ensureTablesExist();
        }
        $clean = [];
        foreach (self::defaultFlags() as $k => $def) {
            $clean[$k] = !empty($flags[$k]);
        }
        Capsule::table('mod_wls_settings')->updateOrInsert(
            ['setting_key' => self::GLOBAL_KEY],
            ['setting_value' => json_encode($clean), 'updated_at' => date('Y-m-d H:i:s')]
        );
        return $clean;
    }

    public static function getProductOverride($productId) {
        $pid = (int) $productId;
        if ($pid <= 0) return null;
        try {
            if (!Capsule::schema()->hasTable('mod_wls_settings')) {
                return null;
            }
            $raw = Capsule::table('mod_wls_settings')
                ->where('setting_key', self::PID_PREFIX . $pid)
                ->value('setting_value');
            if (!is_string($raw) || trim($raw) === '') {
                return null;
            }
            $dec = json_decode($raw, true);
            return is_array($dec) ? $dec : null;
        } catch (Throwable $e) {
            return null;
        }
    }

    public static function saveProductOverride($productId, $flags) {
        $pid = (int) $productId;
        if ($pid <= 0) return false;
        if (class_exists('WLSTokenManager')) {
            WLSTokenManager::ensureTablesExist();
        }
        $key = self::PID_PREFIX . $pid;
        if ($flags === null || $flags === [] || !is_array($flags)) {
            Capsule::table('mod_wls_settings')->where('setting_key', $key)->delete();
            return true;
        }
        $clean = [];
        foreach (self::defaultFlags() as $k => $def) {
            if (array_key_exists($k, $flags)) {
                $clean[$k] = (bool) $flags[$k];
            }
        }
        Capsule::table('mod_wls_settings')->updateOrInsert(
            ['setting_key' => $key],
            ['setting_value' => json_encode($clean), 'updated_at' => date('Y-m-d H:i:s')]
        );
        return true;
    }

    public static function getEffectivePolicy($productId = 0) {
        $effective = self::getGlobalPolicy();
        $pid = (int) $productId;
        if ($pid > 0) {
            $override = self::getProductOverride($pid);
            if (is_array($override)) {
                foreach ($effective as $k => $v) {
                    if (array_key_exists($k, $override)) {
                        $effective[$k] = (bool) $override[$k];
                    }
                }
            }
        }
        return $effective;
    }

    public static function isAllowed($featureKey, $productId = 0) {
        $policy = self::getEffectivePolicy($productId);
        return !array_key_exists($featureKey, $policy) || !empty($policy[$featureKey]);
    }
}
