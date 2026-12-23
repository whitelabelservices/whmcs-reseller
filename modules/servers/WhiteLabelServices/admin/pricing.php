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

$defaultMargin = 20;
try {
    if (Capsule::schema()->hasTable('mod_wls_settings')) {
        $marginSetting = Capsule::table('mod_wls_settings')->where('setting_key', 'default_margin')->first();
        if ($marginSetting && is_numeric($marginSetting->setting_value)) {
            $defaultMargin = floatval($marginSetting->setting_value);
        }
    }
} catch (Throwable $e) {
}

$t = [
    'pricing' => $lang === 'tr' ? 'Ürün & Lokasyon Yönetimi' : 'Products & Locations Manager',
    'matched_products' => $lang === 'tr' ? 'Kurulu Ürünler (WHMCS)' : 'Installed Products (WHMCS)',
    'unmatched_products' => $lang === 'tr' ? 'Katalogdan İçe Aktar' : 'Import from Catalog',
    'product_name' => $lang === 'tr' ? 'WHMCS Ürün Adı' : 'WHMCS Product',
    'wls_product' => $lang === 'tr' ? 'WLS Kaynak Ürün' : 'WLS Source Product',
    'whmcs_group' => $lang === 'tr' ? 'WHMCS Grubu' : 'WHMCS Group',
    'cost' => $lang === 'tr' ? 'Maliyet' : 'Cost',
    'current_price' => $lang === 'tr' ? 'Mevcut Fiyat' : 'Current Price',
    'new_price' => $lang === 'tr' ? 'Satış Fiyatı' : 'Selling Price',
    'preview_price' => $lang === 'tr' ? 'Hesaplanan Satış' : 'Est. Selling Price',
    'location' => $lang === 'tr' ? 'Lokasyon' : 'Location',
    'specs' => $lang === 'tr' ? 'Özellikler' : 'Specs',
    'margin' => $lang === 'tr' ? 'Kar Marjı' : 'Profit Margin',
    'calculate' => $lang === 'tr' ? 'Marj Uygula' : 'Apply Margin',
    'save' => $lang === 'tr' ? 'Fiyatları Kaydet' : 'Save Prices',
    'no_products' => $lang === 'tr' ? 'Bu filtrede ürün bulunamadı' : 'No products found for this filter',
    'all_matched' => $lang === 'tr' ? 'Bu lokasyondaki tüm katalog ürünleri WHMCS\'e aktarılmış!' : 'All catalog products in this location are already imported!',
    'create_product' => $lang === 'tr' ? 'İçe Aktar' : 'Import',
    'creating' => $lang === 'tr' ? 'Aktarılıyor...' : 'Importing...',
    'imported_badge' => $lang === 'tr' ? 'Aktarıldı' : 'Imported',
    'sync_options' => $lang === 'tr' ? 'Seçenekleri Senkronla' : 'Sync Options',
    'syncing' => $lang === 'tr' ? 'Senkronlanıyor...' : 'Syncing...',
    'confirm_save' => $lang === 'tr' ? 'Görünen ürünlerin WHMCS fiyatları tüm dönem ve para birimlerinde güncellenecek. Onaylıyor musunuz?' : 'Update WHMCS prices across all billing cycles and currencies for listed products?',
    'confirm_bulk_import' => $lang === 'tr' ? 'Seçili ürünler WHMCS\'e otomatik olarak aktarılacak. Devam edilsin mi?' : 'Selected products will be automatically imported into WHMCS. Continue?',
    'loading' => $lang === 'tr' ? 'Yükleniyor...' : 'Loading...',
    'category' => $lang === 'tr' ? 'Kategori' : 'Category',
    'all_locations' => $lang === 'tr' ? 'Tüm Lokasyonlar' : 'All Locations',
    'loc_tr' => $lang === 'tr' ? 'Türkiye (İstanbul)' : 'Türkiye (Istanbul)',
    'loc_de' => $lang === 'tr' ? 'Almanya (Frankfurt)' : 'Germany (Frankfurt)',
    'loc_us' => $lang === 'tr' ? 'ABD (New York)' : 'USA (New York)',
    'installed_short' => $lang === 'tr' ? 'kurulu' : 'installed',
    'available_short' => $lang === 'tr' ? 'hazır' : 'available',
    'group_mode' => $lang === 'tr' ? 'WHMCS Grup Yerleşimi' : 'WHMCS Group Mode',
    'group_by_location' => $lang === 'tr' ? 'Lokasyona Göre Otomatik Grup (TR / DE / US) — Önerilen' : 'Auto-Group by Location (TR / DE / US) — Recommended',
    'group_single' => $lang === 'tr' ? 'Tek Grup (Cloud VPS)' : 'Single Group (Cloud VPS)',
    'existing_group_prefix' => $lang === 'tr' ? 'Mevcut Grup: ' : 'Existing Group: ',
    'brand_prefix' => $lang === 'tr' ? 'Marka Ön Eki (Opsiyonel)' : 'Brand Prefix (Optional)',
    'brand_placeholder' => $lang === 'tr' ? 'örn. MyCloud (DC yerine)' : 'e.g. MyCloud (replaces DC)',
    'strip_loc' => $lang === 'tr' ? 'DE-/US- ön ekini temizle' : 'Strip DE-/US- prefix',
    'import_hidden' => $lang === 'tr' ? 'Taslak (gizli) ekle' : 'Import as hidden draft',
    'search_placeholder' => $lang === 'tr' ? 'Ürün veya ID ara...' : 'Search product or ID...',
    'import_selected' => $lang === 'tr' ? 'Seçilileri İçe Aktar' : 'Import Selected',
    'quick_vds_3loc' => $lang === 'tr' ? '3 Lokasyon VDS Seç' : 'Select All 3-Loc VDS',
    'all_series' => $lang === 'tr' ? 'Tüm Seriler' : 'All Series',
    'save_error' => $lang === 'tr' ? 'İşlem sırasında hata oluştu' : 'An error occurred',
    'import_done' => $lang === 'tr' ? 'Toplu aktarım tamamlandı' : 'Bulk import completed',
    'per_mo' => $lang === 'tr' ? '/ay' : '/mo',
    'per_yr' => $lang === 'tr' ? '/yıl' : '/yr',
    'preview_name' => $lang === 'tr' ? 'WHMCS İsim Önizleme' : 'WHMCS Name Preview',
    'below_cost' => $lang === 'tr' ? 'Zararda' : 'Below Cost',
    'low_margin' => $lang === 'tr' ? 'Düşük Marj' : 'Low Margin',
    'margin_warn_banner' => $lang === 'tr' ? 'adet kurulu ürününüz güncel WLS maliyetinin altında (zararda) satılıyor! "Marj Uygula" ile kâr marjınızı koruyabilirsiniz.' : 'installed product(s) are currently priced below live WLS cost! Use "Apply Margin" to protect your profit margin.',
    'spec_changed_badge' => $lang === 'tr' ? 'Özellik Değişti' : 'Spec Changed',
    'spec_changed_banner' => $lang === 'tr' ? 'adet kurulu ürünün WLS tarafındaki donanım/trafik veya açıklaması değişmiş! "Özellik Değişti" rozetine tıklayarak farkları inceleyin.' : 'installed product(s) have updated hardware/traffic or description upstream! Click "Spec Changed" to inspect and apply.',
    'desc_updated_ok' => $lang === 'tr' ? 'Ürün açıklaması güncellendi.' : 'Product description updated.',
    'desc_acked_ok' => $lang === 'tr' ? 'Bu değişiklik yoksayıldı.' : 'Change acknowledged.',
];

