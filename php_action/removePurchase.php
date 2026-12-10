<?php

require_once 'core.php';

$valid = array('success' => false, 'messages' => '');
$purchaseId = isset($_POST['purchaseId']) ? intval($_POST['purchaseId']) : 0;
$userid = intval($_SESSION['userId']);

if ($purchaseId) {
	$connect->begin_transaction();
	try {
		$orderStmt = $connect->prepare("SELECT purchase_id FROM purchase_orders WHERE purchase_id = ? AND purchase_status = 1");
		$orderStmt->bind_param('i', $purchaseId);
		$orderStmt->execute();
		if (!$orderStmt->get_result()->fetch_assoc()) {
			throw new Exception('Purchase not found');
		}

		$itemStmt = $connect->prepare("SELECT product_id, quantity FROM purchase_order_item WHERE purchase_id = ? AND purchase_item_status = 1");
		$itemStmt->bind_param('i', $purchaseId);
		$itemStmt->execute();
		$result = $itemStmt->get_result();

		$items = array();
		while ($row = $result->fetch_assoc()) {
			$productId = intval($row['product_id']);
			if (!isset($items[$productId])) $items[$productId] = 0;
			$items[$productId] += intval($row['quantity']);
		}

		$stockSelect = $connect->prepare("SELECT quantity FROM product WHERE product_id = ?");
		$stockUpdate = $connect->prepare("UPDATE product SET quantity = ? WHERE product_id = ?");
		$movementStmt = $connect->prepare("INSERT INTO stock_movement
			(product_id, movement_type, quantity, previous_quantity, new_quantity, reason, reference_type, reference_id, user_id)
			VALUES (?, 'OUT', ?, ?, ?, ?, 'purchase', ?, ?)");

		foreach ($items as $productId => $quantity) {
			$stockSelect->bind_param('i', $productId);
			$stockSelect->execute();
			$product = $stockSelect->get_result()->fetch_assoc();
			if (!$product) throw new Exception('Product not found');
			$previousQty = intval($product['quantity']);
			$newQty = $previousQty - $quantity;
			if ($newQty < 0) throw new Exception('Insufficient stock for purchase removal');
			$stockUpdate->bind_param('ii', $newQty, $productId);
			$stockUpdate->execute();

			$qtyText = (string)$quantity;
			$prevText = (string)$previousQty;
			$newText = (string)$newQty;
			$reason = 'Purchase #' . $purchaseId . ' removed';
			$movementStmt->bind_param('issssii', $productId, $qtyText, $prevText, $newText, $reason, $purchaseId, $userid);
			$movementStmt->execute();
		}

		$updateOrder = $connect->prepare("UPDATE purchase_orders SET purchase_status = 2 WHERE purchase_id = ?");
		$updateOrder->bind_param('i', $purchaseId);
		$updateOrder->execute();

		$updateItems = $connect->prepare("UPDATE purchase_order_item SET purchase_item_status = 2 WHERE purchase_id = ?");
		$updateItems->bind_param('i', $purchaseId);
		$updateItems->execute();

		$connect->commit();
		$valid['success'] = true;
		$valid['messages'] = 'Successfully Removed';
	} catch (Exception $e) {
		$connect->rollback();
		$valid['messages'] = $e->getMessage();
	}

	$connect->close();
}

echo json_encode($valid);