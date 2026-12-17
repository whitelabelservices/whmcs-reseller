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

use WHMCS\Database\Capsule;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, private');

wls_require_admin(true);
wls_require_admin_csrf(true);

$modulePath = dirname(__DIR__, 2) . '/WhiteLabelServices.php';
if (is_file($modulePath) && !function_exists('WhiteLabelServices_MetaData')) {
    require_once $modulePath;
}
require_once dirname(__DIR__, 2) . '/lib/TokenManager.php';
require_once dirname(__DIR__, 2) . '/lib/WlsClusterConsole.php';

$checks = [];

// 1. WLS Portal API Auth & Latency
$t0 = microtime(true);
try {
    $server = Capsule::table('tblservers')
        ->where('type', 'WhiteLabelServices')
        ->where('disabled', 0)
        ->orderBy('active', 'desc')
        ->first();
    if (!$server) {
        $checks[] = [
            'id' => 'api',
            'label' => 'WLS Portal API',
            'status' => 'error',
            'detail' => 'No active WhiteLabelServices server found in WHMCS Setup -> Servers.',
        ];
    } else {
        $params = [
            'serverid' => (int) $server->id,
            'serverhostname' => (string) $server->hostname,
            'serverusername' => (string) $server->username,
            'serverpassword' => decrypt((string) $server->password),
        ];
        $tok = WLSTokenManager::getToken($params);
        $ms = (int) round((microtime(true) - $t0) * 1000);
        if ($tok) {
            $checks[] = [
                'id' => 'api',
                'label' => 'WLS Portal API',
                'status' => 'ok',
                'detail' => 'Authenticated (' . $ms . ' ms)',
            ];
        } else {
            $checks[] = [
                'id' => 'api',
                'label' => 'WLS Portal API',
                'status' => 'error',
                'detail' => 'Authentication token failed (' . $ms . ' ms). Check WHMCS Server credentials.',
            ];
        }
    }
} catch (Throwable $e) {
    $checks[] = ['id' => 'api', 'label' => 'WLS Portal API', 'status' => 'error', 'detail' => $e->getMessage()];
}

// 2. WHMCS Hook Loader
$hookFile = $whmcsRoot . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'hooks' . DIRECTORY_SEPARATOR . 'whitelabelservices_loader.php';
if (is_file($hookFile) && is_readable($hookFile)) {
    $checks[] = [
        'id' => 'hooks',
        'label' => 'WHMCS Hook Loader',
        'status' => 'ok',
        'detail' => 'includes/hooks/whitelabelservices_loader.php active',
    ];
} else {
    $checks[] = [
        'id' => 'hooks',
        'label' => 'WHMCS Hook Loader',
        'status' => 'error',
        'detail' => 'Missing or unreadable: includes/hooks/whitelabelservices_loader.php',
    ];
}

// 3. WHMCS Cron Heartbeat
try {
    $lastWlsCron = null;
    if (Capsule::schema()->hasTable('mod_wls_settings')) {
        $lastWlsCron = Capsule::table('mod_wls_settings')->where('setting_key', 'wls_last_cron_at')->value('setting_value');
    }
    $lastWhmcsCron = Capsule::table('tblconfiguration')->where('setting', 'lastcroninvocationtime')->value('value');
    $refTime = $lastWlsCron ?: $lastWhmcsCron;
    $ts = $refTime ? (is_numeric($refTime) ? (int) $refTime : strtotime((string) $refTime)) : 0;
    if ($ts > 0) {
        $ageMin = (int) floor((time() - $ts) / 60);
        if ($ageMin <= 20) {
            $checks[] = [
                'id' => 'cron',
                'label' => 'WHMCS Cron Heartbeat',
                'status' => 'ok',
                'detail' => 'Last run ' . $ageMin . ' min ago (' . date('Y-m-d H:i', $ts) . ')',
            ];
        } else {
            $checks[] = [
                'id' => 'cron',
                'label' => 'WHMCS Cron Heartbeat',
                'status' => 'warn',
                'detail' => 'Last run ' . $ageMin . ' min ago (' . date('Y-m-d H:i', $ts) . '). Recommended: every 5 min.',
            ];
        }
    } else {
        $checks[] = [
            'id' => 'cron',
            'label' => 'WHMCS Cron Heartbeat',
            'status' => 'warn',
            'detail' => 'No cron run recorded yet. Verify WHMCS cron job is scheduled.',
        ];
    }
} catch (Throwable $e) {
    $checks[] = ['id' => 'cron', 'label' => 'WHMCS Cron Heartbeat', 'status' => 'warn', 'detail' => $e->getMessage()];
}