$extraStyles = '
    .loc-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 22px;
    }
    .loc-card {
        background: var(--wls-surface);
        border: 1px solid var(--wls-border);
        border-radius: 14px;
        padding: 16px 18px;
        cursor: pointer;
        transition: all 0.18s ease;
        display: flex;
        align-items: center;
        gap: 14px;
        box-shadow: var(--wls-shadow-card);
    }
    .loc-card:hover { border-color: var(--wls-border-strong); transform: translateY(-2px); }
    .loc-card.active {
        background: var(--wls-accent-soft);
        border-color: var(--wls-accent);
        box-shadow: 0 0 0 1px var(--wls-accent-border), var(--wls-shadow-card);
    }
    .loc-flag { display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; line-height: 1; }
    .loc-title { font-weight: 600; font-size: 0.92rem; color: var(--wls-text); }
    .loc-counts { font-size: 0.77rem; color: var(--wls-text-muted); margin-top: 4px; display: flex; gap: 8px; flex-wrap: wrap; font-variant-numeric: tabular-nums; }
    .loc-counts .c-in { color: var(--wls-emerald); font-weight: 600; }
    .loc-counts .c-av { color: var(--wls-accent-text); font-weight: 600; }

    .top-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 14px;
        margin-bottom: 18px;
    }
    .tab-buttons {
        display: inline-flex;
        gap: 6px;
        flex-wrap: wrap;
        padding: 5px;
        background: var(--wls-surface);
        border: 1px solid var(--wls-border);
        border-radius: 12px;
    }
    .tab-btn {
        padding: 8px 16px;
        background: transparent;
        border: 1px solid transparent;
        border-radius: 9px;
        color: var(--wls-text-secondary);
        cursor: pointer;
        font-size: 0.85rem;
        font-weight: 600;
        transition: all 0.15s ease;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    .tab-btn:hover { color: var(--wls-text); background: var(--wls-hover); }
    .tab-btn.active {
        background: var(--wls-accent-soft);
        border-color: var(--wls-accent-border);
        color: var(--wls-accent-text);
    }
    .tab-btn .badge {
        background: var(--wls-surface-2);
        color: var(--wls-text-secondary);
        border: 1px solid var(--wls-border);
        padding: 1px 8px;
        border-radius: 999px;
        font-size: 0.74rem;
        font-variant-numeric: tabular-nums;
    }
    .tab-btn.active .badge { background: var(--wls-accent-soft); color: var(--wls-accent-text); border-color: var(--wls-accent-border); }
    :root { --rs-gold-text: #92400e; --rs-gold-border: rgba(217, 119, 6, 0.42); }
    html.dark, [data-theme="dark"], body.wls-dark { --rs-gold-text: #fbbf24; --rs-gold-border: rgba(251, 191, 36, 0.42); }
    .tab-content { display: none; }
    .tab-content.active { display: block; }

    .setup-panel {
        background: var(--wls-surface-2);
        border: 1px solid var(--wls-border);
        border-radius: 12px;
        padding: 16px;
        margin-bottom: 18px;
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 14px;
        align-items: end;
    }
    .setup-field label {
        display: block;
        font-size: 0.77rem;
        color: var(--wls-text-secondary);
        margin-bottom: 6px;
        font-weight: 600;
    }
    .setup-field input[type="text"],
    .setup-field input[type="number"],
    .setup-field select {
        width: 100%;
        padding: 8px 11px;
        background: var(--wls-surface);
        border: 1px solid var(--wls-border);
        border-radius: 9px;
        color: var(--wls-text);
        font-size: 0.85rem;
    }
    .setup-field input:focus, .setup-field select:focus {
        outline: none;
        border-color: var(--wls-accent);
        box-shadow: 0 0 0 3px var(--wls-accent-soft);
    }
    .setup-checks {
        display: flex;
        flex-wrap: wrap;
        gap: 14px;
        align-items: center;
        padding-bottom: 6px;
    }
    .setup-checks label {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        margin: 0;
        cursor: pointer;
        font-size: 0.82rem;
        color: var(--wls-text-secondary);
    }

    .filter-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 16px;
    }
    .series-pills { display: flex; gap: 6px; flex-wrap: wrap; }
    .series-pill {
        padding: 6px 12px;
        border-radius: 999px;
        border: 1px solid var(--wls-border);
        background: var(--wls-surface-2);
        color: var(--wls-text-secondary);
        font-size: 0.78rem;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .series-pill.active, .series-pill:hover {
        background: var(--wls-accent-soft);
        border-color: var(--wls-accent-border);
        color: var(--wls-accent-text);
    }

    .bulk-actions { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
    .search-input {
        padding: 8px 12px;
        background: var(--wls-surface-2);
        border: 1px solid var(--wls-border);
        border-radius: 9px;
        color: var(--wls-text);
        font-size: 0.84rem;
        min-width: 210px;
    }
    .search-input:focus { outline: none; border-color: var(--wls-accent); }

    .pricing-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; flex-wrap: wrap; gap: 14px; }
    .margin-controls { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
    .margin-controls label { color: var(--wls-text-secondary); font-size: 0.84rem; font-weight: 500; }
    .margin-controls input, .margin-controls select {
        padding: 8px 12px; background: var(--wls-surface-2);
        border: 1px solid var(--wls-border); border-radius: 9px; color: var(--wls-text);
        font-size: 0.85rem;
    }
    .margin-controls input { width: 82px; text-align: center; font-variant-numeric: tabular-nums; }

    .pricing-table { width: 100%; border-collapse: collapse; font-size: 0.855rem; }
    .pricing-table th {
        background: var(--wls-surface-2); padding: 12px 12px; text-align: left;
        font-weight: 600; font-size: 0.73rem; color: var(--wls-text-muted); text-transform: uppercase;
        letter-spacing: 0.05em;
        border-bottom: 1px solid var(--wls-border);
        white-space: nowrap;
    }
    .pricing-table td { padding: 13px 12px; border-bottom: 1px solid var(--wls-border); vertical-align: middle; color: var(--wls-text); }
    .pricing-table tbody tr:hover { background: var(--wls-hover); }
    .product-name { font-weight: 600; color: var(--wls-text); font-size: 0.9rem; }
    .product-sub { font-size: 0.77rem; color: var(--wls-text-muted); margin-top: 3px; }
    .spec-tags { display: flex; gap: 5px; flex-wrap: wrap; margin-top: 5px; }
    .spec-tag {
        padding: 2px 7px; border-radius: 6px; font-size: 0.72rem; font-weight: 500;
        background: var(--wls-surface-2); color: var(--wls-text-secondary); border: 1px solid var(--wls-border);
    }
    .loc-pill {
        display: inline-flex; align-items: center; gap: 5px;
        padding: 3px 10px; border-radius: 999px; font-size: 0.75rem; font-weight: 600;
        white-space: nowrap;
    }
    .loc-pill-tr { background: var(--wls-rose-soft); color: var(--wls-rose); border: 1px solid var(--wls-rose-border); }
    .loc-pill-de { background: var(--wls-amber-soft); color: var(--wls-amber); border: 1px solid var(--wls-amber-border); }
    .loc-pill-us { background: var(--wls-sky-soft); color: var(--wls-sky); border: 1px solid var(--wls-sky-border); }
    .grp-badge {
        display: inline-block; padding: 3px 9px; border-radius: 7px; font-size: 0.74rem; font-weight: 600;
        background: var(--wls-accent-soft); color: var(--wls-accent-text); border: 1px solid var(--wls-accent-border);
    }

    .price-input {
        width: 96px; padding: 7px 10px; background: var(--wls-surface-2);
        border: 1px solid var(--wls-border); border-radius: 8px;
        color: var(--wls-text); text-align: right; font-variant-numeric: tabular-nums;
    }
    .price-input:focus { border-color: var(--wls-emerald); outline: none; box-shadow: 0 0 0 3px var(--wls-emerald-soft); }
    .price-input.updated { background: var(--wls-emerald-soft); border-color: var(--wls-emerald-border); }

    .btn-create {
        padding: 7px 14px; background: linear-gradient(180deg, #6366f1 0%, #4f46e5 100%);
        border: 1px solid rgba(255,255,255,0.14); border-radius: 8px; color: #fff; cursor: pointer;
        font-size: 0.8rem; font-weight: 600; transition: all 0.15s ease; white-space: nowrap;
        box-shadow: 0 4px 12px -4px rgba(79, 70, 229, 0.55);
    }
    .btn-create:hover:not(:disabled) { filter: brightness(1.08); transform: translateY(-1px); }
    .btn-create:disabled { opacity: 0.55; cursor: not-allowed; transform: none; }

    .btn-sync-opt {
        padding: 6px 11px; background: var(--wls-surface-2);
        border: 1px solid var(--wls-border); border-radius: 8px;
        color: var(--wls-text-secondary); cursor: pointer; font-size: 0.76rem; font-weight: 600; white-space: nowrap;
        transition: all 0.15s ease;
    }
    .btn-sync-opt:hover:not(:disabled) { background: var(--wls-accent-soft); color: var(--wls-accent-text); border-color: var(--wls-accent-border); }
    .btn-sync-opt:disabled { opacity: 0.55; cursor: not-allowed; }

    .btn-quick {
        padding: 8px 14px; border-radius: 9px; font-size: 0.82rem; font-weight: 600; cursor: pointer;
        border: 1px solid var(--wls-accent-border); background: var(--wls-accent-soft); color: var(--wls-accent-text);
        transition: all 0.15s ease;
    }
    .btn-quick:hover { background: var(--wls-accent); color: #fff; }

    .bulk-progress-box {
        display: none;
        margin-bottom: 16px;
        padding: 14px 16px;
        border-radius: 12px;
        background: var(--wls-surface-2);
        border: 1px solid var(--wls-accent-border);
    }
    .bulk-progress-bar-bg {
        width: 100%; height: 8px; background: var(--wls-surface-3);
        border-radius: 99px; overflow: hidden; margin: 10px 0;
    }
    .bulk-progress-bar-fill {
        height: 100%; width: 0%; background: linear-gradient(90deg, #6366f1, #10b981);
        transition: width 0.25s ease;
    }
    .bulk-progress-log { font-size: 0.8rem; color: var(--wls-text-secondary); max-height: 110px; overflow-y: auto; }

    .wls-toast {
        position: fixed; bottom: 22px; right: 22px; z-index: 10000;
        padding: 12px 18px; border-radius: 11px; color: #fff; font-size: 0.86rem; font-weight: 600;
        box-shadow: var(--wls-shadow-modal); display: flex; align-items: center; gap: 9px;
    }
    .empty-state { text-align: center; padding: 48px 20px; color: var(--wls-text-muted); }
    .empty-state i { font-size: 2.3rem; margin-bottom: 12px; opacity: 0.6; }

    @media (max-width: 1024px) { .loc-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 640px) { .loc-grid { grid-template-columns: 1fr; } .pricing-table { min-width: 720px; } }
';
?>
<!DOCTYPE html>
<html lang="<?= wls_e($lang) ?>">
<head>
    <?php wls_render_head('WLS ' . $t['pricing'], $extraStyles); ?>
</head>
<body>
    <?php wls_render_sidebar('pricing', $lang); ?>

    <main class="wls-main">
        <div class="wls-page-header">
            <div>
                <div class="wls-page-kicker"><?= $lang === 'tr' ? '3 Lokasyon Otomatik Katalog' : '3-Location Automated Catalog' ?></div>
                <h1><i class="fas fa-cubes"></i> <?= $t['pricing'] ?></h1>
            </div>
            <div class="margin-controls">
                <label for="categoryFilter"><i class="fas fa-folder"></i> <?= $t['category'] ?>:</label>
                <select id="categoryFilter" onchange="loadProducts()">
                    <option value="">Cloud Server</option>
                </select>
            </div>
        </div>

        <?php wls_render_page_guide('pricing', $lang); ?>

        <div class="loc-grid" id="locationCards">
            <div class="loc-card active" role="button" tabindex="0" data-loc="all" onclick="setLocationFilter('all')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();setLocationFilter('all');}">
                <div class="loc-flag"><?= wls_flag_svg('all', 'lg') ?></div>
                <div>
                    <div class="loc-title"><?= $t['all_locations'] ?></div>
                    <div class="loc-counts">
                        <span class="c-in"><span id="locInAll">0</span> <?= $t['installed_short'] ?></span>
                        <span>&bull;</span>
                        <span class="c-av"><span id="locAvAll">0</span> <?= $t['available_short'] ?></span>
                    </div>
                </div>
            </div>
            <div class="loc-card" role="button" tabindex="0" data-loc="tr" onclick="setLocationFilter('tr')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();setLocationFilter('tr');}">
                <div class="loc-flag"><?= wls_flag_svg('tr', 'lg') ?></div>
                <div>
                    <div class="loc-title"><?= $t['loc_tr'] ?></div>
                    <div class="loc-counts">
                        <span class="c-in"><span id="locInTr">0</span> <?= $t['installed_short'] ?></span>
                        <span>&bull;</span>
                        <span class="c-av"><span id="locAvTr">0</span> <?= $t['available_short'] ?></span>
                    </div>
                </div>
            </div>
            <div class="loc-card" role="button" tabindex="0" data-loc="de" onclick="setLocationFilter('de')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();setLocationFilter('de');}">
                <div class="loc-flag"><?= wls_flag_svg('de', 'lg') ?></div>
                <div>
                    <div class="loc-title"><?= $t['loc_de'] ?></div>
                    <div class="loc-counts">
                        <span class="c-in"><span id="locInDe">0</span> <?= $t['installed_short'] ?></span>
                        <span>&bull;</span>
                        <span class="c-av"><span id="locAvDe">0</span> <?= $t['available_short'] ?></span>
                    </div>
                </div>
            </div>
            <div class="loc-card" role="button" tabindex="0" data-loc="us" onclick="setLocationFilter('us')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();setLocationFilter('us');}">
                <div class="loc-flag"><?= wls_flag_svg('us', 'lg') ?></div>
                <div>
                    <div class="loc-title"><?= $t['loc_us'] ?></div>
                    <div class="loc-counts">
                        <span class="c-in"><span id="locInUs">0</span> <?= $t['installed_short'] ?></span>
                        <span>&bull;</span>
                        <span class="c-av"><span id="locAvUs">0</span> <?= $t['available_short'] ?></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="top-bar">
            <div class="tab-buttons" role="tablist" aria-label="<?= $lang === 'tr' ? 'Ürün Görünümleri' : 'Product Views' ?>">
                <button type="button" class="tab-btn active" role="tab" aria-selected="true" onclick="switchTab('matched')" id="tabMatched">
                    <i class="fas fa-check-circle"></i> <?= $t['matched_products'] ?>
                    <span class="badge" id="matchedCount">0</span>
                </button>
                <button type="button" class="tab-btn" role="tab" aria-selected="false" onclick="switchTab('unmatched')" id="tabUnmatched">
                    <i class="fas fa-cloud-download-alt"></i> <?= $t['unmatched_products'] ?>
                    <span class="badge" id="unmatchedCount">0</span>
                </button>
                <button type="button" class="tab-btn" role="tab" aria-selected="false" onclick="openResellerExclusiveListing()" id="tabResellerExclusive" style="border:1px solid var(--rs-gold-border, rgba(217,119,6,0.42));">
                    <i class="fas fa-award" style="color:var(--rs-gold-text, var(--wls-amber));"></i> <?= $lang === 'tr' ? 'Bayilere Özel' : 'Reseller Exclusive' ?>
                    <span class="badge" style="background:rgba(245,158,11,0.18);color:var(--rs-gold-text, var(--wls-amber));">#77</span>
                </button>
            </div>
            <input type="text" id="productSearch" class="search-input" placeholder="<?= wls_e($t['search_placeholder']) ?>" oninput="renderAll()">
        </div>

        <div id="resellerCatBanner" class="wls-alert wls-alert-warning" role="alert" style="display:none;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:14px;">
            <div style="display:flex;align-items:center;gap:10px;">
                <i class="fas fa-award" id="resellerCatBannerIcon" style="color:var(--wls-amber);"></i>
                <span id="resellerCatBannerTxt"></span>
            </div>
            <a href="reseller.php?lang=<?= wls_e($lang) ?>" class="wls-btn wls-btn-secondary wls-btn-sm">
                <i class="fas fa-award"></i> <?= $lang === 'tr' ? 'Bayilik Programı' : 'Reseller Program' ?>
            </a>
        </div>

        <div class="tab-content active" id="contentMatched">
            <div id="missingUsdBanner" class="wls-alert wls-alert-error" role="alert" style="display:none;align-items:center;gap:10px;margin-bottom:12px;">
                <i class="fas fa-exclamation-triangle"></i>
                <span><?= $lang === 'tr'
                    ? '<strong>Kritik Uyarı:</strong> WHMCS Para Birimleri tablosunda <strong>USD</strong> tanımlı değil! Yanlış fiyat (1:1 dolar/lira hatası) yazılmasını önlemek için fiyat güncelleme ve içe aktarma kilitlendi. Lütfen <em>Sistem Ayarları &gt; Para Birimleri</em> altından USD ekleyin.'
                    : '<strong>Critical Warning:</strong> <strong>USD</strong> currency is missing from WHMCS Currencies! Price updates and imports are locked to prevent 1:1 USD-to-local mispricing. Please add USD under <em>System Settings &gt; Currencies</em>.' ?></span>
            </div>
            <div id="specDiffBanner" class="wls-alert wls-alert-warning" style="display:none;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
                <div style="display:flex;align-items:center;gap:10px;">
                    <i class="fas fa-exchange-alt"></i>
                    <span id="specDiffBannerText"></span>
                </div>
            </div>
            <div id="marginGuardBanner" class="wls-alert wls-alert-error" style="display:none;justify-content:space-between;flex-wrap:wrap;gap:10px;">
                <div style="display:flex;align-items:center;gap:10px;">
                    <i class="fas fa-shield-alt"></i>
                    <span id="marginGuardText"></span>
                </div>
                <button type="button" class="wls-btn wls-btn-primary wls-btn-sm" onclick="applyMargin()">
                    <i class="fas fa-calculator"></i> <?= $t['calculate'] ?>
                </button>
            </div>
            <div class="wls-card">
                <div class="pricing-header">
                    <div class="margin-controls">
                        <label for="margin"><?= $t['margin'] ?> (%):</label>
                        <input type="number" id="margin" value="<?= $defaultMargin ?>" step="0.5" min="0" max="500" oninput="syncMarginInputs('matched')">
                        <button type="button" class="wls-btn wls-btn-primary" onclick="applyMargin()">
                            <i class="fas fa-calculator"></i> <?= $t['calculate'] ?>
                        </button>
                    </div>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <button type="button" class="wls-btn wls-btn-secondary" id="btnLinkLadders" onclick="autoLinkUpgradeLadders()">
                            <i class="fas fa-sitemap"></i> <?= $lang === 'tr' ? 'Yükseltme Merdivenlerini Bağla' : 'Auto-Link Upgrade Ladders' ?>
                        </button>
                        <button type="button" class="wls-btn wls-btn-success" onclick="savePrices()">
                            <i class="fas fa-save"></i> <?= $t['save'] ?>
                        </button>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="pricing-table" id="matchedTable">
                        <thead>
                            <tr>
                                <th><?= $t['product_name'] ?></th>
                                <th><?= $t['location'] ?></th>
                                <th><?= $t['whmcs_group'] ?></th>
                                <th><?= $t['wls_product'] ?></th>
                                <th><?= $t['cost'] ?></th>
                                <th><?= $t['current_price'] ?></th>
                                <th><?= $t['new_price'] ?></th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td colspan="8" style="text-align:center;"><i class="fas fa-spinner fa-spin"></i> <?= $t['loading'] ?></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="tab-content" id="contentUnmatched">
            <div class="wls-card">
                <div class="setup-panel">
                    <div class="setup-field">
                        <label for="importMargin"><?= $t['margin'] ?> (%)</label>
                        <input type="number" id="importMargin" value="<?= $defaultMargin ?>" step="0.5" min="0" max="500" oninput="syncMarginInputs('import')">
                    </div>
                    <div class="setup-field">
                        <label for="groupModeSelect"><?= $t['group_mode'] ?></label>
                        <select id="groupModeSelect">
                            <option value="by_location"><?= $t['group_by_location'] ?></option>
                            <option value="single"><?= $t['group_single'] ?></option>
                        </select>
                    </div>
                    <div class="setup-field">
                        <label for="brandPrefix"><?= $t['brand_prefix'] ?></label>
                        <input type="text" id="brandPrefix" placeholder="<?= wls_e($t['brand_placeholder']) ?>" oninput="renderUnmatched()">
                    </div>
                    <div class="setup-checks">
                        <label><input type="checkbox" id="stripLocPrefix" onchange="renderUnmatched()"> <?= $t['strip_loc'] ?></label>
                        <label><input type="checkbox" id="importHidden"> <?= $t['import_hidden'] ?></label>
                    </div>
                </div>

                <div class="filter-toolbar">
                    <div class="series-pills" id="seriesPills">
                        <button type="button" class="series-pill active" data-series="all" onclick="setSeriesFilter('all')"><?= $t['all_series'] ?></button>
                        <button type="button" class="series-pill" data-series="vds" onclick="setSeriesFilter('vds')">VDS</button>
                        <button type="button" class="series-pill" data-series="cloud" onclick="setSeriesFilter('cloud')">Cloud</button>
                        <button type="button" class="series-pill" data-series="flex" onclick="setSeriesFilter('flex')">Cloud Flex</button>
                        <button type="button" class="series-pill" data-series="managed" onclick="setSeriesFilter('managed')">Managed</button>
                        <button type="button" class="series-pill" data-series="lxc" onclick="setSeriesFilter('lxc')">LXC</button>
                    </div>
                    <div class="bulk-actions">
                        <button type="button" class="btn-quick" onclick="selectAllThreeLocVds()">
                            <i class="fas fa-bolt"></i> <?= $t['quick_vds_3loc'] ?>
                        </button>
                        <button type="button" class="wls-btn wls-btn-success" id="btnBulkImport" onclick="bulkImportSelected()" disabled>
                            <i class="fas fa-cloud-download-alt"></i> <?= $t['import_selected'] ?> (<span id="selectedCount">0</span>)
                        </button>
                    </div>
                </div>

                <div class="bulk-progress-box" id="bulkProgressBox">
                    <div style="display:flex;justify-content:space-between;align-items:center;">
                        <strong id="bulkProgressTitle">...</strong>
                        <span id="bulkProgressCounter" style="font-size:0.85rem;color:#60a5fa;">0 / 0</span>
                    </div>
                    <div class="bulk-progress-bar-bg">
                        <div class="bulk-progress-bar-fill" id="bulkProgressBar"></div>
                    </div>
                    <div class="bulk-progress-log" id="bulkProgressLog"></div>
                </div>

                <div class="table-responsive">
                    <table class="pricing-table" id="unmatchedTable">
                        <thead>
                            <tr>
                                <th style="width:36px;"><input type="checkbox" id="selectAllUnmatched" onchange="toggleSelectAllVisible(this.checked)"></th>
                                <th>WLS ID</th>
                                <th><?= $t['preview_name'] ?></th>
                                <th><?= $t['location'] ?></th>
                                <th><?= $t['specs'] ?></th>
                                <th><?= $t['cost'] ?></th>
                                <th><?= $t['preview_price'] ?></th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td colspan="8" style="text-align:center;"><i class="fas fa-spinner fa-spin"></i> <?= $t['loading'] ?></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

<script>
var uiLang = <?= json_encode($lang) ?>;
var lang = <?= json_encode($t) ?>;
var state = {
    matched: [],
    unmatched: [],
    whmcsGroups: [],
    locationFilter: 'all',
    seriesFilter: 'all',
    selectedIds: {}
};

$(document).ready(function() {
    loadCategories(function() {
        loadProducts();
    });
});

function showToast(msg, type) {
    if (typeof window.wlsToast === "function") {
        window.wlsToast(msg, type === "error" ? "error" : "success");
        return;
    }
    $(".wls-toast").remove();
    var bg = type === "error" ? "linear-gradient(135deg,#ef4444,#dc2626)" : "linear-gradient(135deg,#10b981,#059669)";
    var icon = type === "error" ? "fa-exclamation-circle" : "fa-check-circle";
    var $el = $('<div class="wls-toast" style="background:' + bg + '"><i class="fas ' + icon + '"></i><span></span></div>');
    $el.find("span").text(msg);
    $("body").append($el);
    setTimeout(function() { $el.fadeOut(300, function() { $(this).remove(); }); }, 3800);
}

function getMarginValue() {
    var m = parseFloat($("#margin").val());
    return isNaN(m) ? 20 : m;
}

function syncMarginInputs(source) {
    var val = source === 'import' ? $("#importMargin").val() : $("#margin").val();
    $("#margin").val(val);
    $("#importMargin").val(val);
    if (source === 'import') {
        renderUnmatched();
    }
}

function loadCategories(doneCb) {
    $.post("ajax/pricing.php", {action: "get_categories"}, function(d) {
        if (d.status !== "success" || !d.categories || !d.categories.categories) {
            if (typeof doneCb === "function") doneCb();
            return;
        }
        var $sel = $("#categoryFilter");
        var currentVal = $sel.val();
        var html = '';
        d.categories.categories.forEach(function(cat) {
            var isRs = !!cat.is_reseller_exclusive || String(cat.id) === String(d.reseller_exclusive_category_id || 77);
            var label = isRs
                ? ('★ [' + (uiLang === 'tr' ? 'Bayilere Özel' : 'Reseller Exclusive') + '] ' + cat.name)
                : cat.name;
            html += '<option value="' + wlsEsc(cat.id) + '">' + wlsEsc(label) + '</option>';
            if (Array.isArray(cat.subcategories)) {
                cat.subcategories.forEach(function(sub) {
                    html += '<option value="' + wlsEsc(sub.id) + '">&nbsp;&nbsp;&mdash; ' + wlsEsc(sub.name) + '</option>';
                });
            }
        });
        if (html) {
            $sel.html(html);
            if (currentVal) $sel.val(currentVal);
        }
        if (typeof doneCb === "function") doneCb();
    }, "json").fail(function() {
        if (typeof doneCb === "function") doneCb();
    });
}

function populateGroupModeSelect(groups) {
    var $sel = $("#groupModeSelect");
    var prev = $sel.val() || 'by_location';
    var html = '<option value="by_location">' + wlsEsc(lang.group_by_location) + '</option>';
    html += '<option value="single">' + wlsEsc(lang.group_single) + '</option>';
    (groups || []).forEach(function(g) {
        html += '<option value="existing:' + wlsEsc(g.id) + '">' + wlsEsc(lang.existing_group_prefix + g.name) + '</option>';
    });
    $sel.html(html);
    if ($sel.find('option[value="' + prev.replace(/"/g, '') + '"]').length) {
        $sel.val(prev);
    }
}

function getSelectedGroupParams() {
    var val = $("#groupModeSelect").val() || 'by_location';
    if (val.indexOf('existing:') === 0) {
        return { group_mode: 'existing', target_group_id: parseInt(val.split(':')[1], 10) || 0 };
    }
    return { group_mode: val, target_group_id: 0 };
}

function setLocationFilter(loc) {
    state.locationFilter = loc;
    $("#locationCards .loc-card").removeClass("active");
    $('#locationCards .loc-card[data-loc="' + loc + '"]').addClass("active");
    renderAll();
}

function setSeriesFilter(series) {
    state.seriesFilter = series;
    $("#seriesPills .series-pill").removeClass("active");
    $('#seriesPills .series-pill[data-series="' + series + '"]').addClass("active");
    renderUnmatched();
}

function openResellerExclusiveListing() {
    var rsCatId = String(state.resellerExclusiveCatId || 77);
    var $sel = $("#categoryFilter");
    var curVal = String($sel.val() || '');
    if (curVal !== '' && curVal !== rsCatId) {
        state.lastStandardCategoryId = curVal;
    }
    if ($sel.find('option[value="' + rsCatId + '"]').length === 0) {
        var fallbackLabel = '★ [' + (uiLang === 'tr' ? 'Bayilere Özel' : 'Reseller Exclusive') + '] ' + (uiLang === 'tr' ? 'Bayiye Özel VPS' : 'Reseller Exclusive VPS');
        $sel.append('<option value="' + wlsEsc(rsCatId) + '">' + wlsEsc(fallbackLabel) + '</option>');
    }
    $sel.val(rsCatId);
    state.seriesFilter = 'all';
    state.locationFilter = 'all';
    $("#locationCards .loc-card").removeClass("active");
    $('#locationCards .loc-card[data-loc="all"]').addClass("active");
    $("#seriesPills .series-pill").removeClass("active");
    $('#seriesPills .series-pill[data-series="all"]').addClass("active");
    $("#tabMatched, #tabUnmatched").removeClass("active").attr("aria-selected", "false");
    $("#tabResellerExclusive").addClass("active").attr("aria-selected", "true");
    $("#contentMatched").removeClass("active");
    $("#contentUnmatched").addClass("active");
    loadProducts();
}

function switchTab(tab) {
    var rsCatId = String(state.resellerExclusiveCatId || 77);
    var $sel = $("#categoryFilter");
    var leavingRs = (String($sel.val() || '') === rsCatId && state.lastStandardCategoryId);
    if (leavingRs) {
        $sel.val(state.lastStandardCategoryId);
    }
    $("#tabMatched, #tabUnmatched, #tabResellerExclusive").removeClass("active").attr("aria-selected", "false");
    $(".tab-content").removeClass("active");
    if (tab === 'matched') {
        $("#tabMatched").addClass("active").attr("aria-selected", "true");
        $("#contentMatched").addClass("active");
    } else {
        $("#tabUnmatched").addClass("active").attr("aria-selected", "true");
        $("#contentUnmatched").addClass("active");
    }
    if (leavingRs) {
        loadProducts();
    }
}

function loadProducts() {
    var catId = $("#categoryFilter").val() || "";
    $("#matchedTable tbody, #unmatchedTable tbody").html('<tr><td colspan="8" style="text-align:center;"><i class="fas fa-spinner fa-spin"></i> ' + wlsEsc(lang.loading) + '</td></tr>');
    $.post("ajax/pricing.php", {action: "get_products", category_id: catId, lang: uiLang}, function(d) {
        if (d.status === "success") {
            if (!catId && d.selected_category_id) {
                $("#categoryFilter").val(String(d.selected_category_id));
            }
            state.matched = d.matched || [];
            state.unmatched = d.unmatched || [];
            state.whmcsGroups = d.whmcs_groups || [];
            state.hasUsdCurrency = d.has_usd_currency !== false;
            state.usdToDefaultRate = parseFloat(d.usd_to_default_rate) > 0 ? parseFloat(d.usd_to_default_rate) : null;
            state.currencyToDefaultRates = d.currency_to_default_rates || {};
            state.defaultCurrencyCode = d.default_currency_code || 'USD';
            state.resellerExclusiveCatId = d.reseller_exclusive_category_id || 77;
            state.isResellerExclusiveCat = !!d.is_reseller_exclusive_category;
            state.resellerTier = d.reseller_tier || null;
            state.selectedIds = {};
            if (state.isResellerExclusiveCat) {
                $("#seriesPills").hide();
                $("#tabMatched, #tabUnmatched").removeClass("active").attr("aria-selected", "false");
                $("#tabResellerExclusive").addClass("active").attr("aria-selected", "true");
                $("#resellerCatBanner").removeClass("wls-alert-info").addClass("wls-alert-warning");
                $("#resellerCatBannerIcon").css("color", "var(--wls-amber)");
                $("#resellerCatBannerTxt").html(uiLang === 'tr'
                    ? '<strong>Bayilere Özel Kategori (#77):</strong> Bu ürünler zaten temel bayi fiyatıyla sunulmaktadır. Silver/Gold bayilik planı indirimi bu kategoriye uygulanmaz. Diğer kategorilerdeki ürünler normal olarak ayrıca satılabilir.'
                    : '<strong>Reseller-Exclusive Category (#77):</strong> These packages already carry base reseller pricing. Silver/Gold tier discounts do not apply to this category. Products in other categories remain sellable separately.');
                $("#resellerCatBanner").css("display", "flex");
            } else if (state.resellerTier && state.resellerTier.discount_active && parseFloat(state.resellerTier.discount_rate) > 0) {
                if (catId && String(catId) !== String(state.resellerExclusiveCatId)) {
                    state.lastStandardCategoryId = String(catId);
                }
                $("#seriesPills").show();
                $("#tabResellerExclusive").removeClass("active").attr("aria-selected", "false");
                $("#resellerCatBanner").removeClass("wls-alert-warning").addClass("wls-alert-info");
                $("#resellerCatBannerIcon").css("color", "var(--wls-accent-text)");
                if (state.resellerTier.promo_override) {
                    $("#resellerCatBannerTxt").html(uiLang === 'tr'
                        ? 'Aktif <strong>' + wlsEsc(state.resellerTier.plan_name) + ' (%' + wlsEsc(state.resellerTier.discount_rate) + ')</strong> planınız var ancak Ayarlar\'da kupon kodu (<strong>' + wlsEsc(state.resellerTier.promo_code || '') + '</strong>) tanımlı. Kupon indirimi bayilik indiriminin yerine geçtiği için güvenli marj adına <strong>liste maliyeti</strong> gösteriliyor.'
                        : 'You have an active <strong>' + wlsEsc(state.resellerTier.plan_name) + ' (' + wlsEsc(state.resellerTier.discount_rate) + '%)</strong> plan, but a global promo code (<strong>' + wlsEsc(state.resellerTier.promo_code || '') + '</strong>) is set. Because coupons replace reseller discounts, <strong>list cost</strong> is shown for safe margins.');
                } else {
                    $("#resellerCatBannerTxt").html(uiLang === 'tr'
                        ? 'Aktif <strong>' + wlsEsc(state.resellerTier.plan_name) + ' (%' + wlsEsc(state.resellerTier.discount_rate) + ')</strong> bayilik indiriminiz otomatik uygulandı — gösterilen maliyet ve kâr marjı <strong>net bayi fiyatı</strong> üzerindendir (<em>Bayilere Özel #77 hariç</em>).'
                        : 'Your active <strong>' + wlsEsc(state.resellerTier.plan_name) + ' (' + wlsEsc(state.resellerTier.discount_rate) + '%)</strong> tier discount is automatically applied — costs and margins reflect your <strong>net reseller cost</strong> (<em>excluding Reseller Exclusive #77</em>).');
                }
                $("#resellerCatBanner").css("display", "flex");
            } else {
                if (catId && String(catId) !== String(state.resellerExclusiveCatId)) {
                    state.lastStandardCategoryId = String(catId);
                }
                $("#seriesPills").show();
                $("#tabResellerExclusive").removeClass("active").attr("aria-selected", "false");
                $("#resellerCatBanner").hide();
            }
            if (!state.hasUsdCurrency) {
                $("#missingUsdBanner").css("display", "flex");
                $("#btnBulkImport").prop("disabled", true);
            } else {
                $("#missingUsdBanner").hide();
            }
            populateGroupModeSelect(state.whmcsGroups);
            updateLocationCounters(d.location_counts || {});
            renderAll();
            updateSelectedCounter();
        } else {
            $("#matchedTable tbody, #unmatchedTable tbody").html('<tr><td colspan="8" style="color:#f87171;">' + wlsEsc(d.message || lang.save_error) + '</td></tr>');
        }
    }, "json").fail(function() {
        $("#matchedTable tbody, #unmatchedTable tbody").html('<tr><td colspan="8" style="color:#f87171;">' + wlsEsc(lang.save_error) + '</td></tr>');
    });
}

function updateLocationCounters(counts) {
    var m = (state.isResellerExclusiveCat && counts.matched_reseller) ? counts.matched_reseller : (counts.matched || {});
    var u = counts.unmatched || {};
    $("#locInAll").text(m.all || 0); $("#locAvAll").text(u.all || 0);
    $("#locInTr").text(m.tr || 0);   $("#locAvTr").text(u.tr || 0);
    $("#locInDe").text(m.de || 0);   $("#locAvDe").text(u.de || 0);
    $("#locInUs").text(m.us || 0);   $("#locAvUs").text(u.us || 0);
}

function formatPreviewName(rawName) {
    var name = String(rawName || '').trim();
    var brand = ($("#brandPrefix").val() || '').trim();
    var stripLoc = $("#stripLocPrefix").is(":checked");
    if (stripLoc) {
        name = name.replace(/^(?:DE|US|TR)\s*[-–:]\s*/i, '');
    }
    if (brand !== '') {
        var m = name.match(/^((?:DE|US|TR)\s*[-–:]\s*)?DC\s+(.+)$/i);
        if (m) {
            name = (m[1] || '') + brand + ' ' + m[2];
        } else {
            name = brand + ' ' + name;
        }
    }
    return name.replace(/\s+/g, ' ').trim();
}

function renderLocPill(code, label, flag) {
    var cls = code === 'de' ? 'loc-pill-de' : (code === 'us' ? 'loc-pill-us' : 'loc-pill-tr');
    var flagHtml = (typeof window.wlsFlagSvg === 'function') ? window.wlsFlagSvg(code, 'sm') : wlsEsc(flag || '');
    return '<span class="loc-pill ' + cls + '">' + flagHtml + ' ' + wlsEsc(label || String(code || '').toUpperCase()) + '</span>';
}

function renderSpecTags(specs) {
    if (!specs || typeof specs !== 'object') return '';
    var parts = [];
    ['cpu', 'ram', 'disk', 'bandwidth', 'port', 'ip', 'snapshot', 'backup'].forEach(function(k) {
        if (specs[k]) {
            var val = String(specs[k]);
            if (k === 'bandwidth') {
                val = (uiLang === 'tr' ? 'Trafik: ' : 'Traffic: ') + val;
            }
            parts.push('<span class="spec-tag">' + wlsEsc(val) + '</span>');
        }
    });
    return parts.length ? ('<div class="spec-tags">' + parts.join('') + '</div>') : '';
}

function cycleSuffix(cycle) {
    return cycle === 'a' ? lang.per_yr : lang.per_mo;
}

function matchesSearch(item, q) {
    if (!q) return true;
    var hay = [item.whmcs_name, item.wls_name, item.wls_id, item.wls_location, item.whmcs_group_name].join(' ').toLowerCase();
    return hay.indexOf(q) !== -1;
}

function renderAll() {
    renderMatched();
    renderUnmatched();
}

function getSourceToDefaultRate(p) {
    if (p && p.source_to_default_rate !== null && p.source_to_default_rate !== undefined && parseFloat(p.source_to_default_rate) > 0) {
        return parseFloat(p.source_to_default_rate);
    }
    var src = String((p && p.wls_currency) || '').toUpperCase().trim();
    if (src === 'TL') src = 'TRY';
    var def = String(state.defaultCurrencyCode || 'USD').toUpperCase().trim();
    if (def === 'TL') def = 'TRY';
    if (src !== '' && src === def) return 1.0;
    if (src !== '' && state.currencyToDefaultRates && parseFloat(state.currencyToDefaultRates[src]) > 0) {
        return parseFloat(state.currencyToDefaultRates[src]);
    }
    return null;
}

function renderMatched() {
    var q = ($("#productSearch").val() || '').trim().toLowerCase();
    var list = state.matched.filter(function(p) {
        if (state.locationFilter !== 'all' && p.location_code !== state.locationFilter) return false;
        return matchesSearch(p, q);
    });
    $("#matchedCount").text(list.length);
    if (list.length === 0) {
        $("#marginGuardBanner").hide();
        $("#specDiffBanner").hide();
        $("#matchedTable tbody").html('<tr><td colspan="8" class="empty-state"><i class="fas fa-box-open"></i><p>' + wlsEsc(lang.no_products) + '</p></td></tr>');
        return;
    }
    var html = '';
    var belowCostCount = 0;
    var specChangedCount = 0;
    var defCurr = state.defaultCurrencyCode || 'USD';
    var defNorm = defCurr === 'TL' ? 'TRY' : defCurr;
    list.forEach(function(p) {
        var costSrc = parseFloat(p.wls_price) || 0;
        var srcCurr = String(p.wls_currency || '').toUpperCase().trim();
        var srcNorm = srcCurr === 'TL' ? 'TRY' : srcCurr;
        var srcRate = getSourceToDefaultRate(p);
        var costDef = (p.cost_default !== null && p.cost_default !== undefined && isFinite(parseFloat(p.cost_default)))
            ? parseFloat(p.cost_default)
            : (srcRate !== null ? costSrc * srcRate : null);
        var curr = parseFloat(p.current_price) || 0;
        var cyc = cycleSuffix(p.price_cycle);
        var marginBadge = '';
        if (costDef !== null && costDef > 0) {
            var pct = ((curr - costDef) / costDef) * 100;
            if (curr < costDef) {
                belowCostCount++;
                marginBadge = ' <span class="wls-badge wls-badge-danger wls-tabular">' + wlsEsc(lang.below_cost) + ' (' + pct.toFixed(0) + '%)</span>';
            } else if (pct < 5) {
                marginBadge = ' <span class="wls-badge wls-badge-warning wls-tabular">' + wlsEsc(lang.low_margin) + ' (+' + pct.toFixed(0) + '%)</span>';
            } else {
                marginBadge = ' <span class="wls-badge wls-badge-success wls-tabular">+' + pct.toFixed(0) + '%</span>';
            }
        } else if (costSrc > 0 && srcRate === null) {
            marginBadge = ' <span class="wls-badge wls-badge-warning">' + (uiLang === 'tr' ? 'Kur eksik' : 'FX missing') + '</span>';
        }
        var dataCostDefAttr = (costDef !== null && costDef > 0) ? costDef.toFixed(6) : '';
        html += '<tr data-id="' + wlsEsc(p.whmcs_id) + '" data-wls-id="' + wlsEsc(p.wls_id) + '" data-cost="' + wlsEsc(costSrc) + '" data-cost-currency="' + wlsEsc(srcNorm) + '" data-cost-default="' + wlsEsc(dataCostDefAttr) + '" data-cycle="' + wlsEsc(p.price_cycle || 'm') + '">';
        html += '<td><div class="product-name">' + wlsEsc(p.whmcs_name) + (p.whmcs_hidden ? ' <small style="color:var(--wls-amber);">(' + (<?= $lang === 'tr' ? "'Gizli'" : "'Hidden'" ?>) + ')</small>' : '') + '</div><div class="product-sub">WHMCS #' + wlsEsc(p.whmcs_id) + '</div></td>';
        html += '<td>' + renderLocPill(p.location_code, p.wls_location, p.location_flag) + '</td>';
        html += '<td><span class="grp-badge">' + wlsEsc(p.whmcs_group_name || '-') + '</span></td>';
        var specChangeBtn = '';
        if (p.description_changed) {
            specChangedCount++;
            var diffCount = Array.isArray(p.spec_diff) ? p.spec_diff.length : 0;
            var diffHint = diffCount > 0 ? (' (' + diffCount + ')') : '';
            specChangeBtn = ' <button type="button" class="wls-badge wls-badge-warning js-spec-diff" data-whmcs-id="' + wlsEsc(p.whmcs_id) + '" style="cursor:pointer;border:1px solid rgba(217,119,6,0.45);background:rgba(245,158,11,0.14);font-size:0.7rem;padding:2px 7px;vertical-align:middle;"><i class="fas fa-exchange-alt"></i> ' + wlsEsc(lang.spec_changed_badge) + diffHint + '</button>';
        }
        var rsBadgeM = p.is_reseller_exclusive
            ? ' <span class="wls-badge wls-badge-warning" style="font-size:0.68rem;padding:2px 6px;"><i class="fas fa-award"></i> ' + (uiLang === 'tr' ? 'Bayiye Özel · Ek İndirim Yok' : 'Reseller Exclusive · No Extra Discount') + '</span>'
            : '';
        html += '<td><div>' + wlsEsc(p.wls_name) + ' <small style="color:var(--wls-text-muted);">(#' + wlsEsc(p.wls_id) + ')</small>' + rsBadgeM + specChangeBtn + '</div>' + renderSpecTags(p.specs) + '</td>';
        var costSub = (srcNorm !== '' && srcNorm !== '-' && srcNorm !== defNorm && costDef !== null && costDef > 0) ? ('<div style="font-size:0.72rem;color:var(--wls-text-muted);">&asymp; ' + costDef.toFixed(2) + ' ' + wlsEsc(defCurr) + '</div>') : '';
        var listStrikeM = '';
        var discRateM = parseFloat(p.reseller_discount_rate) || 0;
        var listSrcM = parseFloat(p.wls_list_price) || 0;
        if (discRateM > 0 && listSrcM > costSrc) {
            listStrikeM = '<div style="font-size:0.72rem;color:var(--wls-text-muted);"><span style="text-decoration:line-through;">' + listSrcM.toFixed(2) + ' ' + wlsEsc(p.wls_currency) + '</span> <span class="wls-badge wls-badge-success" style="font-size:0.65rem;padding:1px 5px;">-' + (uiLang === 'tr' ? ('%' + discRateM) : (discRateM + '%')) + '</span></div>';
        }
        html += '<td class="wls-tabular">' + listStrikeM + '<strong style="color:var(--wls-emerald);">' + costSrc.toFixed(2) + '</strong> <small>' + wlsEsc(p.wls_currency) + wlsEsc(cyc) + '</small>' + costSub + '</td>';
        html += '<td class="wls-tabular">' + curr.toFixed(2) + ' <small style="color:var(--wls-text-muted);">' + wlsEsc(defCurr) + wlsEsc(cyc) + '</small><div style="margin-top:4px;">' + marginBadge + '</div></td>';
        html += '<td><input type="number" class="price-input newp" value="' + curr.toFixed(2) + '" step="0.01" min="0"></td>';
        html += '<td><div style="display:inline-flex;gap:5px;flex-wrap:wrap;"><button type="button" class="btn-sync-opt js-sync-opt" data-whmcs-id="' + wlsEsc(p.whmcs_id) + '" data-wls-id="' + wlsEsc(p.wls_id) + '"><i class="fas fa-sync-alt"></i> ' + wlsEsc(lang.sync_options) + '</button><button type="button" class="wls-btn wls-btn-secondary wls-btn-sm js-prod-policy" data-whmcs-id="' + wlsEsc(p.whmcs_id) + '" data-name="' + wlsEsc(p.whmcs_name) + '" title="' + (<?= $lang === 'tr' ? "'Müşteri İzin Politikası'" : "'Client Feature Policy'" ?>) + '"><i class="fas fa-user-shield"></i></button></div></td>';
        html += '</tr>';
    });
    if (belowCostCount > 0) {
        $("#marginGuardText").html('<strong>' + belowCostCount + '</strong> ' + wlsEsc(lang.margin_warn_banner));
        $("#marginGuardBanner").css("display", "flex");
    } else {
        $("#marginGuardBanner").hide();
    }
    if (specChangedCount > 0) {
        $("#specDiffBannerText").html('<strong>' + specChangedCount + '</strong> ' + wlsEsc(lang.spec_changed_banner));
        $("#specDiffBanner").css("display", "flex");
    } else {
        $("#specDiffBanner").hide();
    }
    $("#matchedTable tbody").html(html);
    $("#matchedTable tbody").off("click", ".js-sync-opt").on("click", ".js-sync-opt", function() {
        syncConfigOptions($(this).attr("data-whmcs-id"), $(this).attr("data-wls-id"), this);
    });
    $("#matchedTable tbody").off("click", ".js-prod-policy").on("click", ".js-prod-policy", function() {
        openProductPolicyModal($(this).attr("data-whmcs-id"), $(this).attr("data-name"));
    });
    $("#matchedTable tbody").off("click", ".js-spec-diff").on("click", ".js-spec-diff", function() {
        openSpecDiffModal($(this).attr("data-whmcs-id"));
    });
}

function getFilteredUnmatched() {
    var q = ($("#productSearch").val() || '').trim().toLowerCase();
    return state.unmatched.filter(function(p) {
        if (state.locationFilter !== 'all' && p.location_code !== state.locationFilter) return false;
        if (state.seriesFilter !== 'all' && p.series !== state.seriesFilter) return false;
        return matchesSearch(p, q);
    });
}

function renderUnmatched() {
    var list = getFilteredUnmatched();
    var m = getMarginValue();
    $("#unmatchedCount").text(list.length);
    var allSel = list.length > 0 && list.every(function(p) { return !!state.selectedIds[String(p.wls_id)]; });
    $("#selectAllUnmatched").prop("checked", allSel);

    if (list.length === 0) {
        $("#unmatchedTable tbody").html('<tr><td colspan="8" class="empty-state"><i class="fas fa-check-circle" style="color:var(--wls-emerald);"></i><p>' + wlsEsc(lang.all_matched) + '</p></td></tr>');
        return;
    }

    var defCur = state.defaultCurrencyCode || 'USD';
    var defNorm = defCur === 'TL' ? 'TRY' : defCur;
    var html = '';
    list.forEach(function(p) {
        var cost = parseFloat(p.wls_price) || 0;
        var srcCurr = String(p.wls_currency || '').toUpperCase().trim();
        var srcNorm = srcCurr === 'TL' ? 'TRY' : srcCurr;
        var srcRate = getSourceToDefaultRate(p);
        var costDef = (p.cost_default !== null && p.cost_default !== undefined && isFinite(parseFloat(p.cost_default)))
            ? parseFloat(p.cost_default)
            : (srcRate !== null ? cost * srcRate : null);
        var sell = (cost * (1 + m / 100)).toFixed(2);
        var cyc = cycleSuffix(p.price_cycle);
        var previewName = formatPreviewName(p.wls_name);
        var checked = state.selectedIds[String(p.wls_id)] ? ' checked' : '';
        var defNote = '';
        if (srcNorm !== '' && srcNorm !== '-' && srcNorm !== defNorm) {
            if (costDef !== null && costDef > 0) {
                defNote = '<div style="font-size:0.72rem;color:var(--wls-text-muted);">&approx; ' + (costDef * (1 + m / 100)).toFixed(2) + ' ' + wlsEsc(defCur) + wlsEsc(cyc) + '</div>';
            } else {
                defNote = '<div style="font-size:0.72rem;color:var(--wls-amber);">' + (uiLang === 'tr' ? 'Kur tanımlı değil' : 'FX rate missing') + '</div>';
            }
        }
        html += '<tr id="unmatched-row-' + wlsEsc(p.wls_id) + '">';
        html += '<td><input type="checkbox" class="js-unmatched-chk" data-wls-id="' + wlsEsc(p.wls_id) + '"' + checked + '></td>';
        html += '<td><strong style="color:var(--wls-accent-text);">#' + wlsEsc(p.wls_id) + '</strong></td>';
        var rsBadgeU = p.is_reseller_exclusive
            ? ' <span class="wls-badge wls-badge-warning" style="font-size:0.68rem;padding:2px 6px;"><i class="fas fa-award"></i> ' + (uiLang === 'tr' ? 'Bayiye Özel · Ek İndirim Yok' : 'Reseller Exclusive · No Extra Discount') + '</span>'
            : '';
        html += '<td><div class="product-name">' + wlsEsc(previewName) + rsBadgeU + '</div>' + (previewName !== p.wls_name ? '<div class="product-sub">WLS: ' + wlsEsc(p.wls_name) + '</div>' : '') + '</td>';
        html += '<td>' + renderLocPill(p.location_code, p.wls_location, p.location_flag) + '</td>';
        html += '<td>' + (renderSpecTags(p.specs) || '<span style="color:var(--wls-text-muted);font-size:0.78rem;">' + wlsEsc(p.series || '-') + '</span>') + '</td>';
        var listStrikeU = '';
        var discRateU = parseFloat(p.reseller_discount_rate) || 0;
        var listSrcU = parseFloat(p.wls_list_price) || 0;
        if (discRateU > 0 && listSrcU > cost) {
            listStrikeU = '<div style="font-size:0.72rem;color:var(--wls-text-muted);"><span style="text-decoration:line-through;">' + listSrcU.toFixed(2) + ' ' + wlsEsc(p.wls_currency) + '</span> <span class="wls-badge wls-badge-success" style="font-size:0.65rem;padding:1px 5px;">-' + (uiLang === 'tr' ? ('%' + discRateU) : (discRateU + '%')) + '</span></div>';
        }
        html += '<td>' + listStrikeU + '<strong style="color:var(--wls-emerald);">' + cost.toFixed(2) + '</strong> <small>' + wlsEsc(p.wls_currency) + wlsEsc(cyc) + '</small></td>';
        html += '<td><strong style="color:var(--wls-text);">' + sell + '</strong> <small style="color:var(--wls-text-muted);">' + wlsEsc(p.wls_currency) + wlsEsc(cyc) + '</small>' + defNote + '</td>';
        html += '<td><button type="button" class="btn-create js-create-product" data-wls-id="' + wlsEsc(p.wls_id) + '" data-wls-name="' + wlsEsc(p.wls_name) + '"><i class="fas fa-plus"></i> ' + wlsEsc(lang.create_product) + '</button></td>';
        html += '</tr>';
    });
    $("#unmatchedTable tbody").html(html);

    $("#unmatchedTable tbody").off("change", ".js-unmatched-chk").on("change", ".js-unmatched-chk", function() {
        var id = String($(this).attr("data-wls-id"));
        if (this.checked) state.selectedIds[id] = true;
        else delete state.selectedIds[id];
        updateSelectedCounter();
    });

    $("#unmatchedTable tbody").off("click", ".js-create-product").on("click", ".js-create-product", function() {
        createSingleProduct($(this).attr("data-wls-id"), $(this).attr("data-wls-name"), this);
    });
}

function toggleSelectAllVisible(checked) {
    getFilteredUnmatched().forEach(function(p) {
        var id = String(p.wls_id);
        if (checked) state.selectedIds[id] = true;
        else delete state.selectedIds[id];
    });
    renderUnmatched();
    updateSelectedCounter();
}

function selectAllThreeLocVds() {
    state.selectedIds = {};
    var count = 0;
    state.unmatched.forEach(function(p) {
        if (p.series === 'vds') {
            state.selectedIds[String(p.wls_id)] = true;
            count++;
        }
    });
    setLocationFilter('all');
    setSeriesFilter('vds');
    updateSelectedCounter();
    if (count === 0) {
        showToast(lang.all_matched, "success");
    } else {
        showToast(count + <?= $lang === 'tr' ? "' VDS (TR + DE + US) seçildi'" : "' VDS (TR + DE + US) selected'" ?>, "success");
    }
}

function updateSelectedCounter() {
    var n = Object.keys(state.selectedIds).length;
    $("#selectedCount").text(n);
    $("#btnBulkImport").prop("disabled", n === 0);
}

function buildImportPayload(wlsId, rawName) {
    var grp = getSelectedGroupParams();
    return {
        action: "create_product",
        wls_id: wlsId,
        name: rawName,
        margin: getMarginValue(),
        group_mode: grp.group_mode,
        target_group_id: grp.target_group_id,
        brand_prefix: ($("#brandPrefix").val() || '').trim(),
        strip_loc_prefix: $("#stripLocPrefix").is(":checked") ? 1 : 0,
        hidden: $("#importHidden").is(":checked") ? 1 : 0,
        lang: uiLang
    };
}

function createSingleProduct(wlsId, wlsName, btn) {
    $(btn).prop("disabled", true).html('<i class="fas fa-spinner fa-spin"></i> ' + wlsEsc(lang.creating));
    $.post("ajax/pricing.php", buildImportPayload(wlsId, wlsName), function(d) {
        if (d.status === "success") {
            showToast(d.message || lang.imported_badge, "success");
            loadProducts();
        } else {
            showToast(d.message || lang.save_error, "error");
            $(btn).prop("disabled", false).html('<i class="fas fa-plus"></i> ' + wlsEsc(lang.create_product));
        }
    }, "json").fail(function() {
        showToast(lang.save_error, "error");
        $(btn).prop("disabled", false).html('<i class="fas fa-plus"></i> ' + wlsEsc(lang.create_product));
    });
}

function bulkImportSelected() {
    var ids = Object.keys(state.selectedIds);
    if (ids.length === 0) return;
    if (!confirm(lang.confirm_bulk_import + " (" + ids.length + ")")) return;

    var byId = {};
    state.unmatched.forEach(function(p) { byId[String(p.wls_id)] = p; });
    var queue = ids.map(function(id) { return byId[id]; }).filter(Boolean);
    if (queue.length === 0) return;

    $("#btnBulkImport").prop("disabled", true);
    $("#bulkProgressBox").show();
    $("#bulkProgressLog").empty();
    $("#bulkProgressBar").css("width", "0%");
    $("#bulkProgressTitle").text(lang.creating);

    var total = queue.length;
    var done = 0;
    var okCount = 0;
    var failCount = 0;

    function runNext() {
        if (done >= total) {
            $("#bulkProgressTitle").text(lang.import_done + " (" + okCount + " OK" + (failCount ? ", " + failCount + " ERR" : "") + ")");
            showToast(lang.import_done + ": " + okCount + "/" + total, failCount ? "error" : "success");
            loadProducts();
            return;
        }
        var item = queue[done];
        $("#bulkProgressCounter").text((done + 1) + " / " + total);
        var $rowBtn = $('#unmatched-row-' + item.wls_id + ' .js-create-product');
        $rowBtn.prop("disabled", true).html('<i class="fas fa-spinner fa-spin"></i>');

        $.post("ajax/pricing.php", buildImportPayload(item.wls_id, item.wls_name), function(d) {
            done++;
            var pct = Math.round((done / total) * 100);
            $("#bulkProgressBar").css("width", pct + "%");
            if (d.status === "success") {
                okCount++;
                $rowBtn.html('<i class="fas fa-check"></i> ' + wlsEsc(lang.imported_badge));
                $("#bulkProgressLog").append('<div style="color:var(--wls-emerald);">&#10003; #' + wlsEsc(item.wls_id) + ' ' + wlsEsc(item.wls_name) + ' &rarr; ' + wlsEsc(d.group_name || '') + '</div>');
            } else {
                failCount++;
                $rowBtn.prop("disabled", false).html('<i class="fas fa-plus"></i> ' + wlsEsc(lang.create_product));
                $("#bulkProgressLog").append('<div style="color:var(--wls-rose);">&#10007; #' + wlsEsc(item.wls_id) + ': ' + wlsEsc(d.message || 'Error') + '</div>');
            }
            $("#bulkProgressLog").scrollTop($("#bulkProgressLog")[0].scrollHeight);
            runNext();
        }, "json").fail(function() {
            done++;
            failCount++;
            $rowBtn.prop("disabled", false).html('<i class="fas fa-plus"></i> ' + wlsEsc(lang.create_product));
            $("#bulkProgressBar").css("width", Math.round((done / total) * 100) + "%");
            $("#bulkProgressLog").append('<div style="color:var(--wls-rose);">&#10007; #' + wlsEsc(item.wls_id) + ': ' + wlsEsc(lang.save_error || 'Network error') + '</div>');
            runNext();
        });
    }

    runNext();
}

function applyMargin() {
    if (state.hasUsdCurrency === false) {
        showToast(uiLang === 'tr' ? 'Önce WHMCS Para Birimleri altına USD ekleyin.' : 'Add USD under WHMCS Currencies first.', 'error');
        return;
    }
    var m = getMarginValue();
    var skipped = 0;
    $("#matchedTable tbody tr").each(function() {
        var cDefRaw = $(this).attr("data-cost-default");
        var cDef = (cDefRaw !== undefined && cDefRaw !== '') ? parseFloat(cDefRaw) : NaN;
        if (isFinite(cDef) && cDef > 0) {
            $(this).find(".newp").val((cDef * (1 + m / 100)).toFixed(2)).addClass("updated");
        } else if ((parseFloat($(this).data("cost")) || 0) > 0) {
            skipped++;
        }
    });
    if (skipped > 0) {
        showToast(skipped + (uiLang === 'tr' ? ' ürünün kaynak para birimi kuru eksik olduğu için atlandı.' : ' product(s) skipped due to missing FX rate.'), 'error');
    }
}

function savePrices() {
    if (state.hasUsdCurrency === false) {
        showToast(uiLang === 'tr' ? 'Önce WHMCS Para Birimleri altına USD ekleyin.' : 'Add USD under WHMCS Currencies first.', 'error');
        return;
    }
    if (!confirm(lang.confirm_save)) return;
    var margin = getMarginValue();
    var updates = [];
    $("#matchedTable tbody tr").each(function() {
        var id = $(this).data("id");
        var wlsId = $(this).data("wls-id");
        var cycle = $(this).data("cycle") || 'm';
        var price = $(this).find(".newp").val();
        if (id && price !== undefined && price !== '') {
            updates.push({whmcs_id: id, wls_id: wlsId, new_price: price, price_cycle: cycle});
        }
    });
    if (updates.length === 0) return;

    $.post("ajax/pricing.php", {action: "update_price", items: updates, margin: margin}, function(d) {
        if (d.status === "success") {
            showToast(d.message || (<?= $lang === 'tr' ? "'Tamamlandı!'" : "'Completed!'" ?>), "success");
            loadProducts();
        } else {
            showToast(d.message || lang.save_error, "error");
        }
    }, "json").fail(function() {
        showToast(lang.save_error, "error");
    });
}

function autoLinkUpgradeLadders() {
    var $btn = $("#btnLinkLadders").prop("disabled", true);
    $.post("ajax/pricing.php", {action: "auto_link_upgrades"}, function(d) {
        $btn.prop("disabled", false);
        if (d && d.status === "success") {
            showToast(d.message || (<?= $lang === 'tr' ? "'Yükseltme zincirleri bağlandı!'" : "'Upgrade ladders linked!'" ?>), "success");
        } else {
            showToast((d && d.message) || lang.save_error, "error");
        }
    }, "json").fail(function() {
        $btn.prop("disabled", false);
        showToast(lang.save_error, "error");
    });
}

var activePolicyPid = 0;
function openProductPolicyModal(pid, name) {
    activePolicyPid = parseInt(pid, 10) || 0;
    $("#policyModalTitle").text(name + ' (#' + activePolicyPid + ')');
    $("#policyModal").addClass("open");
    $.post("ajax/banners.php", {action: "get_product_policy", product_id: activePolicyPid}, function(d) {
        if (!d || d.status !== "success") return;
        var hasCustom = d.override !== null;
        $("#policyUseCustom").prop("checked", hasCustom);
        var eff = d.effective || {};
        ["can_console", "can_metrics", "can_snapshots", "can_backups", "can_firewall", "can_rebuild", "can_rdns", "can_interfaces", "can_hostname", "can_reset"].forEach(function(k) {
            $("#pol_" + k).prop("checked", !!eff[k]);
        });
        $("#policyFlagsWrap").css("opacity", hasCustom ? "1" : "0.55");
    }, "json");
}
function closeProductPolicyModal() {
    $("#policyModal").removeClass("open");
}
function saveProductPolicy() {
    if (!activePolicyPid) return;
    var useCustom = $("#policyUseCustom").is(":checked") ? 1 : 0;
    var payload = {action: "save_product_policy", product_id: activePolicyPid, use_custom: useCustom};
    if (useCustom) {
        ["can_console", "can_metrics", "can_snapshots", "can_backups", "can_firewall", "can_rebuild", "can_rdns", "can_interfaces", "can_hostname", "can_reset"].forEach(function(k) {
            payload["flags[" + k + "]"] = $("#pol_" + k).is(":checked") ? 1 : 0;
        });
    }
    $.post("ajax/banners.php", payload, function(d) {
        if (d && d.status === "success") {
            closeProductPolicyModal();
            showToast(<?= $lang === 'tr' ? "'Paket izin politikası kaydedildi.'" : "'Product feature policy saved.'" ?>, "success");
        } else {
            showToast((d && d.message) || lang.save_error, "error");
        }
    }, "json");
}

function syncConfigOptions(whmcsId, wlsId, btn) {
    $(btn).prop("disabled", true).html('<i class="fas fa-spinner fa-spin"></i> ' + wlsEsc(lang.syncing));
    $.post("ajax/pricing.php", {
        action: "sync_config_options",
        whmcs_id: whmcsId,
        wls_id: wlsId,
        margin: getMarginValue()
    }, function(d) {
        $(btn).prop("disabled", false).html('<i class="fas fa-sync-alt"></i> ' + wlsEsc(lang.sync_options));
        if (d.status === "success") {
            showToast(d.message || (<?= $lang === 'tr' ? "'Senkronize edildi!'" : "'Synced!'" ?>), "success");
        } else {
            showToast(d.message || lang.save_error, "error");
        }
    }, "json").fail(function() {
        $(btn).prop("disabled", false).html('<i class="fas fa-sync-alt"></i> ' + wlsEsc(lang.sync_options));
        showToast(lang.save_error, "error");
    });
}

var activeSpecDiffItem = null;
function stripHtmlPreview(raw) {
    var div = document.createElement("div");
    div.innerHTML = String(raw || "").replace(/<!--[\s\S]*?-->/g, "").replace(/<br\s*\/?>/gi, "\n").replace(/<\/(?:li|p|div|tr)>/gi, "\n");
    return (div.textContent || div.innerText || "").replace(/\n{3,}/g, "\n\n").trim();
}
function openSpecDiffModal(whmcsId) {
    var item = state.matched.find(function(x) { return String(x.whmcs_id) === String(whmcsId); });
    if (!item) return;
    activeSpecDiffItem = item;
    $("#specDiffModalTitle").text((<?= $lang === 'tr' ? "'Özellik & Açıklama Farkı — '" : "'Spec & Description Diff — '" ?>) + item.whmcs_name);
    var rows = '';
    var diffs = Array.isArray(item.spec_diff) ? item.spec_diff : [];
    if (diffs.length > 0) {
        diffs.forEach(function(df) {
            var lbl = uiLang === 'tr' ? (df.label_tr || df.label_en || df.key) : (df.label_en || df.key);
            rows += '<tr><td style="font-weight:600;padding:8px 10px;border-bottom:1px solid var(--wls-border);">' + wlsEsc(lbl) + '</td>';
            rows += '<td style="padding:8px 10px;border-bottom:1px solid var(--wls-border);color:var(--wls-rose);">' + wlsEsc(df.old || '—') + '</td>';
            rows += '<td style="padding:8px 10px;border-bottom:1px solid var(--wls-border);color:var(--wls-emerald);font-weight:600;">' + wlsEsc(df.new || '—') + '</td></tr>';
        });
        $("#specDiffTableWrap").show();
        $("#specDiffTable tbody").html(rows);
        $("#specDiffTextOnlyNote").hide();
    } else {
        $("#specDiffTableWrap").hide();
        $("#specDiffTextOnlyNote").show();
    }
    $("#specDiffLocalText").text(stripHtmlPreview(item.local_description));
    $("#specDiffApiText").text(stripHtmlPreview(item.wls_description));
    if (item.description_has_marker) {
        $("#btnSpecSyncMarker").show();
        $("#specMarkerInfo").show();
    } else {
        $("#btnSpecSyncMarker").hide();
        $("#specMarkerInfo").hide();
    }
    $("#specDiffModal").addClass("open");
}
function closeSpecDiffModal() {
    $("#specDiffModal").removeClass("open");
    activeSpecDiffItem = null;
}
function applySpecDescriptionSync(mode) {
    if (!activeSpecDiffItem) return;
    if (mode === 'replace' && !activeSpecDiffItem.description_has_marker) {
        var msg = <?= $lang === 'tr'
            ? "'Bu ürün açıklamasında korumalı blok işareti yok. Mevcut açıklamanız yedeklenerek API\\'den gelen açıklamayla değiştirilecek. Devam edilsin mi?'"
            : "'No protected marker block found. Your current description will be backed up and replaced with the live API description. Continue?'" ?>;
        if (!confirm(msg)) return;
    }
    var item = activeSpecDiffItem;
    $("#btnSpecSyncMarker, #btnSpecSyncReplace, #btnSpecAck").prop("disabled", true);
    $.post("ajax/pricing.php", {
        action: "sync_description",
        whmcs_id: item.whmcs_id,
        wls_id: item.wls_id,
        mode: mode
    }, function(d) {
        $("#btnSpecSyncMarker, #btnSpecSyncReplace, #btnSpecAck").prop("disabled", false);
        if (d && d.status === "success") {
            item.local_description = d.description || item.local_description;
            item.description_changed = false;
            item.has_spec_diff = false;
            item.spec_diff = [];
            item.description_has_marker = true;
            if (d.specs) item.specs = d.specs;
            closeSpecDiffModal();
            renderMatched();
            showToast(d.message || lang.desc_updated_ok, "success");
        } else {
            showToast((d && d.message) || lang.save_error, "error");
        }
    }, "json").fail(function() {
        $("#btnSpecSyncMarker, #btnSpecSyncReplace, #btnSpecAck").prop("disabled", false);
        showToast(lang.save_error, "error");
    });
}
function ackSpecDescriptionDiff() {
    if (!activeSpecDiffItem) return;
    var item = activeSpecDiffItem;
    $("#btnSpecSyncMarker, #btnSpecSyncReplace, #btnSpecAck").prop("disabled", true);
    $.post("ajax/pricing.php", {
        action: "ack_description",
        whmcs_id: item.whmcs_id,
        api_hash: item.api_hash
    }, function(d) {
        $("#btnSpecSyncMarker, #btnSpecSyncReplace, #btnSpecAck").prop("disabled", false);
        if (d && d.status === "success") {
            item.description_changed = false;
            closeSpecDiffModal();
            renderMatched();
            showToast(d.message || lang.desc_acked_ok, "success");
        } else {
            showToast((d && d.message) || lang.save_error, "error");
        }
    }, "json").fail(function() {
        $("#btnSpecSyncMarker, #btnSpecSyncReplace, #btnSpecAck").prop("disabled", false);
        showToast(lang.save_error, "error");
    });
}
$(document).on("keydown", function(e) {
    if (e.key === "Escape") {
        if ($("#specDiffModal").hasClass("open")) closeSpecDiffModal();
        if ($("#policyModal").hasClass("open")) closeProductPolicyModal();
    }
});
</script>

<!-- Per-Product Client Feature Policy Modal -->
<div class="wls-modal-backdrop" id="policyModal" role="dialog" aria-modal="true" onclick="if(event.target===this) closeProductPolicyModal();">
    <div class="wls-modal-panel" style="max-width:520px;">
        <div class="wls-modal-head">
            <h3><i class="fas fa-user-shield" style="color:var(--wls-accent-text);"></i> <span id="policyModalTitle"><?= $lang === 'tr' ? 'Yetki Politikası' : 'Policy' ?></span></h3>
            <button type="button" class="wls-modal-close" aria-label="<?= $lang === 'tr' ? 'Kapat' : 'Close' ?>" onclick="closeProductPolicyModal()"><i class="fas fa-times"></i></button>
        </div>
        <div class="wls-modal-body">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:14px;padding:12px 14px;border-radius:11px;background:var(--wls-accent-soft);border:1px solid var(--wls-accent-border);margin-bottom:14px;">
                <div>
                    <strong style="display:block;font-size:0.84rem;color:var(--wls-text);"><?= $lang === 'tr' ? 'Bu Paket İçin Özel Yetki Kuralı Kullan' : 'Use Custom Permissions for This Plan' ?></strong>
                    <span style="display:block;font-size:0.75rem;color:var(--wls-text-secondary);margin-top:2px;"><?= $lang === 'tr' ? 'Kapalıysa Ayarlar > Müşteri Yetkileri sayfasındaki global kural uygulanır.' : 'When off, inherits global rules from Settings > Client Permissions.' ?></span>
                </div>
                <label class="wls-switch">
                    <input type="checkbox" id="policyUseCustom" onchange="$('#policyFlagsWrap').css('opacity', this.checked ? '1' : '0.45');">
                    <span class="wls-switch-track"></span>
                </label>
            </div>
            <div id="policyFlagsWrap" style="border:1px solid var(--wls-border);border-radius:11px;overflow:hidden;transition:opacity 0.15s ease;">
                <?php
                $modalFlags = [
                    'can_console' => [$lang === 'tr' ? 'HTML5 noVNC Konsol' : 'HTML5 noVNC Console', 'fa-terminal'],
                    'can_metrics' => [$lang === 'tr' ? 'Canlı Performans Grafikleri' : 'Live Performance Graphs', 'fa-chart-area'],
                    'can_snapshots' => [$lang === 'tr' ? 'Anlık Görüntü (Snapshot) Yönetimi' : 'Snapshot Management', 'fa-camera'],
                    'can_backups' => [$lang === 'tr' ? 'Tam Yedekleme (Backup) Yönetimi' : 'VM Backup Management', 'fa-archive'],
                    'can_firewall' => [$lang === 'tr' ? 'Cloud Firewall (Güvenlik Duvarı)' : 'Cloud Firewall Management', 'fa-shield-alt'],
                    'can_rebuild' => [$lang === 'tr' ? 'OS Yeniden Kurulum (Rebuild)' : 'OS Rebuild', 'fa-compact-disc'],
                    'can_rdns' => [$lang === 'tr' ? 'Reverse DNS (rDNS)' : 'Reverse DNS', 'fa-globe'],
                    'can_interfaces' => [$lang === 'tr' ? 'Ağ Kartı (NIC) Ekle / Sil' : 'Add / Remove NIC', 'fa-network-wired'],
                    'can_hostname' => [$lang === 'tr' ? 'Hostname Düzenleme' : 'Edit Hostname', 'fa-tag'],
                    'can_reset' => [$lang === 'tr' ? 'Hard Reset' : 'Hard Reset', 'fa-bolt'],
                ];
                foreach ($modalFlags as $mfk => $mfInfo): ?>
                <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:11px 14px;border-bottom:1px solid var(--wls-border);background:var(--wls-surface-2);">
                    <span style="display:flex;align-items:center;gap:9px;font-size:0.83rem;font-weight:600;color:var(--wls-text);">
                        <i class="fas <?= wls_e($mfInfo[1]) ?>" style="width:16px;text-align:center;color:var(--wls-text-muted);"></i>
                        <?= wls_e($mfInfo[0]) ?>
                    </span>
                    <label class="wls-switch wls-switch-sm">
                        <input type="checkbox" id="pol_<?= wls_e($mfk) ?>">
                        <span class="wls-switch-track"></span>
                    </label>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="wls-modal-foot">
            <button type="button" class="wls-btn wls-btn-secondary" onclick="closeProductPolicyModal()"><?= $lang === 'tr' ? 'İptal' : 'Cancel' ?></button>
            <button type="button" class="wls-btn wls-btn-primary" onclick="saveProductPolicy()"><i class="fas fa-check"></i> <?= $lang === 'tr' ? 'Kaydet' : 'Save' ?></button>
        </div>
    </div>
</div>

<!-- Spec & Description Diff Modal -->
<div class="wls-modal-backdrop" id="specDiffModal" role="dialog" aria-modal="true" aria-labelledby="specDiffModalTitle" onclick="if(event.target===this) closeSpecDiffModal();">
    <div class="wls-modal-panel" style="max-width:720px;">
        <div class="wls-modal-head">
            <h3><i class="fas fa-exchange-alt" style="color:var(--wls-amber);"></i> <span id="specDiffModalTitle"><?= $lang === 'tr' ? 'Özellik & Açıklama Farkı' : 'Spec & Description Diff' ?></span></h3>
            <button type="button" class="wls-modal-close" aria-label="<?= $lang === 'tr' ? 'Kapat' : 'Close' ?>" onclick="closeSpecDiffModal()"><i class="fas fa-times"></i></button>
        </div>
        <div class="wls-modal-body">
            <div id="specMarkerInfo" style="display:none;padding:10px 12px;border-radius:10px;background:rgba(16,185,129,0.1);border:1px solid rgba(16,185,129,0.3);font-size:0.8rem;color:var(--wls-text);margin-bottom:12px;">
                <i class="fas fa-shield-alt" style="color:var(--wls-emerald);"></i>
                <?= $lang === 'tr'
                    ? 'Bu üründe korumalı <code>&lt;!-- wls:specs --&gt;</code> bloğu bulundu. Yalnız özellik bloğunu güncelleyerek kendi özel metninizi koruyabilirsiniz.'
                    : 'Protected <code>&lt;!-- wls:specs --&gt;</code> markers detected. You can update only the specs block while preserving your custom marketing copy.' ?>
            </div>
            <div id="specDiffTableWrap" style="margin-bottom:14px;">
                <table style="width:100%;border-collapse:collapse;font-size:0.83rem;border:1px solid var(--wls-border);border-radius:10px;overflow:hidden;" id="specDiffTable">
                    <thead>
                        <tr style="background:var(--wls-surface-2);text-align:left;">
                            <th style="padding:8px 10px;border-bottom:1px solid var(--wls-border);"><?= $lang === 'tr' ? 'Özellik' : 'Attribute' ?></th>
                            <th style="padding:8px 10px;border-bottom:1px solid var(--wls-border);"><?= $lang === 'tr' ? 'Mevcut (WHMCS)' : 'Current (WHMCS)' ?></th>
                            <th style="padding:8px 10px;border-bottom:1px solid var(--wls-border);"><?= $lang === 'tr' ? 'Yeni (WLS API)' : 'Live (WLS API)' ?></th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
            <div id="specDiffTextOnlyNote" style="display:none;padding:10px 12px;border-radius:10px;background:var(--wls-surface-2);border:1px solid var(--wls-border);font-size:0.8rem;color:var(--wls-text-secondary);margin-bottom:14px;">
                <?= $lang === 'tr' ? 'Ayrıştırılabilir donanım değeri değişmemiş görünüyor ancak açıklama metni güncellenmiş.' : 'Structured hardware specs look unchanged, but the upstream description text changed.' ?>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div>
                    <div style="font-size:0.74rem;font-weight:600;color:var(--wls-text-muted);margin-bottom:5px;"><?= $lang === 'tr' ? 'Mevcut WHMCS Açıklaması' : 'Current WHMCS Description' ?></div>
                    <pre id="specDiffLocalText" style="margin:0;padding:10px;border-radius:10px;background:var(--wls-surface-2);border:1px solid var(--wls-border);font-family:inherit;font-size:0.76rem;white-space:pre-wrap;max-height:190px;overflow:auto;color:var(--wls-text-secondary);"></pre>
                </div>
                <div>
                    <div style="font-size:0.74rem;font-weight:600;color:var(--wls-text-muted);margin-bottom:5px;"><?= $lang === 'tr' ? 'Güncel WLS API Açıklaması' : 'Live WLS API Description' ?></div>
                    <pre id="specDiffApiText" style="margin:0;padding:10px;border-radius:10px;background:var(--wls-surface-2);border:1px solid var(--wls-border);font-family:inherit;font-size:0.76rem;white-space:pre-wrap;max-height:190px;overflow:auto;color:var(--wls-text);"></pre>
                </div>
            </div>
        </div>
        <div class="wls-modal-foot" style="justify-content:space-between;flex-wrap:wrap;gap:8px;">
            <button type="button" class="wls-btn wls-btn-secondary" id="btnSpecAck" onclick="ackSpecDescriptionDiff()"><i class="fas fa-eye-slash"></i> <?= $lang === 'tr' ? 'Değişikliği Yoksay' : 'Ignore Change' ?></button>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <button type="button" class="wls-btn wls-btn-secondary" onclick="closeSpecDiffModal()"><?= $lang === 'tr' ? 'Kapat' : 'Close' ?></button>
                <button type="button" class="wls-btn wls-btn-success" id="btnSpecSyncMarker" onclick="applySpecDescriptionSync('marker')"><i class="fas fa-shield-alt"></i> <?= $lang === 'tr' ? 'Yalnız Özellik Bloğunu Güncelle' : 'Update Specs Block Only' ?></button>
                <button type="button" class="wls-btn wls-btn-primary" id="btnSpecSyncReplace" onclick="applySpecDescriptionSync('replace')"><i class="fas fa-sync-alt"></i> <?= $lang === 'tr' ? 'API Açıklamasını Birebir Al' : 'Replace with API Description' ?></button>
            </div>
        </div>
    </div>
</div>

</body>
</html>
