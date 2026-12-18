<?php
require_once __DIR__ . '/includes/wls_bootstrap.php';

$whmcsRoot = wls_find_whmcs_root_dir(__DIR__);
if ($whmcsRoot === null || !is_file($whmcsRoot . DIRECTORY_SEPARATOR . 'init.php')) {
    http_response_code(500);
    die('WHMCS init.php not found');
}
require $whmcsRoot . DIRECTORY_SEPARATOR . 'init.php';

wls_redirect_if_not_admin_session('client_home');

require_once __DIR__ . '/includes/layout.php';

$lang = wls_resolve_lang(true);
$isTr = ($lang === 'tr');

$extraStyles = '
    .fw-split { display: grid; grid-template-columns: 340px minmax(0, 1fr); gap: 18px; align-items: start; }
    .fw-group-list { display: flex; flex-direction: column; gap: 8px; }
    .fw-group-card {
        display: flex; flex-direction: column; gap: 6px; padding: 13px 14px;
        border-radius: 12px; border: 1px solid var(--wls-border); background: var(--wls-surface-2);
        cursor: pointer; transition: all 0.14s ease; text-align: left; width: 100%;
    }
    .fw-group-card:hover { border-color: var(--wls-border-strong); background: var(--wls-surface-3); }
    .fw-group-card.active { border-color: var(--wls-accent); background: var(--wls-accent-soft); box-shadow: 0 0 0 2px var(--wls-accent-soft); }
    .fw-locked-row {
        display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
        padding: 11px 14px; border-radius: 10px;
        background: var(--wls-warning-soft); border: 1px solid var(--wls-warning-border);
        color: var(--wls-text); font-size: 0.82rem; margin-bottom: 14px;
    }
    .fw-rule-table { width: 100%; border-collapse: collapse; font-size: 0.82rem; }
    .fw-rule-table th {
        text-align: left; padding: 9px 10px; font-size: 0.7rem; text-transform: uppercase;
        letter-spacing: 0.05em; color: var(--wls-text-muted); border-bottom: 1px solid var(--wls-border);
    }
    .fw-rule-table td { padding: 10px; border-bottom: 1px solid var(--wls-border); vertical-align: middle; }
    .fw-rule-table tr:last-child td { border-bottom: none; }
    @media (max-width: 1040px) { .fw-split { grid-template-columns: 1fr; } }
';
?>
<!DOCTYPE html>
<html lang="<?= wls_e($lang) ?>">
<head>
    <?php wls_render_head($isTr ? 'WLS Cloud Firewall' : 'WLS Cloud Firewall', $extraStyles); ?>
