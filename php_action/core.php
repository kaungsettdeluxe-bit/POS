<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db_connect.php';

if (empty($_SESSION['userId'])) {
    header('Location: ' . $store_url, true, 303);
    exit;
}
?>