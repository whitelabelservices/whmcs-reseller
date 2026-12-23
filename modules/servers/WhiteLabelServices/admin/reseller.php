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
$isTr = ($lang === 'tr');
$adminBaseUrl = function_exists('wls_get_admin_base_url') ? wls_get_admin_base_url() : '../../../../admin';

$t = [
    'title' => $isTr ? 'Bayilik Programı & İndirimler' : 'Reseller Program & Discounts',
    'eyebrow' => $isTr ? 'İndirim Kademeleri, Tasarruf & Özel Paketler' : 'Discount Tiers, Savings & Exclusive Plans',
    'refresh' => $isTr ? 'Yenile' : 'Refresh',
    'tab_overview' => $isTr ? 'Genel Bakış & Planlar' : 'Overview & Plans',
    'tab_packages' => $isTr ? 'Bayiye Özel Paketler' : 'Reseller Packages',
    'tab_services' => $isTr ? 'Plana Sayılan Hizmetler' : 'Qualifying Services',
    'tab_history' => $isTr ? 'Geçmiş' : 'History',
    'loading' => $isTr ? 'Bayilik bilgileri yükleniyor...' : 'Loading reseller program data...',
    'retry' => $isTr ? 'Tekrar Dene' : 'Retry',
    'apply_btn' => $isTr ? 'Başvuruyu Gönder' : 'Submit Application',
    'import_btn' => $isTr ? 'WHMCS\'e Aktar' : 'Import to WHMCS',
    'imported' => $isTr ? 'Aktarıldı' : 'Imported',
    'current_plan' => $isTr ? 'Mevcut Plan' : 'Current Plan',
    'no_extra_disc' => $isTr ? 'Bu paketler zaten temel bayi fiyatlıdır (Kategori #77); Silver/Gold indirimi ayrıca uygulanmaz.' : 'Already base-priced for resellers (Category #77); Silver/Gold tier discounts do not stack on top.',
];

$extraStyles = '
    :root {
        --rs-gold-text: #92400e;
        --rs-gold-soft: rgba(245, 158, 11, 0.14);
        --rs-gold-border: rgba(217, 119, 6, 0.42);
    }
    html.dark, [data-theme="dark"], body.wls-dark {
        --rs-gold-text: #fbbf24;
        --rs-gold-soft: rgba(245, 158, 11, 0.16);
        --rs-gold-border: rgba(251, 191, 36, 0.42);
    }
    .sr-only {
        position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px;
        overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0;
    }
    .rs-hero {
        position: relative;
        overflow: hidden;
        background: linear-gradient(135deg, rgba(79,70,229,0.14) 0%, rgba(14,165,233,0.08) 100%);
        border: 1px solid var(--wls-accent-border);
        border-radius: 16px;
        padding: 22px 24px;
        margin-bottom: 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        flex-wrap: wrap;
    }
    .rs-hero-gold {
        background: linear-gradient(135deg, rgba(245,158,11,0.16) 0%, rgba(217,119,6,0.06) 100%);
        border-color: var(--rs-gold-border);
    }
    .rs-hero-silver {
        background: linear-gradient(135deg, rgba(148,163,184,0.16) 0%, rgba(99,102,241,0.08) 100%);
        border-color: rgba(148,163,184,0.42);
    }
    .rs-tier-pill {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 5px 12px;
        border-radius: 999px;
        font-size: 0.78rem;
        font-weight: 700;
        letter-spacing: 0.02em;
    }
    .rs-tier-gold { background: var(--rs-gold-soft); color: var(--rs-gold-text); border: 1px solid var(--rs-gold-border); }
    .rs-tier-silver { background: rgba(100,116,139,0.18); color: var(--wls-text); border: 1px solid rgba(148,163,184,0.45); }
    .rs-tier-starter { background: var(--wls-accent-soft); color: var(--wls-accent-text); border: 1px solid var(--wls-accent-border); }
    .rs-progress-track {
        width: 100%;
        height: 10px;
        border-radius: 999px;
        background: var(--wls-surface-2);
        border: 1px solid var(--wls-border);
        overflow: hidden;
    }
    .rs-progress-fill {
        height: 100%;
        border-radius: 999px;
        background: linear-gradient(90deg, var(--wls-accent), #0ea5e9);
        transition: width 0.35s ease;
    }
    .rs-stepper {
        display: flex; align-items: center; gap: 10px; flex-wrap: wrap;
        margin-bottom: 14px; padding: 12px 16px; border-radius: 12px;
        background: var(--wls-surface); border: 1px solid var(--wls-border);
    }
    .rs-step { display: inline-flex; align-items: center; gap: 8px; font-size: 0.82rem; font-weight: 600; color: var(--wls-text-muted); }
    .rs-step.done { color: var(--wls-emerald); }
    .rs-step.current { color: var(--wls-accent-text); }
    .rs-step-dot { width: 22px; height: 22px; border-radius: 999px; display: inline-flex; align-items: center; justify-content: center; font-size: 0.7rem; background: var(--wls-surface-2); border: 1px solid var(--wls-border); }
    .rs-step.done .rs-step-dot { background: rgba(16,185,129,0.16); border-color: rgba(16,185,129,0.45); color: var(--wls-emerald); }
    .rs-step.current .rs-step-dot { background: var(--wls-accent-soft); border-color: var(--wls-accent-border); color: var(--wls-accent-text); }
    .rs-step-line { flex: 1; min-width: 18px; height: 2px; background: var(--wls-border); }
    .rs-plans-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px;
    }
    .rs-plan-card {
        background: var(--wls-surface);
        border: 1px solid var(--wls-border);
        border-radius: 15px;
        padding: 20px;
        display: flex;
        flex-direction: column;
        gap: 12px;
        transition: transform 0.16s ease, border-color 0.16s ease;
    }
    .rs-plan-card.current {
        border-color: var(--wls-accent);
        box-shadow: 0 0 0 1px var(--wls-accent-border), var(--wls-shadow-card);
    }
    .rs-plan-rate { font-size: 1.9rem; font-weight: 800; color: var(--wls-text); line-height: 1.1; }
    .rs-plan-benefits { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 7px; font-size: 0.82rem; color: var(--wls-text-secondary); }
    .rs-plan-benefits li { display: flex; align-items: flex-start; gap: 8px; }
    .rs-plan-benefits li i { color: var(--wls-emerald); margin-top: 3px; flex-shrink: 0; }
    .rs-tabs { display: flex; gap: 8px; flex-wrap: nowrap; overflow-x: auto; padding-bottom: 4px; margin-bottom: 16px; }
    .rs-tab-btn {
        display: inline-flex; align-items: center; gap: 8px; white-space: nowrap;
        padding: 9px 15px; border-radius: 11px;
        border: 1px solid var(--wls-border);
        background: var(--wls-surface); color: var(--wls-text-secondary);
        font-size: 0.84rem; font-weight: 600; cursor: pointer;
        transition: border-color 0.15s ease, background 0.15s ease, color 0.15s ease;
    }
    .rs-tab-btn:hover { border-color: var(--wls-border-strong); color: var(--wls-text); }
    .rs-tab-btn.active {
        background: var(--wls-accent-soft);
        color: var(--wls-accent-text);
        border-color: var(--wls-accent-border);
    }
    .rs-tab-pane { display: none; }
    .rs-tab-pane.active { display: block; }
    .rs-timeline { display: flex; flex-direction: column; gap: 10px; }
    .rs-timeline-item {
        display: flex; align-items: center; gap: 14px;
        padding: 13px 16px; border-radius: 12px;
        background: var(--wls-surface-2); border: 1px solid var(--wls-border);
    }
    .rs-tl-icon {
        width: 34px; height: 34px; border-radius: 10px;
        display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;
    }
    .rs-sell-est { display: block; font-size: 0.71rem; color: var(--wls-emerald); font-weight: 600; margin-top: 2px; }
    .rs-char-counter { font-size: 0.75rem; color: var(--wls-text-muted); margin-top: 4px; display: flex; justify-content: space-between; gap: 10px; }
    .rs-char-counter.ok { color: var(--wls-emerald); }
    .rs-char-counter.err { color: var(--wls-rose); }
    .rs-field-err { font-size: 0.78rem; color: var(--wls-rose); margin-top: 5px; display: none; font-weight: 600; }
    #rsPackagesTable, #rsServicesTable { min-width: 720px; }
    @media (max-width: 960px) {
        .rs-plans-grid { grid-template-columns: 1fr; }
    }
    @media (max-width: 600px) {
        .rs-hero { padding: 16px; gap: 14px; }
        .rs-step-line { display: none; }
    }
