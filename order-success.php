<?php
session_start();
require_once 'config.php';

// Get order ID
if (!isset($_GET['order_id'])) {
    die("Invalid request");
}

$orderId = (int)$_GET['order_id'];

// Fetch order details
$orderQuery = $conn->prepare("SELECT * FROM orders WHERE order_id=?");
$orderQuery->bind_param("i", $orderId);
$orderQuery->execute();
$order = $orderQuery->get_result()->fetch_assoc();

if (!$order) {
    die("Order not found.");
}

// Fetch order items
$itemsQuery = $conn->prepare("SELECT * FROM order_items WHERE order_id=?");
$itemsQuery->bind_param("i", $orderId);
$itemsQuery->execute();
$itemsResult = $itemsQuery->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order Success</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="card shadow-lg">
            <div class="card-body text-center">
                <h1 class="text-success">🎉 Payment Successful!</h1>
                <p>Thank you <strong><?php echo htmlspecialchars($order['customer_name']); ?></strong> for your order.</p>
                <p>Your order ID is <strong>#<?php echo $order['order_id']; ?></strong></p>
                <p><span class="badge bg-success">Status: <?php echo $order['order_status']; ?></span></p>

                <h3 class="mt-4">Order Summary</h3>
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Qty</th>
                            <th>Price (₦)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($item = $itemsResult->fetch_assoc()) { ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                            <td><?php echo $item['quantity']; ?></td>
                            <td><?php echo number_format($item['price'], 2); ?></td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>

                <h4>Total: ₦<?php echo number_format($order['total_amount'], 2); ?></h4>

                <a href="shop.php" class="btn btn-primary mt-3">Continue Shopping</a>
            </div>
        </div>
    </div>
</body>
</html>
