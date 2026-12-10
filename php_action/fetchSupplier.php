<?php 	

require_once 'core.php';

$sql = "SELECT s.supplier_id, s.supplier_name, s.supplier_active, s.supplier_status,
               COUNT(po.purchase_id) AS purchase_count,
               COALESCE(SUM(CASE WHEN po.purchase_status = 1 THEN po.grand_total ELSE 0 END), 0) AS purchase_total
        FROM suppliers s
        LEFT JOIN purchase_orders po ON po.supplier_id = s.supplier_id
        WHERE s.supplier_status = 1
        GROUP BY s.supplier_id, s.supplier_name, s.supplier_active, s.supplier_status";
$result = $connect->query($sql);

$output = array('data' => array());

if($result->num_rows > 0) { 

 // $row = $result->fetch_array();
 $activeSuppliers = ""; 

 while($row = $result->fetch_array()) {
 	$supplierId = $row[0];
 	// active 
 	if($row[2] == 1) {
 		// activate member
 		$activeSuppliers = "<label class='label label-success'>Available</label>";
 	} else {
 		// deactivate member
 		$activeSuppliers = "<label class='label label-danger'>Not Available</label>";
 	}

 	$button = '<!-- Single button -->
	<div class="btn-group">
	  <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
	    Action <span class="caret"></span>
	  </button>
	  <ul class="dropdown-menu">
	    <li><a type="button" data-toggle="modal" data-target="#supplierHistoryModal" onclick="viewSupplierHistory('.$supplierId.', \''.htmlspecialchars($row[1], ENT_QUOTES, 'UTF-8').'\')"> <i class="glyphicon glyphicon-time"></i> Purchase History</a></li>
	    <li><a type="button" data-toggle="modal" data-target="#editSupplierModal" onclick="editSuppliers('.$supplierId.')"> <i class="glyphicon glyphicon-edit"></i> Edit</a></li>
	    <li><a type="button" data-toggle="modal" data-target="#removeSupplierModal" onclick="removeSuppliers('.$supplierId.')"> <i class="glyphicon glyphicon-trash"></i> Remove</a></li>       
	  </ul>
	</div>';

 	$output['data'][] = array( 		
 		$row[1], 		
 		$activeSuppliers,
		intval($row[4]),
		number_format(floatval($row[5]), 2),
 		$button
 		); 	
 } // /while 

} // if num_rows

$connect->close();

echo json_encode($output);