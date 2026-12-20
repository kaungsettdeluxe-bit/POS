<?php
require_once __DIR__ . '/core.php';pos_require_admin();
header('Content-Type: application/json; charset=utf-8');
$name=trim(isset($_POST['supplierName'])?$_POST['supplierName']:'');$active=filter_var(isset($_POST['supplierStatus'])?$_POST['supplierStatus']:null,FILTER_VALIDATE_INT);
if($name===''||strlen($name)>255||($active!==0&&$active!==1)){echo json_encode(array('success'=>false,'messages'=>'Invalid supplier details.'));exit;}
$s=$connect->prepare('INSERT INTO suppliers (supplier_name,supplier_active,supplier_status) VALUES (?,?,1)');if(!$s){echo json_encode(array('success'=>false,'messages'=>'Could not create supplier.'));exit;}
$s->bind_param('si',$name,$active);$ok=$s->execute();$s->close();echo json_encode(array('success'=>$ok,'messages'=>$ok?'Successfully Added':'Could not create supplier.'));
?>