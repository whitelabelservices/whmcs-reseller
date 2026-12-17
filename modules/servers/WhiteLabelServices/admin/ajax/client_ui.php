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
        $raw = $_POST['config'] ?? null;
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
        } elseif (is_array($raw)) {
            $decoded = $raw;
        } else {
            $decoded = null;
        }
        if (!is_array($decoded)) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid configuration payload']);
            exit;
        }

        $saved = WlsClientUiConfig::save($decoded);
        $warnings = [];
        $textContrast = WlsClientUiConfig::contrastRatio($saved['colors']['text'], $saved['colors']['surface']);
        if ($textContrast < 4.5) {
            $warnings[] = sprintf('Text/Surface contrast is %.1f:1 (recommended >= 4.5:1)', $textContrast);
        }

        echo json_encode([
            'status' => 'success',
            'message' => 'Client UI appearance published.',
            'config' => $saved,
            'contrast_ratio' => $textContrast,
            'warnings' => $warnings,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'reset') {
        $def = WlsClientUiConfig::reset();
        echo json_encode([
            'status' => 'success',
            'message' => 'Client UI appearance reset to defaults.',
            'config' => $def,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode(['status' => 'error', 'message' => 'Unknown action']);
} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
