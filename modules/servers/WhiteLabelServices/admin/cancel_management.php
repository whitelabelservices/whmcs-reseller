<?php

require_once __DIR__ . '/includes/wls_bootstrap.php';

$whmcsRoot = wls_find_whmcs_root_dir(__DIR__);
if ($whmcsRoot === null || !is_file($whmcsRoot . DIRECTORY_SEPARATOR . 'init.php')) {
    die('WHMCS init.php not found');
}
require $whmcsRoot . DIRECTORY_SEPARATOR . 'init.php';

use WHMCS\Database\Capsule;

wls_redirect_if_not_admin_session('client_home');

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__) . '/WhiteLabelServices.php';
require_once dirname(__DIR__) . '/lib/TokenManager.php';
require_once dirname(__DIR__) . '/lib/WlsAuditLog.php';

$lang = wls_resolve_lang(true);
$actionMsg = '';
$actionType = 'success';
if (!empty($_SESSION['wls_cancel_flash']) && is_array($_SESSION['wls_cancel_flash'])) {
    $actionMsg = (string) ($_SESSION['wls_cancel_flash']['msg'] ?? '');
    $actionType = (string) ($_SESSION['wls_cancel_flash']['type'] ?? 'success');
    unset($_SESSION['wls_cancel_flash']);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action'])) {
    wls_require_admin_csrf(false);
    $act = (string) $_POST['action'];
    WLSTokenManager::ensureTablesExist();

    if ($act === 'set_cancel_mode') {
        $mode = strtolower(trim((string) ($_POST['cancel_forward_mode'] ?? 'manual')));
        if (!in_array($mode, ['manual', 'auto', 'disabled'], true)) {
            $mode = 'manual';
        }
        Capsule::table('mod_wls_settings')->updateOrInsert(
            ['setting_key' => 'cancel_forward_mode'],
            ['setting_value' => $mode, 'updated_at' => date('Y-m-d H:i:s')]
        );
        $_SESSION['wls_cancel_flash'] = [
            'msg' => $lang === 'tr' ? 'İptal iletim modu güncellendi.' : 'Cancellation forwarding mode updated.',
            'type' => 'success',
        ];
    } elseif ($act === 'approve_send') {
        $taskId = (int) ($_POST['task_id'] ?? 0);
        if ($taskId > 0) {
            $res = WhiteLabelServices_ExecuteCancelTaskById($taskId);
            $_SESSION['wls_cancel_flash'] = [
                'msg' => (string) ($res['message'] ?? 'Done'),
                'type' => !empty($res['ok']) ? 'success' : 'error',
            ];
        }
    } elseif ($act === 'dismiss_task') {
        $taskId = (int) ($_POST['task_id'] ?? 0);
        if ($taskId > 0) {
            $updated = Capsule::table('mod_wls_cancel_tasks')
                ->where('id', $taskId)
                ->whereIn('status', ['Pending', 'Failed'])
                ->update([
                    'status' => 'Dismissed',
                    'processed_at' => date('Y-m-d H:i:s'),
                ]);
            $_SESSION['wls_cancel_flash'] = [
                'msg' => $updated > 0
                    ? ($lang === 'tr' ? 'İptal görevi yoksayıldı (WLS\'e gönderilmedi).' : 'Cancellation task dismissed (not sent to WLS).')
                    : ($lang === 'tr' ? 'Görev zaten işlenmiş veya bulunamadı.' : 'Task was already processed or not found.'),
                'type' => $updated > 0 ? 'success' : 'error',
            ];
        }
    }
    header('Location: cancel_management.php?lang=' . rawurlencode($lang), true, 303);
    exit;
}

$cancelMode = WhiteLabelServices_GetCancelForwardMode();
$cancelStats = ['Pending' => 0, 'Completed' => 0, 'Failed' => 0, 'rows' => []];
$adminBase = wls_get_admin_base_url();
try {
    WLSTokenManager::ensureTablesExist();
    if (Capsule::schema()->hasTable('mod_wls_cancel_tasks')) {
        $cancelStats['Pending'] = (int) Capsule::table('mod_wls_cancel_tasks')->where('status', 'Pending')->count();
        $cancelStats['Completed'] = (int) Capsule::table('mod_wls_cancel_tasks')->where('status', 'Completed')->count();
        $cancelStats['Failed'] = (int) Capsule::table('mod_wls_cancel_tasks')->where('status', 'Failed')->count();
        $rawCancelRows = Capsule::table('mod_wls_cancel_tasks')
            ->leftJoin('tblhosting', 'tblhosting.id', '=', 'mod_wls_cancel_tasks.service_id')
            ->select('mod_wls_cancel_tasks.*', 'tblhosting.userid')
            ->orderBy('mod_wls_cancel_tasks.id', 'desc')
            ->limit(50)
            ->get();
        $cancelStats['rows'] = is_array($rawCancelRows) ? $rawCancelRows : (is_object($rawCancelRows) && method_exists($rawCancelRows, 'all') ? $rawCancelRows->all() : []);
    }
} catch (Throwable $e) {}

