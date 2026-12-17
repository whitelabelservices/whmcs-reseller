<?php
 




require_once __DIR__ . '/includes/wls_bootstrap.php';

$whmcsRoot = wls_find_whmcs_root_dir(__DIR__);
if ($whmcsRoot === null || !is_file($whmcsRoot . DIRECTORY_SEPARATOR . 'init.php')) {
    die('WHMCS init.php not found');
}
$initPath = $whmcsRoot . DIRECTORY_SEPARATOR . 'init.php';

require $initPath;

use WHMCS\Database\Capsule;

wls_redirect_if_not_admin_session('client_home');

require_once __DIR__ . '/includes/layout.php';

$adminUser = Capsule::table('tbladmins')->where('id', $_SESSION['adminid'])->first();

$lang = wls_resolve_lang(true);

$t = [
    'dashboard' => $lang === 'tr' ? 'Kontrol Paneli' : 'Dashboard',
    'wls_active' => $lang === 'tr' ? 'WLS Aktif Hizmet' : 'WLS Active',
    'whmcs_active' => $lang === 'tr' ? 'WHMCS Aktif Hizmet' : 'WHMCS Active',
    'credit' => $lang === 'tr' ? 'Kredimiz' : 'Credit',
    'debt' => $lang === 'tr' ? 'Borcumuz' : 'Debt',
    'pending_tickets' => $lang === 'tr' ? 'Bekleyen Ticket' : 'Pending Tickets',
    'system_status' => $lang === 'tr' ? 'Sistem Durumu' : 'System Status',
    'stable' => $lang === 'tr' ? 'Stabil' : 'Stable',
    'recent_tickets' => $lang === 'tr' ? 'Son Destek Talepleri' : 'Recent Tickets',
    'recent_invoices' => $lang === 'tr' ? 'Son Faturalar' : 'Recent Invoices',
    'recent_activity' => $lang === 'tr' ? 'Son Aktiviteler' : 'Recent Activity',
    'loading' => $lang === 'tr' ? 'Yükleniyor...' : 'Loading...',
    'hello' => $lang === 'tr' ? 'Merhaba' : 'Hello',
    'add_funds' => $lang === 'tr' ? 'Bakiye Yükle' : 'Add Funds',
    'amount' => $lang === 'tr' ? 'Tutar' : 'Amount',
    'payment_method' => $lang === 'tr' ? 'Ödeme Yöntemi' : 'Payment Gateway',
    'create_invoice' => $lang === 'tr' ? 'Fatura Oluştur' : 'Create Invoice',
    'cancel' => $lang === 'tr' ? 'İptal' : 'Cancel',
    'pdf' => 'PDF',
    'add_funds_created' => $lang === 'tr' ? 'Bakiye yükleme faturası oluşturuldu!' : 'Add-funds invoice created!',
    'open_invoice' => $lang === 'tr' ? 'Ödeme Sayfasını Aç' : 'Open Invoice to Pay',
    'limits_label' => $lang === 'tr' ? 'Limitler' : 'Limits',
];

