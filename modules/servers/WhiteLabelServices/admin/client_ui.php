<?php

require_once __DIR__ . '/includes/wls_bootstrap.php';

$whmcsRoot = wls_find_whmcs_root_dir(__DIR__);
if ($whmcsRoot === null || !is_file($whmcsRoot . DIRECTORY_SEPARATOR . 'init.php')) {
    die('WHMCS init.php not found');
}
require $whmcsRoot . DIRECTORY_SEPARATOR . 'init.php';

wls_redirect_if_not_admin_session('client_home');

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__) . '/lib/WlsClientUiConfig.php';

$lang = wls_resolve_lang(true);
$isTr = ($lang === 'tr');

$cfg = WlsClientUiConfig::get(true);
$presets = WlsClientUiConfig::presets();

$pageTitle = $isTr ? 'Müşteri Arayüzü Stüdyosu' : 'Client UI Studio';

$extraStyles = '
    .wls-studio-grid {
        display: grid;
        grid-template-columns: minmax(430px, 500px) minmax(0, 1fr);
        gap: 22px;
        align-items: start;
        padding-bottom: 84px;
    }
    .wls-studio-tabs {
        display: flex;
        gap: 4px;
        padding: 4px;
        border-radius: 11px;
        background: var(--wls-surface);
        border: 1px solid var(--wls-border);
        margin-bottom: 14px;
        flex-wrap: wrap;
    }
    .wls-studio-tab {
        flex: 1 1 auto;
        border: 1px solid transparent;
        background: transparent;
        color: var(--wls-text-secondary);
        font-family: inherit;
        font-size: 0.79rem;
        font-weight: 600;
        padding: 8px 10px;
        border-radius: 8px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        transition: all 0.15s ease;
    }
    .wls-studio-tab:hover { color: var(--wls-text); background: var(--wls-hover); }
    .wls-studio-tab.active {
        background: var(--wls-accent-soft);
        border-color: var(--wls-accent-border);
        color: var(--wls-accent-text);
    }
    .wls-studio-pane { display: none; flex-direction: column; gap: 14px; }
    .wls-studio-pane.active { display: flex; }

    .wls-preset-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
    .wls-preset-card {
        text-align: left;
        padding: 12px 13px;
        border-radius: 11px;
        background: var(--wls-surface-2);
        border: 1px solid var(--wls-border);
        cursor: pointer;
        font-family: inherit;
        color: var(--wls-text);
        display: flex;
        flex-direction: column;
        gap: 7px;
        transition: all 0.15s ease;
    }
    .wls-preset-card:hover { border-color: var(--wls-border-strong); transform: translateY(-1px); }
    .wls-preset-card.active {
        background: var(--wls-accent-soft);
        border-color: var(--wls-accent);
        box-shadow: 0 0 0 1px var(--wls-accent);
    }
    .wls-preset-swatches { display: flex; align-items: center; gap: 5px; }
    .wls-swatch-dot {
        width: 15px;
        height: 15px;
        border-radius: 50%;
        border: 1px solid rgba(128,128,128,0.28);
        display: inline-block;
    }

    .wls-color-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }
    .wls-color-field {
        padding: 11px 12px;
        border-radius: 10px;
        background: var(--wls-surface-2);
        border: 1px solid var(--wls-border);
        display: flex;
        flex-direction: column;
        gap: 6px;
    }
    .wls-color-field label {
        font-size: 0.77rem;
        font-weight: 700;
        color: var(--wls-text);
        margin: 0;
    }
    .wls-color-inputs {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .wls-color-inputs input[type="color"] {
        width: 36px;
        height: 32px;
        padding: 2px;
        border-radius: 7px;
        border: 1px solid var(--wls-border-strong);
        background: var(--wls-surface);
        cursor: pointer;
        flex-shrink: 0;
    }
    .wls-color-inputs input[type="text"] {
        flex: 1;
        padding: 6px 9px;
        border-radius: 7px;
        border: 1px solid var(--wls-border);
        background: var(--wls-surface);
        color: var(--wls-text);
        font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 0.8rem;
        text-transform: lowercase;
    }

    /* Sticky Live Preview Stage */
    .wls-preview-stage {
        position: sticky;
        top: calc(var(--wls-topbar-h) + 18px);
        background: var(--wls-surface);
        border: 1px solid var(--wls-border);
        border-radius: var(--wls-radius);
        box-shadow: var(--wls-shadow-card);
        overflow: hidden;
    }
    .wls-preview-bar {
        padding: 11px 16px;
        background: var(--wls-surface-2);
        border-bottom: 1px solid var(--wls-border);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
    }
    .wls-browser-dots { display: inline-flex; gap: 6px; align-items: center; }
    .wls-browser-dots span { width: 10px; height: 10px; border-radius: 50%; display: inline-block; }
    .wls-browser-url {
        font-family: ui-monospace, monospace;
        font-size: 0.72rem;
        color: var(--wls-text-muted);
        background: var(--wls-surface);
        border: 1px solid var(--wls-border);
        padding: 4px 10px;
        border-radius: 999px;
    }
    .wls-preview-canvas-wrap {
        padding: 18px;
        background: repeating-linear-gradient(45deg, rgba(128,128,128,0.03), rgba(128,128,128,0.03) 10px, transparent 10px, transparent 20px);
        display: flex;
        justify-content: center;
        min-height: 540px;
    }
    .wls-pv-viewport {
        width: 100%;
        max-width: 100%;
        transition: max-width 0.22s ease;
    }
    .wls-pv-viewport.vp-tablet { max-width: 600px; }
    .wls-pv-viewport.vp-mobile { max-width: 360px; }

    /* Live Preview Mockup Engine */
    #wlsPreviewRoot {
        --pv-primary: #4f46e5;
        --pv-secondary: #6366f1;
        --pv-primary-rgb: 79, 70, 229;
        --pv-surface: #ffffff;
        --pv-surface-2: #f1f5f9;
        --pv-bg: #f6f8fb;
        --pv-text: #0f172a;
        --pv-text-2: #64748b;
        --pv-border: #e2e8f0;
        --pv-radius: 14px;
        --pv-radius-btn: 9px;
        --pv-pad: 14px;
        --pv-gap: 12px;
        background: var(--pv-bg);
        color: var(--pv-text);
        border: 1px solid var(--pv-border);
        border-radius: var(--pv-radius);
        padding: var(--pv-pad);
        font-size: 12px;
        transition: background-color 0.15s ease, color 0.15s ease, border-radius 0.15s ease;
    }
    .pv-shell {
        display: flex;
        flex-direction: column;
        gap: var(--pv-gap);
    }
    #wlsPreviewRoot[data-layout="sidebar"] .pv-shell {
        display: grid;
        grid-template-columns: 152px minmax(0, 1fr);
        grid-template-areas: "nav head" "nav main";
        align-items: start;
        gap: var(--pv-gap);
    }
    .vp-mobile #wlsPreviewRoot[data-layout="sidebar"] .pv-shell {
        display: flex;
        flex-direction: column;
    }
    .pv-head {
        grid-area: head;
        border-radius: var(--pv-radius);
        padding: var(--pv-pad);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        border: 1px solid var(--pv-border);
    }
    #wlsPreviewRoot[data-header="gradient"] .pv-head {
        background: linear-gradient(135deg, var(--pv-primary), var(--pv-secondary));
        color: #ffffff;
        border-color: transparent;
    }
    #wlsPreviewRoot[data-header="solid"] .pv-head {
        background: var(--pv-primary);
        color: #ffffff;
        border-color: transparent;
    }
    #wlsPreviewRoot[data-header="glass"] .pv-head {
        background: rgba(var(--pv-primary-rgb), 0.14);
        border: 1px solid rgba(var(--pv-primary-rgb), 0.32);
        color: var(--pv-text);
    }
    #wlsPreviewRoot[data-header="minimal"] .pv-head {
        background: var(--pv-surface);
        border: 1px solid var(--pv-border);
        border-left: 3px solid var(--pv-primary);
        color: var(--pv-text);
    }
    .pv-nav {
        grid-area: nav;
        background: var(--pv-surface);
        border: 1px solid var(--pv-border);
        border-radius: var(--pv-radius);
        padding: 6px;
        display: flex;
        gap: 4px;
        flex-wrap: wrap;
    }
    #wlsPreviewRoot[data-layout="sidebar"] .pv-nav {
        flex-direction: column;
        padding: 8px;
    }
    .vp-mobile #wlsPreviewRoot[data-layout="sidebar"] .pv-nav {
        flex-direction: row;
        overflow-x: auto;
        flex-wrap: nowrap;
    }
    #wlsPreviewRoot[data-layout="compact"] .pv-nav {
        background: transparent;
        border: 0;
        border-bottom: 1px solid var(--pv-border);
        border-radius: 0;
        padding: 0 0 6px;
    }
    .pv-nav-btn {
        border: 0;
        background: transparent;
        color: var(--pv-text-2);
        font-family: inherit;
        font-size: 11px;
        font-weight: 600;
        padding: 6px 9px;
        border-radius: var(--pv-radius-btn);
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        white-space: nowrap;
        text-align: left;
    }
    .pv-nav-btn.active {
        background: rgba(var(--pv-primary-rgb), 0.13);
        color: var(--pv-primary);
    }
    #wlsPreviewRoot[data-layout="topbar"] .pv-nav-btn.active {
        background: var(--pv-primary);
        color: #ffffff;
    }
    .pv-main {
        grid-area: main;
        display: flex;
        flex-direction: column;
        gap: var(--pv-gap);
        min-width: 0;
    }
    .pv-card {
        background: var(--pv-surface);
        border: 1px solid var(--pv-border);
        border-radius: var(--pv-radius);
        padding: var(--pv-pad);
    }
    .pv-rings {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px;
    }
    .vp-mobile .pv-rings { grid-template-columns: 1fr; }
    .pv-ring-box {
        background: var(--pv-surface);
        border: 1px solid var(--pv-border);
        border-radius: var(--pv-radius);
        padding: 11px;
        display: flex;
        align-items: center;
        gap: 9px;
    }
    .pv-ring-dot {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        border: 3px solid var(--pv-primary);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 10px;
        font-weight: 800;
        color: var(--pv-primary);
        flex-shrink: 0;
    }
    .pv-btn-chip {
        padding: 4px 8px;
        border-radius: var(--pv-radius-btn);
        font-size: 10px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        border: 1px solid rgba(255,255,255,0.25);
        background: rgba(255,255,255,0.16);
        color: inherit;
    }
    #wlsPreviewRoot[data-header="minimal"] .pv-btn-chip,
    #wlsPreviewRoot[data-header="glass"] .pv-btn-chip {
        background: var(--pv-surface-2);
        border-color: var(--pv-border);
        color: var(--pv-text);
    }
    .pv-btn-chip.pv-primary-btn {
        background: var(--pv-primary);
        color: #ffffff;
        border-color: transparent;
    }
    .pv-term {
        background: #0f172a;
        color: #e2e8f0;
        border-radius: var(--pv-radius);
        padding: 12px;
        font-family: ui-monospace, monospace;
        font-size: 10.5px;
    }
    @media (max-width: 1200px) {
        .wls-studio-grid { grid-template-columns: 1fr; }
        .wls-preview-stage { position: static; }
    }