// 4. Queues & Module Errors
try {
    $mqCount = Capsule::schema()->hasTable('tblmodulequeue')
        ? (int) Capsule::table('tblmodulequeue')->where('service_type', 'service')->where('completed', 0)->count()
        : 0;
    $failedCancel = Capsule::schema()->hasTable('mod_wls_cancel_tasks')
        ? (int) Capsule::table('mod_wls_cancel_tasks')->where('status', 'Failed')->count()
        : 0;
    $failedUpgrade = Capsule::schema()->hasTable('mod_wls_upgrade_tasks')
        ? (int) Capsule::table('mod_wls_upgrade_tasks')->where('status', 'Failed')->count()
        : 0;
    $failedTicket = Capsule::schema()->hasTable('mod_wls_ticket_tasks')
        ? (int) Capsule::table('mod_wls_ticket_tasks')->where('status', 'Failed')->count()
        : 0;
    $totalIssues = $mqCount + $failedCancel + $failedUpgrade + $failedTicket;
    $checks[] = [
        'id' => 'queues',
        'label' => 'Automation Queues',
        'status' => $totalIssues === 0 ? 'ok' : 'warn',
        'detail' => $totalIssues === 0
            ? 'Zero unresolved module queue or task failures'
            : ('ModuleQueue: ' . $mqCount . ' | Failed Tasks — Cancel: ' . $failedCancel . ', Upgrade: ' . $failedUpgrade . ', Ticket: ' . $failedTicket),
    ];
} catch (Throwable $e) {
    $checks[] = ['id' => 'queues', 'label' => 'Automation Queues', 'status' => 'warn', 'detail' => $e->getMessage()];
}

// 5. Central Console WebSocket Tunnel Health
$t1 = microtime(true);
$tunnelEndpoint = WlsClusterConsole::getConfigEndpoint() . '/health';
$ch = curl_init($tunnelEndpoint);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
curl_setopt($ch, CURLOPT_TIMEOUT, 6);
$rawH = curl_exec($ch);
$httpH = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
$errH = curl_error($ch);
curl_close($ch);
$msH = (int) round((microtime(true) - $t1) * 1000);
$decH = is_string($rawH) ? json_decode($rawH, true) : null;
if ($httpH === 200 && is_array($decH) && !empty($decH['ok'])) {
    $checks[] = [
        'id' => 'console_tunnel',
        'label' => 'Console WebSocket Tunnel',
        'status' => 'ok',
        'detail' => 'Online (' . $msH . ' ms, WebSocket ' . (!empty($decH['ws_tunnel']) ? 'Ready' : 'Offline') . ')',
    ];
} else {
    $checks[] = [
        'id' => 'console_tunnel',
        'label' => 'Console WebSocket Tunnel',
        'status' => 'warn',
        'detail' => 'Unreachable (HTTP ' . $httpH . ($errH ? ' ' . $errH : '') . ')',
    ];
}

// 6. Optional Custom Console CNAME Check
$customDomain = WlsClusterConsole::getConsoleCustomDomain();
if ($customDomain === '') {
    $checks[] = [
        'id' => 'cname',
        'label' => 'Custom Console CNAME',
        'status' => 'ok',
        'detail' => 'Using built-in default tunnel (custom CNAME not configured)',
    ];
} else {
    $ips = @gethostbynamel($customDomain);
    if (empty($ips)) {
        $checks[] = [
            'id' => 'cname',
            'label' => 'Custom Console CNAME (' . $customDomain . ')',
            'status' => 'error',
            'detail' => 'DNS does not resolve yet. Point CNAME ' . $customDomain . ' -> whmcs.whitelabelservices.us',
        ];
    } else {
        $chC = curl_init('https://' . $customDomain . '/health');
        curl_setopt($chC, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($chC, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($chC, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($chC, CURLOPT_TIMEOUT, 6);
        $rawC = curl_exec($chC);
        $httpC = (int) curl_getinfo($chC, CURLINFO_HTTP_CODE);
        $errC = curl_error($chC);
        curl_close($chC);
        $decC = is_string($rawC) ? json_decode($rawC, true) : null;
        if ($httpC === 200 && is_array($decC) && !empty($decC['ok'])) {
            $checks[] = [
                'id' => 'cname',
                'label' => 'Custom Console CNAME (' . $customDomain . ')',
                'status' => 'ok',
                'detail' => 'DNS + TLS + WebSocket tunnel verified active',
            ];
        } else {
            $checks[] = [
                'id' => 'cname',
                'label' => 'Custom Console CNAME (' . $customDomain . ')',
                'status' => 'error',
                'detail' => 'DNS resolved, but HTTPS/TLS check failed (HTTP ' . $httpC . ($errC ? ': ' . $errC : '') . '). Verify Custom Hostname SSL.',
            ];
        }
    }
}

$overall = 'ok';
foreach ($checks as $c) {
    if ($c['status'] === 'error') {
        $overall = 'error';
        break;
    }
    if ($c['status'] === 'warn' && $overall === 'ok') {
        $overall = 'warn';
    }
}

echo json_encode([
    'status' => 'success',
    'overall' => $overall,
    'checked_at' => date('Y-m-d H:i:s'),
    'checks' => $checks,
], JSON_UNESCAPED_UNICODE);
