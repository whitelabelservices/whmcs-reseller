<?php

use WHMCS\Database\Capsule;

function wls_get_sidebar_counts() {
    $counts = [
        'linked_services' => 0,
        'ticket_tasks' => 0,
        'cancel_tasks' => 0,
        'upgrade_tasks' => 0,
        'has_update' => 0,
        'latest_version' => '',
    ];
    try {
        if (!class_exists('WHMCS\\Database\\Capsule')) {
            return $counts;
        }
        if (Capsule::schema()->hasTable('mod_wls_vps')) {
            // Count only stuck/incomplete provisioning records (matching linked_services.php)
            $counts['linked_services'] = (int) Capsule::table('mod_wls_vps as v')
                ->leftJoin('tblhosting as h', 'h.id', '=', 'v.id')
                ->whereNotNull('v.wls_service_id')
                ->where('v.wls_service_id', '!=', '')
                ->where(function ($q) {
                    $q->whereNull('h.domainstatus')
                      ->orWhereNotIn('h.domainstatus', ['Terminated', 'Cancelled', 'Fraud']);
                })
                ->where(function ($q) {
                    $q->whereNull('v.vm_built')
                      ->orWhere('v.vm_built', 0)
                      ->orWhereNull('v.wls_vm_id')
                      ->orWhere('v.wls_vm_id', '')
                      ->orWhereNull('v.vm_status')
                      ->orWhereIn('v.vm_status', ['', 'pending', 'creating', 'provisioning', 'unknown']);
                })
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
        if (class_exists('WlsUpdater')) {
            $upd = WlsUpdater::getCachedStatus();
            if (!empty($upd['has_update']) && !empty($upd['signature_verified'])) {
                $counts['has_update'] = 1;
                $counts['latest_version'] = (string) ($upd['latest_version'] ?? '');
            }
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
            'analytics' => 'P&L & MRR',
            'reseller' => 'Reseller Program',
            'tickets' => 'Tickets',
            'ticket_management' => 'Ticket Queue',
            'cancel_management' => 'Cancellations',
            'linked_services' => 'Linked Services',
            'pricing' => 'Products Manager',
            'order_manager' => 'Order Manager',
            'firewall' => 'Cloud Firewall',
            'upgrades' => 'Upgrades',
            'notifications' => 'Notifications',
            'news' => 'News',
            'client_ui' => 'Client UI Studio',
            'updates' => 'Updates',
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
            'analytics' => 'Kâr & MRR',
            'reseller' => 'Bayilik Programı',
            'tickets' => 'Destek Talepleri',
            'ticket_management' => 'Talep Kuyruğu',
            'cancel_management' => 'İptal Yönetimi',
            'linked_services' => 'Bağlı Hizmetler',
            'pricing' => 'Ürün & Lokasyon',
            'order_manager' => 'Order Manager',
            'firewall' => 'Cloud Firewall',
            'upgrades' => 'Yükseltmeler',
            'notifications' => 'Bildirimler',
            'news' => 'Duyurular',
            'client_ui' => 'Müşteri Arayüzü',
            'updates' => 'Güncellemeler',
            'settings' => 'Ayarlar',
            'back_whmcs' => 'WHMCS Yönetimine Dön',
            'lang_label' => 'Dil',
            'cmd_placeholder' => 'Sayfa, katalog veya ayarlarda ara...',
            'cmd_empty' => 'Eşleşen sayfa bulunamadı',
            'theme_light' => 'Pearl Light',
            'theme_dark' => 'Obsidian Dark',
            'role_admin' => 'Yönetici',
            'reseller_sub' => 'Bayi Bulut',
        ],
    ];
    $t = $translations[$lang] ?? $translations['en'];

    $navGroups = [
        [
            'label' => $t['grp_overview'],
            'items' => [
                'dashboard' => ['icon' => 'fas fa-th-large', 'label' => $t['dashboard'], 'url' => 'index.php', 'count' => 0, 'warn' => false],
                'analytics' => ['icon' => 'fas fa-chart-pie', 'label' => $t['analytics'], 'url' => 'analytics.php', 'count' => 0, 'warn' => false],
                'reseller' => ['icon' => 'fas fa-award', 'label' => $t['reseller'], 'url' => 'reseller.php', 'count' => 0, 'warn' => false],
            ],
        ],
        [
            'label' => $t['grp_catalog'],
            'items' => [
                'pricing' => ['icon' => 'fas fa-cubes', 'label' => $t['pricing'], 'url' => 'pricing.php', 'count' => 0, 'warn' => false],
                'order_manager' => ['icon' => 'fas fa-exchange-alt', 'label' => $t['order_manager'], 'url' => 'order_manager.php', 'count' => 0, 'warn' => false],
                'firewall' => ['icon' => 'fas fa-shield-alt', 'label' => $t['firewall'], 'url' => 'firewall.php', 'count' => 0, 'warn' => false],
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
                'client_ui' => ['icon' => 'fas fa-palette', 'label' => $t['client_ui'], 'url' => 'client_ui.php', 'count' => 0, 'warn' => false],
                'updates' => ['icon' => 'fas fa-cloud-download-alt', 'label' => $t['updates'], 'url' => 'updates.php', 'count' => $counts['has_update'], 'warn' => $counts['has_update'] > 0],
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
            <button type="button" class="wls-sidebar-close" onclick="toggleMobileMenu()" aria-label="<?= $lang === 'tr' ? 'Menüyü Kapat' : 'Close Menu' ?>">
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
            <?php
            $qsTr = http_build_query(array_merge($_GET, ['lang' => 'tr']));
            $qsEn = http_build_query(array_merge($_GET, ['lang' => 'en']));
            ?>
            <div class="wls-lang-bar">
                <span class="wls-lang-bar-label"><?= $e($t['lang_label']) ?></span>
                <div class="wls-lang-pills">
                    <a href="?<?= $e($qsTr) ?>" class="<?= $lang === 'tr' ? 'active' : '' ?>">TR</a>
                    <a href="?<?= $e($qsEn) ?>" class="<?= $lang === 'en' ? 'active' : '' ?>">EN</a>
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
            <button type="button" class="wls-mobile-toggle" onclick="toggleMobileMenu()" aria-label="<?= $lang === 'tr' ? 'Menü' : 'Menu' ?>">
                <i class="fas fa-bars"></i>
            </button>
            <button type="button" class="wls-cmd-trigger" onclick="wlsOpenCmd()" aria-label="<?= $lang === 'tr' ? 'Hızlı Arama' : 'Quick Jump' ?>">
                <span style="display:inline-flex;align-items:center;gap:8px;">
                    <i class="fas fa-search"></i>
                    <span class="wls-cmd-text"><?= $e($t['cmd_placeholder']) ?></span>
                </span>
                <kbd>⌘K</kbd>
            </button>
        </div>

        <div class="wls-topbar-right">
            <?php if (!empty($counts['has_update'])): ?>
            <a href="updates.php?lang=<?= $e($lang) ?>" class="wls-topbar-pill" style="background:var(--wls-accent-soft);border-color:var(--wls-accent-border);color:var(--wls-accent-text);text-decoration:none;">
                <i class="fas fa-cloud-download-alt"></i>
                <span><?= $lang === 'tr' ? 'Güncelleme' : 'Update' ?> v<?= $e($counts['latest_version']) ?></span>
            </a>
            <?php endif; ?>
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

    <div class="wls-modal-backdrop wls-cmd-backdrop" id="wlsCmdModal" role="dialog" aria-modal="true" onclick="if(event.target===this) wlsCloseCmd()">
        <div class="wls-modal-panel wls-cmd-box">
            <div class="wls-cmd-search">
                <i class="fas fa-search"></i>
                <input type="text" id="wlsCmdInput" placeholder="<?= $e($t['cmd_placeholder']) ?>" autocomplete="off">
                <kbd style="font-size:0.72rem;padding:2px 6px;border-radius:5px;background:var(--wls-surface-2);border:1px solid var(--wls-border);color:var(--wls-text-muted);">ESC</kbd>
            </div>
            <div class="wls-cmd-list" id="wlsCmdList"></div>
        </div>
    </div>

    <div class="wls-toast-stack" id="wlsToastStack" aria-live="polite" role="status"></div>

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
    $cssVer = '2.6.0';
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha384-iw3OoTErCYJJB9mCa8LNS2hbsQ7M3C0EpIsO/H5+EGAkPGc6rk+V8i04oW/K5xq0" crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="assets/wls-ui.css?v=<?= $cssVer ?>">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js" integrity="sha384-vtXRMe3mGCbOeY7l30aIg8H9p3GdeSe4IFlP6G8JMa7o7lXvnz3GFKzPxzJdPfGK" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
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
    window.wlsFlagSvg = function(code, size) {
        var c = String(code || '').toLowerCase().trim();
        var cls = 'wls-flag-svg ' + (size === 'lg' ? 'wls-flag-lg' : (size === 'xs' ? 'wls-flag-xs' : 'wls-flag-sm'));
        if (c === 'tr') {
            return '<svg class="' + cls + '" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 36 24" aria-label="TR" role="img">'
                + '<rect width="36" height="24" fill="#E30A17"/>'
                + '<circle cx="14.2" cy="12" r="6" fill="#FFFFFF"/>'
                + '<circle cx="15.8" cy="12" r="4.8" fill="#E30A17"/>'
                + '<polygon fill="#FFFFFF" points="19.6,12 21.39,11.41 21.4,9.53 22.51,11.05 24.3,10.47 23.2,12 24.3,13.53 22.51,12.95 21.4,14.47 21.39,12.59"/>'
                + '</svg>';
        }
        if (c === 'de') {
            return '<svg class="' + cls + '" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 36 24" aria-label="DE" role="img">'
                + '<rect width="36" height="8" y="0" fill="#111111"/>'
                + '<rect width="36" height="8" y="8" fill="#DD0000"/>'
                + '<rect width="36" height="8" y="16" fill="#FFCE00"/>'
                + '</svg>';
        }
        if (c === 'us') {
            return '<svg class="' + cls + '" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 36 24" aria-label="US" role="img">'
                + '<rect width="36" height="24" fill="#FFFFFF"/>'
                + '<rect width="36" height="1.85" y="0" fill="#B22234"/>'
                + '<rect width="36" height="1.85" y="3.69" fill="#B22234"/>'
                + '<rect width="36" height="1.85" y="7.38" fill="#B22234"/>'
                + '<rect width="36" height="1.85" y="11.08" fill="#B22234"/>'
                + '<rect width="36" height="1.85" y="14.77" fill="#B22234"/>'
                + '<rect width="36" height="1.85" y="18.46" fill="#B22234"/>'
                + '<rect width="36" height="1.85" y="22.15" fill="#B22234"/>'
                + '<rect width="15.5" height="12.92" fill="#3C3B6E"/>'
                + '<g fill="#FFFFFF">'
                + '<circle cx="2.6" cy="2.6" r="0.85"/><circle cx="6.1" cy="2.6" r="0.85"/><circle cx="9.6" cy="2.6" r="0.85"/><circle cx="13.0" cy="2.6" r="0.85"/>'
                + '<circle cx="4.35" cy="5.1" r="0.85"/><circle cx="7.85" cy="5.1" r="0.85"/><circle cx="11.35" cy="5.1" r="0.85"/>'
                + '<circle cx="2.6" cy="7.6" r="0.85"/><circle cx="6.1" cy="7.6" r="0.85"/><circle cx="9.6" cy="7.6" r="0.85"/><circle cx="13.0" cy="7.6" r="0.85"/>'
                + '<circle cx="4.35" cy="10.1" r="0.85"/><circle cx="7.85" cy="10.1" r="0.85"/><circle cx="11.35" cy="10.1" r="0.85"/>'
                + '</g></svg>';
        }
        return '<svg class="' + cls + '" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 36 24" aria-label="All" role="img">'
            + '<rect width="36" height="24" fill="#4F46E5"/>'
            + '<circle cx="18" cy="12" r="7.5" fill="none" stroke="#FFFFFF" stroke-width="1.4"/>'
            + '<ellipse cx="18" cy="12" rx="3.8" ry="7.5" fill="none" stroke="#FFFFFF" stroke-width="1.2"/>'
            + '<line x1="10.8" y1="9.5" x2="25.2" y2="9.5" stroke="#FFFFFF" stroke-width="1.15"/>'
            + '<line x1="10.8" y1="14.5" x2="25.2" y2="14.5" stroke="#FFFFFF" stroke-width="1.15"/>'
            + '</svg>';
    };
    </script>
    <?php if (trim((string) $extraStyles) !== ''): ?>
    <style>
        <?= $extraStyles ?>
    </style>
    <?php endif; ?>
    <?php
}

function wls_flag_svg($code, $size = 'sm') {
    $c = strtolower(trim((string) $code));
    $cls = 'wls-flag-svg ' . ($size === 'lg' ? 'wls-flag-lg' : ($size === 'xs' ? 'wls-flag-xs' : 'wls-flag-sm'));
    if ($c === 'tr') {
        return '<svg class="' . $cls . '" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 36 24" aria-label="TR" role="img">'
            . '<rect width="36" height="24" fill="#E30A17"/>'
            . '<circle cx="14.2" cy="12" r="6" fill="#FFFFFF"/>'
            . '<circle cx="15.8" cy="12" r="4.8" fill="#E30A17"/>'
            . '<polygon fill="#FFFFFF" points="19.6,12 21.39,11.41 21.4,9.53 22.51,11.05 24.3,10.47 23.2,12 24.3,13.53 22.51,12.95 21.4,14.47 21.39,12.59"/>'
            . '</svg>';
    }
    if ($c === 'de') {
        return '<svg class="' . $cls . '" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 36 24" aria-label="DE" role="img">'
            . '<rect width="36" height="8" y="0" fill="#111111"/>'
            . '<rect width="36" height="8" y="8" fill="#DD0000"/>'
            . '<rect width="36" height="8" y="16" fill="#FFCE00"/>'
            . '</svg>';
    }
    if ($c === 'us') {
        return '<svg class="' . $cls . '" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 36 24" aria-label="US" role="img">'
            . '<rect width="36" height="24" fill="#FFFFFF"/>'
            . '<rect width="36" height="1.85" y="0" fill="#B22234"/>'
            . '<rect width="36" height="1.85" y="3.69" fill="#B22234"/>'
            . '<rect width="36" height="1.85" y="7.38" fill="#B22234"/>'
            . '<rect width="36" height="1.85" y="11.08" fill="#B22234"/>'
            . '<rect width="36" height="1.85" y="14.77" fill="#B22234"/>'
            . '<rect width="36" height="1.85" y="18.46" fill="#B22234"/>'
            . '<rect width="36" height="1.85" y="22.15" fill="#B22234"/>'
            . '<rect width="15.5" height="12.92" fill="#3C3B6E"/>'
            . '<g fill="#FFFFFF">'
            . '<circle cx="2.6" cy="2.6" r="0.85"/><circle cx="6.1" cy="2.6" r="0.85"/><circle cx="9.6" cy="2.6" r="0.85"/><circle cx="13.0" cy="2.6" r="0.85"/>'
            . '<circle cx="4.35" cy="5.1" r="0.85"/><circle cx="7.85" cy="5.1" r="0.85"/><circle cx="11.35" cy="5.1" r="0.85"/>'
            . '<circle cx="2.6" cy="7.6" r="0.85"/><circle cx="6.1" cy="7.6" r="0.85"/><circle cx="9.6" cy="7.6" r="0.85"/><circle cx="13.0" cy="7.6" r="0.85"/>'
            . '<circle cx="4.35" cy="10.1" r="0.85"/><circle cx="7.85" cy="10.1" r="0.85"/><circle cx="11.35" cy="10.1" r="0.85"/>'
            . '</g></svg>';
    }
    return '<svg class="' . $cls . '" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 36 24" aria-label="Global" role="img">'
        . '<rect width="36" height="24" fill="#4F46E5"/>'
        . '<circle cx="18" cy="12" r="7.5" fill="none" stroke="#FFFFFF" stroke-width="1.4" opacity="0.95"/>'
        . '<ellipse cx="18" cy="12" rx="3.8" ry="7.5" fill="none" stroke="#FFFFFF" stroke-width="1.2" opacity="0.9"/>'
        . '<line x1="10.8" y1="9.5" x2="25.2" y2="9.5" stroke="#FFFFFF" stroke-width="1.15" opacity="0.9"/>'
        . '<line x1="10.8" y1="14.5" x2="25.2" y2="14.5" stroke="#FFFFFF" stroke-width="1.15" opacity="0.9"/>'
        . '</svg>';
}

function wls_render_page_guide($pageKey, $lang = 'en') {
    $lang = ($lang === 'tr') ? 'tr' : 'en';
    $guides = [
        'dashboard' => [
            'tr' => [
                'title' => 'Bu Sayfa Ne İşe Yarar? — Kontrol Paneli',
                'summary' => 'Bayi hesabınızın özet komuta merkezidir. Kaç aktif sunucunuz olduğunu, bakiyenizi, borcunuzu ve son hareketleri tek bakışta görürsünüz.',
                'points' => [
                    'Bakiyeniz azaldığında üstteki "Bakiye Yükle" ile anında bakiye faturası kesebilirsiniz.',
                    'Son Faturalar tablosundan tek tıkla PDF fatura indirebilir, ödenmemiş faturaları kredinizle ödeyebilir veya 24 saatlik ödeme linki paylaşabilirsiniz.',
                    'Cüzdan Ömrü (Runway) kartından 7/14/30 günlük yenileme yükümlülüklerinizi görüp eksik tutarı tek tıkla yükleyebilirsiniz.',
                ],
            ],
            'en' => [
                'title' => 'What Is This Page For? — Dashboard',
                'summary' => 'Your reseller command center. See active servers, wallet credit, runway cashflow, recent invoices, and support tickets at a single glance.',
                'points' => [
                    'Click "Add Funds" anytime or use the Wallet Runway card to top up exact upcoming renewal shortfalls.',
                    'Pay open WLS invoices directly with wallet credit, generate 24h shareable pay-links, or download PDFs.',
                    'Click any recent support ticket to jump straight into the conversation.',
                ],
            ],
        ],
        'firewall' => [
            'tr' => [
                'title' => 'Bu Sayfa Ne İşe Yarar? — Cloud Firewall',
                'summary' => 'Tüm müşteri sunucularınız için bulut tabanlı güvenlik duvarı gruplarını, IPv4/IPv6 gelen izin kurallarını (IN ACCEPT) ve sunucu koruma haritasını yönetirsiniz.',
                'points' => [
                    'Varsayılan gelen politika DROP olarak çalışır; yalnızca tanımladığınız port ve IP/CIDR kurallarına izin verilir.',
                    'Müşteriler kendi panellerinden tek tıkla sunucuya özel izole firewall açabilir; birden fazla sunucuya bağlı paylaşımlı gruplar müşteride salt-okunur görünür.',
                    'Giden TCP 25 (SMTP) spam koruması gereği sistem düzeyinde kilitlidir; tek hesapta en fazla 50 grup, grup başına 50 kural desteklenir.',
                ],
            ],
            'en' => [
                'title' => 'What Is This Page For? — Cloud Firewall',
                'summary' => 'Manage cluster-wide Cloud Firewall security groups, inbound IPv4/IPv6 allow rules (IN ACCEPT), and fleet server protection status across your WHMCS clients.',
                'points' => [
                    'Default inbound policy is DROP — only explicitly allowed services, ports, and IP/CIDR sources reach the VM.',
                    'End-users can enable dedicated per-server firewall profiles safely isolated to their own VM; shared fleet groups appear read-only to clients.',
                    'Outbound TCP 25 (SMTP) remains locked at cluster level; quota supports up to 50 groups per reseller and 50 rules per group.',
                ],
            ],
        ],
        'analytics' => [
            'tr' => [
                'title' => 'Bu Sayfa Ne İşe Yarar? — Kâr, MRR & Teklif Simülatörü',
                'summary' => 'Aktif WHMCS hizmetlerinizden elde ettiğiniz aylık geliri (MRR), WLS toptan maliyetinizle canlı karşılaştırarak lokasyon ve paket bazlı net kârınızı gösterir.',
                'points' => [
                    'Zararda veya düşük marjda kalan aktif müşteri hizmetlerini en üstte kırmızı/sarı rozetle anında yakalarsınız.',
                    'Sağdaki Canlı Teklif Simülatörü ile yeni bir müşteri teklifi vermeden önce gerçek WLS maliyetini ve kârınızı görürsünüz.',
                    '"CSV İndir" düğmesiyle muhasebe ve Excel raporlamanız için tüm verileri tek tıkla dışa aktarabilirsiniz.',
                ],
            ],
            'en' => [
                'title' => 'What Is This Page For? — P&L, MRR & Quote Simulator',
                'summary' => 'Compares live WHMCS monthly recurring revenue (MRR) against your actual WLS wholesale costs per location, plan, and active service.',
                'points' => [
                    'Unprofitable or low-margin active services surface automatically at the top of the P&L breakdown.',
                    'Use the Live Quote Simulator to check exact wholesale cost and gateway fees before quoting custom deals.',
                    'Click "Export CSV" to download a full accounting snapshot for Excel or bookkeeping.',
                ],
            ],
        ],
        'pricing' => [
            'tr' => [
                'title' => 'Bu Sayfa Ne İşe Yarar? — Ürün & Lokasyon Yönetimi',
                'summary' => 'WLS\'teki İstanbul, Frankfurt ve New York sunucu paketlerini tek tıkla WHMCS mağazanıza ekler ve satış fiyatlarınızı belirlersiniz.',
                'points' => [
                    'Kâr marjınızı (%20 vb.) yazıp seçtiğiniz paketleri topluca WHMCS\'e aktarabilirsiniz.',
                    'Her lokasyon için müşteri diline uygun kategori (Almanya Sunucular vb.) 13 dilde otomatik açılır.',
                    'Kurulu Ürünler sekmesinden mevcut fiyatlarınızı toplu güncelleyebilir ve işletim sistemlerini senkronlayabilirsiniz.',
                ],
            ],
            'en' => [
                'title' => 'What Is This Page For? — Products Manager',
                'summary' => 'Import Istanbul, Frankfurt, and New York server plans straight into WHMCS with your own profit margin and branding.',
                'points' => [
                    'Pick a location, set your profit margin, and bulk-import plans in one click.',
                    'Location categories (e.g. Germany Servers) are created automatically in 13 WHMCS languages.',
                    'Use Installed Products to update prices across currencies or sync OS templates & options.',
                ],
            ],
        ],
        'order_manager' => [
            'tr' => [
                'title' => 'Bu Sayfa Ne İşe Yarar? — Order Manager',
                'summary' => 'WHMCS\'teki tüm müşteri hizmetleriniz ile WLS\'teki gerçek sunucuların birebir eşleşip eşleşmediğini kontrol ettiğiniz ana kontrol masasıdır.',
                'points' => [
                    'Hangi hizmetin sağlıklı, hangisinin kurulumda, hangisinin durum uyuşmazlığında olduğunu renkli rozetlerle hemen görürsünüz.',
                    '"Eşleşmemiş WLS Servisleri" sekmesi, WLS\'te parasını ödediğiniz ama WHMCS\'e bağlı olmayan unutulmuş sunucuları yakalar.',
                    'Tek tıkla API\'den senkronlayabilir, eşleşmemiş hizmeti bağlayabilir veya "Ayır" ile entegrasyondan çıkarabilirsiniz.',
                ],
            ],
            'en' => [
                'title' => 'What Is This Page For? — Order Manager',
                'summary' => 'Your live audit console comparing every WHMCS client service against its real counterpart on the WLS Portal API.',
                'points' => [
                    'Spot healthy, provisioning, mismatched, or unlinked services instantly via color-coded badges.',
                    'Check "Unmatched WLS Services" to catch orphaned servers on WLS that are not linked to any WHMCS client.',
                    'Use one-click Sync, Link, or Detach without ever harming live customer servers or invoices.',
                ],
            ],
        ],
        'linked_services' => [
            'tr' => [
                'title' => 'Bu Sayfa Ne İşe Yarar? — Takılı Kurulum Kurtarma (Linked Services)',
                'summary' => 'Sadece kurulumu veya senkronu yarım kalmış hizmetleri gösterir. Müşteri panelinde hâlâ "Sunucunuz Hazırlanıyor" ekranında takılan bir hizmet varsa buradan kurtarırsınız.',
                'points' => [
                    'Liste boşsa harika — takılı kalmış hiçbir hizmetiniz yok demektir (normal aktif hizmetler burada değil, Order Manager\'da görünür).',
                    '"Durum Kontrolü" cron\'u beklemeden kurulumun bitip bitmediğini WLS\'e hemen sorar.',
                    '"API Senkron" sunucu IP, OS ve çalışma bilgilerini WLS\'ten çekip WHMCS\'e zorla yazar.',
                ],
            ],
            'en' => [
                'title' => 'What Is This Page For? — Stuck Provisioning Recovery (Linked Services)',
                'summary' => 'Shows ONLY services stuck mid-provisioning or missing VM sync data. Use this if a customer is stuck on "Preparing Your VPS" in the client area.',
                'points' => [
                    'An empty list is good news — it means zero stuck services (to browse all active services, use Order Manager).',
                    '"Status Check" immediately runs the provisioning check without waiting for WHMCS cron.',
                    '"Sync VM" forces a fresh pull of IP, OS, and running status from the WLS API into WHMCS.',
                ],
            ],
        ],
        'tickets' => [
            'tr' => [
                'title' => 'Bu Sayfa Ne İşe Yarar? — Destek Talepleri',
                'summary' => 'WLS veri merkezi / NOC ekibiyle doğrudan yazıştığınız destek ekranıdır. WHMCS\'ten çıkmadan yeni destek talebi açabilir ve mevcut taleplere yanıt verebilirsiniz.',
                'points' => [
                    'Soldaki listeden herhangi bir talebe tıklayarak tüm mesaj geçmişini sağ tarafta okuyabilirsiniz.',
                    '"Yeni Ticket" düğmesiyle teknik, ağ veya fatura departmanlarına doğrudan talep açabilirsiniz.',
                    'Çözülen talepleri sağ üstteki "Ticketı Kapat" düğmesiyle kapatabilirsiniz.',
                ],
            ],
            'en' => [
                'title' => 'What Is This Page For? — Support Tickets',
                'summary' => 'Talk directly with the WLS datacenter & NOC team without leaving WHMCS.',
                'points' => [
                    'Click any ticket on the left to read the full conversation and reply on the right.',
                    'Use "New Ticket" to open technical, network, or billing requests directly with upstream support.',
                    'Close resolved conversations anytime from the top-right action button.',
                ],
            ],
        ],
        'ticket_management' => [
            'tr' => [
                'title' => 'Bu Sayfa Ne İşe Yarar? — Otomatik Talep İletim Kuyruğu',
                'summary' => 'Son müşterilerinizin WHMCS\'te aktif bir WLS sunucusu seçerek açtığı destek taleplerinin WLS\'e otomatik aktarılmasını yönetirsiniz. Varsayılan olarak kapalıdır.',
                'points' => [
                    'Sağ üstteki düğmeden veya Ayarlar sayfasından otomatik bilet iletimini istediğiniz zaman açıp kapatabilirsiniz.',
                    'Kapalıyken müşteri biletleri sadece kendi WHMCS\'inizde kalır, WLS\'e otomatik gitmez.',
                    'Açıkken "Bekleyen" kayıtlar bir sonraki cron çalışmasında otomatik olarak WLS\'e iletilir.',
                ],
            ],
            'en' => [
                'title' => 'What Is This Page For? — Automated Ticket Forwarding Queue',
                'summary' => 'Controls whether customer support tickets opened in WHMCS for active WLS services are automatically forwarded to WLS. Disabled by default.',
                'points' => [
                    'Toggle auto-forwarding ON or OFF anytime using the top-right button or in Settings.',
                    'When OFF, customer tickets stay strictly inside your own WHMCS and are never auto-sent to WLS.',
                    'When ON, "Pending" items are automatically forwarded on the next WHMCS cron run.',
                ],
            ],
        ],
        'cancel_management' => [
            'tr' => [
                'title' => 'Bu Sayfa Ne İşe Yarar? — 3 Modlu İptal Onay Kuyruğu',
                'summary' => 'Müşterileriniz WHMCS\'ten iptal talebi gönderdiğinde WLS tarafına nasıl iletileceğini sağ üstten 3 modda yönetirsiniz (Varsayılan: Manuel Onay).',
                'points' => [
                    'Manuel Onay (Güvenli): Talepler buraya düşer, siz "WLS\'e Gönder" demeden canlı sunucu iptal edilmez.',
                    'Otomatik İlet: Cron tüm bekleyen iptalleri WLS\'e otomatik geçirir; Kapalı modda ise sadece WHMCS\'te kalır.',
                    '"Yoksay" düğmesiyle yanlışlıkla açılan talepleri WLS\'e iletmeden kuyruktan kapatabilirsiniz.',
                ],
            ],
            'en' => [
                'title' => 'What Is This Page For? — 3-Mode Cancellation Queue',
                'summary' => 'Controls how WHMCS customer cancellation requests are sent to WLS using the top-right mode switcher (Default: Manual Approval).',
                'points' => [
                    'Manual Approval (Safe): Requests queue here so nothing cancels on WLS until you click "Send to WLS".',
                    'Auto-Forward: Cron relays cancellations automatically; Disabled keeps cancellations strictly inside WHMCS.',
                    'Click "Dismiss" to close mistaken cancellation requests without notifying WLS.',
                ],
            ],
        ],
        'upgrades' => [
            'tr' => [
                'title' => 'Bu Sayfa Ne İşe Yarar? — Paket & Kaynak Yükseltme Kuyruğu',
                'summary' => 'Müşteriniz WHMCS\'ten CPU, RAM, Disk, Ek IP veya üst paket yükseltmesi satın alıp faturasını ödediğinde, işlemin WLS sunucusuna uygulanma durumunu izlersiniz.',
                'points' => [
                    'Yalnızca ödemesi tamamlanan yükseltme faturaları bu kuyruğa otomatik düşer.',
                    'Cron kuyruğu işleyip WLS sunucusunun kaynaklarını yükselttiğinde durum "Tamamlanan" olur.',
                    'Hata oluşursa "Son Hata" sütununda (ör. yetersiz bakiye) sebebini açıkça görürsünüz.',
                ],
            ],
            'en' => [
                'title' => 'What Is This Page For? — Package & Resource Upgrade Queue',
                'summary' => 'Tracks paid customer upgrades (CPU, RAM, Disk, Additional IPs, or plan changes) as they are applied to the live WLS server.',
                'points' => [
                    'Only paid WHMCS upgrade invoices enter this queue automatically.',
                    'Once cron applies the upgrade on WLS, the task flips to "Completed".',
                    'If anything fails (e.g. insufficient wallet credit), the exact reason appears in "Last Error".',
                ],
            ],
        ],
        'notifications' => [
            'tr' => [
                'title' => 'Bu Sayfa Ne İşe Yarar? — Bildirimler',
                'summary' => 'WLS tarafından bayi hesabınıza gönderilen bakım, fatura, kampanya ve sistem bildirimlerini okuduğunuz gelen kutusudur.',
                'points' => [
                    'Herhangi bir bildirime tıklayarak (HTML bültenler dahil) tam içeriğini güvenli pencerede okuyabilirsiniz.',
                    'Üstten "Okunmamış" filtresiyle sadece yeni mesajları süzebilir veya "Tümünü Okundu İşaretle" yapabilirsiniz.',
                ],
            ],
            'en' => [
                'title' => 'What Is This Page For? — Notifications',
                'summary' => 'Your reseller inbox for maintenance notices, billing alerts, promotions, and platform updates from WLS.',
                'points' => [
                    'Click any notification to view its full content (including rich HTML newsletters) safely.',
                    'Filter by Unread or click "Mark All as Read" to keep your inbox tidy.',
                ],
            ],
        ],
        'news' => [
            'tr' => [
                'title' => 'Bu Sayfa Ne İşe Yarar? — Haberler & Duyurular',
                'summary' => 'Yeni lokasyonlar, yeni sunucu serileri, fiyat güncellemeleri ve planlı bakım duyurularını buradan takip edersiniz.',
                'points' => [
                    '"Devamını Oku" düğmesiyle duyurunun tam metnini açabilirsiniz.',
                    'Yeni bir lokasyon veya paket duyurusu gördüğünüzde Ürün & Lokasyon sayfasından hemen WHMCS\'e ekleyebilirsiniz.',
                ],
            ],
            'en' => [
                'title' => 'What Is This Page For? — News & Announcements',
                'summary' => 'Stay updated on new datacenter locations, server lines, pricing updates, and scheduled maintenance.',
                'points' => [
                    'Click "Read More" to open the full announcement cleanly.',
                    'Whenever new plans or regions launch, import them right away from Products Manager.',
                ],
            ],
        ],
        'client_ui' => [
            'tr' => [
                'title' => 'Bu Sayfa Ne İşe Yarar? — Müşteri Arayüzü Tasarım Stüdyosu',
                'summary' => 'Müşterilerinizin WHMCS\'te gördüğü VPS yönetim ekranının düzenini (Sol Yan Menü / Üst Sekme / Kompakt), temasını (Açık/Koyu), marka renklerini ve görünen bileşenlerini kod yazmadan özelleştirirsiniz.',
                'points' => [
                    '6 hazır kurumsal temadan birini tek tıkla uygulayabilir veya kendi HEX marka renklerinizi seçerek sağdaki canlı önizlemede anında görebilirsiniz.',
                    'Masaüstü, Tablet ve Mobil önizleme ile düzeninizi test edip "Değişiklikleri Yayınla" dediğiniz anda tüm aktif VPS müşteri ekranlarına otomatik yansır.',
                    'Dilediğiniz zaman tek tıkla "Varsayılana Sıfırla" diyerek stok görünüme dönebilirsiniz.',
                ],
            ],
            'en' => [
                'title' => 'What Is This Page For? — Client UI Studio',
                'summary' => 'Customize your customers\' WHMCS VPS panel layout (Left Sidebar / Topbar / Compact), color scheme (Light/Dark/Auto), brand HEX colors, and visible sections with live preview.',
                'points' => [
                    'Pick from 6 curated 1-click brand presets or dial in your exact brand palette with live WCAG contrast feedback.',
                    'Preview Desktop, Tablet, and Mobile viewports instantaneously before publishing changes live to all clients.',
                    'Revert to clean stock defaults anytime with one click.',
                ],
            ],
        ],
        'updates' => [
            'tr' => [
                'title' => 'Bu Sayfa Ne İşe Yarar? — Güvenli Modül Güncelleme Merkezi',
                'summary' => 'GitHub Releases üzerinden yayınlanan kriptografik imzalı (ECDSA-P256 + SHA-256) yeni sürümleri kontrol eder, otomatik tam yedek alarak günceller ve gerekirse tek tıkla eski sürüme geri dönersiniz.',
                'points' => [
                    'Otomatik güncelleme varsayılan olarak kapalıdır (sadece bildirim); dilerseniz sadece hata/güvenlik yamalarını (1.2.x) veya minor sürümleri otomatikleştirebilirsiniz.',
                    'Her güncelleme öncesi 3 modül yolunun tam yedeği alınıp SHA-256 ile teyit edilmeden canlı dosyalara asla dokunulmaz; güncelleme sonrası sağlık testi başarısız olursa sistem otomatik geri alır.',
                    'Son 3 yedek korumalı kasada saklanır ve dilediğiniz an tek tıkla geri yüklenebilir.',
                ],
            ],
            'en' => [
                'title' => 'What Is This Page For? — Secure Module Update Center',
                'summary' => 'Check signed GitHub Releases (ECDSA-P256 + SHA-256), run preflight checks, install updates with mandatory verified pre-update backups, and roll back anytime with one click.',
                'points' => [
                    'Auto-update is OFF by default (notify only); you can optionally enable patch-only (1.2.x) or minor+patch updates while Major releases always require manual approval.',
                    'Live files are never modified until a full backup of all 3 module paths is created and integrity-verified; failed post-update health checks trigger automatic rollback.',
                    'The last 3 verified backups remain in the protected vault for 1-click rollback anytime.',
                ],
            ],
        ],
        'settings' => [
            'tr' => [
                'title' => 'Bu Sayfa Ne İşe Yarar? — Modül Ayarları',
                'summary' => 'Sipariş promosyon kodunu, varsayılan kâr marjını, gecikme uyarı süresini ve isteğe bağlı özel konsol CNAME alan adınızı tek yerden yönetirsiniz.',
                'points' => [
                    'Promosyon kodu tüm siparişlere otomatik uygulanır; isterseniz tek bir ürün için WHMCS ürün ayarından NONE yazıp kapatabilirsiniz.',
                    'Konsol ekranı hiçbir ayar yapmadan da kendi alan adınızda açılır; CNAME sadece WebSocket adresini de özelleştirmek isteyen bayiler içindir.',
                    'Hata ayıklama gerektiğinde "Debug Modu"nu açıp WHMCS Activity Log\'dan tüm API yanıtlarını inceleyebilirsiniz.',
                ],
            ],
            'en' => [
                'title' => 'What Is This Page For? — Module Settings',
                'summary' => 'Configure your global promo code, default profit margin, provisioning delay alert, and optional custom console CNAME.',
                'points' => [
                    'Global promo codes apply to all orders; set NONE on an individual WHMCS product to opt it out.',
                    'The customer console already opens on your own WHMCS domain by default — CNAME is completely optional.',
                    'Enable Debug Mode temporarily if you ever need detailed API logs in WHMCS System Activity Log.',
                ],
            ],
        ],
    ];

    if (!isset($guides[$pageKey][$lang])) {
        return;
    }
    $g = $guides[$pageKey][$lang];
    $e = function ($v) {
        return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    };
    $lblHide = $lang === 'tr' ? 'Gizle' : 'Hide';
    $lblShow = $lang === 'tr' ? 'Bilgiyi Göster' : 'Show Guide';
    $boxId = 'wlsGuide_' . preg_replace('/[^a-z0-9_]/i', '', (string) $pageKey);
    ?>
    <div class="wls-guide-box" id="<?= $e($boxId) ?>" data-guide-key="<?= $e($pageKey) ?>">
        <div class="wls-guide-head">
            <div class="wls-guide-title">
                <i class="fas fa-lightbulb"></i>
                <span><?= $e($g['title']) ?></span>
            </div>
            <button type="button" class="wls-guide-toggle" onclick="wlsTogglePageGuide('<?= $e($boxId) ?>', '<?= $e($pageKey) ?>', '<?= $e($lblHide) ?>', '<?= $e($lblShow) ?>')">
                <i class="fas fa-chevron-up"></i>
                <span><?= $e($lblHide) ?></span>
            </button>
        </div>
        <div class="wls-guide-body">
            <p><?= $e($g['summary']) ?></p>
            <ul class="wls-guide-points">
                <?php foreach ($g['points'] as $pt): ?>
                <li><i class="fas fa-check-circle"></i><span><?= $e($pt) ?></span></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    <script>
    (function() {
        var box = document.getElementById(<?= json_encode($boxId) ?>);
        var key = 'wls_guide_collapsed_' + <?= json_encode((string) $pageKey) ?>;
        var lblHide = <?= json_encode($lblHide, JSON_UNESCAPED_UNICODE) ?>;
        var lblShow = <?= json_encode($lblShow, JSON_UNESCAPED_UNICODE) ?>;
        function applyState(collapsed) {
            if (!box) return;
            box.classList.toggle('collapsed', collapsed);
            var btn = box.querySelector('.wls-guide-toggle');
            if (btn) {
                btn.innerHTML = collapsed
                    ? '<i class="fas fa-chevron-down"></i><span>' + window.wlsEsc(lblShow) + '</span>'
                    : '<i class="fas fa-chevron-up"></i><span>' + window.wlsEsc(lblHide) + '</span>';
            }
        }
        window.wlsTogglePageGuide = function(id, pk, h, s) {
            var el = document.getElementById(id);
            if (!el) return;
            var next = !el.classList.contains('collapsed');
            el.classList.toggle('collapsed', next);
            var btn = el.querySelector('.wls-guide-toggle');
            if (btn) {
                btn.innerHTML = next
                    ? '<i class="fas fa-chevron-down"></i><span>' + window.wlsEsc(s) + '</span>'
                    : '<i class="fas fa-chevron-up"></i><span>' + window.wlsEsc(h) + '</span>';
            }
            try { localStorage.setItem('wls_guide_collapsed_' + pk, next ? '1' : '0'); } catch (e) {}
        };
        try {
            if (localStorage.getItem(key) === '1') applyState(true);
        } catch (e) {}
    })();
    </script>
    <?php
}
