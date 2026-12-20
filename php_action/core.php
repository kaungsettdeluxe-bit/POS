<?php
if (session_status() === PHP_SESSION_NONE) {
    $secureCookie = !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off';
    session_set_cookie_params(array(
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secureCookie,
        'httponly' => true,
        'samesite' => 'Lax'
    ));
    session_start();
}

require_once __DIR__ . '/db_connect.php';

if (empty($_SESSION['userId'])) {
    header('Location: ' . $store_url, true, 303);
    exit;
}

if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $providedToken = isset($_SERVER['HTTP_X_CSRF_TOKEN']) && is_string($_SERVER['HTTP_X_CSRF_TOKEN'])
        ? $_SERVER['HTTP_X_CSRF_TOKEN']
        : (isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : '');
    if ($providedToken === '' || !hash_equals($_SESSION['csrf_token'], $providedToken)) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('success' => false, 'messages' => 'Your session token is invalid or expired. Refresh the page and try again.'));
        exit;
    }
}

function pos_require_admin() {
    // This project currently identifies its administrator as user_id 1.
    if (empty($_SESSION['userId']) || (int)$_SESSION['userId'] !== 1) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('success' => false, 'messages' => 'Administrator access required.'));
        exit;
    }
}
?>