';
?>
<!DOCTYPE html>
<html lang="<?= wls_e($lang) ?>">
<head>
    <?php wls_render_head('WLS ' . $t['title'], $extraStyles); ?>
</head>
<body>
    <?php wls_render_sidebar('reseller', $lang); ?>

    <main class="wls-main">
        <div class="wls-page-header">
            <div>
                <div class="wls-page-kicker"><?= wls_e($t['eyebrow']) ?></div>
                <h1><i class="fas fa-award" style="color:var(--wls-accent-text);"></i> <?= wls_e($t['title']) ?></h1>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <button type="button" class="wls-btn wls-btn-secondary" id="btnRefreshReseller" onclick="loadResellerData(true)">
                    <i class="fas fa-sync-alt"></i> <?= wls_e($t['refresh']) ?>
                </button>
            </div>
        </div>

        <div id="rsLoading" class="wls-card" style="text-align:center;padding:42px 20px;">
            <i class="fas fa-spinner fa-spin fa-2x" style="color:var(--wls-accent-text);"></i>
            <p style="margin:12px 0 0;color:var(--wls-text-secondary);"><?= wls_e($t['loading']) ?></p>
        </div>

        <div id="rsError" class="wls-card" role="alert" style="display:none;text-align:center;padding:36px 20px;">
            <i class="fas fa-exclamation-triangle fa-2x" style="color:var(--wls-rose);"></i>
            <p id="rsErrorMsg" style="margin:12px 0 16px;color:var(--wls-text);font-weight:600;"></p>
            <button type="button" class="wls-btn wls-btn-primary" onclick="loadResellerData(true)">
                <i class="fas fa-redo"></i> <?= wls_e($t['retry']) ?>
            </button>
        </div>

        <div id="rsApp" style="display:none;">
            <div id="rsSectionWarn" class="wls-alert wls-alert-warning" role="alert" style="display:none;margin-bottom:14px;align-items:center;gap:10px;">
                <i class="fas fa-exclamation-triangle"></i>
                <span id="rsSectionWarnTxt"></span>
            </div>

            <div id="rsPromoWarn" class="wls-alert wls-alert-warning" role="alert" style="display:none;margin-bottom:14px;align-items:center;gap:10px;">
                <i class="fas fa-ticket-alt"></i>
                <span id="rsPromoWarnTxt"></span>
            </div>

            <div id="rsDowngradeWarn" class="wls-alert wls-alert-error" role="alert" style="display:none;margin-bottom:14px;align-items:center;gap:10px;">
                <i class="fas fa-exclamation-circle"></i>
                <span id="rsDowngradeWarnTxt"></span>
            </div>

            <div id="rsHeroWrap"></div>

            <div class="rs-tabs" id="rsTabsBar" role="tablist" aria-label="<?= wls_e($t['title']) ?>">
                <button type="button" class="rs-tab-btn active" role="tab" id="rsTabBtn-overview" aria-controls="rsPane-overview" aria-selected="true" tabindex="0" data-tab="overview" onclick="switchRsTab('overview')">
                    <i class="fas fa-layer-group"></i> <?= wls_e($t['tab_overview']) ?>
                </button>
                <button type="button" class="rs-tab-btn" role="tab" id="rsTabBtn-packages" aria-controls="rsPane-packages" aria-selected="false" tabindex="-1" data-tab="packages" onclick="switchRsTab('packages')">
                    <i class="fas fa-box-open"></i> <?= wls_e($t['tab_packages']) ?> <span class="wls-badge wls-badge-neutral wls-tabular" id="rsPkgCount">0</span>
                </button>
                <button type="button" class="rs-tab-btn" role="tab" id="rsTabBtn-services" aria-controls="rsPane-services" aria-selected="false" tabindex="-1" data-tab="services" onclick="switchRsTab('services')">
                    <i class="fas fa-server"></i> <?= wls_e($t['tab_services']) ?> <span class="wls-badge wls-badge-neutral wls-tabular" id="rsSvcCount">0</span>
                </button>
                <button type="button" class="rs-tab-btn" role="tab" id="rsTabBtn-history" aria-controls="rsPane-history" aria-selected="false" tabindex="-1" data-tab="history" onclick="switchRsTab('history')">
                    <i class="fas fa-history"></i> <?= wls_e($t['tab_history']) ?>
                </button>
            </div>

            <!-- Tab: Overview & Plans -->
            <div class="rs-tab-pane active" id="rsPane-overview" role="tabpanel" aria-labelledby="rsTabBtn-overview">
                <div id="rsApplyWrap" style="display:none;margin-bottom:18px;"></div>
                <div id="rsProgressWrap" style="display:none;margin-bottom:18px;"></div>
                <div id="rsGoldTopupWrap" style="display:none;margin-bottom:18px;"></div>
                <div id="rsTierStepper" class="rs-stepper" style="display:none;"></div>
                <div id="rsPlansGrid" class="rs-plans-grid"></div>
                <p id="rsPlansFootnote" style="margin:12px 0 0;font-size:0.78rem;color:var(--wls-text-muted);"></p>
            </div>

            <!-- Tab: Reseller-Exclusive Packages -->
            <div class="rs-tab-pane" id="rsPane-packages" role="tabpanel" aria-labelledby="rsTabBtn-packages">
                <div class="wls-card">
                    <div class="wls-card-header" style="flex-wrap:wrap;gap:12px;">
                        <div class="wls-card-header-left">
                            <i class="fas fa-box-open"></i>
                            <h2><?= wls_e($t['tab_packages']) ?></h2>
                        </div>
                        <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
                            <label style="display:inline-flex;align-items:center;gap:6px;font-size:0.8rem;color:var(--wls-text-secondary);cursor:pointer;">
                                <input type="checkbox" id="rsImportHidden" checked>
                                <?= $isTr ? 'Taslak (gizli) aktar' : 'Import as hidden draft' ?>
                            </label>
                            <div style="display:inline-flex;align-items:center;gap:6px;">
                                <label for="rsImportMargin" style="font-size:0.8rem;color:var(--wls-text-secondary);"><?= $isTr ? 'Aktarım Marjı (%):' : 'Import Margin (%):' ?></label>
                                <input type="number" id="rsImportMargin" value="20" min="0" max="500" step="0.5" oninput="onRsMarginInput()" style="width:76px;padding:6px 8px;border-radius:8px;border:1px solid var(--wls-border);background:var(--wls-surface-2);color:var(--wls-text);">
                            </div>
                        </div>
                    </div>
                    <div class="wls-alert wls-alert-info" style="margin-bottom:14px;display:flex;align-items:center;gap:9px;">
                        <i class="fas fa-info-circle"></i>
                        <span id="rsPkgNotice"><?= wls_e($t['no_extra_disc']) ?></span>
                    </div>
                    <div class="table-responsive">
                        <table class="wls-table" id="rsPackagesTable">
                            <thead>
                                <tr>
                                    <th><?= $isTr ? 'Paket' : 'Package' ?></th>
                                    <th><?= $isTr ? 'Lokasyon' : 'Location' ?></th>
                                    <th><?= $isTr ? 'Donanım' : 'Specs' ?></th>
                                    <th><?= $isTr ? 'Aylık' : 'Monthly' ?></th>
                                    <th><?= $isTr ? '3 Aylık' : 'Quarterly' ?></th>
                                    <th><?= $isTr ? '6 Aylık' : 'Semi-Annual' ?></th>
                                    <th><?= $isTr ? 'Yıllık' : 'Annual' ?></th>
                                    <th><span class="sr-only"><?= $isTr ? 'İşlemler' : 'Actions' ?></span></th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Tab: Qualifying Services -->
            <div class="rs-tab-pane" id="rsPane-services" role="tabpanel" aria-labelledby="rsTabBtn-services">
                <div class="wls-card">
                    <div class="wls-card-header">
                        <div class="wls-card-header-left">
                            <i class="fas fa-server"></i>
                            <h2><?= wls_e($t['tab_services']) ?></h2>
                        </div>
                        <span class="wls-badge wls-badge-info wls-tabular" id="rsSvcSummary">-</span>
                    </div>
                    <div class="table-responsive">
                        <table class="wls-table" id="rsServicesTable">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th><?= $isTr ? 'Ürün' : 'Product' ?></th>
                                    <th>Hostname</th>
                                    <th><?= $isTr ? 'Durum' : 'Status' ?></th>
                                    <th><?= $isTr ? 'Dönem' : 'Cycle' ?></th>
                                    <th><?= $isTr ? 'Tutar' : 'Amount' ?></th>
                                    <th><?= $isTr ? 'İndirim' : 'Discount' ?></th>
                                    <th><?= $isTr ? 'Sonraki Ödeme' : 'Next Due' ?></th>
                                    <th><?= $isTr ? 'Plana Sayılır' : 'Counts' ?></th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Tab: History -->
            <div class="rs-tab-pane" id="rsPane-history" role="tabpanel" aria-labelledby="rsTabBtn-history">
                <div class="wls-card">
                    <div class="wls-card-header">
                        <div class="wls-card-header-left">
                            <i class="fas fa-history"></i>
                            <h2><?= wls_e($t['tab_history']) ?></h2>
                        </div>
                    </div>
                    <div id="rsHistoryBody" class="rs-timeline"></div>
                </div>
            </div>
        </div>
    </main>

