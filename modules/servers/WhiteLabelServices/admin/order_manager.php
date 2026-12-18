<?php

require_once __DIR__ . '/includes/wls_bootstrap.php';

$whmcsRoot = wls_find_whmcs_root_dir(__DIR__);
if ($whmcsRoot === null || !is_file($whmcsRoot . DIRECTORY_SEPARATOR . 'init.php')) {
    die('WHMCS init.php not found');
}
require $whmcsRoot . DIRECTORY_SEPARATOR . 'init.php';

wls_redirect_if_not_admin_session('client_home');

require_once __DIR__ . '/includes/layout.php';

$lang = wls_resolve_lang(true);

$t = [
    'kicker' => $lang === 'tr' ? 'Sipariş & Otomasyon Eşleştirme' : 'Order & Automation Matching',
    'title' => 'Order Manager',
    'subtitle' => $lang === 'tr' ? 'WHMCS hizmetleri ile WLS Portal karşılıklarını, canlı API bağlantısını ve otomasyon sağlığını tek ekrandan yönetin.' : 'Match WHMCS services with live WLS Portal counterparts, monitor API health, and trigger automation syncs.',
    'refresh' => $lang === 'tr' ? 'Canlı Yenile' : 'Live Refresh',
    'api_connected' => $lang === 'tr' ? 'WLS API Bağlı' : 'WLS API Connected',
    'api_disconnected' => $lang === 'tr' ? 'WLS API Hatası' : 'WLS API Error',
    'kpi_total' => $lang === 'tr' ? 'WHMCS / WLS Hizmetler' : 'WHMCS / WLS Services',
    'kpi_synced' => $lang === 'tr' ? 'Eşleşmiş & Sağlıklı' : 'Matched & Healthy',
    'kpi_prov' => $lang === 'tr' ? 'Kurulum / Kuyrukta' : 'Provisioning / Queue',
    'kpi_issues' => $lang === 'tr' ? 'Uyuşmazlık / Bağlantısız' : 'Mismatches / Unlinked',
    'tab_whmcs' => $lang === 'tr' ? 'WHMCS ↔ WLS Hizmetleri' : 'WHMCS ↔ WLS Services',
    'tab_orphans' => $lang === 'tr' ? 'Eşleşmemiş WLS Servisleri' : 'Unmatched WLS Services',
    'f_all' => $lang === 'tr' ? 'Tümü' : 'All',
    'f_synced' => $lang === 'tr' ? 'Sağlıklı' : 'Healthy',
    'f_provisioning' => $lang === 'tr' ? 'Kurulumda' : 'Provisioning',
    'f_mismatch' => $lang === 'tr' ? 'Uyuşmazlık' : 'Mismatch',
    'f_unlinked' => $lang === 'tr' ? 'Bağlantısız' : 'Unlinked',
    'f_renewal' => $lang === 'tr' ? 'Yenileme Riski' : 'Renewal Risk',
    'search_ph' => $lang === 'tr' ? 'Domain, IP, müşteri, WHMCS # veya WLS # ara...' : 'Search domain, IP, client, WHMCS # or WLS #...',
    'th_whmcs' => $lang === 'tr' ? 'WHMCS Hizmeti & Sipariş' : 'WHMCS Service & Order',
    'th_wls' => $lang === 'tr' ? 'WLS Karşılığı (Canlı API)' : 'WLS Counterpart (Live API)',
    'th_vm' => $lang === 'tr' ? 'VM & Ağ Durumu' : 'VM & Network',
    'th_auto' => $lang === 'tr' ? 'Otomasyon & Bağlantı' : 'Automation & Link',
    'th_actions' => $lang === 'tr' ? 'İşlemler' : 'Actions',
    'inspect' => $lang === 'tr' ? 'İncele' : 'Inspect',
    'sync' => $lang === 'tr' ? 'Senkronla' : 'Sync',
    'check' => $lang === 'tr' ? 'Kontrol Et' : 'Check',
    'link' => $lang === 'tr' ? 'Bağla' : 'Link',
    'unlink' => $lang === 'tr' ? 'Ayır' : 'Detach',
    'unlink_title' => $lang === 'tr' ? 'WLS Entegrasyonundan Ayır' : 'Detach from WLS Integration',
    'unlink_desc' => $lang === 'tr'
        ? 'Bu işlem WHMCS hizmeti ile WLS servisi arasındaki eşleştirmeyi ve otomatik senkron/kuyruk bağlantısını kaldırır. Canlı WLS sunucusuna, verilere veya WHMCS faturalarına dokunulmaz. İsterseniz daha sonra tekrar bağlayabilirsiniz.'
        : 'This removes the mapping and automation/queue sync between this WHMCS service and WLS. The live WLS server, data, and WHMCS invoices remain untouched. You can re-link it anytime later.',
    'unlink_confirm_btn' => $lang === 'tr' ? 'Evet, Hizmeti Ayır' : 'Yes, Detach Service',
    'close' => $lang === 'tr' ? 'Kapat' : 'Close',
    'save_link' => $lang === 'tr' ? 'Bağla ve Senkronla' : 'Link & Sync',
    'modal_inspect' => $lang === 'tr' ? 'Hizmet Eşleştirme & Otomasyon Detayı' : 'Service Matching & Automation Details',
    'modal_link' => $lang === 'tr' ? 'WHMCS Hizmetini WLS Servisine Bağla' : 'Link WHMCS Service to WLS Service',
    'col_whmcs_side' => $lang === 'tr' ? 'WHMCS Tarafı' : 'WHMCS Side',
    'col_wls_side' => $lang === 'tr' ? 'WLS Portal & VM Tarafı' : 'WLS Portal & VM Side',
    'col_diag' => $lang === 'tr' ? 'Otomasyon & Kuyruk Teşhisi' : 'Automation & Queue Diagnostics',
    'no_items' => $lang === 'tr' ? 'Filtreye uyan hizmet bulunamadı.' : 'No services match your filter.',
    'no_orphans' => $lang === 'tr' ? 'Harika! WLS Portal\'daki tüm servisler WHMCS ile eşleşmiş durumda.' : 'All WLS Portal services are matched with WHMCS.',
    'orphan_notice' => $lang === 'tr' ? 'Aşağıdaki servisler WLS Portal hesabınızda bulunuyor ancak hiçbir WHMCS hizmetine bağlı değil. Dilerseniz WHMCS tablosundan "Bağla" ile eşleştirebilirsiniz.' : 'The services below exist in your WLS Portal account but are not linked to any WHMCS service. You can link them from the WHMCS Services tab.',
    'st_synced' => $lang === 'tr' ? 'Eşleşmiş' : 'Matched',
    'st_closed' => $lang === 'tr' ? 'Kapalı' : 'Closed',
    'st_provisioning' => $lang === 'tr' ? 'Kurulumda' : 'Provisioning',
    'st_mismatch' => $lang === 'tr' ? 'Uyuşmazlık' : 'Mismatch',
    'st_unlinked' => $lang === 'tr' ? 'Bağlantı Yok' : 'Unlinked',
    'iss_unpaid' => $lang === 'tr' ? 'Sipariş faturası ödenmedi' : 'Order invoice unpaid',
    'iss_no_link' => $lang === 'tr' ? 'WLS servis ID eşleşmemiş' : 'No WLS service ID linked',
    'iss_missing_portal' => $lang === 'tr' ? 'WLS API listesinde bulunamadı' : 'Not found in WLS API list',
    'iss_awaiting' => $lang === 'tr' ? 'Aktivasyon bekleniyor' : 'Awaiting activation',
    'iss_vm_not_ready' => $lang === 'tr' ? 'VM hazır / built değil' : 'VM not ready / built',
    'iss_mq_err' => $lang === 'tr' ? 'WHMCS Modül Kuyruğu hatası' : 'WHMCS Module Queue error',
    'select_portal_svc' => $lang === 'tr' ? 'Eşleşmemiş WLS Servisinden Seç (Opsiyonel)' : 'Pick an Unmatched WLS Service (Optional)',
    'manual_wls_id' => $lang === 'tr' ? 'veya WLS Service ID Girin' : 'or Enter WLS Service ID',
    'confirm_unlink' => $lang === 'tr' ? 'Bu WHMCS hizmetinin WLS bağlantısı kesilsin mi? (Canlı sunucuya dokunulmaz)' : 'Unlink this WHMCS service from WLS? (Live server will not be touched)',
    'active_whmcs' => $lang === 'tr' ? 'Aktif WHMCS' : 'Active WHMCS',
    'orphan_count' => $lang === 'tr' ? 'Eşleşmemiş WLS' : 'Orphan WLS',
    'open_whmcs' => $lang === 'tr' ? 'WHMCS\'te Aç' : 'Open in WHMCS',
    'btn_trigger_create' => $lang === 'tr' ? 'WLS Siparişini Tetikle' : 'Trigger WLS Order',
    'btn_renew_wls' => $lang === 'tr' ? 'WLS\'te Yenile' : 'Renew on WLS',
    'btn_reconcile' => $lang === 'tr' ? 'Durumu Eşitle' : 'Align Power State',
    'confirm_create' => $lang === 'tr' ? 'Bu hizmet için WLS Portal üzerinde yeni sunucu siparişi oluşturulsun mu? (Bakiye düşer)' : 'Create a live WLS server order for this WHMCS service now? (Deducts wallet balance)',
    'confirm_renew' => $lang === 'tr' ? 'Bu servis için WLS Portal üzerinden yenileme isteği (/renew) gönderilsin mi?' : 'Submit a live renewal request (/renew) to WLS Portal for this service?',
    'confirm_reconcile' => $lang === 'tr' ? 'WLS VM güç durumu WHMCS hizmet durumuna (Active=Start / Suspended=Stop) göre hizalansın mı?' : 'Align live WLS VM power state to match WHMCS status (Active=Start / Suspended=Stop)?',
    'audit_title' => $lang === 'tr' ? 'Sunucu İşlem Geçmişi (Son 12)' : 'Service Action History (Last 12)',
    'audit_empty' => $lang === 'tr' ? 'Bu hizmet için henüz kayıtlı işlem geçmişi yok.' : 'No recorded actions for this service yet.',
    'iss_due_soon' => $lang === 'tr' ? 'WLS bitişine kalan gün: ' : 'WLS days remaining: ',
    'iss_due_drift' => $lang === 'tr' ? 'WHMCS ↔ WLS tarih sapması (gün): ' : 'WHMCS ↔ WLS due date drift (days): ',
    'bulk_selected' => $lang === 'tr' ? 'seçili' : 'selected',
    'bulk_sync' => $lang === 'tr' ? 'Toplu Senkronla' : 'Bulk Sync',
    'bulk_reconcile' => $lang === 'tr' ? 'Toplu Güç Eşitle' : 'Bulk Reconcile',
    'bulk_clear' => $lang === 'tr' ? 'Seçimi Temizle' : 'Clear',
    'confirm_bulk_reconcile' => $lang === 'tr' ? 'Seçili tüm hizmetlerin WLS VM güç durumu WHMCS durumuna (Active=Start / Suspended=Stop) göre topluca hizalansın mı?' : 'Align live WLS VM power state for all selected services to match their WHMCS status?',
    'btn_sync_cycle' => $lang === 'tr' ? 'Döngüyü Eşitle' : 'Sync Cycle',
    'confirm_sync_cycle' => $lang === 'tr' ? 'WLS Portal fatura döngüsü WHMCS hizmetinin mevcut döngüsüne göre güncellensin mi?' : 'Update WLS Portal billing cycle to match this WHMCS service cycle?',
    'import_btn' => $lang === 'tr' ? 'WHMCS\'e Aktar' : 'Import to WHMCS',
    'cancel_orphan_btn' => $lang === 'tr' ? 'WLS\'te İptal' : 'Cancel on WLS',
    'import_modal_title' => $lang === 'tr' ? 'Eşleşmemiş WLS Servisini WHMCS\'e Aktar' : 'Import Orphan WLS Service into WHMCS',
    'import_client' => $lang === 'tr' ? 'WHMCS Müşterisi' : 'WHMCS Client',
    'import_product' => $lang === 'tr' ? 'WLS Ürün Paketi' : 'WLS Product Package',
    'import_domain' => $lang === 'tr' ? 'Hostname / Domain' : 'Hostname / Domain',
    'import_amount' => $lang === 'tr' ? 'Satış Tutarı' : 'Recurring Amount',
    'import_cycle' => $lang === 'tr' ? 'Fatura Döngüsü' : 'Billing Cycle',
    'import_due' => $lang === 'tr' ? 'Sonraki Bitiş Tarihi' : 'Next Due Date',
    'import_save' => $lang === 'tr' ? 'WHMCS Hizmeti Oluştur & Bağla' : 'Create WHMCS Service & Link',
    'confirm_cancel_orphan' => $lang === 'tr' ? 'DİKKAT: Bu eşleşmemiş WLS servisi (#ID) için WLS Portal üzerinden dönem sonu iptal talebi gönderilecek. Devam edilsin mi?' : 'WARNING: Submit an end-of-period cancellation request on WLS Portal for orphan service #ID?',
    'metrics_btn' => $lang === 'tr' ? 'Grafikler' : 'Graphs',
    'metrics_title' => $lang === 'tr' ? 'Canlı VM Performans Grafikleri' : 'Live VM Performance Graphs',
    'metrics_tf_hour' => $lang === 'tr' ? '1 Saat' : '1H',
    'metrics_tf_day' => $lang === 'tr' ? '24 Saat' : '24H',
    'metrics_tf_week' => $lang === 'tr' ? '7 Gün' : '7D',
    'metrics_tf_month' => $lang === 'tr' ? '30 Gün' : '30D',
    'metrics_tf_year' => $lang === 'tr' ? '1 Yıl' : '1Y',
    'metrics_cf_avg' => $lang === 'tr' ? 'Ortalama' : 'Avg',
    'metrics_cf_max' => $lang === 'tr' ? 'Tepe' : 'Peak',
    'metrics_auto' => $lang === 'tr' ? 'Oto 30sn' : 'Auto 30s',
    'snap_btn' => $lang === 'tr' ? 'Snapshot' : 'Snapshots',
    'snap_title' => $lang === 'tr' ? 'VM Snapshot Yönetimi' : 'VM Snapshot Manager',
    'snap_create' => $lang === 'tr' ? 'Snapshot Oluştur' : 'Create Snapshot',
    'snap_restore' => $lang === 'tr' ? 'Geri Yükle' : 'Restore',
    'snap_delete' => $lang === 'tr' ? 'Sil' : 'Delete',
    'snap_empty' => $lang === 'tr' ? 'Bu VM için henüz snapshot oluşturulmamış.' : 'No snapshots exist for this VM yet.',
    'snap_no_perm' => $lang === 'tr' ? 'Proxmox müşteri rolünde VM.Snapshot yetkisi henüz aktif değil (Salt Okunur).' : 'Proxmox role does not have VM.Snapshot privilege yet (Read-Only).',
    'snap_confirm_restore' => $lang === 'tr' ? 'VM "%s" snapshot noktasına geri döndürülsün mü? Mevcut değişiklikler kaybolur.' : 'Restore VM to snapshot "%s"? Current changes will be lost.',
    'snap_confirm_delete' => $lang === 'tr' ? '"%s" snapshot kaydı kalıcı olarak silinsin mi?' : 'Permanently delete snapshot "%s"?',
];

