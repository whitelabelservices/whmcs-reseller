<?php

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

use WHMCS\Database\Capsule;

if (class_exists('\WHMCS\Module\AbstractWidget') && !class_exists('WlsAdminDashboardWidget')) {
    class WlsAdminDashboardWidget extends \WHMCS\Module\AbstractWidget {
        protected $title = 'WLS Cloud Reseller';
        protected $description = 'Live WLS wallet credit, active VMs, automation queues, and cron heartbeat.';
        protected $weight = 140;
        protected $columns = 1;
        protected $cache = false;
        protected $requiredPermission = 'View Income Totals';

        public function getData() {
            $data = [
                'credit' => null,
                'currency' => 'USD',
                'threshold' => 25.0,
                'wls_active' => null,
                'whmcs_active' => 0,
                'stuck_vms' => 0,
                'pending_queues' => 0,
                'last_cron' => '',
                'cache_age_min' => null,
                'panel_url' => '',
            ];
            try {
                $sysUrl = rtrim((string) Capsule::table('tblconfiguration')->where('setting', 'SystemURL')->value('value'), '/');
                $data['panel_url'] = $sysUrl . '/modules/servers/WhiteLabelServices/admin/index.php';

                $data['whmcs_active'] = (int) Capsule::table('tblhosting as h')
                    ->join('tblproducts as p', 'p.id', '=', 'h.packageid')
                    ->where('p.servertype', 'WhiteLabelServices')
                    ->where('h.domainstatus', 'Active')
                    ->count();

                if (Capsule::schema()->hasTable('mod_wls_vps')) {
                    $data['stuck_vms'] = (int) Capsule::table('mod_wls_vps as v')
                        ->leftJoin('tblhosting as h', 'h.id', '=', 'v.id')
                        ->whereNotNull('v.wls_service_id')
                        ->where('v.wls_service_id', '!=', '')
                        ->where(function ($q) {
                            $q->whereNull('h.domainstatus')->orWhereNotIn('h.domainstatus', ['Terminated', 'Cancelled', 'Fraud']);
                        })
                        ->where(function ($q) {
                            $q->whereNull('v.vm_built')->orWhere('v.vm_built', 0)->orWhereNull('v.wls_vm_id')->orWhere('v.wls_vm_id', '');
                        })
                        ->count();
                }

                foreach (['mod_wls_cancel_tasks', 'mod_wls_upgrade_tasks', 'mod_wls_ticket_tasks'] as $tbl) {
                    if (Capsule::schema()->hasTable($tbl)) {
                        $data['pending_queues'] += (int) Capsule::table($tbl)->where('status', 'Pending')->count();
                    }
                }

                if (Capsule::schema()->hasTable('mod_wls_settings')) {
                    $raw = Capsule::table('mod_wls_settings')
                        ->whereIn('setting_key', ['wls_widget_cache_json', 'low_balance_threshold', 'wls_last_cron_at'])
                        ->pluck('setting_value', 'setting_key');
                    $kv = is_array($raw) ? $raw : (is_object($raw) && method_exists($raw, 'all') ? $raw->all() : []);

                    if (isset($kv['low_balance_threshold']) && is_numeric($kv['low_balance_threshold'])) {
                        $data['threshold'] = (float) $kv['low_balance_threshold'];
                    }
                    $data['last_cron'] = (string) ($kv['wls_last_cron_at'] ?? '');
                    if (!empty($kv['wls_widget_cache_json'])) {
                        $c = json_decode((string) $kv['wls_widget_cache_json'], true);
                        if (is_array($c)) {
                            if (isset($c['credit'])) $data['credit'] = (float) $c['credit'];
                            if (!empty($c['currency'])) $data['currency'] = (string) $c['currency'];
                            if (isset($c['wls_active'])) $data['wls_active'] = (int) $c['wls_active'];
                            if (!empty($c['cached_at'])) {
                                $data['cache_age_min'] = max(0, (int) floor((time() - (int) $c['cached_at']) / 60));
                            }
                        }
                    }
                }
            } catch (Throwable $e) {
            }
            return $data;
        }

        public function generateOutput($data) {
            $e = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
            $creditStr = $data['credit'] !== null
                ? (number_format((float) $data['credit'], 2) . ' ' . $e($data['currency']))
                : 'Open Panel';
            $isLow = ($data['credit'] !== null && $data['threshold'] > 0 && $data['credit'] < $data['threshold']);
            $creditColor = $isLow ? '#dc2626' : '#059669';
            $base = dirname($data['panel_url']);
            $cronBadge = $data['last_cron'] !== ''
                ? ('<span style="color:#059669;font-weight:600;">&#9679; ' . $e($data['last_cron']) . '</span>')
                : '<span style="color:#d97706;">No heartbeat yet</span>';

            return '<div style="padding:12px 14px;">'
                . '<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:12px;">'
                . '<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:10px;text-align:center;">'
                . '<div style="font-size:11px;color:#64748b;text-transform:uppercase;font-weight:600;">Wallet Credit</div>'
                . '<div style="font-size:16px;font-weight:700;color:' . $creditColor . ';margin-top:3px;">' . $creditStr . '</div>'
                . '</div>'
                . '<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:10px;text-align:center;">'
                . '<div style="font-size:11px;color:#64748b;text-transform:uppercase;font-weight:600;">Active VMs</div>'
                . '<div style="font-size:16px;font-weight:700;color:#1e293b;margin-top:3px;">' . (int) $data['whmcs_active'] . ($data['wls_active'] !== null ? (' / ' . (int) $data['wls_active']) : '') . '</div>'
                . '</div>'
                . '<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:10px;text-align:center;">'
                . '<div style="font-size:11px;color:#64748b;text-transform:uppercase;font-weight:600;">Queues / Stuck</div>'
                . '<div style="font-size:16px;font-weight:700;color:' . (($data['pending_queues'] + $data['stuck_vms']) > 0 ? '#d97706' : '#059669') . ';margin-top:3px;">' . (int) $data['pending_queues'] . ' / ' . (int) $data['stuck_vms'] . '</div>'
                . '</div>'
                . '</div>'
                . '<div style="display:flex;align-items:center;justify-content:space-between;font-size:12px;color:#64748b;margin-bottom:12px;flex-wrap:wrap;gap:6px;">'
                . '<span>Cron: ' . $cronBadge . '</span>'
                . ($data['cache_age_min'] !== null ? ('<span>Balance synced ' . (int) $data['cache_age_min'] . 'm ago</span>') : '')
                . '</div>'
                . '<div style="display:flex;gap:6px;flex-wrap:wrap;">'
                . '<a href="' . $e($data['panel_url']) . '" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-xs"><i class="fas fa-th-large"></i> WLS Panel</a>'
                . '<a href="' . $e($base . '/order_manager.php') . '" target="_blank" rel="noopener noreferrer" class="btn btn-default btn-xs"><i class="fas fa-exchange-alt"></i> Order Manager</a>'
                . '<a href="' . $e($base . '/analytics.php') . '" target="_blank" rel="noopener noreferrer" class="btn btn-default btn-xs"><i class="fas fa-chart-pie"></i> P&amp;L / MRR</a>'
                . '<a href="' . $e($base . '/pricing.php') . '" target="_blank" rel="noopener noreferrer" class="btn btn-default btn-xs"><i class="fas fa-cubes"></i> Products</a>'
                . '</div></div>';
        }
    }
}
