<?php

function wls_find_whmcs_root_dir($startDir) {
    $d = @realpath($startDir);
    if ($d === false || $d === '') {
        $d = $startDir;
    }
    for ($i = 0; $i < 24; $i++) {
        if (is_file($d . DIRECTORY_SEPARATOR . 'init.php')) {
            return $d;
        }
        $parent = dirname($d);
        if ($parent === $d) {
            break;
        }
        $d = $parent;
    }
    return null;
}

function wls_e($value) {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function wls_get_admin_path() {
    global $customadminpath;
    $path = is_string($customadminpath) ? trim($customadminpath, "/ \t\n\r\0\x0B") : '';
    if ($path === '' || strpos($path, '..') !== false || !preg_match('/^[A-Za-z0-9._-]+$/', $path)) {
        return 'admin';
    }
    return $path;
}

function wls_get_system_url() {
    try {
        if (class_exists('App') && method_exists('App', 'getSystemURL')) {
            $base = trim((string) \App::getSystemURL());
            if ($base !== '') {
                return rtrim($base, '/');
            }
        }
    } catch (Throwable $e) {
    }
    try {
        if (class_exists('WHMCS\Database\Capsule')) {
            $base = \WHMCS\Database\Capsule::table('tblconfiguration')
                ->where('setting', 'SystemURL')
                ->value('value');
            $base = $base !== null ? rtrim((string) $base, '/') : '';
            if ($base !== '') {
                return $base;
            }
        }
    } catch (Throwable $e) {
    }
    return '';
}

function wls_get_admin_base_url() {
    $base = wls_get_system_url();
    $adminPath = wls_get_admin_path();
    return ($base !== '' ? $base : '') . '/' . $adminPath;
}

function wls_guest_redirect_url($target = 'client_home') {
    $path = ($target === 'admin_login') ? ('/' . wls_get_admin_path() . '/index.php') : '/';
    $base = wls_get_system_url();
    return $base !== '' ? ($base . $path) : $path;
}

function wls_resolve_lang($setCookie = false) {
    $raw = null;
    $fromGet = false;
    if (isset($_GET['lang']) && is_string($_GET['lang'])) {
        $raw = strtolower(trim($_GET['lang']));
        $fromGet = true;
    } elseif (isset($_COOKIE['wls_lang']) && is_string($_COOKIE['wls_lang'])) {
        $raw = strtolower(trim($_COOKIE['wls_lang']));
    }
    $lang = ($raw === 'tr') ? 'tr' : 'en';

    if ($setCookie && $fromGet && !headers_sent()) {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');

        if (PHP_VERSION_ID >= 70300) {
            setcookie('wls_lang', $lang, [
                'expires' => time() + (86400 * 365),
                'path' => '/',
                'secure' => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        } else {
            setcookie('wls_lang', $lang, time() + (86400 * 365), '/; samesite=Lax', '', $isHttps, true);
        }
    }

    return $lang;
}

function wls_get_authenticated_admin() {
    if (empty($_SESSION['adminid']) || !is_numeric($_SESSION['adminid'])) {
        return null;
    }
    $adminId = (int) $_SESSION['adminid'];
    if ($adminId <= 0 || !class_exists('WHMCS\Database\Capsule')) {
        return null;
    }

    try {
        $admin = \WHMCS\Database\Capsule::table('tbladmins')
            ->where('id', $adminId)
            ->where('disabled', 0)
            ->first();
        if (!$admin) {
            return null;
        }

        $roleId = (int) ($admin->roleid ?? 0);

        // Enforce wlsportal addon role access if configured in WHMCS
        $addonAccess = \WHMCS\Database\Capsule::table('tbladdonmodules')
            ->where('module', 'wlsportal')
            ->where('setting', 'access')
            ->value('value');

        if ($addonAccess !== null && trim((string) $addonAccess) !== '') {
            $allowedRoles = array_map('intval', array_filter(explode(',', (string) $addonAccess), 'strlen'));
            if (!empty($allowedRoles) && !in_array($roleId, $allowedRoles, true)) {
                return null;
            }
            return $admin;
        }

        // Fallback: Full Administrator (role 1) or admin with server/service permissions
        if ($roleId === 1) {
            return $admin;
        }
        $hasPerm = \WHMCS\Database\Capsule::table('tbladminperms')
            ->where('roleid', $roleId)
            ->whereIn('permid', [22, 64, 81])
            ->exists();
        return $hasPerm ? $admin : null;
    } catch (Throwable $e) {
        return null;
    }
}

function wls_require_admin($isAjax = false, $redirectTarget = 'client_home') {
    if (!headers_sent()) {
        header('Cache-Control: no-store, no-cache, must-revalidate, private');
        header('Pragma: no-cache');
        header('X-Content-Type-Options: nosniff');
    }

    $admin = wls_get_authenticated_admin();
    if ($admin !== null) {
        return $admin;
    }

    if ($isAjax) {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(empty($_SESSION['adminid']) ? 401 : 403);
        }
        echo json_encode([
            'status' => 'error',
            'success' => false,
            'message' => 'Unauthorized',
            'error' => 'Unauthorized',
        ]);
        exit;
    }

    header('Location: ' . wls_guest_redirect_url($redirectTarget), true, 302);
    exit;
}

function wls_redirect_if_not_admin_session($target = 'client_home') {
    return wls_require_admin(false, $target);
}

function wls_admin_csrf_token() {
    if (function_exists('generate_token')) {
        $tok = (string) generate_token('plain');
        if ($tok !== '') {
            return $tok;
        }
    }
    if (empty($_SESSION['wls_admin_csrf'])) {
        $_SESSION['wls_admin_csrf'] = bin2hex(random_bytes(20));
    }
    return (string) $_SESSION['wls_admin_csrf'];
}

function wls_require_admin_csrf($isAjax = false) {
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
        if ($isAjax) {
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(405);
            }
            echo json_encode([
                'status' => 'error',
                'success' => false,
                'message' => 'Method not allowed',
                'error' => 'Method not allowed',
            ]);
            exit;
        }
        http_response_code(405);
        exit('Method not allowed');
    }

    $expected = wls_admin_csrf_token();
    $provided = '';
    if (!empty($_SERVER['HTTP_X_CSRF_TOKEN']) && is_string($_SERVER['HTTP_X_CSRF_TOKEN'])) {
        $provided = trim($_SERVER['HTTP_X_CSRF_TOKEN']);
    } elseif (isset($_POST['token']) && is_string($_POST['token'])) {
        $provided = trim($_POST['token']);
    }

    if ($expected === '' || $provided === '' || !hash_equals($expected, $provided)) {
        if ($isAjax) {
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(403);
            }
            echo json_encode([
                'status' => 'error',
                'success' => false,
                'message' => 'Invalid or expired security token. Please refresh the page.',
                'error' => 'Invalid or expired security token',
            ]);
            exit;
        }
        http_response_code(403);
        exit('Invalid or expired security token. Please go back and try again.');
    }
}

function wls_sanitize_api_segment($value, $numericOnly = false) {
    if (!is_scalar($value)) {
        return '';
    }
    $str = trim((string) $value);
    if ($str === '' || strpos($str, '..') !== false) {
        return '';
    }
    if ($numericOnly) {
        return preg_match('/^[0-9]+$/', $str) ? $str : '';
    }
    return preg_match('/^[A-Za-z0-9._-]+$/', $str) ? $str : '';
}
