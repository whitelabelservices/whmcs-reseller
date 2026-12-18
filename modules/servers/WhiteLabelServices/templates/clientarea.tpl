{* WhiteLabelServices — Luxury Multi-Layout White-Label Client Area (v2.0) *}
<link rel="stylesheet" href="{$WEB_ROOT|default:''|escape:'html'}/modules/servers/WhiteLabelServices/assets/wls-clientarea.css?v=2.0.0">

{if !isset($wlsUiConfig.integration.hide_whmcs_sidebar) || !empty($wlsUiConfig.integration.hide_whmcs_sidebar)}
<style>
{literal}
    #main-body .sidebar,
    .sidebar-primary,
    .sidebar-secondary,
    .primary-content ~ .sidebar {
        display: none !important;
    }
    .primary-content {
        width: 100% !important;
        max-width: 100% !important;
        flex: 0 0 100% !important;
    }
{/literal}
</style>
{/if}

<div id="wls-ca-root"
     data-wls-layout="{$wlsUiConfig.layout|default:'sidebar'|escape:'html'}"
     data-wls-theme="{$wlsUiConfig.theme_mode|default:'light'|escape:'html'}"
     data-wls-resolved-theme="{if $wlsUiConfig.theme_mode == 'dark'}dark{else}light{/if}"
     data-wls-header="{$wlsUiConfig.header_style|default:'gradient'|escape:'html'}"
     data-wls-radius="{$wlsUiConfig.radius|default:'rounded'|escape:'html'}"
     data-wls-density="{$wlsUiConfig.density|default:'comfortable'|escape:'html'}"
     data-wls-rail="expanded"
     data-wls-default-tab="{$wlsUiConfig.default_tab|default:'overview'|escape:'html'}"
     dir="{if !empty($wlsIsRtl) || $wlsActiveLang == 'arabic'}rtl{else}ltr{/if}"
     {if !isset($wlsUiConfig.integration.custom_styles_enabled) || !empty($wlsUiConfig.integration.custom_styles_enabled)}style="{$wlsUiCssVars|default:''|escape:'html'}"{/if}>

    {* Global White-Label Datacenter / Maintenance Banners *}
    {if !empty($wlsClientBanners)}
    <div class="wls-ca-banners">
        {foreach from=$wlsClientBanners item=banner}
        <div class="wls-ca-banner sev-{$banner.severity|default:'info'|escape:'html'}">
            <i class="fas {if $banner.severity == 'danger'}fa-exclamation-circle{elseif $banner.severity == 'warning'}fa-exclamation-triangle{elseif $banner.severity == 'success'}fa-check-circle{else}fa-bullhorn{/if}" style="margin-top:3px;flex-shrink:0;"></i>
            <div>
                <strong style="display:block;font-size:0.88rem;margin-bottom:2px;">{$banner.title|default:''|escape:'html'}</strong>
                <div style="font-size:0.82rem;opacity:0.9;">{$banner.message|default:''|escape:'html'}</div>
            </div>
        </div>
        {/foreach}
    </div>
    {/if}

    {if $serviceStatus == 'Terminated' || $serviceStatus == 'Cancelled'}
        {* ==================== TERMINATED / CANCELLED STATE ==================== *}
        <div class="wls-ca-card" style="text-align:center;padding:42px 24px;">
            <div style="width:62px;height:62px;border-radius:16px;background:var(--wls-ca-danger-soft);color:var(--wls-ca-danger);display:inline-flex;align-items:center;justify-content:center;font-size:1.7rem;margin-bottom:16px;">
                <i class="fas fa-ban"></i>
            </div>
            <h2 style="margin:0 0 8px;font-size:1.35rem;font-weight:800;">{$wlsLang.service_terminated|default:'Service Terminated'|escape:'html'}</h2>
            <div style="font-size:0.86rem;color:var(--wls-ca-text-muted);margin-bottom:14px;">
                <bdi class="wls-ca-ltr">{$domain|default:$productName|default:$wlsLang.default_server_name|escape:'html'}</bdi>
                &bull; #{$serviceid|escape:'html'}
                {if !empty($locationMeta.short)} &bull; <span style="display:inline-flex;align-items:center;gap:5px;">{$locationMeta.flag_svg nofilter} {$locationMeta.short|escape:'html'}</span>{/if}
            </div>
            <p style="margin:0 auto 22px;max-width:520px;font-size:0.9rem;color:var(--wls-ca-text-2);">
                {$wlsLang.service_terminated_desc|default:'This server service has been terminated and is no longer active.'|escape:'html'}
            </p>
            <div style="display:flex;justify-content:center;gap:10px;flex-wrap:wrap;">
                <a href="{$WEB_ROOT|default:''|escape:'html'}/cart.php" class="wls-ca-btn wls-ca-btn-primary">
                    <i class="fas fa-plus-circle"></i> {$wlsLang.order_new_server|default:'Order New Server'|escape:'html'}
                </a>
                <a href="{$WEB_ROOT|default:''|escape:'html'}/submitticket.php" class="wls-ca-btn">
                    <i class="fas fa-headset"></i> {$wlsLang.contact_support|default:'Contact Support'|escape:'html'}
                </a>
            </div>
        </div>

    {elseif $serviceStatus == 'Suspended'}
        {* ==================== SUSPENDED STATE ==================== *}
        <div class="wls-ca-card" style="text-align:center;padding:42px 24px;">
            <div style="width:62px;height:62px;border-radius:16px;background:var(--wls-ca-warning-soft);color:var(--wls-ca-warning);display:inline-flex;align-items:center;justify-content:center;font-size:1.7rem;margin-bottom:16px;">
                <i class="fas fa-pause-circle"></i>
            </div>
            <h2 style="margin:0 0 8px;font-size:1.35rem;font-weight:800;">{$wlsLang.service_suspended|default:'Service Suspended'|escape:'html'}</h2>
            <div style="font-size:0.86rem;color:var(--wls-ca-text-muted);margin-bottom:14px;">
                <bdi class="wls-ca-ltr">{$domain|default:$productName|default:$wlsLang.default_server_name|escape:'html'}</bdi>
                &bull; #{$serviceid|escape:'html'}
                {if !empty($locationMeta.short)} &bull; <span style="display:inline-flex;align-items:center;gap:5px;">{$locationMeta.flag_svg nofilter} {$locationMeta.short|escape:'html'}</span>{/if}
            </div>
            <p style="margin:0 auto 22px;max-width:520px;font-size:0.9rem;color:var(--wls-ca-text-2);">
                {$wlsLang.service_suspended_desc|default:'This service is currently suspended. Please check your invoices or contact support.'|escape:'html'}
            </p>
            <div style="display:flex;justify-content:center;gap:10px;flex-wrap:wrap;">
                <a href="{$WEB_ROOT|default:''|escape:'html'}/clientarea.php?action=invoices" class="wls-ca-btn wls-ca-btn-primary">
                    <i class="fas fa-file-invoice-dollar"></i> {$wlsLang.my_invoices|default:'My Invoices'|escape:'html'}
                </a>
                <a href="{$WEB_ROOT|default:''|escape:'html'}/submitticket.php" class="wls-ca-btn">
                    <i class="fas fa-headset"></i> {$wlsLang.contact_support|default:'Contact Support'|escape:'html'}
                </a>
            </div>
        </div>

    {elseif $serviceStatus == 'Pending' || empty($showVMDetails)}
        {* ==================== PENDING / PROVISIONING STATE ==================== *}
        <div class="wls-ca-card" style="padding:32px 26px;">
            {if !empty($unpaidInvoiceId)}
                <div style="text-align:center;padding:12px 0;">
                    <div style="width:58px;height:58px;border-radius:16px;background:var(--wls-ca-warning-soft);color:var(--wls-ca-warning);display:inline-flex;align-items:center;justify-content:center;font-size:1.5rem;margin-bottom:14px;">
                        <i class="fas fa-file-invoice-dollar"></i>
                    </div>
                    <h2 style="margin:0 0 8px;font-size:1.3rem;font-weight:800;">{$wlsLang.awaiting_payment|default:'Awaiting Payment'|escape:'html'}</h2>
                    <p style="margin:0 auto 20px;max-width:520px;color:var(--wls-ca-text-2);font-size:0.9rem;">
                        {$wlsLang.awaiting_payment_desc|default:'Please complete payment for your invoice to begin server provisioning.'|escape:'html'}
                    </p>
                    <div style="display:flex;justify-content:center;gap:10px;flex-wrap:wrap;">
                        <a href="{$WEB_ROOT|default:''|escape:'html'}/viewinvoice.php?id={$unpaidInvoiceId|escape:'url'}" class="wls-ca-btn wls-ca-btn-primary">
                            <i class="fas fa-credit-card"></i> {$wlsLang.pay_invoice|default:'Pay Invoice'|escape:'html'} (#{$unpaidInvoiceId|escape:'html'})
                        </a>
                        <a href="{$WEB_ROOT|default:''|escape:'html'}/submitticket.php" class="wls-ca-btn">
                            <i class="fas fa-headset"></i> {$wlsLang.contact_support|default:'Contact Support'|escape:'html'}
                        </a>
                    </div>
                </div>
            {else}
                <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:12px;">
                    <div class="wls-ca-card-title-wrap">
                        <div class="wls-ca-card-icon"><i class="fas fa-rocket fa-pulse"></i></div>
                        <div>
                            <h2 class="wls-ca-card-title">{$wlsLang.preparing_vps|default:'Preparing Your Server'|escape:'html'}</h2>
                            <p class="wls-ca-card-sub">{$wlsLang.preparing_vps_desc|default:'Your server is being provisioned automatically. This page updates live.'|escape:'html'}</p>
                        </div>
                    </div>
                    <button type="button" class="wls-ca-btn wls-ca-btn-sm" id="btnCheckProvStatus" onclick="pollProvisioningStatus(true)">
                        <i class="fas fa-sync-alt"></i> {$wlsLang.check_status|default:'Check Status'|escape:'html'}
                    </button>
                </div>

                <div class="wls-ca-stepper" id="provStepsTracker">
                    <div class="wls-ca-step {if $provisioningStage == 'allocating' || $provisioningStage == 'installing' || $provisioningStage == 'ready'}done{else}active{/if}" data-stage="queued"><i class="fas fa-check-circle" style="display:block;font-size:1.15rem;margin-bottom:6px;"></i>{$wlsLang.prov_step_1|default:'Order Queued'|escape:'html'}</div>
                    <div class="wls-ca-step {if $provisioningStage == 'installing' || $provisioningStage == 'ready'}done{elseif $provisioningStage == 'allocating'}active{/if}" data-stage="allocating"><i class="fas fa-server" style="display:block;font-size:1.15rem;margin-bottom:6px;"></i>{$wlsLang.prov_step_2|default:'Allocating Resources'|escape:'html'}</div>
                    <div class="wls-ca-step {if $provisioningStage == 'ready'}done{elseif $provisioningStage == 'installing'}active{/if}" data-stage="installing"><i class="fas fa-compact-disc" style="display:block;font-size:1.15rem;margin-bottom:6px;"></i>{$wlsLang.prov_step_3|default:'Installing OS'|escape:'html'}</div>
                    <div class="wls-ca-step {if $provisioningStage == 'ready'}active{/if}" data-stage="ready"><i class="fas fa-flag-checkered" style="display:block;font-size:1.15rem;margin-bottom:6px;"></i>{$wlsLang.prov_step_4|default:'Ready'|escape:'html'}</div>
                </div>
            {/if}
        </div>

    {else}
        {* ==================== ACTIVE VM CONSOLE ==================== *}
        {* Non-Blocking Live Operation Banner (Rebuild / Start / Stop / Reboot) *}
        <div class="wls-ca-op-banner {if !empty($isVMLocked)}active{/if}" id="vmOperationBanner">
            <div class="wls-ca-op-row">
                <div style="display:flex;align-items:center;gap:12px;">
                    <div style="width:36px;height:36px;border-radius:10px;background:var(--wls-ca-warning-soft);color:var(--wls-ca-warning);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <i class="fas fa-spinner fa-spin"></i>
                    </div>
                    <div>
                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                            <strong id="opBannerTitle" style="font-size:0.9rem;">{$wlsLang.op_processing|default:'Server Operation in Progress'|escape:'html'}</strong>
                            <span class="wls-ca-badge wls-ca-badge-warning" id="opBannerStatusText">{$vmInfo.vm_status|default:'processing'|escape:'html'}</span>
                            <span class="wls-ca-mono wls-ca-ltr" id="opBannerElapsed" style="font-size:0.76rem;color:var(--wls-ca-text-muted);">00:00</span>
                        </div>
                        <div id="opBannerDesc" style="font-size:0.8rem;color:var(--wls-ca-text-2);margin-top:2px;">{$wlsLang.op_bg_desc|default:'Processing in background. You can freely browse tabs while it completes.'|escape:'html'}</div>
                        <div id="opBannerWarning" style="display:none;font-size:0.78rem;color:var(--wls-ca-danger);margin-top:4px;"></div>
                    </div>
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <button type="button" class="wls-ca-btn wls-ca-btn-sm" id="opBannerCheckBtn" onclick="checkVMStatusFromAPI(true)">
                        <i class="fas fa-sync-alt"></i> {$wlsLang.op_check_now|default:'Check Status'|escape:'html'}
                    </button>
                    <button type="button" class="wls-ca-btn wls-ca-btn-sm" id="opBannerRefreshBtn" style="display:none;" onclick="window.location.reload()">
                        <i class="fas fa-redo"></i> {$wlsLang.op_refresh_page|default:'Refresh Page'|escape:'html'}
                    </button>
                </div>
            </div>
            <div class="wls-ca-op-progress" aria-hidden="true"><div class="wls-ca-op-progress-bar"></div></div>
        </div>

        <div class="wls-ca-shell">
            {* -------------------- A. EXECUTIVE SERVER HEADER (Decoupled actions bar when banner hidden) -------------------- *}
            {assign var="wlsShowBanner" value=(!isset($wlsUiConfig.visibility.show_header_banner) || !empty($wlsUiConfig.visibility.show_header_banner))}
            <header class="wls-ca-header{if !$wlsShowBanner} wls-ca-header-compact-only{/if}">
                {if $wlsShowBanner}
                <div class="wls-ca-header-top">
                    <div class="wls-ca-identity">
                        <div class="wls-ca-title-row">
                            <h1 id="server-hostname-display" class="wls-ca-ltr">{$vmInfo.label|default:$domain|default:$wlsLang.default_server_name|escape:'html'}</h1>
                            {if !isset($wlsCapabilities.can_hostname) || !empty($wlsCapabilities.can_hostname)}
                            <button type="button" class="wls-ca-icon-btn" onclick="openHostnameModal()" title="{$wlsLang.edit_hostname|default:'Edit Hostname'|escape:'html'}" aria-label="{$wlsLang.edit_hostname|default:'Edit Hostname'|escape:'html'}">
                                <i class="fas fa-pen"></i>
                            </button>
                            {/if}
                            <span class="wls-ca-status-pill vps-status-badge {if $vmInfo.vm_status == 'running'}running{elseif $vmInfo.vm_status == 'stopped'}stopped{else}pending{/if}" id="wlsStatusPill">
                                <span class="wls-ca-status-dot"></span>
                                <span id="wlsStatusLabel">
                                    {if $vmInfo.vm_status == 'running'}{$wlsLang.status_running|default:'Running'|escape:'html'}
                                    {elseif $vmInfo.vm_status == 'stopped'}{$wlsLang.status_stopped|default:'Stopped'|escape:'html'}
                                    {else}{$vmInfo.vm_status|default:'Unknown'|escape:'html'}{/if}
                                </span>
                            </span>
                        </div>
                        <div class="wls-ca-meta-row">
                            {if !empty($vmInfo.location_short)}
                            <span class="wls-ca-meta-chip">{$vmInfo.location_flag_svg nofilter} <span>{$vmInfo.location_short|escape:'html'}</span></span>
                            {/if}
                            {if !empty($vmInfo.ip_address)}
                            <span class="wls-ca-meta-chip wls-ca-mono wls-ca-ltr"><i class="fas fa-globe" style="opacity:0.75;"></i> {$vmInfo.ip_address|escape:'html'}</span>
                            {/if}
                            {if !empty($vmInfo.template)}
                            <span class="wls-ca-meta-chip"><i class="fas fa-compact-disc" style="opacity:0.75;"></i> {$vmInfo.template|escape:'html'}</span>
                            {/if}
                            {if (!isset($wlsUiConfig.visibility.show_uptime) || !empty($wlsUiConfig.visibility.show_uptime)) && !empty($vmInfo.uptime)}
                            <span class="wls-ca-meta-chip"><i class="far fa-clock" style="opacity:0.75;"></i> <bdi class="wls-ca-ltr" id="uptime-display">{$vmInfo.uptime|escape:'html'}</bdi></span>
                            {/if}
                        </div>
                    </div>

                    {* Utility Bar: Sync Data + Client Theme Toggle (NEVER inside tabs!) *}
                    <div class="wls-ca-header-utility">
                        {if !isset($wlsUiConfig.visibility.show_sync_button) || !empty($wlsUiConfig.visibility.show_sync_button)}
                        <button type="button" class="wls-ca-hbtn" id="sync-vm-btn" onclick="syncVMData()" title="{$wlsLang.last_sync|default:'Last Sync'|escape:'html'}: {$vmInfo.last_sync|default:'—'|escape:'html'}">
                            <i class="fas fa-sync-alt"></i>
                            <span>{$wlsLang.sync_data|default:'Sync'|escape:'html'}</span>
                        </button>
                        {/if}
                        {if !empty($wlsUiConfig.visibility.allow_client_theme_toggle)}
                        <button type="button" class="wls-ca-hbtn" id="wlsClientThemeToggleBtn" onclick="toggleWlsClientTheme()" title="{$wlsLang.toggle_theme_dark|default:'Dark'|escape:'html'} / {$wlsLang.toggle_theme_light|default:'Light'|escape:'html'}" aria-label="{$wlsLang.toggle_theme_dark|default:'Toggle Theme'|escape:'html'}">
                            <i class="fas fa-moon" id="wlsClientThemeIcon"></i>
                        </button>
                        {/if}
                    </div>
                </div>
                {/if}

                {* Power Controls + Billing/Upgrade Actions (always independent of banner identity visibility) *}
                <div class="wls-ca-header-actions">
                    {if !isset($wlsUiConfig.visibility.show_power_bar) || !empty($wlsUiConfig.visibility.show_power_bar)}
                    <div class="wls-ca-power-group" id="wlsPowerControlsGroup">
                        {if $vmInfo.vm_status == 'running'}
                            {if !isset($wlsCapabilities.can_console) || !empty($wlsCapabilities.can_console)}
                            <button type="button" id="wlsConsoleBtn" class="wls-ca-hbtn hbtn-console wls-power-ctl {if !empty($isVMLocked)}wls-ca-disabled{/if}" {if !empty($isVMLocked)}disabled aria-disabled="true"{/if} onclick="openConsole()">
                                <i class="fas fa-terminal"></i> {$wlsLang.console|default:'Console'|escape:'html'}
                            </button>
                            {/if}
                            <button type="button" class="wls-ca-hbtn wls-power-ctl {if !empty($isVMLocked)}wls-ca-disabled{/if}" {if !empty($isVMLocked)}disabled aria-disabled="true"{/if} onclick="vmAction('reboot')">
                                <i class="fas fa-redo"></i> {$wlsLang.reboot|default:'Reboot'|escape:'html'}
                            </button>
                            <button type="button" class="wls-ca-hbtn wls-power-ctl {if !empty($isVMLocked)}wls-ca-disabled{/if}" {if !empty($isVMLocked)}disabled aria-disabled="true"{/if} onclick="vmAction('shutdown')">
                                <i class="fas fa-power-off"></i> {$wlsLang.shutdown|default:'Shutdown'|escape:'html'}
                            </button>
                            <button type="button" class="wls-ca-hbtn hbtn-danger wls-power-ctl {if !empty($isVMLocked)}wls-ca-disabled{/if}" {if !empty($isVMLocked)}disabled aria-disabled="true"{/if} onclick="vmAction('stop')">
                                <i class="fas fa-stop"></i> {$wlsLang.power_off|default:'Force Stop'|escape:'html'}
                            </button>
                            {if !isset($wlsCapabilities.can_reset) || !empty($wlsCapabilities.can_reset)}
                            <button type="button" class="wls-ca-hbtn hbtn-danger wls-power-ctl {if !empty($isVMLocked)}wls-ca-disabled{/if}" {if !empty($isVMLocked)}disabled aria-disabled="true"{/if} onclick="vmAction('reset')">
                                <i class="fas fa-bolt"></i> {$wlsLang.hard_reset|default:'Hard Reset'|escape:'html'}
                            </button>
                            {/if}
                        {else}
                            <button type="button" class="wls-ca-hbtn hbtn-start wls-power-ctl {if !empty($isVMLocked)}wls-ca-disabled{/if}" {if !empty($isVMLocked)}disabled aria-disabled="true"{/if} onclick="vmAction('start')">
                                <i class="fas fa-play"></i> {$wlsLang.power_on|default:'Power On'|escape:'html'}
                            </button>
                            {if !isset($wlsCapabilities.can_console) || !empty($wlsCapabilities.can_console)}
                            <span class="wls-ca-disabled-wrap" title="{$wlsLang.console_requires_running|default:'Please power on the server before opening the console.'|escape:'html'}" onclick="notifyConsoleNeedsStart()" style="display:inline-flex;cursor:not-allowed;">
                                <button type="button" id="wlsConsoleBtn" class="wls-ca-hbtn hbtn-console wls-power-ctl wls-ca-disabled" disabled aria-disabled="true">
                                    <i class="fas fa-terminal"></i> {$wlsLang.console|default:'Console'|escape:'html'}
                                </button>
                            </span>
                            {/if}
                        {/if}
                    </div>
                    {/if}

                    <div class="wls-ca-billing-group">
                        {if !$wlsShowBanner}
                            {if !isset($wlsUiConfig.visibility.show_sync_button) || !empty($wlsUiConfig.visibility.show_sync_button)}
                            <button type="button" class="wls-ca-hbtn" id="sync-vm-btn" onclick="syncVMData()">
                                <i class="fas fa-sync-alt"></i> <span>{$wlsLang.sync_data|default:'Sync'|escape:'html'}</span>
                            </button>
                            {/if}
                            {if !empty($wlsUiConfig.visibility.allow_client_theme_toggle)}
                            <button type="button" class="wls-ca-hbtn" id="wlsClientThemeToggleBtn" onclick="toggleWlsClientTheme()" aria-label="{$wlsLang.toggle_theme|default:'Toggle Theme'|escape:'html'}">
                                <i class="fas fa-moon" id="wlsClientThemeIcon"></i>
                            </button>
                            {/if}
                        {/if}
                        {if !isset($wlsUiConfig.visibility.show_upgrade_buttons) || !empty($wlsUiConfig.visibility.show_upgrade_buttons)}
                            {if !empty($packagesupgrade)}
                            <a href="{$WEB_ROOT|default:''|escape:'html'}/upgrade.php?type=package&amp;id={$serviceid|escape:'url'}" class="wls-ca-hbtn">
                                <i class="fas fa-box-open"></i> {$wlsLang.upgrade_package|default:'Upgrade Package'|escape:'html'}
                            </a>
                            {/if}
                            {if !empty($configoptionsupgrade)}
                            <a href="{$WEB_ROOT|default:''|escape:'html'}/upgrade.php?type=configoptions&amp;id={$serviceid|escape:'url'}" class="wls-ca-hbtn">
                                <i class="fas fa-sliders-h"></i> {$wlsLang.upgrade_features|default:'Upgrade Resources'|escape:'html'}
                            </a>
                            {/if}
                        {/if}
                        {if !isset($wlsUiConfig.visibility.show_cancel_button) || !empty($wlsUiConfig.visibility.show_cancel_button)}
                            {if !empty($hasCancelRequest)}
                            <span class="wls-ca-hbtn wls-ca-disabled"><i class="fas fa-clock"></i> {$wlsLang.cancel_request_received|default:'Cancellation Pending'|escape:'html'}</span>
                            {else}
                            <a href="{$WEB_ROOT|default:''|escape:'html'}/clientarea.php?action=cancel&amp;id={$serviceid|escape:'url'}" class="wls-ca-hbtn hbtn-danger">
                                <i class="fas fa-times-circle"></i> {$wlsLang.cancel_request|default:'Cancel'|escape:'html'}
                            </a>
                            {/if}
                        {/if}
                    </div>
                </div>
            </header>

            {* -------------------- B. UNIFIED NAVIGATION (Sidebar / Topbar / Compact) -------------------- *}
            <nav class="wls-ca-nav" role="tablist" aria-label="{$wlsLang.server_sections|default:'Server Sections'|escape:'html'}">
                <div class="wls-ca-nav-top" role="presentation">
                    <span class="wls-ca-nav-brand-txt">{$productName|default:$wlsLang.default_server_name|escape:'html'}</span>
                    <button type="button" class="wls-ca-copy-btn" onclick="toggleWlsSidebarRail()" title="{$wlsLang.toggle_sidebar|default:'Toggle Sidebar'|escape:'html'}" aria-label="{$wlsLang.toggle_sidebar|default:'Toggle Sidebar'|escape:'html'}" style="padding:3px 7px;">
                        <i class="fas fa-bars"></i>
                    </button>
                </div>

                <div class="wls-ca-nav-group">
                    <span class="wls-ca-nav-group-title">{$wlsLang.nav_group_compute|default:'Compute'|escape:'html'}</span>
                    <button type="button" class="wls-ca-tab active" data-tab="overview" role="tab" aria-selected="true" aria-controls="tab-overview">
                        <i class="fas fa-th-large"></i>
                        <span class="wls-ca-nav-label">{$wlsLang.tab_overview|default:'Overview'|escape:'html'}</span>
                    </button>
                    {if !isset($wlsCapabilities.can_metrics) || !empty($wlsCapabilities.can_metrics)}
                    <button type="button" class="wls-ca-tab" data-tab="performance" role="tab" aria-selected="false" aria-controls="tab-performance">
                        <i class="fas fa-chart-area"></i>
                        <span class="wls-ca-nav-label">{$wlsLang.tab_performance|default:'Performance'|escape:'html'}</span>
                    </button>
                    {/if}
                    {if !isset($wlsCapabilities.can_snapshots) || !empty($wlsCapabilities.can_snapshots)}
                    <button type="button" class="wls-ca-tab" data-tab="snapshots" role="tab" aria-selected="false" aria-controls="tab-snapshots">
                        <i class="fas fa-camera"></i>
                        <span class="wls-ca-nav-label">{$wlsLang.tab_snapshots|default:'Snapshots'|escape:'html'}</span>
                    </button>
                    {/if}
                    {if !isset($wlsCapabilities.can_backups) || !empty($wlsCapabilities.can_backups)}
                    <button type="button" class="wls-ca-tab" data-tab="backups" role="tab" aria-selected="false" aria-controls="tab-backups">
                        <i class="fas fa-archive"></i>
                        <span class="wls-ca-nav-label">{$wlsLang.tab_backups|default:'Backups'|escape:'html'}</span>
                    </button>
                    {/if}
                    {if !isset($wlsCapabilities.can_firewall) || !empty($wlsCapabilities.can_firewall)}
                    <button type="button" class="wls-ca-tab" data-tab="firewall" role="tab" aria-selected="false" aria-controls="tab-firewall">
                        <i class="fas fa-shield-alt"></i>
                        <span class="wls-ca-nav-label">{$wlsLang.tab_firewall|default:'Firewall'|escape:'html'}</span>
                    </button>
                    {/if}
                </div>

                <div class="wls-ca-nav-group">
                    <span class="wls-ca-nav-group-title">{$wlsLang.nav_group_infra|default:'Infrastructure'|escape:'html'}</span>
                    <button type="button" class="wls-ca-tab" data-tab="network" role="tab" aria-selected="false" aria-controls="tab-network">
                        <i class="fas fa-network-wired"></i>
                        <span class="wls-ca-nav-label">{$wlsLang.tab_network|default:'Network'|escape:'html'}</span>
                    </button>
                    <button type="button" class="wls-ca-tab" data-tab="storage" role="tab" aria-selected="false" aria-controls="tab-storage">
                        <i class="fas fa-hdd"></i>
                        <span class="wls-ca-nav-label">{$wlsLang.tab_storage|default:'Storage'|escape:'html'}</span>
                    </button>
                    {if !isset($wlsCapabilities.can_rebuild) || !empty($wlsCapabilities.can_rebuild)}
                    <button type="button" class="wls-ca-tab" data-tab="rebuild" role="tab" aria-selected="false" aria-controls="tab-rebuild">
                        <i class="fas fa-compact-disc"></i>
                        <span class="wls-ca-nav-label">{$wlsLang.tab_rebuild|default:'Reinstall OS'|escape:'html'}</span>
                    </button>
                    {/if}
                    <button type="button" class="wls-ca-tab" data-tab="settings" role="tab" aria-selected="false" aria-controls="tab-settings">
                        <i class="fas fa-cog"></i>
                        <span class="wls-ca-nav-label">{$wlsLang.tab_settings|default:'Settings'|escape:'html'}</span>
                    </button>
                </div>
            </nav>

            {* -------------------- C. WORKSPACE CANVAS (ALL 9 TABS) -------------------- *}
            <main class="wls-ca-main">

                {* ========== TAB 1: OVERVIEW ========== *}
                <section class="wls-ca-pane active" id="tab-overview" role="tabpanel">
                    <div class="wls-ca-overview-grid">
                        <div style="display:flex;flex-direction:column;gap:var(--wls-ca-gap);">
                            {* 3 Allocated Resource Spec Cards (clean full badge, never misleading static %) *}
                            {if !isset($wlsUiConfig.visibility.show_resource_rings) || !empty($wlsUiConfig.visibility.show_resource_rings)}
                            <div class="wls-ca-rings-grid">
                                <div class="wls-ca-ring-card">
                                    <div style="width:52px;height:52px;border-radius:14px;background:var(--wls-ca-accent-soft);border:1px solid var(--wls-ca-accent-border);color:var(--wls-ca-accent-text);display:flex;align-items:center;justify-content:center;font-size:1.3rem;flex-shrink:0;" aria-hidden="true">
                                        <i class="fas fa-microchip"></i>
                                    </div>
                                    <div>
                                        <div class="wls-ca-ring-val wls-ca-tabular"><bdi class="wls-ca-ltr">{$vmInfo.cores|default:'—'|escape:'html'} vCPU</bdi></div>
                                        <div class="wls-ca-ring-lbl">{$wlsLang.cpu_cores|default:'CPU Cores'|escape:'html'}</div>
                                    </div>
                                </div>
                                <div class="wls-ca-ring-card">
                                    <div style="width:52px;height:52px;border-radius:14px;background:var(--wls-ca-success-soft);border:1px solid var(--wls-ca-success-border);color:var(--wls-ca-success);display:flex;align-items:center;justify-content:center;font-size:1.3rem;flex-shrink:0;" aria-hidden="true">
                                        <i class="fas fa-memory"></i>
                                    </div>
                                    <div>
                                        <div class="wls-ca-ring-val wls-ca-tabular"><bdi class="wls-ca-ltr">{$vmInfo.memory_gb|default:$vmInfo.memory|default:'—'|escape:'html'} GB</bdi></div>
                                        <div class="wls-ca-ring-lbl">{$wlsLang.memory|default:'Memory'|escape:'html'}</div>
                                    </div>
                                </div>
                                <div class="wls-ca-ring-card">
                                    <div style="width:52px;height:52px;border-radius:14px;background:var(--wls-ca-info-soft);border:1px solid var(--wls-ca-info-border);color:var(--wls-ca-info);display:flex;align-items:center;justify-content:center;font-size:1.3rem;flex-shrink:0;" aria-hidden="true">
                                        <i class="fas fa-hdd"></i>
                                    </div>
                                    <div>
                                        <div class="wls-ca-ring-val wls-ca-tabular"><bdi class="wls-ca-ltr">{$vmInfo.disk|default:'—'|escape:'html'} GB</bdi></div>
                                        <div class="wls-ca-ring-lbl">{$wlsLang.nvme_ssd|default:'NVMe SSD'|escape:'html'}</div>
                                    </div>
                                </div>
                            </div>
                            {/if}

                            {* Quick IP & Status Row *}
                            <div class="wls-ca-stats-3">
                                <div class="wls-ca-stat-tile">
                                    <div style="min-width:0;">
                                        <div class="wls-ca-stat-k">{$wlsLang.ip_address|default:'IP Address'|escape:'html'} (IPv4)</div>
                                        <div class="wls-ca-stat-v wls-ca-mono wls-ca-ltr">{$vmInfo.ip_address|default:'—'|escape:'html'}</div>
                                    </div>
                                    {if !empty($vmInfo.ip_address)}
                                    <button type="button" class="wls-ca-copy-btn" data-copy="{$vmInfo.ip_address|escape:'html'}" title="{$wlsLang.copy_ip|default:'Copy IP'|escape:'html'}"><i class="far fa-copy"></i></button>
                                    {/if}
                                </div>
                                <div class="wls-ca-stat-tile">
                                    <div style="min-width:0;">
                                        <div class="wls-ca-stat-k">{$wlsLang.ip_address|default:'IP Address'|escape:'html'} (IPv6)</div>
                                        <div class="wls-ca-stat-v wls-ca-mono wls-ca-ltr" style="font-size:0.8rem;">{$vmInfo.ipv6|default:'—'|escape:'html'}</div>
                                    </div>
                                    {if !empty($vmInfo.ipv6)}
                                    <button type="button" class="wls-ca-copy-btn" data-copy="{$vmInfo.ipv6|escape:'html'}" title="{$wlsLang.copy_ip|default:'Copy IP'|escape:'html'}"><i class="far fa-copy"></i></button>
                                    {/if}
                                </div>
                                <div class="wls-ca-stat-tile">
                                    <div>
                                        <div class="wls-ca-stat-k">{$wlsLang.status|default:'Status'|escape:'html'}</div>
                                        <div id="wlsOverviewStatusVal" class="wls-ca-stat-v" style="color:{if $vmInfo.vm_status == 'running'}var(--wls-ca-success){elseif $vmInfo.vm_status == 'stopped'}var(--wls-ca-danger){else}var(--wls-ca-warning){/if};">
                                            {if $vmInfo.vm_status == 'running'}{$wlsLang.online_label|default:'Online'|escape:'html'}
                                            {elseif $vmInfo.vm_status == 'stopped'}{$wlsLang.offline_label|default:'Offline'|escape:'html'}
                                            {else}{$vmInfo.vm_status|default:'—'|escape:'html'}{/if}
                                        </div>
                                    </div>
                                    <i id="wlsOverviewStatusIcon" class="fas {if $vmInfo.vm_status == 'running'}fa-check-circle{else}fa-power-off{/if}" style="font-size:1.25rem;color:{if $vmInfo.vm_status == 'running'}var(--wls-ca-success){elseif $vmInfo.vm_status == 'stopped'}var(--wls-ca-danger){else}var(--wls-ca-text-muted){/if};"></i>
                                </div>
                            </div>

                            {* Bandwidth Transfer Row *}
                            {if (!isset($wlsUiConfig.visibility.show_bandwidth_stats) || !empty($wlsUiConfig.visibility.show_bandwidth_stats)) && !empty($vmInfo.has_bandwidth)}
                            <div class="wls-ca-stats-3">
                                <div class="wls-ca-stat-tile">
                                    <div>
                                        <div class="wls-ca-stat-k">{$wlsLang.bandwidth_in|default:'Inbound Traffic'|escape:'html'}</div>
                                        <div class="wls-ca-stat-v wls-ca-tabular"><bdi class="wls-ca-ltr">{$vmInfo.bandwidth_in|default:'0 B'|escape:'html'}</bdi></div>
                                    </div>
                                    <i class="fas fa-arrow-down" style="color:var(--wls-ca-info);"></i>
                                </div>
                                <div class="wls-ca-stat-tile">
                                    <div>
                                        <div class="wls-ca-stat-k">{$wlsLang.bandwidth_out|default:'Outbound Traffic'|escape:'html'}</div>
                                        <div class="wls-ca-stat-v wls-ca-tabular"><bdi class="wls-ca-ltr">{$vmInfo.bandwidth_out|default:'0 B'|escape:'html'}</bdi></div>
                                    </div>
                                    <i class="fas fa-arrow-up" style="color:var(--wls-ca-warning);"></i>
                                </div>
                                <div class="wls-ca-stat-tile">
                                    <div>
                                        <div class="wls-ca-stat-k">{$wlsLang.bandwidth_total|default:'Total Traffic'|escape:'html'}</div>
                                        <div class="wls-ca-stat-v wls-ca-tabular" style="color:var(--wls-ca-accent-text);"><bdi class="wls-ca-ltr">{$vmInfo.bandwidth_total|default:'0 B'|escape:'html'}</bdi></div>
                                    </div>
                                    <i class="fas fa-exchange-alt" style="color:var(--wls-ca-accent);"></i>
                                </div>
                            </div>
                            {/if}

                            {* OS Banner Card *}
                            {if !isset($wlsUiConfig.visibility.show_os_banner) || !empty($wlsUiConfig.visibility.show_os_banner)}
                            <div class="wls-ca-card" style="display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;margin-bottom:0;">
                                <div class="wls-ca-card-title-wrap">
                                    <div class="wls-ca-card-icon"><i class="fas fa-compact-disc"></i></div>
                                    <div>
                                        <div style="font-size:0.74rem;font-weight:700;text-transform:uppercase;color:var(--wls-ca-text-muted);">{$wlsLang.os_template|default:'Operating System'|escape:'html'}</div>
                                        <div style="font-size:0.98rem;font-weight:700;color:var(--wls-ca-text);">{$vmInfo.template|default:'Linux'|escape:'html'}</div>
                                    </div>
                                </div>
                                {if !isset($wlsCapabilities.can_rebuild) || !empty($wlsCapabilities.can_rebuild)}
                                <button type="button" class="wls-ca-btn wls-ca-btn-accent-soft wls-ca-btn-sm" onclick="switchWlsTab('rebuild')">
                                    <i class="fas fa-compact-disc"></i> {$wlsLang.rebuild|default:'Reinstall OS'|escape:'html'}
                                </button>
                                {/if}
                            </div>
                            {/if}
                        </div>

                        {* Right / Bottom Column: Dark Terminal Access Credentials Card *}
                        {if !isset($wlsUiConfig.visibility.show_access_card) || !empty($wlsUiConfig.visibility.show_access_card)}
                        <div class="wls-ca-term-card">
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:14px;">
                                <div style="display:flex;align-items:center;gap:9px;">
                                    <i class="fas fa-terminal" style="color:var(--wls-ca-term-code);"></i>
                                    <strong style="font-size:0.95rem;">{$wlsLang.access_credentials|default:'Access Credentials'|escape:'html'}</strong>
                                </div>
                                <span class="wls-ca-badge" style="background:rgba(52,211,153,0.14);color:#34d399;border:1px solid rgba(52,211,153,0.3);">{if !empty($vmInfo.is_windows)}RDP{else}SSH{/if}</span>
                            </div>

                            <div class="wls-ca-term-grid">
                                <div class="wls-ca-term-box">
                                    <div>
                                        <div style="font-size:0.7rem;color:#94a3b8;text-transform:uppercase;">{$wlsLang.username|default:'Username'|escape:'html'}</div>
                                        <div class="wls-ca-mono wls-ca-ltr" style="font-weight:700;margin-top:2px;">{if !empty($vmInfo.username)}{$vmInfo.username|escape:'html'}{elseif !empty($vmInfo.is_windows)}Administrator{else}root{/if}</div>
                                    </div>
                                    <button type="button" class="wls-ca-copy-btn" data-copy="{if !empty($vmInfo.username)}{$vmInfo.username|escape:'html'}{elseif !empty($vmInfo.is_windows)}Administrator{else}root{/if}" title="{$wlsLang.copy_action|default:'Copy'|escape:'html'}"><i class="far fa-copy"></i></button>
                                </div>

                                <div class="wls-ca-term-box">
                                    <div style="min-width:0;">
                                        <div style="font-size:0.7rem;color:#94a3b8;text-transform:uppercase;">{$wlsLang.password|default:'Password'|escape:'html'}</div>
                                        <div class="wls-ca-mono wls-ca-ltr" style="font-weight:700;margin-top:2px;">
                                            {if !empty($vmInfo.password)}
                                            <span id="password-hidden-new">••••••••••••</span>
                                            <span id="password-visible-new" style="display:none;word-break:break-all;">{$vmInfo.password|escape:'html'}</span>
                                            {else}
                                            <span style="opacity:0.6;">—</span>
                                            {/if}
                                        </div>
                                    </div>
                                    {if !empty($vmInfo.password)}
                                    <div style="display:flex;gap:5px;flex-shrink:0;">
                                        <button type="button" class="wls-ca-copy-btn" onclick="toggleWlsPassword()" title="{$wlsLang.password|default:'Password'|escape:'html'}"><i class="far fa-eye" id="password-icon-new"></i></button>
                                        <button type="button" class="wls-ca-copy-btn" data-copy="{$vmInfo.password|escape:'html'}" title="{$wlsLang.copy_action|default:'Copy'|escape:'html'}"><i class="far fa-copy"></i></button>
                                    </div>
                                    {/if}
                                </div>
                            </div>

                            {if !empty($vmInfo.ip_address)}
                            <div class="wls-ca-term-cmd">
                                {if !empty($vmInfo.is_windows)}
                                    <span class="wls-ca-ltr">mstsc /v:{$vmInfo.ip_address|escape:'html'}</span>
                                    <button type="button" class="wls-ca-copy-btn" data-copy="mstsc /v:{$vmInfo.ip_address|escape:'html'}" title="{$wlsLang.copy_rdp_cmd|default:'Copy RDP Command'|escape:'html'}"><i class="far fa-copy"></i></button>
                                {else}
                                    <span class="wls-ca-ltr">$ ssh {$vmInfo.username|default:'root'|escape:'html'}@{$vmInfo.ip_address|escape:'html'}</span>
                                    <button type="button" class="wls-ca-copy-btn" data-copy="ssh {$vmInfo.username|default:'root'|escape:'html'}@{$vmInfo.ip_address|escape:'html'}" title="{$wlsLang.copy_ssh_cmd|default:'Copy SSH Command'|escape:'html'}"><i class="far fa-copy"></i></button>
                                {/if}
                            </div>
                            {/if}
                        </div>
                        {/if}
                    </div>
                </section>

                {* ========== TAB 2: PERFORMANCE GRAPHS ========== *}
                {if !isset($wlsCapabilities.can_metrics) || !empty($wlsCapabilities.can_metrics)}
                <section class="wls-ca-pane" id="tab-performance" role="tabpanel">
                    <div class="wls-ca-card" style="margin-bottom:var(--wls-ca-gap);">
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;">
                            <div class="wls-ca-card-title-wrap">
                                <div class="wls-ca-card-icon"><i class="fas fa-chart-area"></i></div>
                                <div>
                                    <h3 class="wls-ca-card-title">{$wlsLang.metrics_title|default:'Live Server Performance'|escape:'html'}</h3>
                                    <p class="wls-ca-card-sub">{$wlsLang.metrics_subtitle|default:'Real-time CPU, memory, network traffic, and disk I/O graphs'|escape:'html'}</p>
                                </div>
                            </div>
                            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                <div class="wls-tf-pills" id="wlsClientTfPills">
                                    <button type="button" class="wls-tf-pill active" data-tf="hour" onclick="setClientMetricsTf('hour')">{$wlsLang.metrics_tf_hour|default:'1 Hour'|escape:'html'}</button>
                                    <button type="button" class="wls-tf-pill" data-tf="day" onclick="setClientMetricsTf('day')">{$wlsLang.metrics_tf_day|default:'24 Hours'|escape:'html'}</button>
                                    <button type="button" class="wls-tf-pill" data-tf="week" onclick="setClientMetricsTf('week')">{$wlsLang.metrics_tf_week|default:'7 Days'|escape:'html'}</button>
                                    <button type="button" class="wls-tf-pill" data-tf="month" onclick="setClientMetricsTf('month')">{$wlsLang.metrics_tf_month|default:'30 Days'|escape:'html'}</button>
                                    <button type="button" class="wls-tf-pill" data-tf="year" onclick="setClientMetricsTf('year')">{$wlsLang.metrics_tf_year|default:'1 Year'|escape:'html'}</button>
                                </div>
                                <div class="wls-tf-pills" id="wlsClientCfPills">
                                    <button type="button" class="wls-tf-pill active" data-cf="AVERAGE" onclick="setClientMetricsCf('AVERAGE')">{$wlsLang.metrics_cf_avg|default:'Average'|escape:'html'}</button>
                                    <button type="button" class="wls-tf-pill" data-cf="MAX" onclick="setClientMetricsCf('MAX')">{$wlsLang.metrics_cf_max|default:'Peak'|escape:'html'}</button>
                                </div>
                                <label class="wls-ca-btn wls-ca-btn-sm" style="margin:0;">
                                    <input type="checkbox" id="wlsMetricsAutoCb" onchange="toggleClientMetricsAuto(this.checked)" style="margin:0;">
                                    <span>{$wlsLang.metrics_auto_refresh|default:'Auto 30s'|escape:'html'}</span>
                                </label>
                                <button type="button" class="wls-ca-btn wls-ca-btn-sm" id="wlsClientMetricsRefreshBtn" onclick="loadClientVMMetrics(true)">
                                    <i class="fas fa-sync-alt"></i> {$wlsLang.metrics_refresh|default:'Refresh'|escape:'html'}
                                </button>
                            </div>
                        </div>
                    </div>
                    <div id="wlsClientMetricsRoot">
                        <div class="wls-ca-card" style="text-align:center;padding:52px 20px;color:var(--wls-ca-text-muted);">
                            <i class="fas fa-spinner fa-spin" style="font-size:1.7rem;color:var(--wls-ca-accent);"></i>
                        </div>
                    </div>
                </section>
                {/if}

                {* ========== TAB 3: SNAPSHOTS ========== *}
                {if !isset($wlsCapabilities.can_snapshots) || !empty($wlsCapabilities.can_snapshots)}
                <section class="wls-ca-pane" id="tab-snapshots" role="tabpanel">
                    <div class="wls-ca-card">
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;margin-bottom:14px;">
                            <div class="wls-ca-card-title-wrap">
                                <div class="wls-ca-card-icon"><i class="fas fa-camera"></i></div>
                                <div>
                                    <h3 class="wls-ca-card-title">{$wlsLang.snap_title|default:'Server Snapshots'|escape:'html'}</h3>
                                    <p class="wls-ca-card-sub">{$wlsLang.snap_subtitle|default:'Create instant restore points before updates or configuration changes'|escape:'html'}</p>
                                </div>
                            </div>
                            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                <button type="button" class="wls-ca-btn wls-ca-btn-sm" id="wlsClientSnapRefreshBtn" onclick="loadClientSnapshots(true)">
                                    <i class="fas fa-sync-alt"></i> {$wlsLang.snap_refresh|default:'Refresh'|escape:'html'}
                                </button>
                                {if !empty($configoptionsupgrade)}
                                <a href="{$WEB_ROOT|default:''|escape:'html'}/upgrade.php?type=configoptions&amp;id={$serviceid|escape:'url'}" class="wls-ca-btn wls-ca-btn-accent-soft wls-ca-btn-sm" id="wlsClientSnapUpgradeBtn" style="display:none;">
                                    <i class="fas fa-arrow-circle-up"></i> {$wlsLang.snap_upgrade_quota|default:'Upgrade Quota'|escape:'html'}
                                </a>
                                {/if}
                                <button type="button" class="wls-ca-btn wls-ca-btn-primary wls-ca-btn-sm" id="wlsClientSnapCreateBtn" onclick="openCreateSnapModal()" style="display:none;">
                                    <i class="fas fa-plus"></i> {$wlsLang.snap_create_btn|default:'Create Snapshot'|escape:'html'}
                                </button>
                            </div>
                        </div>

                        <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;padding-top:12px;border-top:1px solid var(--wls-ca-border);">
                            <span style="font-size:0.83rem;font-weight:700;color:var(--wls-ca-text);" id="wlsSnapQuotaText">—</span>
                            <div class="wls-ca-quota-track"><div class="wls-ca-quota-fill" id="wlsSnapQuotaFill" style="width:0%;"></div></div>
                            <span class="wls-ca-badge wls-ca-badge-neutral wls-ca-tabular" id="wlsSnapRemainingText">—</span>
                        </div>
                    </div>

                    <div id="wlsSnapTaskBanner" class="wls-ca-banner sev-info" style="display:none;margin-bottom:var(--wls-ca-gap);">
                        <i class="fas fa-spinner fa-spin" style="margin-top:2px;"></i>
                        <span>{$wlsLang.snap_task_running|default:'Snapshot operation is running in the background...'|escape:'html'}</span>
                    </div>
                    <div id="wlsSnapRestoredBanner" class="wls-ca-banner sev-warning" style="display:none;margin-bottom:var(--wls-ca-gap);align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
                        <div style="display:flex;align-items:flex-start;gap:10px;">
                            <i class="fas fa-power-off" style="margin-top:2px;"></i>
                            <span>{$wlsLang.snap_restore_done_stopped|default:'Snapshot restored. Your server is currently stopped — click Power On to start it.'|escape:'html'}</span>
                        </div>
                        <button type="button" class="wls-ca-btn wls-ca-btn-primary wls-ca-btn-sm" onclick="vmAction('start')">
                            <i class="fas fa-play"></i> {$wlsLang.power_on|default:'Power On'|escape:'html'}
                        </button>
                    </div>
                    <div id="wlsSnapPermBanner" class="wls-ca-banner sev-warning" style="display:none;margin-bottom:var(--wls-ca-gap);">
                        <i class="fas fa-shield-alt" style="margin-top:2px;"></i>
                        <span>{$wlsLang.snap_perm_restricted|default:'Snapshot creation is not enabled for this server yet.'|escape:'html'}</span>
                    </div>
                    <div id="wlsSnapQuotaBanner" class="wls-ca-banner sev-warning" style="display:none;margin-bottom:var(--wls-ca-gap);">
                        <i class="fas fa-info-circle" style="margin-top:2px;"></i>
                        <span>{$wlsLang.snap_quota_full|default:'Snapshot quota reached.'|escape:'html'}</span>
                    </div>

                    <div id="wlsClientSnapshotsRoot">
                        <div class="wls-ca-card" style="text-align:center;padding:48px 20px;color:var(--wls-ca-text-muted);">
                            <i class="fas fa-spinner fa-spin" style="font-size:1.6rem;color:var(--wls-ca-accent);"></i>
                        </div>
                    </div>
                </section>
                {/if}

                {* ========== TAB 3A-2: BACKUPS ========== *}
                {if !isset($wlsCapabilities.can_backups) || !empty($wlsCapabilities.can_backups)}
                <section class="wls-ca-pane" id="tab-backups" role="tabpanel">
                    <div class="wls-ca-card" style="margin-bottom:var(--wls-ca-gap);">
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;margin-bottom:14px;">
                            <div class="wls-ca-card-title-wrap">
                                <div class="wls-ca-card-icon"><i class="fas fa-archive"></i></div>
                                <div>
                                    <h3 class="wls-ca-card-title">{$wlsLang.bkp_title|default:'Server Backups'|escape:'html'}</h3>
                                    <p class="wls-ca-card-sub">{$wlsLang.bkp_subtitle|default:'Full off-disk server backups stored independently from your primary NVMe drive'|escape:'html'}</p>
                                </div>
                            </div>
                            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                <button type="button" class="wls-ca-btn wls-ca-btn-sm" id="wlsClientBkpRefreshBtn" onclick="loadClientBackups(true)">
                                    <i class="fas fa-sync-alt"></i> {$wlsLang.snap_refresh|default:'Refresh'|escape:'html'}
                                </button>
                                {if !empty($configoptionsupgrade)}
                                <a href="{$WEB_ROOT|default:''|escape:'html'}/upgrade.php?type=configoptions&amp;id={$serviceid|escape:'url'}" class="wls-ca-btn wls-ca-btn-accent-soft wls-ca-btn-sm" id="wlsClientBkpUpgradeBtn" style="display:none;">
                                    <i class="fas fa-arrow-up"></i> {$wlsLang.bkp_upgrade_quota|default:'Upgrade Backup Quota'|escape:'html'}
                                </a>
                                {/if}
                                <button type="button" class="wls-ca-btn wls-ca-btn-primary wls-ca-btn-sm" id="wlsClientBkpCreateBtn" onclick="openCreateBackupModal()" style="display:none;">
                                    <i class="fas fa-plus"></i> {$wlsLang.bkp_create_btn|default:'Create Backup'|escape:'html'}
                                </button>
                            </div>
                        </div>

                        <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;padding-top:12px;border-top:1px solid var(--wls-ca-border);">
                            <span style="font-size:0.83rem;font-weight:700;color:var(--wls-ca-text);" id="wlsBkpQuotaText">—</span>
                            <div class="wls-ca-quota-track"><div class="wls-ca-quota-fill" id="wlsBkpQuotaFill" style="width:0%;"></div></div>
                            <span class="wls-ca-badge wls-ca-badge-neutral wls-ca-tabular" id="wlsBkpRemainingText">—</span>
                        </div>
                    </div>

                    <div id="wlsBkpTaskBanner" class="wls-ca-banner sev-info" style="display:none;margin-bottom:var(--wls-ca-gap);">
                        <i class="fas fa-spinner fa-spin" style="margin-top:2px;"></i>
                        <span>{$wlsLang.bkp_task_running|default:'Backup operation is running in the background...'|escape:'html'}</span>
                    </div>
                    <div id="wlsBkpRestoredBanner" class="wls-ca-banner sev-warning" style="display:none;margin-bottom:var(--wls-ca-gap);align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
                        <div style="display:flex;align-items:flex-start;gap:10px;">
                            <i class="fas fa-power-off" style="margin-top:2px;"></i>
                            <span>{$wlsLang.bkp_restore_done_stopped|default:'Backup restored. Your server is currently stopped — click Power On to start it.'|escape:'html'}</span>
                        </div>
                        <button type="button" class="wls-ca-btn wls-ca-btn-primary wls-ca-btn-sm" onclick="vmAction('start')">
                            <i class="fas fa-play"></i> {$wlsLang.power_on|default:'Power On'|escape:'html'}
                        </button>
                    </div>
                    <div id="wlsBkpNoQuotaBanner" class="wls-ca-banner sev-info" style="display:none;margin-bottom:var(--wls-ca-gap);">
                        <i class="fas fa-info-circle" style="margin-top:2px;"></i>
                        <span>{$wlsLang.bkp_no_quota|default:'Your current plan has 0 backup slots. Upgrade your resources to add backup slots.'|escape:'html'}</span>
                    </div>
                    <div id="wlsBkpPermBanner" class="wls-ca-banner sev-warning" style="display:none;margin-bottom:var(--wls-ca-gap);">
                        <i class="fas fa-shield-alt" style="margin-top:2px;"></i>
                        <span>{$wlsLang.bkp_perm_restricted|default:'Backup storage is not yet provisioned for this server. Please contact support if you have purchased backup slots.'|escape:'html'}</span>
                    </div>
                    <div id="wlsBkpQuotaBanner" class="wls-ca-banner sev-warning" style="display:none;margin-bottom:var(--wls-ca-gap);">
                        <i class="fas fa-info-circle" style="margin-top:2px;"></i>
                        <span>{$wlsLang.bkp_quota_full|default:'Backup quota reached. Delete an existing backup or upgrade your quota.'|escape:'html'}</span>
                    </div>

                    <div id="wlsClientBackupsRoot">
                        <div class="wls-ca-card" style="text-align:center;padding:48px 20px;color:var(--wls-ca-text-muted);">
                            <i class="fas fa-spinner fa-spin" style="font-size:1.6rem;color:var(--wls-ca-accent);"></i>
                        </div>
                    </div>
                </section>
                {/if}

                {* ========== TAB 3B: CLOUD FIREWALL ========== *}
                {if !isset($wlsCapabilities.can_firewall) || !empty($wlsCapabilities.can_firewall)}
                <section class="wls-ca-pane" id="tab-firewall" role="tabpanel">
                    <div class="wls-ca-card" style="margin-bottom:var(--wls-ca-gap);">
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;">
                            <div class="wls-ca-card-title-wrap">
                                <div class="wls-ca-card-icon"><i class="fas fa-shield-alt"></i></div>
                                <div>
                                    <h3 class="wls-ca-card-title">{$wlsLang.fw_title|default:'Cloud Firewall'|escape:'html'}</h3>
                                    <p class="wls-ca-card-sub">{$wlsLang.fw_subtitle|default:'Protect your server at network edge with inbound IPv4/IPv6 allow rules'|escape:'html'}</p>
                                </div>
                            </div>
                            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                <button type="button" class="wls-ca-btn wls-ca-btn-sm" id="wlsClientFwRefreshBtn" onclick="loadClientFirewall(true)">
                                    <i class="fas fa-sync-alt"></i> {$wlsLang.snap_refresh|default:'Refresh'|escape:'html'}
                                </button>
                                <button type="button" class="wls-ca-btn wls-ca-btn-primary wls-ca-btn-sm" id="wlsClientFwAddRuleBtn" onclick="openClientFwRuleModal()" style="display:none;">
                                    <i class="fas fa-plus"></i> {$wlsLang.fw_add_rule|default:'Add Rule'|escape:'html'}
                                </button>
                                <button type="button" class="wls-ca-btn wls-ca-btn-accent-soft wls-ca-btn-sm" id="wlsClientFwReapplyBtn" onclick="reapplyClientFirewall()" style="display:none;">
                                    <i class="fas fa-redo"></i> {$wlsLang.fw_reapply|default:'Reapply'|escape:'html'}
                                </button>
                                <button type="button" class="wls-ca-btn wls-ca-btn-danger-soft wls-ca-btn-sm" id="wlsClientFwDisableBtn" onclick="disableClientFirewall()" style="display:none;">
                                    <i class="fas fa-power-off"></i> {$wlsLang.fw_disable|default:'Disable'|escape:'html'}
                                </button>
                            </div>
                        </div>
                    </div>

                    <div id="wlsClientFwRoot">
                        <div class="wls-ca-card" style="text-align:center;padding:48px 20px;color:var(--wls-ca-text-muted);">
                            <i class="fas fa-spinner fa-spin" style="font-size:1.6rem;color:var(--wls-ca-accent);"></i>
                        </div>
                    </div>
                </section>
                {/if}

                {* ========== TAB 4: NETWORK & rDNS ========== *}
                <section class="wls-ca-pane" id="tab-network" role="tabpanel">
                    <div class="wls-ca-card">
                        <div class="wls-ca-card-head">
                            <div class="wls-ca-card-title-wrap">
                                <div class="wls-ca-card-icon"><i class="fas fa-network-wired"></i></div>
                                <div>
                                    <h3 class="wls-ca-card-title">{$wlsLang.network_interfaces|default:'Network Interfaces'|escape:'html'}</h3>
                                </div>
                            </div>
                            {if !isset($wlsCapabilities.can_interfaces) || !empty($wlsCapabilities.can_interfaces)}
                            <button type="button" class="wls-ca-btn wls-ca-btn-primary wls-ca-btn-sm" onclick="openAddNetworkModal()">
                                <i class="fas fa-plus"></i> {$wlsLang.add_interface|default:'Add Interface'|escape:'html'}
                            </button>
                            {/if}
                        </div>

                        <div id="network-interfaces-list">
                            {if !empty($vmInfo.interfaces)}
                                {foreach from=$vmInfo.interfaces item=iface key=ifaceKey}
                                <div class="wls-ca-list-item">
                                    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:10px;">
                                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                            <strong class="wls-ca-mono wls-ca-ltr">{$iface.name|default:$ifaceKey|escape:'html'}</strong>
                                            {if $iface.name == 'net0' || $ifaceKey == 'net0'}
                                                <span class="wls-ca-badge wls-ca-badge-accent">{$wlsLang.primary_badge|default:'Primary'|escape:'html'}</span>
                                            {/if}
                                            {if !empty($iface.model)}<span class="wls-ca-badge wls-ca-badge-neutral">{$iface.model|escape:'html'}</span>{/if}
                                            {if !empty($iface.mac)}<span class="wls-ca-mono wls-ca-ltr" style="font-size:0.75rem;color:var(--wls-ca-text-muted);">{$iface.mac|escape:'html'}</span>{/if}
                                        </div>
                                        {if ($iface.name != 'net0' && $ifaceKey != 'net0') && (!isset($wlsCapabilities.can_interfaces) || !empty($wlsCapabilities.can_interfaces))}
                                        <button type="button" class="wls-ca-btn wls-ca-btn-danger-soft wls-ca-btn-sm" data-del-iface="{$iface.name|default:$ifaceKey|escape:'html'}">
                                            <i class="fas fa-trash-alt"></i> {$wlsLang.delete|default:'Delete'|escape:'html'}
                                        </button>
                                        {/if}
                                    </div>
                                    {if !empty($iface.ip)}
                                        <div style="display:flex;flex-direction:column;gap:8px;">
                                        {foreach from=$iface.ip item=ipItem}
                                            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;padding:10px 12px;border-radius:8px;background:var(--wls-ca-surface);border:1px solid var(--wls-ca-border);">
                                                <div>
                                                    <div class="wls-ca-mono wls-ca-ltr" style="font-weight:700;font-size:0.9rem;">{$ipItem.ipaddress|default:$ipItem.ip|default:'—'|escape:'html'}</div>
                                                    <div style="font-size:0.75rem;color:var(--wls-ca-text-muted);margin-top:2px;display:flex;gap:12px;flex-wrap:wrap;">
                                                        {if !empty($ipItem.gateway)}<span>{$wlsLang.net_gateway|default:'Gateway'|escape:'html'}: <bdi class="wls-ca-mono wls-ca-ltr">{$ipItem.gateway|escape:'html'}</bdi></span>{/if}
                                                        {if !empty($ipItem.mask)}<span>{$wlsLang.net_mask|default:'Netmask'|escape:'html'}: <bdi class="wls-ca-mono wls-ca-ltr">{$ipItem.mask|escape:'html'}</bdi></span>{/if}
                                                        {if !empty($ipItem.network)}<span>{$wlsLang.net_network|default:'Network'|escape:'html'}: <bdi class="wls-ca-mono wls-ca-ltr">{$ipItem.network|escape:'html'}</bdi></span>{/if}
                                                    </div>
                                                </div>
                                                {if !empty($ipItem.ipaddress) || !empty($ipItem.ip)}
                                                <button type="button" class="wls-ca-copy-btn" data-copy="{$ipItem.ipaddress|default:$ipItem.ip|escape:'html'}" title="{$wlsLang.copy_ip|default:'Copy IP'|escape:'html'}"><i class="far fa-copy"></i></button>
                                                {/if}
                                            </div>
                                        {/foreach}
                                        </div>
                                    {/if}
                                </div>
                                {/foreach}
                            {else}
                                <div class="wls-ca-list-item">
                                    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
                                        <div>
                                            <span class="wls-ca-badge wls-ca-badge-accent">{$wlsLang.primary_badge|default:'Primary'|escape:'html'}</span>
                                            <span class="wls-ca-mono wls-ca-ltr" style="margin-inline-start:8px;font-weight:700;">{$vmInfo.ip_address|default:'—'|escape:'html'}</span>
                                        </div>
                                        {if !empty($vmInfo.ip_address)}
                                        <button type="button" class="wls-ca-copy-btn" data-copy="{$vmInfo.ip_address|escape:'html'}"><i class="far fa-copy"></i> {$wlsLang.copy_ip|default:'Copy IP'|escape:'html'}</button>
                                        {/if}
                                    </div>
                                </div>
                            {/if}
                        </div>
                    </div>

                    {* Reverse DNS (PTR) Management *}
                    {if !isset($wlsCapabilities.can_rdns) || !empty($wlsCapabilities.can_rdns)}
                    <div class="wls-ca-card">
                        <div class="wls-ca-card-head">
                            <div class="wls-ca-card-title-wrap">
                                <div class="wls-ca-card-icon"><i class="fas fa-globe"></i></div>
                                <div>
                                    <h3 class="wls-ca-card-title">{$wlsLang.reverse_dns|default:'Reverse DNS (PTR)'|escape:'html'}</h3>
                                    <p class="wls-ca-card-sub">{$wlsLang.rdns_help|default:'rDNS records may take up to 24 hours to propagate globally.'|escape:'html'}</p>
                                </div>
                            </div>
                        </div>

                        {if !empty($vmInfo.all_rdns)}
                            <div style="display:flex;flex-direction:column;gap:10px;">
                            {foreach from=$vmInfo.all_rdns item=rdnsRow key=rdnsIp}
                                {assign var="rowIp" value=$rdnsRow.ip|default:$rdnsIp}
                                {assign var="rowVal" value=$rdnsRow.rdns|default:''}
                                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                                    <span class="wls-ca-badge wls-ca-badge-neutral wls-ca-mono wls-ca-ltr" style="min-width:130px;justify-content:center;">{$rowIp|escape:'html'}</span>
                                    <input type="text" class="wls-ca-input wls-ca-ltr rdns-input" data-ip="{$rowIp|escape:'html'}" value="{$rowVal|default:''|escape:'html'}" placeholder="mail.example.com" style="flex:1;min-width:200px;">
                                    <button type="button" class="wls-ca-btn wls-ca-btn-primary wls-ca-btn-sm" data-save-rdns="{$rowIp|escape:'html'}">
                                        <i class="fas fa-save"></i> {$wlsLang.save|default:'Save'|escape:'html'}
                                    </button>
                                </div>
                            {/foreach}
                            </div>
                        {elseif !empty($vmInfo.ip_address)}
                            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                                <span class="wls-ca-badge wls-ca-badge-neutral wls-ca-mono wls-ca-ltr" style="min-width:130px;justify-content:center;">{$vmInfo.ip_address|escape:'html'}</span>
                                <input type="text" id="rdns-input" class="wls-ca-input wls-ca-ltr rdns-input" data-ip="{$vmInfo.ip_address|escape:'html'}" value="{$vmInfo.rdns|default:''|escape:'html'}" placeholder="mail.example.com" style="flex:1;min-width:200px;">
                                <button type="button" class="wls-ca-btn wls-ca-btn-primary wls-ca-btn-sm" data-save-rdns="{$vmInfo.ip_address|escape:'html'}">
                                    <i class="fas fa-save"></i> {$wlsLang.save|default:'Save'|escape:'html'}
                                </button>
                            </div>
                        {/if}
                    </div>
                    {/if}
                </section>

                {* ========== TAB 5: STORAGE ========== *}
                <section class="wls-ca-pane" id="tab-storage" role="tabpanel">
                    <div class="wls-ca-card">
                        <div class="wls-ca-card-head">
                            <div class="wls-ca-card-title-wrap">
                                <div class="wls-ca-card-icon"><i class="fas fa-hdd"></i></div>
                                <div>
                                    <h3 class="wls-ca-card-title">{$wlsLang.storage_disks|default:'Storage Volumes'|escape:'html'}</h3>
                                    <p class="wls-ca-card-sub">{$wlsLang.storage_info|default:'Storage details are synced from your server. Click "Sync" to refresh.'|escape:'html'}</p>
                                </div>
                            </div>
                        </div>

                        <div id="storage-disks-list">
                            {if !empty($vmInfo.storage)}
                                {foreach from=$vmInfo.storage item=disk key=diskKey}
                                <div class="wls-ca-list-item">
                                    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
                                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                            <strong class="wls-ca-mono wls-ca-ltr">{$disk.name|default:$diskKey|escape:'html'}</strong>
                                            {if !empty($disk.bootable)}<span class="wls-ca-badge wls-ca-badge-accent">{$wlsLang.boot_disk|default:'Boot Disk'|escape:'html'}</span>{/if}
                                            {if !empty($disk.format)}<span class="wls-ca-badge wls-ca-badge-neutral">{$disk.format|escape:'html'}</span>{/if}
                                            {if !empty($disk.mp)}<span class="wls-ca-mono wls-ca-ltr" style="font-size:0.78rem;color:var(--wls-ca-text-muted);">{$disk.mp|escape:'html'}</span>{/if}
                                        </div>
                                        <div style="display:flex;align-items:center;gap:10px;">
                                            <strong class="wls-ca-tabular"><bdi class="wls-ca-ltr">{$disk.size_gb|default:$disk.size|default:$vmInfo.disk|default:'—'|escape:'html'} GB</bdi></strong>
                                            <span class="wls-ca-badge wls-ca-badge-success">{if !empty($disk.bootable)}{$wlsLang.protected_disk|default:'Protected'|escape:'html'}{else}{$wlsLang.active_badge|default:'Active'|escape:'html'}{/if}</span>
                                        </div>
                                    </div>
                                </div>
                                {/foreach}
                            {else}
                                <div class="wls-ca-list-item">
                                    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;">
                                        <div>
                                            <strong class="wls-ca-mono wls-ca-ltr">disk0</strong>
                                            <span class="wls-ca-badge wls-ca-badge-accent" style="margin-inline-start:8px;">{$wlsLang.boot_disk|default:'Boot Disk'|escape:'html'}</span>
                                        </div>
                                        <strong class="wls-ca-tabular"><bdi class="wls-ca-ltr">{$vmInfo.disk|default:'—'|escape:'html'} GB</bdi></strong>
                                    </div>
                                </div>
                            {/if}
                        </div>
                    </div>
                </section>

                {* ========== TAB 6: REINSTALL OS (REBUILD) ========== *}
                {if !isset($wlsCapabilities.can_rebuild) || !empty($wlsCapabilities.can_rebuild)}
                <section class="wls-ca-pane" id="tab-rebuild" role="tabpanel">
                    <div class="wls-ca-banner sev-warning" style="margin-bottom:var(--wls-ca-gap);">
                        <i class="fas fa-exclamation-triangle" style="margin-top:2px;"></i>
                        <div>
                            <strong style="display:block;font-size:0.88rem;">{$wlsLang.rebuild_warning|default:'Warning'|escape:'html'}</strong>
                            <span style="font-size:0.82rem;">{$wlsLang.rebuild_warning_desc|default:'Reinstalling the operating system will permanently erase all data on your server.'|escape:'html'}</span>
                        </div>
                    </div>

                    <div class="wls-ca-card">
                        <div class="wls-ca-card-head">
                            <div class="wls-ca-card-title-wrap">
                                <div class="wls-ca-card-icon"><i class="fas fa-compact-disc"></i></div>
                                <div>
                                    <h3 class="wls-ca-card-title">{$wlsLang.select_os|default:'Select Operating System'|escape:'html'}</h3>
                                    <p class="wls-ca-card-sub">{$wlsLang.rebuild_select_os|default:'Choose an OS family and version to install'|escape:'html'}</p>
                                </div>
                            </div>
                        </div>

                        <input type="hidden" id="selected-template-id" value="">
                        <div id="os-templates" class="wls-ca-os-grid"></div>

                        <div style="display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;padding-top:16px;border-top:1px solid var(--wls-ca-border);">
                            <label style="display:inline-flex;align-items:center;gap:9px;margin:0;cursor:pointer;font-size:0.84rem;font-weight:600;color:var(--wls-ca-text);">
                                <input type="checkbox" id="rebuild-confirm" onchange="checkRebuildButton()">
                                <span>{$wlsLang.rebuild_confirm|default:'I understand that all data will be permanently deleted'|escape:'html'}</span>
                            </label>
                            <button type="button" class="wls-ca-btn wls-ca-btn-danger" id="rebuild-btn" disabled onclick="rebuildVM()">
                                <i class="fas fa-compact-disc"></i> {$wlsLang.rebuild_now|default:'Reinstall OS Now'|escape:'html'}
                            </button>
                        </div>
                    </div>
                </section>
                {/if}

                {* ========== TAB 7: SETTINGS ========== *}
                <section class="wls-ca-pane" id="tab-settings" role="tabpanel">
                    <div class="wls-ca-card">
                        <div class="wls-ca-card-head">
                            <div class="wls-ca-card-title-wrap">
                                <div class="wls-ca-card-icon"><i class="fas fa-cog"></i></div>
                                <div>
                                    <h3 class="wls-ca-card-title">{$wlsLang.server_settings|default:'Server Settings'|escape:'html'}</h3>
                                </div>
                            </div>
                        </div>

                        <div style="display:flex;flex-direction:column;gap:14px;">
                            {if !isset($wlsCapabilities.can_hostname) || !empty($wlsCapabilities.can_hostname)}
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding-bottom:14px;border-bottom:1px solid var(--wls-ca-border);">
                                <span style="font-size:0.85rem;font-weight:600;color:var(--wls-ca-text-2);">{$wlsLang.server_label|default:'Server Hostname'|escape:'html'}</span>
                                <div style="display:flex;align-items:center;gap:8px;flex:1;max-width:360px;">
                                    <input type="text" id="server-label" class="wls-ca-input wls-ca-ltr" value="{$vmInfo.label|default:$domain|escape:'html'}" placeholder="{$wlsLang.hostname_placeholder|default:'e.g. server1.example.com'|escape:'html'}">
                                    <button type="button" class="wls-ca-btn wls-ca-btn-primary wls-ca-btn-sm" onclick="updateLabel()">
                                        <i class="fas fa-save"></i> {$wlsLang.save|default:'Save'|escape:'html'}
                                    </button>
                                </div>
                            </div>
                            {/if}

                            <div style="display:flex;align-items:center;justify-content:space-between;padding-bottom:12px;border-bottom:1px solid var(--wls-ca-border);font-size:0.85rem;">
                                <span style="color:var(--wls-ca-text-2);font-weight:600;">{$wlsLang.service_id_label|default:'Service ID'|escape:'html'}</span>
                                <strong class="wls-ca-mono wls-ca-ltr">#{$serviceid|escape:'html'}</strong>
                            </div>

                            {if !empty($vmInfo.location_short)}
                            <div style="display:flex;align-items:center;justify-content:space-between;padding-bottom:12px;border-bottom:1px solid var(--wls-ca-border);font-size:0.85rem;">
                                <span style="color:var(--wls-ca-text-2);font-weight:600;">{$wlsLang.location_label|default:'Location'|escape:'html'}</span>
                                <span style="display:inline-flex;align-items:center;gap:6px;font-weight:700;">{$vmInfo.location_flag_svg nofilter} {$vmInfo.location_short|escape:'html'}</span>
                            </div>
                            {/if}

                            {if !empty($vmInfo.last_sync)}
                            <div style="display:flex;align-items:center;justify-content:space-between;font-size:0.85rem;">
                                <span style="color:var(--wls-ca-text-2);font-weight:600;">{$wlsLang.last_sync|default:'Last Synchronized'|escape:'html'}</span>
                                <span class="wls-ca-mono wls-ca-ltr" style="color:var(--wls-ca-text-muted);">{$vmInfo.last_sync|escape:'html'}</span>
                            </div>
                            {/if}
                        </div>
                    </div>
                </section>
            </main>
        </div>

        {* ==================== UNIFIED MODALS ==================== *}
        {* 1. Unified Confirmation Modal (Power / Snapshot Restore & Delete / Interface Delete) *}
        <div class="wls-ca-modal-backdrop" id="powerConfirmModal" role="dialog" aria-modal="true" onclick="if(event.target===this) closeWlsConfirmModal();">
            <div class="wls-ca-modal">
                <div class="wls-ca-modal-head">
                    <h4><i class="fas fa-exclamation-triangle" style="color:var(--wls-ca-warning);"></i> <span id="power-confirm-title">Confirm</span></h4>
                    <button type="button" class="wls-ca-copy-btn" onclick="closeWlsConfirmModal()" aria-label="{$wlsLang.close|default:'Close'|escape:'html'}"><i class="fas fa-times"></i></button>
                </div>
                <div class="wls-ca-modal-body">
                    <p id="power-confirm-message" style="margin:0;font-size:0.88rem;color:var(--wls-ca-text-2);line-height:1.55;"></p>
                </div>
                <div class="wls-ca-modal-foot">
                    <button type="button" class="wls-ca-btn" onclick="closeWlsConfirmModal()">{$wlsLang.cancel|default:'Cancel'|escape:'html'}</button>
                    <button type="button" class="wls-ca-btn wls-ca-btn-danger" id="power-confirm-btn">{$wlsLang.confirm|default:'Confirm'|escape:'html'}</button>
                </div>
            </div>
        </div>

        {* 2. Edit Hostname Modal *}
        <div class="wls-ca-modal-backdrop" id="hostnameModal" role="dialog" aria-modal="true" onclick="if(event.target===this) closeHostnameModal();">
            <div class="wls-ca-modal">
                <div class="wls-ca-modal-head">
                    <h4><i class="fas fa-pen" style="color:var(--wls-ca-accent);"></i> {$wlsLang.edit_hostname|default:'Edit Hostname'|escape:'html'}</h4>
                    <button type="button" class="wls-ca-copy-btn" onclick="closeHostnameModal()" aria-label="{$wlsLang.close|default:'Close'|escape:'html'}"><i class="fas fa-times"></i></button>
                </div>
                <div class="wls-ca-modal-body">
                    <label for="hostname-input" style="display:block;font-size:0.82rem;font-weight:600;margin-bottom:6px;">{$wlsLang.server_label|default:'Hostname'|escape:'html'}</label>
                    <input type="text" id="hostname-input" class="wls-ca-input wls-ca-ltr" value="{$vmInfo.label|default:$domain|escape:'html'}" placeholder="{$wlsLang.hostname_placeholder|default:'e.g. server1.example.com'|escape:'html'}">
                </div>
                <div class="wls-ca-modal-foot">
                    <button type="button" class="wls-ca-btn" onclick="closeHostnameModal()">{$wlsLang.cancel|default:'Cancel'|escape:'html'}</button>
                    <button type="button" class="wls-ca-btn wls-ca-btn-primary" onclick="saveHostname()"><i class="fas fa-save"></i> {$wlsLang.save|default:'Save'|escape:'html'}</button>
                </div>
            </div>
        </div>

        {* 3. Create Snapshot Modal *}
        <div class="wls-ca-modal-backdrop" id="wlsCreateSnapModal" role="dialog" aria-modal="true" onclick="if(event.target===this) closeCreateSnapModal();">
            <div class="wls-ca-modal">
                <div class="wls-ca-modal-head">
                    <h4><i class="fas fa-camera" style="color:var(--wls-ca-accent);"></i> {$wlsLang.snap_modal_title|default:'Create New Snapshot'|escape:'html'}</h4>
                    <button type="button" class="wls-ca-copy-btn" onclick="closeCreateSnapModal()" aria-label="{$wlsLang.close|default:'Close'|escape:'html'}"><i class="fas fa-times"></i></button>
                </div>
                <div class="wls-ca-modal-body" style="display:flex;flex-direction:column;gap:14px;">
                    <div>
                        <label for="wlsSnapNameInput" style="display:block;font-size:0.82rem;font-weight:600;margin-bottom:5px;">{$wlsLang.snap_name_label|default:'Snapshot Name'|escape:'html'}</label>
                        <input type="text" id="wlsSnapNameInput" class="wls-ca-input wls-ca-ltr" maxlength="40" placeholder="snap-20261217-2200">
                        <div style="font-size:0.74rem;color:var(--wls-ca-text-muted);margin-top:4px;">{$wlsLang.snap_name_hint|default:'Start with a letter (2-40 chars).'|escape:'html'}</div>
                    </div>
                    <div>
                        <label for="wlsSnapDescInput" style="display:block;font-size:0.82rem;font-weight:600;margin-bottom:5px;">{$wlsLang.snap_desc_label|default:'Description (Optional)'|escape:'html'}</label>
                        <input type="text" id="wlsSnapDescInput" class="wls-ca-input" maxlength="200" placeholder="{$wlsLang.snap_desc_ph|default:'e.g. Before update'|escape:'html'}">
                    </div>
                    <div id="wlsSnapRamWrap" style="padding:10px 12px;border-radius:9px;background:var(--wls-ca-surface-2);border:1px solid var(--wls-ca-border);">
                        <label style="display:flex;align-items:flex-start;gap:9px;margin:0;cursor:pointer;">
                            <input type="checkbox" id="wlsSnapRamCb" style="margin-top:3px;">
                            <span>
                                <strong style="display:block;font-size:0.82rem;">{$wlsLang.snap_ram_label|default:'Include RAM state'|escape:'html'}</strong>
                                <span style="display:block;font-size:0.74rem;color:var(--wls-ca-text-muted);margin-top:2px;">{$wlsLang.snap_ram_hint|default:''|escape:'html'}</span>
                            </span>
                        </label>
                    </div>
                </div>
                <div class="wls-ca-modal-foot">
                    <button type="button" class="wls-ca-btn" onclick="closeCreateSnapModal()">{$wlsLang.cancel|default:'Cancel'|escape:'html'}</button>
                    <button type="button" class="wls-ca-btn wls-ca-btn-primary" id="wlsConfirmCreateSnapBtn" onclick="submitCreateSnapshot()">
                        <i class="fas fa-camera"></i> {$wlsLang.snap_create_btn|default:'Create Snapshot'|escape:'html'}
                    </button>
                </div>
            </div>
        </div>

        {* 4. Add Network Interface Modal *}
        <div class="wls-ca-modal-backdrop" id="addNetworkModal" role="dialog" aria-modal="true" onclick="if(event.target===this) closeAddNetworkModal();">
            <div class="wls-ca-modal">
                <div class="wls-ca-modal-head">
                    <h4><i class="fas fa-network-wired" style="color:var(--wls-ca-accent);"></i> {$wlsLang.add_interface|default:'Add Network Interface'|escape:'html'}</h4>
                    <button type="button" class="wls-ca-copy-btn" onclick="closeAddNetworkModal()" aria-label="{$wlsLang.close|default:'Close'|escape:'html'}"><i class="fas fa-times"></i></button>
                </div>
                <div class="wls-ca-modal-body">
                    <p style="margin:0;font-size:0.86rem;color:var(--wls-ca-text-2);line-height:1.55;">
                        {$wlsLang.add_interface_desc|default:'A new virtual network interface will be added and assigned an available IP from your pool.'|escape:'html'}
                    </p>
                </div>
                <div class="wls-ca-modal-foot">
                    <button type="button" class="wls-ca-btn" onclick="closeAddNetworkModal()">{$wlsLang.cancel|default:'Cancel'|escape:'html'}</button>
                    <button type="button" class="wls-ca-btn wls-ca-btn-primary" id="confirmAddIfaceBtn" onclick="addNetworkInterface()">
                        <i class="fas fa-plus"></i> {$wlsLang.add_interface|default:'Add Interface'|escape:'html'}
                    </button>
                </div>
            </div>
        </div>

        {* 5. Cloud Firewall Add Rule Modal *}
        <div class="wls-ca-modal-backdrop" id="wlsClientFwRuleModal" role="dialog" aria-modal="true" onclick="if(event.target===this) closeClientFwRuleModal();">
            <div class="wls-ca-modal">
                <div class="wls-ca-modal-head">
                    <h4><i class="fas fa-shield-alt" style="color:var(--wls-ca-accent);"></i> {$wlsLang.fw_add_rule_title|default:'Add Inbound Allow Rule'|escape:'html'}</h4>
                    <button type="button" class="wls-ca-copy-btn" onclick="closeClientFwRuleModal()" aria-label="{$wlsLang.close|default:'Close'|escape:'html'}"><i class="fas fa-times"></i></button>
                </div>
                <div class="wls-ca-modal-body" style="display:flex;flex-direction:column;gap:12px;">
                    <div style="display:grid;grid-template-columns:1fr 1.6fr;gap:10px;">
                        <div>
                            <label for="wlsFwFamily" style="display:block;font-size:0.8rem;font-weight:600;margin-bottom:5px;">{$wlsLang.fw_ip_family|default:'IP Family'|escape:'html'}</label>
                            <select id="wlsFwFamily" class="wls-ca-input">
                                <option value="4">IPv4</option>
                                <option value="6">IPv6</option>
                            </select>
                        </div>
                        <div>
                            <label for="wlsFwPreset" style="display:block;font-size:0.8rem;font-weight:600;margin-bottom:5px;">{$wlsLang.fw_service_preset|default:'Service / Protocol'|escape:'html'}</label>
                            <select id="wlsFwPreset" class="wls-ca-input" onchange="onClientFwPresetChange()"></select>
                        </div>
                    </div>
                    <div id="wlsFwPortWrap" style="display:none;">
                        <label for="wlsFwPort" style="display:block;font-size:0.8rem;font-weight:600;margin-bottom:5px;">{$wlsLang.fw_port_label|default:'Port / Range'|escape:'html'}</label>
                        <input type="text" id="wlsFwPort" class="wls-ca-input wls-ca-ltr" placeholder="8080 / 8000-8100">
                        <div style="font-size:0.73rem;color:var(--wls-ca-text-muted);margin-top:3px;">{$wlsLang.fw_port_hint|default:'Single port (8080), range (8000-8100), or blank for all ports.'|escape:'html'}</div>
                    </div>
                    <div>
                        <label for="wlsFwSourceType" style="display:block;font-size:0.8rem;font-weight:600;margin-bottom:5px;">{$wlsLang.fw_source_label|default:'Allowed Source'|escape:'html'}</label>
                        <select id="wlsFwSourceType" class="wls-ca-input" onchange="onClientFwSourceChange()">
                            <option value="any">{$wlsLang.fw_source_any|default:'Anywhere (Any IP)'|escape:'html'}</option>
                            <option value="myip" id="wlsFwMyIpOpt">{$wlsLang.fw_source_myip|default:'My Current IP'|escape:'html'}</option>
                            <option value="cidr">{$wlsLang.fw_source_cidr|default:'Custom IP / CIDR'|escape:'html'}</option>
                        </select>
                    </div>
                    <div id="wlsFwCidrWrap" style="display:none;">
                        <label for="wlsFwSource" style="display:block;font-size:0.8rem;font-weight:600;margin-bottom:5px;">{$wlsLang.fw_cidr_label|default:'IP or CIDR'|escape:'html'}</label>
                        <input type="text" id="wlsFwSource" class="wls-ca-input wls-ca-ltr" placeholder="203.0.113.0/24">
                    </div>
                    <div>
                        <label for="wlsFwNote" style="display:block;font-size:0.8rem;font-weight:600;margin-bottom:5px;">{$wlsLang.fw_note_label|default:'Note (Optional)'|escape:'html'}</label>
                        <input type="text" id="wlsFwNote" class="wls-ca-input" maxlength="64" placeholder="{$wlsLang.fw_note_ph|default:'e.g. Office VPN'|escape:'html'}">
                    </div>
                </div>
                <div class="wls-ca-modal-foot">
                    <button type="button" class="wls-ca-btn" onclick="closeClientFwRuleModal()">{$wlsLang.cancel|default:'Cancel'|escape:'html'}</button>
                    <button type="button" class="wls-ca-btn wls-ca-btn-primary" id="wlsFwSubmitRuleBtn" onclick="submitClientFwRule()">
                        <i class="fas fa-plus"></i> {$wlsLang.fw_add_rule|default:'Add Rule'|escape:'html'}
                    </button>
                </div>
            </div>
        </div>

        {* 6. Create Backup Modal *}
        <div class="wls-ca-modal-backdrop" id="wlsCreateBackupModal" role="dialog" aria-modal="true" onclick="if(event.target===this) closeCreateBackupModal();">
            <div class="wls-ca-modal">
                <div class="wls-ca-modal-head">
                    <h4><i class="fas fa-archive" style="color:var(--wls-ca-accent);"></i> {$wlsLang.bkp_modal_title|default:'Create New Backup'|escape:'html'}</h4>
                    <button type="button" class="wls-ca-copy-btn" onclick="closeCreateBackupModal()" aria-label="{$wlsLang.close|default:'Close'|escape:'html'}"><i class="fas fa-times"></i></button>
                </div>
                <div class="wls-ca-modal-body" style="display:flex;flex-direction:column;gap:14px;">
                    <div>
                        <label for="wlsBkpModeSelect" style="display:block;font-size:0.82rem;font-weight:600;margin-bottom:5px;">{$wlsLang.bkp_mode_label|default:'Backup Mode'|escape:'html'}</label>
                        <select id="wlsBkpModeSelect" class="wls-ca-input">
                            <option value="snapshot">{$wlsLang.bkp_mode_snapshot|default:'Online Snapshot (Zero Downtime — Recommended)'|escape:'html'}</option>
                            <option value="suspend">{$wlsLang.bkp_mode_suspend|default:'Suspend (Brief Pause)'|escape:'html'}</option>
                            <option value="stop">{$wlsLang.bkp_mode_stop|default:'Stop (Cold Consistent Backup)'|escape:'html'}</option>
                        </select>
                    </div>
                    <div>
                        <label for="wlsBkpNoteInput" style="display:block;font-size:0.82rem;font-weight:600;margin-bottom:5px;">{$wlsLang.bkp_note_label|default:'Note (Optional)'|escape:'html'}</label>
                        <input type="text" id="wlsBkpNoteInput" class="wls-ca-input" maxlength="160" placeholder="{$wlsLang.bkp_note_ph|default:'e.g. Before major upgrade'|escape:'html'}">
                    </div>
                </div>
                <div class="wls-ca-modal-foot">
                    <button type="button" class="wls-ca-btn" onclick="closeCreateBackupModal()">{$wlsLang.cancel|default:'Cancel'|escape:'html'}</button>
                    <button type="button" class="wls-ca-btn wls-ca-btn-primary" id="wlsConfirmCreateBkpBtn" onclick="submitCreateBackup()">
                        <i class="fas fa-archive"></i> {$wlsLang.bkp_create_btn|default:'Create Backup'|escape:'html'}
                    </button>
                </div>
            </div>
        </div>
    {/if}

    <div class="wls-ca-loading" id="loadingOverlay">
        <div class="wls-ca-card" style="padding:24px 32px;display:flex;align-items:center;gap:14px;margin:0;">
            <i class="fas fa-spinner fa-spin" style="font-size:1.4rem;color:var(--wls-ca-accent);"></i>
            <strong style="font-size:0.9rem;">{$wlsLang.lock_wait|default:'Please wait...'|escape:'html'}</strong>
        </div>
    </div>
    <div class="wls-ca-toast-stack" id="wlsToastStack" aria-live="polite" role="status"></div>
</div>

{* Self-Hosted HiDPI Telemetry Chart Engine *}
<script src="{$WEB_ROOT|default:''|escape:'html'}/modules/servers/WhiteLabelServices/assets/wls-metrics-charts.js?v=1.1.0"></script>

{* Smarty-to-JS Bootstrap Config (only safe JSON + escaped scalars) *}
<script>
window.WLS_CA_BOOT = {
    clientAreaUrl: '{$WEB_ROOT|default:""|escape:"javascript"}/clientarea.php',
    serviceId: Number('{$serviceid|default:0|escape:"javascript"}') || 0,
    csrfToken: '{$token|default:""|escape:"javascript"}',
    vmStatus: '{$vmInfo.vm_status|default:"unknown"|escape:"javascript"}',
    isVMLocked: {if !empty($isVMLocked)}true{else}false{/if},
    showVMDetails: {if !empty($showVMDetails)}true{else}false{/if},
    serviceStatus: '{$serviceStatus|default:""|escape:"javascript"}',
    unpaidInvoiceId: Number('{$unpaidInvoiceId|default:0|escape:"javascript"}') || 0,
    configOptionsUpgradeUrl: {if !empty($configoptionsupgrade)}'{$WEB_ROOT|default:""|escape:"javascript"}/upgrade.php?type=configoptions&id={$serviceid|escape:"url"}'{else}''{/if},
    allowThemeToggle: {if !empty($wlsUiConfig.visibility.allow_client_theme_toggle)}true{else}false{/if},
    hideWhmcsSidebar: {if !isset($wlsUiConfig.integration.hide_whmcs_sidebar) || !empty($wlsUiConfig.integration.hide_whmcs_sidebar)}true{else}false{/if},
    defaultTab: '{$wlsUiConfig.default_tab|default:"overview"|escape:"javascript"}',
    themeMode: '{$wlsUiConfig.theme_mode|default:"light"|escape:"javascript"}',
    canConsole: {if !isset($wlsCapabilities.can_console) || !empty($wlsCapabilities.can_console)}true{else}false{/if}
};
window.WLS_STRINGS = {$wlsLangJson|default:'{}' nofilter};
</script>

{literal}
<script>
(function () {
    'use strict';

    var B = window.WLS_CA_BOOT || {};
    var S = window.WLS_STRINGS || {};
    var lockedStates = ['rebuild', 'rebuilding', 'creating', 'resetting', 'reset', 'rebooting', 'shutdown', 'stopping', 'starting', 'backup', 'snapshot', 'restore', 'updating'];

    var templatesLoaded = false;
    var metricsLoaded = false;
    var metricsTf = 'hour';
    var metricsCf = 'AVERAGE';
    var metricsTimer = null;
    var metricsBusy = false;
    var lastMetricsData = null;

    var snapsLoaded = false;
    var snapsState = null;
    var snapPollTimer = null;

    var bkpsLoaded = false;
    var bkpsState = null;
    var bkpPollTimer = null;

    var fwLoaded = false;
    var fwState = null;

    var opPollTimer = null;
    var opElapsedTimer = null;
    var opStartTime = 0;
    var pendingConfirmFn = null;

    function t(key, fallback) {
        return (S && S[key] !== undefined && S[key] !== '') ? String(S[key]) : (fallback || key);
    }

    function esc(val) {
        if (val === null || val === undefined) return '';
        return String(val)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function showToast(msg, type) {
        var stack = document.getElementById('wlsToastStack');
        if (!stack) return;
        var item = document.createElement('div');
        item.className = 'wls-ca-toast ' + (type || 'info');
        var ic = type === 'success' ? 'fa-check-circle' : (type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle');
        var col = type === 'success' ? 'var(--wls-ca-success)' : (type === 'error' ? 'var(--wls-ca-danger)' : 'var(--wls-ca-accent)');
        item.innerHTML = '<i class="fas ' + ic + '" style="color:' + col + ';"></i><span>' + esc(msg) + '</span>';
        stack.appendChild(item);
        setTimeout(function () {
            if (item.parentNode) item.parentNode.removeChild(item);
        }, 4200);
    }

    function showLoading(on) {
        var el = document.getElementById('loadingOverlay');
        if (el) el.classList.toggle('active', !!on);
    }

    function postAjax(customAction, extraParams, cb) {
        var xhr = new XMLHttpRequest();
        xhr.open('POST', B.clientAreaUrl + '?action=productdetails&id=' + B.serviceId, true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        xhr.setRequestHeader('X-CSRF-Token', B.csrfToken);
        xhr.onreadystatechange = function () {
            if (xhr.readyState !== 4) return;
            var json = null;
            try { json = JSON.parse(xhr.responseText); } catch (e) {}
            cb(xhr.status, json);
        };
        xhr.onerror = function () { cb(0, null); };
        var body = 'customAction=' + encodeURIComponent(customAction) + '&ajax=1&token=' + encodeURIComponent(B.csrfToken);
        if (extraParams) {
            for (var k in extraParams) {
                if (Object.prototype.hasOwnProperty.call(extraParams, k)) {
                    body += '&' + encodeURIComponent(k) + '=' + encodeURIComponent(extraParams[k]);
                }
            }
        }
        xhr.send(body);
    }

    /* ---------- Theme & Sidebar Rail Management ---------- */
    var SURFACE_VARS = [
        '--wls-ca-bg', '--wls-ca-surface', '--wls-ca-surface-2', '--wls-ca-surface-3',
        '--wls-ca-text', '--wls-ca-text-2', '--wls-ca-text-muted', '--wls-ca-border',
        '--wls-ca-accent', '--wls-ca-accent-2', '--wls-ca-accent-text',
        '--wls-ca-accent-soft', '--wls-ca-accent-border', '--wls-ca-on-accent'
    ];
    var initialSurfaceVars = {};
    var resellerSurfaceTone = 'light';

    function captureInitialSurfaceVars() {
        var root = document.getElementById('wls-ca-root');
        if (!root) return;
        for (var i = 0; i < SURFACE_VARS.length; i++) {
            var p = SURFACE_VARS[i];
            var v = root.style.getPropertyValue(p);
            if (v) initialSurfaceVars[p] = v.trim();
        }
        var probe = (initialSurfaceVars['--wls-ca-surface'] || initialSurfaceVars['--wls-ca-bg'] || '').replace('#', '');
        if (/^[0-9a-fA-F]{6}$/.test(probe)) {
            var r = parseInt(probe.slice(0, 2), 16);
            var g = parseInt(probe.slice(2, 4), 16);
            var b = parseInt(probe.slice(4, 6), 16);
            var lum = (0.299 * r + 0.587 * g + 0.114 * b) / 255;
            resellerSurfaceTone = lum < 0.5 ? 'dark' : 'light';
        } else {
            resellerSurfaceTone = (B.themeMode === 'dark') ? 'dark' : 'light';
        }
    }

    function detectHostWhmcsTheme() {
        var html = document.documentElement;
        var body = document.body;
        // 1. Explicit theme attributes used by Bootstrap 5.3+, Lagom 2, Croster, HostX, custom WHMCS themes
        var attrVals = [
            html ? html.getAttribute('data-bs-theme') : '',
            html ? html.getAttribute('data-theme') : '',
            html ? html.getAttribute('data-color-scheme') : '',
            body ? body.getAttribute('data-bs-theme') : '',
            body ? body.getAttribute('data-theme') : '',
            body ? body.getAttribute('data-color-scheme') : ''
        ];
        for (var i = 0; i < attrVals.length; i++) {
            var v = String(attrVals[i] || '').toLowerCase();
            if (v === 'dark') return 'dark';
            if (v === 'light') return 'light';
        }
        // 2. Common dark-mode CSS classes on <html> or <body>
        var cls = ((html ? html.className : '') + ' ' + (body ? body.className : '')).toLowerCase();
        if (/(?:^|\s)(?:dark|dark-mode|theme-dark|lagom-dark|rs-dark|night-mode|is-dark)(?:\s|$)/.test(cls)) {
            return 'dark';
        }
        // 3. Computed background luminance of the host WHMCS page (#main-body / .main-content / body)
        var probes = [
            document.getElementById('main-body'),
            document.querySelector('.main-content'),
            body
        ];
        for (var p = 0; p < probes.length; p++) {
            if (!probes[p] || !window.getComputedStyle) continue;
            var bg = window.getComputedStyle(probes[p]).backgroundColor || '';
            var m = bg.match(/rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)(?:\s*,\s*([\d.]+))?\s*\)/i);
            if (m) {
                var alpha = m[4] !== undefined ? parseFloat(m[4]) : 1;
                if (alpha < 0.2) continue;
                var lum = (0.299 * parseInt(m[1], 10) + 0.587 * parseInt(m[2], 10) + 0.114 * parseInt(m[3], 10)) / 255;
                if (lum < 0.38) return 'dark';
                if (lum > 0.62) return 'light';
            }
        }
        // 4. Fallback to browser/OS preference
        return (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
    }

    function resolveInitialTheme() {
        var root = document.getElementById('wls-ca-root');
        if (!root) return 'light';
        var mode = B.themeMode || 'light';
        var resolved = 'light';
        if (B.allowThemeToggle) {
            try {
                var saved = localStorage.getItem('wls_ca_user_theme');
                if (saved === 'dark' || saved === 'light') {
                    applyResolvedTheme(saved, false);
                    return saved;
                }
            } catch (e) {}
        }
        if (mode === 'dark') {
            resolved = 'dark';
        } else if (mode === 'auto') {
            resolved = detectHostWhmcsTheme();
        }
        applyResolvedTheme(resolved, false);
        return resolved;
    }

    function applyResolvedTheme(resolved, redrawCharts) {
        var root = document.getElementById('wls-ca-root');
        if (!root) return;
        root.setAttribute('data-wls-resolved-theme', resolved);
        for (var i = 0; i < SURFACE_VARS.length; i++) {
            var p = SURFACE_VARS[i];
            if (resolved === resellerSurfaceTone && initialSurfaceVars[p]) {
                root.style.setProperty(p, initialSurfaceVars[p]);
            } else {
                root.style.removeProperty(p);
            }
        }
        var ic = document.getElementById('wlsClientThemeIcon');
        if (ic) ic.className = resolved === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
        if (redrawCharts && lastMetricsData && window.WlsMetricsCharts) {
            renderMetricsIntoDom(lastMetricsData);
        }
    }

    window.toggleWlsClientTheme = function () {
        var root = document.getElementById('wls-ca-root');
        if (!root) return;
        var next = root.getAttribute('data-wls-resolved-theme') === 'dark' ? 'light' : 'dark';
        try { localStorage.setItem('wls_ca_user_theme', next); } catch (e) {}
        applyResolvedTheme(next, true);
    };

    window.toggleWlsSidebarRail = function () {
        var root = document.getElementById('wls-ca-root');
        if (!root) return;
        var next = root.getAttribute('data-wls-rail') === 'collapsed' ? 'expanded' : 'collapsed';
        root.setAttribute('data-wls-rail', next);
        try { localStorage.setItem('wls_ca_rail', next); } catch (e) {}
        setTimeout(function () {
            document.querySelectorAll('canvas[data-wls-chart]').forEach(function (c) {
                if (typeof c._wlsRedraw === 'function') c._wlsRedraw();
            });
        }, 180);
    };

    /* ---------- Unified Confirm Modal ---------- */
    function openConfirmModal(title, message, btnText, isDanger, onConfirm) {
        pendingConfirmFn = onConfirm;
        document.getElementById('power-confirm-title').textContent = title;
        document.getElementById('power-confirm-message').textContent = message;
        var btn = document.getElementById('power-confirm-btn');
        btn.textContent = btnText || t('confirm', 'Confirm');
        btn.className = 'wls-ca-btn ' + (isDanger ? 'wls-ca-btn-danger' : 'wls-ca-btn-primary');
        btn.onclick = function () {
            var fn = pendingConfirmFn;
            closeWlsConfirmModal();
            if (typeof fn === 'function') fn();
        };
        document.getElementById('powerConfirmModal').classList.add('open');
    }

    window.closeWlsConfirmModal = function () {
        pendingConfirmFn = null;
        var m = document.getElementById('powerConfirmModal');
        if (m) m.classList.remove('open');
    };

    /* ---------- Tab Navigation ---------- */
    window.switchWlsTab = function (tabName) {
        var targetBtn = document.querySelector('#wls-ca-root .wls-ca-tab[data-tab="' + tabName + '"]');
        var targetPane = document.getElementById('tab-' + tabName);
        if (!targetBtn || !targetPane) {
            tabName = 'overview';
            targetBtn = document.querySelector('#wls-ca-root .wls-ca-tab[data-tab="overview"]');
            targetPane = document.getElementById('tab-overview');
        }
        if (!targetBtn || !targetPane) return;

        document.querySelectorAll('#wls-ca-root .wls-ca-tab').forEach(function (b) {
            b.classList.remove('active');
            b.setAttribute('aria-selected', 'false');
        });
        document.querySelectorAll('#wls-ca-root .wls-ca-pane').forEach(function (p) { p.classList.remove('active'); });
        targetBtn.classList.add('active');
        targetBtn.setAttribute('aria-selected', 'true');
        targetPane.classList.add('active');

        if (tabName === 'rebuild' && !templatesLoaded) loadTemplates();
        if (tabName === 'performance' && !metricsLoaded) window.loadClientVMMetrics(false);
        if (tabName === 'snapshots' && !snapsLoaded) window.loadClientSnapshots(false);
        if (tabName === 'backups' && !bkpsLoaded) window.loadClientBackups(false);
        if (tabName === 'firewall' && !fwLoaded) window.loadClientFirewall(false);
    };

    /* ---------- Password & Copy ---------- */
    window.toggleWlsPassword = function () {
        var hid = document.getElementById('password-hidden-new');
        var vis = document.getElementById('password-visible-new');
        var ic = document.getElementById('password-icon-new');
        if (!hid || !vis) return;
        var show = vis.style.display === 'none';
        hid.style.display = show ? 'none' : 'inline';
        vis.style.display = show ? 'inline' : 'none';
        if (ic) ic.className = show ? 'far fa-eye-slash' : 'far fa-eye';
    };

    function copyText(text) {
        if (!text) return;
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(function () {
                showToast(t('copied', 'Copied!'), 'success');
            });
        } else {
            var ta = document.createElement('textarea');
            ta.value = text;
            document.body.appendChild(ta);
            ta.select();
            try { document.execCommand('copy'); showToast(t('copied', 'Copied!'), 'success'); } catch (e) {}
            document.body.removeChild(ta);
        }
    }

    /* ---------- Power Actions & Console ---------- */
    window.vmAction = function (action) {
        var titleMap = {
            start: t('power_on', 'Power On'),
            stop: t('power_off', 'Force Stop'),
            shutdown: t('shutdown', 'Shutdown'),
            reboot: t('reboot', 'Reboot'),
            reset: t('hard_reset', 'Hard Reset')
        };
        var msgMap = {
            start: t('power_confirm_start', 'This will power on your server.'),
            stop: t('power_confirm_stop', 'This will immediately cut power to your server.'),
            shutdown: t('power_confirm_shutdown', 'This will gracefully shut down your server.'),
            reboot: t('power_confirm_reboot', 'This will restart your server.'),
            reset: t('power_confirm_reset', 'This will forcefully restart your server.')
        };
        var isDanger = (action === 'stop' || action === 'reset');
        openConfirmModal(titleMap[action] || action, msgMap[action] || '', titleMap[action] || t('confirm', 'Confirm'), isDanger, function () {
            showLoading(true);
            postAjax(action, null, function (st, resp) {
                showLoading(false);
                if (st === 200 && resp && resp.success) {
                    showToast(t('action_success', resp.message || 'Operation started'), 'success');
                    startOperationBanner(action);
                } else {
                    showToast((resp && resp.error) || t('invalid_response', 'Operation failed'), 'error');
                }
            });
        });
    };

    window.notifyConsoleNeedsStart = function () {
        showToast(t('console_requires_running', 'Please power on the server before opening the console.'), 'info');
    };

    window.openConsole = function () {
        if (String(B.vmStatus || '').toLowerCase() !== 'running') {
            window.notifyConsoleNeedsStart();
            return;
        }
        var url = B.clientAreaUrl + '?action=productdetails&id=' + B.serviceId + '&customAction=launchConsole';
        var win = window.open(url, 'wls_console_' + B.serviceId, 'width=1180,height=780,resizable=yes,scrollbars=no');
        if (!win) {
            window.location.href = url;
        }
    };

    window.syncVMData = function () {
        var btn = document.getElementById('sync-vm-btn');
        if (btn) { btn.disabled = true; var ic = btn.querySelector('i'); if (ic) ic.classList.add('fa-spin'); }
        postAjax('syncVMData', null, function (st, resp) {
            if (btn) { btn.disabled = false; var ic2 = btn.querySelector('i'); if (ic2) ic2.classList.remove('fa-spin'); }
            if (st === 200 && resp && resp.success) {
                showToast(t('sync_success', 'Server data synchronized'), 'success');
                setTimeout(function () { window.location.reload(); }, 600);
            } else {
                showToast((resp && resp.error) || t('invalid_response', 'Sync failed'), 'error');
            }
        });
    };

    /* ---------- Non-Blocking Operation Banner & Polling ---------- */
    function startOperationBanner(statusName) {
        var banner = document.getElementById('vmOperationBanner');
        if (!banner) return;
        banner.classList.add('active');
        document.querySelectorAll('.wls-power-ctl').forEach(function (el) {
            el.classList.add('wls-ca-disabled');
            el.disabled = true;
            el.setAttribute('aria-disabled', 'true');
        });
        var rbBtn = document.getElementById('rebuild-btn');
        if (rbBtn) rbBtn.disabled = true;

        var verbMap = { start: 'starting', stop: 'stopping', shutdown: 'stopping', reboot: 'rebooting', reset: 'resetting', rebuild: 'rebuilding' };
        var normStatus = verbMap[String(statusName || '').toLowerCase()] || String(statusName || '').toLowerCase();
        var stKey = 'status_' + normStatus;
        var stLabel = t(stKey, normStatus || 'processing');
        var stEl = document.getElementById('opBannerStatusText');
        if (stEl) stEl.textContent = stLabel;

        opStartTime = Date.now();
        if (opElapsedTimer) clearInterval(opElapsedTimer);
        opElapsedTimer = setInterval(function () {
            var sec = Math.floor((Date.now() - opStartTime) / 1000);
            var mm = Math.floor(sec / 60), ss = sec % 60;
            var el = document.getElementById('opBannerElapsed');
            if (el) el.textContent = (mm < 10 ? '0' : '') + mm + ':' + (ss < 10 ? '0' : '') + ss;
        }, 1000);

        if (opPollTimer) clearInterval(opPollTimer);
        opPollTimer = setInterval(function () {
            if (!document.hidden) window.checkVMStatusFromAPI(false);
        }, 6000);
    }

    window.checkVMStatusFromAPI = function (manual) {
        var btn = document.getElementById('opBannerCheckBtn');
        if (btn && manual) btn.disabled = true;
        postAjax('getVMStatus', null, function (st, resp) {
            if (btn && manual) btn.disabled = false;
            var warn = document.getElementById('opBannerWarning');
            var refBtn = document.getElementById('opBannerRefreshBtn');
            if (st === 200 && resp && resp.success) {
                if (warn) warn.style.display = 'none';
                var vmSt = String(resp.vm_status || '').toLowerCase();
                if (!resp.locked && lockedStates.indexOf(vmSt) === -1) {
                    if (opPollTimer) clearInterval(opPollTimer);
                    if (opElapsedTimer) clearInterval(opElapsedTimer);
                    showToast(t('op_completed', 'Operation completed! Refreshing...'), 'success');
                    setTimeout(function () { window.location.reload(); }, 900);
                } else {
                    var stEl = document.getElementById('opBannerStatusText');
                    if (stEl) stEl.textContent = t('status_' + vmSt, vmSt);
                }
            } else {
                if (warn) { warn.textContent = t('op_poll_error', 'Temporary connection error.'); warn.style.display = 'block'; }
                if (refBtn) refBtn.style.display = 'inline-flex';
            }
        });
    };

    /* ---------- Performance Metrics ---------- */
    function renderMetricsIntoDom(data) {
        var root = document.getElementById('wlsClientMetricsRoot');
        if (!root || !window.WlsMetricsCharts) return;
        var caRoot = document.getElementById('wls-ca-root');
        var resolvedTheme = caRoot ? (caRoot.getAttribute('data-wls-resolved-theme') || 'light') : 'light';
        window.WlsMetricsCharts.renderDashboard(root, data, {
            theme: resolvedTheme,
            locale: (document.documentElement && document.documentElement.lang) || undefined,
            labels: {
                cpu: t('metrics_cpu', 'CPU Usage'),
                memory: t('metrics_memory', 'Memory Usage'),
                network: t('metrics_network', 'Network Traffic'),
                diskio: t('metrics_diskio', 'Disk I/O'),
                inbound: t('metrics_inbound', 'Inbound'),
                outbound: t('metrics_outbound', 'Outbound'),
                read: t('metrics_read', 'Read'),
                write: t('metrics_write', 'Write'),
                avg: t('metrics_avg', 'Avg'),
                peak: t('metrics_peak', 'Peak'),
                current: t('metrics_current', 'Live'),
                total: t('metrics_total', 'Total'),
                noData: t('metrics_no_data', 'No performance data available')
            }
        });
    }

    window.setClientMetricsTf = function (tf) {
        metricsTf = tf;
        document.querySelectorAll('#wlsClientTfPills .wls-tf-pill').forEach(function (b) {
            b.classList.toggle('active', b.getAttribute('data-tf') === tf);
        });
        window.loadClientVMMetrics(true);
    };

    window.setClientMetricsCf = function (cf) {
        metricsCf = cf;
        document.querySelectorAll('#wlsClientCfPills .wls-tf-pill').forEach(function (b) {
            b.classList.toggle('active', b.getAttribute('data-cf') === cf);
        });
        window.loadClientVMMetrics(true);
    };

    window.toggleClientMetricsAuto = function (enabled) {
        if (metricsTimer) { clearInterval(metricsTimer); metricsTimer = null; }
        if (enabled) {
            metricsTimer = setInterval(function () {
                var p = document.getElementById('tab-performance');
                if (p && p.classList.contains('active') && !document.hidden) window.loadClientVMMetrics(false);
            }, 30000);
        }
    };

    window.loadClientVMMetrics = function (showSpinner) {
        var root = document.getElementById('wlsClientMetricsRoot');
        if (!root || metricsBusy) return;
        metricsBusy = true;
        var btn = document.getElementById('wlsClientMetricsRefreshBtn');
        if (btn) { btn.disabled = true; var ic = btn.querySelector('i'); if (ic) ic.classList.add('fa-spin'); }
        if (showSpinner || !metricsLoaded) {
            root.innerHTML = '<div class="wls-ca-card" style="text-align:center;padding:52px 20px;"><i class="fas fa-spinner fa-spin" style="font-size:1.7rem;color:var(--wls-ca-accent);"></i></div>';
        }
        postAjax('getVMMetrics', { timeframe: metricsTf, cf: metricsCf }, function (st, resp) {
            metricsBusy = false;
            if (btn) { btn.disabled = false; var ic2 = btn.querySelector('i'); if (ic2) ic2.classList.remove('fa-spin'); }
            if (st === 200 && resp && resp.success && resp.data) {
                metricsLoaded = true;
                lastMetricsData = resp.data;
                renderMetricsIntoDom(resp.data);
            } else {
                root.innerHTML = '<div class="wls-ca-card" style="text-align:center;padding:42px 20px;color:var(--wls-ca-danger);">'
                    + '<i class="fas fa-exclamation-triangle" style="font-size:1.5rem;display:block;margin-bottom:8px;"></i>'
                    + '<div style="margin-bottom:14px;font-weight:600;">' + esc(t('metrics_error', 'Unable to load performance graphs.')) + '</div>'
                    + '<button type="button" class="wls-ca-btn wls-ca-btn-sm" onclick="loadClientVMMetrics(true)"><i class="fas fa-redo"></i> ' + esc(t('metrics_retry', 'Retry')) + '</button>'
                    + '</div>';
            }
        });
    };

    /* ---------- Snapshots ---------- */
    window.loadClientSnapshots = function (forceRefresh) {
        var root = document.getElementById('wlsClientSnapshotsRoot');
        if (!root) return;
        var btn = document.getElementById('wlsClientSnapRefreshBtn');
        if (btn) { btn.disabled = true; var ic = btn.querySelector('i'); if (ic) ic.classList.add('fa-spin'); }
        if (!snapsLoaded || forceRefresh) {
            root.innerHTML = '<div class="wls-ca-card" style="text-align:center;padding:48px 20px;"><i class="fas fa-spinner fa-spin" style="font-size:1.6rem;color:var(--wls-ca-accent);"></i></div>';
        }
        postAjax('listSnapshots', { force: forceRefresh ? '1' : '0' }, function (st, resp) {
            if (btn) { btn.disabled = false; var ic2 = btn.querySelector('i'); if (ic2) ic2.classList.remove('fa-spin'); }
            if (st === 200 && resp && resp.success && resp.data) {
                snapsLoaded = true;
                snapsState = resp.data;
                renderSnapshots(resp.data);
            } else {
                root.innerHTML = '<div class="wls-ca-card" style="text-align:center;padding:40px 20px;color:var(--wls-ca-danger);">'
                    + '<i class="fas fa-exclamation-triangle" style="font-size:1.4rem;display:block;margin-bottom:8px;"></i>'
                    + '<div style="margin-bottom:12px;font-weight:600;">' + esc((resp && resp.error) || t('snap_load_error', 'Unable to load snapshots.')) + '</div>'
                    + '<button type="button" class="wls-ca-btn wls-ca-btn-sm" onclick="loadClientSnapshots(true)"><i class="fas fa-redo"></i> ' + esc(t('metrics_retry', 'Retry')) + '</button>'
                    + '</div>';
            }
        });
    };

    function renderSnapshots(d) {
        var root = document.getElementById('wlsClientSnapshotsRoot');
        var q = d.quota || { used: 0, limit: 1, remaining: 1 };
        var perms = d.permissions || {};
        var list = d.snapshots || [];

        var usageTpl = t('snap_quota_usage', '{used} / {limit} Used');
        var remTpl = t('snap_remaining_fmt', 'Remaining: {remaining}');
        var usageStr = usageTpl.replace('{used}', String(q.used)).replace('{limit}', String(q.limit));
        var remStr = remTpl.replace('{remaining}', String(q.remaining));

        var qText = document.getElementById('wlsSnapQuotaText');
        var qFill = document.getElementById('wlsSnapQuotaFill');
        var qRem = document.getElementById('wlsSnapRemainingText');
        if (qText) qText.innerHTML = '<bdi class="wls-ca-ltr">' + esc(usageStr) + '</bdi>';
        if (qFill) {
            var pct = q.limit > 0 ? Math.min(100, Math.round((q.used / q.limit) * 100)) : 100;
            qFill.style.width = pct + '%';
            qFill.classList.toggle('full', q.remaining <= 0);
        }
        if (qRem) qRem.textContent = remStr;

        var cBtn = document.getElementById('wlsClientSnapCreateBtn');
        var uBtn = document.getElementById('wlsClientSnapUpgradeBtn');
        var pBan = document.getElementById('wlsSnapPermBanner');
        var qBan = document.getElementById('wlsSnapQuotaBanner');

        if (pBan) pBan.style.display = !perms.write_supported ? 'flex' : 'none';
        if (qBan) qBan.style.display = (perms.can_create && q.remaining <= 0) ? 'flex' : 'none';
        if (cBtn) { cBtn.style.display = perms.can_create ? 'inline-flex' : 'none'; cBtn.disabled = !q.can_create_more; }
        if (uBtn) uBtn.style.display = (perms.can_create && q.remaining <= 0) ? 'inline-flex' : 'none';

        if (!list.length) {
            root.innerHTML = '<div class="wls-ca-card" style="text-align:center;padding:48px 22px;">'
                + '<div class="wls-ca-card-icon" style="width:52px;height:52px;font-size:1.35rem;margin:0 auto 12px;"><i class="fas fa-camera"></i></div>'
                + '<h4 style="margin:0 0 6px;font-size:0.98rem;font-weight:700;">' + esc(t('snap_empty_title', 'No Snapshots Yet')) + '</h4>'
                + '<p style="margin:0 auto;max-width:440px;font-size:0.84rem;color:var(--wls-ca-text-muted);">' + esc(t('snap_empty_desc', '')) + '</p>'
                + '</div>';
            return;
        }

        var html = '<div class="wls-ca-card">';
        for (var i = 0; i < list.length; i++) {
            var sn = list[i];
            var badges = '';
            if (sn.is_current_parent) badges += ' <span class="wls-ca-badge wls-ca-badge-accent">' + esc(t('snap_latest_badge', 'Current')) + '</span>';
            if (sn.vmstate) badges += ' <span class="wls-ca-badge wls-ca-badge-success"><i class="fas fa-memory"></i> ' + esc(t('snap_ram_badge', 'RAM Included')) + '</span>';

            var acts = '';
            if (perms.can_rollback) {
                acts += '<button type="button" class="wls-ca-btn wls-ca-btn-accent-soft wls-ca-btn-sm" data-snap-restore="' + esc(sn.name) + '"' + (d.vm_locked ? ' disabled' : '') + '><i class="fas fa-history"></i> ' + esc(t('snap_restore_btn', 'Restore')) + '</button>';
            }
            if (perms.can_delete) {
                acts += '<button type="button" class="wls-ca-btn wls-ca-btn-danger-soft wls-ca-btn-sm" data-snap-delete="' + esc(sn.name) + '"' + (d.vm_locked ? ' disabled' : '') + '><i class="fas fa-trash-alt"></i> ' + esc(t('snap_delete_btn', 'Delete')) + '</button>';
            }

            html += '<div class="wls-ca-list-item" style="display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;">'
                + '<div style="min-width:0;flex:1;">'
                + '  <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">'
                + '    <strong class="wls-ca-mono wls-ca-ltr" style="font-size:0.92rem;">' + esc(sn.name) + '</strong>' + badges
                + '  </div>'
                + '  <div style="font-size:0.78rem;color:var(--wls-ca-text-muted);margin-top:3px;">'
                + '    <i class="far fa-clock"></i> <bdi class="wls-ca-mono wls-ca-ltr">' + esc(sn.snaptime_iso || '—') + '</bdi>'
                + (sn.description ? (' &bull; ' + esc(sn.description)) : '')
                + '  </div>'
                + '</div>'
                + (acts ? ('<div style="display:flex;gap:8px;flex-wrap:wrap;">' + acts + '</div>') : '')
                + '</div>';
        }
        html += '</div>';
        root.innerHTML = html;
    }

    window.openCreateSnapModal = function () {
        var now = new Date();
        function p2(n) { return n < 10 ? '0' + n : String(n); }
        document.getElementById('wlsSnapNameInput').value = 'snap-' + now.getFullYear() + p2(now.getMonth() + 1) + p2(now.getDate()) + '-' + p2(now.getHours()) + p2(now.getMinutes());
        document.getElementById('wlsSnapDescInput').value = '';
        document.getElementById('wlsSnapRamCb').checked = false;
        document.getElementById('wlsSnapRamWrap').style.display = (snapsState && snapsState.supports_vmstate) ? '' : 'none';
        document.getElementById('wlsCreateSnapModal').classList.add('open');
    };

    window.closeCreateSnapModal = function () {
        document.getElementById('wlsCreateSnapModal').classList.remove('open');
    };

    function markVmStoppedInUi() {
        B.vmStatus = 'stopped';
        var pill = document.getElementById('wlsStatusPill');
        if (pill) {
            pill.classList.remove('running', 'pending');
            pill.classList.add('stopped');
        }
        var lbl = document.getElementById('wlsStatusLabel');
        if (lbl) lbl.textContent = t('status_stopped', 'Stopped');
        var ovVal = document.getElementById('wlsOverviewStatusVal');
        if (ovVal) {
            ovVal.textContent = t('offline_label', 'Offline');
            ovVal.style.color = 'var(--wls-ca-danger)';
        }
        var ovIcon = document.getElementById('wlsOverviewStatusIcon');
        if (ovIcon) {
            ovIcon.className = 'fas fa-power-off';
            ovIcon.style.color = 'var(--wls-ca-danger)';
        }
        var pGroup = document.getElementById('wlsPowerControlsGroup');
        if (pGroup) {
            var html = '<button type="button" class="wls-ca-hbtn hbtn-start wls-power-ctl" onclick="vmAction(\'start\')">'
                + '<i class="fas fa-play"></i> ' + esc(t('power_on', 'Power On'))
                + '</button>';
            if (B.canConsole !== false) {
                html += '<span class="wls-ca-disabled-wrap" title="' + esc(t('console_requires_running', 'Please power on the server before opening the console.')) + '" onclick="notifyConsoleNeedsStart()" style="display:inline-flex;cursor:not-allowed;">'
                    + '<button type="button" id="wlsConsoleBtn" class="wls-ca-hbtn hbtn-console wls-power-ctl wls-ca-disabled" disabled aria-disabled="true">'
                    + '<i class="fas fa-terminal"></i> ' + esc(t('console', 'Console'))
                    + '</button></span>';
            }
            pGroup.innerHTML = html;
        } else {
            var cBtn = document.getElementById('wlsConsoleBtn');
            if (cBtn) {
                cBtn.disabled = true;
                cBtn.setAttribute('aria-disabled', 'true');
                cBtn.classList.add('wls-ca-disabled');
            }
        }
    }

    function pollSnapTask(taskId, opType) {
        var ban = document.getElementById('wlsSnapTaskBanner');
        var restBan = document.getElementById('wlsSnapRestoredBanner');
        if (restBan) restBan.style.display = 'none';
        if (ban) ban.style.display = 'flex';
        if (snapPollTimer) clearInterval(snapPollTimer);
        var onFinished = function (errSummary, timedOut) {
            if (ban) ban.style.display = 'none';
            if (errSummary) {
                showToast(errSummary, 'error');
            } else if (timedOut) {
                showToast(t('snap_task_timeout', 'Operation is still running in the background. Click Refresh shortly to check status.'), 'info');
            } else if (opType === 'rollback') {
                markVmStoppedInUi();
                showToast(t('snap_restore_done_stopped', 'Snapshot restored. Your server is stopped — click Power On to start it.'), 'info');
                if (restBan) restBan.style.display = 'flex';
            } else {
                showToast(t('snap_task_done', 'Snapshot operation completed.'), 'success');
            }
            window.loadClientSnapshots(true);
        };
        if (!taskId) {
            setTimeout(function () { onFinished('', false); }, 2000);
            return;
        }
        var tries = 0;
        snapPollTimer = setInterval(function () {
            tries++;
            postAjax('getSnapshotTask', { task_id: taskId }, function (st, resp) {
                var isDone = !!(resp && resp.success && resp.data && resp.data.done);
                if (isDone || tries > 45) {
                    clearInterval(snapPollTimer);
                    snapPollTimer = null;
                    onFinished((resp && resp.data && resp.data.error_summary) || '', !isDone);
                }
            });
        }, 2200);
    }

    window.submitCreateSnapshot = function () {
        var name = (document.getElementById('wlsSnapNameInput').value || '').trim();
        var desc = (document.getElementById('wlsSnapDescInput').value || '').trim();
        var ram = document.getElementById('wlsSnapRamCb').checked ? '1' : '0';
        if (!/^[a-zA-Z][a-zA-Z0-9_-]{1,39}$/.test(name)) {
            showToast(t('snap_name_hint', 'Invalid snapshot name.'), 'error');
            return;
        }
        var btn = document.getElementById('wlsConfirmCreateSnapBtn');
        btn.disabled = true;
        postAjax('createSnapshot', { snapname: name, description: desc, vmstate: ram }, function (st, resp) {
            btn.disabled = false;
            if (st === 200 && resp && resp.success) {
                window.closeCreateSnapModal();
                pollSnapTask((resp.data && resp.data.task_id) || '', 'create');
            } else {
                showToast((resp && resp.error) || t('snap_create_error', 'Failed to create snapshot.'), 'error');
            }
        });
    };

    /* ---------- Backups (Client Area) ---------- */
    window.loadClientBackups = function (forceRefresh) {
        var root = document.getElementById('wlsClientBackupsRoot');
        if (!root) return;
        var btn = document.getElementById('wlsClientBkpRefreshBtn');
        if (btn) { btn.disabled = true; var ic = btn.querySelector('i'); if (ic) ic.classList.add('fa-spin'); }
        if (!bkpsLoaded || forceRefresh) {
            root.innerHTML = '<div class="wls-ca-card" style="text-align:center;padding:48px 20px;"><i class="fas fa-spinner fa-spin" style="font-size:1.6rem;color:var(--wls-ca-accent);"></i></div>';
        }
        postAjax('listBackups', { force: forceRefresh ? '1' : '0' }, function (st, resp) {
            if (btn) { btn.disabled = false; var ic2 = btn.querySelector('i'); if (ic2) ic2.classList.remove('fa-spin'); }
            if (st === 200 && resp && resp.success && resp.data) {
                bkpsLoaded = true;
                bkpsState = resp.data;
                renderBackups(resp.data);
            } else {
                root.innerHTML = '<div class="wls-ca-card" style="text-align:center;padding:40px 20px;color:var(--wls-ca-danger);">'
                    + '<i class="fas fa-exclamation-triangle" style="font-size:1.4rem;display:block;margin-bottom:8px;"></i>'
                    + '<div style="margin-bottom:12px;font-weight:600;">' + esc((resp && resp.error) || t('bkp_load_error', 'Unable to load backups right now.')) + '</div>'
                    + '<button type="button" class="wls-ca-btn wls-ca-btn-sm" onclick="loadClientBackups(true)"><i class="fas fa-redo"></i> ' + esc(t('metrics_retry', 'Retry')) + '</button>'
                    + '</div>';
            }
        });
    };

    function renderBackups(d) {
        var root = document.getElementById('wlsClientBackupsRoot');
        var q = d.quota || { used: 0, limit: 0, remaining: 0 };
        var perms = d.permissions || {};
        var list = d.backups || [];

        var usageTpl = t('snap_quota_usage', '{used} / {limit} Used');
        var remTpl = t('snap_remaining_fmt', 'Remaining: {remaining}');
        var usageStr = usageTpl.replace('{used}', String(q.used)).replace('{limit}', String(q.limit));
        var remStr = remTpl.replace('{remaining}', String(q.remaining));

        var qText = document.getElementById('wlsBkpQuotaText');
        var qFill = document.getElementById('wlsBkpQuotaFill');
        var qRem = document.getElementById('wlsBkpRemainingText');
        if (q.limit <= 0) {
            if (qText) qText.textContent = t('bkp_no_quota_title', 'No Backup Quota Included');
            if (qFill) { qFill.style.width = '0%'; qFill.classList.remove('full'); }
            if (qRem) qRem.textContent = t('bkp_no_quota_badge', 'Not Included');
        } else {
            if (qText) qText.innerHTML = '<bdi class="wls-ca-ltr">' + esc(usageStr) + '</bdi>';
            if (qFill) {
                var pct = Math.min(100, Math.round((q.used / q.limit) * 100));
                qFill.style.width = pct + '%';
                qFill.classList.toggle('full', q.remaining <= 0);
            }
            if (qRem) qRem.textContent = remStr;
        }

        var cBtn = document.getElementById('wlsClientBkpCreateBtn');
        var uBtn = document.getElementById('wlsClientBkpUpgradeBtn');
        var nqBan = document.getElementById('wlsBkpNoQuotaBanner');
        var pBan = document.getElementById('wlsBkpPermBanner');
        var qBan = document.getElementById('wlsBkpQuotaBanner');

        if (nqBan) nqBan.style.display = 'none';
        if (pBan) pBan.style.display = (q.limit > 0 && (!perms.storage_ready || !perms.can_create)) ? 'flex' : 'none';
        if (qBan) qBan.style.display = (q.limit > 0 && perms.can_create && q.remaining <= 0) ? 'flex' : 'none';
        if (cBtn) { cBtn.style.display = (q.limit > 0 && perms.can_create) ? 'inline-flex' : 'none'; cBtn.disabled = !q.can_create_more || !!d.vm_locked; }
        if (uBtn) uBtn.style.display = (q.limit > 0 && q.remaining <= 0) ? 'inline-flex' : 'none';

        if (!list.length) {
            var isNoQuota = (q.limit <= 0);
            var ctaHtml = (isNoQuota && B.configOptionsUpgradeUrl)
                ? ('<div style="margin-top:16px;"><a href="' + esc(B.configOptionsUpgradeUrl) + '" class="wls-ca-btn wls-ca-btn-primary"><i class="fas fa-arrow-up"></i> ' + esc(t('bkp_upgrade_quota', 'Add Backup Quota')) + '</a></div>')
                : '';
            root.innerHTML = '<div class="wls-ca-card" style="text-align:center;padding:48px 22px;">'
                + '<div class="wls-ca-card-icon" style="width:52px;height:52px;font-size:1.35rem;margin:0 auto 12px;"><i class="fas fa-archive"></i></div>'
                + '<h4 style="margin:0 0 6px;font-size:0.98rem;font-weight:700;">' + esc(isNoQuota ? t('bkp_no_quota_title', 'No Backup Quota Included') : t('bkp_empty_title', 'No Backups Yet')) + '</h4>'
                + '<p style="margin:0 auto;max-width:460px;font-size:0.84rem;color:var(--wls-ca-text-muted);">' + esc(isNoQuota ? t('bkp_no_quota', 'You do not have an active backup allowance for this server yet. You can add backup slots below anytime.') : t('bkp_empty_desc', 'Create your first full backup to protect your server data independently of your primary disk.')) + '</p>'
                + ctaHtml
                + '</div>';
            return;
        }

        var html = '<div class="wls-ca-card">';
        for (var i = 0; i < list.length; i++) {
            var b = list[i];
            var badges = '';
            if (b.format) badges += ' <span class="wls-ca-badge wls-ca-badge-neutral">' + esc(b.format) + '</span>';
            if (b.size_human) badges += ' <span class="wls-ca-badge wls-ca-badge-accent wls-ca-tabular"><bdi class="wls-ca-ltr">' + esc(b.size_human) + '</bdi></span>';
            if (b.protected) badges += ' <span class="wls-ca-badge wls-ca-badge-success"><i class="fas fa-lock"></i> ' + esc(t('protected_disk', 'Protected')) + '</span>';

            var acts = '';
            if (perms.can_restore) {
                acts += '<button type="button" class="wls-ca-btn wls-ca-btn-accent-soft wls-ca-btn-sm" data-bkp-restore="' + esc(b.backup_id) + '" data-bkp-label="' + esc(b.label) + '"' + (d.vm_locked ? ' disabled' : '') + '><i class="fas fa-history"></i> ' + esc(t('snap_restore_btn', 'Restore')) + '</button>';
            }
            if (perms.can_delete && !b.protected) {
                acts += '<button type="button" class="wls-ca-btn wls-ca-btn-danger-soft wls-ca-btn-sm" data-bkp-delete="' + esc(b.backup_id) + '" data-bkp-label="' + esc(b.label) + '"' + (d.vm_locked ? ' disabled' : '') + '><i class="fas fa-trash-alt"></i> ' + esc(t('snap_delete_btn', 'Delete')) + '</button>';
            }

            html += '<div class="wls-ca-list-item" style="display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;">'
                + '<div style="min-width:0;flex:1;">'
                + '  <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">'
                + '    <strong class="wls-ca-mono wls-ca-ltr" style="font-size:0.92rem;">' + esc(b.label) + '</strong>' + badges
                + '  </div>'
                + '  <div style="font-size:0.78rem;color:var(--wls-ca-text-muted);margin-top:3px;">'
                + '    <i class="far fa-clock"></i> <bdi class="wls-ca-mono wls-ca-ltr">' + esc(b.ctime_iso || '—') + '</bdi>'
                + (b.notes ? (' &bull; ' + esc(b.notes)) : '')
                + '  </div>'
                + '</div>'
                + (acts ? ('<div style="display:flex;gap:8px;flex-wrap:wrap;">' + acts + '</div>') : '')
                + '</div>';
        }
        html += '</div>';
        root.innerHTML = html;
    }

    window.openCreateBackupModal = function () {
        document.getElementById('wlsBkpModeSelect').value = 'snapshot';
        document.getElementById('wlsBkpNoteInput').value = '';
        document.getElementById('wlsCreateBackupModal').classList.add('open');
    };
    window.closeCreateBackupModal = function () {
        var m = document.getElementById('wlsCreateBackupModal');
        if (m) m.classList.remove('open');
    };

    function pollBackupTask(taskId, opType) {
        var ban = document.getElementById('wlsBkpTaskBanner');
        var restBan = document.getElementById('wlsBkpRestoredBanner');
        if (restBan) restBan.style.display = 'none';
        if (ban) ban.style.display = 'flex';
        if (bkpPollTimer) clearInterval(bkpPollTimer);
        var onDone = function (errSummary, timedOut) {
            if (ban) ban.style.display = 'none';
            if (errSummary) {
                showToast(errSummary, 'error');
            } else if (timedOut) {
                showToast(t('bkp_task_timeout', 'Backup operation is still running in the background. Click Refresh shortly to check status.'), 'info');
            } else if (opType === 'restore') {
                markVmStoppedInUi();
                showToast(t('bkp_restore_done_stopped', 'Backup restored. Your server is stopped — click Power On to start it.'), 'info');
                if (restBan) restBan.style.display = 'flex';
            } else {
                showToast(t('bkp_task_done', 'Backup operation completed successfully.'), 'success');
            }
            window.loadClientBackups(true);
        };
        if (!taskId) {
            setTimeout(function () { onDone('', false); }, 2000);
            return;
        }
        var tries = 0;
        bkpPollTimer = setInterval(function () {
            tries++;
            postAjax('getBackupTask', { task_id: taskId }, function (st, resp) {
                var isDone = !!(resp && resp.success && resp.data && resp.data.done);
                if (isDone || tries > 120) {
                    clearInterval(bkpPollTimer);
                    bkpPollTimer = null;
                    onDone((resp && resp.data && resp.data.error_summary) || '', !isDone);
                }
            });
        }, 3000);
    }

    window.submitCreateBackup = function () {
        var mode = (document.getElementById('wlsBkpModeSelect') || {}).value || 'snapshot';
        var note = ((document.getElementById('wlsBkpNoteInput') || {}).value || '').trim();
        var btn = document.getElementById('wlsConfirmCreateBkpBtn');
        if (btn) btn.disabled = true;
        postAjax('createBackup', { mode: mode, note: note }, function (st, resp) {
            if (btn) btn.disabled = false;
            if (st === 200 && resp && resp.success) {
                window.closeCreateBackupModal();
                pollBackupTask((resp.data && resp.data.task_id) || '', 'create');
            } else {
                showToast((resp && resp.error) || t('bkp_create_error', 'Failed to start backup.'), 'error');
            }
        });
    };

    /* ---------- Cloud Firewall (Client Area) ---------- */
    window.loadClientFirewall = function (forceRefresh) {
        var root = document.getElementById('wlsClientFwRoot');
        if (!root) return;
        var btn = document.getElementById('wlsClientFwRefreshBtn');
        if (btn) { btn.disabled = true; var ic = btn.querySelector('i'); if (ic) ic.classList.add('fa-spin'); }
        if (!fwLoaded || forceRefresh) {
            root.innerHTML = '<div class="wls-ca-card" style="text-align:center;padding:48px 20px;"><i class="fas fa-spinner fa-spin" style="font-size:1.6rem;color:var(--wls-ca-accent);"></i></div>';
        }
        postAjax('getFirewall', null, function (st, resp) {
            if (btn) { btn.disabled = false; var ic2 = btn.querySelector('i'); if (ic2) ic2.classList.remove('fa-spin'); }
            if (st === 200 && resp && resp.success && resp.data) {
                fwLoaded = true;
                fwState = resp.data;
                renderClientFirewall(resp.data);
            } else {
                root.innerHTML = '<div class="wls-ca-card" style="text-align:center;padding:40px 20px;color:var(--wls-ca-danger);">'
                    + '<i class="fas fa-exclamation-triangle" style="font-size:1.4rem;display:block;margin-bottom:8px;"></i>'
                    + '<div style="margin-bottom:12px;font-weight:600;">' + esc((resp && resp.error) || t('fw_load_error', 'Unable to load Cloud Firewall right now.')) + '</div>'
                    + '<button type="button" class="wls-ca-btn wls-ca-btn-sm" onclick="loadClientFirewall(true)"><i class="fas fa-redo"></i> ' + esc(t('metrics_retry', 'Retry')) + '</button>'
                    + '</div>';
            }
        });
    };

    function populateClientFwPresets(d) {
        var sel = document.getElementById('wlsFwPreset');
        if (!sel) return;
        var presets = d.presets || [];
        var html = '';
        for (var i = 0; i < presets.length; i++) {
            var p = presets[i];
            var pTxt = p.fixed_port ? (' (' + p.fixed_port + ')') : '';
            html += '<option value="' + esc(p.key) + '" data-custom="' + (p.custom_port ? '1' : '0') + '">' + esc((p.label || p.key) + pTxt) + '</option>';
        }
        sel.innerHTML = html;
        var myOpt = document.getElementById('wlsFwMyIpOpt');
        if (myOpt) {
            myOpt.textContent = d.client_ip
                ? (t('fw_source_myip', 'My Current IP') + ' (' + d.client_ip + ')')
                : t('fw_source_myip', 'My Current IP');
        }
        window.onClientFwPresetChange();
    }

    function renderClientFirewall(d) {
        var root = document.getElementById('wlsClientFwRoot');
        var addBtn = document.getElementById('wlsClientFwAddRuleBtn');
        var reapBtn = document.getElementById('wlsClientFwReapplyBtn');
        var disBtn = document.getElementById('wlsClientFwDisableBtn');

        populateClientFwPresets(d);

        if (!d.protected || !d.group) {
            if (addBtn) addBtn.style.display = 'none';
            if (reapBtn) reapBtn.style.display = 'none';
            if (disBtn) disBtn.style.display = 'none';

            if (!d.server_usable) {
                root.innerHTML = '<div class="wls-ca-card" style="text-align:center;padding:42px 22px;">'
                    + '<div class="wls-ca-card-icon" style="width:52px;height:52px;font-size:1.35rem;margin:0 auto 12px;"><i class="fas fa-shield-alt"></i></div>'
                    + '<h4 style="margin:0 0 6px;font-size:1rem;font-weight:700;">' + esc(t('fw_unavailable_title', 'Cloud Firewall Unavailable')) + '</h4>'
                    + '<p style="margin:0 auto;max-width:460px;font-size:0.84rem;color:var(--wls-ca-text-muted);">' + esc(t('fw_unavailable_desc', 'Cloud Firewall cannot be activated while this server is not in an active ready state.')) + '</p>'
                    + '</div>';
                return;
            }

            var tpls = [
                { key: 'basic', icon: 'fa-terminal', title: t('fw_tpl_basic', 'Basic (SSH + Ping)'), desc: t('fw_tpl_basic_desc', 'Allows SSH (22) and ICMP ping; blocks all other inbound ports.') },
                { key: 'web', icon: 'fa-globe', title: t('fw_tpl_web', 'Web Server (SSH + HTTP/HTTPS)'), desc: t('fw_tpl_web_desc', 'Allows SSH (22), HTTP (80), HTTPS (443), and ICMP ping.') },
                { key: 'windows', icon: 'fab fa-windows', title: t('fw_tpl_windows', 'Windows (RDP + Ping)'), desc: t('fw_tpl_windows_desc', 'Allows RDP (3389) and ICMP ping; blocks all other inbound ports.') },
                { key: 'empty', icon: 'fa-lock', title: t('fw_tpl_empty', 'Strict (Block All Inbound)'), desc: t('fw_tpl_empty_desc', 'Starts with zero allow rules — add only your exact ports/IPs.') }
            ];
            var cards = '';
            for (var i = 0; i < tpls.length; i++) {
                var tp = tpls[i];
                var icCls = tp.icon.indexOf('fab ') === 0 ? tp.icon : ('fas ' + tp.icon);
                cards += '<div class="wls-ca-list-item" style="display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;">'
                    + '<div style="display:flex;align-items:center;gap:12px;min-width:0;flex:1;">'
                    + '  <div class="wls-ca-card-icon" style="width:38px;height:38px;font-size:0.95rem;"><i class="' + icCls + '"></i></div>'
                    + '  <div><strong style="display:block;font-size:0.88rem;">' + esc(tp.title) + '</strong><span style="font-size:0.78rem;color:var(--wls-ca-text-muted);">' + esc(tp.desc) + '</span></div>'
                    + '</div>'
                    + '<button type="button" class="wls-ca-btn wls-ca-btn-primary wls-ca-btn-sm" data-fw-enable-tpl="' + esc(tp.key) + '"><i class="fas fa-shield-alt"></i> ' + esc(t('fw_enable_btn', 'Enable')) + '</button>'
                    + '</div>';
            }

            root.innerHTML = '<div class="wls-ca-card">'
                + '<div style="margin-bottom:14px;">'
                + '  <h4 style="margin:0 0 4px;font-size:0.98rem;font-weight:700;">' + esc(t('fw_enable_title', 'Activate Cloud Firewall Protection')) + '</h4>'
                + '  <p style="margin:0;font-size:0.83rem;color:var(--wls-ca-text-muted);">' + esc(t('fw_enable_desc', 'Choose a starter profile to activate network-level inbound filtering for this server. You can customize all rules anytime.')) + '</p>'
                + '</div>'
                + cards
                + '</div>';
            return;
        }

        // Protected State
        var g = d.group;
        if (addBtn) { addBtn.style.display = d.can_edit ? 'inline-flex' : 'none'; addBtn.disabled = !g.can_add_rule; }
        if (reapBtn) reapBtn.style.display = d.can_reapply ? 'inline-flex' : 'none';
        if (disBtn) disBtn.style.display = d.can_edit ? 'inline-flex' : 'none';

        var html = '';

        if (d.shared_managed) {
            html += '<div class="wls-ca-banner sev-info" style="margin-bottom:var(--wls-ca-gap);"><i class="fas fa-user-shield" style="margin-top:2px;"></i><span>' + esc(t('fw_managed_readonly', 'This firewall policy is managed by your hosting administrator and shown in read-only mode.')) + '</span></div>';
        }
        if (d.link_state && d.link_state !== 'active') {
            html += '<div class="wls-ca-banner sev-warning" style="margin-bottom:var(--wls-ca-gap);"><i class="fas fa-exclamation-triangle" style="margin-top:2px;"></i><span>' + esc(d.link_state_label || d.link_state) + (d.link_message ? (' — ' + esc(d.link_message)) : '') + '</span></div>';
        }
        if (g.no_ssh) {
            html += '<div class="wls-ca-banner sev-warning" style="margin-bottom:var(--wls-ca-gap);"><i class="fas fa-exclamation-triangle" style="margin-top:2px;"></i><span>' + esc(t('fw_no_ssh_warn', 'No SSH (TCP 22) allow rule is active. Linux SSH access may be blocked until you add an SSH rule.')) + '</span></div>';
        }

        // Policy summary & locked Port 25 card
        var maxR = (d.limits && d.limits.max_rules) ? d.limits.max_rules : 50;
        var stCls = d.link_state === 'active' ? 'wls-ca-badge-success' : 'wls-ca-badge-warning';
        html += '<div class="wls-ca-card" style="margin-bottom:var(--wls-ca-gap);">'
            + '<div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:12px;">'
            + '  <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">'
            + '    <span class="wls-ca-badge ' + stCls + '"><i class="fas fa-shield-alt"></i> ' + esc(d.link_state_label || d.link_state || t('active_badge', 'Active')) + '</span>'
            + '    <span class="wls-ca-badge wls-ca-badge-neutral">' + esc(t('fw_default_drop', 'Default Inbound: DROP')) + '</span>'
            + '    <span class="wls-ca-badge wls-ca-badge-accent wls-ca-tabular"><bdi class="wls-ca-ltr">' + esc(String(g.rules_count || 0) + ' / ' + String(maxR)) + '</bdi> ' + esc(t('fw_rules_word', 'Rules')) + '</span>'
            + '  </div>'
            + (d.client_ip ? ('<span style="font-size:0.78rem;color:var(--wls-ca-text-muted);">' + esc(t('fw_your_ip', 'Your IP')) + ': <bdi class="wls-ca-mono wls-ca-ltr" style="font-weight:700;color:var(--wls-ca-text);">' + esc(d.client_ip) + '</bdi></span>') : '')
            + '</div>'
            + '<div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;padding:10px 12px;border-radius:9px;background:var(--wls-ca-warning-soft);border:1px solid var(--wls-ca-warning-border);font-size:0.8rem;">'
            + '  <span><i class="fas fa-lock" style="color:var(--wls-ca-warning);margin-inline-end:6px;"></i>' + esc(t('fw_smtp_locked', 'Outbound SMTP (TCP 25) is blocked at network level to prevent spam abuse.')) + '</span>'
            + '  <span class="wls-ca-badge wls-ca-badge-warning wls-ca-mono wls-ca-ltr">OUT TCP 25 DROP</span>'
            + '</div>'
            + '</div>';

        // Inbound Rules List (IPv4 + IPv6)
        var allRules = ((g.rules && g.rules.ipv4) ? g.rules.ipv4 : []).concat((g.rules && g.rules.ipv6) ? g.rules.ipv6 : []);
        html += '<div class="wls-ca-card">';
        html += '<div class="wls-ca-card-head"><div class="wls-ca-card-title-wrap"><div class="wls-ca-card-icon"><i class="fas fa-list-ul"></i></div><div><h4 class="wls-ca-card-title">' + esc(t('fw_inbound_rules', 'Inbound Allow Rules (IN ACCEPT)')) + '</h4></div></div></div>';
        if (!allRules.length) {
            html += '<div style="text-align:center;padding:28px 14px;color:var(--wls-ca-text-muted);font-size:0.84rem;">' + esc(t('fw_no_rules', 'No inbound allow rules defined yet. All incoming connections are currently blocked.')) + '</div>';
        } else {
            for (var r = 0; r < allRules.length; r++) {
                var rl = allRules[r];
                var famBadge = Number(rl.family) === 6 ? 'wls-ca-badge-accent' : 'wls-ca-badge-neutral';
                var protoTxt = String(rl.proto || '').toUpperCase() + (rl.port_display ? (' / ' + rl.port_display) : '');
                html += '<div class="wls-ca-list-item" style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">'
                    + '<div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;min-width:0;flex:1;">'
                    + '  <span class="wls-ca-badge ' + famBadge + ' wls-ca-ltr">IPv' + esc(rl.family) + '</span>'
                    + '  <strong style="font-size:0.88rem;">' + esc(rl.label || rl.preset) + '</strong>'
                    + '  <span class="wls-ca-badge wls-ca-badge-neutral wls-ca-mono wls-ca-ltr">' + esc(protoTxt) + '</span>'
                    + '  <span class="wls-ca-mono wls-ca-ltr" style="font-size:0.8rem;color:var(--wls-ca-text-2);"><i class="fas fa-arrow-right" style="opacity:0.5;margin-inline-end:4px;"></i>' + esc(rl.source_display || rl.source || 'Any') + '</span>'
                    + (rl.note ? ('<span style="font-size:0.76rem;color:var(--wls-ca-text-muted);">&bull; ' + esc(rl.note) + '</span>') : '')
                    + '</div>'
                    + (d.can_edit ? ('<button type="button" class="wls-ca-btn wls-ca-btn-danger-soft wls-ca-btn-sm" data-fw-del-rule="' + esc(rl.id) + '"><i class="fas fa-trash-alt"></i> ' + esc(t('delete', 'Delete')) + '</button>') : '')
                    + '</div>';
            }
        }
        html += '</div>';
        root.innerHTML = html;
    }

    window.openClientFwRuleModal = function () {
        document.getElementById('wlsFwFamily').value = '4';
        document.getElementById('wlsFwPort').value = '';
        document.getElementById('wlsFwSourceType').value = 'any';
        document.getElementById('wlsFwSource').value = '';
        document.getElementById('wlsFwNote').value = '';
        window.onClientFwPresetChange();
        window.onClientFwSourceChange();
        document.getElementById('wlsClientFwRuleModal').classList.add('open');
    };
    window.closeClientFwRuleModal = function () {
        var m = document.getElementById('wlsClientFwRuleModal');
        if (m) m.classList.remove('open');
    };
    window.onClientFwPresetChange = function () {
        var sel = document.getElementById('wlsFwPreset');
        var opt = sel && sel.options[sel.selectedIndex];
        var isCustom = opt && opt.getAttribute('data-custom') === '1';
        var wrap = document.getElementById('wlsFwPortWrap');
        if (wrap) wrap.style.display = isCustom ? '' : 'none';
    };
    window.onClientFwSourceChange = function () {
        var st = (document.getElementById('wlsFwSourceType') || {}).value || 'any';
        var wrap = document.getElementById('wlsFwCidrWrap');
        if (wrap) wrap.style.display = (st === 'cidr') ? '' : 'none';
    };
    window.submitClientFwRule = function () {
        var btn = document.getElementById('wlsFwSubmitRuleBtn');
        if (btn) btn.disabled = true;
        postAjax('addFirewallRule', {
            family: document.getElementById('wlsFwFamily').value,
            preset: document.getElementById('wlsFwPreset').value,
            port: document.getElementById('wlsFwPort').value,
            source_type: document.getElementById('wlsFwSourceType').value,
            source: document.getElementById('wlsFwSource').value,
            note: document.getElementById('wlsFwNote').value
        }, function (st, resp) {
            if (btn) btn.disabled = false;
            if (st === 200 && resp && resp.success) {
                window.closeClientFwRuleModal();
                var msg = t('fw_rule_added', resp.message || 'Rule added.');
                if (resp.data && resp.data.smtp_warning) msg += ' (' + t('fw_smtp_locked', 'Outbound SMTP TCP 25 remains blocked.') + ')';
                showToast(msg, 'success');
                window.loadClientFirewall(true);
            } else {
                showToast((resp && resp.error) || t('fw_action_error', 'Failed to add rule.'), 'error');
            }
        });
    };
    window.reapplyClientFirewall = function () {
        showLoading(true);
        postAjax('reapplyFirewall', null, function (st, resp) {
            showLoading(false);
            if (st === 200 && resp && resp.success) {
                showToast(t('fw_reapplied_ok', resp.message || 'Firewall reapplied.'), 'success');
                window.loadClientFirewall(true);
            } else {
                showToast((resp && resp.error) || t('fw_action_error', 'Failed to reapply firewall.'), 'error');
            }
        });
    };
    window.disableClientFirewall = function () {
        openConfirmModal(t('fw_disable', 'Disable Firewall'), t('fw_confirm_disable', 'Disable Cloud Firewall and remove all custom rules for this server?'), t('fw_disable', 'Disable'), true, function () {
            showLoading(true);
            postAjax('disableFirewall', null, function (st, resp) {
                showLoading(false);
                if (st === 200 && resp && resp.success) {
                    showToast(t('fw_disabled_ok', resp.message || 'Cloud Firewall disabled.'), 'success');
                    window.loadClientFirewall(true);
                } else {
                    showToast((resp && resp.error) || t('fw_action_error', 'Failed to disable firewall.'), 'error');
                }
            });
        });
    };

    /* ---------- Network Interfaces & rDNS ---------- */
    window.openAddNetworkModal = function () { document.getElementById('addNetworkModal').classList.add('open'); };
    window.closeAddNetworkModal = function () { document.getElementById('addNetworkModal').classList.remove('open'); };

    window.addNetworkInterface = function () {
        var btn = document.getElementById('confirmAddIfaceBtn');
        if (btn) btn.disabled = true;
        postAjax('addNetworkInterface', null, function (st, resp) {
            if (btn) btn.disabled = false;
            window.closeAddNetworkModal();
            if (st === 200 && resp && resp.success) {
                showToast(t('syncing_progress', resp.message || 'Syncing...'), 'success');
                setTimeout(function () { window.syncVMData(); }, 1800);
            } else {
                showToast((resp && resp.error) || t('iface_add_failed', 'Failed to add network interface.'), 'error');
            }
        });
    };

    /* ---------- Hostname / Label ---------- */
    window.openHostnameModal = function () { document.getElementById('hostnameModal').classList.add('open'); };
    window.closeHostnameModal = function () { document.getElementById('hostnameModal').classList.remove('open'); };

    function submitHostnameUpdate(val) {
        var clean = String(val || '').trim();
        if (!clean || !/^[a-zA-Z0-9.-]{2,253}$/.test(clean)) {
            showToast(t('enter_hostname', 'Please enter a valid hostname.'), 'error');
            return;
        }
        showLoading(true);
        postAjax('updateLabel', { label: clean }, function (st, resp) {
            showLoading(false);
            if (st === 200 && resp && resp.success) {
                var disp = document.getElementById('server-hostname-display');
                if (disp) disp.textContent = clean;
                var sl = document.getElementById('server-label');
                if (sl) sl.value = clean;
                window.closeHostnameModal();
                showToast(t('hostname_updated', resp.message || 'Hostname updated successfully'), 'success');
            } else {
                showToast((resp && resp.error) || t('hostname_update_failed', 'Failed to update hostname.'), 'error');
            }
        });
    }
    window.saveHostname = function () { submitHostnameUpdate(document.getElementById('hostname-input').value); };
    window.updateLabel = function () { submitHostnameUpdate(document.getElementById('server-label').value); };

    /* ---------- Rebuild OS Picker ---------- */
    function loadTemplates() {
        var box = document.getElementById('os-templates');
        if (!box) return;
        box.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:38px;color:var(--wls-ca-text-muted);"><i class="fas fa-spinner fa-spin" style="font-size:1.6rem;color:var(--wls-ca-accent);display:block;margin-bottom:10px;"></i>' + esc(t('loading_templates', 'Loading operating systems...')) + '</div>';
        postAjax('getTemplates', null, function (st, resp) {
            if (st === 200 && resp && resp.success) {
                templatesLoaded = true;
                renderOsFamilies(resp.linux || {}, resp.windows || {});
            } else {
                box.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:36px;color:var(--wls-ca-danger);">'
                    + '<div style="margin-bottom:12px;">' + esc((resp && resp.error) || t('templates_load_error', 'Failed to load operating systems.')) + '</div>'
                    + '<button type="button" class="wls-ca-btn wls-ca-btn-sm" onclick="window.reloadWlsTemplates()"><i class="fas fa-redo"></i> ' + esc(t('metrics_retry', 'Retry')) + '</button>'
                    + '</div>';
            }
        });
    }
    window.reloadWlsTemplates = function () { templatesLoaded = false; loadTemplates(); };

    function renderOsFamilies(linuxFams, winFams) {
        var box = document.getElementById('os-templates');
        var all = [];
        Object.keys(linuxFams).forEach(function (k) { all.push({ key: k, fam: linuxFams[k], isWin: false }); });
        Object.keys(winFams).forEach(function (k) { all.push({ key: k, fam: winFams[k], isWin: true }); });
        if (!all.length) {
            box.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:36px;color:var(--wls-ca-text-muted);">' + esc(t('no_templates', 'No templates available.')) + '</div>';
            return;
        }
        var html = '';
        all.forEach(function (entry) {
            var fam = entry.fam || {};
            var versions = fam.versions || [];
            var opts = '<option value="">' + esc(t('select_version', 'Select version...')) + '</option>';
            versions.forEach(function (v) {
                opts += '<option value="' + esc(v.id) + '">' + esc(v.name) + '</option>';
            });
            html += '<div class="wls-ca-os-card" data-os-family="' + esc(entry.key) + '">'
                + '<div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;">'
                + '  <i class="' + (entry.isWin ? 'fab fa-windows' : 'fab fa-linux') + '" style="font-size:1.35rem;color:var(--wls-ca-accent);"></i>'
                + '  <strong style="font-size:0.9rem;">' + esc(fam.name || entry.key) + '</strong>'
                + '</div>'
                + '<select class="wls-ca-input wls-os-version-select">' + opts + '</select>'
                + '</div>';
        });
        box.innerHTML = html;
    }

    window.checkRebuildButton = function () {
        var tpl = (document.getElementById('selected-template-id') || {}).value || '';
        var chk = !!(document.getElementById('rebuild-confirm') && document.getElementById('rebuild-confirm').checked);
        var btn = document.getElementById('rebuild-btn');
        if (btn) btn.disabled = !(tpl && chk);
    };

    window.rebuildVM = function () {
        var tpl = (document.getElementById('selected-template-id') || {}).value || '';
        if (!tpl) { showToast(t('rebuild_select_os', 'Please select an operating system.'), 'error'); return; }
        openConfirmModal(t('rebuild_now', 'Reinstall OS Now'), t('rebuild_warning_desc', 'All data will be erased.'), t('rebuild_now', 'Reinstall OS Now'), true, function () {
            showLoading(true);
            postAjax('rebuild', { template: tpl }, function (st, resp) {
                showLoading(false);
                if (st === 200 && resp && resp.success) {
                    showToast(t('rebuild_started', 'OS reinstallation started'), 'success');
                    startOperationBanner('rebuilding');
                } else {
                    showToast((resp && resp.error) || t('rebuild_failed', 'OS reinstallation failed.'), 'error');
                }
            });
        });
    };

    /* ---------- Pending Provisioning 4-Step Tracker ---------- */
    window.pollProvisioningStatus = function (manual) {
        var btn = document.getElementById('btnCheckProvStatus');
        if (btn && manual) btn.disabled = true;
        postAjax('getVMData', null, function (st, resp) {
            if (btn && manual) btn.disabled = false;
            if (st === 200 && resp && resp.success) {
                var d = resp.data || resp;
                var stage = d.stage || '';
                if (d.ready || stage === 'ready') {
                    window.location.reload();
                    return;
                }
                var order = ['queued', 'allocating', 'installing', 'ready'];
                var idx = order.indexOf(stage);
                if (idx >= 0) {
                    document.querySelectorAll('#provStepsTracker .wls-ca-step').forEach(function (el, i) {
                        el.classList.toggle('done', i < idx);
                        el.classList.toggle('active', i === idx);
                    });
                }
            }
        });
    };

    /* ---------- Delegated Event Listeners (Zero inline XSS) ---------- */
    document.addEventListener('click', function (e) {
        var tabBtn = e.target.closest('#wls-ca-root .wls-ca-tab');
        if (tabBtn) {
            window.switchWlsTab(tabBtn.getAttribute('data-tab'));
            return;
        }
        var copyBtn = e.target.closest('#wls-ca-root [data-copy]');
        if (copyBtn) {
            copyText(copyBtn.getAttribute('data-copy'));
            return;
        }
        var rdnsBtn = e.target.closest('#wls-ca-root [data-save-rdns]');
        if (rdnsBtn) {
            var ip = rdnsBtn.getAttribute('data-save-rdns');
            var inp = document.querySelector('#wls-ca-root .rdns-input[data-ip="' + ip + '"]');
            var val = inp ? inp.value.trim() : '';
            showLoading(true);
            postAjax('updateRDNS', { ip: ip, rdns: val }, function (st, resp) {
                showLoading(false);
                if (st === 200 && resp && resp.success) showToast(t('rdns_updated', 'rDNS updated.'), 'success');
                else showToast((resp && resp.error) || t('rdns_update_failed', 'Failed to update rDNS.'), 'error');
            });
            return;
        }
        var delIfaceBtn = e.target.closest('#wls-ca-root [data-del-iface]');
        if (delIfaceBtn) {
            var ifaceName = delIfaceBtn.getAttribute('data-del-iface');
            openConfirmModal(t('delete', 'Delete'), t('iface_delete_confirm', 'Are you sure you want to delete this network interface?') + ' (' + ifaceName + ')', t('delete', 'Delete'), true, function () {
                showLoading(true);
                postAjax('deleteNetworkInterface', { interfaceName: ifaceName }, function (st, resp) {
                    showLoading(false);
                    if (st === 200 && resp && resp.success) {
                        showToast(t('sync_success', resp.message || 'Deleted'), 'success');
                        setTimeout(function () { window.syncVMData(); }, 1500);
                    } else {
                        showToast((resp && resp.error) || t('iface_delete_failed', 'Failed to delete interface.'), 'error');
                    }
                });
            });
            return;
        }
        var snapRest = e.target.closest('#wls-ca-root [data-snap-restore]');
        if (snapRest) {
            var rName = snapRest.getAttribute('data-snap-restore');
            var rMsg = t('snap_confirm_restore', 'Restore server to snapshot "%s"?').replace('%s', rName);
            openConfirmModal(t('snap_restore_btn', 'Restore'), rMsg, t('snap_restore_btn', 'Restore'), true, function () {
                showLoading(true);
                postAjax('rollbackSnapshot', { snapname: rName }, function (st, resp) {
                    showLoading(false);
                    if (st === 200 && resp && resp.success) pollSnapTask((resp.data && resp.data.task_id) || '', 'rollback');
                    else showToast((resp && resp.error) || t('snap_restore_error', 'Snapshot restore failed.'), 'error');
                });
            });
            return;
        }
        var snapDel = e.target.closest('#wls-ca-root [data-snap-delete]');
        if (snapDel) {
            var dName = snapDel.getAttribute('data-snap-delete');
            var dMsg = t('snap_confirm_delete', 'Delete snapshot "%s"?').replace('%s', dName);
            openConfirmModal(t('snap_delete_btn', 'Delete'), dMsg, t('snap_delete_btn', 'Delete'), true, function () {
                showLoading(true);
                postAjax('deleteSnapshot', { snapname: dName }, function (st, resp) {
                    showLoading(false);
                    if (st === 200 && resp && resp.success) pollSnapTask((resp.data && resp.data.task_id) || '', 'delete');
                    else showToast((resp && resp.error) || t('snap_delete_error', 'Snapshot delete failed.'), 'error');
                });
            });
            return;
        }
        var fwDel = e.target.closest('#wls-ca-root [data-fw-del-rule]');
        if (fwDel) {
            var rid = fwDel.getAttribute('data-fw-del-rule');
            openConfirmModal(t('delete', 'Delete'), t('fw_confirm_delete_rule', 'Delete this inbound firewall rule?'), t('delete', 'Delete'), true, function () {
                showLoading(true);
                postAjax('deleteFirewallRule', { rule_id: rid }, function (st, resp) {
                    showLoading(false);
                    if (st === 200 && resp && resp.success) {
                        showToast(t('fw_rule_deleted', resp.message || 'Rule deleted.'), 'success');
                        window.loadClientFirewall(true);
                    } else {
                        showToast((resp && resp.error) || t('fw_action_error', 'Firewall operation failed.'), 'error');
                    }
                });
            });
            return;
        }
        var bkpRest = e.target.closest('#wls-ca-root [data-bkp-restore]');
        if (bkpRest) {
            var rId = bkpRest.getAttribute('data-bkp-restore');
            var rLbl = bkpRest.getAttribute('data-bkp-label') || rId;
            var rMsg = t('bkp_confirm_restore', 'Restore server from backup "%s"? All current data will be overwritten and the server will remain stopped after restore.').replace('%s', rLbl);
            openConfirmModal(t('snap_restore_btn', 'Restore'), rMsg, t('snap_restore_btn', 'Restore'), true, function () {
                showLoading(true);
                postAjax('restoreBackup', { backup_id: rId }, function (st, resp) {
                    showLoading(false);
                    if (st === 200 && resp && resp.success) pollBackupTask((resp.data && resp.data.task_id) || '', 'restore');
                    else showToast((resp && resp.error) || t('bkp_restore_error', 'Backup restore failed.'), 'error');
                });
            });
            return;
        }
        var bkpDel = e.target.closest('#wls-ca-root [data-bkp-delete]');
        if (bkpDel) {
            var dId = bkpDel.getAttribute('data-bkp-delete');
            var dLbl = bkpDel.getAttribute('data-bkp-label') || dId;
            var dMsg = t('bkp_confirm_delete', 'Permanently delete backup "%s"? This frees 1 backup slot.').replace('%s', dLbl);
            openConfirmModal(t('snap_delete_btn', 'Delete'), dMsg, t('snap_delete_btn', 'Delete'), true, function () {
                showLoading(true);
                postAjax('deleteBackup', { backup_id: dId }, function (st, resp) {
                    showLoading(false);
                    if (st === 200 && resp && resp.success) {
                        if (resp.data && resp.data.done) { showToast(t('bkp_task_done', 'Backup deleted.'), 'success'); window.loadClientBackups(true); }
                        else pollBackupTask((resp.data && resp.data.task_id) || '', 'delete');
                    } else {
                        showToast((resp && resp.error) || t('bkp_delete_error', 'Backup deletion failed.'), 'error');
                    }
                });
            });
            return;
        }
        var fwEnBtn = e.target.closest('#wls-ca-root [data-fw-enable-tpl]');
        if (fwEnBtn) {
            var tplKey = fwEnBtn.getAttribute('data-fw-enable-tpl');
            showLoading(true);
            postAjax('enableFirewall', { template: tplKey }, function (st, resp) {
                showLoading(false);
                if (st === 200 && resp && resp.success) {
                    showToast(t('fw_enabled_ok', resp.message || 'Cloud Firewall enabled!'), 'success');
                    window.loadClientFirewall(true);
                } else {
                    showToast((resp && resp.error) || t('fw_action_error', 'Failed to enable Cloud Firewall.'), 'error');
                }
            });
            return;
        }
    });

    document.addEventListener('change', function (e) {
        if (e.target && e.target.classList && e.target.classList.contains('wls-os-version-select')) {
            var val = e.target.value;
            document.querySelectorAll('#wls-ca-root .wls-os-version-select').forEach(function (sel) {
                if (sel !== e.target) sel.value = '';
                var card = sel.closest('.wls-ca-os-card');
                if (card) card.classList.toggle('selected', sel === e.target && !!val);
            });
            var hid = document.getElementById('selected-template-id');
            if (hid) hid.value = val;
            window.checkRebuildButton();
        }
    });

    document.addEventListener('keyup', function (e) {
        if (e.key === 'Escape') {
            window.closeWlsConfirmModal();
            window.closeHostnameModal();
            window.closeCreateSnapModal();
            window.closeAddNetworkModal();
            window.closeClientFwRuleModal();
            window.closeCreateBackupModal();
        }
    });

    /* ---------- Init ---------- */
    function init() {
        captureInitialSurfaceVars();
        resolveInitialTheme();

        if (B.themeMode === 'auto') {
            var refreshAutoTheme = function () {
                var hasUserPref = false;
                if (B.allowThemeToggle) {
                    try { hasUserPref = !!localStorage.getItem('wls_ca_user_theme'); } catch (e) {}
                }
                if (!hasUserPref) applyResolvedTheme(detectHostWhmcsTheme(), true);
            };
            if (window.matchMedia) {
                try {
                    var mq = window.matchMedia('(prefers-color-scheme: dark)');
                    if (mq.addEventListener) mq.addEventListener('change', refreshAutoTheme);
                    else if (mq.addListener) mq.addListener(refreshAutoTheme);
                } catch (e) {}
            }
            if (window.MutationObserver) {
                try {
                    var mo = new MutationObserver(refreshAutoTheme);
                    var obsCfg = { attributes: true, attributeFilter: ['class', 'data-bs-theme', 'data-theme', 'data-color-scheme'] };
                    if (document.documentElement) mo.observe(document.documentElement, obsCfg);
                    if (document.body) mo.observe(document.body, obsCfg);
                } catch (e) {}
            }
        }

        if (B.hideWhmcsSidebar) {
            document.querySelectorAll('.primary-content, .main-content').forEach(function (el) {
                el.classList.remove('col-md-9', 'col-lg-8', 'col-lg-9', 'col-xl-9');
                el.classList.add('col-md-12', 'col-lg-12', 'col-xl-12');
            });
        }

        try {
            var savedRail = localStorage.getItem('wls_ca_rail');
            if (savedRail === 'collapsed') {
                var root = document.getElementById('wls-ca-root');
                if (root) root.setAttribute('data-wls-rail', 'collapsed');
            }
        } catch (e) {}

        if (B.showVMDetails && B.defaultTab && B.defaultTab !== 'overview') {
            window.switchWlsTab(B.defaultTab);
        }

        if (B.showVMDetails && (B.isVMLocked || lockedStates.indexOf(String(B.vmStatus || '').toLowerCase()) !== -1)) {
            startOperationBanner(B.vmStatus);
        }

        if (!B.showVMDetails && B.serviceStatus !== 'Terminated' && B.serviceStatus !== 'Cancelled' && B.serviceStatus !== 'Suspended' && !B.unpaidInvoiceId) {
            setInterval(function () {
                if (!document.hidden) window.pollProvisioningStatus(false);
            }, 15000);
        }
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
</script>
{/literal}