</head>
<body>
    <?php wls_render_sidebar('firewall', $lang); ?>

    <main class="wls-main">
        <div class="wls-page-header">
            <div>
                <div class="wls-page-kicker"><?= $isTr ? 'Ağ Güvenliği & Gelen Trafik Politikaları' : 'Network Security & Inbound Traffic Policies' ?></div>
                <h1><i class="fas fa-shield-alt"></i> Cloud Firewall</h1>
            </div>
            <div class="wls-page-actions">
                <button type="button" class="wls-btn wls-btn-secondary" id="fwRefreshBtn" onclick="loadFirewallOverview()">
                    <i class="fas fa-sync-alt"></i> <?= $isTr ? 'Yenile' : 'Refresh' ?>
                </button>
                <button type="button" class="wls-btn wls-btn-primary" id="fwCreateGroupBtn" onclick="openCreateGroupModal()">
                    <i class="fas fa-plus"></i> <?= $isTr ? 'Yeni Grup Oluştur' : 'New Firewall Group' ?>
                </button>
            </div>
        </div>

        <?php wls_render_page_guide('firewall', $lang); ?>

        <!-- 4 KPI Cards -->
        <div class="wls-stat-grid" style="margin-bottom:18px;">
            <div class="wls-stat-card">
                <div class="wls-stat-top"><span class="wls-stat-label"><?= $isTr ? 'Firewall Grupları' : 'Firewall Groups' ?></span><span class="wls-badge wls-badge-info wls-tabular" id="fwKpiQuota">0 / 50</span></div>
                <div class="wls-stat-value wls-tabular" id="fwKpiGroups">—</div>
                <div class="wls-stat-sub"><?= $isTr ? 'Reseller hesabı toplam grup limiti' : 'Reseller account group quota' ?></div>
            </div>
            <div class="wls-stat-card">
                <div class="wls-stat-top"><span class="wls-stat-label"><?= $isTr ? 'Aktif Kurallar' : 'Active Rules' ?></span><span class="wls-badge wls-badge-neutral">IN ACCEPT</span></div>
                <div class="wls-stat-value wls-tabular" id="fwKpiRules">—</div>
                <div class="wls-stat-sub"><?= $isTr ? 'Varsayılan gelen trafik: DROP' : 'Default inbound policy: DROP' ?></div>
            </div>
            <div class="wls-stat-card">
                <div class="wls-stat-top"><span class="wls-stat-label"><?= $isTr ? 'Korunan Sunucular' : 'Protected Servers' ?></span><span class="wls-badge wls-badge-success"><i class="fas fa-shield-alt"></i></span></div>
                <div class="wls-stat-value wls-tabular" style="color:var(--wls-success);" id="fwKpiLinked">—</div>
                <div class="wls-stat-sub"><?= $isTr ? 'Bir gruba bağlı aktif VM' : 'Active VMs attached to a group' ?></div>
            </div>
            <div class="wls-stat-card">
                <div class="wls-stat-top"><span class="wls-stat-label"><?= $isTr ? 'Korumasız Sunucular' : 'Unprotected Servers' ?></span><span class="wls-badge wls-badge-warning"><i class="fas fa-exclamation-triangle"></i></span></div>
                <div class="wls-stat-value wls-tabular" style="color:var(--wls-warning);" id="fwKpiUnprotected">—</div>
                <div class="wls-stat-sub"><?= $isTr ? 'Henüz firewall bağlanmamış' : 'No firewall group attached yet' ?></div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="wls-tabs" style="margin-bottom:16px;">
            <button type="button" class="wls-tab active" data-fw-tab="groups" onclick="switchFwTab('groups')">
                <i class="fas fa-layer-group"></i> <?= $isTr ? 'Güvenlik Grupları' : 'Firewall Groups' ?> <span class="wls-badge wls-badge-neutral" id="fwTabGroupsCnt">0</span>
            </button>
            <button type="button" class="wls-tab" data-fw-tab="servers" onclick="switchFwTab('servers')">
                <i class="fas fa-server"></i> <?= $isTr ? 'Sunucu Koruma Haritası' : 'Server Protection Map' ?> <span class="wls-badge wls-badge-neutral" id="fwTabServersCnt">0</span>
            </button>
        </div>

        <!-- TAB 1: GROUPS -->
        <div id="fwPaneGroups">
            <div class="fw-split">
                <div class="wls-card" style="padding:16px;">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
                        <strong style="font-size:0.88rem;"><?= $isTr ? 'Gruplar' : 'Groups' ?></strong>
                        <input type="text" class="wls-input" id="fwGroupSearch" placeholder="<?= $isTr ? 'Grup ara...' : 'Filter groups...' ?>" oninput="renderGroupsList()" style="width:170px;padding:6px 10px;font-size:0.78rem;">
                    </div>
                    <div id="fwGroupList" class="fw-group-list">
                        <div class="wls-empty"><i class="fas fa-spinner fa-spin"></i></div>
                    </div>
                </div>

                <div class="wls-card" style="padding:20px;" id="fwGroupDetailPane">
                    <div class="wls-empty" style="padding:52px 20px;">
                        <i class="fas fa-shield-alt" style="font-size:2rem;color:var(--wls-accent-text);margin-bottom:10px;display:block;"></i>
                        <strong style="display:block;margin-bottom:6px;"><?= $isTr ? 'Grup seçin veya yeni bir grup oluşturun' : 'Select a group or create a new one' ?></strong>
                        <span style="font-size:0.82rem;color:var(--wls-text-muted);"><?= $isTr ? 'Soldan bir Cloud Firewall grubu seçerek IPv4/IPv6 kurallarını ve bağlı sunucuları yönetebilirsiniz.' : 'Pick a Cloud Firewall group on the left to manage IPv4/IPv6 inbound rules and attached servers.' ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 2: SERVERS -->
        <div id="fwPaneServers" style="display:none;">
            <div class="wls-card" style="padding:18px;">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:14px;">
                    <strong style="font-size:0.9rem;"><i class="fas fa-server" style="color:var(--wls-accent-text);margin-right:6px;"></i><?= $isTr ? 'Filo Sunucu Koruma Durumu' : 'Fleet Server Protection Status' ?></strong>
                    <input type="text" class="wls-input" id="fwServerSearch" placeholder="<?= $isTr ? 'Sunucu, IP veya müşteri ara...' : 'Search server, IP, or client...' ?>" oninput="renderServersTable()" style="width:260px;padding:7px 11px;font-size:0.8rem;">
                </div>
                <div style="overflow-x:auto;">
                    <table class="fw-rule-table">
                        <thead>
                            <tr>
                                <th><?= $isTr ? 'Sunucu / WHMCS' : 'Server / WHMCS' ?></th>
                                <th><?= $isTr ? 'Müşteri' : 'Client' ?></th>
                                <th>IP</th>
                                <th><?= $isTr ? 'Durum' : 'Protection' ?></th>
                                <th><?= $isTr ? 'Bağlı Grup' : 'Attached Group' ?></th>
                                <th style="text-align:right;"><?= $isTr ? 'İşlem' : 'Actions' ?></th>
                            </tr>
                        </thead>
                        <tbody id="fwServersTbody">
                            <tr><td colspan="6" style="text-align:center;padding:30px;"><i class="fas fa-spinner fa-spin"></i></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <!-- Modal 1: Create / Edit Group -->
    <div class="wls-modal-backdrop" id="fwGroupModal" role="dialog" aria-modal="true" onclick="if(event.target===this) closeFwModal('fwGroupModal');">
        <div class="wls-modal-panel" style="max-width:480px;">
            <div class="wls-modal-head">
                <h3><i class="fas fa-shield-alt" style="color:var(--wls-accent-text);"></i> <span id="fwGroupModalTitle"><?= $isTr ? 'Yeni Grup' : 'New Group' ?></span></h3>
                <button type="button" class="wls-modal-close" aria-label="<?= $isTr ? 'Kapat' : 'Close' ?>" onclick="closeFwModal('fwGroupModal')"><i class="fas fa-times"></i></button>
            </div>
            <div class="wls-modal-body">
                <input type="hidden" id="fwEditGroupId" value="0">
                <div class="wls-form-group">
                    <label><?= $isTr ? 'Grup Adı (1–64 karakter)' : 'Group Name (1–64 chars)' ?></label>
                    <input type="text" id="fwGroupNameInput" maxlength="64" placeholder="<?= $isTr ? 'örn. Production Web' : 'e.g. Production Web' ?>">
                </div>
                <div class="wls-form-group">
                    <label><?= $isTr ? 'Açıklama (İsteğe bağlı)' : 'Description (Optional)' ?></label>
                    <input type="text" id="fwGroupDescInput" maxlength="255" placeholder="<?= $isTr ? 'örn. SSH + HTTP/HTTPS' : 'e.g. SSH + HTTP/HTTPS' ?>">
                </div>
                <div class="wls-form-group" id="fwGroupTplWrap" style="margin-bottom:0;">
                    <label><?= $isTr ? 'Başlangıç Şablonu' : 'Starter Template' ?></label>
                    <select id="fwGroupTplSelect">
                        <option value="basic"><?= $isTr ? 'Temel (SSH + ICMP)' : 'Basic (SSH + ICMP)' ?></option>
                        <option value="web"><?= $isTr ? 'Web Sunucusu (SSH, HTTP, HTTPS, ICMP)' : 'Web Server (SSH, HTTP, HTTPS, ICMP)' ?></option>
                        <option value="windows"><?= $isTr ? 'Windows (RDP + ICMP)' : 'Windows (RDP + ICMP)' ?></option>
                        <option value="empty"><?= $isTr ? 'Boş Grup (Tüm gelen trafik engelli)' : 'Empty Group (All inbound dropped)' ?></option>
                    </select>
                </div>
            </div>
            <div class="wls-modal-foot">
                <button type="button" class="wls-btn wls-btn-secondary" onclick="closeFwModal('fwGroupModal')"><?= $isTr ? 'İptal' : 'Cancel' ?></button>
                <button type="button" class="wls-btn wls-btn-primary" id="fwSaveGroupBtn" onclick="submitGroupForm()"><?= $isTr ? 'Kaydet' : 'Save' ?></button>
            </div>
        </div>
    </div>

    <!-- Modal 2: Add Inbound Rule -->
    <div class="wls-modal-backdrop" id="fwRuleModal" role="dialog" aria-modal="true" onclick="if(event.target===this) closeFwModal('fwRuleModal');">
        <div class="wls-modal-panel" style="max-width:500px;">
            <div class="wls-modal-head">
                <h3><i class="fas fa-plus-circle" style="color:var(--wls-accent-text);"></i> <?= $isTr ? 'Gelen Kural Ekle (IN ACCEPT)' : 'Add Inbound Rule (IN ACCEPT)' ?></h3>
                <button type="button" class="wls-modal-close" aria-label="<?= $isTr ? 'Kapat' : 'Close' ?>" onclick="closeFwModal('fwRuleModal')"><i class="fas fa-times"></i></button>
            </div>
            <div class="wls-modal-body">
                <div class="wls-grid-2" style="gap:12px;">
                    <div class="wls-form-group">
                        <label><?= $isTr ? 'IP Ailesi' : 'IP Family' ?></label>
                        <select id="fwRuleFamily">
                            <option value="4">IPv4</option>
                            <option value="6">IPv6</option>
                        </select>
                    </div>
                    <div class="wls-form-group">
                        <label><?= $isTr ? 'Servis / Protokol' : 'Service / Preset' ?></label>
                        <select id="fwRulePreset" onchange="onAdminPresetChange()"></select>
                    </div>
                </div>
                <div class="wls-form-group" id="fwRulePortWrap" style="display:none;">
                    <label><?= $isTr ? 'Port veya Port Aralığı' : 'Port or Port Range' ?></label>
                    <input type="text" id="fwRulePort" placeholder="8080 / 8000-8100">
                    <small style="color:var(--wls-text-muted);font-size:0.74rem;"><?= $isTr ? 'Tek port (8080), aralık (8000-8100) veya tüm portlar için boş bırakın.' : 'Single port (8080), range (8000-8100), or leave blank for all ports.' ?></small>
                </div>
                <div class="wls-form-group">
                    <label><?= $isTr ? 'Kaynak IP' : 'Source' ?></label>
                    <select id="fwRuleSourceType" onchange="onAdminSourceChange()">
                        <option value="any"><?= $isTr ? 'Her Yer (0.0.0.0/0 veya ::/0)' : 'Anywhere (Any)' ?></option>
                        <option value="myip" id="fwRuleMyIpOpt"><?= $isTr ? 'Benim IP Adresim' : 'My IP Address' ?></option>
                        <option value="cidr"><?= $isTr ? 'Özel IP / CIDR' : 'Custom IP / CIDR' ?></option>
                    </select>
                </div>
                <div class="wls-form-group" id="fwRuleCidrWrap" style="display:none;">
                    <label><?= $isTr ? 'IP veya CIDR Adresi' : 'IP or CIDR Address' ?></label>
                    <input type="text" id="fwRuleSource" placeholder="203.0.113.0/24">
                </div>
                <div class="wls-form-group" style="margin-bottom:0;">
                    <label><?= $isTr ? 'Not (İsteğe bağlı, maks. 64 kr.)' : 'Note (Optional, max 64 chars)' ?></label>
                    <input type="text" id="fwRuleNote" maxlength="64" placeholder="<?= $isTr ? 'örn. Ofis VPN' : 'e.g. Office VPN' ?>">
                </div>
            </div>
            <div class="wls-modal-foot">
                <button type="button" class="wls-btn wls-btn-secondary" onclick="closeFwModal('fwRuleModal')"><?= $isTr ? 'İptal' : 'Cancel' ?></button>
                <button type="button" class="wls-btn wls-btn-primary" id="fwAddRuleSubmitBtn" onclick="submitAddRule()"><?= $isTr ? 'Kuralı Ekle' : 'Add Rule' ?></button>
            </div>
        </div>
    </div>

    <!-- Modal 3: Quick Protect Server (create-attach) -->
    <div class="wls-modal-backdrop" id="fwQuickModal" role="dialog" aria-modal="true" onclick="if(event.target===this) closeFwModal('fwQuickModal');">
        <div class="wls-modal-panel" style="max-width:460px;">
            <div class="wls-modal-head">
                <h3><i class="fas fa-bolt" style="color:var(--wls-accent-text);"></i> <?= $isTr ? 'Hızlı Koruma (Grup Oluştur & Bağla)' : 'Quick Protect (Create & Attach)' ?></h3>
                <button type="button" class="wls-modal-close" aria-label="<?= $isTr ? 'Kapat' : 'Close' ?>" onclick="closeFwModal('fwQuickModal')"><i class="fas fa-times"></i></button>
            </div>
            <div class="wls-modal-body">
                <input type="hidden" id="fwQuickWlsSid" value="0">
                <div class="wls-form-group">
                    <label><?= $isTr ? 'Yeni Grup Adı' : 'New Group Name' ?></label>
                    <input type="text" id="fwQuickName" maxlength="64">
                </div>
                <div class="wls-form-group" style="margin-bottom:0;">
                    <label><?= $isTr ? 'Şablon' : 'Template' ?></label>
                    <select id="fwQuickTpl">
                        <option value="basic"><?= $isTr ? 'Temel (SSH + ICMP)' : 'Basic (SSH + ICMP)' ?></option>
                        <option value="web"><?= $isTr ? 'Web Sunucusu (SSH, HTTP, HTTPS, ICMP)' : 'Web Server (SSH, HTTP, HTTPS, ICMP)' ?></option>
                        <option value="windows"><?= $isTr ? 'Windows (RDP + ICMP)' : 'Windows (RDP + ICMP)' ?></option>
                        <option value="empty"><?= $isTr ? 'Boş Grup' : 'Empty Group' ?></option>
                    </select>
                </div>
            </div>
            <div class="wls-modal-foot">
                <button type="button" class="wls-btn wls-btn-secondary" onclick="closeFwModal('fwQuickModal')"><?= $isTr ? 'İptal' : 'Cancel' ?></button>
                <button type="button" class="wls-btn wls-btn-primary" id="fwQuickSubmitBtn" onclick="submitQuickProtect()"><?= $isTr ? 'Oluştur ve Bağla' : 'Create & Attach' ?></button>
            </div>
        </div>
    </div>