$extraStyles = '
    .om-tabs {
        display: inline-flex;
        gap: 6px;
        padding: 5px;
        background: var(--wls-surface);
        border: 1px solid var(--wls-border);
        border-radius: 12px;
        margin-bottom: 18px;
        flex-wrap: wrap;
    }
    .om-tab {
        padding: 8px 15px;
        border-radius: 9px;
        border: 1px solid transparent;
        background: transparent;
        color: var(--wls-text-secondary);
        font-size: 0.84rem;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.15s ease;
    }
    .om-tab:hover { color: var(--wls-text); background: var(--wls-hover); }
    .om-tab.active {
        background: var(--wls-accent-soft);
        border-color: var(--wls-accent-border);
        color: var(--wls-accent-text);
    }
    .om-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 16px;
    }
    .om-pills { display: flex; gap: 6px; flex-wrap: wrap; }
    .om-pill-btn {
        padding: 6px 12px;
        border-radius: 999px;
        border: 1px solid var(--wls-border);
        background: var(--wls-surface-2);
        color: var(--wls-text-secondary);
        font-size: 0.78rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .om-pill-btn:hover, .om-pill-btn.active {
        background: var(--wls-accent-soft);
        border-color: var(--wls-accent-border);
        color: var(--wls-accent-text);
    }
    .om-sub { font-size: 0.76rem; color: var(--wls-text-muted); margin-top: 3px; }
    .om-kv-list { display: flex; flex-direction: column; gap: 9px; font-size: 0.83rem; }
    .om-kv-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        padding-bottom: 8px;
        border-bottom: 1px solid var(--wls-border);
    }
    .om-kv-row:last-child { border-bottom: none; padding-bottom: 0; }
    .om-kv-k { color: var(--wls-text-muted); font-weight: 500; }
    .om-kv-v { color: var(--wls-text); font-weight: 600; text-align: right; word-break: break-word; }
    .om-modal-wide { max-width: 780px; }
    .om-compare-box {
        background: var(--wls-surface-2);
        border: 1px solid var(--wls-border);
        border-radius: 12px;
        padding: 16px;
    }
    .om-compare-title {
        font-size: 0.78rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: var(--wls-accent-text);
        margin-bottom: 12px;
        display: flex;
        align-items: center;
        gap: 7px;
    }
';
?>
<!DOCTYPE html>
<html lang="<?= wls_e($lang) ?>">
<head>
    <?php wls_render_head('WLS ' . $t['title'], $extraStyles); ?>
