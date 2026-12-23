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
    'kicker' => $lang === 'tr' ? 'Finansal İstihbarat' : 'Financial Intelligence',
    'title' => $lang === 'tr' ? 'Kâr / MRR & Teklif Simülatörü' : 'P&L, MRR & Quote Simulator',
    'refresh' => $lang === 'tr' ? 'Canlı Yenile' : 'Live Refresh',
    'export_csv' => $lang === 'tr' ? 'CSV İndir' : 'Export CSV',
    'mrr' => $lang === 'tr' ? 'Aylık Gelir (MRR)' : 'Monthly Revenue (MRR)',
    'cost' => $lang === 'tr' ? 'WLS Toptan Maliyet' : 'WLS Wholesale Cost',
    'profit' => $lang === 'tr' ? 'Net Aylık Kâr' : 'Net Monthly Profit',
    'margin' => $lang === 'tr' ? 'Ortalama Kâr Marjı' : 'Average Net Margin',
    'by_location' => $lang === 'tr' ? 'Lokasyona Göre Kârlılık (TR / DE / US)' : 'Profitability by Location (TR / DE / US)',
    'by_plan' => $lang === 'tr' ? 'Pakete Göre Kârlılık' : 'Profitability by Plan',
    'service_pnl' => $lang === 'tr' ? 'Aktif Hizmet Bazlı Kâr/Zarar Tablosu (En Düşük Marj Üstte)' : 'Active Service P&L Breakdown (Lowest Margin First)',
    'simulator' => $lang === 'tr' ? 'Canlı Toptan Maliyet & Kâr Simülatörü' : 'Live Wholesale Cost & Profit Simulator',
    'sim_product' => $lang === 'tr' ? 'WLS Ürün Paketi' : 'WLS Product Plan',
    'sim_cycle' => $lang === 'tr' ? 'Fatura Dönemi' : 'Billing Cycle',
    'sim_margin' => $lang === 'tr' ? 'Hedef Marj (%)' : 'Target Margin (%)',
    'sim_run' => $lang === 'tr' ? 'Canlı Hesapla' : 'Calculate Live Quote',
    'loading' => $lang === 'tr' ? 'Canlı WLS & WHMCS verileri hesaplanıyor...' : 'Calculating live WLS & WHMCS financials...',
];
?>
<!DOCTYPE html>
<html lang="<?= wls_e($lang) ?>">
<head>
    <?php wls_render_head('WLS ' . $t['title']); ?>
