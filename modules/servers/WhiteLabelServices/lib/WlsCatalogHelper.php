<?php

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

class WlsCatalogHelper {
    public static function getLocations() {
        return [
            'tr' => [
                'code' => 'tr',
                'country_code' => 'TR',
                'flag' => '🇹🇷',
                'name_en' => 'Türkiye (Istanbul)',
                'name_tr' => 'Türkiye (İstanbul)',
                'short' => 'Istanbul, TR',
                'group_name' => 'Türkiye Servers (Istanbul)',
                'group_name_en' => 'Türkiye Servers (Istanbul)',
                'group_name_tr' => 'Türkiye Sunucular (İstanbul)',
                'group_slug' => 'cloud-vps-tr',
                'group_headline' => 'High-Performance NVMe Cloud Servers in Istanbul, Türkiye',
                'group_headline_en' => 'High-Performance NVMe Cloud Servers in Istanbul, Türkiye',
                'group_headline_tr' => 'İstanbul, Türkiye Lokasyon Yüksek Performanslı NVMe Sunucular',
                'lxc_group_name' => 'Türkiye LXC Containers (Istanbul)',
                'lxc_group_name_en' => 'Türkiye LXC Containers (Istanbul)',
                'lxc_group_name_tr' => 'Türkiye LXC Konteyner (İstanbul)',
                'lxc_group_slug' => 'lxc-containers-tr',
                'default_cluster' => 'tr-ist-1',
                'sort' => 1,
            ],
            'de' => [
                'code' => 'de',
                'country_code' => 'DE',
                'flag' => '🇩🇪',
                'name_en' => 'Germany (Frankfurt)',
                'name_tr' => 'Almanya (Frankfurt)',
                'short' => 'Frankfurt, DE',
                'group_name' => 'Germany Servers (Frankfurt)',
                'group_name_en' => 'Germany Servers (Frankfurt)',
                'group_name_tr' => 'Almanya Sunucular (Frankfurt)',
                'group_slug' => 'cloud-vps-de',
                'group_headline' => 'High-Performance NVMe Cloud Servers in Frankfurt, Germany',
                'group_headline_en' => 'High-Performance NVMe Cloud Servers in Frankfurt, Germany',
                'group_headline_tr' => 'Frankfurt, Almanya Lokasyon Yüksek Performanslı NVMe Sunucular',
                'lxc_group_name' => 'Germany LXC Containers (Frankfurt)',
                'lxc_group_name_en' => 'Germany LXC Containers (Frankfurt)',
                'lxc_group_name_tr' => 'Almanya LXC Konteyner (Frankfurt)',
                'lxc_group_slug' => 'lxc-containers-de',
                'default_cluster' => 'de-fra-1',
                'sort' => 2,
            ],
            'us' => [
                'code' => 'us',
                'country_code' => 'US',
                'flag' => '🇺🇸',
                'name_en' => 'USA (New York)',
                'name_tr' => 'ABD (New York)',
                'short' => 'New York, US',
                'group_name' => 'USA Servers (New York)',
                'group_name_en' => 'USA Servers (New York)',
                'group_name_tr' => 'ABD Sunucular (New York)',
                'group_slug' => 'cloud-vps-us',
                'group_headline' => 'High-Performance NVMe Cloud Servers in New York, USA',
                'group_headline_en' => 'High-Performance NVMe Cloud Servers in New York, USA',
                'group_headline_tr' => 'New York, ABD Lokasyon Yüksek Performanslı NVMe Sunucular',
                'lxc_group_name' => 'USA LXC Containers (New York)',
                'lxc_group_name_en' => 'USA LXC Containers (New York)',
                'lxc_group_name_tr' => 'ABD LXC Konteyner (New York)',
                'lxc_group_slug' => 'lxc-containers-us',
                'default_cluster' => 'us-nyc-1',
                'sort' => 3,
            ],
        ];
    }