</head>
<body>
    <?php wls_render_sidebar('order_manager', $lang); ?>

    <main class="wls-main">
        <div class="wls-page-header">
            <div>
                <div class="wls-page-kicker"><?= wls_e($t['kicker']) ?></div>
                <h1><i class="fas fa-exchange-alt"></i> <?= wls_e($t['title']) ?></h1>
            </div>
            <div class="wls-page-actions">
                <span class="wls-badge wls-badge-neutral" id="omApiStatus">
                    <i class="fas fa-spinner fa-spin"></i> API...
                </span>
                <button type="button" class="wls-btn wls-btn-primary" id="btnOmRefresh" onclick="loadOrderManager()">
                    <i class="fas fa-sync-alt"></i> <?= wls_e($t['refresh']) ?>
                </button>
            </div>
        </div>

        <div id="omApiErrorBox" style="display:none;" class="wls-alert wls-alert-error"></div>

        <?php wls_render_page_guide('order_manager', $lang); ?>

        <!-- 4-KPI Executive Strip -->
        <div class="wls-stat-grid">
            <div class="wls-stat-card">
                <div class="wls-stat-top">
                    <span class="wls-stat-label"><?= wls_e($t['kpi_total']) ?></span>
                    <span class="wls-badge wls-badge-info wls-tabular" id="kpiActiveWhmcs">-</span>
                </div>
                <div class="wls-stat-value" id="kpiTotal">-</div>
                <div class="wls-stat-sub wls-tabular" id="kpiTotalSub">WHMCS / WLS</div>
            </div>
            <div class="wls-stat-card">
                <div class="wls-stat-top">
                    <span class="wls-stat-label"><?= wls_e($t['kpi_synced']) ?></span>
                    <span class="wls-badge wls-badge-success"><span class="wls-dot"></span> OK</span>
                </div>
                <div class="wls-stat-value" style="color:var(--wls-emerald);" id="kpiSynced">-</div>
                <div class="wls-stat-sub"><?= wls_e($t['st_synced']) ?></div>
            </div>
            <div class="wls-stat-card">
                <div class="wls-stat-top">
                    <span class="wls-stat-label"><?= wls_e($t['kpi_prov']) ?></span>
                    <span class="wls-badge wls-badge-warning">Cron</span>
                </div>
                <div class="wls-stat-value" style="color:var(--wls-amber);" id="kpiProv">-</div>
                <div class="wls-stat-sub"><?= wls_e($t['st_provisioning']) ?></div>
            </div>
            <div class="wls-stat-card">
                <div class="wls-stat-top">
                    <span class="wls-stat-label"><?= wls_e($t['kpi_issues']) ?></span>
                    <span class="wls-badge wls-badge-danger wls-tabular" id="kpiOrphanBadge">-</span>
                </div>
                <div class="wls-stat-value" style="color:var(--wls-rose);" id="kpiIssues">-</div>
                <div class="wls-stat-sub" id="kpiIssuesSub">-</div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="om-tabs">
            <button type="button" class="om-tab active" data-om-tab="whmcs" onclick="switchOmTab('whmcs')">
                <i class="fas fa-exchange-alt"></i>
                <span><?= wls_e($t['tab_whmcs']) ?></span>
                <span class="wls-badge wls-badge-neutral wls-tabular" id="tabWhmcsCount">0</span>
            </button>
            <button type="button" class="om-tab" data-om-tab="orphans" onclick="switchOmTab('orphans')">
                <i class="fas fa-unlink"></i>
                <span><?= wls_e($t['tab_orphans']) ?></span>
                <span class="wls-badge wls-badge-warning wls-tabular" id="tabOrphanCount">0</span>
            </button>
        </div>

        <!-- TAB 1: WHMCS <-> WLS Services -->
        <div id="omPanelWhmcs" class="wls-card">
            <div class="om-toolbar">
                <div class="om-pills">
                    <button type="button" class="om-pill-btn active" data-filter="all" onclick="setOmFilter('all')"><?= wls_e($t['f_all']) ?></button>
                    <button type="button" class="om-pill-btn" data-filter="synced" onclick="setOmFilter('synced')"><?= wls_e($t['f_synced']) ?></button>
                    <button type="button" class="om-pill-btn" data-filter="provisioning" onclick="setOmFilter('provisioning')"><?= wls_e($t['f_provisioning']) ?></button>
                    <button type="button" class="om-pill-btn" data-filter="mismatch" onclick="setOmFilter('mismatch')"><?= wls_e($t['f_mismatch']) ?></button>
                    <button type="button" class="om-pill-btn" data-filter="unlinked" onclick="setOmFilter('unlinked')"><?= wls_e($t['f_unlinked']) ?></button>
                    <button type="button" class="om-pill-btn" data-filter="renewal" onclick="setOmFilter('renewal')"><?= wls_e($t['f_renewal']) ?> <span id="pillRenewalCount"></span></button>
                </div>
                <input type="text" id="omSearch" class="wls-input" style="max-width:290px;" placeholder="<?= wls_e($t['search_ph']) ?>" oninput="renderOmTable()">
            </div>

            <div id="omBulkBar" style="display:none;margin-bottom:14px;padding:10px 14px;border-radius:11px;background:var(--wls-accent-soft);border:1px solid var(--wls-accent-border);align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
                <div style="font-size:0.84rem;font-weight:700;color:var(--wls-accent-text);">
                    <i class="fas fa-check-square"></i> <span id="omBulkCount">0</span> <?= wls_e($t['bulk_selected']) ?>
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <button type="button" class="wls-btn wls-btn-primary wls-btn-sm" id="btnBulkSync" onclick="runBulkOmAction('bulk_sync', this)">
                        <i class="fas fa-sync"></i> <?= wls_e($t['bulk_sync']) ?>
                    </button>
                    <button type="button" class="wls-btn wls-btn-secondary wls-btn-sm" id="btnBulkReconcile" onclick="runBulkOmAction('bulk_reconcile', this)">
                        <i class="fas fa-sliders-h"></i> <?= wls_e($t['bulk_reconcile']) ?>
                    </button>
                    <button type="button" class="wls-btn wls-btn-secondary wls-btn-sm" onclick="clearOmSelection()">
                        <i class="fas fa-times"></i> <?= wls_e($t['bulk_clear']) ?>
                    </button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="wls-table">
                    <thead>
                        <tr>
                            <th style="width:34px;text-align:center;"><input type="checkbox" id="omSelectAll" onchange="toggleAllOmRows(this.checked)"></th>
                            <th><?= wls_e($t['th_whmcs']) ?></th>
                            <th><?= wls_e($t['th_wls']) ?></th>
                            <th><?= wls_e($t['th_vm']) ?></th>
                            <th><?= wls_e($t['th_auto']) ?></th>
                            <th style="text-align:right;"><?= wls_e($t['th_actions']) ?></th>
                        </tr>
                    </thead>
                    <tbody id="omTableBody">
                        <tr><td colspan="6"><div class="wls-skeleton" style="height:44px;margin:8px 0;"></div><div class="wls-skeleton" style="height:44px;"></div></td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB 2: Unmatched / Orphan WLS Portal Services -->
        <div id="omPanelOrphans" class="wls-card" style="display:none;">
            <div class="wls-alert wls-alert-warning" style="margin-bottom:16px;">
                <i class="fas fa-exclamation-triangle"></i>
                <span><?= wls_e($t['orphan_notice']) ?></span>
            </div>
            <div class="table-responsive">
                <table class="wls-table">
                    <thead>
                        <tr>
                            <th>WLS ID</th>
                            <th>Domain</th>
                            <th>Package</th>
                            <th>Status</th>
                            <th>Billing / Total</th>
                            <th>Next Due</th>
                            <th style="text-align:right;"><?= wls_e($t['th_actions']) ?></th>
                        </tr>
                    </thead>
                    <tbody id="omOrphanBody"></tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Inspect / Side-by-Side Modal -->
    <div class="wls-modal-backdrop" id="omInspectModal" role="dialog" aria-modal="true" onclick="if(event.target===this) closeInspectModal()">
        <div class="wls-modal-panel om-modal-wide">
            <div class="wls-modal-head">
                <h3><i class="fas fa-exchange-alt" style="color:var(--wls-accent-text);"></i> <span id="omInspectTitle"><?= wls_e($t['modal_inspect']) ?></span></h3>
                <button type="button" class="wls-modal-close" aria-label="<?= $lang === 'tr' ? 'Kapat' : 'Close' ?>" onclick="closeInspectModal()"><i class="fas fa-times"></i></button>
            </div>
            <div class="wls-modal-body" id="omInspectBody" style="max-height:70vh;overflow-y:auto;"></div>
            <div class="wls-modal-foot" id="omInspectFoot"></div>
        </div>
    </div>

    <!-- Unlink / Detach Confirmation Modal -->
    <div class="wls-modal-backdrop" id="omUnlinkModal" role="dialog" aria-modal="true" onclick="if(event.target===this) closeUnlinkModal()">
        <div class="wls-modal-panel">
            <div class="wls-modal-head">
                <h3><i class="fas fa-unlink" style="color:var(--wls-rose);"></i> <?= wls_e($t['unlink_title']) ?></h3>
                <button type="button" class="wls-modal-close" aria-label="<?= $lang === 'tr' ? 'Kapat' : 'Close' ?>" onclick="closeUnlinkModal()"><i class="fas fa-times"></i></button>
            </div>
            <div class="wls-modal-body">
                <input type="hidden" id="unlinkWhmcsId" value="">
                <div id="unlinkTargetSummary" class="wls-alert wls-alert-warning" style="margin-bottom:14px;"></div>
                <p style="font-size:0.86rem;color:var(--wls-text-secondary);line-height:1.6;margin:0;"><?= wls_e($t['unlink_desc']) ?></p>
            </div>
            <div class="wls-modal-foot">
                <button type="button" class="wls-btn wls-btn-secondary" onclick="closeUnlinkModal()"><?= wls_e($t['close']) ?></button>
                <button type="button" class="wls-btn wls-btn-danger" id="btnConfirmUnlink" onclick="confirmUnlinkService()">
                    <i class="fas fa-unlink"></i> <?= wls_e($t['unlink_confirm_btn']) ?>
                </button>
            </div>
        </div>
    </div>

    <!-- Link Modal -->
    <div class="wls-modal-backdrop" id="omLinkModal" role="dialog" aria-modal="true" onclick="if(event.target===this) closeLinkModal()">
        <div class="wls-modal-panel">
            <div class="wls-modal-head">
                <h3><i class="fas fa-link" style="color:var(--wls-accent-text);"></i> <?= wls_e($t['modal_link']) ?></h3>
                <button type="button" class="wls-modal-close" aria-label="<?= $lang === 'tr' ? 'Kapat' : 'Close' ?>" onclick="closeLinkModal()"><i class="fas fa-times"></i></button>
            </div>
            <div class="wls-modal-body">
                <input type="hidden" id="linkWhmcsId" value="">
                <div id="linkTargetSummary" class="wls-alert wls-alert-info" style="margin-bottom:16px;"></div>
                <div class="wls-form-group">
                    <label for="linkPortalSelect"><?= wls_e($t['select_portal_svc']) ?></label>
                    <select id="linkPortalSelect" onchange="if(this.value) $('#linkWlsIdInput').val(this.value);">
                        <option value="">—</option>
                    </select>
                </div>
                <div class="wls-form-group">
                    <label for="linkWlsIdInput"><?= wls_e($t['manual_wls_id']) ?></label>
                    <input type="text" id="linkWlsIdInput" placeholder="37352" class="wls-tabular">
                </div>
            </div>
            <div class="wls-modal-foot">
                <button type="button" class="wls-btn wls-btn-secondary" onclick="closeLinkModal()"><?= wls_e($t['close']) ?></button>
                <button type="button" class="wls-btn wls-btn-primary" id="btnSaveLink" onclick="submitLinkService()">
                    <i class="fas fa-link"></i> <?= wls_e($t['save_link']) ?>
                </button>
            </div>
        </div>
    </div>

    <!-- Import Orphan WLS Service Modal -->
    <div class="wls-modal-backdrop" id="omImportOrphanModal" role="dialog" aria-modal="true" onclick="if(event.target===this) closeImportOrphanModal()">
        <div class="wls-modal-panel">
            <div class="wls-modal-head">
                <h3><i class="fas fa-file-import" style="color:var(--wls-emerald);"></i> <?= wls_e($t['import_modal_title']) ?></h3>
                <button type="button" class="wls-modal-close" aria-label="<?= $lang === 'tr' ? 'Kapat' : 'Close' ?>" onclick="closeImportOrphanModal()"><i class="fas fa-times"></i></button>
            </div>
            <div class="wls-modal-body">
                <input type="hidden" id="importOrphanWlsId" value="">
                <div id="importOrphanSummary" class="wls-alert wls-alert-info" style="margin-bottom:14px;"></div>
                <div class="wls-form-group">
                    <label for="importOrphanClient"><?= wls_e($t['import_client']) ?></label>
                    <select id="importOrphanClient"></select>
                </div>
                <div class="wls-form-group">
                    <label for="importOrphanProduct"><?= wls_e($t['import_product']) ?></label>
                    <select id="importOrphanProduct"></select>
                </div>
                <div class="wls-grid-2" style="gap:12px;">
                    <div class="wls-form-group">
                        <label for="importOrphanDomain"><?= wls_e($t['import_domain']) ?></label>
                        <input type="text" id="importOrphanDomain" placeholder="vps.example.com">
                    </div>
                    <div class="wls-form-group">
                        <label for="importOrphanAmount"><?= wls_e($t['import_amount']) ?></label>
                        <input type="number" step="0.01" min="0" id="importOrphanAmount" class="wls-tabular">
                    </div>
                </div>
                <div class="wls-grid-2" style="gap:12px;">
                    <div class="wls-form-group">
                        <label for="importOrphanCycle"><?= wls_e($t['import_cycle']) ?></label>
                        <select id="importOrphanCycle">
                            <option value="Monthly">Monthly</option>
                            <option value="Quarterly">Quarterly</option>
                            <option value="Semi-Annually">Semi-Annually</option>
                            <option value="Annually">Annually</option>
                            <option value="Biennially">Biennially</option>
                            <option value="Triennially">Triennially</option>
                        </select>
                    </div>
                    <div class="wls-form-group">
                        <label for="importOrphanDue"><?= wls_e($t['import_due']) ?></label>
                        <input type="date" id="importOrphanDue" class="wls-tabular">
                    </div>
                </div>
            </div>
            <div class="wls-modal-foot">
                <button type="button" class="wls-btn wls-btn-secondary" onclick="closeImportOrphanModal()"><?= wls_e($t['close']) ?></button>
                <button type="button" class="wls-btn wls-btn-success" id="btnConfirmImportOrphan" onclick="submitImportOrphan()">
                    <i class="fas fa-check"></i> <?= wls_e($t['import_save']) ?>
                </button>
            </div>
        </div>
    </div>

    <!-- Live VM Performance Telemetry Modal -->
    <div class="wls-modal-backdrop" id="omMetricsModal" role="dialog" aria-modal="true" onclick="if(event.target===this) closeMetricsModal()">
        <div class="wls-modal-panel" style="max-width:1080px;">
            <div class="wls-modal-head">
                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                    <h3><i class="fas fa-chart-area" style="color:var(--wls-accent-text);"></i> <span id="omMetricsTitle"><?= wls_e($t['metrics_title']) ?></span></h3>
                    <span class="wls-badge wls-badge-info wls-tabular" id="omMetricsNodeBadge" style="display:none;"></span>
                </div>
                <button type="button" class="wls-modal-close" aria-label="<?= $lang === 'tr' ? 'Kapat' : 'Close' ?>" onclick="closeMetricsModal()"><i class="fas fa-times"></i></button>
            </div>
            <div class="wls-modal-body" style="max-height:78vh;overflow-y:auto;">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:14px;">
                    <div class="wls-tf-pills" id="omTfPills">
                        <button type="button" class="wls-tf-pill active" data-tf="hour" onclick="setOmMetricsTf('hour')"><?= wls_e($t['metrics_tf_hour']) ?></button>
                        <button type="button" class="wls-tf-pill" data-tf="day" onclick="setOmMetricsTf('day')"><?= wls_e($t['metrics_tf_day']) ?></button>
                        <button type="button" class="wls-tf-pill" data-tf="week" onclick="setOmMetricsTf('week')"><?= wls_e($t['metrics_tf_week']) ?></button>
                        <button type="button" class="wls-tf-pill" data-tf="month" onclick="setOmMetricsTf('month')"><?= wls_e($t['metrics_tf_month']) ?></button>
                        <button type="button" class="wls-tf-pill" data-tf="year" onclick="setOmMetricsTf('year')"><?= wls_e($t['metrics_tf_year']) ?></button>
                    </div>
                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                        <div class="wls-tf-pills" id="omCfPills">
                            <button type="button" class="wls-tf-pill active" data-cf="AVERAGE" onclick="setOmMetricsCf('AVERAGE')"><?= wls_e($t['metrics_cf_avg']) ?></button>
                            <button type="button" class="wls-tf-pill" data-cf="MAX" onclick="setOmMetricsCf('MAX')"><?= wls_e($t['metrics_cf_max']) ?></button>
                        </div>
                        <label style="display:inline-flex;align-items:center;gap:6px;padding:5px 10px;border-radius:8px;background:var(--wls-surface-2);border:1px solid var(--wls-border);font-size:0.76rem;color:var(--wls-text-secondary);cursor:pointer;margin:0;">
                            <input type="checkbox" id="omMetricsAutoCb" onchange="toggleOmMetricsAuto(this.checked)">
                            <span><?= wls_e($t['metrics_auto']) ?></span>
                        </label>
                        <button type="button" class="wls-btn wls-btn-secondary wls-btn-sm" id="btnOmMetricsRefresh" onclick="loadOmMetrics(true)">
                            <i class="fas fa-sync-alt"></i> <?= wls_e($t['refresh']) ?>
                        </button>
                    </div>
                </div>
                <div id="omMetricsBody"></div>
            </div>
            <div class="wls-modal-foot">
                <button type="button" class="wls-btn wls-btn-secondary" onclick="closeMetricsModal()"><?= wls_e($t['close']) ?></button>
            </div>
        </div>
    </div>

    <!-- Admin VM Snapshot Manager Modal -->
    <div class="wls-modal-backdrop" id="omSnapModal" role="dialog" aria-modal="true" onclick="if(event.target===this) closeSnapModal()">
        <div class="wls-modal-panel om-modal-wide">
            <div class="wls-modal-head">
                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                    <h3><i class="fas fa-camera" style="color:var(--wls-sky);"></i> <span id="omSnapTitle"><?= wls_e($t['snap_title']) ?></span></h3>
                    <span class="wls-badge wls-badge-neutral wls-tabular" id="omSnapQuotaBadge" style="display:none;"></span>
                    <span class="wls-badge wls-badge-neutral" id="omSnapPermBadge" style="display:none;"></span>
                </div>
                <button type="button" class="wls-modal-close" aria-label="<?= $lang === 'tr' ? 'Kapat' : 'Close' ?>" onclick="closeSnapModal()"><i class="fas fa-times"></i></button>
            </div>
            <div class="wls-modal-body" style="max-height:74vh;overflow-y:auto;">
                <div id="omSnapPermAlert" class="wls-alert wls-alert-warning" style="display:none;margin-bottom:14px;">
                    <i class="fas fa-shield-alt"></i> <span><?= wls_e($t['snap_no_perm']) ?></span>
                </div>
                <div id="omSnapTaskAlert" class="wls-alert wls-alert-info" style="display:none;margin-bottom:14px;">
                    <i class="fas fa-spinner fa-spin"></i> <span id="omSnapTaskText">Snapshot task running...</span>
                </div>

                <!-- Inline Create Form -->
                <div id="omSnapCreateBox" style="display:none;padding:14px;border-radius:12px;background:var(--wls-surface-2);border:1px solid var(--wls-border);margin-bottom:16px;">
                    <div class="wls-grid-2" style="gap:10px;">
                        <div class="wls-form-group" style="margin-bottom:0;">
                            <label><?= $lang === 'tr' ? 'Snapshot Adı' : 'Snapshot Name' ?></label>
                            <input type="text" id="omSnapName" maxlength="40" placeholder="snap-20261217-2200">
                        </div>
                        <div class="wls-form-group" style="margin-bottom:0;">
                            <label><?= $lang === 'tr' ? 'Açıklama (Opsiyonel)' : 'Description (Optional)' ?></label>
                            <input type="text" id="omSnapDesc" maxlength="200" placeholder="<?= $lang === 'tr' ? 'Bakım öncesi yedek' : 'Pre-maintenance backup' ?>">
                        </div>
                    </div>
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:11px;flex-wrap:wrap;">
                        <label id="omSnapRamWrap" style="display:inline-flex;align-items:center;gap:7px;font-size:0.79rem;color:var(--wls-text-secondary);cursor:pointer;margin:0;">
                            <input type="checkbox" id="omSnapRam">
                            <span><?= $lang === 'tr' ? 'RAM durumunu dahil et (KVM)' : 'Include RAM state (KVM)' ?></span>
                        </label>
                        <button type="button" class="wls-btn wls-btn-primary wls-btn-sm" id="btnOmSnapCreate" onclick="submitOmCreateSnap()">
                            <i class="fas fa-camera"></i> <?= wls_e($t['snap_create']) ?>
                        </button>
                    </div>
                </div>

                <div id="omSnapBody"></div>
            </div>
            <div class="wls-modal-foot">
                <button type="button" class="wls-btn wls-btn-secondary" id="btnOmSnapRefresh" onclick="loadOmSnapshots(true)">
                    <i class="fas fa-sync-alt"></i> <?= wls_e($t['refresh']) ?>
                </button>
                <button type="button" class="wls-btn wls-btn-secondary" onclick="closeSnapModal()"><?= wls_e($t['close']) ?></button>
            </div>
        </div>
    </div>

    <!-- Admin VM Backup Manager Modal -->
    <div class="wls-modal-backdrop" id="omBackupModal" role="dialog" aria-modal="true" onclick="if(event.target===this) closeBackupModal()">
        <div class="wls-modal-panel om-modal-wide">
            <div class="wls-modal-head">
                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                    <h3><i class="fas fa-archive" style="color:var(--wls-success);"></i> <span id="omBkpTitle"><?= $lang === 'tr' ? 'VM Yedekleri (Backups)' : 'VM Backups' ?></span></h3>
                    <span class="wls-badge wls-badge-neutral wls-tabular" id="omBkpQuotaBadge" style="display:none;"></span>
                    <span class="wls-badge wls-badge-neutral" id="omBkpPermBadge" style="display:none;"></span>
                </div>
                <button type="button" class="wls-modal-close" aria-label="<?= $lang === 'tr' ? 'Kapat' : 'Close' ?>" onclick="closeBackupModal()"><i class="fas fa-times"></i></button>
            </div>
            <div class="wls-modal-body" style="max-height:74vh;overflow-y:auto;">
                <div id="omBkpPermAlert" class="wls-alert wls-alert-warning" style="display:none;margin-bottom:14px;">
                    <i class="fas fa-shield-alt"></i> <span id="omBkpPermText"><?= $lang === 'tr' ? 'Bu küme veya VM üzerinde Proxmox yedekleme depolama/yazma izni (Datastore.Audit / Datastore.AllocateSpace) henüz tanımlı değil.' : 'Backup storage/write permissions (Datastore.Audit / Datastore.AllocateSpace) are not enabled for this VM on the cluster yet.' ?></span>
                </div>
                <div id="omBkpTaskAlert" class="wls-alert wls-alert-info" style="display:none;margin-bottom:14px;">
                    <i class="fas fa-spinner fa-spin"></i> <span id="omBkpTaskText"><?= $lang === 'tr' ? 'Yedekleme görevi arka planda çalışıyor...' : 'Backup task running in background...' ?></span>
                </div>

                <div id="omBkpCreateBox" style="display:none;padding:14px;border-radius:12px;background:var(--wls-surface-2);border:1px solid var(--wls-border);margin-bottom:16px;">
                    <div class="wls-grid-2" style="gap:10px;">
                        <div class="wls-form-group" style="margin-bottom:0;">
                            <label><?= $lang === 'tr' ? 'Yedekleme Modu' : 'Backup Mode' ?></label>
                            <select id="omBkpMode">
                                <option value="snapshot"><?= $lang === 'tr' ? 'Online Snapshot (Kesintisiz — Önerilen)' : 'Online Snapshot (Zero Downtime)' ?></option>
                                <option value="suspend"><?= $lang === 'tr' ? 'Askıya Al (Suspend)' : 'Suspend' ?></option>
                                <option value="stop"><?= $lang === 'tr' ? 'Durdurarak Al (Stop)' : 'Stop (Cold Backup)' ?></option>
                            </select>
                        </div>
                        <div class="wls-form-group" style="margin-bottom:0;">
                            <label><?= $lang === 'tr' ? 'Not (İsteğe bağlı)' : 'Note (Optional)' ?></label>
                            <input type="text" id="omBkpNote" maxlength="160" placeholder="<?= $lang === 'tr' ? 'Bakım öncesi tam yedek' : 'Pre-maintenance full backup' ?>">
                        </div>
                    </div>
                    <div style="display:flex;justify-content:flex-end;margin-top:11px;">
                        <button type="button" class="wls-btn wls-btn-primary wls-btn-sm" id="btnOmBkpCreate" onclick="submitOmCreateBackup()">
                            <i class="fas fa-archive"></i> <?= $lang === 'tr' ? 'Yeni Yedek Al' : 'Create Backup' ?>
                        </button>
                    </div>
                </div>

                <div id="omBkpBody"></div>
            </div>
            <div class="wls-modal-foot">
                <button type="button" class="wls-btn wls-btn-secondary" id="btnOmBkpRefresh" onclick="loadOmBackups(true)">
                    <i class="fas fa-sync-alt"></i> <?= wls_e($t['refresh']) ?>
                </button>
                <button type="button" class="wls-btn wls-btn-secondary" onclick="closeBackupModal()"><?= wls_e($t['close']) ?></button>
            </div>
        </div>
    </div>

