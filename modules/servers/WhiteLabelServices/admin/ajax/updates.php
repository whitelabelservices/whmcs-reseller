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
header('X-Content-Type-Options: nosniff');

wls_require_admin(true);
wls_require_admin_csrf(true);
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

require_once dirname(__DIR__, 2) . '/WhiteLabelServices.php';

$action = isset($_POST['action']) && is_string($_POST['action']) ? trim($_POST['action']) : '';

try {
    switch ($action) {
        case 'status':
            $st = WlsUpdater::getCachedStatus();
            $preflight = WlsUpdater::runPreflight($st['manifest'] ?? null);
            $backups = WlsUpdater::listBackups();
            echo json_encode([
                'status' => 'success',
                'updater' => $st,
                'preflight' => $preflight,
                'backups' => $backups,
            ]);
            exit;

        case 'check':
            $res = WlsUpdater::checkForUpdate(true);
            $preflight = WlsUpdater::runPreflight($res['manifest'] ?? null);
            $backups = WlsUpdater::listBackups();
            if (empty($res['ok'])) {
                echo json_encode([
                    'status' => 'error',
                    'message' => (string) ($res['error'] ?? 'GitHub check failed'),
                    'updater' => WlsUpdater::getCachedStatus(),
                    'preflight' => $preflight,
                    'backups' => $backups,
                ]);
                exit;
            }
            echo json_encode([
                'status' => 'success',
                'updater' => $res,
                'preflight' => $preflight,
                'backups' => $backups,
            ]);
            exit;

        case 'save_policy':
            $mode = isset($_POST['auto_mode']) && is_string($_POST['auto_mode']) ? trim($_POST['auto_mode']) : 'notify_only';
            if (!in_array($mode, WlsUpdater::ALLOWED_AUTO_MODES, true)) {
                http_response_code(422);
                echo json_encode(['status' => 'error', 'message' => 'Invalid auto-update policy mode']);
                exit;
            }
            WlsUpdater::setAutoMode($mode);
            if (class_exists('WlsAuditLog')) {
                WlsAuditLog::record(0, 'module_update_policy', 'ok', 'Auto-update mode set to: ' . $mode);
            }
            echo json_encode([
                'status' => 'success',
                'auto_mode' => WlsUpdater::getAutoMode(),
                'message' => 'Auto-update policy saved.',
            ]);
            exit;

        case 'create_backup':
            $res = WlsUpdater::createVerifiedBackup();
            if (empty($res['ok'])) {
                echo json_encode([
                    'status' => 'error',
                    'message' => (string) ($res['error'] ?? 'Backup creation failed'),
                ]);
                exit;
            }
            if (class_exists('WlsAuditLog')) {
                WlsAuditLog::record(0, 'module_backup', 'ok', 'Manual verified backup created: ' . ($res['backup']['backup_id'] ?? ''));
            }
            echo json_encode([
                'status' => 'success',
                'backup' => $res['backup'],
                'backups' => WlsUpdater::listBackups(),
                'message' => 'Verified backup created cleanly.',
            ]);
            exit;

        case 'apply_update':
            $confirmed = (string) ($_POST['confirmed'] ?? '');
            $expectedVer = trim((string) ($_POST['expected_version'] ?? ''));
            if ($confirmed !== '1' || $expectedVer === '') {
                http_response_code(422);
                echo json_encode(['status' => 'error', 'message' => 'Explicit confirmation and target version are required.']);
                exit;
            }
            @ignore_user_abort(true);
            @set_time_limit(180);
            $res = WlsUpdater::installLatestUpdate($expectedVer, 'admin');
            echo json_encode([
                'status' => !empty($res['ok']) ? 'success' : 'error',
                'message' => (string) ($res['message'] ?? $res['error'] ?? 'Update finished'),
                'result' => $res,
                'backups' => WlsUpdater::listBackups(),
            ]);
            exit;

        case 'rollback':
            $confirmed = (string) ($_POST['confirmed'] ?? '');
            $backupId = trim((string) ($_POST['backup_id'] ?? ''));
            if ($confirmed !== '1' || $backupId === '') {
                http_response_code(422);
                echo json_encode(['status' => 'error', 'message' => 'Explicit confirmation and backup ID are required.']);
                exit;
            }
            @ignore_user_abort(true);
            @set_time_limit(180);
            $res = WlsUpdater::rollbackToBackup($backupId, 'admin');
            echo json_encode([
                'status' => !empty($res['ok']) ? 'success' : 'error',
                'message' => (string) ($res['message'] ?? $res['error'] ?? 'Rollback finished'),
                'result' => $res,
                'backups' => WlsUpdater::listBackups(),
            ]);
            exit;

        case 'delete_backup':
            $backupId = trim((string) ($_POST['backup_id'] ?? ''));
            $res = WlsUpdater::deleteBackup($backupId);
            echo json_encode([
                'status' => !empty($res['ok']) ? 'success' : 'error',
                'message' => !empty($res['ok']) ? 'Backup deleted.' : (string) ($res['error'] ?? 'Delete failed'),
                'backups' => WlsUpdater::listBackups(),
            ]);
            exit;

        default:
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Unknown action']);
            exit;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Updater request failed: ' . $e->getMessage()]);
    exit;
}
