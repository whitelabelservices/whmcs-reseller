<?php

require_once __DIR__ . '/includes/wls_bootstrap.php';

$whmcsRoot = wls_find_whmcs_root_dir(__DIR__);
if ($whmcsRoot === null || !is_file($whmcsRoot . DIRECTORY_SEPARATOR . 'init.php')) {
    die('WHMCS init.php not found');
}
require $whmcsRoot . DIRECTORY_SEPARATOR . 'init.php';

use WHMCS\Database\Capsule;

wls_redirect_if_not_admin_session('client_home');

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__) . '/lib/TokenManager.php';

$lang = wls_resolve_lang(true);
$adminBase = wls_get_admin_base_url();

$rows = [];
try {
    WLSTokenManager::ensureTablesExist();
    if (Capsule::schema()->hasTable('mod_wls_vps')) {
        $q = Capsule::table('mod_wls_vps as v')
            ->join('tblhosting as h', 'h.id', '=', 'v.id')
            ->join('tblproducts as p', 'p.id', '=', 'h.packageid')
            ->leftJoin('tblclients as c', 'c.id', '=', 'h.userid')
            ->where('p.servertype', 'WhiteLabelServices')
            ->whereNotIn('h.domainstatus', ['Cancelled', 'Terminated'])
            ->where(function ($w) {
                $w->whereIn('v.status', ['Pending', 'provisioning'])
                    ->orWhereNull('v.vm_built')
                    ->orWhere('v.vm_built', '=', 0)
                    ->orWhere(function ($w2) {
                        $w2->whereNotNull('v.wls_service_id')
                            ->where(function ($w3) {
                                $w3->whereNull('v.wls_vm_id')
                                    ->orWhereNull('v.vm_status')
                                    ->orWhere('v.vm_status', '=', '');
                            });
                    });
            })
            ->select([
                'v.id as service_id',
                'v.wls_service_id',
                'v.wls_vm_id',
                'v.vm_built',
                'v.vm_status',
                'v.status as wls_row_status',
                'v.updated_at as vps_updated',
                'h.userid',
                'h.domain',
                'h.domainstatus',
            ])
            ->selectRaw('COALESCE(CONCAT(c.firstname, \' \', c.lastname), \'\') as client_name')
            ->orderBy('v.id', 'desc')
            ->limit(200);

        $rawRows = $q->get();
        $rows = is_array($rawRows) ? $rawRows : (is_object($rawRows) && method_exists($rawRows, 'all') ? $rawRows->all() : []);
    }
} catch (Throwable $e) {
    $rows = [];
}

$t = [
    'kicker' => $lang === 'tr' ? 'Hizmet Senkronizasyon Merkezi' : 'Service Synchronization Center',
    'title' => $lang === 'tr' ? 'Bağlı Hizmetler' : 'Linked Services',
    'desc' => $lang === 'tr'
        ? 'Portal API yanıt veriyor ancak WHMCS’te vm_built / VM durumu güncellenmediyse müşteri alanında “Preparing Your VPS” takılır. Buradan aynı cron mantığını veya doğrudan API VM senkronunu tetikleyebilirsiniz.'
        : 'If the portal API works but WHMCS never got vm_built / VM status, the client area stays on “Preparing Your VPS”. Trigger the same check as cron or pull VM details from the API here.',
    'card_title' => $lang === 'tr' ? 'Takılı / Eksik Senkron Kayıtları' : 'Stuck or Incomplete Sync Records',
    'service_id' => $lang === 'tr' ? 'Hizmet ID' : 'Service ID',
    'wls_sid' => $lang === 'tr' ? 'WLS Servis' : 'WLS Service',
    'wls_vid' => $lang === 'tr' ? 'WLS VM' : 'WLS VM',
    'client' => $lang === 'tr' ? 'Müşteri' : 'Client',
    'domain' => $lang === 'tr' ? 'Alan / Etiket' : 'Domain / Label',
    'whmcs_status' => $lang === 'tr' ? 'WHMCS Durum' : 'WHMCS Status',
    'vm_built' => 'vm_built',
    'vm_status' => 'vm_status',
    'row_status' => $lang === 'tr' ? 'Satır Durumu' : 'Row Status',
    'actions' => $lang === 'tr' ? 'İşlemler' : 'Actions',
    'btn_check' => $lang === 'tr' ? 'Durum Kontrolü' : 'Status Check',
    'btn_sync' => $lang === 'tr' ? 'API Senkron' : 'Sync VM',
    'empty' => $lang === 'tr' ? 'Şu an takılı veya eksik senkronlu kayıt yok — tüm hizmetler sağlıklı.' : 'No stuck or incomplete sync records — all services look healthy.',
    'working' => $lang === 'tr' ? 'İşleniyor…' : 'Working…',
    'search_ph' => $lang === 'tr' ? 'Domain, müşteri veya ID ara...' : 'Search domain, client or ID...',
];
?>
<!DOCTYPE html>
<html lang="<?= wls_e($lang) ?>">
<head>
    <?php wls_render_head('WLS ' . $t['title']); ?>
