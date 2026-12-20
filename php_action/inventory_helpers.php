<?php
// Shared validation and inventory helpers for order and purchase endpoints.
function pos_reply($success, $message, $idKey = null, $id = null) {
    $out = array('success' => (bool) $success, 'messages' => $message);
    if ($idKey !== null) $out[$idKey] = $id;
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($out);
}
function pos_number($value, $field, $min = 0) {
    if (!is_scalar($value) || $value === '' || !is_numeric($value)) {
        throw new Exception('Invalid ' . $field . '.');
    }
    $n = (float) $value;
    if (!is_finite($n) || $n < $min || $n > 999999999) {
        throw new Exception('Invalid ' . $field . '.');
    }
    return $n;
}
function pos_lines_from_post() {
    $ids = isset($_POST['productName']) && is_array($_POST['productName']) ? $_POST['productName'] : array();
    $qtys = isset($_POST['quantity']) && is_array($_POST['quantity']) ? $_POST['quantity'] : array();
    $rates = isset($_POST['rateValue']) && is_array($_POST['rateValue']) ? $_POST['rateValue'] : array();
    $totals = isset($_POST['totalValue']) && is_array($_POST['totalValue']) ? $_POST['totalValue'] : array();
    if (!$ids || count($ids) !== count($qtys) || count($ids) !== count($rates) || count($ids) !== count($totals)) {
        throw new Exception('At least one complete product line is required.');
    }
    $lines = array();
    foreach ($ids as $i => $id) {
        $productId = filter_var($id, FILTER_VALIDATE_INT, array('options' => array('min_range' => 1)));
        $quantity = pos_number($qtys[$i], 'quantity', 0.000001);
        $rate = pos_number($rates[$i], 'rate', 0);
        $total = pos_number($totals[$i], 'line total', 0);
        if (!$productId) throw new Exception('Invalid product selection.');
        if (abs(($quantity * $rate) - $total) > 0.02) throw new Exception('A product line total does not match its quantity and rate.');
        $lines[] = array('product_id' => (int)$productId, 'quantity' => $quantity, 'rate' => $rate, 'total' => $total);
    }
    return $lines;
}
function pos_header_number($key) {
    if (!isset($_POST[$key])) throw new Exception('Missing ' . $key . '.');
    return pos_number($_POST[$key], $key, 0);
}
function pos_change_stock($db, $productId, $delta, $movementType, $reason, $referenceType, $referenceId, $userId) {
    $stmt = $db->prepare('SELECT quantity FROM product WHERE product_id = ? FOR UPDATE');
    if (!$stmt) throw new Exception('Could not prepare inventory lookup.');
    $stmt->bind_param('i', $productId);
    if (!$stmt->execute()) { $stmt->close(); throw new Exception('Could not read product inventory.'); }
    $stmt->bind_result($rawQty);
    if (!$stmt->fetch()) { $stmt->close(); throw new Exception('A selected product no longer exists.'); }
    $stmt->close();
    if (!is_numeric($rawQty)) throw new Exception('Product inventory contains an invalid quantity.');
    $previous = (float)$rawQty;
    $next = $previous + $delta;
    if ($next < -0.000001) throw new Exception('Insufficient stock for product #' . $productId . '.');
    if ($next < 0) $next = 0;
    $newQty = number_format($next, 4, '.', '');
    $stmt = $db->prepare('UPDATE product SET quantity = ? WHERE product_id = ?');
    if (!$stmt) throw new Exception('Could not prepare inventory update.');
    $stmt->bind_param('si', $newQty, $productId);
    if (!$stmt->execute()) { $stmt->close(); throw new Exception('Could not update inventory.'); }
    $stmt->close();

    $qtyText = number_format(abs($delta), 4, '.', '');
    $previousText = number_format($previous, 4, '.', '');
    $stmt = $db->prepare('INSERT INTO stock_movement (product_id, movement_type, quantity, previous_quantity, new_quantity, reason, reference_type, reference_id, user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
    if (!$stmt) throw new Exception('Could not prepare stock movement log.');
    $stmt->bind_param('issssssii', $productId, $movementType, $qtyText, $previousText, $newQty, $reason, $referenceType, $referenceId, $userId);
    if (!$stmt->execute()) { $stmt->close(); throw new Exception('Could not write stock movement log.'); }
    $stmt->close();
}
function pos_date($value, $field) {
    $value = trim((string)$value);
    $formats = array('!Y-m-d', '!m/d/Y');
    foreach ($formats as $format) {
        $d = DateTime::createFromFormat($format, $value);
        $errors = DateTime::getLastErrors();
        if ($d && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
            $checkFormat = substr($format, 1);
            if ($d->format($checkFormat) === $value) return $d->format('Y-m-d');
        }
    }
    throw new Exception('Invalid ' . $field . '. Use MM/DD/YYYY or YYYY-MM-DD.');
}
?>