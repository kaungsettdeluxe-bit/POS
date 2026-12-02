<?php
// POS checkout page. Reuse the order-entry screen, which includes barcode
// input with camera scanning and the hardware-scanner/keyboard fallback.
if (!isset($_GET['o']) || $_GET['o'] === '') {
    $_GET['o'] = 'add';
}

// Add the POS-specific camera handler immediately after the order-page script
// so it can replace its camera setup with a permission-on-click flow.
ob_start();
require __DIR__ . '/orders.php';
$page = ob_get_clean();
$orderScript = '<script src="custom/js/order.js"></script>';
$posCameraScript = $orderScript . "\n<script src=\"custom/js/pos-camera.js\"></script>";

echo str_replace($orderScript, $posCameraScript, $page);
