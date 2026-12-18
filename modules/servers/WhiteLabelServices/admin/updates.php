<?php
require_once __DIR__ . '/includes/wls_bootstrap.php';

$whmcsRoot = wls_find_whmcs_root_dir(__DIR__);
if ($whmcsRoot === null || !is_file($whmcsRoot . DIRECTORY_SEPARATOR . 'init.php')) {
    http_response_code(500);
    die('WHMCS init.php not found');
}
require $whmcsRoot . DIRECTORY_SEPARATOR . 'init.php';

wls_redirect_if_not_admin_session('client_home');

require_once dirname(__DIR__) . '/WhiteLabelServices.php';
require_once __DIR__ . '/includes/layout.php';

$lang = wls_resolve_lang(true);
$isTr = ($lang === 'tr');

$extraStyles = '
    .upd-grid { display: grid; grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr); gap: 18px; align-items: start; margin-bottom: 18px; }
    .upd-preflight-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; margin-top: 12px; }
    .upd-pf-item {
        display: flex; align-items: flex-start; gap: 10px; padding: 10px 12px;
        border-radius: 10px; background: var(--wls-surface-2); border: 1px solid var(--wls-border);
        font-size: 0.8rem;
    }
    .upd-pf-item.ok i { color: var(--wls-success); }
    .upd-pf-item.fail { border-color: var(--wls-danger-border); background: var(--wls-danger-soft); }
    .upd-pf-item.fail i { color: var(--wls-danger); }
    .upd-changelog {
        background: var(--wls-surface-2); border: 1px solid var(--wls-border); border-radius: 11px;
        padding: 14px 16px; font-size: 0.82rem; line-height: 1.55; white-space: pre-wrap;
        max-height: 240px; overflow-y: auto; color: var(--wls-text-secondary);
    }
    .upd-policy-grid { display: flex; flex-direction: column; gap: 10px; margin-top: 12px; }
    .upd-policy-card {
        display: flex; align-items: flex-start; gap: 12px; padding: 13px 14px;
        border-radius: 12px; border: 1px solid var(--wls-border); background: var(--wls-surface-2);
        cursor: pointer; transition: all 0.14s ease;
    }
    .upd-policy-card:hover { border-color: var(--wls-border-strong); }
    .upd-policy-card.active { border-color: var(--wls-accent); background: var(--wls-accent-soft); box-shadow: 0 0 0 2px var(--wls-accent-soft); }
    .upd-policy-card input[type="radio"] { margin-top: 3px; accent-color: var(--wls-accent); }
    .upd-confirm-box {
        display: flex; align-items: flex-start; gap: 10px; padding: 12px 14px;
        border-radius: 10px; background: var(--wls-warning-soft); border: 1px solid var(--wls-warning-border);
        font-size: 0.82rem; cursor: pointer; margin-top: 14px;
    }
    .upd-confirm-box input { margin-top: 2px; }
    @media (max-width: 1080px) {
        .upd-grid { grid-template-columns: 1fr; }
    }
    @media (max-width: 640px) {
        .upd-preflight-grid { grid-template-columns: 1fr; }
    }
';
?>
<!DOCTYPE html>
<html lang="<?= wls_e($lang) ?>">
<head>
    <?php wls_render_head($isTr ? 'WLS Modül Güncellemeleri' : 'WLS Module Updates', $extraStyles); ?>
