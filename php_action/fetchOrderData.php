<?php
require_once __DIR__ . '/core.php';
header('Content-Type: application/json; charset=utf-8');
$orderId=filter_var(isset($_POST['orderId'])?$_POST['orderId']:null,FILTER_VALIDATE_INT,array('options'=>array('min_range'=>1}));
$out=array('order'=>array(),'order_item'=>array());
if(!$orderId){echo json_encode($out);exit;}
$stmt=$connect->prepare('SELECT order_id, order_date, client_name, client_contact, sub_total, vat, total_amount, discount, grand_total, paid, due, payment_type, payment_status FROM orders WHERE order_id=? AND order_status=1');
if($stmt){$stmt->bind_param('i',$orderId);$stmt->execute();$res=$stmt->get_result();if($res&&$res->num_rows)$out['order']=$res->fetch_row();$stmt->close();}
echo json_encode($out);
?>