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

$lang = wls_resolve_lang(true);

$t = [
    'notifications' => $lang === 'tr' ? 'Bildirimler' : 'Notifications',
    'unread' => $lang === 'tr' ? 'Okunmamış' : 'Unread',
    'read' => $lang === 'tr' ? 'Okunmuş' : 'Read',
    'all' => $lang === 'tr' ? 'Tümü' : 'All',
    'mark_read' => $lang === 'tr' ? 'Okundu İşaretle' : 'Mark as Read',
    'mark_all_read' => $lang === 'tr' ? 'Tümünü Okundu İşaretle' : 'Mark All as Read',
    'no_notifications' => $lang === 'tr' ? 'Bildirim yok' : 'No notifications',
    'loading' => $lang === 'tr' ? 'Yükleniyor...' : 'Loading...',
    'unread_label' => $lang === 'tr' ? 'YENİ' : 'NEW',
    'read_label' => $lang === 'tr' ? 'Okundu' : 'Read',
    'close' => $lang === 'tr' ? 'Kapat' : 'Close',
    'notification_details' => $lang === 'tr' ? 'Bildirim Detayı' : 'Notification Details',
];

$extraStyles = '
    .filter-tabs { display: flex; gap: 8px; margin-bottom: 22px; flex-wrap: wrap; align-items: center; }
    .filter-tab {
        padding: 8px 14px;
        background: var(--wls-surface);
        border: 1px solid var(--wls-border);
        border-radius: 10px;
        color: var(--wls-text-secondary);
        cursor: pointer;
        font-size: 0.84rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        transition: all 0.15s ease;
    }
    .filter-tab:hover { color: var(--wls-text); border-color: var(--wls-border-strong); }
    .filter-tab.active {
        background: var(--wls-accent-soft);
        border-color: var(--wls-accent-border);
        color: var(--wls-accent-text);
    }
    .notification-card {
        background: var(--wls-surface);
        border: 1px solid var(--wls-border);
        border-radius: 13px;
        margin-bottom: 12px;
        padding: 18px 20px;
        cursor: pointer;
        box-shadow: var(--wls-shadow-card);
        transition: all 0.15s ease;
    }
    .notification-card:hover {
        transform: translateY(-1px);
        border-color: var(--wls-border-strong);
    }
    .notification-card.unread { border-left: 3px solid var(--wls-accent); }
    .notification-card.read { opacity: 0.72; }
    .notification-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; margin-bottom: 8px; }
    .notification-title { font-size: 0.94rem; font-weight: 600; color: var(--wls-text); }
    .notification-body { color: var(--wls-text-secondary); line-height: 1.55; margin-bottom: 10px; font-size: 0.86rem; }
    .notification-meta { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
    .notification-date { color: var(--wls-text-muted); font-size: 0.78rem; font-variant-numeric: tabular-nums; }
    .btn-mark-read {
        background: var(--wls-emerald-soft);
        border: 1px solid var(--wls-emerald-border);
        color: var(--wls-emerald);
        padding: 4px 10px;
        border-radius: 7px;
        cursor: pointer;
        font-size: 0.76rem;
        font-weight: 600;
        transition: all 0.15s ease;
    }
    .btn-mark-read:hover { background: var(--wls-emerald); color: #fff; }
    .btn-mark-all-read {
        margin-left: auto;
        background: var(--wls-surface-2);
        border: 1px solid var(--wls-border);
        color: var(--wls-text);
        padding: 8px 14px;
        border-radius: 9px;
        cursor: pointer;
        font-size: 0.82rem;
        font-weight: 600;
        transition: all 0.15s ease;
    }
    .btn-mark-all-read:hover:not(:disabled) { border-color: var(--wls-accent-border); color: var(--wls-accent-text); background: var(--wls-accent-soft); }
    .btn-mark-all-read:disabled { opacity: 0.5; cursor: not-allowed; }
    .empty-state { text-align: center; padding: 52px 20px; color: var(--wls-text-muted); }
    .empty-state i { font-size: 2.4rem; margin-bottom: 12px; opacity: 0.55; }

    .modal-overlay { display: none; position: fixed; inset: 0; background: var(--wls-backdrop); backdrop-filter: blur(6px); z-index: 950; }
    .modal-content {
        position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%);
        background: var(--wls-surface); border: 1px solid var(--wls-border-strong);
        border-radius: 16px; max-width: 780px; width: 94%; max-height: 88vh;
        overflow: hidden; box-shadow: var(--wls-shadow-modal);
    }
    .modal-header {
        background: var(--wls-surface-2); padding: 16px 22px; display: flex; justify-content: space-between; align-items: center;
        border-bottom: 1px solid var(--wls-border);
    }
    .modal-header h3 { margin: 0; font-size: 1rem; font-weight: 700; color: var(--wls-text); display: flex; align-items: center; gap: 8px; }
    .modal-close { background: var(--wls-surface); border: 1px solid var(--wls-border); color: var(--wls-text-secondary); width: 30px; height: 30px; border-radius: 8px; cursor: pointer; }
    .modal-close:hover { color: var(--wls-text); }
    .modal-body { padding: 22px; max-height: 70vh; overflow-y: auto; color: var(--wls-text); }
    .notif-html-frame {
        width: 100%;
        height: 56vh;
        min-height: 360px;
        border: 1px solid var(--wls-border);
        border-radius: 10px;
        background: var(--wls-surface-2);
        display: block;
    }
    .modal-body h4 { margin: 0 0 12px; font-size: 1.05rem; }
    .modal-body .meta-info { display: flex; gap: 16px; margin-bottom: 16px; color: var(--wls-text-muted); font-size: 0.82rem; flex-wrap: wrap; }
    .modal-body .content { line-height: 1.7; color: var(--wls-text-secondary); font-size: 0.9rem; }
    .modal-footer { padding: 14px 22px; border-top: 1px solid var(--wls-border); text-align: right; }

    @media (max-width: 768px) {
        .btn-mark-all-read { margin-left: 0; width: 100%; }
    }
';
?>
<!DOCTYPE html>
<html lang="<?= wls_e($lang) ?>">
<head>
    <?php wls_render_head('WLS ' . $t['notifications'], $extraStyles); ?>
</head>
<body>
    <?php wls_render_sidebar('notifications', $lang); ?>
    
    <main class="wls-main">
        <div class="wls-page-header">
            <div>
                <div class="wls-page-kicker"><?= $lang === 'tr' ? 'Sistem Bildirimleri' : 'System Feed' ?></div>
                <h1><i class="fas fa-bell"></i> <?= $t['notifications'] ?></h1>
            </div>
        </div>

        <?php wls_render_page_guide('notifications', $lang); ?>
        
        <div class="filter-tabs">
            <button class="filter-tab active" onclick="filterNotifications('all')" id="filterAll">
                <i class="fas fa-list"></i> <?= $t['all'] ?> <span id="allCount" class="wls-badge wls-badge-info" style="margin-left:5px;">0</span>
            </button>
            <button class="filter-tab" onclick="filterNotifications('unread')" id="filterUnread">
                <i class="fas fa-envelope"></i> <?= $t['unread'] ?> <span id="unreadCount" class="wls-badge wls-badge-info" style="margin-left:5px;">0</span>
            </button>
            <button class="filter-tab" onclick="filterNotifications('read')" id="filterRead">
                <i class="fas fa-envelope-open"></i> <?= $t['read'] ?> <span id="readCount" class="wls-badge wls-badge-success" style="margin-left:5px;">0</span>
            </button>
            <button type="button" class="btn-mark-all-read" id="btnMarkAllRead" onclick="markAllAsRead()">
                <i class="fas fa-check-double"></i> <?= $t['mark_all_read'] ?>
            </button>
        </div>
        
        <div id="notificationsList">
            <div class="empty-state">
                <i class="fas fa-spinner fa-spin"></i>
                <p><?= $t['loading'] ?></p>
            </div>
        </div>
    </main>

 
<div class="modal-overlay" id="notifModal" role="dialog" aria-modal="true" onclick="closeModal(event)">
    <div class="modal-content" onclick="event.stopPropagation()">
        <div class="modal-header">
            <h3><i class="fas fa-bell"></i> <?= $t['notification_details'] ?></h3>
            <button type="button" class="modal-close" aria-label="<?= $lang === 'tr' ? 'Kapat' : 'Close' ?>" onclick="closeModal()"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body" id="notifModalBody"></div>
        <div class="modal-footer">
            <button class="wls-btn wls-btn-primary" onclick="closeModal()"><?= $t['close'] ?></button>
        </div>
    </div>
</div>

<script>
var lang = <?= json_encode($t) ?>;
var allNotifications = [];
var currentFilter = 'all';

$(document).ready(function() {
    loadNotifications();
});

function isUnreadNotif(n) {
    return n.seen === "0" || n.seen === 0 || n.seen === null || n.seen === undefined;
}

function updateNotificationCounts() {
    var unreadCount = allNotifications.filter(isUnreadNotif).length;
    var readCount = allNotifications.length - unreadCount;
    $("#allCount").text(allNotifications.length);
    $("#unreadCount").text(unreadCount);
    $("#readCount").text(readCount);
    $("#btnMarkAllRead").prop('disabled', unreadCount === 0);
}

function parseNotifTime(val) {
    if (!val) return 0;
    var s = String(val).trim().replace(' ', 'T');
    var t = Date.parse(s);
    return isNaN(t) ? 0 : t;
}

function loadNotifications() {
    $.post("ajax/notifications.php", {action: "list"}, function(d) {
        var notifications = [];
        if(d.status == "success" && d.data) {
            notifications = d.data.notifications || d.data || [];
        }
        if(!Array.isArray(notifications)) notifications = Object.values(notifications);
        
        if(notifications.length > 0) {
            allNotifications = notifications;
            
            allNotifications.sort(function(a, b) {
                var aUnread = isUnreadNotif(a) ? 0 : 1;
                var bUnread = isUnreadNotif(b) ? 0 : 1;
                if(aUnread === bUnread) {
                    return parseNotifTime(b.date_added || b.date) - parseNotifTime(a.date_added || a.date);
                }
                return aUnread - bUnread;
            });
            
            updateNotificationCounts();
            renderNotifications();
        } else {
            allNotifications = [];
            updateNotificationCounts();
            $("#notificationsList").html('<div class="empty-state"><i class="fas fa-bell-slash"></i><p>' + lang.no_notifications + '</p></div>');
        }
    }, "json").fail(function() {
        allNotifications = [];
        updateNotificationCounts();
        $("#notificationsList").html('<div class="empty-state"><i class="fas fa-exclamation-triangle"></i><p>' + (<?= $lang === 'tr' ? "'Bildirimler yüklenemedi'" : "'Error loading notifications'" ?>) + '</p></div>');
    });
}

function htmlToPlainExcerpt(raw, maxLen) {
    var str = String(raw || '');
    str = str
        .replace(/<!--[\s\S]*?-->/g, ' ')
        .replace(/<head\b[^>]*>[\s\S]*?<\/head>/gi, ' ')
        .replace(/<style\b[^>]*>[\s\S]*?<\/style>/gi, ' ')
        .replace(/<script\b[^>]*>[\s\S]*?<\/script>/gi, ' ')
        .replace(/<noscript\b[^>]*>[\s\S]*?<\/noscript>/gi, ' ');
    var text = str;
    try {
        var doc = new DOMParser().parseFromString(str, 'text/html');
        text = (doc && doc.body && doc.body.textContent) ? doc.body.textContent : str.replace(/<[^>]*>/g, ' ');
    } catch (e) {
        text = str.replace(/<[^>]*>/g, ' ');
    }
    text = text.replace(/\s+/g, ' ').trim();
    if (maxLen && text.length > maxLen) {
        return text.substring(0, maxLen).trim() + '...';
    }
    return text;
}

function buildSafeHtmlSrcdoc(raw) {
    var cleaned = String(raw || '')
        .replace(/<script\b[^>]*>[\s\S]*?<\/script>/gi, '')
        .replace(/\son[a-z]+\s*=\s*(?:"[^"]*"|'[^']*'|[^\s>]+)/gi, '')
        .replace(/(href|src)\s*=\s*(["'])\s*javascript:[^"']*\2/gi, '$1="#"');
    var isDark = document.documentElement.getAttribute('data-wls-theme') !== 'pearl';
    var baseTag = '<base target="_blank" rel="noopener noreferrer">';
    var darkOverride = isDark ? '<style>:root{color-scheme:dark;}html,body{background:#111520 !important;color:#e2e8f0 !important;}a{color:#818cf8 !important;}table,td,th,div,p,span{border-color:rgba(255,255,255,0.12);}</style>' : '';
    if (/<\/head>/i.test(cleaned)) {
        cleaned = cleaned.replace(/<head\b[^>]*>/i, '$&' + baseTag);
        cleaned = cleaned.replace(/<\/head>/i, darkOverride + '</head>');
    } else if (/<head\b[^>]*>/i.test(cleaned)) {
        cleaned = cleaned.replace(/<head\b[^>]*>/i, '$&' + baseTag + darkOverride);
    } else if (/<html\b[^>]*>/i.test(cleaned)) {
        cleaned = cleaned.replace(/<html\b[^>]*>/i, '$&<head><meta charset="utf-8">' + baseTag + darkOverride + '</head>');
    } else {
        var bgCol = isDark ? '#111520' : '#ffffff';
        var txtCol = isDark ? '#e2e8f0' : '#1e293b';
        var lnkCol = isDark ? '#818cf8' : '#4f46e5';
        var cs = isDark ? ':root{color-scheme:dark;}' : '';
        var imp = isDark ? ' !important' : '';
        cleaned = '<!DOCTYPE html><html><head><meta charset="utf-8">' + baseTag
            + '<style>' + cs + 'html,body{margin:16px;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;font-size:14px;line-height:1.6;background:' + bgCol + imp + ';color:' + txtCol + imp + ';word-wrap:break-word;}a{color:' + lnkCol + imp + ';}img{max-width:100%;height:auto;}</style>'
            + '</head><body>' + cleaned + '</body></html>';
    }
    return cleaned;
}

function isHtmlMarkup(str) {
    return /<(?:html|head|body|table|tr|td|div|p|br|a|img|style|h[1-6]|ul|ol|li|strong|span)\b/i.test(String(str || ''));
}

function renderNotifications() {
    var filtered = allNotifications;
    
    if(currentFilter == 'unread') filtered = allNotifications.filter(n => isUnreadNotif(n));
    else if(currentFilter == 'read') filtered = allNotifications.filter(n => !isUnreadNotif(n));
    
    if(filtered.length == 0) {
        $("#notificationsList").html('<div class="empty-state"><i class="fas fa-bell-slash"></i><p>' + lang.no_notifications + '</p></div>');
        return;
    }
    
    var html = '';
    filtered.forEach(function(n) {
        var isUnread = isUnreadNotif(n);
        var cardClass = isUnread ? 'unread' : 'read';
        var badgeClass = isUnread ? 'wls-badge-info' : 'wls-badge-success';
        var badgeText = isUnread ? lang.unread_label : lang.read_label;
        
        var bodyText = htmlToPlainExcerpt(n.body || n.content || n.message || '', 200);
        var safeId = wlsEsc(n.id);
        
        html += '<div class="notification-card ' + cardClass + '" role="button" tabindex="0" id="notif-' + safeId + '" data-notif-id="' + safeId + '">';
        html += '<div class="notification-header">';
        html += '<span class="notification-title">' + wlsEsc(n.subject || n.title || 'Notification') + '</span>';
        html += '<span class="wls-badge ' + badgeClass + '">' + wlsEsc(badgeText) + '</span>';
        html += '</div>';
        html += '<div class="notification-body">' + wlsEsc(bodyText) + '</div>';
        html += '<div class="notification-meta">';
        html += '<span class="notification-date"><i class="fas fa-clock"></i> ' + wlsEsc(n.date_added || n.date || '') + '</span>';
        if(isUnread) {
            html += '<button type="button" class="btn-mark-read js-mark-read" data-notif-id="' + safeId + '"><i class="fas fa-check"></i> ' + wlsEsc(lang.mark_read) + '</button>';
        }
        html += '</div></div>';
    });
    
    $("#notificationsList").html(html);
    $("#notificationsList").off("click keydown", ".notification-card").on("click keydown", ".notification-card", function(e) {
        if (e.type === "keydown" && e.key !== "Enter" && e.key !== " ") return;
        if (e.type === "keydown") e.preventDefault();
        viewNotification($(this).attr("data-notif-id"));
    });
    $("#notificationsList").off("click", ".js-mark-read").on("click", ".js-mark-read", function(e) {
        e.stopPropagation();
        markAsRead($(this).attr("data-notif-id"));
    });
}

function filterNotifications(filter) {
    currentFilter = filter;
    $(".filter-tab").removeClass("active");
    $("#filter" + filter.charAt(0).toUpperCase() + filter.slice(1)).addClass("active");
    renderNotifications();
}

function markAsRead(id) {
    $.post("ajax/notifications.php", {action: "ack", id: id}, function(d) {
        if(d && d.status == "success") {
            allNotifications = allNotifications.map(function(n) {
                if(String(n.id) === String(id)) n.seen = 1;
                return n;
            });
            updateNotificationCounts();
            renderNotifications();
        } else if (typeof window.wlsToast === "function") {
            window.wlsToast((d && d.message) ? d.message : (<?= $lang === 'tr' ? "'İşlem başarısız'" : "'Action failed'" ?>), "error");
        }
    }, "json").fail(function() {
        if (typeof window.wlsToast === "function") {
            window.wlsToast(<?= $lang === 'tr' ? "'Bağlantı hatası'" : "'Connection error'" ?>, "error");
        }
    });
}

function markAllAsRead() {
    var unread = allNotifications.filter(isUnreadNotif);
    if (unread.length === 0) {
        return;
    }

    $("#btnMarkAllRead").prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> ' + lang.mark_all_read);

    $.post("ajax/notifications.php", {action: "ack_all"}, function(d) {
        if (d.status == "success") {
            allNotifications = allNotifications.map(function(n) {
                n.seen = 1;
                return n;
            });
            renderNotifications();
        }
        $("#btnMarkAllRead").html('<i class="fas fa-check-double"></i> ' + lang.mark_all_read);
        updateNotificationCounts();
    }, "json").fail(function() {
        $("#btnMarkAllRead").html('<i class="fas fa-check-double"></i> ' + lang.mark_all_read);
        updateNotificationCounts();
    });
}

function viewNotification(id) {
    var n = allNotifications.find(function(x) { return x.id == id; });
    if(!n) return;
    
    var isUnread = n.seen === "0" || n.seen === 0 || n.seen === null || n.seen === undefined;
    
    var rawBody = String(n.body || n.content || n.message || '');
    var html = '<h4>' + wlsEsc(n.subject || n.title || 'Notification') + '</h4>';
    html += '<div class="meta-info"><span><i class="fas fa-clock"></i> ' + wlsEsc(n.date_added || n.date || '') + '</span></div>';
    if (isHtmlMarkup(rawBody)) {
        html += '<div id="notifFrameHost"></div>';
    } else {
        html += '<div class="content">' + wlsEsc(rawBody).replace(/\n/g, '<br>') + '</div>';
    }
    
    $("#notifModalBody").html(html);
    if (isHtmlMarkup(rawBody)) {
        var iframe = document.createElement('iframe');
        iframe.className = 'notif-html-frame';
        iframe.setAttribute('sandbox', 'allow-popups allow-popups-to-escape-sandbox');
        iframe.setAttribute('referrerpolicy', 'no-referrer');
        iframe.setAttribute('title', 'Notification Content');
        iframe.srcdoc = buildSafeHtmlSrcdoc(rawBody);
        var host = document.getElementById('notifFrameHost');
        if (host) host.appendChild(iframe);
    }
    $("#notifModal").fadeIn(200);
    
    if(isUnread) markAsRead(id);
}

function closeModal(event) {
    if(event && event.target !== event.currentTarget) return;
    $("#notifModal").fadeOut(200);
}

$(document).keyup(function(e) { if(e.key === "Escape") closeModal(); });
</script>

</body>
</html>