</head>
<body>
    <?php wls_render_sidebar('updates', $lang); ?>

    <main class="wls-main">
        <div class="wls-page-header">
            <div>
                <div class="wls-page-kicker"><?= $isTr ? 'İMZALI GITHUB RELEASES & OTOMATİK YEDEKLEME' : 'SIGNED GITHUB RELEASES & AUTO-BACKUP' ?></div>
                <h1><i class="fas fa-cloud-download-alt"></i> <?= $isTr ? 'Güncelleme Merkezi' : 'Update Center' ?></h1>
            </div>
            <div class="wls-page-actions">
                <a href="<?= wls_e(WlsUpdater::GITHUB_RELEASES_URL) ?>" target="_blank" rel="noopener noreferrer" class="wls-btn wls-btn-secondary">
                    <i class="fab fa-github"></i> GitHub Releases
                </a>
                <button type="button" class="wls-btn wls-btn-primary" id="updCheckBtn" onclick="checkUpdatesNow()">
                    <i class="fas fa-sync-alt"></i> <?= $isTr ? 'Şimdi Kontrol Et' : 'Check Now' ?>
                </button>
            </div>
        </div>

        <?php wls_render_page_guide('updates', $lang); ?>

        <!-- Last Operation Result Banner -->
        <div id="updLastResultBanner" style="display:none;margin-bottom:16px;"></div>

        <!-- 4 KPI Cards -->
        <div class="wls-stat-grid" style="margin-bottom:18px;">
            <div class="wls-stat-card">
                <div class="wls-stat-top"><span class="wls-stat-label"><?= $isTr ? 'Kurulu Sürüm' : 'Installed Version' ?></span><span class="wls-badge wls-badge-neutral">WHMCS</span></div>
                <div class="wls-stat-value wls-tabular" id="updKpiCurrent">v<?= wls_e(WlsUpdater::getCurrentVersion()) ?></div>
                <div class="wls-stat-sub">PHP <?= wls_e(PHP_VERSION) ?></div>
            </div>
            <div class="wls-stat-card">
                <div class="wls-stat-top"><span class="wls-stat-label"><?= $isTr ? 'GitHub Son Sürüm' : 'Latest Signed Release' ?></span><span class="wls-badge wls-badge-neutral" id="updKpiSigBadge">—</span></div>
                <div class="wls-stat-value wls-tabular" id="updKpiLatest">—</div>
                <div class="wls-stat-sub" id="updKpiCheckedAt">—</div>
            </div>
            <div class="wls-stat-card">
                <div class="wls-stat-top"><span class="wls-stat-label"><?= $isTr ? 'Otomatik Güncelleme' : 'Auto-Update Policy' ?></span><span class="wls-badge wls-badge-info" id="updKpiModeBadge">—</span></div>
                <div class="wls-stat-value" style="font-size:1.05rem;" id="updKpiModeLabel">—</div>
                <div class="wls-stat-sub"><?= $isTr ? 'Major sürümler daima manuel onaylı' : 'Major upgrades always require approval' ?></div>
            </div>
            <div class="wls-stat-card">
                <div class="wls-stat-top"><span class="wls-stat-label"><?= $isTr ? 'Yedek Kasası' : 'Verified Backups' ?></span><span class="wls-badge wls-badge-success"><i class="fas fa-shield-alt"></i> SHA-256</span></div>
                <div class="wls-stat-value wls-tabular" id="updKpiBackups">0</div>
                <div class="wls-stat-sub"><?= $isTr ? 'Son 3 yedek otomatik saklanır' : 'Last 3 pre-update backups retained' ?></div>
            </div>
        </div>

        <!-- Main 2-Column Workspace -->
        <div class="upd-grid">
            <!-- LEFT: Release Details + Preflight Verification -->
            <div class="wls-card" style="padding:20px;">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:14px;">
                    <div>
                        <strong style="font-size:0.96rem;"><i class="fas fa-box-open" style="color:var(--wls-accent-text);margin-right:7px;"></i><?= $isTr ? 'Sürüm Durumu & Ön-Kontrol (Preflight)' : 'Release Status & Preflight Check' ?></strong>
                    </div>
                    <span class="wls-badge wls-badge-neutral" id="updStatusPill">—</span>
                </div>

                <div id="updReleaseBox">
                    <div class="wls-empty" style="padding:28px;"><i class="fas fa-spinner fa-spin"></i></div>
                </div>

                <div style="margin-top:18px;padding-top:16px;border-top:1px solid var(--wls-border);">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;">
                        <strong style="font-size:0.86rem;"><i class="fas fa-clipboard-check" style="color:var(--wls-accent-text);margin-right:6px;"></i><?= $isTr ? 'Sistem Ön-Kontrol Matrisi (Teyitli)' : 'System Preflight Matrix' ?></strong>
                        <span class="wls-badge wls-badge-neutral" id="updPreflightBadge">—</span>
                    </div>
                    <div id="updPreflightWarnings" style="display:none;margin-top:10px;"></div>
                    <div class="upd-preflight-grid" id="updPreflightGrid"></div>
                </div>
            </div>

            <!-- RIGHT: Auto-Update Policy -->
            <div class="wls-card" style="padding:20px;">
                <strong style="font-size:0.96rem;display:block;margin-bottom:4px;"><i class="fas fa-sliders-h" style="color:var(--wls-accent-text);margin-right:7px;"></i><?= $isTr ? 'Otomatik Güncelleme Politikası' : 'Auto-Update Policy' ?></strong>
                <p style="font-size:0.79rem;color:var(--wls-text-muted);margin:0;">
                    <?= $isTr ? 'Yeni sürümler 12 saatte bir ETag ile kontrol edilir. Otomatik güncelleme kapalıyken yalnızca bildirim alırsınız.' : 'Releases are checked every 12h via ETag. When off, you receive notifications and update manually with 1 click.' ?>
                </p>

                <div class="upd-policy-grid" id="updPolicyCards">
                    <label class="upd-policy-card" data-policy="notify_only">
                        <input type="radio" name="upd_auto_mode" value="notify_only">
                        <div>
                            <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                <strong style="font-size:0.85rem;"><?= $isTr ? 'Kapalı — Sadece Bildir & 1-Tık Kur' : 'Off — Notify Only & 1-Click Install' ?></strong>
                                <span class="wls-badge wls-badge-success" style="font-size:0.65rem;"><?= $isTr ? 'Varsayılan' : 'Default' ?></span>
                            </div>
                            <div style="font-size:0.76rem;color:var(--wls-text-muted);margin-top:3px;"><?= $isTr ? 'Hiçbir dosya izniniz olmadan değiştirilmez. Yeni sürüm çıktığında panelde ve bildirim kanallarında uyarı görürsünüz.' : 'No files change without your explicit confirmation. Alerts notify you when a signed release is ready.' ?></div>
                        </div>
                    </label>

                    <label class="upd-policy-card" data-policy="patch_only">
                        <input type="radio" name="upd_auto_mode" value="patch_only">
                        <div>
                            <strong style="font-size:0.85rem;"><?= $isTr ? 'Sadece Hata & Güvenlik Yamaları (1.2.x)' : 'Patch & Security Fixes Only (1.2.x)' ?></strong>
                            <div style="font-size:0.76rem;color:var(--wls-text-muted);margin-top:3px;"><?= $isTr ? 'Yalnızca son rakamı artan uyumlu yamaları otomatik yedek alıp kurar; Minor ve Major sürümler manuel onay bekler.' : 'Automatically backs up and installs patch releases; Minor and Major releases stay manual.' ?></div>
                        </div>
                    </label>

                    <label class="upd-policy-card" data-policy="minor_and_patch">
                        <input type="radio" name="upd_auto_mode" value="minor_and_patch">
                        <div>
                            <strong style="font-size:0.85rem;"><?= $isTr ? 'Tüm Kararlı Minor + Patch Sürümleri (1.x.x)' : 'All Stable Minor + Patch Releases (1.x.x)' ?></strong>
                            <div style="font-size:0.76rem;color:var(--wls-text-muted);margin-top:3px;"><?= $isTr ? 'Yeni özellik ve yama sürümlerini otomatik yedek + sağlık testi ile uygular. Major (2.x.x) sürümler her zaman manuel kalır.' : 'Installs stable feature & patch updates with verified backup + auto-rollback. Major (2.x.x) stays manual.' ?></div>
                        </div>
                    </label>
                </div>

                <div style="margin-top:14px;display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
                    <span style="font-size:0.74rem;color:var(--wls-text-muted);"><i class="fas fa-lock"></i> <?= $isTr ? 'ECDSA-P256 + SHA-256 zorunlu' : 'ECDSA-P256 + SHA-256 enforced' ?></span>
                    <button type="button" class="wls-btn wls-btn-primary wls-btn-sm" id="updSavePolicyBtn" onclick="saveUpdatePolicy()">
                        <i class="fas fa-save"></i> <?= $isTr ? 'Politikayı Kaydet' : 'Save Policy' ?>
                    </button>
                </div>
            </div>
        </div>

        <!-- Backup Vault & 1-Click Rollback -->
        <div class="wls-card" style="padding:20px;">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:14px;">
                <div>
                    <strong style="font-size:0.96rem;"><i class="fas fa-archive" style="color:var(--wls-accent-text);margin-right:7px;"></i><?= $isTr ? 'Otomatik Yedek Kasası & 1-Tık Geri Alma (Rollback)' : 'Verified Backup Vault & 1-Click Rollback' ?></strong>
                    <div style="font-size:0.78rem;color:var(--wls-text-muted);margin-top:2px;"><?= $isTr ? 'Her güncelleme öncesi 3 modül yolu otomatik paketlenir ve SHA-256 ile teyit edilir. Eski sürüme istediğiniz an dönebilirsiniz.' : 'Before every update, all 3 module paths are archived and SHA-256 verified. Roll back cleanly anytime.' ?></div>
                </div>
                <button type="button" class="wls-btn wls-btn-secondary wls-btn-sm" id="updTakeBackupBtn" onclick="createManualBackup()">
                    <i class="fas fa-plus-circle"></i> <?= $isTr ? 'Şimdi Yedek Al' : 'Take Backup Now' ?>
                </button>
            </div>

            <div style="overflow-x:auto;">
                <table class="wls-table">
                    <thead>
                        <tr>
                            <th><?= $isTr ? 'Yedek Kimliği' : 'Backup ID' ?></th>
                            <th><?= $isTr ? 'Sürüm' : 'Version' ?></th>
                            <th><?= $isTr ? 'Tarih' : 'Created' ?></th>
                            <th><?= $isTr ? 'Dosya / Boyut' : 'Files / Size' ?></th>
                            <th><?= $isTr ? 'Bütünlük' : 'Integrity' ?></th>
                            <th style="text-align:right;"><?= $isTr ? 'İşlem' : 'Actions' ?></th>
                        </tr>
                    </thead>
                    <tbody id="updBackupsTbody">
                        <tr><td colspan="6" class="wls-empty"><i class="fas fa-spinner fa-spin"></i></td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Confirmed Update Modal -->
    <div class="wls-modal-backdrop" id="updApplyModal" onclick="if(event.target===this) closeUpdModal('updApplyModal')">
        <div class="wls-modal-panel" style="max-width:540px;" role="dialog" aria-modal="true" aria-labelledby="updApplyTitle">
            <div class="wls-modal-head">
                <h3 id="updApplyTitle"><i class="fas fa-shield-alt" style="color:var(--wls-accent-text);margin-right:8px;"></i><?= $isTr ? 'Teyitli Modül Güncellemesi' : 'Confirm Verified Module Update' ?></h3>
                <button type="button" class="wls-modal-close" aria-label="Close" onclick="closeUpdModal('updApplyModal')">&times;</button>
            </div>
            <div class="wls-modal-body">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 14px;border-radius:10px;background:var(--wls-surface-2);border:1px solid var(--wls-border);margin-bottom:12px;">
                    <div>
                        <div style="font-size:0.74rem;color:var(--wls-text-muted);"><?= $isTr ? 'Sürüm Geçişi' : 'Version Transition' ?></div>
                        <strong class="wls-tabular" style="font-size:1rem;" id="updModalTransition">—</strong>
                    </div>
                    <span class="wls-badge wls-badge-success"><i class="fas fa-check-circle"></i> ECDSA-P256</span>
                </div>

                <ul style="margin:0 0 8px 18px;font-size:0.82rem;color:var(--wls-text-secondary);line-height:1.65;">
                    <li><?= $isTr ? 'Canlı dosyalara dokunulmadan önce <strong>3 modül yolunun tam yedeği</strong> alınır ve SHA-256 ile teyit edilir.' : 'A <strong>full backup of all 3 module paths</strong> is created and SHA-256 verified before modifying any file.' ?></li>
                    <li><?= $isTr ? 'İndirilen ZIP paketi ECDSA-P256 imza, SHA-256 özet, yol güvenliği ve PHP sözdizimi kontrollerinden geçer.' : 'The archive is verified for ECDSA-P256 signature, SHA-256 digest, path allowlist, and PHP syntax.' ?></li>
                    <li><?= $isTr ? 'Güncelleme sonrası sağlık doğrulaması başarısız olursa sistem <strong>otomatik olarak eski sürüme geri döner</strong>.' : 'If post-update health verification fails, the system <strong>automatically rolls back</strong>.' ?></li>
                </ul>

                <label class="upd-confirm-box">
                    <input type="checkbox" id="updConfirmChk" onchange="onUpdConfirmToggle()">
                    <span><?= $isTr ? 'Otomatik yedek alınarak doğrulanmış güncellemenin başlatılmasını onaylıyorum.' : 'I confirm starting the verified update with mandatory automatic pre-update backup.' ?></span>
                </label>
            </div>
            <div class="wls-modal-foot">
                <button type="button" class="wls-btn wls-btn-secondary" onclick="closeUpdModal('updApplyModal')"><?= $isTr ? 'Vazgeç' : 'Cancel' ?></button>
                <button type="button" class="wls-btn wls-btn-primary" id="updConfirmApplyBtn" disabled onclick="executeVerifiedUpdate()">
                    <i class="fas fa-cloud-download-alt"></i> <?= $isTr ? 'Yedeği Al ve Güncelle' : 'Backup & Update Now' ?>
                </button>
            </div>
        </div>
    </div>

    <!-- Confirmed Rollback Modal -->
    <div class="wls-modal-backdrop" id="updRollbackModal" onclick="if(event.target===this) closeUpdModal('updRollbackModal')">
        <div class="wls-modal-panel" style="max-width:480px;" role="dialog" aria-modal="true" aria-labelledby="updRollbackTitle">
            <div class="wls-modal-head">
                <h3 id="updRollbackTitle"><i class="fas fa-history" style="color:var(--wls-warning);margin-right:8px;"></i><?= $isTr ? 'Yedekten Geri Al (Rollback)' : 'Confirm Rollback from Backup' ?></h3>
                <button type="button" class="wls-modal-close" aria-label="Close" onclick="closeUpdModal('updRollbackModal')">&times;</button>
            </div>
            <div class="wls-modal-body">
                <input type="hidden" id="updRollbackBid" value="">
                <p style="font-size:0.84rem;color:var(--wls-text-secondary);margin:0 0 12px;" id="updRollbackDesc"></p>
                <label class="upd-confirm-box">
                    <input type="checkbox" id="updRollbackChk" onchange="$('#updRollbackConfirmBtn').prop('disabled', !this.checked)">
                    <span><?= $isTr ? 'Seçili doğrulanmış yedeğin canlı modül dosyalarına geri yüklenmesini onaylıyorum.' : 'I confirm restoring this verified backup over the live module files.' ?></span>
                </label>
            </div>
            <div class="wls-modal-foot">
                <button type="button" class="wls-btn wls-btn-secondary" onclick="closeUpdModal('updRollbackModal')"><?= $isTr ? 'Vazgeç' : 'Cancel' ?></button>
                <button type="button" class="wls-btn wls-btn-danger" id="updRollbackConfirmBtn" disabled onclick="executeRollback()">
                    <i class="fas fa-undo"></i> <?= $isTr ? 'Geri Yüklemeyi Başlat' : 'Restore Backup' ?>
                </button>
            </div>
        </div>
    </div>

