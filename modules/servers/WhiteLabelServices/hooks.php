<?php
 





if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

if (defined('WLS_HOOKS_LOADED')) {
    return;
}
define('WLS_HOOKS_LOADED', true);

require_once __DIR__ . '/hooks_register.php';

add_hook('AdminAreaHeaderOutput', 1, function($vars) {
    $baseUrl = '';
    try {
        if (class_exists('App') && method_exists('App', 'getSystemURL')) {
            $baseUrl = rtrim((string) \App::getSystemURL(), '/');
        }
    } catch (\Throwable $e) {
    }
    if ($baseUrl === '') {
        try {
            $sys = \WHMCS\Database\Capsule::table('tblconfiguration')->where('setting', 'SystemURL')->value('value');
            $baseUrl = $sys ? rtrim((string) $sys, '/') : '';
        } catch (\Throwable $e) {
        }
    }
    $dashboardLink = ($baseUrl !== '' ? $baseUrl : '') . '/modules/servers/WhiteLabelServices/admin/index.php';
    $safeUrl = json_encode($dashboardLink, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

    return '<script>
    (function() {
        var dashboardUrl = ' . $safeUrl . ';
        function injectWlsMenu() {
            if (!window.jQuery) return;
            var $ = window.jQuery;
            if ($("a[href*=\'WhiteLabelServices/admin/index.php\']").length > 0) return;
            var wlsLink = \'<li><a href="\' + dashboardUrl + \'"><i class="fa fas fa-server"></i> WLS Dashboard</a></li>\';
            var wlsDivider = \'<li role="separator" class="divider"></li>\';
            var addonsMenu = $("#Menu-Addons").parent();
            if (addonsMenu.length > 0 && addonsMenu.find("> ul").length > 0) {
                addonsMenu.find("> ul").append(wlsDivider + wlsLink);
                return;
            }
            $(".navigation li.has-dropdown, .navbar-collapse li.has-dropdown").each(function() {
                var menuLink = $(this).find("> a");
                var menuText = menuLink.text().toLowerCase();
                if (menuText.indexOf("addon") > -1 || menuText.indexOf("eklenti") > -1 || menuLink.attr("id") === "Menu-Addons") {
                    $(this).find("> ul").append(wlsDivider + wlsLink);
                    return false;
                }
            });
        }
        if (document.readyState === "loading") {
            document.addEventListener("DOMContentLoaded", injectWlsMenu);
        } else {
            injectWlsMenu();
        }
    })();
    </script>';
});

add_hook('TicketOpen', 1, function($vars) {
    wls_hooks_require_module();
    if (function_exists('WhiteLabelServices_CreatePortalTicketIfWLS')) {
        WhiteLabelServices_CreatePortalTicketIfWLS($vars);
    }
});

 


add_hook('CancellationRequest', 1, function($vars) {
    if (!defined('ROOTDIR')) return;
    $moduleFile = ROOTDIR . '/modules/servers/WhiteLabelServices/WhiteLabelServices.php';
    if (!file_exists($moduleFile)) return;
    require_once $moduleFile;
    if (function_exists('WhiteLabelServices_AddCancelTaskIfWLS')) {
        WhiteLabelServices_AddCancelTaskIfWLS($vars);
    }
});

 



add_hook('AfterCronJob', 1, function($vars) {
     
    if (!defined('ROOTDIR')) {
        return;
    }

     
    $moduleFile = ROOTDIR . '/modules/servers/WhiteLabelServices/WhiteLabelServices.php';
    if (!file_exists($moduleFile)) {
        return;
    }

    require_once $moduleFile;

    if (!function_exists('WhiteLabelServices_ProcessQueue')) {
        return;
    }

    $runCronStep = function ($label, callable $fn) {
        try {
            $res = $fn();
            if (is_numeric($res) && (int) $res > 0 && function_exists('WLS_debugLog')) {
                WLS_debugLog("Debug - Cron {$label}: processed {$res}");
            }
        } catch (Throwable $e) {
            if (function_exists('WLS_debugLog')) {
                WLS_debugLog("Error in AfterCronJob [{$label}]: " . $e->getMessage());
            }
        }
    };

    WLS_debugLog("Debug - AfterCronJob triggered from hooks.php");

    // 1. Record heartbeat immediately so health check always reflects active cron
    $runCronStep('CronHeartbeat', function () {
        if (function_exists('WhiteLabelServices_RecordCronHeartbeat')) {
            WhiteLabelServices_RecordCronHeartbeat();
        }
    });

    // 2. Fast & critical operational queues (isolated per task)
    $runCronStep('ModuleQueue', function () {
        return function_exists('WhiteLabelServices_ProcessQueue') ? WhiteLabelServices_ProcessQueue() : 0;
    });
    $runCronStep('PendingVMChecks', function () {
        return function_exists('WhiteLabelServices_ProcessPendingVMChecks') ? WhiteLabelServices_ProcessPendingVMChecks() : 0;
    });
    $runCronStep('UpgradeTasks', function () {
        return function_exists('WhiteLabelServices_ProcessUpgradeTasks') ? WhiteLabelServices_ProcessUpgradeTasks() : 0;
    });
    $runCronStep('UpdateTasks', function () {
        return function_exists('WhiteLabelServices_ProcessUpdateTasks') ? WhiteLabelServices_ProcessUpdateTasks() : 0;
    });
    $runCronStep('TicketTasks', function () {
        return function_exists('WhiteLabelServices_ProcessTicketTasks') ? WhiteLabelServices_ProcessTicketTasks() : 0;
    });
    $runCronStep('CancelTasks', function () {
        return function_exists('WhiteLabelServices_ProcessCancelTasks') ? WhiteLabelServices_ProcessCancelTasks() : 0;
    });
    $runCronStep('LowBalanceAlert', function () {
        if (function_exists('WhiteLabelServices_CheckLowBalanceAlert')) {
            WhiteLabelServices_CheckLowBalanceAlert();
        }
    });

    // 3. Batch-capped VM sync runs last so it can never starve critical queues
    $runCronStep('SyncAllVMData', function () {
        return function_exists('WhiteLabelServices_SyncAllVMData') ? WhiteLabelServices_SyncAllVMData() : 0;
    });

    WLS_debugLog("Debug - AfterCronJob completed in hooks.php");
});
 



add_hook('ClientAreaFooterOutput', 1, function($vars) {
    $filename = (string) ($vars['filename'] ?? '');
    $reqUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
    if ($filename !== 'cart' && strpos($reqUri, 'cart.php') === false && strpos($reqUri, '/store/') === false) {
        return '';
    }

    $candidatePids = [];
    if (!empty($_GET['pid']) && is_numeric($_GET['pid'])) {
        $candidatePids[] = (int) $_GET['pid'];
    }
    if (!empty($vars['productinfo']['pid']) && is_numeric($vars['productinfo']['pid'])) {
        $candidatePids[] = (int) $vars['productinfo']['pid'];
    }
    if (isset($_GET['i']) && is_numeric($_GET['i']) && isset($_SESSION['cart']['products'][(int) $_GET['i']]['pid'])) {
        $candidatePids = [(int) $_SESSION['cart']['products'][(int) $_GET['i']]['pid']];
    } elseif (empty($candidatePids) && !empty($_SESSION['cart']['products']) && is_array($_SESSION['cart']['products'])) {
        foreach ($_SESSION['cart']['products'] as $p) {
            if (!empty($p['pid'])) {
                $candidatePids[] = (int) $p['pid'];
            }
        }
    }
    $candidatePids = array_values(array_unique(array_filter($candidatePids)));
    if (empty($candidatePids)) {
        return '';
    }

    try {
        $isWls = \WHMCS\Database\Capsule::table('tblproducts')
            ->whereIn('id', $candidatePids)
            ->where('servertype', 'WhiteLabelServices')
            ->exists();
        if (!$isWls) {
            return '';
        }
    } catch (\Throwable $e) {
        return '';
    }

    return '
    <style>
        #inputRootpw,
        #inputNs1prefix,
        #inputNs2prefix,
        #inputRootpw.form-control,
        #inputNs1prefix.form-control,
        #inputNs2prefix.form-control {
            display: none !important;
        }
    </style>
    <script>
    (function() {
        function initWlsCart() {
            if (!window.jQuery) return;
            var $ = window.jQuery;
            function hideServerConfigFields() {
                $("#inputRootpw").closest(".form-group, .col-sm-6").hide();
                if ($("#inputRootpw").length && !$("#inputRootpw").val()) {
                    $("#inputRootpw").val("AutoGen" + Math.random().toString(36).slice(2, 10));
                }
                $("#inputNs1prefix").closest(".form-group, .col-sm-6").hide();
                if ($("#inputNs1prefix").length && !$("#inputNs1prefix").val()) {
                    $("#inputNs1prefix").val("ns1");
                }
                $("#inputNs2prefix").closest(".form-group, .col-sm-6").hide();
                if ($("#inputNs2prefix").length && !$("#inputNs2prefix").val()) {
                    $("#inputNs2prefix").val("ns2");
                }
                var hostnameCol = $("#inputHostname").closest(".col-sm-6");
                if (hostnameCol.length && hostnameCol.siblings(".col-sm-6:visible").length === 0) {
                    hostnameCol.removeClass("col-sm-6").addClass("col-sm-12");
                }
                var ns1Row = $("#inputNs1prefix").closest(".row");
                if (ns1Row.length && ns1Row.find(".col-sm-6:visible").length === 0) {
                    ns1Row.hide();
                }
            }
            hideServerConfigFields();
            $("#frmConfigureProduct, form").on("submit", hideServerConfigFields);
            $(document).ajaxComplete(function() {
                setTimeout(hideServerConfigFields, 150);
            });
        }
        if (document.readyState === "loading") {
            document.addEventListener("DOMContentLoaded", initWlsCart);
        } else {
            initWlsCart();
        }
    })();
    </script>';
});

add_hook('AfterShoppingCartCheckout', 1, function ($vars) {
    $orderId = (int) ($vars['OrderID'] ?? 0);
    if (!$orderId) {
        return;
    }
    wls_hooks_require_module();
    try {
        $count = \WHMCS\Database\Capsule::table('tblupgrades')
            ->join('tblhosting', 'tblhosting.id', '=', 'tblupgrades.relid')
            ->join('tblproducts', 'tblproducts.id', '=', 'tblhosting.packageid')
            ->where('tblupgrades.orderid', $orderId)
            ->where('tblproducts.servertype', 'WhiteLabelServices')
            ->count();
        if ($count > 0 && function_exists('WLS_debugLog')) {
            WLS_debugLog("AfterShoppingCartCheckout - Order #" . $orderId . " has " . $count . " WLS upgrade(s)");
        }
    } catch (\Throwable $e) {
        if (function_exists('WLS_debugLog')) {
            WLS_debugLog("AfterShoppingCartCheckout error: " . $e->getMessage());
        }
    }
});
