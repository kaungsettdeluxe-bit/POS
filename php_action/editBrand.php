<?php
require_once __DIR__ . '/core.php';pos_require_admin();
header('Content-Type: application/json; charset=utf-8');
$name=trim(isset($_POST['editBrandName'])?$_POST['editBrandName']:'');$active=filter_var(isset($_POST['editBrandStatus'])?$_POST['editBrandStatus']:null,FILTER_VALIDATE_INT);$id=filter_var(isset($_POST['brandId'])?$_POST['brandId']:null,FILTER_VALIDATE_INT,array('options'=>array('min_range'=>1}));
if($name===''||strlen($name)>255||($active!==0&&$active!==1)||!$id){echo json_encode(array('success'=>false,'messages'=>'Invalid brand details.'));exit;}
$s=$connect->prepare('UPDATE brands SET brand_name=?,brand_active=? WHERE brand_id=?');
if(!$s){echo json_encode(array('success'=>false,'messages'=>'Could not update brand.'));exit;}
$s->bind_param('sii',$name,$active,$id);$ok=$s->execute();$s->close();echo json_encode(array('success'=>$ok,'messages'=>$ok?'Successfully Updated':'Could not update brand.'));
?>