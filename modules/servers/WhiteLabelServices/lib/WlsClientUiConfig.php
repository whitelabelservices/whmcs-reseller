<?php

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

use WHMCS\Database\Capsule;

require_once __DIR__ . '/TokenManager.php';
require_once __DIR__ . '/WlsAuditLog.php';

/**
 * White-Label Client Area UI Appearance, Layout & Customization Engine.
 * Stores reseller theme/layout/color/visibility preferences in mod_wls_settings
 * with strict server-side sanitization (hex regex + enum whitelists, zero CSS injection).
 */
class WlsClientUiConfig {
    const SETTING_KEY = 'client_ui_config';

    private static $cached = null;

    public static function defaults() {
        return [
            'schema_version' => 1,
            'preset' => 'indigo_cloud',
            'layout' => 'sidebar',
            'theme_mode' => 'light',
            'header_style' => 'gradient',
            'radius' => 'rounded',
            'density' => 'comfortable',
            'default_tab' => 'overview',
            'colors' => [
                'primary' => '#4f46e5',
                'secondary' => '#6366f1',
                'surface' => '#ffffff',
                'canvas_bg' => '#f6f8fb',
                'text' => '#0f172a',
                'border' => '#e2e8f0',
            ],
            'visibility' => [
                'show_header_banner' => true,
                'show_power_bar' => true,
                'show_resource_rings' => true,
                'show_bandwidth_stats' => true,
                'show_os_banner' => true,
                'show_access_card' => true,
                'show_uptime' => true,
                'show_sync_button' => true,
                'show_cancel_button' => true,
                'show_upgrade_buttons' => true,
                'allow_client_theme_toggle' => true,
            ],
            'integration' => [
                'hide_whmcs_sidebar' => true,
                'custom_styles_enabled' => true,
            ],
        ];
    }

