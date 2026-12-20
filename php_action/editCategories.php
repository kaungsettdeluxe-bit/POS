<?php
require_once __DIR__ . '/core.php';pos_require_admin();
header('Content-Type: application/json; charset=utf-8');
$name=trim(isset($_POST['editCategoriesName'])?$_POST['editCategoriesName']:'');$active=filter_var(isset($_POST['editCategoriesStatus'])?$_POST['editCategoriesStatus']:null,FILTER_VALIDATE_INT);$id=filter_var(isset($_POST['editCategoriesId'])?$_POST['editCategoriesId']:null,FILTER_VALIDATE_INT,array('options'=>array('min_range'=>1)));
if($name===''||strlen($name)>255||($active!==0&&$active!==1)||!$id){echo json_encode(array('success'=>false,'messages'=>'Invalid category details.'));exit;}
$s=$connect->prepare('UPDATE categories SET categories_name=?,categories_active=? WHERE categories_id=?');if(!$s){echo json_encode(array('success'=>false,'messages'=>'Could not update category.'));exit;}
$s->bind_param('sii',$name,$active,$id);$ok=$s->execute();$s->close();echo json_encode(array('success'=>$ok,'messages'=>$ok?'Successfully Updated':'Could not update category.'));
?>