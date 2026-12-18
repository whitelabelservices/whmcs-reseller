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
$adminBase = wls_get_admin_base_url();

$flashMsg = '';
$flashType = 'success';
if (!empty($_SESSION['wls_upgrade_flash']) && is_array($_SESSION['wls_upgrade_flash'])) {
    $flashMsg = (string) ($_SESSION['wls_upgrade_flash']['msg'] ?? '');
    $flashType = (string) ($_SESSION['wls_upgrade_flash']['type'] ?? 'success');
    unset($_SESSION['wls_upgrade_flash']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    wls_require_admin_csrf(false);
    $act = (string) $_POST['action'];
    try {
        WLSTokenManager::ensureTablesExist();
        $taskId = (int) ($_POST['task_id'] ?? 0);
        if ($act === 'retry_task' && $taskId > 0) {
            $updated = Capsule::table('mod_wls_upgrade_tasks')
                ->where('id', $taskId)
                ->where('status', 'Failed')
                ->update(['status' => 'Pending', 'last_error' => null, 'updated_at' => date('Y-m-d H:i:s')]);
            $_SESSION['wls_upgrade_flash'] = [
                'msg' => $updated > 0
                    ? ($lang === 'tr' ? 'Yükseltme görevi tekrar kuyruğa alındı.' : 'Upgrade task re-queued for next cron run.')
                    : ($lang === 'tr' ? 'Görev bulunamadı veya başarısız durumda değil.' : 'Task not found or not failed.'),
                'type' => $updated > 0 ? 'success' : 'error',
            ];
        } elseif ($act === 'dismiss_task' && $taskId > 0) {
            $updated = Capsule::table('mod_wls_upgrade_tasks')
                ->where('id', $taskId)
                ->whereIn('status', ['Pending', 'Failed'])
                ->update(['status' => 'Dismissed', 'updated_at' => date('Y-m-d H:i:s')]);
            $_SESSION['wls_upgrade_flash'] = [
                'msg' => $updated > 0
                    ? ($lang === 'tr' ? 'Yükseltme görevi yoksayıldı.' : 'Upgrade task dismissed.')
                    : ($lang === 'tr' ? 'Görev zaten işlenmiş.' : 'Task already processed.'),
                'type' => $updated > 0 ? 'success' : 'error',
            ];
        }
    } catch (Throwable $e) {
        $_SESSION['wls_upgrade_flash'] = ['msg' => $e->getMessage(), 'type' => 'error'];
    }
    header('Location: upgrades.php?lang=' . rawurlencode($lang), true, 303);
    exit;
}

$upgradeStats = ['Pending' => 0, 'Completed' => 0, 'Failed' => 0, 'rows' => []];
try {
    WLSTokenManager::ensureTablesExist();
    if (Capsule::schema()->hasTable('mod_wls_upgrade_tasks')) {
        $upgradeStats['Pending'] = (int) Capsule::table('mod_wls_upgrade_tasks')->where('status', 'Pending')->count();
        $upgradeStats['Completed'] = (int) Capsule::table('mod_wls_upgrade_tasks')->where('status', 'Completed')->count();
        $upgradeStats['Failed'] = (int) Capsule::table('mod_wls_upgrade_tasks')->where('status', 'Failed')->count();
        $rawRows = Capsule::table('mod_wls_upgrade_tasks as u')
            ->leftJoin('tblhosting as h', 'h.id', '=', 'u.service_id')
            ->select('u.*', 'h.userid', 'h.domain')
            ->orderBy('u.id', 'desc')
            ->limit(50)
            ->get();
        $upgradeStats['rows'] = is_array($rawRows) ? $rawRows : (is_object($rawRows) && method_exists($rawRows, 'all') ? $rawRows->all() : []);
    }
} catch (Throwable $e) {}

$t = [
    'kicker' => $lang === 'tr' ? 'Operasyon Kuyruğu' : 'Operations Queue',
    'upgrade_management' => $lang === 'tr' ? 'Yükseltme Yönetimi' : 'Upgrade Management',
    'package_upgrades' => $lang === 'tr' ? 'Paket Yükseltme Görevleri' : 'Package Upgrade Tasks',
    'pending' => $lang === 'tr' ? 'Bekleyen' : 'Pending',
    'completed' => $lang === 'tr' ? 'Tamamlanan' : 'Completed',
    'failed' => $lang === 'tr' ? 'Başarısız' : 'Failed',
    'badge_queue' => $lang === 'tr' ? 'Kuyruk' : 'Queue',
    'badge_ok' => $lang === 'tr' ? 'Tamam' : 'OK',
    'badge_err' => $lang === 'tr' ? 'Hata' : 'Error',
    'id' => 'ID',
    'service_id' => $lang === 'tr' ? 'Servis ID' : 'Service ID',
    'order_id' => $lang === 'tr' ? 'Sipariş ID' : 'Order ID',
    'status' => $lang === 'tr' ? 'Durum' : 'Status',
    'created_at' => $lang === 'tr' ? 'Oluşturulma' : 'Created',
    'last_error' => $lang === 'tr' ? 'Son Hata' : 'Last Error',
    'actions' => $lang === 'tr' ? 'İşlem' : 'Action',
    'btn_retry' => $lang === 'tr' ? 'Tekrar Dene' : 'Retry',
    'btn_dismiss' => $lang === 'tr' ? 'Yoksay' : 'Dismiss',
    'no_tasks' => $lang === 'tr' ? 'Yükseltme kuyruğunda kayıt bulunmuyor.' : 'No upgrade records.',
];
?>
<!DOCTYPE html>
<html lang="<?= wls_e($lang) ?>">
<head>
    <?php wls_render_head('WLS ' . $t['upgrade_management']); ?>
</head>
<body>
    <?php wls_render_sidebar('upgrades', $lang); ?>

    <main class="wls-main">
        <div class="wls-page-header">
            <div>
                <div class="wls-page-kicker"><?= wls_e($t['kicker']) ?></div>
                <h1><i class="fas fa-arrow-up"></i> <?= wls_e($t['upgrade_management']) ?></h1>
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
                <div class="wls-stat-value" style="color:var(--wls-amber);"><?= (int) $upgradeStats['Pending'] ?></div>
            </div>
            <div class="wls-stat-card">
                <div class="wls-stat-top"><span class="wls-stat-label"><?= wls_e($t['completed']) ?></span><span class="wls-badge wls-badge-success"><?= wls_e($t['badge_ok']) ?></span></div>
                <div class="wls-stat-value" style="color:var(--wls-emerald);"><?= (int) $upgradeStats['Completed'] ?></div>
            </div>
            <div class="wls-stat-card">
                <div class="wls-stat-top"><span class="wls-stat-label"><?= wls_e($t['failed']) ?></span><span class="wls-badge wls-badge-danger"><?= wls_e($t['badge_err']) ?></span></div>
                <div class="wls-stat-value" style="color:var(--wls-rose);"><?= (int) $upgradeStats['Failed'] ?></div>
            </div>
        </div>

        <?php wls_render_page_guide('upgrades', $lang); ?>

        <div class="wls-card">
            <div class="wls-card-header">
                <div class="wls-card-header-left">
                    <i class="fas fa-box-open"></i>
                    <h2><?= wls_e($t['package_upgrades']) ?></h2>
                </div>
            </div>
            <div class="table-responsive">
                <table class="wls-table">
                    <thead>
                        <tr>
                            <th><?= wls_e($t['id']) ?></th>
                            <th><?= wls_e($t['service_id']) ?></th>
                            <th><?= wls_e($t['order_id']) ?></th>
                            <th><?= wls_e($t['status']) ?></th>
                            <th><?= wls_e($t['created_at']) ?></th>
                            <th><?= wls_e($t['last_error']) ?></th>
                            <th style="text-align:right;"><?= wls_e($t['actions']) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($upgradeStats['rows'])): ?>
                        <tr>
                            <td colspan="7" style="text-align:center;padding:44px 16px;color:var(--wls-text-muted);">
                                <i class="fas fa-inbox" style="font-size:2rem;opacity:0.5;margin-bottom:10px;display:block;"></i>
                                <?= wls_e($t['no_tasks']) ?>
                            </td>
                        </tr>
                        <?php else: foreach ($upgradeStats['rows'] as $r):
                            $st = (string) ($r->status ?? '');
                            $bc = $st === 'Completed' ? 'wls-badge-success' : ($st === 'Failed' ? 'wls-badge-danger' : ($st === 'Dismissed' ? 'wls-badge-terminated' : 'wls-badge-warning'));
                            $err = (string) ($r->last_error ?? '');
                            $sid = (int) ($r->service_id ?? 0);
                            $oid = (int) ($r->order_id ?? 0);
                            $uid = (int) ($r->userid ?? 0);
                            $serviceLink = ($uid && $sid) ? ($adminBase . '/clientsservices.php?userid=' . $uid . '&id=' . $sid) : '';
                            $orderLink = $oid ? ($adminBase . '/orders.php?action=view&id=' . $oid) : '';
                        ?>
                        <tr>
                            <td class="wls-tabular">#<?= (int) ($r->id ?? 0) ?></td>
                            <td class="wls-tabular"><?php if ($sid): ?><?php if ($serviceLink): ?><a href="<?= wls_e($serviceLink) ?>" target="_blank" rel="noopener noreferrer" style="font-weight:600;">#<?= $sid ?></a><?php else: ?>#<?= $sid ?><?php endif; ?><?php else: ?>—<?php endif; ?></td>
                            <td class="wls-tabular"><?php if ($oid): ?><a href="<?= wls_e($orderLink) ?>" target="_blank" rel="noopener noreferrer">#<?= $oid ?></a><?php else: ?>—<?php endif; ?></td>
                            <td><span class="wls-badge <?= $bc ?>"><?= wls_e($st) ?></span></td>
                            <td class="wls-tabular" style="color:var(--wls-text-secondary);"><?= wls_e((string) ($r->created_at ?? '')) ?></td>
                            <td style="max-width:240px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--wls-text-secondary);" title="<?= wls_e($err) ?>"><?= wls_e($err ?: '—') ?></td>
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
