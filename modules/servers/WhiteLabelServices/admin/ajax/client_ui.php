<?php

require_once __DIR__ . '/../includes/wls_bootstrap.php';

$whmcsRoot = wls_find_whmcs_root_dir(__DIR__);
if ($whmcsRoot === null || !is_file($whmcsRoot . DIRECTORY_SEPARATOR . 'init.php')) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => 'error', 'message' => 'WHMCS init.php not found']);
    exit;
}
require $whmcsRoot . DIRECTORY_SEPARATOR . 'init.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, private');

wls_require_admin(true);
wls_require_admin_csrf(true);

require_once dirname(__DIR__, 2) . '/lib/WlsClientUiConfig.php';

try {
    $action = trim((string) ($_POST['action'] ?? 'get'));

    if ($action === 'get') {
        echo json_encode([
            'status' => 'success',
            'config' => WlsClientUiConfig::get(true),
            'presets' => WlsClientUiConfig::presets(),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'save') {
        $decoded = null;
        if (!empty($_POST['config_b64']) && is_string($_POST['config_b64'])) {
            $b64Raw = base64_decode((string) $_POST['config_b64'], true);
            if (is_string($b64Raw) && $b64Raw !== '') {
                $decoded = json_decode($b64Raw, true);
            }
        }
        if (!is_array($decoded)) {
            $raw = $_POST['config'] ?? null;
            if (is_string($raw)) {
                $decoded = json_decode($raw, true);
                if (!is_array($decoded)) {
                    // WHMCS init.php HTML-encodes $_POST strings (&quot; etc.)
                    $unescaped = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    $decoded = json_decode($unescaped, true);
                }
            } elseif (is_array($raw)) {
                $decoded = $raw;
            }
        }
        if (!is_array($decoded)) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid configuration payload']);
            exit;
        }

        $isTrApi = (function_exists('wls_resolve_lang') && wls_resolve_lang(true) === 'tr');
        $saved = WlsClientUiConfig::save($decoded);
        $warnings = [];
        $textContrast = WlsClientUiConfig::contrastRatio($saved['colors']['text'], $saved['colors']['surface']);
        if ($textContrast < 4.5) {
            $warnings[] = $isTrApi
                ? sprintf('Metin/Yüzey kontrastı %.1f:1 (önerilen >= 4.5:1)', $textContrast)
                : sprintf('Text/Surface contrast is %.1f:1 (recommended >= 4.5:1)', $textContrast);
        }

        echo json_encode([
            'status' => 'success',
            'message' => $isTrApi ? 'Müşteri arayüzü görünümü yayınlandı.' : 'Client UI appearance published.',
            'config' => $saved,
            'contrast_ratio' => $textContrast,
            'warnings' => $warnings,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'reset') {
        $isTrApi = (function_exists('wls_resolve_lang') && wls_resolve_lang(true) === 'tr');
        $def = WlsClientUiConfig::reset();
        echo json_encode([
            'status' => 'success',
            'message' => $isTrApi ? 'Müşteri arayüzü görünümü varsayılana sıfırlandı.' : 'Client UI appearance reset to defaults.',
            'config' => $def,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode(['status' => 'error', 'message' => 'Unknown action']);
} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