';
?>
<!DOCTYPE html>
<html lang="<?= wls_e($lang) ?>">
<head>
    <?php wls_render_head('WLS ' . $pageTitle, $extraStyles); ?>
</head>
<body>
    <?php wls_render_sidebar('client_ui', $lang); ?>

    <main class="wls-main">
        <div class="wls-page-header">
            <div>
                <div class="wls-page-kicker"><?= $isTr ? 'White-Label Müşteri Deneyimi' : 'White-Label Client Experience' ?></div>
                <h1><i class="fas fa-palette"></i> <?= wls_e($pageTitle) ?></h1>
            </div>
            <div class="wls-page-actions">
                <button type="button" class="wls-btn wls-btn-secondary" onclick="resetUiConfig()">
                    <i class="fas fa-undo"></i> <?= $isTr ? 'Varsayılana Sıfırla' : 'Reset Defaults' ?>
                </button>
                <button type="button" class="wls-btn wls-btn-primary" id="btnPublishUi" onclick="saveUiConfig()">
                    <i class="fas fa-check"></i> <?= $isTr ? 'Değişiklikleri Yayınla' : 'Save & Publish' ?>
                </button>
            </div>
        </div>

        <?php wls_render_page_guide('client_ui', $lang); ?>

        <div class="wls-studio-grid">
            <!-- LEFT COLUMN: Guided Controls -->
            <div>
                <div class="wls-studio-tabs" role="tablist">
                    <button type="button" role="tab" aria-selected="true" class="wls-studio-tab active" data-pane="presets" onclick="switchStudioPane('presets')">
                        <i class="fas fa-swatchbook"></i> <?= $isTr ? 'Temalar & Düzen' : 'Presets & Layout' ?>
                    </button>
                    <button type="button" role="tab" aria-selected="false" class="wls-studio-tab" data-pane="colors" onclick="switchStudioPane('colors')">
                        <i class="fas fa-fill-drip"></i> <?= $isTr ? 'Renkler' : 'Colors' ?>
                    </button>
                    <button type="button" role="tab" aria-selected="false" class="wls-studio-tab" data-pane="visibility" onclick="switchStudioPane('visibility')">
                        <i class="fas fa-eye"></i> <?= $isTr ? 'Görünürlük' : 'Visibility' ?>
                    </button>
                </div>

                <!-- PANE 1: Presets, Layout, Theme, Header, Radius, Density -->
                <div class="wls-studio-pane active" data-studio-pane="presets">
                    <div class="wls-card" style="padding:18px;">
                        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
                            <strong style="font-size:0.9rem;"><i class="fas fa-magic" style="color:var(--wls-accent-text);margin-right:6px;"></i><?= $isTr ? 'Hazır Marka Temaları (Tek Tık)' : 'Curated Brand Presets (1-Click)' ?></strong>
                            <span class="wls-badge wls-badge-neutral" id="activePresetBadge"><?= wls_e($cfg['preset']) ?></span>
                        </div>
                        <p style="font-size:0.78rem;color:var(--wls-text-muted);margin:0 0 12px;">
                            <?= $isTr ? 'Hazır bir tema seçin; tüm renkler ve düzen anında sağda güncellenir. Görünürlük tercihleriniz korunur.' : 'Pick a curated theme to update palette and layout instantly. Your visibility toggles are preserved.' ?>
                        </p>
                        <div class="wls-preset-grid">
                            <?php
                            $themeLabelsTr = ['light' => 'Açık', 'dark' => 'Koyu', 'auto' => 'Otomatik'];
                            $layoutLabelsTr = ['sidebar' => 'Sol Menü', 'topbar' => 'Üst Sekme', 'compact' => 'Kompakt'];
                            foreach ($presets as $pk => $pr):
                                $tLbl = $isTr ? ($themeLabelsTr[$pr['theme_mode']] ?? ucfirst($pr['theme_mode'])) : ucfirst($pr['theme_mode']);
                                $lLbl = $isTr ? ($layoutLabelsTr[$pr['layout']] ?? ucfirst($pr['layout'])) : ucfirst($pr['layout']);
                            ?>
                            <button type="button" class="wls-preset-card <?= $cfg['preset'] === $pk ? 'active' : '' ?>" data-preset-key="<?= wls_e($pk) ?>" onclick="applyPreset('<?= wls_e($pk) ?>')">
                                <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;">
                                    <span style="font-size:0.83rem;font-weight:700;"><?= wls_e($isTr ? $pr['name_tr'] : $pr['name_en']) ?></span>
                                    <span class="wls-badge wls-badge-neutral" style="font-size:0.65rem;"><?= wls_e($tLbl) ?></span>
                                </div>
                                <div class="wls-preset-swatches">
                                    <span class="wls-swatch-dot" style="background:<?= wls_e($pr['colors']['primary']) ?>;"></span>
                                    <span class="wls-swatch-dot" style="background:<?= wls_e($pr['colors']['secondary']) ?>;"></span>
                                    <span class="wls-swatch-dot" style="background:<?= wls_e($pr['colors']['surface']) ?>;"></span>
                                    <span class="wls-swatch-dot" style="background:<?= wls_e($pr['colors']['canvas_bg']) ?>;"></span>
                                    <span style="font-size:0.7rem;color:var(--wls-text-muted);margin-left:auto;"><?= wls_e($lLbl) ?></span>
                                </div>
                                <div style="font-size:0.73rem;color:var(--wls-text-secondary);line-height:1.38;"><?= wls_e($isTr ? $pr['desc_tr'] : $pr['desc_en']) ?></div>
                            </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="wls-card" style="padding:18px;">
                        <strong style="display:block;font-size:0.9rem;margin-bottom:4px;"><i class="fas fa-columns" style="color:var(--wls-accent-text);margin-right:6px;"></i><?= $isTr ? 'Panel Yerleşim Düzeni' : 'Navigation Layout' ?></strong>
                        <p style="font-size:0.78rem;color:var(--wls-text-muted);margin:0 0 12px;"><?= $isTr ? 'Sol Yan Menü çok sekmeli yapılarda taşma yapmaz; Üst Sekme ise klasik yatay akış sunar.' : 'Left Sidebar prevents horizontal overflow across 9 tabs; Topbar gives a classic full-width SaaS feel.' ?></p>
                        <div class="wls-choice-grid" style="grid-template-columns:repeat(3,minmax(0,1fr));" data-ui-group="layout">
                            <label class="wls-choice-card <?= $cfg['layout'] === 'sidebar' ? 'selected' : '' ?>" onclick="setUiField('layout','sidebar')">
                                <div class="wls-choice-head"><span class="wls-choice-title"><i class="fas fa-columns"></i> <?= $isTr ? 'Sol Menü' : 'Sidebar' ?></span><span class="wls-choice-radio-dot"></span></div>
                                <div class="wls-choice-desc"><?= $isTr ? 'Sabit sol menü, daraltılabilir.' : 'Collapsible vertical rail.' ?></div>
                                <span class="wls-choice-tag wls-badge-success"><?= $isTr ? 'Önerilen' : 'Recommended' ?></span>
                            </label>
                            <label class="wls-choice-card <?= $cfg['layout'] === 'topbar' ? 'selected' : '' ?>" onclick="setUiField('layout','topbar')">
                                <div class="wls-choice-head"><span class="wls-choice-title"><i class="fas fa-window-maximize"></i> <?= $isTr ? 'Üst Sekme' : 'Topbar' ?></span><span class="wls-choice-radio-dot"></span></div>
                                <div class="wls-choice-desc"><?= $isTr ? 'Geniş yatay sekme çubuğu.' : 'Clean horizontal pill tabs.' ?></div>
                            </label>
                            <label class="wls-choice-card <?= $cfg['layout'] === 'compact' ? 'selected' : '' ?>" onclick="setUiField('layout','compact')">
                                <div class="wls-choice-head"><span class="wls-choice-title"><i class="fas fa-compress-alt"></i> <?= $isTr ? 'Kompakt' : 'Compact' ?></span><span class="wls-choice-radio-dot"></span></div>
                                <div class="wls-choice-desc"><?= $isTr ? '2 sütunlu yoğun görünüm.' : 'Minimal high-density grid.' ?></div>
                            </label>
                        </div>

                        <div class="wls-grid-2" style="gap:12px;margin-top:16px;">
                            <div class="wls-form-group" style="margin-bottom:0;">
                                <label><?= $isTr ? 'Tema Modu' : 'Color Scheme' ?></label>
                                <select id="ui_theme_mode" onchange="onThemeModeChange(this.value)">
                                    <option value="light" <?= $cfg['theme_mode'] === 'light' ? 'selected' : '' ?>><?= $isTr ? 'Açık (Pearl Light)' : 'Light (Pearl)' ?></option>
                                    <option value="dark" <?= $cfg['theme_mode'] === 'dark' ? 'selected' : '' ?>><?= $isTr ? 'Koyu (Obsidian Dark)' : 'Dark (Obsidian)' ?></option>
                                    <option value="auto" <?= $cfg['theme_mode'] === 'auto' ? 'selected' : '' ?>><?= $isTr ? 'Otomatik (WHMCS Teması + Sistem)' : 'Auto (WHMCS Theme + OS)' ?></option>
                                </select>
                            </div>
                            <div class="wls-form-group" style="margin-bottom:0;">
                                <label><?= $isTr ? 'Üst Başlık Stili' : 'Header Style' ?></label>
                                <select id="ui_header_style" onchange="setUiField('header_style', this.value)">
                                    <option value="gradient" <?= $cfg['header_style'] === 'gradient' ? 'selected' : '' ?>><?= $isTr ? 'Gradyan (Akıcı)' : 'Gradient' ?></option>
                                    <option value="solid" <?= $cfg['header_style'] === 'solid' ? 'selected' : '' ?>><?= $isTr ? 'Düz Marka Rengi' : 'Solid Brand' ?></option>
                                    <option value="glass" <?= $cfg['header_style'] === 'glass' ? 'selected' : '' ?>><?= $isTr ? 'Cam (Glass)' : 'Glass Tint' ?></option>
                                    <option value="minimal" <?= $cfg['header_style'] === 'minimal' ? 'selected' : '' ?>><?= $isTr ? 'Minimalist (Sade)' : 'Minimal Corporate' ?></option>
                                </select>
                            </div>
                            <div class="wls-form-group" style="margin-bottom:0;">
                                <label><?= $isTr ? 'Köşe Yuvarlaklığı' : 'Corner Radius' ?></label>
                                <select id="ui_radius" onchange="setUiField('radius', this.value)">
                                    <option value="sharp" <?= $cfg['radius'] === 'sharp' ? 'selected' : '' ?>><?= $isTr ? 'Keskin (8px)' : 'Sharp (8px)' ?></option>
                                    <option value="rounded" <?= $cfg['radius'] === 'rounded' ? 'selected' : '' ?>><?= $isTr ? 'Modern (14px)' : 'Rounded (14px)' ?></option>
                                    <option value="pill" <?= $cfg['radius'] === 'pill' ? 'selected' : '' ?>><?= $isTr ? 'Yumuşak (20px)' : 'Soft / Pill (20px)' ?></option>
                                </select>
                            </div>
                            <div class="wls-form-group" style="margin-bottom:0;">
                                <label><?= $isTr ? 'Boşluk Yoğunluğu' : 'Density' ?></label>
                                <select id="ui_density" onchange="setUiField('density', this.value)">
                                    <option value="comfortable" <?= $cfg['density'] === 'comfortable' ? 'selected' : '' ?>><?= $isTr ? 'Rahat (Önerilen)' : 'Comfortable' ?></option>
                                    <option value="compact" <?= $cfg['density'] === 'compact' ? 'selected' : '' ?>><?= $isTr ? 'Sıkı / Yoğun' : 'Compact' ?></option>
                                </select>
                            </div>
                        </div>

                        <div class="wls-form-group" style="margin-top:14px;margin-bottom:0;">
                            <label><?= $isTr ? 'Varsayılan Açılış Sekmesi' : 'Default Landing Tab' ?></label>
                            <select id="ui_default_tab" onchange="setUiField('default_tab', this.value)">
                                <option value="overview" <?= $cfg['default_tab'] === 'overview' ? 'selected' : '' ?>><?= $isTr ? 'Genel Bakış (Önerilen)' : 'Overview (Recommended)' ?></option>
                                <option value="performance" <?= $cfg['default_tab'] === 'performance' ? 'selected' : '' ?>><?= $isTr ? 'Performans Grafikleri' : 'Performance Graphs' ?></option>
                                <option value="snapshots" <?= $cfg['default_tab'] === 'snapshots' ? 'selected' : '' ?>><?= $isTr ? 'Snapshot' : 'Snapshots' ?></option>
                                <option value="backups" <?= $cfg['default_tab'] === 'backups' ? 'selected' : '' ?>><?= $isTr ? 'Yedekler (Backups)' : 'Backups' ?></option>
                                <option value="firewall" <?= $cfg['default_tab'] === 'firewall' ? 'selected' : '' ?>><?= $isTr ? 'Güvenlik Duvarı (Firewall)' : 'Cloud Firewall' ?></option>
                                <option value="network" <?= $cfg['default_tab'] === 'network' ? 'selected' : '' ?>><?= $isTr ? 'Ağ & IP' : 'Network' ?></option>
                                <option value="storage" <?= $cfg['default_tab'] === 'storage' ? 'selected' : '' ?>><?= $isTr ? 'Depolama' : 'Storage' ?></option>
                                <option value="rebuild" <?= $cfg['default_tab'] === 'rebuild' ? 'selected' : '' ?>><?= $isTr ? 'OS Yeniden Kur' : 'Reinstall OS' ?></option>
                                <option value="settings" <?= $cfg['default_tab'] === 'settings' ? 'selected' : '' ?>><?= $isTr ? 'Ayarlar' : 'Settings' ?></option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- PANE 2: Brand Color Palette -->
                <div class="wls-studio-pane" data-studio-pane="colors">
                    <div class="wls-card" style="padding:18px;">
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:12px;">
                            <strong style="font-size:0.9rem;"><i class="fas fa-fill-drip" style="color:var(--wls-accent-text);margin-right:6px;"></i><?= $isTr ? 'Marka Renk Paleti (HEX)' : 'Brand Color Palette (HEX)' ?></strong>
                            <button type="button" class="wls-btn wls-btn-secondary wls-btn-sm" onclick="syncSurfacesToTheme()">
                                <i class="fas fa-adjust"></i> <?= $isTr ? 'Yüzeyleri Moda Uyumla' : 'Auto-Sync Surfaces' ?>
                            </button>
                        </div>
                        <div class="wls-helper-callout safe" style="margin-top:0;margin-bottom:14px;">
                            <i class="fas fa-lightbulb"></i>
                            <span><?= $isTr ? 'Sadece Ana ve İkincil rengi değiştirip "Yüzeyleri Moda Uyumla" derseniz metin/kart kontrastı otomatik ideal seviyede kalır.' : 'Change Primary/Secondary to your brand colors and click Auto-Sync Surfaces to guarantee crisp WCAG AA contrast.' ?></span>
                        </div>
                        <div class="wls-color-grid">
                            <?php
                            $colorMeta = [
                                'primary' => [$isTr ? 'Ana Marka Rengi' : 'Primary Brand', $isTr ? 'Butonlar, aktif sekmeler' : 'Buttons & active tabs'],
                                'secondary' => [$isTr ? 'İkincil / Gradyan Bitiş' : 'Secondary Accent', $isTr ? 'Gradyan geçiş & vurgu' : 'Gradient end & hover'],
                                'surface' => [$isTr ? 'Kart Yüzeyi' : 'Card Surface', $isTr ? 'Kart & tablo arka planı' : 'Cards & panels'],
                                'canvas_bg' => [$isTr ? 'Sayfa Arka Planı' : 'Canvas Background', $isTr ? 'Dış alan arka planı' : 'Outer wrapper bg'],
                                'text' => [$isTr ? 'Ana Metin Rengi' : 'Primary Text', $isTr ? 'Başlık & değer metinleri' : 'Headings & values'],
                                'border' => [$isTr ? 'Kenarlık Rengi' : 'Border / Divider', $isTr ? 'Kart çerçeve çizgileri' : 'Card hairlines'],
                            ];
                            foreach ($colorMeta as $ck => $cm): ?>
                            <div class="wls-color-field">
                                <label><?= wls_e($cm[0]) ?></label>
                                <div class="wls-color-inputs">
                                    <input type="color" id="col_pick_<?= wls_e($ck) ?>" value="<?= wls_e($cfg['colors'][$ck]) ?>" oninput="setUiColor('<?= wls_e($ck) ?>', this.value, 'picker')">
                                    <input type="text" id="col_hex_<?= wls_e($ck) ?>" value="<?= wls_e($cfg['colors'][$ck]) ?>" maxlength="7" oninput="setUiColor('<?= wls_e($ck) ?>', this.value, 'text')">
                                </div>
                                <span style="font-size:0.71rem;color:var(--wls-text-muted);"><?= wls_e($cm[1]) ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- PANE 3: Visibility & WHMCS Integration -->
                <div class="wls-studio-pane" data-studio-pane="visibility">
                    <div class="wls-card" style="padding:0;overflow:hidden;">
                        <div style="padding:14px 18px;background:var(--wls-surface-2);border-bottom:1px solid var(--wls-border);">
                            <strong style="font-size:0.88rem;"><i class="fas fa-eye" style="color:var(--wls-accent-text);margin-right:6px;"></i><?= $isTr ? 'Bileşen Görünürlüğü' : 'Component Visibility' ?></strong>
                        </div>
                        <div class="wls-perm-list">
                            <?php
                            $visMeta = [
                                'show_header_banner' => [$isTr ? 'Üst Sunucu Başlık Kartı' : 'Executive Server Header', $isTr ? 'Sunucu adı, durum rozeti ve hızlı eylem başlığı' : 'Hostname, status badge, and quick toolbar'],
                                'show_power_bar' => [$isTr ? 'Hızlı Güç & Konsol Butonları' : 'Power & Console Toolbar', $isTr ? 'Başlat, Durdur, Yeniden Başlat ve Konsol butonları' : 'Start, Stop, Reboot, and Console actions'],
                                'show_resource_rings' => [$isTr ? 'CPU / RAM / Disk Kaynak Kartları' : 'CPU / RAM / Disk Resource Spec Cards', $isTr ? 'Genel Bakış üstündeki 3\'lü donanım özellik kartları' : '3-column allocated hardware spec cards on Overview'],
                                'show_bandwidth_stats' => [$isTr ? 'Trafik & Bant Genişliği Satırı' : 'Bandwidth Transfer Row', $isTr ? 'Gelen, Giden ve Toplam trafik kartları' : 'Inbound, Outbound, and Total traffic counters'],
                                'show_os_banner' => [$isTr ? 'İşletim Sistemi (OS) Kartı' : 'Operating System Banner', $isTr ? 'Kurulu OS bilgisi ve hızlı Yeniden Kur kısayolu' : 'Installed OS card with quick Reinstall link'],
                                'show_access_card' => [$isTr ? 'SSH / RDP Erişim Bilgileri Kartı' : 'SSH / RDP Access Credentials Card', $isTr ? 'Kullanıcı adı, şifre göster/gizle ve hızlı komut' : 'Username, password reveal, and 1-click SSH/RDP'],
                                'show_uptime' => [$isTr ? 'Çalışma Süresi (Uptime) Rozeti' : 'Uptime Badge', $isTr ? 'Üst başlıkta sunucu açık kalma süresi' : 'Live uptime counter in the header'],
                                'show_sync_button' => [$isTr ? 'Senkronize Et (Sync) Butonu' : 'Sync Button in Header', $isTr ? 'Müşterinin API\'den verileri anlık yenileme butonu' : 'Manual API refresh button in the top toolbar'],
                                'show_upgrade_buttons' => [$isTr ? 'Paket / Özellik Yükseltme Butonları' : 'Upgrade Package / Resources Buttons', $isTr ? 'Üst başlıkta yükseltme kısayol butonları' : 'Upgrade CTAs when product upgrades are active'],
                                'show_cancel_button' => [$isTr ? 'İptal Talebi Butonu' : 'Cancellation Request Button', $isTr ? 'Müşterinin üst başlıktan iptal talebi açma butonu' : 'Cancellation shortcut in the header'],
                                'allow_client_theme_toggle' => [$isTr ? 'Müşteriye Açık/Koyu Tema Anahtarı Sun' : 'Allow Client Light/Dark Toggle', $isTr ? 'Müşterinin kendi tarayıcısında Açık/Koyu seçebilmesi' : 'Lets end-users toggle Light/Dark locally'],
                            ];
                            foreach ($visMeta as $vk => $vm): ?>
                            <div class="wls-perm-item" style="padding:11px 18px;">
                                <div>
                                    <div style="font-size:0.82rem;font-weight:600;color:var(--wls-text);"><?= wls_e($vm[0]) ?></div>
                                    <div style="font-size:0.73rem;color:var(--wls-text-muted);"><?= wls_e($vm[1]) ?></div>
                                </div>
                                <label class="wls-switch wls-switch-sm">
                                    <input type="checkbox" data-vis-key="<?= wls_e($vk) ?>" <?= !empty($cfg['visibility'][$vk]) ? 'checked' : '' ?> onchange="setUiVis('<?= wls_e($vk) ?>', this.checked)">
                                    <span class="wls-switch-track"></span>
                                </label>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="wls-card" style="padding:0;overflow:hidden;">
                        <div style="padding:14px 18px;background:var(--wls-surface-2);border-bottom:1px solid var(--wls-border);">
                            <strong style="font-size:0.88rem;"><i class="fas fa-plug" style="color:var(--wls-accent-text);margin-right:6px;"></i><?= $isTr ? 'WHMCS Tema Entegrasyonu' : 'WHMCS Theme Integration' ?></strong>
                        </div>
                        <div class="wls-perm-list">
                            <div class="wls-perm-item" style="padding:12px 18px;">
                                <div>
                                    <div style="font-size:0.82rem;font-weight:600;color:var(--wls-text);"><?= $isTr ? 'WHMCS Sol Kenar Çubuğunu Gizle (Tam Genişlik)' : 'Hide Native WHMCS Sidebar (Full Width)' ?></div>
                                    <div style="font-size:0.73rem;color:var(--wls-text-muted);"><?= $isTr ? 'VPS panelinin ferah tam genişlikte açılmasını sağlar. Lagom vb. tema kenar çubuğunu korumak için kapatabilirsiniz.' : 'Gives the VPS console full width. Turn off if you want to keep your WHMCS theme sidebar.' ?></div>
                                </div>
                                <label class="wls-switch wls-switch-sm">
                                    <input type="checkbox" id="int_hide_whmcs_sidebar" <?= !empty($cfg['integration']['hide_whmcs_sidebar']) ? 'checked' : '' ?> onchange="setUiInt('hide_whmcs_sidebar', this.checked)">
                                    <span class="wls-switch-track"></span>
                                </label>
                            </div>
                            <div class="wls-perm-item" style="padding:12px 18px;">
                                <div>
                                    <div style="font-size:0.82rem;font-weight:600;color:var(--wls-text);"><?= $isTr ? 'Özel Renk & Stil Özelleştirmesini Aktif Et' : 'Enable Custom Theme Overrides' ?></div>
                                    <div style="font-size:0.73rem;color:var(--wls-text-muted);"><?= $isTr ? 'Kapalıysa kayıtlı ayarlarınız silinmeden standart varsayılan renkler kullanılır.' : 'Turn off to temporarily use default palette without deleting saved settings.' ?></div>
                                </div>
                                <label class="wls-switch wls-switch-sm">
                                    <input type="checkbox" id="int_custom_styles_enabled" <?= !empty($cfg['integration']['custom_styles_enabled']) ? 'checked' : '' ?> onchange="setUiInt('custom_styles_enabled', this.checked)">
                                    <span class="wls-switch-track"></span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- RIGHT COLUMN: Sticky Real-Time Interactive Preview -->
            <div class="wls-preview-stage">
                <div class="wls-preview-bar">
                    <div style="display:flex;align-items:center;gap:10px;">
                        <div class="wls-browser-dots">
                            <span style="background:#ef4444;"></span>
                            <span style="background:#f59e0b;"></span>
                            <span style="background:#10b981;"></span>
                        </div>
                        <span class="wls-browser-url">clientarea.php?action=productdetails</span>
                    </div>
                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                        <span class="wls-badge wls-badge-success wls-tabular" id="pvContrastBadge">AA</span>
                        <div class="wls-tf-pills" id="pvVpPills">
                            <button type="button" class="wls-tf-pill active" onclick="setPreviewViewport('desktop', this)" title="<?= $isTr ? 'Masaüstü' : 'Desktop' ?>" aria-label="<?= $isTr ? 'Masaüstü' : 'Desktop' ?>"><i class="fas fa-desktop"></i></button>
                            <button type="button" class="wls-tf-pill" onclick="setPreviewViewport('tablet', this)" title="<?= $isTr ? 'Tablet' : 'Tablet' ?>" aria-label="<?= $isTr ? 'Tablet' : 'Tablet' ?>"><i class="fas fa-tablet-alt"></i></button>
                            <button type="button" class="wls-tf-pill" onclick="setPreviewViewport('mobile', this)" title="<?= $isTr ? 'Mobil' : 'Mobile' ?>" aria-label="<?= $isTr ? 'Mobil' : 'Mobile' ?>"><i class="fas fa-mobile-alt"></i></button>
                        </div>
                        <div class="wls-tf-pills" id="pvStatePills">
                            <button type="button" class="wls-tf-pill active" onclick="setPreviewVmState('running', this)"><?= $isTr ? 'Açık' : 'Online' ?></button>
                            <button type="button" class="wls-tf-pill" onclick="setPreviewVmState('stopped', this)"><?= $isTr ? 'Kapalı' : 'Stopped' ?></button>
                        </div>
                    </div>
                </div>

                <div class="wls-preview-canvas-wrap">
                    <div class="wls-pv-viewport" id="wlsPvViewport">
                        <div id="wlsPreviewRoot" data-layout="<?= wls_e($cfg['layout']) ?>" data-header="<?= wls_e($cfg['header_style']) ?>">
                            <div class="pv-shell">
                                <!-- Preview Header -->
                                <div class="pv-head" id="pvHeadCard">
                                    <div data-pv-vis="show_header_banner">
                                        <div style="display:flex;align-items:center;gap:7px;font-weight:800;font-size:13.5px;">
                                            <span id="pvStatusDot" style="width:8px;height:8px;border-radius:50%;background:#10b981;display:inline-block;"></span>
                                            <span>srv-ist-01.cloud.net</span>
                                        </div>
                                        <div style="display:flex;align-items:center;gap:8px;margin-top:4px;font-size:10.5px;opacity:0.84;flex-wrap:wrap;">
                                            <span>AlmaLinux 10</span>
                                            <span>&bull;</span>
                                            <span>Istanbul, TR</span>
                                            <span data-pv-vis="show_uptime">&bull; 14d 6h</span>
                                        </div>
                                    </div>
                                    <div style="display:flex;align-items:center;gap:5px;flex-wrap:wrap;">
                                        <span class="pv-btn-chip pv-primary-btn" data-pv-vis="show_power_bar" id="pvPowerPrimary"><i class="fas fa-terminal"></i> <?= $isTr ? 'Konsol' : 'Console' ?></span>
                                        <span class="pv-btn-chip" data-pv-vis="show_power_bar" id="pvPowerSecondary"><i class="fas fa-redo"></i></span>
                                        <span class="pv-btn-chip" data-pv-vis="show_sync_button"><i class="fas fa-sync"></i></span>
                                        <span class="pv-btn-chip" data-pv-vis="show_upgrade_buttons"><i class="fas fa-arrow-up"></i></span>
                                        <span class="pv-btn-chip" data-pv-vis="allow_client_theme_toggle"><i class="fas fa-moon"></i></span>
                                        <span class="pv-btn-chip" data-pv-vis="show_cancel_button" style="opacity:0.8;"><i class="fas fa-ban"></i></span>
                                    </div>
                                </div>

                                <!-- Preview Navigation -->
                                <div class="pv-nav" id="pvNav">
                                    <button type="button" class="pv-nav-btn active" data-pv-tab="overview" onclick="setPreviewTab('overview')"><i class="fas fa-th-large"></i> <?= $isTr ? 'Genel Bakış' : 'Overview' ?></button>
                                    <button type="button" class="pv-nav-btn" data-pv-tab="performance" onclick="setPreviewTab('performance')"><i class="fas fa-chart-area"></i> <?= $isTr ? 'Performans' : 'Performance' ?></button>
                                    <button type="button" class="pv-nav-btn" data-pv-tab="snapshots" onclick="setPreviewTab('snapshots')"><i class="fas fa-camera"></i> Snapshot</button>
                                    <button type="button" class="pv-nav-btn" data-pv-tab="backups" onclick="setPreviewTab('backups')"><i class="fas fa-archive"></i> <?= $isTr ? 'Yedekler' : 'Backups' ?></button>
                                    <button type="button" class="pv-nav-btn" data-pv-tab="firewall" onclick="setPreviewTab('firewall')"><i class="fas fa-shield-alt"></i> Firewall</button>
                                    <button type="button" class="pv-nav-btn" data-pv-tab="network" onclick="setPreviewTab('network')"><i class="fas fa-network-wired"></i> <?= $isTr ? 'Ağ' : 'Network' ?></button>
                                    <button type="button" class="pv-nav-btn" data-pv-tab="storage" onclick="setPreviewTab('storage')"><i class="fas fa-hdd"></i> <?= $isTr ? 'Depolama' : 'Storage' ?></button>
                                    <button type="button" class="pv-nav-btn" data-pv-tab="rebuild" onclick="setPreviewTab('rebuild')"><i class="fas fa-compact-disc"></i> <?= $isTr ? 'Yeniden Kur' : 'Reinstall' ?></button>
                                    <button type="button" class="pv-nav-btn" data-pv-tab="settings" onclick="setPreviewTab('settings')"><i class="fas fa-cog"></i> <?= $isTr ? 'Ayarlar' : 'Settings' ?></button>
                                </div>

                                <!-- Preview Main Canvas -->
                                <div class="pv-main" id="pvMainOverview">
                                    <div class="pv-rings" data-pv-vis="show_resource_rings">
                                        <div class="pv-ring-box"><div class="pv-ring-dot" style="border-radius:10px;"><i class="fas fa-microchip"></i></div><div><div style="font-weight:700;">4 vCPU</div><div style="font-size:10px;color:var(--pv-text-2);">NVMe KVM</div></div></div>
                                        <div class="pv-ring-box"><div class="pv-ring-dot" style="border-radius:10px;"><i class="fas fa-memory"></i></div><div><div style="font-weight:700;">8 GB RAM</div><div style="font-size:10px;color:var(--pv-text-2);">DDR5 ECC</div></div></div>
                                        <div class="pv-ring-box"><div class="pv-ring-dot" style="border-radius:10px;"><i class="fas fa-hdd"></i></div><div><div style="font-weight:700;">120 GB</div><div style="font-size:10px;color:var(--pv-text-2);">NVMe SSD</div></div></div>
                                    </div>
                                    <div class="pv-card" data-pv-vis="show_bandwidth_stats" style="display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;">
                                        <div><span style="color:var(--pv-text-2);font-size:10px;display:block;"><?= $isTr ? 'Gelen' : 'Inbound' ?></span><strong>142.8 GB</strong></div>
                                        <div><span style="color:var(--pv-text-2);font-size:10px;display:block;"><?= $isTr ? 'Giden' : 'Outbound' ?></span><strong>89.4 GB</strong></div>
                                        <div><span style="color:var(--pv-text-2);font-size:10px;display:block;"><?= $isTr ? 'Toplam' : 'Total' ?></span><strong style="color:var(--pv-primary);">232.2 GB</strong></div>
                                    </div>
                                    <div class="pv-card" data-pv-vis="show_os_banner" style="display:flex;align-items:center;justify-content:space-between;gap:10px;">
                                        <div><div style="font-weight:700;">AlmaLinux 10 (64-bit)</div><div style="font-size:10px;color:var(--pv-text-2);">IPv4: 203.0.113.10</div></div>
                                        <span class="pv-btn-chip pv-primary-btn"><?= $isTr ? 'OS Yeniden Kur' : 'Reinstall OS' ?></span>
                                    </div>
                                    <div class="pv-term" data-pv-vis="show_access_card">
                                        <div style="color:#94a3b8;margin-bottom:4px;"><?= $isTr ? 'Hızlı SSH Bağlantısı' : 'SSH Quick Connect' ?></div>
                                        <div style="color:#34d399;">$ ssh root@203.0.113.10</div>
                                    </div>
                                </div>

                                <div class="pv-main" id="pvMainOther" style="display:none;">
                                    <div class="pv-card">
                                        <strong id="pvOtherTitle" style="display:block;margin-bottom:6px;">Performance</strong>
                                        <div style="height:86px;border-radius:8px;background:linear-gradient(180deg, rgba(var(--pv-primary-rgb),0.22), rgba(var(--pv-primary-rgb),0.02));border:1px solid rgba(var(--pv-primary-rgb),0.25);display:flex;align-items:flex-end;padding:8px;gap:6px;">
                                            <div style="flex:1;height:42%;background:var(--pv-primary);border-radius:4px;opacity:0.75;"></div>
                                            <div style="flex:1;height:68%;background:var(--pv-primary);border-radius:4px;opacity:0.85;"></div>
                                            <div style="flex:1;height:52%;background:var(--pv-primary);border-radius:4px;opacity:0.75;"></div>
                                            <div style="flex:1;height:80%;background:var(--pv-primary);border-radius:4px;"></div>
                                            <div style="flex:1;height:60%;background:var(--pv-primary);border-radius:4px;opacity:0.8;"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sticky Unsaved Changes Bar -->
        <div class="wls-sticky-save-bar" id="wlsUiSaveBar">
            <div class="wls-sticky-save-info">
                <span class="wls-sticky-save-dot"></span>
                <span><?= $isTr ? 'Yayınlanmamış müşteri arayüzü değişiklikleriniz var.' : 'You have unpublished Client UI changes.' ?></span>
            </div>
            <div style="display:flex;align-items:center;gap:10px;">
                <button type="button" class="wls-btn wls-btn-secondary wls-btn-sm" onclick="window.location.reload()"><?= $isTr ? 'Vazgeç' : 'Discard' ?></button>
                <button type="button" class="wls-btn wls-btn-primary" onclick="saveUiConfig()"><i class="fas fa-check"></i> <?= $isTr ? 'Değişiklikleri Yayınla' : 'Save & Publish' ?></button>
            </div>
        </div>
    </main>

