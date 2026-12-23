<?php

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, private');

if (empty($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower((string) $_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest') {
    http_response_code(403);
    die(json_encode(['status' => 'error', 'message' => 'Direct access not allowed']));
}

require_once __DIR__ . '/../includes/wls_bootstrap.php';

$whmcsRoot = wls_find_whmcs_root_dir(__DIR__);
if ($whmcsRoot === null || !is_file($whmcsRoot . DIRECTORY_SEPARATOR . 'init.php')) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'WHMCS init.php not found']);
    exit;
}
require $whmcsRoot . DIRECTORY_SEPARATOR . 'init.php';

wls_require_admin(true);
$action = trim((string) ($_POST['action'] ?? $_GET['action'] ?? 'overview'));
$forceRequested = !empty($_POST['force']) || !empty($_GET['force']);
if (in_array($action, ['apply', 'refresh'], true) || $forceRequested) {
    wls_require_admin_csrf(true);
}
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

use WHMCS\Database\Capsule;

require_once dirname(__DIR__, 2) . '/WhiteLabelServices.php';
require_once dirname(__DIR__, 2) . '/lib/TokenManager.php';
require_once dirname(__DIR__, 2) . '/lib/WlsResellerProgram.php';

$lang = (($_POST['lang'] ?? $_GET['lang'] ?? 'en') === 'tr') ? 'tr' : 'en';

function wls_rs_json_exit(array $payload) {
    $encoded = json_encode($payload, JSON_UNESCAPED_UNICODE);
    if ($encoded === false) {
        $encoded = json_encode(['status' => 'error', 'message' => 'Response encoding error']);
    }
    echo $encoded;
    exit;
}