    public static function detectLocationCode($name, $description = '') {
        $nameStr = trim((string) $name);
        $descPlain = trim(strip_tags((string) $description));

        // 1. Explicit prefix in product name (highest confidence)
        if (preg_match('/^(?:DE|GERMANY|FRANKFURT)\s*[-–:|]/i', $nameStr) || preg_match('/\b(?:DE|Germany|Frankfurt)\b/i', $nameStr)) {
            return 'de';
        }
        if (preg_match('/^(?:US|USA|NYC)\s*[-–:|]/i', $nameStr) || preg_match('/\b(?:USA|New\s*York|NYC)\b/i', $nameStr)) {
            return 'us';
        }
        if (preg_match('/^(?:TR|TURKEY|TÜRKIYE|ISTANBUL)\s*[-–:|]/i', $nameStr)) {
            return 'tr';
        }

        // 2. Explicit LOCATION: line in description
        if (preg_match('/LOCATION\s*:\s*([^\r\n<]+)/i', $descPlain, $m)) {
            $locVal = strtolower(trim($m[1]));
            if (strpos($locVal, 'frankfurt') !== false || strpos($locVal, 'german') !== false || strpos($locVal, 'almanya') !== false || preg_match('/\bde\b/', $locVal)) {
                return 'de';
            }
            if (strpos($locVal, 'new york') !== false || strpos($locVal, 'nyc') !== false || strpos($locVal, 'usa') !== false || strpos($locVal, 'united states') !== false || strpos($locVal, 'america') !== false || preg_match('/\bus\b/', $locVal)) {
                return 'us';
            }
            if (strpos($locVal, 'istanbul') !== false || strpos($locVal, 'turk') !== false || strpos($locVal, 'türk') !== false) {
                return 'tr';
            }
        }

        // 3. City/country keywords anywhere in plain description
        $descLower = strtolower($descPlain);
        if (strpos($descLower, 'frankfurt') !== false || strpos($descLower, 'germany') !== false || strpos($descLower, 'almanya') !== false) {
            return 'de';
        }
        if (strpos($descLower, 'new york') !== false || strpos($descLower, 'united states') !== false || strpos($descLower, 'usa') !== false) {
            return 'us';
        }

        // 4. Default primary cluster location (Istanbul, TR)
        return 'tr';
    }

    public static function getLocationMeta($code) {
        $locs = self::getLocations();
        $key = strtolower(trim((string) $code));
        return isset($locs[$key]) ? $locs[$key] : $locs['tr'];
    }

    public static function detectSeries($name, $categorySlug = '') {
        $n = strtolower(trim((string) $name));
        $cat = strtolower(trim((string) $categorySlug));
        if ($cat === 'containers' || strpos($n, 'lxc') !== false) {
            return 'lxc';
        }
        if (strpos($n, 'flex') !== false || strpos($n, 'wizard') !== false) {
            return 'flex';
        }
        if (strpos($n, 'mgmt') !== false || strpos($n, 'managed') !== false) {
            return 'managed';
        }
        if (strpos($n, 'cloud') !== false) {
            return 'cloud';
        }
        if (strpos($n, 'vds') !== false || strpos($n, 'vps') !== false) {
            return 'vds';
        }
        return 'other';
    }

