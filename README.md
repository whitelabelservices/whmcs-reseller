# WhiteLabelServices WHMCS Reseller Module

Enterprise server module, reseller admin portal addon, and WHMCS hook loader for provisioning and managing WhiteLabelServices multi-location VPS & LXC services directly inside WHMCS.

> **Module Version:** `1.2.0`  
> **Compatibility:** PHP `7.4` – `8.4` | WHMCS `7.x` / `8.x` / `8.10+ (Smarty 4)` / `9.x`  
> **License:** Proprietary

---

## Requirements

- A working WHMCS installation (`7.x`, `8.x`, `8.10+` Smarty 4, or `9.x`)
- PHP `7.4` – `8.4` with `cURL`, `JSON`, `OpenSSL`, `ZipArchive`, and a valid CA certificate bundle
- WhiteLabelServices reseller API credentials
- Apache `mod_rewrite` (optional, only if you want the `/wls/` short URL)
- Active WHMCS cron job (recommended interval: 1–5 minutes)

---

## Directory Structure

The repository mirrors the WHMCS root directory:

```text
includes/
└── hooks/
    └── whitelabelservices_loader.php
modules/
├── addons/
│   └── wlsportal/
└── servers/
    └── WhiteLabelServices/
docs/
└── apache-wls-panel-rewrite.txt
```

---

## Installation

1. Back up your WHMCS files and database.
2. Upload the `modules` and `includes` folders from this repository (or the signed GitHub Release ZIP) into your WHMCS root directory, preserving folder structure. Do not upload the repository root folder itself inside WHMCS.
3. Verify that these core paths exist:

   ```text
   {WHMCS_ROOT}/modules/servers/WhiteLabelServices/WhiteLabelServices.php
   {WHMCS_ROOT}/modules/addons/wlsportal/wlsportal.php
   {WHMCS_ROOT}/includes/hooks/whitelabelservices_loader.php
   ```

4. Ensure files are readable by your web server (`755` for directories, `644` for files; never use `777`).

`whitelabelservices_loader.php` is automatically discovered by WHMCS and boots the server module's `hooks.php`. It must remain in `{WHMCS_ROOT}/includes/hooks/`.

---

## Server Connection (One-Time Setup)

1. In WHMCS Admin, open **System Settings > Servers**.
2. Click **Add New Server** and choose **WhiteLabelServices** as the module.
3. Enter your WhiteLabelServices API hostname in the **Hostname** field (without `https://`). The module enforces strict HTTPS with TLS verification.
4. Enter your reseller API username and password in the WHMCS server credential fields.
5. Click **Test Connection** to verify authentication, then save and activate the server.

Never hardcode API credentials or tokens in source files. Credentials are stored encrypted in WHMCS and access/refresh tokens are managed automatically at runtime.

---

## WLS Admin Portal

The package includes a reseller management portal under `modules/addons/wlsportal`.

1. Open **System Settings > Addon Modules** and activate **WLS Panel**.
2. Grant access to the appropriate WHMCS administrator roles.
3. Open **Addons > WLS Panel** from the WHMCS admin navigation.

### Key Capabilities

