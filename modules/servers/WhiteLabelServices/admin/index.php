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

$adminUser = Capsule::table('tbladmins')->where('id', $_SESSION['adminid'])->first();
$lang = wls_resolve_lang(true);

$pendingQueues = 0;
$setupSteps = [
    'server' => false,
    'products' => false,
    'settings' => false,
    'service' => false,
];
try {
    if (Capsule::schema()->hasTable('mod_wls_ticket_tasks')) {
        $pendingQueues += (int) Capsule::table('mod_wls_ticket_tasks')->where('status', 'Pending')->count();
    }
    if (Capsule::schema()->hasTable('mod_wls_cancel_tasks')) {
        $pendingQueues += (int) Capsule::table('mod_wls_cancel_tasks')->where('status', 'Pending')->count();
    }
    if (Capsule::schema()->hasTable('mod_wls_upgrade_tasks')) {
        $pendingQueues += (int) Capsule::table('mod_wls_upgrade_tasks')->where('status', 'Pending')->count();
    }
    $setupSteps['server'] = Capsule::table('tblservers')->where('type', 'WhiteLabelServices')->where('disabled', 0)->exists();
    $setupSteps['products'] = Capsule::table('tblproducts')->where('servertype', 'WhiteLabelServices')->exists();
    if (Capsule::schema()->hasTable('mod_wls_settings')) {
        $setupSteps['settings'] = Capsule::table('mod_wls_settings')
            ->whereIn('setting_key', ['default_margin', 'low_balance_threshold', 'promo_code'])
            ->exists();
    }
    $setupSteps['service'] = Capsule::table('tblhosting as h')
        ->join('tblproducts as p', 'p.id', '=', 'h.packageid')
        ->where('p.servertype', 'WhiteLabelServices')
        ->where('h.domainstatus', 'Active')
        ->exists();
} catch (Throwable $e) {
}
$setupDoneCount = count(array_filter($setupSteps));
$setupComplete = ($setupDoneCount === 4);

$t = [
    'kicker' => $lang === 'tr' ? 'Bayi Genel Bakış' : 'Reseller Overview',
    'dashboard' => $lang === 'tr' ? 'Kontrol Paneli' : 'Dashboard',
    'active_services' => $lang === 'tr' ? 'Aktif Hizmetler' : 'Active Services',
    'wls_active' => $lang === 'tr' ? 'WLS Aktif' : 'WLS Active',
    'whmcs_active' => $lang === 'tr' ? 'WHMCS Aktif' : 'WHMCS Active',
    'credit' => $lang === 'tr' ? 'Bayi Bakiyesi' : 'Reseller Credit',
    'debt' => $lang === 'tr' ? 'Borç' : 'Debt',
    'pending_tickets' => $lang === 'tr' ? 'Bekleyen Talepler' : 'Pending Tickets',
    'pending_queues' => $lang === 'tr' ? 'Bekleyen kuyruk' : 'Pending queues',
    'system_status' => $lang === 'tr' ? 'Altyapı Durumu' : 'Infrastructure',
    'stable' => $lang === 'tr' ? 'Stabil' : 'Operational',
    'all_systems' => $lang === 'tr' ? 'Tüm Servisler Çalışıyor' : 'All Services Running',
    'recent_tickets' => $lang === 'tr' ? 'Son Destek Talepleri' : 'Recent Tickets',
    'recent_invoices' => $lang === 'tr' ? 'Son Faturalar' : 'Recent Invoices',
    'recent_activity' => $lang === 'tr' ? 'Son Aktiviteler' : 'Recent Activity',
    'loading' => $lang === 'tr' ? 'Yükleniyor...' : 'Loading...',
    'import_products' => $lang === 'tr' ? 'Ürün İçe Aktar' : 'Import Products',
    'add_funds' => $lang === 'tr' ? 'Bakiye Yükle' : 'Add Funds',
    'amount' => $lang === 'tr' ? 'Tutar' : 'Amount',
    'payment_method' => $lang === 'tr' ? 'Ödeme Yöntemi' : 'Payment Gateway',
    'create_invoice' => $lang === 'tr' ? 'Fatura Oluştur' : 'Create Invoice',
    'cancel' => $lang === 'tr' ? 'İptal' : 'Cancel',
    'pdf' => 'PDF',
    'add_funds_created' => $lang === 'tr' ? 'Bakiye yükleme faturası oluşturuldu!' : 'Add-funds invoice created!',
    'open_invoice' => $lang === 'tr' ? 'Ödeme Sayfasını Aç' : 'Open Invoice to Pay',
    'limits_label' => $lang === 'tr' ? 'Limitler' : 'Limits',
    'view_all' => $lang === 'tr' ? 'Tümünü Gör' : 'View All',
    'no_tickets' => $lang === 'tr' ? 'Henüz destek talebi yok.' : 'No tickets yet.',
    'no_invoices' => $lang === 'tr' ? 'Henüz fatura bulunamadı.' : 'No invoices found.',
    'no_logs' => $lang === 'tr' ? 'Henüz aktivite kaydı yok.' : 'No activity logs yet.',
    'th_subject' => $lang === 'tr' ? 'Konu' : 'Subject',
    'th_status' => $lang === 'tr' ? 'Durum' : 'Status',
    'th_date' => $lang === 'tr' ? 'Tarih' : 'Date',
    'th_amount' => $lang === 'tr' ? 'Tutar' : 'Amount',
    'th_activity' => $lang === 'tr' ? 'Aktivite' : 'Activity',
    'synced' => $lang === 'tr' ? 'Senkron' : 'Synced',
    'low_bal_title' => $lang === 'tr' ? 'Düşük Bayi Bakiyesi Uyarısı' : 'Low Reseller Balance Warning',
    'low_bal_msg' => $lang === 'tr' ? 'Mevcut bakiyeniz belirlediğiniz eşik tutarın altında. Yeni müşteri siparişlerinin ve yenilemelerin kesintiye uğramaması için bakiye yükleyin.' : 'Your reseller wallet is below your alert threshold. Top up your balance to prevent order and renewal failures.',
    'health_check' => $lang === 'tr' ? 'Sistem Sağlığı Testi' : 'System Health Check',
    'retest' => $lang === 'tr' ? 'Tekrar Test Et' : 'Run Test Again',
    'close' => $lang === 'tr' ? 'Kapat' : 'Close',
    'setup_title' => $lang === 'tr' ? 'Bayi Kurulum Kontrol Listesi' : 'Reseller Quick-Start Checklist',
    'setup_s1' => $lang === 'tr' ? '1. WLS API Sunucu Bağlantısı' : '1. Connect WLS API Server',
    'setup_s2' => $lang === 'tr' ? '2. 3 Lokasyon Ürün İçe Aktar' : '2. Import 3-Location Plans',
    'setup_s3' => $lang === 'tr' ? '3. Marj, Bakiye & Kuyruk Ayarları' : '3. Margin, Balance & Queue Settings',
    'setup_s4' => $lang === 'tr' ? '4. İlk Aktif Müşteri Hizmeti' : '4. First Active Client Server',
    'setup_hide' => $lang === 'tr' ? 'Gizle' : 'Dismiss',
];

