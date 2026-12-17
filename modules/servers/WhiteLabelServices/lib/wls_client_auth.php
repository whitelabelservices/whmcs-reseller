<?php

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

use WHMCS\Database\Capsule;

function wls_require_module() {
    static $loaded = false;
    if ($loaded) {
        return;
    }
    $moduleFile = dirname(__DIR__) . '/WhiteLabelServices.php';
    if (!is_file($moduleFile)) {
        throw new Exception('WhiteLabelServices module not found');
    }
    require_once $moduleFile;
    $loaded = true;
}

function wls_resolve_authenticated_client_id() {
    // WHMCS 8.x+ CurrentUser API with sub-user permission enforcement
    if (class_exists('\WHMCS\Authentication\CurrentUser')) {
        try {
            $currentUser = new \WHMCS\Authentication\CurrentUser();
            $client = $currentUser->client();
            if ($client && !empty($client->id)) {
                $user = $currentUser->user();
                if ($user) {
                    $allowed = true;
                    if (method_exists($currentUser, 'hasPermission')) {
                        $allowed = (bool) $currentUser->hasPermission('manageproducts');
                    } elseif (method_exists($user, 'hasPermission')) {
                        $allowed = (bool) $user->hasPermission('manageproducts');
                    }
                    if (!$allowed) {
                        throw new Exception('Insufficient permissions to manage products');
                    }
                }
                return (int) $client->id;
            }
        } catch (Exception $e) {
            if (stripos($e->getMessage(), 'permission') !== false) {
                throw $e;
            }
        } catch (Throwable $e) {
        }
    }

    // WHMCS 7.x fallback: session uid + sub-account contact permission check
    if (empty($_SESSION['uid']) || !is_numeric($_SESSION['uid'])) {
        throw new Exception('Authentication required');
    }

    $clientId = (int) $_SESSION['uid'];
    if ($clientId <= 0) {
        throw new Exception('Authentication required');
    }

    if (!empty($_SESSION['cid']) && is_numeric($_SESSION['cid'])) {
        $contact = Capsule::table('tblcontacts')
            ->where('id', (int) $_SESSION['cid'])
            ->where('userid', $clientId)
            ->first();
        if (!$contact) {
            throw new Exception('Authentication required');
        }
        $perms = array_map('trim', explode(',', (string) ($contact->permissions ?? '')));
        if (!in_array('manageproducts', $perms, true)) {
            throw new Exception('Insufficient permissions to manage products');
        }
    }

    return $clientId;
}

function wls_assert_client_owns_wls_service($serviceId, $requireActive = true) {
    wls_require_module();
    require_once __DIR__ . '/TokenManager.php';

    $serviceId = (int) $serviceId;
    if ($serviceId <= 0) {
        throw new Exception('Invalid service ID');
    }

    $clientId = wls_resolve_authenticated_client_id();

    $service = Capsule::table('tblhosting')
        ->where('id', $serviceId)
        ->where('userid', $clientId)
        ->first();

    if (!$service) {
        throw new Exception('Service not found or access denied');
    }

    $product = Capsule::table('tblproducts')
        ->where('id', $service->packageid)
        ->first();

    if (!$product || $product->servertype !== 'WhiteLabelServices') {
        throw new Exception('This is not a WhiteLabelServices service');
    }

    if ($requireActive && strtolower((string) ($service->domainstatus ?? '')) !== 'active') {
        throw new Exception('Service is not active');
    }

    return WLSTokenManager::getVPSDetails($serviceId);
}

function wls_client_csrf_token() {
    if (function_exists('generate_token')) {
        return (string) generate_token('plain');
    }
    return '';
}

function wls_verify_client_csrf($submitted = null) {
    $expected = wls_client_csrf_token();
    if ($expected === '') {
        return false;
    }
    if ($submitted === null) {
        if (!empty($_SERVER['HTTP_X_CSRF_TOKEN']) && is_string($_SERVER['HTTP_X_CSRF_TOKEN'])) {
            $submitted = trim($_SERVER['HTTP_X_CSRF_TOKEN']);
        } elseif (isset($_POST['token']) && is_string($_POST['token'])) {
            $submitted = trim($_POST['token']);
        } else {
            $submitted = '';
        }
    }
    return is_string($submitted) && $submitted !== '' && hash_equals($expected, $submitted);
}

function wls_validate_interface_name($interfaceName) {
    if (!is_string($interfaceName)) {
        return '';
    }
    $clean = trim($interfaceName);
    if (!preg_match('/^net[1-9][0-9]*$/', $clean)) {
        return '';
    }
    return $clean;
}

function wls_is_api_auth_error_response($data) {
    if (!function_exists('WhiteLabelServices_IsApiAuthErrorResponse')) {
        wls_require_module();
    }
    return WhiteLabelServices_IsApiAuthErrorResponse($data);
}

function wls_api_call_with_token_refresh(array $apiParams, callable $fetcher) {
    wls_require_module();
    require_once __DIR__ . '/TokenManager.php';

    $token = WhiteLabelServices_getToken($apiParams);
    if (!$token) {
        throw new Exception('Failed to get API token');
    }

    $result = $fetcher($token);
    if ($result === null || wls_is_api_auth_error_response($result)) {
        if (!empty($apiParams['serverid'])) {
            WLSTokenManager::clearToken((int) $apiParams['serverid']);
        }
        $token = WhiteLabelServices_getToken($apiParams, true);
        if (!$token) {
            throw new Exception('Failed to refresh API token');
        }
        $result = $fetcher($token);
    }

    return $result;
}
