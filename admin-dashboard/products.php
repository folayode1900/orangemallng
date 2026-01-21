<?php
// products.php (single-file dynamic listing page)
require_once 'config.php';

// --------- Helpers ----------
function esc($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}
function placeholder_img()
{
    return "https://via.placeholder.com/300";
}
function badge_for_stock($qty)
{
    if ($qty <= 0) return ['class' => 'badge bg-danger', 'label' => 'Out of Stock', 'rowClass' => 'stock-low'];
    if ($qty <= 10) return ['class' => 'badge bg-warning', 'label' => 'Low Stock', 'rowClass' => 'stock-low'];
    if ($qty <= 20) return ['class' => 'badge bg-warning', 'label' => 'Low Stock', 'rowClass' => 'stock-medium'];
    return ['class' => 'badge bg-success', 'label' => 'Active', 'rowClass' => 'stock-high'];
}

// --------- Handle DELETE (POST) ----------
$delete_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $pid = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
    if ($pid > 0) {
        $stmt = $conn->prepare("DELETE FROM products WHERE product_id = ?");
        $stmt->bind_param("i", $pid);
        if ($stmt->execute()) {
            $delete_msg = 'Product deleted successfully.';
        } else {
            $delete_msg = 'Delete failed: ' . $stmt->error;
        }
        $stmt->close();
    }
}

// --------- Filters, Search, Pagination ----------
$perPage = 9; // affects both grid & table
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;

$search = trim($_GET['q'] ?? '');
$category_id = isset($_GET['category_id']) && $_GET['category_id'] !== '' ? (int)$_GET['category_id'] : null;
$sub_category_id = isset($_GET['sub_category_id']) && $_GET['sub_category_id'] !== '' ? (int)$_GET['sub_category_id'] : null;
$status = $_GET['status'] ?? ''; // in_stock, low_stock, out_of_stock or ''

$where = [];
$params = [];
$types = "";

// search (name, sku, brand)
if ($search !== '') {
    $where[] = "(p.product_name LIKE CONCAT('%',?,'%') OR p.sku LIKE CONCAT('%',?,'%') OR p.brand LIKE CONCAT('%',?,'%'))";
    $params[] = $search;
    $params[] = $search;
    $params[] = $search;
    $types .= "sss";
}
// category filter
if ($category_id !== null) {
    $where[] = "c.category_id = ?";
    $params[] = $category_id;
    $types .= "i";
}
// subcategory filter
if ($sub_category_id !== null) {
    $where[] = "sc.sub_category_id = ?";
    $params[] = $sub_category_id;
    $types .= "i";
}
// stock status filter
if ($status === 'out_of_stock') {
    $where[] = "p.stock_quantity <= 0";
} elseif ($status === 'low_stock') {
    $where[] = "p.stock_quantity > 0 AND p.stock_quantity <= 10";
} elseif ($status === 'in_stock') {
    $where[] = "p.stock_quantity > 10";
}

$whereSql = $where ? ("WHERE " . implode(" AND ", $where)) : "";

// --------- Count total ----------
$countSql = "
    SELECT COUNT(DISTINCT p.product_id) AS total
    FROM products p
    JOIN sub_categories sc ON p.sub_category_id = sc.sub_category_id
    JOIN categories c ON sc.category_id = c.category_id
    $whereSql
";
$countStmt = $conn->prepare($countSql);
if ($types) $countStmt->bind_param($types, ...$params);
$countStmt->execute();
$countRes = $countStmt->get_result()->fetch_assoc();
$totalRows = (int)($countRes['total'] ?? 0);
$countStmt->close();

$totalPages = max(1, (int)ceil($totalRows / $perPage));

// --------- Fetch products (with avg rating + count) ----------
$listSql = "
    SELECT 
        p.*,
        sc.sub_category_name,
        c.category_name,
        COALESCE(AVG(pr.rating),0) AS avg_rating,
        COUNT(pr.review_id) AS review_count
    FROM products p
    JOIN sub_categories sc ON p.sub_category_id = sc.sub_category_id
    JOIN categories c ON sc.category_id = c.category_id
    LEFT JOIN product_reviews pr ON pr.product_id = p.product_id
    $whereSql
    GROUP BY p.product_id
    ORDER BY p.created_at DESC
    LIMIT ? OFFSET ?
";
$listStmt = $conn->prepare($listSql);