$extraStyles = '
    .wls-pdf-btn {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 9px;
        border-radius: 7px;
        background: var(--wls-surface-2);
        border: 1px solid var(--wls-border);
        color: var(--wls-text-secondary);
        font-size: 0.74rem;
        font-weight: 600;
        transition: all 0.15s ease;
    }
    .wls-pdf-btn:hover {
        border-color: var(--wls-rose-border);
        background: var(--wls-rose-soft);
        color: var(--wls-rose);
    }
    .wls-quick-amounts {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 8px;
        margin-bottom: 14px;
    }
    .wls-loc-strip {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
    }
    .wls-empty-state {
        padding: 28px 16px;
        text-align: center;
        color: var(--wls-text-muted);
        font-size: 0.85rem;
    }
';
?>
<!DOCTYPE html>
<html lang="<?= wls_e($lang) ?>">
<head>
    <?php wls_render_head('WLS ' . $t['dashboard'], $extraStyles); ?>
</head>
<body>
    <?php wls_render_sidebar('dashboard', $lang); ?>

    <main class="wls-main">
        <div class="wls-page-header">
            <div>
                <div class="wls-page-kicker"><?= wls_e($t['kicker']) ?></div>
                <h1><?= wls_e($t['dashboard']) ?></h1>
            </div>
            <div class="wls-page-actions">
                <a href="pricing.php?lang=<?= wls_e($lang) ?>" class="wls-btn wls-btn-secondary">
                    <i class="fas fa-cubes"></i> <?= wls_e($t['import_products']) ?>
                </a>
                <button type="button" class="wls-btn wls-btn-primary" onclick="openAddFundsModal()">
                    <i class="fas fa-wallet"></i> <?= wls_e($t['add_funds']) ?>
                </button>
            </div>
        </div>

        <!-- Balanced 4-Column Executive KPI Strip -->
        <div id="lowBalanceAlert" class="wls-alert wls-alert-error" style="display:none;justify-content:space-between;flex-wrap:wrap;gap:12px;">
            <div style="display:flex;align-items:center;gap:10px;">
                <i class="fas fa-exclamation-triangle"></i>
                <div>
                    <strong><?= wls_e($t['low_bal_title']) ?></strong>
                    <div style="font-size:0.82rem;opacity:0.9;" id="lowBalanceAlertText"><?= wls_e($t['low_bal_msg']) ?></div>
                </div>
            </div>
            <button type="button" class="wls-btn wls-btn-success wls-btn-sm" onclick="openAddFundsModal()">
                <i class="fas fa-plus-circle"></i> <?= wls_e($t['add_funds']) ?>
            </button>
        </div>

        <?php wls_render_page_guide('dashboard', $lang); ?>

        <?php if (!$setupComplete): ?>
        <div class="wls-card" id="wlsSetupCard" style="padding:18px 20px;">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:14px;flex-wrap:wrap;">
                <div style="display:flex;align-items:center;gap:10px;">
                    <i class="fas fa-rocket" style="color:var(--wls-accent-text);"></i>
                    <strong style="font-size:0.94rem;"><?= wls_e($t['setup_title']) ?></strong>
                    <span class="wls-badge wls-badge-info wls-tabular"><?= (int) $setupDoneCount ?> / 4</span>
                </div>
                <button type="button" class="wls-btn wls-btn-secondary wls-btn-sm" onclick="dismissSetupCard()"><?= wls_e($t['setup_hide']) ?></button>
            </div>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:10px;">
                <a href="<?= wls_e(wls_get_admin_base_url() . '/configservers.php') ?>" class="wls-btn wls-btn-secondary" style="justify-content:flex-start;padding:10px 12px;">
                    <i class="fas <?= $setupSteps['server'] ? 'fa-check-circle' : 'fa-circle' ?>" style="color:<?= $setupSteps['server'] ? 'var(--wls-emerald)' : 'var(--wls-text-muted)' ?>;"></i>
                    <span><?= wls_e($t['setup_s1']) ?></span>
                </a>
                <a href="pricing.php?lang=<?= wls_e($lang) ?>" class="wls-btn wls-btn-secondary" style="justify-content:flex-start;padding:10px 12px;">
                    <i class="fas <?= $setupSteps['products'] ? 'fa-check-circle' : 'fa-circle' ?>" style="color:<?= $setupSteps['products'] ? 'var(--wls-emerald)' : 'var(--wls-text-muted)' ?>;"></i>
                    <span><?= wls_e($t['setup_s2']) ?></span>
                </a>
                <a href="settings.php?lang=<?= wls_e($lang) ?>" class="wls-btn wls-btn-secondary" style="justify-content:flex-start;padding:10px 12px;">
                    <i class="fas <?= $setupSteps['settings'] ? 'fa-check-circle' : 'fa-circle' ?>" style="color:<?= $setupSteps['settings'] ? 'var(--wls-emerald)' : 'var(--wls-text-muted)' ?>;"></i>
                    <span><?= wls_e($t['setup_s3']) ?></span>
                </a>
                <a href="order_manager.php?lang=<?= wls_e($lang) ?>" class="wls-btn wls-btn-secondary" style="justify-content:flex-start;padding:10px 12px;">
                    <i class="fas <?= $setupSteps['service'] ? 'fa-check-circle' : 'fa-circle' ?>" style="color:<?= $setupSteps['service'] ? 'var(--wls-emerald)' : 'var(--wls-text-muted)' ?>;"></i>
                    <span><?= wls_e($t['setup_s4']) ?></span>
                </a>
            </div>
        </div>
        <script>
        (function(){
            try { if (localStorage.getItem('wls_setup_dismissed') === '1') { var c = document.getElementById('wlsSetupCard'); if (c) c.style.display = 'none'; } } catch (e) {}
            window.dismissSetupCard = function() {
                var c = document.getElementById('wlsSetupCard'); if (c) c.style.display = 'none';
                try { localStorage.setItem('wls_setup_dismissed', '1'); } catch (e) {}
            };
        })();
        </script>
        <?php endif; ?>
        <div class="wls-stat-grid">
            <div class="wls-stat-card">
                <div>
                    <div class="wls-stat-top">
                        <span class="wls-stat-label"><?= wls_e($t['active_services']) ?></span>
                        <span class="wls-badge wls-badge-info"><?= wls_e($t['synced']) ?></span>
                    </div>
                    <div class="wls-stat-value" id="stats-wls-active">-</div>
                    <div class="wls-stat-sub wls-tabular">
                        <?= wls_e($t['whmcs_active']) ?>: <strong id="stats-whmcs-active" style="color:var(--wls-text);">-</strong>
                    </div>
                </div>
                <div class="wls-stat-footer">
                    <span><?= wls_e($t['wls_active']) ?></span>
                    <a href="order_manager.php?lang=<?= wls_e($lang) ?>" style="font-weight:600;"><?= wls_e($t['view_all']) ?> &rarr;</a>
                </div>
            </div>

            <div class="wls-stat-card">
                <div>
                    <div class="wls-stat-top">
                        <span class="wls-stat-label"><?= wls_e($t['credit']) ?></span>
                        <span class="wls-badge wls-badge-neutral wls-tabular"><?= wls_e($t['debt']) ?>: <span id="stats-debt">-</span></span>
                    </div>
                    <div class="wls-stat-value" id="stats-credit" style="color:var(--wls-emerald);">-</div>
                </div>
                <div class="wls-stat-footer">
                    <span><?= $lang === 'tr' ? 'Bayi Cüzdanı' : 'Reseller Wallet' ?></span>
                    <button type="button" onclick="openAddFundsModal()" style="background:none;border:0;color:var(--wls-emerald);font-weight:600;cursor:pointer;font-size:inherit;">
                        + <?= wls_e($t['add_funds']) ?>
                    </button>
                </div>
            </div>

            <div class="wls-stat-card">
                <div>
                    <div class="wls-stat-top">
                        <span class="wls-stat-label"><?= wls_e($t['pending_tickets']) ?></span>
                        <span class="wls-badge <?= $pendingQueues > 0 ? 'wls-badge-warning' : 'wls-badge-neutral' ?> wls-tabular">
                            <?= wls_e($t['pending_queues']) ?>: <?= (int) $pendingQueues ?>
                        </span>
                    </div>
                    <div class="wls-stat-value" id="stats-tickets">-</div>
                </div>
                <div class="wls-stat-footer">
                    <span><?= $lang === 'tr' ? 'Portal Destek' : 'Portal Support' ?></span>
                    <a href="tickets.php?lang=<?= wls_e($lang) ?>" style="font-weight:600;"><?= wls_e($t['view_all']) ?> &rarr;</a>
                </div>
            </div>

            <div class="wls-stat-card">
                <div>
                    <div class="wls-stat-top">
                        <span class="wls-stat-label"><?= wls_e($t['system_status']) ?></span>
                        <span class="wls-badge wls-badge-success" id="infraHealthBadge"><span class="wls-dot"></span> <?= wls_e($t['stable']) ?></span>
                    </div>
                    <div style="font-size:1.05rem;font-weight:700;color:var(--wls-text);margin-top:4px;"><?= wls_e($t['all_systems']) ?></div>
                </div>
                <div class="wls-stat-footer">
                    <div class="wls-loc-strip">
                        <span class="wls-badge wls-badge-neutral"><?= wls_flag_svg('tr', 'xs') ?> IST</span>
                        <span class="wls-badge wls-badge-neutral"><?= wls_flag_svg('de', 'xs') ?> FRA</span>
                        <span class="wls-badge wls-badge-neutral"><?= wls_flag_svg('us', 'xs') ?> NYC</span>
                    </div>
                    <button type="button" onclick="openHealthModal()" style="background:none;border:0;color:var(--wls-accent-text);font-weight:600;cursor:pointer;font-size:inherit;">
                        <i class="fas fa-stethoscope"></i> Test
                    </button>
                </div>
            </div>
        </div>

        <?php
        $rsSummary = null;
        if (file_exists(dirname(__DIR__) . '/lib/WlsResellerProgram.php')) {
            require_once dirname(__DIR__) . '/lib/WlsResellerProgram.php';
            if (class_exists('WlsResellerProgram')) {
                $rsSummary = WlsResellerProgram::getCachedSummary();
            }
        }
        $rsDashStatus = is_array($rsSummary) ? strtolower((string) ($rsSummary['status'] ?? '')) : '';
        if ($rsDashStatus !== '' && $rsDashStatus !== 'unavailable'):
            $rsPlan = is_array($rsSummary['plan'] ?? null) ? $rsSummary['plan'] : null;
            $rsNext = is_array($rsSummary['next_plan'] ?? null) ? $rsSummary['next_plan'] : null;
            $rsSav = is_array($rsSummary['savings'] ?? null) ? $rsSummary['savings'] : null;
        ?>
        <div class="wls-card" style="margin-bottom:16px;padding:14px 18px;display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;">
            <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
                <span class="wls-badge <?= ($rsDashStatus === 'active' && !empty($rsPlan['discount_active'])) ? 'wls-badge-success' : ($rsDashStatus === 'applied' ? 'wls-badge-warning' : (($rsDashStatus === 'on_hold' || $rsDashStatus === 'refused') ? 'wls-badge-danger' : ($rsDashStatus === 'closed' ? 'wls-badge-neutral' : 'wls-badge-info'))) ?>">
                    <i class="fas fa-award"></i>
                    <?php if ($rsDashStatus === 'active' && $rsPlan): ?>
                        <?= wls_e($rsPlan['name'] ?? strtoupper((string) ($rsPlan['key'] ?? ''))) ?> (<?= $lang === 'tr' ? ('%' . (float) ($rsPlan['discount_rate'] ?? 0)) : ((float) ($rsPlan['discount_rate'] ?? 0) . '%') ?>)
                    <?php elseif ($rsDashStatus === 'applied'): ?>
                        <?= $lang === 'tr' ? 'Başvuru İnceleniyor' : 'Application Pending' ?>
                    <?php elseif ($rsDashStatus === 'on_hold'): ?>
                        <?= $lang === 'tr' ? 'Hesap İncelemede' : 'On Hold' ?>
                    <?php elseif ($rsDashStatus === 'refused'): ?>
                        <?= $lang === 'tr' ? 'Başvuru Reddedildi' : 'Not Approved' ?>
                    <?php elseif ($rsDashStatus === 'closed'): ?>
                        <?= $lang === 'tr' ? 'Bayilik Kapatıldı' : 'Closed' ?>
                    <?php else: ?>
                        <?= $lang === 'tr' ? 'Bayilik Programı' : 'Reseller Program' ?>
                    <?php endif; ?>
                </span>
                <span style="font-size:0.84rem;color:var(--wls-text-secondary);" class="wls-tabular">
                    <?php if ($rsDashStatus === 'active' && $rsPlan): ?>
                        <?= (int) ($rsSummary['servers']['counted'] ?? 0) ?> <?= $lang === 'tr' ? 'sunucu' : 'servers' ?>
                        <?php if ($rsSav && (float) ($rsSav['saving_monthly'] ?? 0) > 0): ?>
                            &bull; <strong style="color:var(--wls-emerald);"><?= number_format((float) $rsSav['saving_monthly'], 2) ?> <?= wls_e($rsSav['currency'] ?? 'USD') ?>/<?= $lang === 'tr' ? 'ay tasarruf' : 'mo saved' ?></strong>
                        <?php endif; ?>
                        <?php if ($rsNext): ?>
                            &bull; <?= wls_e($rsNext['name'] ?? '') ?>: <?= (int) ($rsNext['servers_needed'] ?? 0) ?> <?= $lang === 'tr' ? 'kaldı' : 'left' ?>
                        <?php endif; ?>
                    <?php elseif ($rsDashStatus === 'on_hold'): ?>
                        <?= $lang === 'tr' ? 'Detaylar için destek talebi açın' : 'Please open a support ticket for details' ?>
                    <?php elseif ($rsDashStatus === 'refused' || $rsDashStatus === 'closed'): ?>
                        <?= $lang === 'tr' ? 'Durum detaylarını Bayilik Programı sayfasında görüntüleyin' : 'View details on the Reseller Program page' ?>
                    <?php else: ?>
                        <?= $lang === 'tr' ? '%20\'ye varan bayilik indirimi ve özel VPS paketleri' : 'Up to 20% reseller discount and exclusive VPS packages' ?>
                    <?php endif; ?>
                </span>
            </div>
            <a href="reseller.php?lang=<?= wls_e($lang) ?>" class="wls-btn wls-btn-secondary wls-btn-sm">
                <?= $lang === 'tr' ? 'Detayları Gör' : 'View Details' ?> &rarr;
            </a>
        </div>
        <?php endif; ?>

        <!-- Wallet Runway Forecaster & 7/14/30-Day Cashflow Strip -->
        <div class="wls-card" id="runwayCard" style="margin-bottom:20px;">
            <div class="wls-card-header">
                <div class="wls-card-header-left">
                    <i class="fas fa-chart-line"></i>
                    <h2><?= $lang === 'tr' ? 'Cüzdan Ömrü (Runway) & 7 / 14 / 30 Günlük Yenileme Nakit Akışı' : 'Wallet Runway & 7 / 14 / 30-Day Renewal Cashflow' ?></h2>
                </div>
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <span class="wls-badge wls-badge-neutral wls-tabular" id="runwayDaysBadge">...</span>
                    <button type="button" class="wls-btn wls-btn-success wls-btn-sm" id="btnTopupShortfall" style="display:none;" onclick="openTopupShortfall()">
                        <i class="fas fa-plus-circle"></i> <span id="btnTopupShortfallTxt"></span>
                    </button>
                    <a href="analytics.php?lang=<?= wls_e($lang) ?>" class="wls-btn wls-btn-secondary wls-btn-sm">
                        <i class="fas fa-chart-pie"></i> <?= $lang === 'tr' ? 'Kâr / MRR Raporu' : 'P&L & MRR Report' ?>
                    </a>
                </div>
            </div>
            <div class="wls-stat-grid" style="margin-bottom:0;" id="runwayMetrics">
                <div style="padding:12px 14px;border-radius:10px;background:var(--wls-surface-2);border:1px solid var(--wls-border);">
                    <div style="font-size:0.72rem;color:var(--wls-text-muted);text-transform:uppercase;font-weight:600;"><?= $lang === 'tr' ? 'Ödenmemiş WLS Faturaları' : 'Open Unpaid WLS Invoices' ?></div>
                    <div class="wls-tabular" id="rwUnpaid" style="font-size:1.15rem;font-weight:700;margin-top:4px;color:var(--wls-text);">-</div>
                </div>
                <div style="padding:12px 14px;border-radius:10px;background:var(--wls-surface-2);border:1px solid var(--wls-border);">
                    <div style="font-size:0.72rem;color:var(--wls-text-muted);text-transform:uppercase;font-weight:600;"><?= $lang === 'tr' ? '7 Gün İçinde Yenileme' : 'Due Within 7 Days' ?></div>
                    <div class="wls-tabular" id="rwDue7" style="font-size:1.15rem;font-weight:700;margin-top:4px;color:var(--wls-amber);">-</div>
                </div>
                <div style="padding:12px 14px;border-radius:10px;background:var(--wls-surface-2);border:1px solid var(--wls-border);">
                    <div style="font-size:0.72rem;color:var(--wls-text-muted);text-transform:uppercase;font-weight:600;"><?= $lang === 'tr' ? '14 Gün İçinde Yenileme' : 'Due Within 14 Days' ?></div>
                    <div class="wls-tabular" id="rwDue14" style="font-size:1.15rem;font-weight:700;margin-top:4px;color:var(--wls-text);">-</div>
                </div>
                <div style="padding:12px 14px;border-radius:10px;background:var(--wls-surface-2);border:1px solid var(--wls-border);">
                    <div style="font-size:0.72rem;color:var(--wls-text-muted);text-transform:uppercase;font-weight:600;"><?= $lang === 'tr' ? '30 Gün İçinde Yenileme' : 'Due Within 30 Days' ?></div>
                    <div class="wls-tabular" id="rwDue30" style="font-size:1.15rem;font-weight:700;margin-top:4px;color:var(--wls-text);">-</div>
                </div>
            </div>
        </div>

        <div class="wls-grid-2">
            <div class="wls-card">
                <div class="wls-card-header">
                    <div class="wls-card-header-left">
                        <i class="fas fa-headset"></i>
                        <h2><?= wls_e($t['recent_tickets']) ?></h2>
                    </div>
                    <a href="tickets.php?lang=<?= wls_e($lang) ?>" style="font-size:0.78rem;font-weight:600;"><?= wls_e($t['view_all']) ?> &rarr;</a>
                </div>
                <div id="recent-tickets">
                    <div class="wls-skeleton" style="height:36px;margin-bottom:10px;"></div>
                    <div class="wls-skeleton" style="height:36px;margin-bottom:10px;"></div>
                    <div class="wls-skeleton" style="height:36px;"></div>
                </div>
            </div>

            <div class="wls-card">
                <div class="wls-card-header">
                    <div class="wls-card-header-left">
                        <i class="fas fa-file-invoice"></i>
                        <h2><?= wls_e($t['recent_invoices']) ?></h2>
                    </div>
                    <span class="wls-badge wls-badge-neutral">PDF</span>
                </div>
                <div id="recent-invoices">
                    <div class="wls-skeleton" style="height:36px;margin-bottom:10px;"></div>
                    <div class="wls-skeleton" style="height:36px;margin-bottom:10px;"></div>
                    <div class="wls-skeleton" style="height:36px;"></div>
                </div>
            </div>
        </div>

        <div class="wls-card">
            <div class="wls-card-header">
                <div class="wls-card-header-left">
                    <i class="fas fa-history"></i>
                    <h2><?= wls_e($t['recent_activity']) ?></h2>
                </div>
            </div>
            <div id="sync-logs">
                <div class="wls-skeleton" style="height:34px;margin-bottom:10px;"></div>
                <div class="wls-skeleton" style="height:34px;"></div>
            </div>
        </div>
    </main>

    <!-- System Health Check Modal -->
    <div class="wls-modal-backdrop" id="healthModal" role="dialog" aria-modal="true" onclick="if(event.target===this) closeHealthModal();">
        <div class="wls-modal-panel" style="max-width:600px;">
            <div class="wls-modal-head">
                <h3><i class="fas fa-stethoscope" style="color:var(--wls-accent-text);"></i> <?= wls_e($t['health_check']) ?></h3>
                <button type="button" class="wls-modal-close" aria-label="<?= wls_e($t['close']) ?>" onclick="closeHealthModal()"><i class="fas fa-times"></i></button>
            </div>
            <div class="wls-modal-body" id="healthModalBody">
                <div class="wls-skeleton" style="height:40px;margin-bottom:10px;"></div>
                <div class="wls-skeleton" style="height:40px;margin-bottom:10px;"></div>
                <div class="wls-skeleton" style="height:40px;"></div>
            </div>
            <div class="wls-modal-foot">
                <button type="button" class="wls-btn wls-btn-secondary" onclick="closeHealthModal()"><?= wls_e($t['close']) ?></button>
                <button type="button" class="wls-btn wls-btn-primary" id="btnRunHealth" onclick="runHealthCheck()">
                    <i class="fas fa-sync-alt"></i> <?= wls_e($t['retest']) ?>
                </button>
            </div>
        </div>
    </div>

    <!-- Luxury Add Funds Modal -->
    <div class="wls-modal-backdrop" id="addFundsModal" role="dialog" aria-modal="true" onclick="if(event.target===this) closeAddFundsModal();">
        <div class="wls-modal-panel">
            <div class="wls-modal-head">
                <h3><i class="fas fa-wallet" style="color:var(--wls-emerald);"></i> <?= wls_e($t['add_funds']) ?></h3>
                <button type="button" class="wls-modal-close" aria-label="<?= wls_e($t['close']) ?>" onclick="closeAddFundsModal()"><i class="fas fa-times"></i></button>
            </div>
            <div class="wls-modal-body">
                <div id="addFundsStatus" style="margin-bottom:12px;"></div>
                <div class="wls-quick-amounts">
                    <button type="button" class="wls-btn wls-btn-secondary wls-btn-sm wls-tabular" onclick="$('#addFundsAmount').val(50)">$50</button>
                    <button type="button" class="wls-btn wls-btn-secondary wls-btn-sm wls-tabular" onclick="$('#addFundsAmount').val(100)">$100</button>
                    <button type="button" class="wls-btn wls-btn-secondary wls-btn-sm wls-tabular" onclick="$('#addFundsAmount').val(250)">$250</button>
                    <button type="button" class="wls-btn wls-btn-secondary wls-btn-sm wls-tabular" onclick="$('#addFundsAmount').val(500)">$500</button>
                </div>
                <div class="wls-form-group">
                    <label for="addFundsAmount"><?= wls_e($t['amount']) ?> <small id="addFundsLimits" style="color:var(--wls-text-muted);font-weight:400;"></small></label>
                    <input type="number" id="addFundsAmount" step="0.01" min="1" placeholder="50.00" class="wls-tabular">
                </div>
                <div class="wls-form-group">
                    <label for="addFundsGateway"><?= wls_e($t['payment_method']) ?></label>
                    <select id="addFundsGateway">
                        <option value=""><?= wls_e($t['loading']) ?></option>
                    </select>
                </div>
            </div>
            <div class="wls-modal-foot">
                <button type="button" class="wls-btn wls-btn-secondary" onclick="closeAddFundsModal()"><?= wls_e($t['cancel']) ?></button>
                <button type="button" class="wls-btn wls-btn-success" id="btnSubmitAddFunds" onclick="submitAddFunds()">
                    <i class="fas fa-check"></i> <?= wls_e($t['create_invoice']) ?>
                </button>
            </div>
        </div>
    </div>

