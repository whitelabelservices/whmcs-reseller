<?php

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

use WHMCS\Database\Capsule;

require_once __DIR__ . '/WlsTelemetry.php';

class WLSTokenManager {
     
    private static $debugMode = null;
    
     




    public static function redactSecrets($message) {
        $str = (string) $message;
        $patterns = [
            '/("(?:password|serverpassword|rootpassword|access_token|refresh_token|refresh|token|ticket|pve_ticket|vnc_ticket|PVEAuthCookie|CSRFPreventionToken|telegram_bot_token|custom_webhook_secret)"\s*:\s*")((?:[^"\\\\]|\\\\.)*)("|$)/i' => '$1[REDACTED]$3',
            '/(\[(?:password|serverpassword|rootpassword|access_token|refresh_token|refresh|token|ticket|pve_ticket|vnc_ticket|CSRFPreventionToken|telegram_bot_token|custom_webhook_secret)\]\s*=>\s*)[^\r\n]*/i' => '$1[REDACTED]',
            '/(Authorization:\s*Bearer\s+)[^\s"\'\r\n]+/i' => '$1[REDACTED]',
            '/(CSRFPreventionToken:\s*)[^\s"\'\r\n]+/i' => '$1[REDACTED]',
            '/((?:password|serverpassword|rootpassword|access_token|refresh_token|refresh|token|ticket|vnc_ticket|pve_ticket|PVEAuthCookie|CSRFPreventionToken|telegram_bot_token|custom_webhook_secret)=)[^&\s"\'\r\n]+/i' => '$1[REDACTED]',
        ];
        foreach ($patterns as $regex => $replacement) {
            $res = @preg_replace($regex, $replacement, $str);
            if ($res !== null) {
                $str = $res;
            }
        }
        return $str;
    }

    private static function debugLog($message, $force = false) {
         
        if (self::$debugMode === null) {
            try {
                $setting = Capsule::table('mod_wls_settings')
                    ->where('setting_key', 'debug_mode')
                    ->first();
                self::$debugMode = $setting && intval($setting->setting_value) === 1;
            } catch (Throwable $e) {
                self::$debugMode = false;
            }
        }
        
         
        if (self::$debugMode || $force) {
            $safeMsg = self::redactSecrets($message);
            logActivity("WLS: " . $safeMsg);
        }
    }
    
     
    public static function getApiBaseUrl($params = null) {
        if (is_array($params)) {
            $h = trim((string) ($params['serverhostname'] ?? ''));
            if ($h !== '') {
                $h = preg_replace('#^https?://#i', '', $h);
                return 'https://' . rtrim($h, '/');
            }
            if (!empty($params['serverid'])) {
                try {
                    $srv = Capsule::table('tblservers')
                        ->where('id', (int) $params['serverid'])
                        ->where('type', 'WhiteLabelServices')
                        ->first();
                    if ($srv && !empty($srv->hostname)) {
                        return 'https://' . rtrim(preg_replace('#^https?://#i', '', (string) $srv->hostname), '/');
                    }
                } catch (Throwable $e) {
                }
            }
        }
        try {
            $server = Capsule::table('tblservers')
                ->where('type', 'WhiteLabelServices')
                ->where('disabled', 0)->orderBy('active', 'desc')
                ->first();
            
            if ($server && !empty($server->hostname)) {
                return 'https://' . rtrim(preg_replace('#^https?://#i', '', (string) $server->hostname), '/');
            }
        } catch (Throwable $e) {
            self::debugLog("getApiBaseUrl Error: " . $e->getMessage());
        }
        
        return 'https://api.example.com';  
    }
    
     
    private static $tablesReady = false;
    private const SCHEMA_VERSION = '2';