</head>
<body>
    <?php wls_render_sidebar('analytics', $lang); ?>

    <main class="wls-main">
        <div class="wls-page-header">
            <div>
                <div class="wls-page-kicker"><?= wls_e($t['kicker']) ?></div>
                <h1><i class="fas fa-chart-pie"></i> <?= wls_e($t['title']) ?></h1>
            </div>
            <div class="wls-page-actions">
                <button type="button" class="wls-btn wls-btn-secondary" onclick="exportPnlCsv()">
                    <i class="fas fa-file-csv"></i> <?= wls_e($t['export_csv']) ?>
                </button>
                <button type="button" class="wls-btn wls-btn-primary" id="btnRefreshPnl" onclick="loadAnalytics()">
                    <i class="fas fa-sync-alt"></i> <?= wls_e($t['refresh']) ?>
                </button>
            </div>
        </div>

        <?php wls_render_page_guide('analytics', $lang); ?>

        <div class="wls-stat-grid">
            <div class="wls-stat-card">
                <div class="wls-stat-top"><span class="wls-stat-label"><?= wls_e($t['mrr']) ?></span><span class="wls-badge wls-badge-info" id="pnlSvcCount">-</span></div>
                <div class="wls-stat-value wls-tabular" id="pnlMrr">-</div>
                <div class="wls-stat-sub">USD / <?= $lang === 'tr' ? 'ay' : 'mo' ?></div>
            </div>
            <div class="wls-stat-card">
                <div class="wls-stat-top"><span class="wls-stat-label"><?= wls_e($t['cost']) ?></span><span class="wls-badge wls-badge-neutral">WLS API</span></div>
                <div class="wls-stat-value wls-tabular" id="pnlCost" style="color:var(--wls-amber);">-</div>
                <div class="wls-stat-sub">USD / <?= $lang === 'tr' ? 'ay' : 'mo' ?></div>
            </div>
            <div class="wls-stat-card">
                <div class="wls-stat-top"><span class="wls-stat-label"><?= wls_e($t['profit']) ?></span><span class="wls-badge wls-badge-success">NET</span></div>
                <div class="wls-stat-value wls-tabular" id="pnlProfit" style="color:var(--wls-emerald);">-</div>
                <div class="wls-stat-sub">USD / <?= $lang === 'tr' ? 'ay' : 'mo' ?></div>
            </div>
            <div class="wls-stat-card">
                <div class="wls-stat-top"><span class="wls-stat-label"><?= wls_e($t['margin']) ?></span><span class="wls-badge wls-badge-danger" id="pnlLossBadge" style="display:none;">0</span></div>
                <div class="wls-stat-value wls-tabular" id="pnlMargin">-</div>
                <div class="wls-stat-sub"><?= $lang === 'tr' ? 'Maliyet üzerinden net marj' : 'Net markup over wholesale cost' ?></div>
            </div>
        </div>

        <div class="wls-grid-2" style="margin-bottom:20px;">
            <div class="wls-card">
                <div class="wls-card-header">
                    <div class="wls-card-header-left">
                        <i class="fas fa-globe"></i>
                        <h2><?= wls_e($t['by_location']) ?></h2>
                    </div>
                </div>
                <div id="pnlLocationBody"><div class="wls-skeleton" style="height:110px;"></div></div>
            </div>

            <div class="wls-card">
                <div class="wls-card-header">
                    <div class="wls-card-header-left">
                        <i class="fas fa-calculator"></i>
                        <h2><?= wls_e($t['simulator']) ?></h2>
                    </div>
                </div>
        <div id="pnlWarningsWrap"></div>
        <div class="wls-grid-3" style="gap:10px;margin-bottom:12px;">
                    <div class="wls-form-group" style="margin:0;">
                        <label><?= wls_e($t['sim_product']) ?></label>
                        <select id="simProd"></select>
                    </div>
                    <div class="wls-form-group" style="margin:0;">
                        <label><?= wls_e($t['sim_cycle']) ?></label>
                        <select id="simCycle">
                            <option value="m"><?= $lang === 'tr' ? 'Aylık (1 ay)' : 'Monthly (1 mo)' ?></option>
                            <option value="q"><?= $lang === 'tr' ? '3 Aylık' : 'Quarterly (3 mo)' ?></option>
                            <option value="s"><?= $lang === 'tr' ? '6 Aylık' : 'Semi-Annual (6 mo)' ?></option>
                            <option value="a"><?= $lang === 'tr' ? 'Yıllık (12 ay)' : 'Annually (12 mo)' ?></option>
                        </select>
                    </div>
                    <div class="wls-form-group" style="margin:0;">
                        <label><?= wls_e($t['sim_margin']) ?></label>
                        <input type="number" id="simMargin" value="25" min="0" max="500" step="1" class="wls-tabular">
                    </div>
                </div>
                <button type="button" class="wls-btn wls-btn-primary wls-btn-sm" id="btnRunSim" onclick="runQuoteSim()">
                    <i class="fas fa-bolt"></i> <?= wls_e($t['sim_run']) ?>
                </button>
                <div id="simResult" style="margin-top:12px;font-size:0.84rem;"></div>
            </div>
        </div>

        <div class="wls-card" style="margin-bottom:20px;">
            <div class="wls-card-header">
                <div class="wls-card-header-left">
                    <i class="fas fa-layer-group"></i>
                    <h2><?= wls_e($t['by_plan']) ?></h2>
                </div>
            </div>
            <div class="table-responsive">
                <table class="wls-table">
                    <thead>
                        <tr>
                            <th><?= $lang === 'tr' ? 'Paket' : 'Plan' ?></th>
                            <th><?= $lang === 'tr' ? 'Aktif' : 'Active' ?></th>
                            <th>MRR (USD)</th>
                            <th><?= $lang === 'tr' ? 'WLS Maliyet' : 'WLS Cost' ?></th>
                            <th><?= $lang === 'tr' ? 'Net Kâr' : 'Net Profit' ?></th>
                            <th><?= $lang === 'tr' ? 'Marj %' : 'Margin %' ?></th>
                        </tr>
                    </thead>
                    <tbody id="pnlPlanBody">
                        <tr><td colspan="6"><div class="wls-skeleton" style="height:36px;"></div></td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="wls-card">
            <div class="wls-card-header">
                <div class="wls-card-header-left">
                    <i class="fas fa-list-alt"></i>
                    <h2><?= wls_e($t['service_pnl']) ?></h2>
                </div>
            </div>
            <div class="table-responsive">
                <table class="wls-table">
                    <thead>
                        <tr>
                            <th>WHMCS</th>
                            <th><?= $lang === 'tr' ? 'Müşteri & Paket' : 'Client & Plan' ?></th>
                            <th><?= $lang === 'tr' ? 'WHMCS Tutar' : 'WHMCS Billed' ?></th>
                            <th>MRR (USD)</th>
                            <th><?= $lang === 'tr' ? 'WLS Maliyet' : 'WLS Cost' ?></th>
                            <th><?= $lang === 'tr' ? 'Net Kâr' : 'Net Profit' ?></th>
                            <th><?= $lang === 'tr' ? 'Marj' : 'Margin' ?></th>
                        </tr>
                    </thead>
                    <tbody id="pnlServiceBody">
                        <tr><td colspan="7"><div class="wls-skeleton" style="height:36px;"></div></td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

