<?php
require_once __DIR__ . '/core.php';
header('Content-Type: application/json; charset=utf-8');
$barcode=trim(isset($_POST['barcode'])?$_POST['barcode']:'');
if($barcode===''||strlen($barcode)>255){echo json_encode(null);exit;}
$stmt=$connect->prepare('SELECT product_id, product_name, barcode, rate, quantity FROM product WHERE barcode=? AND status=1 AND active=1 LIMIT 1');
if(!$stmt){echo json_encode(null);exit;}
$stmt->bind_param('s',$barcode);$stmt->execute();$result=$stmt->get_result();
$row=$result?$result->fetch_assoc():null;$stmt->close();
echo json_encode($row ? array_values($row) : null);
?>