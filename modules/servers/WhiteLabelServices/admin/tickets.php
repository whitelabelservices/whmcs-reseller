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

$modulePath = __DIR__ . '/../WhiteLabelServices.php';
if (file_exists($modulePath) && !function_exists('WhiteLabelServices_MetaData')) {
    require_once $modulePath;
}

$lang = wls_resolve_lang(true);

$t = [
    'tickets' => $lang === 'tr' ? 'Destek Talepleri' : 'Support Tickets',
    'all_tickets' => $lang === 'tr' ? 'Tüm Ticketlar' : 'All Tickets',
    'new_ticket' => $lang === 'tr' ? 'Yeni Ticket' : 'New Ticket',
    'select_ticket' => $lang === 'tr' ? 'Ticket Seçin' : 'Select a Ticket',
    'select_ticket_desc' => $lang === 'tr' ? 'Görüşmeyi görüntülemek için listeden bir ticket seçin' : 'Choose a ticket from the list to view conversation',
    'reply_placeholder' => $lang === 'tr' ? 'Yanıtınızı buraya yazın...' : 'Type your reply here...',
    'send' => $lang === 'tr' ? 'Yanıt Gönder' : 'Send Reply',
    'department' => $lang === 'tr' ? 'Departman' : 'Department',
    'subject' => $lang === 'tr' ? 'Konu' : 'Subject',
    'message' => $lang === 'tr' ? 'Mesaj' : 'Message',
    'create' => $lang === 'tr' ? 'Ticket Oluştur' : 'Create Ticket',
    'cancel' => $lang === 'tr' ? 'İptal' : 'Cancel',
    'no_tickets' => $lang === 'tr' ? 'Ticket bulunamadı' : 'No tickets found',
    'closed_notice' => $lang === 'tr' ? 'Bu ticket kapalıdır ve yeni yanıt alamaz.' : 'This ticket is closed and cannot receive new replies.',
    'loading' => $lang === 'tr' ? 'Yükleniyor...' : 'Loading...',
    'original_message' => $lang === 'tr' ? 'İlk Mesaj' : 'Original Message',
    'close_ticket' => $lang === 'tr' ? 'Ticketı Kapat' : 'Close Ticket',
    'confirm_close' => $lang === 'tr' ? 'Bu ticketı kapatmak istediğinizden emin misiniz?' : 'Are you sure you want to close this ticket?',
    'reopen_ticket' => $lang === 'tr' ? 'Ticketı Yeniden Aç' : 'Re-Open Ticket',
    'confirm_reopen' => $lang === 'tr' ? 'Bu kapalı ticket yeniden açılsın mı?' : 'Re-open this closed ticket?',
    'attachments' => $lang === 'tr' ? 'Ekler' : 'Attachments',
    'error' => $lang === 'tr' ? 'Lütfen tüm zorunlu alanları doldurun.' : 'Please fill in all required fields.',
    'error_generic' => $lang === 'tr' ? 'Bir hata oluştu.' : 'An error occurred.',
    'conn_error' => $lang === 'tr' ? 'Bağlantı hatası' : 'Connection error',
    'err_load_tickets' => $lang === 'tr' ? 'Destek talepleri yüklenemedi.' : 'Error loading tickets',
    'err_load_ticket' => $lang === 'tr' ? 'Destek talebi yüklenemedi.' : 'Error loading ticket',
    'ticket_created' => $lang === 'tr' ? 'Destek talebi oluşturuldu.' : 'Ticket created',
    'ticket_closed' => $lang === 'tr' ? 'Destek talebi kapatıldı.' : 'Ticket closed',
    'ticket_reopened' => $lang === 'tr' ? 'Destek talebi yeniden açıldı.' : 'Ticket re-opened',
];