<script>
var isTr = <?= $lang === 'tr' ? 'true' : 'false' ?>;
var pnlData = null;

$(document).ready(function() {
    loadAnalytics();
});

function loadAnalytics() {
    var $btn = $("#btnRefreshPnl").prop("disabled", true);
    $.post("ajax/analytics.php", {}, function(d) {
        $btn.prop("disabled", false);
        if (!d || d.status !== "success") {
            if (typeof window.wlsToast === "function") window.wlsToast((d && d.message) || "Failed to load P&L", "error");
            return;
        }
        pnlData = d;
        var warnHtml = '';
        if (d.has_usd_currency === false) {
            warnHtml += '<div class="wls-alert wls-alert-error" style="margin-bottom:12px;display:flex;align-items:center;gap:8px;"><i class="fas fa-exclamation-triangle"></i><span>' + (isTr ? 'WHMCS Para Birimleri altında <strong>USD</strong> tanımlı değil; kâr/zarar rakamları gerçek USD karşılığını yansıtmayabilir.' : '<strong>USD</strong> currency is missing in WHMCS Currencies; P&L figures may not reflect true USD values.') + '</span></div>';
        }
        if (d.portal_truncated) {
            warnHtml += '<div class="wls-alert wls-alert-warning" style="margin-bottom:12px;display:flex;align-items:center;gap:8px;"><i class="fas fa-info-circle"></i><span>' + (isTr ? 'WLS hizmet listesi sayfa sınırına ulaştı; bazı hizmetlerin maliyeti eksik olabilir.' : 'WLS service list hit the pagination cap; some wholesale costs may be omitted.') + '</span></div>';
        }
        $("#pnlWarningsWrap").html(warnHtml);
        var s = d.summary || {};
        $("#pnlSvcCount").text((s.active_services || 0) + (isTr ? ' aktif' : ' active'));
        $("#pnlMrr").text('$' + Number(s.total_mrr_usd || 0).toFixed(2));
        $("#pnlCost").text('$' + Number(s.total_cost_usd || 0).toFixed(2));
        $("#pnlProfit").text('$' + Number(s.net_profit_usd || 0).toFixed(2))
            .css("color", (s.net_profit_usd < 0) ? "var(--wls-rose)" : "var(--wls-emerald)");
        $("#pnlMargin").text(Number(s.avg_margin_pct || 0).toFixed(1) + '%');
        if (s.unprofitable_count > 0) {
            $("#pnlLossBadge").text(s.unprofitable_count + (isTr ? ' zararda' : ' loss')).show();
        } else {
            $("#pnlLossBadge").hide();
        }

        // Populate Simulator product dropdown
        var simOpts = '';
        (d.sim_products || []).forEach(function(pr) {
            simOpts += '<option value="' + wlsEsc(pr.wls_id) + '">' + wlsEsc(pr.name) + ' (#' + wlsEsc(pr.wls_id) + ')</option>';
        });
        $("#simProd").html(simOpts || '<option value="">-</option>');

        // Location breakdown
        var locNames = { tr: isTr ? 'Türkiye (İstanbul)' : 'Türkiye (Istanbul)', de: isTr ? 'Almanya (Frankfurt)' : 'Germany (Frankfurt)', us: isTr ? 'ABD (New York)' : 'USA (New York)' };
        var locHtml = '<div style="display:flex;flex-direction:column;gap:10px;">';
        (d.by_location || []).forEach(function(l) {
            var pColor = l.profit < 0 ? 'var(--wls-rose)' : 'var(--wls-emerald)';
            locHtml += '<div style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 14px;border-radius:10px;background:var(--wls-surface-2);border:1px solid var(--wls-border);">';
            locHtml += '<div style="display:flex;align-items:center;gap:10px;">' + window.wlsFlagSvg(l.code, 'sm') + '<div><strong>' + wlsEsc(locNames[l.code] || l.code.toUpperCase()) + '</strong><div style="font-size:0.74rem;color:var(--wls-text-muted);">' + l.count + (isTr ? ' aktif sunucu' : ' active servers') + '</div></div></div>';
            locHtml += '<div class="wls-tabular" style="text-align:right;font-size:0.82rem;"><div>MRR: <strong>$' + Number(l.mrr).toFixed(2) + '</strong> &bull; ' + (isTr ? 'Maliyet: ' : 'Cost: ') + '$' + Number(l.cost).toFixed(2) + '</div><div style="color:' + pColor + ';font-weight:700;">' + (isTr ? 'Net: ' : 'Net: ') + '$' + Number(l.profit).toFixed(2) + ' (' + Number(l.margin_pct).toFixed(1) + '%)</div></div>';
            locHtml += '</div>';
        });
        locHtml += '</div>';
        $("#pnlLocationBody").html(locHtml);

        // Plan breakdown
        var planHtml = '';
        (d.by_plan || []).forEach(function(pl) {
            var bc = pl.profit < 0 ? 'wls-badge-danger' : (pl.margin_pct < 10 ? 'wls-badge-warning' : 'wls-badge-success');
            planHtml += '<tr><td>' + window.wlsFlagSvg(pl.loc, 'xs') + ' <strong>' + wlsEsc(pl.name) + '</strong></td>'
                + '<td class="wls-tabular">' + pl.count + '</td>'
                + '<td class="wls-tabular">$' + Number(pl.mrr).toFixed(2) + '</td>'
                + '<td class="wls-tabular">$' + Number(pl.cost).toFixed(2) + '</td>'
                + '<td class="wls-tabular" style="font-weight:700;color:' + (pl.profit < 0 ? 'var(--wls-rose)' : 'var(--wls-emerald)') + ';">$' + Number(pl.profit).toFixed(2) + '</td>'
                + '<td><span class="wls-badge ' + bc + ' wls-tabular">' + Number(pl.margin_pct).toFixed(1) + '%</span></td></tr>';
        });
        $("#pnlPlanBody").html(planHtml || '<tr><td colspan="6" style="text-align:center;color:var(--wls-text-muted);">—</td></tr>');

        // Service P&L rows
        var svcHtml = '';
        (d.services || []).forEach(function(sv) {
            var bc = sv.profit_usd < 0 ? 'wls-badge-danger' : (sv.margin_pct < 10 ? 'wls-badge-warning' : 'wls-badge-success');
            svcHtml += '<tr>'
                + '<td class="wls-tabular"><strong>#' + sv.service_id + '</strong><div style="font-size:0.74rem;color:var(--wls-text-muted);">' + wlsEsc(sv.domain) + '</div></td>'
                + '<td>' + window.wlsFlagSvg(sv.location, 'xs') + ' ' + wlsEsc(sv.product_name) + '<div style="font-size:0.74rem;color:var(--wls-text-muted);">' + wlsEsc(sv.client_name) + (sv.wls_service_id ? (' • WLS #' + wlsEsc(sv.wls_service_id)) : '') + '</div></td>'
                + '<td class="wls-tabular">' + Number(sv.whmcs_amount).toFixed(2) + ' ' + wlsEsc(sv.whmcs_currency) + '<div style="font-size:0.72rem;color:var(--wls-text-muted);">' + wlsEsc(sv.whmcs_cycle) + '</div></td>'
                + '<td class="wls-tabular">$' + Number(sv.mrr_usd).toFixed(2) + '</td>'
                + '<td class="wls-tabular">$' + Number(sv.cost_usd).toFixed(2) + '</td>'
                + '<td class="wls-tabular" style="font-weight:700;color:' + (sv.profit_usd < 0 ? 'var(--wls-rose)' : 'var(--wls-emerald)') + ';">$' + Number(sv.profit_usd).toFixed(2) + '</td>'
                + '<td><span class="wls-badge ' + bc + ' wls-tabular">' + Number(sv.margin_pct).toFixed(1) + '%</span></td></tr>';
        });
        $("#pnlServiceBody").html(svcHtml || '<tr><td colspan="7" style="text-align:center;color:var(--wls-text-muted);">—</td></tr>');
    }, "json").fail(function() {
        $btn.prop("disabled", false);
        $("#pnlServiceBody").html('<tr><td colspan="7" style="text-align:center;color:var(--wls-danger);">' + (isTr ? 'Bağlantı hatası' : 'Connection error') + '</td></tr>');
        if (window.wlsToast) window.wlsToast(isTr ? 'Analitik verileri yüklenemedi' : 'Failed to load analytics', 'error');
    });
}