<script>
var uiState = <?= json_encode($cfg, JSON_UNESCAPED_UNICODE) ?>;
var uiPresets = <?= json_encode($presets, JSON_UNESCAPED_UNICODE) ?>;
var uiIsTr = <?= $isTr ? 'true' : 'false' ?>;
var uiDirty = false;
var pvVmState = 'running';

function switchStudioPane(pane) {
    $('.wls-studio-tab').each(function() {
        var isAct = $(this).attr('data-pane') === pane;
        $(this).toggleClass('active', isAct).attr('aria-selected', isAct ? 'true' : 'false');
    });
    $('.wls-studio-pane').each(function() {
        $(this).toggleClass('active', $(this).attr('data-studio-pane') === pane);
    });
}

function markUiDirty() {
    uiDirty = true;
    $('#wlsUiSaveBar').addClass('visible');
}

function hexToRgbStr(hex) {
    var h = String(hex || '#4f46e5').replace('#', '');
    if (h.length === 3) h = h[0]+h[0]+h[1]+h[1]+h[2]+h[2];
    if (!/^[0-9a-f]{6}$/i.test(h)) return '79, 70, 229';
    return parseInt(h.slice(0,2), 16) + ', ' + parseInt(h.slice(2,4), 16) + ', ' + parseInt(h.slice(4,6), 16);
}

