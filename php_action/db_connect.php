<?php
$localhost = "localhost";
$username = "thebertg_admin";
$password = "thebertg_admin";
$dbname = "thebertg_pos";
$store_url = "https://pos.fr-host.fr/";

mysqli_report(MYSQLI_REPORT_OFF);
$connect = new mysqli($localhost, $username, $password, $dbname);
if ($connect->connect_error) {
    error_log('POS database connection failed: ' . $connect->connect_error);
    http_response_code(500);
    exit('A database connection error occurred. Please try again later.');
}
$connect->set_charset('utf8mb4');
?>