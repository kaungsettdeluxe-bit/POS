<?php
require_once __DIR__ . '/core.php';pos_require_admin();
header('Content-Type: application/json; charset=utf-8');
$id=filter_var(isset($_POST['supplierId'])?$_POST['supplierId']:null,FILTER_VALIDATE_INT,array('options'=>array('min_range'=>1)));
if(!$id){echo json_encode(array('success'=>false,'messages'=>'Invalid supplier ID.'));exit;}
$s=$connect->prepare('UPDATE suppliers SET supplier_status=2 WHERE supplier_id=?');if(!$s){echo json_encode(array('success'=>false,'messages'=>'Could not remove supplier.'));exit;}
$s->bind_param('i',$id);$ok=$s->execute();$s->close();echo json_encode(array('success'=>$ok,'messages'=>$ok?'Successfully Removed':'Could not remove supplier.'));
?>