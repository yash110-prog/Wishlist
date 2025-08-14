<?php
require 'config.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

$title = trim($_POST['title']);
$url = trim($_POST['url']);
$image_url = trim($_POST['image'] ?? '');
$user_id = $_SESSION['user_id'];

// Check if user_id column exists, otherwise use id column
$check_result = $conn->query("SHOW COLUMNS FROM wishlist LIKE 'user_id'");
if ($check_result->num_rows > 0) {
    // Use prepared statement to prevent SQL injection
    $stmt = $conn->prepare("INSERT INTO wishlist (user_id, title, link, image_url) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $user_id, $title, $url, $image_url);
} else {
    // Fallback to using id column as user_id
    $stmt = $conn->prepare("INSERT INTO wishlist (id, title, url, image_url) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $user_id, $title, $url, $image_url);
}

if ($stmt->execute()) {
    header("Location: index.php?success=item_added");
} else {
    header("Location: index.php?error=add_failed");
}

$stmt->close();
$conn->close();
?>