<script>
var uiLang = <?= json_encode($lang) ?>;
var isTr = (uiLang === 'tr');
var adminBaseUrl = <?= json_encode($adminBaseUrl) ?>;
var defaultNoExtraDisc = <?= json_encode($t['no_extra_disc']) ?>;
var rsState = { data: null, activeTab: 'overview', marginDirty: false };

$(document).ready(function() {
    $("#rsTabsBar").on("keydown", "[role='tab']", function(e) {
        var $visible = $("#rsTabsBar [role='tab']:visible");
        var idx = $visible.index(this);
        if (idx === -1) return;
        var nextIdx = idx;
        if (e.key === "ArrowRight") nextIdx = (idx + 1) % $visible.length;
        else if (e.key === "ArrowLeft") nextIdx = (idx - 1 + $visible.length) % $visible.length;
        else if (e.key === "Home") nextIdx = 0;
        else if (e.key === "End") nextIdx = $visible.length - 1;
        else return;
        e.preventDefault();
        var target = $visible.eq(nextIdx);
        target.focus();
        switchRsTab(target.attr("data-tab"));
    });
    loadResellerData(false);
});

function rsToast(msg, type) {
    if (typeof window.wlsToast === 'function') {
        window.wlsToast(msg, type === 'error' ? 'error' : 'success');
    } else {
        alert(msg);
    }
}

function onRsMarginInput() {
    rsState.marginDirty = true;
    if (rsState.data) {
        renderResellerPackages(rsState.data.packages || {});
    }
}

function switchRsTab(tab) {
    rsState.activeTab = tab;
    $("#rsTabsBar .rs-tab-btn").removeClass("active").attr({"aria-selected": "false", "tabindex": "-1"});
    $('#rsTabsBar .rs-tab-btn[data-tab="' + tab + '"]').addClass("active").attr({"aria-selected": "true", "tabindex": "0"});
    $(".rs-tab-pane").removeClass("active").css("display", "");
    $("#rsPane-" + tab).addClass("active");
}

function loadResellerData(force) {
    $("#btnRefreshReseller").prop("disabled", true);
    $("#rsError").hide();
    if (!rsState.data) {
        $("#rsLoading").show();
        $("#rsApp").hide();
    }
    var action = force ? 'refresh' : 'overview';
    $.post("ajax/reseller.php", { action: action, force: force ? 1 : 0, lang: uiLang }, function(d) {
        $("#btnRefreshReseller").prop("disabled", false);
        $("#rsLoading").hide();
        if (!d || d.status !== "success") {
            $("#rsApp").hide();
            $("#rsErrorMsg").text((d && d.message) ? d.message : (isTr ? 'Bayilik bilgileri yüklenemedi.' : 'Failed to load reseller data.'));
            $("#rsError").show();
            return;
        }
        rsState.data = d;
        if (!rsState.marginDirty && typeof d.default_margin === 'number') {
            $("#rsImportMargin").val(d.default_margin);
        }
        renderResellerApp(d);
        $("#rsApp").show();
    }, "json").fail(function() {
        $("#btnRefreshReseller").prop("disabled", false);
        $("#rsLoading").hide();
        $("#rsApp").hide();
        $("#rsErrorMsg").text(isTr ? 'Sunucuya bağlanılamadı.' : 'Could not connect to server.');
        $("#rsError").show();
    });
}

function tierBadgeClass(key) {
    var k = String(key || '').toLowerCase();
    if (k === 'gold') return 'rs-tier-gold';
    if (k === 'silver') return 'rs-tier-silver';
    return 'rs-tier-starter';
}

function formatPlanKey(key) {
    var k = String(key || '').toLowerCase();
    if (k === 'gold') return 'Gold';
    if (k === 'silver') return 'Silver';
    if (k === 'starter') return isTr ? 'Başlangıç' : 'Starter';
    return key ? String(key) : '-';
}

function formatSvcStatus(st) {
    var s = String(st || '').toLowerCase();
    if (!isTr) return st || '-';
    var map = { active: 'Aktif', suspended: 'Askıda', pending: 'Beklemede', terminated: 'Sonlandırıldı', cancelled: 'İptal Edildi', fraud: 'Sahtecilik' };
    return map[s] || (st || '-');
}