<script src="../assets/wls-metrics-charts.js?v=1.0.0"></script>
<script>
var omLang = <?= json_encode($t, JSON_UNESCAPED_UNICODE) ?>;
var omData = { items: [], orphan_portal: [], all_portal_services: [], summary: {}, api: {} };
var omFilter = 'all';
var omSelectedIds = {};
var omImportTargetsCache = null;

function statusBadge(st) {
    var s = String(st || '').toLowerCase().trim();
    var cls = 'wls-badge-neutral';
    if (s === 'active' || s === 'running' || s === 'paid') {
        cls = 'wls-badge-success';
    } else if (s === 'pending' || s === 'unpaid' || s === 'rebuilding' || s === 'rebuild' || s === 'creating' || s === 'starting' || s === 'stopping') {
        cls = 'wls-badge-warning';
    } else if (s === 'suspended') {
        cls = 'wls-badge-suspended';
    } else if (s === 'fraud') {
        cls = 'wls-badge-danger';
    } else if (s === 'terminated' || s === 'cancelled' || s === 'canceled' || s === 'stopped') {
        cls = 'wls-badge-terminated';
    }
    return '<span class="wls-badge ' + cls + '">' + wlsEsc(st || '—') + '</span>';
}

function healthBadge(auto) {
    var h = (auto && auto.health) || 'synced';
    if (h === 'synced') return '<span class="wls-badge wls-badge-success"><span class="wls-dot"></span> ' + wlsEsc(omLang.st_synced) + '</span>';
    if (h === 'closed_unlinked') return '<span class="wls-badge wls-badge-neutral">' + wlsEsc(omLang.st_closed) + '</span>';
    if (h === 'provisioning') return '<span class="wls-badge wls-badge-warning"><span class="wls-dot"></span> ' + wlsEsc(omLang.st_provisioning) + '</span>';
    if (h === 'mismatch') return '<span class="wls-badge wls-badge-danger"><span class="wls-dot"></span> ' + wlsEsc(omLang.st_mismatch) + '</span>';
    return '<span class="wls-badge wls-badge-danger">' + wlsEsc(omLang.st_unlinked) + '</span>';
}

function formatIssueLabel(code) {
    if (code === 'unpaid_invoice') return omLang.iss_unpaid;
    if (code === 'missing_wls_link') return omLang.iss_no_link;
    if (code === 'missing_on_portal') return omLang.iss_missing_portal;
    if (code === 'awaiting_activation') return omLang.iss_awaiting;
    if (code === 'vm_not_ready') return omLang.iss_vm_not_ready;
    if (code === 'module_queue_error') return omLang.iss_mq_err;
    if (code.indexOf('renewal_due_soon:') === 0) return omLang.iss_due_soon + code.split(':')[1];
    if (code.indexOf('due_drift:') === 0) return omLang.iss_due_drift + code.split(':')[1];
    if (code.indexOf('status_mismatch:') === 0) return code.replace('status_mismatch:', '');
    return code;
}

function switchOmTab(tab) {
    document.querySelectorAll('.om-tab').forEach(function(el) {
        el.classList.toggle('active', el.getAttribute('data-om-tab') === tab);
    });
    document.getElementById('omPanelWhmcs').style.display = tab === 'whmcs' ? '' : 'none';
    document.getElementById('omPanelOrphans').style.display = tab === 'orphans' ? '' : 'none';
}

function setOmFilter(f) {
    omFilter = f;
    document.querySelectorAll('.om-pill-btn').forEach(function(b) {
        b.classList.toggle('active', b.getAttribute('data-filter') === f);
    });
    renderOmTable();
}

function loadOrderManager() {
    var $btn = $('#btnOmRefresh');
    $btn.prop('disabled', true).find('i').addClass('fa-spin');
    $('#omApiErrorBox').hide();

    $.post('ajax/order_manager.php', { action: 'list' }, function(res) {
        $btn.prop('disabled', false).find('i').removeClass('fa-spin');
        if (!res || res.status !== 'success') {
            $('#omApiErrorBox').text((res && res.message) || 'Failed to load data').show();
            return;
        }
        omData = res;
        var api = res.api || {};
        var s = res.summary || {};

        if (api.connected) {
            $('#omApiStatus')
                .attr('class', 'wls-badge wls-badge-success')
                .html('<span class="wls-dot"></span> ' + wlsEsc(omLang.api_connected) + ' (' + (api.count || 0) + ')');
        } else {
            $('#omApiStatus')
                .attr('class', 'wls-badge wls-badge-danger')
                .html('<i class="fas fa-exclamation-triangle"></i> ' + wlsEsc(omLang.api_disconnected));
            if (api.error) {
                $('#omApiErrorBox').html('<i class="fas fa-exclamation-triangle"></i> <span>' + wlsEsc(api.error) + '</span>').show();
            }
        }

        $('#kpiTotal').text((s.total_whmcs || 0) + ' / ' + (s.total_portal || 0));
        $('#kpiActiveWhmcs').text(omLang.active_whmcs + ': ' + (s.active_whmcs || 0));
        $('#kpiTotalSub').text('WHMCS (' + (s.total_whmcs || 0) + ') • WLS API (' + (s.total_portal || 0) + ')');
        $('#kpiSynced').text(s.synced || 0);
        $('#kpiProv').text(s.provisioning || 0);
        var issueTotal = (s.mismatch || 0) + (s.unlinked || 0);
        $('#kpiIssues').text(issueTotal);
        var openOrphans = (s.orphan_open !== undefined) ? s.orphan_open : (s.orphan_portal || 0);
        $('#kpiOrphanBadge')
            .attr('class', 'wls-badge ' + (openOrphans > 0 ? 'wls-badge-danger' : 'wls-badge-neutral'))
            .text(omLang.orphan_count + ': ' + openOrphans);
        $('#kpiIssuesSub').text(omLang.f_mismatch + ': ' + (s.mismatch || 0) + ' • ' + omLang.f_unlinked + ': ' + (s.unlinked || 0));

        $('#tabWhmcsCount').text(s.total_whmcs || 0);
        $('#tabOrphanCount').text(s.orphan_portal || 0);
        $('#pillRenewalCount').text((s.renewal_risk || 0) > 0 ? ('(' + s.renewal_risk + ')') : '');

        renderOmTable();
        renderOrphanTable();
    }, 'json').fail(function(xhr) {
        $btn.prop('disabled', false).find('i').removeClass('fa-spin');
        $('#omApiStatus').attr('class', 'wls-badge wls-badge-danger').text(omLang.api_disconnected);
        $('#omApiErrorBox').text('HTTP ' + xhr.status + ' — Connection error').show();
    });
}