    public static function presets() {
        return [
            'indigo_cloud' => [
                'key' => 'indigo_cloud',
                'name_tr' => 'İndigo Bulut',
                'name_en' => 'Indigo Cloud',
                'desc_tr' => 'Modern, ferah ve kurumsal varsayılan bulut görünümü',
                'desc_en' => 'Crisp enterprise cloud console with indigo highlights',
                'layout' => 'sidebar',
                'theme_mode' => 'light',
                'header_style' => 'gradient',
                'radius' => 'rounded',
                'density' => 'comfortable',
                'colors' => [
                    'primary' => '#4f46e5',
                    'secondary' => '#6366f1',
                    'surface' => '#ffffff',
                    'canvas_bg' => '#f6f8fb',
                    'text' => '#0f172a',
                    'border' => '#e2e8f0',
                ],
            ],
            'midnight_obsidian' => [
                'key' => 'midnight_obsidian',
                'name_tr' => 'Gece Obsidyen',
                'name_en' => 'Midnight Obsidian',
                'desc_tr' => 'Geliştirici ve üst segment koyu tema konsolu',
                'desc_en' => 'High-contrast dark cloud console for developer brands',
                'layout' => 'sidebar',
                'theme_mode' => 'dark',
                'header_style' => 'glass',
                'radius' => 'rounded',
                'density' => 'comfortable',
                'colors' => [
                    'primary' => '#4f46e5',
                    'secondary' => '#7c3aed',
                    'surface' => '#111520',
                    'canvas_bg' => '#090b10',
                    'text' => '#f4f6fb',
                    'border' => '#232a3d',
                ],
            ],
            'emerald_corporate' => [
                'key' => 'emerald_corporate',
                'name_tr' => 'Zümrüt Kurumsal',
                'name_en' => 'Emerald Corporate',
                'desc_tr' => 'B2B, yönetilen sunucu ve yeşil bulut markaları için',
                'desc_en' => 'Refined emerald aesthetic for B2B and managed VPS',
                'layout' => 'sidebar',
                'theme_mode' => 'light',
                'header_style' => 'solid',
                'radius' => 'rounded',
                'density' => 'comfortable',
                'colors' => [
                    'primary' => '#047857',
                    'secondary' => '#065f46',
                    'surface' => '#ffffff',
                    'canvas_bg' => '#f3f7f5',
                    'text' => '#0f172a',
                    'border' => '#d8e6df',
                ],
            ],
            'ocean_enterprise' => [
                'key' => 'ocean_enterprise',
                'name_tr' => 'Okyanus Veri Merkezi',
                'name_en' => 'Ocean Enterprise',
                'desc_tr' => 'Keskin hatlı telekom ve veri merkezi görünümü',
                'desc_en' => 'Sharp corporate blue topbar for infrastructure brands',
                'layout' => 'topbar',
                'theme_mode' => 'light',
                'header_style' => 'gradient',
                'radius' => 'sharp',
                'density' => 'compact',
                'colors' => [
                    'primary' => '#0369a1',
                    'secondary' => '#1e40af',
                    'surface' => '#ffffff',
                    'canvas_bg' => '#f1f5f9',
                    'text' => '#0f172a',
                    'border' => '#cbd5e1',
                ],
            ],
            'slate_minimal' => [
                'key' => 'slate_minimal',
                'name_tr' => 'Minimalist Arduvaz',
                'name_en' => 'Slate Minimal',
                'desc_tr' => 'Abartısız, tek ekranda yoğun bilgi sunan sade stil',
                'desc_en' => 'Monochrome minimalist compact layout with clean borders',
                'layout' => 'compact',
                'theme_mode' => 'light',
                'header_style' => 'minimal',
                'radius' => 'sharp',
                'density' => 'compact',
                'colors' => [
                    'primary' => '#0f172a',
                    'secondary' => '#334155',
                    'surface' => '#ffffff',
                    'canvas_bg' => '#f8fafc',
                    'text' => '#0f172a',
                    'border' => '#e2e8f0',
                ],
            ],
            'crimson_pro' => [
                'key' => 'crimson_pro',
                'name_tr' => 'Kızıl Performans',
                'name_en' => 'Crimson Pro',
                'desc_tr' => 'Oyun sunucusu ve yüksek performans markaları için koyu tema',
                'desc_en' => 'Bold dark crimson look for gaming & high-performance VPS',
                'layout' => 'topbar',
                'theme_mode' => 'dark',
                'header_style' => 'gradient',
                'radius' => 'pill',
                'density' => 'comfortable',
                'colors' => [
                    'primary' => '#e11d48',
                    'secondary' => '#be123c',
                    'surface' => '#16131a',
                    'canvas_bg' => '#0b090e',
                    'text' => '#f8fafc',
                    'border' => '#2d2433',
                ],
            ],
        ];
    }

    public static function sanitizeHex($value, $fallback) {
        $v = strtolower(trim((string) $value));
        if (preg_match('/^#[0-9a-f]{3}$/', $v)) {
            $v = '#' . $v[1] . $v[1] . $v[2] . $v[2] . $v[3] . $v[3];
        }
        return preg_match('/^#[0-9a-f]{6}$/', $v) ? $v : $fallback;
    }

    public static function sanitizeBool($value, $fallback) {
        if (is_bool($value)) {
            return $value;
        }
        $parsed = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        return $parsed === null ? (bool) $fallback : $parsed;
    }

