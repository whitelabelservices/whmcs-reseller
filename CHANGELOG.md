# Changelog

## [1.2.0] - 2026-12-17

### Security
- Removed exposed legacy endpoints and dead files (`ajax/*`, `assets/pve-console-bridge.html`, `lib/console_ws_proxy.php`, `api.htm`, unused `.tpl` files).
- Disabled reseller-token leaking `ServiceSingleSignOn` and stripped plaintext passwords from `getVMStatus` polling responses and customer-facing logs.
- Encrypted `mod_wls_tokens` (`access_token`, `refresh_token`), `mod_wls_vps.password`, and `tblhosting.password` using WHMCS `encrypt()` / `decrypt()`.
- Enforced strict TLS verification (`CURLOPT_SSL_VERIFYPEER => true`, `CURLOPT_SSL_VERIFYHOST => 2`) across every cURL request in the module.
- Hardened admin and client authentication (`wls_bootstrap.php`, `wls_client_auth.php`): active admin + addon role check, WHMCS 7/8/9 client sub-account `manageproducts` permission check, CSRF token verification on all state-changing POST/AJAX endpoints, API path segment sanitization, and output escaping (`wls_e` / `wlsEsc`) to prevent stored/DOM XSS.
- Removed `define('ADMINAREA', true)` from module-internal admin/AJAX scripts so WHMCS `init.php` works reliably on both default `/admin` and custom `$customadminpath` installations.

### Added
- **Multi-Location Proxmox Console Routing (`lib/WlsClusterConsole.php`):** Dynamic cluster registry via Cloudflare KV + Worker (`https://whmcs.whitelabelservices.us`) supporting TR (Istanbul), DE (Frankfurt), and US (New York) clusters with live Proxmox node discovery (`/api2/json/cluster/resources?type=vm`) resilient to live migration / HA failover.
- **NOC Telemetry Headers (`lib/WlsTelemetry.php`):** Standard `X-WLS-Client`, `X-WLS-Module-Version`, `X-WLS-WHMCS-Version`, `X-WLS-PHP-Version`, `X-WLS-Install-ID`, and `X-WLS-Action` headers on all portal API calls.
- **3-Location Product Integration & Bulk Import (`lib/WlsCatalogHelper.php`, `admin/pricing.php`, `admin/ajax/pricing.php`):** Interactive TR/DE/US location cards, auto-grouping by location (`Cloud VPS - Türkiye / Germany / USA`), white-label brand prefixing, bulk selection with progress bar, `sync_config_options`, Cloud Flex (`sliderinput` + `servergroupselector`), and annual-only LXC Container support.
- **1-IP Included Dropdown (`ipamlimit`):** Converted `IP Address` configurable option to WHMCS Dropdown (`1 IP Address (Included) = $0.00`, `2..5 IP Addresses = (n-1) × unit_price`) across cart, order creation, and upgrades.
- **Service Capability Discovery (`lib/WlsCapabilities.php`):** Cached `/api/service/{id}/methods` parser gating optional UI capabilities cleanly.
- **Portal Billing Features:** Direct Invoice PDF download (`admin/ajax/invoice_pdf.php`) and Add Funds modal (`admin/ajax/addfunds.php`) on the Admin Dashboard, plus Cloudflare KV cluster status & cache refresh in `admin/settings.php`.
- **Smart Provisioning Queue & Order Error Handling:** Tiered backoff (`0-30m`, `5m`, `15m`, `1h`), cron lock, automatic stop on cancelled/terminated portal services, configurable delay alert threshold (`provisioning_alert_hours`), structured portal error parser (`coupon_not_applicable_1`, balance, stock, etc.), optional `promo_fallback_retry`, and per-product `NONE` coupon opt-out.

### Fixed
- **WHMCS 7 / 8 / 8.10+ (Smarty 4) / 9 & PHP 7.4 – 8.4 Compatibility:** Removed raw PHP Smarty modifiers (`|ucfirst`, `|strpos`, `|@count`, `count()`, nested `{assign}`), escaped JS regex braces (`{ldelim}`/`{rdelim}`), fixed `empty($collection)` checks across admin queues, and verified zero lint errors across PHP 7.4, 8.1, 8.2, 8.3, and 8.4.
- **Native WHMCS Multi-Language & 13-Language Product Groups (`lib/WlsLang.php`, `lang/*.php`, `lib/WlsCatalogHelper.php`):** Replaced custom client-area EN/TR buttons with WHMCS's native client language system (`$_SESSION['Language']` → client profile language → WHMCS system language → `english`), shipping 8 built-in module language files (`english`, `turkish`, `german`, `french`, `spanish`, `russian`, `arabic`, `azerbaijani`) with full WHMCS `lang/overrides/` (`$_LANG['wls_*']`) support; auto-created location product groups now seed `tbldynamic_translations` for 13 WHMCS languages automatically.
- **Client Area UX & White-Labeling (`templates/clientarea.tpl`):** Removed upstream `WLS Service ID` / upstream `Order Number` customer leaks; added distinct Unpaid Invoice vs 4-step live AJAX Provisioning tracker; added location badge, bandwidth summary, responsive mobile grids, and calm `Protected` boot-disk badge.
- **Lifecycle & Hooks:** Implemented `SuspendAccount` (`/stop`), `UnsuspendAccount` (`/start`), and `Renew` (`/renew`); fixed `ConvertBillingCycle('Semi-Annually' => 's')`; scoped `InvoicePaid` upgrade queueing strictly to real `Upgrade` items; fixed slider/qty multi-cycle pricing multipliers and multi-currency exchange rate conversion; replaced all legacy `tblservers.active = 1` lookups with `disabled = 0` ordered by `active DESC`.