function renderOmTable() {
    var q = ($('#omSearch').val() || '').toLowerCase().trim();
    var rows = (omData.items || []).filter(function(item) {
        if (omFilter === 'synced' && item.automation.health !== 'synced' && item.automation.health !== 'closed_unlinked') return false;
        if (omFilter === 'provisioning' && item.automation.health !== 'provisioning') return false;
        if (omFilter === 'mismatch' && item.automation.health !== 'mismatch') return false;
        if (omFilter === 'unlinked' && item.automation.health !== 'unlinked') return false;
        if (omFilter === 'renewal' && !item.automation.renewal_risk) return false;
        if (!q) return true;
        var hay = [
            item.service_id, item.order_id, item.domain, item.client_name, item.client_email,
            item.product_name, item.dedicatedip, item.wls.service_id, item.wls.vm_id, item.wls.ipv4
        ].join(' ').toLowerCase();
        return hay.indexOf(q) !== -1;
    });

    if (!rows.length) {
        $('#omTableBody').html('<tr><td colspan="6" style="text-align:center;padding:42px;color:var(--wls-text-muted);">' + wlsEsc(omLang.no_items) + '</td></tr>');
        updateOmBulkBar();
        return;
    }

    var html = rows.map(function(it) {
        var isChecked = !!omSelectedIds[it.service_id];
        var checkCell = '<td style="text-align:center;"><input type="checkbox" class="om-row-cb" data-sid="' + it.service_id + '"' + (isChecked ? ' checked' : '') + ' onchange="toggleOmRow(' + it.service_id + ', this.checked)"></td>';
        var portal = it.wls.portal;
        var whmcsHtml = '<div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">'
            + '<strong class="wls-tabular">#' + it.service_id + '</strong> '
            + '<span style="font-weight:600;">' + wlsEsc(it.domain || '—') + '</span> '
            + statusBadge(it.whmcs_status)
            + '</div>'
            + '<div class="om-sub" style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">'
            + window.wlsFlagSvg(it.location.code, 'xs') + ' ' + wlsEsc(it.product_name)
            + ' &bull; ' + wlsEsc(it.client_name || '—')
            + (it.invoice_id ? (' &bull; Inv #' + it.invoice_id + ' (' + wlsEsc(it.invoice_status || '') + ')') : '')
            + '</div>';

        var wlsHtml = '';
        if (it.wls.service_id) {
            wlsHtml = '<div style="display:flex;align-items:center;gap:7px;flex-wrap:wrap;">'
                + '<code class="wls-tabular">WLS #' + wlsEsc(it.wls.service_id) + '</code> '
                + (portal ? statusBadge(portal.status) : '<span class="wls-badge wls-badge-neutral">Local</span>')
                + '</div>'
                + '<div class="om-sub wls-tabular">'
                + (portal ? (wlsEsc(portal.name || '') + ' &bull; Due: ' + wlsEsc(portal.next_due || '—')) : 'API eşleşmesi bekleniyor')
                + '</div>';
        } else {
            wlsHtml = '<span class="wls-badge wls-badge-neutral">—</span><div class="om-sub">' + wlsEsc(omLang.iss_no_link) + '</div>';
        }

        var ip = it.wls.ipv4 || it.dedicatedip || '—';
        var vmHtml = '<div style="display:flex;align-items:center;gap:7px;flex-wrap:wrap;">'
            + (it.wls.vm_id ? ('<code class="wls-tabular">VM #' + wlsEsc(it.wls.vm_id) + '</code> ') : '')
            + statusBadge(it.wls.vm_status)
            + '</div>'
            + '<div class="om-sub wls-tabular">' + wlsEsc(ip) + (it.wls.template ? (' &bull; ' + wlsEsc(it.wls.template)) : '') + '</div>';

        var issueText = (it.automation.issues || []).map(formatIssueLabel).join(' • ');
        var renewalPill = it.automation.renewal_risk ? (' <span class="wls-badge wls-badge-warning">' + wlsEsc(omLang.f_renewal) + '</span>') : '';
        var autoHtml = '<div>' + healthBadge(it.automation) + renewalPill + '</div>'
            + (issueText ? '<div class="om-sub" style="color:var(--wls-amber);">' + wlsEsc(issueText) + '</div>' : (it.wls.last_sync ? '<div class="om-sub wls-tabular">Sync: ' + wlsEsc(it.wls.last_sync) + '</div>' : ''));

        var acts = '<div style="display:flex;justify-content:flex-end;gap:6px;flex-wrap:wrap;">'
            + '<button type="button" class="wls-btn wls-btn-secondary wls-btn-sm" onclick="openInspectModal(' + it.service_id + ')"><i class="fas fa-eye"></i> ' + wlsEsc(omLang.inspect) + '</button>';
        if (it.wls.service_id) {
            if (it.wls.vm_id) {
                acts += '<button type="button" class="wls-btn wls-btn-secondary wls-btn-sm" onclick="openMetricsModal(' + it.service_id + ')" title="' + wlsEsc(omLang.metrics_title) + '"><i class="fas fa-chart-area" style="color:var(--wls-accent-text);"></i></button>';
                acts += '<button type="button" class="wls-btn wls-btn-secondary wls-btn-sm" onclick="openSnapModal(' + it.service_id + ')" title="' + wlsEsc(omLang.snap_title) + '"><i class="fas fa-camera" style="color:var(--wls-sky);"></i></button>';
                acts += '<button type="button" class="wls-btn wls-btn-secondary wls-btn-sm" onclick="openBackupModal(' + it.service_id + ')" title="<?= $lang === 'tr' ? 'VM Yedekleri' : 'VM Backups' ?>"><i class="fas fa-archive" style="color:var(--wls-success);"></i></button>';
            }
            acts += '<button type="button" class="wls-btn wls-btn-primary wls-btn-sm" onclick="runOmAction(\'sync_vm\', ' + it.service_id + ', this)"><i class="fas fa-sync"></i> ' + wlsEsc(omLang.sync) + '</button>';
            acts += '<button type="button" class="wls-btn wls-btn-danger wls-btn-sm" onclick="openUnlinkModal(' + it.service_id + ')" title="' + wlsEsc(omLang.unlink_title) + '"><i class="fas fa-unlink"></i> ' + wlsEsc(omLang.unlink) + '</button>';
        } else {
            acts += '<button type="button" class="wls-btn wls-btn-success wls-btn-sm" onclick="openLinkModal(' + it.service_id + ')"><i class="fas fa-link"></i> ' + wlsEsc(omLang.link) + '</button>';
        }
        acts += '</div>';

        return '<tr>' + checkCell + '<td>' + whmcsHtml + '</td><td>' + wlsHtml + '</td><td>' + vmHtml + '</td><td>' + autoHtml + '</td><td>' + acts + '</td></tr>';
    }).join('');

    $('#omTableBody').html(html);
    updateOmBulkBar();
}

function renderOrphanTable() {
    var list = omData.orphan_portal || [];
    if (!list.length) {
        $('#omOrphanBody').html('<tr><td colspan="7" style="text-align:center;padding:42px;color:var(--wls-emerald);"><i class="fas fa-check-circle" style="margin-right:6px;"></i>' + wlsEsc(omLang.no_orphans) + '</td></tr>');
        return;
    }
    var isTrOm = <?= $lang === 'tr' ? 'true' : 'false' ?>;
    var html = list.map(function(p) {
        var idStr = String(p.id || '');
        var stNorm = String(p.status || '').toLowerCase().trim();
        var isClosed = !!p.is_closed || stNorm === 'cancelled' || stNorm === 'canceled' || stNorm === 'terminated' || stNorm === 'fraud';
        var hasCancelReq = !!p.cancellation_request;
        var acts = '<div style="display:flex;justify-content:flex-end;gap:6px;flex-wrap:wrap;align-items:center;">';
        if (isClosed) {
            acts += '<span class="wls-badge wls-badge-terminated"><i class="fas fa-check-circle"></i> ' + (isTrOm ? 'Zaten İptal / Kapalı' : 'Already Closed') + '</span>';
        } else {
            acts += '<button type="button" class="wls-btn wls-btn-success wls-btn-sm js-om-import-orphan" data-wls-id="' + wlsEsc(idStr) + '"><i class="fas fa-file-import"></i> ' + wlsEsc(omLang.import_btn) + '</button>';
            if (hasCancelReq) {
                acts += '<span class="wls-badge wls-badge-warning"><i class="fas fa-clock"></i> ' + (isTrOm ? 'İptal Talebi Mevcut' : 'Cancel Pending') + '</span>';
            } else {
                acts += '<button type="button" class="wls-btn wls-btn-danger wls-btn-sm js-om-cancel-orphan" data-wls-id="' + wlsEsc(idStr) + '"><i class="fas fa-ban"></i> ' + wlsEsc(omLang.cancel_orphan_btn) + '</button>';
            }
        }
        acts += '</div>';
        return '<tr' + (isClosed ? ' style="opacity:0.72;"' : '') + '>'
            + '<td class="wls-tabular"><code>#' + wlsEsc(idStr) + '</code></td>'
            + '<td style="font-weight:600;">' + wlsEsc(p.domain || '—') + '</td>'
            + '<td>' + wlsEsc(p.name || '—') + '</td>'
            + '<td>' + statusBadge(p.status) + '</td>'
            + '<td class="wls-tabular">' + wlsEsc(p.billingcycle || '') + ' &bull; <strong>' + wlsEsc(p.total || '0') + '</strong></td>'
            + '<td class="wls-tabular" style="color:var(--wls-text-secondary);">' + wlsEsc(p.next_due || '—') + '</td>'
            + '<td>' + acts + '</td>'
            + '</tr>';
    }).join('');
    $('#omOrphanBody').html(html);
}

function findItem(sid) {
    return (omData.items || []).find(function(x) { return Number(x.service_id) === Number(sid); });
}

function openInspectModal(sid) {
    var it = findItem(sid);
    if (!it) return;
    var p = it.wls.portal;
    $('#omInspectTitle').text('WHMCS #' + it.service_id + ' — ' + (it.domain || it.product_name));

    var whmcsRows = [
        ['WHMCS Service ID', '#' + it.service_id],
        ['WHMCS Order / Invoice', (it.order_id ? ('#' + it.order_id + ' (' + it.order_status + ')') : '—') + (it.invoice_id ? (' / Inv #' + it.invoice_id + ' (' + it.invoice_status + ')') : '')],
        ['Client', (it.client_name || '—') + (it.client_email ? (' (' + it.client_email + ')') : '')],
        ['Product / Location', '<span style="display:inline-flex;align-items:center;gap:6px;">' + window.wlsFlagSvg(it.location.code, 'xs') + ' ' + wlsEsc(it.product_name) + '</span>'],
        ['WHMCS Status', statusBadge(it.whmcs_status)],
        ['Billing / Amount', (it.billingcycle || '—') + ' • ' + (it.amount || '—')],
        ['Next Due Date', it.nextduedate || '—'],
        ['Dedicated IP', it.dedicatedip || '—']
    ];

    var wlsRows = [
        ['WLS Service ID', it.wls.service_id ? ('<code>#' + wlsEsc(it.wls.service_id) + '</code>') : '—'],
        ['Live Portal Status', p ? statusBadge(p.status) : '<span class="wls-badge wls-badge-neutral">—</span>'],
        ['Live Portal Package', p ? wlsEsc(p.name) : '—'],
        ['Live Portal Next Due', p ? wlsEsc(p.next_due || '—') : '—'],
        ['WLS VM ID / Status', (it.wls.vm_id ? ('<code>#' + wlsEsc(it.wls.vm_id) + '</code> ') : '') + statusBadge(it.wls.vm_status)],
        ['IPv4 / IPv6', wlsEsc(it.wls.ipv4 || '—') + (it.wls.ipv6 ? (' / ' + wlsEsc(it.wls.ipv6)) : '')],
        ['OS / Resources', wlsEsc(it.wls.template || '—') + (it.wls.cores ? (' • ' + it.wls.cores + 'C / ' + it.wls.memory + 'MB / ' + it.wls.disk + 'GB') : '')],
        ['Cluster / Node', (it.wls.cluster_id || '—') + (it.wls.node ? (' / ' + it.wls.node) : '')]
    ];

    function buildKv(arr, rawHtmlIndices) {
        return '<div class="om-kv-list">' + arr.map(function(pair, idx) {
            var val = rawHtmlIndices.indexOf(idx) !== -1 ? pair[1] : wlsEsc(pair[1]);
            return '<div class="om-kv-row"><span class="om-kv-k">' + wlsEsc(pair[0]) + '</span><span class="om-kv-v wls-tabular">' + val + '</span></div>';
        }).join('') + '</div>';
    }

    var diagHtml = '<div class="om-compare-box" style="margin-top:16px;">'
        + '<div class="om-compare-title"><i class="fas fa-stethoscope"></i> ' + wlsEsc(omLang.col_diag) + '</div>'
        + '<div class="om-kv-list">'
        + '<div class="om-kv-row"><span class="om-kv-k">Health</span><span class="om-kv-v">' + healthBadge(it.automation) + '</span></div>'
        + '<div class="om-kv-row"><span class="om-kv-k">VM Built / Last Sync</span><span class="om-kv-v wls-tabular">' + (it.wls.vm_built ? 'Yes' : 'No') + ' • ' + wlsEsc(it.wls.last_sync || '—') + '</span></div>'
        + '<div class="om-kv-row"><span class="om-kv-k">Provisioning Attempts</span><span class="om-kv-v wls-tabular">' + (it.wls.check_attempts || 0) + (it.wls.last_check_at ? (' (' + wlsEsc(it.wls.last_check_at) + ')') : '') + '</span></div>';
    if (it.automation.module_queue_error) {
        diagHtml += '<div class="om-kv-row"><span class="om-kv-k">WHMCS Module Queue Error</span><span class="om-kv-v" style="color:var(--wls-rose);">' + wlsEsc(it.automation.module_queue_error.action + ': ' + it.automation.module_queue_error.error) + '</span></div>';
    }
    diagHtml += '</div></div>';

    var auditBox = '<div class="om-compare-box" style="margin-top:16px;">'
        + '<div class="om-compare-title"><i class="fas fa-history"></i> ' + wlsEsc(omLang.audit_title) + '</div>'
        + '<div id="omAuditLogList"><div class="wls-skeleton" style="height:28px;"></div></div></div>';

    var body = '<div class="wls-grid-2" style="gap:16px;">'
        + '<div class="om-compare-box"><div class="om-compare-title"><i class="fas fa-server"></i> ' + wlsEsc(omLang.col_whmcs_side) + '</div>' + buildKv(whmcsRows, [3, 4]) + '</div>'
        + '<div class="om-compare-box"><div class="om-compare-title"><i class="fas fa-cloud"></i> ' + wlsEsc(omLang.col_wls_side) + '</div>' + buildKv(wlsRows, [0, 1, 4]) + '</div>'
        + '</div>' + diagHtml + auditBox;

    $('#omInspectBody').html(body);

    $.post('ajax/order_manager.php', { action: 'audit_log', service_id: it.service_id }, function(ar) {
        if (!ar || ar.status !== 'success' || !ar.logs || !ar.logs.length) {
            $('#omAuditLogList').html('<div style="font-size:0.8rem;color:var(--wls-text-muted);">' + wlsEsc(omLang.audit_empty) + '</div>');
            return;
        }
        var lh = '<div class="om-kv-list">' + ar.logs.map(function(l) {
            var bc = l.status === 'error' ? 'wls-badge-danger' : 'wls-badge-success';
            return '<div class="om-kv-row">'
                + '<span style="display:flex;align-items:center;gap:7px;flex-wrap:wrap;"><span class="wls-badge ' + bc + '">' + wlsEsc(l.action) + '</span>'
                + '<span style="font-size:0.78rem;color:var(--wls-text-secondary);">' + wlsEsc(l.detail || '') + '</span></span>'
                + '<span class="wls-tabular" style="font-size:0.74rem;color:var(--wls-text-muted);white-space:nowrap;">' + wlsEsc(l.actor_label) + ' &bull; ' + wlsEsc(l.created_at) + '</span>'
                + '</div>';
        }).join('') + '</div>';
        $('#omAuditLogList').html(lh);
    }, 'json');

    var foot = '';
    if (it.links.whmcs_service) {
        foot += '<a href="' + wlsEsc(it.links.whmcs_service) + '" target="_blank" rel="noopener noreferrer" class="wls-btn wls-btn-secondary"><i class="fas fa-external-link-alt"></i> ' + wlsEsc(omLang.open_whmcs) + '</a>';
    }
    if (it.wls.service_id) {
        foot += '<button type="button" class="wls-btn wls-btn-danger" onclick="closeInspectModal(); openUnlinkModal(' + it.service_id + ');"><i class="fas fa-unlink"></i> ' + wlsEsc(omLang.unlink) + '</button>';
        if (it.automation.health === 'mismatch' && (it.whmcs_status === 'Active' || it.whmcs_status === 'Suspended')) {
            foot += '<button type="button" class="wls-btn wls-btn-secondary" onclick="confirmOmIntervention(\'reconcile_status\', ' + it.service_id + ', omLang.confirm_reconcile, this)"><i class="fas fa-sliders-h"></i> ' + wlsEsc(omLang.btn_reconcile) + '</button>';
        }
        if (it.whmcs_status === 'Active') {
            foot += '<button type="button" class="wls-btn wls-btn-secondary" onclick="confirmOmIntervention(\'renew_wls\', ' + it.service_id + ', omLang.confirm_renew, this)"><i class="fas fa-redo"></i> ' + wlsEsc(omLang.btn_renew_wls) + '</button>';
            foot += '<button type="button" class="wls-btn wls-btn-secondary" onclick="syncServiceCycle(' + it.service_id + ', this)"><i class="fas fa-calendar-check"></i> ' + wlsEsc(omLang.btn_sync_cycle) + '</button>';
        }
        if (it.wls.vm_id) {
            foot += '<button type="button" class="wls-btn wls-btn-secondary" onclick="closeInspectModal(); openMetricsModal(' + it.service_id + ');"><i class="fas fa-chart-area" style="color:var(--wls-accent-text);"></i> ' + wlsEsc(omLang.metrics_btn) + '</button>';
            foot += '<button type="button" class="wls-btn wls-btn-secondary" onclick="closeInspectModal(); openSnapModal(' + it.service_id + ');"><i class="fas fa-camera" style="color:var(--wls-sky);"></i> ' + wlsEsc(omLang.snap_btn) + '</button>';
            foot += '<button type="button" class="wls-btn wls-btn-secondary" onclick="closeInspectModal(); openBackupModal(' + it.service_id + ');"><i class="fas fa-archive" style="color:var(--wls-success);"></i> <?= $lang === 'tr' ? 'Yedekler' : 'Backups' ?></button>';
        }
        foot += '<button type="button" class="wls-btn wls-btn-secondary" onclick="runOmAction(\'check_provision\', ' + it.service_id + ', this)"><i class="fas fa-heartbeat"></i> ' + wlsEsc(omLang.check) + '</button>';
        foot += '<button type="button" class="wls-btn wls-btn-primary" onclick="runOmAction(\'sync_vm\', ' + it.service_id + ', this)"><i class="fas fa-sync"></i> ' + wlsEsc(omLang.sync) + '</button>';
    } else {
        if ((it.whmcs_status === 'Pending' || it.whmcs_status === 'Active') && String(it.invoice_status || '').toLowerCase() !== 'unpaid') {
            foot += '<button type="button" class="wls-btn wls-btn-primary" onclick="confirmOmIntervention(\'trigger_create\', ' + it.service_id + ', omLang.confirm_create, this)"><i class="fas fa-rocket"></i> ' + wlsEsc(omLang.btn_trigger_create) + '</button>';
        }
        foot += '<button type="button" class="wls-btn wls-btn-success" onclick="closeInspectModal(); openLinkModal(' + it.service_id + ');"><i class="fas fa-link"></i> ' + wlsEsc(omLang.link) + '</button>';
    }
    foot += '<button type="button" class="wls-btn wls-btn-secondary" onclick="closeInspectModal()">' + wlsEsc(omLang.close) + '</button>';
    $('#omInspectFoot').html(foot);

    $('#omInspectModal').addClass('open');
}

