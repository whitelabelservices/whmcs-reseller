# Changelog

## [1.3.3] - 2026-12-29

### Fixed
- **Console Proxy Deduplication & HTTP 429 Handling (`lib/WlsClusterConsole.php`):**
  - Deduplicated candidate `api_host:api_port` endpoints in `prepareConsoleSession()` so clusters sharing the same reverse proxy (e.g., `us-nyc-1` and `us-nyc-2` on `console-nyc:443`) are never probed twice in a single request.
  - Stopped retrying remaining credentials on the same host immediately on `HTTP 429` (both `/access/ticket` and `/cluster/resources`), and preserved the first `HTTP 429` rate-limit message instead of letting a later non-owning cluster's `401` mask it.

## [1.3.2] - 2026-12-25

### Fixed
- **Nested VPS & Cloud Categories Discovery (`admin/ajax/pricing.php`, `WhiteLabelServices.php`):**
  - Fixed `get_categories` dropping supported subcategories (e.g., `vps`, `cloud`, `clouds`, `containers`, or `#77`) when nested under an unsupported parent category slug (e.g., `sunucu-hizmetleri`). Added recursive category traversal with ID deduplication, `strtolower(trim(...))` slug matching, and accurate `is_reseller_exclusive` / `discount_eligible` metadata for both promoted and nested `#77` subcategories.
  - Updated `get_products` to search nested `subcategories` recursively (case-insensitively) when selecting the default category and resolving `$selectedCategorySlug` for a requested `category_id`.
  - Updated `WhiteLabelServices_ConfigOptions()` to walk nested `subcategories` recursively with ID deduplication, `strtolower(trim(...))` slug matching, `#77` support, and safe handling of unexpected location codes.

## [1.3.1] - 2026-12-24

### Added & Fixed
- **Live Reseller Tier Net Cost Application (`lib/WlsResellerProgram.php`, `admin/ajax/pricing.php`, `admin/pricing.php`):**
  - Added `WlsResellerProgram::getActiveDiscountInfo()` and `applyDiscountToPrice()` after live API verification confirmed that `/api/category/{id}/product` and `/api/order/{id}` return un-discounted list prices while `/api/reseller/services` bills at the active tier discount rate (and `#77` stays at fixed base pricing).
  - Updated **Products & Locations** (`get_products`, `update_price`, `create_product`) to automatically apply the active reseller tier discount to standard-category recurring costs and selling prices (rounding only after `discount × margin × FX`), while keeping setup fees and Reseller Exclusive (`#77`) products strictly undiscounted.
  - Added a conservative `promo_override` safeguard: when a global `promo_code` is configured in settings, coupons replace (never stack with) reseller discounts, so effective discount falls back to `0%` and list cost is shown with an explanatory banner.
  - Updated `renderMatched()` and `renderUnmatched()` to display strikethrough list prices alongside a green discount badge (`-10%` / `-%10`) above bold net reseller costs.

## [1.3.0] - 2026-12-24

### Added
- **Reseller Program & Discount API Integration (`lib/WlsResellerProgram.php`, `admin/ajax/reseller.php`, `admin/reseller.php`, `admin/includes/layout.php`, `admin/index.php`):**
  - Integrated all 6 Reseller API endpoints (`/api/reseller`, `/plans`, `/services`, `/history`, `/packages`, `POST /apply`) with strict TLS, `CURLPROTO_HTTPS` guard, HTTP 200 `error`-array detection, `success === true` validation, terminal auth-error retry prevention (`owner_only`, `wronglogin`, `invalid_brand_host`, `program_not_available`), and 10–15 minute per-`server_id` caching with 60 KB `TEXT`-column protection and explicit key invalidation.
  - Added full bilingual (TR/EN) **Reseller Program** admin console handling all 7 statuses (`none`, `applied`, `active`, `refused`, `closed`, `on_hold`, `unavailable`), dynamic tier cards & milestone stepper (`Starter` / `Silver` / `Gold`), next-tier progress bar, 30-day downgrade warning, Gold fast-track top-up deep link (`index.php?add_funds=<amount>`), promo-code override warning, qualifying services table, history timeline (`joined`, `upgrade`, `downgrade`, `topup`, `granted`, `applied`, `closed`), and validated application form with live `0 / 1000` counter.
  - Added compact cached **Reseller Tier** status strip on the Dashboard and sidebar navigation entry.