function formatBillingCycle(cy) {
    var c = String(cy || '').toLowerCase().replace(/[^a-z]/g, '');
    if (!isTr) return cy || '-';
    var map = { monthly: 'Aylık', quarterly: '3 Aylık', semiannually: '6 Aylık', annually: 'Yıllık', biennially: '2 Yıllık', triennially: '3 Yıllık', onetime: 'Tek Seferlik', free: 'Ücretsiz' };
    return map[c] || (cy || '-');
}

function earnedByLabel(v) {
    if (v === 'topup') return isTr ? 'Bakiye Yükleme (Kalıcı)' : 'Balance Top-up (Permanent)';
    if (v === 'granted') return isTr ? 'Özel Tanımlı' : 'Manually Granted';
    return isTr ? 'Sunucu Sayısı' : 'Server Count';
}

function renderResellerApp(d) {
    var r = d.reseller || {};
    var status = String(r.status || 'none').toLowerCase();
    var plan = r.plan || null;
    var savings = r.savings || null;
    var nextPlan = r.next_plan || null;
    var app = r.application || {};
    var secErrors = d.section_errors || {};

    // Partial sub-endpoint error banner
    var errKeys = Object.keys(secErrors);
    if (errKeys.length > 0) {
        var msgList = errKeys.map(function(k) { return wlsEsc(k) + ': ' + wlsEsc(secErrors[k]); }).join(' · ');
        $("#rsSectionWarnTxt").html((isTr ? 'Bazı bölümler şu an yüklenemedi: ' : 'Some sections could not be loaded: ') + msgList);
        $("#rsSectionWarn").css("display", "flex");
    } else {
        $("#rsSectionWarn").hide();
    }

    // Promo-code override warning
    if (d.promo_code && plan && parseFloat(plan.discount_rate) > 0) {
        $("#rsPromoWarnTxt").html(isTr
            ? 'Ayarlarınızda sabit kupon kodu (<strong>' + wlsEsc(d.promo_code) + '</strong>) tanımlı. Kupon indirimi <strong>%' + wlsEsc(plan.discount_rate) + ' ' + wlsEsc(plan.name) + '</strong> bayilik indiriminin yerine geçer (birleşmez). Kupon oranı daha düşükse Ayarlar ekranından temizleyin.'
            : 'A global promo code (<strong>' + wlsEsc(d.promo_code) + '</strong>) is configured. Coupons replace (never stack with) your <strong>' + wlsEsc(plan.discount_rate) + '% ' + wlsEsc(plan.name) + '</strong> reseller discount.');
        $("#rsPromoWarn").css("display", "flex");
    } else {
        $("#rsPromoWarn").hide();
    }

    // Downgrade warning banner
    if (plan && plan.downgrade) {
        var dg = plan.downgrade;
        $("#rsDowngradeWarnTxt").html(isTr
            ? '<strong>Plan Düşüş Uyarısı:</strong> Aktif sunucu sayınız eşiğin altına indi. <strong>' + wlsEsc(dg.date || '') + '</strong> tarihinde <strong>' + wlsEsc(formatPlanKey(dg.to)) + '</strong> planına düşmemek için <strong>' + wlsEsc(dg.servers_needed_to_keep || 0) + '</strong> aktif sunucu daha gerekiyor.'
            : '<strong>Downgrade Warning:</strong> Server count is below threshold. Add <strong>' + wlsEsc(dg.servers_needed_to_keep || 0) + '</strong> qualifying server(s) before <strong>' + wlsEsc(dg.date || '') + '</strong> to avoid moving to <strong>' + wlsEsc(formatPlanKey(dg.to)) + '</strong>.');
        $("#rsDowngradeWarn").css("display", "flex");
    } else {
        $("#rsDowngradeWarn").hide();
    }

    // Unavailable state (also explicitly restore inline display when switching back from unavailable!)
    if (d.unavailable || status === 'unavailable') {
        $("#rsHeroWrap").html('<div class="wls-card" style="text-align:center;padding:38px 20px;"><i class="fas fa-ban fa-2x" style="color:var(--wls-text-muted);"></i><h3 style="margin:12px 0 6px;">' + (isTr ? 'Bayilik Programı Bu Hesapta Kullanılamıyor' : 'Reseller Program Unavailable') + '</h3><p style="margin:0;color:var(--wls-text-secondary);">' + (isTr ? 'Bu portal hesabında bayilik programı aktif değildir.' : 'The reseller program is not currently enabled for this account.') + '</p></div>');
        $("#rsTabsBar, .rs-tab-pane").hide();
        return;
    }
    $("#rsTabsBar").show();
    $(".rs-tab-pane").css("display", "");

    // Hero Card
    var heroHtml = '';
    if (status === 'active') {
        var pKey = (plan && plan.key) ? String(plan.key).toLowerCase() : 'starter';
        var heroCls = pKey === 'gold' ? 'rs-hero rs-hero-gold' : (pKey === 'silver' ? 'rs-hero rs-hero-silver' : 'rs-hero');
        var pName = (plan && plan.name) ? plan.name : formatPlanKey(pKey);
        var dRate = plan ? (plan.discount_rate || 0) : 0;
        var dAct = plan ? !!plan.discount_active : false;
        var permTxt = (plan && plan.permanent) ? (isTr ? 'Kalıcı Plan' : 'Permanent') : ((plan && plan.valid_until) ? ((isTr ? 'Geçerlilik: ' : 'Valid until: ') + plan.valid_until) : earnedByLabel(plan ? plan.earned_by : 'servers'));
        var savM = savings ? Number(savings.saving_monthly || 0).toFixed(2) : '0.00';
        var savY = savings ? Number(savings.saving_yearly || 0).toFixed(2) : '0.00';
        var savC = (savings && savings.currency) ? savings.currency : 'USD';
        var counted = (r.servers && r.servers.counted !== undefined) ? r.servers.counted : 0;

        heroHtml += '<div class="' + heroCls + '">';
        heroHtml += '<div>';
        heroHtml += '<div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:8px;">';
        heroHtml += '<span class="rs-tier-pill ' + tierBadgeClass(pKey) + '"><i class="fas fa-crown"></i> ' + wlsEsc(pName) + '</span>';
        heroHtml += '<span class="wls-badge ' + (dAct ? 'wls-badge-success' : 'wls-badge-neutral') + '">' + (isTr ? ('%' + wlsEsc(dRate) + ' İndirim') : (wlsEsc(dRate) + '% Discount')) + '</span>';
        heroHtml += '<span class="wls-badge wls-badge-neutral">' + wlsEsc(permTxt) + '</span>';
        heroHtml += '</div>';
        heroHtml += '<div style="font-size:1.55rem;font-weight:800;color:var(--wls-text);">' + wlsEsc(counted) + ' <span style="font-size:0.9rem;font-weight:500;color:var(--wls-text-secondary);">' + (isTr ? 'plana sayılan aktif sunucu' : 'qualifying active servers') + '</span></div>';
        heroHtml += '</div>';
        heroHtml += '<div style="display:flex;gap:18px;flex-wrap:wrap;">';
        heroHtml += '<div class="wls-tabular"><div style="font-size:0.74rem;color:var(--wls-text-muted);font-weight:600;">' + (isTr ? 'AYLIK TASARRUF' : 'MONTHLY SAVING') + '</div><div style="font-size:1.35rem;font-weight:800;color:var(--wls-emerald);">' + wlsEsc(savM) + ' ' + wlsEsc(savC) + '</div></div>';
        heroHtml += '<div class="wls-tabular"><div style="font-size:0.74rem;color:var(--wls-text-muted);font-weight:600;">' + (isTr ? 'YILLIK TASARRUF' : 'YEARLY SAVING') + '</div><div style="font-size:1.35rem;font-weight:800;color:var(--wls-accent-text);">' + wlsEsc(savY) + ' ' + wlsEsc(savC) + '</div></div>';
        heroHtml += '</div></div>';
    } else if (status === 'applied') {
        heroHtml = '<div class="rs-hero"><div><span class="wls-badge wls-badge-warning"><i class="fas fa-hourglass-half"></i> ' + (isTr ? 'Başvurunuz İnceleniyor' : 'Application Pending Review') + '</span><h2 style="margin:10px 0 4px;font-size:1.3rem;">' + (isTr ? 'Bayilik başvurunuz ekibimiz tarafından değerlendiriliyor' : 'Your reseller application is being reviewed') + '</h2><p style="margin:0;color:var(--wls-text-secondary);font-size:0.86rem;">' + (app.applied_at ? ((isTr ? 'Başvuru Tarihi: ' : 'Applied on: ') + wlsEsc(app.applied_at)) : '') + '</p></div></div>';
    } else if (status === 'on_hold') {
        heroHtml = '<div class="rs-hero" style="border-color:rgba(244,63,94,0.45);background:rgba(244,63,94,0.08);"><div><span class="wls-badge wls-badge-danger"><i class="fas fa-pause-circle"></i> ' + (isTr ? 'Hesap İncelemede' : 'Account On Hold') + '</span><h2 style="margin:10px 0 4px;font-size:1.25rem;">' + (isTr ? 'Bayilik hesabınız inceleme altında' : 'Your reseller account is on hold') + '</h2><p style="margin:0;color:var(--wls-text-secondary);font-size:0.85rem;">' + (isTr ? 'Detaylı bilgi için lütfen destek talebi açın.' : 'Please open a support ticket for assistance.') + '</p></div><a href="tickets.php?lang=' + wlsEsc(uiLang) + '" class="wls-btn wls-btn-primary"><i class="fas fa-headset"></i> ' + (isTr ? 'Destek Talebi Aç' : 'Open Ticket') + '</a></div>';
    } else if (status === 'refused' || status === 'closed') {
        var titleTxt = status === 'refused' ? (isTr ? 'Başvurunuz Kabul Edilmedi' : 'Application Not Approved') : (isTr ? 'Bayilik Kapatıldı' : 'Reseller Account Closed');
        var subTxt = app.can_apply_from ? ((isTr ? 'Yeniden başvuru tarihi: ' : 'Eligible to reapply from: ') + wlsEsc(app.can_apply_from)) : (app.can_apply ? (isTr ? 'Aşağıdaki formdan yeniden başvurabilirsiniz.' : 'You may reapply using the form below.') : '');
        heroHtml = '<div class="rs-hero"><div><span class="wls-badge wls-badge-danger">' + titleTxt + '</span><h2 style="margin:10px 0 4px;font-size:1.25rem;">' + titleTxt + '</h2><p style="margin:0;color:var(--wls-text-secondary);font-size:0.85rem;">' + subTxt + '</p></div></div>';
    } else {
        heroHtml = '<div class="rs-hero"><div><span class="wls-badge wls-badge-info"><i class="fas fa-rocket"></i> ' + (isTr ? 'Bayilik Programı' : 'Reseller Program') + '</span><h2 style="margin:10px 0 4px;font-size:1.35rem;">' + (isTr ? 'Kendi markanızla satış yapın, büyüdükçe %20\'ye varan indirim kazanın' : 'Sell under your own brand and unlock up to 20% discount as you grow') + '</h2><p style="margin:0;color:var(--wls-text-secondary);font-size:0.86rem;">' + (isTr ? 'Başvuru yaptığınızda bayilere özel VPS paketlerine hemen erişebilirsiniz.' : 'Submitting an application unlocks access to reseller-exclusive VPS packages.') + '</p></div></div>';
    }
    $("#rsHeroWrap").html(heroHtml);

    // Apply Form (with live 0/1000 counter + inline validation)
    if (app && app.can_apply) {
        var formHtml = '<div class="wls-card">';
        formHtml += '<div class="wls-card-header"><div class="wls-card-header-left"><i class="fas fa-paper-plane"></i><h2>' + (isTr ? 'Bayilik Başvuru Formu' : 'Apply for Reseller Program') + '</h2></div></div>';
        formHtml += '<form id="rsApplyForm" onsubmit="submitResellerApply(event)" novalidate>';
        formHtml += '<div class="wls-grid-2" style="gap:12px;margin-bottom:12px;">';
        formHtml += '<div class="wls-form-group" style="margin:0;"><label for="rsApplyPanel">' + (isTr ? 'Kullandığınız Panel' : 'Billing Panel') + '</label><select id="rsApplyPanel" required><option value="whmcs" selected>WHMCS</option><option value="wisecp">WISECP</option><option value="own">' + (isTr ? 'Kendi Yazılımım' : 'Custom Software') + '</option><option value="none">' + (isTr ? 'Henüz Yok' : 'None Yet') + '</option></select></div>';
        formHtml += '<div class="wls-form-group" style="margin:0;"><label for="rsApplySite">' + (isTr ? 'Web Siteniz (Opsiyonel)' : 'Website (Optional)') + '</label><input type="text" id="rsApplySite" maxlength="190" placeholder="ornek.com"></div>';
        formHtml += '</div>';
        formHtml += '<div class="wls-form-group"><label for="rsApplyAbout">' + (isTr ? 'Ne sattığınız ve müşteri kitleniz (10–1000 karakter)' : 'What you sell & target audience (10–1000 chars)') + '</label>';
        formHtml += '<textarea id="rsApplyAbout" rows="3" maxlength="1000" aria-describedby="rsAboutCounter rsAboutErr" oninput="updateRsAboutCounter()" placeholder="' + (isTr ? 'Hosting firmasıyım, müşterilerime VPS/VDS satıyorum...' : 'We are a hosting provider offering managed VPS servers...') + '"></textarea>';
        formHtml += '<div class="rs-char-counter" id="rsAboutCounter"><span id="rsAboutHint">' + (isTr ? 'En az 10 karakter girin.' : 'Enter at least 10 characters.') + '</span><span id="rsAboutCount">0 / 1000</span></div>';
        formHtml += '<div class="rs-field-err" id="rsAboutErr" role="alert"></div></div>';
        formHtml += '<button type="submit" class="wls-btn wls-btn-primary" id="btnRsApply"><i class="fas fa-paper-plane"></i> <?= wls_e($t['apply_btn']) ?></button>';
        formHtml += '</form></div>';
        $("#rsApplyWrap").html(formHtml).show();
        updateRsAboutCounter();
    } else {
        $("#rsApplyWrap").hide().empty();
    }

    // Next Plan Progress Bar
    if (nextPlan) {
        var pct = Math.max(0, Math.min(100, Number(nextPlan.progress_percent || 0)));
        var progLabel = (isTr ? 'Sıradaki Plan: ' : 'Next Tier: ') + nextPlan.name + ' (' + (isTr ? '%' + nextPlan.discount_rate : nextPlan.discount_rate + '%') + ')';
        var progHtml = '<div class="wls-card">';
        progHtml += '<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:10px;">';
        progHtml += '<div><strong>' + wlsEsc(progLabel) + '</strong></div>';
        progHtml += '<span class="wls-badge wls-badge-info wls-tabular">' + wlsEsc(nextPlan.servers_needed) + (isTr ? ' sunucu daha gerekiyor' : ' more server(s) needed') + ' (' + pct.toFixed(0) + '%)</span>';
        progHtml += '</div>';
        progHtml += '<div class="rs-progress-track" role="progressbar" aria-label="' + wlsEsc(progLabel) + '" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' + pct.toFixed(0) + '"><div class="rs-progress-fill" style="width:' + pct + '%;"></div></div>';
        progHtml += '</div>';
        $("#rsProgressWrap").html(progHtml).show();
    } else {
        $("#rsProgressWrap").hide().empty();
    }

    // Gold Fast-Track Top-up Card (deep-links to Add Funds modal on dashboard)
    if (r.gold_topup && r.gold_topup.amount) {
        var gt = r.gold_topup;
        var gtHtml = '<div class="wls-card" style="display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;border-color:var(--rs-gold-border);">';
        gtHtml += '<div><div style="display:flex;align-items:center;gap:8px;margin-bottom:4px;"><i class="fas fa-bolt" style="color:var(--rs-gold-text);"></i><strong>' + (isTr ? 'Sunucu Sayısını Beklemeden Kalıcı Gold Olun' : 'Fast-Track to Permanent Gold') + '</strong></div>';
        gtHtml += '<p style="margin:0;font-size:0.83rem;color:var(--wls-text-secondary);">' + (isTr
            ? 'Hesabınıza <strong>' + wlsEsc(gt.amount) + ' ' + wlsEsc(gt.currency || 'USD') + '</strong> bakiye yükleyerek doğrudan kalıcı Gold planına geçebilirsiniz. Tutar bakiyenize eklenir.'
            : 'Top up <strong>' + wlsEsc(gt.amount) + ' ' + wlsEsc(gt.currency || 'USD') + '</strong> to unlock Gold permanently. The full amount stays in your wallet balance.') + '</p></div>';
        gtHtml += '<a href="index.php?lang=' + wlsEsc(uiLang) + '&amp;add_funds=' + encodeURIComponent(String(gt.amount)) + '" class="wls-btn wls-btn-secondary"><i class="fas fa-wallet"></i> ' + (isTr ? 'Bakiye Yükle' : 'Add Funds') + '</a></div>';
        $("#rsGoldTopupWrap").html(gtHtml).show();
    } else {
        $("#rsGoldTopupWrap").hide().empty();
    }

    // Plans Comparison Grid & Tier Stepper (dynamic from GET /reseller/plans)
    var plansPayload = d.plans || {};
    var plansList = Array.isArray(plansPayload.plans) ? plansPayload.plans : [];
    if (plansList.length > 0) {
        var curIdx = plansList.findIndex(function(pl) { return !!pl.current; });
        var stepHtml = '';
        plansList.forEach(function(pl, i) {
            if (i > 0) stepHtml += '<span class="rs-step-line" aria-hidden="true"></span>';
            var stCls = (i === curIdx) ? 'current' : ((curIdx >= 0 && i < curIdx) ? 'done' : '');
            var dotIcon = (curIdx >= 0 && i < curIdx) ? '<i class="fas fa-check"></i>' : String(i + 1);
            stepHtml += '<span class="rs-step ' + stCls + '"><span class="rs-step-dot">' + dotIcon + '</span><span>' + wlsEsc(pl.name) + (Number(pl.discount_rate) > 0 ? (' (' + (isTr ? '%' + pl.discount_rate : pl.discount_rate + '%') + ')') : '') + '</span></span>';
        });
        $("#rsTierStepper").html(stepHtml).show();
    } else {
        $("#rsTierStepper").hide();
    }

    var plansHtml = '';
    plansList.forEach(function(pl) {
        var cur = !!pl.current;
        var rangeTxt = pl.servers_to ? (pl.servers_from + '–' + pl.servers_to + (isTr ? ' sunucu' : ' servers')) : (pl.servers_from + '+' + (isTr ? ' sunucu' : ' servers'));
        var rateTxt = Number(pl.discount_rate) > 0 ? (isTr ? ('%' + wlsEsc(pl.discount_rate)) : (wlsEsc(pl.discount_rate) + '%')) : (isTr ? 'Liste Fiyatı' : 'List Price');
        plansHtml += '<div class="rs-plan-card' + (cur ? ' current' : '') + '">';
        plansHtml += '<div style="display:flex;align-items:center;justify-content:space-between;gap:8px;"><span class="rs-tier-pill ' + tierBadgeClass(pl.key) + '">' + wlsEsc(pl.name) + '</span>' + (cur ? '<span class="wls-badge wls-badge-success"><?= wls_e($t['current_plan']) ?></span>' : '') + '</div>';
        plansHtml += '<div class="rs-plan-rate wls-tabular">' + rateTxt + '</div>';
        plansHtml += '<div style="font-size:0.82rem;color:var(--wls-text-muted);font-weight:600;">' + wlsEsc(rangeTxt) + (pl.topup && pl.topup.amount ? (' &bull; ' + (isTr ? 'veya ' : 'or ') + wlsEsc(pl.topup.amount) + ' ' + wlsEsc(pl.topup.currency || 'USD')) : '') + '</div>';
        plansHtml += '<ul class="rs-plan-benefits">';
        (pl.benefits || []).forEach(function(b) {
            plansHtml += '<li><i class="fas fa-check-circle"></i><span>' + wlsEsc(b) + '</span></li>';
        });
        plansHtml += '</ul></div>';
    });
    $("#rsPlansGrid").html(plansHtml);
    if (plansPayload.grace_days) {
        $("#rsPlansFootnote").text(isTr
            ? 'Plan koruma süresi: Sunucu sayınız eşiğin altına indiğinde planınız ' + plansPayload.grace_days + ' gün boyunca korunur.'
            : 'Grace period: Your tier is preserved for ' + plansPayload.grace_days + ' days if qualifying server count drops below threshold.');
    } else {
        $("#rsPlansFootnote").text('');
    }

    // Packages Tab
    renderResellerPackages(d.packages || {});

    // Services Tab
    var svcData = d.services || {};
    var svcs = Array.isArray(svcData.services) ? svcData.services : [];
    var svcCurr = svcData.currency || 'USD';
    $("#rsSvcCount").text(svcData.counted !== undefined ? svcData.counted : svcs.length);
    $("#rsSvcSummary").text((svcData.counted || 0) + ' / ' + (svcData.total || svcs.length) + (isTr ? ' plana sayılan' : ' counted'));
    var showServicesTab = (status === 'active');
    $("#rsTabBtn-services").toggle(showServicesTab);
    var svcRows = '';
    if (svcs.length === 0) {
        svcRows = '<tr><td colspan="9" style="text-align:center;color:var(--wls-text-muted);padding:26px;">' + (isTr ? 'Listelenecek hizmet bulunamadı.' : 'No services found.') + '</td></tr>';
    } else {
        svcs.forEach(function(sv) {
            var discTxt = isTr ? ('%' + (sv.discount_rate || 0)) : ((sv.discount_rate || 0) + '%');
            svcRows += '<tr>';
            svcRows += '<td class="wls-tabular">#' + wlsEsc(sv.id) + '</td>';
            svcRows += '<td><strong>' + wlsEsc(sv.product || '-') + '</strong></td>';
            svcRows += '<td>' + wlsEsc(sv.hostname || '-') + '</td>';
            svcRows += '<td><span class="wls-badge ' + (String(sv.status).toLowerCase() === 'active' ? 'wls-badge-success' : 'wls-badge-warning') + '">' + wlsEsc(formatSvcStatus(sv.status)) + '</span></td>';
            svcRows += '<td>' + wlsEsc(formatBillingCycle(sv.billing_cycle)) + '</td>';
            svcRows += '<td class="wls-tabular">' + Number(sv.amount || 0).toFixed(2) + ' ' + wlsEsc(svcCurr) + '</td>';
            svcRows += '<td class="wls-tabular">' + wlsEsc(discTxt) + ' (-' + Number(sv.discount_amount || 0).toFixed(2) + ')</td>';
            svcRows += '<td class="wls-tabular">' + wlsEsc(sv.next_due || '-') + '</td>';
            svcRows += '<td>' + (sv.counts_towards_plan ? '<span class="wls-badge wls-badge-success"><i class="fas fa-check"></i></span>' : '<span class="wls-badge wls-badge-neutral">—</span>') + '</td>';
            svcRows += '</tr>';
        });
    }
    $("#rsServicesTable tbody").html(svcRows);

    // History Tab
    var hist = (d.history && Array.isArray(d.history.history)) ? d.history.history : [];
    var showHistoryTab = (hist.length > 0 || status === 'active');
    $("#rsTabBtn-history").toggle(showHistoryTab);
    var hHtml = '';
    if (hist.length === 0) {
        hHtml = '<div style="text-align:center;color:var(--wls-text-muted);padding:24px;">' + (isTr ? 'Henüz plan geçmişi yok.' : 'No history entries yet.') + '</div>';
    } else {
        hist.forEach(function(ev) {
            var evType = String(ev.event || '').toLowerCase();
            var icon = 'fa-flag', bg = 'var(--wls-accent-soft)', fg = 'var(--wls-accent-text)';
            var label = isTr ? 'Bayilik Programına Katıldı' : 'Joined Reseller Program';
            if (evType === 'upgrade') {
                icon = 'fa-arrow-up'; bg = 'rgba(16,185,129,0.16)'; fg = 'var(--wls-emerald)';
                label = (isTr ? 'Plan Yükseltildi: ' : 'Upgraded: ') + formatPlanKey(ev.from) + ' → ' + formatPlanKey(ev.to);
            } else if (evType === 'downgrade') {
                icon = 'fa-arrow-down'; bg = 'rgba(244,63,94,0.16)'; fg = 'var(--wls-rose)';
                label = (isTr ? 'Plan Düştü: ' : 'Downgraded: ') + formatPlanKey(ev.from) + ' → ' + formatPlanKey(ev.to);
            } else if (evType === 'topup') {
                icon = 'fa-bolt'; bg = 'var(--rs-gold-soft)'; fg = 'var(--rs-gold-text)';
                label = (isTr ? 'Bakiye ile Kalıcı Plan: ' : 'Top-up Unlock: ') + formatPlanKey(ev.to);
            } else if (evType === 'granted') {
                icon = 'fa-award'; bg = 'var(--rs-gold-soft)'; fg = 'var(--rs-gold-text)';
                label = (isTr ? 'Özel Plan Tanımlandı: ' : 'Plan Granted: ') + formatPlanKey(ev.to);
            } else if (evType === 'applied') {
                icon = 'fa-paper-plane'; label = isTr ? 'Bayilik Başvurusu Gönderildi' : 'Application Submitted';
            } else if (evType === 'closed') {
                icon = 'fa-times-circle'; bg = 'rgba(100,116,139,0.16)'; fg = 'var(--wls-text-muted)';
                label = isTr ? 'Bayilik Kapatıldı' : 'Reseller Account Closed';
            } else if (evType !== 'joined' && evType !== '') {
                label = ev.event;
            }
            hHtml += '<div class="rs-timeline-item">';
            hHtml += '<span class="rs-tl-icon" style="background:' + bg + ';color:' + fg + ';"><i class="fas ' + icon + '"></i></span>';
            hHtml += '<div style="flex:1;"><strong>' + wlsEsc(label) + '</strong><div style="font-size:0.78rem;color:var(--wls-text-muted);">' + wlsEsc(ev.date || '') + (ev.servers !== null && ev.servers !== undefined ? (' &bull; ' + wlsEsc(ev.servers) + (isTr ? ' sunucu' : ' servers')) : '') + '</div></div>';
            hHtml += '</div>';
        });
    }
    $("#rsHistoryBody").html(hHtml);

    // Ensure hidden tab never stays active
    if ((rsState.activeTab === 'services' && !showServicesTab) || (rsState.activeTab === 'history' && !showHistoryTab)) {
        switchRsTab('overview');
    }
}