- **Signed GitHub Releases Update Center (`admin/updates.php`):** Checks GitHub Releases every 12 hours (ETag-cached), verifies **ECDSA-P256** cryptographic signatures and **SHA-256** digests, runs an 8-point preflight check, creates a mandatory SHA-256-verified backup of all 3 module paths before applying any file, verifies post-update health with **automatic rollback** on failure, and provides 1-click rollback from the last 3 backups. Automatic updates are **OFF by default** (`notify_only`); resellers can optionally enable `patch_only` (`1.2.x`) or `minor_and_patch` (`1.x.x`), while `Major` upgrades always require manual approval.
- **VM Backups & Snapshots (`WlsVmBackups`, `WlsVmSnapshots`):** Full multi-location VM backup lifecycle (`snapshot`/`suspend`/`stop` modes, restore, delete) and instant VM snapshots with live RBAC detection, strict server-side quota enforcement, atomic per-service locks, and opaque proxy IDs that keep infrastructure internals hidden from end-users.
- **Cloud Firewall (`admin/firewall.php` & Client Firewall Tab):** Full integration with all 13 Cloud Firewall API endpoints. Resellers manage fleet-wide security groups, IPv4/IPv6 inbound allow rules (`IN ACCEPT`), and server protection maps; end-users can activate isolated per-server firewall protection with starter templates (`Basic`, `Web`, `Windows`, `Strict`), real client IP detection, read-only protection on reseller-shared groups, and locked outbound SMTP (TCP 25) status indicators.
- **Live VM Performance Graphs (`WlsVmMetrics`, `assets/wls-metrics-charts.js`):** Self-hosted, zero-CDN HiDPI Canvas charts for CPU, Memory, Network Throughput, and Disk I/O (`1H / 24H / 7D / 30D / 1Y`, `Average / Peak`, 30s auto-refresh) in the Client Area, Order Manager, and native WHMCS Service tab.
- **Client UI Studio (`admin/client_ui.php`) & Multi-Layout Client Area:** Customize the customer VPS console layout (**Left Sidebar**, **Topbar**, **Compact**), theme mode (**Light / Dark / Auto** with native WHMCS dark-theme detection), 4 header styles, brand HEX palette with live WCAG contrast ratio, 6 curated presets, and 11 component visibility toggles with Desktop/Tablet/Mobile live preview.
- **Wallet Runway Forecaster & Billing Hub:** 7/14/30-day cashflow runway projections, 1-click shortfall top-up, credit invoice payment, 24h shareable pay-links, direct PDF invoice download, and opt-in closed-loop auto-renewal (`InvoicePaid` → renew + credit).
- **Real-Time P&L, MRR & Quote Simulator (`admin/analytics.php`):** Multi-currency revenue, wholesale cost, net margin breakdown by location (`TR / DE / US`), plan, and service, CSV export, and a live wholesale quote & payment fee simulator.
- **FX Drift Guard & Margin Protection:** Daily exchange-rate drift monitoring with optional `.99`-rounded auto-repricing and live `Below Cost` / `Low Margin` product badges.
- **Order Manager & Fleet Operations (`admin/order_manager.php`):** Live WHMCS ↔ WLS service reconciliation, Renewal Risk & due-date drift alerts, bulk sync/power reconcile, orphan service importer, 3-mode cancellation approval queue, opt-in ticket forwarding, two-way NOC reply sync into private WHMCS Admin Notes, and per-service Audit Log.
- **Multi-Channel Real-Time Alert Router (`WlsNotifier`):** Slack, Discord, Telegram, and HMAC-SHA256 Webhook notifications for low balance, provisioning delays, cancellations, upgrade failures, auto-renewals, FX drift, NOC ticket replies, and module updates.
- **Granular Feature Policy & White-Label Banners:** Global and per-product client permission matrix (Console, Metrics, Snapshots, Backups, Firewall, Rebuild, rDNS, Network Interfaces, Hostname, Reset) plus location-targeted (`TR / DE / US / All`) maintenance/status banners.

---

## Importing Products (3-Location Catalog)

You do not need to create WHMCS products or configurable options manually:

1. Open **WLS Panel > Products Manager** (`admin/pricing.php`).
2. Filter by location (**Turkey / Istanbul**, **Germany / Frankfurt**, **USA / New York**, or **All**) and switch between **Cloud Server** and **LXC Container** categories.
3. Under **Import from Catalog**, set your profit margin, **WHMCS Group Mode** (recommended: *Auto-Group by Location*), and optional white-label brand prefix.
4. Import products individually or in bulk. Multi-currency pricing, `1 IP Address (Included) = $0.00` tiers, configurable resource sliders, OS templates, and same-location upgrade ladders are provisioned automatically.
5. Auto-created location product groups automatically populate `tbldynamic_translations` across 13 WHMCS languages so customers see localized group names in their chosen language.

