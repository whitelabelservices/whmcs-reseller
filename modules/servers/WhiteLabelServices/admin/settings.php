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
require_once dirname(__DIR__) . '/lib/WlsTelemetry.php';
require_once dirname(__DIR__) . '/lib/WlsClusterConsole.php';

$lang = wls_resolve_lang(true);

 
$message = '';
$messageType = '';
$forceClusterRefresh = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    wls_require_admin_csrf(false);
    if ($_POST['action'] === 'refresh_clusters') {
        $forceClusterRefresh = true;
        $message = $lang === 'tr' ? 'Küme önbelleği Cloudflare KV üzerinden yenilendi.' : 'Cluster cache refreshed from Cloudflare KV.';
        $messageType = 'success';
    } elseif ($_POST['action'] === 'save_settings') {
        $promoCode = trim((string) ($_POST['promo_code'] ?? ''));
        $promoFallbackRetry = isset($_POST['promo_fallback_retry']) ? 1 : 0;
        $provisioningAlertHours = max(1, min(168, (int) ($_POST['provisioning_alert_hours'] ?? 24)));
        $defaultMargin = max(0.0, min(500.0, (float) ($_POST['default_margin'] ?? 20)));
        $debugMode = isset($_POST['debug_mode']) ? 1 : 0;
        $rawConfigEndpoint = trim((string) ($_POST['wls_config_endpoint'] ?? ''));
        $rawConsoleCustomDomain = trim((string) ($_POST['console_custom_domain'] ?? ''));
        $portalTicketDeptId = trim((string) ($_POST['portal_ticket_dept_id'] ?? ''));
        if ($portalTicketDeptId !== '' && !preg_match('/^[0-9]+$/', $portalTicketDeptId)) {
            $portalTicketDeptId = '';
        }
        $configEndpoint = '';
        if ($rawConfigEndpoint !== '') {
            if (preg_match('#^https://[A-Za-z0-9.-]+(?::\d+)?(?:/.*)?$#i', $rawConfigEndpoint)) {
                $configEndpoint = rtrim($rawConfigEndpoint, '/');
            } else {
                $message = $lang === 'tr' ? 'Hata: Config Endpoint geçerli bir HTTPS URL olmalıdır.' : 'Error: Config Endpoint must be a valid HTTPS URL.';
                $messageType = 'error';
            }
        }
        $consoleCustomDomain = '';
        if ($messageType !== 'error' && $rawConsoleCustomDomain !== '') {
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
                    ['setting_key' => 'default_margin'],
                    ['setting_value' => $defaultMargin, 'updated_at' => date('Y-m-d H:i:s')]
                );
                
                Capsule::table('mod_wls_settings')->updateOrInsert(
                    ['setting_key' => 'debug_mode'],
                    ['setting_value' => $debugMode, 'updated_at' => date('Y-m-d H:i:s')]
                );

                Capsule::table('mod_wls_settings')->updateOrInsert(
                    ['setting_key' => 'wls_config_endpoint'],
                    ['setting_value' => $configEndpoint, 'updated_at' => date('Y-m-d H:i:s')]
                );

                Capsule::table('mod_wls_settings')->updateOrInsert(
                    ['setting_key' => 'console_custom_domain'],
                    ['setting_value' => $consoleCustomDomain, 'updated_at' => date('Y-m-d H:i:s')]
                );

                Capsule::table('mod_wls_settings')->updateOrInsert(
                    ['setting_key' => 'portal_ticket_dept_id'],
                    ['setting_value' => $portalTicketDeptId, 'updated_at' => date('Y-m-d H:i:s')]
                );

                $forceClusterRefresh = true;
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
$currentMargin = 20;
$currentDebugMode = 0;
$currentConfigEndpoint = '';
$currentConsoleCustomDomain = '';
$currentTicketDeptId = '';

try {
    if (Capsule::schema()->hasTable('mod_wls_settings')) {
        $rows = Capsule::table('mod_wls_settings')
            ->whereIn('setting_key', ['promo_code', 'promo_fallback_retry', 'provisioning_alert_hours', 'default_margin', 'debug_mode', 'wls_config_endpoint', 'console_custom_domain', 'portal_ticket_dept_id'])
            ->get();
        foreach ($rows as $row) {
            if ($row->setting_key === 'promo_code') $currentPromoCode = (string) $row->setting_value;
            if ($row->setting_key === 'promo_fallback_retry') $currentPromoFallback = intval($row->setting_value);
            if ($row->setting_key === 'provisioning_alert_hours') $currentProvisioningAlertHours = max(1, min(168, intval($row->setting_value)));
            if ($row->setting_key === 'default_margin') $currentMargin = floatval($row->setting_value);
            if ($row->setting_key === 'debug_mode') $currentDebugMode = intval($row->setting_value);
            if ($row->setting_key === 'wls_config_endpoint') $currentConfigEndpoint = (string) $row->setting_value;
            if ($row->setting_key === 'console_custom_domain') $currentConsoleCustomDomain = (string) $row->setting_value;
            if ($row->setting_key === 'portal_ticket_dept_id') $currentTicketDeptId = (string) $row->setting_value;
        }
    }
} catch (Exception $e) {}

$loadedClusters = [];
$activeConfigEndpoint = WLS_CONFIG_ENDPOINT;
$activeConsoleWsHost = 'whmcs.whitelabelservices.us';
try {
    $activeConfigEndpoint = WlsClusterConsole::getConfigEndpoint();
    $activeConsoleWsHost = WlsClusterConsole::getConsoleWsHost();
    $loadedClusters = WlsClusterConsole::fetchClustersFromRegistry($forceClusterRefresh);
} catch (Throwable $e) {
    $loadedClusters = [];
}

$t = [
    'settings' => $lang === 'tr' ? 'Ayarlar' : 'Settings',
    'promo_code' => $lang === 'tr' ? 'Promosyon Kodu' : 'Promotion Code',
    'promo_code_desc' => $lang === 'tr' ? 'Tüm siparişlerde WLS API\'sine gönderilir. Belirli bir üründe kuponu kapatmak için o ürünün WHMCS Modül Ayarlarına NONE yazabilirsiniz.' : 'Sent with all orders to the WLS API. Enter NONE in a product\'s WHMCS Module Settings to disable the global coupon for that product.',
    'promo_fallback_retry' => $lang === 'tr' ? 'Kupon geçersizse siparişi kuponsuz otomatik devam ettir' : 'Auto-retry order without coupon if coupon is rejected',
    'promo_fallback_desc' => $lang === 'tr' ? 'Örn. coupon_not_applicable_1 hatasında kupon çıkarılıp sipariş normal fiyattan tekrar denenir ve Activity Log\'a kaydedilir. Kapalıysa (güvenli mod) sipariş durdurulup net hata gösterilir.' : 'If the portal returns a coupon error (e.g. coupon_not_applicable_1), automatically retry without the coupon and log a warning. When disabled (safe mode), the order stops with a clear error to protect your margin.',
    'provisioning_alert_hours' => $lang === 'tr' ? 'Aktivasyon Gecikme Uyarı Süresi (Saat)' : 'Provisioning Delay Alert Threshold (Hours)',
    'provisioning_alert_desc' => $lang === 'tr' ? 'Sipariş sonrası 0-30 dk her cron, 30 dk-6 sa 5 dk\'da bir, 6 sa sonrası 15 dk\'da bir kontrol edilir. Bu süre aşılırsa yöneticiye 1 kez bildirim gönderilir ve saatlik izlemeye geçilir (varsayılan: 24 saat).' : 'Checks run every cron for 0-30m, every 5m for 30m-6h, every 15m up to this threshold, then hourly with a one-time admin alert (default: 24 hours).',
    'default_margin' => $lang === 'tr' ? 'Varsayılan Kar Marjı (%)' : 'Default Profit Margin (%)',
    'default_margin_desc' => $lang === 'tr' ? 'Yeni ürün fiyatlandırması için varsayılan marj' : 'Default margin for new product pricing',
    'save' => $lang === 'tr' ? 'Ayarları Kaydet' : 'Save Settings',
    'order_settings' => $lang === 'tr' ? 'Sipariş Ayarları' : 'Order Settings',
    'general_settings' => $lang === 'tr' ? 'Genel Ayarlar' : 'General Settings',
    'debug_mode' => $lang === 'tr' ? 'Debug Modu' : 'Debug Mode',
    'debug_mode_desc' => $lang === 'tr' ? 'Etkinleştirildiğinde API istekleri ve yanıtları System Activity Log\'a kaydedilir' : 'When enabled, API requests and responses are logged to System Activity Log',
    'developer_settings' => $lang === 'tr' ? 'Geliştirici Ayarları' : 'Developer Settings',
    'ticket_dept_id' => $lang === 'tr' ? 'Portal Destek Departman ID' : 'Portal Ticket Department ID',
    'ticket_dept_desc' => $lang === 'tr' ? 'Otomatik iletilen destek talepleri için varsayılan portal departman ID (opsiyonel)' : 'Default portal department ID for forwarded tickets (optional)',
    'cluster_settings' => $lang === 'tr' ? 'Çoklu Lokasyon Konsol Kümeleri (Cloudflare KV)' : 'Multi-Location Console Clusters (Cloudflare KV)',
    'config_endpoint' => $lang === 'tr' ? 'Cluster Config Endpoint (HTTPS)' : 'Cluster Config Endpoint (HTTPS)',
    'config_endpoint_desc' => $lang === 'tr' ? 'Boş bırakılırsa varsayılan kullanılır: ' . WLS_CONFIG_ENDPOINT : 'Leave blank to use default: ' . WLS_CONFIG_ENDPOINT,
    'console_custom_domain' => $lang === 'tr' ? 'Özel Konsol Alan Adı / CNAME (Opsiyonel)' : 'Custom Console Domain / CNAME (Optional)',
    'console_custom_domain_desc' => $lang === 'tr'
        ? 'Son kullanıcı konsol sayfası her zaman sizin WHMCS alan adınızda açılır. İsterseniz WebSocket bağlantısının da kendi alan adınızdan (örn. console.alanadiniz.com) geçmesi için DNS\'inizde CNAME → whmcs.whitelabelservices.us oluşturup buraya yazabilirsiniz. Boş bırakılırsa varsayılan Worker tüneli kullanılır.'
        : 'The customer console page always opens on your own WHMCS domain. Optionally, add a DNS CNAME pointing your subdomain (e.g. console.yourdomain.com) to whmcs.whitelabelservices.us and enter it here so WebSocket traffic also uses your brand domain. Leave blank to use the default Worker tunnel.',
    'active_ws_host' => $lang === 'tr' ? 'Aktif Konsol WebSocket Tüneli' : 'Active Console WebSocket Tunnel',
    'refresh_clusters' => $lang === 'tr' ? 'Küme Önbelleğini Yenile' : 'Refresh Cluster Cache',
    'module_version' => $lang === 'tr' ? 'Modül Sürümü' : 'Module Version',
    'no_clusters' => $lang === 'tr' ? 'Küme bulunamadı' : 'No clusters loaded',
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
        <div class="wls-page-header">
            <h1><i class="fas fa-cog"></i> <?= $t['settings'] ?></h1>
        </div>
        
        <?php if ($message): ?>
        <div class="wls-alert wls-alert-<?= $messageType ?>">
            <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
            <?= htmlspecialchars($message) ?>
        </div>
        <?php endif; ?>
        
        <form method="POST">
            <input type="hidden" name="token" value="<?= wls_e(wls_admin_csrf_token()) ?>">
            <input type="hidden" name="action" value="save_settings">
            
            <div class="wls-card">
                <div class="wls-card-header">
                    <i class="fas fa-shopping-cart"></i>
                    <h2><?= $t['order_settings'] ?></h2>
                </div>
                
                <div class="wls-form-group">
                    <label for="promo_code"><?= $t['promo_code'] ?></label>
                    <input type="text" id="promo_code" name="promo_code" 
                           value="<?= wls_e($currentPromoCode) ?>" 
                           placeholder="PROMO2024">
                    <div class="hint"><?= $t['promo_code_desc'] ?></div>
                </div>

                <div class="wls-form-group" style="margin-top: 16px;">
                    <label for="promo_fallback_retry" style="display: flex; align-items: center; gap: 12px; cursor: pointer;">
                        <input type="checkbox" id="promo_fallback_retry" name="promo_fallback_retry" value="1"
                               <?= $currentPromoFallback ? 'checked' : '' ?>
                               style="width: 20px; height: 20px; cursor: pointer;">
                        <span><?= $t['promo_fallback_retry'] ?></span>
                    </label>
                    <div class="hint"><?= $t['promo_fallback_desc'] ?></div>
                </div>

                <div class="wls-form-group" style="margin-top: 16px;">
                    <label for="provisioning_alert_hours"><?= $t['provisioning_alert_hours'] ?></label>
                    <input type="number" id="provisioning_alert_hours" name="provisioning_alert_hours"
                           value="<?= (int) $currentProvisioningAlertHours ?>"
                           min="1" max="168" step="1">
                    <div class="hint"><?= $t['provisioning_alert_desc'] ?></div>
                </div>
            </div>
            
            <div class="wls-card">
                <div class="wls-card-header">
                    <i class="fas fa-sliders-h"></i>
                    <h2><?= $t['general_settings'] ?></h2>
                </div>
                
                <div class="wls-form-group">
                    <label for="default_margin"><?= $t['default_margin'] ?></label>
                    <input type="number" id="default_margin" name="default_margin" 
                           value="<?= $currentMargin ?>" 
                           min="0" max="500" step="0.1">
                    <div class="hint"><?= $t['default_margin_desc'] ?></div>
                </div>

                <div class="wls-form-group" style="margin-top: 16px;">
                    <label for="portal_ticket_dept_id"><?= $t['ticket_dept_id'] ?></label>
                    <input type="text" id="portal_ticket_dept_id" name="portal_ticket_dept_id" 
                           value="<?= wls_e($currentTicketDeptId) ?>" 
                           placeholder="1">
                    <div class="hint"><?= $t['ticket_dept_desc'] ?></div>
                </div>
            </div>

            <div class="wls-card">
                <div class="wls-card-header">
                    <i class="fas fa-globe"></i>
                    <h2><?= $t['cluster_settings'] ?></h2>
                </div>

                <div class="wls-form-group">
                    <label for="wls_config_endpoint"><?= $t['config_endpoint'] ?></label>
                    <input type="url" id="wls_config_endpoint" name="wls_config_endpoint"
                           value="<?= wls_e($currentConfigEndpoint) ?>"
                           placeholder="<?= wls_e(WLS_CONFIG_ENDPOINT) ?>">
                    <div class="hint"><?= wls_e($t['config_endpoint_desc']) ?></div>
                </div>

                <div class="wls-form-group">
                    <label for="console_custom_domain"><?= $t['console_custom_domain'] ?></label>
                    <input type="text" id="console_custom_domain" name="console_custom_domain"
                           value="<?= wls_e($currentConsoleCustomDomain) ?>"
                           placeholder="console.yourdomain.com">
                    <div class="hint"><?= wls_e($t['console_custom_domain_desc']) ?></div>
                    <div class="hint" style="margin-top: 6px;">
                        <?= wls_e($t['active_ws_host']) ?>: <code>wss://<?= wls_e($activeConsoleWsHost) ?>/v1/console/ws</code>
                    </div>
                </div>
            </div>

            <div class="wls-card">
                <div class="wls-card-header">
                    <i class="fas fa-bug"></i>
                    <h2><?= $t['developer_settings'] ?></h2>
                </div>
                
                <div class="wls-form-group">
                    <label for="debug_mode" style="display: flex; align-items: center; gap: 12px; cursor: pointer;">
                        <input type="checkbox" id="debug_mode" name="debug_mode" value="1" 
                               <?= $currentDebugMode ? 'checked' : '' ?>
                               style="width: 20px; height: 20px; cursor: pointer;">
                        <span><?= $t['debug_mode'] ?></span>
                    </label>
                    <div class="hint"><?= $t['debug_mode_desc'] ?> &bull; <?= $t['module_version'] ?>: <strong>v<?= wls_e(WLS_MODULE_VERSION) ?></strong></div>
                </div>
            </div>
            
            <button type="submit" class="wls-btn wls-btn-primary">
                <i class="fas fa-save"></i> <?= $t['save'] ?>
            </button>
        </form>

        <div class="wls-card" style="margin-top: 24px;">
            <div class="wls-card-header" style="justify-content: space-between; flex-wrap: wrap; gap: 10px;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-network-wired"></i>
                    <h2><?= $t['cluster_settings'] ?> (<?= count($loadedClusters) ?>)</h2>
                </div>
                <form method="POST" style="margin: 0;">
                    <input type="hidden" name="token" value="<?= wls_e(wls_admin_csrf_token()) ?>">
                    <input type="hidden" name="action" value="refresh_clusters">
                    <button type="submit" class="wls-btn" style="background: rgba(59, 130, 246, 0.2); color: #93c5fd; border: 1px solid rgba(59, 130, 246, 0.35);">
                        <i class="fas fa-sync-alt"></i> <?= $t['refresh_clusters'] ?>
                    </button>
                </form>
            </div>
            <div class="hint" style="margin-bottom: 12px;">Endpoint: <code><?= wls_e($activeConfigEndpoint) ?>/v1/clusters</code></div>
            <?php if (empty($loadedClusters)): ?>
                <p style="color: #64748b;"><?= $t['no_clusters'] ?></p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="wls-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Location</th>
                                <th>Endpoint</th>
                                <th>Mode</th>
                                <th>Priority</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($loadedClusters as $cl): ?>
                            <tr>
                                <td><code><?= wls_e($cl['id'] ?? '-') ?></code></td>
                                <td><?= wls_e($cl['name'] ?? '-') ?></td>
                                <td><span class="wls-badge wls-badge-info"><?= wls_e(strtoupper((string) ($cl['location'] ?? '-'))) ?></span></td>
                                <td><code><?= wls_e(($cl['api_host'] ?? '-') . ':' . ($cl['api_port'] ?? 8006)) ?></code></td>
                                <td><?= wls_e($cl['console_mode'] ?? 'proxy') ?></td>
                                <td><?= (int) ($cl['priority'] ?? 100) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