<script>
var fwIsTr = <?= $isTr ? 'true' : 'false' ?>;
var fwData = { meta: null, groups: [], servers: [], stats: {}, limits: { max_groups: 50, max_rules: 50, max_links: 200 }, admin_ip: '', admin_family: 4 };
var fwSelectedGroupId = 0;
var fwSelectedGroupDetail = null;

function fwEsc(s) {
    if (s === null || s === undefined) return '';
    return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
}
function closeFwModal(id) { $('#' + id).removeClass('open'); }
function switchFwTab(tab) {
    $('.wls-tab[data-fw-tab]').removeClass('active');
    $('.wls-tab[data-fw-tab="' + tab + '"]').addClass('active');
    $('#fwPaneGroups').toggle(tab === 'groups');
    $('#fwPaneServers').toggle(tab === 'servers');
}

function loadFirewallOverview(preserveGroupId) {
    var $btn = $('#fwRefreshBtn').prop('disabled', true);
    $btn.find('i').addClass('fa-spin');
    $.post('ajax/firewall.php', { action: 'overview' }, function(res) {
        $btn.prop('disabled', false);
        $btn.find('i').removeClass('fa-spin');
        if (!res || res.status !== 'success') {
            var errMsg = (res && res.message) || (fwIsTr ? 'Cloud Firewall verileri yüklenemedi.' : 'Failed to load Cloud Firewall data.');
            if (window.wlsToast) window.wlsToast(errMsg, 'error');
            $('#fwGroupList').html('<div class="wls-empty" style="color:var(--wls-danger);"><i class="fas fa-exclamation-triangle" style="display:block;margin-bottom:6px;"></i>' + fwEsc(errMsg) + '</div>');
            $('#fwServersTbody').html('<tr><td colspan="6" class="wls-empty" style="color:var(--wls-danger);">' + fwEsc(errMsg) + '</td></tr>');
            return;
        }
        fwData = res;
        var st = res.stats || {};
        var lim = res.limits || { max_groups: 50 };
        $('#fwKpiGroups').text(st.groups !== undefined ? st.groups : (res.groups || []).length);
        $('#fwKpiQuota').text((st.groups || 0) + ' / ' + (lim.max_groups || 50));
        $('#fwKpiRules').text(st.rules || 0);
        $('#fwKpiLinked').text(st.linked || 0);
        $('#fwKpiUnprotected').text(st.unprotected || 0);
        $('#fwTabGroupsCnt').text((res.groups || []).length);
        $('#fwTabServersCnt').text((res.servers || []).length);
        $('#fwCreateGroupBtn').prop('disabled', res.can_create === false);

        populatePresetDropdown();
        renderGroupsList();
        renderServersTable();

        var targetGid = preserveGroupId || fwSelectedGroupId;
        if (targetGid && (res.groups || []).some(function(g) { return Number(g.id) === Number(targetGid); })) {
            selectGroup(targetGid);
        } else if ((res.groups || []).length > 0) {
            selectGroup(res.groups[0].id);
        } else {
            fwSelectedGroupId = 0;
            fwSelectedGroupDetail = null;
            renderEmptyDetail();
        }
    }, 'json').fail(function(xhr) {
        $btn.prop('disabled', false);
        $btn.find('i').removeClass('fa-spin');
        var errTxt = (fwIsTr ? 'Bağlantı hatası (HTTP ' : 'Connection error (HTTP ') + (xhr ? xhr.status : 0) + ')';
        if (window.wlsToast) window.wlsToast(errTxt, 'error');
        $('#fwGroupList').html('<div class="wls-empty" style="color:var(--wls-danger);">' + fwEsc(errTxt) + '</div>');
        $('#fwServersTbody').html('<tr><td colspan="6" class="wls-empty" style="color:var(--wls-danger);">' + fwEsc(errTxt) + '</td></tr>');
    });
}

