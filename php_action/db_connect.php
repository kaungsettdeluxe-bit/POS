<?php
// Configure these values in the web server environment. Do not commit credentials.
$localhost = getenv('POS_DB_HOST') ?: 'localhost';
$username = getenv('POS_DB_USER');
$password = getenv('POS_DB_PASSWORD');
$dbname = getenv('POS_DB_NAME');
$store_url = rtrim(getenv('POS_STORE_URL') ?: 'https://pos.fr-host.fr/', '/') . '/';

if ($username === false || $username === '' || $password === false || $dbname === false || $dbname === '') {
    error_log('POS database configuration is incomplete.');
    http_response_code(500);
    exit('The application is not configured. Please contact the administrator.');
}

mysqli_report(MYSQLI_REPORT_OFF);
$connect = new mysqli($localhost, $username, $password, $dbname);
if ($connect->connect_error) {
    error_log('POS database connection failed: ' . $connect->connect_error);
    http_response_code(500);
    exit('A database connection error occurred. Please try again later.');
}
$connect->set_charset('utf8mb4');
?>