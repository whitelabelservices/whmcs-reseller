<?php

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

use WHMCS\Database\Capsule;

class WlsUpdater {
    const GITHUB_OWNER = 'whitelabelservices';
    const GITHUB_REPO = 'whmcs-reseller';
    const GITHUB_LATEST_API = 'https://api.github.com/repos/whitelabelservices/whmcs-reseller/releases/latest';
    const GITHUB_RELEASES_URL = 'https://github.com/whitelabelservices/whmcs-reseller/releases';

    const SETTING_AUTO_MODE = 'updater_auto_mode';
    const SETTING_LAST_CHECK = 'updater_last_check';
    const SETTING_ETAG = 'updater_etag';
    const SETTING_CACHED_RELEASE = 'updater_cached_release';
    const SETTING_NOTIFIED_VERSION = 'updater_notified_version';
    const SETTING_LAST_RESULT = 'updater_last_result';
    const SETTING_INSTALLED_FILES = 'updater_installed_files';
    const SETTING_BACKOFF_UNTIL = 'updater_backoff_until';

    const CHECK_TTL_SECONDS = 43200; // 12 hours
    const MAX_ARCHIVE_BYTES = 52428800; // 50 MB
    const MAX_ENTRY_BYTES = 10485760; // 10 MB per extracted file
    const MAX_UNCOMPRESSED_BYTES = 104857600; // 100 MB total uncompressed cap
    const MAX_BACKUPS_RETAINED = 3;
    const MIN_FREE_DISK_BYTES = 52428800; // 50 MB minimum

    const ALLOWED_AUTO_MODES = ['notify_only', 'patch_only', 'minor_and_patch'];

    const ALLOWED_DOWNLOAD_HOSTS = [
        'api.github.com',
        'github.com',
        'objects.githubusercontent.com',
        'release-assets.githubusercontent.com',
        'github-releases.githubusercontent.com',
        'codeload.github.com',
    ];

    const ALLOWED_ARCHIVE_PREFIXES = [
        'modules/servers/WhiteLabelServices/',
        'modules/addons/wlsportal/',
    ];

    const ALLOWED_ARCHIVE_EXACT = [
        'includes/hooks/whitelabelservices_loader.php',
    ];

    const REQUIRED_CORE_FILES = [
        'modules/servers/WhiteLabelServices/WhiteLabelServices.php',
        'modules/servers/WhiteLabelServices/hooks.php',
        'modules/servers/WhiteLabelServices/lib/WlsTelemetry.php',
        'modules/servers/WhiteLabelServices/lib/WlsUpdater.php',
        'modules/addons/wlsportal/wlsportal.php',
        'includes/hooks/whitelabelservices_loader.php',
    ];

    /**
     * Trusted ECDSA P-256 (prime256v1) release signing public keys.
     * Private keys are NEVER stored in the repository or WHMCS installations.
     */
    const SIGNING_PUBLIC_KEYS = [
        'wls-rel-2026-ec256-1' => "-----BEGIN PUBLIC KEY-----\nMFkwEwYHKoZIzj0CAQYIKoZIzj0DAQcDQgAEzKBYw+aS5W+c0g8ziIQAda94ZFYT\n0HJMs+TqXGqHr05IozJZ4jAtqVsFq+Sxt9vCUZZ7tc94zhzFouwtYAQ5Fg==\n-----END PUBLIC KEY-----",
    ];

    /* ------------------------------------------------------------------
     * Settings & Version Helpers
     * ------------------------------------------------------------------ */

    public static function getCurrentVersion() {
        if (defined('WLS_MODULE_VERSION') && trim((string) WLS_MODULE_VERSION) !== '') {
            return trim((string) WLS_MODULE_VERSION);
        }
        return '1.2.0';
    }

    public static function getWhmcsRoot($overrideRoot = null) {
        if (is_string($overrideRoot) && trim($overrideRoot) !== '') {
            $real = realpath($overrideRoot);
            return $real !== false ? rtrim($real, '/\\') : rtrim($overrideRoot, '/\\');
        }
        if (defined('ROOTDIR') && trim((string) ROOTDIR) !== '') {
            $real = realpath((string) ROOTDIR);
            if ($real !== false) {
                return rtrim($real, '/\\');
            }
        }
        $fallback = realpath(dirname(__DIR__, 4));
        return $fallback !== false ? rtrim($fallback, '/\\') : rtrim(dirname(__DIR__, 4), '/\\');
    }

    private static function isOwnedNonSymlinkDir($path) {
        if (!is_dir($path) || is_link($path) || !is_writable($path)) {
            return false;
        }
        if (function_exists('posix_geteuid')) {
            $owner = @fileowner($path);
            if ($owner !== false && (int) $owner !== (int) @posix_geteuid()) {
                return false;
            }
        }
        return true;
    }

    public static function getStorageBaseDir($whmcsRoot = null) {
        $root = self::getWhmcsRoot($whmcsRoot);
        $rootHash = substr(hash('sha256', $root), 0, 12);

        // 1. Prefer private vault OUTSIDE webroot (sibling to public_html / WHMCS root)
        $parentDir = dirname($root);
        if ($parentDir !== '' && $parentDir !== $root && $parentDir !== '/' && is_dir($parentDir)) {
            $outsideVault = $parentDir . '/.wls_updater_vault_' . $rootHash;
            if (self::isOwnedNonSymlinkDir($outsideVault)) {
                return $outsideVault;
            }
            if (!file_exists($outsideVault) && !is_link($outsideVault) && is_writable($parentDir)) {
                if (@mkdir($outsideVault, 0700, true) && self::isOwnedNonSymlinkDir($outsideVault)) {
                    @chmod($outsideVault, 0700);
                    return $outsideVault;
                }
            }
        }

        // 2. Second choice: OS temp directory outside webroot (mode 0700, strictly non-symlink & owned by current UID)
        $sysTmp = rtrim((string) sys_get_temp_dir(), '/\\');
        if ($sysTmp !== '' && is_dir($sysTmp) && is_writable($sysTmp)) {
            $uidTag = function_exists('posix_geteuid') ? ('_' . (int) @posix_geteuid()) : '';
            $tmpVault = $sysTmp . '/wls_updater_vault_' . $rootHash . $uidTag;
            if (self::isOwnedNonSymlinkDir($tmpVault)) {
                return $tmpVault;
            }
            if (!file_exists($tmpVault) && !is_link($tmpVault) && @mkdir($tmpVault, 0700, true) && self::isOwnedNonSymlinkDir($tmpVault)) {
                @chmod($tmpVault, 0700);
                return $tmpVault;
            }
        }

        // 3. Last resort fallback inside module storage (protected by .htaccess + index.php + 64-bit random IDs)
        return $root . '/modules/servers/WhiteLabelServices/storage';
    }

    public static function isVaultInsideWebroot($whmcsRoot = null) {
        $root = self::getWhmcsRoot($whmcsRoot);
        $vault = self::getStorageBaseDir($whmcsRoot);
        return strpos($vault, $root . '/') === 0;
    }

    public static function getBackupVaultDir($whmcsRoot = null) {
        return self::getStorageBaseDir($whmcsRoot) . '/update_backups';
    }

    public static function getStagingBaseDir($whmcsRoot = null) {
        return self::getStorageBaseDir($whmcsRoot) . '/update_staging';
    }

    private static function getBackupHmacSecret($whmcsRoot = null) {
        global $cc_encryption_hash;
        $seed = is_string($cc_encryption_hash ?? null) && $cc_encryption_hash !== ''
            ? $cc_encryption_hash
            : ('wls-vault-' . self::getWhmcsRoot($whmcsRoot) . '-' . __FILE__);
        return hash('sha256', 'wls_backup_meta_hmac_v1:' . $seed);
    }

    private static function computeBackupMetaHmac(array $meta, $whmcsRoot = null) {
        $payload = json_encode([
            'backup_id' => (string) ($meta['backup_id'] ?? ''),
            'version' => (string) ($meta['version'] ?? ''),
            'created_ts' => (int) ($meta['created_ts'] ?? 0),
            'file_count' => (int) ($meta['file_count'] ?? 0),
            'size_bytes' => (int) ($meta['size_bytes'] ?? 0),
            'sha256' => (string) ($meta['sha256'] ?? ''),
            'added_files' => is_array($meta['added_files'] ?? null) ? array_values($meta['added_files']) : [],
        ]);
        return hash_hmac('sha256', (string) $payload, self::getBackupHmacSecret($whmcsRoot));
    }

    public static function getInstalledWhmcsVersion() {
        try {
            if (class_exists('WHMCS\\Database\\Capsule') && Capsule::schema()->hasTable('tblconfiguration')) {
                $v = (string) Capsule::table('tblconfiguration')->where('setting', 'Version')->value('value');
                if (preg_match('/^(\d+\.\d+(?:\.\d+)?)/', trim($v), $m)) {
                    return $m[1];
                }
            }
        } catch (Throwable $e) {
        }
        return '';
    }

    private static function getSetting($key, $default = null) {
        try {
            if (!class_exists('WHMCS\\Database\\Capsule') || !Capsule::schema()->hasTable('mod_wls_settings')) {
                return $default;
            }
            $val = Capsule::table('mod_wls_settings')
                ->where('setting_key', (string) $key)
                ->value('setting_value');
            return $val !== null ? $val : $default;
        } catch (Throwable $e) {
            return $default;
        }
    }

