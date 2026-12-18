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
    'news' => $lang === 'tr' ? 'Haberler & Duyurular' : 'News & Announcements',
    'no_news' => $lang === 'tr' ? 'Haber bulunamadı' : 'No news available',
    'loading' => $lang === 'tr' ? 'Yükleniyor...' : 'Loading...',
    'read_more' => $lang === 'tr' ? 'Devamını Oku' : 'Read More',
    'published' => $lang === 'tr' ? 'Yayın Tarihi' : 'Published',
    'back' => $lang === 'tr' ? 'Listeye Dön' : 'Back to List',
];

$extraStyles = '
    .news-card {
        background: var(--wls-surface);
        border: 1px solid var(--wls-border);
        border-radius: var(--wls-radius);
        margin-bottom: 16px;
        overflow: hidden;
        box-shadow: var(--wls-shadow-card);
        transition: all 0.18s ease;
    }
    .news-card:hover {
        transform: translateY(-2px);
        border-color: var(--wls-border-strong);
    }
    .news-header {
        background: var(--wls-surface-2);
        padding: 18px 22px;
        border-bottom: 1px solid var(--wls-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }
    .news-header h3 { margin: 0; font-size: 1rem; font-weight: 600; color: var(--wls-text); display: flex; align-items: center; gap: 9px; }
    .news-header h3 i { color: var(--wls-accent-text); }
    .news-header .date { font-size: 0.78rem; color: var(--wls-text-muted); font-variant-numeric: tabular-nums; }
    .news-body { padding: 18px 22px; }
    .news-body p { color: var(--wls-text-secondary); line-height: 1.65; margin: 0 0 14px; font-size: 0.88rem; }
    .btn-read-more {
        background: var(--wls-accent-soft);
        color: var(--wls-accent-text);
        border: 1px solid var(--wls-accent-border);
        padding: 7px 14px;
        border-radius: 8px;
        cursor: pointer;
        font-size: 0.82rem;
        font-weight: 600;
        transition: all 0.15s ease;
    }
    .btn-read-more:hover { background: var(--wls-accent); color: #fff; }
    .news-detail { background: var(--wls-surface); border: 1px solid var(--wls-border); border-radius: var(--wls-radius); padding: 28px; box-shadow: var(--wls-shadow-card); }
    .news-detail h2 { margin: 0 0 10px; color: var(--wls-text); font-size: 1.3rem; }
    .news-detail .meta { color: var(--wls-text-muted); font-size: 0.84rem; margin-bottom: 18px; padding-bottom: 14px; border-bottom: 1px solid var(--wls-border); }
    .news-detail .content { color: var(--wls-text-secondary); line-height: 1.8; font-size: 0.92rem; }
    .news-html-frame {
        width: 100%;
        height: 62vh;
        min-height: 380px;
        border: 1px solid var(--wls-border);
        border-radius: 10px;
        background: var(--wls-surface-2);
        display: block;
    }
    .empty-state { text-align: center; padding: 52px 20px; color: var(--wls-text-muted); }
    .empty-state i { font-size: 2.4rem; margin-bottom: 12px; opacity: 0.55; }
';
?>
<!DOCTYPE html>
<html lang="<?= wls_e($lang) ?>">
<head>
    <?php wls_render_head('WLS ' . $t['news'], $extraStyles); ?>
</head>
<body>
    <?php wls_render_sidebar('news', $lang); ?>
    
    <main class="wls-main">
        <div class="wls-page-header">
            <div>
                <div class="wls-page-kicker"><?= $lang === 'tr' ? 'Platform Duyuruları & Müşteri Bildirimleri' : 'Platform Updates & Client Banners' ?></div>
                <h1><i class="fas fa-bullhorn"></i> <?= $t['news'] ?></h1>
            </div>
            <div class="wls-page-actions">
                <button type="button" class="wls-btn wls-btn-primary" onclick="openBannerModal('', '')">
                    <i class="fas fa-plus"></i> <?= $lang === 'tr' ? 'Yeni Müşteri Duyurusu Yayınla' : 'Publish Client Banner' ?>
                </button>
            </div>
        </div>

        <?php wls_render_page_guide('news', $lang); ?>

        <!-- White-Label Client Banners Manager -->
        <div class="wls-card" style="margin-bottom:22px;">
            <div class="wls-card-header">
                <div class="wls-card-header-left">
                    <i class="fas fa-broadcast-tower"></i>
                    <h2><?= $lang === 'tr' ? 'Aktif Müşteri Paneli Duyuruları (White-Label)' : 'Active Client Area Banners (White-Label)' ?></h2>
                </div>
                <span class="wls-badge wls-badge-info" id="bannerActiveCount">0</span>
            </div>
            <div id="clientBannersList" style="font-size:0.84rem;color:var(--wls-text-muted);"><?= $lang === 'tr' ? 'Yükleniyor...' : 'Loading...' ?></div>
        </div>
        
        <div id="newsList">
            <div class="empty-state">
                <i class="fas fa-spinner fa-spin"></i>
                <p><?= $t['loading'] ?></p>
            </div>
        </div>
        
        <div id="newsDetail" style="display: none;"></div>
    </main>

    <!-- Publish White-Label Client Banner Modal -->
    <div class="wls-modal-backdrop" id="bannerModal" role="dialog" aria-modal="true" onclick="if(event.target===this) closeBannerModal();">
        <div class="wls-modal-panel" style="max-width:560px;">
            <div class="wls-modal-head">
                <h3><i class="fas fa-broadcast-tower" style="color:var(--wls-accent-text);"></i> <?= $lang === 'tr' ? 'Müşteri Panelinde Duyuru Yayınla' : 'Publish White-Label Client Banner' ?></h3>
                <button type="button" class="wls-modal-close" aria-label="<?= $lang === 'tr' ? 'Kapat' : 'Close' ?>" onclick="closeBannerModal()"><i class="fas fa-times"></i></button>
            </div>
            <div class="wls-modal-body">
                <div class="wls-form-group">
                    <label><?= $lang === 'tr' ? 'Başlık (Müşterinin Göreceği)' : 'Banner Title (Customer Facing)' ?></label>
                    <input type="text" id="bnTitle" maxlength="200" placeholder="<?= $lang === 'tr' ? 'Örn: Planlı Ağ Bakımı (Frankfurt)' : 'e.g. Scheduled Network Maintenance (Frankfurt)' ?>">
                </div>
                <div class="wls-form-group">
                    <label><?= $lang === 'tr' ? 'Mesaj' : 'Message' ?></label>
                    <textarea id="bnMessage" rows="4" maxlength="2000" placeholder="<?= $lang === 'tr' ? 'Kendi markanızla sade ve net duyuru metni...' : 'Clear, brand-neutral notice for affected clients...' ?>"></textarea>
                </div>
                <div class="wls-grid-2" style="gap:12px;">
                    <div class="wls-form-group">
                        <label><?= $lang === 'tr' ? 'Önem Derecesi' : 'Severity' ?></label>
                        <select id="bnSeverity">
                            <option value="info"><?= $lang === 'tr' ? 'Bilgi (Mavi)' : 'Info (Blue)' ?></option>
                            <option value="warning"><?= $lang === 'tr' ? 'Bakım / Uyarı (Sarı)' : 'Maintenance / Warning (Amber)' ?></option>
                            <option value="danger"><?= $lang === 'tr' ? 'Kesinti / Kritik (Kırmızı)' : 'Incident / Critical (Red)' ?></option>
                            <option value="success"><?= $lang === 'tr' ? 'Çözüldü / Bilgi (Yeşil)' : 'Resolved / Success (Green)' ?></option>
                        </select>
                    </div>
                    <div class="wls-form-group">
                        <label><?= $lang === 'tr' ? 'Hedef Lokasyonlar' : 'Target Locations' ?></label>
                        <select id="bnLocations">
                            <option value="all"><?= $lang === 'tr' ? 'Tüm Lokasyonlar (TR + DE + US)' : 'All Locations (TR + DE + US)' ?></option>
                            <option value="tr"><?= $lang === 'tr' ? 'Sadece Türkiye (İstanbul)' : 'Türkiye (Istanbul) Only' ?></option>
                            <option value="de"><?= $lang === 'tr' ? 'Sadece Almanya (Frankfurt)' : 'Germany (Frankfurt) Only' ?></option>
                            <option value="us"><?= $lang === 'tr' ? 'Sadece ABD (New York)' : 'USA (New York) Only' ?></option>
                        </select>
                    </div>
                </div>
                <div class="wls-form-group">
                    <label><?= $lang === 'tr' ? 'Bitiş Zamanı (Opsiyonel)' : 'Auto-Expire At (Optional)' ?></label>
                    <input type="datetime-local" id="bnEndsAt">
                </div>
            </div>
            <div class="wls-modal-foot">
                <button type="button" class="wls-btn wls-btn-secondary" onclick="closeBannerModal()"><?= $lang === 'tr' ? 'İptal' : 'Cancel' ?></button>
                <button type="button" class="wls-btn wls-btn-primary" id="btnPublishBanner" onclick="submitClientBanner()"><i class="fas fa-paper-plane"></i> <?= $lang === 'tr' ? 'Yayınla' : 'Publish' ?></button>
            </div>
        </div>
    </div>

<script>
var lang = <?= json_encode($t) ?>;
var isTr = <?= $lang === 'tr' ? 'true' : 'false' ?>;
var cachedNewsItems = [];

$(document).ready(function() {
    loadNews();
    loadClientBanners();
});

function loadClientBanners() {
    $.post("ajax/banners.php", {action: "list"}, function(d) {
        if (!d || d.status !== "success") return;
        var list = d.banners || [];
        var activeCnt = list.filter(function(b) { return b.active; }).length;
        $("#bannerActiveCount").text(activeCnt + (isTr ? ' aktif' : ' active'));
        if (!list.length) {
            $("#clientBannersList").html('<div style="padding:12px 0;color:var(--wls-text-muted);">' + (isTr ? 'Henüz yayınlanmış müşteri duyurusu yok.' : 'No client banners published yet.') + '</div>');
            return;
        }
        var html = '<div style="display:flex;flex-direction:column;gap:10px;">';
        list.forEach(function(b) {
            var sevCls = b.severity === 'danger' ? 'wls-badge-danger' : (b.severity === 'warning' ? 'wls-badge-warning' : (b.severity === 'success' ? 'wls-badge-success' : 'wls-badge-info'));
            html += '<div style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 14px;border-radius:10px;background:var(--wls-surface-2);border:1px solid var(--wls-border);flex-wrap:wrap;">';
            html += '<div style="min-width:0;flex:1;">';
            html += '<div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:4px;">';
            html += '<span class="wls-badge ' + sevCls + '">' + wlsEsc(b.severity.toUpperCase()) + '</span>';
            html += '<span class="wls-badge wls-badge-neutral">' + wlsEsc(b.target_locations.toUpperCase()) + '</span>';
            if (!b.active) html += '<span class="wls-badge wls-badge-terminated">' + (isTr ? 'Duraklatıldı' : 'Paused') + '</span>';
            html += '<strong style="color:var(--wls-text);">' + wlsEsc(b.title) + '</strong>';
            html += '</div>';
            html += '<div style="font-size:0.8rem;color:var(--wls-text-secondary);">' + wlsEsc(b.message) + '</div>';
            if (b.ends_at) html += '<div style="font-size:0.72rem;color:var(--wls-text-muted);margin-top:3px;">' + (isTr ? 'Bitiş: ' : 'Expires: ') + wlsEsc(b.ends_at) + '</div>';
            html += '</div>';
            html += '<div style="display:flex;gap:6px;">';
            html += '<button type="button" class="wls-btn wls-btn-secondary wls-btn-sm" onclick="toggleClientBanner(' + b.id + ', ' + (b.active ? 0 : 1) + ')">' + (b.active ? (isTr ? 'Duraklat' : 'Pause') : (isTr ? 'Aktif Et' : 'Resume')) + '</button>';
            html += '<button type="button" class="wls-btn wls-btn-danger wls-btn-sm" onclick="deleteClientBanner(' + b.id + ')"><i class="fas fa-trash"></i></button>';
            html += '</div></div>';
        });
        html += '</div>';
        $("#clientBannersList").html(html);
    }, "json");
}

function openBannerModal(prefillTitle, prefillMsg) {
    $("#bnTitle").val(prefillTitle || '');
    $("#bnMessage").val(prefillMsg || '');
    $("#bnSeverity").val('warning');
    $("#bnLocations").val('all');
    $("#bnEndsAt").val('');
    $("#bannerModal").addClass("open");
}

function closeBannerModal() {
    $("#bannerModal").removeClass("open");
}

function submitClientBanner() {
    var title = $("#bnTitle").val().trim();
    var msg = $("#bnMessage").val().trim();
    if (!title || !msg) {
        if (typeof window.wlsToast === 'function') window.wlsToast(isTr ? 'Başlık ve mesaj zorunludur.' : 'Title and message are required.', 'error');
        return;
    }
    var $btn = $("#btnPublishBanner").prop("disabled", true);
    $.post("ajax/banners.php", {
        action: "create",
        title: title,
        message: msg,
        severity: $("#bnSeverity").val(),
        target_locations: $("#bnLocations").val(),
        ends_at: $("#bnEndsAt").val()
    }, function(d) {
        $btn.prop("disabled", false);
        if (d && d.status === "success") {
            closeBannerModal();
            loadClientBanners();
            if (typeof window.wlsToast === 'function') window.wlsToast(isTr ? 'Müşteri duyurusu yayınlandı!' : 'Client banner published!', 'success');
        } else {
            if (typeof window.wlsToast === 'function') window.wlsToast((d && d.message) || (isTr ? 'Hata' : 'Error'), 'error');
        }
    }, "json").fail(function() {
        $btn.prop("disabled", false);
    });
}

function toggleClientBanner(id, active) {
    $.post("ajax/banners.php", {action: "toggle", id: id, active: active}, function() {
        loadClientBanners();
    }, "json");
}

function deleteClientBanner(id) {
    if (!confirm(isTr ? 'Bu duyuru silinsin mi?' : 'Delete this client banner?')) return;
    $.post("ajax/banners.php", {action: "delete", id: id}, function() {
        loadClientBanners();
    }, "json");
}

function newsHtmlToPlainExcerpt(raw, maxLen) {
    var str = String(raw || '')
        .replace(/<!--[\s\S]*?-->/g, ' ')
        .replace(/<head\b[^>]*>[\s\S]*?<\/head>/gi, ' ')
        .replace(/<style\b[^>]*>[\s\S]*?<\/style>/gi, ' ')
        .replace(/<script\b[^>]*>[\s\S]*?<\/script>/gi, ' ');
    var text = str;
    try {
        var doc = new DOMParser().parseFromString(str, 'text/html');
        text = (doc && doc.body && doc.body.textContent) ? doc.body.textContent : str.replace(/<[^>]*>/g, ' ');
    } catch (e) {
        text = str.replace(/<[^>]*>/g, ' ');
    }
    text = text.replace(/\s+/g, ' ').trim();
    return (maxLen && text.length > maxLen) ? (text.substring(0, maxLen).trim() + '...') : text;
}

function buildSafeNewsSrcdoc(raw) {
    var cleaned = String(raw || '')
        .replace(/<script\b[^>]*>[\s\S]*?<\/script>/gi, '')
        .replace(/\son[a-z]+\s*=\s*(?:"[^"]*"|'[^']*'|[^\s>]+)/gi, '')
        .replace(/(href|src)\s*=\s*(["'])\s*javascript:[^"']*\2/gi, '$1="#"');
    var isDark = document.documentElement.getAttribute('data-wls-theme') !== 'pearl';
    var themeStyle = isDark
        ? '<style>:root{color-scheme:dark;}html,body{margin:16px;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;font-size:14px;line-height:1.65;background:#111520 !important;color:#e2e8f0 !important;word-wrap:break-word;}a{color:#818cf8 !important;}img{max-width:100%;height:auto;}</style>'
        : '<style>body{margin:16px;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;font-size:14px;line-height:1.65;background:#ffffff;color:#1e293b;word-wrap:break-word;}img{max-width:100%;height:auto;}</style>';
    var baseTag = '<base target="_blank" rel="noopener noreferrer">';
    var darkOverride = isDark ? '<style>:root{color-scheme:dark;}html,body{background:#111520 !important;color:#e2e8f0 !important;}a{color:#818cf8 !important;}table,td,th,div,p,span{border-color:rgba(255,255,255,0.12);}</style>' : '';
    if (/<\/head>/i.test(cleaned)) {
        cleaned = cleaned.replace(/<head\b[^>]*>/i, '$&' + baseTag);
        return cleaned.replace(/<\/head>/i, darkOverride + '</head>');
    }
    if (/<head\b[^>]*>/i.test(cleaned)) {
        return cleaned.replace(/<head\b[^>]*>/i, '$&' + baseTag + darkOverride);
    }
    return '<!DOCTYPE html><html><head><meta charset="utf-8">' + baseTag + themeStyle + '</head><body>' + cleaned + '</body></html>';
}

function loadNews() {
    $("#newsList").show();
    $("#newsDetail").hide();
    
    $.post("ajax/notifications.php", {action: "news"}, function(d) {
        if(d.status == "success" && d.data && d.data.news && d.data.news.length > 0) {
            cachedNewsItems = d.data.news;
            var html = '';
            d.data.news.forEach(function(n, idx) {
                var excerpt = newsHtmlToPlainExcerpt(n.body || n.content || '', 200);
                html += '<div class="news-card">';
                html += '<div class="news-header">';
                html += '<h3><i class="fas fa-bullhorn"></i> ' + wlsEsc(n.title || 'News') + '</h3>';
                html += '<div class="date"><i class="fas fa-calendar"></i> ' + wlsEsc(n.date || n.created_at || '') + '</div>';
                html += '</div>';
                html += '<div class="news-body">';
                html += '<p>' + wlsEsc(excerpt) + '</p>';
                html += '<div style="display:flex;gap:8px;flex-wrap:wrap;">';
                html += '<button type="button" class="btn-read-more js-read-news" data-news-id="' + wlsEsc(n.id) + '"><i class="fas fa-arrow-right"></i> ' + wlsEsc(lang.read_more) + '</button>';
                html += '<button type="button" class="wls-btn wls-btn-secondary wls-btn-sm js-republish-news" data-idx="' + idx + '"><i class="fas fa-broadcast-tower"></i> ' + (isTr ? 'Müşteri Duyurusu Yap' : 'Republish as Banner') + '</button>';
                html += '</div>';
                html += '</div>';
                html += '</div>';
            });
            $("#newsList").html(html);
            $("#newsList").off("click", ".js-read-news").on("click", ".js-read-news", function() {
                viewNews($(this).attr("data-news-id"));
            });
            $("#newsList").off("click", ".js-republish-news").on("click", ".js-republish-news", function() {
                var item = cachedNewsItems[parseInt($(this).attr("data-idx"), 10)];
                if (item) {
                    openBannerModal(item.title || '', newsHtmlToPlainExcerpt(item.body || item.content || '', 500));
                }
            });
        } else {
            $("#newsList").html('<div class="empty-state"><i class="fas fa-newspaper"></i><p>' + wlsEsc(lang.no_news) + '</p></div>');
        }
    }, "json").fail(function() {
        $("#newsList").html('<div class="empty-state"><i class="fas fa-exclamation-triangle"></i><p>' + (isTr ? 'Duyurular yüklenemedi' : 'Error loading news') + '</p></div>');
    });
}

function viewNews(id) {
    $.post("ajax/notifications.php", {action: "news_detail", id: id}, function(d) {
        if(d.status == "success" && d.data) {
            var n = d.data.news || d.data;
            var rawContent = String(n.body || n.content || '');
            var isRich = /<(?:html|head|body|table|tr|td|div|p|br|a|img|style|h[1-6]|ul|ol|li|strong|span)\b/i.test(rawContent);
            var html = '<button type="button" class="wls-btn wls-btn-secondary" onclick="loadNews()" style="margin-bottom:20px;"><i class="fas fa-arrow-left"></i> ' + wlsEsc(lang.back) + '</button>';
            html += '<div class="news-detail">';
            html += '<h2>' + wlsEsc(n.title || 'News') + '</h2>';
            html += '<div class="meta"><i class="fas fa-calendar"></i> ' + wlsEsc(lang.published) + ': ' + wlsEsc(n.date || n.created_at || '') + '</div>';
            if (isRich) {
                html += '<div id="newsFrameHost"></div>';
            } else {
                html += '<div class="content">' + wlsEsc(rawContent).replace(/\n/g, '<br>') + '</div>';
            }
            html += '</div>';
            
            $("#newsList").hide();
            $("#newsDetail").html(html).show();
            if (isRich) {
                var iframe = document.createElement('iframe');
                iframe.className = 'news-html-frame';
                iframe.setAttribute('sandbox', 'allow-popups allow-popups-to-escape-sandbox');
                iframe.setAttribute('referrerpolicy', 'no-referrer');
                iframe.setAttribute('title', 'News Content');
                iframe.srcdoc = buildSafeNewsSrcdoc(rawContent);
                var host = document.getElementById('newsFrameHost');
                if (host) host.appendChild(iframe);
            }
        }
    }, "json");
}
</script>

</body>
</html>
