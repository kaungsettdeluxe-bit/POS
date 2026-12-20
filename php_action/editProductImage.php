<?php
require_once __DIR__ . '/core.php';
pos_require_admin();
header('Content-Type: application/json; charset=utf-8');
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);echo json_encode(array('success'=>false,'messages'=>'POST required.'));exit;}
$id=filter_var(isset($_POST['productId'])?$_POST['productId']:null,FILTER_VALIDATE_INT,array('options'=>array('min_range'=>1)));
if(!$id||!isset($_FILES['editProductImage'])||$_FILES['editProductImage']['error']!==UPLOAD_ERR_OK){echo json_encode(array('success'=>false,'messages'=>'Invalid product or image upload.'));exit;}
if($_FILES['editProductImage']['size']>5*1024*1024){echo json_encode(array('success'=>false,'messages'=>'Image must be 5 MB or smaller.'));exit;}
$finfo=new finfo(FILEINFO_MIME_TYPE);$mime=$finfo->file($_FILES['editProductImage']['tmp_name']);
$extensions=array('image/jpeg'=>'jpg','image/png'=>'png','image/gif'=>'gif');
if(!isset($extensions[$mime])||!getimagesize($_FILES['editProductImage']['tmp_name'])){echo json_encode(array('success'=>false,'messages'=>'Only valid JPG, PNG or GIF images are allowed.'));exit;}
$dir=__DIR__.'/../assests/images/stock';
if(!is_dir($dir)||!is_writable($dir)){echo json_encode(array('success'=>false,'messages'=>'Image directory is not writable.'));exit;}
$fileName=bin2hex(random_bytes(16)).'.'.$extensions[$mime];$absolute=$dir.'/'.$fileName;$stored='../assests/images/stock/'.$fileName;
if(!move_uploaded_file($_FILES['editProductImage']['tmp_name'],$absolute)){echo json_encode(array('success'=>false,'messages'=>'Could not save image.'));exit;}
$stmt=$connect->prepare('UPDATE product SET product_image=? WHERE product_id=?');
if(!$stmt){@unlink($absolute);echo json_encode(array('success'=>false,'messages'=>'Could not update image.'));exit;}
$stmt->bind_param('si',$stored,$id);$ok=$stmt->execute();$affected=$stmt->affected_rows;$stmt->close();
if(!$ok||$affected!==1){@unlink($absolute);echo json_encode(array('success'=>false,'messages'=>'Could not update image.'));exit;}
echo json_encode(array('success'=>true,'messages'=>'Successfully Updated'));
?>