function hexLuminance(hex) {
    var parts = hexToRgbStr(hex).split(',').map(function(n) {
        var c = parseInt(n, 10) / 255;
        return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
    });
    return 0.2126 * parts[0] + 0.7152 * parts[1] + 0.0722 * parts[2];
}

function contrastRatio(a, b) {
    var la = hexLuminance(a), lb = hexLuminance(b);
    return (Math.max(la, lb) + 0.05) / (Math.min(la, lb) + 0.05);
}

function applyPreset(key) {
    var p = uiPresets[key];
    if (!p) return;
    uiState.preset = key;
    uiState.layout = p.layout;
    uiState.theme_mode = p.theme_mode;
    uiState.header_style = p.header_style;
    uiState.radius = p.radius;
    uiState.density = p.density;
    uiState.colors = $.extend({}, p.colors);
    syncControlsFromState();
    renderLivePreview();
    markUiDirty();
}

function setUiField(field, val) {
    uiState[field] = val;
    if (field !== 'default_tab') uiState.preset = 'custom';
    syncControlsFromState();
    renderLivePreview();
    markUiDirty();
}

function onThemeModeChange(mode) {
    uiState.theme_mode = mode;
    uiState.preset = 'custom';
    syncSurfacesToTheme(true);
    syncControlsFromState();
    renderLivePreview();
    markUiDirty();
}

