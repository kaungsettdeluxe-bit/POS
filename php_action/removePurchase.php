<?php
require_once __DIR__ . '/core.php';
pos_require_admin();
require_once __DIR__ . '/inventory_helpers.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { pos_reply(false, 'POST required.'); exit; }
try {
    $purchaseId=filter_var(isset($_POST['purchaseId'])?$_POST['purchaseId']:null,FILTER_VALIDATE_INT,array('options'=>array('min_range'=>1)));
    if(!$purchaseId) throw new Exception('Invalid purchase ID.');
    if (!$connect->begin_transaction()) throw new Exception('Could not start database transaction.');
    $lock=$connect->prepare('SELECT purchase_status FROM purchase_orders WHERE purchase_id=? FOR UPDATE');
    if(!$lock) throw new Exception('Could not prepare purchase lookup.');
    $lock->bind_param('i',$purchaseId);$lock->execute();$lock->bind_result($status);
    if(!$lock->fetch()||(int)$status!==1){$lock->close();throw new Exception('Purchase not found or already removed.');}
    $lock->close();
    $items=$connect->prepare('SELECT product_id, quantity FROM purchase_order_item WHERE purchase_id=? AND purchase_item_status=1 FOR UPDATE');
    if(!$items) throw new Exception('Could not prepare purchase item lookup.');
    $items->bind_param('i',$purchaseId);$items->execute();$items->bind_result($productId,$quantity);
    $rows=array();while($items->fetch())$rows[]=array((int)$productId,(float)$quantity);$items->close();
    foreach($rows as $row) pos_change_stock($connect,$row[0],-$row[1],'OUT','Cancelled purchase #'.$purchaseId,'purchase',$purchaseId,(int)$_SESSION['userId']);
    $update=$connect->prepare('UPDATE purchase_orders SET purchase_status=2 WHERE purchase_id=?');
    if(!$update) throw new Exception('Could not prepare purchase cancellation.');
    $update->bind_param('i',$purchaseId);if(!$update->execute()){$update->close();throw new Exception('Could not cancel purchase.');}$update->close();
    $updateItems=$connect->prepare('UPDATE purchase_order_item SET purchase_item_status=2 WHERE purchase_id=?');
    if(!$updateItems) throw new Exception('Could not prepare purchase item cancellation.');
    $updateItems->bind_param('i',$purchaseId);if(!$updateItems->execute()){$updateItems->close();throw new Exception('Could not cancel purchase items.');}$updateItems->close();
    if (!$connect->commit()) throw new Exception('Could not commit database transaction.');pos_reply(true,'Successfully Removed');
} catch(Exception $e){$connect->rollback();error_log('POS removePurchase failed: '.$e->getMessage());pos_reply(false,$e->getMessage());}
?>