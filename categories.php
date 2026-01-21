<?php
require_once './config.php';
session_start();

// Get category slug from URL
$category_slug = isset($_GET['slug']) ? $_GET['slug'] : '';

// Get category details
$category = [];
$subcategories = [];
$brands = [];
$min_price = 0;
$max_price = 100000;

if ($category_slug) {
    $category_sql = "SELECT * FROM categories WHERE slug = ? LIMIT 1";
    $stmt = $conn->prepare($category_sql);
    $stmt->bind_param('s', $category_slug);
    $stmt->execute();
    $category = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    // Get subcategories for this category
    if ($category) {
        $sub_sql = "SELECT * FROM sub_categories WHERE category_id = ? ORDER BY sub_category_name ASC";
        $stmt = $conn->prepare($sub_sql);
        $stmt->bind_param('i', $category['category_id']);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $subcategories[] = $row;
        }
        $stmt->close();
    }

    // Get brands
    $brand_sql = "SELECT DISTINCT brand FROM products WHERE brand IS NOT NULL AND brand != '' ORDER BY brand ASC";
    $res = $conn->query($brand_sql);
    while ($row = $res->fetch_assoc()) {
        $brands[] = $row['brand'];
    }

    // Get min/max price for slider for current category/subcategory, ignoring price filter
    if ($category) {
        $price_where = "s.category_id = ?";
        $price_params = [$category['category_id']];
        $price_types = 'i';

        if (!empty($_GET['sub'])) {
            $price_where .= " AND s.slug = ?";
            $price_params[] = $_GET['sub'];
            $price_types .= 's';
        }

        if (!empty($_GET['brand'])) {
            $brands_filter = (array)$_GET['brand'];
            $price_where .= " AND (" . implode(' OR ', array_fill(0, count($brands_filter), 'p.brand = ?')) . ")";
            foreach ($brands_filter as $b) $price_params[] = $b;
            $price_types .= str_repeat('s', count($brands_filter));
        }

        $price_sql = "SELECT MIN(p.price) as min_price, MAX(p.price) as max_price FROM products p JOIN sub_categories s ON p.sub_category_id = s.sub_category_id WHERE $price_where";
        $stmt = $conn->prepare($price_sql);
        $stmt->bind_param($price_types, ...$price_params);
        $stmt->execute();
        $price_row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        $min_price = $price_row['min_price'] ?? 0;
        $max_price = isset($price_row['max_price']) ? ceil($price_row['max_price']) : 100000;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orange Store</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Poppins:wght@300;400;500;600&family=Roboto+Mono:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./assets/css/index.css">
    <link rel="stylesheet" href="./assets/css/categories.css">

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
    <div class="container py-4">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Home</a></li>
                <?php if ($category): ?>
                    <li class="breadcrumb-item"><a href="categories.php?slug=<?= urlencode($category['slug']) ?>" class="text-decoration-none"><?= htmlspecialchars($category['category_name']) ?></a></li>
                    <?php if (!empty($_GET['sub'])): ?>
                        <li class="breadcrumb-item active" aria-current="page">
                            <?php
                            foreach ($subcategories as $sub) {
                                if ($sub['slug'] == $_GET['sub']) {
                                    echo htmlspecialchars($sub['sub_category_name']);
                                    break;
                                }
                            }
                            ?>
                        </li>
                    <?php endif; ?>
                <?php endif; ?>
            </ol>
        </nav>

        <?php if (!$category): ?>
            <div class="alert alert-danger">Category not found.</div>
        <?php else: ?>
            <!-- Results Count -->
            <p class="results-count">
                <?php
                // Count products for this category/subcategory
                $total_products = 0;
                $count_sql = "SELECT COUNT(*) as total FROM products p JOIN sub_categories s ON p.sub_category_id = s.sub_category_id WHERE s.category_id = ?";
                $params = [$category['category_id']];
                $types = 'i';

                if (!empty($_GET['sub'])) {
                    $count_sql .= " AND s.slug = ?";
                    $params[] = $_GET['sub'];
                    $types .= 's';
                }

                $stmt = $conn->prepare($count_sql);
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $res = $stmt->get_result();
                $total_products = $res->fetch_assoc()['total'] ?? 0;
                $stmt->close();

                $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
                $per_page = isset($_GET['per_page']) ? max(1, (int)$_GET['per_page']) : 12;
                $start = ($page - 1) * $per_page + 1;
                $end = min($start + $per_page - 1, $total_products);
                echo "Showing $start-$end of $total_products results";
                ?>
            </p>

            <div class="row">
                <!-- Filters Sidebar -->
                <div class="col-lg-3">
                    <!-- Subcategory Filters -->
                    <div class="filter-section mb-4">
                        <div class="d-flex flex-wrap">
                            <?php foreach ($subcategories as $sub): ?>
                                <a href="categories.php?slug=<?= urlencode($category['slug']) ?>&sub=<?= urlencode($sub['slug']) ?>" class="btn category-btn <?= (isset($_GET['sub']) && $_GET['sub'] == $sub['slug']) ? 'active' : '' ?> mb-2 me-2">
                                    <?= htmlspecialchars($sub['sub_category_name']) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Price Filter -->
                    <div class="filter-section mb-4">
                        <h6 class="filter-title">Filter By Price</h6>
                        <form method="get" action="">
                            <input type="hidden" name="slug" value="<?= htmlspecialchars($category['slug']) ?>">
                            <?php if (!empty($_GET['sub'])): ?><input type="hidden" name="sub" value="<?= htmlspecialchars($_GET['sub']) ?>"><?php endif; ?>
                            <input type="range" name="price" class="price-slider" min="<?= $min_price ?>" max="<?= $max_price ?>" step="1" value="<?= (isset($_GET['price']) && $_GET['price'] < $max_price) ? (int)$_GET['price'] : $max_price ?>" onchange="this.form.submit()">
                            <div class="price-range">
                                <span>₦<?= number_format($min_price) ?></span>
                                <span>₦<?= number_format($max_price) ?></span>
                            </div>
                        </form>
                    </div>

                    <!-- Brand Filter -->
                    <div class="filter-section mb-4">
                        <h6 class="filter-title">Filter By Brands</h6>
                        <form method="get" action="">
                            <input type="hidden" name="slug" value="<?= htmlspecialchars($category['slug']) ?>">
                            <?php if (!empty($_GET['sub'])): ?><input type="hidden" name="sub" value="<?= htmlspecialchars($_GET['sub']) ?>"><?php endif; ?>
                            <?php foreach ($brands as $brand): ?>
                                <div class="brand-checkbox">
                                    <input class="form-check-input" type="checkbox" name="brand[]" value="<?= htmlspecialchars($brand) ?>" <?= (isset($_GET['brand']) && in_array($brand, (array)$_GET['brand'])) ? 'checked' : '' ?> onchange="this.form.submit()">
                                    <label class="form-check-label ms-2" for="brand-<?= htmlspecialchars($brand) ?>"><?= htmlspecialchars($brand) ?></label>
                                </div>
                            <?php endforeach; ?>
                        </form>
                    </div>
                </div>

                <!-- Products Grid -->
                <div class="col-lg-9">
                    <!-- Controls Bar -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <form method="get" action="" class="d-flex w-100 justify-content-between align-items-center">
                            <div class="d-flex align-items-center">
                                <span class="me-2 results-count">Show:</span>
                                <select name="per_page" class="show-selector me-2" onchange="this.form.submit()">
                                    <option value="9" <?= (isset($_GET['per_page']) && $_GET['per_page'] == 9) ? 'selected' : '' ?>>9</option>
                                    <option value="12" <?= (!isset($_GET['per_page']) || $_GET['per_page'] == 12) ? 'selected' : '' ?>>12</option>
                                    <option value="18" <?= (isset($_GET['per_page']) && $_GET['per_page'] == 18) ? 'selected' : '' ?>>18</option>
                                    <option value="24" <?= (isset($_GET['per_page']) && $_GET['per_page'] == 24) ? 'selected' : '' ?>>24</option>
                                </select>
                            </div>
                            <div class="d-flex align-items-center">
                                <span class="me-2 results-count">Sort:</span>
                                <select name="sort" class="sort-selector" onchange="this.form.submit()">
                                    <option value="default" <?= (!isset($_GET['sort']) || $_GET['sort'] == 'default') ? 'selected' : '' ?>>Default sorting</option>
                                    <option value="price_asc" <?= (isset($_GET['sort']) && $_GET['sort'] == 'price_asc') ? 'selected' : '' ?>>Price: Low to High</option>
                                    <option value="price_desc" <?= (isset($_GET['sort']) && $_GET['sort'] == 'price_desc') ? 'selected' : '' ?>>Price: High to Low</option>
                                    <option value="newest" <?= (isset($_GET['sort']) && $_GET['sort'] == 'newest') ? 'selected' : '' ?>>Newest First</option>
                                </select>
                            </div>
                            <input type="hidden" name="slug" value="<?= htmlspecialchars($category['slug']) ?>">
                            <?php if (!empty($_GET['sub'])): ?><input type="hidden" name="sub" value="<?= htmlspecialchars($_GET['sub']) ?>"><?php endif; ?>
                            <?php if (!empty($_GET['brand'])): foreach ((array)$_GET['brand'] as $b): ?><input type="hidden" name="brand[]" value="<?= htmlspecialchars($b) ?>"><?php endforeach;
                                                                                                                                                                        endif; ?>
                            <?php if (!empty($_GET['price'])): ?><input type="hidden" name="price" value="<?= htmlspecialchars($_GET['price']) ?>"><?php endif; ?>
                        </form>
                    </div>

                    <!-- Products Row -->
                    <div class="row g-4">
                        <?php
                        // Build dynamic query for products
                        $products = [];
                        $where = "s.category_id = ?";
                        $params = [$category['category_id']];
                        $types = 'i';

                        if (!empty($_GET['sub'])) {
                            $where .= " AND s.slug = ?";
                            $params[] = $_GET['sub'];
                            $types .= 's';
                        }

                        if (!empty($_GET['brand'])) {
                            $brands_filter = (array)$_GET['brand'];
                            $where .= " AND (" . implode(' OR ', array_fill(0, count($brands_filter), 'p.brand = ?')) . ")";
                            foreach ($brands_filter as $b) $params[] = $b;
                            $types .= str_repeat('s', count($brands_filter));
                        }

                        if (!empty($_GET['price'])) {
                            $where .= " AND p.price <= ?";
                            $params[] = (float)$_GET['price'];
                            $types .= 'd';
                        }

                        $sort = 'p.created_at DESC';
                        if (!empty($_GET['sort'])) {
                            if ($_GET['sort'] == 'price_asc') $sort = 'p.price ASC';
                            elseif ($_GET['sort'] == 'price_desc') $sort = 'p.price DESC';
                            elseif ($_GET['sort'] == 'newest') $sort = 'p.created_at DESC';
                        }

                        $per_page = isset($_GET['per_page']) ? max(1, (int)$_GET['per_page']) : 12;
                        $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
                        $offset = ($page - 1) * $per_page;

                        $prod_sql = "SELECT p.* FROM products p JOIN sub_categories s ON p.sub_category_id = s.sub_category_id WHERE $where ORDER BY $sort LIMIT ? OFFSET ?";
                        $params[] = $per_page;
                        $params[] = $offset;
                        $types .= 'ii';

                        $stmt = $conn->prepare($prod_sql);
                        $stmt->bind_param($types, ...$params);
                        $stmt->execute();
                        $res = $stmt->get_result();

                        while ($row = $res->fetch_assoc()) {
                            $products[] = $row;
                        }
                        $stmt->close();

                        if (!empty($products)) {
                            foreach ($products as $p) {
                                $images = !empty($p['images']) ? json_decode($p['images'], true) : [];
                                $img = !empty($images[0]) ? "./admin-dashboard/" . $images[0] : "./assets/images/logo-lorem.jpg";
                                $inStock = $p['stock_quantity'] > 0;
                        ?>
                                <div class="col-md-6 col-xl-4">
                                    <div class="product-card">
                                        <div class="position-relative">
                                            <div class="stock-badge <?= $inStock ? 'in-stock' : 'out-of-stock' ?> text-white"><?= $inStock ? 'In stock' : 'Out of stock' ?></div>
                                            <a href="product-details.php?id=<?= $p['product_id'] ?>">
                                                <img src="<?= $img ?>" class="product-image" style="width:100%;height:220px;object-fit:cover;">
                                            </a>
                                        </div>
                                        <div class="p-3">
                                            <h5 class="product-title"><?= htmlspecialchars($p['product_name']) ?></h5>
                                            <div class="product-price">
                                                ₦<?= number_format($p['price'], 2) ?>
                                                <?php if (!empty($p['discount']) && $p['discount'] > 0): ?>
                                                    <span class="old-price">₦<?= number_format($p['price'] / (1 - ($p['discount'] / 100)), 2) ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <a href="product-details.php?id=<?= $p['product_id'] ?>" class="btn btn-primary w-100 mt-3">View Details</a>
                                        </div>
                                    </div>
                                </div>
                            <?php
                            }
                        } else {
                            ?>
                            <div class="col-12">
                                <div class="alert alert-info">No products found for this category.</div>
                            </div>
                        <?php } ?>
                    </div>

                    <!-- Pagination -->
                    <?php
                    $total_pages = ceil($total_products / $per_page);
                    if ($total_pages > 1):
                    ?>
                        <nav aria-label="Page navigation" class="mt-5">
                            <ul class="pagination justify-content-center">
                                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => max(1, $page - 1)])) ?>" tabindex="-1" aria-disabled="true">Previous</a>
                                </li>
                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <li class="page-item <?= $i == $page ? 'active' : '' ?>"><a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a></li>
                                <?php endfor; ?>
                                <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => min($total_pages, $page + 1)])) ?>">Next</a>
                                </li>
                            </ul>
                        </nav>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Simple JavaScript for category buttons
        document.querySelectorAll('.category-btn').forEach(button => {
            button.addEventListener('click', function() {
                document.querySelectorAll('.category-btn').forEach(btn => {
                    btn.classList.remove('active');
                });
                this.classList.add('active');
            });
        });
    </script>

    <?php include './components/footer.php'; ?>

</body>

</html>