<?php

require_once 'core.php';

$supplierId = isset($_POST['supplierId']) ? intval($_POST['supplierId']) : 0;
$output = array('data' => array());

if ($supplierId) {
	$sql = "SELECT po.purchase_id, po.purchase_date, po.grand_total, po.paid, po.due,
	               po.payment_status, po.purchase_status, COUNT(poi.purchase_item_id) AS item_count
	        FROM purchase_orders po
	        LEFT JOIN purchase_order_item poi
	          ON poi.purchase_id = po.purchase_id
	        WHERE po.supplier_id = ?
	        GROUP BY po.purchase_id, po.purchase_date, po.grand_total, po.paid, po.due,
	                 po.payment_status, po.purchase_status
	        ORDER BY po.purchase_date DESC, po.purchase_id DESC";
	$stmt = $connect->prepare($sql);
	$stmt->bind_param('i', $supplierId);
	$stmt->execute();
	$result = $stmt->get_result();

	while ($row = $result->fetch_assoc()) {
		$status = intval($row['purchase_status']) === 2
			? "<label class='label label-default'>Removed</label>"
			: "<label class='label label-success'>Active</label>";

		if (intval($row['payment_status']) === 1) {
			$payment = "<label class='label label-success'>Full Payment</label>";
		} elseif (intval($row['payment_status']) === 2) {
			$payment = "<label class='label label-info'>Advance Payment</label>";
		} else {
			$payment = "<label class='label label-warning'>No Payment</label>";
		}

		$output['data'][] = array(
			$row['purchase_id'],
			$row['purchase_date'],
			intval($row['item_count']),
			number_format(floatval($row['grand_total']), 2),
			number_format(floatval($row['paid']), 2),
			number_format(floatval($row['due']), 2),
			$payment,
			$status
		);
	}
}

$connect->close();
echo json_encode($output);