<script>
var updIsTr = <?= $isTr ? 'true' : 'false' ?>;
var updState = null;
var updPreflight = null;
var updBackups = [];

function closeUpdModal(id) { $('#' + id).removeClass('open'); }

function policyLabel(mode) {
    if (mode === 'patch_only') return updIsTr ? 'Sadece Patch (1.2.x)' : 'Patch Only (1.2.x)';
    if (mode === 'minor_and_patch') return updIsTr ? 'Minor + Patch (1.x.x)' : 'Minor + Patch (1.x.x)';
    return updIsTr ? 'Kapalı (Sadece Bildir)' : 'Off (Notify Only)';
}

function renderAllUpdaterState() {
    var st = updState || {};
    var pf = updPreflight || { ok: false, checks: [], warnings: [] };
    var list = updBackups || [];

    $('#updKpiCurrent').text('v' + (st.current_version || '1.2.0'));
    $('#updKpiLatest').text(st.latest_version ? ('v' + st.latest_version) : '—');
    $('#updKpiCheckedAt').text(st.checked_at ? ((updIsTr ? 'Son kontrol: ' : 'Checked: ') + st.checked_at) : (updIsTr ? 'Henüz kontrol edilmedi' : 'Not checked yet'));

    if (st.signature_verified) {
        $('#updKpiSigBadge').attr('class', 'wls-badge wls-badge-success').html('<i class="fas fa-check-circle"></i> ECDSA-P256');
    } else if (st.state === 'invalid_signature') {
        $('#updKpiSigBadge').attr('class', 'wls-badge wls-badge-danger').html('<i class="fas fa-times-circle"></i> ' + (updIsTr ? 'Geçersiz İmza' : 'Invalid Sig'));
    } else {
        $('#updKpiSigBadge').attr('class', 'wls-badge wls-badge-neutral').text(st.state === 'no_release' ? (updIsTr ? 'Sürüm Yok' : 'No Release') : '—');
    }

    var mode = st.auto_mode || 'notify_only';
    $('#updKpiModeLabel').text(policyLabel(mode));
    $('#updKpiModeBadge').attr('class', 'wls-badge ' + (mode === 'notify_only' ? 'wls-badge-neutral' : 'wls-badge-info'))
        .text(mode === 'notify_only' ? (updIsTr ? 'Manuel' : 'Manual') : (updIsTr ? 'Otomatik' : 'Auto'));
    $('#updKpiBackups').text(list.length);

    // Sync policy radio cards
    $('input[name="upd_auto_mode"]').each(function() {
        var on = $(this).val() === mode;
        $(this).prop('checked', on);
        $(this).closest('.upd-policy-card').toggleClass('active', on);
    });

    // Last operation result banner
    if (st.last_result && (st.last_result.message || st.last_result.error)) {
        var lr = st.last_result;
        var cls = lr.ok ? 'wls-alert-success' : 'wls-alert-error';
        var ic = lr.ok ? 'fa-check-circle' : 'fa-exclamation-triangle';
        $('#updLastResultBanner').html(
            '<div class="wls-alert ' + cls + '" style="margin-bottom:0;"><i class="fas ' + ic + '"></i><span>'
            + '<strong>' + wlsEsc(lr.at || '') + ':</strong> ' + wlsEsc(lr.message || lr.error)
            + '</span></div>'
        ).show();
    } else {
        $('#updLastResultBanner').hide();
    }

    // Release box
    var rHtml = '';
    if (st.has_update && st.signature_verified && st.manifest) {
        var m = st.manifest;
        var bump = String(st.bump_type || 'patch').toUpperCase();
        var bumpCls = bump === 'MAJOR' ? 'wls-badge-warning' : 'wls-badge-info';
        $('#updStatusPill').attr('class', 'wls-badge wls-badge-info').text((updIsTr ? 'Yeni Sürüm: v' : 'Update Ready: v') + m.version);
        var cl = updIsTr ? (m.changelog_tr || m.changelog_en || '') : (m.changelog_en || '');
        var canInstall = !!pf.ok;
        rHtml += '<div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:12px;">'
            + '<div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">'
            + '  <strong class="wls-tabular" style="font-size:1.05rem;">v' + wlsEsc(st.current_version) + ' &rarr; v' + wlsEsc(m.version) + '</strong>'
            + '  <span class="wls-badge ' + bumpCls + '">' + wlsEsc(bump) + '</span>'
            + (m.critical_security ? (' <span class="wls-badge wls-badge-danger"><i class="fas fa-shield-alt"></i> ' + (updIsTr ? 'Kritik Güvenlik' : 'Critical Security') + '</span>') : '')
            + '</div>'
            + '<button type="button" class="wls-btn wls-btn-primary" onclick="openApplyModal()"' + (canInstall ? '' : ' disabled') + '><i class="fas fa-cloud-download-alt"></i> ' + (updIsTr ? 'Yedeği Al ve Güncelle' : 'Backup & Update') + '</button>'
            + '</div>';
        if (bump === 'MAJOR') {
            rHtml += '<div class="wls-alert wls-alert-warning" style="margin-bottom:10px;"><i class="fas fa-exclamation-triangle"></i><span>' + (updIsTr ? 'Bu büyük (Major) bir sürümdür. Otomatik uygulanmaz; notları inceleyip onaylayarak geçebilirsiniz.' : 'This is a Major release and requires manual review and confirmation.') + '</span></div>';
        }
        rHtml += '<div style="font-size:0.75rem;color:var(--wls-text-muted);margin-bottom:10px;font-family:monospace;">'
            + 'SHA-256: ' + wlsEsc(String(m.sha256 || '').slice(0, 24)) + '… &bull; Key: ' + wlsEsc(m.signing_key_id || '') + ' &bull; Min PHP: ' + wlsEsc(m.min_php || '7.4.0')
            + '</div>';
        if (cl) {
            rHtml += '<div class="upd-changelog">' + wlsEsc(cl) + '</div>';
        }
    } else if (st.state === 'invalid_signature' || st.state === 'unsigned_release') {
        $('#updStatusPill').attr('class', 'wls-badge wls-badge-danger').text(updIsTr ? 'İmza Doğrulanamadı' : 'Unverified Release');
        rHtml = '<div class="wls-alert wls-alert-error" style="margin-bottom:0;"><i class="fas fa-shield-alt"></i><span>' + wlsEsc(st.state_message || 'Release signature could not be verified.') + '</span></div>';
    } else if (st.state === 'no_release') {
        $('#updStatusPill').attr('class', 'wls-badge wls-badge-neutral').text(updIsTr ? 'Güncel / Sürüm Bekleniyor' : 'Up to Date');
        rHtml = '<div style="padding:18px;border-radius:11px;background:var(--wls-surface-2);border:1px solid var(--wls-border);font-size:0.84rem;color:var(--wls-text-secondary);">'
            + '<i class="fas fa-info-circle" style="color:var(--wls-accent-text);margin-right:7px;"></i>'
            + (updIsTr ? 'GitHub deposunda henüz imzalı bir Release etiketi yayınlanmadı. Yeni bir <code>vX.Y.Z</code> etiketi yayınlandığında burada otomatik olarak görünür.' : 'No signed GitHub Release tag has been published yet. Once a <code>vX.Y.Z</code> release is published, it will appear here automatically.')
            + '</div>';
    } else if (st.state === 'unchecked') {
        $('#updStatusPill').attr('class', 'wls-badge wls-badge-neutral').text(updIsTr ? 'Kontrol Bekliyor' : 'Not Checked');
        rHtml = '<div style="padding:18px;border-radius:11px;background:var(--wls-surface-2);border:1px solid var(--wls-border);font-size:0.84rem;color:var(--wls-text-secondary);display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">'
            + '<span><i class="fas fa-cloud" style="color:var(--wls-accent-text);margin-right:7px;"></i>' + (updIsTr ? 'GitHub Releases üzerinden güncel sürüm kontrolü yapmak için tıklayın.' : 'Click Check Now to query GitHub Releases for signed updates.') + '</span>'
            + '<button type="button" class="wls-btn wls-btn-secondary wls-btn-sm" onclick="checkUpdatesNow()"><i class="fas fa-sync-alt"></i> ' + (updIsTr ? 'Şimdi Kontrol Et' : 'Check Now') + '</button>'
            + '</div>';
    } else {
        $('#updStatusPill').attr('class', 'wls-badge wls-badge-success').html('<i class="fas fa-check-circle"></i> ' + (updIsTr ? 'Güncel' : 'Up to Date'));
        rHtml = '<div style="padding:18px;border-radius:11px;background:var(--wls-success-soft);border:1px solid var(--wls-success-border);font-size:0.85rem;color:var(--wls-text);">'
            + '<i class="fas fa-check-circle" style="color:var(--wls-success);margin-right:7px;"></i>'
            + (updIsTr ? ('Modülünüz en güncel kararlı sürümde (v' + wlsEsc(st.current_version) + ').') : ('Your module is running the latest verified stable release (v' + wlsEsc(st.current_version) + ').'))
            + '</div>';
    }
    $('#updReleaseBox').html(rHtml);

    // Preflight Matrix
    $('#updPreflightBadge').attr('class', 'wls-badge ' + (pf.ok ? 'wls-badge-success' : 'wls-badge-danger'))
        .text(pf.ok ? (updIsTr ? 'Tüm Kontroller Geçti' : 'All Checks Passed') : (updIsTr ? 'Eksik Gereksinim Var' : 'Action Needed'));
    if (Array.isArray(pf.warnings) && pf.warnings.length) {
        $('#updPreflightWarnings').html('<div class="wls-alert wls-alert-warning" style="margin-bottom:0;"><i class="fas fa-exclamation-triangle"></i><span>' + wlsEsc(pf.warnings.join(' ')) + '</span></div>').show();
    } else {
        $('#updPreflightWarnings').hide();
    }
    var pfLabels = {
        php_version: updIsTr ? 'PHP Sürümü' : 'PHP Version',
        ext_zip: 'ZipArchive',
        ext_openssl: 'OpenSSL (ECDSA)',
        writable_server: updIsTr ? 'Sunucu Modülü Yazma İzni' : 'Server Module Writable',
        writable_addon: updIsTr ? 'Addon Modülü Yazma İzni' : 'Addon Module Writable',
        writable_hook: updIsTr ? 'Hook Yükleyici Yazma İzni' : 'Hook Loader Writable',
        backup_vault: updIsTr ? 'Korumalı Yedek Kasası' : 'Protected Backup Vault',
        disk_space: updIsTr ? 'Boş Disk Alanı' : 'Free Disk Space'
    };
    var pfHtml = '';
    (pf.checks || []).forEach(function(c) {
        pfHtml += '<div class="upd-pf-item ' + (c.ok ? 'ok' : 'fail') + '">'
            + '<i class="fas ' + (c.ok ? 'fa-check-circle' : 'fa-times-circle') + '" style="margin-top:2px;"></i>'
            + '<div style="min-width:0;"><strong style="display:block;font-size:0.79rem;">' + wlsEsc(pfLabels[c.key] || c.key) + '</strong>'
            + '<span style="font-size:0.73rem;color:var(--wls-text-muted);word-break:break-all;">' + wlsEsc(c.detail || '') + '</span></div>'
            + '</div>';
    });
    $('#updPreflightGrid').html(pfHtml);

    // Backups table
    if (!list.length) {
        $('#updBackupsTbody').html('<tr><td colspan="6" class="wls-empty" style="padding:26px;color:var(--wls-text-muted);">' + (updIsTr ? 'Henüz alınmış güncelleme yedeği yok. İlk güncellemede otomatik oluşturulur veya yukarıdan manuel alabilirsiniz.' : 'No backups in vault yet. One is created automatically before every update, or click Take Backup Now.') + '</td></tr>');
    } else {
        var bHtml = '';
        list.forEach(function(b) {
            var intBadge = b.integrity_ok
                ? ('<span class="wls-badge wls-badge-success"><i class="fas fa-check"></i> SHA-256 OK</span>')
                : ('<span class="wls-badge wls-badge-danger"><i class="fas fa-times"></i> ' + (updIsTr ? 'Bozuk' : 'Corrupt') + '</span>');
            bHtml += '<tr>'
                + '<td style="font-family:monospace;font-size:0.78rem;">' + wlsEsc(b.backup_id) + '</td>'
                + '<td><span class="wls-badge wls-badge-neutral wls-tabular">v' + wlsEsc(b.version) + '</span></td>'
                + '<td class="wls-tabular">' + wlsEsc(b.created_at || '—') + '</td>'
                + '<td class="wls-tabular">' + Number(b.file_count || 0) + ' ' + (updIsTr ? 'dosya' : 'files') + ' &bull; ' + wlsEsc(b.size_human || '—') + '</td>'
                + '<td>' + intBadge + '</td>'
                + '<td style="text-align:right;white-space:nowrap;">'
                + '  <button type="button" class="wls-btn wls-btn-secondary wls-btn-sm js-upd-rollback" style="margin-right:6px;" data-bid="' + wlsEsc(b.backup_id) + '" data-ver="' + wlsEsc(b.version) + '"' + (b.integrity_ok ? '' : ' disabled') + '><i class="fas fa-undo"></i> ' + (updIsTr ? 'Geri Al' : 'Rollback') + '</button>'
                + '  <button type="button" class="wls-btn wls-btn-danger wls-btn-sm js-upd-del-bkp" data-bid="' + wlsEsc(b.backup_id) + '"><i class="fas fa-trash-alt"></i></button>'
                + '</td>'
                + '</tr>';
        });
        $('#updBackupsTbody').html(bHtml);
    }
}

