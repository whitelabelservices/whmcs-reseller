<?php


require_once __DIR__ . '/admin/includes/wls_bootstrap.php';
$whmcsRoot = wls_find_whmcs_root_dir(__DIR__);
if (!$whmcsRoot) {
    http_response_code(500);
    exit('WHMCS init.php not found');
}

require_once $whmcsRoot . '/init.php';
wls_require_admin(false, 'admin_login');

use WHMCS\Database\Capsule;

$serviceId = isset($_REQUEST['service_id']) ? (int) $_REQUEST['service_id'] : 0;
if ($serviceId <= 0) {
    http_response_code(400);
    exit('Valid numeric service_id is required.');
}

$csrfToken = wls_admin_csrf_token();
$adminBase = wls_get_admin_base_url();

echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>WhiteLabelServices Synchronization</title>';
echo '<style>body{font-family:Arial,sans-serif;margin:20px;} .success{color:#166534;background:#f0fdf4;padding:10px;border:1px solid #22c55e;margin:10px 0;} .error{color:#991b1b;background:#fef2f2;padding:10px;border:1px solid #ef4444;margin:10px 0;} .info{color:#1e3a8a;background:#eff6ff;padding:10px;border:1px solid #3b82f6;margin:10px 0;} .button{background:#007cba;color:#fff;padding:10px 18px;text-decoration:none;border:0;border-radius:5px;margin:5px 5px 5px 0;display:inline-block;cursor:pointer;font-size:14px;} .button:hover{background:#005a87;} form.inline{display:inline;}</style>';
echo '</head><body>';
echo '<h1>WhiteLabelServices Synchronization</h1>';
echo '<p><strong>Service ID:</strong> ' . (int) $serviceId . '</p>';

try {
    require_once __DIR__ . '/WhiteLabelServices.php';

    $service = Capsule::table('tblhosting')->where('id', $serviceId)->first();
    if (!$service) {
        throw new Exception('Service not found');
    }

    $product = Capsule::table('tblproducts')->where('id', $service->packageid)->first();
    if (!$product || $product->servertype !== 'WhiteLabelServices') {
        throw new Exception('This is not a WhiteLabelServices service');
    }

    echo '<div class="info">';
    echo '<strong>Service Details:</strong><br>';
    echo 'Domain: ' . wls_e($service->domain) . '<br>';
    echo 'Status: ' . wls_e($service->domainstatus) . '<br>';
    echo 'Product: ' . wls_e($product->name) . '<br>';
    echo '</div>';

    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
        wls_require_admin_csrf(false);
        $action = isset($_POST['action']) && is_string($_POST['action']) ? trim($_POST['action']) : '';

        $params = WhiteLabelServices_BuildModuleParamsFromHostingId($serviceId);
        if (!$params) {
            throw new Exception('Failed to load module parameters for service');
        }

        if ($action === 'sync') {
            echo '<h2>Synchronizing Service...</h2>';
            $result = WhiteLabelServices_SyncVMFromAPI($params);
            if ($result === true || $result === 'success') {
                echo '<div class="success"><strong>Synchronization Successful.</strong> Service has been synchronized with WLS API.</div>';
                $vps = WLSTokenManager::getVPSDetails($serviceId);
                if ($vps) {
                    echo '<div class="info">';
                    echo '<strong>Updated VM Information:</strong><br>';
                    echo 'VM ID: ' . wls_e($vps->wls_vm_id ?? 'N/A') . '<br>';
                    echo 'VM Status: ' . wls_e($vps->vm_status ?? 'N/A') . '<br>';
                    echo 'IPv4 Address: ' . wls_e($vps->ipv4 ?? 'N/A') . '<br>';
                    echo 'Username: ' . wls_e($vps->username ?? 'N/A') . '<br>';
                    echo 'Last Sync: ' . wls_e($vps->last_sync ?? 'N/A') . '<br>';
                    echo '</div>';
                }
            } else {
                echo '<div class="error"><strong>Synchronization Failed:</strong> ' . wls_e(is_string($result) ? $result : 'Unknown error') . '</div>';
            }
        } elseif ($action === 'check') {
            echo '<h2>Checking VM Status...</h2>';
            $result = WhiteLabelServices_check_vm_status($params);
            if ($result === 'success' || $result === true || $result === WLS_RESULT_SUCCESS) {
                echo '<div class="success"><strong>VM Status Check Successful.</strong></div>';
            } else {
                echo '<div class="error"><strong>VM Status Check Result:</strong> ' . wls_e(is_string($result) ? $result : 'Pending/Incomplete') . '</div>';
            }
        }
    }

    echo '<h2>Actions</h2>';
    echo '<form method="POST" class="inline"><input type="hidden" name="token" value="' . wls_e($csrfToken) . '"><input type="hidden" name="service_id" value="' . (int) $serviceId . '"><input type="hidden" name="action" value="sync"><button type="submit" class="button">Synchronize Service</button></form>';
    echo '<form method="POST" class="inline"><input type="hidden" name="token" value="' . wls_e($csrfToken) . '"><input type="hidden" name="service_id" value="' . (int) $serviceId . '"><input type="hidden" name="action" value="check"><button type="submit" class="button">Check VM Status</button></form>';
    echo '<a href="' . wls_e($adminBase . '/clientsservices.php?userid=' . (int) $service->userid . '&id=' . (int) $serviceId) . '" class="button">Back to Service</a>';
} catch (Throwable $e) {
    echo '<div class="error"><strong>Error:</strong> ' . wls_e($e->getMessage()) . '</div>';
}

echo '</body></html>';
