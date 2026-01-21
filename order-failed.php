<?php
session_start();
require_once 'config.php';

// Optionally capture order_id from URL
$orderId = isset($_GET['order_id']) ? (int) $_GET['order_id'] : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payment Failed</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="card shadow-lg border-danger">
            <div class="card-body text-center">
                <h1 class="text-danger">❌ Payment Failed</h1>
                <p class="mt-3">
                    Unfortunately, your payment could not be processed.
                </p>
                <?php if ($orderId): ?>
                    <p>Your order ID is <strong>#<?php echo $orderId; ?></strong></p>
                <?php endif; ?>
                <p>Please try again or contact support if the problem persists.</p>

                <div class="mt-4">
                    <a href="checkout.php<?php echo $orderId ? '?order_id=' . $orderId : ''; ?>" class="btn btn-warning">
                        Try Again
                    </a>
                    <a href="shop.php" class="btn btn-secondary">
                        Continue Shopping
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
