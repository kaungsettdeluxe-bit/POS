<?php
require_once __DIR__ . '/core.php';
require_once __DIR__ . '/inventory_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { pos_reply(false, 'POST required.'); exit; }
try {
    $orderId = filter_var(isset($_POST['orderId']) ? $_POST['orderId'] : null, FILTER_VALIDATE_INT, array('options'=>array('min_range'=>1)));
    if (!$orderId) throw new Exception('Invalid order ID.');
    $orderDate = pos_date(isset($_POST['orderDate']) ? $_POST['orderDate'] : '', 'order date');
    $clientName = trim(isset($_POST['clientName']) ? $_POST['clientName'] : '');
    $clientContact = trim(isset($_POST['clientContact']) ? $_POST['clientContact'] : '');
    if ($clientName === '' || strlen($clientName) > 255 || strlen($clientContact) > 255) throw new Exception('Invalid customer details.');
    $lines = pos_lines_from_post();
    $subTotal = pos_header_number('subTotalValue'); $vat = pos_header_number('vatValue');
    $totalAmount = pos_header_number('totalAmountValue'); $discount = pos_header_number('discount');
    $grandTotal = pos_header_number('grandTotalValue'); $paid = pos_header_number('paid'); $due = pos_header_number('dueValue');
    $paymentType = filter_var(isset($_POST['paymentType']) ? $_POST['paymentType'] : null, FILTER_VALIDATE_INT);
    $paymentStatus = filter_var(isset($_POST['paymentStatus']) ? $_POST['paymentStatus'] : null, FILTER_VALIDATE_INT);
    $paymentPlace = filter_var(isset($_POST['paymentPlace']) ? $_POST['paymentPlace'] : null, FILTER_VALIDATE_INT);
    $gstn = trim(isset($_POST['gstn']) ? $_POST['gstn'] : '');
    if (!in_array($paymentType, array(1, 2, 3), true) || !in_array($paymentStatus, array(1, 2, 3), true) || !in_array($paymentPlace, array(1, 2), true) || strlen($gstn) > 255) throw new Exception('Invalid payment details.');
    $lineSum = 0; foreach ($lines as $line) $lineSum += $line['total'];
    if (abs($lineSum - $subTotal) > 0.02 || abs(($paid + $due) - $grandTotal) > 0.02) throw new Exception('Order totals are inconsistent.');

    if (!$connect->begin_transaction()) throw new Exception('Could not start database transaction.');
    $lock = $connect->prepare('SELECT order_status FROM orders WHERE order_id = ? FOR UPDATE');
    if (!$lock) throw new Exception('Could not prepare order lookup.');
    $lock->bind_param('i', $orderId);
    if (!$lock->execute()) { $lock->close(); throw new Exception('Could not read order.'); }
    $lock->bind_result($status);
    if (!$lock->fetch() || (int)$status !== 1) { $lock->close(); throw new Exception('Order not found or already removed.'); }
    $lock->close();

    $old = $connect->prepare('SELECT product_id, quantity FROM order_item WHERE order_id = ? AND order_item_status = 1 FOR UPDATE');
    if (!$old) throw new Exception('Could not prepare previous item lookup.');
    $old->bind_param('i', $orderId); $old->execute(); $old->bind_result($oldProductId, $oldQuantity);
    $oldLines = array();
    while ($old->fetch()) $oldLines[] = array((int)$oldProductId, (float)$oldQuantity);
    $old->close();
    foreach ($oldLines as $oldLine) {
        pos_change_stock($connect, $oldLine[0], $oldLine[1], 'IN', 'Restore before editing order #' . $orderId, 'order', $orderId, (int)$_SESSION['userId']);
    }

    $delete = $connect->prepare('DELETE FROM order_item WHERE order_id = ?');
    if (!$delete) throw new Exception('Could not prepare old item removal.');
    $delete->bind_param('i', $orderId);
    if (!$delete->execute()) { $delete->close(); throw new Exception('Could not replace old order items.'); }
    $delete->close();

    $update = $connect->prepare('UPDATE orders SET order_date=?, client_name=?, client_contact=?, sub_total=?, vat=?, total_amount=?, discount=?, grand_total=?, paid=?, due=?, payment_type=?, payment_status=?, order_status=1, user_id=?, payment_place=?, gstn=? WHERE order_id=?');
    if (!$update) throw new Exception('Could not prepare order update.');
    $values = array_map(function($v){ return number_format($v, 2, '.', ''); }, array($subTotal,$vat,$totalAmount,$discount,$grandTotal,$paid,$due));
    $userId = (int)$_SESSION['userId'];
    $update->bind_param('ssssssssssiiiisi', $orderDate, $clientName, $clientContact, $values[0], $values[1], $values[2], $values[3], $values[4], $values[5], $values[6], $paymentType, $paymentStatus, $userId, $paymentPlace, $gstn, $orderId);
    if (!$update->execute()) { $update->close(); throw new Exception('Could not update order.'); }
    $update->close();

    $itemStmt = $connect->prepare('INSERT INTO order_item (order_id, product_id, quantity, rate, total, order_item_status) VALUES (?, ?, ?, ?, ?, 1)');
    if (!$itemStmt) throw new Exception('Could not prepare replacement items.');
    foreach ($lines as $line) {
        pos_change_stock($connect, $line['product_id'], -$line['quantity'], 'OUT', 'Edited order #' . $orderId, 'order', $orderId, $userId);
        $qty=(string)$line['quantity']; $rate=(string)$line['rate']; $total=(string)$line['total'];
        $itemStmt->bind_param('iisss', $orderId, $line['product_id'], $qty, $rate, $total);
        if (!$itemStmt->execute()) throw new Exception('Could not save replacement order item.');
    }
    $itemStmt->close();
    if (!$connect->commit()) throw new Exception('Could not commit database transaction.');
    pos_reply(true, 'Successfully Updated');
} catch (Exception $e) {
    $connect->rollback();
    error_log('POS editOrder failed: ' . $e->getMessage());
    pos_reply(false, $e->getMessage());
}
?>