$t = [
    'kicker' => $lang === 'tr' ? 'Operasyon Kuyruğu' : 'Operations Queue',
    'cancel_management' => $lang === 'tr' ? 'İptal Yönetimi' : 'Cancellation Management',
    'cancel_tasks' => $lang === 'tr' ? 'İptal Talepleri' : 'Cancellation Requests',
    'pending' => $lang === 'tr' ? 'Bekleyen' : 'Pending',
    'completed' => $lang === 'tr' ? 'Tamamlanan' : 'Completed',
    'failed' => $lang === 'tr' ? 'Başarısız' : 'Failed',
    'id' => 'ID',
    'service_id' => $lang === 'tr' ? 'Hizmet ID' : 'Service ID',
    'wls_service_id' => $lang === 'tr' ? 'WLS Servis ID' : 'WLS Service ID',
    'cancel_type' => $lang === 'tr' ? 'İptal Tipi' : 'Cancel Type',
    'immediate' => $lang === 'tr' ? 'Hemen' : 'Immediate',
    'end_of_period' => $lang === 'tr' ? 'Dönem Sonu' : 'End of Period',
    'reason' => $lang === 'tr' ? 'Sebep' : 'Reason',
    'status' => $lang === 'tr' ? 'Durum' : 'Status',
    'created_at' => $lang === 'tr' ? 'Oluşturulma' : 'Created',
    'actions' => $lang === 'tr' ? 'İşlemler' : 'Actions',
    'no_tasks' => $lang === 'tr' ? 'İptal kuyruğunda kayıt bulunmuyor.' : 'No cancellation records.',
    'mode_manual' => $lang === 'tr' ? 'Manuel Onay (Güvenli)' : 'Manual Approval (Safe)',
    'mode_auto' => $lang === 'tr' ? 'Otomatik İlet (Cron)' : 'Auto-Forward (Cron)',
    'mode_disabled' => $lang === 'tr' ? 'Kapalı (Sadece WHMCS)' : 'Disabled (WHMCS Only)',
    'btn_send_wls' => $lang === 'tr' ? 'WLS\'e Gönder' : 'Send to WLS',
    'btn_dismiss' => $lang === 'tr' ? 'Yoksay' : 'Dismiss',
    'confirm_send' => $lang === 'tr' ? 'Bu iptal talebi canlı WLS Portal API\'sine gönderilsin mi?' : 'Submit this cancellation request to the live WLS Portal API now?',
];
?>
<!DOCTYPE html>
<html lang="<?= wls_e($lang) ?>">
<head>
    <?php wls_render_head('WLS ' . $t['cancel_management']); ?>
