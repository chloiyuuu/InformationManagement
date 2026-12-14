<?php
	session_start();
	include "connect.php";

	if (!isset($_SESSION['customerID'])) {
		mysqli_close($connect);
		header("Location: login.php");
		exit();
	}

	$customerID = mysqli_real_escape_string($connect, $_SESSION['customerID']);
	$custCheck = mysqli_query($connect, "SELECT customer_id, email, name FROM customer WHERE customer_id='$customerID'");
	if (mysqli_num_rows($custCheck) == 0) {
		session_unset();
		session_destroy();
		mysqli_close($connect);
		header("Location: login.php");
		exit();
	}
	$custRow = mysqli_fetch_assoc($custCheck);
	$_SESSION['email'] = $custRow['email'];
	$_SESSION['name'] = $custRow['name'];

	$now = date("Y-m-d H:i:s");
	mysqli_query($connect, "UPDATE salesorder SET status='expired' WHERE status='pending' AND expires_at <= '$now'");

	if (isset($_POST['btnCreatePlan'])) {
		$planName = mysqli_real_escape_string($connect, $_POST['txtPlanName']);
		$compID = "";
		if (isset($_POST['selComponent'])) {
			$compID = mysqli_real_escape_string($connect, $_POST['selComponent']);
		}
		$qty = 1;
		if (isset($_POST['txtQty'])) {
			$qty = (int)$_POST['txtQty'];
		}

		if ($planName == '') {
			$_SESSION['alertMsg'] = "Build plan name is required.";
			mysqli_close($connect);
			header("Location: index.php");
			exit();
		}

		do {
			$planID = "PLN-" . rand(100, 999);
			$chkRes = mysqli_query($connect, "SELECT plan_id FROM buildplan WHERE plan_id='$planID'");
		} while (mysqli_num_rows($chkRes) > 0);

		mysqli_query($connect, "INSERT INTO buildplan (plan_id, customer_id, name) VALUES ('$planID', '$customerID', '$planName')");
		if ($compID != '' && $qty > 0) {
			$compRes = mysqli_query($connect, "SELECT component_id FROM component WHERE component_id='$compID' AND active=1");
			if (mysqli_num_rows($compRes) > 0) {
				mysqli_query($connect, "INSERT INTO builditem (plan_id, component_id, quantity) VALUES ('$planID', '$compID', $qty)");
			}
		}
		$_SESSION['alertMsg'] = "Created build plan $planID.";
		mysqli_close($connect);
		header("Location: index.php");
		exit();
	}

	if (isset($_POST['btnRenamePlan'])) {
		$planID = mysqli_real_escape_string($connect, $_POST['txtPlanID']);
		$planName = mysqli_real_escape_string($connect, $_POST['txtPlanName']);

		$ownRes = mysqli_query($connect, "SELECT plan_id FROM buildplan WHERE plan_id='$planID' AND customer_id='$customerID'");
		if (mysqli_num_rows($ownRes) == 0 || $planName == '') {
			$_SESSION['alertMsg'] = "Valid build plan and name are required.";
			mysqli_close($connect);
			header("Location: index.php");
			exit();
		}

		mysqli_query($connect, "UPDATE buildplan SET name='$planName' WHERE plan_id='$planID' AND customer_id='$customerID'");
		$_SESSION['alertMsg'] = "Updated build plan name.";
		mysqli_close($connect);
		header("Location: index.php");
		exit();
	}

	if (isset($_POST['btnDeletePlan'])) {
		$planID = mysqli_real_escape_string($connect, $_POST['txtPlanID']);
		$ownRes = mysqli_query($connect, "SELECT plan_id FROM buildplan WHERE plan_id='$planID' AND customer_id='$customerID'");
		$ordRes = mysqli_query($connect, "SELECT order_id FROM salesorder WHERE plan_id='$planID'");

		if (mysqli_num_rows($ownRes) == 0) {
			$_SESSION['alertMsg'] = "Build plan not found.";
			mysqli_close($connect);
			header("Location: index.php");
			exit();
		} elseif (mysqli_num_rows($ordRes) > 0) {
			$_SESSION['alertMsg'] = "Cannot delete this build plan because it already has orders.";
			mysqli_close($connect);
			header("Location: index.php");
			exit();
		} else {
			mysqli_query($connect, "DELETE FROM builditem WHERE plan_id='$planID'");
			mysqli_query($connect, "DELETE FROM buildplan WHERE plan_id='$planID' AND customer_id='$customerID'");
			$_SESSION['alertMsg'] = "Deleted build plan $planID.";
			mysqli_close($connect);
			header("Location: index.php");
			exit();
		}
	}

	if (isset($_POST['btnAddPart'])) {
		$planID = mysqli_real_escape_string($connect, $_POST['txtPlanID']);
		$compID = mysqli_real_escape_string($connect, $_POST['selComponent']);
		$qty = (int)$_POST['txtQty'];

		$ownRes = mysqli_query($connect, "SELECT plan_id FROM buildplan WHERE plan_id='$planID' AND customer_id='$customerID'");
		$compRes = mysqli_query($connect, "SELECT component_id FROM component WHERE component_id='$compID' AND active=1");
		if (mysqli_num_rows($ownRes) == 0 || mysqli_num_rows($compRes) == 0 || $qty < 1) {
			$_SESSION['alertMsg'] = "Valid build plan, active component, and quantity are required.";
			mysqli_close($connect);
			header("Location: index.php");
			exit();
		}

		$existsRes = mysqli_query($connect, "SELECT quantity FROM builditem WHERE plan_id='$planID' AND component_id='$compID'");
		if (mysqli_num_rows($existsRes) > 0) {
			mysqli_query($connect, "UPDATE builditem SET quantity = quantity + $qty WHERE plan_id='$planID' AND component_id='$compID'");
		} else {
			mysqli_query($connect, "INSERT INTO builditem (plan_id, component_id, quantity) VALUES ('$planID', '$compID', $qty)");
		}
		$_SESSION['alertMsg'] = "Added part to build plan.";
		mysqli_close($connect);
		header("Location: index.php");
		exit();
	}

	if (isset($_POST['btnUpdateQty'])) {
		$planID = mysqli_real_escape_string($connect, $_POST['txtPlanID']);
		$compID = mysqli_real_escape_string($connect, $_POST['txtComponentID']);
		$qty = (int)$_POST['txtQty'];

		$ownRes = mysqli_query($connect, "SELECT plan_id FROM buildplan WHERE plan_id='$planID' AND customer_id='$customerID'");
		if (mysqli_num_rows($ownRes) == 0 || $qty < 1) {
			$_SESSION['alertMsg'] = "Quantity must be at least 1.";
			mysqli_close($connect);
			header("Location: index.php");
			exit();
		}

		mysqli_query($connect, "UPDATE builditem SET quantity=$qty WHERE plan_id='$planID' AND component_id='$compID'");
		$_SESSION['alertMsg'] = "Updated component quantity.";
		mysqli_close($connect);
		header("Location: index.php");
		exit();
	}

	if (isset($_POST['btnRemovePart'])) {
		$planID = mysqli_real_escape_string($connect, $_POST['txtPlanID']);
		$compID = mysqli_real_escape_string($connect, $_POST['txtComponentID']);

		$ownRes = mysqli_query($connect, "SELECT plan_id FROM buildplan WHERE plan_id='$planID' AND customer_id='$customerID'");
		if (mysqli_num_rows($ownRes) > 0) {
			mysqli_query($connect, "DELETE FROM builditem WHERE plan_id='$planID' AND component_id='$compID'");
		}
		$_SESSION['alertMsg'] = "Removed component from build plan.";
		mysqli_close($connect);
		header("Location: index.php");
		exit();
	}

	if (isset($_POST['btnPushToCart'])) {
		$planID = mysqli_real_escape_string($connect, $_POST['txtPlanID']);
		$ownRes = mysqli_query($connect, "SELECT plan_id FROM buildplan WHERE plan_id='$planID' AND customer_id='$customerID'");

		if (mysqli_num_rows($ownRes) == 0) {
			$_SESSION['alertMsg'] = "Build plan not found.";
			mysqli_close($connect);
			header("Location: index.php");
			exit();
		}

		$itemsSql = "SELECT bi.component_id, bi.quantity, c.active, COALESCE(i.on_hand, 0) AS on_hand FROM builditem bi INNER JOIN component c ON c.component_id = bi.component_id LEFT JOIN inventory i ON i.component_id = c.component_id WHERE bi.plan_id='$planID'";
		$itemsRes = mysqli_query($connect, $itemsSql);
		if (mysqli_num_rows($itemsRes) == 0) {
			$_SESSION['alertMsg'] = "R07: Cannot checkout an empty build plan.";
			mysqli_close($connect);
			header("Location: index.php");
			exit();
		}

		$cpuRes = mysqli_query($connect, "SELECT DISTINCT s.name FROM builditem bi INNER JOIN component c ON bi.component_id = c.component_id INNER JOIN category cat ON c.category_id = cat.category_id INNER JOIN socket s ON c.socket_id = s.socket_id WHERE bi.plan_id='$planID' AND cat.name='CPU'");
		$moboRes = mysqli_query($connect, "SELECT DISTINCT s.name AS socket_name, mt.name AS mem_name FROM builditem bi INNER JOIN component c ON bi.component_id = c.component_id INNER JOIN category cat ON c.category_id = cat.category_id INNER JOIN socket s ON c.socket_id = s.socket_id INNER JOIN memorytype mt ON c.memory_type_id = mt.memory_type_id WHERE bi.plan_id='$planID' AND cat.name IN ('Motherboard', 'Board')");
		$ramRes = mysqli_query($connect, "SELECT DISTINCT mt.name FROM builditem bi INNER JOIN component c ON bi.component_id = c.component_id INNER JOIN category cat ON c.category_id = cat.category_id INNER JOIN memorytype mt ON c.memory_type_id = mt.memory_type_id WHERE bi.plan_id='$planID' AND cat.name IN ('RAM', 'Memory')");

		$compatOk = true;
		if (mysqli_num_rows($cpuRes) > 1 || mysqli_num_rows($moboRes) > 1 || mysqli_num_rows($ramRes) > 1) {
			$compatOk = false;
		}
		if (mysqli_num_rows($cpuRes) == 1 && mysqli_num_rows($moboRes) == 1) {
			$cpuRow = mysqli_fetch_assoc($cpuRes);
			$moboRow = mysqli_fetch_assoc($moboRes);
			if ($cpuRow['name'] != $moboRow['socket_name']) {
				$compatOk = false;
			}
			if (mysqli_num_rows($ramRes) == 1) {
				$ramRow = mysqli_fetch_assoc($ramRes);
				if ($ramRow['name'] != $moboRow['mem_name']) {
					$compatOk = false;
				}
			}
		} elseif (mysqli_num_rows($ramRes) == 1 && mysqli_num_rows($moboRes) == 1) {
			$moboRow = mysqli_fetch_assoc($moboRes);
			$ramRow = mysqli_fetch_assoc($ramRes);
			if ($ramRow['name'] != $moboRow['mem_name']) {
				$compatOk = false;
			}
		}

		if (!$compatOk) {
			$_SESSION['alertMsg'] = "R05: Incompatible CPU socket or RAM memory type.";
			mysqli_close($connect);
			header("Location: index.php");
			exit();
		}

		$activeOk = true;
		$stockOk = true;
		while ($it = mysqli_fetch_assoc($itemsRes)) {
			if ((int)$it['active'] != 1) {
				$activeOk = false;
			}
			$cid = mysqli_real_escape_string($connect, $it['component_id']);
			$resSql = "SELECT COALESCE(SUM(oi.quantity), 0) AS reserved FROM orderitem oi INNER JOIN salesorder so ON oi.order_id = so.order_id WHERE oi.component_id='$cid' AND so.status IN ('pending', 'paid')";
			$resQ = mysqli_query($connect, $resSql);
			$resRow = mysqli_fetch_assoc($resQ);
			$avail = (int)$it['on_hand'] - (int)$resRow['reserved'];
			if ($avail < 0) {
				$avail = 0;
			}
			if ((int)$it['quantity'] > $avail) {
				$stockOk = false;
			}
		}

		if (!$activeOk) {
			$_SESSION['alertMsg'] = "One or more components in this plan are inactive.";
			mysqli_close($connect);
			header("Location: index.php");
			exit();
		}
		if (!$stockOk) {
			$_SESSION['alertMsg'] = "R08: Insufficient available stock for one or more parts.";
			mysqli_close($connect);
			header("Location: index.php");
			exit();
		}

		do {
			$orderID = "ORD-" . rand(100, 999);
			$chkRes = mysqli_query($connect, "SELECT order_id FROM salesorder WHERE order_id='$orderID'");
		} while (mysqli_num_rows($chkRes) > 0);

		$placedAt = date("Y-m-d H:i:s");
		$expiresAt = date("Y-m-d H:i:s", time() + (30 * 60));
		mysqli_query($connect, "INSERT INTO salesorder (order_id, plan_id, status, placed_at, expires_at) VALUES ('$orderID', '$planID', 'pending', '$placedAt', '$expiresAt')");

		$copySql = "SELECT bi.component_id, bi.quantity, c.unit_price FROM builditem bi INNER JOIN component c ON bi.component_id = c.component_id WHERE bi.plan_id='$planID'";
		$copyRes = mysqli_query($connect, $copySql);
		while ($row = mysqli_fetch_assoc($copyRes)) {
			$cid = mysqli_real_escape_string($connect, $row['component_id']);
			$itemQty = (int)$row['quantity'];
			$itemPrice = (float)$row['unit_price'];
			mysqli_query($connect, "INSERT INTO orderitem (order_id, component_id, quantity, unit_price) VALUES ('$orderID', '$cid', $itemQty, $itemPrice)");
		}

		$_SESSION['alertMsg'] = "Order $orderID placed for 30 minutes.";
		mysqli_close($connect);
		header("Location: index.php");
		exit();
	}

	if (isset($_POST['btnFailPayment'])) {
		$orderID = mysqli_real_escape_string($connect, $_POST['txtOrderID']);
		$ordSql = "SELECT so.order_id, so.status, so.expires_at, COALESCE(SUM(oi.quantity * oi.unit_price), 0) AS order_total FROM salesorder so INNER JOIN buildplan bp ON bp.plan_id = so.plan_id LEFT JOIN orderitem oi ON oi.order_id = so.order_id WHERE so.order_id='$orderID' AND bp.customer_id='$customerID' GROUP BY so.order_id, so.status, so.expires_at";
		$ordRes = mysqli_query($connect, $ordSql);

		if (mysqli_num_rows($ordRes) == 0) {
			$_SESSION['alertMsg'] = "Order not found.";
			mysqli_close($connect);
			header("Location: index.php");
			exit();
		}

		$ord = mysqli_fetch_assoc($ordRes);
		if ($ord['status'] != 'pending' || $ord['expires_at'] <= $now) {
			$_SESSION['alertMsg'] = "Order must be pending and unexpired.";
			mysqli_close($connect);
			header("Location: index.php");
			exit();
		}

		do {
			$payID = "PAY-" . rand(100, 999);
			$chkRes = mysqli_query($connect, "SELECT payment_id FROM payment WHERE payment_id='$payID'");
		} while (mysqli_num_rows($chkRes) > 0);

		$amt = $ord['order_total'];
		mysqli_query($connect, "INSERT INTO payment (payment_id, order_id, provider_ref, amount, status) VALUES ('$payID', '$orderID', 'FAIL-$payID', $amt, 'failed')");
		$_SESSION['alertMsg'] = "Recorded failed payment $payID. You may retry payment.";
		mysqli_close($connect);
		header("Location: index.php");
		exit();
	}

	if (isset($_POST['btnPayOrder'])) {
		$orderID = mysqli_real_escape_string($connect, $_POST['txtOrderID']);
		$ordSql = "SELECT so.order_id, so.status, so.expires_at, COALESCE(SUM(oi.quantity * oi.unit_price), 0) AS order_total FROM salesorder so INNER JOIN buildplan bp ON bp.plan_id = so.plan_id LEFT JOIN orderitem oi ON oi.order_id = so.order_id WHERE so.order_id='$orderID' AND bp.customer_id='$customerID' GROUP BY so.order_id, so.status, so.expires_at";
		$ordRes = mysqli_query($connect, $ordSql);

		if (mysqli_num_rows($ordRes) == 0) {
			$_SESSION['alertMsg'] = "Order not found.";
			mysqli_close($connect);
			header("Location: index.php");
			exit();
		}

		$ord = mysqli_fetch_assoc($ordRes);
		$paidRes = mysqli_query($connect, "SELECT payment_id FROM payment WHERE order_id='$orderID' AND status='succeeded'");
		if ($ord['status'] != 'pending' || $ord['expires_at'] <= $now || $ord['order_total'] <= 0) {
			$_SESSION['alertMsg'] = "Only pending, unexpired orders can be paid.";
			mysqli_close($connect);
			header("Location: index.php");
			exit();
		}
		if (mysqli_num_rows($paidRes) > 0) {
			$_SESSION['alertMsg'] = "Order already has a succeeded payment.";
			mysqli_close($connect);
			header("Location: index.php");
			exit();
		}

		do {
			$payID = "PAY-" . rand(100, 999);
			$chkRes = mysqli_query($connect, "SELECT payment_id FROM payment WHERE payment_id='$payID'");
		} while (mysqli_num_rows($chkRes) > 0);

		$amt = $ord['order_total'];
		mysqli_query($connect, "INSERT INTO payment (payment_id, order_id, provider_ref, amount, status) VALUES ('$payID', '$orderID', 'TXN-$payID', $amt, 'succeeded')");
		mysqli_query($connect, "UPDATE salesorder SET status='paid' WHERE order_id='$orderID' AND status='pending'");
		$_SESSION['alertMsg'] = "Payment $payID succeeded. Order $orderID is now paid.";
		mysqli_close($connect);
		header("Location: index.php");
		exit();
	}

	if (isset($_POST['btnCancelOrder'])) {
		$orderID = mysqli_real_escape_string($connect, $_POST['txtOrderID']);
		$ordRes = mysqli_query($connect, "SELECT so.order_id FROM salesorder so INNER JOIN buildplan bp ON bp.plan_id = so.plan_id WHERE so.order_id='$orderID' AND bp.customer_id='$customerID'");

		if (mysqli_num_rows($ordRes) == 0) {
			$_SESSION['alertMsg'] = "Order not found.";
			mysqli_close($connect);
			header("Location: index.php");
			exit();
		}

		mysqli_query($connect, "UPDATE salesorder SET status='cancelled' WHERE order_id='$orderID' AND status='pending'");
		if (mysqli_affected_rows($connect) > 0) {
			$_SESSION['alertMsg'] = "Order $orderID cancelled and stock released.";
			mysqli_close($connect);
			header("Location: index.php");
			exit();
		} else {
			$_SESSION['alertMsg'] = "Only pending orders can be cancelled.";
			mysqli_close($connect);
			header("Location: index.php");
			exit();
		}
	}

	if (isset($_POST['btnRefundOrder'])) {
		$orderID = mysqli_real_escape_string($connect, $_POST['txtOrderID']);
		$ordRes = mysqli_query($connect, "SELECT so.order_id, so.status FROM salesorder so INNER JOIN buildplan bp ON bp.plan_id = so.plan_id WHERE so.order_id='$orderID' AND bp.customer_id='$customerID'");

		if (mysqli_num_rows($ordRes) == 0) {
			$_SESSION['alertMsg'] = "Order not found.";
			mysqli_close($connect);
			header("Location: index.php");
			exit();
		}

		$ordRow = mysqli_fetch_assoc($ordRes);
		if ($ordRow['status'] != 'paid') {
			$_SESSION['alertMsg'] = "Only paid orders can be refunded and cancelled.";
			mysqli_close($connect);
			header("Location: index.php");
			exit();
		}

		mysqli_query($connect, "UPDATE payment SET status='refunded' WHERE order_id='$orderID' AND status='succeeded'");
		mysqli_query($connect, "UPDATE salesorder SET status='cancelled' WHERE order_id='$orderID' AND status='paid'");
		$_SESSION['alertMsg'] = "Order $orderID refunded and cancelled. Reserved stock released.";
		mysqli_close($connect);
		header("Location: index.php");
		exit();
	}

	if (isset($_POST['btnFulfillOrder'])) {
		$orderID = mysqli_real_escape_string($connect, $_POST['txtOrderID']);
		$ordRes = mysqli_query($connect, "SELECT so.order_id, so.status FROM salesorder so INNER JOIN buildplan bp ON bp.plan_id = so.plan_id WHERE so.order_id='$orderID' AND bp.customer_id='$customerID'");

		if (mysqli_num_rows($ordRes) == 0) {
			$_SESSION['alertMsg'] = "Order not found.";
			mysqli_close($connect);
			header("Location: index.php");
			exit();
		}

		$ordRow = mysqli_fetch_assoc($ordRes);
		if ($ordRow['status'] != 'paid') {
			$_SESSION['alertMsg'] = "Only paid orders can be fulfilled.";
			mysqli_close($connect);
			header("Location: index.php");
			exit();
		}

		$shortSql = "SELECT oi.component_id FROM orderitem oi LEFT JOIN inventory i ON i.component_id = oi.component_id WHERE oi.order_id='$orderID' AND COALESCE(i.on_hand, 0) < oi.quantity";
		$shortRes = mysqli_query($connect, $shortSql);
		if (mysqli_num_rows($shortRes) > 0) {
			$_SESSION['alertMsg'] = "Insufficient on-hand stock to fulfill order.";
			mysqli_close($connect);
			header("Location: index.php");
			exit();
		}

		$itemsRes = mysqli_query($connect, "SELECT component_id, quantity FROM orderitem WHERE order_id='$orderID'");
		while ($oi = mysqli_fetch_assoc($itemsRes)) {
			$cid = mysqli_real_escape_string($connect, $oi['component_id']);
			$qty = (int)$oi['quantity'];
			mysqli_query($connect, "UPDATE inventory SET on_hand = on_hand - $qty WHERE component_id='$cid'");
		}
		mysqli_query($connect, "UPDATE salesorder SET status='fulfilled' WHERE order_id='$orderID' AND status='paid'");
		$_SESSION['alertMsg'] = "Order $orderID fulfilled and on-hand stock deducted.";
		mysqli_close($connect);
		header("Location: index.php");
		exit();
	}

	$searchQuery = "";
	if (isset($_GET['search'])) {
		$searchQuery = $_GET['search'];
	}
	$filterCategory = "";
	if (isset($_GET['category'])) {
		$filterCategory = $_GET['category'];
	}

	$whereSql = "WHERE c.active=1";
	if ($searchQuery != '') {
		$sEsc = mysqli_real_escape_string($connect, $searchQuery);
		$whereSql .= " AND (c.name LIKE '%$sEsc%' OR c.sku LIKE '%$sEsc%')";
	}
	if ($filterCategory != '') {
		$fEsc = mysqli_real_escape_string($connect, $filterCategory);
		$whereSql .= " AND c.category_id='$fEsc'";
	}