    private static function setSetting($key, $value) {
        try {
            if (class_exists('WLSTokenManager')) {
                WLSTokenManager::ensureTablesExist();
            }
            if (!class_exists('WHMCS\\Database\\Capsule') || !Capsule::schema()->hasTable('mod_wls_settings')) {
                return false;
            }
            Capsule::table('mod_wls_settings')->updateOrInsert(
                ['setting_key' => (string) $key],
                [
                    'setting_value' => (string) $value,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]
            );
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    public static function getAutoMode() {
        $raw = strtolower(trim((string) self::getSetting(self::SETTING_AUTO_MODE, 'notify_only')));
        return in_array($raw, self::ALLOWED_AUTO_MODES, true) ? $raw : 'notify_only';
    }

    public static function setAutoMode($mode) {
        $m = strtolower(trim((string) $mode));
        if (!in_array($m, self::ALLOWED_AUTO_MODES, true)) {
            $m = 'notify_only';
        }
        return self::setSetting(self::SETTING_AUTO_MODE, $m);
    }

    public static function parseSemVer($ver) {
        $clean = ltrim(trim((string) $ver), 'vV');
        if (!preg_match('/^(\d+)\.(\d+)\.(\d+)$/', $clean, $m)) {
            return null;
        }
        return [(int) $m[1], (int) $m[2], (int) $m[3]];
    }

    public static function classifyVersionBump($currentVer, $targetVer) {
        $c = self::parseSemVer($currentVer);
        $t = self::parseSemVer($targetVer);
        if (!$c || !$t) {
            return 'unknown';
        }
        if (version_compare(implode('.', $t), implode('.', $c), '<=')) {
            return 'none';
        }
        if ($t[0] > $c[0]) {
            return 'major';
        }
        if ($t[1] > $c[1]) {
            return 'minor';
        }
        return 'patch';
    }

    public static function isEligibleForAutoUpdate($currentVer, $targetVer, $mode = null) {
        $m = $mode !== null ? $mode : self::getAutoMode();
        if ($m === 'notify_only') {
            return false;
        }
        $bump = self::classifyVersionBump($currentVer, $targetVer);
        if ($bump === 'major' || $bump === 'none' || $bump === 'unknown') {
            return false;
        }
        if ($m === 'patch_only') {
            return $bump === 'patch';
        }
        if ($m === 'minor_and_patch') {
            return ($bump === 'patch' || $bump === 'minor');
        }
        return false;
    }

    public static function getCachedStatus() {
        $current = self::getCurrentVersion();
        $cachedRaw = self::getSetting(self::SETTING_CACHED_RELEASE, '');
        $cached = is_string($cachedRaw) && $cachedRaw !== '' ? json_decode($cachedRaw, true) : null;
        $lastResultRaw = self::getSetting(self::SETTING_LAST_RESULT, '');
        $lastResult = is_string($lastResultRaw) && $lastResultRaw !== '' ? json_decode($lastResultRaw, true) : null;
        $lastCheck = (int) self::getSetting(self::SETTING_LAST_CHECK, 0);

        $latestVer = is_array($cached) ? (string) ($cached['latest_version'] ?? '') : '';
        $hasUpdate = ($latestVer !== '' && self::parseSemVer($latestVer) !== null && version_compare($latestVer, $current, '>'));

        return [
            'current_version' => $current,
            'latest_version' => $latestVer,
            'has_update' => $hasUpdate,
            'bump_type' => $hasUpdate ? self::classifyVersionBump($current, $latestVer) : 'none',
            'signature_verified' => is_array($cached) ? !empty($cached['signature_verified']) : false,
            'critical_security' => is_array($cached) ? !empty($cached['critical_security']) : false,
            'manifest' => is_array($cached) && is_array($cached['manifest'] ?? null) ? $cached['manifest'] : null,
            'release_url' => is_array($cached) && !empty($cached['release_url']) ? (string) $cached['release_url'] : self::GITHUB_RELEASES_URL,
            'state' => is_array($cached) ? (string) ($cached['state'] ?? 'unchecked') : 'unchecked',
            'state_message' => is_array($cached) ? (string) ($cached['state_message'] ?? '') : '',
            'checked_at' => $lastCheck > 0 ? date('Y-m-d H:i:s', $lastCheck) : null,
            'checked_ts' => $lastCheck,
            'auto_mode' => self::getAutoMode(),
            'last_result' => is_array($lastResult) ? $lastResult : null,
        ];
    }

    /* ------------------------------------------------------------------
     * Strict HTTPS GitHub Client (Zero SSRF / Safe Redirect Hops)
     * ------------------------------------------------------------------ */

    public static function isAllowedGithubUrl($url) {
        if (!is_string($url) || trim($url) === '') {
            return false;
        }
        $parts = @parse_url(trim($url));
        if (!is_array($parts)) {
            return false;
        }
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        $port = isset($parts['port']) ? (int) $parts['port'] : 443;
        if ($scheme !== 'https' || $port !== 443 || $host === '') {
            return false;
        }
        return in_array($host, self::ALLOWED_DOWNLOAD_HOSTS, true);
    }

    private static function safeGithubGet($url, array $extraHeaders = [], $destFile = null, $maxRedirects = 4) {
        $currentUrl = trim((string) $url);
        for ($hop = 0; $hop <= $maxRedirects; $hop++) {
            if (!self::isAllowedGithubUrl($currentUrl)) {
                return ['ok' => false, 'http_code' => 0, 'error' => 'Blocked untrusted download host', 'headers' => [], 'body' => ''];
            }

            $respHeaders = [];
            $ch = curl_init($currentUrl);
            $ua = class_exists('WlsTelemetry') ? WlsTelemetry::getUserAgent() : ('WhiteLabelServices-WHMCS/' . self::getCurrentVersion());
            $hasCustomAccept = false;
            foreach ($extraHeaders as $eh) {
                if (stripos((string) $eh, 'accept:') === 0) {
                    $hasCustomAccept = true;
                    break;
                }
            }
            $baseHeaders = ['User-Agent: ' . $ua];
            if (!$hasCustomAccept) {
                $baseHeaders[] = 'Accept: application/vnd.github+json';
            }
            $headers = array_merge($baseHeaders, $extraHeaders);

            curl_setopt_array($ch, [
                CURLOPT_HTTPGET => true,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_PROTOCOLS => defined('CURLPROTO_HTTPS') ? CURLPROTO_HTTPS : 2,
                CURLOPT_CONNECTTIMEOUT => 12,
                CURLOPT_TIMEOUT => $destFile !== null ? 90 : 20,
                CURLOPT_HEADERFUNCTION => function ($curl, $headerLine) use (&$respHeaders) {
                    $len = strlen($headerLine);
                    $parts = explode(':', $headerLine, 2);
                    if (count($parts) === 2) {
                        $respHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
                    }
                    return $len;
                },
            ]);

            $fp = null;
            $downloadedBytes = 0;
            $sizeExceeded = false;
            if ($destFile !== null) {
                $fp = @fopen($destFile, 'wb');
                if (!$fp) {
                    curl_close($ch);
                    return ['ok' => false, 'http_code' => 0, 'error' => 'Cannot open temporary download file', 'headers' => [], 'body' => ''];
                }
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, false);
                curl_setopt($ch, CURLOPT_WRITEFUNCTION, function ($curl, $chunk) use ($fp, &$downloadedBytes, &$sizeExceeded) {
                    $len = strlen($chunk);
                    $downloadedBytes += $len;
                    if ($downloadedBytes > self::MAX_ARCHIVE_BYTES) {
                        $sizeExceeded = true;
                        return 0;
                    }
                    $written = fwrite($fp, $chunk);
                    return ($written === false) ? 0 : $written;
                });
            } else {
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            }

            $body = curl_exec($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);

            if ($fp !== null) {
                fclose($fp);
            }

            if ($sizeExceeded) {
                if ($destFile !== null && is_file($destFile)) {
                    @unlink($destFile);
                }
                return ['ok' => false, 'http_code' => $httpCode, 'error' => 'Release archive exceeds 50 MB safety limit', 'headers' => $respHeaders, 'body' => ''];
            }

            if (in_array($httpCode, [301, 302, 303, 307, 308], true) && !empty($respHeaders['location'])) {
                if ($destFile !== null && is_file($destFile)) {
                    @unlink($destFile);
                }
                $nextUrl = trim((string) $respHeaders['location']);
                if (strpos($nextUrl, '/') === 0) {
                    $p = parse_url($currentUrl);
                    $nextUrl = 'https://' . ($p['host'] ?? '') . $nextUrl;
                }
                $currentUrl = $nextUrl;
                // Do not forward GitHub API Accept / auth / ETag headers to S3/object storage redirects
                $extraHeaders = ['Accept: application/octet-stream'];
                continue;
            }

            if ($curlErr !== '') {
                if ($destFile !== null && is_file($destFile)) {
                    @unlink($destFile);
                }
                return ['ok' => false, 'http_code' => $httpCode, 'error' => 'GitHub connection error', 'headers' => $respHeaders, 'body' => ''];
            }

            return [
                'ok' => ($httpCode >= 200 && $httpCode < 300) || $httpCode === 304,
                'http_code' => $httpCode,
                'headers' => $respHeaders,
                'body' => is_string($body) ? $body : '',
                'error' => ($httpCode >= 200 && $httpCode < 300) || $httpCode === 304 ? '' : ('GitHub HTTP ' . $httpCode),
            ];
        }

        return ['ok' => false, 'http_code' => 0, 'error' => 'Too many redirects from GitHub', 'headers' => [], 'body' => ''];
    }

    /* ------------------------------------------------------------------
     * Cryptographic Signature & Manifest Verification
     * ------------------------------------------------------------------ */

    public static function verifyManifestSignature($rawManifestBytes, $sigBase64, $overridePublicKeys = null) {
        if (!function_exists('openssl_verify')) {
            return ['ok' => false, 'error' => 'OpenSSL extension is not available for signature verification.'];
        }
        if (!is_string($rawManifestBytes) || trim($rawManifestBytes) === '') {
            return ['ok' => false, 'error' => 'Empty release manifest.'];
        }
        $manifest = json_decode($rawManifestBytes, true);
        if (!is_array($manifest)) {
            return ['ok' => false, 'error' => 'Malformed release manifest JSON.'];
        }
        $version = trim((string) ($manifest['version'] ?? ''));
        if (self::parseSemVer($version) === null) {
            return ['ok' => false, 'error' => 'Invalid SemVer version in release manifest.'];
        }
        $sha256 = strtolower(trim((string) ($manifest['sha256'] ?? '')));
        if (!preg_match('/^[a-f0-9]{64}$/', $sha256)) {
            return ['ok' => false, 'error' => 'Invalid SHA-256 digest in release manifest.'];
        }
        $zipFile = trim((string) ($manifest['zip_filename'] ?? ''));
        if ($zipFile === '' || !preg_match('/^[a-zA-Z0-9._-]+\.zip$/', $zipFile)) {
            return ['ok' => false, 'error' => 'Invalid archive filename in release manifest.'];
        }

        $keyId = trim((string) ($manifest['signing_key_id'] ?? ''));
        $keys = is_array($overridePublicKeys) ? $overridePublicKeys : self::SIGNING_PUBLIC_KEYS;
        if ($keyId === '' || empty($keys[$keyId])) {
            return ['ok' => false, 'error' => 'Unknown or untrusted release signing key ID (' . $keyId . ').'];
        }

        $sigClean = preg_replace('/\s+/', '', (string) $sigBase64);
        $sigBin = base64_decode($sigClean, true);
        if ($sigBin === false || $sigBin === '') {
            return ['ok' => false, 'error' => 'Malformed release signature payload.'];
        }

        $pubKey = openssl_pkey_get_public($keys[$keyId]);
        if ($pubKey === false) {
            return ['ok' => false, 'error' => 'Failed to load trusted release public key.'];
        }
        $verified = openssl_verify($rawManifestBytes, $sigBin, $pubKey, OPENSSL_ALGO_SHA256);
        if ($verified !== 1) {
            return ['ok' => false, 'error' => 'Cryptographic signature verification FAILED (manifest may have been tampered with).'];
        }

        $manifest['version'] = ltrim($version, 'vV');
        $manifest['sha256'] = $sha256;
        $manifest['min_php'] = trim((string) ($manifest['min_php'] ?? '7.4.0')) ?: '7.4.0';
        $manifest['min_whmcs'] = trim((string) ($manifest['min_whmcs'] ?? '8.0.0')) ?: '8.0.0';

        return ['ok' => true, 'manifest' => $manifest];
    }

    /* ------------------------------------------------------------------
     * GitHub Latest Release Check (ETag Cached)
     * ------------------------------------------------------------------ */

    public static function checkForUpdate($force = false) {
        $now = time();
        $lastCheck = (int) self::getSetting(self::SETTING_LAST_CHECK, 0);
        $cachedRaw = self::getSetting(self::SETTING_CACHED_RELEASE, '');
        if (!$force && $lastCheck > 0 && ($now - $lastCheck) < self::CHECK_TTL_SECONDS && $cachedRaw !== '') {
            return array_merge(['ok' => true, 'from_cache' => true], self::getCachedStatus());
        }

        $headers = [];
        $etag = trim((string) self::getSetting(self::SETTING_ETAG, ''));
        if ($etag !== '' && $cachedRaw !== '') {
            $headers[] = 'If-None-Match: ' . $etag;
        }

        $res = self::safeGithubGet(self::GITHUB_LATEST_API, $headers);
        if ($res['http_code'] === 304 && $cachedRaw !== '') {
            self::setSetting(self::SETTING_LAST_CHECK, (string) $now);
            return array_merge(['ok' => true, 'from_cache' => true], self::getCachedStatus());
        }

        if ($res['http_code'] === 404) {
            $cacheObj = [
                'state' => 'no_release',
                'state_message' => 'No signed GitHub release has been published yet.',
                'latest_version' => self::getCurrentVersion(),
                'signature_verified' => false,
                'critical_security' => false,
                'manifest' => null,
                'assets' => [],
                'release_url' => self::GITHUB_RELEASES_URL,
            ];
            self::setSetting(self::SETTING_CACHED_RELEASE, json_encode($cacheObj, JSON_UNESCAPED_UNICODE));
            self::setSetting(self::SETTING_LAST_CHECK, (string) $now);
            return array_merge(['ok' => true, 'from_cache' => false], self::getCachedStatus());
        }

        if (!$res['ok']) {
            // Respect GitHub rate-limit reset or apply 1-hour backoff to prevent cron storm
            $resetTs = !empty($res['headers']['x-ratelimit-reset']) ? (int) $res['headers']['x-ratelimit-reset'] : 0;
            $backoffUntil = ($resetTs > $now) ? min($resetTs + 60, $now + 7200) : ($now + 3600);
            self::setSetting(self::SETTING_BACKOFF_UNTIL, (string) $backoffUntil);
            $msg = $res['http_code'] === 403
                ? 'GitHub API rate limit reached. Try again later.'
                : ($res['error'] ?: 'Unable to contact GitHub Releases.');
            return array_merge(['ok' => false, 'error' => $msg, 'from_cache' => false], self::getCachedStatus());
        }
        self::setSetting(self::SETTING_BACKOFF_UNTIL, '0');

        if (!empty($res['headers']['etag'])) {
            self::setSetting(self::SETTING_ETAG, (string) $res['headers']['etag']);
        }

        $release = json_decode($res['body'], true);
        if (!is_array($release)) {
            return array_merge(['ok' => false, 'error' => 'Invalid JSON from GitHub Releases API.', 'from_cache' => false], self::getCachedStatus());
        }

        $releaseUrl = !empty($release['html_url']) && self::isAllowedGithubUrl($release['html_url'])
            ? (string) $release['html_url']
            : self::GITHUB_RELEASES_URL;

        $assetMap = [];
        if (!empty($release['assets']) && is_array($release['assets'])) {
            foreach ($release['assets'] as $a) {
                $aName = trim((string) ($a['name'] ?? ''));
                $aUrl = trim((string) ($a['browser_download_url'] ?? ''));
                if ($aName !== '' && self::isAllowedGithubUrl($aUrl)) {
                    $assetMap[$aName] = [
                        'name' => $aName,
                        'url' => $aUrl,
                        'size' => (int) ($a['size'] ?? 0),
                    ];
                }
            }
        }

        if (empty($assetMap['manifest.json']) || empty($assetMap['manifest.json.sig'])) {
            $tagVer = ltrim(trim((string) ($release['tag_name'] ?? '')), 'vV');
            $cacheObj = [
                'state' => 'unsigned_release',
                'state_message' => 'Latest GitHub release is missing signed manifest assets (manifest.json / manifest.json.sig) and cannot be installed automatically.',
                'latest_version' => self::parseSemVer($tagVer) ? $tagVer : self::getCurrentVersion(),
                'signature_verified' => false,
                'critical_security' => false,
                'manifest' => null,
                'assets' => [],
                'release_url' => $releaseUrl,
            ];
            self::setSetting(self::SETTING_CACHED_RELEASE, json_encode($cacheObj, JSON_UNESCAPED_UNICODE));
            self::setSetting(self::SETTING_LAST_CHECK, (string) $now);
            return array_merge(['ok' => true, 'from_cache' => false], self::getCachedStatus());
        }

        $mRes = self::safeGithubGet($assetMap['manifest.json']['url'], ['Accept: application/octet-stream']);
        $sRes = self::safeGithubGet($assetMap['manifest.json.sig']['url'], ['Accept: application/octet-stream']);
        if (!$mRes['ok'] || !$sRes['ok']) {
            return array_merge(['ok' => false, 'error' => 'Failed to download release manifest or signature.', 'from_cache' => false], self::getCachedStatus());
        }

        $verif = self::verifyManifestSignature($mRes['body'], $sRes['body']);
        if (!$verif['ok']) {
            $cacheObj = [
                'state' => 'invalid_signature',
                'state_message' => $verif['error'],
                'latest_version' => self::getCurrentVersion(),
                'signature_verified' => false,
                'critical_security' => false,
                'manifest' => null,
                'assets' => [],
                'release_url' => $releaseUrl,
            ];
            self::setSetting(self::SETTING_CACHED_RELEASE, json_encode($cacheObj, JSON_UNESCAPED_UNICODE));
            self::setSetting(self::SETTING_LAST_CHECK, (string) $now);
            return array_merge(['ok' => false, 'error' => $verif['error'], 'from_cache' => false], self::getCachedStatus());
        }

        $manifest = $verif['manifest'];
        $zipName = $manifest['zip_filename'];
        if (empty($assetMap[$zipName])) {
            return array_merge(['ok' => false, 'error' => 'Release archive asset (' . $zipName . ') missing from GitHub release.', 'from_cache' => false], self::getCachedStatus());
        }

        $cacheObj = [
            'state' => 'ready',
            'state_message' => 'Release signature verified (ECDSA-P256).',
            'latest_version' => $manifest['version'],
            'signature_verified' => true,
            'critical_security' => !empty($manifest['critical_security']),
            'manifest' => $manifest,
            'assets' => [
                'manifest_url' => $assetMap['manifest.json']['url'],
                'sig_url' => $assetMap['manifest.json.sig']['url'],
                'zip_url' => $assetMap[$zipName]['url'],
            ],
            'release_url' => $releaseUrl,
        ];

        self::setSetting(self::SETTING_CACHED_RELEASE, json_encode($cacheObj, JSON_UNESCAPED_UNICODE));
        self::setSetting(self::SETTING_LAST_CHECK, (string) $now);

        return array_merge(['ok' => true, 'from_cache' => false], self::getCachedStatus());
    }

    /* ------------------------------------------------------------------
     * Preflight Environment & Permission Verification
     * ------------------------------------------------------------------ */

    public static function ensureVaultProtected($whmcsRoot = null) {
        $storageDir = self::getStorageBaseDir($whmcsRoot);
        $backupDir = self::getBackupVaultDir($whmcsRoot);
        $stagingDir = self::getStagingBaseDir($whmcsRoot);

        foreach ([$storageDir, $backupDir, $stagingDir] as $dir) {
            if (!is_dir($dir)) {
                if (!@mkdir($dir, 0700, true) && !is_dir($dir)) {
                    return ['ok' => false, 'error' => 'Cannot create protected storage directory: ' . basename($dir)];
                }
            }
            @chmod($dir, 0700);
            if (self::isVaultInsideWebroot($whmcsRoot)) {
                $ht = $dir . '/.htaccess';
                if (!is_file($ht)) {
                    @file_put_contents($ht, "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\n");
                }
                $idx = $dir . '/index.php';
                if (!is_file($idx)) {
                    @file_put_contents($idx, "<?php http_response_code(403); exit;\n");
                }
            }
        }
        return ['ok' => true, 'backup_dir' => $backupDir, 'staging_dir' => $stagingDir, 'outside_webroot' => !self::isVaultInsideWebroot($whmcsRoot)];
    }

    private static function testPathWritable($path) {
        if (is_file($path)) {
            $dir = dirname($path);
            return is_writable($path) && is_writable($dir);
        }
        if (is_dir($path)) {
            if (!is_writable($path)) {
                return false;
            }
            $probe = $path . '/.wls_write_probe_' . bin2hex(random_bytes(4));
            $ok = (@file_put_contents($probe, 'ok') !== false);
            if ($ok) {
                @unlink($probe);
            }
            return $ok;
        }
        return is_writable(dirname($path));
    }

    public static function runPreflight($manifest = null, $whmcsRoot = null) {
        $root = self::getWhmcsRoot($whmcsRoot);
        $minPhp = is_array($manifest) && !empty($manifest['min_php']) ? (string) $manifest['min_php'] : '7.4.0';
        $zipSize = is_array($manifest) && !empty($manifest['zip_size']) ? (int) $manifest['zip_size'] : 0;
        $neededBytes = max(self::MIN_FREE_DISK_BYTES, $zipSize * 4);

        $checks = [];
        $warnings = [];

        $phpOk = version_compare(PHP_VERSION, $minPhp, '>=');
        $checks[] = [
            'key' => 'php_version',
            'ok' => $phpOk,
            'detail' => 'PHP ' . PHP_VERSION . ' (min ' . $minPhp . ')',
        ];

        $zipOk = class_exists('ZipArchive');
        $checks[] = [
            'key' => 'ext_zip',
            'ok' => $zipOk,
            'detail' => $zipOk ? 'ZipArchive OK' : 'PHP zip extension missing',
        ];

        $sslOk = function_exists('openssl_verify');
        $checks[] = [
            'key' => 'ext_openssl',
            'ok' => $sslOk,
            'detail' => $sslOk ? 'OpenSSL ECDSA-P256 OK' : 'PHP openssl extension missing',
        ];

        $srvPath = $root . '/modules/servers/WhiteLabelServices';
        $srvSubDirs = [$srvPath, $srvPath . '/lib', $srvPath . '/admin', $srvPath . '/admin/ajax', $srvPath . '/templates', $srvPath . '/lang'];
        $srvOk = true;
        foreach ($srvSubDirs as $sd) {
            if (is_dir($sd) && !self::testPathWritable($sd)) {
                $srvOk = false;
                break;
            }
        }
        $checks[] = [
            'key' => 'writable_server',
            'ok' => $srvOk,
            'detail' => 'modules/servers/WhiteLabelServices (+ subdirs)',
        ];

        $addonPath = $root . '/modules/addons/wlsportal';
        $addonOk = self::testPathWritable($addonPath);
        $checks[] = [
            'key' => 'writable_addon',
            'ok' => $addonOk,
            'detail' => 'modules/addons/wlsportal',
        ];

        $hookPath = $root . '/includes/hooks/whitelabelservices_loader.php';
        $hookOk = self::testPathWritable($hookPath);
        $checks[] = [
            'key' => 'writable_hook',
            'ok' => $hookOk,
            'detail' => 'includes/hooks/whitelabelservices_loader.php',
        ];

        $vaultRes = self::ensureVaultProtected($root);
        $vaultOk = !empty($vaultRes['ok']) && self::testPathWritable(self::getBackupVaultDir($root));
        $outsideWeb = !self::isVaultInsideWebroot($root);
        $checks[] = [
            'key' => 'backup_vault',
            'ok' => $vaultOk,
            'detail' => $vaultOk
                ? ($outsideWeb ? 'Private backup vault outside webroot (0700)' : 'Protected backup vault (inside webroot)')
                : ($vaultRes['error'] ?? 'Backup vault not writable'),
        ];
        if ($vaultOk && !$outsideWeb) {
            $warnings[] = 'Backup vault fell back inside webroot; make parent directory or temp dir writable so backups stay outside public_html (especially on Nginx).';
        }

        $minWhmcs = is_array($manifest) && !empty($manifest['min_whmcs']) ? (string) $manifest['min_whmcs'] : '';
        $curWhmcs = self::getInstalledWhmcsVersion();
        if ($minWhmcs !== '' && $curWhmcs !== '') {
            $whmcsOk = version_compare($curWhmcs, $minWhmcs, '>=');
            $checks[] = [
                'key' => 'whmcs_version',
                'ok' => $whmcsOk,
                'detail' => 'WHMCS ' . $curWhmcs . ' (min ' . $minWhmcs . ')',
            ];
        }

        $freeSpace = @disk_free_space($root);
        $diskOk = ($freeSpace === false) ? true : ($freeSpace >= $neededBytes);
        $freeMb = ($freeSpace !== false) ? round($freeSpace / 1048576, 1) . ' MB free' : 'unknown';
        $checks[] = [
            'key' => 'disk_space',
            'ok' => $diskOk,
            'detail' => $freeMb . ' (min ' . round($neededBytes / 1048576, 1) . ' MB)',
        ];

        $isRoot = (function_exists('posix_geteuid') && @posix_geteuid() === 0);
        if ($isRoot) {
            $warnings[] = 'Process is running as root; automatic updates are blocked to protect file ownership.';
        } elseif (function_exists('posix_geteuid') && is_file($srvPath . '/WhiteLabelServices.php')) {
            $ownerUid = @fileowner($srvPath . '/WhiteLabelServices.php');
            $procUid = @posix_geteuid();
            if ($ownerUid !== false && $procUid !== false && (int) $ownerUid !== (int) $procUid) {
                $warnings[] = 'PHP process UID (' . $procUid . ') differs from module file owner UID (' . $ownerUid . '); verify permissions after update.';
            }
        }

        $allOk = true;
        foreach ($checks as $c) {
            if (empty($c['ok'])) {
                $allOk = false;
                break;
            }
        }

        return [
            'ok' => $allOk,
            'is_root' => $isRoot,
            'checks' => $checks,
            'warnings' => $warnings,
        ];
    }

    /* ------------------------------------------------------------------
     * Mandatory Verified Backup Vault
     * ------------------------------------------------------------------ */

    public static function createVerifiedBackup($whmcsRoot = null, $labelVersion = null) {
        $root = self::getWhmcsRoot($whmcsRoot);
        $vaultInit = self::ensureVaultProtected($root);
        if (empty($vaultInit['ok'])) {
            return ['ok' => false, 'error' => $vaultInit['error']];
        }
        if (!class_exists('ZipArchive')) {
            return ['ok' => false, 'error' => 'ZipArchive extension required for verified backup.'];
        }

        $ver = preg_replace('/[^0-9A-Za-z._-]/', '', (string) ($labelVersion ?: self::getCurrentVersion()));
        if ($ver === '') {
            $ver = 'unknown';
        }
        $backupId = 'backup-v' . $ver . '-' . date('Ymd-His') . '-' . bin2hex(random_bytes(8));
        $vaultDir = self::getBackupVaultDir($root);
        $zipPath = $vaultDir . '/' . $backupId . '.zip';
        $metaPath = $vaultDir . '/' . $backupId . '.meta.json';

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return ['ok' => false, 'error' => 'Unable to create pre-update backup archive.'];
        }

        $fileCount = 0;
        $addTree = function ($relDir) use ($root, $zip, &$fileCount) {
            $absDir = $root . '/' . $relDir;
            if (!is_dir($absDir)) {
                return;
            }
            $it = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($absDir, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::LEAVES_ONLY
            );
            foreach ($it as $file) {
                /** @var SplFileInfo $file */
                if ($file->isLink()) {
                    continue;
                }
                $abs = $file->getPathname();
                $rel = ltrim(str_replace('\\', '/', substr($abs, strlen($root))), '/');
                if (strpos($rel, 'modules/servers/WhiteLabelServices/storage/') === 0) {
                    continue;
                }
                if (substr($rel, -8) === '.wls_tmp') {
                    continue;
                }
                if ($zip->addFile($abs, $rel)) {
                    $fileCount++;
                }
            }
        };

        $addTree('modules/servers/WhiteLabelServices');
        $addTree('modules/addons/wlsportal');
        $loaderAbs = $root . '/includes/hooks/whitelabelservices_loader.php';
        if (is_file($loaderAbs) && !is_link($loaderAbs)) {
            if ($zip->addFile($loaderAbs, 'includes/hooks/whitelabelservices_loader.php')) {
                $fileCount++;
            }
        }

        if (!$zip->close() || $fileCount <= 0) {
            @unlink($zipPath);
            return ['ok' => false, 'error' => 'Pre-update backup archive creation failed or contained zero files.'];
        }

        // Verification Gate: re-open with CHECKCONS & confirm file count + SHA-256
        $verifyZip = new ZipArchive();
        if ($verifyZip->open($zipPath, ZipArchive::CHECKCONS) !== true) {
            @unlink($zipPath);
            return ['ok' => false, 'error' => 'Pre-update backup archive failed integrity verification (CHECKCONS).'];
        }
        $actualCount = (int) $verifyZip->numFiles;
        $verifyZip->close();

        if ($actualCount !== $fileCount || $actualCount <= 0) {
            @unlink($zipPath);
            return ['ok' => false, 'error' => 'Pre-update backup file count mismatch (' . $actualCount . ' vs ' . $fileCount . ').'];
        }

        $sha256 = @hash_file('sha256', $zipPath);
        $size = (int) @filesize($zipPath);
        if (!$sha256 || $size <= 0) {
            @unlink($zipPath);
            return ['ok' => false, 'error' => 'Failed to compute pre-update backup SHA-256 digest.'];
        }

        $meta = [
            'backup_id' => $backupId,
            'version' => $ver,
            'created_at' => date('Y-m-d H:i:s'),
            'created_ts' => time(),
            'file_count' => $actualCount,
            'size_bytes' => $size,
            'sha256' => $sha256,
            'added_files' => [],
            'verified' => true,
        ];
        $meta['hmac'] = self::computeBackupMetaHmac($meta, $root);

        $metaTmp = $metaPath . '.wls_tmp';
        if (@file_put_contents($metaTmp, json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) === false || !@rename($metaTmp, $metaPath)) {
            @unlink($metaTmp);
            @unlink($zipPath);
            return ['ok' => false, 'error' => 'Failed to write backup metadata file.'];
        }
        @chmod($zipPath, 0600);
        @chmod($metaPath, 0600);

        return ['ok' => true, 'backup' => $meta, 'zip_path' => $zipPath, 'meta_path' => $metaPath];
    }

