<?php
require_once __DIR__ . '/core.php';
header('Content-Type: application/json; charset=utf-8');
if((int)$_SESSION['userId']!==1){http_response_code(403);echo json_encode(array('success'=>false,'messages'=>'Administrator access required.'));exit;}
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);echo json_encode(array('success'=>false,'messages'=>'POST required.'));exit;}
$userId=filter_var(isset($_POST['userid'])?$_POST['userid']:null,FILTER_VALIDATE_INT,array('options'=>array('min_range'=>1}));
if(!$userId||(int)$userId===1){echo json_encode(array('success'=>false,'messages'=>'Invalid user or the primary administrator cannot be deleted.'));exit;}
$stmt=$connect->prepare('DELETE FROM users WHERE user_id=?');
if(!$stmt){echo json_encode(array('success'=>false,'messages'=>'Could not remove user.'));exit;}
$stmt->bind_param('i',$userId);$ok=$stmt->execute();$affected=$stmt->affected_rows;$stmt->close();
echo json_encode(array('success'=>$ok&&$affected>0,'messages'=>$ok&&$affected>0?'Successfully Removed':'User not found or could not be removed.'));
?>