?>
<!DOCTYPE html>
<html>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>PC Build Plan</title>
	<link rel="stylesheet" href="styles.css">
</head>
<body>
	<div class="card">
		<div class="nav">
			<span>Logged in as: <b><?php echo htmlspecialchars($_SESSION['name']); ?></b> (<?php echo htmlspecialchars($_SESSION['customerID']); ?>)</span>
			<a href="logoff.php">Logoff</a>
		</div>
	</div>

	<br>

	<div class="card">
		<h2>CREATE NEW BUILD PLAN</h2>
		<form method="POST">
			<input type="text" name="txtPlanName" maxlength="100" placeholder="Build Plan Name" required>
			<select name="selComponent">
				<option value="">Optional: select a starting part</option>
				<?php
					$partOptRes = mysqli_query($connect, "SELECT c.component_id, c.name, c.unit_price, cat.name AS category_name FROM component c INNER JOIN category cat ON c.category_id = cat.category_id WHERE c.active=1 ORDER BY cat.name ASC, c.name ASC");
					while ($opt = mysqli_fetch_assoc($partOptRes)) {
				?>
					<option value="<?php echo htmlspecialchars($opt['component_id']); ?>">
						[<?php echo htmlspecialchars($opt['category_name']); ?>] <?php echo htmlspecialchars($opt['name']); ?> ($<?php echo htmlspecialchars($opt['unit_price']); ?>)
					</option>
				<?php } ?>
			</select>
			<input type="number" name="txtQty" min="1" value="1" required>
			<input type="submit" name="btnCreatePlan" value="Create Build Plan">
		</form>
	</div>

	<br>

	<div class="card">
		<h2>MY SAVED BUILD PLANS</h2>
		<?php
			$plansSql = "SELECT bp.plan_id, bp.name, COALESCE(SUM(bi.quantity * c.unit_price), 0) AS subtotal FROM buildplan bp LEFT JOIN builditem bi ON bi.plan_id = bp.plan_id LEFT JOIN component c ON c.component_id = bi.component_id WHERE bp.customer_id='$customerID' GROUP BY bp.plan_id, bp.name ORDER BY bp.plan_id ASC";
			$plansRes = mysqli_query($connect, $plansSql);
			if (mysqli_num_rows($plansRes) == 0) {
				echo "<p>You have no saved build plans yet.</p>";
			} else {
				while ($plan = mysqli_fetch_assoc($plansRes)) {
					$pid = mysqli_real_escape_string($connect, $plan['plan_id']);

					$cpuRes = mysqli_query($connect, "SELECT DISTINCT s.name FROM builditem bi INNER JOIN component c ON bi.component_id = c.component_id INNER JOIN category cat ON c.category_id = cat.category_id INNER JOIN socket s ON c.socket_id = s.socket_id WHERE bi.plan_id='$pid' AND cat.name='CPU'");
					$moboRes = mysqli_query($connect, "SELECT DISTINCT s.name AS socket_name, mt.name AS mem_name FROM builditem bi INNER JOIN component c ON bi.component_id = c.component_id INNER JOIN category cat ON c.category_id = cat.category_id INNER JOIN socket s ON c.socket_id = s.socket_id INNER JOIN memorytype mt ON c.memory_type_id = mt.memory_type_id WHERE bi.plan_id='$pid' AND cat.name IN ('Motherboard', 'Board')");
					$ramRes = mysqli_query($connect, "SELECT DISTINCT mt.name FROM builditem bi INNER JOIN component c ON bi.component_id = c.component_id INNER JOIN category cat ON c.category_id = cat.category_id INNER JOIN memorytype mt ON c.memory_type_id = mt.memory_type_id WHERE bi.plan_id='$pid' AND cat.name IN ('RAM', 'Memory')");

					$compatLabel = "Incomplete / Not Checked";
					$compatBad = false;
					if (mysqli_num_rows($cpuRes) > 1 || mysqli_num_rows($moboRes) > 1 || mysqli_num_rows($ramRes) > 1) {
						$compatBad = true;
					}
					if (mysqli_num_rows($cpuRes) == 1 && mysqli_num_rows($moboRes) == 1) {
						$cpuRow = mysqli_fetch_assoc($cpuRes);
						$moboRow = mysqli_fetch_assoc($moboRes);
						if ($cpuRow['name'] != $moboRow['socket_name']) {
							$compatBad = true;
						} else {
							$compatLabel = "Compatible (R05 OK)";
						}
						if (mysqli_num_rows($ramRes) == 1) {
							$ramRow = mysqli_fetch_assoc($ramRes);
							if ($ramRow['name'] != $moboRow['mem_name']) {
								$compatBad = true;
							}
						}
					} elseif (mysqli_num_rows($ramRes) == 1 && mysqli_num_rows($moboRes) == 1) {
						$moboRow = mysqli_fetch_assoc($moboRes);
						$ramRow = mysqli_fetch_assoc($ramRes);
						if ($ramRow['name'] != $moboRow['mem_name']) {
							$compatBad = true;
						} else {
							$compatLabel = "Compatible (R05 OK)";
						}
					}
					if ($compatBad) {
						$compatLabel = "Incompatible (R05)";
					}
		?>
			<div class="box">
				<h3><?php echo htmlspecialchars($plan['name']); ?> [<?php echo htmlspecialchars($plan['plan_id']); ?>]</h3>
				<p>Compatibility: <b><?php echo htmlspecialchars($compatLabel); ?></b></p>

				<form method="POST" class="inline-form">
					<input type="hidden" name="txtPlanID" value="<?php echo htmlspecialchars($plan['plan_id']); ?>">
					<input type="text" name="txtPlanName" maxlength="100" value="<?php echo htmlspecialchars($plan['name']); ?>" required>
					<input type="submit" name="btnRenamePlan" value="Rename" class="btn-secondary">
				</form>

				<?php
					$biSql = "SELECT bi.component_id, bi.quantity, c.name, c.unit_price, (bi.quantity * c.unit_price) AS line_total, cat.name AS category_name, s.name AS socket_name, mt.name AS mem_name FROM builditem bi INNER JOIN component c ON c.component_id = bi.component_id INNER JOIN category cat ON cat.category_id = c.category_id LEFT JOIN socket s ON s.socket_id = c.socket_id LEFT JOIN memorytype mt ON mt.memory_type_id = c.memory_type_id WHERE bi.plan_id='$pid' ORDER BY cat.name ASC, c.name ASC";
					$biRes = mysqli_query($connect, $biSql);
					if (mysqli_num_rows($biRes) == 0) {
						echo "<p>No components in this build plan yet.</p>";
					} else {
				?>
					<table>
						<tr>
							<th>Component</th>
							<th>Category / Specs</th>
							<th>Unit Price</th>
							<th>Qty</th>
							<th>Line Total</th>
							<th>Remove</th>
						</tr>
						<?php while ($item = mysqli_fetch_assoc($biRes)) { ?>
							<tr>
								<td><?php echo htmlspecialchars($item['name']); ?></td>
								<td>
									<?php
										echo htmlspecialchars($item['category_name']);
										if (isset($item['socket_name'])) { echo " / " . htmlspecialchars($item['socket_name']); }
										if (isset($item['mem_name'])) { echo " / " . htmlspecialchars($item['mem_name']); }
									?>
								</td>
								<td>$<?php echo htmlspecialchars($item['unit_price']); ?></td>
								<td>
									<form method="POST" class="inline-form">
										<input type="hidden" name="txtPlanID" value="<?php echo htmlspecialchars($plan['plan_id']); ?>">
										<input type="hidden" name="txtComponentID" value="<?php echo htmlspecialchars($item['component_id']); ?>">
										<input type="number" name="txtQty" min="1" value="<?php echo (int)$item['quantity']; ?>" required>
										<input type="submit" name="btnUpdateQty" value="Update" class="btn-secondary">
									</form>
								</td>
								<td>$<?php echo htmlspecialchars($item['line_total']); ?></td>
								<td>
									<form method="POST" class="inline-form">
										<input type="hidden" name="txtPlanID" value="<?php echo htmlspecialchars($plan['plan_id']); ?>">
										<input type="hidden" name="txtComponentID" value="<?php echo htmlspecialchars($item['component_id']); ?>">
										<input type="submit" name="btnRemovePart" value="Remove" class="btn-danger">
									</form>
								</td>
							</tr>
						<?php } ?>
					</table>
				<?php } ?>

				<form method="POST" class="inline-form">
					<input type="hidden" name="txtPlanID" value="<?php echo htmlspecialchars($plan['plan_id']); ?>">
					<select name="selComponent" required>
						<?php
							$addOptRes = mysqli_query($connect, "SELECT c.component_id, c.name, c.unit_price, cat.name AS category_name FROM component c INNER JOIN category cat ON c.category_id = cat.category_id WHERE c.active=1 ORDER BY cat.name ASC, c.name ASC");
							while ($opt = mysqli_fetch_assoc($addOptRes)) {
						?>
							<option value="<?php echo htmlspecialchars($opt['component_id']); ?>">
								[<?php echo htmlspecialchars($opt['category_name']); ?>] <?php echo htmlspecialchars($opt['name']); ?> ($<?php echo htmlspecialchars($opt['unit_price']); ?>)
							</option>
						<?php } ?>
					</select>
					<input type="number" name="txtQty" min="1" value="1" required>
					<input type="submit" name="btnAddPart" value="Add Part" class="btn-secondary">
				</form>

				<p class="total">Subtotal: $<?php echo htmlspecialchars($plan['subtotal']); ?></p>
				<div class="inline-form" style="display: flex;">
					<form method="POST" class="inline-form">
						<input type="hidden" name="txtPlanID" value="<?php echo htmlspecialchars($plan['plan_id']); ?>">
						<input type="submit" name="btnPushToCart" value="Push to Cart">
					</form>
					<form method="POST" class="inline-form">
						<input type="hidden" name="txtPlanID" value="<?php echo htmlspecialchars($plan['plan_id']); ?>">
						<input type="submit" name="btnDeletePlan" value="Delete Plan" class="btn-danger">
					</form>
				</div>
			</div>
		<?php
				}
			}
		?>
	</div>

	<br>

	<div class="card">
		<h2>YOUR CART &amp; ORDERS</h2>
		<?php
			$ordersSql = "SELECT so.order_id, so.plan_id, bp.name AS plan_name, so.status, so.placed_at, so.expires_at, COALESCE(SUM(oi.quantity * oi.unit_price), 0) AS order_total FROM salesorder so INNER JOIN buildplan bp ON bp.plan_id = so.plan_id LEFT JOIN orderitem oi ON oi.order_id = so.order_id WHERE bp.customer_id='$customerID' GROUP BY so.order_id, so.plan_id, bp.name, so.status, so.placed_at, so.expires_at ORDER BY so.placed_at DESC, so.order_id DESC";
			$ordersRes = mysqli_query($connect, $ordersSql);
			if (mysqli_num_rows($ordersRes) == 0) {
				echo "<p>No orders yet. Click Push to Cart on any build plan above.</p>";
			} else {
				while ($order = mysqli_fetch_assoc($ordersRes)) {
					$oid = mysqli_real_escape_string($connect, $order['order_id']);
		?>
			<div class="box">
				<h3><?php echo htmlspecialchars($order['plan_name']); ?> [<?php echo htmlspecialchars($order['order_id']); ?>]</h3>
				<p>Placed: <?php echo htmlspecialchars($order['placed_at']); ?> | Expires: <?php echo htmlspecialchars($order['expires_at']); ?></p>
				<p>Status: <b><?php echo htmlspecialchars($order['status']); ?></b></p>

				<?php
					$oiSql = "SELECT oi.quantity, oi.unit_price, (oi.quantity * oi.unit_price) AS line_total, c.name FROM orderitem oi INNER JOIN component c ON c.component_id = oi.component_id WHERE oi.order_id='$oid' ORDER BY c.name ASC";
					$oiRes = mysqli_query($connect, $oiSql);
					if (mysqli_num_rows($oiRes) > 0) {
				?>
					<table>
						<tr>
							<th>Component</th>
							<th>Unit Price</th>
							<th>Qty</th>
							<th>Line Total</th>
						</tr>
						<?php while ($oi = mysqli_fetch_assoc($oiRes)) { ?>
							<tr>
								<td><?php echo htmlspecialchars($oi['name']); ?></td>
								<td>$<?php echo htmlspecialchars($oi['unit_price']); ?></td>
								<td><?php echo (int)$oi['quantity']; ?></td>
								<td>$<?php echo htmlspecialchars($oi['line_total']); ?></td>
							</tr>
						<?php } ?>
					</table>
				<?php } ?>

				<?php
					$payRes = mysqli_query($connect, "SELECT payment_id, provider_ref, amount, status FROM payment WHERE order_id='$oid' ORDER BY payment_id DESC");
					if (mysqli_num_rows($payRes) > 0) {
				?>
					<p><b>Payments:</b></p>
					<table>
						<tr>
							<th>Payment ID</th>
							<th>Provider Ref</th>
							<th>Amount</th>
							<th>Status</th>
						</tr>
						<?php while ($pay = mysqli_fetch_assoc($payRes)) { ?>
							<tr>
								<td><?php echo htmlspecialchars($pay['payment_id']); ?></td>
								<td><?php if (isset($pay['provider_ref'])) { echo htmlspecialchars($pay['provider_ref']); } else { echo "N/A"; } ?></td>
								<td>$<?php echo htmlspecialchars($pay['amount']); ?></td>
								<td><?php echo htmlspecialchars($pay['status']); ?></td>
							</tr>
						<?php } ?>
					</table>
				<?php } ?>

				<p class="total">Order Total: $<?php echo htmlspecialchars($order['order_total']); ?></p>
				<?php if ($order['status'] == 'pending') { ?>
					<div class="inline-form" style="display: flex;">
						<form method="POST" class="inline-form">
							<input type="hidden" name="txtOrderID" value="<?php echo htmlspecialchars($order['order_id']); ?>">
							<input type="submit" name="btnCancelOrder" value="Cancel" class="btn-danger">
						</form>
						<form method="POST" class="inline-form">
							<input type="hidden" name="txtOrderID" value="<?php echo htmlspecialchars($order['order_id']); ?>">
							<input type="submit" name="btnFailPayment" value="Record Failed Payment" class="btn-secondary">
						</form>
						<form method="POST" class="inline-form">
							<input type="hidden" name="txtOrderID" value="<?php echo htmlspecialchars($order['order_id']); ?>">
							<input type="submit" name="btnPayOrder" value="Pay Order">
						</form>
					</div>
				<?php } elseif ($order['status'] == 'paid') { ?>
					<div class="inline-form" style="display: flex;">
						<form method="POST" class="inline-form">
							<input type="hidden" name="txtOrderID" value="<?php echo htmlspecialchars($order['order_id']); ?>">
							<input type="submit" name="btnRefundOrder" value="Refund and Cancel" class="btn-danger">
						</form>
						<form method="POST" class="inline-form">
							<input type="hidden" name="txtOrderID" value="<?php echo htmlspecialchars($order['order_id']); ?>">
							<input type="submit" name="btnFulfillOrder" value="Fulfill Order">
						</form>
					</div>
				<?php } ?>
			</div>
		<?php
				}
			}
		?>
	</div>

	<br>

	<div class="card" id="parts">
		<h2>BROWSE AVAILABLE PARTS</h2>
		<form method="GET" action="index.php#parts" class="inline-form">
			<input type="text" name="search" placeholder="Search parts or SKU..." value="<?php echo htmlspecialchars($searchQuery); ?>">
			<select name="category">
				<option value="">All Categories</option>
				<?php
					$catRes = mysqli_query($connect, "SELECT category_id, name FROM category ORDER BY name ASC");
					while ($cat = mysqli_fetch_assoc($catRes)) {
				?>
					<option value="<?php echo htmlspecialchars($cat['category_id']); ?>" <?php if ($filterCategory == $cat['category_id']) { echo "selected"; } ?>>
						<?php echo htmlspecialchars($cat['name']); ?>
					</option>
				<?php } ?>
			</select>
			<input type="submit" value="Filter" class="btn-secondary">
			<a href="index.php#parts">Clear</a>
		</form>

		<?php
			$partsSql = "SELECT c.component_id, c.sku, c.name, c.unit_price, cat.name AS category_name, s.name AS socket_name, mt.name AS mem_name, COALESCE(i.on_hand, 0) AS on_hand FROM component c INNER JOIN category cat ON cat.category_id = c.category_id LEFT JOIN socket s ON s.socket_id = c.socket_id LEFT JOIN memorytype mt ON mt.memory_type_id = c.memory_type_id LEFT JOIN inventory i ON i.component_id = c.component_id $whereSql ORDER BY cat.name ASC, c.name ASC";
			$partsRes = mysqli_query($connect, $partsSql);
			if (mysqli_num_rows($partsRes) == 0) {
				echo "<p>No matching active parts found.</p>";
			} else {
		?>
			<table>
				<tr>
					<th>Name</th>
					<th>SKU</th>
					<th>Category / Specs</th>
					<th>Unit Price</th>
					<th>Available Stock</th>
				</tr>
				<?php
					while ($part = mysqli_fetch_assoc($partsRes)) {
						$cid = mysqli_real_escape_string($connect, $part['component_id']);
						$resQ = mysqli_query($connect, "SELECT COALESCE(SUM(oi.quantity), 0) AS reserved FROM orderitem oi INNER JOIN salesorder so ON oi.order_id = so.order_id WHERE oi.component_id='$cid' AND so.status IN ('pending', 'paid')");
						$resRow = mysqli_fetch_assoc($resQ);
						$avail = (int)$part['on_hand'] - (int)$resRow['reserved'];
						if ($avail < 0) {
							$avail = 0;
						}
				?>
					<tr>
						<td><?php echo htmlspecialchars($part['name']); ?></td>
						<td><?php echo htmlspecialchars($part['sku']); ?></td>
						<td>
							<?php
								echo htmlspecialchars($part['category_name']);
								if (isset($part['socket_name'])) { echo " / " . htmlspecialchars($part['socket_name']); }
								if (isset($part['mem_name'])) { echo " / " . htmlspecialchars($part['mem_name']); }
							?>
						</td>
						<td>$<?php echo htmlspecialchars($part['unit_price']); ?></td>
						<td><?php echo $avail; ?></td>
					</tr>
				<?php } ?>
			</table>
		<?php } ?>
	</div>
<?php
	if (isset($_SESSION['alertMsg']) && $_SESSION['alertMsg'] != '') {
		$alertText = $_SESSION['alertMsg'];
		$_SESSION['alertMsg'] = '';
		echo "<script>window.onload = function() { setTimeout(function() { alert('$alertText'); }, 50); };</script>";
	}
?>
</body>
</html>
<?php mysqli_close($connect); ?>