    public static function extractPriceInfo(array $prod) {
        $price = 0.0;
        $currency = 'USD';
        $cycle = 'm';

        $detectCurrency = function ($formatted) {
            $f = (string) $formatted;
            if (strpos($f, '₺') !== false || strpos($f, 'TL') !== false || strpos($f, 'TRY') !== false) {
                return 'TRY';
            }
            if (strpos($f, '€') !== false || strpos($f, 'EUR') !== false) {
                return 'EUR';
            }
            if (strpos($f, '$') !== false || strpos($f, 'USD') !== false) {
                return 'USD';
            }
            return 'USD';
        };

        if (!empty($prod['periods']) && is_array($prod['periods'])) {
            // Prefer monthly first
            foreach ($prod['periods'] as $period) {
                if (($period['value'] ?? '') === 'm') {
                    $price = (float) ($period['price'] ?? 0);
                    $cycle = 'm';
                    if (!empty($period['formatted'])) {
                        $currency = $detectCurrency($period['formatted']);
                    }
                    return ['price' => $price, 'currency' => $currency, 'cycle' => $cycle];
                }
            }
            // Fallback: selected period
            foreach ($prod['periods'] as $period) {
                if (!empty($period['selected'])) {
                    $price = (float) ($period['price'] ?? 0);
                    $cycle = (string) ($period['value'] ?? 'a');
                    if (!empty($period['formatted'])) {
                        $currency = $detectCurrency($period['formatted']);
                    }
                    return ['price' => $price, 'currency' => $currency, 'cycle' => $cycle];
                }
            }
            // Fallback: first available period (e.g. LXC annual-only)
            $first = reset($prod['periods']);
            if (is_array($first)) {
                $price = (float) ($first['price'] ?? 0);
                $cycle = (string) ($first['value'] ?? 'a');
                if (!empty($first['formatted'])) {
                    $currency = $detectCurrency($first['formatted']);
                }
                return ['price' => $price, 'currency' => $currency, 'cycle' => $cycle];
            }
        }

        $price = (float) ($prod['price'] ?? $prod['total'] ?? $prod['monthly'] ?? 0);
        return ['price' => $price, 'currency' => $currency, 'cycle' => $cycle];
    }

    public static function extractSpecsSummary($description) {
        $raw = (string) $description;
        // Insert separators between block tags so stripped text keeps boundaries
        $clean = preg_replace('/<\/(?:li|p|div|tr|td|br)\s*>/i', ' | ', $raw);
        $clean = preg_replace('/<br\s*\/?>/i', ' | ', $clean);
        $plain = html_entity_decode(strip_tags((string) $clean), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = preg_replace('/\s+/', ' ', trim($plain));

        $specs = [];
        if (preg_match('/(\d+(?:\s*-\s*\d+)?)\s*(?:v?CPU|Cores?)/i', $plain, $m)) {
            $specs['cpu'] = $m[1] . ' vCPU';
        } elseif (stripos($plain, 'Custom CPU') !== false) {
            $specs['cpu'] = 'Custom CPU';
        }
        if (preg_match('/(\d+(?:\s*-\s*\d+)?)\s*GB\s*(?:DDR\d\s*)?RAM/i', $plain, $m)) {
            $specs['ram'] = $m[1] . ' GB RAM';
        } elseif (preg_match('/RAM\s*:\s*(\d+\s*GB)/i', $plain, $m)) {
            $specs['ram'] = $m[1] . ' RAM';
        } elseif (stripos($plain, 'Custom RAM') !== false) {
            $specs['ram'] = 'Custom RAM';
        }
        if (preg_match('/(\d+(?:\s*-\s*\d+)?)\s*(GB|TB)\s*(?:NVMe|SSD|STORAGE)/i', $plain, $m)) {
            $specs['disk'] = $m[1] . ' ' . strtoupper($m[2]) . ' NVMe';
        } elseif (stripos($plain, 'Custom STORAGE') !== false) {
            $specs['disk'] = 'Custom Disk';
        }
        if (preg_match('/(2x25\s*Gbit|10\s*Gbps|10\s*Gbit|1\s*Gbit)/i', $plain, $m)) {
            $specs['port'] = $m[1];
        }

        return $specs;
    }

    public static function formatBrandedName($originalName, $brandPrefix = '', $stripLocationPrefix = false) {
        $name = trim((string) $originalName);
        $prefix = trim((string) $brandPrefix);

        if ($stripLocationPrefix) {
            $name = preg_replace('/^(?:DE|US|TR)\s*[-–:]\s*/i', '', $name);
        }

        if ($prefix !== '') {
            // Replace leading "DC " or "DE - DC " / "US - DC " cleanly
            if (preg_match('/^((?:DE|US|TR)\s*[-–:]\s*)?DC\s+(.+)$/i', $name, $m)) {
                $locPart = isset($m[1]) ? $m[1] : '';
                $name = $locPart . $prefix . ' ' . $m[2];
            } else {
                $name = $prefix . ' ' . $name;
            }
        }

        return trim(preg_replace('/\s+/', ' ', $name));
    }
}
