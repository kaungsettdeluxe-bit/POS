<?php
require_once __DIR__ . '/core.php';
header('Content-Type: application/json; charset=utf-8');
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);echo json_encode(array('success'=>false,'messages'=>'POST required.'));exit;}
$current=isset($_POST['password'])?$_POST['password']:'';
$new=isset($_POST['npassword'])?$_POST['npassword']:'';
$confirm=isset($_POST['cpassword'])?$_POST['cpassword']:'';
$userId=(int)$_SESSION['userId'];
if(strlen($new)<10||strlen($new)>72){echo json_encode(array('success'=>false,'messages'=>'New password must contain between 10 and 72 characters.'));exit;}
if(!hash_equals($new,$confirm)){echo json_encode(array('success'=>false,'messages'=>'New password confirmation does not match.'));exit;}
$stmt=$connect->prepare('SELECT password FROM users WHERE user_id=? LIMIT 1');
if(!$stmt){echo json_encode(array('success'=>false,'messages'=>'Could not verify current password.'));exit;}
$stmt->bind_param('i',$userId);$stmt->execute();$stmt->bind_result($stored);$found=$stmt->fetch();$stmt->close();
$verified=false;
if($found){
 if(password_verify($current,(string)$stored)) $verified=true;
 elseif(preg_match('/^[a-f0-9]{32}$/i',(string)$stored)&&hash_equals(strtolower((string)$stored),md5($current))) $verified=true;
}
if(!$verified){echo json_encode(array('success'=>false,'messages'=>'Current password is incorrect.'));exit;}
$hash=password_hash($new,PASSWORD_DEFAULT);
$update=$connect->prepare('UPDATE users SET password=? WHERE user_id=?');
if(!$update){echo json_encode(array('success'=>false,'messages'=>'Could not update password.'));exit;}
$update->bind_param('si',$hash,$userId);$ok=$update->execute();$update->close();
echo json_encode(array('success'=>$ok,'messages'=>$ok?'Successfully Updated':'Error while updating the password.'));
?>