function syncSurfacesToTheme(silent) {
    var dark = uiState.theme_mode === 'dark';
    if (dark) {
        uiState.colors.surface = '#111520';
        uiState.colors.canvas_bg = '#090b10';
        uiState.colors.text = '#f4f6fb';
        uiState.colors.border = '#232a3d';
    } else {
        uiState.colors.surface = '#ffffff';
        uiState.colors.canvas_bg = '#f6f8fb';
        uiState.colors.text = '#0f172a';
        uiState.colors.border = '#e2e8f0';
    }
    if (!silent) {
        uiState.preset = 'custom';
        syncControlsFromState();
        renderLivePreview();
        markUiDirty();
    }
}

function setUiColor(key, val, src) {
    var v = String(val || '').trim();
    if (src === 'picker') {
        $('#col_hex_' + key).val(v);
        uiState.colors[key] = v;
        uiState.preset = 'custom';
        $('#activePresetBadge').text(presetLabel('custom'));
        $('.wls-preset-card').removeClass('active');
        renderLivePreview();
        markUiDirty();
    } else if (/^#[0-9a-f]{6}$/i.test(v)) {
        $('#col_pick_' + key).val(v);
        uiState.colors[key] = v.toLowerCase();
        uiState.preset = 'custom';
        $('#activePresetBadge').text(presetLabel('custom'));
        $('.wls-preset-card').removeClass('active');
        renderLivePreview();
        markUiDirty();
    }
}