function populatePresetDropdown() {
    var presets = (fwData.meta && fwData.meta.presets) ? fwData.meta.presets : [];
    var html = '';
    presets.forEach(function(p) {
        var portTxt = p.fixed_port ? (' (' + p.fixed_port + ')') : '';
        html += '<option value="' + fwEsc(p.key) + '" data-custom="' + (p.custom_port ? '1' : '0') + '">' + fwEsc(p.label + portTxt) + '</option>';
    });
    $('#fwRulePreset').html(html);
    if (fwData.admin_ip) {
        $('#fwRuleMyIpOpt').text((fwIsTr ? 'Benim IP Adresim (' : 'My IP Address (') + fwData.admin_ip + ')');
    }
    onAdminPresetChange();
}

function onAdminPresetChange() {
    var isCustom = $('#fwRulePreset option:selected').attr('data-custom') === '1';
    $('#fwRulePortWrap').toggle(isCustom);
}
function onAdminSourceChange() {
    $('#fwRuleCidrWrap').toggle($('#fwRuleSourceType').val() === 'cidr');
}

function renderGroupsList() {
    var q = ($('#fwGroupSearch').val() || '').trim().toLowerCase();
    var groups = (fwData.groups || []).filter(function(g) {
        return !q || String(g.name || '').toLowerCase().indexOf(q) !== -1 || String(g.description || '').toLowerCase().indexOf(q) !== -1;
    });
    if (!groups.length) {
        $('#fwGroupList').html('<div class="wls-empty" style="padding:26px 10px;font-size:0.82rem;color:var(--wls-text-muted);">' + (fwIsTr ? 'Henüz güvenlik grubu yok.' : 'No firewall groups yet.') + '</div>');
        return;
    }
    var html = '';
    groups.forEach(function(g) {
        var act = Number(g.id) === Number(fwSelectedGroupId) ? ' active' : '';
        var stCls = g.status === 'active' ? 'wls-badge-success' : (g.status === 'error' ? 'wls-badge-danger' : 'wls-badge-warning');
        var ownerTag = g.whmcs_owner ? ('<span class="wls-badge wls-badge-info" style="font-size:0.65rem;">WHMCS #' + Number(g.whmcs_owner.whmcs_service_id || 0) + '</span>') : '';
        html += '<button type="button" class="fw-group-card' + act + ' js-fw-select-group" data-gid="' + Number(g.id || 0) + '">'
            + '<div style="display:flex;align-items:center;justify-content:space-between;gap:6px;">'
            + '  <strong style="font-size:0.86rem;color:var(--wls-text);">' + fwEsc(g.name) + '</strong>'
            + '  <span class="wls-badge ' + stCls + '" style="font-size:0.66rem;">' + fwEsc(g.status_label || g.status || 'active') + '</span>'
            + '</div>'
            + (g.description ? ('<div style="font-size:0.75rem;color:var(--wls-text-muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">' + fwEsc(g.description) + '</div>') : '')
            + '<div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;font-size:0.73rem;color:var(--wls-text-secondary);">'
            + '  <span><i class="fas fa-list-ul"></i> ' + (g.rules_count || 0) + ' ' + (fwIsTr ? 'kural' : 'rules') + '</span>'
            + '  <span><i class="fas fa-server"></i> ' + (g.links_count || 0) + ' ' + (fwIsTr ? 'sunucu' : 'servers') + '</span>'
            + ownerTag
            + '</div>'
            + '</button>';
    });
    $('#fwGroupList').html(html);
}

