<?php

header('Content-Type: application/json; charset=utf-8');

if (empty($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest') {
    http_response_code(403);
    die(json_encode(['status' => 'error', 'message' => 'Direct access not allowed']));
}

require_once dirname(__DIR__) . '/includes/wls_bootstrap.php';

$whmcsRoot = wls_find_whmcs_root_dir(__DIR__);
$initPath = $whmcsRoot ? ($whmcsRoot . DIRECTORY_SEPARATOR . 'init.php') : '';

if ($whmcsRoot === null || !is_file($initPath)) {
    http_response_code(500);
    die(json_encode(['status' => 'error', 'message' => 'WHMCS not found']));
}

require $initPath;

use WHMCS\Database\Capsule;

wls_require_admin(true);
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

try {
    $logs = Capsule::table('tblactivitylog')
        ->where(function ($query) {
            $query->where('description', 'like', '%WLS%')
                  ->orWhere('description', 'like', '%WhiteLabelServices%');
        })
        ->orderBy('date', 'desc')
        ->limit(15)
        ->get();

    $result = [];
    foreach ($logs as $log) {
        $result[] = [
            'date' => $log->date,
            'description' => $log->description
        ];
    }

    echo json_encode(['status' => 'success', 'logs' => $result]);

} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
