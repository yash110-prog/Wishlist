<?php
require 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Check if item ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php?error=invalid_item");
    exit;
}

$item_id = (int)$_GET['id'];

// Check if user_id column exists, otherwise use id column
$check_result = $conn->query("SHOW COLUMNS FROM wishlist LIKE 'user_id'");
if ($check_result->num_rows > 0) {
    // Delete the item (only if it belongs to the current user)
    $stmt = $conn->prepare("DELETE FROM wishlist WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $item_id, $user_id);
} else {
    // Fallback to using id column as user_id
    $stmt = $conn->prepare("DELETE FROM wishlist WHERE id = ? AND id = ?");
    $stmt->bind_param("ii", $item_id, $user_id);
}

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        header("Location: index.php?success=item_deleted");
    } else {
        header("Location: index.php?error=item_not_found");
    }
} else {
    header("Location: index.php?error=delete_failed");
}

$stmt->close();
$conn->close();
?> 