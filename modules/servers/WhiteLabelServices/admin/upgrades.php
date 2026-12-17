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

$upgradeStats = ['Pending' => 0, 'Completed' => 0, 'Failed' => 0, 'rows' => []];
try {
    WLSTokenManager::ensureTablesExist();
    if (Capsule::schema()->hasTable('mod_wls_upgrade_tasks')) {
        $upgradeStats['Pending'] = (int) Capsule::table('mod_wls_upgrade_tasks')->where('status', 'Pending')->count();
        $upgradeStats['Completed'] = (int) Capsule::table('mod_wls_upgrade_tasks')->where('status', 'Completed')->count();
        $upgradeStats['Failed'] = (int) Capsule::table('mod_wls_upgrade_tasks')->where('status', 'Failed')->count();
        $upgradeStats['rows'] = Capsule::table('mod_wls_upgrade_tasks')
            ->orderBy('id', 'desc')
            ->limit(30)
            ->get()
            ->all();
    }
} catch (Exception $e) {}

$t = [
    'kicker' => $lang === 'tr' ? 'Operasyon Kuyruğu' : 'Operations Queue',
    'upgrade_management' => $lang === 'tr' ? 'Yükseltme Yönetimi' : 'Upgrade Management',
    'upgrade_management_desc' => $lang === 'tr' ? 'Paket ve kaynak yükseltme görevlerinin durumları burada izlenir; ödenen yükseltmeler cron üzerinden işlenir.' : 'Package and resource upgrade task queue; paid upgrades are processed automatically via cron.',
    'package_upgrades' => $lang === 'tr' ? 'Paket Yükseltme Görevleri' : 'Package Upgrade Tasks',
    'pending' => $lang === 'tr' ? 'Bekleyen' : 'Pending',
    'completed' => $lang === 'tr' ? 'Tamamlanan' : 'Completed',
    'failed' => $lang === 'tr' ? 'Başarısız' : 'Failed',
    'id' => 'ID',
    'service_id' => $lang === 'tr' ? 'Servis ID' : 'Service ID',
    'order_id' => $lang === 'tr' ? 'Sipariş ID' : 'Order ID',
    'status' => $lang === 'tr' ? 'Durum' : 'Status',
    'created_at' => $lang === 'tr' ? 'Oluşturulma' : 'Created',
    'last_error' => $lang === 'tr' ? 'Son Hata' : 'Last Error',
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

        <div class="wls-grid-3" style="margin-bottom: 22px;">
            <div class="wls-stat-card">
                <div class="wls-stat-top"><span class="wls-stat-label"><?= wls_e($t['pending']) ?></span><span class="wls-badge wls-badge-warning">Queue</span></div>
                <div class="wls-stat-value" style="color:var(--wls-amber);"><?= (int) $upgradeStats['Pending'] ?></div>
            </div>
            <div class="wls-stat-card">
                <div class="wls-stat-top"><span class="wls-stat-label"><?= wls_e($t['completed']) ?></span><span class="wls-badge wls-badge-success">OK</span></div>
                <div class="wls-stat-value" style="color:var(--wls-emerald);"><?= (int) $upgradeStats['Completed'] ?></div>
            </div>
            <div class="wls-stat-card">
                <div class="wls-stat-top"><span class="wls-stat-label"><?= wls_e($t['failed']) ?></span><span class="wls-badge wls-badge-danger">Error</span></div>
                <div class="wls-stat-value" style="color:var(--wls-rose);"><?= (int) $upgradeStats['Failed'] ?></div>
            </div>
        </div>

        <div class="wls-alert wls-alert-info">
            <i class="fas fa-info-circle"></i>
            <span><?= wls_e($t['upgrade_management_desc']) ?></span>
        </div>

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
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($upgradeStats['rows'])): ?>
                        <tr>
                            <td colspan="6" style="text-align:center;padding:44px 16px;color:var(--wls-text-muted);">
                                <i class="fas fa-inbox" style="font-size:2rem;opacity:0.5;margin-bottom:10px;display:block;"></i>
                                <?= wls_e($t['no_tasks']) ?>
                            </td>
                        </tr>
                        <?php else: foreach ($upgradeStats['rows'] as $r):
                            $st = (string) ($r->status ?? '');
                            $bc = $st === 'Completed' ? 'wls-badge-success' : ($st === 'Failed' ? 'wls-badge-danger' : 'wls-badge-warning');
                            $err = (string) ($r->last_error ?? '');
                        ?>
                        <tr>
                            <td class="wls-tabular">#<?= (int) ($r->id ?? 0) ?></td>
                            <td class="wls-tabular">#<?= (int) ($r->service_id ?? 0) ?></td>
                            <td class="wls-tabular">#<?= (int) ($r->order_id ?? 0) ?></td>
                            <td><span class="wls-badge <?= $bc ?>"><?= wls_e($st) ?></span></td>
                            <td class="wls-tabular" style="color:var(--wls-text-secondary);"><?= wls_e((string) ($r->created_at ?? '')) ?></td>
                            <td style="max-width:260px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--wls-text-secondary);" title="<?= wls_e($err) ?>"><?= wls_e($err ?: '—') ?></td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</body>
</html>