$extraStyles = '
    .wls-addfunds-btn {
        margin-top: 8px;
        padding: 5px 12px;
        font-size: 0.78rem;
        border-radius: 6px;
        border: 1px solid rgba(34, 197, 94, 0.35);
        background: rgba(34, 197, 94, 0.15);
        color: #4ade80;
        cursor: pointer;
        transition: all 0.2s;
    }
    .wls-addfunds-btn:hover { background: rgba(34, 197, 94, 0.3); color: #fff; }
    .wls-pdf-btn {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 4px 8px;
        border-radius: 6px;
        background: rgba(239, 68, 68, 0.15);
        border: 1px solid rgba(239, 68, 68, 0.3);
        color: #fca5a5;
        text-decoration: none;
        font-size: 0.75rem;
    }
    .wls-pdf-btn:hover { background: rgba(239, 68, 68, 0.3); color: #fff; }
    .wls-modal-backdrop {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(0,0,0,0.7);
        z-index: 9999;
        align-items: center;
        justify-content: center;
        padding: 16px;
    }
    .wls-modal-box {
        background: #1e293b;
        border: 1px solid rgba(255,255,255,0.12);
        border-radius: 14px;
        width: 100%;
        max-width: 440px;
        padding: 24px;
        color: #e2e8f0;
        box-shadow: 0 25px 50px rgba(0,0,0,0.45);
    }
    .wls-modal-box h3 { margin: 0 0 16px; font-size: 1.15rem; display: flex; align-items: center; gap: 8px; }
    .wls-modal-box label { display: block; font-size: 0.85rem; color: #94a3b8; margin-bottom: 6px; }
    .wls-modal-box input, .wls-modal-box select {
        width: 100%;
        padding: 10px 12px;
        background: rgba(15, 23, 42, 0.8);
        border: 1px solid rgba(255,255,255,0.15);
        border-radius: 8px;
        color: #e2e8f0;
        margin-bottom: 14px;
    }
    .wls-modal-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 8px; }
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
            <h1><i class="fas fa-tachometer-alt"></i> <?= $t['dashboard'] ?></h1>
            <span style="color: #64748b;"><?= $t['hello'] ?>, <?= htmlspecialchars($adminUser->firstname ?? 'Admin') ?></span>
        </div>
        
         
        <div class="wls-stat-grid">
            <div class="wls-stat-card">
                <div class="icon" style="color: #3b82f6;">
                    <i class="fas fa-server"></i>
                </div>
                <div class="value" id="stats-wls-active">-</div>
                <div class="label"><?= $t['wls_active'] ?></div>
            </div>
            
            <div class="wls-stat-card">
                <div class="icon" style="color: #8b5cf6;">
                    <i class="fas fa-cloud"></i>
                </div>
                <div class="value" id="stats-whmcs-active">-</div>
                <div class="label"><?= $t['whmcs_active'] ?></div>
            </div>
            
            <div class="wls-stat-card">
                <div class="icon" style="color: #22c55e;">
                    <i class="fas fa-wallet"></i>
                </div>
                <div class="value" id="stats-credit">-</div>
                <div class="label"><?= $t['credit'] ?></div>
                <button type="button" class="wls-addfunds-btn" onclick="openAddFundsModal()">
                    <i class="fas fa-plus-circle"></i> <?= $t['add_funds'] ?>
                </button>
            </div>
            
            <div class="wls-stat-card">
                <div class="icon" style="color: #f59e0b;">
                    <i class="fas fa-file-invoice-dollar"></i>
                </div>
                <div class="value" id="stats-debt">-</div>
                <div class="label"><?= $t['debt'] ?></div>
            </div>
            
            <div class="wls-stat-card">
                <div class="icon" style="color: #ec4899;">
                    <i class="fas fa-ticket-alt"></i>
                </div>
                <div class="value" id="stats-tickets">-</div>
                <div class="label"><?= $t['pending_tickets'] ?></div>
            </div>
            
            <div class="wls-stat-card">
                <div class="icon" style="color: #10b981;">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="value"><?= $t['stable'] ?></div>
                <div class="label"><?= $t['system_status'] ?></div>
            </div>
        </div>
        
         
        <div class="wls-grid-2">
            <div class="wls-card">
                <div class="wls-card-header">
                    <i class="fas fa-ticket-alt"></i>
                    <h2><?= $t['recent_tickets'] ?></h2>
                </div>
                <div id="recent-tickets">
                    <p style="color: #64748b;"><?= $t['loading'] ?></p>
                </div>
            </div>
            
            <div class="wls-card">
                <div class="wls-card-header">
                    <i class="fas fa-file-invoice"></i>
                    <h2><?= $t['recent_invoices'] ?></h2>
                </div>
                <div id="recent-invoices">
                    <p style="color: #64748b;"><?= $t['loading'] ?></p>
                </div>
            </div>
        </div>
        
        <div class="wls-card">
            <div class="wls-card-header">
                <i class="fas fa-history"></i>
                <h2><?= $t['recent_activity'] ?></h2>
            </div>
            <div id="sync-logs">
                <p style="color: #64748b;"><?= $t['loading'] ?></p>
            </div>
        </div>
    </main>

    <div class="wls-modal-backdrop" id="addFundsModal" onclick="if(event.target===this) closeAddFundsModal();">
        <div class="wls-modal-box">
            <h3><i class="fas fa-wallet" style="color:#4ade80;"></i> <?= $t['add_funds'] ?></h3>
            <div id="addFundsStatus" style="margin-bottom:12px;"></div>
            <div>
                <label for="addFundsAmount"><?= $t['amount'] ?> <small id="addFundsLimits" style="color:#64748b;"></small></label>
                <input type="number" id="addFundsAmount" step="0.01" min="1" placeholder="50.00">
            </div>
            <div>
                <label for="addFundsGateway"><?= $t['payment_method'] ?></label>
                <select id="addFundsGateway">
                    <option value=""><?= $t['loading'] ?></option>
                </select>
            </div>
            <div class="wls-modal-actions">
                <button type="button" class="wls-btn" style="background:rgba(255,255,255,0.08);color:#cbd5e1;" onclick="closeAddFundsModal()"><?= $t['cancel'] ?></button>
                <button type="button" class="wls-btn wls-btn-success" id="btnSubmitAddFunds" onclick="submitAddFunds()">
                    <i class="fas fa-check"></i> <?= $t['create_invoice'] ?>
                </button>
            </div>
        </div>
    </div>

<script>
var dashLang = <?= json_encode($t) ?>;
var addFundsConfig = { min: 1, max: 1000, loaded: false };

function openAddFundsModal() {
    $("#addFundsStatus").empty();
    $("#addFundsModal").css("display", "flex");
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
                $("#addFundsStatus").html('<div style="color:#f87171;font-size:0.85rem;">' + wlsEsc((d && d.message) || 'Error') + '</div>');
            }
        }, "json").fail(function() {
            $("#addFundsStatus").html('<div style="color:#f87171;font-size:0.85rem;">Connection error</div>');
        });
    }
}

