<?php
// Start session at the very top

if (isset($_GET['get_products']) || isset($_POST['get_products'])) {
  require_once '../config.php';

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

  $result = $conn->query("SELECT product_id, product_name, price, images FROM products WHERE product_id IN ($idList)");
  $products = [];

  while ($row = $result->fetch_assoc()) {
    $images = json_decode($row['images'], true);
    // Fix the image path - add ./admin-dashboard/ before the uploads path
    $row['image_url'] = is_array($images) && count($images) > 0 ? './admin-dashboard/' . $images[0] : 'https://via.placeholder.com/70';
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
$userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

if ($userId) {
  // Get user's cart
  $cartRes = $conn->query("SELECT cart_id FROM cart WHERE user_id = $userId");
  if ($cartRes->num_rows > 0) {
    $cart = $cartRes->fetch_assoc();
    $cartId = (int)$cart['cart_id'];

    // Get cart items with product details
    $cartItemsRes = $conn->query("
            SELECT ci.*, p.product_name, p.price, p.images 
            FROM cart_items ci 
            JOIN products p ON ci.product_id = p.product_id 
            WHERE ci.cart_id = $cartId
        ");

    while ($item = $cartItemsRes->fetch_assoc()) {
      $images = json_decode($item['images'], true);
      // Fix the image path - add ./admin-dashboard/ before the uploads path
      $item['image_url'] = is_array($images) && count($images) > 0 ? './admin-dashboard/' . $images[0] : 'https://via.placeholder.com/70';
      $item['subtotal'] = $item['price'] * $item['quantity'];
      $cartTotal += $item['subtotal'];
      $cartCount += $item['quantity'];
      unset($item['images']);
      $cartItems[] = $item;
    }
  }
}

// Calculate shipping (example: $9.99 if total < 100, otherwise free)
$shipping = $cartTotal > 0 ?
  ($cartTotal < 10000 ? 2500 : ($cartTotal < 25000 ? 1500 : ($cartTotal < 50000 ? 800 : 0))) : 0;
$grandTotal = $cartTotal + $shipping;

// --- Fetch categories ---
$categories = [];
$catResult = $conn->query("SELECT * FROM categories WHERE status = 'active' ORDER BY category_name ASC");
while ($cat = $catResult->fetch_assoc()) {
  $catId = (int)$cat['category_id'];
  $subResult = $conn->query("SELECT * FROM sub_categories WHERE category_id = $catId AND status = 'active' ORDER BY sub_category_name ASC");
  $subCategories = [];
  while ($sub = $subResult->fetch_assoc()) {
    $subCategories[] = $sub;
  }
  $categories[] = [
    "id" => $catId,
    "name" => $cat['category_name'],
    "slug" => $cat['slug'],
    "sub_categories" => $subCategories
  ];
}

// --- Fetch DB wishlist items for logged-in users ---
$wishlistItems = [];
if ($userId) {
  $res = $conn->query("
        SELECT p.product_id, p.product_name, p.price, p.images, p.stock_quantity
        FROM wishlist w
        JOIN products p ON w.product_id = p.product_id
        WHERE w.user_id = $userId
    ");
  while ($row = $res->fetch_assoc()) {
    $images = json_decode($row['images'], true);
    // Fix the image path - add ./admin-dashboard/ before the uploads path
    $row['image_url'] = is_array($images) && count($images) > 0 ? './admin-dashboard/' . $images[0] : 'https://via.placeholder.com/70';

    // Determine stock status
    $row['stock_status'] = ($row['stock_quantity'] > 0) ? 'In Stock' : 'Out of Stock';
    $row['stock_class'] = ($row['stock_quantity'] > 0) ? 'text-success' : 'text-danger';
    $row['stock_icon'] = ($row['stock_quantity'] > 0) ? 'bi-check-circle' : 'bi-x-circle';

    unset($row['images']);
    unset($row['stock_quantity']);
    $wishlistItems[$row['product_id']] = $row; // associative array
  }
}

// --- Fetch user details and orders for logged-in users ---
$userDetails = null;
$userOrders = [];
$userAddresses = [];

if ($userId) {
  // Get user details
  $userRes = $conn->query("SELECT * FROM users WHERE user_id = $userId");
  if ($userRes->num_rows > 0) {
    $userDetails = $userRes->fetch_assoc();
  }

  // Get user orders
  $ordersRes = $conn->query("
        SELECT * FROM orders 
        WHERE user_id = $userId 
        ORDER BY created_at DESC 
        LIMIT 5
    ");
  while ($order = $ordersRes->fetch_assoc()) {
    $userOrders[] = $order;

    // Extract address from order if it exists
    if (!empty($order['shipping_address'])) {
      $addressKey = md5($order['shipping_address'] . $order['shipping_city'] . $order['shipping_state'] . $order['shipping_zip']);

      if (!isset($userAddresses[$addressKey])) {
        $userAddresses[$addressKey] = [
          'address' => $order['shipping_address'],
          'apartment' => $order['shipping_apartment'],
          'city' => $order['shipping_city'],
          'state' => $order['shipping_state'],
          'zip' => $order['shipping_zip'],
          'used_in_orders' => []
        ];
      }

      $userAddresses[$addressKey]['used_in_orders'][] = $order['order_id'];
    }
  }
}

?>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
<link rel="icon" type="image/x-icon" href="../favicon/favicon.ico">
<!-- Overlay for mobile -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- Left Sidebar -->
<div class="sidebar" id="leftSidebar">
  <a href="#" class="nav-link"><i class="bi bi-grid"></i><span>All Categories</span></a>

  <?php foreach ($categories as $cat): ?>
    <?php if (!empty($cat['sub_categories'])): ?>
      <!-- Category with dropdown -->
      <div class="nav-item dropdown">
        <a href="#" class="nav-link dropdown-toggle">
          <i class="bi bi-folder"></i><span><?= htmlspecialchars($cat['name']) ?></span>
        </a>
        <ul class="dropdown-menu">
          <?php foreach ($cat['sub_categories'] as $sub): ?>
            <li>
              <a class="dropdown-item" href="categories.php?slug=<?= urlencode($cat['slug']) ?>">
                <?= htmlspecialchars($sub['sub_category_name']) ?>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php else: ?>
      <!-- Category without dropdown -->
      <a class="nav-link" href="categories.php?slug=<?= urlencode($cat['slug']) ?>">
        <i class="bi bi-folder"></i><span><?= htmlspecialchars($cat['name']) ?></span>
      </a>
    <?php endif; ?>
  <?php endforeach; ?>

  <a class="nav-link" href="blog.php"><i class="bi bi-newspaper"></i> <span>Blog</span></a>
  <a class="nav-link" href="help.php"><i class="bi bi-question-circle"></i> <span>Help</span></a>
</div>

<!-- Right Sidebar (Cart) -->
<div class="right-sidebar" id="cartSidebar">
  <div class="sidebar-header">
    <h5>Your Cart (<span id="cartCount"><?php echo $cartCount; ?></span>)</h5>
    <button class="close-btn" id="closeCart">&times;</button>
  </div>

  <div class="cart-items" id="cartItems">
    <?php if (count($cartItems) > 0): ?>
      <?php foreach ($cartItems as $item): ?>
        <div class="cart-item" data-product-id="<?= htmlspecialchars($item['product_id']) ?>" data-cart-item-id="<?= htmlspecialchars($item['cart_item_id']) ?>">
          <a href="product-details.php?id=<?= htmlspecialchars($item['product_id']) ?>" class="wishlist-product-link">
            <img src="<?= htmlspecialchars($item['image_url']) ?>" alt="Product">
          </a>
          <div class="cart-item-details">
            <a href="product-details.php?id=<?= htmlspecialchars($item['product_id']) ?>" class="wishlist-product-link">
              <div class="cart-item-title"><?= htmlspecialchars($item['product_name']) ?></div>
            </a>
            <div class="cart-item-price">₦<?= htmlspecialchars($item['price']) ?></div>
            <div class="quantity-controls">
              <button class="quantity-btn minus" data-action="decrease">-</button>
              <span class="quantity">Qty: <?= htmlspecialchars($item['quantity']) ?></span>
              <button class="quantity-btn plus" data-action="increase">+</button>
            </div>
          </div>
          <button class="item-remove"><i class="bi bi-x-circle"></i></button>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <p class="text-center p-3">Your user cart is empty log in and sync.</p>
    <?php endif; ?>
  </div>

  <div class="cart-total">
    <div class="d-flex justify-content-between">
      <strong>Subtotal:</strong>
      <strong id="cartSubtotal">₦<?= number_format($cartTotal, 2) ?></strong>
    </div>
    <div class="d-flex justify-content-between">
      <span>Shipping:</span>
      <span id="cartShipping">₦<?= number_format($shipping, 2) ?></span>
    </div>
    <div class="d-flex justify-content-between mt-2">
      <strong>Total:</strong>
      <strong id="cartGrandTotal">₦<?= number_format($grandTotal, 2) ?></strong>
    </div>
    <a href="checkout.php" class="btn btn-primary checkout-btn mb-2">
      Proceed to Checkout
    </a>

    <!-- <button class="btn btn-outline-primary view-cart-btn">View Full Cart</button> -->
  </div>
</div>

<!-- Right Sidebar (Wishlist) -->
<div class="right-sidebar" id="wishlistSidebar">
  <div class="sidebar-header">
    <h5>Your Wishlist (<span id="wishlistCount"><?php echo count($wishlistItems); ?></span>)</h5>
    <button class="close-btn" id="closeWishlist">&times;</button>
  </div>

  <div class="wishlist-items" id="wishlistItems">
    <?php foreach ($wishlistItems as $item): ?>
      <div class="wishlist-item db-item" data-product-id="<?= htmlspecialchars($item['product_id']) ?>">
        <a href="product-details.php?id=<?= htmlspecialchars($item['product_id']) ?>" class="wishlist-product-link">
          <img src="<?= htmlspecialchars($item['image_url']) ?>" alt="Product">
        </a>
        <div class="wishlist-item-details">
          <a href="product-details.php?id=<?= htmlspecialchars($item['product_id']) ?>" class="wishlist-product-link">
            <div class="wishlist-item-title"><?= htmlspecialchars($item['product_name']) ?></div>
          </a>
          <div class="wishlist-item-price">₦<?= htmlspecialchars($item['price']) ?></div>
          <div class="stock-status <?= $item['stock_class'] ?>">
            <i class="bi <?= $item['stock_icon'] ?> me-1"></i>
            <?= $item['stock_status'] ?>
          </div>
        </div>
        <button class="item-remove"><i class="bi bi-x-circle"></i></button>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="wishlist-total">
    <!-- <button class="btn btn-outline-primary view-wishlist-btn">View Full Wishlist</button> -->
  </div>
</div>

<!-- Right Sidebar (Profile) -->
<div class="right-sidebar" id="profileSidebar">
  <div class="sidebar-header">
    <h5>My Account</h5>
    <button class="close-btn" id="closeProfile">&times;</button>
  </div>

  <div class="profile-content">
    <?php if ($userDetails): ?>
      <!-- User Details Section -->
      <div class="profile-section">
        <div class="user-info text-center mb-4">
          <div class="user-avatar mb-3">
            <?php if ($userId): ?>
              <!-- Display default profile picture for logged-in users -->
              <img src="./assets/images/profile-pic.jpg" alt="Profile Picture" class="rounded-circle" style="width: 150px; height: 150px; object-fit: cover;">
            <?php else: ?>
              <!-- Display default icon for non-logged-in users -->
              <i class="bi bi-person-circle" style="font-size: 3rem; color: #6c757d;"></i>
            <?php endif; ?>
          </div>
          <h6 class="mb-1"><?= htmlspecialchars($userDetails['first_name'] . ' ' . $userDetails['last_name']) ?></h6>
          <p class="text-muted small mb-2"><?= htmlspecialchars($userDetails['email']) ?></p>
          <p class="text-muted small mb-2"><?= htmlspecialchars($userDetails['phone_number']) ?></p>
          <span class="badge bg-<?= $userDetails['status'] === 'Active' ? 'success' : ($userDetails['status'] === 'Inactive' ? 'warning' : 'danger') ?>">
            <?= htmlspecialchars($userDetails['status']) ?>
          </span>
        </div>

        <div class="user-stats row text-center mb-4">
          <div class="col-4">
            <div class="stat-number"><?= count($userOrders) ?></div>
            <div class="stat-label small">Orders</div>
          </div>
          <div class="col-4">
            <div class="stat-number"><?= count($cartItems) ?></div>
            <div class="stat-label small">Cart Items</div>
          </div>
          <div class="col-4">
            <div class="stat-number"><?= count($wishlistItems) ?></div>
            <div class="stat-label small">Wishlist</div>
          </div>
        </div>
      </div>

      <!-- Addresses Section -->
      <?php if (!empty($userAddresses)): ?>
        <div class="profile-section mb-3">
          <h6 class="section-title d-flex justify-content-between align-items-center">
            <span>Shipping Addresses</span>
            <button class="btn btn-sm btn-outline-secondary toggle-addresses" type="button">
              <i class="bi bi-chevron-down"></i>
            </button>
          </h6>
          <div class="addresses-container" style="display: none;">
            <?php foreach ($userAddresses as $key => $address): ?>
              <div class="address-item mb-3 p-2 border rounded">
                <div class="address-details">
                  <div class="mb-1">
                    <strong><?= htmlspecialchars($address['address']) ?></strong>
                    <?php if (!empty($address['apartment'])): ?>
                      <div class="small">Apt/Unit: <?= htmlspecialchars($address['apartment']) ?></div>
                    <?php endif; ?>
                  </div>
                  <div class="small">
                    <?= htmlspecialchars($address['city']) ?>,
                    <?= htmlspecialchars($address['state']) ?>
                    <?= htmlspecialchars($address['zip']) ?>
                  </div>
                  <?php if (!empty($address['used_in_orders'])): ?>
                    <div class="mt-1 small text-muted">
                      Used in orders:
                      <?php
                      $orderLinks = [];
                      foreach ($address['used_in_orders'] as $orderId) {
                        $orderLinks[] = '<a href="order-details.php?id=' . $orderId . '" class="text-primary">#' . $orderId . '</a>';
                      }
                      echo implode(', ', $orderLinks);
                      ?>
                    </div>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <!-- Recent Orders Section -->
      <div class="profile-section">
        <h6 class="section-title">Recent Orders</h6>
        <?php if (count($userOrders) > 0): ?>
          <div class="orders-list">
            <?php foreach ($userOrders as $order):
              $orderDate = date('M j, Y', strtotime($order['created_at']));
              $statusClass = '';
              if ($order['order_status'] === 'Delivered') {
                $statusClass = 'bg-success';
              } elseif ($order['order_status'] === 'Pending') {
                $statusClass = 'bg-warning';
              } elseif ($order['order_status'] === 'Cancelled') {
                $statusClass = 'bg-danger';
              } else {
                $statusClass = 'bg-info';
              }
            ?>
              <div class="order-item mb-3 p-2 border rounded">
                <div class="d-flex justify-content-between align-items-center">
                  <div>
                    <strong>Order #<?= $order['order_id'] ?></strong>
                    <div class="small text-muted"><?= $orderDate ?></div>
                  </div>
                  <span class="badge <?= $statusClass ?>"><?= $order['order_status'] ?></span>
                </div>
                <div class="mt-2">
                  <div class="small">Total: ₦<?= number_format($order['total_amount'], 2) ?></div>
                  <?php if (!empty($order['shipping_address'])): ?>
                    <div class="small text-muted mt-1">
                      <button class="btn btn-sm btn-link p-0 text-muted view-order-address"
                        data-address="<?= htmlspecialchars($order['shipping_address']) ?>"
                        data-apartment="<?= htmlspecialchars($order['shipping_apartment']) ?>"
                        data-city="<?= htmlspecialchars($order['shipping_city']) ?>"
                        data-state="<?= htmlspecialchars($order['shipping_state']) ?>"
                        data-zip="<?= htmlspecialchars($order['shipping_zip']) ?>">
                        <i class="bi bi-geo-alt me-1"></i>View shipping address
                      </button>
                    </div>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
          <!-- <a href="orders.php" class="btn btn-outline-primary btn-sm w-100 mt-2">View All Orders</a> -->
        <?php else: ?>
          <p class="text-muted small">No orders found.</p>
        <?php endif; ?>
      </div>

      <!-- Account Actions Section -->
      <!-- <div class="profile-section">
        <h6 class="section-title">Account</h6>
        <div class="list-group">
          <a href="profile.php" class="list-group-item list-group-item-action">
            <i class="bi bi-person me-2"></i>Edit Profile
          </a>
          <a href="addresses.php" class="list-group-item list-group-item-action">
            <i class="bi bi-geo-alt me-2"></i>Manage Addresses
          </a>
          <a href="change-password.php" class="list-group-item list-group-item-action">
            <i class="bi bi-shield-lock me-2"></i>Change Password
          </a>
        </div>
      </div> -->

      <!-- Logout Button -->
      <div class="profile-section mt-4">
        <form action="./components/logout.php" method="POST" class="d-grid">
          <button type="submit" class="btn btn-danger btn-sm">
            <i class="bi bi-box-arrow-right me-2"></i>Logout
          </button>
        </form>
      </div>

    <?php else: ?>
      <!-- Login/Signup Section for guests -->
      <div class="profile-section text-center">
        <div class="user-avatar mb-3">
          <i class="bi bi-person-circle" style="font-size: 3rem; color: #6c757d;"></i>
        </div>
        <h6 class="mb-3">Welcome Guest</h6>
        <p class="text-muted small mb-4">Sign in to access your account and manage orders.</p>

        <div class="d-grid gap-2">
          <a href="./sign-up.php" class="btn btn-primary btn-sm">
            <i class="bi bi-box-arrow-in-right me-2"></i>Login
          </a>
          <a href="./sign-up.php" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-person-plus me-2"></i>Create Account
          </a>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- Address Modal -->
<div class="modal fade" id="addressModal" tabindex="-1" aria-labelledby="addressModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="addressModalLabel">Shipping Address</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div id="modalAddressContent"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<!-- Navbar -->
<nav class="navbar-custom">
  <!-- Top row with search and icons -->
  <div class="navbar-top">
    <div class="container">
      <div class="d-flex align-items-center">
        <button class="sidebar-toggle me-3" id="sidebarToggle">
          <i class="bi bi-list"></i>
        </button>
        <a class="navbar-brand" href="index.php">
          <img height="100" width="100" style="border-radius:20px" src="logo.png" alt=""><span class="brand-text">Orange Mall</span>
        </a>

        <form class="d-flex position-relative w-50 mx-4 d-none d-md-flex" id="searchForm">
          <div style="position: relative; width: 100%;">
            <span class="bi bi-search search-icon" id="searchIcon" style="position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: #6c757d; font-size: 1.2rem; cursor: pointer;"></span>
            <input class="form-control" type="search" placeholder="Search for products, brands and categories" style="padding-left: 2.5rem;">
          </div>
        </form>

        <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-center flex-row">
          <li class="nav-item d-none d-md-block">
            <div class="call-to-order">
              <span class="d-block fw-bold text-warning small">Call to Order</span>
              <a href="tel:+2349031679713" class="d-block fw-bold text-white">
                +234 903 167 9713
              </a>
              <!-- <span class="d-block fw-bold text-warning small">Call to Order</span> -->
              <!-- Update the phone number to a Nigerian format -->
              <!-- <span class="d-block fw-bold text-white">+234 903 167 9713</span> -->
            </div>
          </li>
          <li class="nav-item">
            <a class="nav-link profile-toggle" href="#" id="profileToggle">
              <div class="icon-wrapper">
                <i class="bi bi-person-circle"></i>
              </div>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link wishlist-toggle" href="#" id="wishlistToggle">
              <div class="icon-wrapper">
                <i class="bi bi-heart"></i>
                <span class="wishlist-badge">2</span>
              </div>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link cart-toggle" href="#" id="cartToggle">
              <div class="icon-wrapper">
                <i class="bi bi-cart3"></i>
                <span class="cart-badge">3</span>
              </div>
            </a>
          </li>
        </ul>
      </div>
    </div>
  </div>

  <!-- Bottom row with categories -->
  <div class="navbar-bottom d-none d-lg-block">
    <div class="container">
      <ul class="nav mx-auto" style="justify-content: center; width: 100%;">
        <?php foreach ($categories as $cat): ?>
          <?php if (!empty($cat['sub_categories'])): ?>
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle" href="#" id="dropdown-<?= $cat['id'] ?>">
                <?= htmlspecialchars($cat['name']) ?>
              </a>
              <ul class="dropdown-menu mega" aria-labelledby="dropdown-<?= $cat['id'] ?>">
                <?php foreach ($cat['sub_categories'] as $sub): ?>
                  <li>
                    <a class="dropdown-item" href="categories.php?slug=<?= urlencode($cat['slug']) ?>">
                      <?= htmlspecialchars($sub['sub_category_name']) ?>
                    </a>
                  </li>
                <?php endforeach; ?>
              </ul>
            </li>
          <?php else: ?>
            <li class="nav-item">
              <a class="nav-link" href="categories.php?slug=<?= urlencode($cat['slug']) ?>">
                <?= htmlspecialchars($cat['name']) ?>
              </a>
            </li>
          <?php endif; ?>
        <?php endforeach; ?>

        <hr class="vertical-divider">

        <li class="nav-item"><a class="nav-link" href="blog.php">Blog</a></li>
        <li class="nav-item"><a class="nav-link" href="help.php">Help</a></li>
      </ul>
    </div>
  </div>

</nav>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
  document.addEventListener("DOMContentLoaded", function() {
    // Make search icon clickable to submit form
    const searchIcon = document.getElementById("searchIcon");
    const searchForm = document.getElementById("searchForm");
    if (searchIcon && searchForm) {
      searchIcon.addEventListener("click", function() {
        searchForm.submit();
      });
    }

    // Sidebar dropdown toggle
    document.querySelectorAll(".sidebar .dropdown-toggle").forEach(toggle => {
      toggle.addEventListener("click", function(e) {
        e.preventDefault();
        const menu = this.nextElementSibling;
        menu.classList.toggle("show");
      });
    });

    // Sidebars
    const cartToggle = document.getElementById("cartToggle");
    const wishlistToggle = document.getElementById("wishlistToggle");
    const closeCart = document.getElementById("closeCart");
    const closeWishlist = document.getElementById("closeWishlist");
    const cartSidebar = document.getElementById("cartSidebar");
    const wishlistSidebar = document.getElementById("wishlistSidebar");
    const sidebarOverlay = document.getElementById("sidebarOverlay");
    const sidebarToggle = document.getElementById("sidebarToggle");
    const leftSidebar = document.getElementById("leftSidebar");
    const profileToggle = document.getElementById("profileToggle");
    const closeProfile = document.getElementById("closeProfile");
    const profileSidebar = document.getElementById("profileSidebar");

    function closeAllSidebars() {
      if (cartSidebar) cartSidebar.classList.remove("open");
      if (wishlistSidebar) wishlistSidebar.classList.remove("open");
      if (profileSidebar) profileSidebar.classList.remove("open");
      if (leftSidebar) leftSidebar.classList.remove("open");
      if (sidebarOverlay) sidebarOverlay.style.display = "none";
      document.body.style.overflow = "auto";
    }

    function openSidebar(sidebar) {
      closeAllSidebars();
      if (sidebar) {
        sidebar.classList.add("open");
        if (sidebarOverlay) sidebarOverlay.style.display = "block";
        document.body.style.overflow = "hidden"; // Prevent background scrolling
      }
    }

    // Cart toggle
    if (cartToggle && cartSidebar) {
      cartToggle.addEventListener("click", function(e) {
        e.preventDefault();
        openSidebar(cartSidebar);
      });
    }

    // Wishlist toggle
    if (wishlistToggle && wishlistSidebar) {
      wishlistToggle.addEventListener("click", function(e) {
        e.preventDefault();
        openSidebar(wishlistSidebar);
      });
    }

    // Close buttons
    if (closeCart) {
      closeCart.addEventListener("click", closeAllSidebars);
    }

    if (closeWishlist) {
      closeWishlist.addEventListener("click", closeAllSidebars);
    }


    // Profile toggle
    if (profileToggle && profileSidebar) {
      profileToggle.addEventListener("click", function(e) {
        e.preventDefault();
        openSidebar(profileSidebar);
      });
    }

    // Close profile sidebar
    if (closeProfile) {
      closeProfile.addEventListener("click", closeAllSidebars);
    }

    // Toggle addresses visibility
    const toggleAddressesBtn = document.querySelector('.toggle-addresses');
    const addressesContainer = document.querySelector('.addresses-container');

    if (toggleAddressesBtn && addressesContainer) {
      toggleAddressesBtn.addEventListener('click', function() {
        const isVisible = addressesContainer.style.display === 'block';
        addressesContainer.style.display = isVisible ? 'none' : 'block';

        // Update icon
        const icon = this.querySelector('i');
        if (icon) {
          icon.className = isVisible ? 'bi bi-chevron-down' : 'bi bi-chevron-up';
        }
      });
    }

    // View order address in modal
    const viewOrderAddressButtons = document.querySelectorAll('.view-order-address');
    const addressModal = new bootstrap.Modal(document.getElementById('addressModal'));
    const modalAddressContent = document.getElementById('modalAddressContent');

    viewOrderAddressButtons.forEach(button => {
      button.addEventListener('click', function(e) {
        e.preventDefault();

        const address = this.getAttribute('data-address');
        const apartment = this.getAttribute('data-apartment');
        const city = this.getAttribute('data-city');
        const state = this.getAttribute('data-state');
        const zip = this.getAttribute('data-zip');

        let addressHtml = `<div class="address-details">
          <div class="mb-2"><strong>${address}</strong></div>`;

        if (apartment) {
          addressHtml += `<div class="mb-1">Apt/Unit: ${apartment}</div>`;
        }

        addressHtml += `<div>${city}, ${state} ${zip}</div></div>`;

        modalAddressContent.innerHTML = addressHtml;
        addressModal.show();
      });
    });

    // Overlay click to close
    if (sidebarOverlay) {
      sidebarOverlay.addEventListener("click", closeAllSidebars);
    }

    // Left sidebar toggle
    if (sidebarToggle && leftSidebar) {
      sidebarToggle.addEventListener("click", function(e) {
        e.preventDefault();
        openSidebar(leftSidebar);
      });
    }

    // Navbar dropdowns hover (desktop only)
    document.querySelectorAll('.navbar-custom .nav-item.dropdown').forEach(function(item) {
      item.addEventListener('mouseenter', function() {
        if (window.innerWidth > 992) {
          const menu = item.querySelector('.dropdown-menu');
          if (menu) menu.style.display = 'grid';
        }
      });
      item.addEventListener('mouseleave', function() {
        if (window.innerWidth > 992) {
          const menu = item.querySelector('.dropdown-menu');
          if (menu) menu.style.display = '';
        }
      });
    });

    // Handle resize
    function handleResize() {
      if (window.innerWidth > 992) {
        closeAllSidebars();
        document.querySelectorAll('.navbar-custom .dropdown-menu').forEach(function(menu) {
          menu.style.display = '';
        });
      }
    }
    window.addEventListener("resize", handleResize);

    // Update wishlist count (sidebar + badge)
    function updateWishlistCount() {
      // Count items from database wishlist
      let dbCount = document.querySelectorAll('#wishlistItems .wishlist-item:not(.local)').length;

      // Count items from local storage wishlist
      let localCount = document.querySelectorAll('#wishlistItems .wishlist-item.local').length;

      let totalCount = dbCount + localCount;

      const wishlistCount = document.getElementById('wishlistCount');
      if (wishlistCount) wishlistCount.textContent = totalCount;

      const wishlistBadge = document.querySelector('.wishlist-badge');
      if (wishlistBadge) wishlistBadge.textContent = totalCount;
    }

    // Function to show toast notification
    function showToast(message, type = 'success') {
      // Create toast element
      const toast = document.createElement('div');
      toast.className = `toast align-items-center text-white bg-${type === 'success' ? 'success' : 'danger'} border-0 position-fixed`;
      toast.style.cssText = 'top: 20px; right: 20px; z-index: 9999;';

      toast.innerHTML = `
            <div class="d-flex">
                <div class="toast-body">
                    ${message}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        `;

      document.body.appendChild(toast);

      // Initialize and show toast
      const bsToast = new bootstrap.Toast(toast);
      bsToast.show();

      // Remove toast after it's hidden
      toast.addEventListener('hidden.bs.toast', function() {
        toast.remove();
      });
    }

    // Function to handle wishlist item removal
    function handleWishlistItemRemoval(item) {
      const productId = parseInt(item.getAttribute('data-product-id'));

      // Show confirmation dialog
      if (!confirm("Are you sure you want to remove this item from your wishlist?")) {
        return;
      }

      // Check if user is logged in (DB item) or not (local storage item)
      if (item.classList.contains('db-item')) {
        // Remove from database for logged-in users
        removeFromDatabaseWishlist(productId, item);
      } else if (item.classList.contains('local')) {
        // Remove from local storage for guests
        removeFromLocalWishlist(productId, item);
      }
    }

    // Function to remove item from database wishlist
    function removeFromDatabaseWishlist(productId, itemElement) {
      // Create form data
      const formData = new URLSearchParams();
      formData.append('remove', '1');
      formData.append('product_id', productId);

      // Send AJAX request to remove from database
      fetch('wishlist-action.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
          },
          body: formData.toString()
        })
        .then(response => {
          if (!response.ok) {
            throw new Error('Network response was not ok');
          }
          return response.json();
        })
        .then(data => {
          console.log("Response from server:", data);
          if (data.success) {
            // Remove the item from DOM
            itemElement.remove();

            // Update wishlist count
            updateWishlistCount();

            // Show success message
            showToast('Item removed from wishlist', 'success');
          } else {
            if (data.message === 'login') {
              // If user is no longer logged in, fall back to local storage
              showToast('Please login to manage your wishlist', 'error');
            } else {
              showToast('Error removing item: ' + data.message, 'error');
              console.error('Error removing from wishlist:', data.message);
            }
          }
        })
        .catch(error => {
          console.error('Network error:', error);
          showToast('Network error. Please try again.', 'error');
        });
    }

    // Function to remove item from local storage wishlist
    function removeFromLocalWishlist(productId, itemElement) {
      try {
        let wishlist = JSON.parse(localStorage.getItem('wishlist') || '[]');
        wishlist = wishlist.filter(id => id !== productId);
        localStorage.setItem('wishlist', JSON.stringify(wishlist));

        // Remove the item from DOM
        itemElement.remove();

        // Update wishlist count
        updateWishlistCount();

        showToast('Item removed from wishlist', 'success');
      } catch (error) {
        console.error('Error removing from local wishlist:', error);
        showToast('Error removing item', 'error');
      }
    }

    // Attach remove button events to ALL wishlist items (both DB and local)
    function attachWishlistRemoveHandlers() {
      const removeButtons = document.querySelectorAll('#wishlistItems .item-remove');
      removeButtons.forEach(btn => {
        // Remove any existing event listeners
        btn.onclick = null;

        // Add new event listener
        btn.addEventListener('click', function() {
          const item = this.closest('.wishlist-item');
          if (item) {
            handleWishlistItemRemoval(item);
          }
        });
      });
    }

    // --- Dynamic Wishlist from Local Storage ---
    async function renderLocalWishlist() {
      const wishlistItemsDiv = document.getElementById('wishlistItems');
      if (!wishlistItemsDiv) return;

      // 1️⃣ Get localStorage wishlist IDs
      let localWishlist = [];
      try {
        localWishlist = JSON.parse(localStorage.getItem('wishlist')) || [];
        localWishlist = localWishlist.map(id => parseInt(id)).filter(id => !isNaN(id));
      } catch (e) {
        console.error("Invalid wishlist in localStorage", e);
      }

      // 2️⃣ Remove old local items before rendering
      wishlistItemsDiv.querySelectorAll('.wishlist-item.local').forEach(e => e.remove());

      if (localWishlist.length === 0) {
        updateWishlistCount();
        return;
      }

      try {
        // 3️⃣ Fetch product details from the same page like cart does
        const res = await fetch('components/header.php?get_products=1', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
          },
          body: 'ids=' + encodeURIComponent(JSON.stringify(localWishlist))
        });

        const products = await res.json();

        products.forEach(item => {
          // Skip if already in DB wishlist
          if (!wishlistItemsDiv.querySelector(`.wishlist-item:not(.local)[data-product-id='${item.product_id}']`)) {
            const div = document.createElement('div');
            div.className = 'wishlist-item local';
            div.setAttribute('data-product-id', item.product_id);

            // Use the image URL from the fetched product data
            const imgSrc = item.image_url || 'https://via.placeholder.com/70';

            // Default stock status for local items
            const stockStatus = 'In Stock';
            const stockClass = 'text-success';
            const stockIcon = 'bi-check-circle';

            div.innerHTML = `
          <a href="product-details.php?id=${item.product_id}" class="wishlist-product-link">
            <img src="${imgSrc}" alt="Product">
          </a>
          <div class="wishlist-item-details">
            <a href="product-details.php?id=${item.product_id}" class="wishlist-product-link">
              <div class="wishlist-item-title">${item.product_name}</div>
            </a>
            <div class="wishlist-item-price">₦${item.price}</div>
            <div class="stock-status ${stockClass}">
              <i class="bi ${stockIcon} me-1"></i>
              ${stockStatus}
            </div>
          </div>
          <button class="item-remove"><i class="bi bi-x-circle"></i></button>
        `;

            wishlistItemsDiv.appendChild(div);
          }
        });

        // 4️⃣ Attach remove button events
        attachWishlistRemoveHandlers();

        // 5️⃣ Update wishlist count
        updateWishlistCount();

      } catch (e) {
        console.error("Failed to load local wishlist products", e);
      }
    }

    // Function to update cart counts
    function updateCartCount() {
      let totalCount = 0;

      // Count items from database cart
      const dbItems = document.querySelectorAll('#cartItems .cart-item:not(.local)');
      dbItems.forEach(item => {
        const quantity = parseInt(item.querySelector('.quantity').textContent.replace('Qty: ', ''));
        totalCount += quantity;
      });

      // Count items from local storage cart
      try {
        const localCart = JSON.parse(localStorage.getItem('cart')) || {};
        Object.values(localCart).forEach(item => {
          totalCount += item.quantity;
        });
      } catch (e) {}

      // Update cart count in sidebar and badge
      const cartCountElement = document.getElementById('cartCount');
      if (cartCountElement) cartCountElement.textContent = totalCount;

      const cartBadge = document.querySelector('.cart-badge');
      if (cartBadge) cartBadge.textContent = totalCount;

      return totalCount;
    }

    // Function to update cart totals
    function updateCartTotals() {
      let subtotal = 0;

      // Calculate subtotal from database items
      const dbItems = document.querySelectorAll('#cartItems .cart-item:not(.local)');
      dbItems.forEach(item => {
        const price = parseFloat(item.querySelector('.cart-item-price').textContent.replace('₦', ''));
        const quantity = parseInt(item.querySelector('.quantity').textContent.replace('Qty: ', ''));
        subtotal += price * quantity;
      });

      // Calculate subtotal from local storage items
      try {
        const localCart = JSON.parse(localStorage.getItem('cart')) || {};
        Object.values(localCart).forEach(item => {
          subtotal += item.price * item.quantity;
        });
      } catch (e) {}

      // Calculate shipping (example: $9.99 if total < 100, otherwise free)
      let shipping = 0;
      if (subtotal > 0 && subtotal < 10000) {
        shipping = 2500;
      } else if (subtotal >= 10000 && subtotal < 25000) {
        shipping = 1500;
      } else if (subtotal >= 25000 && subtotal < 50000) {
        shipping = 800;
      } else if (subtotal >= 50000) {
        shipping = 0; // Free shipping for orders ₦50,000+
      }

      const grandTotal = subtotal + shipping;

      // Update UI
      const cartSubtotal = document.getElementById('cartSubtotal');
      if (cartSubtotal) cartSubtotal.textContent = '₦' + subtotal.toFixed(2);

      const cartShipping = document.getElementById('cartShipping');
      if (cartShipping) cartShipping.textContent = '₦' + shipping.toFixed(2);

      const cartGrandTotal = document.getElementById('cartGrandTotal');
      if (cartGrandTotal) cartGrandTotal.textContent = '₦' + grandTotal.toFixed(2);

      return {
        subtotal,
        shipping,
        grandTotal
      };
    }

    // Function to handle cart item removal
    function handleCartItemRemoval(item) {
      const productId = parseInt(item.getAttribute('data-product-id'));
      const cartItemId = item.getAttribute('data-cart-item-id');

      // Show confirmation dialog
      if (!confirm("Are you sure you want to remove this item from your cart?")) {
        return;
      }

      // Check if user is logged in (DB item) or not (local storage item)
      if (cartItemId && cartItemId !== 'null') {
        // Remove from database for logged-in users
        removeFromDatabaseCart(cartItemId, productId, item);
      } else {
        // Remove from local storage for guests
        removeFromLocalCart(item.getAttribute('data-cart-key'), item);
      }
    }

    // Function to remove item from database cart
    function removeFromDatabaseCart(cartItemId, productId, itemElement) {
      // Create form data
      const formData = new URLSearchParams();
      formData.append('remove_cart_item', '1');
      formData.append('cart_item_id', cartItemId);

      // Send AJAX request to remove from database
      fetch('cart-action.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
          },
          body: formData.toString()
        })
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            // Remove the item from DOM
            itemElement.remove();

            // Update cart counts and totals
            updateCartCount();
            updateCartTotals();

            // Show success message
            showToast('Item removed from cart', 'success');
          } else {
            if (data.message === 'login') {
              // If user is no longer logged in, fall back to local storage
              showToast('Please login to manage your cart', 'error');
            } else {
              showToast('Error removing item: ' + data.message, 'error');
              console.error('Error removing from cart:', data.message);
            }
          }
        })
        .catch(error => {
          console.error('Network error:', error);
          showToast('Network error. Please try again.', 'error');
        });
    }

    // Function to remove item from local storage cart
    function removeFromLocalCart(cartKey, itemElement) {
      try {
        let cart = JSON.parse(localStorage.getItem('cart')) || {};

        if (cart[cartKey]) {
          delete cart[cartKey];
          localStorage.setItem('cart', JSON.stringify(cart));

          // Remove the item from DOM
          if (itemElement) itemElement.remove();

          // Update cart counts and totals
          updateCartCount();
          updateCartTotals();

          showToast('Item removed from cart', 'success');
        }
      } catch (error) {
        console.error('Error removing from local cart:', error);
        showToast('Error removing item', 'error');
      }
    }

    // Function to handle quantity changes
    function handleQuantityChange(button, action) {
      const item = button.closest('.cart-item');
      const quantityElement = item.querySelector('.quantity');
      let quantity = parseInt(quantityElement.textContent.replace('Qty: ', ''));

      if (action === 'increase') {
        quantity++;
      } else if (action === 'decrease' && quantity > 1) {
        quantity--;
      } else if (action === 'decrease' && quantity === 1) {
        // If decreasing from 1, remove the item
        handleCartItemRemoval(item);
        return;
      }

      // Update quantity in UI
      quantityElement.textContent = 'Qty: ' + quantity;

      // Check if user is logged in (DB item) or not (local storage item)
      const cartItemId = item.getAttribute('data-cart-item-id');
      if (cartItemId && cartItemId !== 'null') {
        // Update quantity in database
        updateDatabaseCartQuantity(item, quantity);
      } else {
        // Update quantity in local storage
        updateLocalCartQuantity(item, quantity);
      }

      // Update cart counts and totals
      updateCartCount();
      updateCartTotals();
    }

    // Function to update quantity in database cart
    function updateDatabaseCartQuantity(item, quantity) {
      const cartItemId = item.getAttribute('data-cart-item-id');

      // Create form data
      const formData = new URLSearchParams();
      formData.append('update_cart_quantity', '1');
      formData.append('cart_item_id', cartItemId);
      formData.append('quantity', quantity);

      // Send AJAX request to update quantity in database
      fetch('cart-action.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
          },
          body: formData.toString()
        })
        .then(response => response.json())
        .then(data => {
          if (!data.success) {
            showToast('Error updating quantity: ' + data.message, 'error');
            console.error('Error updating cart quantity:', data.message);

            // Revert UI if update failed
            const currentQuantity = parseInt(item.querySelector('.quantity').textContent.replace('Qty: ', ''));
            if (quantity > currentQuantity) {
              item.querySelector('.quantity').textContent = 'Qty: ' + (currentQuantity - 1);
            } else {
              item.querySelector('.quantity').textContent = 'Qty: ' + (currentQuantity + 1);
            }
            updateCartCount();
            updateCartTotals();
          }
        })
        .catch(error => {
          console.error('Network error:', error);
          showToast('Network error. Please try again.', 'error');
        });
    }

    // Function to update quantity in local storage cart
    function updateLocalCartQuantity(item, quantity) {
      try {
        const cartKey = item.getAttribute('data-cart-key'); // ✅ use the real cart key
        let cart = JSON.parse(localStorage.getItem('cart')) || {};

        if (cart[cartKey]) {
          // Ensure quantity is valid
          if (quantity < 1) {
            delete cart[cartKey]; // remove if quantity < 1
          } else {
            cart[cartKey].quantity = quantity;
          }

          localStorage.setItem('cart', JSON.stringify(cart));
          updateCartCount();
          updateCartTotals();
        }
      } catch (error) {
        console.error('Error updating local cart quantity:', error);
        showToast('Error updating quantity', 'error');
      }
    }

    // Attach cart event handlers
    function attachCartEventHandlers() {
      // Remove button events
      document.querySelectorAll('#cartItems .item-remove').forEach(btn => {
        btn.addEventListener('click', function() {
          const item = this.closest('.cart-item');
          if (item) {
            handleCartItemRemoval(item);
          }
        });
      });

      // Quantity button events
      document.querySelectorAll('#cartItems .quantity-btn').forEach(btn => {
        btn.addEventListener('click', function() {
          const action = this.getAttribute('data-action');
          handleQuantityChange(this, action);
        });
      });
    }

    // --- Dynamic Cart from Local Storage ---
    async function renderLocalCart() {
      const cartItemsDiv = document.getElementById('cartItems'); // ✅ fixed: no #
      if (!cartItemsDiv) return;

      // 1️⃣ Get localStorage cart items
      let localCart = {};
      try {
        localCart = JSON.parse(localStorage.getItem('cart')) || {};
      } catch (e) {
        console.error("Invalid cart in localStorage", e);
      }

      // 2️⃣ Remove old local items before rendering
      cartItemsDiv.querySelectorAll('.cart-item.local').forEach(e => e.remove());

      if (Object.keys(localCart).length === 0) {
        updateCartCount();
        updateCartTotals();
        return;
      }

      try {
        // 3️⃣ Collect unique product IDs
        const productIds = Object.values(localCart)
          .map(item => parseInt(item.product_id))
          .filter(id => !isNaN(id));

        if (productIds.length === 0) return;

        const res = await fetch('components/header.php?get_products=1', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
          },
          body: 'ids=' + encodeURIComponent(JSON.stringify(productIds))
        });

        const products = await res.json();

        Object.entries(localCart).forEach(([cartKey, cartItem]) => {
          const product = products.find(p => p.product_id == cartItem.product_id);
          if (!product) return;

          // Skip if already in DB cart
          if (!cartItemsDiv.querySelector(`[data-cart-key='${cartKey}']`)) {
            const div = document.createElement('div');
            div.className = 'cart-item local';
            div.setAttribute('data-cart-key', cartKey);
            div.setAttribute('data-product-id', cartItem.product_id);
            div.setAttribute('data-cart-item-id', 'null'); // Mark as local item

            const imgSrc = product.image_url ||
              (product.images ? './admin-dashboard/' + JSON.parse(product.images)[0] : 'https://via.placeholder.com/70');

            div.innerHTML = `
          <img src="${imgSrc}" alt="Product">
          <div class="cart-item-details">
            <div class="cart-item-title">${product.product_name} 
              <small>(${cartItem.color || 'Default'} ${cartItem.storage || ''})</small>
            </div>
            <div class="cart-item-price">₦${product.price}</div>
            <div class="quantity-controls">
              <button class="quantity-btn minus" data-action="decrease">-</button>
              <span class="quantity">Qty: ${cartItem.quantity}</span>
              <button class="quantity-btn plus" data-action="increase">+</button>
            </div>
          </div>
          <button class="item-remove"><i class="bi bi-x-circle"></i></button>
        `;

            cartItemsDiv.appendChild(div);
          }
        });

        // 4️⃣ Attach event handlers
        attachCartEventHandlers();

        // 5️⃣ Update cart counts and totals
        updateCartCount();
        updateCartTotals();

      } catch (e) {
        console.error("Failed to load local cart products", e);
      }
    }

    // Function to add item to cart (for use throughout the site)
    window.addToCart = function(productId, quantity = 1) {
      // Check if user is logged in
      const isLoggedIn = <?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>;

      if (isLoggedIn) {
        // Add to database cart for logged-in users
        const formData = new URLSearchParams();
        formData.append('add_to_cart', '1');
        formData.append('product_id', productId);
        formData.append('quantity', quantity);

        fetch('cart-action.php', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: formData.toString()
          })
          .then(response => response.json())
          .then(data => {
            if (data.success) {
              showToast('Item added to cart', 'success');
              // Refresh the page to show updated cart
              location.reload();
            } else {
              showToast(data.message, 'error');
            }
          })
          .catch(error => {
            console.error('Network error:', error);
            showToast('Network error. Please try again.', 'error');
          });
      } else {
        // Add to local storage for guests
        try {
          let cart = JSON.parse(localStorage.getItem('cart')) || {};

          // Fetch product details
          fetch('components/header.php?get_products=1', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
              },
              body: 'ids=' + encodeURIComponent(JSON.stringify([productId]))
            })
            .then(response => response.json())
            .then(products => {
              if (products.length > 0) {
                const product = products[0];

                if (cart[productId]) {
                  cart[productId].quantity += quantity;
                } else {
                  cart[productId] = {
                    product_id: productId,
                    quantity: quantity,
                    price: product.price,
                    name: product.product_name,
                    image: product.image_url
                  };
                }

                localStorage.setItem('cart', JSON.stringify(cart));
                showToast('Item added to cart', 'success');

                // Update cart UI if sidebar is open
                if (document.getElementById('cartSidebar').classList.contains('open')) {
                  renderLocalCart();
                }

                // Update cart count
                updateCartCount();
              }
            });
        } catch (error) {
          console.error('Error adding to local cart:', error);
          showToast('Error adding item to cart', 'error');
        }
      }
    };

    // Initial attachment of event handlers
    attachCartEventHandlers();

    // Render local items
    renderLocalCart();

    // Update counts
    updateCartCount();
    updateCartTotals();

    renderLocalWishlist();

    attachWishlistRemoveHandlers();
  });

  // Star input for reviews
  let currentRating = 0;

  function setStar(star) {
    currentRating = star;
    document.getElementById('ratingValue').value = star;

    var stars = document.querySelectorAll('#reviewsModal .star-input i');
    stars.forEach(function(s, i) {
      if (i < star) {
        s.classList.remove('bi-star');
        s.classList.add('bi-star-fill');
      } else {
        s.classList.remove('bi-star-fill');
        s.classList.add('bi-star');
      }
    });
  }
</script>