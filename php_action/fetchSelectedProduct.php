<?php
require_once __DIR__ . '/core.php';
header('Content-Type: application/json; charset=utf-8');
$id=filter_var(isset($_POST['productId'])?$_POST['productId']:null,FILTER_VALIDATE_INT,array('options'=>array('min_range'=>1}));
$row=null;
if($id){$stmt=$connect->prepare('SELECT product_id, product_name, barcode, product_image, brand_id, categories_id, quantity, rate, active, status FROM product WHERE product_id=?');if($stmt){$stmt->bind_param('i',$id);$stmt->execute();$res=$stmt->get_result();if($res)$row=$res->fetch_assoc();$stmt->close();}}
echo json_encode($row);
?>