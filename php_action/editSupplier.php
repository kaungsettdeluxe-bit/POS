<?php
require_once __DIR__ . '/core.php';pos_require_admin();
header('Content-Type: application/json; charset=utf-8');
$name=trim(isset($_POST['editSupplierName'])?$_POST['editSupplierName']:'');$active=filter_var(isset($_POST['editSupplierStatus'])?$_POST['editSupplierStatus']:null,FILTER_VALIDATE_INT);$id=filter_var(isset($_POST['supplierId'])?$_POST['supplierId']:null,FILTER_VALIDATE_INT,array('options'=>array('min_range'=>1)));
if($name===''||strlen($name)>255||($active!==0&&$active!==1)||!$id){echo json_encode(array('success'=>false,'messages'=>'Invalid supplier details.'));exit;}
$s=$connect->prepare('UPDATE suppliers SET supplier_name=?,supplier_active=? WHERE supplier_id=?');if(!$s){echo json_encode(array('success'=>false,'messages'=>'Could not update supplier.'));exit;}
$s->bind_param('sii',$name,$active,$id);$ok=$s->execute();$s->close();echo json_encode(array('success'=>$ok,'messages'=>$ok?'Successfully Updated':'Could not update supplier.'));
?>