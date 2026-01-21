<?php
// Start session at the very top
session_start();
require_once 'config.php';

$userName = '';
$userEmail = '';
$userPhone = '';
if (isset($_SESSION['user_id'])) {
    $userId = (int)$_SESSION['user_id'];
    $userRes = $conn->query("SELECT first_name, last_name, email, phone_number FROM users WHERE user_id = $userId LIMIT 1");
    if ($userRes && $userRes->num_rows > 0) {
        $user = $userRes->fetch_assoc();
        $userName = $user['first_name'] . ' ' . $user['last_name'];
        $userEmail = $user['email'];
        $userPhone = $user['phone_number'];
    }
} else {
    // Redirect non-logged-in users to login/signup
    header("Location: sign-up.php");
    exit;
}

if (isset($_GET['get_products']) || isset($_POST['get_products'])) {

    $ids = [];
    if (isset($_POST['ids'])) {
        $ids = $_POST['ids'];
    } elseif (isset($_GET['ids'])) {
        $ids = $_GET['ids'];
    }

    if (!is_array($ids)) {
        $ids = json_decode($ids, true);
    }

    if (!$ids || !is_array($ids)) {
        header('Content-Type: application/json');
        echo json_encode([]);
        exit;
    }

    $ids = array_map('intval', $ids);
    $idList = implode(',', $ids);

    $result = $conn->query("SELECT product_id, product_name, price, discount, images FROM products WHERE product_id IN ($idList)");
    $products = [];

    while ($row = $result->fetch_assoc()) {
        $images = json_decode($row['images'], true);
        // Fix the image path - add ./admin-dashboard/ before the uploads path
        $row['image_url'] = is_array($images) && count($images) > 0 ? './admin-dashboard/' . $images[0] : 'https://via.placeholder.com/70';

        // Calculate discounted price
        $row['original_price'] = $row['price'];
        if ($row['discount'] > 0) {
            $row['price'] = $row['price'] * (1 - ($row['discount'] / 100));
        }

        unset($row['images']);
        $products[] = $row;
    }

    header('Content-Type: application/json');
    echo json_encode($products);
    exit;
}

// --- Fetch DB cart items for logged-in users ---
$cartItems = [];
$cartTotal = 0;
$cartCount = 0;
$cartSubtotal = 0;
$totalDiscount = 0;
$userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

if ($userId) {
    // Get user's cart
    $cartRes = $conn->query("SELECT cart_id FROM cart WHERE user_id = $userId");
    if ($cartRes->num_rows > 0) {
        $cart = $cartRes->fetch_assoc();
        $cartId = (int)$cart['cart_id'];

        // Get cart items with product details
        $cartItemsRes = $conn->query("
            SELECT ci.*, p.product_name, p.price, p.discount, p.images 
            FROM cart_items ci 
            JOIN products p ON ci.product_id = p.product_id 
            WHERE ci.cart_id = $cartId
        ");

        while ($item = $cartItemsRes->fetch_assoc()) {
            $images = json_decode($item['images'], true);
            // Fix the image path - add ./admin-dashboard/ before the uploads path
            $item['image_url'] = is_array($images) && count($images) > 0 ? './admin-dashboard/' . $images[0] : 'https://via.placeholder.com/70';

            // Calculate prices with discount
            $item['original_price'] = $item['price'];
            if ($item['discount'] > 0) {
                $item['price'] = $item['price'] * (1 - ($item['discount'] / 100));
            }

            $item['subtotal'] = $item['price'] * $item['quantity'];
            $item['original_subtotal'] = $item['original_price'] * $item['quantity'];
            $item['item_discount'] = $item['original_subtotal'] - $item['subtotal'];

            $cartSubtotal += $item['original_subtotal'];
            $cartTotal += $item['subtotal'];
            $totalDiscount += $item['item_discount'];
            $cartCount += $item['quantity'];
            unset($item['images']);
            $cartItems[] = $item;
        }
    }
}

// Calculate shipping (example: $9.99 if total < 100, otherwise free)
$shipping = $cartTotal > 0 ?
    ($cartTotal < 10000 ? 2500 : ($cartTotal < 25000 ? 1500 : ($cartTotal < 50000 ? 800 : 0))) : 0;

// Calculate tax (10% of subtotal)
$tax = $cartSubtotal * 0.1;
$grandTotal = $cartTotal + $shipping + $tax;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['proceed_to_payment'])) {
    $userId = (int)$_SESSION['user_id'];

    // Collect shipping info
    $address = $_POST['address'];
    $apartment = $_POST['apartment'] ?? '';
    $city = $_POST['city'];
    $state = $_POST['state'];
    $zip = $_POST['zip'];

    // Fetch cart items
    $cartRes = $conn->query("SELECT ci.*, p.price, p.discount 
                             FROM cart_items ci 
                             JOIN products p ON ci.product_id = p.product_id 
                             WHERE ci.cart_id = (SELECT cart_id FROM cart WHERE user_id=$userId LIMIT 1)");

    $totalAmount = 0;
    $cartItems = [];
    while ($row = $cartRes->fetch_assoc()) {
        $price = $row['price'] * (1 - ($row['discount'] / 100));
        $subtotal = $price * $row['quantity'];
        $totalAmount += $subtotal;
        $cartItems[] = [
            'product_id' => $row['product_id'],
            'quantity' => $row['quantity'],
            'storage' => $row['storage'],
            'color' => $row['color'],
            'price' => $price
        ];
    }

    // Add shipping fee
    $shipping = ($totalAmount < 10000) ? 2500 : (($totalAmount < 25000) ? 1500 : (($totalAmount < 50000) ? 800 : 0));
    $totalAmount += $shipping;

    // Insert order
    $stmt = $conn->prepare("INSERT INTO orders (user_id, order_status, total_amount, shipping_address, shipping_apartment, shipping_city, shipping_state, shipping_zip) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isdsssss", $userId, $orderStatus, $totalAmount, $address, $apartment, $city, $state, $zip);

    $orderStatus = 'Pending';
    $stmt->execute();

    $orderId = $stmt->insert_id;

    // Insert order items
    $stmtItem = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, storage, color, price) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($cartItems as $item) {
        $stmtItem->bind_param("iiissi", $orderId, $item['product_id'], $item['quantity'], $item['storage'], $item['color'], $item['price']);
        $stmtItem->execute();
    }

    // Clear user cart
    $conn->query("DELETE FROM cart_items WHERE cart_id = (SELECT cart_id FROM cart WHERE user_id=$userId)");
    $conn->query("DELETE FROM cart WHERE user_id=$userId");

    // Redirect to same page with orderId
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'order_id' => $orderId
    ]);
    exit;
}