function setUiVis(key, val) {
    uiState.visibility[key] = !!val;
    renderLivePreview();
    markUiDirty();
}

function setUiInt(key, val) {
    uiState.integration[key] = !!val;
    renderLivePreview();
    markUiDirty();
}

function presetLabel(key) {
    if (uiPresets[key]) return uiIsTr ? uiPresets[key].name_tr : uiPresets[key].name_en;
    return uiIsTr ? 'Özel Tema' : 'Custom Theme';
}

function syncControlsFromState() {
    $('#activePresetBadge').text(presetLabel(uiState.preset));
    $('.wls-preset-card').each(function() {
        $(this).toggleClass('active', $(this).attr('data-preset-key') === uiState.preset);
    });
    $('[data-ui-group="layout"] .wls-choice-card').each(function(idx) {
        var vals = ['sidebar', 'topbar', 'compact'];
        $(this).toggleClass('selected', vals[idx] === uiState.layout);
    });
    $('#ui_theme_mode').val(uiState.theme_mode);
    $('#ui_header_style').val(uiState.header_style);
    $('#ui_radius').val(uiState.radius);
    $('#ui_density').val(uiState.density);
    $('#ui_default_tab').val(uiState.default_tab);
    Object.keys(uiState.colors).forEach(function(k) {
        $('#col_pick_' + k).val(uiState.colors[k]);
        $('#col_hex_' + k).val(uiState.colors[k]);
    });
    if (uiState.visibility) {
        Object.keys(uiState.visibility).forEach(function(vk) {
            $('[data-vis-key="' + vk + '"]').prop('checked', !!uiState.visibility[vk]);
        });
    }
    if (uiState.integration) {
        $('#int_hide_whmcs_sidebar').prop('checked', !!uiState.integration.hide_whmcs_sidebar);
        $('#int_custom_styles_enabled').prop('checked', !!uiState.integration.custom_styles_enabled);
    }
}