- **Reseller-Exclusive Category `#77` Isolation (`admin/ajax/pricing.php`, `admin/pricing.php`, `WhiteLabelServices.php`):**
  - Added dedicated **Reseller Exclusive (`#77`)** listing in **Products & Locations**, always exposed even if omitted from `/api/category` (including `subcategories` and `WhiteLabelServices_RunCatalogSpecSync()`).
  - Enforced non-discountable base-price messaging (`Bayiye Özel · Ek İndirim Yok`), persisted imported `#77` product IDs so badges stay accurate across every category view, added dedicated `group_mode: 'reseller'` (`Reseller Exclusive VPS`) with default hidden-draft import and live selling-price preview on `admin/reseller.php`, and excluded `#77` products from retail `wls_auto_link_upgrade_ladders()`.

### Fixed & Improved
- **Security, State & Accessibility Remediation (`admin/reseller.php`, `admin/ajax/reseller.php`, `admin/pricing.php`, `admin/index.php`):**
  - Enforced `XMLHttpRequest` and CSRF checks on `apply`, `refresh`, and `overview` with `force=1`, safe `json_encode()` output wrapper, sanitized exception messages, and partial `section_errors` reporting.
  - Fixed `unavailable` -> refresh blank-pane bug, dual active tab state, `seriesFilter` hiding `#77` items, `#77` location card installed counts, duplicate `switchTab()` definition, `rsImportMargin` reset on refresh, `apply()` cache overwrite, and `on_hold`/`refused`/`closed` dashboard badges.
  - Added theme-aware Gold tokens (`#92400e` light / `#fbbf24` dark), high-contrast active tabs (`>= 6.9:1`), native `.wls-page-kicker` / `.wls-page-header h1`, full ARIA tablist + keyboard navigation, `role="alert"`, `role="progressbar"`, mobile table `min-width`, and TR/EN copy parity.

## [1.2.3] - 2026-12-23

### Fixed
- **Multi-Currency Portal Pricing & Missing-USD Fail-Closed Guards (`admin/ajax/pricing.php`, `admin/pricing.php`, `WhiteLabelServices.php`):**
  - Fixed a 50× monthly bulk price overcharge (`8,370 TL` instead of `167.40 TL`) on non-USD portal accounts (e.g., TRY/EUR): `admin/pricing.php` (`renderMatched`, `renderUnmatched`, `applyMargin`) now converts costs using each product's actual `wls_currency` via `source_to_default_rate` / `currency_to_default_rates` instead of unconditionally multiplying by `usd_to_default_rate`.
  - Fixed silent `1:1` USD-to-local mispricing (`3.35 TL` instead of `167.40 TL`) when `USD` is missing from WHMCS `tblcurrencies`: `update_price`, `create_product`, and `sync_config_options` now fail closed with an explicit error; `admin/pricing.php` displays a blocking `#missingUsdBanner` and disables margin/save actions; `CreateConfigurableOptions()`, `UpdateConfigurableOptionsPricing()`, and `RunFxDriftGuard()` skip/abort safely instead of writing raw USD values or picking an arbitrary base currency.
  - Normalized rounding order across `create_product`, `update_price`, `CreateConfigurableOptions()`, and `UpdateConfigurableOptionsPricing()` to round only **after** margin and FX conversion (eliminating the `167.50` vs `167.40` intermediate USD rounding drift).
- **P&L Analytics Warning Banners (`admin/analytics.php`):** Surfaced `has_usd_currency === false` and `portal_truncated === true` warnings directly in the P&L dashboard UI.

## [1.2.2] - 2026-12-23

