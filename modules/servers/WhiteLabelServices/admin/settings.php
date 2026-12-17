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

$lang = wls_resolve_lang(true);

 
$message = '';
$messageType = '';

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
        $rawConsoleCustomDomain = trim((string) ($_POST['console_custom_domain'] ?? ''));
        $portalTicketDeptId = trim((string) ($_POST['portal_ticket_dept_id'] ?? ''));
        if ($portalTicketDeptId !== '' && !preg_match('/^[0-9]+$/', $portalTicketDeptId)) {
            $portalTicketDeptId = '';
        }
        $consoleCustomDomain = '';
        if ($rawConsoleCustomDomain !== '') {
            $consoleCustomDomain = WlsClusterConsole::sanitizeHostname($rawConsoleCustomDomain);
            if ($consoleCustomDomain === '') {
                $message = $lang === 'tr'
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
                
                Capsule::table('mod_wls_settings')->updateOrInsert(
                    ['setting_key' => 'promo_code'],
                    ['setting_value' => $promoCode, 'updated_at' => date('Y-m-d H:i:s')]
                );

                Capsule::table('mod_wls_settings')->updateOrInsert(
                    ['setting_key' => 'promo_fallback_retry'],
                    ['setting_value' => $promoFallbackRetry, 'updated_at' => date('Y-m-d H:i:s')]
                );

                Capsule::table('mod_wls_settings')->updateOrInsert(
                    ['setting_key' => 'provisioning_alert_hours'],
                    ['setting_value' => $provisioningAlertHours, 'updated_at' => date('Y-m-d H:i:s')]
                );

                Capsule::table('mod_wls_settings')->updateOrInsert(
                    ['setting_key' => 'low_balance_threshold'],
                    ['setting_value' => $lowBalanceThreshold, 'updated_at' => date('Y-m-d H:i:s')]
                );
                
                Capsule::table('mod_wls_settings')->updateOrInsert(
                    ['setting_key' => 'default_margin'],
                    ['setting_value' => $defaultMargin, 'updated_at' => date('Y-m-d H:i:s')]
                );
                
                Capsule::table('mod_wls_settings')->updateOrInsert(
                    ['setting_key' => 'debug_mode'],
                    ['setting_value' => $debugMode, 'updated_at' => date('Y-m-d H:i:s')]
                );

                Capsule::table('mod_wls_settings')->updateOrInsert(
                    ['setting_key' => 'console_custom_domain'],
                    ['setting_value' => $consoleCustomDomain, 'updated_at' => date('Y-m-d H:i:s')]
                );

                Capsule::table('mod_wls_settings')->updateOrInsert(
                    ['setting_key' => 'auto_forward_tickets'],
                    ['setting_value' => $autoForwardTickets, 'updated_at' => date('Y-m-d H:i:s')]
                );

                Capsule::table('mod_wls_settings')->updateOrInsert(
                    ['setting_key' => 'cancel_forward_mode'],
                    ['setting_value' => $cancelForwardMode, 'updated_at' => date('Y-m-d H:i:s')]
                );

                Capsule::table('mod_wls_settings')->updateOrInsert(
                    ['setting_key' => 'portal_ticket_dept_id'],
                    ['setting_value' => $portalTicketDeptId, 'updated_at' => date('Y-m-d H:i:s')]
                );

                Capsule::table('mod_wls_settings')->updateOrInsert(
                    ['setting_key' => 'auto_renew_on_paid'],
                    ['setting_value' => $autoRenewOnPaid, 'updated_at' => date('Y-m-d H:i:s')]
                );
                Capsule::table('mod_wls_settings')->updateOrInsert(
                    ['setting_key' => 'auto_apply_credit_cap'],
                    ['setting_value' => $autoApplyCreditCap, 'updated_at' => date('Y-m-d H:i:s')]
                );
                Capsule::table('mod_wls_settings')->updateOrInsert(
                    ['setting_key' => 'fx_drift_alert_pct'],
                    ['setting_value' => $fxDriftAlertPct, 'updated_at' => date('Y-m-d H:i:s')]
                );
                Capsule::table('mod_wls_settings')->updateOrInsert(
                    ['setting_key' => 'fx_auto_reprice_mode'],
                    ['setting_value' => $fxAutoRepriceMode, 'updated_at' => date('Y-m-d H:i:s')]
                );
                Capsule::table('mod_wls_settings')->updateOrInsert(
                    ['setting_key' => 'fx_floor_margin'],
                    ['setting_value' => $fxFloorMargin, 'updated_at' => date('Y-m-d H:i:s')]
                );

                // Save Global Client Feature Policy
                $policyInput = [];
                foreach (WlsFeaturePolicy::defaultFlags() as $fk => $def) {
                    $policyInput[$fk] = isset($_POST['fp_' . $fk]);
                }
                WlsFeaturePolicy::saveGlobalPolicy($policyInput);

                // Save Multi-Channel Notifier Config (preserve existing encrypted secrets when left blank)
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

                $message = $lang === 'tr' ? 'Ayarlar başarıyla kaydedildi!' : 'Settings saved successfully!';
                $messageType = 'success';
                
            } catch (Exception $e) {
                $message = ($lang === 'tr' ? 'Hata: ' : 'Error: ') . $e->getMessage();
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

try {
    if (Capsule::schema()->hasTable('mod_wls_settings')) {
        $rows = Capsule::table('mod_wls_settings')
            ->whereIn('setting_key', [
                'promo_code', 'promo_fallback_retry', 'provisioning_alert_hours', 'low_balance_threshold',
                'default_margin', 'debug_mode', 'auto_forward_tickets', 'cancel_forward_mode',
                'console_custom_domain', 'portal_ticket_dept_id',
                'auto_renew_on_paid', 'auto_apply_credit_cap', 'fx_drift_alert_pct', 'fx_auto_reprice_mode', 'fx_floor_margin',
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
        }
    }
} catch (Throwable $e) {}

$globalPolicy = WlsFeaturePolicy::getGlobalPolicy();
$notifierCfg = WlsNotifier::getConfig(true);

$defaultTunnelHost = parse_url(WLS_CONFIG_ENDPOINT, PHP_URL_HOST) ?: 'whmcs.whitelabelservices.us';
$activeConsoleWsHost = $defaultTunnelHost;
try {
    $activeConsoleWsHost = WlsClusterConsole::getConsoleWsHost();
} catch (Throwable $e) {
}

$t = [
    'settings' => $lang === 'tr' ? 'Ayarlar' : 'Settings',
    'promo_code' => $lang === 'tr' ? 'Promosyon Kodu' : 'Promotion Code',
    'promo_code_desc' => $lang === 'tr' ? 'Tüm siparişlerde WLS API\'sine gönderilir. Belirli bir üründe kuponu kapatmak için o ürünün WHMCS Modül Ayarlarına NONE yazabilirsiniz.' : 'Sent with all orders to the WLS API. Enter NONE in a product\'s WHMCS Module Settings to disable the global coupon for that product.',
    'promo_fallback_retry' => $lang === 'tr' ? 'Kupon geçersizse siparişi kuponsuz otomatik devam ettir' : 'Auto-retry order without coupon if coupon is rejected',
    'promo_fallback_desc' => $lang === 'tr' ? 'Örn. coupon_not_applicable_1 hatasında kupon çıkarılıp sipariş normal fiyattan tekrar denenir ve Activity Log\'a kaydedilir. Kapalıysa (güvenli mod) sipariş durdurulup net hata gösterilir.' : 'If the portal returns a coupon error (e.g. coupon_not_applicable_1), automatically retry without the coupon and log a warning. When disabled (safe mode), the order stops with a clear error to protect your margin.',
    'provisioning_alert_hours' => $lang === 'tr' ? 'Aktivasyon Gecikme Uyarı Süresi (Saat)' : 'Provisioning Delay Alert Threshold (Hours)',
    'provisioning_alert_desc' => $lang === 'tr' ? 'Sipariş sonrası 0-30 dk her cron, 30 dk-6 sa 5 dk\'da bir, 6 sa sonrası 15 dk\'da bir kontrol edilir. Bu süre aşılırsa yöneticiye 1 kez bildirim gönderilir ve saatlik izlemeye geçilir (varsayılan: 24 saat).' : 'Checks run every cron for 0-30m, every 5m for 30m-6h, every 15m up to this threshold, then hourly with a one-time admin alert (default: 24 hours).',
    'low_balance_threshold' => $lang === 'tr' ? 'Düşük Bakiye Uyarı Eşiği (USD)' : 'Low Balance Alert Threshold (USD)',
    'low_balance_desc' => $lang === 'tr' ? 'Bayi bakiyeniz bu tutarın altına düştüğünde Dashboard\'da uyarı gösterilir ve cron üzerinden yöneticilere 1 kez e-posta bildirimi gider (0 = kapalı).' : 'When your reseller wallet drops below this amount, a Dashboard warning is displayed and a one-time admin email alert is sent via cron (0 = disabled).',
    'default_margin' => $lang === 'tr' ? 'Varsayılan Kar Marjı (%)' : 'Default Profit Margin (%)',
    'default_margin_desc' => $lang === 'tr' ? 'Yeni ürün fiyatlandırması için varsayılan marj' : 'Default margin for new product pricing',
    'save' => $lang === 'tr' ? 'Ayarları Kaydet' : 'Save Settings',
    'order_settings' => $lang === 'tr' ? 'Sipariş Ayarları' : 'Order Settings',
    'general_settings' => $lang === 'tr' ? 'Genel Ayarlar' : 'General Settings',
    'debug_mode' => $lang === 'tr' ? 'Debug Modu' : 'Debug Mode',
    'debug_mode_desc' => $lang === 'tr' ? 'Etkinleştirildiğinde API istekleri ve yanıtları System Activity Log\'a kaydedilir' : 'When enabled, API requests and responses are logged to System Activity Log',
    'developer_settings' => $lang === 'tr' ? 'Geliştirici Ayarları' : 'Developer Settings',
    'auto_forward_tickets' => $lang === 'tr' ? 'Müşteri biletlerini WLS\'e otomatik ilet' : 'Auto-forward client tickets to WLS',
    'auto_forward_tickets_desc' => $lang === 'tr' ? 'Varsayılan olarak kapalıdır. Açıldığında, müşterilerinizin aktif bir WLS hizmeti seçerek açtığı WHMCS destek talepleri cron ile otomatik olarak WLS portalına iletilir.' : 'Disabled by default. When enabled, WHMCS tickets opened for an active WLS service are automatically forwarded to the WLS portal via cron.',
    'cancel_forward_mode' => $lang === 'tr' ? 'İptal Talebi İletim Modu' : 'Cancellation Forwarding Mode',
    'cancel_mode_manual' => $lang === 'tr' ? 'Manuel Onay — Kuyruğa düşer, siz onaylayınca WLS\'e gider (Önerilen)' : 'Manual Approval — Queues for your 1-click approval (Recommended)',
    'cancel_mode_auto' => $lang === 'tr' ? 'Otomatik — Cron iptal taleplerini direkt WLS\'e iletir' : 'Automatic — Cron forwards cancellations straight to WLS',
    'cancel_mode_disabled' => $lang === 'tr' ? 'Kapalı — Sadece WHMCS\'te kalır' : 'Disabled — Keep inside WHMCS only',
    'ticket_dept_id' => $lang === 'tr' ? 'Portal Destek Departman ID' : 'Portal Ticket Department ID',
    'ticket_dept_desc' => $lang === 'tr' ? 'Otomatik iletilen destek talepleri için varsayılan portal departman ID (opsiyonel)' : 'Default portal department ID for forwarded tickets (optional)',
    'console_domain_card' => $lang === 'tr' ? 'Konsol & Özel Alan Adı (CNAME)' : 'Console & Custom Domain (CNAME)',
    'console_custom_domain' => $lang === 'tr' ? 'Özel Konsol Alan Adı / CNAME (Opsiyonel)' : 'Custom Console Domain / CNAME (Optional)',
    'console_note_title' => $lang === 'tr' ? 'Bilgi Notu — Nasıl Çalışır?' : 'Info Note — How It Works',
    'console_note_body' => $lang === 'tr'
        ? 'Son kullanıcı konsol ekranı hiçbir ayar yapmasanız bile varsayılan olarak kendi WHMCS alan adınızda açılır ve yerleşik tünel üzerinden sorunsuz çalışır. Eğer WebSocket bağlantısının da kendi alt alan adınızdan (örn. console.alanadiniz.com) geçmesini isterseniz, DNS panelinizde CNAME kaydını ' . $defaultTunnelHost . ' adresine yönlendirip alan adınızı yukarıya yazabilirsiniz. Boş bırakılırsa varsayılan tünel kullanılır.'
        : 'Customer console pages always open directly on your own WHMCS domain by default using the built-in tunnel. If you also want the underlying WebSocket connection to use your own brand subdomain (e.g. console.yourdomain.com), point a DNS CNAME record to ' . $defaultTunnelHost . ' and enter that hostname above. Leave blank to use the default tunnel.',
    'active_ws_host' => $lang === 'tr' ? 'Aktif Konsol WebSocket Tüneli' : 'Active Console WebSocket Tunnel',
    'module_version' => $lang === 'tr' ? 'Modül Sürümü' : 'Module Version',
];
?>
<!DOCTYPE html>
<html lang="<?= wls_e($lang) ?>">
<head>
    <?php wls_render_head('WLS ' . $t['settings']); ?>
</head>
<body>
    <?php wls_render_sidebar('settings', $lang); ?>
    
    <main class="wls-main">
        <form method="POST">
            <input type="hidden" name="token" value="<?= wls_e(wls_admin_csrf_token()) ?>">
            <input type="hidden" name="action" value="save_settings">

            <div class="wls-page-header">
                <div>
                    <div class="wls-page-kicker"><?= $lang === 'tr' ? 'Modül Yapılandırması' : 'Module Configuration' ?></div>
                    <h1><i class="fas fa-sliders-h"></i> <?= wls_e($t['settings']) ?></h1>
                </div>
                <div class="wls-page-actions">
                    <button type="submit" class="wls-btn wls-btn-primary">
                        <i class="fas fa-save"></i> <?= wls_e($t['save']) ?>
                    </button>
                </div>
            </div>

            <?php if ($message): ?>
            <div class="wls-alert wls-alert-<?= wls_e($messageType) ?>">
                <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
                <span><?= wls_e($message) ?></span>
            </div>
            <?php endif; ?>

            <?php wls_render_page_guide('settings', $lang); ?>

            <div class="wls-grid-2">
                <div class="wls-card">
                    <div class="wls-card-header">
                        <div class="wls-card-header-left">
                            <i class="fas fa-shopping-cart"></i>
                            <h2><?= wls_e($t['order_settings']) ?></h2>
                        </div>
                    </div>

                    <div class="wls-form-group">
                        <label for="promo_code"><?= wls_e($t['promo_code']) ?></label>
                        <input type="text" id="promo_code" name="promo_code"
                               value="<?= wls_e($currentPromoCode) ?>"
                               placeholder="PROMO2026">
                        <div class="hint"><?= wls_e($t['promo_code_desc']) ?></div>
                    </div>

                    <div class="wls-form-group">
                        <label for="promo_fallback_retry" style="display:flex;align-items:flex-start;gap:11px;cursor:pointer;padding:12px;border-radius:10px;background:var(--wls-surface-2);border:1px solid var(--wls-border);">
                            <input type="checkbox" id="promo_fallback_retry" name="promo_fallback_retry" value="1"
                                   <?= $currentPromoFallback ? 'checked' : '' ?>
                                   style="width:18px;height:18px;margin-top:2px;cursor:pointer;flex-shrink:0;">
                            <span>
                                <strong style="display:block;color:var(--wls-text);font-size:0.84rem;"><?= wls_e($t['promo_fallback_retry']) ?></strong>
                                <span style="display:block;color:var(--wls-text-muted);font-weight:400;font-size:0.78rem;margin-top:3px;"><?= wls_e($t['promo_fallback_desc']) ?></span>
                            </span>
                        </label>
                    </div>

                    <div class="wls-grid-2" style="gap:14px;">
                        <div class="wls-form-group">
                            <label for="provisioning_alert_hours"><?= wls_e($t['provisioning_alert_hours']) ?></label>
                            <input type="number" id="provisioning_alert_hours" name="provisioning_alert_hours"
                                   value="<?= (int) $currentProvisioningAlertHours ?>"
                                   min="1" max="168" step="1" class="wls-tabular">
                            <div class="hint"><?= wls_e($t['provisioning_alert_desc']) ?></div>
                        </div>

                        <div class="wls-form-group">
                            <label for="low_balance_threshold"><?= wls_e($t['low_balance_threshold']) ?></label>
                            <input type="number" id="low_balance_threshold" name="low_balance_threshold"
                                   value="<?= wls_e((string) $currentLowBalanceThreshold) ?>"
                                   min="0" max="100000" step="0.01" class="wls-tabular">
                            <div class="hint"><?= wls_e($t['low_balance_desc']) ?></div>
                        </div>
                    </div>
                </div>

                <div style="display:flex;flex-direction:column;">
                    <div class="wls-card">
                        <div class="wls-card-header">
                            <div class="wls-card-header-left">
                                <i class="fas fa-terminal"></i>
                                <h2><?= wls_e($t['console_domain_card']) ?></h2>
                            </div>
                        </div>

                        <div class="wls-form-group">
                            <label for="console_custom_domain"><?= wls_e($t['console_custom_domain']) ?></label>
                            <input type="text" id="console_custom_domain" name="console_custom_domain"
                                   value="<?= wls_e($currentConsoleCustomDomain) ?>"
                                   placeholder="console.yourdomain.com">
                            <div style="margin-top:12px;padding:13px 15px;border-radius:10px;background:var(--wls-accent-soft);border:1px solid var(--wls-accent-border);color:var(--wls-text-secondary);font-size:0.82rem;line-height:1.55;">
                                <div style="font-weight:700;color:var(--wls-accent-text);margin-bottom:4px;">
                                    <i class="fas fa-info-circle"></i> <?= wls_e($t['console_note_title']) ?>
                                </div>
                                <div><?= wls_e($t['console_note_body']) ?></div>
                                <div style="margin-top:9px;padding-top:9px;border-top:1px solid var(--wls-border);color:var(--wls-text);">
                                    <?= wls_e($t['active_ws_host']) ?>: <code>wss://<?= wls_e($activeConsoleWsHost) ?>/v1/console/ws</code>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="wls-card">
                        <div class="wls-card-header">
                            <div class="wls-card-header-left">
                                <i class="fas fa-sliders-h"></i>
                                <h2><?= wls_e($t['general_settings']) ?></h2>
                            </div>
                        </div>

                        <div class="wls-grid-2" style="gap:14px;">
                            <div class="wls-form-group">
                                <label for="default_margin"><?= wls_e($t['default_margin']) ?></label>
                                <input type="number" id="default_margin" name="default_margin"
                                       value="<?= $currentMargin ?>"
                                       min="0" max="500" step="0.1" class="wls-tabular">
                                <div class="hint"><?= wls_e($t['default_margin_desc']) ?></div>
                            </div>

                            <div class="wls-form-group">
                                <label for="portal_ticket_dept_id"><?= wls_e($t['ticket_dept_id']) ?></label>
                                <input type="text" id="portal_ticket_dept_id" name="portal_ticket_dept_id"
                                       value="<?= wls_e($currentTicketDeptId) ?>"
                                       placeholder="1" class="wls-tabular">
                                <div class="hint"><?= wls_e($t['ticket_dept_desc']) ?></div>
                            </div>
                        </div>

                        <div class="wls-form-group" style="margin-top:14px;">
                            <label for="auto_forward_tickets" style="display:flex;align-items:flex-start;gap:11px;cursor:pointer;padding:12px;border-radius:10px;background:var(--wls-surface-2);border:1px solid var(--wls-border);">
                                <input type="checkbox" id="auto_forward_tickets" name="auto_forward_tickets" value="1"
                                       <?= $currentAutoForwardTickets ? 'checked' : '' ?>
                                       style="width:18px;height:18px;margin-top:2px;cursor:pointer;flex-shrink:0;">
                                <span>
                                    <strong style="display:block;color:var(--wls-text);font-size:0.84rem;"><?= wls_e($t['auto_forward_tickets']) ?></strong>
                                    <span style="display:block;color:var(--wls-text-muted);font-weight:400;font-size:0.78rem;margin-top:3px;"><?= wls_e($t['auto_forward_tickets_desc']) ?></span>
                                </span>
                            </label>
                        </div>

                        <div class="wls-form-group" style="margin-top:14px;">
                            <label for="cancel_forward_mode"><?= wls_e($t['cancel_forward_mode']) ?></label>
                            <select id="cancel_forward_mode" name="cancel_forward_mode">
                                <option value="manual" <?= $currentCancelForwardMode === 'manual' ? 'selected' : '' ?>><?= wls_e($t['cancel_mode_manual']) ?></option>
                                <option value="auto" <?= $currentCancelForwardMode === 'auto' ? 'selected' : '' ?>><?= wls_e($t['cancel_mode_auto']) ?></option>
                                <option value="disabled" <?= $currentCancelForwardMode === 'disabled' ? 'selected' : '' ?>><?= wls_e($t['cancel_mode_disabled']) ?></option>
                            </select>
                        </div>
                    </div>

                    <div class="wls-card">
                        <div class="wls-card-header">
                            <div class="wls-card-header-left">
                                <i class="fas fa-code"></i>
                                <h2><?= wls_e($t['developer_settings']) ?></h2>
                            </div>
                            <span class="wls-badge wls-badge-neutral">v<?= wls_e(WLS_MODULE_VERSION) ?></span>
                        </div>

                        <div class="wls-form-group">
                            <label for="debug_mode" style="display:flex;align-items:flex-start;gap:11px;cursor:pointer;padding:12px;border-radius:10px;background:var(--wls-surface-2);border:1px solid var(--wls-border);">
                                <input type="checkbox" id="debug_mode" name="debug_mode" value="1"
                                       <?= $currentDebugMode ? 'checked' : '' ?>
                                       style="width:18px;height:18px;margin-top:2px;cursor:pointer;flex-shrink:0;">
                                <span>
                                    <strong style="display:block;color:var(--wls-text);font-size:0.84rem;"><?= wls_e($t['debug_mode']) ?></strong>
                                    <span style="display:block;color:var(--wls-text-muted);font-weight:400;font-size:0.78rem;margin-top:3px;"><?= wls_e($t['debug_mode_desc']) ?></span>
                                </span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Row 2: Closed-Loop Auto-Renew & FX Guard + Global Client Feature Policy -->
            <div class="wls-grid-2" style="margin-top:20px;">
                <div class="wls-card">
                    <div class="wls-card-header">
                        <div class="wls-card-header-left">
                            <i class="fas fa-sync-alt"></i>
                            <h2><?= $lang === 'tr' ? 'Otomatik Yenileme & Kur (FX) Koruması' : 'Auto-Renewal & FX Margin Guard' ?></h2>
                        </div>
                        <span class="wls-badge wls-badge-info">Finance</span>
                    </div>

                    <div class="wls-form-group">
                        <label for="auto_renew_on_paid" style="display:flex;align-items:flex-start;gap:11px;cursor:pointer;padding:12px;border-radius:10px;background:var(--wls-surface-2);border:1px solid var(--wls-border);">
                            <input type="checkbox" id="auto_renew_on_paid" name="auto_renew_on_paid" value="1" <?= $currentAutoRenewOnPaid ? 'checked' : '' ?> style="width:18px;height:18px;margin-top:2px;cursor:pointer;flex-shrink:0;">
                            <span>
                                <strong style="display:block;color:var(--wls-text);font-size:0.84rem;"><?= $lang === 'tr' ? 'Ödenen Yenileme Faturasında WLS Otomatik Yenile & Krediyle Öde' : 'Auto-Renew & Settle With Wallet Credit on Paid Hosting Invoice' ?></strong>
                                <span style="display:block;color:var(--wls-text-muted);font-weight:400;font-size:0.78rem;margin-top:3px;"><?= $lang === 'tr' ? 'Müşteri WHMCS yenileme faturasını ödediğinde WLS\'te otomatik yenileme başlatır ve tutar aşağıdaki güvenlik tavanı altındaysa bayi bakiyesinden öder.' : 'When a client pays their WHMCS renewal invoice, renews on WLS and settles the WLS invoice from wallet credit up to the safety cap below.' ?></span>
                            </span>
                        </label>
                    </div>

                    <div class="wls-grid-2" style="gap:12px;">
                        <div class="wls-form-group">
                            <label for="auto_apply_credit_cap"><?= $lang === 'tr' ? 'Oto Kredi Ödeme Tavanı (USD)' : 'Auto Credit Settlement Cap (USD)' ?></label>
                            <input type="number" id="auto_apply_credit_cap" name="auto_apply_credit_cap" value="<?= wls_e((string) $currentAutoApplyCreditCap) ?>" min="0" max="100000" step="1" class="wls-tabular">
                            <div class="hint"><?= $lang === 'tr' ? '0 = sadece yenileme faturası açar, kredi uygulamaz.' : '0 = create renewal invoice only without auto-credit.' ?></div>
                        </div>
                        <div class="wls-form-group">
                            <label for="fx_drift_alert_pct"><?= $lang === 'tr' ? 'Kur (FX) Kayma Eşiği (%)' : 'FX Drift Alert Threshold (%)' ?></label>
                            <input type="number" id="fx_drift_alert_pct" name="fx_drift_alert_pct" value="<?= wls_e((string) $currentFxDriftAlertPct) ?>" min="0" max="50" step="0.5" class="wls-tabular">
                            <div class="hint"><?= $lang === 'tr' ? 'Döviz kuru bu yüzdenin üstünde kayarsa günlük cron uyarır.' : 'Daily cron alerts when exchange rates shift beyond this %.' ?></div>
                        </div>
                    </div>

                    <div class="wls-grid-2" style="gap:12px;">
                        <div class="wls-form-group">
                            <label for="fx_auto_reprice_mode"><?= $lang === 'tr' ? 'Kur Kaymasında Aksiyon' : 'FX Drift Action Mode' ?></label>
                            <select id="fx_auto_reprice_mode" name="fx_auto_reprice_mode">
                                <option value="notify" <?= $currentFxAutoRepriceMode === 'notify' ? 'selected' : '' ?>><?= $lang === 'tr' ? 'Sadece Uyar (Güvenli)' : 'Notify Only (Safe)' ?></option>
                                <option value="auto" <?= $currentFxAutoRepriceMode === 'auto' ? 'selected' : '' ?>><?= $lang === 'tr' ? 'Taban Marj Altındakileri Otomatik Güncelle (.99)' : 'Auto-Reprice Plans Below Floor (.99)' ?></option>
                                <option value="disabled" <?= $currentFxAutoRepriceMode === 'disabled' ? 'selected' : '' ?>><?= $lang === 'tr' ? 'Kapalı' : 'Disabled' ?></option>
                            </select>
                        </div>
                        <div class="wls-form-group">
                            <label for="fx_floor_margin"><?= $lang === 'tr' ? 'Minimum Taban Kâr Marjı (%)' : 'Minimum Floor Margin (%)' ?></label>
                            <input type="number" id="fx_floor_margin" name="fx_floor_margin" value="<?= wls_e((string) $currentFxFloorMargin) ?>" min="0" max="200" step="1" class="wls-tabular">
                        </div>
                    </div>
                </div>

                <div class="wls-card">
                    <div class="wls-card-header">
                        <div class="wls-card-header-left">
                            <i class="fas fa-user-shield"></i>
                            <h2><?= $lang === 'tr' ? 'Müşteri Paneli Özellik Politikası (Global)' : 'Client Feature Permissions Policy (Global)' ?></h2>
                        </div>
                        <span class="wls-badge wls-badge-neutral"><?= $lang === 'tr' ? 'Sunucu Korumalı' : 'Server-Enforced' ?></span>
                    </div>
                    <p style="font-size:0.8rem;color:var(--wls-text-muted);margin:0 0 12px;">
                        <?= $lang === 'tr' ? 'Managed VPS veya kurumsal paketlerde son kullanıcının hangi işlemlere erişebileceğini buradan yönetin. Paket bazlı istisnalar Ürün Yönetimi ekranından yapılabilir.' : 'Control which self-service actions end-users may perform. Per-product overrides can be configured in Products Manager.' ?>
                    </p>
                    <div class="wls-grid-2" style="gap:10px;">
                        <?php
                        $policyLabels = [
                            'can_console' => $lang === 'tr' ? 'HTML5 noVNC Konsol' : 'HTML5 noVNC Console',
                            'can_rebuild' => $lang === 'tr' ? 'OS Yeniden Kurulum (Rebuild)' : 'OS Reinstall (Rebuild)',
                            'can_rdns' => $lang === 'tr' ? 'Reverse DNS (rDNS)' : 'Reverse DNS (rDNS)',
                            'can_interfaces' => $lang === 'tr' ? 'Ağ Kartı Ekle / Sil' : 'Add / Delete NICs',
                            'can_hostname' => $lang === 'tr' ? 'Hostname Düzenleme' : 'Edit Hostname',
                            'can_reset' => $lang === 'tr' ? 'Hard Reset (Sert Sıfırlama)' : 'Hard Reset',
                        ];
                        foreach ($policyLabels as $pk => $plbl): ?>
                        <label style="display:flex;align-items:center;gap:9px;padding:10px 12px;border-radius:10px;background:var(--wls-surface-2);border:1px solid var(--wls-border);cursor:pointer;font-size:0.82rem;font-weight:500;">
                            <input type="checkbox" name="fp_<?= wls_e($pk) ?>" value="1" <?= !empty($globalPolicy[$pk]) ? 'checked' : '' ?> style="width:16px;height:16px;cursor:pointer;">
                            <span><?= wls_e($plbl) ?></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Row 3: Multi-Channel Real-Time Alert Router (Slack / Discord / Telegram / Webhook) -->
            <div class="wls-card" style="margin-top:20px;">
                <div class="wls-card-header">
                    <div class="wls-card-header-left">
                        <i class="fas fa-bell"></i>
                        <h2><?= $lang === 'tr' ? 'Çok Kanallı Anlık Alarm Merkezi (Slack / Discord / Telegram / Webhook)' : 'Multi-Channel Real-Time Alert Router (Slack / Discord / Telegram / Webhook)' ?></h2>
                    </div>
                    <button type="button" class="wls-btn wls-btn-secondary wls-btn-sm" id="btnTestNotifier" onclick="sendNotifierTest()">
                        <i class="fas fa-paper-plane"></i> <?= $lang === 'tr' ? 'Test Alarmı Gönder' : 'Send Test Alert' ?>
                    </button>
                </div>

                <div class="wls-form-group">
                    <label style="display:flex;align-items:center;gap:10px;cursor:pointer;padding:11px 14px;border-radius:10px;background:var(--wls-surface-2);border:1px solid var(--wls-border);">
                        <input type="checkbox" name="ntf_enabled" value="1" <?= !empty($notifierCfg['enabled']) ? 'checked' : '' ?> style="width:18px;height:18px;cursor:pointer;">
                        <strong style="font-size:0.85rem;"><?= $lang === 'tr' ? 'Anlık Çok Kanallı Alarmları Etkinleştir (Tüm webhook/token değerleri WHMCS ile şifreli saklanır)' : 'Enable Multi-Channel Real-Time Alerts (All webhooks & tokens are stored encrypted)' ?></strong>
                    </label>
                </div>

                <div class="wls-grid-2" style="gap:14px;">
                    <div class="wls-form-group">
                        <label>Slack Incoming Webhook (HTTPS) <?php if ($notifierCfg['slack_webhook'] !== ''): ?><span class="wls-badge wls-badge-success"><?= $lang === 'tr' ? 'Kayıtlı' : 'Configured' ?></span><?php endif; ?></label>
                        <input type="password" name="ntf_slack" autocomplete="off" placeholder="<?= $notifierCfg['slack_webhook'] !== '' ? '••••••••' : 'https://hooks.slack.com/services/...' ?>">
                    </div>
                    <div class="wls-form-group">
                        <label>Discord Webhook (HTTPS) <?php if ($notifierCfg['discord_webhook'] !== ''): ?><span class="wls-badge wls-badge-success"><?= $lang === 'tr' ? 'Kayıtlı' : 'Configured' ?></span><?php endif; ?></label>
                        <input type="password" name="ntf_discord" autocomplete="off" placeholder="<?= $notifierCfg['discord_webhook'] !== '' ? '••••••••' : 'https://discord.com/api/webhooks/...' ?>">
                    </div>
                    <div class="wls-form-group">
                        <label>Telegram Bot Token <?php if ($notifierCfg['telegram_bot_token'] !== ''): ?><span class="wls-badge wls-badge-success"><?= $lang === 'tr' ? 'Kayıtlı' : 'Configured' ?></span><?php endif; ?></label>
                        <input type="password" name="ntf_tg_token" autocomplete="off" placeholder="<?= $notifierCfg['telegram_bot_token'] !== '' ? '••••••••' : '123456:ABC-DEF...' ?>">
                    </div>
                    <div class="wls-form-group">
                        <label>Telegram Chat ID</label>
                        <input type="text" name="ntf_tg_chat" value="<?= wls_e($notifierCfg['telegram_chat_id']) ?>" placeholder="-1001234567890" class="wls-tabular">
                    </div>
                    <div class="wls-form-group">
                        <label><?= $lang === 'tr' ? 'Özel JSON Webhook URL (HTTPS)' : 'Custom JSON Webhook URL (HTTPS)' ?></label>
                        <input type="url" name="ntf_webhook_url" value="<?= wls_e($notifierCfg['custom_webhook_url']) ?>" placeholder="https://ops.yourdomain.com/wls-hook">
                    </div>
                    <div class="wls-form-group">
                        <label>Webhook HMAC-SHA256 Secret <?php if ($notifierCfg['custom_webhook_secret'] !== ''): ?><span class="wls-badge wls-badge-success"><?= $lang === 'tr' ? 'Kayıtlı' : 'Configured' ?></span><?php endif; ?></label>
                        <input type="password" name="ntf_webhook_secret" autocomplete="off" placeholder="<?= $notifierCfg['custom_webhook_secret'] !== '' ? '••••••••' : 'Optional signing secret' ?>">
                    </div>
                </div>

                <div style="margin-top:8px;display:flex;flex-wrap:wrap;gap:8px;">
                    <?php
                    $evLabels = [
                        'low_balance' => $lang === 'tr' ? 'Düşük Bakiye / Runway' : 'Low Balance / Runway',
                        'delayed_provision' => $lang === 'tr' ? 'Gecikmeli Kurulum' : 'Delayed Provisioning',
                        'failed_upgrade' => $lang === 'tr' ? 'Başarısız Yükseltme' : 'Failed Upgrade',
                        'cancel_request' => $lang === 'tr' ? 'Yeni İptal Talebi' : 'New Cancel Request',
                        'renewal_risk' => $lang === 'tr' ? 'Yenileme Riski & Yetim' : 'Renewal Risk & Orphans',
                        'fx_drift' => $lang === 'tr' ? 'Kur (FX) Kayması' : 'FX Rate Drift',
                        'auto_renew' => $lang === 'tr' ? 'Oto Yenileme Özeti' : 'Auto-Renew Events',
                    ];
                    foreach ($evLabels as $ek => $el): ?>
                    <label style="display:inline-flex;align-items:center;gap:6px;padding:6px 11px;border-radius:8px;background:var(--wls-surface-2);border:1px solid var(--wls-border);font-size:0.78rem;cursor:pointer;">
                        <input type="checkbox" name="ntf_ev_<?= wls_e($ek) ?>" value="1" <?= !empty($notifierCfg['events'][$ek]) ? 'checked' : '' ?>>
                        <span><?= wls_e($el) ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </form>
    </main>
<script>
function sendNotifierTest() {
    var $btn = $("#btnTestNotifier").prop("disabled", true);
    $.post("ajax/banners.php", {action: "test_notifier"}, function(d) {
        $btn.prop("disabled", false);
        if (typeof window.wlsToast === "function") {
            window.wlsToast((d && d.message) ? d.message : "Done", (d && d.status === "success") ? "success" : "error");
        }
    }, "json").fail(function() {
        $btn.prop("disabled", false);
        if (typeof window.wlsToast === "function") window.wlsToast("Connection error", "error");
    });
}
</script>
</body>
</html>
