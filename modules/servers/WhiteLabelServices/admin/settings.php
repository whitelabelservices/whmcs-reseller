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
require_once dirname(__DIR__) . '/lib/TokenManager.php';
require_once dirname(__DIR__) . '/lib/WlsTelemetry.php';
require_once dirname(__DIR__) . '/lib/WlsClusterConsole.php';
require_once dirname(__DIR__) . '/lib/WlsNotifier.php';
require_once dirname(__DIR__) . '/lib/WlsFeaturePolicy.php';
require_once dirname(__DIR__) . '/lib/WlsClientUiConfig.php';

$lang = wls_resolve_lang(true);
$isTr = ($lang === 'tr');

$message = '';
$messageType = '';
$activeTab = 'orders';
$allowedTabs = ['orders', 'finance', 'operations', 'permissions', 'alerts', 'brand'];
if (!empty($_POST['active_tab']) && in_array((string) $_POST['active_tab'], $allowedTabs, true)) {
    $activeTab = (string) $_POST['active_tab'];
} elseif (!empty($_GET['tab']) && in_array((string) $_GET['tab'], $allowedTabs, true)) {
    $activeTab = (string) $_GET['tab'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    wls_require_admin_csrf(false);
    if ($_POST['action'] === 'save_settings') {
        $promoCode = trim((string) ($_POST['promo_code'] ?? ''));
        $promoFallbackRetry = isset($_POST['promo_fallback_retry']) ? 1 : 0;
        $provisioningAlertHours = max(1, min(168, (int) ($_POST['provisioning_alert_hours'] ?? 24)));
        $lowBalanceThreshold = max(0.0, min(100000.0, (float) ($_POST['low_balance_threshold'] ?? 25)));
        $defaultMargin = max(0.0, min(500.0, (float) ($_POST['default_margin'] ?? 20)));
        $debugMode = isset($_POST['debug_mode']) ? 1 : 0;
        $autoForwardTickets = isset($_POST['auto_forward_tickets']) ? 1 : 0;
        $cancelForwardMode = strtolower(trim((string) ($_POST['cancel_forward_mode'] ?? 'manual')));
        if (!in_array($cancelForwardMode, ['manual', 'auto', 'disabled'], true)) {
            $cancelForwardMode = 'manual';
        }
        $autoRenewOnPaid = isset($_POST['auto_renew_on_paid']) ? 1 : 0;
        $autoApplyCreditCap = max(0.0, min(100000.0, (float) ($_POST['auto_apply_credit_cap'] ?? 100)));
        $fxDriftAlertPct = max(0.0, min(50.0, (float) ($_POST['fx_drift_alert_pct'] ?? 3)));
        $fxAutoRepriceMode = strtolower(trim((string) ($_POST['fx_auto_reprice_mode'] ?? 'notify')));
        if (!in_array($fxAutoRepriceMode, ['notify', 'auto', 'disabled'], true)) {
            $fxAutoRepriceMode = 'notify';
        }
        $fxFloorMargin = max(0.0, min(200.0, (float) ($_POST['fx_floor_margin'] ?? 15)));
        $catalogSpecSyncMode = strtolower(trim((string) ($_POST['catalog_spec_sync_mode'] ?? 'notify')));
        if (!in_array($catalogSpecSyncMode, ['notify', 'marker', 'disabled'], true)) {
            $catalogSpecSyncMode = 'notify';
        }
        $rawConsoleCustomDomain = trim((string) ($_POST['console_custom_domain'] ?? ''));
        $portalTicketDeptId = trim((string) ($_POST['portal_ticket_dept_id'] ?? ''));
        if ($portalTicketDeptId !== '' && !preg_match('/^[0-9]+$/', $portalTicketDeptId)) {
            $portalTicketDeptId = '';
        }
        $consoleCustomDomain = '';
        if ($rawConsoleCustomDomain !== '') {
            $consoleCustomDomain = WlsClusterConsole::sanitizeHostname($rawConsoleCustomDomain);
            if ($consoleCustomDomain === '') {
                $message = $isTr
                    ? 'Hata: Özel Konsol Alan Adı geçerli bir hostname olmalıdır (örn: console.alanadiniz.com).'
                    : 'Error: Custom Console Domain must be a valid hostname (e.g. console.yourdomain.com).';
                $messageType = 'error';
            }
        }

        if ($messageType !== 'error') {
            try {
                if (!Capsule::schema()->hasTable('mod_wls_settings')) {
                    Capsule::schema()->create('mod_wls_settings', function ($table) {
                        $table->string('setting_key', 100)->primary();
                        $table->text('setting_value')->nullable();
                        $table->timestamp('updated_at')->nullable();
                    });
                }

                $nowSql = date('Y-m-d H:i:s');
                $pairs = [
                    'promo_code' => $promoCode,
                    'promo_fallback_retry' => $promoFallbackRetry,
                    'provisioning_alert_hours' => $provisioningAlertHours,
                    'low_balance_threshold' => $lowBalanceThreshold,
                    'default_margin' => $defaultMargin,
                    'debug_mode' => $debugMode,
                    'console_custom_domain' => $consoleCustomDomain,
                    'auto_forward_tickets' => $autoForwardTickets,
                    'cancel_forward_mode' => $cancelForwardMode,
                    'portal_ticket_dept_id' => $portalTicketDeptId,
                    'auto_renew_on_paid' => $autoRenewOnPaid,
                    'auto_apply_credit_cap' => $autoApplyCreditCap,
                    'fx_drift_alert_pct' => $fxDriftAlertPct,
                    'fx_auto_reprice_mode' => $fxAutoRepriceMode,
                    'fx_floor_margin' => $fxFloorMargin,
                    'catalog_spec_sync_mode' => $catalogSpecSyncMode,
                ];
                foreach ($pairs as $k => $v) {
                    Capsule::table('mod_wls_settings')->updateOrInsert(
                        ['setting_key' => $k],
                        ['setting_value' => $v, 'updated_at' => $nowSql]
                    );
                }

                $policyInput = [];
                foreach (WlsFeaturePolicy::defaultFlags() as $fk => $def) {
                    $policyInput[$fk] = isset($_POST['fp_' . $fk]);
                }
                WlsFeaturePolicy::saveGlobalPolicy($policyInput);

                $notifierEvents = [];
                foreach (WlsNotifier::defaultConfig()['events'] as $ek => $def) {
                    $notifierEvents[$ek] = isset($_POST['ntf_ev_' . $ek]);
                }
                WlsNotifier::saveConfig([
                    'enabled' => isset($_POST['ntf_enabled']),
                    'slack_webhook' => trim((string) ($_POST['ntf_slack'] ?? '')) !== '' ? trim((string) $_POST['ntf_slack']) : '__KEEP__',
                    'discord_webhook' => trim((string) ($_POST['ntf_discord'] ?? '')) !== '' ? trim((string) $_POST['ntf_discord']) : '__KEEP__',
                    'telegram_bot_token' => trim((string) ($_POST['ntf_tg_token'] ?? '')) !== '' ? trim((string) $_POST['ntf_tg_token']) : '__KEEP__',
                    'telegram_chat_id' => trim((string) ($_POST['ntf_tg_chat'] ?? '')),
                    'custom_webhook_url' => trim((string) ($_POST['ntf_webhook_url'] ?? '')),
                    'custom_webhook_secret' => trim((string) ($_POST['ntf_webhook_secret'] ?? '')) !== '' ? trim((string) $_POST['ntf_webhook_secret']) : '__KEEP__',
                    'events' => $notifierEvents,
                ]);

                $message = $isTr ? 'Tüm ayarlar güvenle kaydedildi.' : 'All settings saved securely.';
                $messageType = 'success';
            } catch (Throwable $e) {
                $message = ($isTr ? 'Hata: ' : 'Error: ') . $e->getMessage();
                $messageType = 'error';
            }
        }
    }
}

$currentPromoCode = '';
$currentPromoFallback = 0;
$currentProvisioningAlertHours = 24;
$currentLowBalanceThreshold = 25;
$currentMargin = 20;
$currentDebugMode = 0;
$currentAutoForwardTickets = 0;
$currentCancelForwardMode = 'manual';
$currentConsoleCustomDomain = '';
$currentTicketDeptId = '';
$currentAutoRenewOnPaid = 0;
$currentAutoApplyCreditCap = 100;
$currentFxDriftAlertPct = 3;
$currentFxAutoRepriceMode = 'notify';
$currentFxFloorMargin = 15;
$currentCatalogSpecSyncMode = 'notify';

try {
    if (Capsule::schema()->hasTable('mod_wls_settings')) {
        $rows = Capsule::table('mod_wls_settings')
            ->whereIn('setting_key', [
                'promo_code', 'promo_fallback_retry', 'provisioning_alert_hours', 'low_balance_threshold',
                'default_margin', 'debug_mode', 'auto_forward_tickets', 'cancel_forward_mode',
                'console_custom_domain', 'portal_ticket_dept_id',
                'auto_renew_on_paid', 'auto_apply_credit_cap', 'fx_drift_alert_pct', 'fx_auto_reprice_mode', 'fx_floor_margin',
                'catalog_spec_sync_mode',
            ])
            ->get();
        foreach ($rows as $row) {
            if ($row->setting_key === 'promo_code') $currentPromoCode = (string) $row->setting_value;
            if ($row->setting_key === 'promo_fallback_retry') $currentPromoFallback = intval($row->setting_value);
            if ($row->setting_key === 'provisioning_alert_hours') $currentProvisioningAlertHours = max(1, min(168, intval($row->setting_value)));
            if ($row->setting_key === 'low_balance_threshold') $currentLowBalanceThreshold = max(0.0, floatval($row->setting_value));
            if ($row->setting_key === 'default_margin') $currentMargin = floatval($row->setting_value);
            if ($row->setting_key === 'debug_mode') $currentDebugMode = intval($row->setting_value);
            if ($row->setting_key === 'auto_forward_tickets') $currentAutoForwardTickets = intval($row->setting_value);
            if ($row->setting_key === 'cancel_forward_mode' && in_array($row->setting_value, ['manual', 'auto', 'disabled'], true)) $currentCancelForwardMode = (string) $row->setting_value;
            if ($row->setting_key === 'console_custom_domain') $currentConsoleCustomDomain = (string) $row->setting_value;
            if ($row->setting_key === 'portal_ticket_dept_id') $currentTicketDeptId = (string) $row->setting_value;
            if ($row->setting_key === 'auto_renew_on_paid') $currentAutoRenewOnPaid = intval($row->setting_value);
            if ($row->setting_key === 'auto_apply_credit_cap') $currentAutoApplyCreditCap = max(0.0, floatval($row->setting_value));
            if ($row->setting_key === 'fx_drift_alert_pct') $currentFxDriftAlertPct = max(0.0, floatval($row->setting_value));
            if ($row->setting_key === 'fx_auto_reprice_mode' && in_array($row->setting_value, ['notify', 'auto', 'disabled'], true)) $currentFxAutoRepriceMode = (string) $row->setting_value;
            if ($row->setting_key === 'fx_floor_margin') $currentFxFloorMargin = max(0.0, floatval($row->setting_value));
            if ($row->setting_key === 'catalog_spec_sync_mode' && in_array($row->setting_value, ['notify', 'marker', 'disabled'], true)) $currentCatalogSpecSyncMode = (string) $row->setting_value;
        }
    }
} catch (Throwable $e) {
}

$globalPolicy = WlsFeaturePolicy::getGlobalPolicy();
$notifierCfg = WlsNotifier::getConfig(true);

$defaultTunnelHost = parse_url(WLS_CONFIG_ENDPOINT, PHP_URL_HOST) ?: 'whmcs.whitelabelservices.us';
$activeConsoleWsHost = $defaultTunnelHost;
try {
    $activeConsoleWsHost = WlsClusterConsole::getConsoleWsHost();
} catch (Throwable $e) {
}

$enabledPermsCount = 0;
foreach ($globalPolicy as $v) {
    if (!empty($v)) $enabledPermsCount++;
}
$totalPermsCount = count($globalPolicy);

$configuredChannels = 0;
if ($notifierCfg['slack_webhook'] !== '') $configuredChannels++;
if ($notifierCfg['discord_webhook'] !== '') $configuredChannels++;
if ($notifierCfg['telegram_bot_token'] !== '' && $notifierCfg['telegram_chat_id'] !== '') $configuredChannels++;
if ($notifierCfg['custom_webhook_url'] !== '') $configuredChannels++;

$pageTitle = $isTr ? 'Ayarlar' : 'Settings';
$lblOn = $isTr ? 'Açık' : 'Enabled';
$lblOff = $isTr ? 'Kapalı' : 'Disabled';

$permItems = [
    'can_console' => [
        'icon' => 'fa-terminal',
        'title' => $isTr ? 'HTML5 noVNC Konsol Erişimi' : 'HTML5 noVNC Console Access',
        'desc' => $isTr
            ? 'Müşterinin tarayıcıdan sunucu ekranına doğrudan bağlanabilmesine izin verir.'
            : 'Allows clients to connect directly to their server screen in the browser.',
        'badge' => $isTr ? 'Standart' : 'Standard',
        'badge_cls' => 'wls-badge-neutral',
    ],
    'can_metrics' => [
        'icon' => 'fa-chart-area',
        'title' => $isTr ? 'Canlı Performans Grafikleri (CPU/RAM/Ağ/Disk)' : 'Live Performance Graphs (CPU/RAM/Net/Disk)',
        'desc' => $isTr
            ? 'Müşteri panelinde saatlik, günlük, haftalık, aylık ve yıllık canlı VM performans grafiklerini gösterir.'
            : 'Displays interactive hourly, daily, weekly, monthly, and yearly live VM telemetry graphs in the client area.',
        'badge' => $isTr ? 'Güvenli' : 'Safe',
        'badge_cls' => 'wls-badge-success',
    ],
    'can_snapshots' => [
        'icon' => 'fa-camera',
        'title' => $isTr ? 'Anlık Görüntü (Snapshot) Yönetimi' : 'VM Snapshot Management',
        'desc' => $isTr
            ? 'Müşterinin ürün/sipariş kotası dahilinde snapshot oluşturma, geri yükleme ve silme yapabilmesine izin verir.'
            : 'Lets clients list, create, restore, and delete snapshots strictly within their plan/order quota.',
        'badge' => $isTr ? 'Kotalı' : 'Quota-Enforced',
        'badge_cls' => 'wls-badge-info',
    ],
    'can_backups' => [
        'icon' => 'fa-archive',
        'title' => $isTr ? 'Tam Yedekleme (Backup) Yönetimi' : 'VM Backup Management',
        'desc' => $isTr
            ? 'Müşterinin satın aldığı yedekleme kotası dahilinde tam VM yedeği alma, geri yükleme ve silme yapabilmesine izin verir.'
            : 'Lets clients create, restore, and delete full VM backups strictly within their plan/order backup quota.',
        'badge' => $isTr ? 'Kotalı' : 'Quota-Enforced',
        'badge_cls' => 'wls-badge-info',
    ],
    'can_firewall' => [
        'icon' => 'fa-shield-alt',
        'title' => $isTr ? 'Cloud Firewall (Güvenlik Duvarı) Yönetimi' : 'Cloud Firewall Management',
        'desc' => $isTr
            ? 'Müşterinin kendi sunucusuna özel Cloud Firewall açıp gelen IPv4/IPv6 kural eklemesine/silmesine izin verir (çok kiracılı izole).'
            : 'Allows clients to enable dedicated Cloud Firewall protection and manage inbound IPv4/IPv6 rules per server (strictly tenant-isolated).',
        'badge' => $isTr ? 'Güvenlik' : 'Security',
        'badge_cls' => 'wls-badge-success',
    ],
    'can_rebuild' => [
        'icon' => 'fa-compact-disc',
        'title' => $isTr ? 'İşletim Sistemi Yeniden Kurulumu (Rebuild)' : 'OS Reinstall (Rebuild)',
        'desc' => $isTr
            ? 'Müşteri sunucuyu sıfırlayıp yeni OS şablonu kurabilir. Managed VPS paketlerinde kapatılması önerilir.'
            : 'Lets clients wipe and reinstall their OS. Recommended OFF for fully managed VPS tiers.',
        'badge' => $isTr ? 'Veri Siler' : 'Destructive',
        'badge_cls' => 'wls-badge-warning',
    ],
    'can_rdns' => [
        'icon' => 'fa-globe',
        'title' => $isTr ? 'Reverse DNS (rDNS / PTR) Düzenleme' : 'Reverse DNS (rDNS / PTR) Management',
        'desc' => $isTr
            ? 'Müşteri kendi IPv4 adresi için mail/PTR kaydı tanımlayabilir (sunucu tarafı IP sahipliği doğrulamalı).'
            : 'Lets clients set PTR records for their assigned IPv4 addresses (ownership-verified server-side).',
        'badge' => $isTr ? 'Standart' : 'Standard',
        'badge_cls' => 'wls-badge-neutral',
    ],
    'can_interfaces' => [
        'icon' => 'fa-network-wired',
        'title' => $isTr ? 'Ağ Kartı (NIC) Ekleme / Silme' : 'Add / Remove Network Interfaces',
        'desc' => $isTr
            ? 'Müşterinin sanal ağ arayüzlerini değiştirmesine izin verir. Gelişmiş kullanıcılar içindir.'
            : 'Allows clients to add or remove virtual NICs. Best for self-managed technical customers.',
        'badge' => $isTr ? 'Gelişmiş' : 'Advanced',
        'badge_cls' => 'wls-badge-info',
    ],
    'can_hostname' => [
        'icon' => 'fa-tag',
        'title' => $isTr ? 'Sunucu Hostname Değiştirme' : 'Edit Server Hostname',
        'desc' => $isTr
            ? 'Müşteri panelden sunucunun görünen hostname adını güncelleyebilir.'
            : 'Allows clients to rename their server hostname from the client portal.',
        'badge' => $isTr ? 'Güvenli' : 'Safe',
        'badge_cls' => 'wls-badge-success',
    ],
    'can_reset' => [
        'icon' => 'fa-bolt',
        'title' => $isTr ? 'Hard Reset (Sert Yeniden Başlatma)' : 'Hard Reset (Forced Power Cycle)',
        'desc' => $isTr
            ? 'Kilitlenen sunucuyu fişini çeker gibi anında sıfırlar; normal Reboot ve Power On/Off her zaman açıktır.'
            : 'Forces an immediate power cycle on frozen VMs; normal Reboot and Power On/Off remain available.',
        'badge' => $isTr ? 'Gelişmiş' : 'Advanced',
        'badge_cls' => 'wls-badge-neutral',
    ],
];

$eventLabels = [
    'low_balance' => ['icon' => 'fa-wallet', 'label' => $isTr ? 'Düşük Bakiye / Runway' : 'Low Balance / Runway'],
    'delayed_provision' => ['icon' => 'fa-hourglass-half', 'label' => $isTr ? 'Geciken Kurulum' : 'Delayed Provisioning'],
    'failed_upgrade' => ['icon' => 'fa-arrow-up', 'label' => $isTr ? 'Başarısız Yükseltme' : 'Failed Upgrade'],
    'cancel_request' => ['icon' => 'fa-ban', 'label' => $isTr ? 'Yeni İptal Talebi' : 'New Cancel Request'],
    'renewal_risk' => ['icon' => 'fa-calendar-times', 'label' => $isTr ? 'Yenileme Riski' : 'Renewal Risk'],
    'fx_drift' => ['icon' => 'fa-chart-line', 'label' => $isTr ? 'Kur (FX) Sapması' : 'FX Rate Drift'],
    'catalog_spec_change' => ['icon' => 'fa-exchange-alt', 'label' => $isTr ? 'Paket Özellik/Trafik Değişikliği' : 'Catalog Spec Changes'],
    'auto_renew' => ['icon' => 'fa-sync-alt', 'label' => $isTr ? 'Oto Yenileme Özeti' : 'Auto-Renew Events'],
    'ticket_reply' => ['icon' => 'fa-headset', 'label' => $isTr ? 'NOC Bilet Yanıtı' : 'NOC Ticket Reply'],
    'module_update' => ['icon' => 'fa-cloud-download-alt', 'label' => $isTr ? 'Modül Güncellemeleri' : 'Module Updates'],
];
?>
<!DOCTYPE html>
<html lang="<?= wls_e($lang) ?>">
<head>
    <?php wls_render_head('WLS ' . $pageTitle); ?>
</head>
<body>
    <?php wls_render_sidebar('settings', $lang); ?>

    <main class="wls-main">
        <form method="POST" id="wlsSettingsForm" novalidate>
            <input type="hidden" name="token" value="<?= wls_e(wls_admin_csrf_token()) ?>">
            <input type="hidden" name="action" value="save_settings">
            <input type="hidden" name="active_tab" id="wlsActiveTabInput" value="<?= wls_e($activeTab) ?>">

            <div class="wls-page-header">
                <div>
                    <div class="wls-page-kicker"><?= $isTr ? 'Kurumsal Yapılandırma Merkezi' : 'Enterprise Configuration Console' ?></div>
                    <h1><i class="fas fa-sliders-h"></i> <?= wls_e($pageTitle) ?></h1>
                </div>
                <div class="wls-page-actions">
                    <a href="updates.php?lang=<?= wls_e($lang) ?>" class="wls-badge wls-badge-neutral wls-tabular" style="text-decoration:none;" title="<?= $isTr ? 'Güncelleme Merkezini Aç' : 'Open Update Center' ?>">
                        <i class="fas fa-cloud-download-alt" style="margin-right:4px;opacity:0.75;"></i>WLS v<?= wls_e(WLS_MODULE_VERSION) ?>
                    </a>
                    <button type="submit" class="wls-btn wls-btn-primary" id="btnTopSave">
                        <i class="fas fa-check"></i> <?= $isTr ? 'Ayarları Kaydet' : 'Save Settings' ?>
                    </button>
                </div>
            </div>

            <?php if ($message): ?>
            <div class="wls-alert wls-alert-<?= wls_e($messageType) ?>">
                <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
                <span><?= wls_e($message) ?></span>
            </div>
            <?php endif; ?>

            <div class="wls-settings-shell">
                <!-- Left Sticky Category Rail -->
                <aside class="wls-settings-rail" aria-label="Settings Categories">
                    <div class="wls-settings-search">
                        <i class="fas fa-search"></i>
                        <input type="text" id="wlsSettingsSearch"
                               placeholder="<?= $isTr ? 'Ayar ara (kupon, kur, slack...)' : 'Search settings (coupon, FX, slack...)' ?>"
                               oninput="filterSettingsRows(this.value)">
                    </div>

                    <div class="wls-settings-nav" role="tablist">
                        <button type="button" role="tab" aria-selected="<?= $activeTab === 'orders' ? 'true' : 'false' ?>" class="wls-settings-nav-btn <?= $activeTab === 'orders' ? 'active' : '' ?>" data-tab="orders" onclick="switchSettingsTab('orders')">
                            <span class="wls-settings-nav-left"><i class="fas fa-shopping-bag"></i><span><?= $isTr ? 'Sipariş & Kurulum' : 'Orders & Provisioning' ?></span></span>
                            <span class="wls-settings-nav-meta wls-tabular"><?= number_format($currentMargin, 0) ?>%</span>
                        </button>

                        <button type="button" role="tab" aria-selected="<?= $activeTab === 'finance' ? 'true' : 'false' ?>" class="wls-settings-nav-btn <?= $activeTab === 'finance' ? 'active' : '' ?>" data-tab="finance" onclick="switchSettingsTab('finance')">
                            <span class="wls-settings-nav-left"><i class="fas fa-coins"></i><span><?= $isTr ? 'Finans & Kur Koruması' : 'Billing & FX Guard' ?></span></span>
                            <span class="wls-settings-nav-meta"><?= $currentAutoRenewOnPaid ? ($isTr ? 'Oto' : 'Auto') : ($isTr ? 'Güvenli' : 'Safe') ?></span>
                        </button>

                        <button type="button" role="tab" aria-selected="<?= $activeTab === 'operations' ? 'true' : 'false' ?>" class="wls-settings-nav-btn <?= $activeTab === 'operations' ? 'active' : '' ?>" data-tab="operations" onclick="switchSettingsTab('operations')">
                            <span class="wls-settings-nav-left"><i class="fas fa-route"></i><span><?= $isTr ? 'Destek & İptal Akışı' : 'Support & Cancellations' ?></span></span>
                            <span class="wls-settings-nav-meta"><?= wls_e(ucfirst($currentCancelForwardMode)) ?></span>
                        </button>

                        <button type="button" role="tab" aria-selected="<?= $activeTab === 'permissions' ? 'true' : 'false' ?>" class="wls-settings-nav-btn <?= $activeTab === 'permissions' ? 'active' : '' ?>" data-tab="permissions" onclick="switchSettingsTab('permissions')">
                            <span class="wls-settings-nav-left"><i class="fas fa-user-shield"></i><span><?= $isTr ? 'Müşteri Yetkileri' : 'Client Permissions' ?></span></span>
                            <span class="wls-settings-nav-meta wls-tabular" id="navPermCount"><?= $enabledPermsCount ?>/<?= $totalPermsCount ?></span>
                        </button>

                        <button type="button" role="tab" aria-selected="<?= $activeTab === 'alerts' ? 'true' : 'false' ?>" class="wls-settings-nav-btn <?= $activeTab === 'alerts' ? 'active' : '' ?>" data-tab="alerts" onclick="switchSettingsTab('alerts')">
                            <span class="wls-settings-nav-left"><i class="fas fa-bell"></i><span><?= $isTr ? 'Anlık Bildirimler' : 'Alert Channels' ?></span></span>
                            <span class="wls-settings-nav-meta" id="navAlertMeta"><?= !empty($notifierCfg['enabled']) ? ($configuredChannels . ' ' . ($isTr ? 'kanal' : 'ch')) : $lblOff ?></span>
                        </button>

                        <button type="button" role="tab" aria-selected="<?= $activeTab === 'brand' ? 'true' : 'false' ?>" class="wls-settings-nav-btn <?= $activeTab === 'brand' ? 'active' : '' ?>" data-tab="brand" onclick="switchSettingsTab('brand')">
                            <span class="wls-settings-nav-left"><i class="fas fa-terminal"></i><span><?= $isTr ? 'Marka & Sistem' : 'Brand & System' ?></span></span>
                            <span class="wls-settings-nav-meta"><?= $currentConsoleCustomDomain !== '' ? 'CNAME' : 'Std' ?></span>
                        </button>
                    </div>

                    <div class="wls-rail-helper">
                        <strong><i class="fas fa-compass" style="color:var(--wls-accent-text);"></i> <?= $isTr ? 'Nasıl Kullanılır?' : 'How It Works' ?></strong>
                        <?= $isTr
                            ? 'Sol menüden bir kategori seçin. Her ayarın altında ne işe yaradığı ve ne zaman seçilmesi gerektiği örnekli olarak açıklanır. Tüm sekmeler tek tıkla birlikte kaydedilir.'
                            : 'Pick a category above. Every setting includes a plain-language guide explaining when to enable it. All tabs save together in one click.' ?>
                    </div>
                </aside>

                <!-- Right Focused Corporate Settings Canvas -->
                <div class="wls-settings-canvas">
                    <!-- Quick Setup Helper Bar -->
                    <div class="wls-preset-bar" id="wlsPresetBar">
                        <div class="wls-preset-lead">
                            <div class="wls-preset-icon"><i class="fas fa-magic"></i></div>
                            <div>
                                <h3><?= $isTr ? 'Hızlı Kurulum Profilleri (Rehber)' : 'Quick-Start Configuration Profiles' ?></h3>
                                <p><?= $isTr ? 'Hangisini seçeceğinizden emin değilseniz hazır profili uygulayın; kaydetmeden önce inceleyebilirsiniz.' : 'Not sure what to pick? Apply a recommended profile and review changes before saving.' ?></p>
                            </div>
                        </div>
                        <div class="wls-preset-actions">
                            <button type="button" class="wls-btn wls-btn-secondary wls-btn-sm" onclick="applySettingsPreset('safe')">
                                <i class="fas fa-shield-alt" style="color:var(--wls-emerald);"></i> <?= $isTr ? 'Güvenli Başlangıç (Önerilen)' : 'Safe Starter (Recommended)' ?>
                            </button>
                            <button type="button" class="wls-btn wls-btn-secondary wls-btn-sm" onclick="applySettingsPreset('auto')">
                                <i class="fas fa-bolt" style="color:var(--wls-accent-text);"></i> <?= $isTr ? 'Tam Otomatik Bayi' : 'Full Autopilot' ?>
                            </button>
                            <button type="button" class="wls-btn wls-btn-secondary wls-btn-sm" onclick="applySettingsPreset('managed')">
                                <i class="fas fa-lock" style="color:var(--wls-amber);"></i> <?= $isTr ? 'Managed VPS' : 'Managed VPS' ?>
                            </button>
                        </div>
                    </div>

                    <div id="wlsSearchNotice" class="wls-alert wls-alert-info" style="display:none;margin-bottom:0;">
                        <i class="fas fa-filter"></i>
                        <span id="wlsSearchNoticeText"></span>
                    </div>

                    <!-- =========================================================
                         TAB 1: ORDERS & PROVISIONING
                         ========================================================= -->
                    <section class="wls-settings-section" data-section="orders" <?= $activeTab === 'orders' ? '' : 'hidden' ?>>
                        <div class="wls-section-banner">
                            <div class="wls-section-banner-left">
                                <div class="wls-section-icon"><i class="fas fa-shopping-bag"></i></div>
                                <div>
                                    <h2><?= $isTr ? 'Sipariş & Kurulum Politikaları' : 'Orders & Provisioning Policies' ?></h2>
                                    <p><?= $isTr ? 'Yeni müşteri siparişleri WLS API\'ye iletilirken kullanılacak fiyat marjı, kupon davranışı ve kurulum takip süresi.' : 'Control default catalog margin, wholesale promo code safety, and provisioning delay monitoring.' ?></p>
                                </div>
                            </div>
                            <span class="wls-badge wls-badge-info"><?= $isTr ? '1 / 6' : '1 / 6' ?></span>
                        </div>

                        <!-- Row: Default Profit Margin -->
                        <div class="wls-setting-row" data-search="marj kar profit margin fiyat price">
                            <div>
                                <div class="wls-setting-title-line">
                                    <span class="wls-setting-title"><?= $isTr ? 'Varsayılan Kâr Marjı' : 'Default Profit Margin' ?></span>
                                    <span class="wls-badge wls-badge-success"><?= $isTr ? 'Önerilen: %20 - %35' : 'Recommended: 20% - 35%' ?></span>
                                </div>
                                <p class="wls-setting-desc"><?= $isTr ? 'Ürün & Lokasyon sayfasından yeni sunucu paketi içe aktarırken maliyetin üzerine otomatik eklenecek varsayılan kâr oranı.' : 'Default markup pre-filled when importing new server plans from Products Manager.' ?></p>
                                <div class="wls-helper-callout safe">
                                    <i class="fas fa-lightbulb"></i>
                                    <span><?= $isTr ? 'Örnek: Toptan maliyeti $10 olan bir pakette %25 marj seçiliyse WHMCS satış fiyatı otomatik $12.50 olarak hesaplanır. Mevcut ürünleriniz bu ayardan etkilenmez.' : 'Example: A $10 wholesale plan with 25% margin imports at $12.50. Existing products are not changed.' ?></span>
                                </div>
                            </div>
                            <div class="wls-setting-control wls-setting-control-full">
                                <div class="wls-input-unit">
                                    <input type="number" id="default_margin" name="default_margin" value="<?= wls_e((string) $currentMargin) ?>" min="0" max="500" step="0.1">
                                    <span class="wls-input-unit-tag">%</span>
                                </div>
                            </div>
                        </div>

                        <!-- Row: Global Promo Code -->
                        <div class="wls-setting-row" data-search="promo kupon indirim coupon code">
                            <div>
                                <div class="wls-setting-title-line">
                                    <span class="wls-setting-title"><?= $isTr ? 'Global Bayi Promosyon Kodu' : 'Global Reseller Promo Code' ?></span>
                                    <span class="wls-badge wls-badge-neutral"><?= $isTr ? 'Opsiyonel' : 'Optional' ?></span>
                                </div>
                                <p class="wls-setting-desc"><?= $isTr ? 'WLS tarafından size tanımlanmış özel bir bayi indirim kodunuz varsa buraya yazın; tüm yeni siparişlere otomatik eklenir.' : 'If you have a wholesale reseller promo code, enter it here to apply automatically on every new order.' ?></p>
                                <div class="wls-helper-callout">
                                    <i class="fas fa-info-circle"></i>
                                    <span><?= $isTr ? 'İpucu: Belirli bir üründe bu kuponun geçmemesini isterseniz WHMCS Ürün Ayarları > Module Settings kupon alanına NONE yazabilirsiniz. Kodunuz yoksa boş bırakın.' : 'Tip: To opt a single product out, enter NONE in its WHMCS Module Settings promo field. Leave blank if you do not use a coupon.' ?></span>
                                </div>
                            </div>
                            <div class="wls-setting-control wls-setting-control-full">
                                <input type="text" class="wls-input" id="promo_code" name="promo_code" value="<?= wls_e($currentPromoCode) ?>" placeholder="<?= $isTr ? 'Örn: BAYI2026 (boş bırakılabilir)' : 'e.g. RESELLER2026 (optional)' ?>">
                            </div>
                        </div>

                        <!-- Row: Promo Fallback Retry -->
                        <div class="wls-setting-row" data-search="promo kupon fallback retry coupon_not_applicable">
                            <div>
                                <div class="wls-setting-title-line">
                                    <span class="wls-setting-title"><?= $isTr ? 'Kupon Geçersizse Kuponsuz Devam Et' : 'Auto-Retry Without Coupon if Rejected' ?></span>
                                    <span class="wls-badge wls-badge-success"><?= $isTr ? 'Önerilen: Kapalı (Güvenli)' : 'Recommended: Off (Safe)' ?></span>
                                </div>
                                <p class="wls-setting-desc"><?= $isTr ? 'WLS API kuponu reddederse (örn. coupon_not_applicable_1) siparişi normal fiyattan otomatik yeniden gönderir.' : 'If the portal rejects your promo code, automatically retries the order at standard wholesale price.' ?></p>
                                <div class="wls-helper-callout warn">
                                    <i class="fas fa-shield-alt"></i>
                                    <span><?= $isTr ? 'Ne zaman seçmeli? Kâr marjınızı korumak için KAPALI tutmanız önerilir (sipariş durur ve net hata görürsünüz). Müşteri kurulumu asla beklemesin istiyorsanız AÇIK yapın.' : 'Keep OFF to protect your margin if a coupon expires. Turn ON only if instant provisioning matters more than discount enforcement.' ?></span>
                                </div>
                            </div>
                            <div class="wls-setting-control">
                                <label class="wls-control-state-label">
                                    <span data-switch-label="promo_fallback_retry"><?= $currentPromoFallback ? $lblOn : $lblOff ?></span>
                                    <span class="wls-switch">
                                        <input type="checkbox" id="promo_fallback_retry" name="promo_fallback_retry" value="1" <?= $currentPromoFallback ? 'checked' : '' ?>>
                                        <span class="wls-switch-track"></span>
                                    </span>
                                </label>
                            </div>
                        </div>

                        <!-- Row: Provisioning Alert Hours -->
                        <div class="wls-setting-row" data-search="aktivasyon kurulum provisioning alert saat delay">
                            <div>
                                <div class="wls-setting-title-line">
                                    <span class="wls-setting-title"><?= $isTr ? 'Kurulum Gecikme Uyarı Eşiği' : 'Provisioning Delay Alert Threshold' ?></span>
                                    <span class="wls-badge wls-badge-neutral"><?= $isTr ? 'Varsayılan: 24 Saat' : 'Default: 24 Hours' ?></span>
                                </div>
                                <p class="wls-setting-desc"><?= $isTr ? 'Bir sipariş bu süreden uzun süre "kurulumda" kalırsa yöneticiye tek seferlik gecikme uyarısı gönderilir.' : 'Sends a one-time admin delay alert if an order stays in provisioning longer than this threshold.' ?></p>
                                <div class="wls-helper-callout">
                                    <i class="fas fa-clock"></i>
                                    <span><?= $isTr ? 'Akıllı takip: İlk 30 dk her cron, 30 dk–6 sa arası 5 dk\'da bir, sonrası 15 dk\'da bir kontrol edilir. Çoğu bayi için 6–24 saat idealdir.' : 'Smart backoff checks every cron for 30m, every 5m up to 6h, then every 15m. 6–24 hours works well for most resellers.' ?></span>
                                </div>
                            </div>
                            <div class="wls-setting-control wls-setting-control-full">
                                <div class="wls-input-unit">
                                    <input type="number" id="provisioning_alert_hours" name="provisioning_alert_hours" value="<?= (int) $currentProvisioningAlertHours ?>" min="1" max="168" step="1">
                                    <span class="wls-input-unit-tag"><?= $isTr ? 'Saat' : 'Hours' ?></span>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- =========================================================
                         TAB 2: FINANCE, AUTO-RENEW & FX GUARD
                         ========================================================= -->
                    <section class="wls-settings-section" data-section="finance" <?= $activeTab === 'finance' ? '' : 'hidden' ?>>
                        <div class="wls-section-banner">
                            <div class="wls-section-banner-left">
                                <div class="wls-section-icon"><i class="fas fa-coins"></i></div>
                                <div>
                                    <h2><?= $isTr ? 'Finans, Otomatik Yenileme & Kur (FX) Koruması' : 'Billing, Auto-Renewal & FX Margin Guard' ?></h2>
                                    <p><?= $isTr ? 'Bayi cüzdan bakiyenizi koruyun, ödenen müşteri yenilemelerini otomatikleştirin ve döviz kuru dalgalanmalarında zararına satışı önleyin.' : 'Protect reseller wallet liquidity, automate paid renewal settlement, and shield margins from currency drift.' ?></p>
                                </div>
                            </div>
                            <span class="wls-badge wls-badge-info"><?= $isTr ? '2 / 6' : '2 / 6' ?></span>
                        </div>

                        <!-- Row: Low Balance Threshold -->
                        <div class="wls-setting-row" data-search="bakiye dusuk cuzdan low balance threshold usd">
                            <div>
                                <div class="wls-setting-title-line">
                                    <span class="wls-setting-title"><?= $isTr ? 'Düşük Bakiye Uyarı Eşiği' : 'Low Wallet Balance Alert Threshold' ?></span>
                                    <span class="wls-badge wls-badge-success"><?= $isTr ? 'Önerilen: $25 - $100' : 'Recommended: $25 - $100' ?></span>
                                </div>
                                <p class="wls-setting-desc"><?= $isTr ? 'WLS bayi cüzdanınız bu tutarın altına indiğinde Dashboard\'da kırmızı uyarı çıkar ve yöneticiye + bildirim kanallarına uyarı gider.' : 'Triggers a Dashboard banner and alerts admins/channels whenever your WLS wallet drops below this figure.' ?></p>
                                <div class="wls-helper-callout safe">
                                    <i class="fas fa-wallet"></i>
                                    <span><?= $isTr ? 'Öneri: 7 günlük ortalama sipariş/yenileme tutarınızın biraz üstüne ayarlayın. 0 yazarsanız uyarı kapatılır.' : 'Tip: Set slightly above your typical 7-day renewal volume. Enter 0 to disable.' ?></span>
                                </div>
                            </div>
                            <div class="wls-setting-control wls-setting-control-full">
                                <div class="wls-input-unit">
                                    <input type="number" id="low_balance_threshold" name="low_balance_threshold" value="<?= wls_e((string) $currentLowBalanceThreshold) ?>" min="0" max="100000" step="0.01">
                                    <span class="wls-input-unit-tag">USD</span>
                                </div>
                            </div>
                        </div>

                        <!-- Row: Closed-Loop Auto Renewal -->
                        <div class="wls-setting-row" data-search="otomatik yenileme auto renew fatura invoice paid kredi">
                            <div>
                                <div class="wls-setting-title-line">
                                    <span class="wls-setting-title"><?= $isTr ? 'Kapalı Döngü Otomatik Yenileme' : 'Closed-Loop Auto-Renewal on Invoice Paid' ?></span>
                                    <span class="wls-badge wls-badge-info"><?= $isTr ? 'Otomasyon' : 'Automation' ?></span>
                                </div>
                                <p class="wls-setting-desc"><?= $isTr ? 'Müşteriniz WHMCS yenileme faturasını ödediği anda WLS tarafında otomatik yenileme oluşturur ve krediyle anında kapatır.' : 'Automatically submits /renew on WLS and applies wallet credit when a client pays their WHMCS renewal invoice.' ?></p>
                                <div class="wls-helper-callout">
                                    <i class="fas fa-sync-alt"></i>
                                    <span><?= $isTr ? 'Güvenlik garantisi: İlk sipariş faturalarını atlar, aynı faturayı asla 2 kez yenilemez ve aşağıdaki USD tavanını aşan tutarlarda kredi çekmez.' : 'Safety built in: Skips initial orders, strictly idempotent per invoice, and never auto-pays above your credit cap below.' ?></span>
                                </div>
                            </div>
                            <div class="wls-setting-control">
                                <label class="wls-control-state-label">
                                    <span data-switch-label="auto_renew_on_paid"><?= $currentAutoRenewOnPaid ? $lblOn : $lblOff ?></span>
                                    <span class="wls-switch">
                                        <input type="checkbox" id="auto_renew_on_paid" name="auto_renew_on_paid" value="1" <?= $currentAutoRenewOnPaid ? 'checked' : '' ?>>
                                        <span class="wls-switch-track"></span>
                                    </span>
                                </label>
                            </div>
                        </div>

                        <!-- Row: Auto Credit Settlement Cap -->
                        <div class="wls-setting-row" data-search="kredi tavan limit credit cap auto renew">
                            <div>
                                <div class="wls-setting-title-line">
                                    <span class="wls-setting-title"><?= $isTr ? 'Otomatik Kredi Ödeme Tavanı' : 'Auto Credit Settlement Cap' ?></span>
                                    <span class="wls-badge wls-badge-neutral"><?= $isTr ? 'Güvenlik Limiti' : 'Safety Cap' ?></span>
                                </div>
                                <p class="wls-setting-desc"><?= $isTr ? 'Otomatik yenilemede cüzdanınızdan tek seferde ödenebilecek maksimum WLS fatura tutarı.' : 'Maximum single WLS renewal invoice amount allowed to be settled automatically from wallet credit.' ?></p>
                                <div class="wls-helper-callout">
                                    <i class="fas fa-lock"></i>
                                    <span><?= $isTr ? 'Örnek: $100 girerseniz $100 altındaki yenilemeler anında ödenir; yıllık yüksek tutarlı bir fatura gelirse sizin manuel onayınızı bekler. 0 = kredi çekmez, sadece yenileme açar.' : 'Example: At $100, routine monthly renewals settle automatically while large annual bills wait for manual review. 0 = never auto-deduct credit.' ?></span>
                                </div>
                            </div>
                            <div class="wls-setting-control wls-setting-control-full">
                                <div class="wls-input-unit">
                                    <input type="number" id="auto_apply_credit_cap" name="auto_apply_credit_cap" value="<?= wls_e((string) $currentAutoApplyCreditCap) ?>" min="0" max="100000" step="1">
                                    <span class="wls-input-unit-tag">USD</span>
                                </div>
                            </div>
                        </div>

                        <!-- Row: FX Drift Action Mode (3 Visual Decision Cards!) -->
                        <div class="wls-setting-row wls-setting-row-stack" data-search="kur doviz fx drift reprice fiyat guncelleme">
                            <div>
                                <div class="wls-setting-title-line">
                                    <span class="wls-setting-title"><?= $isTr ? 'Döviz Kuru Sapması (FX Drift) Davranışı' : 'Currency Exchange (FX) Drift Action' ?></span>
                                    <span class="wls-badge wls-badge-success"><?= $isTr ? 'Önerilen: Sadece Uyar' : 'Recommended: Notify Only' ?></span>
                                </div>
                                <p class="wls-setting-desc"><?= $isTr ? 'WHMCS\'teki döviz kurları (örn. TRY/EUR) USD karşısında sert değiştiğinde sistemin nasıl tepki vereceğini seçin.' : 'Choose how daily cron responds when WHMCS currency rates shift significantly against USD wholesale costs.' ?></p>
                            </div>

                            <div class="wls-choice-grid" data-radio-group="fx_auto_reprice_mode">
                                <label class="wls-choice-card <?= $currentFxAutoRepriceMode === 'notify' ? 'selected' : '' ?>">
                                    <input type="radio" name="fx_auto_reprice_mode" value="notify" <?= $currentFxAutoRepriceMode === 'notify' ? 'checked' : '' ?>>
                                    <div class="wls-choice-head">
                                        <span class="wls-choice-title"><i class="fas fa-bell"></i> <?= $isTr ? 'Sadece Uyar' : 'Notify Only' ?></span>
                                        <span class="wls-choice-radio-dot"></span>
                                    </div>
                                    <div class="wls-choice-desc"><?= $isTr ? 'Kur sapması eşiği aşılınca size bildirim gönderir; mağaza fiyatlarınıza dokunmaz.' : 'Alerts you when rates drift past threshold without touching your store prices.' ?></div>
                                    <span class="wls-choice-tag wls-badge-success"><?= $isTr ? 'Önerilen / Güvenli' : 'Recommended' ?></span>
                                </label>

                                <label class="wls-choice-card <?= $currentFxAutoRepriceMode === 'auto' ? 'selected' : '' ?>">
                                    <input type="radio" name="fx_auto_reprice_mode" value="auto" <?= $currentFxAutoRepriceMode === 'auto' ? 'checked' : '' ?>>
                                    <div class="wls-choice-head">
                                        <span class="wls-choice-title"><i class="fas fa-magic"></i> <?= $isTr ? 'Otomatik Güncelle' : 'Auto-Reprice (.99)' ?></span>
                                        <span class="wls-choice-radio-dot"></span>
                                    </div>
                                    <div class="wls-choice-desc"><?= $isTr ? 'Kayma olduğunda ilgili para birimindeki fiyatları otomatik yeni kura göre .99 yuvarlar.' : 'Automatically recalculates drifted non-base currency prices with clean .99 rounding.' ?></div>
                                    <span class="wls-choice-tag wls-badge-info"><?= $isTr ? 'Kurumsal Otomasyon' : 'Autopilot' ?></span>
                                </label>

                                <label class="wls-choice-card <?= $currentFxAutoRepriceMode === 'disabled' ? 'selected' : '' ?>">
                                    <input type="radio" name="fx_auto_reprice_mode" value="disabled" <?= $currentFxAutoRepriceMode === 'disabled' ? 'checked' : '' ?>>
                                    <div class="wls-choice-head">
                                        <span class="wls-choice-title"><i class="fas fa-pause-circle"></i> <?= $isTr ? 'Kapalı' : 'Disabled' ?></span>
                                        <span class="wls-choice-radio-dot"></span>
                                    </div>
                                    <div class="wls-choice-desc"><?= $isTr ? 'Döviz kuru takibi yapmaz. Sadece USD ile satış yapıyorsanız bunu seçebilirsiniz.' : 'Turns off FX drift checks. Ideal if you only bill customers in USD.' ?></div>
                                    <span class="wls-choice-tag wls-badge-neutral"><?= $isTr ? 'Sadece USD' : 'USD Only' ?></span>
                                </label>
                            </div>
                        </div>

                        <!-- Row: FX Drift Threshold & Floor Margin -->
                        <div class="wls-setting-row" data-search="kur sapma esik taban marj fx threshold floor margin">
                            <div>
                                <div class="wls-setting-title-line">
                                    <span class="wls-setting-title"><?= $isTr ? 'Kur Sapma Eşiği & Taban Kâr Marjı' : 'FX Drift Threshold & Floor Margin' ?></span>
                                </div>
                                <p class="wls-setting-desc"><?= $isTr ? 'Günlük cron, kur değişimi soldaki % değerini aştığında tetiklenir; sağdaki değer koruyacağınız minimum marj hedefidir.' : 'Daily cron triggers when exchange rates move beyond the threshold %; floor margin sets your minimum profit target.' ?></p>
                                <div class="wls-helper-callout">
                                    <i class="fas fa-chart-line"></i>
                                    <span><?= $isTr ? 'Örnek: Eşik %3 iken USD kuru 35 TL\'den 36.10 TL\'ye çıkarsa sistem hemen uyarır.' : 'Example: At 3% threshold, a 3%+ currency swing immediately raises an alert or triggers reprice.' ?></span>
                                </div>
                            </div>
                            <div class="wls-setting-control wls-setting-control-full">
                                <div class="wls-grid-2" style="gap:10px;">
                                    <div>
                                        <label for="fx_drift_alert_pct" style="display:block;font-size:0.74rem;font-weight:600;color:var(--wls-text-muted);margin-bottom:5px;"><?= $isTr ? 'Sapma Eşiği' : 'Drift Trigger' ?></label>
                                        <div class="wls-input-unit">
                                            <input type="number" id="fx_drift_alert_pct" name="fx_drift_alert_pct" value="<?= wls_e((string) $currentFxDriftAlertPct) ?>" min="0" max="50" step="0.5">
                                            <span class="wls-input-unit-tag">%</span>
                                        </div>
                                    </div>
                                    <div>
                                        <label for="fx_floor_margin" style="display:block;font-size:0.74rem;font-weight:600;color:var(--wls-text-muted);margin-bottom:5px;"><?= $isTr ? 'Taban Marj' : 'Floor Margin' ?></label>
                                        <div class="wls-input-unit">
                                            <input type="number" id="fx_floor_margin" name="fx_floor_margin" value="<?= wls_e((string) $currentFxFloorMargin) ?>" min="0" max="200" step="1">
                                            <span class="wls-input-unit-tag">%</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Row: Catalog Spec & Description Sync Mode -->
                        <div class="wls-setting-row wls-setting-row-stack" data-search="katalog urun aciklama donanim trafik spec description sync">
                            <div>
                                <div class="wls-setting-title-line">
                                    <span class="wls-setting-title"><?= $isTr ? 'Katalog Özellik & Trafik Kotası Takibi' : 'Catalog Spec & Traffic Quota Sync' ?></span>
                                    <span class="wls-badge wls-badge-success"><?= $isTr ? 'Önerilen: Sadece Bildir' : 'Recommended: Notify Only' ?></span>
                                </div>
                                <p class="wls-setting-desc"><?= $isTr ? 'WLS paketlerinde trafik kotası, CPU, RAM, disk veya port gibi özellikler değiştiğinde günlük kontrolün nasıl davranacağını belirleyin.' : 'Choose how daily cron reacts when upstream WLS packages change traffic quotas, CPU, RAM, disk, or port specs.' ?></p>
                            </div>
                            <div class="wls-choice-grid" data-radio-group="catalog_spec_sync_mode">
                                <label class="wls-choice-card <?= $currentCatalogSpecSyncMode === 'notify' ? 'selected' : '' ?>">
                                    <input type="radio" name="catalog_spec_sync_mode" value="notify" <?= $currentCatalogSpecSyncMode === 'notify' ? 'checked' : '' ?>>
                                    <div class="wls-choice-head">
                                        <span class="wls-choice-title"><i class="fas fa-bell"></i> <?= $isTr ? 'Sadece Bildir' : 'Notify Only' ?></span>
                                        <span class="wls-choice-radio-dot"></span>
                                    </div>
                                    <div class="wls-choice-desc"><?= $isTr ? 'Değişiklik algılanınca bildirim gönderir ve Ürün & Lokasyon ekranında fark rozeti açar; özel metninize dokunmaz.' : 'Sends an alert and flags changed products in Products & Locations without overwriting your custom copy.' ?></div>
                                    <span class="wls-choice-tag wls-badge-success"><?= $isTr ? 'Önerilen / Güvenli' : 'Recommended' ?></span>
                                </label>

                                <label class="wls-choice-card <?= $currentCatalogSpecSyncMode === 'marker' ? 'selected' : '' ?>">
                                    <input type="radio" name="catalog_spec_sync_mode" value="marker" <?= $currentCatalogSpecSyncMode === 'marker' ? 'checked' : '' ?>>
                                    <div class="wls-choice-head">
                                        <span class="wls-choice-title"><i class="fas fa-shield-alt"></i> <?= $isTr ? 'Yalnız İşaretli Bloğu Güncelle' : 'Auto-Update Marker Block' ?></span>
                                        <span class="wls-choice-radio-dot"></span>
                                    </div>
                                    <div class="wls-choice-desc"><?= $isTr ? 'Yalnız &lt;!-- wls:specs --&gt; etiketleri arasındaki donanım bloğunu yeniler; işaret olmayan ürünlerde sadece bildirir.' : 'Auto-updates only text inside &lt;!-- wls:specs --&gt; markers; unmarked products remain notify-only.' ?></div>
                                    <span class="wls-choice-tag wls-badge-info"><?= $isTr ? 'Korumalı Otomasyon' : 'Safe Autopilot' ?></span>
                                </label>

                                <label class="wls-choice-card <?= $currentCatalogSpecSyncMode === 'disabled' ? 'selected' : '' ?>">
                                    <input type="radio" name="catalog_spec_sync_mode" value="disabled" <?= $currentCatalogSpecSyncMode === 'disabled' ? 'checked' : '' ?>>
                                    <div class="wls-choice-head">
                                        <span class="wls-choice-title"><i class="fas fa-pause-circle"></i> <?= $isTr ? 'Kapalı' : 'Disabled' ?></span>
                                        <span class="wls-choice-radio-dot"></span>
                                    </div>
                                    <div class="wls-choice-desc"><?= $isTr ? 'Günlük donanım/açıklama değişiklik kontrolünü devre dışı bırakır.' : 'Disables daily upstream spec and description checks.' ?></div>
                                    <span class="wls-choice-tag wls-badge-neutral"><?= $isTr ? 'Manuel' : 'Manual' ?></span>
                                </label>
                            </div>
                        </div>
                    </section>

                    <!-- =========================================================
                         TAB 3: SUPPORT & CANCELLATIONS
                         ========================================================= -->
                    <section class="wls-settings-section" data-section="operations" <?= $activeTab === 'operations' ? '' : 'hidden' ?>>
                        <div class="wls-section-banner">
                            <div class="wls-section-banner-left">
                                <div class="wls-section-icon"><i class="fas fa-route"></i></div>
                                <div>
                                    <h2><?= $isTr ? 'Destek Talebi & İptal İletim Akışları' : 'Support Ticket & Cancellation Workflows' ?></h2>
                                    <p><?= $isTr ? 'Müşterilerinizin WHMCS üzerinden açtığı iptal ve destek taleplerinin WLS ekibine nasıl ve ne zaman aktarılacağını belirleyin.' : 'Decide whether client cancellations and support tickets stay in WHMCS, queue for review, or forward automatically.' ?></p>
                                </div>
                            </div>
                            <span class="wls-badge wls-badge-info"><?= $isTr ? '3 / 6' : '3 / 6' ?></span>
                        </div>

                        <!-- Row: Cancellation Forwarding Mode (3 Visual Decision Cards!) -->
                        <div class="wls-setting-row wls-setting-row-stack" data-search="iptal cancel forward mode manuel onay otomatik">
                            <div>
                                <div class="wls-setting-title-line">
                                    <span class="wls-setting-title"><?= $isTr ? 'Müşteri İptal Talebi İletim Modu' : 'Client Cancellation Forwarding Mode' ?></span>
                                    <span class="wls-badge wls-badge-success"><?= $isTr ? 'Önerilen: Manuel Onay' : 'Recommended: Manual Approval' ?></span>
                                </div>
                                <p class="wls-setting-desc"><?= $isTr ? 'Bir müşteri WHMCS\'te iptal talebi oluşturduğunda WLS tarafındaki sunucu iptalinin nasıl yönetileceğini seçin.' : 'Controls what happens on WLS when a customer submits a WHMCS cancellation request.' ?></p>
                            </div>

                            <div class="wls-choice-grid" data-radio-group="cancel_forward_mode">
                                <label class="wls-choice-card <?= $currentCancelForwardMode === 'manual' ? 'selected' : '' ?>">
                                    <input type="radio" name="cancel_forward_mode" value="manual" <?= $currentCancelForwardMode === 'manual' ? 'checked' : '' ?>>
                                    <div class="wls-choice-head">
                                        <span class="wls-choice-title"><i class="fas fa-user-check"></i> <?= $isTr ? 'Manuel Onay' : 'Manual Approval' ?></span>
                                        <span class="wls-choice-radio-dot"></span>
                                    </div>
                                    <div class="wls-choice-desc"><?= $isTr ? 'İptal Yönetimi kuyruğuna düşer; siz tek tıkla "WLS\'e Gönder" demeden sunucu iptal edilmez.' : 'Lands in the Cancellations queue; nothing cancels on WLS until you click Approve.' ?></div>
                                    <span class="wls-choice-tag wls-badge-success"><?= $isTr ? 'Önerilen / En Güvenli' : 'Recommended' ?></span>
                                </label>

                                <label class="wls-choice-card <?= $currentCancelForwardMode === 'auto' ? 'selected' : '' ?>">
                                    <input type="radio" name="cancel_forward_mode" value="auto" <?= $currentCancelForwardMode === 'auto' ? 'checked' : '' ?>>
                                    <div class="wls-choice-head">
                                        <span class="wls-choice-title"><i class="fas fa-robot"></i> <?= $isTr ? 'Tam Otomatik' : 'Automatic' ?></span>
                                        <span class="wls-choice-radio-dot"></span>
                                    </div>
                                    <div class="wls-choice-desc"><?= $isTr ? 'Cron, müşteri iptalini onay beklemeden doğrudan WLS API\'ye iletir (müşteriyi geri kazanma şansı vermez).' : 'Cron forwards cancellation requests straight to WLS without waiting for admin review.' ?></div>
                                    <span class="wls-choice-tag wls-badge-warning"><?= $isTr ? 'Dikkatli Kullanın' : 'No Review Step' ?></span>
                                </label>

                                <label class="wls-choice-card <?= $currentCancelForwardMode === 'disabled' ? 'selected' : '' ?>">
                                    <input type="radio" name="cancel_forward_mode" value="disabled" <?= $currentCancelForwardMode === 'disabled' ? 'checked' : '' ?>>
                                    <div class="wls-choice-head">
                                        <span class="wls-choice-title"><i class="fas fa-ban"></i> <?= $isTr ? 'Kapalı (Sadece WHMCS)' : 'Disabled (WHMCS Only)' ?></span>
                                        <span class="wls-choice-radio-dot"></span>
                                    </div>
                                    <div class="wls-choice-desc"><?= $isTr ? 'İptaller WLS\'e hiç gönderilmez. Sunucuyu başka bir müşteriye devrediyorsanız bunu seçin.' : 'Never sends cancellations to WLS. Useful if you reassign servers internally.' ?></div>
                                    <span class="wls-choice-tag wls-badge-neutral"><?= $isTr ? 'İzole' : 'Isolated' ?></span>
                                </label>
                            </div>
                        </div>

                        <!-- Row: Auto-Forward Tickets -->
                        <div class="wls-setting-row" data-search="ticket bilet destek oto otomatik ilet noc">
                            <div>
                                <div class="wls-setting-title-line">
                                    <span class="wls-setting-title"><?= $isTr ? 'Müşteri Destek Biletlerini WLS\'e Otomatik İlet' : 'Auto-Forward Client Tickets to WLS' ?></span>
                                    <span class="wls-badge wls-badge-neutral"><?= $isTr ? 'Varsayılan: Kapalı' : 'Default: Off' ?></span>
                                </div>
                                <p class="wls-setting-desc"><?= $isTr ? 'Açıldığında, aktif bir WLS hizmeti seçilerek açılan müşteri biletleri cron ile WLS NOC\'a iletilir ve yanıtlar sadece adminlere görünen WHMCS Özel Notu olarak geri gelir.' : 'Forwards client tickets linked to an active WLS service to WLS NOC via cron, syncing staff replies back as private WHMCS Admin Notes.' ?></p>
                                <div class="wls-helper-callout safe">
                                    <i class="fas fa-user-secret"></i>
                                    <span><?= $isTr ? 'White-Label Koruması: WLS teknik ekibinin yanıtı müşteriye asla direkt gitmez; WHMCS ticket içinde sarı Admin Notu olarak düşer, siz kendi markanızla yanıt verirsiniz.' : '100% White-Label: Upstream NOC replies are never emailed to your customer; they appear strictly as private Admin Notes.' ?></span>
                                </div>
                            </div>
                            <div class="wls-setting-control">
                                <label class="wls-control-state-label">
                                    <span data-switch-label="auto_forward_tickets"><?= $currentAutoForwardTickets ? $lblOn : $lblOff ?></span>
                                    <span class="wls-switch">
                                        <input type="checkbox" id="auto_forward_tickets" name="auto_forward_tickets" value="1" <?= $currentAutoForwardTickets ? 'checked' : '' ?>>
                                        <span class="wls-switch-track"></span>
                                    </span>
                                </label>
                            </div>
                        </div>

                        <!-- Row: Portal Ticket Department ID -->
                        <div class="wls-setting-row" data-search="departman department id ticket bilet">
                            <div>
                                <div class="wls-setting-title-line">
                                    <span class="wls-setting-title"><?= $isTr ? 'WLS Destek Departman ID' : 'WLS Portal Ticket Department ID' ?></span>
                                    <span class="wls-badge wls-badge-neutral"><?= $isTr ? 'Opsiyonel' : 'Optional' ?></span>
                                </div>
                                <p class="wls-setting-desc"><?= $isTr ? 'Otomatik iletilen destek taleplerinin WLS portalında hangi departmana açılacağını belirler.' : 'Target department ID on the WLS portal for auto-forwarded tickets.' ?></p>
                                <div class="wls-helper-callout">
                                    <i class="fas fa-info-circle"></i>
                                    <span><?= $isTr ? 'Emin değilseniz boş bırakın; sistem otomatik olarak varsayılan teknik destek departmanını (ID: 1) kullanır.' : 'Leave blank to automatically use the default Technical Support department (ID: 1).' ?></span>
                                </div>
                            </div>
                            <div class="wls-setting-control wls-setting-control-full">
                                <input type="text" class="wls-input wls-tabular" id="portal_ticket_dept_id" name="portal_ticket_dept_id" value="<?= wls_e($currentTicketDeptId) ?>" placeholder="1">
                            </div>
                        </div>
                    </section>

                    <!-- =========================================================
                         TAB 4: CLIENT PERMISSIONS POLICY
                         ========================================================= -->
                    <section class="wls-settings-section" data-section="permissions" <?= $activeTab === 'permissions' ? '' : 'hidden' ?>>
                        <div class="wls-section-banner">
                            <div class="wls-section-banner-left">
                                <div class="wls-section-icon"><i class="fas fa-user-shield"></i></div>
                                <div>
                                    <h2><?= $isTr ? 'Müşteri Paneli Yetki Matrisi (Global)' : 'Client Self-Service Permissions (Global)' ?></h2>
                                    <p><?= $isTr ? 'Son kullanıcıların VPS yönetim ekranında hangi butonları görüp çalıştırabileceğini belirleyin. Her kural sunucu tarafında (backend) zorunlu kontrol edilir.' : 'Choose which self-service buttons end-users can see and execute. Every toggle is strictly enforced server-side.' ?></p>
                                </div>
                            </div>
                            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                                <button type="button" class="wls-btn wls-btn-secondary wls-btn-sm" onclick="setAllPerms(true)">
                                    <i class="fas fa-check-double"></i> <?= $isTr ? 'Tümünü Aç (Self-Service)' : 'Allow All' ?>
                                </button>
                                <button type="button" class="wls-btn wls-btn-secondary wls-btn-sm" onclick="setManagedPerms()">
                                    <i class="fas fa-lock"></i> <?= $isTr ? 'Managed VPS Şablonu' : 'Managed Preset' ?>
                                </button>
                            </div>
                        </div>

                        <div style="padding:14px 22px;background:var(--wls-accent-soft);border-bottom:1px solid var(--wls-border);font-size:0.8rem;color:var(--wls-text-secondary);display:flex;align-items:center;gap:10px;">
                            <i class="fas fa-layer-group" style="color:var(--wls-accent-text);"></i>
                            <span><?= $isTr
                                ? 'Sadece belirli bir paket için farklı kural mı istiyorsunuz? Ürün & Lokasyon Yönetimi sayfasında her ürünün yanındaki kalkan (Yetki) butonundan ürün bazlı istisna tanımlayabilirsiniz.'
                                : 'Need different rules for a specific plan? Use the shield icon next to any product in Products Manager to configure per-product overrides.' ?></span>
                        </div>

                        <div class="wls-perm-list">
                            <?php foreach ($permItems as $pk => $pm): ?>
                            <div class="wls-perm-item" data-search="<?= wls_e(strtolower($pk . ' ' . $pm['title'] . ' ' . $pm['desc'])) ?>">
                                <div class="wls-perm-left">
                                    <div class="wls-perm-icon"><i class="fas <?= wls_e($pm['icon']) ?>"></i></div>
                                    <div>
                                        <div class="wls-perm-title">
                                            <span><?= wls_e($pm['title']) ?></span>
                                            <span class="wls-badge <?= wls_e($pm['badge_cls']) ?>"><?= wls_e($pm['badge']) ?></span>
                                        </div>
                                        <div class="wls-perm-desc"><?= wls_e($pm['desc']) ?></div>
                                    </div>
                                </div>
                                <label class="wls-control-state-label">
                                    <span data-switch-label="fp_<?= wls_e($pk) ?>"><?= !empty($globalPolicy[$pk]) ? $lblOn : $lblOff ?></span>
                                    <span class="wls-switch">
                                        <input type="checkbox" class="wls-perm-cb" id="fp_<?= wls_e($pk) ?>" name="fp_<?= wls_e($pk) ?>" value="1" <?= !empty($globalPolicy[$pk]) ? 'checked' : '' ?>>
                                        <span class="wls-switch-track"></span>
                                    </span>
                                </label>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </section>

                    <!-- =========================================================
                         TAB 5: MULTI-CHANNEL REAL-TIME ALERTS
                         ========================================================= -->
                    <section class="wls-settings-section" data-section="alerts" <?= $activeTab === 'alerts' ? '' : 'hidden' ?>>
                        <div class="wls-section-banner">
                            <div class="wls-section-banner-left">
                                <div class="wls-section-icon"><i class="fas fa-bell"></i></div>
                                <div>
                                    <h2><?= $isTr ? 'Anlık Bildirim & Alarm Merkezi' : 'Multi-Channel Real-Time Alert Router' ?></h2>
                                    <p><?= $isTr ? 'Kritik bakiye, iptal, gecikmeli kurulum ve kur sapması olaylarını anında ekibinizin Slack, Discord, Telegram veya özel webhook kanalına gönderin.' : 'Route critical balance, cancellation, delay, FX drift, and NOC reply events instantly to Slack, Discord, Telegram, or HMAC webhooks.' ?></p>
                                </div>
                            </div>
                            <button type="button" class="wls-btn wls-btn-secondary wls-btn-sm" id="btnTestNotifier" onclick="sendNotifierTest()">
                                <i class="fas fa-paper-plane"></i> <?= $isTr ? 'Test Alarmı Gönder' : 'Send Test Alert' ?>
                            </button>
                        </div>

                        <!-- Master Switch -->
                        <div class="wls-setting-row" data-search="alarm bildirim slack discord telegram webhook enable">
                            <div>
                                <div class="wls-setting-title-line">
                                    <span class="wls-setting-title"><?= $isTr ? 'Çok Kanallı Bildirimleri Etkinleştir' : 'Enable Real-Time Alert Router' ?></span>
                                    <span class="wls-badge wls-badge-success"><i class="fas fa-lock" style="margin-right:4px;"></i><?= $isTr ? 'Şifreli Saklanır' : 'Encrypted' ?></span>
                                </div>
                                <p class="wls-setting-desc"><?= $isTr ? 'Açık olduğunda aşağıda yapılandırdığınız kanallara seçtiğiniz olaylar anlık olarak düşer. Kayıtlı webhook/token alanlarını boş bırakırsanız mevcut değeriniz korunur.' : 'Delivers selected events to all configured channels below. Leave password fields blank to keep existing saved secrets.' ?></p>
                            </div>
                            <div class="wls-setting-control">
                                <label class="wls-control-state-label">
                                    <span data-switch-label="ntf_enabled"><?= !empty($notifierCfg['enabled']) ? $lblOn : $lblOff ?></span>
                                    <span class="wls-switch">
                                        <input type="checkbox" id="ntf_enabled" name="ntf_enabled" value="1" <?= !empty($notifierCfg['enabled']) ? 'checked' : '' ?>>
                                        <span class="wls-switch-track"></span>
                                    </span>
                                </label>
                            </div>
                        </div>

                        <!-- 4 Channel Cards -->
                        <div class="wls-setting-row wls-setting-row-stack" data-search="slack discord telegram webhook secret token chat id">
                            <div class="wls-channel-grid">
                                <!-- Slack -->
                                <div class="wls-channel-card">
                                    <div class="wls-channel-head">
                                        <span class="wls-channel-brand"><i class="fab fa-slack"></i> Slack</span>
                                        <span class="wls-badge <?= $notifierCfg['slack_webhook'] !== '' ? 'wls-badge-success' : 'wls-badge-neutral' ?>">
                                            <?= $notifierCfg['slack_webhook'] !== '' ? ($isTr ? 'Kayıtlı' : 'Connected') : ($isTr ? 'Ayarlanmadı' : 'Not Set') ?>
                                        </span>
                                    </div>
                                    <input type="password" class="wls-input" name="ntf_slack" autocomplete="off"
                                           placeholder="<?= $notifierCfg['slack_webhook'] !== '' ? ($isTr ? 'Kayıtlı — değiştirmek için yeni URL yazın' : 'Saved — enter new URL to replace') : 'https://hooks.slack.com/services/...' ?>">
                                    <div style="font-size:0.74rem;color:var(--wls-text-muted);"><?= $isTr ? 'Slack App > Incoming Webhooks adresini yapıştırın.' : 'Paste your Slack Incoming Webhook HTTPS URL.' ?></div>
                                </div>

                                <!-- Discord -->
                                <div class="wls-channel-card">
                                    <div class="wls-channel-head">
                                        <span class="wls-channel-brand"><i class="fab fa-discord"></i> Discord</span>
                                        <span class="wls-badge <?= $notifierCfg['discord_webhook'] !== '' ? 'wls-badge-success' : 'wls-badge-neutral' ?>">
                                            <?= $notifierCfg['discord_webhook'] !== '' ? ($isTr ? 'Kayıtlı' : 'Connected') : ($isTr ? 'Ayarlanmadı' : 'Not Set') ?>
                                        </span>
                                    </div>
                                    <input type="password" class="wls-input" name="ntf_discord" autocomplete="off"
                                           placeholder="<?= $notifierCfg['discord_webhook'] !== '' ? ($isTr ? 'Kayıtlı — değiştirmek için yeni URL yazın' : 'Saved — enter new URL to replace') : 'https://discord.com/api/webhooks/...' ?>">
                                    <div style="font-size:0.74rem;color:var(--wls-text-muted);"><?= $isTr ? 'Kanal Ayarları > Entegrasyonlar > Webhook URL.' : 'Channel Settings > Integrations > Webhook URL.' ?></div>
                                </div>

                                <!-- Telegram -->
                                <div class="wls-channel-card">
                                    <div class="wls-channel-head">
                                        <span class="wls-channel-brand"><i class="fab fa-telegram-plane"></i> Telegram Bot</span>
                                        <span class="wls-badge <?= ($notifierCfg['telegram_bot_token'] !== '' && $notifierCfg['telegram_chat_id'] !== '') ? 'wls-badge-success' : 'wls-badge-neutral' ?>">
                                            <?= ($notifierCfg['telegram_bot_token'] !== '' && $notifierCfg['telegram_chat_id'] !== '') ? ($isTr ? 'Kayıtlı' : 'Connected') : ($isTr ? 'Ayarlanmadı' : 'Not Set') ?>
                                        </span>
                                    </div>
                                    <input type="password" class="wls-input" name="ntf_tg_token" autocomplete="off"
                                           placeholder="<?= $notifierCfg['telegram_bot_token'] !== '' ? ($isTr ? 'Bot Token kayıtlı' : 'Bot Token saved') : 'Bot Token (123456:ABC...)' ?>">
                                    <input type="text" class="wls-input wls-tabular" name="ntf_tg_chat" value="<?= wls_e($notifierCfg['telegram_chat_id']) ?>" placeholder="Chat / Group ID (-1001234567890)">
                                </div>

                                <!-- Custom Webhook -->
                                <div class="wls-channel-card">
                                    <div class="wls-channel-head">
                                        <span class="wls-channel-brand"><i class="fas fa-plug"></i> <?= $isTr ? 'Özel JSON Webhook' : 'Custom JSON Webhook' ?></span>
                                        <span class="wls-badge <?= $notifierCfg['custom_webhook_url'] !== '' ? 'wls-badge-success' : 'wls-badge-neutral' ?>">
                                            <?= $notifierCfg['custom_webhook_url'] !== '' ? ($isTr ? 'Kayıtlı' : 'Connected') : ($isTr ? 'Ayarlanmadı' : 'Not Set') ?>
                                        </span>
                                    </div>
                                    <input type="url" class="wls-input" name="ntf_webhook_url" value="<?= wls_e($notifierCfg['custom_webhook_url']) ?>" placeholder="https://ops.yourdomain.com/wls-hook">
                                    <input type="password" class="wls-input" name="ntf_webhook_secret" autocomplete="off"
                                           placeholder="<?= $notifierCfg['custom_webhook_secret'] !== '' ? ($isTr ? 'HMAC-SHA256 Secret kayıtlı' : 'HMAC-SHA256 Secret saved') : ($isTr ? 'Opsiyonel HMAC-SHA256 imza anahtarı' : 'Optional HMAC-SHA256 signing secret') ?>">
                                </div>
                            </div>
                        </div>

                        <!-- Events Matrix -->
                        <div class="wls-setting-row wls-setting-row-stack" data-search="olay event tetikleyici bakiye iptal kurulum ticket">
                            <div>
                                <div class="wls-setting-title-line">
                                    <span class="wls-setting-title"><?= $isTr ? 'Hangi Olaylarda Bildirim Gönderilsin?' : 'Subscribed Alert Events' ?></span>
                                </div>
                                <p class="wls-setting-desc"><?= $isTr ? 'Gereksiz bildirim kalabalığını önlemek için yalnızca takip etmek istediğiniz olayları aktif bırakın.' : 'Toggle only the operational events your team wants to receive.' ?></p>
                            </div>
                            <div class="wls-event-grid">
                                <?php foreach ($eventLabels as $ek => $ev):
                                    $isChecked = !empty($notifierCfg['events'][$ek]); ?>
                                <label class="wls-event-pill <?= $isChecked ? 'checked' : '' ?>">
                                    <input type="checkbox" name="ntf_ev_<?= wls_e($ek) ?>" value="1" <?= $isChecked ? 'checked' : '' ?> onchange="this.parentNode.classList.toggle('checked', this.checked)">
                                    <i class="fas <?= wls_e($ev['icon']) ?>"></i>
                                    <span><?= wls_e($ev['label']) ?></span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </section>

                    <!-- =========================================================
                         TAB 6: WHITE-LABEL BRANDING & SYSTEM
                         ========================================================= -->
                    <section class="wls-settings-section" data-section="brand" <?= $activeTab === 'brand' ? '' : 'hidden' ?>>
                        <div class="wls-section-banner">
                            <div class="wls-section-banner-left">
                                <div class="wls-section-icon"><i class="fas fa-terminal"></i></div>
                                <div>
                                    <h2><?= $isTr ? 'White-Label Konsol & Geliştirici Ayarları' : 'White-Label Console & System Settings' ?></h2>
                                    <p><?= $isTr ? 'İsteğe bağlı kendi konsol WebSocket alt alan adınızı (CNAME) tanımlayın ve hata ayıklama (Debug) loglarını yönetin.' : 'Optionally brand the console WebSocket hostname via DNS CNAME and control diagnostic logging.' ?></p>
                                </div>
                            </div>
                            <span class="wls-badge wls-badge-info"><?= $isTr ? '6 / 6' : '6 / 6' ?></span>
                        </div>

                        <!-- Row: Client UI Studio Cross-Link -->
                        <?php $curUiCfg = WlsClientUiConfig::get(); ?>
                        <div class="wls-setting-row" data-search="tema renk tasarim client ui layout sidebar topbar dark light gorunum">
                            <div>
                                <div class="wls-setting-title-line">
                                    <span class="wls-setting-title"><?= $isTr ? 'Müşteri Arayüzü Tema & Yerleşim Stüdyosu' : 'Client Portal Theme & Layout Studio' ?></span>
                                    <span class="wls-badge wls-badge-info"><?= wls_e(ucfirst($curUiCfg['layout']) . ' · ' . ucfirst($curUiCfg['theme_mode'])) ?></span>
                                </div>
                                <p class="wls-setting-desc"><?= $isTr
                                    ? 'Müşterilerinizin VPS yönetim ekranını Sol Yan Menü, Üst Sekme veya Kompakt düzenle özelleştirin; marka renklerinizi, açık/koyu temayı ve kart görünürlüklerini canlı önizlemeyle yönetin.'
                                    : 'Customize your customers\' VPS console layout (Sidebar, Topbar, Compact), brand colors, Light/Dark mode, and component visibility with an interactive live preview.' ?></p>
                            </div>
                            <div class="wls-setting-control">
                                <a href="client_ui.php?lang=<?= wls_e($lang) ?>" class="wls-btn wls-btn-primary wls-btn-sm">
                                    <i class="fas fa-palette"></i> <?= $isTr ? 'Tasarım Stüdyosunu Aç' : 'Open Client UI Studio' ?>
                                </a>
                            </div>
                        </div>

                        <!-- Row: Custom Console CNAME -->
                        <div class="wls-setting-row wls-setting-row-stack" data-search="konsol console cname domain white label novnc websocket">
                            <div style="display:grid;grid-template-columns:minmax(0,1.2fr) minmax(240px,1fr);gap:20px;align-items:start;" class="wls-cname-inner">
                                <div>
                                    <div class="wls-setting-title-line">
                                        <span class="wls-setting-title"><?= $isTr ? 'Özel Konsol Alan Adı (CNAME)' : 'Custom Console Domain (CNAME)' ?></span>
                                        <span class="wls-badge wls-badge-neutral"><?= $isTr ? 'Tamamen Opsiyonel' : 'Optional' ?></span>
                                    </div>
                                    <p class="wls-setting-desc"><?= $isTr
                                        ? 'Hiçbir ayar yapmasanız bile noVNC konsol ekranı doğrudan kendi WHMCS alan adınızda açılır. WebSocket trafiğinin de kendi markanızdan (örn. console.markaniz.com) geçmesini isterseniz DNS CNAME ekleyip buraya yazın.'
                                        : 'Even left blank, noVNC opens directly on your own WHMCS domain. Only set this if you also want the underlying WebSocket endpoint on your own subdomain.' ?></p>
                                </div>
                                <div>
                                    <input type="text" class="wls-input" id="console_custom_domain" name="console_custom_domain" value="<?= wls_e($currentConsoleCustomDomain) ?>" placeholder="console.yourdomain.com">
                                    <div style="margin-top:6px;font-size:0.74rem;color:var(--wls-text-muted);">
                                        <?= $isTr ? 'Aktif Tünel:' : 'Active Tunnel:' ?> <code>wss://<?= wls_e($activeConsoleWsHost) ?>/v1/console/ws</code>
                                    </div>
                                </div>
                            </div>

                            <div class="wls-dns-box">
                                <span class="wls-badge wls-badge-info" style="justify-content:center;">CNAME</span>
                                <div style="min-width:0;">
                                    <div style="font-size:0.73rem;color:var(--wls-text-muted);"><?= $isTr ? 'DNS Panelinizde Yönlendirilecek Hedef' : 'Target Hostname in Your DNS Panel' ?></div>
                                    <code id="wlsCnameTarget" style="display:inline-block;margin-top:2px;"><?= wls_e($defaultTunnelHost) ?></code>
                                </div>
                                <button type="button" class="wls-btn wls-btn-secondary wls-btn-sm" onclick="copyCnameTarget()">
                                    <i class="fas fa-copy"></i> <?= $isTr ? 'Kopyala' : 'Copy' ?>
                                </button>
                            </div>
                        </div>

                        <!-- Row: Debug Mode -->
                        <div class="wls-setting-row" data-search="debug gelistirici log hata ayiklama developer">
                            <div>
                                <div class="wls-setting-title-line">
                                    <span class="wls-setting-title"><?= $isTr ? 'Geliştirici Hata Ayıklama (Debug Modu)' : 'Developer Debug Logging' ?></span>
                                    <span class="wls-badge wls-badge-success"><?= $isTr ? 'Önerilen: Kapalı' : 'Recommended: Off' ?></span>
                                </div>
                                <p class="wls-setting-desc"><?= $isTr ? 'Açıldığında tüm WLS API istek/yanıt detayları (token ve şifreler maskelenerek) WHMCS System Activity Log\'a kaydedilir.' : 'Logs detailed WLS API request/response traces (with credentials redacted) into WHMCS System Activity Log.' ?></p>
                                <div class="wls-helper-callout warn">
                                    <i class="fas fa-exclamation-triangle"></i>
                                    <span><?= $isTr ? 'Normal kullanımda KAPALI bırakın; yalnızca bir sorunu teşhis ederken geçici olarak açmanız önerilir.' : 'Keep OFF in production; enable temporarily only when troubleshooting an issue.' ?></span>
                                </div>
                            </div>
                            <div class="wls-setting-control">
                                <label class="wls-control-state-label">
                                    <span data-switch-label="debug_mode"><?= $currentDebugMode ? $lblOn : $lblOff ?></span>
                                    <span class="wls-switch">
                                        <input type="checkbox" id="debug_mode" name="debug_mode" value="1" <?= $currentDebugMode ? 'checked' : '' ?>>
                                        <span class="wls-switch-track"></span>
                                    </span>
                                </label>
                            </div>
                        </div>
                    </section>
                </div>
            </div>

            <!-- Sticky Unsaved Changes Bar -->
            <div class="wls-sticky-save-bar" id="wlsStickySaveBar" role="status" aria-live="polite">
                <div class="wls-sticky-save-info">
                    <span class="wls-sticky-save-dot"></span>
                    <span id="wlsUnsavedText"><?= $isTr ? 'Kaydedilmemiş değişiklikleriniz var.' : 'You have unsaved changes.' ?></span>
                </div>
                <div style="display:flex;align-items:center;gap:10px;">
                    <button type="button" class="wls-btn wls-btn-secondary wls-btn-sm" onclick="window.location.reload()">
                        <i class="fas fa-undo"></i> <?= $isTr ? 'Vazgeç' : 'Discard' ?>
                    </button>
                    <button type="submit" class="wls-btn wls-btn-primary">
                        <i class="fas fa-check"></i> <?= $isTr ? 'Değişiklikleri Kaydet' : 'Save Changes' ?>
                    </button>
                </div>
            </div>
        </form>
    </main>

<script>
var wlsSettingsLang = {
    isTr: <?= $isTr ? 'true' : 'false' ?>,
    on: <?= json_encode($lblOn, JSON_UNESCAPED_UNICODE) ?>,
    off: <?= json_encode($lblOff, JSON_UNESCAPED_UNICODE) ?>,
    copied: <?= json_encode($isTr ? 'CNAME hedefi panoya kopyalandı.' : 'CNAME target copied to clipboard.', JSON_UNESCAPED_UNICODE) ?>,
    presetSafe: <?= json_encode($isTr ? '"Güvenli Başlangıç" profili uygulandı — onaylamak için Kaydet\'e basın.' : '"Safe Starter" profile applied — click Save Changes to confirm.', JSON_UNESCAPED_UNICODE) ?>,
    presetAuto: <?= json_encode($isTr ? '"Tam Otomatik Bayi" profili uygulandı — onaylamak için Kaydet\'e basın.' : '"Full Autopilot" profile applied — click Save Changes to confirm.', JSON_UNESCAPED_UNICODE) ?>,
    presetManaged: <?= json_encode($isTr ? '"Managed VPS" yetki profili uygulandı — onaylamak için Kaydet\'e basın.' : '"Managed VPS" permissions applied — click Save Changes to confirm.', JSON_UNESCAPED_UNICODE) ?>,
    searchFound: <?= json_encode($isTr ? 'arama sonucu gösteriliyor (tüm kategoriler)' : 'matching settings across all categories', JSON_UNESCAPED_UNICODE) ?>,
    searchEmpty: <?= json_encode($isTr ? 'Aramanızla eşleşen ayar bulunamadı.' : 'No settings match your search.', JSON_UNESCAPED_UNICODE) ?>
};

var currentSettingsTab = <?= json_encode($activeTab) ?>;
var isSettingsDirty = false;

function switchSettingsTab(tab) {
    currentSettingsTab = tab;
    $("#wlsActiveTabInput").val(tab);
    var $search = $("#wlsSettingsSearch");
    if ($search.val().trim() !== "") {
        $search.val("");
        filterSettingsRows("");
    }
    $(".wls-settings-nav-btn").each(function() {
        var isAct = $(this).attr("data-tab") === tab;
        $(this).toggleClass("active", isAct).attr("aria-selected", isAct ? "true" : "false");
    });
    $(".wls-settings-section").each(function() {
        var match = $(this).attr("data-section") === tab;
        if (match) $(this).removeAttr("hidden");
        else $(this).attr("hidden", "hidden");
    });
    try { sessionStorage.setItem("wls_settings_tab", tab); } catch (e) {}
}

function markSettingsDirty() {
    isSettingsDirty = true;
    $("#wlsStickySaveBar").addClass("visible");
    updatePermCounter();
}

function updatePermCounter() {
    var total = $(".wls-perm-cb").length;
    var checked = $(".wls-perm-cb:checked").length;
    $("#navPermCount").text(checked + "/" + total);
}

function syncSwitchLabels() {
    $("input[type='checkbox']").each(function() {
        var id = $(this).attr("id");
        if (!id) return;
        var $lbl = $("[data-switch-label='" + id + "']");
        if ($lbl.length) {
            $lbl.text(this.checked ? wlsSettingsLang.on : wlsSettingsLang.off);
        }
    });
}

function syncChoiceCards() {
    $(".wls-choice-card input[type='radio']").each(function() {
        $(this).closest(".wls-choice-card").toggleClass("selected", this.checked);
    });
}

function setSwitchValue(id, val) {
    var el = document.getElementById(id);
    if (el) el.checked = !!val;
}

function setRadioValue(name, val) {
    $("input[name='" + name + "']").each(function() {
        this.checked = (this.value === val);
    });
    syncChoiceCards();
}

function setAllPerms(val) {
    $(".wls-perm-cb").prop("checked", !!val);
    syncSwitchLabels();
    markSettingsDirty();
}

function setManagedPerms() {
    setSwitchValue("fp_can_console", false);
    setSwitchValue("fp_can_rebuild", false);
    setSwitchValue("fp_can_rdns", true);
    setSwitchValue("fp_can_interfaces", false);
    setSwitchValue("fp_can_hostname", true);
    setSwitchValue("fp_can_reset", false);
    setSwitchValue("fp_can_metrics", true);
    setSwitchValue("fp_can_snapshots", false);
    setSwitchValue("fp_can_backups", false);
    setSwitchValue("fp_can_firewall", false);
    syncSwitchLabels();
    markSettingsDirty();
    if (window.wlsToast) wlsToast(wlsSettingsLang.presetManaged, "info");
}

function applySettingsPreset(mode) {
    if (mode === "safe") {
        setSwitchValue("promo_fallback_retry", false);
        $("#provisioning_alert_hours").val(24);
        $("#low_balance_threshold").val(50);
        setSwitchValue("auto_renew_on_paid", false);
        setRadioValue("fx_auto_reprice_mode", "notify");
        $("#fx_drift_alert_pct").val(3);
        setRadioValue("cancel_forward_mode", "manual");
        setSwitchValue("auto_forward_tickets", false);
        setSwitchValue("debug_mode", false);
        $(".wls-perm-cb").prop("checked", true);
        if (window.wlsToast) wlsToast(wlsSettingsLang.presetSafe, "success");
    } else if (mode === "auto") {
        setSwitchValue("promo_fallback_retry", false);
        $("#provisioning_alert_hours").val(12);
        $("#low_balance_threshold").val(100);
        setSwitchValue("auto_renew_on_paid", true);
        $("#auto_apply_credit_cap").val(100);
        setRadioValue("fx_auto_reprice_mode", "auto");
        $("#fx_drift_alert_pct").val(3);
        $("#fx_floor_margin").val(15);
        setRadioValue("cancel_forward_mode", "manual");
        setSwitchValue("debug_mode", false);
        if (window.wlsToast) wlsToast(wlsSettingsLang.presetAuto, "info");
    } else if (mode === "managed") {
        setManagedPerms();
        switchSettingsTab("permissions");
        return;
    }
    syncSwitchLabels();
    markSettingsDirty();
}

function filterSettingsRows(query) {
    var q = String(query || "").toLowerCase().trim();
    var $notice = $("#wlsSearchNotice");
    if (!q) {
        $notice.hide();
        $(".wls-setting-row, .wls-perm-item").show();
        $(".wls-settings-section").each(function() {
            if ($(this).attr("data-section") === currentSettingsTab) $(this).removeAttr("hidden");
            else $(this).attr("hidden", "hidden");
        });
        return;
    }

    var totalMatches = 0;
    $(".wls-settings-section").each(function() {
        var secMatches = 0;
        $(this).find(".wls-setting-row, .wls-perm-item").each(function() {
            var hay = (($(this).attr("data-search") || "") + " " + $(this).text()).toLowerCase();
            var ok = hay.indexOf(q) !== -1;
            $(this).toggle(ok);
            if (ok) { secMatches++; totalMatches++; }
        });
        if (secMatches > 0) $(this).removeAttr("hidden");
        else $(this).attr("hidden", "hidden");
    });

    if (totalMatches > 0) {
        $("#wlsSearchNoticeText").text(totalMatches + " " + wlsSettingsLang.searchFound);
    } else {
        $("#wlsSearchNoticeText").text(wlsSettingsLang.searchEmpty);
    }
    $notice.show();
}

function copyCnameTarget() {
    var txt = $("#wlsCnameTarget").text().trim();
    if (!txt) return;
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(txt).then(function() {
            if (window.wlsToast) wlsToast(wlsSettingsLang.copied, "success");
        });
    } else {
        var tmp = document.createElement("textarea");
        tmp.value = txt;
        document.body.appendChild(tmp);
        tmp.select();
        document.execCommand("copy");
        document.body.removeChild(tmp);
        if (window.wlsToast) wlsToast(wlsSettingsLang.copied, "success");
    }
}