### Added
- **Catalog Spec & Traffic Quota Change Tracking (`lib/WlsCatalogHelper.php`, `admin/ajax/pricing.php`, `admin/pricing.php`, `admin/settings.php`, `WhiteLabelServices.php`, `hooks_register.php`, `lib/WlsNotifier.php`):**
  - Extended `WlsCatalogHelper::extractSpecsSummary()` to parse `bandwidth` / `traffic` quotas (EN/TR, `GB`/`TB`, `Unlimited`/`Sınırsız`), `port`, `ip`, `snapshot`, and `backup` alongside `cpu`, `ram`, and `disk`.
  - Added marker-independent SHA-256 description hashing, structured `diffSpecs()`, invisible `<!-- wls:specs --> ... <!-- /wls:specs -->` marker wrapping on import/replace, and safe `marker`-only updates that preserve custom reseller copy.
  - Added CSRF-protected `sync_description` (with pre-overwrite backup in `mod_wls_settings`) and `ack_description` actions, plus a **Spec Changed** badge, warning banner, and side-by-side diff modal in **Products & Locations**.
  - Added `WhiteLabelServices_RunCatalogSpecSync()` to `DailyCronJob`, a 3-mode `catalog_spec_sync_mode` setting (`notify` default / `marker` / `disabled`), and the `catalog_spec_change` notification event.

### Fixed
- **API Authentication & Special-Character Passwords (`lib/TokenManager.php`, `WhiteLabelServices.php`):**
  - Consolidated `/api/login` requests with safe `json_encode()` UTF-8 validation and `CURLPROTO_HTTPS` `defined()` guards.
  - Always sends the stored password verbatim first (preserving literal `&amp;` passwords); retries **once** with `html_entity_decode(..., ENT_QUOTES | ENT_HTML5, 'UTF-8')` only after HTTP 200 `{"error":["wronglogin"]}` or `401`/`403`.
  - Returns `Authentication failed — invalid username or password` on HTTP 200 `wronglogin` instead of `Invalid API login response`, passes `$params` to `getApiBaseUrl()` in `validateClientLogin()`, accepts literal `"0"` passwords, eliminates the duplicate `/api/login` call in `TestConnection()`, and normalizes hostnames in `WhiteLabelServices_getApiBaseUrl()`.
- **Core Billing & Lifecycle Reliability (`WhiteLabelServices.php`, `lib/TokenManager.php`, `hooks_register.php`):**
  - `CreateConfigurableOptions()`: unlinks only the current product before checking shared config groups, deletes `tblpricing` before `tblproductconfigoptionssub` (preventing orphan pricing rows), applies `default_margin` and USD-to-currency FX conversion, and supports `metadata.variable`, `snapshot_limit`, and API-provided slider bounds.
  - `ChangePackage()` / `InvoicePaid` / `addUpgradeTask()`: resolves canonical `upgrade_id`/`order_id` from `tblupgrades`, ignores initial `tblhosting.orderid` collisions, and prevents distinct consecutive paid upgrades (`order_id=0`) from being dropped while still merging unnumbered `ChangePackage` + numbered `InvoicePaid` triggers.
  - `TerminateAccount()`: executes `POST /api/service/{id}/cancel` **before** `DELETE /api/service/{id}/vms/{vmId}` and narrows "already terminated" matching so non-service `"not found"` errors never delete live service links.
  - `BuildServiceUpgradePostData()` / `ProcessUpdateTasks()` / `ProcessUpgradeTasks()`: fails and alerts instead of silently marking paid package upgrades `Completed` when the target package is rejected by `allowed_packages`.
- **Order Manager Closed-Orphan Guard:** Hid cancel/import actions and blocked backend cancellation for already `Cancelled`/`Terminated` orphan WLS services.

### Security
- **Cloud Firewall Trusted-Proxy IP Detection (`lib/WlsCloudFirewall.php`):** `detectClientIp()` now trusts `CF-Connecting-IP` / `X-Forwarded-For` only when `REMOTE_ADDR` matches trusted private/loopback/Cloudflare CIDRs (plus optional `trusted_proxy_cidrs`) and walks `X-Forwarded-For` right-to-left to block spoofed leftmost headers.
- **Updater Redirect & Post-Commit Safety (`lib/WlsUpdater.php`):** Eliminated duplicate `Accept:` headers on GitHub/S3 redirects in `safeGithubGet()` and cleared `$writesStarted = false` before post-commit housekeeping/audit/notifications so committed updates can never roll back on non-fatal logging errors.

## [1.2.1] - 2026-12-18