function loadUpdaterStatus() {
    $.post('ajax/updates.php', { action: 'status' }, function(res) {
        if (res && res.status === 'success') {
            updState = res.updater;
            updPreflight = res.preflight;
            updBackups = res.backups || [];
            renderAllUpdaterState();
        } else if (window.wlsToast) {
            window.wlsToast((res && res.message) || 'Failed to load updater status', 'error');
        }
    }, 'json').fail(function() {
        if (window.wlsToast) window.wlsToast(updIsTr ? 'Bağlantı hatası' : 'Connection error', 'error');
    });
}

function checkUpdatesNow() {
    var $b = $('#updCheckBtn').prop('disabled', true);
    $b.find('i').addClass('fa-spin');
    $.post('ajax/updates.php', { action: 'check' }, function(res) {
        $b.prop('disabled', false);
        $b.find('i').removeClass('fa-spin');
        if (res && res.updater) {
            updState = res.updater;
            updPreflight = res.preflight;
            updBackups = res.backups || [];
            renderAllUpdaterState();
        }
        if (res && res.status === 'success') {
            if (window.wlsToast) window.wlsToast(updIsTr ? 'GitHub Releases kontrol edildi.' : 'Checked GitHub Releases.', 'success');
        } else {
            if (window.wlsToast) window.wlsToast((res && res.message) || 'Check failed', 'error');
        }
    }, 'json').fail(function() {
        $b.prop('disabled', false);
        $b.find('i').removeClass('fa-spin');
        if (window.wlsToast) window.wlsToast(updIsTr ? 'Bağlantı hatası' : 'Connection error', 'error');
    });
}