function closeAddFundsModal() {
    $("#addFundsModal").hide();
}

function submitAddFunds() {
    var amt = parseFloat($("#addFundsAmount").val());
    var gw = $("#addFundsGateway").val();
    if (isNaN(amt) || amt < addFundsConfig.min || amt > addFundsConfig.max) {
        $("#addFundsStatus").html('<div style="color:#f87171;font-size:0.85rem;">' + wlsEsc(dashLang.limits_label) + ': ' + addFundsConfig.min + ' - ' + addFundsConfig.max + '</div>');
        return;
    }
    if (!gw) return;

    var $btn = $("#btnSubmitAddFunds");
    $btn.prop("disabled", true).html('<i class="fas fa-spinner fa-spin"></i>');
    $("#addFundsStatus").empty();

    $.post("ajax/addfunds.php", {action: "create", amount: amt, gateway: gw}, function(d) {
        $btn.prop("disabled", false).html('<i class="fas fa-check"></i> ' + wlsEsc(dashLang.create_invoice));
        if (d && d.status === "success") {
            var msg = '<div style="padding:10px 12px;border-radius:8px;background:rgba(34,197,94,0.15);border:1px solid rgba(34,197,94,0.3);color:#4ade80;font-size:0.85rem;">';
            msg += wlsEsc(dashLang.add_funds_created) + (d.invoice_id ? ' (#' + wlsEsc(d.invoice_id) + ')' : '');
            if (d.invoice_url && /^https?:\/\//i.test(d.invoice_url)) {
                msg += '<br><a href="' + wlsEsc(d.invoice_url) + '" target="_blank" rel="noopener noreferrer" style="color:#93c5fd;text-decoration:underline;display:inline-block;margin-top:6px;">' + wlsEsc(dashLang.open_invoice) + ' &rarr;</a>';
            }
            msg += '</div>';
            $("#addFundsStatus").html(msg);
        } else {
            $("#addFundsStatus").html('<div style="color:#f87171;font-size:0.85rem;">' + wlsEsc((d && d.message) || 'Error') + '</div>');
        }
    }, "json").fail(function() {
        $btn.prop("disabled", false).html('<i class="fas fa-check"></i> ' + wlsEsc(dashLang.create_invoice));
        $("#addFundsStatus").html('<div style="color:#f87171;font-size:0.85rem;">Connection error</div>');
    });
}

$(document).keyup(function(e) { if (e.key === "Escape") closeAddFundsModal(); });

