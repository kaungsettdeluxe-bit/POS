<?php 
require_once 'php_action/db_connect.php';

session_start();

if(isset($_SESSION['userId'])) {
	header('location:'.$store_url.'dashboard.php');		
}

$errors = array();

if($_POST) {		

	$username = $_POST['username'];
	$password = $_POST['password'];

	if(empty($username) || empty($password)) {
		if($username == "") {
			$errors[] = "Username is required";
		} 

		if($password == "") {
			$errors[] = "Password is required";
		}
	} else {
		$sql = "SELECT * FROM users WHERE username = '$username'";
		$result = $connect->query($sql);

		if($result->num_rows == 1) {
			$password = md5($password);
			// exists
			$mainSql = "SELECT * FROM users WHERE username = '$username' AND password = '$password'";
			$mainResult = $connect->query($mainSql);

			if($mainResult->num_rows == 1) {
				$value = $mainResult->fetch_assoc();
				$user_id = $value['user_id'];

				// set session
				$_SESSION['userId'] = $user_id;

				header('location:'.$store_url.'dashboard.php');	
			} else{
				
				$errors[] = "Incorrect username/password combination";
			} // /else
		} else {		
			$errors[] = "Username doesnot exists";		
		} // /else
	} // /else not empty username // password
	
} // /if $_POST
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
								'.$value.'</div>';										
							}
						} ?>
					</div>

					<form action="<?php echo $_SERVER['PHP_SELF'] ?>" method="post" id="loginForm">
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
