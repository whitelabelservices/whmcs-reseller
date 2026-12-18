<?php

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

use WHMCS\Database\Capsule;

if (!function_exists('wls_hooks_require_module')) {
    function wls_hooks_require_module() {
        static $loaded = false;
        if ($loaded) {
            return;
        }
        if (!defined('ROOTDIR')) {
            return;
        }
        $moduleFile = ROOTDIR . '/modules/servers/WhiteLabelServices/WhiteLabelServices.php';
        if (is_file($moduleFile)) {
            require_once $moduleFile;
            $loaded = true;
        }
    }
}

add_hook('ProductDelete', 1, function ($vars) {
    wls_hooks_require_module();
    try {
        $pid = isset($vars['pid']) ? (int) $vars['pid'] : 0;
        if ($pid > 0) {
            $product = Capsule::table('tblproducts')->where('id', $pid)->first();
            if ($product && $product->servertype === 'WhiteLabelServices') {
                $fieldIds = Capsule::table('tblcustomfields')
                    ->where('type', 'product')
                    ->where('relid', $pid)
                    ->pluck('id');
                if (count($fieldIds) > 0) {
                    Capsule::table('tblcustomfieldsvalues')->whereIn('fieldid', $fieldIds)->delete();
                    Capsule::table('tblcustomfields')->whereIn('id', $fieldIds)->delete();
                }
                if (function_exists('WLS_debugLog')) {
                    WLS_debugLog('Debug - Cleaned up custom fields for deleted WLS product: ' . $pid);
                }
            }
        }
    } catch (Exception $e) {
        if (function_exists('WLS_debugLog')) {
            WLS_debugLog('Error in ProductDelete hook: ' . $e->getMessage());
        }
    }
});

add_hook('AdminProductConfigFieldsSave', 1, function ($vars) {
    wls_hooks_require_module();
    try {
        if (function_exists('WhiteLabelServices_AdminProductConfigFieldsSave')) {
            WhiteLabelServices_AdminProductConfigFieldsSave($vars);
        }
    } catch (Throwable $e) {
        if (function_exists('WLS_debugLog')) {
            WLS_debugLog('AdminProductConfigFieldsSave hook error: ' . $e->getMessage());
        }
    }
});

add_hook('InvoicePaid', 1, function ($vars) {
    wls_hooks_require_module();
    require_once __DIR__ . '/lib/TokenManager.php';
    try {
        $invoiceId = (int) ($vars['invoiceid'] ?? 0);
        if (!$invoiceId) {
            return;
        }
        WLSTokenManager::ensureTablesExist();
        // Only queue WLS upgrade API tasks when an Upgrade invoice item is paid;
        // deduplicate against mod_wls_upgrade_tasks (populated by ChangePackage) to avoid double upgrade calls
        $items = Capsule::table('tblinvoiceitems')
            ->where('invoiceid', $invoiceId)
            ->where('type', 'Upgrade')
            ->get();
        $seenServices = [];
        foreach ($items as $item) {
            $upgradeId = (int) ($item->relid ?? 0);
            if (!$upgradeId) {
                continue;
            }
            $upgrade = Capsule::table('tblupgrades')->where('id', $upgradeId)->first();
            $serviceId = $upgrade ? (int) ($upgrade->relid ?? 0) : 0;
            if (!$serviceId || isset($seenServices[$serviceId])) {
                continue;
            }
            $hosting = Capsule::table('tblhosting')->where('id', $serviceId)->first();
            if (!$hosting) {
                continue;
            }
            $product = Capsule::table('tblproducts')->where('id', $hosting->packageid)->first();
            if (!$product || $product->servertype !== 'WhiteLabelServices') {
                continue;
            }
            $seenServices[$serviceId] = true;

            $orderId = (int) ($upgrade->orderid ?? 0);
            $alreadyQueued = Capsule::table('mod_wls_upgrade_tasks')
                ->where('service_id', $serviceId)
                ->where(function ($q) use ($orderId) {
                    if ($orderId > 0) {
                        $q->where('order_id', $orderId);
                    } else {
                        $q->where('created_at', '>=', date('Y-m-d H:i:s', time() - 300));
                    }
                })
                ->whereIn('status', ['Pending', 'Processing', 'Completed'])
                ->exists();

            if ($alreadyQueued) {
                if (function_exists('WLS_debugLog')) {
                    WLS_debugLog('InvoicePaid - Skipped duplicate upgrade task (already in mod_wls_upgrade_tasks) for service #' . $serviceId);
                }
                continue;
            }

            WLSTokenManager::addUpgradeTask($serviceId, $orderId, 'upgrade', [
                'invoice_id' => $invoiceId,
                'upgrade_id' => $upgradeId,
                'service_id' => $serviceId,
                'package_id' => (int) $hosting->packageid,
                'billingcycle' => (string) ($hosting->billingcycle ?? ''),
                'userid' => (int) $hosting->userid,
            ]);
            if (function_exists('WLS_debugLog')) {
                WLS_debugLog('InvoicePaid - Queued canonical upgrade task for invoice #' . $invoiceId . ', service #' . $serviceId);
            }
        }

        // Closed-Loop Auto-Renewal (Opt-in: auto_renew_on_paid = 1) for recurring Hosting renewal invoices
        if (function_exists('WhiteLabelServices_HandlePaidHostingRenewal')) {
            $hostingItems = Capsule::table('tblinvoiceitems')
                ->where('invoiceid', $invoiceId)
                ->where('type', 'Hosting')
                ->get();
            foreach ($hostingItems as $hItem) {
                $svcId = (int) ($hItem->relid ?? 0);
                if ($svcId > 0) {
                    WhiteLabelServices_HandlePaidHostingRenewal($invoiceId, $svcId);
                }
            }
        }
    } catch (Throwable $e) {
        if (function_exists('WLS_debugLog')) {
            WLS_debugLog('InvoicePaid hook error: ' . $e->getMessage());
        }
    }
});

