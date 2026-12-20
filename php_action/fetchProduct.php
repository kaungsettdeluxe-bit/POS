<?php 	



require_once 'core.php';

$sql = "SELECT product.product_id, product.product_name, product.barcode, product.product_image, product.brand_id,
 		product.categories_id, product.quantity, product.rate, product.active, product.status, 
 		brands.brand_name, categories.categories_name FROM product 
		INNER JOIN brands ON product.brand_id = brands.brand_id 
		INNER JOIN categories ON product.categories_id = categories.categories_id  
		WHERE product.status = 1 AND product.quantity>0";

$result = $connect->query($sql);

$output = array('data' => array());

if($result->num_rows > 0) { 

 // $row = $result->fetch_array();
 $active = ""; 

 while($row = $result->fetch_array()) {
 	$productId = $row[0];
 	// active 
 	if($row[8] == 1) {
 		// activate member
 		$active = "<label class='label label-success'>Available</label>";
 	} else {
 		// deactivate member
 		$active = "<label class='label label-danger'>Not Available</label>";
 	} // /else

 	$button = '<!-- Single button -->
	<div class="btn-group">
	  <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
	    Action <span class="caret"></span>
	  </button>
	  <ul class="dropdown-menu">
	    <li><a type="button" data-toggle="modal" id="editProductModalBtn" data-target="#editProductModal" onclick="editProduct('.$productId.')"> <i class="glyphicon glyphicon-edit"></i> Edit</a></li>
	    <li><a type="button" data-toggle="modal" data-target="#removeProductModal" id="removeProductModalBtn" onclick="removeProduct('.$productId.')"> <i class="glyphicon glyphicon-trash"></i> Remove</a></li>
	    <li class="divider"></li>
	    <li><a type="button" data-toggle="modal" data-target="#stockHistoryModal" onclick="loadStockHistory('.$productId.')"> <i class="glyphicon glyphicon-time"></i> Stock History</a></li>       
	  </ul>
	</div>';

	// $brandId = $row[3];
	// $brandSql = "SELECT * FROM brands WHERE brand_id = $brandId";
	// $brandData = $connect->query($sql);
	// $brand = "";
	// while($row = $brandData->fetch_assoc()) {
	// 	$brand = $row['brand_name'];
	// }

	$brand = $row[10];
	$category = $row[11];

	$imageUrl = substr($row[3], 3);
	$safeImageUrl = htmlspecialchars((string)$imageUrl, ENT_QUOTES, 'UTF-8');
	$productImage = "<img class='img-round' src='".$safeImageUrl."' style='height:30px; width:50px;' alt='' />";

 	$output['data'][] = array( 		
 		// image
 		$productImage,
 		// product name
 		htmlspecialchars((string)$row[1], ENT_QUOTES, 'UTF-8'), 
		// barcode
		htmlspecialchars((string)$row[2], ENT_QUOTES, 'UTF-8'),
 		// rate
 		$row[7],
 		// quantity 
 		$row[6], 		 	
 		// brand
 		htmlspecialchars((string)$brand, ENT_QUOTES, 'UTF-8'),
 		// category 		
 		htmlspecialchars((string)$category, ENT_QUOTES, 'UTF-8'),
 		// active
 		$active,
 		// button
 		$button 		
 		); 	
 } // /while 

}// if num_rows

$connect->close();

echo json_encode($output);
