<?php
require_once 'php_action/db_connect.php';

if (session_status() === PHP_SESSION_NONE) {
    $secureCookie = !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off';
    session_set_cookie_params(array('lifetime' => 0, 'path' => '/', 'secure' => $secureCookie, 'httponly' => true, 'samesite' => 'Lax'));
    session_start();
}
if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
if (!empty($_SESSION['userId'])) {
    header('Location: ' . $store_url . 'dashboard.php', true, 303);
    exit;
}

$errors = array();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedToken = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if ($postedToken === '' || !hash_equals($_SESSION['csrf_token'], $postedToken)) {
        $errors[] = 'Your sign-in form expired. Refresh the page and try again.';
    }
    $username = trim(isset($_POST['username']) ? $_POST['username'] : '');
    $plainPassword = isset($_POST['password']) ? $_POST['password'] : '';

    if ($username === '') {
        $errors[] = 'Username is required';
    }
    if ($plainPassword === '') {
        $errors[] = 'Password is required';
    }

    if (!$errors) {
        $stmt = $connect->prepare('SELECT user_id, password FROM users WHERE username = ? LIMIT 1');
        if (!$stmt) {
            error_log('POS login prepare failed: ' . $connect->error);
            $errors[] = 'Sign-in is temporarily unavailable. Please try again.';
        } else {
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result ? $result->fetch_assoc() : null;
            $stmt->close();

            $authenticated = false;
            if ($user && isset($user['password'])) {
                $storedPassword = (string) $user['password'];
                if (password_verify($plainPassword, $storedPassword)) {
                    $authenticated = true;
                    if (password_needs_rehash($storedPassword, PASSWORD_DEFAULT)) {
                        $newHash = password_hash($plainPassword, PASSWORD_DEFAULT);
                        $upgrade = $connect->prepare('UPDATE users SET password = ? WHERE user_id = ?');
                        if ($upgrade) {
                            $upgrade->bind_param('si', $newHash, $user['user_id']);
                            $upgrade->execute();
                            $upgrade->close();
                        }
                    }
                } elseif (preg_match('/^[a-f0-9]{32}$/i', $storedPassword) && hash_equals(strtolower($storedPassword), md5($plainPassword))) {
                    // One-time migration for existing MD5 accounts after successful authentication.
                    $newHash = password_hash($plainPassword, PASSWORD_DEFAULT);
                    $upgrade = $connect->prepare('UPDATE users SET password = ? WHERE user_id = ?');
                    if ($upgrade) {
                        $upgrade->bind_param('si', $newHash, $user['user_id']);
                        $upgrade->execute();
                        $upgrade->close();
                    }
                    $authenticated = true;
                }
            }

            if ($authenticated) {
                session_regenerate_id(true);
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                $_SESSION['userId'] = (int) $user['user_id'];
                header('Location: ' . $store_url . 'dashboard.php', true, 303);
                exit;
            }
            $errors[] = 'Incorrect username/password combination';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Sign in | Stock Management System</title>

	<!-- bootstrap -->
	<link rel="stylesheet" href="assests/bootstrap/css/bootstrap.min.css">
	<!-- bootstrap theme-->
	<link rel="stylesheet" href="assests/bootstrap/css/bootstrap-theme.min.css">
	<!-- font awesome -->
	<link rel="stylesheet" href="assests/font-awesome/css/font-awesome.min.css">

  <!-- custom css -->
  <link rel="stylesheet" href="custom/css/custom.css">
  <!-- login page visual style -->
  <link rel="stylesheet" href="custom/css/login-reference.css">	

  <!-- jquery -->
	<script src="assests/jquery/jquery.min.js"></script>
  <!-- jquery ui -->  
  <link rel="stylesheet" href="assests/jquery-ui/jquery-ui.min.css">
  <script src="assests/jquery-ui/jquery-ui.min.js"></script>

  <!-- bootstrap js -->
	<script src="assests/bootstrap/js/bootstrap.min.js"></script>
</head>
<body class="login-page">
	<main class="container login-container">
		<div class="row login-layout">
			<section class="col-sm-6 login-intro" aria-label="Welcome">
				<div class="login-intro-content">
					<div class="login-mark" aria-hidden="true"><i class="fa fa-cubes"></i></div>
					<p class="login-eyebrow">STOCK MANAGEMENT SYSTEM</p>
					<h1>Everything in<br>its right place.</h1>
					<p class="login-intro-copy">A clearer view of your inventory starts here. Sign in to manage your store.</p>
					<div class="login-accent-line" aria-hidden="true"></div>
				</div>
			</section>

			<section class="col-sm-6 login-form-column" aria-label="Sign in">
				<div class="login-card">
					<div class="login-card-heading">
						<p class="login-welcome">Welcome back</p>
						<h2>Sign in to your account</h2>
						<p class="login-subtitle">Enter your details to continue.</p>
					</div>

					<div class="messages" aria-live="polite">
						<?php if($errors) {
							foreach ($errors as $key => $value) {
								echo '<div class="alert alert-warning" role="alert">
								<i class="fa fa-exclamation-circle" aria-hidden="true"></i>
								'.htmlspecialchars($value, ENT_QUOTES, 'UTF-8').'</div>';										
							}
						} ?>
					</div>

					<form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8'); ?>" method="post" id="loginForm">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
						<div class="form-group login-field">
							<label for="username">Username</label>
							<div class="login-input-wrap">
								<i class="fa fa-user-o" aria-hidden="true"></i>
								<input type="text" class="form-control" id="username" name="username" placeholder="Enter your username" autocomplete="username" required>
							</div>
						</div>
						<div class="form-group login-field">
							<label for="password">Password</label>
							<div class="login-input-wrap">
								<i class="fa fa-lock" aria-hidden="true"></i>
								<input type="password" class="form-control" id="password" name="password" placeholder="Enter your password" autocomplete="current-password" required>
							</div>
						</div>
						<button type="submit" class="btn btn-primary btn-block login-submit">
							Sign in <i class="fa fa-arrow-right" aria-hidden="true"></i>
						</button>
					</form>

					<p class="login-security"><i class="fa fa-shield" aria-hidden="true"></i> Your account is protected with secure sign-in.</p>
				</div>
				<p class="login-copyright">&copy; <?php echo date('Y'); ?> Stock Management System</p>
			</section>
		</div>
	</main>
</body>
</html>