---

## Native Multi-Language Client Area

- The client VPS management screen (`templates/clientarea.tpl`) follows **WHMCS's native active client language** (`$_SESSION['Language']` → client profile language → WHMCS system language → `english`).
- Ships with 8 complete built-in languages under `modules/servers/WhiteLabelServices/lang/`: `english`, `turkish`, `german`, `french`, `spanish`, `russian`, `arabic` (full RTL), and `azerbaijani`.
- Any string can be customized update-safely via WHMCS's native `lang/overrides/{language}.php` using `$_LANG['wls_<key>'] = '...';`.

---

## White-Label HTML5 Console

- The customer console (`console.php`) loads self-hosted noVNC (`assets/novnc/`) directly on your own WHMCS domain with no external redirects, including `Ctrl+Alt+Del`, Type Text, Viewport Scaling, Fullscreen, and Reconnect controls.
- Multi-location clusters (`TR / DE / US`) resolve the active node dynamically on each launch (resilient to live migration and HA failover).
- **Optional Custom Console CNAME:** Resellers who also want the WebSocket endpoint on their own domain can configure a custom CNAME under **WLS Panel > Settings > Brand & System**; leaving it blank uses the default managed tunnel automatically.

---

## Optional Apache Short URL (`/wls/`)

If you run Apache and want to access the admin portal at `https://yourdomain.com/wls/`, back up your WHMCS `.htaccess` and insert the following snippet after `RewriteEngine On` and before WHMCS's catch-all front-controller rule:

```apache
RewriteRule ^wls/?$ modules/servers/WhiteLabelServices/admin/index.php [L,QSA]
RewriteRule ^wls/(.+)$ modules/servers/WhiteLabelServices/admin/$1 [L,QSA]
```

This snippet is also available in [`docs/apache-wls-panel-rewrite.txt`](docs/apache-wls-panel-rewrite.txt). For Nginx or IIS, add the equivalent rewrite rules in your server configuration.

---

## Post-Install Verification Checklist

- **Test Connection** succeeds under **System Settings > Servers**.
- Products appear under **WLS Panel > Products Manager > Import from Catalog**.
- Dashboard **System Health Check** passes all checks green.
- **WLS Panel > Updates** preflight matrix passes all 8 checks green.
- WHMCS cron completes without errors.
- A test order provisions and syncs cleanly end-to-end.

---

## Updating

### Recommended: Built-in Update Center
1. Open **WLS Panel > Updates** (`admin/updates.php`) and click **Check Now**.
2. Review the changelog, ECDSA-P256 signature verification badge, and preflight checks.
3. Click **Backup & Update** and confirm. The module automatically creates a SHA-256-verified backup before applying the update and rolls back automatically if post-update health checks fail.

### Manual Update
1. Back up your WHMCS files and database.
2. Upload the updated `modules/` and `includes/` directories from the official GitHub Release ZIP while preserving `modules/servers/WhiteLabelServices/storage/`.
3. Do not overwrite your existing `.htaccess`. Clear WHMCS `templates_c/` if needed.

---

## Troubleshooting

- **`404 /wls/`:** Verify Apache `mod_rewrite`, `AllowOverride All`, and ensure the WLS rewrite block is placed above WHMCS's general front-controller rule.
- **Authentication failed:** Double-check your server hostname, reseller username/password, outbound HTTPS connectivity, and server clock (NTP), then run **Test Connection**.
- **Hooks not running:** Confirm `includes/hooks/whitelabelservices_loader.php` and `modules/servers/WhiteLabelServices/hooks.php` both exist and are readable.
- **Queues not progressing:** Verify WHMCS cron execution and review WHMCS **System Activity Log**.
- **Debug Mode:** Keep Debug Mode **OFF** in production; enable it temporarily under **WLS Panel > Settings** only while diagnosing an issue.