function renderResellerPackages(pkgData) {
    var pkgs = Array.isArray(pkgData.packages) ? pkgData.packages : [];
    var pkgCurr = pkgData.currency || 'USD';
    var margin = parseFloat($("#rsImportMargin").val());
    if (!isFinite(margin) || margin < 0) margin = 0;
    var marginMult = 1 + (margin / 100);

    $("#rsPkgCount").text(pkgs.length);
    if (!pkgData.can_order) {
        $("#rsPkgNotice").text(isTr
            ? 'Bayilere özel paketleri sipariş etmek için önce bayilik başvurusu göndermeniz gerekir. ' + defaultNoExtraDisc
            : 'Submit a reseller application first to order these packages. ' + defaultNoExtraDisc);
    } else {
        $("#rsPkgNotice").text(defaultNoExtraDisc);
    }
    var pkgRows = '';
    if (pkgs.length === 0) {
        pkgRows = '<tr><td colspan="8" style="text-align:center;color:var(--wls-text-muted);padding:26px;">' + (isTr ? 'Bu portalda listelenen bayiye özel paket yok.' : 'No reseller-exclusive packages listed on this portal.') + '</td></tr>';
    } else {
        pkgs.forEach(function(pk) {
            var pr = pk.prices || {};
            var locCode = String(pk.location || 'tr').toLowerCase();
            var flag = (typeof window.wlsFlagSvg === 'function') ? window.wlsFlagSvg(locCode, 'sm') : '';
            var fmtP = function(c) {
                if (!pr[c] || pr[c].price === undefined || pr[c].price === null) return '—';
                var cost = Number(pr[c].price);
                if (!isFinite(cost)) return '—';
                var estSell = cost * marginMult;
                return cost.toFixed(2) + ' ' + wlsEsc(pkgCurr) + '<span class="rs-sell-est">' + (isTr ? 'Satış: ' : 'Sell: ') + estSell.toFixed(2) + ' ' + wlsEsc(pkgCurr) + '</span>';
            };
            var specParts = [];
            if (pk.cpu !== undefined && pk.cpu !== null && pk.cpu !== '') specParts.push(pk.cpu + ' vCPU');
            if (pk.ram_gb !== undefined && pk.ram_gb !== null && pk.ram_gb !== '') specParts.push(pk.ram_gb + ' GB RAM');
            if (pk.disk_gb !== undefined && pk.disk_gb !== null && pk.disk_gb !== '') specParts.push(pk.disk_gb + ' GB');
            if (pk.traffic_tb !== undefined && pk.traffic_tb !== null && pk.traffic_tb !== '') specParts.push(pk.traffic_tb + ' TB');
            if (pk.port) specParts.push(String(pk.port));
            var specTxt = specParts.join(' · ') || '—';
            var actionHtml = '';
            if (pk.installed && pk.installed.whmcs_id) {
                var editUrl = adminBaseUrl + '/configproducts.php?action=edit&id=' + encodeURIComponent(String(pk.installed.whmcs_id));
                actionHtml = '<a href="' + wlsEsc(editUrl) + '" target="_blank" rel="noopener noreferrer" class="wls-badge wls-badge-success" style="text-decoration:none;"><i class="fas fa-check"></i> <?= wls_e($t['imported']) ?> (#' + wlsEsc(pk.installed.whmcs_id) + ')</a>';
            } else {
                actionHtml = '<button type="button" class="wls-btn wls-btn-primary wls-btn-sm js-import-rs-pkg" data-wls-id="' + wlsEsc(pk.product_id) + '" data-loc="' + wlsEsc(locCode) + '" data-name="' + wlsEsc(locCode.toUpperCase() + ' - ' + pk.name) + '"' + (pkgData.can_order ? '' : ' disabled') + '><i class="fas fa-cloud-download-alt"></i> <?= wls_e($t['import_btn']) ?></button>';
            }
            pkgRows += '<tr>';
            pkgRows += '<td><strong>' + wlsEsc(pk.name || '-') + '</strong> <small style="color:var(--wls-text-muted);">(#' + wlsEsc(pk.product_id) + ')</small></td>';
            pkgRows += '<td>' + flag + ' ' + wlsEsc(pk.city || locCode.toUpperCase()) + '</td>';
            pkgRows += '<td style="font-size:0.8rem;color:var(--wls-text-secondary);">' + wlsEsc(specTxt) + '</td>';
            pkgRows += '<td class="wls-tabular"><strong>' + fmtP('monthly') + '</strong></td>';
            pkgRows += '<td class="wls-tabular">' + fmtP('quarterly') + '</td>';
            pkgRows += '<td class="wls-tabular">' + fmtP('semiannually') + '</td>';
            pkgRows += '<td class="wls-tabular">' + fmtP('annually') + '</td>';
            pkgRows += '<td>' + actionHtml + '</td>';
            pkgRows += '</tr>';
        });
    }
    $("#rsPackagesTable tbody").html(pkgRows);
    $("#rsPackagesTable tbody").off("click", ".js-import-rs-pkg").on("click", ".js-import-rs-pkg", function() {
        importResellerPackage($(this).attr("data-wls-id"), $(this).attr("data-name"), $(this).attr("data-loc"), this);
    });
}