function closeInspectModal() {
    $('#omInspectModal').removeClass('open');
}

function openLinkModal(sid) {
    var it = findItem(sid);
    if (!it) return;
    $('#linkWhmcsId').val(sid);
    $('#linkWlsIdInput').val(it.wls.service_id || '');
    $('#linkTargetSummary').html('<i class="fas fa-server"></i> <span>WHMCS <strong>#' + it.service_id + '</strong> — ' + wlsEsc(it.domain || it.product_name) + ' (' + wlsEsc(it.client_name || '—') + ')</span>');

    var opts = '<option value="">—</option>';
    (omData.orphan_portal || []).forEach(function(p) {
        opts += '<option value="' + wlsEsc(p.id) + '">#' + wlsEsc(p.id) + ' — ' + wlsEsc(p.domain || p.name) + ' (' + wlsEsc(p.status) + ')</option>';
    });
    $('#linkPortalSelect').html(opts);
    $('#omLinkModal').addClass('open');
}

function closeLinkModal() {
    $('#omLinkModal').removeClass('open');
}

function submitLinkService() {
    var sid = $('#linkWhmcsId').val();
    var wlsId = ($('#linkWlsIdInput').val() || '').trim();
    if (!sid || !wlsId) return;
    var $btn = $('#btnSaveLink').prop('disabled', true);
    $.post('ajax/order_manager.php', { action: 'link_service', service_id: sid, wls_service_id: wlsId }, function(res) {
        $btn.prop('disabled', false);
        if (res && res.status === 'success') {
            if (window.wlsToast) wlsToast(res.message, 'success');
            closeLinkModal();
            loadOrderManager();
        } else {
            if (window.wlsToast) wlsToast((res && res.message) || 'Error', 'error');
        }
    }, 'json').fail(function() {
        $btn.prop('disabled', false);
        if (window.wlsToast) wlsToast(<?= $lang === 'tr' ? "'Bağlantı hatası'" : "'Connection error'" ?>, 'error');
    });
}

function openUnlinkModal(sid) {
    var it = findItem(sid);
    if (!it) return;
    $('#unlinkWhmcsId').val(sid);
    $('#unlinkTargetSummary').html(
        '<i class="fas fa-exchange-alt"></i> <span>WHMCS <strong>#' + it.service_id + '</strong> (' + wlsEsc(it.domain || it.product_name) + ') &harr; WLS <strong>#' + wlsEsc(it.wls.service_id || '—') + '</strong></span>'
    );
    $('#omUnlinkModal').addClass('open');
}

function closeUnlinkModal() {
    $('#omUnlinkModal').removeClass('open');
}

function confirmUnlinkService() {
    var sid = $('#unlinkWhmcsId').val();
    if (!sid) return;
    var $btn = $('#btnConfirmUnlink').prop('disabled', true);
    $.post('ajax/order_manager.php', { action: 'unlink_service', service_id: sid }, function(res) {
        $btn.prop('disabled', false);
        if (res && res.status === 'success') {
            if (window.wlsToast) wlsToast(res.message, 'success');
            closeUnlinkModal();
            loadOrderManager();
        } else {
            if (window.wlsToast) wlsToast((res && res.message) || 'Error', 'error');
        }
    }, 'json').fail(function() {
        $btn.prop('disabled', false);
        if (window.wlsToast) wlsToast(<?= $lang === 'tr' ? "'Bağlantı hatası'" : "'Connection error'" ?>, 'error');
    });
}

function confirmOmIntervention(action, sid, msg, btnEl) {
    if (!window.confirm(msg)) return;
    runOmAction(action, sid, btnEl);
}

function runOmAction(action, sid, btnEl) {
    var $b = btnEl ? $(btnEl) : null;
    if ($b) $b.prop('disabled', true);
    $.post('ajax/order_manager.php', { action: action, service_id: sid }, function(res) {
        if ($b) $b.prop('disabled', false);
        if (res && res.status === 'success') {
            if (window.wlsToast) wlsToast(res.message, 'success');
            closeInspectModal();
            loadOrderManager();
        } else {
            if (window.wlsToast) wlsToast((res && res.message) || 'Error', 'error');
        }
    }, 'json').fail(function() {
        if ($b) $b.prop('disabled', false);
        if (window.wlsToast) wlsToast(<?= $lang === 'tr' ? "'Bağlantı hatası'" : "'Connection error'" ?>, 'error');
    });
}

function toggleOmRow(sid, checked) {
    if (checked) omSelectedIds[sid] = true;
    else delete omSelectedIds[sid];
    updateOmBulkBar();
}

function toggleAllOmRows(checked) {
    document.querySelectorAll('.om-row-cb').forEach(function(cb) {
        var sid = Number(cb.getAttribute('data-sid'));
        cb.checked = checked;
        if (checked) omSelectedIds[sid] = true;
        else delete omSelectedIds[sid];
    });
    updateOmBulkBar();
}

function clearOmSelection() {
    omSelectedIds = {};
    var allCb = document.getElementById('omSelectAll');
    if (allCb) allCb.checked = false;
    document.querySelectorAll('.om-row-cb').forEach(function(cb) { cb.checked = false; });
    updateOmBulkBar();
}

function updateOmBulkBar() {
    var ids = Object.keys(omSelectedIds);
    var bar = document.getElementById('omBulkBar');
    if (!bar) return;
    if (ids.length > 0) {
        bar.style.display = 'flex';
        $('#omBulkCount').text(ids.length);
    } else {
        bar.style.display = 'none';
    }
}

function runBulkOmAction(action, btnEl) {
    var ids = Object.keys(omSelectedIds).map(Number).filter(Boolean);
    if (!ids.length) return;
    if (action === 'bulk_reconcile' && !window.confirm(omLang.confirm_bulk_reconcile)) return;
    var $b = $(btnEl);
    var orig = $b.html();
    $b.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
    $.post('ajax/order_manager.php', { action: action, service_ids: ids.join(',') }, function(res) {
        $b.prop('disabled', false).html(orig);
        if (res && res.status === 'success') {
            if (window.wlsToast) wlsToast(res.message || 'Done', 'success');
            clearOmSelection();
            loadOrderManager();
        } else {
            if (window.wlsToast) wlsToast((res && res.message) || 'Bulk action failed', 'error');
        }
    }, 'json').fail(function() {
        $b.prop('disabled', false).html(orig);
        if (window.wlsToast) wlsToast(<?= $lang === 'tr' ? "'Bağlantı hatası'" : "'Connection error'" ?>, 'error');
    });
}

function mapWhmcsCycleToWls(cycle) {
    var c = String(cycle || '').toLowerCase();
    if (c.indexOf('quarter') !== -1) return 'q';
    if (c.indexOf('semi') !== -1) return 's';
    if (c.indexOf('bienn') !== -1) return 'b';
    if (c.indexOf('trienn') !== -1) return 't';
    if (c.indexOf('annual') !== -1) return 'a';
    return 'm';
}

function syncServiceCycle(sid, btnEl) {
    var it = findItem(sid);
    if (!it) return;
    if (!window.confirm(omLang.confirm_sync_cycle)) return;
    var code = mapWhmcsCycleToWls(it.billingcycle);
    var $b = $(btnEl);
    $b.prop('disabled', true);
    $.post('ajax/billing_actions.php', { action: 'change_cycle', service_id: sid, wls_service_id: it.wls.service_id || '', cycle: code }, function(res) {
        $b.prop('disabled', false);
        if (res && res.status === 'success') {
            if (window.wlsToast) wlsToast(res.message || 'Cycle synced', 'success');
            closeInspectModal();
            loadOrderManager();
        } else {
            if (window.wlsToast) wlsToast((res && res.message) || 'Cycle sync failed', 'error');
        }
    }, 'json').fail(function() {
        $b.prop('disabled', false);
        if (window.wlsToast) wlsToast(<?= $lang === 'tr' ? "'Bağlantı hatası'" : "'Connection error'" ?>, 'error');
    });
}

function populateImportTargets(cb) {
    if (omImportTargetsCache) {
        cb(omImportTargetsCache);
        return;
    }
    $.post('ajax/order_manager.php', { action: 'import_targets' }, function(res) {
        if (res && res.status === 'success') {
            omImportTargetsCache = res;
            cb(res);
        } else {
            if (window.wlsToast) wlsToast((res && res.message) || 'Failed to load clients/products', 'error');
        }
    }, 'json').fail(function() {
        if (window.wlsToast) wlsToast(<?= $lang === 'tr' ? "'Bağlantı hatası'" : "'Connection error'" ?>, 'error');
    });
}