function saveUpdatePolicy() {
    var mode = $('input[name="upd_auto_mode"]:checked').val() || 'notify_only';
    var $b = $('#updSavePolicyBtn').prop('disabled', true);
    $.post('ajax/updates.php', { action: 'save_policy', auto_mode: mode }, function(res) {
        $b.prop('disabled', false);
        if (res && res.status === 'success') {
            if (updState) updState.auto_mode = res.auto_mode;
            renderAllUpdaterState();
            if (window.wlsToast) window.wlsToast(updIsTr ? 'Otomatik güncelleme politikası kaydedildi.' : 'Auto-update policy saved.', 'success');
        } else {
            if (window.wlsToast) window.wlsToast((res && res.message) || (updIsTr ? 'Kaydedilemedi' : 'Save failed'), 'error');
        }
    }, 'json').fail(function() {
        $b.prop('disabled', false);
        if (window.wlsToast) window.wlsToast(updIsTr ? 'Bağlantı hatası' : 'Connection error', 'error');
    });
}

function createManualBackup() {
    var $b = $('#updTakeBackupBtn').prop('disabled', true);
    $.post('ajax/updates.php', { action: 'create_backup' }, function(res) {
        $b.prop('disabled', false);
        if (res && res.status === 'success') {
            updBackups = res.backups || updBackups;
            renderAllUpdaterState();
            if (window.wlsToast) window.wlsToast(updIsTr ? 'Doğrulanmış yedek oluşturuldu.' : 'Verified backup created.', 'success');
        } else {
            if (window.wlsToast) window.wlsToast((res && res.message) || 'Backup failed', 'error');
        }
    }, 'json').fail(function() {
        $b.prop('disabled', false);
        if (window.wlsToast) window.wlsToast(updIsTr ? 'Bağlantı hatası' : 'Connection error', 'error');
    });
}

