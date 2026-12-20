<?php
require_once __DIR__ . '/core.php';
require_once __DIR__ . '/inventory_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { pos_reply(false, 'POST required.'); exit; }
try {
    $orderDate = pos_date(isset($_POST['orderDate']) ? $_POST['orderDate'] : '', 'order date');
    $clientName = trim(isset($_POST['clientName']) ? $_POST['clientName'] : '');
    $clientContact = trim(isset($_POST['clientContact']) ? $_POST['clientContact'] : '');
    if ($clientName === '' || strlen($clientName) > 255 || strlen($clientContact) > 255) throw new Exception('Invalid customer details.');
    $lines = pos_lines_from_post();
    $subTotal = pos_header_number('subTotalValue');
    $vat = pos_header_number('vatValue');
    $totalAmount = pos_header_number('totalAmountValue');
    $discount = pos_header_number('discount');
    $grandTotal = pos_header_number('grandTotalValue');
    $paid = pos_header_number('paid');
    $due = pos_header_number('dueValue');
    $paymentType = filter_var(isset($_POST['paymentType']) ? $_POST['paymentType'] : null, FILTER_VALIDATE_INT);
    $paymentStatus = filter_var(isset($_POST['paymentStatus']) ? $_POST['paymentStatus'] : null, FILTER_VALIDATE_INT);
    $paymentPlace = filter_var(isset($_POST['paymentPlace']) ? $_POST['paymentPlace'] : null, FILTER_VALIDATE_INT);
    $gstn = trim(isset($_POST['gstn']) ? $_POST['gstn'] : '');
    if (!in_array($paymentType, array(1, 2, 3), true) || !in_array($paymentStatus, array(1, 2, 3), true) || !in_array($paymentPlace, array(1, 2), true) || strlen($gstn) > 255) throw new Exception('Invalid payment details.');
    $lineSum = 0;
    foreach ($lines as $line) $lineSum += $line['total'];
    if (abs($lineSum - $subTotal) > 0.02) throw new Exception('Subtotal does not match product lines.');
    if (abs(($paid + $due) - $grandTotal) > 0.02) throw new Exception('Paid and due amounts do not match the grand total.');

    if (!$connect->begin_transaction()) throw new Exception('Could not start database transaction.');
    $stmt = $connect->prepare('INSERT INTO orders (order_date, client_name, client_contact, sub_total, vat, total_amount, discount, grand_total, paid, due, payment_type, payment_status, payment_place, gstn, order_status, user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?)');
    if (!$stmt) throw new Exception('Could not prepare order creation.');
    $values = array_map(function($v){ return number_format($v, 2, '.', ''); }, array($subTotal,$vat,$totalAmount,$discount,$grandTotal,$paid,$due));
    $stmt->bind_param('ssssssssssiiisi', $orderDate, $clientName, $clientContact, $values[0], $values[1], $values[2], $values[3], $values[4], $values[5], $values[6], $paymentType, $paymentStatus, $paymentPlace, $gstn, $_SESSION['userId']);
    if (!$stmt->execute()) { $stmt->close(); throw new Exception('Could not save order.'); }
    $orderId = $connect->insert_id;
    $stmt->close();

    $itemStmt = $connect->prepare('INSERT INTO order_item (order_id, product_id, quantity, rate, total, order_item_status) VALUES (?, ?, ?, ?, ?, 1)');
    if (!$itemStmt) throw new Exception('Could not prepare order items.');
    foreach ($lines as $line) {
        pos_change_stock($connect, $line['product_id'], -$line['quantity'], 'OUT', 'Order #' . $orderId, 'order', $orderId, (int)$_SESSION['userId']);
        $qty = (string)$line['quantity']; $rate = (string)$line['rate']; $total = (string)$line['total'];
        $itemStmt->bind_param('iisss', $orderId, $line['product_id'], $qty, $rate, $total);
        if (!$itemStmt->execute()) throw new Exception('Could not save an order item.');
    }
    $itemStmt->close();
    if (!$connect->commit()) throw new Exception('Could not commit database transaction.');
    pos_reply(true, 'Successfully Added', 'order_id', $orderId);
} catch (Exception $e) {
    $connect->rollback();
    error_log('POS createOrder failed: ' . $e->getMessage());
    pos_reply(false, $e->getMessage());
}
?>