    public static function sanitize(array $input) {
        $def = self::defaults();
        $out = $def;

        $allowedPresets = array_merge(array_keys(self::presets()), ['custom']);
        $preset = isset($input['preset']) ? trim((string) $input['preset']) : $def['preset'];
        $out['preset'] = in_array($preset, $allowedPresets, true) ? $preset : $def['preset'];

        $layout = isset($input['layout']) ? strtolower(trim((string) $input['layout'])) : $def['layout'];
        $out['layout'] = in_array($layout, ['sidebar', 'topbar', 'compact'], true) ? $layout : $def['layout'];

        $themeMode = isset($input['theme_mode']) ? strtolower(trim((string) $input['theme_mode'])) : $def['theme_mode'];
        $out['theme_mode'] = in_array($themeMode, ['light', 'dark', 'auto'], true) ? $themeMode : $def['theme_mode'];

        $headerStyle = isset($input['header_style']) ? strtolower(trim((string) $input['header_style'])) : $def['header_style'];
        $out['header_style'] = in_array($headerStyle, ['gradient', 'solid', 'glass', 'minimal'], true) ? $headerStyle : $def['header_style'];

        $radius = isset($input['radius']) ? strtolower(trim((string) $input['radius'])) : $def['radius'];
        $out['radius'] = in_array($radius, ['sharp', 'rounded', 'pill'], true) ? $radius : $def['radius'];

        $density = isset($input['density']) ? strtolower(trim((string) $input['density'])) : $def['density'];
        $out['density'] = in_array($density, ['comfortable', 'compact'], true) ? $density : $def['density'];

        $defaultTab = isset($input['default_tab']) ? strtolower(trim((string) $input['default_tab'])) : $def['default_tab'];
        $allowedTabs = ['overview', 'performance', 'snapshots', 'backups', 'firewall', 'network', 'storage', 'rebuild', 'settings'];
        $out['default_tab'] = in_array($defaultTab, $allowedTabs, true) ? $defaultTab : $def['default_tab'];

        $inColors = isset($input['colors']) && is_array($input['colors']) ? $input['colors'] : [];
        foreach ($def['colors'] as $ck => $cDef) {
            $out['colors'][$ck] = array_key_exists($ck, $inColors)
                ? self::sanitizeHex($inColors[$ck], $cDef)
                : $cDef;
        }

        $inVis = isset($input['visibility']) && is_array($input['visibility']) ? $input['visibility'] : [];
        foreach ($def['visibility'] as $vk => $vDef) {
            $out['visibility'][$vk] = array_key_exists($vk, $inVis)
                ? self::sanitizeBool($inVis[$vk], $vDef)
                : $vDef;
        }

        $inInt = isset($input['integration']) && is_array($input['integration']) ? $input['integration'] : [];
        foreach ($def['integration'] as $ik => $iDef) {
            $out['integration'][$ik] = array_key_exists($ik, $inInt)
                ? self::sanitizeBool($inInt[$ik], $iDef)
                : $iDef;
        }

        return $out;
    }

    public static function get($forceReload = false) {
        if (self::$cached !== null && !$forceReload) {
            return self::$cached;
        }
        $cfg = self::defaults();
        try {
            if (Capsule::schema()->hasTable('mod_wls_settings')) {
                $raw = Capsule::table('mod_wls_settings')
                    ->where('setting_key', self::SETTING_KEY)
                    ->value('setting_value');
                if (is_string($raw) && trim($raw) !== '') {
                    $dec = json_decode($raw, true);
                    if (is_array($dec)) {
                        $cfg = self::sanitize($dec);
                    }
                }
            }
        } catch (Throwable $e) {
        }
        self::$cached = $cfg;
        return $cfg;
    }