<script>
var dashLang = <?= json_encode($t, JSON_UNESCAPED_UNICODE) ?>;
var isTrDash = <?= $lang === 'tr' ? 'true' : 'false' ?>;
var addFundsConfig = { min: 1, max: 1000, loaded: false };

function openAddFundsModal(prefillAmount) {
    if (prefillAmount && parseFloat(prefillAmount) > 0) {
        $("#addFundsAmount").val(parseFloat(prefillAmount).toFixed(2));
    }
    $("#addFundsStatus").empty();
    $("#addFundsModal").addClass("open");
    if (!addFundsConfig.loaded) {
        $("#addFundsGateway").html('<option value="">' + wlsEsc(dashLang.loading) + '</option>');
        $.post("ajax/addfunds.php", {action: "info"}, function(d) {
            if (d && d.status === "success") {
                addFundsConfig.min = parseFloat(d.min_amount) || 1;
                addFundsConfig.max = parseFloat(d.max_amount) || 1000;
                addFundsConfig.loaded = true;
                $("#addFundsAmount").attr("min", addFundsConfig.min).attr("max", addFundsConfig.max);
                $("#addFundsLimits").text("(" + dashLang.limits_label + ": " + addFundsConfig.min + " - " + addFundsConfig.max + ")");
                var opts = "";
                (d.gateways || []).forEach(function(g) {
                    opts += '<option value="' + wlsEsc(g.id) + '">' + wlsEsc(g.name) + '</option>';
                });
                $("#addFundsGateway").html(opts || '<option value="">-</option>');
            } else {
                $("#addFundsStatus").html('<div class="wls-alert wls-alert-error" style="margin-bottom:0;">' + wlsEsc((d && d.message) || (isTrDash ? 'Hata' : 'Error')) + '</div>');
            }
        }, "json").fail(function() {
            $("#addFundsStatus").html('<div class="wls-alert wls-alert-error" style="margin-bottom:0;">' + (isTrDash ? 'Bağlantı hatası' : 'Connection error') + '</div>');
        });
    }
}