$(document).ready(function() {
     
    $.post("ajax/get_stats.php", {}, function(data) {
        if(data && data.status == "success") {
            $("#stats-wls-active").text(data.wls_active || 0);
            $("#stats-whmcs-active").text(data.whmcs_active || 0);
            $("#stats-credit").text(data.credit || "0.00");
            $("#stats-debt").text(data.debt || "0.00");
            $("#stats-tickets").text(data.tickets || 0);
        }
    }, "json").fail(function() { $("[id^=stats-]").text("!"); });

     
    $.post("ajax/get_invoices.php", {}, function(data) {
        if(data && data.status == "success" && data.invoices && data.invoices.length > 0) {
            var baseUrl = (data.endpoint_url && /^https?:\/\//i.test(data.endpoint_url)) ? data.endpoint_url.replace(/\/+$/, '') : '';
            var h = "<div class='table-responsive'><table class='wls-table'><thead><tr><th>#</th><th>Amount</th><th>Status</th><th>Date</th><th>PDF</th></tr></thead><tbody>";
            data.invoices.forEach(function(i) {
                var safeId = encodeURIComponent(String(i.id || ''));
                var link = baseUrl ? (baseUrl + "/clientarea/invoice/" + safeId + "/") : "#";
                var pdfLink = "ajax/invoice_pdf.php?id=" + safeId;
                var sc = i.status == "Paid" ? "wls-badge-success" : "wls-badge-danger";
                h += "<tr><td><a href='" + wlsEsc(link) + "' target='_blank' rel='noopener noreferrer' style='color:#60a5fa;'>#" + wlsEsc(i.id) + "</a></td><td>" + wlsEsc(i.total) + "</td><td><span class='wls-badge " + sc + "'>" + wlsEsc(i.status) + "</span></td><td>" + wlsEsc(i.date) + "</td><td><a href='" + wlsEsc(pdfLink) + "' class='wls-pdf-btn' title='Download PDF'><i class='fas fa-file-pdf'></i> PDF</a></td></tr>";
            });
            $("#recent-invoices").html(h + "</tbody></table></div>");
        } else {
            $("#recent-invoices").html("<p style='color:#64748b;'>No invoices</p>");
        }
    }, "json");

    $.post("ajax/get_logs.php", {}, function(data) {
        if(data && data.status == "success" && data.logs && data.logs.length) {
            var h = "<div class='table-responsive'><table class='wls-table'><thead><tr><th>Date</th><th>Activity</th></tr></thead><tbody>";
            data.logs.forEach(function(l) { h += "<tr><td style='white-space:nowrap;'>" + wlsEsc(l.date) + "</td><td>" + wlsEsc(l.description) + "</td></tr>"; });
            $("#sync-logs").html(h + "</tbody></table></div>");
        } else {
            $("#sync-logs").html("<p style='color:#64748b;'>No logs</p>");
        }
    }, "json");

    $.post("ajax/tickets.php", {action: "list"}, function(data) {
        if(data && data.status == "success" && data.data && data.data.tickets && data.data.tickets.length > 0) {
            var tickets = data.data.tickets.slice(0, 5);
            var h = "<div class='table-responsive'><table class='wls-table'><thead><tr><th>#</th><th>Subject</th><th>Status</th><th>Date</th></tr></thead><tbody>";
            tickets.forEach(function(t) {
                var sc = t.status == "Open" ? "wls-badge-warning" : (t.status == "Answered" ? "wls-badge-success" : "wls-badge-info");
                h += "<tr class='js-ticket-row' style='cursor:pointer;' data-ticket-id='" + wlsEsc(t.ticket_number) + "'>";
                h += "<td><strong>#" + wlsEsc(t.ticket_number) + "</strong></td><td>" + wlsEsc(t.subject) + "</td><td><span class='wls-badge " + sc + "'>" + wlsEsc(t.status) + "</span></td><td>" + wlsEsc(t.date) + "</td></tr>";
            });
            $("#recent-tickets").html(h + "</tbody></table></div>");
            $("#recent-tickets").off("click", ".js-ticket-row").on("click", ".js-ticket-row", function() {
                window.location.href = "tickets.php?id=" + encodeURIComponent($(this).attr("data-ticket-id") || "");
            });
        } else {
            $("#recent-tickets").html("<p style='color:#64748b;'>No tickets</p>");
        }
    }, "json");
});
</script>

</body>
</html>