### Security
- **End-to-End SSRF & DNS-Rebinding Hardening:** Upgraded `WlsNotifier::isPublicRoutableIp()` to binary `inet_pton()` validation blocking IPv4 RFC1918/loopback/link-local/CGNAT (`100.64.0.0/10`)/reserved and IPv6 ULA/link-local/multicast/IPv4-mapped/NAT64 (`64:ff9b::/96`), enforced across webhooks, Custom Console CNAME health checks, `WlsClusterConsole`, and centrally inside `WhiteLabelServices_pveApiRequest()` with `[443, 8006]` port allowlisting and `CURLOPT_RESOLVE` IP pinning.
- **100% cURL TLS & Protocol Hardening + Secret Scrubbing:** Enforced `CURLOPT_SSL_VERIFYPEER => true`, `CURLOPT_SSL_VERIFYHOST => 2`, `CURLOPT_FOLLOWLOCATION => false`, and `CURLPROTO_HTTPS` across all 46 `curl_init()` sites; unified `WLS_redactLogSecrets()` with `WLSTokenManager::redactSecrets()` (covering tokens, passwords, Proxmox cookies/CSRF tokens, and webhook secrets) and scrubbed `logModuleCall()` payloads.
- **Hardened Console CSP & CI Supply Chain:** Replaced `'unsafe-inline'` in `WhiteLabelServices_renderConsolePage()` with a per-request 128-bit cryptographic CSP `nonce` and host-pinned `connect-src` (`wss://<host>`); added strict CSP headers to `console.php` error responses; hardened `.github/workflows/release.yml` with SHA-pinned actions, `persist-credentials: false`, and job-scoped permissions; enforced `isOwnedNonSymlinkDir()` on updater backup vaults and added `rel="noopener noreferrer"` across all `target="_blank"` admin links.

### Fixed
- **Signed Updater & Rollback Reliability (`lib/WlsUpdater.php`):** Fixed `flushCaches($root)` invocation during production update commits, returned `restored_file_paths` from `restoreFromBackupZip()` to resync `updater_installed_files` after manual rollbacks, and made `catch (Throwable)` report accurate `rolled_back` status.
- **Core, Billing & Order Manager:** Fixed `WhiteLabelServices_SyncVMFromAPI($params)` signature & success detection in `bulk_sync` and `import_orphan`; added USD-to-default-currency FX conversion (`usd_to_default_rate`) in Products & Pricing; fixed `RunFxDriftGuard` USD retail parity (preventing double `fx_floor_margin` markup); scoped `addUpgradeTask` deduplication to `order_id` so distinct consecutive paid upgrades are never dropped; added 401 token refresh and PHP 8 `TypeError` guards to VM power/network actions and `Renew`; added full pagination across Order Manager, Analytics (fail-closed on page-1 failure), Billing Runway, and Dashboard stats; blocked dropdown/radio numeric tier downgrades in `hooks.php`; upgraded 98 `catch (Exception)` blocks to `catch (Throwable)` and normalized WHMCS 7.x/8.x Capsule queries.
- **PVE Snapshots, Backups & Cloud Firewall:** Fixed 401 PVE ticket refresh during long-running snapshot task polls, transient RBAC (`permissions.checked`) separation, slider quota calculation, fail-closed backup lock probes, `can_audit` storage filtering, QEMU `media=cdrom` skip during restore, and case-insensitive `source_type` normalization across both Client Area and Admin Cloud Firewall endpoints.

### Improved
- **WCAG 2.1 AA Contrast, Accessibility & 8-Language Parity:** Tuned all 6 Client Area presets and Admin Obsidian Dark / Pearl Light semantic tokens, buttons, muted text, and glass header pills to pass WCAG 2.1 AA (`>= 4.5:1`); added `--wls-ca-on-accent` and `--wls-ca-accent-2` to `SURFACE_VARS` for clean Light/Dark toggling; fixed `show_header_banner: false` compact bar buttons; synchronized `markVmStoppedInUi()` and native `disabled` locking in `startOperationBanner()`; added ARIA `role="tabpanel"`, `role="dialog" aria-modal="true"`, close `aria-label`, and tablist roles across Client Area and Admin pages; synchronized all 8 Client Area language packs (`341/341` keys) and localized remaining Admin TR/EN strings.

## [1.2.0] - 2026-12-18

