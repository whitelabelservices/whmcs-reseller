<?php

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

use WHMCS\Database\Capsule;

class WlsClientBanners {
    private static $ensured = false;

    public static function ensureTable() {
        if (self::$ensured) {
            return;
        }
        try {
            if (!Capsule::schema()->hasTable('mod_wls_banners')) {
                Capsule::schema()->create('mod_wls_banners', function ($table) {
                    $table->increments('id');
                    $table->string('title', 200);
                    $table->text('message');
                    $table->string('severity', 20)->default('info'); // info | warning | danger | success
                    $table->string('target_locations', 64)->default('all'); // all or csv: tr,de,us
                    $table->timestamp('starts_at')->nullable();
                    $table->timestamp('ends_at')->nullable();
                    $table->boolean('active')->default(true)->index();
                    $table->timestamp('created_at')->nullable();
                    $table->timestamp('updated_at')->nullable();
                });
            }
            self::$ensured = true;
        } catch (Throwable $e) {
        }
    }

    public static function listAll() {
        self::ensureTable();
        try {
            if (!Capsule::schema()->hasTable('mod_wls_banners')) return [];
            $raw = Capsule::table('mod_wls_banners')->orderBy('id', 'desc')->limit(50)->get();
            $rows = is_array($raw) ? $raw : (is_object($raw) && method_exists($raw, 'all') ? $raw->all() : []);
            $out = [];
            foreach ($rows as $r) {
                $out[] = [
                    'id' => (int) $r->id,
                    'title' => (string) ($r->title ?? ''),
                    'message' => (string) ($r->message ?? ''),
                    'severity' => (string) ($r->severity ?? 'info'),
                    'target_locations' => (string) ($r->target_locations ?? 'all'),
                    'starts_at' => (string) ($r->starts_at ?? ''),
                    'ends_at' => (string) ($r->ends_at ?? ''),
                    'active' => !empty($r->active),
                    'created_at' => (string) ($r->created_at ?? ''),
                ];
            }
            return $out;
        } catch (Throwable $e) {
            return [];
        }
    }

    public static function getActiveForLocation($locationCode) {
        self::ensureTable();
        $loc = strtolower(trim((string) $locationCode));
        try {
            if (!Capsule::schema()->hasTable('mod_wls_banners')) return [];
            $now = date('Y-m-d H:i:s');
            $raw = Capsule::table('mod_wls_banners')
                ->where('active', 1)
                ->orderBy('id', 'desc')
                ->limit(15)
                ->get();
            $rows = is_array($raw) ? $raw : (is_object($raw) && method_exists($raw, 'all') ? $raw->all() : []);
            $matched = [];
            foreach ($rows as $r) {
                if (!empty($r->starts_at) && (string) $r->starts_at > $now) continue;
                if (!empty($r->ends_at) && (string) $r->ends_at < $now) continue;
                $targets = array_filter(array_map('trim', explode(',', strtolower((string) ($r->target_locations ?? 'all')))));
                if (in_array('all', $targets, true) || ($loc !== '' && in_array($loc, $targets, true))) {
                    $matched[] = [
                        'id' => (int) $r->id,
                        'title' => (string) ($r->title ?? ''),
                        'message' => (string) ($r->message ?? ''),
                        'severity' => in_array((string) $r->severity, ['info', 'warning', 'danger', 'success'], true) ? (string) $r->severity : 'info',
                    ];
                }
            }
            return $matched;
        } catch (Throwable $e) {
            return [];
        }
    }

    public static function create(array $data) {
        self::ensureTable();
        $title = trim((string) ($data['title'] ?? ''));
        $message = trim((string) ($data['message'] ?? ''));
        if ($title === '' || $message === '') {
            throw new Exception('Banner title and message are required.');
        }
        $sev = strtolower(trim((string) ($data['severity'] ?? 'info')));
        if (!in_array($sev, ['info', 'warning', 'danger', 'success'], true)) {
            $sev = 'info';
        }
        $locsRaw = $data['target_locations'] ?? 'all';
        if (is_array($locsRaw)) {
            $cleanLocs = array_values(array_intersect(['all', 'tr', 'de', 'us'], array_map('strtolower', $locsRaw)));
            $targetLocs = empty($cleanLocs) || in_array('all', $cleanLocs, true) ? 'all' : implode(',', $cleanLocs);
        } else {
            $cleanLocs = array_values(array_intersect(['all', 'tr', 'de', 'us'], array_map('trim', explode(',', strtolower((string) $locsRaw)))));
            $targetLocs = empty($cleanLocs) || in_array('all', $cleanLocs, true) ? 'all' : implode(',', $cleanLocs);
        }
        $startsAt = trim((string) ($data['starts_at'] ?? ''));
        $endsAt = trim((string) ($data['ends_at'] ?? ''));
        $startsSql = ($startsAt !== '' && strtotime($startsAt)) ? date('Y-m-d H:i:s', strtotime($startsAt)) : null;
        $endsSql = ($endsAt !== '' && strtotime($endsAt)) ? date('Y-m-d H:i:s', strtotime($endsAt)) : null;

        return (int) Capsule::table('mod_wls_banners')->insertGetId([
            'title' => substr($title, 0, 200),
            'message' => substr($message, 0, 2000),
            'severity' => $sev,
            'target_locations' => $targetLocs,
            'starts_at' => $startsSql,
            'ends_at' => $endsSql,
            'active' => 1,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public static function toggle($id, $active) {
        self::ensureTable();
        return Capsule::table('mod_wls_banners')
            ->where('id', (int) $id)
            ->update(['active' => $active ? 1 : 0, 'updated_at' => date('Y-m-d H:i:s')]);
    }

    public static function delete($id) {
        self::ensureTable();
        return Capsule::table('mod_wls_banners')->where('id', (int) $id)->delete();
    }
}