</head>
<body>
    <?php wls_render_sidebar('linked_services', $lang); ?>
    <main class="wls-main">
        <div class="wls-page-header">
            <div>
                <div class="wls-page-kicker"><?= wls_e($t['kicker']) ?></div>
                <h1><i class="fas fa-link"></i> <?= wls_e($t['title']) ?></h1>
            </div>
            <div class="wls-page-actions">
                <input type="text" id="linkedSearch" class="wls-input" style="width:240px;" placeholder="<?= wls_e($t['search_ph']) ?>">
            </div>
        </div>

        <?php wls_render_page_guide('linked_services', $lang); ?>

        <div class="wls-card">
            <div class="wls-card-header">
                <div class="wls-card-header-left">
                    <i class="fas fa-server"></i>
                    <h2><?= wls_e($t['card_title']) ?></h2>
                </div>
                <span class="wls-badge <?= count($rows) > 0 ? 'wls-badge-warning' : 'wls-badge-success' ?> wls-tabular">
                    <?= count($rows) ?>
                </span>
            </div>
            <div class="table-responsive">
                <table class="wls-table" id="linkedTable">
                    <thead>
                        <tr>
                            <th><?= wls_e($t['service_id']) ?></th>
                            <th><?= wls_e($t['wls_sid']) ?></th>
                            <th><?= wls_e($t['wls_vid']) ?></th>
                            <th><?= wls_e($t['client']) ?></th>
                            <th><?= wls_e($t['domain']) ?></th>
                            <th><?= wls_e($t['whmcs_status']) ?></th>
                            <th><?= wls_e($t['vm_built']) ?></th>
                            <th><?= wls_e($t['vm_status']) ?></th>
                            <th><?= wls_e($t['row_status']) ?></th>
                            <th><?= wls_e($t['actions']) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rows)): ?>
                        <tr>
                            <td colspan="10" style="text-align:center;padding:44px 16px;color:var(--wls-text-muted);">
                                <i class="fas fa-check-circle" style="font-size:2rem;color:var(--wls-emerald);margin-bottom:10px;display:block;"></i>
                                <?= wls_e($t['empty']) ?>
                            </td>
                        </tr>
                        <?php else: foreach ($rows as $r):
                            $sid = (int) $r->service_id;
                            $uid = (int) $r->userid;
                            $serviceLink = $uid ? ($adminBase . '/clientsservices.php?userid=' . $uid . '&id=' . $sid) : '';
                            $isBuilt = isset($r->vm_built) && (int) $r->vm_built;
                        ?>
                        <tr data-sid="<?= $sid ?>">
                            <td class="wls-tabular">
                                <?php if ($serviceLink): ?>
                                    <a href="<?= wls_e($serviceLink) ?>" target="_blank" rel="noopener noreferrer" style="font-weight:600;">#<?= $sid ?></a>
                                <?php else: ?>
                                    <strong>#<?= $sid ?></strong>
                                <?php endif; ?>
                            </td>
                            <td class="wls-tabular"><?= $r->wls_service_id !== null && $r->wls_service_id !== '' ? wls_e((string) $r->wls_service_id) : '—' ?></td>
                            <td class="wls-tabular"><?= $r->wls_vm_id !== null && $r->wls_vm_id !== '' ? wls_e((string) $r->wls_vm_id) : '—' ?></td>
                            <td><?= wls_e(trim($r->client_name ?? '')) ?: '—' ?></td>
                            <td style="font-weight:600;"><?= wls_e($r->domain ?? '') ?></td>
                            <td><span class="wls-badge wls-badge-neutral"><?= wls_e($r->domainstatus ?? '') ?></span></td>
                            <td><span class="wls-badge <?= $isBuilt ? 'wls-badge-success' : 'wls-badge-warning' ?>"><?= $isBuilt ? '1' : '0' ?></span></td>
                            <td><code><?= wls_e((string) ($r->vm_status ?? '—')) ?></code></td>
                            <td><span class="wls-badge wls-badge-info"><?= wls_e((string) ($r->wls_row_status ?? '—')) ?></span></td>
                            <td>
                                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                    <button type="button" class="wls-btn wls-btn-secondary wls-btn-sm js-wls-trigger" data-action="vm_check"><?= wls_e($t['btn_check']) ?></button>
                                    <button type="button" class="wls-btn wls-btn-primary wls-btn-sm js-wls-trigger" data-action="sync_vm"><?= wls_e($t['btn_sync']) ?></button>
                                </div>
                                <span class="js-wls-msg" style="font-size:0.75rem;color:var(--wls-text-muted);display:block;margin-top:4px;"></span>
                            </td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
    <script>
    (function() {
        var searchInput = document.getElementById('linkedSearch');
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                var q = this.value.toLowerCase().trim();
                document.querySelectorAll('#linkedTable tbody tr[data-sid]').forEach(function(tr) {
                    tr.style.display = (!q || tr.textContent.toLowerCase().indexOf(q) !== -1) ? '' : 'none';
                });
            });
        }

        var ajaxUrl = 'ajax/trigger_stuck_service.php';
        document.querySelectorAll('tr[data-sid]').forEach(function(tr) {
            tr.querySelectorAll('.js-wls-trigger').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    var sid = tr.getAttribute('data-sid');
                    var action = btn.getAttribute('data-action');
                    var msg = tr.querySelector('.js-wls-msg');
                    btn.disabled = true;
                    msg.textContent = <?= json_encode($t['working'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                    fetch(ajaxUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-Token': window.WLS_CSRF_TOKEN || '',
                            'Content-Type': 'application/x-www-form-urlencoded',
                            'Accept': 'application/json'
                        },
                        body: 'service_id=' + encodeURIComponent(sid) + '&action=' + encodeURIComponent(action) + '&token=' + encodeURIComponent(window.WLS_CSRF_TOKEN || '')
                    }).then(function(r) {
                        return r.text().then(function(text) {
                            var data = null;
                            try {
                                data = text ? JSON.parse(text) : null;
                            } catch (e) {
                                throw new Error('HTTP ' + r.status + ' — Yanıt JSON değil.');
                            }
                            if (!r.ok && (!data || !data.message)) {
                                throw new Error('HTTP ' + r.status);
                            }
                            return data;
                        });
                    }).then(function(data) {
                        var ok = !!(data && data.success);
                        var out = (data && data.message) ? data.message : (ok ? 'OK' : 'Error');
                        msg.textContent = out;
                        msg.style.color = ok ? 'var(--wls-emerald)' : 'var(--wls-rose)';
                        if (window.wlsToast) wlsToast(out, ok ? 'success' : 'error');
                    }).catch(function(err) {
                        msg.textContent = (err && err.message) ? err.message : 'Request failed';
                        msg.style.color = 'var(--wls-rose)';
                    }).finally(function() {
                        btn.disabled = false;
                    });
                });
            });
        });
    })();
    </script>
</body>
</html>