function closeAddFundsModal() {
    $("#addFundsModal").removeClass("open");
}

function submitAddFunds() {
    var amt = parseFloat($("#addFundsAmount").val());
    var gw = $("#addFundsGateway").val();
    if (isNaN(amt) || amt < addFundsConfig.min || amt > addFundsConfig.max) {
        $("#addFundsStatus").html('<div class="wls-alert wls-alert-error" style="margin-bottom:0;">' + wlsEsc(dashLang.limits_label) + ': ' + addFundsConfig.min + ' - ' + addFundsConfig.max + '</div>');
        return;
    }
    if (!gw) return;

    var $btn = $("#btnSubmitAddFunds");
    $btn.prop("disabled", true).html('<i class="fas fa-spinner fa-spin"></i>');
    $("#addFundsStatus").empty();

    $.post("ajax/addfunds.php", {action: "create", amount: amt, gateway: gw}, function(d) {
        $btn.prop("disabled", false).html('<i class="fas fa-check"></i> ' + wlsEsc(dashLang.create_invoice));
        if (d && d.status === "success") {
            var msg = '<div class="wls-alert wls-alert-success" style="margin-bottom:0;flex-direction:column;align-items:flex-start;gap:6px;">';
            msg += '<div>' + wlsEsc(dashLang.add_funds_created) + (d.invoice_id ? ' (#' + wlsEsc(d.invoice_id) + ')' : '') + '</div>';
            if (d.invoice_url && /^https?:\/\//i.test(d.invoice_url)) {
                msg += '<a href="' + wlsEsc(d.invoice_url) + '" target="_blank" rel="noopener noreferrer" style="color:var(--wls-accent-text);text-decoration:underline;">' + wlsEsc(dashLang.open_invoice) + ' &rarr;</a>';
            }
            msg += '</div>';
            $("#addFundsStatus").html(msg);
            if (window.wlsToast) wlsToast(dashLang.add_funds_created, 'success');
        } else {
            $("#addFundsStatus").html('<div class="wls-alert wls-alert-error" style="margin-bottom:0;">' + wlsEsc((d && d.message) || (isTrDash ? 'Hata' : 'Error')) + '</div>');
        }
    }, "json").fail(function() {
        $btn.prop("disabled", false).html('<i class="fas fa-check"></i> ' + wlsEsc(dashLang.create_invoice));
        $("#addFundsStatus").html('<div class="wls-alert wls-alert-error" style="margin-bottom:0;">' + (isTrDash ? 'Bağlantı hatası' : 'Connection error') + '</div>');
    });
}