function renderEmptyDetail() {
    $('#fwGroupDetailPane').html('<div class="wls-empty" style="padding:52px 20px;"><i class="fas fa-shield-alt" style="font-size:2rem;color:var(--wls-accent-text);margin-bottom:10px;display:block;"></i><strong>' + (fwIsTr ? 'Henüz grup oluşturulmadı' : 'No firewall group selected') + '</strong></div>');
}

function selectGroup(gid) {
    fwSelectedGroupId = Number(gid);
    renderGroupsList();
    $('#fwGroupDetailPane').html('<div class="wls-empty" style="padding:48px;"><i class="fas fa-spinner fa-spin" style="font-size:1.5rem;"></i></div>');
    $.post('ajax/firewall.php', { action: 'group_detail', group_id: gid }, function(res) {
        if (!res || res.status !== 'success' || !res.group) {
            $('#fwGroupDetailPane').html('<div class="wls-empty" style="color:var(--wls-danger);">' + fwEsc((res && res.message) || 'Failed to load group') + '</div>');
            return;
        }
        fwSelectedGroupDetail = res.group;
        renderGroupDetail(res.group);
    }, 'json').fail(function(xhr) {
        $('#fwGroupDetailPane').html('<div class="wls-empty" style="color:var(--wls-danger);">' + (fwIsTr ? 'Bağlantı hatası (HTTP ' : 'Connection error (HTTP ') + (xhr ? xhr.status : 0) + ')</div>');
    });
}

function renderGroupDetail(g) {
    var v4 = (g.rules && g.rules.ipv4) ? g.rules.ipv4 : [];
    var v6 = (g.rules && g.rules.ipv6) ? g.rules.ipv6 : [];
    var links = g.links || [];
    var cands = g.candidates || [];

    var html = '<div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:14px;padding-bottom:14px;border-bottom:1px solid var(--wls-border);">'
        + '<div>'
        + '  <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">'
        + '    <h2 style="margin:0;font-size:1.12rem;">' + fwEsc(g.name) + '</h2>'
        + '    <span class="wls-badge wls-badge-neutral">#' + Number(g.id || 0) + ' • rev ' + Number(g.revision || 1) + '</span>'
        + '  </div>'
        + (g.description ? ('<div style="font-size:0.8rem;color:var(--wls-text-muted);margin-top:3px;">' + fwEsc(g.description) + '</div>') : '')
        + '</div>'
        + '<div style="display:flex;gap:8px;flex-wrap:wrap;">'
        + '  <button type="button" class="wls-btn wls-btn-primary wls-btn-sm" onclick="openAddRuleModal()"' + (g.can_add_rule === false ? ' disabled' : '') + '><i class="fas fa-plus"></i> ' + (fwIsTr ? 'Kural Ekle' : 'Add Rule') + '</button>'
        + '  <button type="button" class="wls-btn wls-btn-secondary wls-btn-sm" onclick="openEditGroupModal()"><i class="fas fa-pen"></i> ' + (fwIsTr ? 'Düzenle' : 'Edit') + '</button>'
        + '  <button type="button" class="wls-btn wls-btn-danger wls-btn-sm" onclick="deleteSelectedGroup()"><i class="fas fa-trash-alt"></i> ' + (fwIsTr ? 'Grubu Sil' : 'Delete') + '</button>'
        + '</div>'
        + '</div>';

    if (g.no_ssh) {
        html += '<div class="wls-alert wls-alert-warning" style="margin-bottom:12px;"><i class="fas fa-exclamation-triangle"></i> <span>' + (fwIsTr ? 'Uyarı: Bu grupta SSH (TCP 22) kuralı tanımlı değil. Linux sunuculara SSH erişiminiz kesilebilir.' : 'Warning: No SSH (TCP 22) rule is defined in this group. SSH access to Linux servers may be blocked.') + '</span></div>';
    }

    html += '<div class="fw-locked-row">'
        + '  <div><i class="fas fa-lock" style="margin-right:6px;color:var(--wls-warning);"></i><strong>' + (fwIsTr ? 'Kilitli Politika:' : 'Locked Policy:') + '</strong> '
        + (fwIsTr ? 'Giden SMTP (TCP 25) varsayılan olarak engellidir (OUT DROP). Eşleşmeyen tüm gelen trafik DROP edilir.' : 'Outbound SMTP (TCP 25) is blocked by default (OUT DROP). All unmatched inbound traffic is DROPPED.') + '</div>'
        + '  <span class="wls-badge wls-badge-warning">OUT TCP 25 DROP</span>'
        + '</div>';

    // Rules Tables
    html += '<h3 style="font-size:0.86rem;margin:0 0 8px;"><i class="fas fa-list-ul" style="color:var(--wls-accent-text);margin-right:6px;"></i>' + (fwIsTr ? 'Gelen Kurallar (IN ACCEPT)' : 'Inbound Rules (IN ACCEPT)') + ' <span class="wls-badge wls-badge-neutral">' + (g.rules_count || 0) + ' / ' + ((fwData.limits && fwData.limits.max_rules) || 50) + '</span></h3>';
    html += renderRulesTableHtml(v4.concat(v6));

    // Linked Servers Section
    html += '<div style="margin-top:22px;padding-top:16px;border-top:1px solid var(--wls-border);">'
        + '<div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:10px;">'
        + '  <h3 style="font-size:0.86rem;margin:0;"><i class="fas fa-server" style="color:var(--wls-accent-text);margin-right:6px;"></i>' + (fwIsTr ? 'Bağlı Sunucular' : 'Attached Servers') + ' <span class="wls-badge wls-badge-neutral">' + links.length + '</span></h3>';

    if (cands.length > 0) {
        html += '<div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">'
            + '<select class="wls-input" id="fwAttachCandSelect" style="padding:6px 10px;font-size:0.78rem;min-width:210px;width:auto;">';
        cands.forEach(function(cd) {
            var lbl = (cd.whmcs ? ('WHMCS #' + cd.whmcs.whmcs_service_id + ' — ' + (cd.whmcs.whmcs_domain || cd.domain)) : (cd.domain || ('WLS #' + cd.service_id))) + (cd.ip ? (' (' + cd.ip + ')') : '');
            html += '<option value="' + Number(cd.service_id || 0) + '">' + fwEsc(lbl) + '</option>';
        });
        html += '</select><button type="button" class="wls-btn wls-btn-primary wls-btn-sm" onclick="attachCandidateServer()"><i class="fas fa-link"></i> ' + (fwIsTr ? 'Bağla' : 'Attach') + '</button></div>';
    }
    html += '</div>';

    if (!links.length) {
        html += '<div style="font-size:0.8rem;color:var(--wls-text-muted);padding:12px 0;">' + (fwIsTr ? 'Bu gruba henüz bağlı sunucu yok.' : 'No servers attached to this group yet.') + '</div>';
    } else {
        html += '<table class="fw-rule-table"><thead><tr><th>' + (fwIsTr ? 'Sunucu' : 'Server') + '</th><th>IP</th><th>' + (fwIsTr ? 'Durum' : 'State') + '</th><th style="text-align:right;">' + (fwIsTr ? 'İşlem' : 'Actions') + '</th></tr></thead><tbody>';
        links.forEach(function(lk) {
            var stCls = lk.state === 'active' ? 'wls-badge-success' : (lk.state === 'error' ? 'wls-badge-danger' : 'wls-badge-warning');
            var whInfo = lk.whmcs ? ('<strong>WHMCS #' + Number(lk.whmcs.whmcs_service_id || 0) + '</strong> • ' + fwEsc(lk.whmcs.whmcs_domain || lk.domain) + '<div style="font-size:0.73rem;color:var(--wls-text-muted);">' + fwEsc(lk.whmcs.client_name) + '</div>') : ('<strong>WLS #' + Number(lk.service_id || 0) + '</strong> • ' + fwEsc(lk.domain || lk.title));
            html += '<tr>'
                + '<td>' + whInfo + '</td>'
                + '<td style="font-family:monospace;">' + fwEsc(lk.ip || '—') + '</td>'
                + '<td><span class="wls-badge ' + stCls + '">' + fwEsc(lk.state_label || lk.state) + '</span>' + (lk.message ? ('<div style="font-size:0.72rem;color:var(--wls-danger);margin-top:2px;">' + fwEsc(lk.message) + '</div>') : '') + '</td>'
                + '<td style="text-align:right;white-space:nowrap;">'
                + (lk.can_reapply ? ('<button type="button" class="wls-btn wls-btn-secondary wls-btn-sm js-fw-reapply" style="margin-right:6px;" data-gid="' + Number(g.id || 0) + '" data-wsid="' + Number(lk.service_id || 0) + '"><i class="fas fa-redo"></i></button>') : '')
                + '<button type="button" class="wls-btn wls-btn-danger wls-btn-sm js-fw-detach" data-gid="' + Number(g.id || 0) + '" data-wsid="' + Number(lk.service_id || 0) + '"><i class="fas fa-unlink"></i> ' + (fwIsTr ? 'Ayır' : 'Detach') + '</button>'
                + '</td></tr>';
        });
        html += '</tbody></table>';
    }
    html += '</div>';

    $('#fwGroupDetailPane').html(html);
}