function openApplyModal() {
    if (!updState || !updState.has_update || !updState.latest_version) return;
    $('#updModalTransition').text('v' + updState.current_version + ' → v' + updState.latest_version);
    $('#updConfirmChk').prop('checked', false);
    $('#updConfirmApplyBtn').prop('disabled', true);
    $('#updApplyModal').addClass('open');
}

function onUpdConfirmToggle() {
    $('#updConfirmApplyBtn').prop('disabled', !$('#updConfirmChk').is(':checked'));
}

function executeVerifiedUpdate() {
    if (!updState || !updState.latest_version) return;
    var $b = $('#updConfirmApplyBtn').prop('disabled', true);
    $b.html('<i class="fas fa-spinner fa-spin"></i> ' + (updIsTr ? 'Yedekleniyor & Güncelleniyor...' : 'Backing up & Updating...'));
    $.post('ajax/updates.php', {
        action: 'apply_update',
        confirmed: '1',
        expected_version: updState.latest_version
    }, function(res) {
        closeUpdModal('updApplyModal');
        $b.html('<i class="fas fa-cloud-download-alt"></i> ' + (updIsTr ? 'Yedeği Al ve Güncelle' : 'Backup & Update Now'));
        if (res && res.status === 'success') {
            if (window.wlsToast) window.wlsToast(res.message || 'Updated!', 'success');
            setTimeout(function() { window.location.reload(); }, 1200);
        } else {
            if (window.wlsToast) window.wlsToast((res && res.message) || 'Update failed', 'error');
            loadUpdaterStatus();
        }
    }, 'json').fail(function() {
        closeUpdModal('updApplyModal');
        $b.html('<i class="fas fa-cloud-download-alt"></i> ' + (updIsTr ? 'Yedeği Al ve Güncelle' : 'Backup & Update Now'));
        if (window.wlsToast) window.wlsToast(updIsTr ? 'Bağlantı hatası' : 'Connection error', 'error');
        loadUpdaterStatus();
    });
}

