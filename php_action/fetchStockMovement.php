<?php
require_once __DIR__ . '/core.php';
header('Content-Type: application/json; charset=utf-8');
$id=filter_var(isset($_POST['productId'])?$_POST['productId']:null,FILTER_VALIDATE_INT,array('options'=>array('min_range'=>1}));
$output=array('data'=>array());
if($id){
 $stmt=$connect->prepare('SELECT sm.movement_type,sm.quantity,sm.previous_quantity,sm.new_quantity,sm.reason,sm.created_at,users.username FROM stock_movement sm LEFT JOIN users ON sm.user_id=users.user_id WHERE sm.product_id=? ORDER BY sm.created_at DESC');
 if($stmt){$stmt->bind_param('i',$id);$stmt->execute();$res=$stmt->get_result();if($res){while($row=$res->fetch_assoc()){
  $type=$row['movement_type'];$badgeClass=$type==='IN'?'success':($type==='OUT'?'danger':'warning');
  $badge='<label class="label label-'.$badgeClass.'">'.htmlspecialchars($type,ENT_QUOTES,'UTF-8').'</label>';
  $output['data'][]=array(htmlspecialchars((string)$row['username'],ENT_QUOTES,'UTF-8'),$badge,$row['quantity'],$row['previous_quantity'],$row['new_quantity'],htmlspecialchars((string)$row['reason'],ENT_QUOTES,'UTF-8'),date('d M Y, h:i A',strtotime($row['created_at'])));
 }}$stmt->close();}
}
echo json_encode($output);
?>