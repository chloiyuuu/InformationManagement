<?php
	session_start();
	include "connect.php";

	$alertText = "";
	if (isset($_SESSION['alertMsg']) && $_SESSION['alertMsg'] != '') {
		$alertText = $_SESSION['alertMsg'];
		$_SESSION['alertMsg'] = '';
	}

	if (isset($_POST['btnLogin'])) {
		$customerID = mysqli_real_escape_string($connect, $_POST['txtCustomerID']);
		$email = mysqli_real_escape_string($connect, $_POST['txtEmail']);
		$name = mysqli_real_escape_string($connect, $_POST['txtName']);

		$sql = "SELECT customer_id, email, name FROM customer WHERE customer_id='$customerID' AND email='$email' AND name='$name'";
		$result = mysqli_query($connect, $sql);

		if (mysqli_num_rows($result) == 0) {
			$alertText = "Invalid credentials";
		} else {
			$row = mysqli_fetch_array($result);
			$_SESSION['customerID'] = $row[0];
			$_SESSION['email'] = $row[1];
			$_SESSION['name'] = $row[2];
			mysqli_close($connect);
			header("Location: index.php");
			exit();
		}
	}
?>
<!DOCTYPE html>
<html>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Login</title>
	<link rel="stylesheet" href="styles.css">
</head>
<body>
	<div class="card login-card">
		<h2>CUSTOMER LOGIN</h2>
		<form method="POST">
			<input type="text" name="txtCustomerID" maxlength="15" placeholder="Customer ID" required>
			<input type="email" name="txtEmail" maxlength="255" placeholder="Email" required>
			<input type="text" name="txtName" maxlength="100" placeholder="Name" required>
			<input type="submit" name="btnLogin" value="Login">
			<p class="note">Demo: CUST-001 | demo@pcbuilders.com | Demo Builder</p>
			<a href="register.php">Register</a>
		</form>
	</div>
<?php
	if ($alertText != '') {
		echo "<script>window.onload = function() { setTimeout(function() { alert('$alertText'); }, 50); };</script>";
	}
?>
</body>
</html>
<?php mysqli_close($connect); ?>