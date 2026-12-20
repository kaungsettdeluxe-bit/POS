<?php
require_once __DIR__ . '/core.php';
pos_require_admin();
require_once __DIR__ . '/inventory_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { pos_reply(false, 'POST required.'); exit; }
try {
    $purchaseId = filter_var(isset($_POST['purchaseId']) ? $_POST['purchaseId'] : null, FILTER_VALIDATE_INT, array('options'=>array('min_range'=>1)));
    if (!$purchaseId) throw new Exception('Invalid purchase ID.');
    $purchaseDate = pos_date(isset($_POST['purchaseDate']) ? $_POST['purchaseDate'] : '', 'purchase date');
    $supplierId = filter_var(isset($_POST['supplierId']) ? $_POST['supplierId'] : null, FILTER_VALIDATE_INT, array('options'=>array('min_range'=>1)));
    if (!$supplierId) throw new Exception('Select a valid supplier.');
    $lines = pos_lines_from_post();
    $subTotal=pos_header_number('subTotalValue'); $totalAmount=pos_header_number('totalAmountValue');
    $discount=pos_header_number('discount'); $grandTotal=pos_header_number('grandTotalValue');
    $paid=pos_header_number('paid'); $due=pos_header_number('dueValue');
    $paymentType=filter_var(isset($_POST['paymentType'])?$_POST['paymentType']:null,FILTER_VALIDATE_INT);
    $paymentStatus=filter_var(isset($_POST['paymentStatus'])?$_POST['paymentStatus']:null,FILTER_VALIDATE_INT);
    if (!in_array($paymentType, array(1, 2, 3), true) || !in_array($paymentStatus, array(1, 2, 3), true)) throw new Exception('Invalid payment details.');
    $lineSum=0; foreach($lines as $line) $lineSum += $line['total'];
    if (abs($lineSum-$subTotal)>0.02 || abs(($paid+$due)-$grandTotal)>0.02) throw new Exception('Purchase totals are inconsistent.');

    if (!$connect->begin_transaction()) throw new Exception('Could not start database transaction.');
    $lock=$connect->prepare('SELECT purchase_status FROM purchase_orders WHERE purchase_id=? FOR UPDATE');
    if(!$lock) throw new Exception('Could not prepare purchase lookup.');
    $lock->bind_param('i',$purchaseId);
    if(!$lock->execute()){ $lock->close(); throw new Exception('Could not read purchase.'); }
    $lock->bind_result($status);
    if(!$lock->fetch() || (int)$status!==1){$lock->close();throw new Exception('Purchase not found or already removed.');}
    $lock->close();

    $old=$connect->prepare('SELECT product_id, quantity FROM purchase_order_item WHERE purchase_id=? AND purchase_item_status=1 FOR UPDATE');
    if(!$old) throw new Exception('Could not prepare previous purchase item lookup.');
    $old->bind_param('i',$purchaseId); $old->execute(); $old->bind_result($oldProductId,$oldQuantity);
    $oldLines=array(); while($old->fetch()) $oldLines[]=array((int)$oldProductId,(float)$oldQuantity);
    $old->close();
    foreach($oldLines as $oldLine) {
        pos_change_stock($connect,$oldLine[0],-$oldLine[1],'OUT','Reverse before editing purchase #'.$purchaseId,'purchase',$purchaseId,(int)$_SESSION['userId']);
    }

    $delete=$connect->prepare('DELETE FROM purchase_order_item WHERE purchase_id=?');
    if(!$delete) throw new Exception('Could not prepare old purchase item removal.');
    $delete->bind_param('i',$purchaseId);
    if(!$delete->execute()){$delete->close();throw new Exception('Could not replace old purchase items.');}
    $delete->close();

    $update=$connect->prepare('UPDATE purchase_orders SET purchase_date=?, supplier_id=?, sub_total=?, total_amount=?, discount=?, grand_total=?, paid=?, due=?, payment_type=?, payment_status=?, purchase_status=1, user_id=? WHERE purchase_id=?');
    if(!$update) throw new Exception('Could not prepare purchase update.');
    $values=array_map(function($v){return number_format($v,2,'.','');},array($subTotal,$totalAmount,$discount,$grandTotal,$paid,$due));
    $userId=(int)$_SESSION['userId'];
    $update->bind_param('sissssssiiii',$purchaseDate,$supplierId,$values[0],$values[1],$values[2],$values[3],$values[4],$values[5],$paymentType,$paymentStatus,$userId,$purchaseId);
    if(!$update->execute()){$update->close();throw new Exception('Could not update purchase.');}
    $update->close();

    $itemStmt=$connect->prepare('INSERT INTO purchase_order_item (purchase_id, product_id, quantity, rate, total, purchase_item_status) VALUES (?, ?, ?, ?, ?, 1)');
    if(!$itemStmt) throw new Exception('Could not prepare replacement purchase items.');
    foreach($lines as $line) {
        pos_change_stock($connect,$line['product_id'],$line['quantity'],'IN','Edited purchase #'.$purchaseId,'purchase',$purchaseId,$userId);
        $qty=(string)$line['quantity'];$rate=(string)$line['rate'];$total=(string)$line['total'];
        $itemStmt->bind_param('iisss',$purchaseId,$line['product_id'],$qty,$rate,$total);
        if(!$itemStmt->execute()) throw new Exception('Could not save replacement purchase item.');
    }
    $itemStmt->close();
    if (!$connect->commit()) throw new Exception('Could not commit database transaction.');
    pos_reply(true,'Successfully Updated');
} catch(Exception $e) {
    $connect->rollback();
    error_log('POS editPurchase failed: '.$e->getMessage());
    pos_reply(false,$e->getMessage());
}
?>