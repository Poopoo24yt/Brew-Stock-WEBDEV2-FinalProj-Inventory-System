<?php
$conn = new mysqli("localhost", "root", "", "inventorysystemdb");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
