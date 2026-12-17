<?php


require_once __DIR__ . '/admin/includes/wls_bootstrap.php';
$whmcsRoot = wls_find_whmcs_root_dir(__DIR__);
if (!$whmcsRoot) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'error' => 'WHMCS init.php not found']);
    exit;
}

require_once $whmcsRoot . '/init.php';
wls_require_admin(true);
wls_require_admin_csrf(true);

require_once __DIR__ . '/WhiteLabelServices.php';

use WHMCS\Database\Capsule;

header('Content-Type: application/json; charset=utf-8');

try {
    $serviceId = isset($_POST['service_id']) ? (int) $_POST['service_id'] : 0;
    if ($serviceId <= 0) {
        http_response_code(400);
        throw new Exception('Service ID is required');
    }

    $service = Capsule::table('tblhosting')->where('id', $serviceId)->first();
    if (!$service) {
        http_response_code(404);
        throw new Exception('Service not found');
    }

    $product = Capsule::table('tblproducts')->where('id', $service->packageid)->first();
    if (!$product || $product->servertype !== 'WhiteLabelServices') {
        http_response_code(400);
        throw new Exception('This is not a WLS service');
    }

    $params = WhiteLabelServices_BuildModuleParamsFromHostingId($serviceId);
    if (!$params) {
        throw new Exception('Failed to build module parameters');
    }

    $result = WhiteLabelServices_CreateAccount($params);

    if ($result === 'success') {
        logActivity('WLS Manual Processing - Service ' . $serviceId . ' processed successfully by admin #' . (int) ($_SESSION['adminid'] ?? 0));
        echo json_encode([
            'success' => true,
            'message' => 'Service processed successfully',
        ]);
    } else {
        throw new Exception((string) $result);
    }
} catch (Throwable $e) {
    logActivity('WLS Manual Processing Error: ' . $e->getMessage());
    if (http_response_code() === 200) {
        http_response_code(400);
    }
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
    ]);
}
