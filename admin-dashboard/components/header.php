<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config.php';

// Ensure admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin-signup.php");
    exit();
}

// Get admin details
$admin_id = $_SESSION['admin_id'];
$query = "SELECT * FROM admins WHERE admin_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    session_destroy();
    header("Location: ../admin-signup.php");
    exit();
}

$admin = $result->fetch_assoc();
$stmt->close();

// Detect current page
$current_page = basename($_SERVER['PHP_SELF']);
?>

<!-- Add overlay -->
<div id="sidebarOverlay"></div>

<!-- Sidebar -->
<nav id="sidebar">
    <div class="sidebar-header">
        <h3>Orange Mall Admin</h3>
    </div>

    <ul class="list-unstyled components">
        <li>
            <a href="index.php" class="<?php echo $current_page === 'index.php' ? 'active' : ''; ?>">
                <i class="bi bi-speedometer dashboard-color"></i> Dashboard
            </a>
        </li>

        <li>
            <a href="#categoriesSubmenu" data-bs-toggle="collapse" aria-expanded="<?php echo in_array($current_page, ['categories.php', 'sub-categories.php']) ? 'true' : 'false'; ?>" class="dropdown-toggle">
                <i class="bi bi-grid categories-color"></i> Categories
            </a>
            <ul class="collapse list-unstyled <?php echo in_array($current_page, ['categories.php', 'sub-categories.php']) ? 'show' : ''; ?>" id="categoriesSubmenu">
                <li><a href="categories.php" class="<?php echo $current_page === 'categories.php' ? 'active' : ''; ?>">All Categories</a></li>
                <li><a href="sub-categories.php" class="<?php echo $current_page === 'sub-categories.php' ? 'active' : ''; ?>">All Sub-Categories</a></li>
            </ul>
        </li>

        <li>
            <a href="#productsSubmenu" data-bs-toggle="collapse" aria-expanded="<?php echo in_array($current_page, ['products.php', 'add-products.php']) ? 'true' : 'false'; ?>" class="dropdown-toggle">
                <i class="bi bi-box products-color"></i> Products
            </a>
            <ul class="collapse list-unstyled <?php echo in_array($current_page, ['products.php', 'add-products.php']) ? 'show' : ''; ?>" id="productsSubmenu">
                <li><a href="products.php" class="<?php echo $current_page === 'products.php' ? 'active' : ''; ?>">All Products</a></li>
                <li><a href="add-products.php" class="<?php echo $current_page === 'add-products.php' ? 'active' : ''; ?>">Add New</a></li>
            </ul>
        </li>

        <li>
            <a href="ads.php" class="<?php echo $current_page === 'ads.php' ? 'active' : ''; ?>">
                <i class="bi bi-megaphone ads-color"></i> Ads
            </a>
        </li>

        <li>
            <a href="#blogSubmenu" data-bs-toggle="collapse" aria-expanded="<?php echo in_array($current_page, ['blogs.php', 'blog.php', 'add-blog.php']) ? 'true' : 'false'; ?>" class="dropdown-toggle">
                <i class="bi bi-journal blog-color"></i> Blog
            </a>
            <ul class="collapse list-unstyled <?php echo in_array($current_page, ['blogs.php', 'blog.php', 'add-blog.php']) ? 'show' : ''; ?>" id="blogSubmenu">
                <li><a href="blogs.php" class="<?php echo $current_page === 'blogs.php' ? 'active' : ''; ?>">All Posts</a></li>
                <li><a href="blog.php" class="<?php echo $current_page === 'blog.php' ? 'active' : ''; ?>">All Categories</a></li>
                <li><a href="add-blog.php" class="<?php echo $current_page === 'add-blog.php' ? 'active' : ''; ?>">Add New</a></li>
                <!-- <li><a href="#">Comments</a></li> -->
            </ul>
        </li>

        <li>
            <a href="orders.php" class="<?php echo $current_page === 'orders.php' ? 'active' : ''; ?>">
                <i class="bi bi-cart orders-color"></i> Orders
            </a>
        </li>

        <li>
            <a href="profile.php" class="<?php echo $current_page === 'profile.php' ? 'active' : ''; ?>">
                <i class="bi bi-person profile-color"></i> Profile
            </a>
        </li>

        <li>
            <a href="#otherSubmenu" data-bs-toggle="collapse" aria-expanded="<?php echo in_array($current_page, ['users.php']) ? 'true' : 'false'; ?>" class="dropdown-toggle">
                <i class="bi bi-three-dots"></i> Others
            </a>
            <ul class="collapse list-unstyled <?php echo in_array($current_page, ['users.php']) ? 'show' : ''; ?>" id="otherSubmenu">
                <li><a href="users.php" class="<?php echo $current_page === 'users.php' ? 'active' : ''; ?>">Users</a></li>
            </ul>
        </li>
    </ul>

    <div class="p-3">
        <div class="card dashboard-card bg-dark-blue text-white">
            <div class="card-body text-center">
                <!-- <h5>Upgrade to Pro</h5>
                <p>Get access to all features</p>
                <button class="btn btn-light btn-sm">Upgrade Now</button> -->
            </div>
        </div>
    </div>
</nav>

<!-- Header -->
<nav id="header" class="navbar navbar-expand-lg">
    <div class="container-fluid">
        <button type="button" id="sidebarCollapse" class="btn">
            <i class="bi bi-list"></i>
        </button>

        <div class="d-flex align-items-center">
            <div class="dropdown me-4">
                <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle" id="dropdownUser" data-bs-toggle="dropdown" aria-expanded="false">
                    <img src="../assets/images/profile-pic.jpg" alt="Admin" width="40" height="40" class="rounded-circle me-2">
                    <span class="d-none d-md-inline"><?php echo htmlspecialchars($admin['first_name'] . ' ' . $admin['last_name']); ?></span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow" aria-labelledby="dropdownUser">
                    <li><a class="dropdown-item" href="./profile.php"><i class="bi bi-person me-2"></i> Profile</a></li>
                    <!-- <li><a class="dropdown-item" href="#"><i class="bi bi-gear me-2"></i> Settings</a></li> -->
                    <li><a class="dropdown-item" href="#"><i class="bi bi-question-circle me-2"></i> Help</a></li>
                    <li>
                        <hr class="dropdown-divider">
                    </li>
                    <li>
                        <a class="dropdown-item" href="./logout.php">
                            <i class="bi bi-box-arrow-right me-2"></i> Sign out
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</nav>