### Security
- **Cryptographically Signed GitHub Releases Updater (`lib/WlsUpdater.php`, `.github/workflows/release.yml`, `admin/updates.php`, `admin/ajax/updates.php`):**
  - End-to-end signed release pipeline using **ECDSA-P256 + SHA-256** (`openssl_verify` compatible across PHP `7.4`–`8.4`), strict HTTPS GitHub host allowlist with manual redirect validation (`CURLOPT_FOLLOWLOCATION => false`), anti-downgrade SemVer checks, ZIP path-traversal/symlink/storage-write blocking, and PHP lexical syntax validation in staging.
  - Mandatory **pre-update verified backup** (`ZipArchive::CHECKCONS` + `SHA-256` inside `.htaccess`-protected `storage/update_backups/`) before modifying any live file, atomic `tmp -> rename` file application, OPcache + `templates_c` flush, post-update health check with **automatic rollback**, and 1-click manual rollback from the last 3 backups.
  - Auto-update policy defaults to **OFF (`notify_only`)**; resellers can optionally opt into `patch_only` (`1.2.x`) or `minor_and_patch` (`1.x.x`), while `Major` upgrades always require explicit manual confirmation and `root` cron auto-updates are skipped to protect file ownership.
- **Deep Independent Audit Remediation:**
  - Fixed `WlsCloudFirewall` 401 token refresh handling, transient `/servers` ownership protection, proxy header filtering, positive ID validation, and cURL error sanitization.
  - Hardened `WlsNotifier` SSRF protection (IPv6 bracket stripping, `A` + `AAAA` DNS validation, fail-closed private/reserved IP blocking, port `443` restriction, and `CURLOPT_RESOLVE` pinning).
  - Eliminated stored DOM XSS in `admin/firewall.php` and `admin/order_manager.php` by replacing inline `onclick` string concatenations with `data-*` attributes and delegated click handlers.
  - Added `can_console` feature policy check and fixed language loader in `launchConsole`, added `getSnapshotTask` / `getTemplates` policy gates, stripped admin metadata from client-facing snapshot/backup/metric error responses, and disabled `CURLOPT_FOLLOWLOCATION` in `getRDNS`.
  - Fixed WHMCS 8/9 sub-user `manageproducts` permission enforcement in `lib/wls_client_auth.php` (fail-closed via `User::isOwner()` / `User::getClientsByPermission()` + `tblusers_clients`), strict IP ownership & FQDN validation in `updateRDNS()`, SSRF-hardened CNAME health check, unified secret redaction in `WLSTokenManager::debugLog()`, and escaped `AdminServicesTabFields` errors.
  - Removed exposed legacy endpoints and dead files, disabled `ServiceSingleSignOn`, encrypted stored tokens and VM passwords via WHMCS `encrypt()` / `decrypt()`, enforced strict TLS verification across all cURL requests, and added CSRF protection across all state-changing endpoints.

### Added
- **VM Backup Management (`lib/WlsVmBackups.php`, `admin/ajax/vm_backups.php`, `templates/clientarea.tpl`, `admin/order_manager.php`, `WhiteLabelServices.php`):**
  - Multi-location Proxmox VE full VM backup lifecycle (`list`, `create` via `vzdump` with `snapshot`/`suspend`/`stop` modes, `restore`, `delete`, opaque `backup_id` & `task_id` proxies hiding storage names, node names, and UPIDs from end-users).
  - Live Proxmox RBAC & `backup` storage discovery (`VM.Audit`, `VM.Backup`, `VM.Allocate`, `Datastore.Audit`, `Datastore.AllocateSpace`, `Datastore.Allocate`), `application/x-www-form-urlencoded` payload encoding, running-VM restore guard, active `vzdump` lock detection, live-migration HTTP 500 retry, strict server-side `vmid` ownership filtering, and atomic quota locks.
  - Integrated into Client Area **Backups** tab (with 1-click **Upgrade Backup Quota** and post-restore **Power On** prompt), Admin **Order Manager** Backups modal, `WlsFeaturePolicy` (`can_backups`), and 8-language parity (`318/318` keys).
