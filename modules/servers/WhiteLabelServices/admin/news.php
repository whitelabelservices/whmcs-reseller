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
        background: #ffffff;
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
                <div class="wls-page-kicker"><?= $lang === 'tr' ? 'Platform Duyuruları' : 'Platform Updates' ?></div>
                <h1><i class="fas fa-bullhorn"></i> <?= $t['news'] ?></h1>
            </div>
        </div>

        <?php wls_render_page_guide('news', $lang); ?>
        
        <div id="newsList">
            <div class="empty-state">
                <i class="fas fa-spinner fa-spin"></i>
                <p><?= $t['loading'] ?></p>
            </div>
        </div>
        
        <div id="newsDetail" style="display: none;"></div>
    </main>

<script>
var lang = <?= json_encode($t) ?>;

$(document).ready(function() {
    loadNews();
});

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
    var baseTag = '<base target="_blank" rel="noopener noreferrer">';
    if (/<head\b[^>]*>/i.test(cleaned)) {
        return cleaned.replace(/<head\b[^>]*>/i, '$&' + baseTag);
    }
    return '<!DOCTYPE html><html><head><meta charset="utf-8">' + baseTag
        + '<style>body{margin:16px;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;font-size:14px;line-height:1.65;color:#1e293b;word-wrap:break-word;}img{max-width:100%;height:auto;}</style>'
        + '</head><body>' + cleaned + '</body></html>';
}

function loadNews() {
    $("#newsList").show();
    $("#newsDetail").hide();
    
    $.post("ajax/notifications.php", {action: "news"}, function(d) {
        if(d.status == "success" && d.data && d.data.news && d.data.news.length > 0) {
            var html = '';
            d.data.news.forEach(function(n) {
                var excerpt = newsHtmlToPlainExcerpt(n.body || n.content || '', 200);
                html += '<div class="news-card">';
                html += '<div class="news-header">';
                html += '<h3><i class="fas fa-bullhorn"></i> ' + wlsEsc(n.title || 'News') + '</h3>';
                html += '<div class="date"><i class="fas fa-calendar"></i> ' + wlsEsc(n.date || n.created_at || '') + '</div>';
                html += '</div>';
                html += '<div class="news-body">';
                html += '<p>' + wlsEsc(excerpt) + '</p>';
                html += '<button type="button" class="btn-read-more js-read-news" data-news-id="' + wlsEsc(n.id) + '"><i class="fas fa-arrow-right"></i> ' + wlsEsc(lang.read_more) + '</button>';
                html += '</div>';
                html += '</div>';
            });
            $("#newsList").html(html);
            $("#newsList").off("click", ".js-read-news").on("click", ".js-read-news", function() {
                viewNews($(this).attr("data-news-id"));
            });
        } else {
            $("#newsList").html('<div class="empty-state"><i class="fas fa-newspaper"></i><p>' + wlsEsc(lang.no_news) + '</p></div>');
        }
    }, "json").fail(function() {
        $("#newsList").html('<div class="empty-state"><i class="fas fa-exclamation-triangle"></i><p>Error loading news</p></div>');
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