function updateRsAboutCounter() {
    var $ta = $("#rsApplyAbout");
    if (!$ta.length) return;
    var val = String($ta.val() || '');
    var trimmedLen = val.trim().length;
    $("#rsAboutCount").text(val.length + ' / 1000');
    var $ctr = $("#rsAboutCounter");
    var $hint = $("#rsAboutHint");
    if (trimmedLen >= 10) {
        $ctr.removeClass("err").addClass("ok");
        $hint.text(isTr ? '✓ Yeterli uzunlukta.' : '✓ Looks good.');
        $("#rsAboutErr").hide().text('');
        $ta.removeAttr("aria-invalid");
    } else {
        $ctr.removeClass("ok");
        $hint.text(isTr ? ('En az ' + (10 - trimmedLen) + ' karakter daha girin.') : ('Enter ' + (10 - trimmedLen) + ' more character(s).'));
    }
}

function submitResellerApply(e) {
    e.preventDefault();
    var about = ($("#rsApplyAbout").val() || '').trim();
    var panel = ($("#rsApplyPanel").val() || 'whmcs').trim();
    var site = ($("#rsApplySite").val() || '').trim();
    if (about.length < 10) {
        var msg = isTr ? 'Açıklama alanı en az 10 anlamlı karakter olmalıdır (boşluklar sayılmaz).' : 'Description must contain at least 10 non-whitespace characters.';
        $("#rsAboutErr").text(msg).show();
        $("#rsAboutCounter").addClass("err");
        $("#rsApplyAbout").attr("aria-invalid", "true").focus();
        return;
    }
    $("#rsAboutErr").hide().text('');
    $("#rsApplyAbout").removeAttr("aria-invalid");
    $("#btnRsApply").prop("disabled", true).html('<i class="fas fa-spinner fa-spin"></i> ...');
    $.post("ajax/reseller.php", { action: 'apply', about: about, panel: panel, site: site, lang: uiLang }, function(d) {
        $("#btnRsApply").prop("disabled", false).html('<i class="fas fa-paper-plane"></i> <?= wls_e($t['apply_btn']) ?>');
        if (d && d.status === 'success') {
            rsToast(d.message || (isTr ? 'Başvuru gönderildi.' : 'Application submitted.'), 'success');
            loadResellerData(true);
        } else {
            rsToast((d && d.message) || (isTr ? 'Başvuru gönderilemedi.' : 'Application failed.'), 'error');
        }
    }, "json").fail(function() {
        $("#btnRsApply").prop("disabled", false).html('<i class="fas fa-paper-plane"></i> <?= wls_e($t['apply_btn']) ?>');
        rsToast(isTr ? 'Bağlantı hatası oluştu.' : 'Connection error.', 'error');
    });
}

