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
require_once dirname(__DIR__) . '/lib/TokenManager.php';

$lang = wls_resolve_lang(true);

$flashMsg = '';
$flashType = 'success';
if (!empty($_SESSION['wls_ticket_q_flash']) && is_array($_SESSION['wls_ticket_q_flash'])) {
    $flashMsg = (string) ($_SESSION['wls_ticket_q_flash']['msg'] ?? '');
    $flashType = (string) ($_SESSION['wls_ticket_q_flash']['type'] ?? 'success');
    unset($_SESSION['wls_ticket_q_flash']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    wls_require_admin_csrf(false);
    $act = (string) $_POST['action'];
    try {
        WLSTokenManager::ensureTablesExist();
        if ($act === 'toggle_auto_forward') {
            $nextVal = !empty($_POST['enabled']) ? 1 : 0;
            Capsule::table('mod_wls_settings')->updateOrInsert(
                ['setting_key' => 'auto_forward_tickets'],
                ['setting_value' => $nextVal, 'updated_at' => date('Y-m-d H:i:s')]
            );
            $_SESSION['wls_ticket_q_flash'] = [
                'msg' => $nextVal
                    ? ($lang === 'tr' ? 'Otomatik bilet iletimi etkinleştirildi.' : 'Auto ticket forwarding enabled.')
                    : ($lang === 'tr' ? 'Otomatik bilet iletimi kapatıldı.' : 'Auto ticket forwarding disabled.'),
                'type' => 'success',
            ];
        } elseif ($act === 'retry_task') {
            $taskId = (int) ($_POST['task_id'] ?? 0);
            if ($taskId > 0) {
                $updated = Capsule::table('mod_wls_ticket_tasks')
                    ->where('id', $taskId)
                    ->where('status', 'Failed')
                    ->update(['status' => 'Pending', 'error_message' => null, 'processed_at' => null]);
                $_SESSION['wls_ticket_q_flash'] = [
                    'msg' => $updated > 0
                        ? ($lang === 'tr' ? 'Talep görevi tekrar kuyruğa alındı.' : 'Ticket task re-queued for next cron run.')
                        : ($lang === 'tr' ? 'Görev bulunamadı veya başarısız durumda değil.' : 'Task not found or not failed.'),
                    'type' => $updated > 0 ? 'success' : 'error',
                ];
            }
        } elseif ($act === 'dismiss_task') {
            $taskId = (int) ($_POST['task_id'] ?? 0);
            if ($taskId > 0) {
                $updated = Capsule::table('mod_wls_ticket_tasks')
                    ->where('id', $taskId)
                    ->whereIn('status', ['Pending', 'Failed'])
                    ->update(['status' => 'Dismissed', 'processed_at' => date('Y-m-d H:i:s')]);
                $_SESSION['wls_ticket_q_flash'] = [
                    'msg' => $updated > 0
                        ? ($lang === 'tr' ? 'Talep görevi yoksayıldı.' : 'Ticket task dismissed.')
                        : ($lang === 'tr' ? 'Görev zaten işlenmiş.' : 'Task already processed.'),
                    'type' => $updated > 0 ? 'success' : 'error',
                ];
            }
        }
    } catch (Throwable $e) {
        $_SESSION['wls_ticket_q_flash'] = [
            'msg' => $e->getMessage(),
            'type' => 'error',
        ];
    }
    header('Location: ticket_management.php?lang=' . rawurlencode($lang), true, 303);
    exit;
}

$autoForwardEnabled = false;
try {
    if (Capsule::schema()->hasTable('mod_wls_settings')) {
        $autoForwardEnabled = ((int) Capsule::table('mod_wls_settings')
            ->where('setting_key', 'auto_forward_tickets')
            ->value('setting_value')) === 1;
    }
} catch (Throwable $e) {
}

$ticketStats = ['Pending' => 0, 'Completed' => 0, 'Failed' => 0, 'rows' => []];
$adminBase = wls_get_admin_base_url();
try {
    WLSTokenManager::ensureTablesExist();
    if (Capsule::schema()->hasTable('mod_wls_ticket_tasks')) {
        $ticketStats['Pending'] = (int) Capsule::table('mod_wls_ticket_tasks')->where('status', 'Pending')->count();
        $ticketStats['Completed'] = (int) Capsule::table('mod_wls_ticket_tasks')->where('status', 'Completed')->count();
        $ticketStats['Failed'] = (int) Capsule::table('mod_wls_ticket_tasks')->where('status', 'Failed')->count();
        $rawRows = Capsule::table('mod_wls_ticket_tasks')
            ->leftJoin('tblhosting', 'tblhosting.id', '=', 'mod_wls_ticket_tasks.hosting_id')
            ->select('mod_wls_ticket_tasks.*', 'tblhosting.userid')
            ->orderBy('mod_wls_ticket_tasks.id', 'desc')
            ->limit(50)
            ->get();
        $ticketStats['rows'] = is_array($rawRows) ? $rawRows : (is_object($rawRows) && method_exists($rawRows, 'all') ? $rawRows->all() : []);
    }
} catch (Throwable $e) {}

$t = [
    'kicker' => $lang === 'tr' ? 'Operasyon Kuyruğu' : 'Operations Queue',
    'ticket_management' => $lang === 'tr' ? 'Talep Kuyruğu' : 'Ticket Queue',
    'ticket_tasks' => $lang === 'tr' ? 'Talep Senkron Görevleri' : 'Ticket Sync Tasks',
    'pending' => $lang === 'tr' ? 'Bekleyen' : 'Pending',
    'completed' => $lang === 'tr' ? 'Tamamlanan' : 'Completed',
    'failed' => $lang === 'tr' ? 'Başarısız' : 'Failed',
    'badge_queue' => $lang === 'tr' ? 'Kuyruk' : 'Queue',
    'badge_ok' => $lang === 'tr' ? 'Tamam' : 'OK',
    'badge_err' => $lang === 'tr' ? 'Hata' : 'Error',
    'id' => 'ID',
    'whmcs_ticket' => $lang === 'tr' ? 'WHMCS Talep' : 'WHMCS Ticket',
    'portal_ticket' => $lang === 'tr' ? 'WLS Talep' : 'WLS Ticket',
    'hosting_id' => $lang === 'tr' ? 'Hizmet ID' : 'Service ID',
    'subject' => $lang === 'tr' ? 'Konu' : 'Subject',
    'status' => $lang === 'tr' ? 'Durum' : 'Status',
    'created_at' => $lang === 'tr' ? 'Oluşturulma' : 'Created',
    'actions' => $lang === 'tr' ? 'İşlem' : 'Action',
    'btn_retry' => $lang === 'tr' ? 'Tekrar Dene' : 'Retry',
    'btn_dismiss' => $lang === 'tr' ? 'Yoksay' : 'Dismiss',
    'no_tasks' => $lang === 'tr' ? 'Kuyrukta kayıt bulunmuyor.' : 'No queued records.',
    'auto_on' => $lang === 'tr' ? 'Otomatik İletim: Açık' : 'Auto-Forward: ON',
    'auto_off' => $lang === 'tr' ? 'Otomatik İletim: Kapalı' : 'Auto-Forward: OFF',
    'btn_enable' => $lang === 'tr' ? 'Otomatik İletimi Aç' : 'Enable Auto-Forward',
    'btn_disable' => $lang === 'tr' ? 'Otomatik İletimi Kapat' : 'Disable Auto-Forward',
];
?>
<!DOCTYPE html>
<html lang="<?= wls_e($lang) ?>">
<head>
    <?php wls_render_head('WLS ' . $t['ticket_management']); ?>
</head>
<body>
    <?php wls_render_sidebar('ticket_management', $lang); ?>

    <main class="wls-main">
        <div class="wls-page-header">
            <div>
                <div class="wls-page-kicker"><?= wls_e($t['kicker']) ?></div>
                <h1><i class="fas fa-inbox"></i> <?= wls_e($t['ticket_management']) ?></h1>
            </div>
            <div class="wls-page-actions">
                <span class="wls-badge <?= $autoForwardEnabled ? 'wls-badge-success' : 'wls-badge-terminated' ?>">
                    <span class="wls-dot"></span>
                    <?= wls_e($autoForwardEnabled ? $t['auto_on'] : $t['auto_off']) ?>
                </span>
                <form method="POST" style="margin:0;">
                    <input type="hidden" name="token" value="<?= wls_e(wls_admin_csrf_token()) ?>">
                    <input type="hidden" name="action" value="toggle_auto_forward">
                    <input type="hidden" name="enabled" value="<?= $autoForwardEnabled ? '0' : '1' ?>">
                    <button type="submit" class="wls-btn <?= $autoForwardEnabled ? 'wls-btn-danger' : 'wls-btn-success' ?>">
                        <i class="fas fa-power-off"></i>
                        <?= wls_e($autoForwardEnabled ? $t['btn_disable'] : $t['btn_enable']) ?>
                    </button>
                </form>
            </div>
        </div>

        <?php if ($flashMsg !== ''): ?>
        <div class="wls-alert <?= $flashType === 'error' ? 'wls-alert-error' : 'wls-alert-success' ?>">
            <i class="fas <?= $flashType === 'error' ? 'fa-exclamation-triangle' : 'fa-check-circle' ?>"></i>
            <span><?= wls_e($flashMsg) ?></span>
        </div>
        <?php endif; ?>

        <div class="wls-grid-3" style="margin-bottom: 22px;">
            <div class="wls-stat-card">
                <div class="wls-stat-top"><span class="wls-stat-label"><?= wls_e($t['pending']) ?></span><span class="wls-badge wls-badge-warning"><?= wls_e($t['badge_queue']) ?></span></div>
                <div class="wls-stat-value" style="color:var(--wls-amber);"><?= (int) $ticketStats['Pending'] ?></div>
            </div>
            <div class="wls-stat-card">
                <div class="wls-stat-top"><span class="wls-stat-label"><?= wls_e($t['completed']) ?></span><span class="wls-badge wls-badge-success"><?= wls_e($t['badge_ok']) ?></span></div>
                <div class="wls-stat-value" style="color:var(--wls-emerald);"><?= (int) $ticketStats['Completed'] ?></div>
            </div>
            <div class="wls-stat-card">
                <div class="wls-stat-top"><span class="wls-stat-label"><?= wls_e($t['failed']) ?></span><span class="wls-badge wls-badge-danger"><?= wls_e($t['badge_err']) ?></span></div>
                <div class="wls-stat-value" style="color:var(--wls-rose);"><?= (int) $ticketStats['Failed'] ?></div>
            </div>
        </div>

        <?php wls_render_page_guide('ticket_management', $lang); ?>

        <div class="wls-card">
            <div class="wls-card-header">
                <div class="wls-card-header-left">
                    <i class="fas fa-ticket-alt"></i>
                    <h2><?= wls_e($t['ticket_tasks']) ?></h2>
                </div>
            </div>
            <div class="table-responsive">
                <table class="wls-table">
                    <thead>
                        <tr>
                            <th><?= wls_e($t['id']) ?></th>
                            <th><?= wls_e($t['whmcs_ticket']) ?></th>
                            <th><?= wls_e($t['portal_ticket']) ?></th>
                            <th><?= wls_e($t['hosting_id']) ?></th>
                            <th><?= wls_e($t['subject']) ?></th>
                            <th><?= wls_e($t['status']) ?></th>
                            <th><?= wls_e($t['created_at']) ?></th>
                            <th style="text-align:right;"><?= wls_e($t['actions']) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($ticketStats['rows'])): ?>
                        <tr>
                            <td colspan="8" style="text-align:center;padding:44px 16px;color:var(--wls-text-muted);">
                                <i class="fas fa-inbox" style="font-size:2rem;opacity:0.5;margin-bottom:10px;display:block;"></i>
                                <?= wls_e($t['no_tasks']) ?>
                            </td>
                        </tr>
                        <?php else: foreach ($ticketStats['rows'] as $r):
                            $st = (string) ($r->status ?? '');
                            $bc = $st === 'Completed' ? 'wls-badge-success' : ($st === 'Failed' ? 'wls-badge-danger' : ($st === 'Dismissed' ? 'wls-badge-terminated' : 'wls-badge-warning'));
                            $subj = (string) ($r->subject ?? '');
                            $tid = (int) ($r->whmcs_ticket_id ?? 0);
                            $ptid = trim((string) ($r->portal_ticket_id ?? ''));
                            $hid = (int) ($r->hosting_id ?? 0);
                            $uid = (int) ($r->userid ?? 0);
                            $errMsg = trim((string) ($r->error_message ?? ''));
                            $ticketLink = $adminBase . '/supporttickets.php?action=view&id=' . $tid;
                            $serviceLink = $uid ? ($adminBase . '/clientsservices.php?userid=' . $uid . '&id=' . $hid) : '';
                        ?>
                        <tr>
                            <td class="wls-tabular">#<?= (int) ($r->id ?? 0) ?></td>
                            <td class="wls-tabular"><?php if ($tid): ?><a href="<?= wls_e($ticketLink) ?>" target="_blank" rel="noopener noreferrer" style="font-weight:600;">#<?= $tid ?></a><?php else: ?>—<?php endif; ?></td>
                            <td class="wls-tabular"><?php if ($ptid !== ''): ?><a href="tickets.php?id=<?= rawurlencode($ptid) ?>&lang=<?= wls_e($lang) ?>" style="font-weight:600;">#<?= wls_e($ptid) ?></a><?php else: ?>—<?php endif; ?></td>
                            <td class="wls-tabular"><?php if ($hid): ?><?php if ($serviceLink): ?><a href="<?= wls_e($serviceLink) ?>" target="_blank" rel="noopener noreferrer">#<?= $hid ?></a><?php else: ?>#<?= $hid ?><?php endif; ?><?php else: ?>—<?php endif; ?></td>
                            <td style="max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= wls_e($subj) ?>"><?= wls_e($subj) ?></td>
                            <td>
                                <span class="wls-badge <?= $bc ?>"><?= wls_e($st) ?></span>
                                <?php if ($st === 'Failed' && $errMsg !== ''): ?>
                                    <div style="font-size:0.72rem;color:var(--wls-rose);margin-top:3px;max-width:190px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= wls_e($errMsg) ?>"><?= wls_e($errMsg) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="wls-tabular" style="color:var(--wls-text-secondary);"><?= wls_e((string) ($r->created_at ?? '')) ?></td>
                            <td style="text-align:right;">
                                <?php if ($st === 'Failed' || $st === 'Pending'): ?>
                                <div style="display:inline-flex;gap:6px;flex-wrap:wrap;justify-content:flex-end;">
                                    <?php if ($st === 'Failed'): ?>
                                    <form method="POST" style="margin:0;">
                                        <input type="hidden" name="token" value="<?= wls_e(wls_admin_csrf_token()) ?>">
                                        <input type="hidden" name="action" value="retry_task">
                                        <input type="hidden" name="task_id" value="<?= (int) $r->id ?>">
                                        <button type="submit" class="wls-btn wls-btn-primary wls-btn-sm"><i class="fas fa-redo"></i> <?= wls_e($t['btn_retry']) ?></button>
                                    </form>
                                    <?php endif; ?>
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
