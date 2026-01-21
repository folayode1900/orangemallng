<?php
session_start();
require_once './config.php';
header('Content-Type: application/json');

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Debug logging - Check if color is received
error_log("DEBUG POST: " . print_r($_POST, true));

if (isset($_POST['color'])) {
    error_log("PHP received color: " . $_POST['color']);
} else {
    error_log("PHP did NOT receive color field at all");
}

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'login']);
    exit;
}

$user_id = (int)$_SESSION['user_id'];

// Add to cart functionality
if (isset($_POST['add_to_cart'])) {
    $product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
    $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
    $color = isset($_POST['color']) ? trim($_POST['color']) : '';
    // Storage is no longer sent from frontend, we'll get it from product

    error_log("Add to cart - Product ID: $product_id, Quantity: $quantity, Color: '$color'");

    if ($product_id <= 0 || $quantity <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
        exit;
    }

    // Check product stock and get storage info
    $productCheck = $conn->prepare("SELECT stock_quantity, storage_size FROM products WHERE product_id = ?");
    $productCheck->bind_param('i', $product_id);
    $productCheck->execute();
    $productResult = $productCheck->get_result();

    if ($productResult->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Product not found']);
        exit;
    }

    $product = $productResult->fetch_assoc();
    $stock_quantity = (int)$product['stock_quantity'];
    $storage = $product['storage_size'] ?? ''; // Get storage from product

    if ($stock_quantity <= 0) {
        echo json_encode(['success' => false, 'message' => 'Product is out of stock']);
        exit;
    }

    if ($quantity > $stock_quantity) {
        echo json_encode(['success' => false, 'message' => 'Only ' . $stock_quantity . ' items available in stock']);
        exit;
    }

    // Check if user is logged in
    if (isset($_SESSION['user_id'])) {
        $user_id = (int)$_SESSION['user_id'];

        // Get or create user's cart
        $cartRes = $conn->query("SELECT cart_id FROM cart WHERE user_id = $user_id");
        if ($cartRes->num_rows === 0) {
            // Create new cart
            $stmt = $conn->prepare("INSERT INTO cart (user_id) VALUES (?)");
            $stmt->bind_param('i', $user_id);
            $stmt->execute();
            $cart_id = $conn->insert_id;
            $stmt->close();
        } else {
            $cart = $cartRes->fetch_assoc();
            $cart_id = (int)$cart['cart_id'];
        }

        // Check if product with same attributes already exists in cart
        $checkStmt = $conn->prepare("SELECT * FROM cart_items WHERE cart_id = ? AND product_id = ? AND color = ? AND storage = ?");
        $checkStmt->bind_param('iiss', $cart_id, $product_id, $color, $storage);
        $checkStmt->execute();
        $result = $checkStmt->get_result();

        if ($result->num_rows > 0) {
            $existingItem = $result->fetch_assoc();
            $newQuantity = $existingItem['quantity'] + $quantity;

            // Check if new quantity exceeds stock
            if ($newQuantity > $stock_quantity) {
                echo json_encode(['success' => false, 'message' => 'Cannot add more than available stock. You already have ' . $existingItem['quantity'] . ' in cart.']);
                exit;
            }

            // Update quantity
            $updateStmt = $conn->prepare("UPDATE cart_items SET quantity = ? WHERE cart_item_id = ?");
            $updateStmt->bind_param('ii', $newQuantity, $existingItem['cart_item_id']);
            $success = $updateStmt->execute();
            $updateStmt->close();
        } else {
            // Add new item with attributes (storage comes from product)
            $insertStmt = $conn->prepare("
                INSERT INTO cart_items (cart_id, product_id, quantity, storage, color) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $insertStmt->bind_param('iiiss', $cart_id, $product_id, $quantity, $storage, $color);
            $success = $insertStmt->execute();
            $insertStmt->close();
        }

        $checkStmt->close();

        if ($success) {
            // Update product stock
            $newStock = $stock_quantity - $quantity;
            $updateStock = $conn->prepare("UPDATE products SET stock_quantity = ? WHERE product_id = ?");
            $updateStock->bind_param('ii', $newStock, $product_id);
            $updateStock->execute();
            $updateStock->close();

            echo json_encode(['success' => true, 'message' => 'Added to cart', 'new_stock' => $newStock]);
        } else {
            error_log("Failed to add to cart: " . $conn->error);
            echo json_encode(['success' => false, 'message' => 'Failed to add to cart']);
        }
    } else {
        // For guest users - include storage from product
        echo json_encode([
            'success' => true, 
            'message' => 'guest', 
            'product_id' => $product_id, 
            'quantity' => $quantity, 
            'color' => $color, 
            'storage' => $storage, 
            'new_stock' => $stock_quantity - $quantity
        ]);
    }

    if (isset($_POST['color'])) {
    error_log("PHP received color: " . $_POST['color']);
} else {
    error_log("PHP did NOT receive color field at all");
}


    exit;
}

// Remove cart item
if (isset($_POST['remove_cart_item'])) {
    $cart_item_id = isset($_POST['cart_item_id']) ? (int)$_POST['cart_item_id'] : 0;

    if (!$cart_item_id) {
        echo json_encode(['success' => false, 'message' => 'Invalid cart item']);
        exit;
    }

    // First get the product ID and quantity from the cart item
    $getItemStmt = $conn->prepare("
        SELECT ci.product_id, ci.quantity 
        FROM cart_items ci
        WHERE ci.cart_item_id = ?
    ");
    $getItemStmt->bind_param('i', $cart_item_id);
    $getItemStmt->execute();
    $itemResult = $getItemStmt->get_result();

    if ($itemResult->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Cart item not found']);
        $getItemStmt->close();
        exit;
    }

    $item = $itemResult->fetch_assoc();
    $product_id = (int)$item['product_id'];
    $quantity = (int)$item['quantity'];
    $getItemStmt->close();

    // Verify the cart item belongs to the user and delete it
    $stmt = $conn->prepare("
        DELETE ci FROM cart_items ci
        JOIN cart c ON ci.cart_id = c.cart_id
        WHERE ci.cart_item_id = ? AND c.user_id = ?
    ");
    $stmt->bind_param('ii', $cart_item_id, $user_id);

    if ($stmt->execute()) {
        // Update product stock by adding back the quantity
        $updateStock = $conn->prepare("
            UPDATE products 
            SET stock_quantity = stock_quantity + ? 
            WHERE product_id = ?
        ");
        $updateStock->bind_param('ii', $quantity, $product_id);
        $updateStock->execute();
        $updateStock->close();

        echo json_encode(['success' => true, 'message' => 'Item removed from cart']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to remove item']);
    }
    $stmt->close();
    exit;
}

// Update cart quantity
if (isset($_POST['update_cart_quantity'])) {
    $cart_item_id = isset($_POST['cart_item_id']) ? (int)$_POST['cart_item_id'] : 0;
    $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;

    if (!$cart_item_id || $quantity < 1) {
        echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
        exit;
    }

    // First get the current quantity and product ID
    $getCurrentStmt = $conn->prepare("
        SELECT ci.product_id, ci.quantity as current_quantity 
        FROM cart_items ci
        WHERE ci.cart_item_id = ?
    ");
    $getCurrentStmt->bind_param('i', $cart_item_id);
    $getCurrentStmt->execute();
    $currentResult = $getCurrentStmt->get_result();

    if ($currentResult->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Cart item not found']);
        $getCurrentStmt->close();
        exit;
    }

    $currentItem = $currentResult->fetch_assoc();
    $product_id = (int)$currentItem['product_id'];
    $current_quantity = (int)$currentItem['current_quantity'];
    $getCurrentStmt->close();

    // Check product stock availability for the new quantity
    $stockCheck = $conn->prepare("SELECT stock_quantity FROM products WHERE product_id = ?");
    $stockCheck->bind_param('i', $product_id);
    $stockCheck->execute();
    $stockResult = $stockCheck->get_result();

    if ($stockResult->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Product not found']);
        exit;
    }

    $product = $stockResult->fetch_assoc();
    $stock_quantity = (int)$product['stock_quantity'];
    $stockCheck->close();

    // Calculate the difference in quantity
    $quantity_difference = $quantity - $current_quantity;

    // Check if the new quantity exceeds available stock
    if ($quantity_difference > 0 && $quantity_difference > $stock_quantity) {
        echo json_encode(['success' => false, 'message' => 'Only ' . $stock_quantity . ' items available in stock']);
        exit;
    }

    // Verify the cart item belongs to the user and update quantity
    $stmt = $conn->prepare("
        UPDATE cart_items ci
        JOIN cart c ON ci.cart_id = c.cart_id
        SET ci.quantity = ?
        WHERE ci.cart_item_id = ? AND c.user_id = ?
    ");
    $stmt->bind_param('iii', $quantity, $cart_item_id, $user_id);

    if ($stmt->execute()) {
        // Update product stock based on the quantity difference
        if ($quantity_difference != 0) {
            $updateStock = $conn->prepare("
                UPDATE products 
                SET stock_quantity = stock_quantity - ? 
                WHERE product_id = ?
            ");
            $updateStock->bind_param('ii', $quantity_difference, $product_id);
            $updateStock->execute();
            $updateStock->close();
        }

        echo json_encode(['success' => true, 'message' => 'Quantity updated']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update quantity']);
    }
    $stmt->close();
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action']);
