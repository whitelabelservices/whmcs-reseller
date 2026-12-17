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
try {
    if (Capsule::schema()->hasTable('mod_wls_cancel_tasks')) {
        $pendingQueues += (int) Capsule::table('mod_wls_cancel_tasks')->where('status', 'Pending')->count();
    }
    if (Capsule::schema()->hasTable('mod_wls_upgrade_tasks')) {
        $pendingQueues += (int) Capsule::table('mod_wls_upgrade_tasks')->where('status', 'Pending')->count();
    }
} catch (Throwable $e) {
}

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
        <?php wls_render_page_guide('dashboard', $lang); ?>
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
                    <a href="linked_services.php?lang=<?= wls_e($lang) ?>" style="font-weight:600;"><?= wls_e($t['view_all']) ?> &rarr;</a>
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
                    <span>Reseller Wallet</span>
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
                    <span>Portal Support</span>
                    <a href="tickets.php?lang=<?= wls_e($lang) ?>" style="font-weight:600;"><?= wls_e($t['view_all']) ?> &rarr;</a>
                </div>
            </div>

            <div class="wls-stat-card">
                <div>
                    <div class="wls-stat-top">
                        <span class="wls-stat-label"><?= wls_e($t['system_status']) ?></span>
                        <span class="wls-badge wls-badge-success"><span class="wls-dot"></span> <?= wls_e($t['stable']) ?></span>
                    </div>
                    <div style="font-size:1.05rem;font-weight:700;color:var(--wls-text);margin-top:4px;"><?= wls_e($t['all_systems']) ?></div>
                </div>
                <div class="wls-stat-footer">
                    <div class="wls-loc-strip">
                        <span class="wls-badge wls-badge-neutral">🇹🇷 IST</span>
                        <span class="wls-badge wls-badge-neutral">🇩🇪 FRA</span>
                        <span class="wls-badge wls-badge-neutral">🇺🇸 NYC</span>
                    </div>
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

    <!-- Luxury Add Funds Modal -->
    <div class="wls-modal-backdrop" id="addFundsModal" onclick="if(event.target===this) closeAddFundsModal();">
        <div class="wls-modal-panel">
            <div class="wls-modal-head">
                <h3><i class="fas fa-wallet" style="color:var(--wls-emerald);"></i> <?= wls_e($t['add_funds']) ?></h3>
                <button type="button" class="wls-modal-close" onclick="closeAddFundsModal()"><i class="fas fa-times"></i></button>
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
var addFundsConfig = { min: 1, max: 1000, loaded: false };

function openAddFundsModal() {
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
                $("#addFundsStatus").html('<div class="wls-alert wls-alert-error" style="margin-bottom:0;">' + wlsEsc((d && d.message) || 'Error') + '</div>');
            }
        }, "json").fail(function() {
            $("#addFundsStatus").html('<div class="wls-alert wls-alert-error" style="margin-bottom:0;">Connection error</div>');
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
            $("#addFundsStatus").html('<div class="wls-alert wls-alert-error" style="margin-bottom:0;">' + wlsEsc((d && d.message) || 'Error') + '</div>');
        }
    }, "json").fail(function() {
        $btn.prop("disabled", false).html('<i class="fas fa-check"></i> ' + wlsEsc(dashLang.create_invoice));
        $("#addFundsStatus").html('<div class="wls-alert wls-alert-error" style="margin-bottom:0;">Connection error</div>');
    });
}

$(document).keyup(function(e) { if (e.key === "Escape") closeAddFundsModal(); });

$(document).ready(function() {
    $.post("ajax/get_stats.php", {}, function(data) {
        if (data && data.status == "success") {
            $("#stats-wls-active").text(data.wls_active || 0);
            $("#stats-whmcs-active").text(data.whmcs_active || 0);
            $("#stats-credit").text(data.credit || "0.00");
            $("#stats-debt").text(data.debt || "0.00");
            $("#stats-tickets").text(data.tickets || 0);
        }
    }, "json").fail(function() { $("[id^=stats-]").text("!"); });

    $.post("ajax/get_invoices.php", {}, function(data) {
        if (data && data.status == "success" && data.invoices && data.invoices.length > 0) {
            var baseUrl = (data.endpoint_url && /^https?:\/\//i.test(data.endpoint_url)) ? data.endpoint_url.replace(/\/+$/, '') : '';
            var h = "<div class='table-responsive'><table class='wls-table'><thead><tr><th>#</th><th>" + wlsEsc(dashLang.th_amount) + "</th><th>" + wlsEsc(dashLang.th_status) + "</th><th>" + wlsEsc(dashLang.th_date) + "</th><th>PDF</th></tr></thead><tbody>";
            data.invoices.forEach(function(i) {
                var safeId = encodeURIComponent(String(i.id || ''));
                var link = baseUrl ? (baseUrl + "/clientarea/invoice/" + safeId + "/") : "#";
                var pdfLink = "ajax/invoice_pdf.php?id=" + safeId;
                var sc = i.status == "Paid" ? "wls-badge-success" : "wls-badge-danger";
                h += "<tr><td class='wls-tabular'><a href='" + wlsEsc(link) + "' target='_blank' rel='noopener noreferrer' style='font-weight:600;'>#" + wlsEsc(i.id) + "</a></td><td class='wls-tabular' style='font-weight:600;'>" + wlsEsc(i.total) + "</td><td><span class='wls-badge " + sc + "'>" + wlsEsc(i.status) + "</span></td><td class='wls-tabular' style='color:var(--wls-text-secondary);'>" + wlsEsc(i.date) + "</td><td><a href='" + wlsEsc(pdfLink) + "' class='wls-pdf-btn' title='Download PDF'><i class='fas fa-file-pdf'></i> PDF</a></td></tr>";
            });
            $("#recent-invoices").html(h + "</tbody></table></div>");
        } else {
            $("#recent-invoices").html("<div class='wls-empty-state'>" + wlsEsc(dashLang.no_invoices) + "</div>");
        }
    }, "json").fail(function() {
        $("#recent-invoices").html("<div class='wls-empty-state'>" + wlsEsc(dashLang.no_invoices) + "</div>");
    });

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
                window.location.href = "tickets.php?id=" + encodeURIComponent($(this).attr("data-ticket-id") || "");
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
