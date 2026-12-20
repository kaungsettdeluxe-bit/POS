<?php
require_once __DIR__ . '/core.php';
header('Content-Type: application/json; charset=utf-8');
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);echo json_encode(array('success'=>false,'messages'=>'POST required.'));exit;}
$username=trim(isset($_POST['username'])?$_POST['username']:'');
if($username===''||strlen($username)>255){echo json_encode(array('success'=>false,'messages'=>'Enter a valid username.'));exit;}
$userId=(int)$_SESSION['userId'];
$stmt=$connect->prepare('UPDATE users SET username=? WHERE user_id=?');
if(!$stmt){echo json_encode(array('success'=>false,'messages'=>'Could not update username.'));exit;}
$stmt->bind_param('si',$username,$userId);$ok=$stmt->execute();$stmt->close();
echo json_encode(array('success'=>$ok,'messages'=>$ok?'Successfully Updated':'Username could not be updated.'));
?>