$firstName = isset($user['first_name']) ? $user['first_name'] : '';
$lastName  = isset($user['last_name']) ? $user['last_name'] : '';
$email     = !empty($userEmail) ? $userEmail : '';
$phone     = !empty($userPhone) ? $userPhone : '';

if (!empty($_GET['payment_order_id'])) {
    $orderId = (int)$_GET['payment_order_id'];
    $orderRes = $conn->query("SELECT total_amount FROM orders WHERE order_id=$orderId LIMIT 1");
    $order = $orderRes->fetch_assoc();
    $amountKobo = $order['total_amount'] * 100;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Orange Store</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Poppins:wght@300;400;500;600&family=Roboto+Mono:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./assets/css/index.css">
    <link rel="stylesheet" href="./assets/css/checkout.css">


      <link rel="icon" type="image/x-icon" href="/favicon/favicon.ico">
  <!-- PNG icons -->
  <link rel="icon" type="image/png" sizes="16x16" href="/favicon/favicon-16x16.png">
  <link rel="icon" type="image/png" sizes="32x32" href="favicon/favicon-32x32.png">
  <!-- Apple Touch Icon (iOS devices) -->
  <link rel="apple-touch-icon" href="/favicon/apple-touch-icon.png">
  <!-- Android/Chrome icons -->
  <link rel="icon" type="image/png" sizes="192x192" href="/favicon/android-chrome-192x192.png">
  <link rel="icon" type="image/png" sizes="512x512" href="/favicon/android-chrome-512x512.png">
  <!-- Manifest file (for PWA support) -->
  <link rel="manifest" href="site.webmanifest">

  <meta name="theme-color" content="#ffffff">
</head>

<body>

    <!-- Include Header -->
    <?php include './components/header.php'; ?>
 <style>
    .navbar-custom .dropdown-menu.mega {
        display: none;
        /* grid-template-columns: repeat(3, minmax(200px, 1fr)); */
        grid-template-columns: 1fr 1fr 1fr;
        /* gap: 20px; */
        width: 400px;
        padding: 20px;
}

  </style>

    <div class="container py-5 checkout-container">
        <div class="checkout-progress">
            <div class="progress-step completed" id="step-cart">
                <div class="step-icon"><i class="bi bi-cart"></i></div>
                <div class="step-label">Cart</div>
            </div>
            <div class="progress-step" id="step-info">
                <div class="step-icon">2</div>
                <div class="step-label">Information</div>
            </div>
            <div class="progress-step" id="step-payment">
                <div class="step-icon">3</div>
                <div class="step-label">Payment</div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-8">
                <!-- Cart Section -->
                <div class="checkout-section active" id="cart-section">
                    <div class="card checkout-card">
                        <div class="card-header bg-white py-3">
                            <h5 class="mb-0">
                                Your Cart
                                <?php echo $cartCount > 0 ? "(" . $cartCount . " item" . ($cartCount > 1 ? "s" : "") . ")" : ""; ?>
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php if ($cartCount > 0): ?>
                                <?php foreach ($cartItems as $item): ?>
                                    <div class="cart-item d-flex align-items-center mb-4 pb-3 border-bottom">
                                        <img src="<?php echo $item['image_url']; ?>"
                                            alt="<?php echo $item['product_name']; ?>"
                                            class="cart-item-img me-3"
                                            style="width: 80px; height: 80px; object-fit: cover;">
                                        <div class="flex-grow-1">
                                            <h6 class="mb-1"><?php echo $item['product_name']; ?></h6>
                                            <div class="cart-item-options small text-muted">
                                                <?php if (!empty($item['storage'])): ?>
                                                    Storage: <?php echo $item['storage']; ?>
                                                <?php endif; ?>
                                                <?php if (!empty($item['color'])): ?>
                                                    <?php if (!empty($item['storage'])): ?> | <?php endif; ?>
                                                    Color: <?php echo $item['color']; ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="text-end">
                                            <?php if (!empty($item['discount']) && $item['discount'] > 0): ?>
                                                <div class="original-price mb-1 text-decoration-line-through text-muted">
                                                    ₦<?php echo number_format($item['original_price'], 2); ?>
                                                </div>
                                                <div class="fw-bold mb-1 text-danger">
                                                    ₦<?php echo number_format($item['price'], 2); ?>
                                                    <span class="discount-badge">-<?php echo $item['discount']; ?>%</span>
                                                </div>
                                            <?php else: ?>
                                                <div class="fw-bold mb-1">
                                                    ₦<?php echo number_format($item['price'], 2); ?>
                                                </div>
                                            <?php endif; ?>
                                            <div class="text-muted">Qty: <?php echo $item['quantity']; ?></div>
                                            <div class="fw-semibold mt-1">
                                                Subtotal: ₦<?php echo number_format($item['subtotal'], 2); ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>

                                <!-- ✅ Order Summary -->
                                <!-- <div class="order-summary mt-4 p-3 border rounded bg-light">
                                    <h6 class="fw-bold mb-3">Order Summary</h6>
                                    <div class="d-flex justify-content-between">
                                        <span>Subtotal (<?php echo $cartCount; ?> item<?php echo $cartCount > 1 ? "s" : ""; ?>)</span>
                                        <span>₦<?php echo number_format($cartSubtotal, 2); ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between text-success">
                                        <span>Discount</span>
                                        <span>-₦<?php echo number_format($totalDiscount, 2); ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between">
                                        <span>Tax (10%)</span>
                                        <span>₦<?php echo number_format($tax, 2); ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between">
                                        <span>Shipping</span>
                                        <span><?php echo $shipping > 0 ? "₦" . number_format($shipping, 2) : "Free"; ?></span>
                                    </div>
                                    <hr>
                                    <div class="d-flex justify-content-between fw-bold fs-5">
                                        <span>Total</span>
                                        <span>₦<?php echo number_format($grandTotal, 2); ?></span>
                                    </div>
                                </div> -->

                                <!-- Buttons -->
                                <div class="d-flex justify-content-between pt-3">
                                    <a href="index.php" class="btn btn-outline-primary">
                                        <i class="bi bi-arrow-left"></i> Continue Shopping
                                    </a>
                                    <button type="button" class="btn btn-primary" id="proceed-to-info">
                                        Proceed to Information <i class="bi bi-arrow-right"></i>
                                    </button>
                                </div>
                            <?php else: ?>
                                <div class="empty-cart text-center py-5">
                                    <i class="bi bi-cart-x fs-1 mb-3"></i>
                                    <h5>Your cart is empty</h5>
                                    <p>Browse our products and add items to your cart</p>
                                    <a href="index.php" class="btn btn-primary">Start Shopping</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Information Section -->
                <div class="checkout-section" id="info-section">
                    <div class="card checkout-card">
                        <div class="card-header bg-white py-3">
                            <h5 class="mb-0">Contact Information</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label for="email" class="form-label required">Email address</label>
                                <input type="email" class="form-control" id="email" value="<?php echo htmlspecialchars($userEmail); ?>" readonly>
                                <div class="error-message">Please enter a valid email address</div>
                            </div>
                            <div class="form-check mb-4">
                                <input class="form-check-input" type="checkbox" id="newsletter">
                                <label class="form-check-label" for="newsletter">
                                    Keep me updated with news and exclusive offers
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="card checkout-card">
                        <div class="card-header bg-white py-3">
                            <h5 class="mb-0">Shipping Address</h5>
                        </div>
                        <div class="card-body">
                            <form id="info-form" method="POST" action="">
                                <input type="hidden" name="proceed_to_payment" value="1">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="firstName" class="form-label required">First name</label>
                                        <input type="text" class="form-control" id="firstName" value="<?php echo htmlspecialchars($user['first_name']); ?>" readonly>
                                        <div class="error-message">Please enter your first name</div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="lastName" class="form-label required">Last name</label>
                                        <input type="text" class="form-control" id="lastName" value="<?php echo htmlspecialchars($user['last_name']); ?>" readonly>
                                        <div class="error-message">Please enter your last name</div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="address" class="form-label required">Address</label>
                                    <input type="text" class="form-control" id="address" name="address" required>
                                    <div class="error-message">Please enter your address</div>
                                </div>
                                <div class="mb-3">
                                    <label for="apartment" class="form-label">Apartment, suite, etc. (optional)</label>
                                    <input type="text" class="form-control" id="apartment" name="apartment">
                                </div>
                                <div class="row">
                                    <div class="col-md-5 mb-3">
                                        <label for="city" class="form-label required">City</label>
                                        <input type="text" class="form-control" id="city" name="city" required>
                                        <div class="error-message">Please enter your city</div>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label for="state" class="form-label required">State</label>
                                        <select class="form-select" id="state" name="state" required>
                                            <option value="">Select state</option>
                                            <option value="Lagos">Lagos</option>
                                            <option value="Abuja">Abuja</option>
                                            <option value="Kano">Kano</option>
                                            <option value="Rivers">Rivers</option>
                                            <option value="Oyo">Oyo</option>
                                        </select>
                                        <div class="error-message">Please select your state</div>
                                    </div>
                                    <div class="col-md-2 mb-3">
                                        <label for="zipCode" class="form-label required">ZIP</label>
                                        <input type="text" class="form-control" id="zipCode" name="zip" required>
                                        <div class="error-message">Please enter your ZIP code</div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="phone" class="form-label required">Phone number</label>
                                    <input type="tel" class="form-control" id="phone" value="<?php echo htmlspecialchars($userPhone); ?>" readonly>
                                    <div class="error-message">Please enter your phone number</div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between mb-3">
                        <button type="button" class="btn btn-outline-secondary" id="back-to-cart">
                            <i class="bi bi-arrow-left"></i> Back to Cart
                        </button>
                        <button type="button" class="btn btn-primary" id="proceed-to-payment">
                            Continue to Payment <i class="bi bi-arrow-right"></i>
                        </button>
                    </div>
                </div>

                <!-- Payment Section -->
                <div class="checkout-section" id="payment-section">
                    <div class="card checkout-card">
                        <div class="card-header bg-white py-3">
                            <h5 class="mb-0">Payment Method</h5>
                        </div>
                        <div class="card-body">
                            <div class="payment-option selected" data-method="card">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="paymentMethod" id="paystackCard" checked>
                                    <label class="form-check-label fw-bold" for="paystackCard">
                                        Pay with Paystack
                                    </label>
                                </div>
                                <p class="mt-2 text-muted">Secure payment with your debit/credit card</p>
                            </div>

                            <div class="payment-option" data-method="bank">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="paymentMethod" id="bankTransfer">
                                    <label class="form-check-label fw-bold" for="bankTransfer">
                                        Bank Transfer
                                    </label>
                                </div>
                                <p class="mt-2 text-muted">Make payment directly to our bank account</p>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between mt-3">
                        <button type="button" class="btn btn-outline-secondary" id="back-to-info">
                            <i class="bi bi-arrow-left"></i> Back to Information
                        </button>
                        <button id="paystack-pay-button" class="btn btn-primary btn-lg px-5">
                            Pay Now ₦<?php echo number_format($grandTotal, 2); ?>
                        </button>
                    </div>
                </div>

            </div>

            <!-- Order Summary - Always Visible -->
            <div class="col-lg-4">
                <div class="card checkout-card sticky-top" style="top: 20px;">
                    <div class="card-header bg-white py-3">
                        <h5 class="mb-0">Order Summary</h5>
                    </div>
                    <div class="card-body">
                        <?php foreach ($cartItems as $item): ?>
                            <div class="order-summary-item mb-2">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="mb-1"><?php echo $item['product_name']; ?></h6>
                                        <small class="text-muted">Quantity: <?php echo $item['quantity']; ?></small>
                                    </div>
                                    <div class="text-end">
                                        <div class="fw-bold">₦<?php echo number_format($item['subtotal'], 2); ?></div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <hr>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal</span>
                            <span>₦<?php echo number_format($cartSubtotal, 2); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Discount</span>
                            <span class="text-success">-₦<?php echo number_format($totalDiscount, 2); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Shipping</span>
                            <span><?php echo $shipping > 0 ? "₦" . number_format($shipping, 2) : "Free"; ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Tax</span>
                            <span>₦<?php echo number_format($tax, 2); ?></span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between fw-bold fs-5">
                            <span>Total</span>
                            <span>₦<?php echo number_format($grandTotal, 2); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include './components/footer.php'; ?>

    <!-- Paystack Inline JS -->
    <script src="https://js.paystack.co/v1/inline.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            let currentStep = 'cart';

            // Show a given step and update progress indicators
            function showStep(step) {
                document.querySelectorAll('.checkout-section').forEach(section => section.classList.remove('active'));
                document.getElementById(`${step}-section`).classList.add('active');

                document.querySelectorAll('.progress-step').forEach(stepEl => stepEl.classList.remove('active', 'completed'));

                if (step === 'cart') {
                    document.getElementById('step-cart').classList.add('active');
                } else if (step === 'info') {
                    document.getElementById('step-cart').classList.add('completed');
                    document.getElementById('step-info').classList.add('active');
                } else if (step === 'payment') {
                    document.getElementById('step-cart').classList.add('completed');
                    document.getElementById('step-info').classList.add('completed');
                    document.getElementById('step-payment').classList.add('active');
                }

                currentStep = step;
            }

            // --- Step Navigation ---
            document.getElementById('proceed-to-info').addEventListener('click', function() {
                showStep('info');
            });

            document.getElementById('back-to-cart').addEventListener('click', function() {
                showStep('cart');
            });

            document.getElementById('proceed-to-payment').addEventListener('click', function(e) {
                e.preventDefault();
                const infoForm = document.getElementById('info-form');
                const formData = new FormData(infoForm);

                // Validate fields first
                let isValid = true;
                infoForm.querySelectorAll('[required]').forEach(field => {
                    if (!field.value.trim()) {
                        isValid = false;
                        field.classList.add('is-invalid');
                    } else {
                        field.classList.remove('is-invalid');
                    }
                });
                if (!isValid) return;

                // Submit via fetch
                fetch('checkout.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            window.orderId = data.order_id; // Save globally for Paystack
                            showStep('payment'); // Move to payment section
                        } else {
                            alert('Failed to save order: ' + (data.error || 'Unknown'));
                        }
                    });
            });

            document.getElementById('back-to-info').addEventListener('click', function() {
                showStep('info');
            });

            // --- Payment Option Selection ---
            const paymentOptions = document.querySelectorAll('.payment-option');
            paymentOptions.forEach(option => {
                option.addEventListener('click', function() {
                    paymentOptions.forEach(opt => opt.classList.remove('selected'));
                    this.classList.add('selected');
                    const radio = this.querySelector('input[type="radio"]');
                    radio.checked = true;
                });
            });

            // --- Paystack Payment ---
          
            document.getElementById("paystack-pay-button").addEventListener("click", function(e) {
    e.preventDefault();

    let handler = PaystackPop.setup({
        key: "pk_test_6c4ddca4b5a95515134e605b85c537558dae6652", // your test public key
        email: "<?php echo $userEmail; ?>",
        amount: <?php echo $grandTotal * 100; ?>, // in kobo
        currency: "NGN",
        ref: "ORD_" + Math.floor((Math.random() * 1000000000) + 1), // unique reference
        onClose: function(){
            alert('Payment window closed.');
        },

        callback: function(response) {
    // Send reference to server for verification
    fetch("save_payment.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
            order_id: <?php echo isset($orderId) ? $orderId : 0; ?>,
            reference: response.reference
        })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            // Redirect to success page with order ID
            window.location.href = "order-success.php?order_id=<?php echo isset($orderId) ? $orderId : 0; ?>";
        } else {
            // Redirect to failed page with order ID
            window.location.href = "order-failed.php?order_id=<?php echo isset($orderId) ? $orderId : 0; ?>";
        }
    })
    .catch(() => {
        // Network error fallback
        window.location.href = "order-failed.php?order_id=<?php echo isset($orderId) ? $orderId : 0; ?>";
    });
}


    });

    handler.openIframe();
});







        });
    </script>

</body>

</html>