- **Cloud Firewall Integration (`lib/WlsCloudFirewall.php`, `admin/firewall.php`, `admin/ajax/firewall.php`, `templates/clientarea.tpl`, `WhiteLabelServices.php`):**
  - Integrated all 13 native `/api/cloudfirewall/*` (`v1.1.0`) endpoints with telemetry headers, strict TLS, and automatic token refresh.
  - Multi-tenant Client Area isolation (`mod_wls_firewall_groups`): dedicated per-service IPv4/IPv6 inbound firewall groups (`Basic`, `Web`, `Windows`, `Strict` starter templates, 14 presets, locked outbound TCP 25 SMTP indicator, `no_ssh` lockout warning, 1-click Reapply & Disable), read-only protection on reseller-shared groups, real client IP resolution, and automatic cleanup on `TerminateAccount`.
  - Added **Admin Cloud Firewall Manager** (`admin/firewall.php`) with 4-KPI quota strip (`X / 50` groups), Group Rules & Attached Servers workbench, and Fleet Server Protection Map cross-referenced with WHMCS services and clients.
- **Luxury Multi-Layout Client Area UI & Admin Client UI Studio (`lib/WlsClientUiConfig.php`, `admin/client_ui.php`, `admin/ajax/client_ui.php`, `assets/wls-clientarea.css`, `templates/clientarea.tpl`):**
  - Rebuilt the end-user VPS Client Area with strict `#wls-ca-root` CSS isolation (Twenty-One / Six / Lagom safe), 3 reseller-selectable layouts (**Left Sidebar**, **Topbar**, **Compact**), 4 header styles (**Gradient**, **Solid**, **Glass**, **Minimal**), Light / Dark / Auto color modes with native WHMCS dark-theme auto-detection, unified confirmation modals, delegated event handlers, and full RTL/Arabic support.
  - Added **Client UI Studio** (`admin/client_ui.php`) with 6 curated presets, synchronized brand HEX pickers + live WCAG contrast badge, 11 visibility toggles, WHMCS sidebar toggle, and interactive Desktop/Tablet/Mobile Live Preview.
- **VM Snapshot Management (`lib/WlsVmSnapshots.php`, `admin/ajax/vm_snapshots.php`, `templates/clientarea.tpl`, `admin/order_manager.php`, `WhiteLabelServices.php`):**
  - Multi-location Proxmox VE snapshot lifecycle (`list`, `create`, `rollback`, `delete`, opaque `task_id` polling), live RBAC permission detection, per-product + upgrade quota calculation with atomic locks, post-restore stopped-VM notification + Power On CTA, Client Area **Snapshots** tab, and Order Manager Snapshot modal.
- **Live VM Performance Graphs (`lib/WlsVmMetrics.php`, `assets/wls-metrics-charts.js`, `admin/ajax/vm_metrics.php`, `templates/clientarea.tpl`, `admin/order_manager.php`, `WhiteLabelServices.php`):**
  - Multi-location real-time RRD & status telemetry (`CPU %`, `Memory`, `Network In/Out`, `Disk Read/Write`, `Uptime`) with 15-minute session caching and zero infrastructure metadata leakage.
  - Self-hosted, zero-CDN HiDPI Canvas chart engine supporting `1H / 24H / 7D / 30D / 1Y`, `Average / Peak`, 30s auto-refresh, and automatic light/dark theming across Client Area, Order Manager, and WHMCS Native Admin Service tab.
- **Enterprise Helper-Guided Settings Console (`admin/settings.php`, `admin/assets/wls-ui.css`):**
  - Two-pane corporate settings console with sticky category rail, live search, 3 quick-start configuration profiles, inline helper callouts, visual decision cards, and floating unsaved-changes bar.