$extraStyles = '
    .tickets-layout { display: grid; grid-template-columns: 340px 1fr; gap: 20px; height: calc(100vh - 180px); min-height: 520px; }

    .ticket-panel, .chat-panel {
        background: var(--wls-surface);
        border: 1px solid var(--wls-border);
        border-radius: var(--wls-radius);
        box-shadow: var(--wls-shadow-card);
        overflow: hidden;
        display: flex;
        flex-direction: column;
    }
    .panel-header, .chat-header {
        padding: 16px 18px;
        background: var(--wls-surface-2);
        border-bottom: 1px solid var(--wls-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
    }
    .panel-header h3, .chat-header h3 {
        margin: 0; font-size: 0.94rem; font-weight: 600; color: var(--wls-text);
        display: flex; align-items: center; gap: 8px;
    }
    .btn-new-ticket {
        background: linear-gradient(180deg, #6366f1 0%, #4f46e5 100%);
        color: #fff; border: 1px solid rgba(255,255,255,0.14);
        padding: 7px 13px; border-radius: 8px; font-size: 0.8rem; font-weight: 600;
        cursor: pointer; transition: all 0.15s ease; display: inline-flex; align-items: center; gap: 6px;
    }
    .btn-new-ticket:hover { filter: brightness(1.08); transform: translateY(-1px); }

    .ticket-list { flex: 1; overflow-y: auto; }
    .ticket-item {
        padding: 14px 18px;
        border-bottom: 1px solid var(--wls-border);
        border-left: 3px solid transparent;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .ticket-item:hover { background: var(--wls-hover); }
    .ticket-item.active { background: var(--wls-accent-soft); border-left-color: var(--wls-accent); }
    .ticket-item .ticket-id { font-weight: 700; color: var(--wls-text); font-size: 0.86rem; font-variant-numeric: tabular-nums; }
    .ticket-item .ticket-subject { color: var(--wls-text-secondary); font-size: 0.83rem; margin-top: 3px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .ticket-item .ticket-meta { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-top: 8px; font-size: 0.74rem; color: var(--wls-text-muted); }

    .ticket-status { font-size: 0.72rem; padding: 3px 9px; border-radius: 999px; font-weight: 600; }
    .status-open { background: var(--wls-amber-soft); color: var(--wls-amber); border: 1px solid var(--wls-amber-border); }
    .status-answered { background: var(--wls-emerald-soft); color: var(--wls-emerald); border: 1px solid var(--wls-emerald-border); }
    .status-closed { background: var(--wls-surface-2); color: var(--wls-text-muted); border: 1px solid var(--wls-border); }

    .chat-messages { flex: 1; overflow-y: auto; padding: 20px; background: var(--wls-bg); }
    .message { max-width: 82%; margin-bottom: 14px; padding: 14px 16px; border-radius: 12px; }
    .message-client { background: var(--wls-surface); border: 1px solid var(--wls-border); margin-right: auto; }
    .message-admin { background: var(--wls-accent-soft); border: 1px solid var(--wls-accent-border); margin-left: auto; }
    .message-original { background: var(--wls-surface-2); border: 1px solid var(--wls-amber-border); }
    .message-content { font-size: 0.88rem; line-height: 1.6; color: var(--wls-text); }
    .message-meta { font-size: 0.74rem; color: var(--wls-text-muted); margin-top: 8px; }

    .chat-input { padding: 16px 18px; border-top: 1px solid var(--wls-border); background: var(--wls-surface); }
    .chat-input textarea {
        width: 100%; padding: 11px 14px;
        background: var(--wls-surface-2); border: 1px solid var(--wls-border);
        border-radius: 10px; color: var(--wls-text); font-size: 0.88rem; font-family: inherit; resize: vertical;
    }
    .chat-input textarea:focus { outline: none; border-color: var(--wls-accent); box-shadow: 0 0 0 3px var(--wls-accent-soft); }
    .chat-input .btn-send {
        background: linear-gradient(180deg, #6366f1 0%, #4f46e5 100%);
        color: #fff; border: 1px solid rgba(255,255,255,0.14); padding: 9px 18px; border-radius: 9px;
        margin-top: 10px; cursor: pointer; font-weight: 600; font-size: 0.84rem; transition: all 0.15s ease;
    }
    .chat-input .btn-send:hover { filter: brightness(1.08); transform: translateY(-1px); }

    .empty-state { display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%; padding: 32px; text-align: center; color: var(--wls-text-muted); }
    .empty-state i { font-size: 2.8rem; margin-bottom: 14px; opacity: 0.55; }
    .empty-state h4 { margin: 0 0 6px; color: var(--wls-text); font-weight: 600; }

    .closed-notice { background: var(--wls-rose-soft); color: var(--wls-rose); border-top: 1px solid var(--wls-rose-border); padding: 14px 20px; text-align: center; font-size: 0.85rem; font-weight: 500; }

    .modal-overlay { display: none; position: fixed; inset: 0; background: var(--wls-backdrop); backdrop-filter: blur(6px); z-index: 950; }
    .modal-content {
        position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%);
        background: var(--wls-surface); border: 1px solid var(--wls-border-strong);
        box-shadow: var(--wls-shadow-modal);
        border-radius: 16px; width: 92%; max-width: 520px; overflow: hidden;
    }
    .modal-header {
        background: var(--wls-surface-2); padding: 16px 20px; border-bottom: 1px solid var(--wls-border);
        display: flex; justify-content: space-between; align-items: center;
    }
    .modal-header h4 { margin: 0; color: var(--wls-text); font-size: 1rem; font-weight: 700; display: flex; align-items: center; gap: 8px; }
    .modal-close { background: var(--wls-surface); border: 1px solid var(--wls-border); color: var(--wls-text-secondary); width: 30px; height: 30px; border-radius: 8px; cursor: pointer; }
    .modal-close:hover { color: var(--wls-text); }
    .modal-body { padding: 20px; max-height: 75vh; overflow-y: auto; }
    .modal-footer { padding: 14px 20px; border-top: 1px solid var(--wls-border); display: flex; justify-content: flex-end; gap: 10px; }

    @media (max-width: 1024px) {
        .tickets-layout { grid-template-columns: 1fr; height: auto; }
        .ticket-panel { height: 340px; }
        .chat-panel { height: 460px; }
    }
';
?>
<!DOCTYPE html>
<html lang="<?= wls_e($lang) ?>">
<head>
    <?php wls_render_head('WLS ' . $t['tickets'], $extraStyles); ?>
</head>
<body>
    <?php wls_render_sidebar('tickets', $lang); ?>
    
    <main class="wls-main">
        <div class="wls-page-header">
            <div>
                <div class="wls-page-kicker"><?= $lang === 'tr' ? 'Operasyon & Destek' : 'Operations & Support' ?></div>
                <h1><i class="fas fa-headset"></i> <?= $t['tickets'] ?></h1>
            </div>
        </div>

        <?php wls_render_page_guide('tickets', $lang); ?>
        
        <div class="tickets-layout">
             
            <div class="ticket-panel">
                <div class="panel-header">
                    <h3><i class="fas fa-inbox"></i> <?= $t['all_tickets'] ?></h3>
                    <button class="btn-new-ticket" onclick="openNewTicketModal()">
                        <i class="fas fa-plus"></i> <?= $t['new_ticket'] ?>
                    </button>
                </div>
                <div class="ticket-list" id="ticketList">
                    <div style="padding:40px;text-align:center;color:var(--wls-text-muted);">
                        <i class="fas fa-spinner fa-spin fa-2x"></i>
                        <p style="margin-top:15px;"><?= $t['loading'] ?></p>
                    </div>
                </div>
            </div>
            
             
            <div class="chat-panel">
                <div id="emptyState" class="empty-state">
                    <i class="fas fa-comments"></i>
                    <h4><?= $t['select_ticket'] ?></h4>
                    <p><?= $t['select_ticket_desc'] ?></p>
                </div>
                
                <div id="chatView" style="display:none; height:100%; flex-direction:column;">
                    <div class="chat-header" id="chatHeader">
                        <h3>Ticket</h3>
                        <div style="display:flex; align-items:center; gap:10px;">
                            <span class="ticket-status" id="chatStatus"></span>
                            <button id="closeTicketBtn" class="wls-btn wls-btn-secondary" onclick="closeTicket()" style="display:none; padding:6px 12px; font-size:0.8rem;">
                                <i class="fas fa-times-circle"></i> <?= $t['close_ticket'] ?>
                            </button>
                        </div>
                    </div>
                    <div class="chat-messages" id="chatMessages"></div>
                    
                    <div class="chat-input" id="replyArea">
                        <textarea id="replyMessage" rows="3" placeholder="<?= $t['reply_placeholder'] ?>"></textarea>
                        <button class="btn-send" onclick="sendReply()">
                            <i class="fas fa-paper-plane"></i> <?= $t['send'] ?>
                        </button>
                    </div>
                    
                    <div class="closed-notice" id="closedNotice" style="display:none;">
                        <div style="display:flex;align-items:center;justify-content:center;gap:12px;flex-wrap:wrap;">
                            <span><i class="fas fa-lock"></i> <?= $t['closed_notice'] ?></span>
                            <button type="button" id="reopenTicketBtn" class="wls-btn wls-btn-primary wls-btn-sm" onclick="reopenTicket()">
                                <i class="fas fa-unlock"></i> <?= $t['reopen_ticket'] ?>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

 
<div class="modal-overlay" id="newTicketModal" role="dialog" aria-modal="true" onclick="closeNewTicketModal(event)">
    <div class="modal-content" onclick="event.stopPropagation()">
        <div class="modal-header">
            <h4><i class="fas fa-plus-circle"></i> <?= $t['new_ticket'] ?></h4>
            <button type="button" class="modal-close" aria-label="<?= $lang === 'tr' ? 'Kapat' : 'Close' ?>" onclick="closeNewTicketModal()"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <div class="wls-form-group">
                <label><i class="fas fa-building"></i> <?= $t['department'] ?></label>
                <select id="newDept" style="max-width:100%;"></select>
            </div>
            <div class="wls-form-group">
                <label><i class="fas fa-heading"></i> <?= $t['subject'] ?></label>
                <input type="text" id="newSubj" placeholder="<?= $t['subject'] ?>..." style="max-width:100%;">
            </div>
            <div class="wls-form-group">
                <label><i class="fas fa-comment"></i> <?= $t['message'] ?></label>
                <textarea id="newMsg" rows="5" placeholder="<?= $t['message'] ?>..." style="max-width:100%;"></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button class="wls-btn wls-btn-secondary" onclick="closeNewTicketModal()"><?= $t['cancel'] ?></button>
            <button class="wls-btn wls-btn-primary" onclick="createTicket()">
                <i class="fas fa-paper-plane"></i> <?= $t['create'] ?>
            </button>
        </div>
    </div>
</div>

<script>
var activeId = null;
var activeStatus = null;
var initialDeepLinkId = (typeof URLSearchParams !== 'undefined') ? (new URLSearchParams(window.location.search).get('id') || '') : '';
var lang = <?= json_encode($t) ?>;

$(function() { 
    loadTickets(); 
    loadDepts();
    $("#chatView").hide();
});

function openNewTicketModal() { $("#newTicketModal").fadeIn(200); }
function closeNewTicketModal(e) {
    if(e && e.target !== e.currentTarget) return;
    $("#newTicketModal").fadeOut(200);
}

function loadTickets() {
    $.post("ajax/tickets.php", {action:"list"}, function(d) {
        if(d.status=="success" && d.data.tickets && d.data.tickets.length > 0) {
            var h = "";
            d.data.tickets.forEach(function(t) {
                var statusClass = t.status == "Closed" ? "status-closed" : (t.status == "Open" ? "status-open" : "status-answered");
                h += '<div class="ticket-item" role="button" tabindex="0" data-ticket-id="'+wlsEsc(t.ticket_number)+'" data-status="'+wlsEsc(t.status)+'">';
                h += '<div class="ticket-id">#'+wlsEsc(t.ticket_number)+'</div>';
                h += '<div class="ticket-subject">'+wlsEsc(t.subject)+'</div>';
                h += '<div class="ticket-meta">';
                h += '<span class="ticket-status '+statusClass+'">'+wlsEsc(t.status)+'</span>';
                h += '<span style="color:var(--wls-text-muted);font-size:0.7rem;">'+wlsEsc(t.deptname)+'</span>';
                h += '</div></div>';
            });
            $("#ticketList").html(h);
            $("#ticketList").off("click keydown", ".ticket-item").on("click keydown", ".ticket-item", function(e) {
                if (e.type === "keydown" && e.key !== "Enter" && e.key !== " ") return;
                if (e.type === "keydown") e.preventDefault();
                viewTicket($(this).attr("data-ticket-id"), this, $(this).attr("data-status"));
            });
            if (initialDeepLinkId) {
                var targetId = initialDeepLinkId;
                initialDeepLinkId = '';
                var $match = $("#ticketList .ticket-item").filter(function() {
                    return String($(this).attr("data-ticket-id")) === String(targetId);
                }).first();
                if ($match.length) {
                    viewTicket($match.attr("data-ticket-id"), $match[0], $match.attr("data-status"));
                } else {
                    viewTicket(targetId, null, "");
                }
            }
        } else {
            $("#ticketList").html('<div class="empty-state" style="padding:40px;"><i class="fas fa-inbox"></i><p>' + wlsEsc(lang.no_tickets) + '</p></div>');
        }
    }, "json").fail(function() {
        $("#ticketList").html('<div class="empty-state" style="padding:40px;color:var(--wls-rose);"><i class="fas fa-exclamation-triangle"></i><p>' + wlsEsc(lang.err_load_tickets) + '</p></div>');
    });
}

function loadDepts() {
    $.post("ajax/tickets.php", {action:"departments"}, function(d) {
        if(d.status=="success" && d.data.departments) {
            var h = "";
            d.data.departments.forEach(function(x) { h += '<option value="'+wlsEsc(x.id)+'">'+wlsEsc(x.name)+'</option>'; });
            $("#newDept").html(h);
        }
    }, "json");
}

function viewTicket(id, el, status) {
    activeId = id;
    activeStatus = status;
    $(".ticket-item").removeClass("active");
    $(el).addClass("active");
    $("#emptyState").hide();
    $("#chatView").show().css("display", "flex");
    

    $("#chatMessages").html('<div style="display:flex;flex-direction:column;align-items:center;justify-content:center;height:100%;color:var(--wls-text-muted);"><i class="fas fa-spinner fa-spin fa-2x"></i><p style="margin-top:15px;">' + wlsEsc(lang.loading) + '</p></div>');
    $("#chatHeader h3").html('<i class="fas fa-spinner fa-spin"></i> ' + lang.loading);
    

    if(window.innerWidth <= 768) {
        $('html, body').animate({
            scrollTop: $(".chat-panel").offset().top - 80
        }, 300);
    }
    
    if(status === "Closed") {
        $("#replyArea").hide();
        $("#closedNotice").show();
        $("#closeTicketBtn").hide();
    } else {
        $("#replyArea").show();
        $("#closedNotice").hide();
        $("#closeTicketBtn").show();
    }
    
    $.post("ajax/tickets.php", {action:"view",id:id}, function(d) {
        if(d.status=="success") {
            var t = d.data.ticket;
            var statusClass = t.status == "Closed" ? "status-closed" : (t.status == "Open" ? "status-open" : "status-answered");
            
            $("#chatHeader h3").html('<i class="fas fa-ticket-alt"></i> #'+wlsEsc(t.ticket_number)+' - '+wlsEsc(t.subject));
            $("#chatStatus").attr("class", "ticket-status " + statusClass).text(t.status || '');
            
            function renderAttachments(attList) {
                if (!attList || !attList.length) return '';
                var items = Array.isArray(attList) ? attList : [attList];
                var links = items.map(function(a) {
                    var fname = (typeof a === 'string') ? a : (a.filename || a.file || a.name || '');
                    if (!fname) return '';
                    var label = (typeof a === 'object' && a.original_name) ? a.original_name : fname;
                    return '<a href="ajax/tickets.php?action=attachment&file=' + encodeURIComponent(fname) + '" target="_blank" rel="noopener noreferrer" style="display:inline-flex;align-items:center;gap:5px;padding:3px 9px;border-radius:7px;background:var(--wls-surface-2);border:1px solid var(--wls-border);font-size:0.75rem;color:var(--wls-accent-text);text-decoration:none;margin-right:6px;margin-top:6px;"><i class="fas fa-paperclip"></i> ' + wlsEsc(label) + '</a>';
                }).filter(Boolean).join('');
                return links ? ('<div style="margin-top:6px;">' + links + '</div>') : '';
            }

            var safeBody = wlsEsc(t.body || '').replace(/\n/g,"<br>");
            var h = '<div class="message message-original"><div class="message-content">'+safeBody+renderAttachments(t.attachments || t.attachment)+'</div><div class="message-meta"><i class="fas fa-user"></i> '+wlsEsc(lang.original_message)+' • '+wlsEsc(t.date)+'</div></div>';
            
            if(d.data.replies) d.data.replies.forEach(function(r) {
                var msgClass = r.type=="Admin" ? "message-admin" : "message-client";
                var icon = r.type=="Admin" ? "fas fa-headset" : "fas fa-user";
                var safeReply = wlsEsc(r.body || '').replace(/\n/g,"<br>");
                h += '<div class="message '+msgClass+'"><div class="message-content">'+safeReply+renderAttachments(r.attachments || r.attachment)+'</div><div class="message-meta"><i class="'+icon+'"></i> '+wlsEsc(r.name)+' • '+wlsEsc(r.date)+'</div></div>';
            });
            
            $("#chatMessages").html(h);
            $("#chatMessages").scrollTop($("#chatMessages")[0].scrollHeight);
            
            activeStatus = t.status || activeStatus;
            if(t.status === "Closed") {
                $("#replyArea").hide();
                $("#closedNotice").show();
                $("#closeTicketBtn").hide();
            } else {
                $("#replyArea").show();
                $("#closedNotice").hide();
                $("#closeTicketBtn").show();
            }
        } else {
            $("#chatMessages").html('<div style="text-align:center;padding:40px;color:var(--wls-rose);"><i class="fas fa-exclamation-triangle fa-2x"></i><p style="margin-top:15px;">' + wlsEsc(lang.err_load_ticket) + '</p></div>');
        }
    }, "json").fail(function() {
        $("#chatMessages").html('<div style="text-align:center;padding:40px;color:var(--wls-rose);"><i class="fas fa-exclamation-triangle fa-2x"></i><p style="margin-top:15px;">' + wlsEsc(lang.conn_error) + '</p></div>');
    });
}

function sendReply() {
    if(activeStatus === "Closed") return;
    var m = $("#replyMessage").val();
    if(!m) return;
    
    var btn = $(".btn-send");
    btn.prop("disabled", true).html('<i class="fas fa-spinner fa-spin"></i>');
    
    $.post("ajax/tickets.php", {action:"reply",id:activeId,message:m}, function(d) {
        btn.prop("disabled", false).html('<i class="fas fa-paper-plane"></i> ' + lang.send);
        if(d.status=="success") { 
            $("#replyMessage").val(""); 
            viewTicket(activeId, $(".ticket-item.active"), activeStatus); 
        } else {
            if (typeof window.wlsToast === "function") window.wlsToast(d.message || lang.error_generic, "error");
        }
    }, "json").fail(function() {
        btn.prop("disabled", false).html('<i class="fas fa-paper-plane"></i> ' + lang.send);
        if (typeof window.wlsToast === "function") window.wlsToast(lang.conn_error, "error");
    });
}

function createTicket() {
    var dept = $("#newDept").val();
    var subj = $("#newSubj").val().trim();
    var msg = $("#newMsg").val().trim();
    if (!dept || !subj || !msg) {
        if (typeof window.wlsToast === "function") window.wlsToast(lang.error, "error");
        return;
    }
    var $btn = $("#newTicketModal button.btn-submit, #newTicketModal button[onclick*='createTicket']").first();
    var origHtml = $btn.html();
    $btn.prop("disabled", true).html('<i class="fas fa-spinner fa-spin"></i>');

    $.post("ajax/tickets.php", {action:"create",dept_id:dept,subject:subj,message:msg}, function(d) {
        $btn.prop("disabled", false).html(origHtml);
        if(d.status=="success") {
            closeNewTicketModal();
            $("#newSubj, #newMsg").val("");
            loadTickets();
            if (typeof window.wlsToast === "function") window.wlsToast(d.message || lang.ticket_created, "success");
        } else {
            if (typeof window.wlsToast === "function") window.wlsToast(d.message || lang.error_generic, "error");
        }
    }, "json").fail(function() {
        $btn.prop("disabled", false).html(origHtml);
        if (typeof window.wlsToast === "function") window.wlsToast(lang.conn_error, "error");
    });
}

function closeTicket() {
    if(!activeId) return;
    if(!confirm(lang.confirm_close)) return;

    var btn = $("#closeTicketBtn");
    btn.prop("disabled", true).html('<i class="fas fa-spinner fa-spin"></i>');

    $.post("ajax/tickets.php", {action:"close", id:activeId}, function(d) {
        btn.prop("disabled", false).html('<i class="fas fa-times-circle"></i> ' + wlsEsc(lang.close_ticket));
        if(d.status=="success") {
            activeStatus = "Closed";
            $("#replyArea").hide();
            $("#closedNotice").show();
            $("#closeTicketBtn").hide();
            $("#chatStatus").attr("class", "ticket-status status-closed").text("Closed");
            loadTickets();
            if (typeof window.wlsToast === "function") window.wlsToast(lang.ticket_closed, "success");
        } else {
            if (typeof window.wlsToast === "function") window.wlsToast(d.message || lang.error_generic, "error");
        }
    }, "json").fail(function() {
        btn.prop("disabled", false).html('<i class="fas fa-times-circle"></i> ' + wlsEsc(lang.close_ticket));
        if (typeof window.wlsToast === "function") window.wlsToast(lang.conn_error, "error");
    });
}

function reopenTicket() {
    if(!activeId) return;
    if(!confirm(lang.confirm_reopen)) return;

    var btn = $("#reopenTicketBtn");
    btn.prop("disabled", true).html('<i class="fas fa-spinner fa-spin"></i>');

    $.post("ajax/tickets.php", {action:"reopen", id:activeId}, function(d) {
        btn.prop("disabled", false).html('<i class="fas fa-unlock"></i> ' + wlsEsc(lang.reopen_ticket));
        if(d.status=="success") {
            activeStatus = "Open";
            $("#replyArea").show();
            $("#closedNotice").hide();
            $("#closeTicketBtn").show();
            $("#chatStatus").attr("class", "ticket-status status-open").text("Open");
            loadTickets();
            if (typeof window.wlsToast === "function") window.wlsToast(lang.ticket_reopened, "success");
        } else {
            if (typeof window.wlsToast === "function") window.wlsToast(d.message || lang.error_generic, "error");
        }
    }, "json").fail(function() {
        btn.prop("disabled", false).html('<i class="fas fa-unlock"></i> ' + wlsEsc(lang.reopen_ticket));
        if (typeof window.wlsToast === "function") window.wlsToast(lang.conn_error, "error");
    });
}

$(document).keyup(function(e) { if(e.key === "Escape") closeNewTicketModal(); });
</script>

</body>
</html>
