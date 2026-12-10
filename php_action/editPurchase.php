<?php

require_once 'core.php';

$valid = array('success' => false, 'messages' => '');

if ($_POST) {
	$purchaseId = intval($_POST['purchaseId']);
	$purchaseDate = date('Y-m-d', strtotime($_POST['purchaseDate']));
	$supplierId = intval($_POST['supplierId']);
	$subTotal = floatval($_POST['subTotalValue']);
	$totalAmount = floatval($_POST['totalAmountValue']);
	$discount = floatval($_POST['discount']);
	$grandTotal = floatval($_POST['grandTotalValue']);
	$paid = floatval($_POST['paid']);
	$due = floatval($_POST['dueValue']);
	$paymentType = intval($_POST['paymentType']);
	$paymentStatus = intval($_POST['paymentStatus']);
	$userid = intval($_SESSION['userId']);

	$productIds = isset($_POST['productName']) ? $_POST['productName'] : array();
	$quantities = isset($_POST['quantity']) ? $_POST['quantity'] : array();
	$rates = isset($_POST['rateValue']) ? $_POST['rateValue'] : array();
	$totals = isset($_POST['totalValue']) ? $_POST['totalValue'] : array();

	if (!$purchaseId || !$supplierId || count($productIds) !== count($quantities)) {
		$valid['messages'] = 'Please select a supplier and at least one valid product';
		echo json_encode($valid);
		exit;
	}

	$newItems = array();
	for ($x = 0; $x < count($productIds); $x++) {
		$productId = intval($productIds[$x]);
		$quantity = intval($quantities[$x]);
		$rate = isset($rates[$x]) ? floatval($rates[$x]) : 0;
		$total = isset($totals[$x]) ? floatval($totals[$x]) : 0;
		if (!$productId || $quantity <= 0) {
			$valid['messages'] = 'Invalid product or quantity';
			echo json_encode($valid);
			exit;
		}
		if (!isset($newItems[$productId])) {
			$newItems[$productId] = array('quantity' => 0, 'rate' => $rate, 'total' => 0);
		}
		$newItems[$productId]['quantity'] += $quantity;
		$newItems[$productId]['total'] += $total;
	}

	$connect->begin_transaction();
	try {
		$orderCheck = $connect->prepare("SELECT purchase_id FROM purchase_orders WHERE purchase_id = ? AND purchase_status = 1");
		$orderCheck->bind_param('i', $purchaseId);
		$orderCheck->execute();
		if (!$orderCheck->get_result()->fetch_assoc()) {
			throw new Exception('Purchase not found');
		}

		$oldStmt = $connect->prepare("SELECT product_id, quantity FROM purchase_order_item WHERE purchase_id = ? AND purchase_item_status = 1");
		$oldStmt->bind_param('i', $purchaseId);
		$oldStmt->execute();
		$oldResult = $oldStmt->get_result();
		$oldItems = array();
		while ($row = $oldResult->fetch_assoc()) {
			$productId = intval($row['product_id']);
			if (!isset($oldItems[$productId])) $oldItems[$productId] = 0;
			$oldItems[$productId] += intval($row['quantity']);
		}

		$stockSelect = $connect->prepare("SELECT quantity FROM product WHERE product_id = ?");
		$stockUpdate = $connect->prepare("UPDATE product SET quantity = ? WHERE product_id = ?");
		$movementStmt = $connect->prepare("INSERT INTO stock_movement
			(product_id, movement_type, quantity, previous_quantity, new_quantity, reason, reference_type, reference_id, user_id)
			VALUES (?, ?, ?, ?, ?, ?, 'purchase', ?, ?)");

		foreach ($oldItems as $productId => $oldQty) {
			$stockSelect->bind_param('i', $productId);
			$stockSelect->execute();
			$product = $stockSelect->get_result()->fetch_assoc();
			if (!$product) throw new Exception('Product not found');
			$previousQty = intval($product['quantity']);
			$newQty = $previousQty - $oldQty;
			if ($newQty < 0) throw new Exception('Insufficient stock for purchase edit');
			$stockUpdate->bind_param('ii', $newQty, $productId);
			$stockUpdate->execute();
			$type = 'OUT';
			$qtyText = (string)$oldQty;
			$prevText = (string)$previousQty;
			$newText = (string)$newQty;
			$reason = 'Purchase #' . $purchaseId . ' edited';
			$movementStmt->bind_param('isssssii', $productId, $type, $qtyText, $prevText, $newText, $reason, $purchaseId, $userid);
			$movementStmt->execute();
		}

		$deleteStmt = $connect->prepare("DELETE FROM purchase_order_item WHERE purchase_id = ?");
		$deleteStmt->bind_param('i', $purchaseId);
		$deleteStmt->execute();

		foreach ($newItems as $productId => $item) {
			$stockSelect->bind_param('i', $productId);
			$stockSelect->execute();
			$product = $stockSelect->get_result()->fetch_assoc();
			if (!$product) throw new Exception('Product not found');
			$previousQty = intval($product['quantity']);
			$newQty = $previousQty + $item['quantity'];
			$stockUpdate->bind_param('ii', $newQty, $productId);
			$stockUpdate->execute();

			$insertItem = $connect->prepare("INSERT INTO purchase_order_item
				(purchase_id, product_id, quantity, rate, total, purchase_item_status)
				VALUES (?, ?, ?, ?, ?, 1)");
			$insertItem->bind_param('iiidd', $purchaseId, $productId, $item['quantity'], $item['rate'], $item['total']);
			$insertItem->execute();

			$type = 'IN';
			$qtyText = (string)$item['quantity'];
			$prevText = (string)$previousQty;
			$newText = (string)$newQty;
			$reason = 'Purchase #' . $purchaseId . ' edited';
			$movementStmt->bind_param('isssssii', $productId, $type, $qtyText, $prevText, $newText, $reason, $purchaseId, $userid);
			$movementStmt->execute();
		}

		$updateOrder = $connect->prepare("UPDATE purchase_orders SET purchase_date = ?, supplier_id = ?, sub_total = ?, total_amount = ?, discount = ?, grand_total = ?, paid = ?, due = ?, payment_type = ?, payment_status = ?, purchase_status = 1, user_id = ? WHERE purchase_id = ?");
		$updateOrder->bind_param('sidddddddiiii', $purchaseDate, $supplierId, $subTotal, $totalAmount, $discount, $grandTotal, $paid, $due, $paymentType, $paymentStatus, $userid, $purchaseId);
		$updateOrder->execute();

		$connect->commit();
		$valid['success'] = true;
		$valid['messages'] = 'Successfully Updated';
	} catch (Exception $e) {
		$connect->rollback();
		$valid['messages'] = $e->getMessage() === 'Insufficient stock for purchase edit' ? $e->getMessage() : 'Error while updating purchase';
	}

	$connect->close();
	echo json_encode($valid);
}