function importResellerPackage(wlsId, name, locCode, btn) {
    var margin = parseFloat($("#rsImportMargin").val());
    if (!isFinite(margin) || margin < 0) margin = 0;
    var hidden = $("#rsImportHidden").is(":checked") ? 1 : 0;
    $(btn).prop("disabled", true).html('<i class="fas fa-spinner fa-spin"></i>');
    $.post("ajax/pricing.php", {
        action: 'create_product',
        wls_id: wlsId,
        name: name,
        location: locCode || '',
        category_id: 77,
        is_reseller_exclusive: 1,
        margin: margin,
        hidden: hidden,
        group_mode: 'reseller',
        lang: uiLang
    }, function(d) {
        if (d && d.status === 'success') {
            rsToast(d.message || (isTr ? 'Ürün WHMCS\'e aktarıldı.' : 'Product imported to WHMCS.'), 'success');
            loadResellerData(true);
        } else {
            $(btn).prop("disabled", false).html('<i class="fas fa-cloud-download-alt"></i> <?= wls_e($t['import_btn']) ?>');
            rsToast((d && d.message) || (isTr ? 'Aktarım başarısız.' : 'Import failed.'), 'error');
        }
    }, "json").fail(function() {
        $(btn).prop("disabled", false).html('<i class="fas fa-cloud-download-alt"></i> <?= wls_e($t['import_btn']) ?>');
        rsToast(isTr ? 'Bağlantı hatası oluştu.' : 'Connection error.', 'error');
    });
}
</script>
</body>
</html>
