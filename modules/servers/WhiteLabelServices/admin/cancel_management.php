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

$cancelStats = ['Pending' => 0, 'Completed' => 0, 'Failed' => 0, 'rows' => []];
$adminBase = wls_get_admin_base_url();
try {
    WLSTokenManager::ensureTablesExist();
    if (Capsule::schema()->hasTable('mod_wls_cancel_tasks')) {
        $cancelStats['Pending'] = (int) Capsule::table('mod_wls_cancel_tasks')->where('status', 'Pending')->count();
        $cancelStats['Completed'] = (int) Capsule::table('mod_wls_cancel_tasks')->where('status', 'Completed')->count();
        $cancelStats['Failed'] = (int) Capsule::table('mod_wls_cancel_tasks')->where('status', 'Failed')->count();
        $cancelStats['rows'] = Capsule::table('mod_wls_cancel_tasks')
            ->leftJoin('tblhosting', 'tblhosting.id', '=', 'mod_wls_cancel_tasks.service_id')
            ->select('mod_wls_cancel_tasks.*', 'tblhosting.userid')
            ->orderBy('mod_wls_cancel_tasks.id', 'desc')
            ->limit(50)
            ->get()
            ->all();
    }
} catch (Exception $e) {}

$t = [
    'kicker' => $lang === 'tr' ? 'Operasyon Kuyruğu' : 'Operations Queue',
    'cancel_management' => $lang === 'tr' ? 'İptal Yönetimi' : 'Cancellation Management',
    'cancel_management_desc' => $lang === 'tr' ? 'WLS hizmetine açılan iptal talepleri burada Pending olarak listelenir ve cron ile portal API\'ye gönderilir.' : 'Cancellation requests for WLS services are listed here as Pending and sent to the portal API by cron.',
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
    'processed_at' => $lang === 'tr' ? 'İşlenme' : 'Processed',
    'no_tasks' => $lang === 'tr' ? 'İptal kuyruğunda kayıt bulunmuyor.' : 'No cancellation records.',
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
        </div>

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

        <div class="wls-alert wls-alert-info">
            <i class="fas fa-info-circle"></i>
            <span><?= wls_e($t['cancel_management_desc']) ?></span>
        </div>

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
                            <th><?= wls_e($t['processed_at']) ?></th>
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
                            $bc = $st === 'Completed' ? 'wls-badge-success' : ($st === 'Failed' ? 'wls-badge-danger' : 'wls-badge-warning');
                            $sid = (int) ($r->service_id ?? 0);
                            $uid = (int) ($r->userid ?? 0);
                            $serviceLink = $uid ? ($adminBase . '/clientsservices.php?userid=' . $uid . '&id=' . $sid) : '';
                            $reason = (string) ($r->reason ?? '');
                        ?>
                        <tr>
                            <td class="wls-tabular">#<?= (int) ($r->id ?? 0) ?></td>
                            <td class="wls-tabular"><?php if ($sid): ?><?php if ($serviceLink): ?><a href="<?= wls_e($serviceLink) ?>" target="_blank" style="font-weight:600;">#<?= $sid ?></a><?php else: ?>#<?= $sid ?><?php endif; ?><?php else: ?>—<?php endif; ?></td>
                            <td class="wls-tabular"><?= (int) ($r->wls_service_id ?? 0) ?></td>
                            <td><span class="wls-badge <?= !empty($r->immediate) ? 'wls-badge-danger' : 'wls-badge-neutral' ?>"><?= !empty($r->immediate) ? wls_e($t['immediate']) : wls_e($t['end_of_period']) ?></span></td>
                            <td style="max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= wls_e($reason) ?>"><?= wls_e($reason ?: '—') ?></td>
                            <td><span class="wls-badge <?= $bc ?>"><?= wls_e($st) ?></span></td>
                            <td class="wls-tabular" style="color:var(--wls-text-secondary);"><?= wls_e((string) ($r->created_at ?? '')) ?></td>
                            <td class="wls-tabular" style="color:var(--wls-text-secondary);"><?= wls_e((string) ($r->processed_at ?? '—')) ?></td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</body>
</html>