function openImportOrphanModal(wlsId) {
    var p = (omData.orphan_portal || []).find(function(x) { return String(x.id) === String(wlsId); });
    if (!p) return;
    $('#importOrphanWlsId').val(p.id);
    $('#importOrphanSummary').html('<i class="fas fa-cloud"></i> <span>WLS <strong>#' + wlsEsc(p.id) + '</strong> — ' + wlsEsc(p.name || '') + ' (' + wlsEsc(p.status || '') + ')</span>');
    $('#importOrphanDomain').val(p.domain || ('vps-' + p.id + '.local'));
    $('#importOrphanAmount').val(parseFloat(p.total || 0).toFixed(2));
    var dueStr = String(p.next_due || '').slice(0, 10);
    $('#importOrphanDue').val(/^\d{4}-\d{2}-\d{2}$/.test(dueStr) ? dueStr : '');
    var cyc = String(p.billingcycle || 'Monthly');
    var hasCycOpt = false;
    $('#importOrphanCycle option').each(function() { if ($(this).val() === cyc) hasCycOpt = true; });
    $('#importOrphanCycle').val(hasCycOpt ? cyc : 'Monthly');
    $('#importOrphanClient').html('<option value="">Loading...</option>');
    $('#importOrphanProduct').html('<option value="">Loading...</option>');
    $('#omImportOrphanModal').addClass('open');

    populateImportTargets(function(data) {
        var cOpts = (data.clients || []).map(function(c) {
            return '<option value="' + c.id + '">#' + c.id + ' — ' + wlsEsc(c.name) + ' (' + wlsEsc(c.email) + ')</option>';
        }).join('');
        var pOpts = (data.products || []).map(function(pr) {
            return '<option value="' + pr.id + '">#' + pr.id + ' — ' + wlsEsc(pr.name) + '</option>';
        }).join('');
        $('#importOrphanClient').html(cOpts || '<option value="">No active clients</option>');
        $('#importOrphanProduct').html(pOpts || '<option value="">No WLS products</option>');
    });
}

function closeImportOrphanModal() {
    $('#omImportOrphanModal').removeClass('open');
}

function submitImportOrphan() {
    var payload = {
        action: 'import_orphan',
        wls_service_id: $('#importOrphanWlsId').val(),
        client_id: $('#importOrphanClient').val(),
        product_id: $('#importOrphanProduct').val(),
        domain: $('#importOrphanDomain').val(),
        amount: $('#importOrphanAmount').val(),
        billingcycle: $('#importOrphanCycle').val(),
        nextduedate: $('#importOrphanDue').val()
    };
    if (!payload.wls_service_id || !payload.client_id || !payload.product_id) {
        if (window.wlsToast) wlsToast('Please select client and product', 'error');
        return;
    }
    var $btn = $('#btnConfirmImportOrphan').prop('disabled', true);
    $.post('ajax/order_manager.php', payload, function(res) {
        $btn.prop('disabled', false);
        if (res && res.status === 'success') {
            if (window.wlsToast) wlsToast(res.message || 'Imported', 'success');
            closeImportOrphanModal();
            loadOrderManager();
        } else {
            if (window.wlsToast) wlsToast((res && res.message) || 'Import failed', 'error');
        }
    }, 'json').fail(function() {
        $btn.prop('disabled', false);
        if (window.wlsToast) wlsToast(<?= $lang === 'tr' ? "'Bağlantı hatası'" : "'Connection error'" ?>, 'error');
    });
}

function cancelOrphanService(wlsId, btnEl) {
    var msg = omLang.confirm_cancel_orphan.replace('#ID', '#' + wlsId);
    if (!window.confirm(msg)) return;
    var $b = $(btnEl).prop('disabled', true);
    $.post('ajax/order_manager.php', { action: 'cancel_orphan', wls_service_id: wlsId, immediate: 0 }, function(res) {
        $b.prop('disabled', false);
        if (res && res.status === 'success') {
            if (window.wlsToast) wlsToast(res.message || 'Cancellation requested', 'success');
            loadOrderManager();
        } else {
            if (window.wlsToast) wlsToast((res && res.message) || 'Cancel failed', 'error');
        }
    }, 'json').fail(function() {
        $b.prop('disabled', false);
        if (window.wlsToast) wlsToast(<?= $lang === 'tr' ? "'Bağlantı hatası'" : "'Connection error'" ?>, 'error');
    });
}

var omMetricsSid = 0;
var omMetricsTf = 'hour';
var omMetricsCf = 'AVERAGE';
var omMetricsTimer = null;
var omMetricsIsTr = <?= $lang === 'tr' ? 'true' : 'false' ?>;

function openMetricsModal(sid) {
    var it = findItem(sid);
    if (!it) return;
    omMetricsSid = Number(sid);
    $('#omMetricsTitle').text(omLang.metrics_title + ' — #' + it.service_id + ' (' + (it.domain || it.product_name) + ')');
    $('#omMetricsNodeBadge').hide().text('');
    $('#omMetricsModal').addClass('open');
    loadOmMetrics(true);
}

function closeMetricsModal() {
    $('#omMetricsModal').removeClass('open');
    if (omMetricsTimer) {
        clearInterval(omMetricsTimer);
        omMetricsTimer = null;
    }
    var cb = document.getElementById('omMetricsAutoCb');
    if (cb) cb.checked = false;
}

function setOmMetricsTf(tf) {
    omMetricsTf = tf;
    $('#omTfPills .wls-tf-pill').each(function() {
        $(this).toggleClass('active', $(this).attr('data-tf') === tf);
    });
    loadOmMetrics(true);
}

function setOmMetricsCf(cf) {
    omMetricsCf = cf;
    $('#omCfPills .wls-tf-pill').each(function() {
        $(this).toggleClass('active', $(this).attr('data-cf') === cf);
    });
    loadOmMetrics(true);
}

function toggleOmMetricsAuto(enabled) {
    if (omMetricsTimer) {
        clearInterval(omMetricsTimer);
        omMetricsTimer = null;
    }
    if (enabled) {
        omMetricsTimer = setInterval(function() {
            if ($('#omMetricsModal').hasClass('open') && !document.hidden) {
                loadOmMetrics(false);
            }
        }, 30000);
    }
}

function loadOmMetrics(showSkeleton) {
    if (!omMetricsSid) return;
    var $btn = $('#btnOmMetricsRefresh').prop('disabled', true);
    $btn.find('i').addClass('fa-spin');
    if (showSkeleton) {
        $('#omMetricsBody').html('<div class="wls-metrics-kpis"><div class="wls-skeleton" style="height:98px;"></div><div class="wls-skeleton" style="height:98px;"></div><div class="wls-skeleton" style="height:98px;"></div><div class="wls-skeleton" style="height:98px;"></div></div><div class="wls-metrics-grid"><div class="wls-skeleton" style="height:230px;"></div><div class="wls-skeleton" style="height:230px;"></div></div>');
    }
    $.post('ajax/vm_metrics.php', { service_id: omMetricsSid, timeframe: omMetricsTf, cf: omMetricsCf }, function(res) {
        $btn.prop('disabled', false);
        $btn.find('i').removeClass('fa-spin');
        if (!res || res.status !== 'success' || !res.data || !window.WlsMetricsCharts) {
            $('#omMetricsBody').html('<div class="wls-alert wls-alert-error"><i class="fas fa-exclamation-triangle"></i> <span>' + wlsEsc((res && res.message) || 'Could not load telemetry') + '</span></div>');
            return;
        }
        var meta = res.data.admin_meta || null;
        if (meta && meta.node) {
            $('#omMetricsNodeBadge').text((meta.cluster_id ? (meta.cluster_id + ' / ') : '') + meta.node + ' • ' + (meta.vm_type || 'qemu').toUpperCase() + ' #' + meta.vmid).show();
        }
        var root = document.getElementById('omMetricsBody');
        window.WlsMetricsCharts.renderDashboard(root, res.data, {
            theme: 'auto',
            labels: omMetricsIsTr ? {
                cpu: 'CPU Kullanımı', memory: 'RAM Kullanımı', network: 'Ağ Trafiği', diskio: 'Disk I/O',
                inbound: 'Gelen', outbound: 'Giden', read: 'Okuma', write: 'Yazma',
                avg: 'Ort', peak: 'Tepe', current: 'Anlık', total: 'Toplam',
                noData: 'Bu aralıkta telemetri verisi yok'
            } : {
                cpu: 'CPU Usage', memory: 'Memory Usage', network: 'Network Traffic', diskio: 'Disk I/O',
                inbound: 'Inbound', outbound: 'Outbound', read: 'Read', write: 'Write',
                avg: 'Avg', peak: 'Peak', current: 'Live', total: 'Total',
                noData: 'No telemetry data for this timeframe'
            }
        });
    }, 'json').fail(function() {
        $btn.prop('disabled', false);
        $btn.find('i').removeClass('fa-spin');
        $('#omMetricsBody').html('<div class="wls-alert wls-alert-error"><i class="fas fa-exclamation-triangle"></i> <span>Connection error</span></div>');
    });
}

var omSnapSid = 0;
var omSnapPollTimer = null;

function openSnapModal(sid) {
    var it = findItem(sid);
    if (!it) return;
    omSnapSid = Number(sid);
    $('#omSnapTitle').text(omLang.snap_title + ' — #' + it.service_id + ' (' + (it.domain || it.product_name) + ')');
    var now = new Date();
    function p2(n) { return n < 10 ? '0' + n : String(n); }
    $('#omSnapName').val('snap-' + now.getFullYear() + p2(now.getMonth() + 1) + p2(now.getDate()) + '-' + p2(now.getHours()) + p2(now.getMinutes()));
    $('#omSnapDesc').val('');
    $('#omSnapRam').prop('checked', false);
    $('#omSnapQuotaBadge, #omSnapPermBadge, #omSnapPermAlert, #omSnapTaskAlert, #omSnapCreateBox').hide();
    $('#omSnapModal').addClass('open');
    loadOmSnapshots(false);
}

function closeSnapModal() {
    $('#omSnapModal').removeClass('open');
    if (omSnapPollTimer) { clearInterval(omSnapPollTimer); omSnapPollTimer = null; }
}

function loadOmSnapshots(forceRef) {
    if (!omSnapSid) return;
    var $btn = $('#btnOmSnapRefresh').prop('disabled', true);
    $btn.find('i').addClass('fa-spin');
    $('#omSnapBody').html('<div class="wls-skeleton" style="height:64px;margin-bottom:10px;"></div><div class="wls-skeleton" style="height:64px;"></div>');
    $.post('ajax/vm_snapshots.php', { action: 'list', service_id: omSnapSid, force: forceRef ? 1 : 0 }, function(res) {
        $btn.prop('disabled', false);
        $btn.find('i').removeClass('fa-spin');
        if (!res || res.status !== 'success' || !res.data) {
            $('#omSnapBody').html('<div class="wls-alert wls-alert-error"><i class="fas fa-exclamation-triangle"></i> <span>' + wlsEsc((res && res.message) || 'Error') + '</span></div>');
            return;
        }
        var d = res.data;
        var q = d.quota || { used: 0, limit: 1, remaining: 1 };
        var p = d.permissions || {};
        $('#omSnapQuotaBadge').attr('class', 'wls-badge wls-tabular ' + (q.remaining > 0 ? 'wls-badge-info' : 'wls-badge-warning')).text('Quota: ' + q.used + ' / ' + q.limit).show();
        $('#omSnapPermBadge').attr('class', 'wls-badge ' + (p.can_create ? 'wls-badge-success' : 'wls-badge-warning')).text(p.can_create ? 'VM.Snapshot: OK' : 'Read-Only').show();
        $('#omSnapPermAlert').toggle(!p.write_supported);
        $('#omSnapCreateBox').toggle(!!p.can_create);
        $('#btnOmSnapCreate').prop('disabled', !q.can_create_more);
        $('#omSnapRamWrap').toggle(!!d.supports_vmstate);

        var list = d.snapshots || [];
        if (!list.length) {
            $('#omSnapBody').html('<div style="text-align:center;padding:34px;color:var(--wls-text-muted);">' + wlsEsc(omLang.snap_empty) + '</div>');
            return;
        }
        var rows = list.map(function(sn) {
            var acts = '';
            if (p.can_rollback) {
                acts += '<button type="button" class="wls-btn wls-btn-secondary wls-btn-sm js-om-snap-act" data-act="rollback" data-snap="' + wlsEsc(sn.name) + '"><i class="fas fa-history"></i> ' + wlsEsc(omLang.snap_restore) + '</button>';
            }
            if (p.can_delete) {
                acts += '<button type="button" class="wls-btn wls-btn-danger wls-btn-sm js-om-snap-act" data-act="delete" data-snap="' + wlsEsc(sn.name) + '"><i class="fas fa-trash-alt"></i> ' + wlsEsc(omLang.snap_delete) + '</button>';
            }
            return '<div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:12px 14px;border-radius:11px;background:var(--wls-surface-2);border:1px solid var(--wls-border);margin-bottom:8px;">'
                + '<div><div style="font-weight:700;font-size:0.88rem;display:flex;align-items:center;gap:7px;">'
                + '<i class="fas fa-camera" style="color:var(--wls-sky);"></i> ' + wlsEsc(sn.name)
                + (sn.vmstate ? ' <span class="wls-badge wls-badge-success">RAM</span>' : '')
                + (sn.is_current_parent ? ' <span class="wls-badge wls-badge-info">Active</span>' : '')
                + '</div><div style="font-size:0.76rem;color:var(--wls-text-muted);margin-top:3px;" class="wls-tabular">' + wlsEsc(sn.snaptime_iso || '—') + (sn.description ? (' &bull; ' + wlsEsc(sn.description)) : '') + '</div></div>'
                + '<div style="display:flex;gap:6px;">' + acts + '</div>'
                + '</div>';
        }).join('');
        $('#omSnapBody').html(rows);
    }, 'json').fail(function() {
        $btn.prop('disabled', false);
        $btn.find('i').removeClass('fa-spin');
        $('#omSnapBody').html('<div class="wls-alert wls-alert-error">Connection error</div>');
    });
}

