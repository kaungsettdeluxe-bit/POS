<?php
require_once __DIR__ . '/core.php';
require_once __DIR__ . '/inventory_helpers.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { pos_reply(false, 'POST required.'); exit; }
try {
    $orderId=filter_var(isset($_POST['orderId'])?$_POST['orderId']:null,FILTER_VALIDATE_INT,array('options'=>array('min_range'=>1)));
    if(!$orderId) throw new Exception('Invalid order ID.');
    if (!$connect->begin_transaction()) throw new Exception('Could not start database transaction.');
    $lock=$connect->prepare('SELECT order_status FROM orders WHERE order_id=? FOR UPDATE');
    if(!$lock) throw new Exception('Could not prepare order lookup.');
    $lock->bind_param('i',$orderId);$lock->execute();$lock->bind_result($status);
    if(!$lock->fetch()||(int)$status!==1){$lock->close();throw new Exception('Order not found or already removed.');}
    $lock->close();
    $items=$connect->prepare('SELECT product_id, quantity FROM order_item WHERE order_id=? AND order_item_status=1 FOR UPDATE');
    if(!$items) throw new Exception('Could not prepare order item lookup.');
    $items->bind_param('i',$orderId);$items->execute();$items->bind_result($productId,$quantity);
    $rows=array();while($items->fetch())$rows[]=array((int)$productId,(float)$quantity);$items->close();
    foreach($rows as $row) pos_change_stock($connect,$row[0],$row[1],'IN','Cancelled order #'.$orderId,'order',$orderId,(int)$_SESSION['userId']);
    $update=$connect->prepare('UPDATE orders SET order_status=2 WHERE order_id=?');
    if(!$update) throw new Exception('Could not prepare order cancellation.');
    $update->bind_param('i',$orderId);if(!$update->execute()){$update->close();throw new Exception('Could not cancel order.');}$update->close();
    $updateItems=$connect->prepare('UPDATE order_item SET order_item_status=2 WHERE order_id=?');
    if(!$updateItems) throw new Exception('Could not prepare item cancellation.');
    $updateItems->bind_param('i',$orderId);if(!$updateItems->execute()){$updateItems->close();throw new Exception('Could not cancel order items.');}$updateItems->close();
    if (!$connect->commit()) throw new Exception('Could not commit database transaction.');pos_reply(true,'Successfully Removed');
} catch(Exception $e){$connect->rollback();error_log('POS removeOrder failed: '.$e->getMessage());pos_reply(false,$e->getMessage());}
?>