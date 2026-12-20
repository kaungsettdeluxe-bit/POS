<?php
require_once __DIR__ . '/core.php';
header('Content-Type: application/json; charset=utf-8');
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);echo json_encode(array('success'=>false,'messages'=>'POST required.'));exit;}
$orderId=filter_var(isset($_POST['orderId'])?$_POST['orderId']:null,FILTER_VALIDATE_INT,array('options'=>array('min_range'=>1)));
$amount=isset($_POST['payAmount'])&&is_numeric($_POST['payAmount'])?(float)$_POST['payAmount']:-1;
$paymentType=filter_var(isset($_POST['paymentType'])?$_POST['paymentType']:null,FILTER_VALIDATE_INT);
if(!$orderId||$amount<=0||$amount>999999999||!in_array($paymentType,array(1,2,3),true)){echo json_encode(array('success'=>false,'messages'=>'Invalid payment details.'));exit;}
try{
 if (!$connect->begin_transaction()) throw new Exception('Could not start database transaction.');
 $stmt=$connect->prepare('SELECT grand_total, paid FROM orders WHERE order_id=? AND order_status=1 FOR UPDATE');
 if(!$stmt)throw new Exception('Could not prepare payment lookup.');
 $stmt->bind_param('i',$orderId);$stmt->execute();$stmt->bind_result($grandRaw,$paidRaw);
 if(!$stmt->fetch()){$stmt->close();throw new Exception('Order not found.');}$stmt->close();
 if(!is_numeric($grandRaw)||!is_numeric($paidRaw))throw new Exception('Order payment values are invalid.');
 $grand=(float)$grandRaw;$paid=(float)$paidRaw;
 if($amount>$grand-$paid+0.00001)throw new Exception('Payment exceeds the outstanding balance.');
 $newPaid=$paid+$amount;$due=max(0,$grand-$newPaid);$status=$due<0.005?1:($newPaid>0?2:3);
 $paidText=number_format($newPaid,2,'.','');$dueText=number_format($due,2,'.','');
 $update=$connect->prepare('UPDATE orders SET paid=?, due=?, payment_type=?, payment_status=? WHERE order_id=?');
 if(!$update)throw new Exception('Could not prepare payment update.');
 $update->bind_param('ssiii',$paidText,$dueText,$paymentType,$status,$orderId);
 if(!$update->execute()){$update->close();throw new Exception('Could not update payment.');}$update->close();
 if (!$connect->commit()) throw new Exception('Could not commit database transaction.');echo json_encode(array('success'=>true,'messages'=>'Successfully Updated'));
}catch(Exception $e){$connect->rollback();error_log('POS editPayment failed: '.$e->getMessage());echo json_encode(array('success'=>false,'messages'=>$e->getMessage()));}
?>