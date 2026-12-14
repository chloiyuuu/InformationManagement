<?php
	session_start();
	include "connect.php";

	$alertText = "";

	if (isset($_POST['btnRegister'])) {
		$customerID = mysqli_real_escape_string($connect, $_POST['txtCustomerID']);
		$email = mysqli_real_escape_string($connect, $_POST['txtEmail']);
		$name = mysqli_real_escape_string($connect, $_POST['txtName']);

		$checkSql = "SELECT * FROM customer WHERE customer_id='$customerID' OR email='$email'";
		$checkResult = mysqli_query($connect, $checkSql);

		if ($customerID == '' || $email == '' || $name == '') {
			$alertText = "All fields are required.";
		} elseif (mysqli_num_rows($checkResult) == 0) {
			$sql = "INSERT INTO customer (customer_id, email, name) VALUES ('$customerID', '$email', '$name')";
			if (mysqli_query($connect, $sql)) {
				$_SESSION['alertMsg'] = "Registration successful.";
				mysqli_close($connect);
				header("Location: login.php");
				exit();
			} else {
				$alertText = "Error registering customer.";
			}
		} else {
			$alertText = "Customer ID or Email already exists.";
		}
	}
?>
<!DOCTYPE html>
<html>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Register</title>
	<link rel="stylesheet" href="styles.css">
</head>
<body>
	<div class="card login-card">
		<h2>CUSTOMER REGISTER</h2>
		<form method="POST">
			<input type="text" name="txtCustomerID" maxlength="15" placeholder="Customer ID" required>
			<input type="email" name="txtEmail" maxlength="255" placeholder="Email" required>
			<input type="text" name="txtName" maxlength="100" placeholder="Name" required>
			<input type="submit" name="btnRegister" value="Register">
			<a href="login.php">Login</a>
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