function sendNotifierTest() {
    var $btn = $("#btnTestNotifier").prop("disabled", true);
    $.post("ajax/banners.php", {action: "test_notifier"}, function(d) {
        $btn.prop("disabled", false);
        if (typeof window.wlsToast === "function") {
            window.wlsToast((d && d.message) ? d.message : (<?= $isTr ? '"Tamam"' : '"Done"' ?>), (d && d.status === "success") ? "success" : "error");
        }
    }, "json").fail(function() {
        $btn.prop("disabled", false);
        if (typeof window.wlsToast === "function") window.wlsToast(<?= $isTr ? '"Bağlantı hatası"' : '"Connection error"' ?>, "error");
    });
}

$(function() {
    $("#wlsSettingsForm").on("change input", "input, select, textarea", function(e) {
        if (this.id === "wlsSettingsSearch") return;
        syncSwitchLabels();
        syncChoiceCards();
        markSettingsDirty();
    });

    $("#wlsSettingsForm").on("submit", function() {
        isSettingsDirty = false;
    });

    window.addEventListener("beforeunload", function(e) {
        if (isSettingsDirty) {
            e.preventDefault();
            e.returnValue = "";
        }
    });

    syncSwitchLabels();
    syncChoiceCards();
    updatePermCounter();
});
</script>
</body>
</html>
