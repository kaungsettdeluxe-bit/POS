<?php
require_once __DIR__ . '/core.php';
pos_require_admin();
header('Content-Type: application/json; charset=utf-8');
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);echo json_encode(array('success'=>false,'messages'=>'POST required.'));exit;}
$userId=filter_var(isset($_POST['userid'])?$_POST['userid']:null,FILTER_VALIDATE_INT,array('options'=>array('min_range'=>1)));
$username=trim(isset($_POST['edituserName'])?$_POST['edituserName']:'');
$password=isset($_POST['editPassword'])?$_POST['editPassword']:'';
if(!$userId||$username===''||strlen($username)>255){echo json_encode(array('success'=>false,'messages'=>'Invalid user details.'));exit;}
if($password!==''){
 if(strlen($password)<10||strlen($password)>72){echo json_encode(array('success'=>false,'messages'=>'Password must contain 10 to 72 characters.'));exit;}
 $hash=password_hash($password,PASSWORD_DEFAULT);
 $stmt=$connect->prepare('UPDATE users SET username=?, password=? WHERE user_id=?');
 if(!$stmt){echo json_encode(array('success'=>false,'messages'=>'Could not update user.'));exit;}
 $stmt->bind_param('ssi',$username,$hash,$userId);
}else{
 $stmt=$connect->prepare('UPDATE users SET username=? WHERE user_id=?');
 if(!$stmt){echo json_encode(array('success'=>false,'messages'=>'Could not update user.'));exit;}
 $stmt->bind_param('si',$username,$userId);
}
$ok=$stmt->execute();$stmt->close();
echo json_encode(array('success'=>$ok,'messages'=>$ok?'Successfully Updated':'Could not update user.'));
?>