try {
    $sp = WlsResellerProgram::resolveServerParams([]);

    if ($action === 'refresh') {
        if (!empty($sp['serverid'])) {
            WlsResellerProgram::clearCache((int) $sp['serverid']);
        }
        $action = 'overview';
        $_POST['force'] = '1';
    }

    if ($action === 'overview') {
        $force = !empty($_POST['force']);
        $statusRes = WlsResellerProgram::getStatus($force, $sp);

        if (empty($statusRes['ok'])) {
            $codes = $statusRes['error_codes'] ?? [];
            $codeLower = array_map('strtolower', $codes);
            if (in_array('program_not_available', $codeLower, true)) {
                wls_rs_json_exit([
                    'status' => 'success',
                    'unavailable' => true,
                    'reseller' => ['status' => 'unavailable', 'is_reseller' => false, 'registered' => false],
                ]);
            }
            wls_rs_json_exit([
                'status' => 'error',
                'error_codes' => $codes,
                'message' => WlsResellerProgram::humanizeError($codes, $lang, (string) ($statusRes['error'] ?? '')),
            ]);
        }

        $reseller = $statusRes['data'] ?? [];
        $rStatus = strtolower((string) ($reseller['status'] ?? 'none'));
        $plansRes = ($rStatus !== 'unavailable') ? WlsResellerProgram::getPlans($force, $sp) : ['ok' => false, 'skipped' => true];
        $servicesRes = ($rStatus === 'active') ? WlsResellerProgram::getServices($force, $sp) : ['ok' => false, 'skipped' => true];
        $historyRes = ($rStatus === 'active' || !empty($reseller['registered'])) ? WlsResellerProgram::getHistory($force, $sp) : ['ok' => false, 'skipped' => true];
        $packagesRes = ($rStatus !== 'unavailable') ? WlsResellerProgram::getPackages($force, $sp) : ['ok' => false, 'skipped' => true];

        $sectionErrors = [];
        foreach (['plans' => $plansRes, 'services' => $servicesRes, 'history' => $historyRes, 'packages' => $packagesRes] as $sec => $sr) {
            if (empty($sr['ok']) && empty($sr['skipped'])) {
                $scCodes = $sr['error_codes'] ?? [];
                $sectionErrors[$sec] = WlsResellerProgram::humanizeError($scCodes, $lang, (string) ($sr['error'] ?? ''));
            }
        }

        // Map already-imported WHMCS product IDs so reseller-exclusive VPS packages show "Imported"
        $installedWlsMap = [];
        try {
            $wlsApiIdx = WhiteLabelServices_SemanticKeyToConfigOptionIndex('wls_api_product');
            $wlsApiCol = $wlsApiIdx ? WhiteLabelServices_ConfigOptionFieldName($wlsApiIdx) : 'configoption1';
            $rows = Capsule::table('tblproducts')
                ->select('id', 'name', Capsule::raw('`' . $wlsApiCol . '` as wls_id'))
                ->where('servertype', 'WhiteLabelServices')
                ->get();
            foreach ($rows as $row) {
                $eid = (string) WhiteLabelServices_ExtractProductId((string) ($row->wls_id ?? ''));
                if ($eid !== '') {
                    $installedWlsMap[$eid] = ['whmcs_id' => (int) $row->id, 'whmcs_name' => (string) $row->name];
                }
            }
        } catch (Throwable $e) {
        }

        // Surface active WHMCS promo_code so UI warns if a coupon would override a higher reseller tier discount
        $promoCode = '';
        $defaultMargin = 20.0;
        try {
            if (Capsule::schema()->hasTable('mod_wls_settings')) {
                $sRows = Capsule::table('mod_wls_settings')
                    ->whereIn('setting_key', ['promo_code', 'default_margin'])
                    ->pluck('setting_value', 'setting_key');
                $sArr = is_array($sRows) ? $sRows : (is_object($sRows) && method_exists($sRows, 'all') ? $sRows->all() : []);
                $promoCode = trim((string) ($sArr['promo_code'] ?? ''));
                if (isset($sArr['default_margin']) && is_numeric($sArr['default_margin'])) {
                    $defaultMargin = max(0.0, (float) $sArr['default_margin']);
                }
            }
        } catch (Throwable $e) {
        }

        $packagesData = !empty($packagesRes['ok']) ? ($packagesRes['data'] ?? []) : null;
        if (is_array($packagesData) && !empty($packagesData['packages']) && is_array($packagesData['packages'])) {
            foreach ($packagesData['packages'] as &$pkg) {
                $pidStr = (string) ($pkg['product_id'] ?? '');
                $pkg['installed'] = $installedWlsMap[$pidStr] ?? null;
            }
            unset($pkg);
        }

        wls_rs_json_exit([
            'status' => 'success',
            'cached' => !empty($statusRes['cached']),
            'reseller' => $reseller,
            'plans' => !empty($plansRes['ok']) ? ($plansRes['data'] ?? null) : null,
            'services' => !empty($servicesRes['ok']) ? ($servicesRes['data'] ?? null) : null,
            'history' => !empty($historyRes['ok']) ? ($historyRes['data'] ?? null) : null,
            'packages' => $packagesData,
            'section_errors' => $sectionErrors,
            'promo_code' => $promoCode,
            'default_margin' => $defaultMargin,
        ]);
    }

    if ($action === 'apply') {
        $applyRes = WlsResellerProgram::apply([
            'about' => $_POST['about'] ?? '',
            'panel' => $_POST['panel'] ?? 'whmcs',
            'site' => $_POST['site'] ?? '',
        ], $sp);

        if (empty($applyRes['ok'])) {
            $codes = $applyRes['error_codes'] ?? [];
            wls_rs_json_exit([
                'status' => 'error',
                'error_codes' => $codes,
                'message' => WlsResellerProgram::humanizeError($codes, $lang, (string) ($applyRes['error'] ?? '')),
            ]);
        }

        if (class_exists('WlsAuditLog')) {
            $panelLog = is_scalar($_POST['panel'] ?? null) ? trim((string) $_POST['panel']) : 'whmcs';
            WlsAuditLog::record(0, 'reseller_apply', 'ok', 'Submitted reseller program application (panel: ' . $panelLog . ')');
        }

        wls_rs_json_exit([
            'status' => 'success',
            'reseller' => $applyRes['data'] ?? [],
            'message' => $lang === 'tr'
                ? 'Bayilik başvurunuz gönderildi! Başvuru durumunuz inceleniyor.'
                : 'Your reseller application has been submitted and is pending review.',
        ]);
    }

    wls_rs_json_exit(['status' => 'error', 'message' => $lang === 'tr' ? 'Geçersiz işlem.' : 'Invalid action.']);
} catch (Throwable $e) {
    if (function_exists('WLS_debugLog')) {
        WLS_debugLog('admin/ajax/reseller.php error: ' . $e->getMessage());
    }
    wls_rs_json_exit([
        'status' => 'error',
        'message' => $lang === 'tr' ? 'Beklenmeyen bir sunucu hatası oluştu.' : 'An unexpected server error occurred.',
    ]);
}