function renderLivePreview() {
    var root = document.getElementById('wlsPreviewRoot');
    if (!root) return;
    var c = uiState.colors;
    var darkSurface = hexLuminance(c.surface) < 0.25;
    var rad = uiState.radius === 'sharp' ? '7px' : (uiState.radius === 'pill' ? '18px' : '13px');
    var radBtn = uiState.radius === 'sharp' ? '5px' : (uiState.radius === 'pill' ? '999px' : '8px');
    var pad = uiState.density === 'compact' ? '10px' : '14px';
    var gap = uiState.density === 'compact' ? '8px' : '12px';

    root.setAttribute('data-layout', uiState.layout);
    root.setAttribute('data-header', uiState.header_style);
    root.style.setProperty('--pv-primary', c.primary);
    root.style.setProperty('--pv-secondary', c.secondary);
    root.style.setProperty('--pv-primary-rgb', hexToRgbStr(c.primary));
    root.style.setProperty('--pv-surface', c.surface);
    root.style.setProperty('--pv-surface-2', darkSurface ? '#192033' : '#f1f5f9');
    root.style.setProperty('--pv-bg', c.canvas_bg);
    root.style.setProperty('--pv-text', c.text);
    root.style.setProperty('--pv-text-2', darkSurface ? '#98a2b8' : '#64748b');
    root.style.setProperty('--pv-border', c.border);
    root.style.setProperty('--pv-radius', rad);
    root.style.setProperty('--pv-radius-btn', radBtn);
    root.style.setProperty('--pv-pad', pad);
    root.style.setProperty('--pv-gap', gap);

    Object.keys(uiState.visibility).forEach(function(k) {
        var on = !!uiState.visibility[k];
        root.querySelectorAll('[data-pv-vis="' + k + '"]').forEach(function(el) {
            el.style.display = on ? '' : 'none';
        });
    });
    var pvHead = document.getElementById('pvHeadCard');
    if (pvHead) {
        var showBan = !!uiState.visibility.show_header_banner;
        pvHead.style.background = showBan ? '' : 'var(--pv-surface)';
        pvHead.style.color = showBan ? '' : 'var(--pv-text)';
        pvHead.style.border = showBan ? '' : '1px solid var(--pv-border)';
    }

    var ratioText = contrastRatio(c.text, c.surface);
    var ratioBtn = Math.max(contrastRatio(c.primary, '#ffffff'), contrastRatio(c.primary, '#0f172a'));
    var ratio = Math.min(ratioText, ratioBtn);
    var $cb = $('#pvContrastBadge');
    if (ratio >= 4.5) {
        $cb.attr('class', 'wls-badge wls-badge-success wls-tabular').text('AA ' + ratio.toFixed(1) + ':1');
    } else {
        $cb.attr('class', 'wls-badge wls-badge-warning wls-tabular').text((uiIsTr ? 'Düşük Kontrast ' : 'Low Contrast ') + ratio.toFixed(1) + ':1');
    }

    setPreviewTab(uiState.default_tab || 'overview');
}