function openRollbackModal(bid, ver) {
    $('#updRollbackBid').val(bid);
    $('#updRollbackDesc').text(
        updIsTr
            ? ('Seçili yedek (' + bid + ' — v' + ver + ') SHA-256 ile tekrar doğrulandıktan sonra canlı modül dosyalarına geri yüklenecektir.')
            : ('Backup ' + bid + ' (v' + ver + ') will be SHA-256 verified and restored over the live module files.')
    );
    $('#updRollbackChk').prop('checked', false);
    $('#updRollbackConfirmBtn').prop('disabled', true);
    $('#updRollbackModal').addClass('open');
}

function executeRollback() {
    var bid = ($('#updRollbackBid').val() || '').trim();
    if (!bid) return;
    var $b = $('#updRollbackConfirmBtn').prop('disabled', true);
    $b.html('<i class="fas fa-spinner fa-spin"></i> ' + (updIsTr ? 'Geri Yükleniyor...' : 'Restoring...'));
    $.post('ajax/updates.php', { action: 'rollback', confirmed: '1', backup_id: bid }, function(res) {
        closeUpdModal('updRollbackModal');
        $b.html('<i class="fas fa-undo"></i> ' + (updIsTr ? 'Geri Yüklemeyi Başlat' : 'Restore Backup'));
        if (res && res.status === 'success') {
            if (window.wlsToast) window.wlsToast(res.message || 'Rolled back!', 'success');
            setTimeout(function() { window.location.reload(); }, 1200);
        } else {
            if (window.wlsToast) window.wlsToast((res && res.message) || 'Rollback failed', 'error');
            loadUpdaterStatus();
        }
    }, 'json').fail(function() {
        closeUpdModal('updRollbackModal');
        $b.html('<i class="fas fa-undo"></i> ' + (updIsTr ? 'Geri Yüklemeyi Başlat' : 'Restore Backup'));
        if (window.wlsToast) window.wlsToast(updIsTr ? 'Bağlantı hatası' : 'Connection error', 'error');
    });
}