    private static function updateBackupAddedFiles($metaPath, array $addedFiles, $whmcsRoot = null) {
        if (!is_file($metaPath)) {
            return;
        }
        $meta = json_decode((string) @file_get_contents($metaPath), true);
        if (!is_array($meta)) {
            return;
        }
        $meta['added_files'] = array_values(array_unique(array_filter($addedFiles, 'is_string')));
        $meta['hmac'] = self::computeBackupMetaHmac($meta, $whmcsRoot);
        $tmp = $metaPath . '.wls_tmp';
        if (@file_put_contents($tmp, json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) !== false) {
            @chmod($tmp, 0600);
            @rename($tmp, $metaPath);
        } else {
            @unlink($tmp);
        }
    }

    public static function listBackups($whmcsRoot = null) {
        $vaultDir = self::getBackupVaultDir($whmcsRoot);
        if (!is_dir($vaultDir)) {
            return [];
        }
        $metas = glob($vaultDir . '/backup-*.meta.json');
        if (!is_array($metas)) {
            return [];
        }
        $out = [];
        foreach ($metas as $mf) {
            $raw = @file_get_contents($mf);
            $m = is_string($raw) ? json_decode($raw, true) : null;
            if (!is_array($m) || empty($m['backup_id'])) {
                continue;
            }
            $bid = (string) $m['backup_id'];
            $zipPath = $vaultDir . '/' . $bid . '.zip';
            if (!is_file($zipPath)) {
                continue;
            }
            $liveSha = @hash_file('sha256', $zipPath);
            $shaOk = ($liveSha !== false && !empty($m['sha256']) && hash_equals((string) $m['sha256'], (string) $liveSha));
            $hmacOk = !empty($m['hmac']) && hash_equals(self::computeBackupMetaHmac($m, $whmcsRoot), (string) $m['hmac']);
            $m['integrity_ok'] = ($shaOk && $hmacOk);
            $m['size_human'] = self::formatBytes((int) ($m['size_bytes'] ?? @filesize($zipPath)));
            $out[] = $m;
        }
        usort($out, function ($a, $b) {
            return (int) ($b['created_ts'] ?? 0) <=> (int) ($a['created_ts'] ?? 0);
        });
        return $out;
    }