if ($types) {
    $bindTypes = $types . "ii";
    $bindParams = array_merge($params, [$perPage, $offset]);
    $listStmt->bind_param($bindTypes, ...$bindParams);
} else {
    $listStmt->bind_param("ii", $perPage, $offset);
}

$listStmt->execute();
$productsRes = $listStmt->get_result();
$products = [];
while ($row = $productsRes->fetch_assoc()) {
    // decode a few JSON fields for later (keep originals too)
    $row['_images'] = [];
    if (!empty($row['images'])) {
        $dec = json_decode($row['images'], true);
        if (is_array($dec)) $row['_images'] = $dec;
    }
    $row['_colors'] = [];
    if (!empty($row['colors'])) {
        $dec = json_decode($row['colors'], true);
        if (is_array($dec)) $row['_colors'] = $dec;
    }
    $row['_connectivity'] = [];
    if (!empty($row['connectivity'])) {
        $dec = json_decode($row['connectivity'], true);
        if (is_array($dec)) $row['_connectivity'] = $dec;
    }
    $row['_compatibility'] = [];
    if (!empty($row['compatibility'])) {
        $dec = json_decode($row['compatibility'], true);
        if (is_array($dec)) $row['_compatibility'] = $dec;
    }
    $row['_tags'] = [];
    if (!empty($row['tags'])) {
        $dec = json_decode($row['tags'], true);
        if (is_array($dec)) $row['_tags'] = $dec;
    }
    $products[] = $row;
}
$listStmt->close();

// --------- Category + Subcategory lists for filters ----------
$cats = [];
$catRes = $conn->query("SELECT category_id, category_name FROM categories WHERE status='active' ORDER BY category_name");
while ($r = $catRes->fetch_assoc()) {
    $cats[] = $r;
}

$subsByCat = [];
$subsRes = $conn->query("
    SELECT sub_category_id, sub_category_name, category_id 
    FROM sub_categories 
    WHERE status='active' 
    ORDER BY sub_category_name
");
while ($r = $subsRes->fetch_assoc()) {
    $subsByCat[(int)$r['category_id']][] = $r;
}

// Prepack products for modal JS (id -> product payload)
$clientProducts = [];
foreach ($products as $p) {
    $clientProducts[$p['product_id']] = [
        'id' => (int)$p['product_id'],
        'name' => $p['product_name'],
        'sku' => $p['sku'],
        'brand' => $p['brand'],
        'price' => (float)$p['price'],
        'stock' => (int)$p['stock_quantity'],
        'description' => $p['description'],
        'storage' => $p['storage_size'],
        'category' => $p['category_name'] . " > " . $p['sub_category_name'],
        'images' => $p['_images'],
        'colors' => $p['_colors'],
        'connectivity' => $p['_connectivity'],
        'compatibility' => $p['_compatibility'],
        'tags' => $p['_tags'],
        'avg_rating' => round((float)$p['avg_rating'], 1),
        'review_count' => (int)$p['review_count'],
        'is_featured' => (bool)$p['is_featured'],
        'featured_start' => $p['featured_start'],
        'featured_end' => $p['featured_end'],
    ];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orange Mall - Products Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="./assets/css/index.css">
  <link rel="icon" type="image/x-icon" href="../favicon/favicon.ico">

    <style>
        /* Page specific styles */
        .modal-content {
            border-radius: 1rem;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.15);
            border: none;
        }

        .modal-header {
            background: linear-gradient(90deg, #007bff 0%, #00c6ff 100%);
            color: #fff;
            border-top-left-radius: 1rem;
            border-top-right-radius: 1rem;
            padding: 1.5rem 2rem;
        }

        .modal-title {
            font-weight: 600;
            font-size: 1.5rem;
        }

        .modal-body {
            background: #f8f9fa;
            padding: 2rem;
        }

        .modal-footer {
            background: #f1f3f6;
            border-bottom-left-radius: 1rem;
            border-bottom-right-radius: 1rem;
            padding: 1.5rem 2rem;
        }

        #detailProductDiscount {
            background: linear-gradient(90deg, #ff512f 0%, #dd2476 100%);
            color: #fff;
            font-weight: 500;
            padding: 0.5em 1em;
            border-radius: 0.5em;
            font-size: 1.1em;
        }

        #detailProductPrice {
            font-size: 2rem;
            font-weight: 700;
        }

        #detailProductStock {
            font-size: 1.1em;
        }

        .modal-xl {
            max-width: 1000px;
        }

        .page-content {
            display: none;
        }

        .page-content.active {
            display: block;
        }

        .product-img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
        }

        .product-card-img {
            height: 200px;
            object-fit: contain;
            padding: 15px;
        }

        .view-toggle {
            cursor: pointer;
        }

        .view-toggle.active {
            color: var(--primary-blue);
        }

        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
        }

        .stock-low {
            color: #dc3545;
            font-weight: 600;
        }

        .stock-medium {
            color: #fd7e14;
            font-weight: 600;
        }

        .stock-high {
            color: #198754;
            font-weight: 600;
        }

        .rating-stars {
            color: #ffc107;
        }

        .image-preview {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 8px;
            margin-right: 10px;
            margin-bottom: 10px;
        }

        .tag-badge {
            cursor: pointer;
            margin-right: 5px;
            margin-bottom: 5px;
        }

        .btn-linklike {
            text-decoration: none;
            color: inherit;
        }

        .btn-linklike:hover {
            text-decoration: none;
            color: inherit;
        }
    </style>