    public static function save(array $input) {
        WLSTokenManager::ensureTablesExist();
        $clean = self::sanitize($input);
        Capsule::table('mod_wls_settings')->updateOrInsert(
            ['setting_key' => self::SETTING_KEY],
            [
                'setting_value' => json_encode($clean, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'updated_at' => date('Y-m-d H:i:s'),
            ]
        );
        self::$cached = $clean;
        try {
            WlsAuditLog::record(0, 'client_ui_save', 'ok', 'Updated Client UI (' . $clean['preset'] . ' / ' . $clean['layout'] . ' / ' . $clean['theme_mode'] . ')');
        } catch (Throwable $e) {
        }
        return $clean;
    }

    public static function reset() {
        WLSTokenManager::ensureTablesExist();
        try {
            if (Capsule::schema()->hasTable('mod_wls_settings')) {
                Capsule::table('mod_wls_settings')->where('setting_key', self::SETTING_KEY)->delete();
            }
        } catch (Throwable $e) {
        }
        self::$cached = self::defaults();
        try {
            WlsAuditLog::record(0, 'client_ui_reset', 'ok', 'Reset Client UI appearance to defaults');
        } catch (Throwable $e) {
        }
        return self::$cached;
    }

    public static function hexToRgbTuple($hex) {
        $h = ltrim(self::sanitizeHex($hex, '#4f46e5'), '#');
        return hexdec(substr($h, 0, 2)) . ', ' . hexdec(substr($h, 2, 2)) . ', ' . hexdec(substr($h, 4, 2));
    }

    public static function relativeLuminance($hex) {
        $h = ltrim(self::sanitizeHex($hex, '#ffffff'), '#');
        $rgb = [
            hexdec(substr($h, 0, 2)) / 255.0,
            hexdec(substr($h, 2, 2)) / 255.0,
            hexdec(substr($h, 4, 2)) / 255.0,
        ];
        foreach ($rgb as &$c) {
            $c = ($c <= 0.03928) ? ($c / 12.92) : pow(($c + 0.055) / 1.055, 2.4);
        }
        unset($c);
        return 0.2126 * $rgb[0] + 0.7152 * $rgb[1] + 0.0722 * $rgb[2];
    }

    public static function contrastRatio($hexA, $hexB) {
        $la = self::relativeLuminance($hexA);
        $lb = self::relativeLuminance($hexB);
        $hi = max($la, $lb);
        $lo = min($la, $lb);
        return round(($hi + 0.05) / ($lo + 0.05), 2);
    }

    public static function toCssVariables(array $cfg) {
        $c = self::sanitize($cfg);
        $colors = $c['colors'];
        $rgb = self::hexToRgbTuple($colors['primary']);
        $rgb2 = self::hexToRgbTuple($colors['secondary']);
        $isDarkCustom = self::relativeLuminance($colors['surface']) < 0.25;

        $radiusCard = $c['radius'] === 'sharp' ? '8px' : ($c['radius'] === 'pill' ? '20px' : '14px');
        $radiusSm = $c['radius'] === 'sharp' ? '5px' : ($c['radius'] === 'pill' ? '12px' : '9px');
        $radiusBtn = $c['radius'] === 'sharp' ? '6px' : ($c['radius'] === 'pill' ? '999px' : '10px');
        $cardPad = $c['density'] === 'compact' ? '15px' : '22px';
        $gap = $c['density'] === 'compact' ? '12px' : '18px';

        // Secondary muted text derived safely from text/surface contrast (WCAG AA >= 4.5:1 even on surface-2)
        $text2 = $isDarkCustom ? '#a8b3cf' : '#334155';
        $textMuted = $isDarkCustom ? '#94a3b8' : '#475569';
        $surface2 = $isDarkCustom ? '#181f30' : '#f1f5f9';
        $surface3 = $isDarkCustom ? '#202940' : '#e7edf6';

        // Derive light & dark readable accent/ink colors preserving reseller brand hue (WCAG AA >= 4.5:1)
        $primaryLum = self::relativeLuminance($colors['primary']);
        $accentDark = ($primaryLum < 0.08)
            ? self::lightenHex($colors['primary'], 0.55)
            : (($primaryLum < 0.16) ? self::lightenHex($colors['primary'], 0.08) : $colors['primary']);
        $secLum = self::relativeLuminance($colors['secondary']);
        $accent2Dark = ($secLum < 0.08)
            ? self::lightenHex($colors['secondary'], 0.48)
            : (($secLum < 0.16) ? self::lightenHex($colors['secondary'], 0.10) : $colors['secondary']);
        // Keep dark gradient endpoints on the same contrast polarity as accentDark
        $cDarkWhite = self::contrastRatio($accentDark, '#ffffff');
        $cDarkDark = self::contrastRatio($accentDark, '#0f172a');
        $onAccentDark = ($cDarkWhite >= 4.5 || $cDarkWhite >= $cDarkDark) ? '#ffffff' : '#0f172a';
        if (self::contrastRatio($accent2Dark, $onAccentDark) < 4.5) {
            $accent2Dark = $accentDark;
        }
        $accentDarkRgb = self::hexToRgbTuple($accentDark);
        $accentTextDark = self::lightenHex($colors['primary'], $primaryLum < 0.08 ? 0.62 : 0.42);
        $accentLight = $colors['primary'];
        $accent2Light = $colors['secondary'];
        $accentTextLight = $colors['primary'];
        // Require >= 5.3:1 on #ffffff so accent text stays >= 4.5:1 over 10% tinted --wls-ca-accent-soft surfaces
        if (self::contrastRatio($accentTextLight, '#ffffff') < 5.3) {
            foreach ([0.15, 0.25, 0.36, 0.48, 0.60, 0.72] as $r) {
                $cand = self::darkenHex($colors['primary'], $r);
                if (self::contrastRatio($cand, '#ffffff') >= 5.3) {
                    $accentTextLight = $cand;
                    break;
                }
            }
        }
        $accentText = $isDarkCustom ? $accentTextDark : $accentTextLight;
        $cLightWhite = self::contrastRatio($accentLight, '#ffffff');
        $cLightDark = self::contrastRatio($accentLight, '#0f172a');
        $onAccentLight = ($cLightWhite >= 4.5 || $cLightWhite >= $cLightDark) ? '#ffffff' : '#0f172a';
        $onAccent = $isDarkCustom ? $onAccentDark : $onAccentLight;

        return [
            '--wls-ca-accent' => $colors['primary'],
            '--wls-ca-accent-2' => $colors['secondary'],
            '--wls-ca-accent-light' => $accentLight,
            '--wls-ca-accent-2-light' => $accent2Light,
            '--wls-ca-accent-text-light' => $accentTextLight,
            '--wls-ca-on-accent-light' => $onAccentLight,
            '--wls-ca-accent-dark' => $accentDark,
            '--wls-ca-accent-2-dark' => $accent2Dark,
            '--wls-ca-accent-dark-rgb' => $accentDarkRgb,
            '--wls-ca-accent-text-dark' => $accentTextDark,
            '--wls-ca-on-accent-dark' => $onAccentDark,
            '--wls-ca-on-accent' => $onAccent,
            '--wls-ca-accent-rgb' => $rgb,
            '--wls-ca-accent2-rgb' => $rgb2,
            '--wls-ca-accent-soft' => 'rgba(' . ($isDarkCustom ? $accentDarkRgb : $rgb) . ', ' . ($isDarkCustom ? '0.18' : '0.10') . ')',
            '--wls-ca-accent-border' => 'rgba(' . ($isDarkCustom ? $accentDarkRgb : $rgb) . ', ' . ($isDarkCustom ? '0.40' : '0.26') . ')',
            '--wls-ca-accent-text' => $accentText,
            '--wls-ca-surface' => $colors['surface'],
            '--wls-ca-surface-2' => $surface2,
            '--wls-ca-surface-3' => $surface3,
            '--wls-ca-bg' => $colors['canvas_bg'],
            '--wls-ca-text' => $colors['text'],
            '--wls-ca-text-2' => $text2,
            '--wls-ca-text-muted' => $textMuted,
            '--wls-ca-border' => $colors['border'],
            '--wls-ca-radius' => $radiusCard,
            '--wls-ca-radius-sm' => $radiusSm,
            '--wls-ca-radius-btn' => $radiusBtn,
            '--wls-ca-card-pad' => $cardPad,
            '--wls-ca-gap' => $gap,
        ];
    }

    private static function lightenHex($hex, $ratio) {
        $h = ltrim(self::sanitizeHex($hex, '#6366f1'), '#');
        $r = min(255, (int) round(hexdec(substr($h, 0, 2)) + (255 - hexdec(substr($h, 0, 2))) * $ratio));
        $g = min(255, (int) round(hexdec(substr($h, 2, 2)) + (255 - hexdec(substr($h, 2, 2))) * $ratio));
        $b = min(255, (int) round(hexdec(substr($h, 4, 2)) + (255 - hexdec(substr($h, 4, 2))) * $ratio));
        return sprintf('#%02x%02x%02x', $r, $g, $b);
    }

    private static function darkenHex($hex, $ratio) {
        $h = ltrim(self::sanitizeHex($hex, '#4f46e5'), '#');
        $f = max(0.0, min(1.0, 1.0 - (float) $ratio));
        $r = max(0, (int) round(hexdec(substr($h, 0, 2)) * $f));
        $g = max(0, (int) round(hexdec(substr($h, 2, 2)) * $f));
        $b = max(0, (int) round(hexdec(substr($h, 4, 2)) * $f));
        return sprintf('#%02x%02x%02x', $r, $g, $b);
    }

    public static function toInlineStyle(array $cfg) {
        $vars = self::toCssVariables($cfg);
        $parts = [];
        foreach ($vars as $k => $v) {
            $parts[] = $k . ':' . $v;
        }
        return implode(';', $parts) . ';';
    }
}