    private static function ensureIndex($table, $indexName, $columnsSql) {
        try {
            $rows = Capsule::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$indexName]);
            if (empty($rows)) {
                Capsule::statement("ALTER TABLE `{$table}` ADD INDEX `{$indexName}` ({$columnsSql})");
            }
        } catch (Throwable $e) {
            self::debugLog("Index {$table}.{$indexName} check skipped: " . $e->getMessage());
        }
    }

    public static function encryptSecret($value) {
        if ($value === null || $value === '') {
            return $value;
        }
        $str = (string) $value;
        if (strpos($str, 'wlsenc:') === 0) {
            return $str;
        }
        if (function_exists('encrypt')) {
            return 'wlsenc:' . encrypt($str);
        }
        throw new RuntimeException('WHMCS encrypt() helper is unavailable; refusing to persist secret in plaintext.');
    }

    public static function decryptSecret($value) {
        if ($value === null || $value === '') {
            return $value;
        }
        $str = (string) $value;
        if (strpos($str, 'wlsenc:') === 0) {
            $payload = substr($str, 7);
            if (function_exists('decrypt')) {
                return decrypt($payload);
            }
            return $payload;
        }
        return $str;
    }

    public static function ensureTablesExist() {
        self::createTablesIfNotExists();
    }
    
    private static function createTablesIfNotExists() {
        if (self::$tablesReady) {
            return;
        }
        // Fast path: 1 primary-key query instead of ~19 INFORMATION_SCHEMA lookups per request
        try {
            $ver = Capsule::table('mod_wls_settings')
                ->where('setting_key', 'wls_schema_version')
                ->value('setting_value');
            if ((string) $ver === self::SCHEMA_VERSION) {
                self::$tablesReady = true;
                return;
            }
        } catch (Throwable $e) {
            // Table may not exist yet — run full schema check below
        }

        self::createTokensTableIfNotExists();
        self::createVPSTableIfNotExists();
        self::createQueueDataTableIfNotExists();
        self::createUpgradeTasksTableIfNotExists();
        self::createUpdateTasksTableIfNotExists();
        self::createTicketTasksTableIfNotExists();
        self::createCancelTasksTableIfNotExists();
        if (!Capsule::schema()->hasTable('mod_wls_settings')) {
            Capsule::schema()->create('mod_wls_settings', function ($table) {
                $table->string('setting_key', 100)->primary();
                $table->text('setting_value')->nullable();
                $table->timestamp('updated_at')->nullable();
            });
        }
        
        if (!Capsule::schema()->hasColumn('mod_wls_vps', 'service_status')) {
            try {
                Capsule::schema()->table('mod_wls_vps', function ($table) {
                    $table->string('service_status', 50)->nullable()->index()->after('vm_powered');
                });
                self::debugLog("VPS - service_status column added");
            } catch (Throwable $e) {
                self::debugLog("VPS - service_status column error: " . $e->getMessage());
            }
        }
        if (!Capsule::schema()->hasColumn('mod_wls_vps', 'pve_cluster_id')) {
            try {
                Capsule::schema()->table('mod_wls_vps', function ($table) {
                    $table->string('pve_cluster_id', 64)->nullable()->index();
                    $table->string('pve_node', 64)->nullable();
                });
                self::debugLog("VPS - pve_cluster_id and pve_node columns added");
            } catch (Throwable $e) {
                self::debugLog("VPS - cluster columns error: " . $e->getMessage());
            }
        }
        if (!Capsule::schema()->hasColumn('mod_wls_vps', 'service_methods')) {
            try {
                Capsule::schema()->table('mod_wls_vps', function ($table) {
                    $table->text('service_methods')->nullable();
                    $table->timestamp('methods_synced_at')->nullable();
                });
                self::debugLog("VPS - service_methods and methods_synced_at columns added");
            } catch (Throwable $e) {
                self::debugLog("VPS - methods columns error: " . $e->getMessage());
            }
        }
        if (!Capsule::schema()->hasColumn('mod_wls_vps', 'last_check_at')) {
            try {
                Capsule::schema()->table('mod_wls_vps', function ($table) {
                    $table->timestamp('last_check_at')->nullable();
                    $table->integer('check_attempts')->default(0);
                    $table->timestamp('timeout_notified_at')->nullable();
                });
                self::debugLog("VPS - provisioning backoff columns added");
            } catch (Throwable $e) {
                self::debugLog("VPS - provisioning backoff columns error: " . $e->getMessage());
            }
        }

        // Schema v2 performance indexes for cron polling & batch sync
        self::ensureIndex('mod_wls_vps', 'idx_wls_vps_last_sync', '`last_sync`');
        self::ensureIndex('mod_wls_vps', 'idx_wls_vps_built_check', '`vm_built`, `last_check_at`');
        self::ensureIndex('mod_wls_upgrade_tasks', 'idx_wls_upg_status_id', '`status`, `id`');
        self::ensureIndex('mod_wls_cancel_tasks', 'idx_wls_can_status_id', '`status`, `id`');
        self::ensureIndex('mod_wls_ticket_tasks', 'idx_wls_tkt_status_id', '`status`, `id`');
        self::ensureIndex('mod_wls_update_tasks', 'idx_wls_upd_status_id', '`status`, `id`');

        try {
            $now = date('Y-m-d H:i:s');
            Capsule::table('mod_wls_settings')->updateOrInsert(
                ['setting_key' => 'wls_schema_version'],
                ['setting_value' => self::SCHEMA_VERSION, 'updated_at' => $now]
            );
        } catch (Throwable $e) {
            self::debugLog("Schema version persist warning: " . $e->getMessage());
        }

        self::$tablesReady = true;
    }
    
    private static function createTokensTableIfNotExists() {
        if (!Capsule::schema()->hasTable('mod_wls_tokens')) {
            Capsule::schema()->create('mod_wls_tokens', function ($table) {
                $table->increments('id');
                $table->integer('server_id')->unique();
                $table->text('access_token')->nullable();
                $table->text('refresh_token')->nullable();
                $table->timestamp('updated_at')->nullable();
                $table->timestamp('created_at')->nullable();
            });
        }
    }
    
    private static function createQueueDataTableIfNotExists() {
        if (!Capsule::schema()->hasTable('mod_wls_queue_data')) {
            Capsule::schema()->create('mod_wls_queue_data', function ($table) {
                $table->increments('id');
                $table->integer('queue_id')->unsigned()->index();  
                $table->text('data');  
                $table->string('lock_token', 64)->nullable()->index();  
                $table->timestamp('locked_at')->nullable();  
                $table->timestamp('created_at')->nullable();
            });
        }
        
         
        if (!Capsule::schema()->hasTable('mod_wls_cron_lock')) {
            Capsule::schema()->create('mod_wls_cron_lock', function ($table) {
                $table->string('lock_name', 50)->primary();
                $table->string('lock_token', 64);
                $table->timestamp('locked_at')->nullable();
                $table->timestamp('expires_at')->nullable();
            });
        }
    }

    private static function createUpgradeTasksTableIfNotExists() {
        if (!Capsule::schema()->hasTable('mod_wls_upgrade_tasks')) {
            Capsule::schema()->create('mod_wls_upgrade_tasks', function ($table) {
                $table->increments('id');
                $table->integer('service_id')->unsigned()->index();
                $table->integer('order_id')->unsigned()->index();
                $table->string('type', 20)->default('upgrade');  
                $table->text('data');  
                $table->string('status', 20)->default('Pending')->index();  
                $table->text('last_error')->nullable();
                $table->timestamp('created_at')->nullable();
                $table->timestamp('updated_at')->nullable();
            });
        }
    }

     
    private static function createUpdateTasksTableIfNotExists() {
        if (!Capsule::schema()->hasTable('mod_wls_update_tasks')) {
            Capsule::schema()->create('mod_wls_update_tasks', function ($table) {
                $table->increments('id');
                $table->integer('invoice_id')->unsigned()->index();
                $table->integer('service_id')->unsigned()->nullable()->index();
                $table->string('status', 20)->default('paid')->index();  
                $table->text('payload')->nullable();  
                $table->timestamp('last_attempt')->nullable();
                $table->text('last_error')->nullable();
                $table->timestamp('created_at')->nullable();
                $table->timestamp('updated_at')->nullable();
            });
        }
    }

     
    private static function createTicketTasksTableIfNotExists() {
        if (!Capsule::schema()->hasTable('mod_wls_ticket_tasks')) {
            Capsule::schema()->create('mod_wls_ticket_tasks', function ($table) {
                $table->increments('id');
                $table->integer('whmcs_ticket_id')->unsigned()->index();
                $table->integer('hosting_id')->unsigned()->index();
                $table->string('subject', 500)->nullable();
                $table->text('message')->nullable();
                $table->string('status', 20)->default('Pending')->index();  
                $table->string('portal_ticket_id', 100)->nullable();
                $table->text('error_message')->nullable();
                $table->timestamp('created_at')->nullable();
                $table->timestamp('processed_at')->nullable();
            });
        }
    }

    public static function addTicketTask($whmcsTicketId, $hostingId, $subject, $message) {
        try {
            self::createTablesIfNotExists();
            Capsule::table('mod_wls_ticket_tasks')->insert([
                'whmcs_ticket_id' => (int) $whmcsTicketId,
                'hosting_id' => (int) $hostingId,
                'subject' => $subject,
                'message' => $message,
                'status' => 'Pending',
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            return true;
        } catch (Throwable $e) {
            self::debugLog("AddTicketTask Error: " . $e->getMessage());
            return false;
        }
    }

    public static function getPendingTicketTasks($limit = 50) {
        try {
            self::createTablesIfNotExists();
            // Recover tasks left stuck in Processing after a PHP crash/timeout (>15 min)
            $staleCutoff = date('Y-m-d H:i:s', time() - 900);
            Capsule::table('mod_wls_ticket_tasks')
                ->where('status', 'Processing')
                ->where(function ($q) use ($staleCutoff) {
                    $q->whereNull('processed_at')->orWhere('processed_at', '<', $staleCutoff);
                })
                ->where('created_at', '<', $staleCutoff)
                ->update(['status' => 'Pending']);
            return Capsule::table('mod_wls_ticket_tasks')
                ->where('status', 'Pending')
                ->orderBy('id')
                ->limit($limit)
                ->get();
        } catch (Throwable $e) {
            self::debugLog("GetPendingTicketTasks Error: " . $e->getMessage());
            return [];
        }
    }

    public static function setTicketTaskStatus($id, $status, $portalTicketId = null, $errorMessage = null) {
        try {
            $data = [
                'status' => $status,
                'processed_at' => date('Y-m-d H:i:s'),
            ];
            if ($portalTicketId !== null) {
                $data['portal_ticket_id'] = $portalTicketId;
            }
            if ($errorMessage !== null) {
                $data['error_message'] = $errorMessage;
            }
            return Capsule::table('mod_wls_ticket_tasks')->where('id', $id)->update($data);
        } catch (Throwable $e) {
            self::debugLog("SetTicketTaskStatus Error: " . $e->getMessage());
            return false;
        }
    }

     
    private static function createCancelTasksTableIfNotExists() {
        if (!Capsule::schema()->hasTable('mod_wls_cancel_tasks')) {
            Capsule::schema()->create('mod_wls_cancel_tasks', function ($table) {
                $table->increments('id');
                $table->integer('service_id')->unsigned()->index();
                $table->integer('wls_service_id')->unsigned()->index();
                $table->tinyInteger('immediate')->default(0);
                $table->text('reason')->nullable();
                $table->string('status', 20)->default('Pending')->index();
                $table->text('error_message')->nullable();
                $table->timestamp('created_at')->nullable();
                $table->timestamp('processed_at')->nullable();
            });
        }
    }

    public static function addCancelTask($serviceId, $wlsServiceId, $immediate, $reason) {
        try {
            self::createTablesIfNotExists();
            Capsule::table('mod_wls_cancel_tasks')->insert([
                'service_id' => (int) $serviceId,
                'wls_service_id' => (int) $wlsServiceId,
                'immediate' => $immediate ? 1 : 0,
                'reason' => $reason,
                'status' => 'Pending',
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            return true;
        } catch (Throwable $e) {
            self::debugLog("AddCancelTask Error: " . $e->getMessage());
            return false;
        }
    }

    public static function getPendingCancelTasks($limit = 50) {
        try {
            self::createTablesIfNotExists();
            $staleCutoff = date('Y-m-d H:i:s', time() - 900);
            Capsule::table('mod_wls_cancel_tasks')
                ->where('status', 'Processing')
                ->where('processed_at', '<', $staleCutoff)
                ->update(['status' => 'Pending']);
            return Capsule::table('mod_wls_cancel_tasks')
                ->where('status', 'Pending')
                ->orderBy('id')
                ->limit($limit)
                ->get();
        } catch (Throwable $e) {
            self::debugLog("GetPendingCancelTasks Error: " . $e->getMessage());
            return [];
        }
    }

    public static function setCancelTaskStatus($id, $status, $errorMessage = null) {
        try {
            $data = [
                'status' => $status,
                'processed_at' => date('Y-m-d H:i:s'),
            ];
            if ($errorMessage !== null) {
                $data['error_message'] = $errorMessage;
            }
            return Capsule::table('mod_wls_cancel_tasks')->where('id', $id)->update($data);
        } catch (Throwable $e) {
            self::debugLog("SetCancelTaskStatus Error: " . $e->getMessage());
            return false;
        }
    }

    public static function addUpdateTask($invoiceId, $serviceId = null, $payload = []) {
        try {
            self::createTablesIfNotExists();
            Capsule::table('mod_wls_update_tasks')->insert([
                'invoice_id' => $invoiceId,
                'service_id' => $serviceId,
                'status' => 'paid',
                'payload' => json_encode($payload),
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            return true;
        } catch (Throwable $e) {
            self::debugLog("AddUpdateTask Error: " . $e->getMessage());
            return false;
        }
    }

    public static function getPendingUpdateTasks($limit = 50) {
        try {
            self::createTablesIfNotExists();
            $staleCutoff = date('Y-m-d H:i:s', time() - 900);
            Capsule::table('mod_wls_update_tasks')
                ->where('status', 'processing')
                ->where('updated_at', '<', $staleCutoff)
                ->update(['status' => 'paid']);
            return Capsule::table('mod_wls_update_tasks')
                ->where('status', 'paid')
                ->orderBy('id')
                ->limit($limit)
                ->get();
        } catch (Throwable $e) {
            self::debugLog("GetPendingUpdateTasks Error: " . $e->getMessage());
            return [];
        }
    }

    public static function setUpdateTaskStatus($id, $status, $lastError = null) {
        try {
            $data = [
                'status' => $status,
                'updated_at' => date('Y-m-d H:i:s'),
                'last_attempt' => date('Y-m-d H:i:s'),
            ];
            if ($lastError !== null) {
                $data['last_error'] = $lastError;
            }
            return Capsule::table('mod_wls_update_tasks')->where('id', $id)->update($data);
        } catch (Throwable $e) {
            self::debugLog("SetUpdateTaskStatus Error: " . $e->getMessage());
            return false;
        }
    }

     
    public static function addUpgradeTask($serviceId, $orderId, $type, $data) {
        try {
            self::createTablesIfNotExists();
            $sid = (int) $serviceId;
            $oid = (int) $orderId;
            $now = date('Y-m-d H:i:s');
            $incomingArr = is_array($data) ? $data : (is_string($data) ? (json_decode($data, true) ?: []) : []);
            $incomingUpgradeId = (int) ($incomingArr['upgrade_id'] ?? 0);
            $incomingPkgId = (int) ($incomingArr['package_id'] ?? 0);

            // Deduplicate concurrent ChangePackage + InvoicePaid triggers for the SAME upgrade within 10 minutes
            // without collapsing distinct consecutive paid upgrades (even when order_id is 0).
            $cutoff = date('Y-m-d H:i:s', time() - 600);
            $candidates = Capsule::table('mod_wls_upgrade_tasks')
                ->where('service_id', $sid)
                ->whereIn('status', ['Pending', 'Processing', 'Completed'])
                ->where('created_at', '>=', $cutoff)
                ->orderBy('id', 'desc')
                ->get();

            $existing = null;
            foreach ($candidates as $cand) {
                $cOid = (int) ($cand->order_id ?? 0);
                $cArr = is_string($cand->data ?? null) ? (json_decode($cand->data, true) ?: []) : [];
                $cUpgradeId = (int) ($cArr['upgrade_id'] ?? 0);
                $cPkgId = (int) ($cArr['package_id'] ?? 0);

                // If both rows identify a tblupgrades.id, only match when identical
                if ($incomingUpgradeId > 0 && $cUpgradeId > 0) {
                    if ($incomingUpgradeId === $cUpgradeId) {
                        $existing = $cand;
                        break;
                    }
                    continue;
                }
                // If both rows carry an explicit order_id, only match when identical
                if ($oid > 0 && $cOid > 0) {
                    if ($oid === $cOid) {
                        $existing = $cand;
                        break;
                    }
                    continue;
                }
                // Exact unnumbered ChangePackage <-> numbered InvoicePaid merge when targeting the same package
                if (($oid === 0 && $incomingUpgradeId === 0) || ($cOid === 0 && $cUpgradeId === 0)) {
                    if ($incomingPkgId === 0 || $cPkgId === 0 || $incomingPkgId === $cPkgId) {
                        $existing = $cand;
                        break;
                    }
                }
            }

            if ($existing) {
                $st = (string) ($existing->status ?? '');
                if ($st === 'Processing' || $st === 'Completed') {
                    // Already executing or finished for this exact upgrade; skip duplicate enqueue
                    return true;
                }
                $existingArr = is_string($existing->data ?? null) ? (json_decode($existing->data, true) ?: []) : [];
                $merged = array_merge($existingArr, array_filter($incomingArr, function ($v) {
                    return $v !== '' && $v !== null;
                }));
                $updates = [
                    'data' => json_encode($merged),
                    'updated_at' => $now,
                ];
                if ($oid > 0 && (int) ($existing->order_id ?? 0) === 0) {
                    $updates['order_id'] = $oid;
                }
                Capsule::table('mod_wls_upgrade_tasks')->where('id', (int) $existing->id)->update($updates);
                return true;
            }

            Capsule::table('mod_wls_upgrade_tasks')->insert([
                'service_id' => $sid,
                'order_id' => $oid,
                'type' => $type ?: 'upgrade',
                'data' => is_string($data) ? $data : json_encode($data ?: []),
                'status' => 'Pending',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            return true;
        } catch (Throwable $e) {
            self::debugLog("AddUpgradeTask Error: " . $e->getMessage());
            return false;
        }
    }

    public static function getPendingUpgradeTasks($limit = 50) {
        try {
            self::createTablesIfNotExists();
            $staleCutoff = date('Y-m-d H:i:s', time() - 900);
            Capsule::table('mod_wls_upgrade_tasks')
                ->where('status', 'Processing')
                ->where('updated_at', '<', $staleCutoff)
                ->update(['status' => 'Pending']);
            return Capsule::table('mod_wls_upgrade_tasks')
                ->where('status', 'Pending')
                ->orderBy('id')
                ->limit($limit)
                ->get();
        } catch (Throwable $e) {
            self::debugLog("GetPendingUpgradeTasks Error: " . $e->getMessage());
            return [];
        }
    }

    public static function setUpgradeTaskStatus($id, $status, $lastError = null) {
        try {
            $data = [
                'status' => $status,
                'updated_at' => date('Y-m-d H:i:s'),
            ];
            if ($lastError !== null) {
                $data['last_error'] = $lastError;
            }
            return Capsule::table('mod_wls_upgrade_tasks')->where('id', $id)->update($data);
        } catch (Throwable $e) {
            self::debugLog("SetUpgradeTaskStatus Error: " . $e->getMessage());
            return false;
        }
    }
    
     
    public static function addQueueData($queueId, $data) {
        try {
            self::createTablesIfNotExists();
            $qid = (int) $queueId;
            $existing = Capsule::table('mod_wls_queue_data')->where('queue_id', $qid)->first();
            if ($existing) {
                Capsule::table('mod_wls_queue_data')
                    ->where('queue_id', $qid)
                    ->update([
                        'data' => json_encode($data),
                        'lock_token' => null,
                        'locked_at' => null,
                    ]);
                return $existing->id;
            }
            return Capsule::table('mod_wls_queue_data')->insertGetId([
                'queue_id' => $qid,
                'data' => json_encode($data),
                'created_at' => date('Y-m-d H:i:s')
            ]);
        } catch (Throwable $e) {
            self::debugLog("Queue Data Add Error: " . $e->getMessage());
            return false;
        }
    }
    
     
    public static function getQueueData($queueId, $lockToken = null) {
        try {
            self::createTablesIfNotExists();
            
            $record = Capsule::table('mod_wls_queue_data')
                ->where('queue_id', $queueId)
                ->first();
                
            if (!$record) {
                return null;
            }
            
             
            if ($lockToken && $record->lock_token && $record->lock_token !== $lockToken) {
                 
                return null;
            }
            
            return json_decode($record->data, true);
        } catch (Throwable $e) {
            self::debugLog("Queue Data Get Error: " . $e->getMessage());
            return null;
        }
    }
    
     
    public static function lockQueueData($queueId) {
        try {
            self::createTablesIfNotExists();
            
            $lockToken = bin2hex(random_bytes(32));
            
             
            $updated = Capsule::table('mod_wls_queue_data')
                ->where('queue_id', $queueId)
                ->whereNull('lock_token')
                ->update([
                    'lock_token' => $lockToken,
                    'locked_at' => date('Y-m-d H:i:s')
                ]);
            
            if ($updated > 0) {
                return $lockToken;
            }
            
             
            $staleTime = date('Y-m-d H:i:s', strtotime('-5 minutes'));
            $updated = Capsule::table('mod_wls_queue_data')
                ->where('queue_id', $queueId)
                ->where('locked_at', '<', $staleTime)
                ->update([
                    'lock_token' => $lockToken,
                    'locked_at' => date('Y-m-d H:i:s')
                ]);
            
            return $updated > 0 ? $lockToken : false;
        } catch (Throwable $e) {
            self::debugLog("Queue Lock Error: " . $e->getMessage());
            return false;
        }
    }
    
     
    public static function deleteQueueData($queueId) {
        try {
            self::createTablesIfNotExists();
            
            return Capsule::table('mod_wls_queue_data')
                ->where('queue_id', $queueId)
                ->delete();
        } catch (Throwable $e) {
            self::debugLog("Queue Data Delete Error: " . $e->getMessage());
            return false;
        }
    }
    
     
    public static function acquireCronLock($lockName = 'wls_queue_process', $duration = 60) {
        try {
            self::createTablesIfNotExists();
            
            $lockToken = bin2hex(random_bytes(16));
            $now = date('Y-m-d H:i:s');
            $expiresAt = date('Y-m-d H:i:s', time() + $duration);
            
             
            Capsule::table('mod_wls_cron_lock')
                ->where('expires_at', '<', $now)
                ->delete();
            
             
            try {
                Capsule::table('mod_wls_cron_lock')->insert([
                    'lock_name' => $lockName,
                    'lock_token' => $lockToken,
                    'locked_at' => $now,
                    'expires_at' => $expiresAt
                ]);
                return $lockToken;
            } catch (Throwable $e) {
                 
                return false;
            }
        } catch (Throwable $e) {
            self::debugLog("Cron Lock Error: " . $e->getMessage());
            return false;
        }
    }
    
     
    public static function releaseCronLock($lockName = 'wls_queue_process', $lockToken = null) {
        try {
            $query = Capsule::table('mod_wls_cron_lock')
                ->where('lock_name', $lockName);
            
            if ($lockToken) {
                $query->where('lock_token', $lockToken);
            }
            
            return $query->delete();
        } catch (Throwable $e) {
            self::debugLog("Cron Lock Release Error: " . $e->getMessage());
            return false;
        }
    }
    
    
    private static function createVPSTableIfNotExists() {
        if (!Capsule::schema()->hasTable('mod_wls_vps')) {
            Capsule::schema()->create('mod_wls_vps', function ($table) {
                 
                $table->integer('id')->unsigned()->primary();
                
                 
                $table->integer('wls_service_id')->nullable()->index();
                $table->integer('wls_vm_id')->nullable()->index();
                
                 
                $table->string('status', 50)->nullable()->index();
                $table->string('vm_status', 50)->nullable()->index();
                $table->boolean('vm_built')->default(false);
                $table->boolean('vm_powered')->default(false);
                $table->string('service_status', 50)->nullable()->index();
                
                 
                $table->string('ipv4', 45)->nullable();
                $table->text('all_ips')->nullable();  
                
                 
                $table->string('username', 100)->nullable();
                $table->text('password')->nullable();
                
                 
                $table->integer('memory')->nullable();
                $table->integer('disk')->nullable();
                $table->integer('cores')->nullable();
                $table->string('template', 100)->nullable();
                $table->string('mac_address', 50)->nullable();
                
                 
                $table->text('vm_interfaces')->nullable();
                $table->text('vm_storage')->nullable();
                $table->text('vm_resources')->nullable();
                $table->text('vm_bandwidth')->nullable();
                
                 
                $table->string('order_number', 50)->nullable()->index();
                $table->string('invoice_id', 50)->nullable();
                
                 
                $table->timestamp('vm_created_at')->nullable();
                $table->timestamp('last_sync')->nullable();
                $table->timestamp('updated_at')->nullable();
                $table->timestamp('created_at')->nullable();
            });
        }

         
        $columns = [
            'vm_interfaces' => 'text',
            'vm_storage' => 'text',
            'vm_resources' => 'text',
            'vm_bandwidth' => 'text',
            'service_status' => 'string',
            'ipv6' => 'string'
        ];

        foreach ($columns as $column => $type) {
            if (!Capsule::schema()->hasColumn('mod_wls_vps', $column)) {
                try {
                    Capsule::schema()->table('mod_wls_vps', function ($table) use ($column, $type) {
                        if ($type === 'text') {
                            $table->text($column)->nullable();
                        } else {
                            $table->string($column, 50)->nullable()->index();
                        }
                    });
                    self::debugLog("VPS - $column kolonu eklendi");
                } catch (Throwable $e) {
                    self::debugLog("VPS - $column kolonu eklenirken hata: " . $e->getMessage());
                }
            }
        }
    }
    
    public static function getStoredToken($serverId) {
        self::createTablesIfNotExists();
        
        $row = Capsule::table('mod_wls_tokens')
            ->where('server_id', $serverId)
            ->first();
        if ($row) {
            if (!empty($row->access_token)) {
                $row->access_token = self::decryptSecret($row->access_token);
            }
            if (!empty($row->refresh_token)) {
                $row->refresh_token = self::decryptSecret($row->refresh_token);
            }
        }
        return $row;
    }
    
    public static function updateTokens($serverId, $accessToken, $refreshToken) {
        self::createTablesIfNotExists();
        $sid = (int) $serverId;
        $now = date('Y-m-d H:i:s');
        $payload = [
            'access_token' => self::encryptSecret($accessToken),
            'refresh_token' => self::encryptSecret($refreshToken),
            'updated_at' => $now,
        ];
        $exists = Capsule::table('mod_wls_tokens')->where('server_id', $sid)->exists();
        if ($exists) {
            return Capsule::table('mod_wls_tokens')->where('server_id', $sid)->update($payload);
        }
        $payload['server_id'] = $sid;
        $payload['created_at'] = $now;
        try {
            return Capsule::table('mod_wls_tokens')->insert($payload);
        } catch (Throwable $dup) {
            unset($payload['server_id'], $payload['created_at']);
            return Capsule::table('mod_wls_tokens')->where('server_id', $sid)->update($payload);
        }
    }

     


    public static function clearToken($serverId) {
        self::createTablesIfNotExists();
        try {
            return Capsule::table('mod_wls_tokens')->where('server_id', (int) $serverId)->delete();
        } catch (Throwable $e) {
            self::debugLog('clearToken Error: ' . $e->getMessage());
            return false;
        }
    }
    
    public static function isTokenExpired($token) {
        if (empty($token) || !is_string($token)) return true;
        
        $tokenParts = explode('.', $token);
        if (count($tokenParts) !== 3) return true;
        
        $b64 = strtr($tokenParts[1], '-_', '+/');
        $pad = strlen($b64) % 4;
        if ($pad > 0) {
            $b64 .= str_repeat('=', 4 - $pad);
        }
        $decoded = base64_decode($b64, true);
        if ($decoded === false) return true;
        
        $payload = json_decode($decoded, true);
        if (!is_array($payload) || !isset($payload['exp'])) return true;
        
        return ((int) $payload['exp']) < (time() + 60);
    }
    
    public static function refreshToken($refreshToken, $params = null) {
        try {
            $apiBaseUrl = self::getApiBaseUrl($params);
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $apiBaseUrl . '/api/token');
            curl_setopt($ch, CURLOPT_POST, 1);
            $encodedPayload = json_encode(['refresh_token' => $refreshToken]);
            if ($encodedPayload === false) {
                throw new Exception('Failed to encode refresh token payload');
            }
            curl_setopt($ch, CURLOPT_POSTFIELDS, $encodedPayload);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            WlsTelemetry::applyCurlHeaders($ch, [
                'Content-Type: application/json',
                'Accept: application/json'
            ], 'token_refresh');
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
            if (defined('CURLPROTO_HTTPS')) {
                curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS);
            }
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            
            if (curl_errno($ch)) {
                throw new Exception(curl_error($ch));
            }
            
            curl_close($ch);
            
            if ($httpCode === 200) {
                $result = json_decode($response, true);
                if (isset($result['token']) && isset($result['refresh'])) {
                    return $result;
                }
            }
            
            return false;
        } catch (Throwable $e) {
            self::debugLog("Token Refresh Error: " . $e->getMessage());
            return false;
        }
    }

     





    public static function isWrongLoginResponse($httpCode, $decoded) {
        $code = (int) $httpCode;
        if ($code === 401 || $code === 403) {
            return true;
        }
        if ($code === 200 && is_array($decoded) && isset($decoded['error'])) {
            $errors = is_array($decoded['error']) ? $decoded['error'] : [$decoded['error']];
            foreach ($errors as $err) {
                if (is_string($err) && strtolower(trim($err)) === 'wronglogin') {
                    return true;
                }
            }
        }
        return false;
    }

    public static function decodeHtmlEncodedPassword($password) {
        return html_entity_decode((string) $password, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    private static function executeLoginRequest($apiBaseUrl, $username, $password) {
        $payload = json_encode([
            'username' => $username,
            'password' => $password,
        ]);
        if ($payload === false) {
            return [
                'http_code' => 0,
                'curl_error' => '',
                'body' => '',
                'json' => null,
                'wrong_login' => false,
                'encode_error' => true,
            ];
        }

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $apiBaseUrl . '/api/login');
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        WlsTelemetry::applyCurlHeaders($ch, [
            'Content-Type: application/json',
            'Accept: application/json',
        ], 'auth_login');
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        if (defined('CURLPROTO_HTTPS')) {
            curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS);
        }
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_errno($ch) ? (string) curl_error($ch) : '';
        curl_close($ch);

        $body = is_string($response) ? $response : '';
        $decoded = ($body !== '') ? json_decode($body, true) : null;

        return [
            'http_code' => $httpCode,
            'curl_error' => $curlError,
            'body' => $body,
            'json' => is_array($decoded) ? $decoded : null,
            'wrong_login' => ($curlError === '') && self::isWrongLoginResponse($httpCode, $decoded),
            'encode_error' => false,
        ];
    }

    private static function attemptLoginWithEntityRetry($apiBaseUrl, $username, $rawPassword) {
        $attempt = self::executeLoginRequest($apiBaseUrl, $username, $rawPassword);
        if (!empty($attempt['wrong_login'])) {
            // WHMCS can store passwords HTML-entity-encoded (&, <, >, ", ').
            // Always try raw first so passwords containing literal "&amp;" still work;
            // only retry once with the decoded value after wronglogin/401/403.
            $decodedPassword = self::decodeHtmlEncodedPassword($rawPassword);
            if ($decodedPassword !== $rawPassword && $decodedPassword !== '') {
                $retry = self::executeLoginRequest($apiBaseUrl, $username, $decodedPassword);
                $retry['retried_decoded'] = true;
                return $retry;
            }
        }
        $attempt['retried_decoded'] = false;
        return $attempt;
    }

    public static function validateClientLogin(array $params, $apiBaseUrlOverride = null) {
        $username = isset($params['serverusername']) ? trim((string) $params['serverusername']) : '';
        $password = isset($params['serverpassword']) ? (string) $params['serverpassword'] : '';
        if ($username === '' || $password === '') {
            return ['success' => false, 'error' => 'API username and password are required'];
        }

        $apiBaseUrl = ($apiBaseUrlOverride !== null && $apiBaseUrlOverride !== '')
            ? rtrim((string) $apiBaseUrlOverride, '/')
            : rtrim(self::getApiBaseUrl($params), '/');

        try {
            $res = self::attemptLoginWithEntityRetry($apiBaseUrl, $username, $password);
            if (!empty($res['encode_error'])) {
                self::debugLog('validateClientLogin: json_encode failed (invalid UTF-8 in credentials)');
                return ['success' => false, 'error' => 'Invalid characters in API credentials (must be valid UTF-8)'];
            }
            if ($res['curl_error'] !== '') {
                self::debugLog('validateClientLogin cURL: ' . $res['curl_error']);
                return ['success' => false, 'error' => 'Could not reach API: ' . $res['curl_error']];
            }

            $httpCode = (int) $res['http_code'];
            if ($httpCode === 200) {
                $result = $res['json'];
                if (is_array($result) && !empty($result['token']) && is_string($result['token'])) {
                    return [
                        'success' => true,
                        'token' => $result['token'],
                        'refresh' => (isset($result['refresh']) && is_string($result['refresh']) && $result['refresh'] !== '') ? $result['refresh'] : null,
                    ];
                }
                if (!empty($res['wrong_login'])) {
                    self::debugLog('validateClientLogin wronglogin base=' . $apiBaseUrl . ' retried_decoded=' . (!empty($res['retried_decoded']) ? '1' : '0'));
                    return ['success' => false, 'error' => 'Authentication failed — invalid username or password'];
                }
                return ['success' => false, 'error' => 'Invalid API login response'];
            }

            if ($httpCode === 401 || $httpCode === 403) {
                return ['success' => false, 'error' => 'Authentication failed — invalid username or password'];
            }

            $bodySnippet = substr((string) $res['body'], 0, 200);
            self::debugLog('validateClientLogin failed HTTP ' . $httpCode . ' base=' . $apiBaseUrl . ' body=' . $bodySnippet);
            return ['success' => false, 'error' => 'API login failed (HTTP ' . $httpCode . ')'];
        } catch (Throwable $e) {
            self::debugLog('validateClientLogin: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

     



    public static function loginWithPassword($params, $apiBaseUrlOverride = null) {
        self::createTablesIfNotExists();
        $username = isset($params['serverusername']) ? trim((string) $params['serverusername']) : '';
        $password = isset($params['serverpassword']) ? (string) $params['serverpassword'] : '';
        if (empty($params['serverid']) || $username === '' || $password === '') {
            self::debugLog('loginWithPassword: missing serverid/username/password');
            return false;
        }
        $apiBaseUrl = ($apiBaseUrlOverride !== null && $apiBaseUrlOverride !== '')
            ? rtrim((string) $apiBaseUrlOverride, '/')
            : rtrim(self::getApiBaseUrl($params), '/');
        try {
            $res = self::attemptLoginWithEntityRetry($apiBaseUrl, $username, $password);
            if (!empty($res['encode_error'])) {
                self::debugLog('loginWithPassword: json_encode failed (invalid UTF-8 in credentials)');
                return false;
            }
            if ($res['curl_error'] !== '') {
                self::debugLog('loginWithPassword cURL: ' . $res['curl_error']);
                return false;
            }

            $httpCode = (int) $res['http_code'];
            if ($httpCode === 200) {
                $result = $res['json'];
                if (is_array($result)
                    && !empty($result['token']) && is_string($result['token'])
                    && !empty($result['refresh']) && is_string($result['refresh'])) {
                    self::updateTokens($params['serverid'], $result['token'], $result['refresh']);
                    return $result['token'];
                }
                if (!empty($res['wrong_login'])) {
                    self::debugLog('loginWithPassword wronglogin base=' . $apiBaseUrl . ' retried_decoded=' . (!empty($res['retried_decoded']) ? '1' : '0'));
                    return false;
                }
            }
            self::debugLog('loginWithPassword failed HTTP ' . $httpCode . ' base=' . $apiBaseUrl . ' body=' . substr((string) $res['body'], 0, 200));
            return false;
        } catch (Throwable $e) {
            self::debugLog('loginWithPassword: ' . $e->getMessage());
            return false;
        }
    }
    
    public static function getToken($params, $forceRefresh = false) {
        try {
             
            if (!$forceRefresh) {
                $storedToken = self::getStoredToken($params['serverid']);
                
                if ($storedToken && !empty($storedToken->access_token)) {
                     
                    if (!self::isTokenExpired($storedToken->access_token)) {
                        return $storedToken->access_token;
                    }
                    
                     
                    if (!empty($storedToken->refresh_token)) {
                        $newTokens = self::refreshToken($storedToken->refresh_token, $params);
                        if ($newTokens && isset($newTokens['token']) && isset($newTokens['refresh'])) {
                            self::updateTokens($params['serverid'], $newTokens['token'], $newTokens['refresh']);
                            return $newTokens['token'];
                        }
                    }
                }
            }
            
            $newToken = self::loginWithPassword($params);
            if ($newToken) {
                return $newToken;
            }
            throw new Exception('Failed to obtain access token');
            
        } catch (Throwable $e) {
            self::debugLog("Token Error: " . $e->getMessage());
            return false;
        }
    }
    
    public static function getProducts($params) {
        try {
             
            self::createTablesIfNotExists();
            
             
            if (!Capsule::schema()->hasTable('mod_wls_tokens') || !Capsule::schema()->hasTable('mod_wls_vps')) {
                throw new Exception('Module database tables could not be created. Please reinstall the module.');
            }

            $token = self::getToken($params);
            if (!$token) {
                throw new Exception('Could not obtain API access token.');
            }

            $apiBaseUrl = self::getApiBaseUrl($params);
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $apiBaseUrl . "/api/category/8/product");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            WlsTelemetry::applyCurlHeaders($ch, [
                'Content-Type: application/json',
                'Accept: application/json',
                'Authorization: Bearer ' . $token
            ], 'portal_api');
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
            if (defined('CURLPROTO_HTTPS')) {
                curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS);
            }
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            
            if (curl_errno($ch)) {
                throw new Exception("API error: " . curl_error($ch));
            }
            
            curl_close($ch);

            if ($httpCode !== 200) {
                throw new Exception("API HTTP status: " . $httpCode);
            }

            $data = json_decode($response, true);
            if (!$data || !isset($data['products'])) {
                throw new Exception("Invalid API response");
            }

             
            self::debugLog("Module Check - Tables exist: mod_wls_tokens and mod_wls_vps");

            $options = [];
            foreach ($data['products'] as $product) {
                 
                $description = strip_tags(str_replace('<br>', ' | ', $product['description']));
                $options[] = $product['name'] . " (" . $product['id'] . ") - " . $description;
            }

            return implode(',', $options);
            
        } catch (Throwable $e) {
             
            $errorMsg = $e->getMessage();
            $tableStatus = [];
            
            try {
                $tableStatus['tokens'] = Capsule::schema()->hasTable('mod_wls_tokens') ? 'exists' : 'missing';
                $tableStatus['vps'] = Capsule::schema()->hasTable('mod_wls_vps') ? 'exists' : 'missing';
                
                self::debugLog("Module Error - Table Status: " . json_encode($tableStatus));
            } catch (Throwable $tableError) {
                self::debugLog("Module Error - Could not check table status: " . $tableError->getMessage());
            }
            
            self::debugLog("Products Error: " . $errorMsg);
            return "Hata: " . $errorMsg . " (Tablo durumu: " . json_encode($tableStatus) . ")";
        }
    }
    
    public static function checkServiceStatus($serviceId, $token) {
        try {
            $apiBaseUrl = self::getApiBaseUrl();
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $apiBaseUrl . "/api/service/" . rawurlencode((string) $serviceId));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            WlsTelemetry::applyCurlHeaders($ch, [
                'Content-Type: application/json',
                'Accept: application/json',
                'Authorization: Bearer ' . $token
            ], 'portal_api');
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
            if (defined('CURLPROTO_HTTPS')) {
                curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS);
            }
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            
            if (curl_errno($ch)) {
                throw new Exception(curl_error($ch));
            }
            
            curl_close($ch);
            
            if ($httpCode === 200) {
                $result = json_decode($response, true);
                return $result;
            }
            
            throw new Exception("API error: HTTP " . $httpCode);
            
        } catch (Throwable $e) {
            self::debugLog("Service status check error: " . $e->getMessage());
            return null;
        }
    }
    
    public static function getVMList($serviceId, $token) {
        try {
            if (!$serviceId) {
                throw new Exception("WLS Service ID not found");
            }

            $apiBaseUrl = self::getApiBaseUrl();
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $apiBaseUrl . "/api/service/" . rawurlencode((string) $serviceId) . "/vms");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            WlsTelemetry::applyCurlHeaders($ch, [
                'Content-Type: application/json',
                'Accept: application/json',
                'Authorization: Bearer ' . $token
            ], 'portal_api');
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
            if (defined('CURLPROTO_HTTPS')) {
                curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS);
            }
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            
            if (curl_errno($ch)) {
                throw new Exception(curl_error($ch));
            }
            
            curl_close($ch);
            
            if ($httpCode === 200) {
                return json_decode($response, true);
            }
            
            throw new Exception("API error: HTTP " . $httpCode);
            
        } catch (Throwable $e) {
            self::debugLog("VM list fetch error: " . $e->getMessage());
            return null;
        }
    }
    
    public static function getVMDetails($whmcsServiceId, $vmId, $token) {
        try {
             
            $vpsDetails = self::getVPSDetails($whmcsServiceId);
            
             
            self::debugLog("Debug - VPS lookup for service " . $whmcsServiceId . " (wls_service_id=" . ($vpsDetails ? (string) ($vpsDetails->wls_service_id ?? '') : 'none') . ")");
            
             
            $serviceId = $vpsDetails ? $vpsDetails->wls_service_id : null;
            if (!$serviceId) {
                if ($vpsDetails) {
                    throw new Exception("WLS Service ID bulunamadi (WHMCS Service ID: " . $whmcsServiceId . ")");
                } else {
                    throw new Exception("VPS kaydi bulunamadi (WHMCS Service ID: " . $whmcsServiceId . ")");
                }
            }

            $apiBaseUrl = self::getApiBaseUrl();
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $apiBaseUrl . "/api/service/" . rawurlencode((string) $serviceId) . "/vms/" . rawurlencode((string) $vmId));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            WlsTelemetry::applyCurlHeaders($ch, [
                'Content-Type: application/json',
                'Accept: application/json',
                'Authorization: Bearer ' . $token
            ], 'portal_api');
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
            if (defined('CURLPROTO_HTTPS')) {
                curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS);
            }
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            
            if (curl_errno($ch)) {
                throw new Exception("CURL Error: " . curl_error($ch));
            }
            
            curl_close($ch);
            
            if ($httpCode === 200) {
                $result = json_decode($response, true);
                
                if (!$result || !isset($result['vm'])) {
                    if (is_array($result) && function_exists('WhiteLabelServices_ApiPayloadIndicatesVmGone') && WhiteLabelServices_ApiPayloadIndicatesVmGone($result)
                        && function_exists('WhiteLabelServices_ReconcileWlsServiceFromPortal')) {
                        WhiteLabelServices_ReconcileWlsServiceFromPortal($whmcsServiceId, $serviceId, $token, null);
                    }
                    throw new Exception("Invalid API response: " . $response);
                }

                $vmData = $result['vm'];
                
                 
                $previousBandwidth = null;
                if ($vpsDetails && $vpsDetails->vm_bandwidth) {
                    $previousBandwidth = json_decode($vpsDetails->vm_bandwidth, true);
                }

                 
                if ($previousBandwidth && isset($vmData['bandwidth'])) {
                    $receivedDiff = $vmData['bandwidth']['data_received'] - $previousBandwidth['data_received'];
                    $sentDiff = $vmData['bandwidth']['data_sent'] - $previousBandwidth['data_sent'];
                    
                    if ($receivedDiff > 0 || $sentDiff > 0) {
                        self::debugLog("VM Bandwidth Change - Service: " . $whmcsServiceId . 
                                  " - Downloaded: " . self::formatBytes($receivedDiff) . 
                                  " - Uploaded: " . self::formatBytes($sentDiff));
                    }
                }

                 
                $updateData = [
                    'wls_service_id' => $serviceId,
                    'wls_vm_id' => $vmId,
                    'vm_status' => $vmData['status'] ?? null,
                    'vm_built' => $vmData['built'] ?? false,
                    'vm_powered' => $vmData['power'] ?? false,
                    'ipv4' => $vmData['ipv4'] ?? null,
                    'username' => $vmData['username'] ?? null,
                    'password' => isset($vmData['password']) ? self::encryptSecret($vmData['password']) : null,
                    'memory' => $vmData['memory'] ?? null,
                    'disk' => $vmData['disk'] ?? null,
                    'cores' => $vmData['cores'] ?? null,
                    'template' => $vmData['template_name'] ?? null,
                    'mac_address' => $vmData['mac'] ?? null,
                    'last_sync' => date('Y-m-d H:i:s')
                ];

                 
                if (isset($vmData['interfaces'])) {
                    $updateData['vm_interfaces'] = json_encode($vmData['interfaces']);
                }

                 
                if (isset($vmData['storage'])) {
                    $updateData['vm_storage'] = json_encode($vmData['storage']);
                }

                 
                if (isset($vmData['bandwidth'])) {
                    $updateData['vm_bandwidth'] = json_encode($vmData['bandwidth']);
                }

                 
                $resources = [
                    'memory' => $vmData['memory'] ?? null,
                    'disk' => $vmData['disk'] ?? null,
                    'cores' => $vmData['cores'] ?? null,
                    'sockets' => $vmData['sockets'] ?? null,
                    'cpus' => $vmData['cpus'] ?? null,
                    'uptime' => $vmData['uptime'] ?? null,
                    'last_check' => time()
                ];
                $updateData['vm_resources'] = json_encode($resources);

                 
                if (isset($vmData['ip']) && is_array($vmData['ip'])) {
                    $allIps = array_map(function($ipId, $ipInfo) {
                        return [
                            'id' => $ipId,
                            'ip' => $ipInfo['ipaddress'],
                            'main' => $ipInfo['main']
                        ];
                    }, array_keys($vmData['ip']), $vmData['ip']);
                    
                    $updateData['all_ips'] = json_encode($allIps);
                }

                 
                if (!$vpsDetails->vm_created_at) {
                    $updateData['vm_created_at'] = date('Y-m-d H:i:s');
                }

                 
                self::updateVPSDetails($whmcsServiceId, $updateData);

                return $result;
            }
            
            if ($httpCode === 404) {
                self::updateVPSDetails($whmcsServiceId, [
                    'wls_vm_id' => null,
                    'vm_status' => 'deleted',
                    'last_sync' => date('Y-m-d H:i:s')
                ]);
                throw new Exception("VM not found (Service ID: " . $serviceId . ", VM ID: " . $vmId . ")");
            }
            
            throw new Exception("API error: HTTP " . $httpCode . " - Response: " . $response);
            
        } catch (Throwable $e) {
            self::debugLog("VM details fetch error: " . $e->getMessage());
            return null;
        }
    }
    
    private static function formatBytes($bytes) {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);
        return round($bytes, 2) . ' ' . $units[$pow];
    }
    
    public static function updateVPSDetails($whmcsServiceId, $data) {
        try {
            self::createTablesIfNotExists();
            
             
            if (!is_numeric($whmcsServiceId) || $whmcsServiceId <= 0) {
                throw new Exception("Invalid WHMCS Service ID: " . $whmcsServiceId);
            }

             
            self::debugLog("Debug - Updating VPS details for service ID: " . $whmcsServiceId);

             
            $existingRecord = Capsule::table('mod_wls_vps')
                ->where('id', $whmcsServiceId)
                ->first();

             
            $updateData = [
                'updated_at' => date('Y-m-d H:i:s')
            ];

             
            if (isset($data['vm'])) {
                $vm = $data['vm'];
                
                 
                if (isset($vm['interfaces'])) {
                    $updateData['vm_interfaces'] = json_encode($vm['interfaces']);
                }
                
                 
                if (isset($vm['storage'])) {
                    $updateData['vm_storage'] = json_encode($vm['storage']);
                }
                
                 
                if (isset($vm['bandwidth'])) {
                    $updateData['vm_bandwidth'] = json_encode($vm['bandwidth']);
                }
                
                 
                $resources = [
                    'memory' => $vm['memory'] ?? null,
                    'disk' => $vm['disk'] ?? null,
                    'cores' => $vm['cores'] ?? null,
                    'sockets' => $vm['sockets'] ?? null,
                    'cpus' => $vm['cpus'] ?? null,
                    'uptime' => $vm['uptime'] ?? null
                ];
                $updateData['vm_resources'] = json_encode($resources);
                
                 
                $updateData = array_merge($updateData, [
                    'vm_status' => $vm['status'] ?? null,
                    'vm_built' => $vm['built'] ?? false,
                    'vm_powered' => $vm['power'] ?? false,
                    'ipv4' => $vm['ipv4'] ?? null,
                    'username' => $vm['username'] ?? null,
                    'password' => $vm['password'] ?? null,
                    'memory' => $vm['memory'] ?? null,
                    'disk' => $vm['disk'] ?? null,
                    'cores' => $vm['cores'] ?? null,
                    'template' => $vm['template_name'] ?? null,
                    'mac_address' => $vm['mac'] ?? null,
                    'last_sync' => date('Y-m-d H:i:s')
                ]);
                
                 
                if (isset($vm['ip']) && is_array($vm['ip'])) {
                    $allIps = [];
                    foreach ($vm['ip'] as $ipId => $ipInfo) {
                        $allIps[] = [
                            'id' => $ipId,
                            'ip' => $ipInfo['ipaddress'],
                            'main' => $ipInfo['main']
                        ];
                    }
                    $updateData['all_ips'] = json_encode($allIps);
                }
            } else {
                 
                foreach ($data as $field => $value) {
                    switch ($field) {
                        case 'interfaces':
                            $updateData['vm_interfaces'] = json_encode($value);
                            break;
                        case 'storage':
                            $updateData['vm_storage'] = json_encode($value);
                            break;
                        case 'bandwidth':
                            $updateData['vm_bandwidth'] = json_encode($value);
                            break;
                        case 'resources':
                            $updateData['vm_resources'] = json_encode($value);
                            break;
                        case 'last_check':
                            $updateData['last_sync'] = $value;
                            break;
                        case 'vm_power':
                            $updateData['vm_powered'] = $value;
                            break;
                        default:
                            if ($field === 'power') {
                                $updateData['vm_powered'] = $value;
                            } else {
                                $updateData[$field] = $value;
                            }
                    }
                }
            }

             
            if (!isset($updateData['status']) && $existingRecord) {
                $updateData['status'] = $existingRecord->status;
            }

             
            if (!isset($updateData['wls_service_id']) && $existingRecord && $existingRecord->wls_service_id) {
                $updateData['wls_service_id'] = $existingRecord->wls_service_id;
            }

             
            // Normalize legacy caller aliases so no fields are silently dropped
            $aliasMap = [
                'vm_ip' => 'ipv4',
                'vm_username' => 'username',
                'vm_password' => 'password',
                'vm_memory' => 'memory',
                'vm_disk' => 'disk',
                'vm_cores' => 'cores',
                'vm_template' => 'template',
                'vm_mac' => 'mac_address',
                'vm_all_ips' => 'all_ips',
                'order_num' => 'order_number',
            ];
            foreach ($aliasMap as $legacyKey => $canonKey) {
                if (array_key_exists($legacyKey, $updateData) && !array_key_exists($canonKey, $updateData)) {
                    $updateData[$canonKey] = $updateData[$legacyKey];
                }
            }

            if (isset($updateData['password']) && $updateData['password'] !== null && $updateData['password'] !== '') {
                $updateData['password'] = self::encryptSecret($updateData['password']);
            }

            // Filter to valid mod_wls_vps columns to prevent silent SQL failures
            $allowedCols = [
                'wls_service_id', 'wls_vm_id', 'status', 'vm_status', 'vm_built', 'vm_powered',
                'service_status', 'ipv4', 'ipv6', 'all_ips', 'username', 'password', 'memory',
                'disk', 'cores', 'template', 'mac_address', 'vm_interfaces', 'vm_storage',
                'vm_resources', 'vm_bandwidth', 'order_number', 'invoice_id', 'vm_created_at',
                'pve_cluster_id', 'pve_node', 'service_methods', 'methods_synced_at',
                'last_check_at', 'check_attempts', 'timeout_notified_at',
                'last_sync', 'updated_at', 'created_at',
            ];
            $updateData = array_intersect_key($updateData, array_flip($allowedCols));

            $logSafe = $updateData;
            if (isset($logSafe['password'])) {
                $logSafe['password'] = '[REDACTED]';
            }
            self::debugLog("Debug - Final update data: " . json_encode($logSafe));

             
            if ($existingRecord) {
                $result = Capsule::table('mod_wls_vps')
                    ->where('id', (int) $whmcsServiceId)
                    ->update($updateData) !== false;
            } else {
                $insertData = array_merge([
                    'id' => (int) $whmcsServiceId,
                    'created_at' => date('Y-m-d H:i:s'),
                ], $updateData);
                $result = Capsule::table('mod_wls_vps')->insert($insertData);
            }
            
             
            if (isset($data['vm']['label'])) {
                Capsule::table('tblhosting')
                    ->where('id', $whmcsServiceId)
                    ->update(['domain' => $data['vm']['label']]);
            }

             
            self::debugLog("Debug - Database update result: " . ($result ? "Success" : "Failed"));

            return $result;

        } catch (Throwable $e) {
            self::debugLog("VPS Update Error: " . $e->getMessage());
            return false;
        }
    }
    
    public static function getVPSDetails($whmcsServiceId) {
        try {
            self::createTablesIfNotExists();
            $row = Capsule::table('mod_wls_vps')
                ->where('id', $whmcsServiceId)
                ->first();
            if ($row && !empty($row->password)) {
                $row->password = self::decryptSecret($row->password);
            }
            return $row;
        } catch (Throwable $e) {
            self::debugLog("VPS details lookup error: " . $e->getMessage());
            return null;
        }
    }
    
    public static function deleteVPSDetails($whmcsServiceId) {
        try {
            self::createTablesIfNotExists();
            return Capsule::table('mod_wls_vps')
                ->where('id', $whmcsServiceId)
                ->delete();
        } catch (Throwable $e) {
            self::debugLog("VPS delete error: " . $e->getMessage());
            return false;
        }
    }
} 
