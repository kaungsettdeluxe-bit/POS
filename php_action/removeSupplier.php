<?php

require_once 'core.php';

$valid = array('success' => false, 'messages' => '');
$supplierId = isset($_POST['supplierId']) ? intval($_POST['supplierId']) : 0;

if ($supplierId) {
	$countStmt = $connect->prepare("SELECT COUNT(*) AS active_count FROM purchase_orders WHERE supplier_id = ? AND purchase_status = 1");
	$countStmt->bind_param('i', $supplierId);
	$countStmt->execute();
	$countRow = $countStmt->get_result()->fetch_assoc();

	if (intval($countRow['active_count']) > 0) {
		$valid['messages'] = 'Cannot remove a supplier with active purchases';
	} else {
		$stmt = $connect->prepare("UPDATE suppliers SET supplier_status = 2 WHERE supplier_id = ?");
		$stmt->bind_param('i', $supplierId);
		if ($stmt->execute()) {
			$valid['success'] = true;
			$valid['messages'] = 'Successfully Removed';
		} else {
			$valid['messages'] = 'Error while removing the supplier';
		}
	}

	$connect->close();
}

echo json_encode($valid);