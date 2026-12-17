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

header('Content-Type: application/json; charset=utf-8');

try {
    $productId = isset($_POST['product_id']) ? (int) $_POST['product_id'] : 0;
    if ($productId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Product ID required']);
        exit;
    }

    $product = WHMCS\Database\Capsule::table('tblproducts')
        ->where('id', $productId)
        ->where('servertype', 'WhiteLabelServices')
        ->first();

    if (!$product) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'WLS product not found']);
        exit;
    }

    $result = WhiteLabelServices_ManualPriceUpdate($productId);

    if ($result !== false) {
        echo json_encode([
            'success' => true,
            'message' => 'Pricing updated successfully',
            'count' => $result,
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Failed to update pricing']);
    }
} catch (Throwable $e) {
    logActivity('WLS Manual Price Update Error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Internal server error']);
}