function renderRulesTableHtml(rules) {
    if (!rules.length) {
        return '<div style="padding:18px;text-align:center;border:1px dashed var(--wls-border);border-radius:10px;font-size:0.82rem;color:var(--wls-text-muted);">' + (fwIsTr ? 'Henüz izin verilen gelen kural yok (tüm gelen trafik DROP edilir).' : 'No inbound allow rules yet (all inbound traffic is DROPPED).') + '</div>';
    }
    var html = '<div style="overflow-x:auto;"><table class="fw-rule-table"><thead><tr><th>IP</th><th>' + (fwIsTr ? 'Servis' : 'Service') + '</th><th>' + (fwIsTr ? 'Protokol / Port' : 'Proto / Port') + '</th><th>' + (fwIsTr ? 'Kaynak' : 'Source') + '</th><th>' + (fwIsTr ? 'Not' : 'Note') + '</th><th style="text-align:right;"></th></tr></thead><tbody>';
    rules.forEach(function(r) {
        html += '<tr>'
            + '<td><span class="wls-badge ' + (Number(r.family) === 6 ? 'wls-badge-info' : 'wls-badge-neutral') + '">IPv' + (Number(r.family) === 6 ? 6 : 4) + '</span></td>'
            + '<td><strong>' + fwEsc(r.label || r.preset) + '</strong></td>'
            + '<td style="font-family:monospace;">' + fwEsc(String(r.proto || '').toUpperCase()) + (r.port_display ? (' / ' + fwEsc(r.port_display)) : '') + '</td>'
            + '<td style="font-family:monospace;">' + fwEsc(r.source_display || r.source || 'Any') + '</td>'
            + '<td style="color:var(--wls-text-muted);">' + fwEsc(r.note || '—') + '</td>'
            + '<td style="text-align:right;"><button type="button" class="wls-btn wls-btn-danger wls-btn-sm js-fw-del-rule" data-rid="' + Number(r.id || 0) + '"><i class="fas fa-trash-alt"></i></button></td>'
            + '</tr>';
    });
    html += '</tbody></table></div>';
    return html;
}