function openHealthModal() {
    $("#healthModal").addClass("open");
    runHealthCheck();
}

function closeHealthModal() {
    $("#healthModal").removeClass("open");
}

function runHealthCheck() {
    var $btn = $("#btnRunHealth").prop("disabled", true);
    $("#healthModalBody").html('<div class="wls-skeleton" style="height:42px;margin-bottom:10px;"></div><div class="wls-skeleton" style="height:42px;margin-bottom:10px;"></div><div class="wls-skeleton" style="height:42px;"></div>');
    $.post("ajax/health_check.php", {}, function(d) {
        $btn.prop("disabled", false);
        if (!d || d.status !== "success") {
            $("#healthModalBody").html('<div class="wls-alert wls-alert-error">' + (isTrDash ? 'Sistem sağlık taraması başarısız' : 'Health check failed') + '</div>');
            return;
        }
        var html = '<div style="display:flex;flex-direction:column;gap:10px;">';
        (d.checks || []).forEach(function(c) {
            var bc = c.status === 'ok' ? 'wls-badge-success' : (c.status === 'warn' ? 'wls-badge-warning' : 'wls-badge-danger');
            var lbl = c.status === 'ok' ? (isTrDash ? 'TAMAM' : 'OK') : (c.status === 'warn' ? (isTrDash ? 'UYARI' : 'WARN') : (isTrDash ? 'HATA' : 'ERROR'));
            html += '<div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;padding:12px 14px;border-radius:10px;background:var(--wls-surface-2);border:1px solid var(--wls-border);">'
                + '<div style="min-width:0;"><div style="font-weight:600;font-size:0.86rem;color:var(--wls-text);">' + wlsEsc(c.label) + '</div>'
                + '<div style="font-size:0.78rem;color:var(--wls-text-muted);margin-top:3px;">' + wlsEsc(c.detail) + '</div></div>'
                + '<span class="wls-badge ' + bc + '">' + lbl + '</span></div>';
        });
        html += '<div style="font-size:0.74rem;color:var(--wls-text-muted);text-align:right;" class="wls-tabular">' + wlsEsc(d.checked_at || '') + '</div></div>';
        $("#healthModalBody").html(html);

        var badge = $("#infraHealthBadge");
        if (d.overall === 'error') {
            badge.attr('class', 'wls-badge wls-badge-danger').html('<span class="wls-dot"></span> ' + (isTrDash ? 'Hata' : 'Error'));
        } else if (d.overall === 'warn') {
            badge.attr('class', 'wls-badge wls-badge-warning').html('<span class="wls-dot"></span> ' + (isTrDash ? 'Uyarı' : 'Warn'));
        } else {
            badge.attr('class', 'wls-badge wls-badge-success').html('<span class="wls-dot"></span> ' + wlsEsc(dashLang.stable));
        }
    }, "json").fail(function() {
        $btn.prop("disabled", false);
        $("#healthModalBody").html('<div class="wls-alert wls-alert-error">' + (isTrDash ? 'Bağlantı hatası' : 'Connection error') + '</div>');
    });
}