add_hook('ShoppingCartValidateCheckout', 1, function ($vars) {
    wls_hooks_require_module();
    try {
        if (empty($_SESSION['cart']['products']) || !is_array($_SESSION['cart']['products'])) {
            return [];
        }
        foreach ($_SESSION['cart']['products'] as $key => $product) {
            $pid = (int) ($product['pid'] ?? 0);
            if ($pid <= 0) {
                continue;
            }
            $productInfo = Capsule::table('tblproducts')->where('id', $pid)->first();
            if (!$productInfo || $productInfo->servertype !== 'WhiteLabelServices') {
                continue;
            }
            if (empty($_SESSION['cart']['products'][$key]['hostname'])) {
                $_SESSION['cart']['products'][$key]['hostname'] = 'wls-auto-' . time();
            }
            if (empty($_SESSION['cart']['products'][$key]['ns1prefix'])) {
                $_SESSION['cart']['products'][$key]['ns1prefix'] = 'ns1';
            }
            if (empty($_SESSION['cart']['products'][$key]['ns2prefix'])) {
                $_SESSION['cart']['products'][$key]['ns2prefix'] = 'ns2';
            }
            if (empty($_SESSION['cart']['products'][$key]['rootpw'])) {
                $_SESSION['cart']['products'][$key]['rootpw'] = 'auto-generated';
            }
        }
        return [];
    } catch (Exception $e) {
        if (function_exists('WLS_debugLog')) {
            WLS_debugLog('Checkout Validation Hook Error: ' . $e->getMessage());
        }
        return [];
    }
});

add_hook('ShoppingCartValidateProductUpdate', 1, function ($vars) {
    wls_hooks_require_module();
    try {
        $itemIndex = isset($vars['i']) ? (int) $vars['i'] : null;
        $pid = (int) ($vars['pid'] ?? 0);
        if ($pid <= 0 && $itemIndex !== null && isset($_SESSION['cart']['products'][$itemIndex]['pid'])) {
            $pid = (int) $_SESSION['cart']['products'][$itemIndex]['pid'];
        }
        if ($pid <= 0) {
            return [];
        }
        $product = Capsule::table('tblproducts')->where('id', $pid)->first();
        if (!$product || $product->servertype !== 'WhiteLabelServices') {
            return [];
        }
        if ($itemIndex !== null && isset($_SESSION['cart']['products'][$itemIndex])) {
            if (empty($_SESSION['cart']['products'][$itemIndex]['ns1prefix'])) {
                $_SESSION['cart']['products'][$itemIndex]['ns1prefix'] = 'ns1';
            }
            if (empty($_SESSION['cart']['products'][$itemIndex]['ns2prefix'])) {
                $_SESSION['cart']['products'][$itemIndex]['ns2prefix'] = 'ns2';
            }
            if (empty($_SESSION['cart']['products'][$itemIndex]['rootpw'])) {
                $_SESSION['cart']['products'][$itemIndex]['rootpw'] = 'auto-' . bin2hex(random_bytes(4));
            }
        }
        return [];
    } catch (Exception $e) {
        if (function_exists('WLS_debugLog')) {
            WLS_debugLog('Product Update Hook Error: ' . $e->getMessage());
        }
        return [];
    }
});

add_hook('DailyCronJob', 1, function ($vars) {
    wls_hooks_require_module();
    try {
        if (function_exists('WLS_debugLog')) {
            WLS_debugLog('Debug - Daily cron job started');
        }
        if (function_exists('WhiteLabelServices_DailyPriceUpdate')) {
            WhiteLabelServices_DailyPriceUpdate();
        }
        if (function_exists('WhiteLabelServices_RunFxDriftGuard')) {
            WhiteLabelServices_RunFxDriftGuard();
        }
        if (function_exists('WLS_debugLog')) {
            WLS_debugLog('Debug - Daily cron job completed');
        }
    } catch (Throwable $e) {
        if (function_exists('WLS_debugLog')) {
            WLS_debugLog('Error in daily cron job: ' . $e->getMessage());
        }
    }
});