function renderServersTable() {
    var q = ($('#fwServerSearch').val() || '').trim().toLowerCase();
    var srvs = (fwData.servers || []).filter(function(s) {
        if (!q) return true;
        var hay = [s.service_id, s.domain, s.ip, s.product, s.linked_group, s.whmcs ? s.whmcs.whmcs_service_id : '', s.whmcs ? s.whmcs.whmcs_domain : '', s.whmcs ? s.whmcs.client_name : ''].join(' ').toLowerCase();
        return hay.indexOf(q) !== -1;
    });
    if (!srvs.length) {
        $('#fwServersTbody').html('<tr><td colspan="6" style="text-align:center;padding:24px;color:var(--wls-text-muted);">' + (fwIsTr ? 'Sunucu bulunamadı.' : 'No servers found.') + '</td></tr>');
        return;
    }
    var html = '';
    srvs.forEach(function(s) {
        var wh = s.whmcs;
        var srvCell = wh
            ? ('<strong>WHMCS #' + Number(wh.whmcs_service_id || 0) + '</strong> • ' + fwEsc(wh.whmcs_domain || s.domain) + '<div style="font-size:0.73rem;color:var(--wls-text-muted);">WLS #' + Number(s.service_id || 0) + ' • ' + fwEsc(s.product || '') + '</div>')
            : ('<strong>WLS #' + Number(s.service_id || 0) + '</strong> • ' + fwEsc(s.domain || s.title) + '<div style="font-size:0.73rem;color:var(--wls-text-muted);">' + fwEsc(s.product || '') + '</div>');
        var cliCell = wh ? fwEsc(wh.client_name || ('Client #' + wh.whmcs_userid)) : '<span style="color:var(--wls-text-muted);">—</span>';
        var protBadge = s.linked_group_id
            ? ('<span class="wls-badge ' + (s.link_state === 'active' ? 'wls-badge-success' : 'wls-badge-warning') + '"><i class="fas fa-shield-alt"></i> ' + fwEsc(s.link_state || 'active') + '</span>')
            : ('<span class="wls-badge wls-badge-neutral">' + (fwIsTr ? 'Korumasız' : 'Unprotected') + '</span>');
        var grpCell = s.linked_group_id
            ? ('<a href="javascript:void(0)" class="js-fw-jump-group" data-gid="' + Number(s.linked_group_id || 0) + '" style="font-weight:700;color:var(--wls-accent-text);">' + fwEsc(s.linked_group || ('#' + Number(s.linked_group_id || 0))) + '</a>')
            : '<span style="color:var(--wls-text-muted);">—</span>';
        var acts = '';
        if (s.linked_group_id) {
            acts += '<button type="button" class="wls-btn wls-btn-secondary wls-btn-sm js-fw-reapply" style="margin-right:6px;" data-gid="' + Number(s.linked_group_id || 0) + '" data-wsid="' + Number(s.service_id || 0) + '"><i class="fas fa-redo"></i></button>';
            acts += '<button type="button" class="wls-btn wls-btn-danger wls-btn-sm js-fw-detach" data-gid="' + Number(s.linked_group_id || 0) + '" data-wsid="' + Number(s.service_id || 0) + '"><i class="fas fa-unlink"></i> ' + (fwIsTr ? 'Ayır' : 'Detach') + '</button>';
        } else if (s.usable) {
            var defName = (wh && wh.whmcs_domain) ? ('svc-' + wh.whmcs_service_id + '-' + wh.whmcs_domain) : ('srv-' + s.service_id);
            acts += '<button type="button" class="wls-btn wls-btn-primary wls-btn-sm js-fw-quick-protect" data-wsid="' + Number(s.service_id) + '" data-def-name="' + fwEsc(defName) + '"><i class="fas fa-bolt"></i> ' + (fwIsTr ? 'Hızlı Koru' : 'Quick Protect') + '</button>';
        } else {
            acts += '<span class="wls-badge wls-badge-neutral">' + (fwIsTr ? 'Uygun değil' : 'Not usable') + '</span>';
        }
        html += '<tr><td>' + srvCell + '</td><td>' + cliCell + '</td><td style="font-family:monospace;">' + fwEsc(s.ip || '—') + '</td><td>' + protBadge + '</td><td>' + grpCell + '</td><td style="text-align:right;white-space:nowrap;">' + acts + '</td></tr>';
    });
    $('#fwServersTbody').html(html);
}

