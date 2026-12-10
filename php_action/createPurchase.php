<?php

require_once 'core.php';

$valid = array('success' => false, 'messages' => '', 'purchase_id' => '');

if ($_POST) {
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

	if (!$supplierId || !$productIds || count($productIds) !== count($quantities)) {
		$valid['messages'] = 'Please select a supplier and at least one valid product';
		echo json_encode($valid);
		exit;
	}

	$items = array();
	for ($x = 0; $x < count($productIds); $x++) {
		$productId = intval($productIds[$x]);
		$quantity = intval($quantities[$x]);
		$rate = isset($rates[$x]) ? floatval($rates[$x]) : 0;
		$total = isset($totals[$x]) ? floatval($totals[$x]) : 0;
		if (!$productId || $quantity <= 0 || $rate < 0) {
			$valid['messages'] = 'Invalid product, quantity, or rate';
			echo json_encode($valid);
			exit;
		}
		if (!isset($items[$productId])) {
			$items[$productId] = array('quantity' => 0, 'rate' => $rate, 'total' => 0);
		}
		$items[$productId]['quantity'] += $quantity;
		$items[$productId]['total'] += $total;
	}

	$connect->begin_transaction();
	try {
		$stmt = $connect->prepare("INSERT INTO purchase_orders
			(purchase_date, supplier_id, sub_total, total_amount, discount, grand_total, paid, due, payment_type, payment_status, purchase_status, user_id)
			VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?)");
		$stmt->bind_param('sidddddddiii', $purchaseDate, $supplierId, $subTotal, $totalAmount, $discount, $grandTotal, $paid, $due, $paymentType, $paymentStatus, $userid);
		$stmt->execute();
		$purchaseId = $connect->insert_id;

		$itemStmt = $connect->prepare("INSERT INTO purchase_order_item
			(purchase_id, product_id, quantity, rate, total, purchase_item_status)
			VALUES (?, ?, ?, ?, ?, 1)");
		$stockStmt = $connect->prepare("UPDATE product SET quantity = ? WHERE product_id = ?");
		$stockSelect = $connect->prepare("SELECT quantity FROM product WHERE product_id = ?");
		foreach ($items as $productId => $item) {
			$stockSelect->bind_param('i', $productId);
			$stockSelect->execute();
			$result = $stockSelect->get_result();
			$product = $result->fetch_assoc();
			if (!$product) {
				throw new Exception('Product not found');
			}

			$previousQty = intval($product['quantity']);
			$newQty = $previousQty + $item['quantity'];
			$quantityText = (string)$item['quantity'];
			$previousText = (string)$previousQty;
			$newText = (string)$newQty;

			$stockStmt->bind_param('ii', $newQty, $productId);
			$stockStmt->execute();

			$itemStmt->bind_param('iiidd', $purchaseId, $productId, $item['quantity'], $item['rate'], $item['total']);
			$itemStmt->execute();

			$reason = 'Purchase #' . $purchaseId;
			$movementStmt = $connect->prepare("INSERT INTO stock_movement
				(product_id, movement_type, quantity, previous_quantity, new_quantity, reason, reference_type, reference_id, user_id)
				VALUES (?, 'IN', ?, ?, ?, ?, 'purchase', ?, ?)");
			$movementStmt->bind_param('issssii', $productId, $quantityText, $previousText, $newText, $reason, $purchaseId, $userid);
			$movementStmt->execute();
		}

		$connect->commit();
		$valid['success'] = true;
		$valid['messages'] = 'Successfully Added';
		$valid['purchase_id'] = $purchaseId;
	} catch (Exception $e) {
		$connect->rollback();
		$valid['messages'] = 'Error while adding purchase';
	}

	$connect->close();
	echo json_encode($valid);
}
