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
                'flag_svg' => self::getFlagSvg('tr', 18, 12),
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
                'flag_svg' => self::getFlagSvg('de', 18, 12),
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
                'flag_svg' => self::getFlagSvg('us', 18, 12),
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

    public static function getFlagSvg($code, $width = 20, $height = 14, $class = '') {
        $c = strtolower(trim((string) $code));
        $w = max(12, min(64, (int) $width));
        $h = max(8, min(48, (int) $height));
        $clsAttr = $class !== '' ? (' class="' . htmlspecialchars($class, ENT_QUOTES, 'UTF-8') . '"') : '';
        $style = ' style="display:inline-block;vertical-align:-2px;border-radius:' . ($w >= 28 ? '5px' : '2.5px') . ';box-shadow:0 0 0 1px rgba(15,23,42,0.16);flex-shrink:0;"';

        if ($c === 'tr') {
            return '<svg' . $clsAttr . $style . ' xmlns="http://www.w3.org/2000/svg" viewBox="0 0 36 24" width="' . $w . '" height="' . $h . '" aria-label="TR" role="img">'
                . '<rect width="36" height="24" fill="#E30A17"/>'
                . '<circle cx="14.2" cy="12" r="6" fill="#FFFFFF"/>'
                . '<circle cx="15.8" cy="12" r="4.8" fill="#E30A17"/>'
                . '<polygon fill="#FFFFFF" points="19.6,12 21.39,11.41 21.4,9.53 22.51,11.05 24.3,10.47 23.2,12 24.3,13.53 22.51,12.95 21.4,14.47 21.39,12.59"/>'
                . '</svg>';
        }
        if ($c === 'de') {
            return '<svg' . $clsAttr . $style . ' xmlns="http://www.w3.org/2000/svg" viewBox="0 0 36 24" width="' . $w . '" height="' . $h . '" aria-label="DE" role="img">'
                . '<rect width="36" height="8" y="0" fill="#111111"/>'
                . '<rect width="36" height="8" y="8" fill="#DD0000"/>'
                . '<rect width="36" height="8" y="16" fill="#FFCE00"/>'
                . '</svg>';
        }
        if ($c === 'us') {
            return '<svg' . $clsAttr . $style . ' xmlns="http://www.w3.org/2000/svg" viewBox="0 0 36 24" width="' . $w . '" height="' . $h . '" aria-label="US" role="img">'
                . '<rect width="36" height="24" fill="#FFFFFF"/>'
                . '<rect width="36" height="1.85" y="0" fill="#B22234"/>'
                . '<rect width="36" height="1.85" y="3.69" fill="#B22234"/>'
                . '<rect width="36" height="1.85" y="7.38" fill="#B22234"/>'
                . '<rect width="36" height="1.85" y="11.08" fill="#B22234"/>'
                . '<rect width="36" height="1.85" y="14.77" fill="#B22234"/>'
                . '<rect width="36" height="1.85" y="18.46" fill="#B22234"/>'
                . '<rect width="36" height="1.85" y="22.15" fill="#B22234"/>'
                . '<rect width="15.5" height="12.92" fill="#3C3B6E"/>'
                . '<g fill="#FFFFFF">'
                . '<circle cx="2.6" cy="2.6" r="0.85"/><circle cx="6.1" cy="2.6" r="0.85"/><circle cx="9.6" cy="2.6" r="0.85"/><circle cx="13.0" cy="2.6" r="0.85"/>'
                . '<circle cx="4.35" cy="5.1" r="0.85"/><circle cx="7.85" cy="5.1" r="0.85"/><circle cx="11.35" cy="5.1" r="0.85"/>'
                . '<circle cx="2.6" cy="7.6" r="0.85"/><circle cx="6.1" cy="7.6" r="0.85"/><circle cx="9.6" cy="7.6" r="0.85"/><circle cx="13.0" cy="7.6" r="0.85"/>'
                . '<circle cx="4.35" cy="10.1" r="0.85"/><circle cx="7.85" cy="10.1" r="0.85"/><circle cx="11.35" cy="10.1" r="0.85"/>'
                . '</g></svg>';
        }
        // Global / All locations vector globe
        return '<svg' . $clsAttr . ' style="display:inline-block;vertical-align:-2px;flex-shrink:0;" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 36 24" width="' . $w . '" height="' . $h . '" aria-label="Global" role="img">'
            . '<defs><linearGradient id="wlsGlobeG" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#4F46E5"/><stop offset="100%" stop-color="#06B6D4"/></linearGradient></defs>'
            . '<rect width="36" height="24" rx="5" fill="url(#wlsGlobeG)"/>'
            . '<circle cx="18" cy="12" r="7.5" fill="none" stroke="#FFFFFF" stroke-width="1.4" opacity="0.95"/>'
            . '<ellipse cx="18" cy="12" rx="3.8" ry="7.5" fill="none" stroke="#FFFFFF" stroke-width="1.2" opacity="0.9"/>'
            . '<line x1="10.8" y1="9.5" x2="25.2" y2="9.5" stroke="#FFFFFF" stroke-width="1.15" opacity="0.9"/>'
            . '<line x1="10.8" y1="14.5" x2="25.2" y2="14.5" stroke="#FFFFFF" stroke-width="1.15" opacity="0.9"/>'
            . '</svg>';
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

    /**
     * Returns localized WHMCS product group names & headlines across major WHMCS languages
     * for seeding `tbldynamic_translations` (`product_group.{id}.name` & `.headline`).
     */
    public static function getGroupTranslations($locCode, $series = 'vds') {
        $code = strtolower(trim((string) $locCode));
        if (!in_array($code, ['tr', 'de', 'us'], true)) {
            $code = 'tr';
        }
        $isLxc = (strtolower((string) $series) === 'lxc');

        if ($isLxc) {
            $map = [
                'tr' => [
                    'english'       => ['Türkiye LXC Containers (Istanbul)', 'High-Performance LXC Containers in Istanbul, Türkiye'],
                    'turkish'       => ['Türkiye LXC Konteyner (İstanbul)', 'İstanbul, Türkiye Lokasyon Yüksek Performanslı LXC Konteynerler'],
                    'german'        => ['Türkei LXC-Container (Istanbul)', 'Leistungsstarke LXC-Container in Istanbul, Türkei'],
                    'french'        => ['Conteneurs LXC Turquie (Istanbul)', 'Conteneurs LXC haute performance à Istanbul, Turquie'],
                    'spanish'       => ['Contenedores LXC Turquía (Estambul)', 'Contenedores LXC de alto rendimiento en Estambul, Turquía'],
                    'dutch'         => ['Turkije LXC Containers (Istanboel)', 'Krachtige LXC-containers in Istanboel, Turkije'],
                    'italian'       => ['Container LXC Turchia (Istanbul)', 'Container LXC ad alte prestazioni a Istanbul, Turchia'],
                    'portuguese-br' => ['Containers LXC Turquia (Istambul)', 'Containers LXC de alto desempenho em Istambul, Turquia'],
                    'portuguese-pt' => ['Contentores LXC Turquia (Istambul)', 'Contentores LXC de alto desempenho em Istambul, Turquia'],
                    'russian'       => ['LXC Контейнеры Турция (Стамбул)', 'Высокопроизводительные LXC контейнеры в Стамбуле, Турция'],
                    'arabic'        => ['حاويات LXC تركيا (إسطنبول)', 'حاويات LXC عالية الأداء في إسطنبول، تركيا'],
                    'azerbaijani'   => ['Türkiyə LXC Konteynerlər (İstanbul)', 'İstanbul, Türkiyə lokasiyasında yüksək performanslı LXC konteynerlər'],
                    'ukranian'      => ['LXC Контейнери Туреччина (Стамбул)', 'Високопродуктивні LXC контейнери у Стамбулі, Туреччина'],
                ],
                'de' => [
                    'english'       => ['Germany LXC Containers (Frankfurt)', 'High-Performance LXC Containers in Frankfurt, Germany'],
                    'turkish'       => ['Almanya LXC Konteyner (Frankfurt)', 'Frankfurt, Almanya Lokasyon Yüksek Performanslı LXC Konteynerler'],
                    'german'        => ['Deutschland LXC-Container (Frankfurt)', 'Leistungsstarke LXC-Container in Frankfurt, Deutschland'],
                    'french'        => ['Conteneurs LXC Allemagne (Francfort)', 'Conteneurs LXC haute performance à Francfort, Allemagne'],
                    'spanish'       => ['Contenedores LXC Alemania (Fráncfort)', 'Contenedores LXC de alto rendimiento en Fráncfort, Alemania'],
                    'dutch'         => ['Duitsland LXC Containers (Frankfurt)', 'Krachtige LXC-containers in Frankfurt, Duitsland'],
                    'italian'       => ['Container LXC Germania (Francoforte)', 'Container LXC ad alte prestazioni a Francoforte, Germania'],
                    'portuguese-br' => ['Containers LXC Alemanha (Frankfurt)', 'Containers LXC de alto desempenho em Frankfurt, Alemanha'],
                    'portuguese-pt' => ['Contentores LXC Alemanha (Frankfurt)', 'Contentores LXC de alto desempenho em Frankfurt, Alemanha'],
                    'russian'       => ['LXC Контейнеры Германия (Франкфурт)', 'Высокопроизводительные LXC контейнеры во Франкфурте, Германия'],
                    'arabic'        => ['حاويات LXC ألمانيا (فرانكفورت)', 'حاويات LXC عالية الأداء في فرانكفورت، ألمانيا'],
                    'azerbaijani'   => ['Almaniya LXC Konteynerlər (Frankfurt)', 'Frankfurt, Almaniya lokasiyasında yüksək performanslı LXC konteynerlər'],
                    'ukranian'      => ['LXC Контейнери Німеччина (Франкфурт)', 'Високопродуктивні LXC контейнери у Франкфурті, Німеччина'],
                ],
                'us' => [
                    'english'       => ['USA LXC Containers (New York)', 'High-Performance LXC Containers in New York, USA'],
                    'turkish'       => ['ABD LXC Konteyner (New York)', 'New York, ABD Lokasyon Yüksek Performanslı LXC Konteynerler'],
                    'german'        => ['USA LXC-Container (New York)', 'Leistungsstarke LXC-Container in New York, USA'],
                    'french'        => ['Conteneurs LXC États-Unis (New York)', 'Conteneurs LXC haute performance à New York, États-Unis'],
                    'spanish'       => ['Contenedores LXC EE. UU. (Nueva York)', 'Contenedores LXC de alto rendimiento en Nueva York, EE. UU.'],
                    'dutch'         => ['VS LXC Containers (New York)', 'Krachtige LXC-containers in New York, VS'],
                    'italian'       => ['Container LXC USA (New York)', 'Container LXC ad alte prestazioni a New York, USA'],
                    'portuguese-br' => ['Containers LXC EUA (Nova York)', 'Containers LXC de alto desempenho em Nova York, EUA'],
                    'portuguese-pt' => ['Contentores LXC EUA (Nova Iorque)', 'Contentores LXC de alto desempenho em Nova Iorque, EUA'],
                    'russian'       => ['LXC Контейнеры США (Нью-Йорк)', 'Высокопроизводительные LXC контейнеры в Нью-Йорке, США'],
                    'arabic'        => ['حاويات LXC أمريكا (نيويورك)', 'حاويات LXC عالية الأداء في نيويورك، الولايات المتحدة'],
                    'azerbaijani'   => ['ABŞ LXC Konteynerlər (Nyu-York)', 'Nyu-York, ABŞ lokasiyasında yüksək performanslı LXC konteynerlər'],
                    'ukranian'      => ['LXC Контейнери США (Нью-Йорк)', 'Високопродуктивні LXC контейнери у Нью-Йорку, США'],
                ],
            ];
            return $map[$code];
        }

        $map = [
            'tr' => [
                'english'       => ['Türkiye Servers (Istanbul)', 'High-Performance NVMe Cloud Servers in Istanbul, Türkiye'],
                'turkish'       => ['Türkiye Sunucular (İstanbul)', 'İstanbul, Türkiye Lokasyon Yüksek Performanslı NVMe Sunucular'],
                'german'        => ['Türkei Server (Istanbul)', 'Leistungsstarke NVMe-Cloud-Server in Istanbul, Türkei'],
                'french'        => ['Serveurs Turquie (Istanbul)', 'Serveurs Cloud NVMe haute performance à Istanbul, Turquie'],
                'spanish'       => ['Servidores Turquía (Estambul)', 'Servidores Cloud NVMe de alto rendimiento en Estambul, Turquía'],
                'dutch'         => ['Turkije Servers (Istanboel)', 'Krachtige NVMe Cloud-servers in Istanboel, Turkije'],
                'italian'       => ['Server Turchia (Istanbul)', 'Server Cloud NVMe ad alte prestazioni a Istanbul, Turchia'],
                'portuguese-br' => ['Servidores Turquia (Istambul)', 'Servidores Cloud NVMe de alto desempenho em Istambul, Turquia'],
                'portuguese-pt' => ['Servidores Turquia (Istambul)', 'Servidores Cloud NVMe de alto desempenho em Istambul, Turquia'],
                'russian'       => ['Серверы Турция (Стамбул)', 'Высокопроизводительные NVMe облачные серверы в Стамбуле, Турция'],
                'arabic'        => ['خوادم تركيا (إسطنبول)', 'خوادم سحابية NVMe عالية الأداء في إسطنبول، تركيا'],
                'azerbaijani'   => ['Türkiyə Serverləri (İstanbul)', 'İstanbul, Türkiyə lokasiyasında yüksək performanslı NVMe serverlər'],
                'ukranian'      => ['Сервери Туреччина (Стамбул)', 'Високопродуктивні NVMe хмарні сервери у Стамбулі, Туреччина'],
            ],
            'de' => [
                'english'       => ['Germany Servers (Frankfurt)', 'High-Performance NVMe Cloud Servers in Frankfurt, Germany'],
                'turkish'       => ['Almanya Sunucular (Frankfurt)', 'Frankfurt, Almanya Lokasyon Yüksek Performanslı NVMe Sunucular'],
                'german'        => ['Deutschland Server (Frankfurt)', 'Leistungsstarke NVMe-Cloud-Server in Frankfurt, Deutschland'],
                'french'        => ['Serveurs Allemagne (Francfort)', 'Serveurs Cloud NVMe haute performance à Francfort, Allemagne'],
                'spanish'       => ['Servidores Alemania (Fráncfort)', 'Servidores Cloud NVMe de alto rendimiento en Fráncfort, Alemania'],
                'dutch'         => ['Duitsland Servers (Frankfurt)', 'Krachtige NVMe Cloud-servers in Frankfurt, Duitsland'],
                'italian'       => ['Server Germania (Francoforte)', 'Server Cloud NVMe ad alte prestazioni a Francoforte, Germania'],
                'portuguese-br' => ['Servidores Alemanha (Frankfurt)', 'Servidores Cloud NVMe de alto desempenho em Frankfurt, Alemanha'],
                'portuguese-pt' => ['Servidores Alemanha (Frankfurt)', 'Servidores Cloud NVMe de alto desempenho em Frankfurt, Alemanha'],
                'russian'       => ['Серверы Германия (Франкфурт)', 'Высокопроизводительные NVMe облачные серверы во Франкфурте, Германия'],
                'arabic'        => ['خوادم ألمانيا (فرانكفورت)', 'خوادم سحابية NVMe عالية الأداء في فرانكفورت، ألمانيا'],
                'azerbaijani'   => ['Almaniya Serverləri (Frankfurt)', 'Frankfurt, Almaniya lokasiyasında yüksək performanslı NVMe serverlər'],
                'ukranian'      => ['Сервери Німеччина (Франкфурт)', 'Високопродуктивні NVMe хмарні сервери у Франкфурті, Німеччина'],
            ],
            'us' => [
                'english'       => ['USA Servers (New York)', 'High-Performance NVMe Cloud Servers in New York, USA'],
                'turkish'       => ['ABD Sunucular (New York)', 'New York, ABD Lokasyon Yüksek Performanslı NVMe Sunucular'],
                'german'        => ['USA Server (New York)', 'Leistungsstarke NVMe-Cloud-Server in New York, USA'],
                'french'        => ['Serveurs États-Unis (New York)', 'Serveurs Cloud NVMe haute performance à New York, États-Unis'],
                'spanish'       => ['Servidores EE. UU. (Nueva York)', 'Servidores Cloud NVMe de alto rendimiento en Nueva York, EE. UU.'],
                'dutch'         => ['VS Servers (New York)', 'Krachtige NVMe Cloud-servers in New York, VS'],
                'italian'       => ['Server USA (New York)', 'Server Cloud NVMe ad alte prestazioni a New York, USA'],
                'portuguese-br' => ['Servidores EUA (Nova York)', 'Servidores Cloud NVMe de alto desempenho em Nova York, EUA'],
                'portuguese-pt' => ['Servidores EUA (Nova Iorque)', 'Servidores Cloud NVMe de alto desempenho em Nova Iorque, EUA'],
                'russian'       => ['Серверы США (Нью-Йорк)', 'Высокопроизводительные NVMe облачные серверы в Нью-Йорке, США'],
                'arabic'        => ['خوادم أمريكا (نيويورك)', 'خوادم سحابية NVMe عالية الأداء في نيويورك، الولايات المتحدة'],
                'azerbaijani'   => ['ABŞ Serverləri (Nyu-York)', 'Nyu-York, ABŞ lokasiyasında yüksək performanslı NVMe serverlər'],
                'ukranian'      => ['Сервери США (Нью-Йорк)', 'Високопродуктивні NVMe хмарні сервери у Нью-Йорку, США'],
            ],
        ];
        return $map[$code];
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

    public const SPECS_MARKER_START = '<!-- wls:specs -->';
    public const SPECS_MARKER_END = '<!-- /wls:specs -->';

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
        if (preg_match('/(\d+(?:\s*-\s*\d+)?)\s*(GB|TB)\s*(?:NVMe|SSD|HDD|STORAGE)/i', $plain, $m)) {
            $specs['disk'] = $m[1] . ' ' . strtoupper($m[2]) . ' NVMe';
        } elseif (stripos($plain, 'Custom STORAGE') !== false) {
            $specs['disk'] = 'Custom Disk';
        }
        // Traffic / Bandwidth quota (e.g. "5 TB Traffic", "Traffic: 2 TB", "Bandwidth: 500 GB", "Unlimited Bandwidth", "Sınırsız Trafik")
        if (preg_match('/(?:traffic|bandwidth|trafik|bant\s*geni[sş]li[gğ]i|quota|kota)\s*[:\-]?\s*(unlimited|unmetered|s[ıi]n[ıi]rs[ıi]z)/iu', $plain, $m)) {
            $specs['bandwidth'] = 'Unlimited';
        } elseif (preg_match('/(unlimited|unmetered|s[ıi]n[ıi]rs[ıi]z)\s*(?:monthly\s*)?(?:traffic|bandwidth|trafik|bant\s*geni[sş]li[gğ]i)/iu', $plain, $m)) {
            $specs['bandwidth'] = 'Unlimited';
        } elseif (preg_match('/(?:traffic|bandwidth|trafik|bant\s*geni[sş]li[gğ]i)\s*[:\-]?\s*(\d+(?:[.,]\d+)?(?:\s*-\s*\d+)?)\s*(TB|GB|PB)\b/iu', $plain, $m)) {
            $specs['bandwidth'] = str_replace(',', '.', $m[1]) . ' ' . strtoupper($m[2]);
        } elseif (preg_match('/(\d+(?:[.,]\d+)?(?:\s*-\s*\d+)?)\s*(TB|GB|PB)\s*(?:monthly\s*|ayl[ıi]k\s*)?(?:traffic|bandwidth|trafik|transfer|quota|kota)/iu', $plain, $m)) {
            $specs['bandwidth'] = str_replace(',', '.', $m[1]) . ' ' . strtoupper($m[2]);
        }
        if (preg_match('/(2x25\s*Gbit|100\s*Gbps|40\s*Gbps|25\s*Gbps|10\s*Gbps|10\s*Gbit|2\.5\s*Gbps|1\s*Gbps|1\s*Gbit|100\s*Mbps)/i', $plain, $m)) {
            $specs['port'] = preg_replace('/\s+/', ' ', trim($m[1]));
        }
        if (preg_match('/(\d+)\s*(?:x\s*)?(?:IPv4(?:\s*\+\s*IPv6)?|Dedicated\s*IP|Public\s*IP|IP\s*Address|IP\s*Adresi)\b/iu', $plain, $m)) {
            $specs['ip'] = $m[1] . ' IP';
        }
        if (preg_match('/(\d+)\s*(?:Free\s*|Ücretsiz\s*)?Snapshots?\b/iu', $plain, $m)) {
            $specs['snapshot'] = $m[1] . ' Snapshot';
        }
        if (preg_match('/(\d+)\s*(?:Free\s*|Ücretsiz\s*)?(?:Backups?|Yedek(?:leme)?)\b/iu', $plain, $m)) {
            $specs['backup'] = $m[1] . ' Backup';
        }

        return $specs;
    }

    public static function getSpecLabels() {
        return [
            'cpu'       => ['en' => 'CPU',       'tr' => 'İşlemci (CPU)'],
            'ram'       => ['en' => 'RAM',       'tr' => 'Bellek (RAM)'],
            'disk'      => ['en' => 'Disk',      'tr' => 'Disk'],
            'bandwidth' => ['en' => 'Traffic',   'tr' => 'Trafik Kotası'],
            'port'      => ['en' => 'Port',      'tr' => 'Port Hızı'],
            'ip'        => ['en' => 'IP',        'tr' => 'IP Adedi'],
            'snapshot'  => ['en' => 'Snapshot',  'tr' => 'Snapshot'],
            'backup'    => ['en' => 'Backup',    'tr' => 'Yedekleme'],
        ];
    }

    /**
     * Normalize HTML/text description for reliable change-detection hashing
     * (ignores HTML comment markers, CRLF/whitespace jitter, and entity casing).
     */
    public static function normalizeDescriptionForHash($description) {
        $raw = (string) $description;
        // Strip HTML comments (including our own <!-- wls:specs --> markers)
        $clean = preg_replace('/<!--.*?-->/s', ' ', $raw);
        $clean = preg_replace('/<\/(?:li|p|div|tr|td|br)\s*>/i', "\n", (string) $clean);
        $clean = preg_replace('/<br\s*\/?>/i', "\n", (string) $clean);
        $plain = html_entity_decode(strip_tags((string) $clean), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = preg_replace('/[ \t]+/', ' ', (string) $plain);
        $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $plain)), function ($ln) {
            return $ln !== '';
        }));
        return mb_strtolower(implode("\n", $lines), 'UTF-8');
    }

    public static function descriptionHash($description) {
        $norm = self::normalizeDescriptionForHash($description);
        if ($norm === '') {
            return '';
        }
        return hash('sha256', $norm);
    }

    /**
     * Compare parsed specs from local WHMCS description vs live API description.
     */
    public static function diffSpecs(array $localSpecs, array $apiSpecs) {
        $labels = self::getSpecLabels();
        $diffs = [];
        foreach ($labels as $key => $lbl) {
            $oldVal = isset($localSpecs[$key]) ? trim((string) $localSpecs[$key]) : '';
            $newVal = isset($apiSpecs[$key]) ? trim((string) $apiSpecs[$key]) : '';
            if ($oldVal === '' && $newVal === '') {
                continue;
            }
            $oldNorm = strtolower(preg_replace('/\s+/', ' ', $oldVal));
            $newNorm = strtolower(preg_replace('/\s+/', ' ', $newVal));
            if ($oldNorm !== $newNorm) {
                $diffs[] = [
                    'key'      => $key,
                    'label_en' => $lbl['en'],
                    'label_tr' => $lbl['tr'],
                    'old'      => $oldVal,
                    'new'      => $newVal,
                ];
            }
        }
        return $diffs;
    }

    public static function hasSpecsMarker($html) {
        $str = (string) $html;
        $startPos = stripos($str, self::SPECS_MARKER_START);
        if ($startPos === false) {
            return false;
        }
        $endPos = stripos($str, self::SPECS_MARKER_END, $startPos + strlen(self::SPECS_MARKER_START));
        return $endPos !== false;
    }

    public static function wrapSpecsMarker($html) {
        $str = (string) $html;
        if (trim($str) === '' || self::hasSpecsMarker($str)) {
            return $str;
        }
        return self::SPECS_MARKER_START . "\n" . trim($str) . "\n" . self::SPECS_MARKER_END;
    }

    /**
     * Safely apply an API description update without losing custom reseller text in 'marker' mode.
     */
    public static function applyDescriptionUpdate($currentDesc, $newApiDesc, $mode = 'replace') {
        $current = (string) $currentDesc;
        $incoming = (string) $newApiDesc;
        if (trim($incoming) === '') {
            return ['ok' => false, 'reason' => 'empty_api_description', 'html' => $current];
        }

        if ($mode === 'marker') {
            if (!self::hasSpecsMarker($current)) {
                return ['ok' => false, 'reason' => 'no_marker', 'html' => $current];
            }
            $startPos = stripos($current, self::SPECS_MARKER_START);
            $endPos = stripos($current, self::SPECS_MARKER_END, $startPos + strlen(self::SPECS_MARKER_START));
            $before = substr($current, 0, $startPos);
            $after = substr($current, $endPos + strlen(self::SPECS_MARKER_END));
            // Strip any nested markers from incoming API payload before inserting
            $inner = preg_replace('/<!--\s*\/?wls:specs\s*-->/i', '', $incoming);
            $updated = $before . self::SPECS_MARKER_START . "\n" . trim((string) $inner) . "\n" . self::SPECS_MARKER_END . $after;
            return ['ok' => true, 'mode' => 'marker', 'html' => $updated];
        }

        // 'replace' mode wraps cleanly with invisible markers so future edits can use marker-only updates
        return ['ok' => true, 'mode' => 'replace', 'html' => self::wrapSpecsMarker($incoming)];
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
