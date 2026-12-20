<?php
require_once __DIR__ . '/core.php';
header('Content-Type: application/json; charset=utf-8');
$id=filter_var(isset($_POST['brandId'])?$_POST['brandId']:null,FILTER_VALIDATE_INT,array('options'=>array('min_range'=>1)));
$row=null;
if($id){$stmt=$connect->prepare('SELECT brand_id,brand_name,brand_active,brand_status FROM brands WHERE brand_id=?');if($stmt){$stmt->bind_param('i',$id);$stmt->execute();$stmt->bind_result($brandId,$brandName,$brandActive,$brandStatus);if($stmt->fetch())$row=array('brand_id'=>$brandId,'brand_name'=>$brandName,'brand_active'=>$brandActive,'brand_status'=>$brandStatus);$stmt->close();}}
echo json_encode($row);
?>