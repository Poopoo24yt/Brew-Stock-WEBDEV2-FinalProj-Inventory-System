<?php
include 'db.php';

$id = null;
if (isset($_POST['product_id']) && is_numeric($_POST['product_id'])) {
    $id = (int) $_POST['product_id'];
} elseif (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = (int) $_GET['id'];
}

if (!$id) {
    header('Location: inventory.php');
    exit;
}

$result = $conn->query("SELECT * FROM products WHERE id=$id");
$row = $result->fetch_assoc();

if (!$row) {
    header('Location: inventory.php');
    exit;
}

if (isset($_POST['edit_product'])) {
    $product_name = $_POST['product_name'];
    $category = $_POST['category'];
    $quantity = $_POST['quantity'];
    $price = $_POST['price'];

    $conn->query("UPDATE products SET product_name='$product_name', category='$category', quantity=$quantity, price=$price WHERE id=$id");
    header("Location: inventory.php");
    exit;
}
?>