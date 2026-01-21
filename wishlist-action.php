<?php
session_start();
require_once './config.php';
header('Content-Type: application/json');

// Debug logging
error_log("Wishlist action called: " . print_r($_POST, true));

if (!isset($_SESSION['user_id'])) {
    error_log("User not logged in for wishlist action");
    echo json_encode(['success' => false, 'message' => 'login']);
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$product_id = isset($_POST['product_id']) ? (int) $_POST['product_id'] : 0;
$remove = isset($_POST['remove']) ? (int) $_POST['remove'] : 0;

error_log("User ID: $user_id, Product ID: $product_id, Remove: $remove");

if (!$product_id) {
    error_log("Invalid product ID: $product_id");
    echo json_encode(['success' => false, 'message' => 'Invalid product']);
    exit;
}

if ($remove) {
    $stmt = $conn->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?");
    if ($stmt) {
        $stmt->bind_param('ii', $user_id, $product_id);
        if ($stmt->execute()) {
            $affected_rows = $stmt->affected_rows;
            error_log("Deleted $affected_rows rows from wishlist");
            echo json_encode(['success' => true, 'action' => 'removed', 'affected_rows' => $affected_rows]);
        } else {
            $error = $stmt->error;
            error_log("Failed to remove from DB: $error");
            echo json_encode(['success' => false, 'message' => 'Failed to remove from DB: ' . $error]);
        }
        $stmt->close();
    } else {
        $error = $conn->error;
        error_log("Database error: $error");
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $error]);
    }
} else {
    // Add to wishlist (ignore duplicates)
    $stmt = $conn->prepare("INSERT IGNORE INTO wishlist (user_id, product_id) VALUES (?, ?)");
    $stmt->bind_param('ii', $user_id, $product_id);
    if ($stmt->execute()) {
        error_log("Added to wishlist successfully");
        echo json_encode(['success' => true, 'action' => 'added']);
    } else {
        $error = $stmt->error;
        error_log("Failed to add to wishlist: $error");
        echo json_encode(['success' => false, 'message' => 'Failed to add: ' . $error]);
    }
    $stmt->close();
}
?>