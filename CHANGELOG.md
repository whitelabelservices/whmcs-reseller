# Changelog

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