$(function() {
    $(document).on('change', 'input[name="upd_auto_mode"]', function() {
        $('.upd-policy-card').removeClass('active');
        $(this).closest('.upd-policy-card').addClass('active');
    });
    $(document).on('click', '.js-upd-rollback', function() {
        openRollbackModal($(this).attr('data-bid') || '', $(this).attr('data-ver') || '');
    });
    $(document).on('click', '.js-upd-del-bkp', function() {
        var bid = $(this).attr('data-bid') || '';
        if (!bid) return;
        if (!window.confirm(updIsTr ? ('"' + bid + '" yedeği silinsin mi?') : ('Delete backup "' + bid + '"?'))) return;
        $.post('ajax/updates.php', { action: 'delete_backup', backup_id: bid }, function(res) {
            if (res && res.status === 'success') {
                updBackups = res.backups || [];
                renderAllUpdaterState();
                if (window.wlsToast) window.wlsToast(updIsTr ? 'Yedek silindi.' : 'Backup deleted.', 'success');
            } else {
                if (window.wlsToast) window.wlsToast((res && res.message) || 'Delete failed', 'error');
            }
        }, 'json').fail(function() {
            if (window.wlsToast) window.wlsToast(updIsTr ? 'Bağlantı hatası' : 'Connection error', 'error');
        });
    });
    $(document).on('keyup', function(e) {
        if (e.key === 'Escape') {
            closeUpdModal('updApplyModal');
            closeUpdModal('updRollbackModal');
        }
    });
    loadUpdaterStatus();
});
</script>
</body>
</html>
