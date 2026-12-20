<?php
require_once __DIR__ . '/core.php';
header('Content-Type: application/json; charset=utf-8');
$id=filter_var(isset($_POST['purchaseId'])?$_POST['purchaseId']:null,FILTER_VALIDATE_INT,array('options'=>array('min_range'=>1)));
$valid=array('purchase'=>array(),'purchase_item'=>array());
if($id){
 $stmt=$connect->prepare('SELECT purchase_id,purchase_date,supplier_id,sub_total,total_amount,discount,grand_total,paid,due,payment_type,payment_status FROM purchase_orders WHERE purchase_id=? AND purchase_status=1');
 if($stmt){$stmt->bind_param('i',$id);$stmt->execute();$stmt->bind_result($purchaseId,$purchaseDate,$supplierId,$subTotal,$totalAmount,$discount,$grandTotal,$paid,$due,$paymentType,$paymentStatus);if($stmt->fetch())$valid['purchase']=array($purchaseId,$purchaseDate,$supplierId,$subTotal,$totalAmount,$discount,$grandTotal,$paid,$due,$paymentType,$paymentStatus);$stmt->close();}
}
echo json_encode($valid);
?>