    public static function deleteBackup($backupId, $whmcsRoot = null) {
        $bid = trim((string) $backupId);
        if (!preg_match('/^backup-v[0-9A-Za-z._-]+-\d{8}-\d{6}-[a-f0-9]{4,16}$/', $bid)) {
            return ['ok' => false, 'error' => 'Invalid backup ID format.'];
        }
        $vaultDir = self::getBackupVaultDir($whmcsRoot);
        $zipPath = $vaultDir . '/' . $bid . '.zip';
        $metaPath = $vaultDir . '/' . $bid . '.meta.json';
        if (!is_file($zipPath) && !is_file($metaPath)) {
            return ['ok' => false, 'error' => 'Backup not found.'];
        }
        @unlink($zipPath);
        @unlink($metaPath);
        return ['ok' => true];
    }

    private static function pruneOldBackups($whmcsRoot = null, $keep = self::MAX_BACKUPS_RETAINED) {
        $all = self::listBackups($whmcsRoot);
        if (count($all) <= $keep) {
            return;
        }
        $toDelete = array_slice($all, $keep);
        foreach ($toDelete as $item) {
            if (!empty($item['backup_id'])) {
                self::deleteBackup($item['backup_id'], $whmcsRoot);
            }
        }
    }

    /* ------------------------------------------------------------------
     * Archive Path Validation, Staging & Static PHP Check
     * ------------------------------------------------------------------ */

