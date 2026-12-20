<?php
require_once __DIR__ . '/core.php';
header('Content-Type: application/json; charset=utf-8');
if ((int)$_SESSION['userId'] !== 1) { http_response_code(403); echo json_encode(array('success'=>false,'messages'=>'Administrator access required.')); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(array('success'=>false,'messages'=>'POST required.')); exit; }
$userName=trim(isset($_POST['userName'])?$_POST['userName']:'');
$password=isset($_POST['upassword'])?$_POST['upassword']:'';
$email=trim(isset($_POST['uemail'])?$_POST['uemail']:'');
if($userName===''||strlen($userName)>255||strlen($password)<10||strlen($password)>72||($email!==''&&(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>255))){
 echo json_encode(array('success'=>false,'messages'=>'Enter a username and password of 10 to 72 characters. Email is optional.'));exit;
}
$hash=password_hash($password,PASSWORD_DEFAULT);
$stmt=$connect->prepare('INSERT INTO users (username,password,email) VALUES (?,?,?)');
if(!$stmt){error_log('POS createUser prepare failed: '.$connect->error);echo json_encode(array('success'=>false,'messages'=>'Could not create user.'));exit;}
$stmt->bind_param('sss',$userName,$hash,$email);
$ok=$stmt->execute();$stmt->close();
echo json_encode(array('success'=>$ok,'messages'=>$ok?'Successfully Added':'Username or email could not be saved.'));
?>