</head>

<body>

    <?php include './components/header.php'; ?>

    <div id="content">
        <div class="page-content active" id="all-products">
            <div class="container-fluid">
                <div class="d-sm-flex align-items-center justify-content-between mb-4">
                    <h1 class="h3 mb-0 text-gray-800">Products Management</h1>
                    <button class="btn btn-primary page-nav-btn">
                        <a href="add-products.php" class="btn-linklike"><i class="bi bi-plus-circle me-1"></i> Add New Product</a>
                    </button>
                </div>

                <?php if ($delete_msg): ?>
                    <div class="alert alert-info"><?= esc($delete_msg) ?></div>
                <?php endif; ?>

                <!-- Filters and View Toggle -->
                <div class="card dashboard-card mb-4">
                    <div class="card-body">
                        <form class="row align-items-center" method="GET" action="products.php">
                            <div class="col-md-8">
                                <div class="row">
                                    <div class="col-md-3 mb-2 mb-md-0">
                                        <select class="form-select" id="categoryFilter" name="category_id">
                                            <option value="">All Categories</option>
                                            <?php foreach ($cats as $c): ?>
                                                <option value="<?= (int)$c['category_id'] ?>" <?= ($category_id == $c['category_id'] ? 'selected' : '') ?>>
                                                    <?= esc($c['category_name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-3 mb-2 mb-md-0">
                                        <select class="form-select" id="subCategoryFilter" name="sub_category_id" <?= $category_id ? '' : 'disabled' ?>>
                                            <option value="">All Subcategories</option>
                                            <!-- options injected by JS based on selected category -->
                                        </select>
                                    </div>
                                    <div class="col-md-3 mb-2 mb-md-0">
                                        <select class="form-select" id="statusFilter" name="status">
                                            <option value="">All Status</option>
                                            <option value="in_stock" <?= $status === 'in_stock' ? 'selected' : '' ?>>In Stock</option>
                                            <option value="low_stock" <?= $status === 'low_stock' ? 'selected' : '' ?>>Low Stock</option>
                                            <option value="out_of_stock" <?= $status === 'out_of_stock' ? 'selected' : '' ?>>Out of Stock</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="input-group">
                                            <input type="text" class="form-control" placeholder="Search products..." id="searchInput" name="q" value="<?= esc($search) ?>">
                                            <button class="btn btn-outline-secondary" type="submit">
                                                <i class="bi bi-search"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 text-md-end mt-3 mt-md-0">
                                <div class="btn-group" role="group">
                                    <button type="button" class="btn btn-outline-secondary view-toggle active" id="tableView">
                                        <i class="bi bi-list-ul"></i> Table View
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary view-toggle" id="gridView">
                                        <i class="bi bi-grid"></i> Grid View
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Products Table View -->
                <div class="card dashboard-card mb-4" id="table-view">
                    <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                        <h6 class="m-0 font-weight-bold text-primary">All Products</h6>
                        <div class="dropdown no-arrow">
                            <a class="dropdown-toggle" href="#" role="button" id="dropdownMenuLink" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-three-dots-vertical"></i>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end shadow animated--fade-in" aria-labelledby="dropdownMenuLink">
                                <li><a class="dropdown-item" href="#" onclick="window.print()">Print</a></li>
                                <li><a class="dropdown-item" href="#" onclick="exportCSV()">Export as CSV</a></li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li><a class="dropdown-item" href="products.php">Refresh</a></li>
                            </ul>
                        </div>
                    </div>

                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Image</th>
                                        <th>Product Name</th>
                                        <th>Category</th>
                                        <th>SKU</th>
                                        <th>Price</th>
                                        <th>Discount (%)</th>
                                        <th>Stock</th>
                                        <th>Status</th>
                                        <th style="width:160px;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($products)): ?>
                                        <tr>
                                            <td colspan="9" class="text-center text-muted">No products found.</td>
                                        </tr>
                                        <?php else: foreach ($products as $p):
                                            $img = $p['_images'][0] ?? placeholder_img();
                                            $badge = badge_for_stock((int)$p['stock_quantity']);
                                        ?>
                                            <tr>
                                                <td>#<?= esc($p['product_id']) ?></td>
                                                <td><img src="<?= esc($img) ?>" class="product-img" alt="Product"></td>
                                                <td><?= esc($p['product_name']) ?></td>
                                                <td><?= esc($p['category_name']) ?> &gt; <?= esc($p['sub_category_name']) ?></td>
                                                <td><?= esc($p['sku']) ?></td>
                                                <td>₦<?= number_format((float)$p['price'], 2) ?></td>
                                                <td><?= isset($p['discount']) ? number_format((float)$p['discount'], 2) : '0.00' ?>%</td>
                                                <td class="<?= esc($badge['rowClass']) ?>"><?= (int)$p['stock_quantity'] ?></td>
                                                <td><span class="<?= esc($badge['class']) ?>"><?= esc($badge['label']) ?></span></td>
                                                <td>
                                                    <button
                                                        class="btn btn-sm btn-outline-secondary me-1 view-product"
                                                        data-product-id="<?= (int)$p['product_id'] ?>"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#productDetailsModal"
                                                        title="View">
                                                        <i class="bi bi-eye"></i>
                                                    </button>

                                                    <form action="edit-products.php" method="POST" class="d-inline">
                                                        <input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-primary me-1" title="Edit">
                                                            <i class="bi bi-pencil"></i>
                                                        </button>
                                                    </form>

                                                    <form action="products.php?<?= esc(http_build_query(['page' => $page, 'q' => $search, 'category_id' => $category_id, 'sub_category_id' => $sub_category_id, 'status' => $status])) ?>" method="POST" class="d-inline" onsubmit="return confirm('Delete this product?');">
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                    <?php endforeach;
                                    endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <nav aria-label="Page navigation">
                            <ul class="pagination justify-content-center mt-4">
                                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                    <a class="page-link" href="?<?= esc(http_build_query(array_merge($_GET, ['page' => $page - 1 <= 0 ? 1 : $page - 1]))) ?>">Previous</a>
                                </li>
                                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                    <li class="page-item <?= $page == $i ? 'active' : '' ?>">
                                        <a class="page-link" href="?<?= esc(http_build_query(array_merge($_GET, ['page' => $i]))) ?>"><?= $i ?></a>
                                    </li>
                                <?php endfor; ?>
                                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                                    <a class="page-link" href="?<?= esc(http_build_query(array_merge($_GET, ['page' => min($totalPages, $page + 1)]))) ?>">Next</a>
                                </li>
                            </ul>
                        </nav>
                    </div>
                </div>

                <!-- Products Grid View -->
                <div class="product-grid mb-4" id="grid-view" style="display:none;">
                    <?php if (empty($products)): ?>
                        <div class="text-center text-muted">No products found.</div>
                        <?php else: foreach ($products as $p):
                            $img = $p['_images'][0] ?? placeholder_img();
                            $badge = badge_for_stock((int)$p['stock_quantity']);
                            $starsFull = floor($p['avg_rating']);
                            $starsHalf = ($p['avg_rating'] - $starsFull) >= 0.5 ? 1 : 0;
                            $starsEmpty = 5 - $starsFull - $starsHalf;
                        ?>
                            <div class="card dashboard-card">
                                <img src="<?= esc($img) ?>" class="card-img-top product-card-img" alt="Product">
                                <div class="card-body">
                                    <h5 class="card-title"><?= esc($p['product_name']) ?></h5>
                                    <p class="card-text text-muted"><?= esc($p['category_name']) ?> &gt; <?= esc($p['sub_category_name']) ?></p>
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="h5 mb-0">₦<?= number_format((float)$p['price'], 2) ?></span>
                                        <span class="<?= esc($badge['rowClass']) ?>"><?= (int)$p['stock_quantity'] ?> in stock</span>
                                    </div>
                                    <div class="rating-stars mb-2">
                                        <?php for ($i = 0; $i < $starsFull; $i++): ?><i class="bi bi-star-fill"></i><?php endfor; ?>
                                        <?php if ($starsHalf): ?><i class="bi bi-star-half"></i><?php endif; ?>
                                        <?php for ($i = 0; $i < $starsEmpty; $i++): ?><i class="bi bi-star"></i><?php endfor; ?>
                                        <span class="text-muted ms-1">(<?= (int)$p['review_count'] ?>)</span>
                                    </div>
                                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                        <button
                                            class="btn btn-sm btn-outline-secondary me-md-2 view-product"
                                            data-product-id="<?= (int)$p['product_id'] ?>"
                                            data-bs-toggle="modal"
                                            data-bs-target="#productDetailsModal">
                                            <i class="bi bi-eye"></i> View
                                        </button>

                                        <form action="edit-products.php" method="POST" class="d-inline">
                                            <input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-primary me-md-2">
                                                <i class="bi bi-pencil"></i> Edit
                                            </button>
                                        </form>

                                        <form action="products.php?<?= esc(http_build_query($_GET)) ?>" method="POST" class="d-inline" onsubmit="return confirm('Delete this product?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                    <?php endforeach;
                    endif; ?>
                </div>

            </div>
        </div>
    </div>

    <!-- Product Details Modal -->
    <div class="modal fade" id="productDetailsModal" tabindex="-1" aria-labelledby="productDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="productDetailsModalLabel">Product Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <!-- Carousel -->
                            <div id="productCarousel" class="carousel slide mb-4" data-bs-ride="carousel">
                                <div class="carousel-inner" id="carouselInner"></div>
                                <button class="carousel-control-prev" type="button" data-bs-target="#productCarousel" data-bs-slide="prev">
                                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                                    <span class="visually-hidden">Previous</span>
                                </button>
                                <button class="carousel-control-next" type="button" data-bs-target="#productCarousel" data-bs-slide="next">
                                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                                    <span class="visually-hidden">Next</span>
                                </button>
                            </div>

                            <div class="card mb-4">
                                <div class="card-header">
                                    <h6 class="mb-0">Product Images</h6>
                                </div>
                                <div class="card-body">
                                    <div class="d-flex flex-wrap" id="thumbs"></div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <h3 id="detailProductName">—</h3>
                            <p class="text-muted" id="detailProductSKU">SKU: —</p>

                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div class="d-flex flex-column flex-md-row align-items-md-center gap-3 w-100">
                                    <span class="h4 text-primary" id="detailProductPrice">₦0.00</span>
                                    <span class="badge bg-success fs-6" id="detailProductDiscount">0% OFF</span>
                                    <span class="" id="detailProductStock">— in stock</span>
                                </div>
                            </div>

                            <div class="mb-4">
                                <h6>Description</h6>
                                <p id="detailProductDescription">—</p>
                            </div>

                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <h6>Category</h6>
                                    <p id="detailProductCategory">—</p>
                                </div>
                                <div class="col-md-6">
                                    <h6>Brand</h6>
                                    <p id="detailProductBrand">—</p>
                                </div>
                            </div>

                            <div class="mb-4">
                                <h6>Specifications</h6>
                                <ul class="list-unstyled" id="detailProductSpecification"></ul>
                                <ul class="list-unstyled">
                                    <li><strong>Storage Size:</strong> <span id="detailProductStorage">N/A</span></li>
                                    <li><strong>Colors:</strong> <span id="detailProductColors">—</span></li>
                                    <li><strong>Connectivity:</strong> <span id="detailProductConnectivity">—</span></li>
                                    <li><strong>Compatibility:</strong> <span id="detailProductCompatibility">—</span></li>
                                </ul>
                            </div>

                            <div class="mb-4">
                                <h6>Tags</h6>
                                <div id="detailProductTags"></div>
                            </div>

                            <div class="mb-4">
                                <h6>Featured Status</h6>
                                <p id="detailProductFeatured">—</p>
                            </div>

                            <div class="mb-4">
                                <h6>Product Reviews</h6>
                                <div class="d-flex align-items-center mb-2">
                                    <div class="rating-stars me-2" id="detailRatingStars"></div>
                                    <span id="detailRatingText"></span>
                                </div>
                                <button class="btn btn-sm btn-outline-primary" disabled>View All Reviews</button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <form action="edit-products.php" method="POST" id="modalEditForm" class="me-auto">
                        <input type="hidden" name="product_id" id="modalEditId" value="">
                        <button type="submit" class="btn btn-primary">Edit Product</button>
                    </form>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        const subsByCat = <?= json_encode($subsByCat, JSON_UNESCAPED_UNICODE) ?>;
        const selectedCat = <?= $category_id !== null ? (int)$category_id : 'null' ?>;
        const selectedSub = <?= $sub_category_id !== null ? (int)$sub_category_id : 'null' ?>;

        // Build subcategory options based on selected category
        function buildSubcats(catId) {
            const subSel = document.getElementById('subCategoryFilter');
            subSel.innerHTML = '<option value="">All Subcategories</option>';
            if (!catId || !subsByCat[catId]) {
                subSel.disabled = true;
                return;
            }
            subsByCat[catId].forEach(sc => {
                const opt = document.createElement('option');
                opt.value = sc.sub_category_id;
                opt.textContent = sc.sub_category_name;
                if (selectedSub && Number(selectedSub) === Number(sc.sub_category_id)) opt.selected = true;
                subSel.appendChild(opt);
            });
            subSel.disabled = false;
        }

        document.addEventListener('DOMContentLoaded', function() {
            const tableView = document.getElementById('tableView');
            const gridView = document.getElementById('gridView');
            const tableViewSection = document.getElementById('table-view');
            const gridViewSection = document.getElementById('grid-view');

            tableView.addEventListener('click', function() {
                this.classList.add('active');
                gridView.classList.remove('active');
                tableViewSection.style.display = 'block';
                gridViewSection.style.display = 'none';
            });

            gridView.addEventListener('click', function() {
                this.classList.add('active');
                tableView.classList.remove('active');
                gridViewSection.style.display = 'grid';
                tableViewSection.style.display = 'none';
            });

            // init subcategories
            const catSel = document.getElementById('categoryFilter');
            catSel.addEventListener('change', function() {
                document.getElementById('subCategoryFilter').value = '';
                buildSubcats(Number(this.value));
            });
            if (selectedCat) {
                document.getElementById('categoryFilter').value = selectedCat;
                buildSubcats(selectedCat);
            }

            // Modal population (no extra requests)
            const PRODUCTS = <?= json_encode($clientProducts, JSON_UNESCAPED_UNICODE) ?>;

            function setStars(container, avg) {
                container.innerHTML = '';
                const full = Math.floor(avg);
                const half = (avg - full) >= 0.5 ? 1 : 0;
                const empty = 5 - full - half;
                for (let i = 0; i < full; i++) {
                    container.insertAdjacentHTML('beforeend', '<i class="bi bi-star-fill"></i>');
                }
                if (half) container.insertAdjacentHTML('beforeend', '<i class="bi bi-star-half"></i>');
                for (let i = 0; i < empty; i++) {
                    container.insertAdjacentHTML('beforeend', '<i class="bi bi-star"></i>');
                }
            }

            function setStockSpan(span, qty) {
                span.className = '';
                if (qty <= 0) {
                    span.classList.add('stock-low');
                    span.textContent = 'Out of stock';
                } else if (qty <= 10) {
                    span.classList.add('stock-low');
                    span.textContent = qty + ' in stock';
                } else if (qty <= 20) {
                    span.classList.add('stock-medium');
                    span.textContent = qty + ' in stock';
                } else {
                    span.classList.add('stock-high');
                    span.textContent = qty + ' in stock';
                }
            }

            document.querySelectorAll('.view-product').forEach(btn => {
                btn.addEventListener('click', function() {
                    const id = this.getAttribute('data-product-id');
                    const p = PRODUCTS[id];
                    if (!p) return;

                    document.getElementById('detailProductName').textContent = p.name || '—';
                    document.getElementById('detailProductSKU').textContent = 'SKU: ' + (p.sku || '—');
                    document.getElementById('detailProductPrice').textContent = '₦' + Number(p.price || 0).toFixed(2);
                    document.getElementById('detailProductDiscount').textContent = (p.discount ? Number(p.discount).toFixed(2) : '0.00') + '% OFF';
                    setStockSpan(document.getElementById('detailProductStock'), Number(p.stock || 0));
                    document.getElementById('detailProductDescription').textContent = p.description || '—';
                    document.getElementById('detailProductCategory').textContent = p.category || '—';
                    document.getElementById('detailProductBrand').textContent = p.brand || '—';
                    document.getElementById('detailProductStorage').textContent = p.storage || 'N/A';

                    document.getElementById('detailProductColors').textContent = (p.colors && p.colors.length) ? p.colors.join(', ') : '—';
                    // Specifications as bullets
                    const specList = document.getElementById('detailProductSpecification');
                    specList.innerHTML = '';
                    if (p.specification) {
                        p.specification.split(/\r?\n/).forEach(function(line) {
                            if (line.trim()) {
                                const li = document.createElement('li');
                                li.textContent = line.trim();
                                specList.appendChild(li);
                            }
                        });
                    } else {
                        const li = document.createElement('li');
                        li.textContent = 'No specifications available.';
                        specList.appendChild(li);
                    }
                    document.getElementById('detailProductConnectivity').textContent = (p.connectivity && p.connectivity.length) ? p.connectivity.join(', ') : '—';
                    document.getElementById('detailProductCompatibility').textContent = (p.compatibility && p.compatibility.length) ? p.compatibility.join(', ') : '—';

                    const tagsWrap = document.getElementById('detailProductTags');
                    tagsWrap.innerHTML = '';
                    if (p.tags && p.tags.length) {
                        p.tags.forEach(t => {
                            const span = document.createElement('span');
                            span.className = 'badge bg-light text-dark me-1';
                            span.textContent = t;
                            tagsWrap.appendChild(span);
                        });
                    } else {
                        tagsWrap.textContent = '—';
                    }

                    const feat = document.getElementById('detailProductFeatured');
                    if (p.is_featured) {
                        const endTxt = p.featured_end ? new Date(p.featured_end).toLocaleString() : 'N/A';
                        feat.textContent = 'Currently featured (Ends: ' + endTxt + ')';
                    } else {
                        feat.textContent = 'Not featured';
                    }

                    const stars = document.getElementById('detailRatingStars');
                    setStars(stars, Number(p.avg_rating || 0));
                    document.getElementById('detailRatingText').textContent = (p.avg_rating || 0) + '/5 (' + (p.review_count || 0) + ' reviews)';

                    // carousel & thumbs
                    const inner = document.getElementById('carouselInner');
                    const thumbs = document.getElementById('thumbs');
                    inner.innerHTML = '';
                    thumbs.innerHTML = '';
                    const imgs = (p.images && p.images.length) ? p.images : ['<?= placeholder_img() ?>'];
                    imgs.forEach((src, idx) => {
                        inner.insertAdjacentHTML('beforeend', `
                    <div class="carousel-item ${idx===0?'active':''}">
                        <img src="${src}" class="d-block w-100" alt="Product Image">
                    </div>
                `);
                        thumbs.insertAdjacentHTML('beforeend', `<img src="${src}" class="image-preview me-2 mb-2" alt="Thumbnail">`);
                    });

                    // Edit form in modal
                    document.getElementById('modalEditId').value = id;
                });
            });
        });

        // CSV export (basic client-side)
        function exportCSV() {
            const rows = [...document.querySelectorAll('#table-view table tbody tr')];
            if (!rows.length) return;
            const headers = ["ID", "Product Name", "Category", "SKU", "Price", "Stock", "Status"];
            let csv = headers.join(",") + "\n";
            rows.forEach(r => {
                const tds = r.querySelectorAll('td');
                if (tds.length < 9) return;
                const id = tds[0].innerText.trim();
                const name = tds[2].innerText.trim().replaceAll(',', ' ');
                const cat = tds[3].innerText.trim().replaceAll(',', ' ');
                const sku = tds[4].innerText.trim();
                const price = tds[5].innerText.trim();
                const stock = tds[6].innerText.trim();
                const status = tds[7].innerText.trim();
                csv += [id, name, cat, sku, price, stock, status].join(",") + "\n";
            });
            const blob = new Blob([csv], {
                type: "text/csv"
            });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = "products.csv";
            a.click();
            URL.revokeObjectURL(url);
        }
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="./assets/js/index.js"></script>
</body>

</html>