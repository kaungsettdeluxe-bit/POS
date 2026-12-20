<?php
require_once __DIR__ . '/core.php';
header('Content-Type: application/json; charset=utf-8');
$id=filter_var(isset($_POST['categoriesId'])?$_POST['categoriesId']:null,FILTER_VALIDATE_INT,array('options'=>array('min_range'=>1)));
$row=null;
if($id){$stmt=$connect->prepare('SELECT categories_id,categories_name,categories_active,categories_status FROM categories WHERE categories_id=?');if($stmt){$stmt->bind_param('i',$id);$stmt->execute();$stmt->bind_result($categoryId,$categoryName,$categoryActive,$categoryStatus);if($stmt->fetch())$row=array('categories_id'=>$categoryId,'categories_name'=>$categoryName,'categories_active'=>$categoryActive,'categories_status'=>$categoryStatus);$stmt->close();}}
echo json_encode($row);
?>