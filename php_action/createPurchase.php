<?php
require_once __DIR__ . '/core.php';
pos_require_admin();
require_once __DIR__ . '/inventory_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { pos_reply(false, 'POST required.'); exit; }
try {
    $purchaseDate = pos_date(isset($_POST['purchaseDate']) ? $_POST['purchaseDate'] : '', 'purchase date');
    $supplierId = filter_var(isset($_POST['supplierId']) ? $_POST['supplierId'] : null, FILTER_VALIDATE_INT, array('options'=>array('min_range'=>1)));
    if (!$supplierId) throw new Exception('Select a valid supplier.');
    $lines = pos_lines_from_post();
    $subTotal = pos_header_number('subTotalValue'); $totalAmount = pos_header_number('totalAmountValue');
    $discount = pos_header_number('discount'); $grandTotal = pos_header_number('grandTotalValue');
    $paid = pos_header_number('paid'); $due = pos_header_number('dueValue');
    $paymentType = filter_var(isset($_POST['paymentType']) ? $_POST['paymentType'] : null, FILTER_VALIDATE_INT);
    $paymentStatus = filter_var(isset($_POST['paymentStatus']) ? $_POST['paymentStatus'] : null, FILTER_VALIDATE_INT);
    if (!in_array($paymentType, array(1, 2, 3), true) || !in_array($paymentStatus, array(1, 2, 3), true)) throw new Exception('Invalid payment details.');
    $lineSum = 0; foreach ($lines as $line) $lineSum += $line['total'];
    if (abs($lineSum - $subTotal) > 0.02 || abs(($paid + $due) - $grandTotal) > 0.02) throw new Exception('Purchase totals are inconsistent.');

    if (!$connect->begin_transaction()) throw new Exception('Could not start database transaction.');
    $stmt = $connect->prepare('INSERT INTO purchase_orders (purchase_date, supplier_id, sub_total, total_amount, discount, grand_total, paid, due, payment_type, payment_status, purchase_status, user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?)');
    if (!$stmt) throw new Exception('Could not prepare purchase creation.');
    $values = array_map(function($v){ return number_format($v, 2, '.', ''); }, array($subTotal,$totalAmount,$discount,$grandTotal,$paid,$due));
    $userId = (int)$_SESSION['userId'];
    $stmt->bind_param('sissssssiii', $purchaseDate, $supplierId, $values[0], $values[1], $values[2], $values[3], $values[4], $values[5], $paymentType, $paymentStatus, $userId);
    if (!$stmt->execute()) { $stmt->close(); throw new Exception('Could not save purchase.'); }
    $purchaseId = $connect->insert_id; $stmt->close();

    $itemStmt = $connect->prepare('INSERT INTO purchase_order_item (purchase_id, product_id, quantity, rate, total, purchase_item_status) VALUES (?, ?, ?, ?, ?, 1)');
    if (!$itemStmt) throw new Exception('Could not prepare purchase items.');
    foreach ($lines as $line) {
        pos_change_stock($connect, $line['product_id'], $line['quantity'], 'IN', 'Purchase #' . $purchaseId, 'purchase', $purchaseId, $userId);
        $qty=(string)$line['quantity']; $rate=(string)$line['rate']; $total=(string)$line['total'];
        $itemStmt->bind_param('iisss', $purchaseId, $line['product_id'], $qty, $rate, $total);
        if (!$itemStmt->execute()) throw new Exception('Could not save a purchase item.');
    }
    $itemStmt->close();
    if (!$connect->commit()) throw new Exception('Could not commit database transaction.');
    pos_reply(true, 'Successfully Added', 'purchase_id', $purchaseId);
} catch (Exception $e) {
    $connect->rollback();
    error_log('POS createPurchase failed: ' . $e->getMessage());
    pos_reply(false, $e->getMessage());
}
?>