<?php
// Dedicated POS checkout. It intentionally reuses the existing order workflow,
// validation, inventory updates, and createOrder.php save endpoint.
if (!isset($_GET['o']) || $_GET['o'] === '') {
    $_GET['o'] = 'add';
}

ob_start();
require __DIR__ . '/orders.php';
$page = ob_get_clean();

$page = str_replace('</head>', '<link rel="stylesheet" href="custom/css/pos.css">' . "\n</head>", $page);
$page = str_replace('Add Order', 'Fast Checkout', $page);
$page = str_replace('Add Orders', 'Fast Checkout', $page);

$orderScript = '<script src="custom/js/order.js"></script>';
$posScripts = $orderScript . "\n<script src=\"custom/js/pos-camera.js\"></script>\n" .
    '<script>$(function(){ $("#barcodeScan").trigger("focus"); });</script>';

echo str_replace($orderScript, $posScripts, $page);