</head>
<body>
    <?php wls_render_sidebar('cancel_management', $lang); ?>
    <main class="wls-main">
        <div class="wls-page-header">
            <div>
                <div class="wls-page-kicker"><?= wls_e($t['kicker']) ?></div>
                <h1><i class="fas fa-ban"></i> <?= wls_e($t['cancel_management']) ?></h1>
            </div>
            <div class="wls-page-actions">
                <form method="POST" style="display:flex;align-items:center;gap:8px;margin:0;">
                    <input type="hidden" name="token" value="<?= wls_e(wls_admin_csrf_token()) ?>">
                    <input type="hidden" name="action" value="set_cancel_mode">
                    <select name="cancel_forward_mode" class="wls-input" style="width:auto;" onchange="this.form.submit()">
                        <option value="manual" <?= $cancelMode === 'manual' ? 'selected' : '' ?>><?= wls_e($t['mode_manual']) ?></option>
                        <option value="auto" <?= $cancelMode === 'auto' ? 'selected' : '' ?>><?= wls_e($t['mode_auto']) ?></option>
                        <option value="disabled" <?= $cancelMode === 'disabled' ? 'selected' : '' ?>><?= wls_e($t['mode_disabled']) ?></option>
                    </select>
                </form>
            </div>
        </div>

        <?php if ($actionMsg !== ''): ?>
        <div class="wls-alert wls-alert-<?= wls_e($actionType) ?>">
            <i class="fas fa-<?= $actionType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
            <span><?= wls_e($actionMsg) ?></span>
        </div>
        <?php endif; ?>

        <div class="wls-grid-3" style="margin-bottom: 22px;">
            <div class="wls-stat-card">
                <div class="wls-stat-top"><span class="wls-stat-label"><?= wls_e($t['pending']) ?></span><span class="wls-badge wls-badge-warning">Queue</span></div>
                <div class="wls-stat-value" style="color:var(--wls-amber);"><?= (int) $cancelStats['Pending'] ?></div>
            </div>
            <div class="wls-stat-card">
                <div class="wls-stat-top"><span class="wls-stat-label"><?= wls_e($t['completed']) ?></span><span class="wls-badge wls-badge-success">OK</span></div>
                <div class="wls-stat-value" style="color:var(--wls-emerald);"><?= (int) $cancelStats['Completed'] ?></div>
            </div>
            <div class="wls-stat-card">
                <div class="wls-stat-top"><span class="wls-stat-label"><?= wls_e($t['failed']) ?></span><span class="wls-badge wls-badge-danger">Error</span></div>
                <div class="wls-stat-value" style="color:var(--wls-rose);"><?= (int) $cancelStats['Failed'] ?></div>
            </div>
        </div>

        <?php wls_render_page_guide('cancel_management', $lang); ?>

        <div class="wls-card">
            <div class="wls-card-header">
                <div class="wls-card-header-left">
                    <i class="fas fa-times-circle"></i>
                    <h2><?= wls_e($t['cancel_tasks']) ?></h2>
                </div>
            </div>
            <div class="table-responsive">
                <table class="wls-table">
                    <thead>
                        <tr>
                            <th><?= wls_e($t['id']) ?></th>
                            <th><?= wls_e($t['service_id']) ?></th>
                            <th><?= wls_e($t['wls_service_id']) ?></th>
                            <th><?= wls_e($t['cancel_type']) ?></th>
                            <th><?= wls_e($t['reason']) ?></th>
                            <th><?= wls_e($t['status']) ?></th>
                            <th><?= wls_e($t['created_at']) ?></th>
                            <th style="text-align:right;"><?= wls_e($t['actions']) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($cancelStats['rows'])): ?>
                        <tr>
                            <td colspan="8" style="text-align:center;padding:44px 16px;color:var(--wls-text-muted);">
                                <i class="fas fa-inbox" style="font-size:2rem;opacity:0.5;margin-bottom:10px;display:block;"></i>
                                <?= wls_e($t['no_tasks']) ?>
                            </td>
                        </tr>
                        <?php else: foreach ($cancelStats['rows'] as $r):
                            $st = (string) ($r->status ?? '');
                            $bc = $st === 'Completed' ? 'wls-badge-success' : ($st === 'Failed' ? 'wls-badge-danger' : ($st === 'Dismissed' ? 'wls-badge-terminated' : 'wls-badge-warning'));
                            $sid = (int) ($r->service_id ?? 0);
                            $uid = (int) ($r->userid ?? 0);
                            $serviceLink = $uid ? ($adminBase . '/clientsservices.php?userid=' . $uid . '&id=' . $sid) : '';
                            $reason = (string) ($r->reason ?? '');
                            $canAct = in_array($st, ['Pending', 'Failed'], true);
                        ?>
                        <tr>
                            <td class="wls-tabular">#<?= (int) ($r->id ?? 0) ?></td>
                            <td class="wls-tabular"><?php if ($sid): ?><?php if ($serviceLink): ?><a href="<?= wls_e($serviceLink) ?>" target="_blank" rel="noopener noreferrer" style="font-weight:600;">#<?= $sid ?></a><?php else: ?>#<?= $sid ?><?php endif; ?><?php else: ?>—<?php endif; ?></td>
                            <td class="wls-tabular"><code>#<?= (int) ($r->wls_service_id ?? 0) ?></code></td>
                            <td><span class="wls-badge <?= !empty($r->immediate) ? 'wls-badge-danger' : 'wls-badge-neutral' ?>"><?= !empty($r->immediate) ? wls_e($t['immediate']) : wls_e($t['end_of_period']) ?></span></td>
                            <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= wls_e($reason) ?>"><?= wls_e($reason ?: '—') ?></td>
                            <td>
                                <span class="wls-badge <?= $bc ?>"><?= wls_e($st) ?></span>
                                <?php if ($st === 'Failed' && !empty($r->error_message)): ?>
                                    <div style="font-size:0.72rem;color:var(--wls-rose);margin-top:3px;max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= wls_e((string) $r->error_message) ?>"><?= wls_e((string) $r->error_message) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="wls-tabular" style="color:var(--wls-text-secondary);"><?= wls_e((string) ($r->created_at ?? '')) ?></td>
                            <td style="text-align:right;">
                                <?php if ($canAct): ?>
                                <div style="display:inline-flex;gap:6px;flex-wrap:wrap;justify-content:flex-end;">
                                    <form method="POST" style="margin:0;" data-confirm="<?= wls_e($t['confirm_send']) ?>" onsubmit="return confirm(this.dataset.confirm);">
                                        <input type="hidden" name="token" value="<?= wls_e(wls_admin_csrf_token()) ?>">
                                        <input type="hidden" name="action" value="approve_send">
                                        <input type="hidden" name="task_id" value="<?= (int) $r->id ?>">
                                        <button type="submit" class="wls-btn wls-btn-primary wls-btn-sm"><i class="fas fa-paper-plane"></i> <?= wls_e($t['btn_send_wls']) ?></button>
                                    </form>
                                    <form method="POST" style="margin:0;">
                                        <input type="hidden" name="token" value="<?= wls_e(wls_admin_csrf_token()) ?>">
                                        <input type="hidden" name="action" value="dismiss_task">
                                        <input type="hidden" name="task_id" value="<?= (int) $r->id ?>">
                                        <button type="submit" class="wls-btn wls-btn-secondary wls-btn-sm"><?= wls_e($t['btn_dismiss']) ?></button>
                                    </form>
                                </div>
                                <?php else: ?>
                                <span style="color:var(--wls-text-muted);font-size:0.78rem;">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</body>
</html>
