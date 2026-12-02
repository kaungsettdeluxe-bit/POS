<?php
// POS checkout page. Reuse the order-entry screen, which includes barcode
// input with camera scanning and the hardware-scanner/keyboard fallback.
if (!isset($_GET['o']) || $_GET['o'] === '') {
    $_GET['o'] = 'add';
}

require __DIR__ . '/orders.php';
