<?php

use WHMCS\Database\Capsule;

function wls_get_sidebar_counts() {
    $counts = [
        'linked_services' => 0,
        'ticket_tasks' => 0,
        'cancel_tasks' => 0,
        'upgrade_tasks' => 0,
    ];
    try {
        if (!class_exists('WHMCS\\Database\\Capsule')) {
            return $counts;
        }
        if (Capsule::schema()->hasTable('mod_wls_vps')) {
            $counts['linked_services'] = (int) Capsule::table('mod_wls_vps')
                ->whereNotNull('wls_service_id')
                ->where('wls_service_id', '!=', '')
                ->where('vm_status', '!=', 'terminated')
                ->count();
        }
        if (Capsule::schema()->hasTable('mod_wls_ticket_tasks')) {
            $counts['ticket_tasks'] = (int) Capsule::table('mod_wls_ticket_tasks')
                ->where('status', 'Pending')
                ->count();
        }
        if (Capsule::schema()->hasTable('mod_wls_cancel_tasks')) {
            $counts['cancel_tasks'] = (int) Capsule::table('mod_wls_cancel_tasks')
                ->where('status', 'Pending')
                ->count();
        }
        if (Capsule::schema()->hasTable('mod_wls_upgrade_tasks')) {
            $counts['upgrade_tasks'] = (int) Capsule::table('mod_wls_upgrade_tasks')
                ->where('status', 'Pending')
                ->count();
        }
    } catch (Throwable $e) {
    }
    return $counts;
}

function wls_get_current_admin_display() {
    $name = 'Admin';
    $initial = 'A';
    try {
        if (!empty($_SESSION['adminid']) && class_exists('WHMCS\\Database\\Capsule')) {
            $adm = Capsule::table('tbladmins')->where('id', (int) $_SESSION['adminid'])->first(['firstname', 'lastname', 'username']);
            if ($adm) {
                $full = trim((string) ($adm->firstname ?? '') . ' ' . (string) ($adm->lastname ?? ''));
                $name = $full !== '' ? $full : (string) ($adm->username ?? 'Admin');
                if ($name !== '') {
                    $initial = function_exists('mb_substr')
                        ? mb_strtoupper(mb_substr($name, 0, 1, 'UTF-8'), 'UTF-8')
                        : strtoupper(substr($name, 0, 1));
                }
            }
        }
    } catch (Throwable $e) {
    }
    return ['name' => $name, 'initial' => $initial];
}

