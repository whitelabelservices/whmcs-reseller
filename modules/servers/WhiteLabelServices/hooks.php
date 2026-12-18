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
    $runCronStep('PortalTicketReplies', function () {
        return function_exists('WhiteLabelServices_SyncPortalTicketReplies') ? WhiteLabelServices_SyncPortalTicketReplies() : 0;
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

    // 4. GitHub signed release check (12h ETag cached; auto-update OFF by default unless reseller opted in)
    $runCronStep('ModuleUpdater', function () {
        return class_exists('WlsUpdater') ? WlsUpdater::cronTick() : 0;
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

// WHMCS Admin Home Executive Widget
add_hook('AdminHomeWidgets', 1, function () {
    $widgetFile = __DIR__ . '/lib/WlsAdminWidget.php';
    if (is_file($widgetFile)) {
        require_once $widgetFile;
        if (class_exists('WlsAdminDashboardWidget')) {
            return new WlsAdminDashboardWidget();
        }
    }
    return null;
});

// WHMCS Admin Client Summary WLS Cloud Fleet Strip
add_hook('AdminAreaClientSummaryPage', 1, function ($vars) {
    $clientId = (int) ($vars['userid'] ?? 0);
    if ($clientId <= 0) {
        return '';
    }
    try {
        if (!\WHMCS\Database\Capsule::schema()->hasTable('mod_wls_vps')) {
            return '';
        }
        $raw = \WHMCS\Database\Capsule::table('tblhosting as h')
            ->join('tblproducts as p', 'p.id', '=', 'h.packageid')
            ->leftJoin('mod_wls_vps as v', 'v.id', '=', 'h.id')
            ->where('h.userid', $clientId)
            ->where('p.servertype', 'WhiteLabelServices')
            ->whereIn('h.domainstatus', ['Active', 'Suspended', 'Pending'])
            ->select('h.id', 'h.domain', 'h.domainstatus', 'p.name as product_name', 'v.wls_service_id', 'v.vm_status', 'v.ipv4', 'v.pve_cluster_id')
            ->orderBy('h.id', 'desc')
            ->limit(12)
            ->get();
        $rows = is_array($raw) ? $raw : (is_object($raw) && method_exists($raw, 'all') ? $raw->all() : []);
        if (empty($rows)) {
            return '';
        }
        require_once __DIR__ . '/lib/WlsCatalogHelper.php';
        $sysUrl = rtrim((string) \WHMCS\Database\Capsule::table('tblconfiguration')->where('setting', 'SystemURL')->value('value'), '/');
        $omUrl = $sysUrl . '/modules/servers/WhiteLabelServices/admin/order_manager.php';
        $e = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };

        $chips = '';
        foreach ($rows as $r) {
            $loc = WlsCatalogHelper::detectLocationCode((string) $r->product_name, (string) ($r->pve_cluster_id ?? ''));
            $flag = WlsCatalogHelper::getFlagSvg($loc, 16, 11);
            $vmSt = strtolower((string) ($r->vm_status ?? ''));
            $dotColor = $vmSt === 'running' ? '#10b981' : ($vmSt === 'stopped' ? '#ef4444' : '#f59e0b');
            $svcHref = 'clientsservices.php?userid=' . $clientId . '&id=' . (int) $r->id;
            $chips .= '<a href="' . $e($svcHref) . '" style="display:inline-flex;align-items:center;gap:7px;padding:6px 10px;border-radius:8px;background:#ffffff;border:1px solid #cbd5e1;text-decoration:none;color:#1e293b;font-size:12px;">'
                . '<span style="width:8px;height:8px;border-radius:50%;background:' . $dotColor . ';display:inline-block;"></span>'
                . $flag
                . '<strong>#' . (int) $r->id . ' ' . $e($r->domain ?: $r->product_name) . '</strong>'
                . (!empty($r->ipv4) ? ('<code style="font-size:11px;">' . $e($r->ipv4) . '</code>') : '')
                . '<span class="label label-' . ($r->domainstatus === 'Active' ? 'success' : ($r->domainstatus === 'Pending' ? 'warning' : 'default')) . '">' . $e($r->domainstatus) . '</span>'
                . '</a>';
        }
        return '<div style="margin:0 0 14px;padding:10px 14px;border-radius:8px;background:linear-gradient(135deg,#eef2ff 0%,#f8fafc 100%);border:1px solid #c7d2fe;">'
            . '<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;flex-wrap:wrap;gap:6px;">'
            . '<strong style="color:#3730a3;font-size:12.5px;"><i class="fas fa-server"></i> WLS Cloud Fleet (' . count($rows) . ')</strong>'
            . '<a href="' . $e($omUrl) . '" target="_blank" rel="noopener noreferrer" class="btn btn-default btn-xs"><i class="fas fa-exchange-alt"></i> Order Manager</a>'
            . '</div>'
            . '<div style="display:flex;flex-wrap:wrap;gap:8px;">' . $chips . '</div>'
            . '</div>';
    } catch (\Throwable $e) {
        return '';
    }
});

// Upgrade Guard:
// 1. Hide OS Template / SSH Key from Configurable Options Upgrade (OS changes belong in Rebuild tab)
//    AND preserve their current selected optionid on POST so WHMCS never defaults them to the first option (e.g. CentOS 7)
// 2. Enforce upgrade-only packages (UI + server-side POST guard blocking downgrades to lower/equal tier packages)
$GLOBALS['wls_hidden_upgrade_configoptions'] = [];

if (!function_exists('wls_upgrade_monthly_norm_price')) {
    function wls_upgrade_monthly_norm_price($pid, $currId) {
        $pr = \WHMCS\Database\Capsule::table('tblpricing')
            ->where('type', 'product')
            ->where('relid', (int) $pid)
            ->where('currency', (int) $currId)
            ->first();
        if (!$pr) {
            return 0.0;
        }
        $cycles = [
            'monthly' => 1.0,
            'quarterly' => 3.0,
            'semiannually' => 6.0,
            'annually' => 12.0,
            'biennially' => 24.0,
            'triennially' => 36.0,
        ];
        foreach ($cycles as $col => $months) {
            $val = (float) ($pr->$col ?? -1);
            if ($val > 0) {
                return $val / $months;
            }
        }
        return 0.0;
    }
}

if (
    !empty($_SERVER['REQUEST_METHOD'])
    && strtoupper((string) $_SERVER['REQUEST_METHOD']) === 'POST'
    && isset($_SERVER['SCRIPT_NAME'])
    && stripos((string) $_SERVER['SCRIPT_NAME'], 'upgrade.php') !== false
    && (int) ($_REQUEST['id'] ?? 0) > 0
) {
    $reqType = (string) ($_REQUEST['type'] ?? '');
    $upgSvcId = (int) $_REQUEST['id'];
    try {
        // Auth guard: prevent pre-auth service/tier enumeration oracle — only act for authenticated owning client
        $authedClientId = 0;
        if (class_exists('\\WHMCS\\Authentication\\CurrentUser')) {
            try {
                $cu = new \WHMCS\Authentication\CurrentUser();
                $cObj = $cu->client();
                if ($cObj && !empty($cObj->id)) {
                    $authedClientId = (int) $cObj->id;
                }
            } catch (\Throwable $ce) {
            }
        }
        if ($authedClientId <= 0 && !empty($_SESSION['uid'])) {
            $authedClientId = (int) $_SESSION['uid'];
        }
        if ($authedClientId <= 0) {
            throw new \RuntimeException('unauthenticated');
        }

        $upgSvc = \WHMCS\Database\Capsule::table('tblhosting as h')
            ->join('tblproducts as p', 'p.id', '=', 'h.packageid')
            ->where('h.id', $upgSvcId)
            ->where('h.userid', $authedClientId)
            ->where('p.servertype', 'WhiteLabelServices')
            ->select('h.id', 'h.packageid', 'h.userid')
            ->first();
        if ($upgSvc && $reqType === 'configoptions' && isset($_POST['configoption']) && is_array($_POST['configoption'])) {
            $hcoRows = \WHMCS\Database\Capsule::table('tblhostingconfigoptions as hco')
                ->join('tblproductconfigoptions as pco', 'pco.id', '=', 'hco.configid')
                ->where('hco.relid', $upgSvcId)
                ->select('pco.id as configid', 'pco.optionname', 'pco.optiontype', 'hco.optionid', 'hco.qty')
                ->get();
            foreach ($hcoRows as $hr) {
                $cid = (int) $hr->configid;
                $n = strtolower(trim((string) ($hr->optionname ?? '')));
                if (
                    strpos($n, 'os template') !== false
                    || strpos($n, 'operating system') !== false
                    || strpos($n, 'işletim sistemi') !== false
                    || strpos($n, 'isletim sistemi') !== false
                    || strpos($n, 'ssh key') !== false
                    || $n === 'os'
                    || $n === 'template'
                ) {
                    $curSubId = (int) $hr->optionid;
                    if ($cid > 0 && $curSubId > 0) {
                        $_POST['configoption'][$cid] = (string) $curSubId;
                        if (!isset($_REQUEST['configoption']) || !is_array($_REQUEST['configoption'])) {
                            $_REQUEST['configoption'] = $_POST['configoption'];
                        } else {
                            $_REQUEST['configoption'][$cid] = (string) $curSubId;
                        }
                    }
                } elseif ((int) ($hr->optiontype ?? 0) === 4 && isset($_POST['configoption'][$cid]) && is_numeric($_POST['configoption'][$cid])) {
                    // Block quantity downgrade on slider/qty configurable options
                    $curQty = (int) ($hr->qty ?? 0);
                    $reqQty = (int) $_POST['configoption'][$cid];
                    if ($reqQty < $curQty) {
                        $_POST['configoption'][$cid] = (string) $curQty;
                        if (isset($_REQUEST['configoption']) && is_array($_REQUEST['configoption'])) {
                            $_REQUEST['configoption'][$cid] = (string) $curQty;
                        }
                    }
                } elseif (in_array((int) ($hr->optiontype ?? 0), [1, 2], true) && isset($_POST['configoption'][$cid]) && is_numeric($_POST['configoption'][$cid])) {
                    // Block dropdown/radio numeric tier downgrades (e.g. IP Address count, Snapshot/Backup tiers)
                    $curSubId = (int) ($hr->optionid ?? 0);
                    $reqSubId = (int) $_POST['configoption'][$cid];
                    if ($curSubId > 0 && $reqSubId > 0 && $reqSubId !== $curSubId) {
                        $subRowsRaw = \WHMCS\Database\Capsule::table('tblproductconfigoptionssub')
                            ->where('configid', $cid)
                            ->whereIn('id', [$curSubId, $reqSubId])
                            ->select(['id', 'optionname', 'sortorder'])
                            ->get();
                        $subRows = is_array($subRowsRaw) ? $subRowsRaw : (is_object($subRowsRaw) && method_exists($subRowsRaw, 'all') ? $subRowsRaw->all() : []);
                        $curSub = null;
                        $reqSub = null;
                        foreach ($subRows as $sr) {
                            if ((int) $sr->id === $curSubId) $curSub = $sr;
                            if ((int) $sr->id === $reqSubId) $reqSub = $sr;
                        }
                        if ($curSub && $reqSub) {
                            $curNum = preg_match('/(\d+)/', (string) $curSub->optionname, $cm) ? (int) $cm[1] : null;
                            $reqNum = preg_match('/(\d+)/', (string) $reqSub->optionname, $rm) ? (int) $rm[1] : null;
                            $isDropDowngrade = ($curNum !== null && $reqNum !== null)
                                ? ($reqNum < $curNum)
                                : ((int) ($reqSub->sortorder ?? 0) < (int) ($curSub->sortorder ?? 0));
                            if ($isDropDowngrade) {
                                $_POST['configoption'][$cid] = (string) $curSubId;
                                if (isset($_REQUEST['configoption']) && is_array($_REQUEST['configoption'])) {
                                    $_REQUEST['configoption'][$cid] = (string) $curSubId;
                                }
                            }
                        }
                    }
                }
            }
        } elseif ($upgSvc && $reqType === 'package') {
            $targetPid = (int) ($_POST['pid'] ?? $_REQUEST['pid'] ?? 0);
            if ($targetPid > 0) {
                $isDowngrade = ($targetPid === (int) $upgSvc->packageid);
                if (!$isDowngrade) {
                    $clientCurrId = (int) (\WHMCS\Database\Capsule::table('tblclients')->where('id', $authedClientId)->value('currency') ?? 0);
                    $defaultCurr = \WHMCS\Database\Capsule::table('tblcurrencies')->where('default', 1)->first()
                        ?: \WHMCS\Database\Capsule::table('tblcurrencies')->orderBy('id', 'asc')->first();
                    $currId = $clientCurrId > 0 ? $clientCurrId : ($defaultCurr ? (int) $defaultCurr->id : 1);
                    $curPrice = wls_upgrade_monthly_norm_price((int) $upgSvc->packageid, $currId);
                    $tgtPrice = wls_upgrade_monthly_norm_price($targetPid, $currId);
                    if ($curPrice <= 0 && $defaultCurr && $currId !== (int) $defaultCurr->id) {
                        $curPrice = wls_upgrade_monthly_norm_price((int) $upgSvc->packageid, (int) $defaultCurr->id);
                        $tgtPrice = wls_upgrade_monthly_norm_price($targetPid, (int) $defaultCurr->id);
                    }
                    if ($curPrice > 0 && $tgtPrice > 0 && $tgtPrice <= $curPrice) {
                        $isDowngrade = true;
                    }
                }
                if ($isDowngrade) {
                    header('Location: upgrade.php?type=package&id=' . $upgSvcId);
                    exit;
                }
            }
        }
    } catch (\Throwable $e) {
    }
}

add_hook('ClientAreaPageUpgrade', 1, function ($vars) {
    $upgType = (string) ($vars['type'] ?? '');
    if ($upgType !== 'configoptions' && $upgType !== 'package') {
        return;
    }
    $serviceId = (int) ($vars['id'] ?? $_REQUEST['id'] ?? 0);
    if ($serviceId <= 0) {
        return;
    }
    try {
        $svc = \WHMCS\Database\Capsule::table('tblhosting as h')
            ->join('tblproducts as p', 'p.id', '=', 'h.packageid')
            ->where('h.id', $serviceId)
            ->where('p.servertype', 'WhiteLabelServices')
            ->select('h.packageid', 'h.userid')
            ->first();
        if (!$svc) {
            return;
        }

        if ($upgType === 'configoptions' && !empty($vars['configoptions']) && is_array($vars['configoptions'])) {
            // Only filter on Step 1 (selection form) where $vars['configoptions'] is a list of option arrays.
            // On Step 2 (upgradesummary.tpl), $vars['configoptions'] is an associative map [configid => value]
            // used to build hidden form inputs for Step 3 checkout — mutating it breaks checkout!
            $step = (int) ($vars['step'] ?? $_REQUEST['step'] ?? 1);
            $firstOpt = reset($vars['configoptions']);
            if ($step <= 1 && is_array($firstOpt) && array_key_exists('optionname', $firstOpt)) {
                $filtered = [];
                $hiddenPreserve = [];
                foreach ($vars['configoptions'] as $opt) {
                    if (!is_array($opt)) {
                        $filtered[] = $opt;
                        continue;
                    }
                    $name = strtolower(trim((string) ($opt['optionname'] ?? '')));
                    if (
                        strpos($name, 'os template') !== false
                        || strpos($name, 'operating system') !== false
                        || strpos($name, 'işletim sistemi') !== false
                        || strpos($name, 'isletim sistemi') !== false
                        || strpos($name, 'ssh key') !== false
                        || $name === 'os'
                        || $name === 'template'
                    ) {
                        $cid = (int) ($opt['id'] ?? 0);
                        $selId = (int) ($opt['selectedvalue'] ?? 0);
                        if ($selId <= 0 && !empty($opt['options']) && is_array($opt['options'])) {
                            foreach ($opt['options'] as $subOpt) {
                                if (!empty($subOpt['selected']) && !empty($subOpt['id'])) {
                                    $selId = (int) $subOpt['id'];
                                    break;
                                }
                            }
                        }
                        if ($cid > 0 && $selId > 0) {
                            $hiddenPreserve[$cid] = $selId;
                        }
                        continue;
                    }
                    $filtered[] = $opt;
                }
                $GLOBALS['wls_hidden_upgrade_configoptions'] = $hiddenPreserve;
                return ['configoptions' => $filtered];
            }
        }

        if ($upgType === 'package' && !empty($vars['upgradepackages']) && is_array($vars['upgradepackages'])) {
            $defaultCurr = \WHMCS\Database\Capsule::table('tblcurrencies')->where('default', 1)->first()
                ?: \WHMCS\Database\Capsule::table('tblcurrencies')->orderBy('id', 'asc')->first();
            $currId = $defaultCurr ? (int) $defaultCurr->id : 1;

            $currentPrice = wls_upgrade_monthly_norm_price((int) $svc->packageid, $currId);
            $filteredPkgs = [];
            foreach ($vars['upgradepackages'] as $pkg) {
                $targetPid = (int) ($pkg['pid'] ?? 0);
                if ($targetPid <= 0 || $targetPid === (int) $svc->packageid) {
                    continue;
                }
                $targetPrice = wls_upgrade_monthly_norm_price($targetPid, $currId);
                if ($currentPrice > 0 && $targetPrice > 0 && $targetPrice <= $currentPrice) {
                    continue;
                }
                $filteredPkgs[] = $pkg;
            }
            return ['upgradepackages' => $filteredPkgs];
        }
    } catch (\Throwable $e) {
        return;
    }
});

add_hook('ClientAreaFooterOutput', 1, function ($vars) {
    $hidden = $GLOBALS['wls_hidden_upgrade_configoptions'] ?? [];
    if (empty($hidden) || !is_array($hidden)) {
        return '';
    }
    $json = json_encode($hidden);
    return '<script>(function(){try{var m=' . $json . ';var forms=document.querySelectorAll("form");forms.forEach(function(f){var t=f.querySelector("input[name=\'type\'][value=\'configoptions\']");var s=f.querySelector("input[name=\'step\'][value=\'2\']");if(!t||!s)return;Object.keys(m).forEach(function(k){if(f.querySelector("[name=\'configoption["+k+"]\']"))return;var i=document.createElement("input");i.type="hidden";i.name="configoption["+k+"]";i.value=String(m[k]);f.appendChild(i);});});}catch(e){}})();</script>';
});