- **Reseller Enterprise Suite:**
  - **Closed-Loop Auto-Renewal & Billing Hub:** Opt-in `InvoicePaid` renewal handler (`auto_renew_on_paid`) with credit cap and idempotency, plus 1-click **Pay with Credit**, **24h Pay-Link**, and **Invoice PDF** downloads on Dashboard.
  - **Wallet Runway Forecaster:** 7/14/30-day renewal cashflow projection with 1-click shortfall top-up.
  - **Real-Time P&L, MRR & Live Quote Simulator (`admin/analytics.php`):** Multi-currency USD-normalized profit/margin analytics by Location (`TR / DE / US`), Plan, and Service, CSV export, and interactive wholesale quote & payment-fee simulator.
  - **FX Drift & Wholesale Auto-Reprice Guard:** Daily exchange-rate drift detection with optional `.99`-rounded auto-repricing.
  - **WHMCS Native Admin Widget & Client Summary Fleet Strip (`lib/WlsAdminWidget.php`, `hooks.php`):** Zero-blocking `AdminHomeWidgets` summary card, `AdminAreaClientSummaryPage` fleet strip with inline SVG flags, and modernized `AdminServicesTabFields`.
  - **Multi-Channel Real-Time Alert Router (`lib/WlsNotifier.php`):** Encrypted-secret Slack, Discord, Telegram, and HMAC-SHA256 Webhook alert router with cooldown deduplication and 1-click test alert.
  - **Reseller Feature Policy & Maintenance Banners (`lib/WlsFeaturePolicy.php`, `lib/WlsClientBanners.php`):** Global + per-product feature matrix and location-targeted (`TR / DE / US / All`) client status banners.
  - **Order Manager, Bulk Ops, Orphan Importer & Two-Way Ticket Bridge:** Live WHMCS ↔ WLS matching, Renewal Risk alerts, bulk sync/power reconcile, orphan service import, 3-mode cancellation approval queue, opt-in ticket forwarding, NOC reply sync into private WHMCS Admin Notes, and persistent `mod_wls_audit_log`.
- **White-Label Local noVNC Console & Multi-Location Routing (`console.php`, `assets/novnc/`, `lib/WlsClusterConsole.php`):**
  - Self-hosted noVNC HTML5 console on the reseller's own WHMCS domain with optional custom CNAME (`console_custom_domain`), live cluster node discovery resilient to live migration / HA failover, and stopped-VM console guard.
- **3-Location Product Catalog & Native Multi-Language Support (`lib/WlsCatalogHelper.php`, `lib/WlsLang.php`, `admin/pricing.php`):**
  - Interactive `TR / DE / US` location cards, auto-grouping with 13-language `tbldynamic_translations` seeding, bulk import, `1 IP Address (Included) = $0.00` dropdown tiers, Cloud Flex sliders, LXC Container support, and 8 built-in client languages with native WHMCS `lang/overrides/` support.

### Fixed
- **Upgrade Flow & Preview Loop (`hooks.php`, `WhiteLabelServices.php`):**
  - Fixed `upgrade.php?type=configoptions` getting stuck on Step 2 summary by limiting OS Template / SSH Key filtering strictly to Step 1 option lists while preserving Step 2 associative `configid => value` maps and hidden POST fields.
  - Added server-side POST downgrade guard on `type=package` across all 6 billing cycles (`monthly` through `triennially`).
  - Reconciled WLS `/upgrade` requests against live `GET /api/service/{id}/upgrade` metadata (omitting unchanged same-package fields and clamping min/max values to prevent `invalid_package` / `invalid_resource_*` errors).
- **Client Area & Admin Portal Polish (`templates/clientarea.tpl`, `assets/wls-clientarea.css`, `admin/*.php`):**
  - Restored active `openConsole()` button for running VMs while keeping the disabled guard strictly on stopped VMs.
  - Fixed `deleteNetworkInterface` parameter alignment (`interfaceName`), Pending 4-step provisioning tracker (`resp.data`), Smarty 4 `all_rdns` normalization, Light/Dark accent contrast variables, collapsed sidebar mobile labels, RTL progress animations, task polling timeout toasts, and semantic Admin CSS variables (`--wls-success`, `--wls-warning`, `--wls-danger`).
- **Core Lifecycle & Concurrency (`WhiteLabelServices.php`):**
  - Added per-service lock and stale VM column reset in `CreateAccount()`, prevented `SyncVMFromAPI` / `ReconcileWlsServiceFromPortal` from clearing `wls_vm_id` on transient API errors, fixed `SuspendAccount` / `UnsuspendAccount` HTTP 200 JSON error handling + 401 refresh, fixed multi-currency + margin calculation in `UpdateConfigurableOptionsPricing()`, allowed suspended services in `HandlePaidHostingRenewal()` with transient dedupe cleanup, moved firewall cleanup after successful termination in `TerminateAccount()`, and ordered `ProcessPendingVMChecks()` by `last_check_at ASC` to prevent queue starvation.
- **WHMCS 7 / 8 / 8.10+ (Smarty 4) / 9 & PHP 7.4 – 8.4 Compatibility:**
  - Verified zero lint errors across PHP `7.4`, `8.1`, `8.2`, `8.3`, and `8.4` and zero Smarty 4 template warnings.
