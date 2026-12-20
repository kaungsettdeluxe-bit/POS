<?php
require_once __DIR__ . '/core.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('POST required.');}
$startRaw=isset($_POST['startDate'])?$_POST['startDate']:'';
$endRaw=isset($_POST['endDate'])?$_POST['endDate']:'';
$start=DateTime::createFromFormat('!m/d/Y',$startRaw);
$end=DateTime::createFromFormat('!m/d/Y',$endRaw);
if(!$start||!$end||$start->format('m/d/Y')!==$startRaw||$end->format('m/d/Y')!==$endRaw||$start>$end){http_response_code(400);exit('Invalid report date range.');}
$startDate=$start->format('Y-m-d');$endDate=$end->format('Y-m-d');
$stmt=$connect->prepare('SELECT order_date,client_name,client_contact,grand_total FROM orders WHERE order_date>=? AND order_date<=? AND order_status=1 ORDER BY order_date ASC');
if(!$stmt){http_response_code(500);exit('Could not generate report.');}
$stmt->bind_param('ss',$startDate,$endDate);$stmt->execute();$result=$stmt->get_result();
$table='<table border="1" cellspacing="0" cellpadding="0" style="width:100%;"><tr><th>Order Date</th><th>Client Name</th><th>Contact</th><th>Grand Total</th></tr>';
$totalAmount=0;
if($result){while($row=$result->fetch_assoc()){
 $table.='<tr><td><center>'.htmlspecialchars($row['order_date'],ENT_QUOTES,'UTF-8').'</center></td><td><center>'.htmlspecialchars($row['client_name'],ENT_QUOTES,'UTF-8').'</center></td><td><center>'.htmlspecialchars($row['client_contact'],ENT_QUOTES,'UTF-8').'</center></td><td><center>'.htmlspecialchars($row['grand_total'],ENT_QUOTES,'UTF-8').'</center></td></tr>';
 $totalAmount+=(float)$row['grand_total'];
}}
$stmt->close();
$table.='<tr><td colspan="3"><center>Total Amount</center></td><td><center>'.number_format($totalAmount,2,'.','').'</center></td></tr></table>';
echo $table;
?>