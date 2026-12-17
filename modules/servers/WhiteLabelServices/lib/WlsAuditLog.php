<?php

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

use WHMCS\Database\Capsule;

class WlsAuditLog {
    private static $ensured = false;

    public static function ensureTable() {
        if (self::$ensured) {
            return;
        }
        try {
            if (!Capsule::schema()->hasTable('mod_wls_audit_log')) {
                Capsule::schema()->create('mod_wls_audit_log', function ($table) {
                    $table->increments('id');
                    $table->integer('service_id')->default(0)->index();
                    $table->string('actor_type', 20)->default('system');
                    $table->string('actor_label', 120)->default('');
                    $table->string('action', 64)->index();
                    $table->string('status', 20)->default('ok');
                    $table->string('detail', 500)->default('');
                    $table->string('ip_address', 64)->default('');
                    $table->timestamp('created_at')->nullable()->index();
                });
            }
            self::$ensured = true;
        } catch (Throwable $e) {
        }
    }

    public static function record($serviceId, $action, $status = 'ok', $detail = '', $actorType = null, $actorLabel = null) {
        try {
            self::ensureTable();
            if (!Capsule::schema()->hasTable('mod_wls_audit_log')) {
                return;
            }
            if ($actorType === null) {
                if (!empty($_SESSION['adminid'])) {
                    $actorType = 'admin';
                } elseif (!empty($_SESSION['uid'])) {
                    $actorType = 'client';
                } else {
                    $actorType = 'cron';
                }
            }
            if ($actorLabel === null || $actorLabel === '') {
                if ($actorType === 'admin' && !empty($_SESSION['adminid'])) {
                    $actorLabel = 'Admin #' . (int) $_SESSION['adminid'];
                } elseif ($actorType === 'client' && !empty($_SESSION['uid'])) {
                    $actorLabel = 'Client #' . (int) $_SESSION['uid'];
                } elseif ($actorType === 'cron') {
                    $actorLabel = 'System / Cron';
                }
            }
            $ip = isset($_SERVER['REMOTE_ADDR']) ? substr((string) $_SERVER['REMOTE_ADDR'], 0, 64) : '';
            $cleanDetail = trim(preg_replace('/\s+/', ' ', (string) $detail));
            if (strlen($cleanDetail) > 480) {
                $cleanDetail = substr($cleanDetail, 0, 477) . '...';
            }

            $cleanStatus = in_array($status, ['ok', 'error', 'denied', 'warning'], true) ? $status : 'ok';

            Capsule::table('mod_wls_audit_log')->insert([
                'service_id' => (int) $serviceId,
                'actor_type' => substr((string) $actorType, 0, 20),
                'actor_label' => substr((string) ($actorLabel ?? ''), 0, 120),
                'action' => substr((string) $action, 0, 64),
                'status' => $cleanStatus,
                'detail' => $cleanDetail,
                'ip_address' => $ip,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (Throwable $e) {
        }
    }

    public static function recentForService($serviceId, $limit = 10) {
        try {
            self::ensureTable();
            if (!Capsule::schema()->hasTable('mod_wls_audit_log')) {
                return [];
            }
            $rawRows = Capsule::table('mod_wls_audit_log')
                ->where('service_id', (int) $serviceId)
                ->orderBy('id', 'desc')
                ->limit(max(1, min(50, (int) $limit)))
                ->get();
            $rows = is_array($rawRows) ? $rawRows : (is_object($rawRows) && method_exists($rawRows, 'all') ? $rawRows->all() : []);
            $out = [];
            foreach ($rows as $r) {
                $out[] = [
                    'id' => (int) $r->id,
                    'actor_type' => (string) ($r->actor_type ?? ''),
                    'actor_label' => (string) ($r->actor_label ?? ''),
                    'action' => (string) ($r->action ?? ''),
                    'status' => (string) ($r->status ?? 'ok'),
                    'detail' => (string) ($r->detail ?? ''),
                    'created_at' => (string) ($r->created_at ?? ''),
                ];
            }
            return $out;
        } catch (Throwable $e) {
            return [];
        }
    }
}
