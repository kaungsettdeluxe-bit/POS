<?php
require_once __DIR__ . '/core.php';
pos_require_admin();
require_once __DIR__ . '/inventory_helpers.php';
header('Content-Type: application/json; charset=utf-8');
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);pos_reply(false,'POST required.');exit;}
try{
 $id=filter_var(isset($_POST['productId'])?$_POST['productId']:null,FILTER_VALIDATE_INT,array('options'=>array('min_range'=>1)));
 $name=trim(isset($_POST['editProductName'])?$_POST['editProductName']:'');
 $barcode=trim(isset($_POST['editBarcode'])?$_POST['editBarcode']:'');
 $brand=filter_var(isset($_POST['editBrandName'])?$_POST['editBrandName']:null,FILTER_VALIDATE_INT,array('options'=>array('min_range'=>1)));
 $category=filter_var(isset($_POST['editCategoryName'])?$_POST['editCategoryName']:null,FILTER_VALIDATE_INT,array('options'=>array('min_range'=>1)));
 $status=filter_var(isset($_POST['editProductStatus'])?$_POST['editProductStatus']:null,FILTER_VALIDATE_INT);
 $quantity=pos_number(isset($_POST['editQuantity'])?$_POST['editQuantity']:null,'quantity',0);
 $rate=pos_number(isset($_POST['editRate'])?$_POST['editRate']:null,'rate',0);
 if(!$id||$name===''||strlen($name)>255||strlen($barcode)>255||!$brand||!$category||($status!==1&&$status!==2))throw new Exception('Invalid product details.');
 if (!$connect->begin_transaction()) throw new Exception('Could not start database transaction.');
 $lock=$connect->prepare('SELECT quantity FROM product WHERE product_id=? FOR UPDATE');
 if(!$lock)throw new Exception('Could not prepare product lookup.');
 $lock->bind_param('i',$id);$lock->execute();$lock->bind_result($oldRaw);
 if(!$lock->fetch()){$lock->close();throw new Exception('Product not found.');}$lock->close();
 if(!is_numeric($oldRaw))throw new Exception('Existing product quantity is invalid.');
 $old=(float)$oldRaw;$new=(float)$quantity;
 $stmt=$connect->prepare('UPDATE product SET product_name=?, barcode=?, brand_id=?, categories_id=?, rate=?, active=?, status=1 WHERE product_id=?');
 if(!$stmt)throw new Exception('Could not prepare product update.');
 $rateText=(string)$rate;
 $stmt->bind_param('ssiisii',$name,$barcode,$brand,$category,$rateText,$status,$id);
 if(!$stmt->execute()){$stmt->close();throw new Exception('Could not update product.');}$stmt->close();
 $diff=$new-$old;
 if(abs($diff)>0.000001)pos_change_stock($connect,$id,$diff,'ADJUSTMENT','Manual Adjustment','adjustment',null,(int)$_SESSION['userId']);
 if (!$connect->commit()) throw new Exception('Could not commit database transaction.');pos_reply(true,'Successfully Updated');
}catch(Exception $e){$connect->rollback();error_log('POS editProduct failed: '.$e->getMessage());pos_reply(false,$e->getMessage());}
?>