function pollOmSnapTask(taskId) {
    $('#omSnapTaskAlert').show();
    if (omSnapPollTimer) clearInterval(omSnapPollTimer);
    if (!taskId) {
        setTimeout(function() { $('#omSnapTaskAlert').hide(); loadOmSnapshots(true); }, 2000);
        return;
    }
    var tries = 0;
    omSnapPollTimer = setInterval(function() {
        tries++;
        $.post('ajax/vm_snapshots.php', { action: 'task_status', service_id: omSnapSid, task_id: taskId }, function(res) {
            var isDone = !!(res && res.status === 'success' && res.data && res.data.done);
            if (isDone || tries > 45) {
                clearInterval(omSnapPollTimer);
                omSnapPollTimer = null;
                $('#omSnapTaskAlert').hide();
                if (res && res.data && res.data.error_summary && window.wlsToast) {
                    wlsToast(res.data.error_summary, 'error');
                } else if (!isDone && window.wlsToast) {
                    wlsToast(<?= $lang === 'tr' ? "'İşlem arka planda devam ediyor. Durum için Yenile tuşuna basın.'" : "'Operation is still running in the background. Click Refresh shortly.'" ?>, 'info');
                }
                loadOmSnapshots(true);
            }
        }, 'json');
    }, 2200);
}

function submitOmCreateSnap() {
    var name = ($('#omSnapName').val() || '').trim();
    var desc = ($('#omSnapDesc').val() || '').trim();
    var ram = $('#omSnapRam').is(':checked') ? 1 : 0;
    if (!name) return;
    var $b = $('#btnOmSnapCreate').prop('disabled', true);
    $.post('ajax/vm_snapshots.php', { action: 'create', service_id: omSnapSid, snapname: name, description: desc, vmstate: ram }, function(res) {
        $b.prop('disabled', false);
        if (res && res.status === 'success') {
            if (window.wlsToast) wlsToast(res.message || 'Snapshot started', 'success');
            pollOmSnapTask((res.data && res.data.task_id) || '');
        } else {
            if (window.wlsToast) wlsToast((res && res.message) || 'Failed', 'error');
        }
    }, 'json').fail(function() {
        $b.prop('disabled', false);
        if (window.wlsToast) wlsToast(<?= $lang === 'tr' ? "'Bağlantı hatası'" : "'Connection error'" ?>, 'error');
    });
}

function runOmSnapAction(act, snapName) {
    var msg = (act === 'rollback' ? omLang.snap_confirm_restore : omLang.snap_confirm_delete).replace('%s', snapName);
    if (!window.confirm(msg)) return;
    $.post('ajax/vm_snapshots.php', { action: act, service_id: omSnapSid, snapname: snapName }, function(res) {
        if (res && res.status === 'success') {
            if (window.wlsToast) wlsToast(res.message || 'Started', 'success');
            pollOmSnapTask((res.data && res.data.task_id) || '');
        } else {
            if (window.wlsToast) wlsToast((res && res.message) || (<?= $lang === 'tr' ? "'İşlem başarısız'" : "'Action failed'" ?>), 'error');
        }
    }, 'json').fail(function() {
        if (window.wlsToast) wlsToast(<?= $lang === 'tr' ? "'Bağlantı hatası'" : "'Connection error'" ?>, 'error');
    });
}

var omBkpSid = 0;
var omBkpPollTimer = null;

function openBackupModal(sid) {
    var it = findItem(sid);
    if (!it) return;
    omBkpSid = Number(sid);
    $('#omBkpTitle').text((<?= $lang === 'tr' ? "'VM Yedekleri'" : "'VM Backups'" ?>) + ' — #' + it.service_id + ' (' + (it.domain || it.product_name) + ')');
    $('#omBkpMode').val('snapshot');
    $('#omBkpNote').val('');
    $('#omBkpPermAlert').hide();
    $('#omBkpTaskAlert').hide();
    $('#omBkpCreateBox').hide();
    $('#omBackupModal').addClass('open');
    loadOmBackups(false);
}

function closeBackupModal() {
    $('#omBackupModal').removeClass('open');
    if (omBkpPollTimer) { clearInterval(omBkpPollTimer); omBkpPollTimer = null; }
}

function loadOmBackups(force) {
    if (!omBkpSid) return;
    var $btn = $('#btnOmBkpRefresh').prop('disabled', true);
    $btn.find('i').addClass('fa-spin');
    $('#omBkpBody').html('<div class="wls-empty"><i class="fas fa-spinner fa-spin" style="font-size:1.5rem;color:var(--wls-accent-text);"></i></div>');
    $.post('ajax/vm_backups.php', { action: 'list', service_id: omBkpSid, force: force ? 1 : 0 }, function(res) {
        $btn.prop('disabled', false);
        $btn.find('i').removeClass('fa-spin');
        if (!res || res.status !== 'success' || !res.data) {
            $('#omBkpBody').html('<div class="wls-alert wls-alert-error"><i class="fas fa-exclamation-triangle"></i> <span>' + wlsEsc((res && res.message) || 'Failed to load backups') + '</span></div>');
            return;
        }
        var d = res.data;
        var q = d.quota || { used: 0, limit: 0, remaining: 0 };
        var perms = d.permissions || {};
        $('#omBkpQuotaBadge').show().text(q.used + ' / ' + q.limit);
        $('#omBkpPermBadge').show()
            .attr('class', 'wls-badge ' + (perms.can_create ? 'wls-badge-success' : 'wls-badge-warning'))
            .text(perms.can_create ? (d.writable_storage || 'RW') : (<?= $lang === 'tr' ? "'Depolama/İzin Yok'" : "'No Storage/ACL'" ?>));
        $('#omBkpPermAlert').toggle(!perms.storage_ready || !perms.can_create);
        $('#omBkpCreateBox').toggle(!!perms.can_create);
        $('#btnOmBkpCreate').prop('disabled', !q.can_create_more || !!d.vm_locked);

        var list = d.backups || [];
        if (!list.length) {
            $('#omBkpBody').html('<div class="wls-empty"><i class="fas fa-archive" style="font-size:1.8rem;display:block;margin-bottom:8px;opacity:0.4;"></i>' + (<?= $lang === 'tr' ? "'Bu sunucu için henüz yedek bulunmuyor.'" : "'No backups found for this VM yet.'" ?>) + '</div>');
            return;
        }
        var html = '<table class="wls-table"><thead><tr><th><?= $lang === 'tr' ? 'Yedek' : 'Backup' ?></th><th><?= $lang === 'tr' ? 'Tarih' : 'Date' ?></th><th><?= $lang === 'tr' ? 'Boyut' : 'Size' ?></th><th><?= $lang === 'tr' ? 'Not' : 'Note' ?></th><th style="text-align:right;"><?= $lang === 'tr' ? 'İşlem' : 'Actions' ?></th></tr></thead><tbody>';
        list.forEach(function(b) {
            var acts = '';
            if (perms.can_restore) {
                acts += '<button type="button" class="wls-btn wls-btn-secondary wls-btn-sm js-om-bkp-act" style="margin-right:6px;" data-act="restore" data-bkp-id="' + wlsEsc(b.backup_id) + '" data-bkp-label="' + wlsEsc(b.label) + '"><i class="fas fa-history"></i> <?= $lang === 'tr' ? 'Geri Yükle' : 'Restore' ?></button>';
            }
            if (perms.can_delete && !b.protected) {
                acts += '<button type="button" class="wls-btn wls-btn-danger wls-btn-sm js-om-bkp-act" data-act="delete" data-bkp-id="' + wlsEsc(b.backup_id) + '" data-bkp-label="' + wlsEsc(b.label) + '"><i class="fas fa-trash-alt"></i></button>';
            }
            html += '<tr><td><strong style="font-family:monospace;">' + wlsEsc(b.label) + '</strong>' + (b.format ? (' <span class="wls-badge wls-badge-neutral">' + wlsEsc(b.format) + '</span>') : '') + '</td>'
                + '<td class="wls-tabular">' + wlsEsc(b.ctime_iso || '—') + '</td>'
                + '<td class="wls-tabular">' + wlsEsc(b.size_human || '—') + '</td>'
                + '<td>' + wlsEsc(b.notes || '—') + '</td>'
                + '<td style="text-align:right;white-space:nowrap;">' + acts + '</td></tr>';
        });
        html += '</tbody></table>';
        $('#omBkpBody').html(html);
    }, 'json').fail(function() {
        $btn.prop('disabled', false);
        $btn.find('i').removeClass('fa-spin');
        $('#omBkpBody').html('<div class="wls-alert wls-alert-error"><i class="fas fa-exclamation-triangle"></i> <span>Connection error</span></div>');
    });
}

function pollOmBackupTask(taskId) {
    $('#omBkpTaskAlert').show();
    if (omBkpPollTimer) clearInterval(omBkpPollTimer);
    if (!taskId) { setTimeout(function() { $('#omBkpTaskAlert').hide(); loadOmBackups(true); }, 2000); return; }
    var tries = 0;
    omBkpPollTimer = setInterval(function() {
        tries++;
        $.post('ajax/vm_backups.php', { action: 'task_status', service_id: omBkpSid, task_id: taskId }, function(res) {
            var isDone = !!(res && res.status === 'success' && res.data && res.data.done);
            if (isDone || tries > 120) {
                clearInterval(omBkpPollTimer);
                omBkpPollTimer = null;
                $('#omBkpTaskAlert').hide();
                if (res && res.data && res.data.error_summary) {
                    if (window.wlsToast) wlsToast(res.data.error_summary, 'error');
                } else if (!isDone) {
                    if (window.wlsToast) wlsToast(<?= $lang === 'tr' ? "'Yedekleme arka planda devam ediyor. Kısa süre sonra Yenile tuşuna basın.'" : "'Backup is still running in the background. Click Refresh shortly.'" ?>, 'info');
                } else {
                    if (window.wlsToast) wlsToast(<?= $lang === 'tr' ? "'Yedekleme işlemi tamamlandı.'" : "'Backup operation completed.'" ?>, 'success');
                }
                loadOmBackups(true);
            }
        }, 'json');
    }, 3000);
}

function submitOmCreateBackup() {
    var $b = $('#btnOmBkpCreate').prop('disabled', true);
    $.post('ajax/vm_backups.php', {
        action: 'create',
        service_id: omBkpSid,
        mode: $('#omBkpMode').val(),
        note: $('#omBkpNote').val()
    }, function(res) {
        $b.prop('disabled', false);
        if (res && res.status === 'success') {
            $('#omBkpNote').val('');
            if (window.wlsToast) wlsToast(<?= $lang === 'tr' ? "'Yedekleme başlatıldı...'" : "'Backup started...'" ?>, 'success');
            pollOmBackupTask((res.data && res.data.task_id) || '');
        } else {
            if (window.wlsToast) wlsToast((res && res.message) || 'Failed', 'error');
        }
    }, 'json').fail(function() { $b.prop('disabled', false); });
}

function runOmBackupAction(act, bkpId, label) {
    var msg = act === 'restore'
        ? (<?= $lang === 'tr' ? "'Sunucu \"' + label + '\" yedeğinden geri yüklensin mi? Mevcut veriler silinir ve işlem sonunda sunucu kapalı kalır.'" : "'Restore VM from backup \"' + label + '\"? Current data will be overwritten and the VM will remain stopped.'" ?>)
        : (<?= $lang === 'tr' ? "'\"' + label + '\" yedeği kalıcı olarak silinsin mi?'" : "'Permanently delete backup \"' + label + '\"?'" ?>);
    if (!window.confirm(msg)) return;
    $.post('ajax/vm_backups.php', { action: act, service_id: omBkpSid, backup_id: bkpId }, function(res) {
        if (res && res.status === 'success') {
            if (window.wlsToast) wlsToast(<?= $lang === 'tr' ? "'İşlem başlatıldı...'" : "'Operation started...'" ?>, 'success');
            if (res.data && res.data.done) loadOmBackups(true);
            else pollOmBackupTask((res.data && res.data.task_id) || '');
        } else {
            if (window.wlsToast) wlsToast((res && res.message) || (<?= $lang === 'tr' ? "'İşlem başarısız'" : "'Action failed'" ?>), 'error');
        }
    }, 'json').fail(function() {
        if (window.wlsToast) wlsToast(<?= $lang === 'tr' ? "'Bağlantı hatası'" : "'Connection error'" ?>, 'error');
    });
}

$(document).keyup(function(e) {
    if (e.key === 'Escape') { closeInspectModal(); closeLinkModal(); closeUnlinkModal(); closeImportOrphanModal(); closeMetricsModal(); closeSnapModal(); closeBackupModal(); }
});

$(document).ready(function() {
    $(document).on('click', '.js-om-snap-act', function() {
        runOmSnapAction($(this).attr('data-act'), $(this).attr('data-snap'));
    });
    $(document).on('click', '.js-om-bkp-act', function() {
        runOmBackupAction($(this).attr('data-act'), $(this).attr('data-bkp-id'), $(this).attr('data-bkp-label'));
    });
    $(document).on('click', '.js-om-import-orphan', function() {
        openImportOrphanModal($(this).attr('data-wls-id') || '');
    });
    $(document).on('click', '.js-om-cancel-orphan', function() {
        cancelOrphanService($(this).attr('data-wls-id') || '', this);
    });
    loadOrderManager();
});
</script>
</body>
</html>