    public static function isAllowedArchivePath($entryName) {
        $name = (string) $entryName;
        if ($name === '' || strpos($name, "\0") !== false || strpos($name, '\\') !== false) {
            return false;
        }
        if ($name[0] === '/' || preg_match('#(^|/)(\.\.?)(/|$)#', $name)) {
            return false;
        }
        // Never allow writing into runtime storage (backups / staging)
        if (strpos($name, 'modules/servers/WhiteLabelServices/storage/') === 0 || $name === 'modules/servers/WhiteLabelServices/storage') {
            return false;
        }
        if (in_array($name, self::ALLOWED_ARCHIVE_EXACT, true)) {
            return true;
        }
        foreach (self::ALLOWED_ARCHIVE_PREFIXES as $prefix) {
            if (strpos($name, $prefix) === 0) {
                return true;
            }
        }
        return false;
    }

    public static function checkPhpSyntaxLexical($phpCode, $filename = '') {
        if (!function_exists('token_get_all')) {
            return ['ok' => true];
        }
        try {
            $tokens = @token_get_all($phpCode, defined('TOKEN_PARSE') ? TOKEN_PARSE : 0);
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => 'PHP syntax error in ' . $filename . ': ' . $e->getMessage()];
        }
        if (!is_array($tokens) || empty($tokens)) {
            return ['ok' => false, 'error' => 'Empty or unreadable PHP file: ' . $filename];
        }
        return ['ok' => true];
    }

    public static function verifyAndStagePackage($zipPath, $rawManifestBytes, $sigBase64, $currentVersion, $stagingDir, $overridePublicKeys = null) {
        $sigCheck = self::verifyManifestSignature($rawManifestBytes, $sigBase64, $overridePublicKeys);
        if (!$sigCheck['ok']) {
            return $sigCheck;
        }
        $manifest = $sigCheck['manifest'];

        if (!version_compare($manifest['version'], (string) $currentVersion, '>')) {
            return ['ok' => false, 'error' => 'Target version (' . $manifest['version'] . ') must be strictly newer than current version (' . $currentVersion . ').'];
        }
        if (!version_compare(PHP_VERSION, $manifest['min_php'], '>=')) {
            return ['ok' => false, 'error' => 'PHP ' . $manifest['min_php'] . '+ is required (current: ' . PHP_VERSION . ').'];
        }
        $curWhmcs = self::getInstalledWhmcsVersion();
        if (!empty($manifest['min_whmcs']) && $curWhmcs !== '' && !version_compare($curWhmcs, (string) $manifest['min_whmcs'], '>=')) {
            return ['ok' => false, 'error' => 'WHMCS ' . $manifest['min_whmcs'] . '+ is required (current: ' . $curWhmcs . ').'];
        }
        if (!is_file($zipPath)) {
            return ['ok' => false, 'error' => 'Downloaded release archive not found.'];
        }
        if (!empty($manifest['zip_size']) && (int) @filesize($zipPath) !== (int) $manifest['zip_size']) {
            return ['ok' => false, 'error' => 'Release archive byte size mismatch.'];
        }
        $actualSha = @hash_file('sha256', $zipPath);
        if (!$actualSha || !hash_equals($manifest['sha256'], strtolower($actualSha))) {
            return ['ok' => false, 'error' => 'Release archive SHA-256 mismatch (corrupted or tampered download).'];
        }
        if (!class_exists('ZipArchive')) {
            return ['ok' => false, 'error' => 'ZipArchive extension is required.'];
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CHECKCONS) !== true) {
            return ['ok' => false, 'error' => 'Release archive failed ZIP integrity check.'];
        }

        if (!is_dir($stagingDir) && !@mkdir($stagingDir, 0750, true)) {
            $zip->close();
            return ['ok' => false, 'error' => 'Cannot create staging directory.'];
        }

        $stagedFiles = [];
        $stagedHashes = [];
        $totalUncompressed = 0;
        $num = (int) $zip->numFiles;
        if ($num <= 0) {
            $zip->close();
            return ['ok' => false, 'error' => 'Release archive is empty.'];
        }

        for ($i = 0; $i < $num; $i++) {
            $stat = $zip->statIndex($i);
            if (!is_array($stat) || !isset($stat['name'])) {
                $zip->close();
                return ['ok' => false, 'error' => 'Malformed ZIP entry at index ' . $i];
            }
            $entryName = (string) $stat['name'];

            // Directory entry
            if (substr($entryName, -1) === '/') {
                $dirTrim = rtrim($entryName, '/');
                if ($dirTrim !== '' && !self::isAllowedArchivePath($dirTrim . '/')) {
                    // Allow parent directories 'modules/', 'modules/servers/', 'modules/addons/', 'includes/', 'includes/hooks/'
                    $allowedParents = ['modules', 'modules/servers', 'modules/addons', 'includes', 'includes/hooks'];
                    if (!in_array($dirTrim, $allowedParents, true)) {
                        $zip->close();
                        return ['ok' => false, 'error' => 'Disallowed directory inside archive: ' . $entryName];
                    }
                }
                continue;
            }

            // Reject symlinks (Unix file mode 0120000)
            $opsys = 0;
            $attr = 0;
            if ($zip->getExternalAttributesIndex($i, $opsys, $attr)) {
                if ($opsys === ZipArchive::OPSYS_UNIX && ((($attr >> 16) & 0170000) === 0120000)) {
                    $zip->close();
                    return ['ok' => false, 'error' => 'Symbolic links are forbidden inside release archives: ' . $entryName];
                }
            }

            if (!self::isAllowedArchivePath($entryName)) {
                $zip->close();
                return ['ok' => false, 'error' => 'Disallowed file path inside release archive: ' . $entryName];
            }

            if (isset($stat['size']) && (int) $stat['size'] > self::MAX_ENTRY_BYTES) {
                $zip->close();
                return ['ok' => false, 'error' => 'Archive entry exceeds 10 MB safety limit: ' . $entryName];
            }

            $stream = $zip->getStream($entryName);
            if (!$stream) {
                $zip->close();
                return ['ok' => false, 'error' => 'Failed to read archive entry: ' . $entryName];
            }
            $contents = stream_get_contents($stream, self::MAX_ENTRY_BYTES + 1);
            fclose($stream);
            if ($contents === false || strlen($contents) > self::MAX_ENTRY_BYTES) {
                $zip->close();
                return ['ok' => false, 'error' => 'Archive entry exceeded 10 MB extraction limit: ' . $entryName];
            }
            $totalUncompressed += strlen($contents);
            if ($totalUncompressed > self::MAX_UNCOMPRESSED_BYTES) {
                $zip->close();
                return ['ok' => false, 'error' => 'Release archive total uncompressed size exceeds 100 MB safety limit.'];
            }

            if (substr(strtolower($entryName), -4) === '.php') {
                $syn = self::checkPhpSyntaxLexical($contents, $entryName);
                if (!$syn['ok']) {
                    $zip->close();
                    return $syn;
                }
            }

            $dest = $stagingDir . '/' . $entryName;
            $destDir = dirname($dest);
            if (!is_dir($destDir) && !@mkdir($destDir, 0750, true)) {
                $zip->close();
                return ['ok' => false, 'error' => 'Failed to create staging subdirectory for: ' . $entryName];
            }
            if (@file_put_contents($dest, $contents) === false) {
                $zip->close();
                return ['ok' => false, 'error' => 'Failed to write staged file: ' . $entryName];
            }

            $stagedFiles[] = $entryName;
            $stagedHashes[$entryName] = hash('sha256', $contents);
        }

        $zip->close();

        if (!empty($manifest['file_count']) && count($stagedFiles) !== (int) $manifest['file_count']) {
            return ['ok' => false, 'error' => 'Release archive file count mismatch (' . count($stagedFiles) . ' vs ' . (int) $manifest['file_count'] . ').'];
        }

        foreach (self::REQUIRED_CORE_FILES as $reqFile) {
            if (!isset($stagedHashes[$reqFile])) {
                return ['ok' => false, 'error' => 'Release archive is missing required core file: ' . $reqFile];
            }
        }

        // Verify staged WlsTelemetry.php declares the exact target version
        $stagedTelemetry = @file_get_contents($stagingDir . '/modules/servers/WhiteLabelServices/lib/WlsTelemetry.php');
        if (!is_string($stagedTelemetry) || !preg_match("/define\(\s*'WLS_MODULE_VERSION'\s*,\s*'([^']+)'\s*\)/", $stagedTelemetry, $vm)) {
            return ['ok' => false, 'error' => 'Staged WlsTelemetry.php is missing WLS_MODULE_VERSION constant.'];
        }
        if ($vm[1] !== $manifest['version']) {
            return ['ok' => false, 'error' => 'Version mismatch between manifest (' . $manifest['version'] . ') and staged code (' . $vm[1] . ').'];
        }

        return [
            'ok' => true,
            'manifest' => $manifest,
            'files' => $stagedFiles,
            'hashes' => $stagedHashes,
        ];
    }

    /* ------------------------------------------------------------------
     * Transactional Apply, Post-Check & Automatic / Manual Rollback
     * ------------------------------------------------------------------ */

    private static function atomicWriteFile($destPath, $contents) {
        $dir = dirname($destPath);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
            return false;
        }
        $tmp = $destPath . '.wls_tmp';
        if (@file_put_contents($tmp, $contents) === false) {
            @unlink($tmp);
            return false;
        }
        @chmod($tmp, 0644);
        if (!@rename($tmp, $destPath)) {
            @unlink($tmp);
            return false;
        }
        return true;
    }

    private static function flushCaches($whmcsRoot = null) {
        if ($whmcsRoot === null || $whmcsRoot === '') {
            $whmcsRoot = self::getWhmcsRoot();
        }
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
        if (function_exists('clearstatcache')) {
            @clearstatcache(true);
        }
        global $templates_compiledir;
        $tplC = (is_string($templates_compiledir ?? null) && trim($templates_compiledir) !== '' && is_dir($templates_compiledir))
            ? rtrim($templates_compiledir, '/\\')
            : ($whmcsRoot . '/templates_c');
        if (is_dir($tplC) && is_writable($tplC)) {
            $files = @glob($tplC . '/*.php');
            if (is_array($files)) {
                foreach ($files as $f) {
                    if (is_file($f) && basename($f) !== 'index.php') {
                        @unlink($f);
                    }
                }
            }
        }
    }

    private static function removeDirRecursive($dir) {
        if (!is_dir($dir)) {
            return;
        }
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($it as $item) {
            if ($item->isDir() && !$item->isLink()) {
                @rmdir($item->getPathname());
            } else {
                @unlink($item->getPathname());
            }
        }
        @rmdir($dir);
    }

    private static function restoreFromBackupZip($backupZipPath, $whmcsRoot, array $extraFilesToRemove = []) {
        $zip = new ZipArchive();
        if ($zip->open($backupZipPath, ZipArchive::CHECKCONS) !== true) {
            return ['ok' => false, 'error' => 'Backup archive failed integrity check during rollback.'];
        }
        $restoredCount = 0;
        $restoredPaths = [];
        $totalUncompressed = 0;
        $num = (int) $zip->numFiles;
        for ($i = 0; $i < $num; $i++) {
            $stat = $zip->statIndex($i);
            if (!is_array($stat) || empty($stat['name'])) {
                continue;
            }
            $entry = (string) $stat['name'];
            if (substr($entry, -1) === '/' || !self::isAllowedArchivePath($entry)) {
                continue;
            }
            // Reject symlinks in rollback archives too
            $opsys = 0;
            $attr = 0;
            if ($zip->getExternalAttributesIndex($i, $opsys, $attr)) {
                if ($opsys === ZipArchive::OPSYS_UNIX && ((($attr >> 16) & 0170000) === 0120000)) {
                    $zip->close();
                    return ['ok' => false, 'error' => 'Symbolic link rejected in backup archive: ' . $entry];
                }
            }
            $stream = $zip->getStream($entry);
            if (!$stream) {
                $zip->close();
                return ['ok' => false, 'error' => 'Failed reading backup entry during rollback: ' . $entry];
            }
            $data = stream_get_contents($stream, self::MAX_ENTRY_BYTES + 1);
            fclose($stream);
            if ($data === false || strlen($data) > self::MAX_ENTRY_BYTES) {
                $zip->close();
                return ['ok' => false, 'error' => 'Backup entry exceeded 10 MB safety limit: ' . $entry];
            }
            $totalUncompressed += strlen($data);
            if ($totalUncompressed > self::MAX_UNCOMPRESSED_BYTES) {
                $zip->close();
                return ['ok' => false, 'error' => 'Backup archive exceeded 100 MB total uncompressed safety limit.'];
            }
            if (substr(strtolower($entry), -4) === '.php') {
                $syn = self::checkPhpSyntaxLexical($data, $entry);
                if (!$syn['ok']) {
                    $zip->close();
                    return $syn;
                }
            }
            if (!self::atomicWriteFile($whmcsRoot . '/' . $entry, $data)) {
                $zip->close();
                return ['ok' => false, 'error' => 'Failed restoring file during rollback: ' . $entry];
            }
            $restoredCount++;
            $restoredPaths[] = $entry;
        }
        $zip->close();

        foreach ($extraFilesToRemove as $rel) {
            if (self::isAllowedArchivePath($rel)) {
                $abs = $whmcsRoot . '/' . $rel;
                if (is_file($abs)) {
                    @unlink($abs);
                }
            }
        }

        self::flushCaches($whmcsRoot);
        return ['ok' => true, 'restored_files' => $restoredCount, 'restored_file_paths' => $restoredPaths];
    }

    private static function runPostUpdateHealthCheck($whmcsRoot, array $expectedHashes, $expectedVersion) {
        foreach ($expectedHashes as $rel => $expectedSha) {
            $abs = $whmcsRoot . '/' . $rel;
            if (!is_file($abs) || !is_readable($abs)) {
                return ['ok' => false, 'error' => 'Post-check failed: missing file ' . $rel];
            }
            $liveSha = @hash_file('sha256', $abs);
            if (!$liveSha || !hash_equals($expectedSha, $liveSha)) {
                return ['ok' => false, 'error' => 'Post-check failed: hash mismatch on ' . $rel];
            }
        }

        $telAbs = $whmcsRoot . '/modules/servers/WhiteLabelServices/lib/WlsTelemetry.php';
        $telSrc = @file_get_contents($telAbs);
        if (!is_string($telSrc) || !preg_match("/define\(\s*'WLS_MODULE_VERSION'\s*,\s*'([^']+)'\s*\)/", $telSrc, $m) || $m[1] !== $expectedVersion) {
            return ['ok' => false, 'error' => 'Post-check failed: WLS_MODULE_VERSION does not match target version ' . $expectedVersion];
        }

        foreach (self::REQUIRED_CORE_FILES as $coreRel) {
            $src = @file_get_contents($whmcsRoot . '/' . $coreRel);
            if (!is_string($src)) {
                return ['ok' => false, 'error' => 'Post-check failed: unreadable core file ' . $coreRel];
            }
            $syn = self::checkPhpSyntaxLexical($src, $coreRel);
            if (!$syn['ok']) {
                return $syn;
            }
        }

        return ['ok' => true];
    }

    public static function applyUpdateFromLocalPackage($zipPath, $rawManifestBytes, $sigBase64, $actor = 'admin', $whmcsRoot = null, $overrideCurrentVersion = null, $overridePublicKeys = null, $recordPersistence = true) {
        $root = self::getWhmcsRoot($whmcsRoot);
        $currentVer = $overrideCurrentVersion !== null ? (string) $overrideCurrentVersion : self::getCurrentVersion();
        $lockToken = null;
        $stagingDir = null;
        $backupZipPath = null;
        $backupMetaPath = null;
        $backupMeta = null;
        $newlyCreated = [];
        $writesStarted = false;

        if ($recordPersistence && function_exists('posix_geteuid') && @posix_geteuid() === 0) {
            return ['ok' => false, 'error' => 'Refusing to apply update as root to prevent breaking web server file ownership.'];
        }

        @ignore_user_abort(true);
        @set_time_limit(180);

        if ($recordPersistence && class_exists('WLSTokenManager')) {
            $lockToken = WLSTokenManager::acquireCronLock('wls_module_updater', 300);
            if (!$lockToken) {
                return ['ok' => false, 'error' => 'Another update or rollback operation is already in progress.'];
            }
        }

        try {
            $manifestPreview = json_decode((string) $rawManifestBytes, true);
            $preflight = self::runPreflight(is_array($manifestPreview) ? $manifestPreview : null, $root);
            if (empty($preflight['ok'])) {
                $failedNames = [];
                foreach ($preflight['checks'] as $c) {
                    if (empty($c['ok'])) {
                        $failedNames[] = $c['key'] . ': ' . $c['detail'];
                    }
                }
                return ['ok' => false, 'error' => 'Preflight check failed: ' . implode('; ', $failedNames), 'preflight' => $preflight];
            }

            $runId = date('Ymd-His') . '-' . bin2hex(random_bytes(4));
            $stagingDir = self::getStagingBaseDir($root) . '/run-' . $runId;

            $stageRes = self::verifyAndStagePackage($zipPath, $rawManifestBytes, $sigBase64, $currentVer, $stagingDir, $overridePublicKeys);
            if (empty($stageRes['ok'])) {
                return $stageRes;
            }
            $manifest = $stageRes['manifest'];
            $stagedHashes = $stageRes['hashes'];

            // MANDATORY VERIFIED PRE-UPDATE BACKUP (Hard Gate)
            $backupRes = self::createVerifiedBackup($root, $currentVer);
            if (empty($backupRes['ok'])) {
                return ['ok' => false, 'error' => 'Update aborted because mandatory pre-update backup failed: ' . ($backupRes['error'] ?? 'unknown')];
            }
            $backupMeta = $backupRes['backup'];
            $backupZipPath = $backupRes['zip_path'];
            $backupMetaPath = $backupRes['meta_path'] ?? null;

            $applyError = '';
            $writesStarted = true;

            foreach ($stageRes['files'] as $rel) {
                $src = $stagingDir . '/' . $rel;
                $dst = $root . '/' . $rel;
                $existedBefore = is_file($dst);
                $data = @file_get_contents($src);
                if ($data === false || !self::atomicWriteFile($dst, $data)) {
                    $applyError = 'Failed writing file: ' . $rel;
                    break;
                }
                if (!$existedBefore) {
                    $newlyCreated[] = $rel;
                }
            }

            // Persist newly created files into backup metadata so manual rollback removes them too
            if ($backupMetaPath !== null && !empty($newlyCreated)) {
                self::updateBackupAddedFiles($backupMetaPath, $newlyCreated, $root);
            }

            self::flushCaches($root);

            if ($applyError === '') {
                $postCheck = self::runPostUpdateHealthCheck($root, $stagedHashes, $manifest['version']);
                if (empty($postCheck['ok'])) {
                    $applyError = (string) ($postCheck['error'] ?? 'Post-update verification failed');
                }
            }

            if ($applyError !== '') {
                $rb = self::restoreFromBackupZip($backupZipPath, $root, $newlyCreated);
                self::pruneOldBackups($root, self::MAX_BACKUPS_RETAINED);
                $resultObj = [
                    'ok' => false,
                    'rolled_back' => !empty($rb['ok']),
                    'from_version' => $currentVer,
                    'to_version' => $manifest['version'],
                    'backup_id' => $backupMeta['backup_id'],
                    'actor' => $actor,
                    'at' => date('Y-m-d H:i:s'),
                    'error' => $applyError . (!empty($rb['ok']) ? ' (Automatically rolled back to v' . $currentVer . ')' : ' (Auto-rollback also reported an error: ' . ($rb['error'] ?? '') . ')'),
                ];
                if ($recordPersistence) {
                    self::setSetting(self::SETTING_LAST_RESULT, json_encode($resultObj, JSON_UNESCAPED_UNICODE));
                    if (class_exists('WlsAuditLog')) {
                        WlsAuditLog::record(0, 'module_update', 'error', $resultObj['error']);
                    }
                    if (class_exists('WlsNotifier')) {
                        WlsNotifier::notify('module_update', 'WLS Module Update Rolled Back', $resultObj['error'], 'error', ['from' => $currentVer, 'to' => $manifest['version']], 10);
                    }
                }
                return $resultObj;
            }

            // Remove obsolete files from previous managed release that are no longer in the new release
            if ($recordPersistence) {
                $prevFilesRaw = self::getSetting(self::SETTING_INSTALLED_FILES, '');
                $prevFiles = is_string($prevFilesRaw) && $prevFilesRaw !== '' ? json_decode($prevFilesRaw, true) : null;
                if (is_array($prevFiles)) {
                    $newFileSet = array_flip($stageRes['files']);
                    foreach ($prevFiles as $oldRel) {
                        if (is_string($oldRel) && !isset($newFileSet[$oldRel]) && self::isAllowedArchivePath($oldRel)) {
                            $oldAbs = $root . '/' . $oldRel;
                            if (is_file($oldAbs)) {
                                @unlink($oldAbs);
                            }
                        }
                    }
                }
                self::setSetting(self::SETTING_INSTALLED_FILES, json_encode(array_values($stageRes['files'])));
                self::flushCaches($root);
            }

            // Files and manifest state are now committed; never roll back files on post-commit audit/notifier errors.
            $writesStarted = false;

            // Success! Prune backups beyond retention limit
            try {
                self::pruneOldBackups($root, self::MAX_BACKUPS_RETAINED);
            } catch (Throwable $pruneErr) {
                // Non-fatal post-commit housekeeping
            }

            $resultObj = [
                'ok' => true,
                'rolled_back' => false,
                'from_version' => $currentVer,
                'to_version' => $manifest['version'],
                'files_updated' => count($stageRes['files']),
                'backup_id' => $backupMeta['backup_id'],
                'backup_sha256' => $backupMeta['sha256'],
                'actor' => $actor,
                'at' => date('Y-m-d H:i:s'),
                'message' => 'Updated cleanly from v' . $currentVer . ' to v' . $manifest['version'] . ' (pre-update backup verified: ' . $backupMeta['backup_id'] . ').',
            ];

            if ($recordPersistence) {
                try {
                    self::setSetting(self::SETTING_LAST_RESULT, json_encode($resultObj, JSON_UNESCAPED_UNICODE));
                    if (class_exists('WlsAuditLog')) {
                        WlsAuditLog::record(0, 'module_update', 'ok', $resultObj['message']);
                    }
                    if (class_exists('WlsNotifier')) {
                        WlsNotifier::notify('module_update', 'WLS Module Updated to v' . $manifest['version'], $resultObj['message'], 'success', ['from' => $currentVer, 'to' => $manifest['version'], 'backup_id' => $backupMeta['backup_id']], 10);
                    }
                } catch (Throwable $postErr) {
                    // Non-fatal post-commit logging/notification failure
                }
            }

            return $resultObj;
        } catch (Throwable $e) {
            $rbMsg = '';
            $didRollback = false;
            if ($writesStarted && $backupZipPath !== null && is_file($backupZipPath)) {
                $rb = self::restoreFromBackupZip($backupZipPath, $root, $newlyCreated);
                $didRollback = !empty($rb['ok']);
                $rbMsg = $didRollback ? ' (Automatically rolled back to v' . $currentVer . ')' : ' (Auto-rollback failed)';
            }
            return ['ok' => false, 'rolled_back' => $didRollback, 'error' => 'Updater exception: ' . $e->getMessage() . $rbMsg];
        } finally {
            if ($stagingDir !== null && is_dir($stagingDir)) {
                self::removeDirRecursive($stagingDir);
            }
            if ($lockToken && class_exists('WLSTokenManager')) {
                WLSTokenManager::releaseCronLock('wls_module_updater', $lockToken);
            }
        }
    }

    public static function installLatestUpdate($expectedVersion = '', $actor = 'admin') {
        $check = self::checkForUpdate(true);
        if (empty($check['ok'])) {
            return ['ok' => false, 'error' => $check['error'] ?? 'Could not check GitHub Releases.'];
        }
        if (empty($check['has_update']) || empty($check['signature_verified']) || empty($check['manifest'])) {
            return ['ok' => false, 'error' => 'No verified newer release is currently available.'];
        }

        $cachedRaw = self::getSetting(self::SETTING_CACHED_RELEASE, '');
        $cached = is_string($cachedRaw) ? json_decode($cachedRaw, true) : null;
        $assets = is_array($cached['assets'] ?? null) ? $cached['assets'] : [];
        if (empty($assets['manifest_url']) || empty($assets['sig_url']) || empty($assets['zip_url'])) {
            return ['ok' => false, 'error' => 'Signed release asset URLs are missing.'];
        }

        if ($expectedVersion !== '' && ltrim($expectedVersion, 'vV') !== $check['latest_version']) {
            return ['ok' => false, 'error' => 'Release version changed on GitHub (expected ' . $expectedVersion . ', found ' . $check['latest_version'] . '). Please refresh and confirm again.'];
        }

        $root = self::getWhmcsRoot();
        $vaultInit = self::ensureVaultProtected($root);
        if (empty($vaultInit['ok'])) {
            return ['ok' => false, 'error' => $vaultInit['error']];
        }

        $tmpZip = self::getStagingBaseDir($root) . '/dl-' . bin2hex(random_bytes(6)) . '.zip';
        try {
            $mRes = self::safeGithubGet($assets['manifest_url'], ['Accept: application/octet-stream']);
            $sRes = self::safeGithubGet($assets['sig_url'], ['Accept: application/octet-stream']);
            if (!$mRes['ok'] || !$sRes['ok']) {
                return ['ok' => false, 'error' => 'Failed to fetch release manifest/signature from GitHub.'];
            }
            $zRes = self::safeGithubGet($assets['zip_url'], ['Accept: application/octet-stream'], $tmpZip);
            if (!$zRes['ok'] || !is_file($tmpZip)) {
                return ['ok' => false, 'error' => 'Failed to download release ZIP archive: ' . ($zRes['error'] ?? '')];
            }

            return self::applyUpdateFromLocalPackage($tmpZip, $mRes['body'], $sRes['body'], $actor, $root);
        } finally {
            if (is_file($tmpZip)) {
                @unlink($tmpZip);
            }
        }
    }

    public static function rollbackToBackup($backupId, $actor = 'admin', $whmcsRoot = null, $recordPersistence = true) {
        $bid = trim((string) $backupId);
        if (!preg_match('/^backup-v[0-9A-Za-z._-]+-\d{8}-\d{6}-[a-f0-9]{4,16}$/', $bid)) {
            return ['ok' => false, 'error' => 'Invalid backup ID format.'];
        }
        if ($recordPersistence && function_exists('posix_geteuid') && @posix_geteuid() === 0) {
            return ['ok' => false, 'error' => 'Refusing to rollback as root to protect file ownership.'];
        }

        $root = self::getWhmcsRoot($whmcsRoot);
        $vaultDir = self::getBackupVaultDir($root);
        $zipPath = $vaultDir . '/' . $bid . '.zip';
        $metaPath = $vaultDir . '/' . $bid . '.meta.json';
        if (!is_file($zipPath) || !is_file($metaPath)) {
            return ['ok' => false, 'error' => 'Selected backup archive or metadata not found.'];
        }

        $meta = json_decode((string) @file_get_contents($metaPath), true);
        if (!is_array($meta) || empty($meta['sha256'])) {
            return ['ok' => false, 'error' => 'Backup metadata is corrupted.'];
        }

        if (empty($meta['hmac']) || !hash_equals(self::computeBackupMetaHmac($meta, $root), (string) $meta['hmac'])) {
            return ['ok' => false, 'error' => 'Backup metadata HMAC verification FAILED; rollback aborted for safety.'];
        }

        $liveSha = @hash_file('sha256', $zipPath);
        if (!$liveSha || !hash_equals((string) $meta['sha256'], (string) $liveSha)) {
            return ['ok' => false, 'error' => 'Backup archive SHA-256 verification FAILED; rollback aborted for safety.'];
        }

        @ignore_user_abort(true);
        @set_time_limit(180);

        $lockToken = null;
        if ($recordPersistence && class_exists('WLSTokenManager')) {
            $lockToken = WLSTokenManager::acquireCronLock('wls_module_updater', 300);
            if (!$lockToken) {
                return ['ok' => false, 'error' => 'Another update or rollback operation is currently running.'];
            }
        }

        try {
            $extraFilesToRemove = is_array($meta['added_files'] ?? null) ? $meta['added_files'] : [];
            $rb = self::restoreFromBackupZip($zipPath, $root, $extraFilesToRemove);
            if (empty($rb['ok'])) {
                return $rb;
            }
            $targetVer = (string) ($meta['version'] ?? 'previous');
            $resObj = [
                'ok' => true,
                'rolled_back' => true,
                'to_version' => $targetVer,
                'backup_id' => $bid,
                'restored_files' => (int) ($rb['restored_files'] ?? 0),
                'actor' => $actor,
                'at' => date('Y-m-d H:i:s'),
                'message' => 'Successfully rolled back to v' . $targetVer . ' from verified backup ' . $bid . ' (' . (int) ($rb['restored_files'] ?? 0) . ' files restored).',
            ];
            if ($recordPersistence) {
                $syncedFiles = (!empty($rb['restored_file_paths']) && is_array($rb['restored_file_paths']))
                    ? array_values($rb['restored_file_paths'])
                    : ((!empty($meta['files']) && is_array($meta['files'])) ? array_values($meta['files']) : null);
                if (is_array($syncedFiles) && !empty($syncedFiles)) {
                    self::setSetting(self::SETTING_INSTALLED_FILES, json_encode($syncedFiles));
                }
                self::setSetting(self::SETTING_LAST_RESULT, json_encode($resObj, JSON_UNESCAPED_UNICODE));
                if (class_exists('WlsAuditLog')) {
                    WlsAuditLog::record(0, 'module_rollback', 'ok', $resObj['message']);
                }
                if (class_exists('WlsNotifier')) {
                    WlsNotifier::notify('module_update', 'WLS Module Rolled Back to v' . $targetVer, $resObj['message'], 'warning', ['backup_id' => $bid], 10);
                }
            }
            return $resObj;
        } finally {
            if ($lockToken && class_exists('WLSTokenManager')) {
                WLSTokenManager::releaseCronLock('wls_module_updater', $lockToken);
            }
        }
    }

    /* ------------------------------------------------------------------
     * Cron Integration (12h Throttled Check + Opt-In Auto-Update)
     * ------------------------------------------------------------------ */

    public static function cronTick() {
        try {
            $backoffUntil = (int) self::getSetting(self::SETTING_BACKOFF_UNTIL, 0);
            if ($backoffUntil > time()) {
                return 0;
            }
            $lastCheck = (int) self::getSetting(self::SETTING_LAST_CHECK, 0);
            if ($lastCheck > 0 && (time() - $lastCheck) < self::CHECK_TTL_SECONDS) {
                return 0;
            }

            $status = self::checkForUpdate(false);
            if (empty($status['ok']) || empty($status['has_update']) || empty($status['signature_verified'])) {
                return 0;
            }

            $latest = (string) $status['latest_version'];
            $current = self::getCurrentVersion();
            $autoMode = self::getAutoMode();

            // Send notification once per newly discovered version
            $lastNotified = (string) self::getSetting(self::SETTING_NOTIFIED_VERSION, '');
            if ($lastNotified !== $latest && class_exists('WlsNotifier')) {
                $sev = !empty($status['critical_security']) ? 'warning' : 'info';
                WlsNotifier::notify(
                    'module_update',
                    'WLS Module Update Available: v' . $latest,
                    "A signed WLS WHMCS module update (v{$latest}) is available (installed: v{$current}). Open WLS Admin → Updates to review changelog and update with automatic backup.",
                    $sev,
                    ['current' => $current, 'latest' => $latest],
                    60
                );
                self::setSetting(self::SETTING_NOTIFIED_VERSION, $latest);
            }

            // Default is notify_only (OFF). Only auto-apply if reseller explicitly enabled patch/minor AND not running as root.
            if (!self::isEligibleForAutoUpdate($current, $latest, $autoMode)) {
                return 0;
            }
            if (function_exists('posix_geteuid') && @posix_geteuid() === 0) {
                if (function_exists('WLS_debugLog')) {
                    WLS_debugLog('WlsUpdater cronTick: skipping auto-update to v' . $latest . ' because cron is running as root (ownership protection).', true);
                }
                return 0;
            }

            $preflight = self::runPreflight($status['manifest'] ?? null);
            if (empty($preflight['ok'])) {
                if (function_exists('WLS_debugLog')) {
                    WLS_debugLog('WlsUpdater cronTick: skipping auto-update to v' . $latest . ' because preflight checks did not pass.', true);
                }
                return 0;
            }

            $applyRes = self::installLatestUpdate($latest, 'auto_cron');
            return !empty($applyRes['ok']) ? 1 : 0;
        } catch (Throwable $e) {
            if (function_exists('WLS_debugLog')) {
                WLS_debugLog('WlsUpdater cronTick error: ' . $e->getMessage());
            }
            return 0;
        }
    }

    private static function formatBytes($bytes) {
        $b = max(0, (int) $bytes);
        if ($b >= 1048576) {
            return round($b / 1048576, 2) . ' MB';
        }
        if ($b >= 1024) {
            return round($b / 1024, 1) . ' KB';
        }
        return $b . ' B';
    }
}