function wls_render_sidebar($currentPage = 'dashboard', $lang = 'en') {
    $lang = ($lang === 'tr') ? 'tr' : 'en';
    $adminIndexUrl = function_exists('wls_get_admin_base_url') ? (wls_get_admin_base_url() . '/index.php') : '../../../../admin/index.php';
    $counts = wls_get_sidebar_counts();
    $adminInfo = wls_get_current_admin_display();
    $modVer = defined('WLS_MODULE_VERSION') ? WLS_MODULE_VERSION : '1.2.0';

    $translations = [
        'en' => [
            'grp_overview' => 'Overview',
            'grp_catalog' => 'Catalog & Services',
            'grp_ops' => 'Operations & Support',
            'grp_system' => 'System',
            'dashboard' => 'Dashboard',
            'tickets' => 'Tickets',
            'ticket_management' => 'Ticket Queue',
            'cancel_management' => 'Cancellations',
            'linked_services' => 'Linked Services',
            'pricing' => 'Products Manager',
            'order_manager' => 'Order Manager',
            'upgrades' => 'Upgrades',
            'notifications' => 'Notifications',
            'news' => 'News',
            'settings' => 'Settings',
            'back_whmcs' => 'Back to WHMCS',
            'lang_label' => 'Language',
            'cmd_placeholder' => 'Jump to page, catalog or settings...',
            'cmd_empty' => 'No matching pages',
            'theme_light' => 'Pearl Light',
            'theme_dark' => 'Obsidian Dark',
            'role_admin' => 'Administrator',
            'reseller_sub' => 'Reseller Cloud',
        ],
        'tr' => [
            'grp_overview' => 'Genel',
            'grp_catalog' => 'Katalog & Hizmetler',
            'grp_ops' => 'Operasyon & Destek',
            'grp_system' => 'Sistem',
            'dashboard' => 'Kontrol Paneli',
            'tickets' => 'Destek Talepleri',
            'ticket_management' => 'Talep Kuyruğu',
            'cancel_management' => 'İptal Yönetimi',
            'linked_services' => 'Bağlı Hizmetler',
            'pricing' => 'Ürün & Lokasyon',
            'order_manager' => 'Order Manager',
            'upgrades' => 'Yükseltmeler',
            'notifications' => 'Bildirimler',
            'news' => 'Duyurular',
            'settings' => 'Ayarlar',
            'back_whmcs' => 'WHMCS Yönetimine Dön',
            'lang_label' => 'Dil',
            'cmd_placeholder' => 'Sayfa, katalog veya ayarlarda ara...',
            'cmd_empty' => 'Eşleşen sayfa bulunamadı',
            'theme_light' => 'Pearl Light',
            'theme_dark' => 'Obsidian Dark',
            'role_admin' => 'Yönetici',
            'reseller_sub' => 'Reseller Cloud',
        ],
    ];
    $t = $translations[$lang] ?? $translations['en'];

    $navGroups = [
        [
            'label' => $t['grp_overview'],
            'items' => [
                'dashboard' => ['icon' => 'fas fa-th-large', 'label' => $t['dashboard'], 'url' => 'index.php', 'count' => 0, 'warn' => false],
            ],
        ],
        [
            'label' => $t['grp_catalog'],
            'items' => [
                'pricing' => ['icon' => 'fas fa-cubes', 'label' => $t['pricing'], 'url' => 'pricing.php', 'count' => 0, 'warn' => false],
                'order_manager' => ['icon' => 'fas fa-exchange-alt', 'label' => $t['order_manager'], 'url' => 'order_manager.php', 'count' => 0, 'warn' => false],
                'linked_services' => ['icon' => 'fas fa-link', 'label' => $t['linked_services'], 'url' => 'linked_services.php', 'count' => $counts['linked_services'], 'warn' => false],
            ],
        ],
        [
            'label' => $t['grp_ops'],
            'items' => [
                'tickets' => ['icon' => 'fas fa-headset', 'label' => $t['tickets'], 'url' => 'tickets.php', 'count' => 0, 'warn' => false],
                'ticket_management' => ['icon' => 'fas fa-inbox', 'label' => $t['ticket_management'], 'url' => 'ticket_management.php', 'count' => $counts['ticket_tasks'], 'warn' => $counts['ticket_tasks'] > 0],
                'cancel_management' => ['icon' => 'fas fa-ban', 'label' => $t['cancel_management'], 'url' => 'cancel_management.php', 'count' => $counts['cancel_tasks'], 'warn' => $counts['cancel_tasks'] > 0],
                'upgrades' => ['icon' => 'fas fa-arrow-up', 'label' => $t['upgrades'], 'url' => 'upgrades.php', 'count' => $counts['upgrade_tasks'], 'warn' => $counts['upgrade_tasks'] > 0],
            ],
        ],
        [
            'label' => $t['grp_system'],
            'items' => [
                'notifications' => ['icon' => 'fas fa-bell', 'label' => $t['notifications'], 'url' => 'notifications.php', 'count' => 0, 'warn' => false],
                'news' => ['icon' => 'fas fa-bullhorn', 'label' => $t['news'], 'url' => 'news.php', 'count' => 0, 'warn' => false],
                'settings' => ['icon' => 'fas fa-sliders-h', 'label' => $t['settings'], 'url' => 'settings.php', 'count' => 0, 'warn' => false],
            ],
        ],
    ];

    $cmdItems = [];
    foreach ($navGroups as $grp) {
        foreach ($grp['items'] as $key => $item) {
            $cmdItems[] = [
                'label' => $item['label'],
                'group' => $grp['label'],
                'icon' => $item['icon'],
                'url' => $item['url'] . '?lang=' . $lang,
            ];
        }
    }

    $e = function ($v) {
        return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    };
    ?>
    <div class="wls-overlay" id="wlsOverlay" onclick="toggleMobileMenu()"></div>

    <aside class="wls-sidebar" id="wlsSidebar">
        <div class="wls-sidebar-header">
            <a href="index.php?lang=<?= $e($lang) ?>" class="wls-logo">
                <div class="wls-logo-mark"><i class="fas fa-server"></i></div>
                <div class="wls-logo-text">
                    <span class="wls-logo-title">WLS Panel</span>
                    <span class="wls-logo-sub"><?= $e($t['reseller_sub']) ?> v<?= $e($modVer) ?></span>
                </div>
            </a>
            <button type="button" class="wls-sidebar-close" onclick="toggleMobileMenu()" aria-label="Close">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <div class="wls-sidebar-nav-wrap">
            <?php foreach ($navGroups as $grp): ?>
            <div>
                <div class="wls-nav-group-label"><?= $e($grp['label']) ?></div>
                <ul class="wls-nav">
                    <?php foreach ($grp['items'] as $key => $item): ?>
                    <li>
                        <a href="<?= $e($item['url']) ?>?lang=<?= $e($lang) ?>" class="<?= $currentPage === $key ? 'active' : '' ?>">
                            <span class="wls-nav-left">
                                <i class="<?= $e($item['icon']) ?>"></i>
                                <span><?= $e($item['label']) ?></span>
                            </span>
                            <?php if (!empty($item['count'])): ?>
                                <span class="wls-nav-count<?= !empty($item['warn']) ? ' warn' : '' ?>"><?= (int) $item['count'] ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="wls-sidebar-footer">
            <div class="wls-lang-bar">
                <span class="wls-lang-bar-label"><?= $e($t['lang_label']) ?></span>
                <div class="wls-lang-pills">
                    <a href="?lang=tr" class="<?= $lang === 'tr' ? 'active' : '' ?>">TR</a>
                    <a href="?lang=en" class="<?= $lang === 'en' ? 'active' : '' ?>">EN</a>
                </div>
            </div>
            <a href="<?= $e($adminIndexUrl) ?>" class="wls-back-link">
                <i class="fas fa-arrow-left"></i>
                <span><?= $e($t['back_whmcs']) ?></span>
            </a>
        </div>
    </aside>

    <header class="wls-topbar">
        <div class="wls-topbar-left">
            <button type="button" class="wls-mobile-toggle" onclick="toggleMobileMenu()" aria-label="Menu">
                <i class="fas fa-bars"></i>
            </button>
            <button type="button" class="wls-cmd-trigger" onclick="wlsOpenCmd()" aria-label="Quick Jump">
                <span style="display:inline-flex;align-items:center;gap:8px;">
                    <i class="fas fa-search"></i>
                    <span class="wls-cmd-text"><?= $e($t['cmd_placeholder']) ?></span>
                </span>
                <kbd>⌘K</kbd>
            </button>
        </div>

        <div class="wls-topbar-right">
            <button type="button" class="wls-topbar-pill" id="wlsThemeToggle" onclick="wlsToggleTheme()">
                <i class="fas fa-sun" id="wlsThemeIcon"></i>
                <span id="wlsThemeText"><?= $e($t['theme_light']) ?></span>
            </button>
            <div class="wls-topbar-user">
                <div class="wls-avatar"><?= $e($adminInfo['initial']) ?></div>
                <div class="wls-user-meta">
                    <span class="wls-user-name"><?= $e($adminInfo['name']) ?></span>
                    <span class="wls-user-role"><?= $e($t['role_admin']) ?></span>
                </div>
            </div>
        </div>
    </header>

    <div class="wls-modal-backdrop wls-cmd-backdrop" id="wlsCmdModal" onclick="if(event.target===this) wlsCloseCmd()">
        <div class="wls-modal-panel wls-cmd-box">
            <div class="wls-cmd-search">
                <i class="fas fa-search"></i>
                <input type="text" id="wlsCmdInput" placeholder="<?= $e($t['cmd_placeholder']) ?>" autocomplete="off">
                <kbd style="font-size:0.72rem;padding:2px 6px;border-radius:5px;background:var(--wls-surface-2);border:1px solid var(--wls-border);color:var(--wls-text-muted);">ESC</kbd>
            </div>
            <div class="wls-cmd-list" id="wlsCmdList"></div>
        </div>
    </div>

    <div class="wls-toast-stack" id="wlsToastStack"></div>

    <script>
    (function() {
        var cmdItems = <?= json_encode($cmdItems, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        var cmdEmptyText = <?= json_encode($t['cmd_empty'], JSON_UNESCAPED_UNICODE) ?>;
        var themeLabels = {
            light: <?= json_encode($t['theme_light'], JSON_UNESCAPED_UNICODE) ?>,
            dark: <?= json_encode($t['theme_dark'], JSON_UNESCAPED_UNICODE) ?>
        };
        var cmdSelectedIndex = 0;

        window.toggleMobileMenu = function() {
            var sb = document.getElementById('wlsSidebar');
            var ov = document.getElementById('wlsOverlay');
            if (sb) sb.classList.toggle('open');
            if (ov) ov.classList.toggle('open');
            document.body.classList.toggle('menu-open');
        };

        function syncThemeButton() {
            var isPearl = document.documentElement.getAttribute('data-wls-theme') === 'pearl';
            var icon = document.getElementById('wlsThemeIcon');
            var text = document.getElementById('wlsThemeText');
            if (icon) icon.className = isPearl ? 'fas fa-moon' : 'fas fa-sun';
            if (text) text.textContent = isPearl ? themeLabels.dark : themeLabels.light;
        }

        window.wlsToggleTheme = function() {
            var isPearl = document.documentElement.getAttribute('data-wls-theme') === 'pearl';
            var next = isPearl ? 'obsidian' : 'pearl';
            if (next === 'pearl') {
                document.documentElement.setAttribute('data-wls-theme', 'pearl');
            } else {
                document.documentElement.removeAttribute('data-wls-theme');
            }
            try { localStorage.setItem('wls_admin_theme', next); } catch (e) {}
            syncThemeButton();
        };

        window.wlsToast = function(msg, type) {
            type = type || 'info';
            var stack = document.getElementById('wlsToastStack');
            if (!stack) return;
            var icon = type === 'success' ? 'fa-check-circle' : (type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle');
            var el = document.createElement('div');
            el.className = 'wls-toast-item ' + type;
            el.innerHTML = '<i class="fas ' + icon + '"></i><span>' + window.wlsEsc(msg) + '</span>';
            stack.appendChild(el);
            setTimeout(function() {
                el.style.opacity = '0';
                el.style.transition = 'opacity 0.25s ease';
                setTimeout(function() { if (el.parentNode) el.parentNode.removeChild(el); }, 260);
            }, 3400);
        };

        function renderCmdList(query) {
            var list = document.getElementById('wlsCmdList');
            if (!list) return;
            var q = String(query || '').toLowerCase().trim();
            var filtered = cmdItems.filter(function(item) {
                return !q || item.label.toLowerCase().indexOf(q) !== -1 || item.group.toLowerCase().indexOf(q) !== -1;
            });
            if (cmdSelectedIndex >= filtered.length) cmdSelectedIndex = 0;
            if (!filtered.length) {
                list.innerHTML = '<div style="padding:18px;text-align:center;color:var(--wls-text-muted);font-size:0.84rem;">' + window.wlsEsc(cmdEmptyText) + '</div>';
                return;
            }
            list.innerHTML = filtered.map(function(item, idx) {
                return '<a href="' + window.wlsEsc(item.url) + '" class="wls-cmd-item' + (idx === cmdSelectedIndex ? ' selected' : '') + '">'
                    + '<span class="wls-cmd-item-left"><i class="' + window.wlsEsc(item.icon) + '"></i><span>' + window.wlsEsc(item.label) + '</span></span>'
                    + '<span class="wls-cmd-item-meta">' + window.wlsEsc(item.group) + '</span>'
                    + '</a>';
            }).join('');
        }

        window.wlsOpenCmd = function() {
            var modal = document.getElementById('wlsCmdModal');
            var input = document.getElementById('wlsCmdInput');
            if (!modal) return;
            cmdSelectedIndex = 0;
            if (input) input.value = '';
            renderCmdList('');
            modal.classList.add('open');
            setTimeout(function() { if (input) input.focus(); }, 30);
        };

        window.wlsCloseCmd = function() {
            var modal = document.getElementById('wlsCmdModal');
            if (modal) modal.classList.remove('open');
        };

        var cmdInput = document.getElementById('wlsCmdInput');
        if (cmdInput) {
            cmdInput.addEventListener('input', function() {
                cmdSelectedIndex = 0;
                renderCmdList(this.value);
            });
            cmdInput.addEventListener('keydown', function(e) {
                var links = document.querySelectorAll('#wlsCmdList .wls-cmd-item');
                if (!links.length) return;
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    cmdSelectedIndex = (cmdSelectedIndex + 1) % links.length;
                    renderCmdList(this.value);
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    cmdSelectedIndex = (cmdSelectedIndex - 1 + links.length) % links.length;
                    renderCmdList(this.value);
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    if (links[cmdSelectedIndex]) window.location.href = links[cmdSelectedIndex].getAttribute('href');
                }
            });
        }

        document.addEventListener('keydown', function(e) {
            if ((e.metaKey || e.ctrlKey) && e.key && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                wlsOpenCmd();
            } else if (e.key === 'Escape') {
                wlsCloseCmd();
            }
        });

        syncThemeButton();
    })();
    </script>
    <?php
}

function wls_render_head($title = 'WLS Panel', $extraStyles = '') {
    $csrfToken = function_exists('wls_admin_csrf_token') ? wls_admin_csrf_token() : '';
    $cssVer = '2.0.0';
    ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="wls-csrf-token" content="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <title><?= htmlspecialchars((string) $title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></title>
    <script>
    (function() {
        try {
            if (localStorage.getItem('wls_admin_theme') === 'pearl') {
                document.documentElement.setAttribute('data-wls-theme', 'pearl');
            }
        } catch (e) {}
    })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/wls-ui.css?v=<?= $cssVer ?>">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
    window.WLS_CSRF_TOKEN = <?= json_encode($csrfToken, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    if (window.jQuery) {
        jQuery.ajaxSetup({
            headers: {
                'X-CSRF-Token': window.WLS_CSRF_TOKEN,
                'X-Requested-With': 'XMLHttpRequest'
            }
        });
    }
    window.wlsEsc = function(val) {
        if (val === null || val === undefined) return '';
        return String(val)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    };
    </script>
    <?php if (trim((string) $extraStyles) !== ''): ?>
    <style>
        <?= $extraStyles ?>
    </style>
    <?php endif; ?>
    <?php
}