$(document).keyup(function(e) { if (e.key === "Escape") { closeAddFundsModal(); closeHealthModal(); } });

$(document).ready(function() {
    var qsAddFunds = new URLSearchParams(window.location.search).get('add_funds');
    if (qsAddFunds && parseFloat(qsAddFunds) > 0) {
        openAddFundsModal(qsAddFunds);
    }
    $.post("ajax/get_stats.php", {}, function(data) {
        if (data && data.status == "success") {
            $("#stats-wls-active").text(data.wls_active || 0);
            $("#stats-whmcs-active").text(data.whmcs_active || 0);
            $("#stats-credit").text(data.credit || "0.00");
            $("#stats-debt").text(data.debt || "0.00");
            $("#stats-tickets").text(data.tickets || 0);
            if (data.low_balance_alert) {
                $("#lowBalanceAlertText").text(
                    dashLang.low_bal_msg + " (" + (data.credit || "") + " < " + Number(data.low_balance_threshold || 0).toFixed(2) + " " + (data.currency || "USD") + ")"
                );
                $("#lowBalanceAlert").css("display", "flex");
                $("#stats-credit").css("color", "var(--wls-rose)");
            }
        } else {
            $("[id^=stats-]").text("!");
            if (typeof window.wlsToast === "function" && data && data.message) {
                window.wlsToast(data.message, "error");
            }
        }
    }, "json").fail(function() { $("[id^=stats-]").text("!"); });

    var wlsShortfallAmount = 0;

    window.openTopupShortfall = function() {
        openAddFundsModal();
        if (wlsShortfallAmount > 0) {
            $("#addFundsAmount").val(Math.ceil(wlsShortfallAmount));
        }
    };

    window.payWlsInvoiceWithCredit = function(invId, btn) {
        if (!confirm(isTrDash ? ('WLS Fatura #' + invId + ' bayi kredinizle hemen ödensin mi?') : ('Pay WLS Invoice #' + invId + ' immediately from your wallet credit?'))) return;
        var $b = $(btn).prop("disabled", true);
        $.post("ajax/billing_actions.php", {action: "pay_with_credit", invoice_id: invId}, function(d) {
            if (d && d.status === "success") {
                if (typeof window.wlsToast === "function") window.wlsToast(d.message || (isTrDash ? "Ödendi!" : "Paid!"), "success");
                loadDashboardInvoices();
                loadRunwayForecast();
            } else {
                $b.prop("disabled", false);
                if (typeof window.wlsToast === "function") window.wlsToast((d && d.message) || (isTrDash ? "Ödeme başarısız" : "Payment failed"), "error");
            }
        }, "json").fail(function() {
            $b.prop("disabled", false);
            if (typeof window.wlsToast === "function") window.wlsToast(isTrDash ? "Bağlantı hatası" : "Connection error", "error");
        });
    };

    window.shareWlsPayLink = function(invId, btn) {
        var $b = $(btn).prop("disabled", true);
        $.post("ajax/billing_actions.php", {action: "create_pay_link", invoice_id: invId, ttl_minutes: 1440}, function(d) {
            $b.prop("disabled", false);
            if (d && d.status === "success" && d.pay_url) {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(d.pay_url);
                }
                if (typeof window.wlsToast === "function") {
                    window.wlsToast((isTrDash ? '24 saatlik ödeme linki kopyalandı: ' : '24h Pay-Link copied: ') + d.pay_url, "success");
                } else {
                    prompt(isTrDash ? "Ödeme Linki (24 saat):" : "Pay Link (24h):", d.pay_url);
                }
            } else {
                if (typeof window.wlsToast === "function") window.wlsToast((d && d.message) || (isTrDash ? "Ödeme linki oluşturulamadı" : "Could not create pay link"), "error");
            }
        }, "json").fail(function() {
            $b.prop("disabled", false);
        });
    };

    function loadRunwayForecast() {
        $.post("ajax/billing_actions.php", {action: "runway_forecast"}, function(d) {
            if (!d || d.status !== "success") return;
            var cur = d.currency || 'USD';
            $("#rwUnpaid").html(Number(d.unpaid_total || 0).toFixed(2) + ' <small>' + wlsEsc(cur) + ' (' + (d.unpaid_count || 0) + ')</small>')
                .css("color", (d.unpaid_total > 0) ? "var(--wls-rose)" : "var(--wls-emerald)");
            $("#rwDue7").html(Number(d.due_7d || 0).toFixed(2) + ' <small>' + wlsEsc(cur) + ' (' + (d.cnt_7d || 0) + ')</small>');
            $("#rwDue14").html(Number(d.due_14d || 0).toFixed(2) + ' <small>' + wlsEsc(cur) + ' (' + (d.cnt_14d || 0) + ')</small>');
            $("#rwDue30").html(Number(d.due_30d || 0).toFixed(2) + ' <small>' + wlsEsc(cur) + ' (' + (d.cnt_30d || 0) + ')</small>');

            var days = Number(d.runway_days || 0);
            var $rb = $("#runwayDaysBadge");
            if (days >= 90) {
                $rb.attr("class", "wls-badge wls-badge-success wls-tabular").text(isTrDash ? 'Runway: 90+ gün' : 'Runway: 90+ days');
            } else if (days >= 14) {
                $rb.attr("class", "wls-badge wls-badge-info wls-tabular").text((isTrDash ? 'Runway: ' : 'Runway: ') + days + (isTrDash ? ' gün' : ' days'));
            } else {
                $rb.attr("class", "wls-badge wls-badge-danger wls-tabular").text((isTrDash ? 'Kritik Runway: ' : 'Critical Runway: ') + days + (isTrDash ? ' gün' : ' days'));
            }

            wlsShortfallAmount = Number(d.shortfall_30d || d.shortfall_14d || 0);
            if (wlsShortfallAmount > 0) {
                $("#btnTopupShortfallTxt").text((isTrDash ? 'Eksik Yükle: +' : 'Top Up Shortfall: +') + Math.ceil(wlsShortfallAmount) + ' ' + cur);
                $("#btnTopupShortfall").show();
            } else {
                $("#btnTopupShortfall").hide();
            }
        }, "json");
    }

    function loadDashboardInvoices() {
        $.post("ajax/get_invoices.php", {}, function(data) {
            if (data && data.status == "success" && data.invoices && data.invoices.length > 0) {
                var baseUrl = (data.endpoint_url && /^https?:\/\//i.test(data.endpoint_url)) ? data.endpoint_url.replace(/\/+$/, '') : '';
                var h = "<div class='table-responsive'><table class='wls-table'><thead><tr><th>#</th><th>" + wlsEsc(dashLang.th_amount) + "</th><th>" + wlsEsc(dashLang.th_status) + "</th><th>" + wlsEsc(dashLang.th_date) + "</th><th style='text-align:right;'>" + (isTrDash ? "İşlem" : "Actions") + "</th></tr></thead><tbody>";
                data.invoices.forEach(function(i) {
                    var safeId = encodeURIComponent(String(i.id || ''));
                    var numId = String(i.id || '').replace(/[^0-9]/g, '');
                    var link = baseUrl ? (baseUrl + "/clientarea/invoice/" + safeId + "/") : "#";
                    var pdfLink = "ajax/invoice_pdf.php?id=" + safeId;
                    var isUnpaid = String(i.status || '').toLowerCase() === 'unpaid';
                    var sc = !isUnpaid ? "wls-badge-success" : "wls-badge-danger";
                    var acts = "<div style='display:inline-flex;gap:5px;flex-wrap:wrap;justify-content:flex-end;'>";
                    if (isUnpaid && numId) {
                        acts += "<button type='button' class='wls-btn wls-btn-success wls-btn-sm' style='padding:4px 8px;font-size:0.72rem;' onclick='payWlsInvoiceWithCredit(\"" + wlsEsc(numId) + "\", this)' title='" + (isTrDash ? "Bayi Kredisiyle Öde" : "Pay with Wallet Credit") + "'><i class='fas fa-wallet'></i> " + (isTrDash ? "Öde" : "Pay") + "</button>";
                        acts += "<button type='button' class='wls-btn wls-btn-secondary wls-btn-sm' style='padding:4px 8px;font-size:0.72rem;' onclick='shareWlsPayLink(\"" + wlsEsc(numId) + "\", this)' title='" + (isTrDash ? "24 Saatlik Ödeme Linki Oluştur" : "Create 24h Share Pay-Link") + "'><i class='fas fa-share-alt'></i></button>";
                    }
                    acts += "<a href='" + wlsEsc(pdfLink) + "' class='wls-pdf-btn' title='<?= $lang === 'tr' ? 'PDF İndir' : 'Download PDF' ?>'><i class='fas fa-file-pdf'></i> PDF</a>";
                    acts += "</div>";
                    h += "<tr><td class='wls-tabular'><a href='" + wlsEsc(link) + "' target='_blank' rel='noopener noreferrer' style='font-weight:600;'>#" + wlsEsc(i.id) + "</a></td><td class='wls-tabular' style='font-weight:600;'>" + wlsEsc(i.total) + "</td><td><span class='wls-badge " + sc + "'>" + wlsEsc(i.status) + "</span></td><td class='wls-tabular' style='color:var(--wls-text-secondary);'>" + wlsEsc(i.date) + "</td><td style='text-align:right;'>" + acts + "</td></tr>";
                });
                $("#recent-invoices").html(h + "</tbody></table></div>");
            } else {
                $("#recent-invoices").html("<div class='wls-empty-state'>" + wlsEsc(dashLang.no_invoices) + "</div>");
            }
        }, "json").fail(function() {
            $("#recent-invoices").html("<div class='wls-empty-state'>" + wlsEsc(dashLang.no_invoices) + "</div>");
        });
    }

    loadRunwayForecast();
    loadDashboardInvoices();

    $.post("ajax/get_logs.php", {}, function(data) {
        if (data && data.status == "success" && data.logs && data.logs.length) {
            var h = "<div class='table-responsive'><table class='wls-table'><thead><tr><th>" + wlsEsc(dashLang.th_date) + "</th><th>" + wlsEsc(dashLang.th_activity) + "</th></tr></thead><tbody>";
            data.logs.forEach(function(l) {
                h += "<tr><td class='wls-tabular' style='white-space:nowrap;color:var(--wls-text-secondary);'>" + wlsEsc(l.date) + "</td><td>" + wlsEsc(l.description) + "</td></tr>";
            });
            $("#sync-logs").html(h + "</tbody></table></div>");
        } else {
            $("#sync-logs").html("<div class='wls-empty-state'>" + wlsEsc(dashLang.no_logs) + "</div>");
        }
    }, "json").fail(function() {
        $("#sync-logs").html("<div class='wls-empty-state'>" + wlsEsc(dashLang.no_logs) + "</div>");
    });

    $.post("ajax/tickets.php", {action: "list"}, function(data) {
        if (data && data.status == "success" && data.data && data.data.tickets && data.data.tickets.length > 0) {
            var tickets = data.data.tickets.slice(0, 5);
            var h = "<div class='table-responsive'><table class='wls-table'><thead><tr><th>#</th><th>" + wlsEsc(dashLang.th_subject) + "</th><th>" + wlsEsc(dashLang.th_status) + "</th><th>" + wlsEsc(dashLang.th_date) + "</th></tr></thead><tbody>";
            tickets.forEach(function(t) {
                var sc = t.status == "Open" ? "wls-badge-warning" : (t.status == "Answered" ? "wls-badge-success" : "wls-badge-info");
                h += "<tr class='js-ticket-row' style='cursor:pointer;' data-ticket-id='" + wlsEsc(t.ticket_number) + "'>";
                h += "<td class='wls-tabular'><strong>#" + wlsEsc(t.ticket_number) + "</strong></td><td>" + wlsEsc(t.subject) + "</td><td><span class='wls-badge " + sc + "'>" + wlsEsc(t.status) + "</span></td><td class='wls-tabular' style='color:var(--wls-text-secondary);'>" + wlsEsc(t.date) + "</td></tr>";
            });
            $("#recent-tickets").html(h + "</tbody></table></div>");
            $("#recent-tickets").off("click", ".js-ticket-row").on("click", ".js-ticket-row", function() {
                window.location.href = "tickets.php?lang=<?= wls_e($lang) ?>&id=" + encodeURIComponent($(this).attr("data-ticket-id") || "");
            });
        } else {
            $("#recent-tickets").html("<div class='wls-empty-state'>" + wlsEsc(dashLang.no_tickets) + "</div>");
        }
    }, "json").fail(function() {
        $("#recent-tickets").html("<div class='wls-empty-state'>" + wlsEsc(dashLang.no_tickets) + "</div>");
    });
});
</script>
</body>
</html>