/* ---------- Actions ---------- */
function openCreateGroupModal() {
    $('#fwEditGroupId').val('0');
    $('#fwGroupModalTitle').text(fwIsTr ? 'Yeni Firewall Grubu' : 'New Firewall Group');
    $('#fwGroupNameInput').val('');
    $('#fwGroupDescInput').val('');
    $('#fwGroupTplSelect').val('basic');
    $('#fwGroupTplWrap').show();
    $('#fwGroupModal').addClass('open');
}
function openEditGroupModal() {
    if (!fwSelectedGroupDetail) return;
    $('#fwEditGroupId').val(String(fwSelectedGroupDetail.id));
    $('#fwGroupModalTitle').text(fwIsTr ? 'Grubu Düzenle' : 'Edit Firewall Group');
    $('#fwGroupNameInput').val(fwSelectedGroupDetail.name || '');
    $('#fwGroupDescInput').val(fwSelectedGroupDetail.description || '');
    $('#fwGroupTplWrap').hide();
    $('#fwGroupModal').addClass('open');
}
function submitGroupForm() {
    var gid = Number($('#fwEditGroupId').val() || 0);
    var name = ($('#fwGroupNameInput').val() || '').trim();
    var desc = ($('#fwGroupDescInput').val() || '').trim();
    var tpl = $('#fwGroupTplSelect').val() || 'basic';
    if (!name) { if (window.wlsToast) window.wlsToast(fwIsTr ? 'Grup adı zorunludur.' : 'Group name is required.', 'error'); return; }
    var $b = $('#fwSaveGroupBtn').prop('disabled', true);
    var payload = gid > 0
        ? { action: 'update_group', group_id: gid, name: name, description: desc }
        : { action: 'create_group', name: name, description: desc, template: tpl };
    $.post('ajax/firewall.php', payload, function(res) {
        $b.prop('disabled', false);
        if (res && res.status === 'success') {
            closeFwModal('fwGroupModal');
            if (window.wlsToast) window.wlsToast(res.message || 'Saved', 'success');
            loadFirewallOverview((res.group && res.group.id) || gid);
        } else {
            if (window.wlsToast) window.wlsToast((res && res.message) || 'Failed', 'error');
        }
    }, 'json').fail(function() { $b.prop('disabled', false); if (window.wlsToast) window.wlsToast(fwIsTr ? 'Bağlantı hatası' : 'Connection error', 'error'); });
}
function deleteSelectedGroup() {
    if (!fwSelectedGroupDetail) return;
    var msg = fwIsTr ? ('"' + fwSelectedGroupDetail.name + '" grubu silinsin ve bağlı sunucular ayrılsın mı?') : ('Delete group "' + fwSelectedGroupDetail.name + '" and detach all linked servers?');
    if (!window.confirm(msg)) return;
    $.post('ajax/firewall.php', { action: 'delete_group', group_id: fwSelectedGroupDetail.id }, function(res) {
        if (res && res.status === 'success') {
            if (window.wlsToast) window.wlsToast(res.message || 'Deleted', 'success');
            fwSelectedGroupId = 0;
            loadFirewallOverview();
        } else {
            if (window.wlsToast) window.wlsToast((res && res.message) || 'Failed', 'error');
        }
    }, 'json').fail(function() { if (window.wlsToast) window.wlsToast(fwIsTr ? 'Bağlantı hatası' : 'Connection error', 'error'); });
}
function openAddRuleModal() {
    if (!fwSelectedGroupId) return;
    $('#fwRuleFamily').val('4');
    $('#fwRulePort').val('');
    $('#fwRuleSourceType').val('any');
    $('#fwRuleSource').val('');
    $('#fwRuleNote').val('');
    onAdminPresetChange();
    onAdminSourceChange();
    $('#fwRuleModal').addClass('open');
}
function submitAddRule() {
    if (!fwSelectedGroupId) return;
    var $b = $('#fwAddRuleSubmitBtn').prop('disabled', true);
    $.post('ajax/firewall.php', {
        action: 'add_rule',
        group_id: fwSelectedGroupId,
        family: $('#fwRuleFamily').val(),
        preset: $('#fwRulePreset').val(),
        port: $('#fwRulePort').val(),
        source_type: $('#fwRuleSourceType').val(),
        source: $('#fwRuleSource').val(),
        note: $('#fwRuleNote').val()
    }, function(res) {
        $b.prop('disabled', false);
        if (res && res.status === 'success') {
            closeFwModal('fwRuleModal');
            var m = res.message || 'Rule added';
            if (res.smtp_warning) m += ' (SMTP outbound TCP 25 remains blocked)';
            if (window.wlsToast) window.wlsToast(m, 'success');
            loadFirewallOverview(fwSelectedGroupId);
        } else {
            if (window.wlsToast) window.wlsToast((res && res.message) || 'Failed', 'error');
        }
    }, 'json').fail(function() { $b.prop('disabled', false); if (window.wlsToast) window.wlsToast(fwIsTr ? 'Bağlantı hatası' : 'Connection error', 'error'); });
}
function deleteRule(rid) {
    if (!fwSelectedGroupId) return;
    if (!window.confirm(fwIsTr ? 'Bu kural silinsin mi?' : 'Delete this rule?')) return;
    $.post('ajax/firewall.php', { action: 'delete_rule', group_id: fwSelectedGroupId, rule_id: rid }, function(res) {
        if (res && res.status === 'success') {
            if (window.wlsToast) window.wlsToast(res.message || 'Rule deleted', 'success');
            loadFirewallOverview(fwSelectedGroupId);
        } else {
            if (window.wlsToast) window.wlsToast((res && res.message) || 'Failed', 'error');
        }
    }, 'json').fail(function() { if (window.wlsToast) window.wlsToast(fwIsTr ? 'Bağlantı hatası' : 'Connection error', 'error'); });
}
function attachCandidateServer() {
    var wsid = Number($('#fwAttachCandSelect').val() || 0);
    if (!fwSelectedGroupId || !wsid) return;
    $.post('ajax/firewall.php', { action: 'attach_server', group_id: fwSelectedGroupId, wls_service_id: wsid }, function(res) {
        if (res && res.status === 'success') {
            if (window.wlsToast) window.wlsToast(res.message || 'Attached', 'success');
            loadFirewallOverview(fwSelectedGroupId);
        } else {
            if (window.wlsToast) window.wlsToast((res && res.message) || 'Failed', 'error');
        }
    }, 'json').fail(function() { if (window.wlsToast) window.wlsToast(fwIsTr ? 'Bağlantı hatası' : 'Connection error', 'error'); });
}
function detachServer(gid, wsid) {
    if (!window.confirm(fwIsTr ? 'Sunucu güvenlik duvarı grubundan ayrılsın mı?' : 'Detach this server from the firewall group?')) return;
    $.post('ajax/firewall.php', { action: 'detach_server', group_id: gid, wls_service_id: wsid }, function(res) {
        if (res && res.status === 'success') {
            if (window.wlsToast) window.wlsToast(res.message || 'Detached', 'success');
            loadFirewallOverview(fwSelectedGroupId || gid);
        } else {
            if (window.wlsToast) window.wlsToast((res && res.message) || 'Failed', 'error');
        }
    }, 'json').fail(function() { if (window.wlsToast) window.wlsToast(fwIsTr ? 'Bağlantı hatası' : 'Connection error', 'error'); });
}
function reapplyServer(gid, wsid) {
    $.post('ajax/firewall.php', { action: 'reapply_server', group_id: gid, wls_service_id: wsid }, function(res) {
        if (res && res.status === 'success') {
            if (window.wlsToast) window.wlsToast(res.message || 'Reapplied', 'success');
            loadFirewallOverview(fwSelectedGroupId || gid);
        } else {
            if (window.wlsToast) window.wlsToast((res && res.message) || 'Failed', 'error');
        }
    }, 'json').fail(function() { if (window.wlsToast) window.wlsToast(fwIsTr ? 'Bağlantı hatası' : 'Connection error', 'error'); });
}
function openQuickProtectModal(wsid, defName) {
    $('#fwQuickWlsSid').val(String(wsid));
    $('#fwQuickName').val(defName.slice(0, 64));
    $('#fwQuickTpl').val('basic');
    $('#fwQuickModal').addClass('open');
}
function submitQuickProtect() {
    var wsid = Number($('#fwQuickWlsSid').val() || 0);
    var name = ($('#fwQuickName').val() || '').trim();
    var tpl = $('#fwQuickTpl').val() || 'basic';
    if (!wsid || !name) return;
    var $b = $('#fwQuickSubmitBtn').prop('disabled', true);
    $.post('ajax/firewall.php', { action: 'create_attach', wls_service_id: wsid, name: name, template: tpl }, function(res) {
        $b.prop('disabled', false);
        if (res && res.status === 'success') {
            closeFwModal('fwQuickModal');
            if (window.wlsToast) window.wlsToast(res.message || 'Protected!', 'success');
            loadFirewallOverview(res.group_id || 0);
        } else {
            if (window.wlsToast) window.wlsToast((res && res.message) || 'Failed', 'error');
        }
    }, 'json').fail(function() { $b.prop('disabled', false); if (window.wlsToast) window.wlsToast(fwIsTr ? 'Bağlantı hatası' : 'Connection error', 'error'); });
}

$(function() {
    $(document).on('click', '.js-fw-select-group', function() {
        selectGroup(Number($(this).attr('data-gid') || 0));
    });
    $(document).on('click', '.js-fw-jump-group', function() {
        switchFwTab('groups');
        selectGroup(Number($(this).attr('data-gid') || 0));
    });
    $(document).on('click', '.js-fw-del-rule', function() {
        deleteRule(Number($(this).attr('data-rid') || 0));
    });
    $(document).on('click', '.js-fw-reapply', function() {
        reapplyServer(Number($(this).attr('data-gid') || 0), Number($(this).attr('data-wsid') || 0));
    });
    $(document).on('click', '.js-fw-detach', function() {
        detachServer(Number($(this).attr('data-gid') || 0), Number($(this).attr('data-wsid') || 0));
    });
    $(document).on('click', '.js-fw-quick-protect', function() {
        openQuickProtectModal(Number($(this).attr('data-wsid') || 0), $(this).attr('data-def-name') || '');
    });
    $(document).on('keyup', function(e) {
        if (e.key === 'Escape') {
            closeFwModal('fwGroupModal');
            closeFwModal('fwRuleModal');
            closeFwModal('fwQuickModal');
        }
    });
    loadFirewallOverview();
});
</script>
</body>
</html>