function runQuoteSim() {
    var pid = $("#simProd").val();
    var cyc = $("#simCycle").val();
    var margin = parseFloat($("#simMargin").val()) || 0;
    if (!pid) return;
    var $btn = $("#btnRunSim").prop("disabled", true);
    $("#simResult").html('<div class="wls-skeleton" style="height:44px;"></div>');
    $.post("ajax/billing_actions.php", {action: "quote_simulate", product_id: pid, cycle: cyc}, function(d) {
        $btn.prop("disabled", false);
        if (!d || d.status !== "success") {
            $("#simResult").html('<div class="wls-alert wls-alert-error">' + wlsEsc((d && d.message) || 'Quote failed') + '</div>');
            return;
        }
        var p = d.parsed || {};
        var subtotal = parseFloat(p.subtotal || 0) || 0;
        var taxTotal = parseFloat(p.tax_total || 0) || 0;
        var grossTotal = parseFloat(p.gross_total || 0) || 0;
        if (grossTotal <= 0 && d.quote && d.quote.summary) {
            grossTotal = parseFloat(d.quote.summary.subtotal || d.quote.summary.cost || d.quote.summary.credit || d.quote.summary.total || 0) || 0;
        }
        if (grossTotal <= 0) {
            var errMsg = (p.errors && p.errors.length) ? p.errors.join(', ') : (isTr ? 'Bu dönem için fiyat bulunamadı (bu paket seçili dönemi desteklemiyor olabilir).' : 'No price available for this billing cycle.');
            $("#simResult").html('<div class="wls-alert wls-alert-warning" style="margin:0;"><i class="fas fa-info-circle"></i> <span>' + wlsEsc(errMsg) + '</span></div>');
            return;
        }
        var sell = grossTotal * (1 + margin / 100);
        var sell99 = Math.floor(sell) + 0.99;
        if (sell99 < sell) sell99 = Math.ceil(sell) - 0.01;
        var profit = sell - grossTotal;
        var feesTxt = (d.payments || []).map(function(pm) {
            return wlsEsc(pm.name) + ': ' + wlsEsc(pm.percent_fee) + '%';
        }).join(' • ');
        var h = '<div style="padding:14px 16px;border-radius:11px;background:var(--wls-surface-2);border:1px solid var(--wls-border);">';
        if (p.out_of_stock) {
            h += '<div style="margin-bottom:8px;"><span class="wls-badge wls-badge-warning"><i class="fas fa-exclamation-triangle"></i> ' + (isTr ? 'Stokta Yok' : 'Out of Stock') + '</span></div>';
        }
        h += '<div class="wls-tabular" style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;">';
        h += '<div><div style="font-size:0.72rem;color:var(--wls-text-muted);text-transform:uppercase;font-weight:700;">' + (isTr ? 'WLS Toplam Maliyet' : 'WLS Total Cost') + '</div>'
            + '<div style="font-size:1.15rem;font-weight:800;color:var(--wls-text);margin-top:2px;">$' + grossTotal.toFixed(2) + '</div>'
            + (taxTotal > 0 ? ('<div style="font-size:0.72rem;color:var(--wls-text-muted);">$' + subtotal.toFixed(2) + ' + ' + wlsEsc(p.tax_label || 'Tax') + ' ($' + taxTotal.toFixed(2) + ')</div>') : '')
            + '</div>';
        h += '<div><div style="font-size:0.72rem;color:var(--wls-text-muted);text-transform:uppercase;font-weight:700;">' + (isTr ? 'Önerilen Satış' : 'Recommended Sell') + '</div>'
            + '<div style="font-size:1.15rem;font-weight:800;color:var(--wls-accent-text);margin-top:2px;">$' + sell.toFixed(2) + '</div>'
            + '<div style="font-size:0.72rem;color:var(--wls-text-muted);">.99 ' + (isTr ? 'yuvarlama:' : 'rounded:') + ' <strong>$' + sell99.toFixed(2) + '</strong></div>'
            + '</div>';
        h += '<div><div style="font-size:0.72rem;color:var(--wls-text-muted);text-transform:uppercase;font-weight:700;">' + (isTr ? 'Net Kâr' : 'Net Profit') + '</div>'
            + '<div style="font-size:1.15rem;font-weight:800;color:var(--wls-emerald);margin-top:2px;">+$' + profit.toFixed(2) + '</div>'
            + '<div style="font-size:0.72rem;color:var(--wls-text-muted);">+' + margin.toFixed(0) + '% ' + (isTr ? 'marj' : 'margin') + '</div>'
            + '</div>';
        h += '</div>';
        if (feesTxt) h += '<div style="margin-top:10px;padding-top:8px;border-top:1px solid var(--wls-border);font-size:0.74rem;color:var(--wls-text-muted);">' + (isTr ? 'Ödeme Yöntemi Komisyonları: ' : 'Gateway Fees: ') + feesTxt + '</div>';
        h += '</div>';
        $("#simResult").html(h);
    }, "json").fail(function() {
        $btn.prop("disabled", false);
        $("#simResult").html('<div class="wls-alert wls-alert-error"><i class="fas fa-exclamation-triangle"></i> <span>' + (isTr ? 'Simülatör bağlantı hatası' : 'Simulator connection error') + '</span></div>');
        if (window.wlsToast) window.wlsToast(isTr ? 'Bağlantı hatası' : 'Connection error', 'error');
    });
}

function exportPnlCsv() {
    if (!pnlData || !pnlData.services || !pnlData.services.length) return;
    var safeCell = function(v) {
        var s = String(v === null || v === undefined ? '' : v);
        if (/^[\s]*[=+\-@]|^[\t\r]/.test(s)) s = "'" + s;
        return '"' + s.replace(/"/g, '""') + '"';
    };
    var lines = ['ServiceID,Domain,Client,Plan,Location,WLS_ID,Cycle,Billed,Currency,MRR_USD,Cost_USD,Profit_USD,Margin_Pct'];
    pnlData.services.forEach(function(s) {
        var row = [s.service_id, s.domain, s.client_name, s.product_name, s.location, s.wls_service_id, s.whmcs_cycle, s.whmcs_amount, s.whmcs_currency, s.mrr_usd, s.cost_usd, s.profit_usd, s.margin_pct];
        lines.push(row.map(safeCell).join(','));
    });
    var blob = new Blob([lines.join('\n')], {type: 'text/csv;charset=utf-8;'});
    var url = URL.createObjectURL(blob);
    var a = document.createElement('a');
    a.href = url;
    a.download = 'wls-pnl-' + new Date().toISOString().slice(0, 10) + '.csv';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
}
</script>
</body>
</html>
