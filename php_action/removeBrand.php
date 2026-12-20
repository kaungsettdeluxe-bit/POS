<?php
require_once __DIR__ . '/core.php';pos_require_admin();
header('Content-Type: application/json; charset=utf-8');
$id=filter_var(isset($_POST['brandId'])?$_POST['brandId']:null,FILTER_VALIDATE_INT,array('options'=>array('min_range'=>1}));
if(!$id){echo json_encode(array('success'=>false,'messages'=>'Invalid brand ID.'));exit;}
$s=$connect->prepare('UPDATE brands SET brand_status=2 WHERE brand_id=?');if(!$s){echo json_encode(array('success'=>false,'messages'=>'Could not remove brand.'));exit;}
$s->bind_param('i',$id);$ok=$s->execute();$s->close();echo json_encode(array('success'=>$ok,'messages'=>$ok?'Successfully Removed':'Could not remove brand.'));
?>