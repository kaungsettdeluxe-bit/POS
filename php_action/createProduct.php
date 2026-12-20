<?php
require_once __DIR__ . '/core.php';
pos_require_admin();
require_once __DIR__ . '/inventory_helpers.php';
header('Content-Type: application/json; charset=utf-8');
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);pos_reply(false,'POST required.');exit;}
$uploadedPath=null;
try{
 $name=trim(isset($_POST['productName'])?$_POST['productName']:'');
 $barcode=trim(isset($_POST['barcode'])?$_POST['barcode']:'');
 $brand=filter_var(isset($_POST['brandName'])?$_POST['brandName']:null,FILTER_VALIDATE_INT,array('options'=>array('min_range'=>1)));
 $category=filter_var(isset($_POST['categoryName'])?$_POST['categoryName']:null,FILTER_VALIDATE_INT,array('options'=>array('min_range'=>1)));
 $status=filter_var(isset($_POST['productStatus'])?$_POST['productStatus']:null,FILTER_VALIDATE_INT);
 $quantity=pos_number(isset($_POST['quantity'])?$_POST['quantity']:null,'quantity',0);
 $rate=pos_number(isset($_POST['rate'])?$_POST['rate']:null,'rate',0);
 if($name===''||strlen($name)>255||strlen($barcode)>255||!$brand||!$category||($status!==1&&$status!==2))throw new Exception('Invalid product details.');
 if(!isset($_FILES['productImage'])||$_FILES['productImage']['error']!==UPLOAD_ERR_OK)throw new Exception('A product image is required.');
 if($_FILES['productImage']['size']>5*1024*1024)throw new Exception('Product image must be 5 MB or smaller.');
 $finfo=new finfo(FILEINFO_MIME_TYPE);$mime=$finfo->file($_FILES['productImage']['tmp_name']);
 $extensions=array('image/jpeg'=>'jpg','image/png'=>'png','image/gif'=>'gif');
 if(!isset($extensions[$mime])||!getimagesize($_FILES['productImage']['tmp_name']))throw new Exception('Only valid JPG, PNG or GIF images are allowed.');
 $dir=__DIR__.'/../assests/images/stock';
 if(!is_dir($dir)||!is_writable($dir))throw new Exception('Product image directory is not writable.');
 $fileName=bin2hex(random_bytes(16)).'.'.$extensions[$mime];
 $absolute=$dir.'/'.$fileName;$uploadedPath='../assests/images/stock/'.$fileName;
 if(!move_uploaded_file($_FILES['productImage']['tmp_name'],$absolute))throw new Exception('Could not save product image.');

 if (!$connect->begin_transaction()) throw new Exception('Could not start database transaction.');
 $stmt=$connect->prepare('INSERT INTO product (product_name, barcode, product_image, brand_id, categories_id, quantity, rate, active, status) VALUES (?,?,?,?,?,?,?,?,1)');
 if(!$stmt)throw new Exception('Could not prepare product creation.');
 $qty='0';$rateText=(string)$rate;
 $stmt->bind_param('sssiissi',$name,$barcode,$uploadedPath,$brand,$category,$qty,$rateText,$status);
 if(!$stmt->execute()){$stmt->close();throw new Exception('Could not save product.');}
 $productId=$connect->insert_id;$stmt->close();
 if($quantity>0)pos_change_stock($connect,$productId,$quantity,'IN','Initial Stock','product_create',$productId,(int)$_SESSION['userId']);
 if (!$connect->commit()) throw new Exception('Could not commit database transaction.');pos_reply(true,'Successfully Added','product_id',$productId);
}catch(Exception $e){$connect->rollback();if($uploadedPath&&is_file(__DIR__.'/'.$uploadedPath))@unlink(__DIR__.'/'.$uploadedPath);error_log('POS createProduct failed: '.$e->getMessage());pos_reply(false,$e->getMessage());}
?>