function setPreviewViewport(vp, btn) {
    $('#pvVpPills .wls-tf-pill').removeClass('active');
    $(btn).addClass('active');
    $('#wlsPvViewport').removeClass('vp-tablet vp-mobile').addClass(vp === 'desktop' ? '' : ('vp-' + vp));
}

function setPreviewVmState(st, btn) {
    pvVmState = st;
    $('#pvStatePills .wls-tf-pill').removeClass('active');
    $(btn).addClass('active');
    $('#pvStatusDot').css('background', st === 'running' ? '#10b981' : '#ef4444');
    var lblConsole = uiIsTr ? 'Konsol' : 'Console';
    var lblStart = uiIsTr ? 'Başlat' : 'Start';
    $('#pvPowerPrimary').html(st === 'running' ? '<i class="fas fa-terminal"></i> ' + lblConsole : '<i class="fas fa-play"></i> ' + lblStart);
    $('#pvPowerSecondary').toggle(st === 'running');
}

function setPreviewTab(tab) {
    $('#pvNav .pv-nav-btn').each(function() {
        $(this).toggleClass('active', $(this).attr('data-pv-tab') === tab);
    });
    if (tab === 'overview') {
        $('#pvMainOverview').show();
        $('#pvMainOther').hide();
    } else {
        $('#pvMainOverview').hide();
        $('#pvMainOther').show();
        var lbl = $('#pvNav .pv-nav-btn[data-pv-tab="' + tab + '"]').text().trim();
        $('#pvOtherTitle').text(lbl || tab);
    }
}

function saveUiConfig() {
    var $b = $('#btnPublishUi').prop('disabled', true);
    var jsonStr = JSON.stringify(uiState);
    var b64 = btoa(unescape(encodeURIComponent(jsonStr)));
    $.post('ajax/client_ui.php', { action: 'save', config_b64: b64 }, function(res) {
        $b.prop('disabled', false);
        if (res && res.status === 'success') {
            uiState = res.config || uiState;
            uiDirty = false;
            $('#wlsUiSaveBar').removeClass('visible');
            if (window.wlsToast) {
                var baseMsg = uiIsTr ? 'Müşteri arayüzü tasarımı yayınlandı!' : 'Client UI theme published!';
                if (Array.isArray(res.warnings) && res.warnings.length > 0) {
                    window.wlsToast(baseMsg + ' (' + res.warnings[0] + ')', 'info');
                } else {
                    window.wlsToast(baseMsg, 'success');
                }
            }
        } else {
            if (window.wlsToast) window.wlsToast((res && res.message) || (uiIsTr ? 'Kaydedilemedi' : 'Save failed'), 'error');
        }
    }, 'json').fail(function() {
        $b.prop('disabled', false);
        if (window.wlsToast) window.wlsToast(uiIsTr ? 'Bağlantı hatası' : 'Connection error', 'error');
    });
}

function resetUiConfig() {
    var msg = uiIsTr ? 'Tüm müşteri arayüzü renk ve yerleşim ayarları varsayılana sıfırlansın mı?' : 'Reset all Client UI layout and color settings to defaults?';
    if (!window.confirm(msg)) return;
    $.post('ajax/client_ui.php', { action: 'reset' }, function(res) {
        if (res && res.status === 'success' && res.config) {
            uiState = res.config;
            uiDirty = false;
            $('#wlsUiSaveBar').removeClass('visible');
            syncControlsFromState();
            renderLivePreview();
            if (window.wlsToast) window.wlsToast(uiIsTr ? 'Varsayılan tasarıma dönüldü.' : 'Reset to defaults.', 'success');
        } else {
            if (window.wlsToast) window.wlsToast((res && res.message) || 'Reset failed', 'error');
        }
    }, 'json').fail(function() {
        if (window.wlsToast) window.wlsToast(uiIsTr ? 'Bağlantı hatası' : 'Connection error', 'error');
    });
}

$(function() {
    syncControlsFromState();
    renderLivePreview();
});
</script>
</body>
</html>
