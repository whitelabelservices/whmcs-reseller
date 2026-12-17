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

require_once dirname(__DIR__, 2) . '/lib/TokenManager.php';
require_once dirname(__DIR__, 2) . '/lib/WlsClientBanners.php';
require_once dirname(__DIR__, 2) . '/lib/WlsFeaturePolicy.php';
require_once dirname(__DIR__, 2) . '/lib/WlsNotifier.php';

$action = trim((string) ($_POST['action'] ?? 'list'));

try {
    if ($action === 'list') {
        echo json_encode(['status' => 'success', 'banners' => WlsClientBanners::listAll()], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'create') {
        $id = WlsClientBanners::create([
            'title' => $_POST['title'] ?? '',
            'message' => $_POST['message'] ?? '',
            'severity' => $_POST['severity'] ?? 'info',
            'target_locations' => $_POST['target_locations'] ?? 'all',
            'starts_at' => $_POST['starts_at'] ?? '',
            'ends_at' => $_POST['ends_at'] ?? '',
        ]);
        echo json_encode(['status' => 'success', 'id' => $id, 'banners' => WlsClientBanners::listAll()], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'toggle') {
        $id = (int) ($_POST['id'] ?? 0);
        $active = !empty($_POST['active']);
        if ($id <= 0) throw new Exception('Invalid banner ID');
        WlsClientBanners::toggle($id, $active);
        echo json_encode(['status' => 'success', 'banners' => WlsClientBanners::listAll()], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) throw new Exception('Invalid banner ID');
        WlsClientBanners::delete($id);
        echo json_encode(['status' => 'success', 'banners' => WlsClientBanners::listAll()], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'get_product_policy') {
        $pid = (int) ($_POST['product_id'] ?? 0);
        echo json_encode([
            'status' => 'success',
            'global' => WlsFeaturePolicy::getGlobalPolicy(),
            'override' => WlsFeaturePolicy::getProductOverride($pid),
            'effective' => WlsFeaturePolicy::getEffectivePolicy($pid),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'save_product_policy') {
        $pid = (int) ($_POST['product_id'] ?? 0);
        if ($pid <= 0) throw new Exception('Invalid product ID');
        $useCustom = !empty($_POST['use_custom']);
        if (!$useCustom) {
            WlsFeaturePolicy::saveProductOverride($pid, null);
        } else {
            $flags = isset($_POST['flags']) && is_array($_POST['flags']) ? $_POST['flags'] : [];
            WlsFeaturePolicy::saveProductOverride($pid, $flags);
        }
        echo json_encode([
            'status' => 'success',
            'effective' => WlsFeaturePolicy::getEffectivePolicy($pid),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'test_notifier') {
        $res = WlsNotifier::notify(
            'test',
            'WLS Reseller Alert Test',
            'Multi-channel alerting from your WHMCS WLS Panel is configured and working properly. (' . date('Y-m-d H:i:s') . ')',
            'success',
            ['source' => 'admin_settings_test'],
            0
        );
        $sent = (int) ($res['sent'] ?? 0);
        if ($sent > 0) {
            echo json_encode([
                'status' => 'success',
                'sent' => $sent,
                'channels' => $res['channels'] ?? [],
                'message' => 'Test alert delivered to ' . $sent . ' channel(s).',
            ], JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode([
                'status' => 'error',
                'sent' => 0,
                'channels' => $res['channels'] ?? [],
                'message' => 'No active channels delivered the test alert. Save valid HTTPS webhook URLs or Telegram bot credentials first.',
            ], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    echo json_encode(['status' => 'error', 'message' => 'Unknown action']);
} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
