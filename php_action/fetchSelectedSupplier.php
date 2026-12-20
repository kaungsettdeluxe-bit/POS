<?php
require_once __DIR__ . '/core.php';
header('Content-Type: application/json; charset=utf-8');
$id=filter_var(isset($_POST['supplierId'])?$_POST['supplierId']:null,FILTER_VALIDATE_INT,array('options'=>array('min_range'=>1)));
$row=null;
if($id){$stmt=$connect->prepare('SELECT supplier_id,supplier_name,supplier_active,supplier_status FROM suppliers WHERE supplier_id=?');if($stmt){$stmt->bind_param('i',$id);$stmt->execute();$stmt->bind_result($supplierId,$supplierName,$supplierActive,$supplierStatus);if($stmt->fetch())$row=array('supplier_id'=>$supplierId,'supplier_name'=>$supplierName,'supplier_active'=>$supplierActive,'supplier_status'=>$supplierStatus);$stmt->close();}}
echo json_encode($row);
?>