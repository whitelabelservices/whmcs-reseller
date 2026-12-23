<?php

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

use WHMCS\Database\Capsule;

class WlsNotifier {
    const CONFIG_KEY = 'wls_notifier_config';

    public static function defaultConfig() {
        return [
            'enabled' => false,
            'slack_webhook' => '',
            'discord_webhook' => '',
            'telegram_bot_token' => '',
            'telegram_chat_id' => '',
            'custom_webhook_url' => '',
            'custom_webhook_secret' => '',
            'events' => [
                'low_balance' => true,
                'delayed_provision' => true,
                'failed_upgrade' => true,
                'cancel_request' => true,
                'renewal_risk' => true,
                'fx_drift' => true,
                'catalog_spec_change' => true,
                'auto_renew' => true,
                'ticket_reply' => true,
                'module_update' => true,
            ],
        ];
    }

    public static function getConfig($decryptSecrets = true) {
        $cfg = self::defaultConfig();
        try {
            if (!Capsule::schema()->hasTable('mod_wls_settings')) {
                return $cfg;
            }
            $raw = Capsule::table('mod_wls_settings')
                ->where('setting_key', self::CONFIG_KEY)
                ->value('setting_value');
            if (!is_string($raw) || trim($raw) === '') {
                return $cfg;
            }
            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) {
                return $cfg;
            }
            $cfg['enabled'] = !empty($decoded['enabled']);
            $secretKeys = ['slack_webhook', 'discord_webhook', 'telegram_bot_token', 'custom_webhook_secret'];
            foreach ($secretKeys as $sk) {
                $val = (string) ($decoded[$sk] ?? '');
                if ($decryptSecrets && $val !== '' && class_exists('WLSTokenManager')) {
                    $val = (string) WLSTokenManager::decryptSecret($val);
                }
                $cfg[$sk] = $val;
            }
            $cfg['telegram_chat_id'] = trim((string) ($decoded['telegram_chat_id'] ?? ''));
            $cfg['custom_webhook_url'] = trim((string) ($decoded['custom_webhook_url'] ?? ''));
            if (isset($decoded['events']) && is_array($decoded['events'])) {
                foreach ($cfg['events'] as $ek => $def) {
                    if (array_key_exists($ek, $decoded['events'])) {
                        $cfg['events'][$ek] = !empty($decoded['events'][$ek]);
                    }
                }
            }
        } catch (Throwable $e) {
        }
        return $cfg;
    }

    public static function saveConfig(array $input) {
        if (class_exists('WLSTokenManager')) {
            WLSTokenManager::ensureTablesExist();
        }
        $existing = self::getConfig(true);
        $out = self::defaultConfig();
        $out['enabled'] = !empty($input['enabled']);

        $keepOrSet = function ($key) use ($input, $existing) {
            if (!array_key_exists($key, $input)) {
                return $existing[$key] ?? '';
            }
            $v = trim((string) $input[$key]);
            if ($v === '__KEEP__') {
                return $existing[$key] ?? '';
            }
            return $v;
        };

        $slack = $keepOrSet('slack_webhook');
        $discord = $keepOrSet('discord_webhook');
        $tgTok = $keepOrSet('telegram_bot_token');
        $customUrl = trim((string) ($input['custom_webhook_url'] ?? ($existing['custom_webhook_url'] ?? '')));
        $customSec = $keepOrSet('custom_webhook_secret');
        $tgChat = trim((string) ($input['telegram_chat_id'] ?? ($existing['telegram_chat_id'] ?? '')));

        // Validate HTTPS URLs strictly
        foreach ([&$slack, &$discord, &$customUrl] as &$u) {
            if ($u !== '' && !self::isSafeWebhookUrl($u)) {
                $u = '';
            }
        }
        unset($u);

        $enc = function ($val) {
            if ($val === '') return '';
            if (!class_exists('WLSTokenManager')) {
                require_once __DIR__ . '/TokenManager.php';
            }
            return (string) WLSTokenManager::encryptSecret($val);
        };

        $out['slack_webhook'] = $enc($slack);
        $out['discord_webhook'] = $enc($discord);
        $out['telegram_bot_token'] = $enc($tgTok);
        $out['telegram_chat_id'] = $tgChat;
        $out['custom_webhook_url'] = $customUrl;
        $out['custom_webhook_secret'] = $enc($customSec);

        foreach ($out['events'] as $ek => $def) {
            $out['events'][$ek] = isset($input['events'][$ek]) ? !empty($input['events'][$ek]) : false;
        }

        Capsule::table('mod_wls_settings')->updateOrInsert(
            ['setting_key' => self::CONFIG_KEY],
            ['setting_value' => json_encode($out, JSON_UNESCAPED_SLASHES), 'updated_at' => date('Y-m-d H:i:s')]
        );
        return true;
    }

    public static function isPublicRoutableIp($ip) {
        $ip = trim((string) $ip, " \t\n\r\0\x0B[]");
        if ($ip === '' || !filter_var($ip, FILTER_VALIDATE_IP)) {
            return false;
        }
        $bin = @inet_pton($ip);
        if ($bin === false) {
            return false;
        }
        $len = strlen($bin);
        if ($len === 4) {
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return false;
            }
            $u = unpack('N', $bin);
            $long = $u ? (int) $u[1] : 0;
            // Block CGNAT 100.64.0.0/10, 0.0.0.0/8, 127.0.0.0/8, 169.254.0.0/16, 198.18.0.0/15, 224.0.0.0/3
            if (($long & 0xFFC00000) === 0x64400000) return false;
            if (($long & 0xFF000000) === 0x00000000) return false;
            if (($long & 0xFF000000) === 0x7F000000) return false;
            if (($long & 0xFFFF0000) === 0xA9FE0000) return false;
            if (($long & 0xFFFE0000) === 0xC6120000) return false;
            if (($long & 0xE0000000) === 0xE0000000) return false;
            return true;
        }
        if ($len === 16) {
            // Unconditionally reject IPv4-mapped (::ffff:0:0/96), IPv4-compatible (::/96), and NAT64 (64:ff9b::/96)
            $prefix12 = substr($bin, 0, 12);
            if ($prefix12 === "\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\xff\xff") return false;
            if ($prefix12 === "\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00") return false;
            if ($prefix12 === "\x00\x64\xff\x9b\x00\x00\x00\x00\x00\x00\x00\x00") return false;
            // Reject ULA fc00::/7, link-local fe80::/10, multicast ff00::/8, docs 2001:db8::/32
            $b0 = ord($bin[0]);
            $b1 = ord($bin[1]);
            if (($b0 & 0xFE) === 0xFC) return false;
            if ($b0 === 0xFE && ($b1 & 0xC0) === 0x80) return false;
            if ($b0 === 0xFF) return false;
            if (substr($bin, 0, 4) === "\x20\x01\x0d\xb8") return false;
            return (bool) filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
        }
        return false;
    }

    public static function isSafeWebhookUrl($url) {
        $url = trim((string) $url);
        if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }
        $parts = parse_url($url);
        if (!$parts || strtolower((string) ($parts['scheme'] ?? '')) !== 'https') {
            return false;
        }
        if (isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }
        if (isset($parts['port']) && (int) $parts['port'] !== 443) {
            return false;
        }
        $rawHost = strtolower((string) ($parts['host'] ?? ''));
        $host = trim($rawHost, '[]');
        if ($host === '' || $host === 'localhost' || substr($host, -6) === '.local' || substr($host, -9) === '.internal') {
            return false;
        }
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return self::isPublicRoutableIp($host);
        }
        return true;
    }

    public static function notify($eventKey, $title, $message, $severity = 'info', array $context = [], $cooldownSeconds = 300) {
        try {
            $cfg = self::getConfig(true);
            if (empty($cfg['enabled']) && $eventKey !== 'test') {
                return ['sent' => 0, 'skipped' => 'disabled'];
            }
            if ($eventKey !== 'test' && empty($cfg['events'][$eventKey])) {
                return ['sent' => 0, 'skipped' => 'event_disabled'];
            }

            // Cooldown deduplication for automated cron events
            if ($eventKey !== 'test' && $cooldownSeconds > 0 && Capsule::schema()->hasTable('mod_wls_settings')) {
                $dedupeKey = 'wls_alert_cd_' . substr(md5($eventKey . '|' . $title), 0, 16);
                $lastSent = Capsule::table('mod_wls_settings')->where('setting_key', $dedupeKey)->value('setting_value');
                if ($lastSent && strtotime((string) $lastSent) && (time() - strtotime((string) $lastSent)) < $cooldownSeconds) {
                    return ['sent' => 0, 'skipped' => 'cooldown'];
                }
                Capsule::table('mod_wls_settings')->updateOrInsert(
                    ['setting_key' => $dedupeKey],
                    ['setting_value' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]
                );
            }

            $results = [];
            $sent = 0;
            $sevTag = strtoupper((string) $severity);
            $emoji = $severity === 'error' ? '🚨' : ($severity === 'warning' ? '⚠️' : ($severity === 'success' ? '✅' : 'ℹ️'));
            $plainText = $emoji . ' [WLS ' . $sevTag . '] ' . $title . "\n" . $message;

            // 1. Slack Incoming Webhook
            if ($cfg['slack_webhook'] !== '' && self::isSafeWebhookUrl($cfg['slack_webhook'])) {
                $color = $severity === 'error' ? '#ef4444' : ($severity === 'warning' ? '#f59e0b' : ($severity === 'success' ? '#10b981' : '#6366f1'));
                $ok = self::postJson($cfg['slack_webhook'], [
                    'text' => $plainText,
                    'attachments' => [[
                        'color' => $color,
                        'title' => $title,
                        'text' => $message,
                        'footer' => 'WLS Reseller Panel',
                        'ts' => time(),
                    ]],
                ]);
                $results['slack'] = $ok;
                if ($ok) $sent++;
            }

            // 2. Discord Webhook
            if ($cfg['discord_webhook'] !== '' && self::isSafeWebhookUrl($cfg['discord_webhook'])) {
                $decColor = $severity === 'error' ? 15680580 : ($severity === 'warning' ? 16096779 : ($severity === 'success' ? 1096065 : 6514417));
                $ok = self::postJson($cfg['discord_webhook'], [
                    'content' => null,
                    'embeds' => [[
                        'title' => $emoji . ' ' . $title,
                        'description' => substr((string) $message, 0, 3800),
                        'color' => $decColor,
                        'timestamp' => gmdate('c'),
                        'footer' => ['text' => 'WLS Reseller Panel'],
                    ]],
                ]);
                $results['discord'] = $ok;
                if ($ok) $sent++;
            }

            // 3. Telegram Bot API
            if ($cfg['telegram_bot_token'] !== '' && $cfg['telegram_chat_id'] !== '') {
                $tgUrl = 'https://api.telegram.org/bot' . rawurlencode($cfg['telegram_bot_token']) . '/sendMessage';
                $ok = self::postJson($tgUrl, [
                    'chat_id' => $cfg['telegram_chat_id'],
                    'text' => substr($plainText, 0, 3900),
                    'disable_web_page_preview' => true,
                ]);
                $results['telegram'] = $ok;
                if ($ok) $sent++;
            }

            // 4. Custom Signed JSON Webhook (HMAC-SHA256)
            if ($cfg['custom_webhook_url'] !== '' && self::isSafeWebhookUrl($cfg['custom_webhook_url'])) {
                $payload = [
                    'event' => (string) $eventKey,
                    'severity' => (string) $severity,
                    'title' => (string) $title,
                    'message' => (string) $message,
                    'context' => $context,
                    'timestamp' => gmdate('c'),
                ];
                $jsonBody = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $extraHeaders = [];
                if ($cfg['custom_webhook_secret'] !== '' && is_string($jsonBody)) {
                    $sig = hash_hmac('sha256', $jsonBody, $cfg['custom_webhook_secret']);
                    $extraHeaders[] = 'X-WLS-Signature: sha256=' . $sig;
                }
                $ok = self::postJson($cfg['custom_webhook_url'], $payload, $extraHeaders);
                $results['webhook'] = $ok;
                if ($ok) $sent++;
            }

            return ['sent' => $sent, 'channels' => $results];
        } catch (Throwable $e) {
            if (function_exists('WLS_debugLog')) {
                WLS_debugLog('WlsNotifier error: ' . $e->getMessage());
            }
            return ['sent' => 0, 'error' => $e->getMessage()];
        }
    }

    private static function postJson($url, array $payload, array $extraHeaders = []) {
        if (!self::isSafeWebhookUrl($url)) {
            return false;
        }
        $parts = parse_url($url);
        $rawHost = strtolower((string) ($parts['host'] ?? ''));
        $host = trim($rawHost, '[]');
        $port = isset($parts['port']) ? (int) $parts['port'] : 443;
        if ($host === '' || $port !== 443) {
            return false;
        }

        // Resolve both A and AAAA records and FAIL CLOSED on empty or private/reserved IPs
        $resolvedIps = [];
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $resolvedIps[] = $host;
        } else {
            $v4 = @gethostbynamel($host);
            if (is_array($v4)) {
                foreach ($v4 as $ip) {
                    $resolvedIps[] = $ip;
                }
            }
            if (function_exists('dns_get_record') && defined('DNS_AAAA')) {
                $aaaa = @dns_get_record($host, DNS_AAAA);
                if (is_array($aaaa)) {
                    foreach ($aaaa as $rec) {
                        if (!empty($rec['ipv6'])) {
                            $resolvedIps[] = (string) $rec['ipv6'];
                        }
                    }
                }
            }
        }
        $resolvedIps = array_values(array_unique($resolvedIps));
        if (empty($resolvedIps)) {
            return false;
        }
        $pinnedIp = null;
        foreach ($resolvedIps as $ip) {
            if (!self::isPublicRoutableIp($ip)) {
                return false;
            }
            if ($pinnedIp === null && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                $pinnedIp = $ip;
            }
        }
        if ($pinnedIp === null) {
            $pinnedIp = $resolvedIps[0];
        }

        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($body)) return false;

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        if (!filter_var($host, FILTER_VALIDATE_IP) && defined('CURLOPT_RESOLVE')) {
            $pinVal = (strpos($pinnedIp, ':') !== false) ? ('[' . $pinnedIp . ']') : $pinnedIp;
            curl_setopt($ch, CURLOPT_RESOLVE, [$host . ':' . $port . ':' . $pinVal]);
        }
        if (defined('CURLPROTO_HTTPS')) {
            curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS);
        }
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 8);
        $headers = array_merge(['Content-Type: application/json', 'Accept: application/json'], $extraHeaders);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        return ($err === '' && $code >= 200 && $code < 300);
    }
}
