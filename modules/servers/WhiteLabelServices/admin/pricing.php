<?php

require_once __DIR__ . '/includes/wls_bootstrap.php';

$whmcsRoot = wls_find_whmcs_root_dir(__DIR__);
if ($whmcsRoot === null || !is_file($whmcsRoot . DIRECTORY_SEPARATOR . 'init.php')) {
    die('WHMCS init.php bulunamadı');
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
];

$extraStyles = '
    .loc-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 14px;
        margin-bottom: 22px;
    }
    .loc-card {
        background: rgba(30, 41, 59, 0.7);
        border: 1px solid rgba(255,255,255,0.08);
        border-radius: 14px;
        padding: 16px 18px;
        cursor: pointer;
        transition: all 0.2s;
        display: flex;
        align-items: center;
        gap: 14px;
    }
    .loc-card:hover { border-color: rgba(96, 165, 250, 0.45); transform: translateY(-2px); }
    .loc-card.active {
        background: linear-gradient(135deg, rgba(59, 130, 246, 0.22), rgba(99, 102, 241, 0.22));
        border-color: rgba(96, 165, 250, 0.7);
        box-shadow: 0 8px 20px rgba(59, 130, 246, 0.18);
    }
    .loc-flag { font-size: 1.85rem; line-height: 1; }
    .loc-title { font-weight: 600; font-size: 0.95rem; color: #f1f5f9; }
    .loc-counts { font-size: 0.78rem; color: #94a3b8; margin-top: 4px; display: flex; gap: 8px; flex-wrap: wrap; }
    .loc-counts .c-in { color: #4ade80; font-weight: 600; }
    .loc-counts .c-av { color: #60a5fa; font-weight: 600; }

    .top-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 14px;
        margin-bottom: 20px;
    }
    .tab-buttons { display: flex; gap: 12px; flex-wrap: wrap; }
    .tab-btn {
        padding: 11px 20px;
        background: rgba(255,255,255,0.05);
        border: 1px solid rgba(255,255,255,0.1);
        border-radius: 10px;
        color: #94a3b8;
        cursor: pointer;
        font-size: 0.9rem;
        font-weight: 500;
        transition: all 0.2s;
        display: inline-flex;
        align-items: center;
        gap: 9px;
    }
    .tab-btn:hover, .tab-btn.active {
        background: linear-gradient(135deg, rgba(34, 197, 94, 0.2), rgba(16, 185, 129, 0.2));
        border-color: rgba(34, 197, 94, 0.4);
        color: #4ade80;
    }
    .tab-btn .badge { background: rgba(148, 163, 184, 0.2); color: #e2e8f0; padding: 2px 9px; border-radius: 20px; font-size: 0.78rem; }
    .tab-btn.active .badge { background: rgba(34, 197, 94, 0.35); color: #fff; }
    .tab-content { display: none; }
    .tab-content.active { display: block; }

    .setup-panel {
        background: rgba(15, 23, 42, 0.55);
        border: 1px solid rgba(255,255,255,0.08);
        border-radius: 12px;
        padding: 16px;
        margin-bottom: 18px;
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
        gap: 14px;
        align-items: end;
    }
    .setup-field label {
        display: block;
        font-size: 0.78rem;
        color: #94a3b8;
        margin-bottom: 6px;
        font-weight: 500;
    }
    .setup-field input[type="text"],
    .setup-field input[type="number"],
    .setup-field select {
        width: 100%;
        padding: 9px 12px;
        background: rgba(15, 23, 42, 0.85);
        border: 1px solid rgba(255,255,255,0.14);
        border-radius: 8px;
        color: #e2e8f0;
        font-size: 0.88rem;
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
        gap: 6px;
        margin: 0;
        cursor: pointer;
        font-size: 0.82rem;
        color: #cbd5e1;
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
        border-radius: 20px;
        border: 1px solid rgba(255,255,255,0.12);
        background: rgba(255,255,255,0.04);
        color: #94a3b8;
        font-size: 0.78rem;
        cursor: pointer;
        transition: all 0.2s;
    }
    .series-pill.active, .series-pill:hover {
        background: rgba(59, 130, 246, 0.25);
        border-color: rgba(96, 165, 250, 0.5);
        color: #93c5fd;
    }

    .bulk-actions { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
    .search-input {
        padding: 8px 12px;
        background: rgba(15, 23, 42, 0.85);
        border: 1px solid rgba(255,255,255,0.14);
        border-radius: 8px;
        color: #e2e8f0;
        font-size: 0.85rem;
        min-width: 200px;
    }

    .pricing-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; flex-wrap: wrap; gap: 14px; }
    .margin-controls { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
    .margin-controls label { color: #94a3b8; font-size: 0.88rem; }
    .margin-controls input, .margin-controls select {
        padding: 9px 12px; background: rgba(15, 23, 42, 0.75);
        border: 1px solid rgba(255,255,255,0.15); border-radius: 8px; color: #e2e8f0;
    }
    .margin-controls input { width: 82px; text-align: center; }

    .pricing-table { width: 100%; border-collapse: collapse; }
    .pricing-table th {
        background: rgba(15, 23, 42, 0.55); padding: 13px 12px; text-align: left;
        font-weight: 600; font-size: 0.78rem; color: #64748b; text-transform: uppercase;
        border-bottom: 1px solid rgba(255,255,255,0.1);
        white-space: nowrap;
    }
    .pricing-table td { padding: 13px 12px; border-bottom: 1px solid rgba(255,255,255,0.05); vertical-align: middle; }
    .pricing-table tr:hover { background: rgba(255,255,255,0.025); }
    .product-name { font-weight: 600; color: #e2e8f0; font-size: 0.92rem; }
    .product-sub { font-size: 0.78rem; color: #64748b; margin-top: 3px; }
    .spec-tags { display: flex; gap: 5px; flex-wrap: wrap; margin-top: 5px; }
    .spec-tag {
        padding: 2px 7px; border-radius: 5px; font-size: 0.72rem;
        background: rgba(148, 163, 184, 0.12); color: #cbd5e1;
    }
    .loc-pill {
        display: inline-flex; align-items: center; gap: 5px;
        padding: 4px 10px; border-radius: 20px; font-size: 0.76rem; font-weight: 600;
        white-space: nowrap;
    }
    .loc-pill-tr { background: rgba(239, 68, 68, 0.16); color: #fca5a5; border: 1px solid rgba(239, 68, 68, 0.3); }
    .loc-pill-de { background: rgba(245, 158, 11, 0.16); color: #fcd34d; border: 1px solid rgba(245, 158, 11, 0.3); }
    .loc-pill-us { background: rgba(59, 130, 246, 0.18); color: #93c5fd; border: 1px solid rgba(59, 130, 246, 0.35); }
    .grp-badge {
        display: inline-block; padding: 3px 9px; border-radius: 6px; font-size: 0.75rem;
        background: rgba(139, 92, 246, 0.18); color: #c4b5fd; border: 1px solid rgba(139, 92, 246, 0.3);
    }

    .price-input {
        width: 96px; padding: 8px 10px; background: rgba(15, 23, 42, 0.75);
        border: 1px solid rgba(255,255,255,0.15); border-radius: 8px;
        color: #e2e8f0; text-align: right;
    }
    .price-input:focus { border-color: #22c55e; outline: none; }
    .price-input.updated { background: rgba(34, 197, 94, 0.2); border-color: rgba(34, 197, 94, 0.45); }

    .btn-create {
        padding: 7px 14px; background: linear-gradient(135deg, #3b82f6, #6366f1);
        border: none; border-radius: 8px; color: #fff; cursor: pointer; font-size: 0.82rem; font-weight: 500;
        transition: all 0.2s; white-space: nowrap;
    }
    .btn-create:hover { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(59, 130, 246, 0.35); }
    .btn-create:disabled { opacity: 0.55; cursor: not-allowed; transform: none; }

    .btn-sync-opt {
        padding: 6px 11px; background: rgba(148, 163, 184, 0.12);
        border: 1px solid rgba(148, 163, 184, 0.25); border-radius: 7px;
        color: #cbd5e1; cursor: pointer; font-size: 0.76rem; white-space: nowrap;
    }
    .btn-sync-opt:hover { background: rgba(59, 130, 246, 0.25); color: #93c5fd; border-color: rgba(96, 165, 250, 0.4); }
    .btn-sync-opt:disabled { opacity: 0.55; cursor: not-allowed; }

    .btn-quick {
        padding: 8px 14px; border-radius: 8px; font-size: 0.82rem; font-weight: 500; cursor: pointer;
        border: 1px solid rgba(139, 92, 246, 0.4); background: rgba(139, 92, 246, 0.18); color: #ddd6fe;
    }
    .btn-quick:hover { background: rgba(139, 92, 246, 0.32); color: #fff; }

    .bulk-progress-box {
        display: none;
        margin-bottom: 16px;
        padding: 14px 16px;
        border-radius: 10px;
        background: rgba(15, 23, 42, 0.85);
        border: 1px solid rgba(59, 130, 246, 0.35);
    }
    .bulk-progress-bar-bg {
        width: 100%; height: 8px; background: rgba(255,255,255,0.08);
        border-radius: 6px; overflow: hidden; margin: 10px 0;
    }
    .bulk-progress-bar-fill {
        height: 100%; width: 0%; background: linear-gradient(90deg, #3b82f6, #22c55e);
        transition: width 0.25s ease;
    }
    .bulk-progress-log { font-size: 0.8rem; color: #94a3b8; max-height: 110px; overflow-y: auto; }

    .wls-toast {
        position: fixed; top: 20px; right: 20px; z-index: 10000;
        padding: 12px 18px; border-radius: 10px; color: #fff; font-size: 0.88rem; font-weight: 500;
        box-shadow: 0 10px 30px rgba(0,0,0,0.35); display: flex; align-items: center; gap: 8px;
    }
    .empty-state { text-align: center; padding: 50px 20px; color: #64748b; }
    .empty-state i { font-size: 2.6rem; margin-bottom: 12px; color: #475569; }
    .table-responsive { overflow-x: auto; -webkit-overflow-scrolling: touch; margin: 0 -15px; padding: 0 15px; }

    @media (max-width: 1024px) { .loc-grid { grid-template-columns: repeat(2, 1fr); } }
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
            <h1><i class="fas fa-tags"></i> <?= $t['pricing'] ?></h1>
            <div class="margin-controls">
                <label for="categoryFilter"><i class="fas fa-folder"></i> <?= $t['category'] ?>:</label>
                <select id="categoryFilter" onchange="loadProducts()">
                    <option value="">Cloud Server</option>
                </select>
            </div>
        </div>

        <div class="loc-grid" id="locationCards">
            <div class="loc-card active" data-loc="all" onclick="setLocationFilter('all')">
                <div class="loc-flag">🌍</div>
                <div>
                    <div class="loc-title"><?= $t['all_locations'] ?></div>
                    <div class="loc-counts">
                        <span class="c-in"><span id="locInAll">0</span> <?= $t['installed_short'] ?></span>
                        <span>&bull;</span>
                        <span class="c-av"><span id="locAvAll">0</span> <?= $t['available_short'] ?></span>
                    </div>
                </div>
            </div>
            <div class="loc-card" data-loc="tr" onclick="setLocationFilter('tr')">
                <div class="loc-flag">🇹🇷</div>
                <div>
                    <div class="loc-title"><?= $t['loc_tr'] ?></div>
                    <div class="loc-counts">
                        <span class="c-in"><span id="locInTr">0</span> <?= $t['installed_short'] ?></span>
                        <span>&bull;</span>
                        <span class="c-av"><span id="locAvTr">0</span> <?= $t['available_short'] ?></span>
                    </div>
                </div>
            </div>
            <div class="loc-card" data-loc="de" onclick="setLocationFilter('de')">
                <div class="loc-flag">🇩🇪</div>
                <div>
                    <div class="loc-title"><?= $t['loc_de'] ?></div>
                    <div class="loc-counts">
                        <span class="c-in"><span id="locInDe">0</span> <?= $t['installed_short'] ?></span>
                        <span>&bull;</span>
                        <span class="c-av"><span id="locAvDe">0</span> <?= $t['available_short'] ?></span>
                    </div>
                </div>
            </div>
            <div class="loc-card" data-loc="us" onclick="setLocationFilter('us')">
                <div class="loc-flag">🇺🇸</div>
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
            <div class="tab-buttons">
                <button class="tab-btn active" onclick="switchTab('matched')" id="tabMatched">
                    <i class="fas fa-check-circle"></i> <?= $t['matched_products'] ?>
                    <span class="badge" id="matchedCount">0</span>
                </button>
                <button class="tab-btn" onclick="switchTab('unmatched')" id="tabUnmatched">
                    <i class="fas fa-cloud-download-alt"></i> <?= $t['unmatched_products'] ?>
                    <span class="badge" id="unmatchedCount">0</span>
                </button>
            </div>
            <input type="text" id="productSearch" class="search-input" placeholder="<?= wls_e($t['search_placeholder']) ?>" oninput="renderAll()">
        </div>

        <div class="tab-content active" id="contentMatched">
            <div class="wls-card">
                <div class="pricing-header">
                    <div class="margin-controls">
                        <label for="margin"><?= $t['margin'] ?> (%):</label>
                        <input type="number" id="margin" value="<?= $defaultMargin ?>" step="0.5" min="0" max="500" oninput="syncMarginInputs('matched')">
                        <button type="button" class="wls-btn wls-btn-primary" onclick="applyMargin()">
                            <i class="fas fa-calculator"></i> <?= $t['calculate'] ?>
                        </button>
                    </div>
                    <button type="button" class="wls-btn wls-btn-success" onclick="savePrices()">
                        <i class="fas fa-save"></i> <?= $t['save'] ?>
                    </button>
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
    loadCategories();
    loadProducts();
});

function showToast(msg, type) {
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

function loadCategories() {
    $.post("ajax/pricing.php", {action: "get_categories"}, function(d) {
        if (d.status !== "success" || !d.categories || !d.categories.categories) return;
        var $sel = $("#categoryFilter");
        var currentVal = $sel.val();
        var html = '';
        d.categories.categories.forEach(function(cat) {
            html += '<option value="' + wlsEsc(cat.id) + '">' + wlsEsc(cat.name) + '</option>';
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
    }, "json");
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

function switchTab(tab) {
    $('.tab-btn').removeClass('active');
    $('.tab-content').removeClass('active');
    if (tab === 'matched') {
        $('#tabMatched').addClass('active');
        $('#contentMatched').addClass('active');
    } else {
        $('#tabUnmatched').addClass('active');
        $('#contentUnmatched').addClass('active');
    }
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

function loadProducts() {
    var catId = $("#categoryFilter").val() || "";
    $("#matchedTable tbody, #unmatchedTable tbody").html('<tr><td colspan="8" style="text-align:center;"><i class="fas fa-spinner fa-spin"></i> ' + wlsEsc(lang.loading) + '</td></tr>');
    $.post("ajax/pricing.php", {action: "get_products", category_id: catId}, function(d) {
        if (d.status === "success") {
            if (!catId && d.selected_category_id) {
                $("#categoryFilter").val(String(d.selected_category_id));
            }
            state.matched = d.matched || [];
            state.unmatched = d.unmatched || [];
            state.whmcsGroups = d.whmcs_groups || [];
            state.selectedIds = {};
            populateGroupModeSelect(state.whmcsGroups);
            updateLocationCounters(d.location_counts || {});
            renderAll();
            updateSelectedCounter();
        } else {
            $("#matchedTable tbody, #unmatchedTable tbody").html('<tr><td colspan="8" style="color:#f87171;">' + wlsEsc(d.message || 'Error') + '</td></tr>');
        }
    }, "json").fail(function() {
        $("#matchedTable tbody, #unmatchedTable tbody").html('<tr><td colspan="8" style="color:#f87171;">Error loading products</td></tr>');
    });
}

function updateLocationCounters(counts) {
    var m = counts.matched || {};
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
    return '<span class="loc-pill ' + cls + '">' + wlsEsc(flag || '') + ' ' + wlsEsc(label || code.toUpperCase()) + '</span>';
}

function renderSpecTags(specs) {
    if (!specs || typeof specs !== 'object') return '';
    var parts = [];
    ['cpu', 'ram', 'disk', 'port'].forEach(function(k) {
        if (specs[k]) parts.push('<span class="spec-tag">' + wlsEsc(specs[k]) + '</span>');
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

function renderMatched() {
    var q = ($("#productSearch").val() || '').trim().toLowerCase();
    var list = state.matched.filter(function(p) {
        if (state.locationFilter !== 'all' && p.location_code !== state.locationFilter) return false;
        return matchesSearch(p, q);
    });
    $("#matchedCount").text(list.length);
    if (list.length === 0) {
        $("#matchedTable tbody").html('<tr><td colspan="8" class="empty-state"><i class="fas fa-box-open"></i><p>' + wlsEsc(lang.no_products) + '</p></td></tr>');
        return;
    }
    var html = '';
    list.forEach(function(p) {
        var cost = parseFloat(p.wls_price) || 0;
        var curr = parseFloat(p.current_price) || 0;
        var cyc = cycleSuffix(p.price_cycle);
        html += '<tr data-id="' + wlsEsc(p.whmcs_id) + '" data-wls-id="' + wlsEsc(p.wls_id) + '" data-cost="' + wlsEsc(cost) + '" data-cycle="' + wlsEsc(p.price_cycle || 'm') + '">';
        html += '<td><div class="product-name">' + wlsEsc(p.whmcs_name) + (p.whmcs_hidden ? ' <small style="color:#f59e0b;">(Hidden)</small>' : '') + '</div><div class="product-sub">WHMCS #' + wlsEsc(p.whmcs_id) + '</div></td>';
        html += '<td>' + renderLocPill(p.location_code, p.wls_location, p.location_flag) + '</td>';
        html += '<td><span class="grp-badge">' + wlsEsc(p.whmcs_group_name || '-') + '</span></td>';
        html += '<td><div>' + wlsEsc(p.wls_name) + ' <small style="color:#64748b;">(#' + wlsEsc(p.wls_id) + ')</small></div>' + renderSpecTags(p.specs) + '</td>';
        html += '<td><strong style="color:#4ade80;">' + cost.toFixed(2) + '</strong> <small>' + wlsEsc(p.wls_currency) + wlsEsc(cyc) + '</small></td>';
        html += '<td>' + curr.toFixed(2) + '<small style="color:#64748b;">' + wlsEsc(cyc) + '</small></td>';
        html += '<td><input type="number" class="price-input newp" value="' + curr.toFixed(2) + '" step="0.01" min="0"></td>';
        html += '<td><button type="button" class="btn-sync-opt js-sync-opt" data-whmcs-id="' + wlsEsc(p.whmcs_id) + '" data-wls-id="' + wlsEsc(p.wls_id) + '"><i class="fas fa-sync-alt"></i> ' + wlsEsc(lang.sync_options) + '</button></td>';
        html += '</tr>';
    });
    $("#matchedTable tbody").html(html);
    $("#matchedTable tbody").off("click", ".js-sync-opt").on("click", ".js-sync-opt", function() {
        syncConfigOptions($(this).attr("data-whmcs-id"), $(this).attr("data-wls-id"), this);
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
    $("#selectAllUnmatched").prop("checked", false);

    if (list.length === 0) {
        $("#unmatchedTable tbody").html('<tr><td colspan="8" class="empty-state"><i class="fas fa-check-circle" style="color:#4ade80;"></i><p>' + wlsEsc(lang.all_matched) + '</p></td></tr>');
        return;
    }

    var html = '';
    list.forEach(function(p) {
        var cost = parseFloat(p.wls_price) || 0;
        var sell = (cost * (1 + m / 100)).toFixed(2);
        var cyc = cycleSuffix(p.price_cycle);
        var previewName = formatPreviewName(p.wls_name);
        var checked = state.selectedIds[String(p.wls_id)] ? ' checked' : '';
        html += '<tr id="unmatched-row-' + wlsEsc(p.wls_id) + '">';
        html += '<td><input type="checkbox" class="js-unmatched-chk" data-wls-id="' + wlsEsc(p.wls_id) + '"' + checked + '></td>';
        html += '<td><strong style="color:#60a5fa;">#' + wlsEsc(p.wls_id) + '</strong></td>';
        html += '<td><div class="product-name">' + wlsEsc(previewName) + '</div>' + (previewName !== p.wls_name ? '<div class="product-sub">WLS: ' + wlsEsc(p.wls_name) + '</div>' : '') + '</td>';
        html += '<td>' + renderLocPill(p.location_code, p.wls_location, p.location_flag) + '</td>';
        html += '<td>' + (renderSpecTags(p.specs) || '<span style="color:#64748b;font-size:0.78rem;">' + wlsEsc(p.series || '-') + '</span>') + '</td>';
        html += '<td><strong style="color:#4ade80;">' + cost.toFixed(2) + '</strong> <small>' + wlsEsc(p.wls_currency) + wlsEsc(cyc) + '</small></td>';
        html += '<td><strong style="color:#e2e8f0;">' + sell + '</strong> <small style="color:#94a3b8;">' + wlsEsc(p.wls_currency) + wlsEsc(cyc) + '</small></td>';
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
        showToast(count + ' VDS (TR + DE + US) selected', "success");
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
                $("#bulkProgressLog").append('<div style="color:#4ade80;">&#10003; #' + wlsEsc(item.wls_id) + ' ' + wlsEsc(item.wls_name) + ' &rarr; ' + wlsEsc(d.group_name || '') + '</div>');
            } else {
                failCount++;
                $rowBtn.prop("disabled", false).html('<i class="fas fa-plus"></i> ' + wlsEsc(lang.create_product));
                $("#bulkProgressLog").append('<div style="color:#f87171;">&#10007; #' + wlsEsc(item.wls_id) + ': ' + wlsEsc(d.message || 'Error') + '</div>');
            }
            $("#bulkProgressLog").scrollTop($("#bulkProgressLog")[0].scrollHeight);
            runNext();
        }, "json").fail(function() {
            done++;
            failCount++;
            $("#bulkProgressBar").css("width", Math.round((done / total) * 100) + "%");
            $("#bulkProgressLog").append('<div style="color:#f87171;">&#10007; #' + wlsEsc(item.wls_id) + ': Network error</div>');
            runNext();
        });
    }

    runNext();
}

function applyMargin() {
    var m = getMarginValue();
    $("#matchedTable tbody tr").each(function() {
        var c = parseFloat($(this).data("cost"));
        if (c > 0) {
            $(this).find(".newp").val((c * (1 + m / 100)).toFixed(2)).addClass("updated");
        }
    });
}

function savePrices() {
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
            showToast(d.message || "Completed!", "success");
            loadProducts();
        } else {
            showToast(d.message || lang.save_error, "error");
        }
    }, "json").fail(function() {
        showToast(lang.save_error, "error");
    });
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
            showToast(d.message || "Synced!", "success");
        } else {
            showToast(d.message || lang.save_error, "error");
        }
    }, "json").fail(function() {
        $(btn).prop("disabled", false).html('<i class="fas fa-sync-alt"></i> ' + wlsEsc(lang.sync_options));
        showToast(lang.save_error, "error");
    });
}
</script>

</body>
</html>
