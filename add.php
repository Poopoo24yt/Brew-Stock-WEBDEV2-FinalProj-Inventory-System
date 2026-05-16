<?php
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
		$product_name = isset($_POST['product_name']) ? trim($_POST['product_name']) : '';
		$category = isset($_POST['category']) ? trim($_POST['category']) : '';
		$quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 0;
		$price = isset($_POST['price']) ? (float)$_POST['price'] : 0.0;

		if ($product_name === '' || $category === '' || $quantity <= 0 || $price <= 0) {
				$error = 'Please provide valid product name, category, quantity and price.';
		} else {
				$stmt = $conn->prepare("INSERT INTO products (product_name, category, quantity, price, date) VALUES (?, ?, ?, ?, CURDATE())");
				if ($stmt) {
						$stmt->bind_param('ssid', $product_name, $category, $quantity, $price);
						if ($stmt->execute()) {
								$stmt->close();
								header('Location: inventory.php');
								exit;
						} else {
								$error = 'Database error: failed to insert product.';
						}
				} else {
						$error = 'Database error: prepare failed.';
				}
		}
}
?>