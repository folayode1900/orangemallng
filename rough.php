<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Orange Store - Categories Management</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="stylesheet" href="./assets/css/index.css">
  <style>
    /* Page specific styles */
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

    /* Custom styles for products page */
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
  </style>
</head>

<body>

  <?php include './components/header.php'; ?>

  <!-- Content -->
  <div id="content">
    <div class="container-fluid">
      <!-- Page Heading -->
      <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Products Management</h1>
        <a href="#" class="d-none d-sm-inline-block btn btn-sm btn-primary shadow-sm">
          <i class="bi bi-plus-circle me-1"></i> Add New Product
        </a>
      </div>

      <!-- Filters and View Toggle -->
      <div class="card dashboard-card mb-4">
        <div class="card-body">
          <div class="row align-items-center">
            <div class="col-md-8">
              <div class="row">
                <div class="col-md-3 mb-2 mb-md-0">
                  <select class="form-select" id="categoryFilter">
                    <option value="">All Categories</option>
                    <option value="1">Electronics</option>
                    <option value="2">Clothing</option>
                    <option value="3">Home & Kitchen</option>
                  </select>
                </div>
                <div class="col-md-3 mb-2 mb-md-0">
                  <select class="form-select" id="statusFilter">
                    <option value="">All Status</option>
                    <option value="in_stock">In Stock</option>
                    <option value="low_stock">Low Stock</option>
                    <option value="out_of_stock">Out of Stock</option>
                  </select>
                </div>
                <div class="col-md-6">
                  <div class="input-group">
                    <input type="text" class="form-control" placeholder="Search products..." id="searchInput">
                    <button class="btn btn-outline-secondary" type="button">
                      <i class="bi bi-search"></i>
                    </button>
                  </div>
                </div>
              </div>
            </div>
            <div class="col-md-4 text-md-end">
              <div class="btn-group" role="group">
                <button type="button" class="btn btn-outline-secondary view-toggle active" id="tableView">
                  <i class="bi bi-list-ul"></i> Table View
                </button>
                <button type="button" class="btn btn-outline-secondary view-toggle" id="gridView">
                  <i class="bi bi-grid"></i> Grid View
                </button>
              </div>
            </div>
          </div>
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
              <li><a class="dropdown-item" href="#">Export as CSV</a></li>
              <li><a class="dropdown-item" href="#">Print</a></li>
              <li>
                <hr class="dropdown-divider">
              </li>
              <li><a class="dropdown-item" href="#">Refresh</a></li>
            </ul>
          </div>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-hover">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Image</th>
                  <th>Product Name</th>
                  <th>Category</th>
                  <th>SKU</th>
                  <th>Price</th>
                  <th>Stock</th>
                  <th>Status</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td>#PROD-001</td>
                  <td><img src="https://via.placeholder.com/60" class="product-img" alt="Product"></td>
                  <td>Wireless Bluetooth Headphones</td>
                  <td>Electronics > Audio</td>
                  <td>WH-1000XM4</td>
                  <td>$249.99</td>
                  <td class="stock-high">45</td>
                  <td><span class="badge bg-success">Active</span></td>
                  <td>
                    <button class="btn btn-sm btn-outline-primary me-1"><i class="bi bi-pencil"></i></button>
                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                  </td>
                </tr>
                <tr>
                  <td>#PROD-002</td>
                  <td><img src="https://via.placeholder.com/60" class="product-img" alt="Product"></td>
                  <td>Smart Watch Series 5</td>
                  <td>Electronics > Wearables</td>
                  <td>SW-S5-BLK</td>
                  <td>$199.99</td>
                  <td class="stock-medium">12</td>
                  <td><span class="badge bg-success">Active</span></td>
                  <td>
                    <button class="btn btn-sm btn-outline-primary me-1"><i class="bi bi-pencil"></i></button>
                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                  </td>
                </tr>
                <tr>
                  <td>#PROD-003</td>
                  <td><img src="https://via.placeholder.com/60" class="product-img" alt="Product"></td>
                  <td>USB-C Charging Cable</td>
                  <td>Electronics > Accessories</td>
                  <td>USB-C-1M</td>
                  <td>$15.99</td>
                  <td class="stock-low">3</td>
                  <td><span class="badge bg-warning">Low Stock</span></td>
                  <td>
                    <button class="btn btn-sm btn-outline-primary me-1"><i class="bi bi-pencil"></i></button>
                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                  </td>
                </tr>
                <tr>
                  <td>#PROD-004</td>
                  <td><img src="https://via.placeholder.com/60" class="product-img" alt="Product"></td>
                  <td>Cotton T-Shirt</td>
                  <td>Clothing > Men</td>
                  <td>CTS-M-BLK</td>
                  <td>$24.99</td>
                  <td class="stock-high">78</td>
                  <td><span class="badge bg-success">Active</span></td>
                  <td>
                    <button class="btn btn-sm btn-outline-primary me-1"><i class="bi bi-pencil"></i></button>
                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                  </td>
                </tr>
                <tr>
                  <td>#PROD-005</td>
                  <td><img src="https://via.placeholder.com/60" class="product-img" alt="Product"></td>
                  <td>Stainless Steel Water Bottle</td>
                  <td>Home > Kitchen</td>
                  <td>SSWB-500</td>
                  <td>$29.99</td>
                  <td class="stock-medium">8</td>
                  <td><span class="badge bg-success">Active</span></td>
                  <td>
                    <button class="btn btn-sm btn-outline-primary me-1"><i class="bi bi-pencil"></i></button>
                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
          <nav aria-label="Page navigation example">
            <ul class="pagination justify-content-center mt-4">
              <li class="page-item disabled">
                <a class="page-link" href="#" tabindex="-1">Previous</a>
              </li>
              <li class="page-item active"><a class="page-link" href="#">1</a></li>
              <li class="page-item"><a class="page-link" href="#">2</a></li>
              <li class="page-item"><a class="page-link" href="#">3</a></li>
              <li class="page-item">
                <a class="page-link" href="#">Next</a>
              </li>
            </ul>
          </nav>
        </div>
      </div>

      <!-- Products Grid View -->
      <div class="product-grid mb-4" id="grid-view" style="display: none;">
        <div class="card dashboard-card">
          <img src="https://via.placeholder.com/300" class="card-img-top product-card-img" alt="Product">
          <div class="card-body">
            <h5 class="card-title">Wireless Bluetooth Headphones</h5>
            <p class="card-text text-muted">Electronics > Audio</p>
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="h5 mb-0">$249.99</span>
              <span class="stock-high">45 in stock</span>
            </div>
            <div class="rating-stars mb-2">
              <i class="bi bi-star-fill"></i>
              <i class="bi bi-star-fill"></i>
              <i class="bi bi-star-fill"></i>
              <i class="bi bi-star-fill"></i>
              <i class="bi bi-star-half"></i>
              <span class="text-muted ms-1">(128)</span>
            </div>
            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
              <button class="btn btn-sm btn-outline-primary me-md-2"><i class="bi bi-pencil"></i> Edit</button>
              <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
            </div>
          </div>
        </div>

        <div class="card dashboard-card">
          <img src="https://via.placeholder.com/300" class="card-img-top product-card-img" alt="Product">
          <div class="card-body">
            <h5 class="card-title">Smart Watch Series 5</h5>
            <p class="card-text text-muted">Electronics > Wearables</p>
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="h5 mb-0">$199.99</span>
              <span class="stock-medium">12 in stock</span>
            </div>
            <div class="rating-stars mb-2">
              <i class="bi bi-star-fill"></i>
              <i class="bi bi-star-fill"></i>
              <i class="bi bi-star-fill"></i>
              <i class="bi bi-star-fill"></i>
              <i class="bi bi-star"></i>
              <span class="text-muted ms-1">(87)</span>
            </div>
            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
              <button class="btn btn-sm btn-outline-primary me-md-2"><i class="bi bi-pencil"></i> Edit</button>
              <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
            </div>
          </div>
        </div>

        <div class="card dashboard-card">
          <img src="https://via.placeholder.com/300" class="card-img-top product-card-img" alt="Product">
          <div class="card-body">
            <h5 class="card-title">USB-C Charging Cable</h5>
            <p class="card-text text-muted">Electronics > Accessories</p>
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="h5 mb-0">$15.99</span>
              <span class="stock-low">3 in stock</span>
            </div>
            <div class="rating-stars mb-2">
              <i class="bi bi-star-fill"></i>
              <i class="bi bi-star-fill"></i>
              <i class="bi bi-star-fill"></i>
              <i class="bi bi-star-fill"></i>
              <i class="bi bi-star-fill"></i>
              <span class="text-muted ms-1">(256)</span>
            </div>
            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
              <button class="btn btn-sm btn-outline-primary me-md-2"><i class="bi bi-pencil"></i> Edit</button>
              <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
            </div>
          </div>
        </div>

        <div class="card dashboard-card">
          <img src="https://via.placeholder.com/300" class="card-img-top product-card-img" alt="Product">
          <div class="card-body">
            <h5 class="card-title">Cotton T-Shirt</h5>
            <p class="card-text text-muted">Clothing > Men</p>
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="h5 mb-0">$24.99</span>
              <span class="stock-high">78 in stock</span>
            </div>
            <div class="rating-stars mb-2">
              <i class="bi bi-star-fill"></i>
              <i class="bi bi-star-fill"></i>
              <i class="bi bi-star-fill"></i>
              <i class="bi bi-star-fill"></i>
              <i class="bi bi-star-half"></i>
              <span class="text-muted ms-1">(64)</span>
            </div>
            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
              <button class="btn btn-sm btn-outline-primary me-md-2"><i class="bi bi-pencil"></i> Edit</button>
              <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
            </div>
          </div>
        </div>

        <div class="card dashboard-card">
          <img src="https://via.placeholder.com/300" class="card-img-top product-card-img" alt="Product">
          <div class="card-body">
            <h5 class="card-title">Stainless Steel Water Bottle</h5>
            <p class="card-text text-muted">Home > Kitchen</p>
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="h5 mb-0">$29.99</span>
              <span class="stock-medium">8 in stock</span>
            </div>
            <div class="rating-stars mb-2">
              <i class="bi bi-star-fill"></i>
              <i class="bi bi-star-fill"></i>
              <i class="bi bi-star-fill"></i>
              <i class="bi bi-star-fill"></i>
              <i class="bi bi-star"></i>
              <span class="text-muted ms-1">(42)</span>
            </div>
            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
              <button class="btn btn-sm btn-outline-primary me-md-2"><i class="bi bi-pencil"></i> Edit</button>
              <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
            </div>
          </div>
        </div>
      </div>

      <!-- Product Details Modal -->
      <div class="modal fade" id="productDetailsModal" tabindex="-1" aria-labelledby="productDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="productDetailsModalLabel">Product Details</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
              <div class="row">
                <div class="col-md-6">
                  <div id="productCarousel" class="carousel slide" data-bs-ride="carousel">
                    <div class="carousel-inner">
                      <div class="carousel-item active">
                        <img src="https://via.placeholder.com/400" class="d-block w-100" alt="Product Image">
                      </div>
                      <div class="carousel-item">
                        <img src="https://via.placeholder.com/400" class="d-block w-100" alt="Product Image">
                      </div>
                      <div class="carousel-item">
                        <img src="https://via.placeholder.com/400" class="d-block w-100" alt="Product Image">
                      </div>
                    </div>
                    <button class="carousel-control-prev" type="button" data-bs-target="#productCarousel" data-bs-slide="prev">
                      <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                      <span class="visually-hidden">Previous</span>
                    </button>
                    <button class="carousel-control-next" type="button" data-bs-target="#productCarousel" data-bs-slide="next">
                      <span class="carousel-control-next-icon" aria-hidden="true"></span>
                      <span class="visually-hidden">Next</span>
                    </button>
                  </div>
                </div>
                <div class="col-md-6">
                  <h3>Wireless Bluetooth Headphones</h3>
                  <p class="text-muted">SKU: WH-1000XM4</p>

                  <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="h4 text-primary">$249.99</span>
                    <span class="stock-high">45 in stock</span>
                  </div>

                  <div class="mb-3">
                    <h6>Description</h6>
                    <p>Premium wireless headphones with noise cancellation technology, long battery life, and exceptional sound quality.</p>
                  </div>

                  <div class="mb-3">
                    <h6>Specifications</h6>
                    <ul class="list-unstyled">
                      <li><strong>Brand:</strong> Sony</li>
                      <li><strong>Connectivity:</strong> Bluetooth 5.0, NFC</li>
                      <li><strong>Battery Life:</strong> Up to 30 hours</li>
                      <li><strong>Colors:</strong> Black, Silver, Blue</li>
                    </ul>
                  </div>

                  <div class="mb-3">
                    <h6>Tags</h6>
                    <div>
                      <span class="badge bg-light text-dark me-1">audio</span>
                      <span class="badge bg-light text-dark me-1">wireless</span>
                      <span class="badge bg-light text-dark me-1">premium</span>
                      <span class="badge bg-light text-dark">noise-cancelling</span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
              <button type="button" class="btn btn-primary">Edit Product</button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

  <script src="./assets/js/index.js"></script>

  <script>
    document.addEventListener('DOMContentLoaded', function() {

      // View toggle functionality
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

      // Product detail view (for demonstration)
      const productRows = document.querySelectorAll('table tbody tr');
      productRows.forEach(row => {
        row.addEventListener('click', function(e) {
          if (!e.target.closest('button')) {
            const modal = new bootstrap.Modal(document.getElementById('productDetailsModal'));
            modal.show();
          }
        });
      });

    });
  </script>
</body>

</html>


<?php

require_once './config.php'; // $conn

// ✅ Fetch all categories
$categories = [];
$catResult = $conn->query("SELECT * FROM categories WHERE status = 'active' ORDER BY category_name ASC");
while ($cat = $catResult->fetch_assoc()) {
  $catId = (int)$cat['category_id'];

  // ✅ Fetch subcategories for each category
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
?>







<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Orange Store</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="stylesheet" href="./assets/css/index.css">
  <link rel="stylesheet" href="./assets/css/styles.css">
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

  <div class="container mt-4">
    <div class="container my-5">
      <div class="row g-4">

        <!-- Left Column: Carousel -->
        <div class="col-md-6">
          <div id="mainCarousel" class="carousel slide" data-bs-ride="carousel" style="height: 500px;">
            <div class="carousel-inner rounded shadow h-100">
              <div class="carousel-item active h-100">
                <img src="./assets/images/logo-lorem.jpg" class="d-block w-100 h-100 object-fit-cover" alt="Slide 1">
              </div>
              <div class="carousel-item h-100">
                <img src="https://via.placeholder.com/600x400/eeeeee" class="d-block w-100 h-100 object-fit-cover" alt="Slide 2">
              </div>
              <div class="carousel-item h-100">
                <img src="https://via.placeholder.com/600x400/cccccc" class="d-block w-100 h-100 object-fit-cover" alt="Slide 3">
              </div>
            </div>
            <button class="carousel-control-prev" type="button" data-bs-target="#mainCarousel" data-bs-slide="prev">
              <span class="carousel-control-prev-icon"></span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#mainCarousel" data-bs-slide="next">
              <span class="carousel-control-next-icon"></span>
            </button>
          </div>
        </div>

        <!-- Right Column: Cards -->
        <div class="col-md-6">
          <div class="row g-4">

            <!-- Top Card -->
            <div class="col-12">
              <div class="card product-card shadow-sm border-0" style="height: 300px;">
                <img src="./assets/images/logo-lorem.jpg" class="w-100 h-100 object-fit-cover" alt="Product">
                <div class="card-overlay">
                  <h6 class="card-title">Featured Product</h6>
                  <p class="card-text">Top pick just for you</p>
                  <a href="#" class="btn btn-primary buy-btn">Buy Now</a>
                </div>
              </div>
            </div>

            <!-- Bottom Two Cards -->
            <div class="col-md-6">
              <div class="card product-card shadow-sm border-0" style="height: 180px;">
                <img src="./assets/images/logo-lorem.jpg" class="w-100 h-100 object-fit-cover" alt="Product">
                <div class="card-overlay">
                  <h6 class="card-title">Product A</h6>
                  <p class="card-text">Special deal</p>
                  <a href="#" class="btn btn-primary buy-btn">Buy Now</a>
                </div>
              </div>
            </div>

            <div class="col-md-6">
              <div class="card product-card shadow-sm border-0" style="height: 180px;">
                <img src="./assets/images/logo-lorem.jpg" class="w-100 h-100 object-fit-cover" alt="Product">
                <div class="card-overlay">
                  <h6 class="card-title">Product B</h6>
                  <p class="card-text">Limited stock</p>
                  <a href="#" class="btn btn-primary buy-btn">Buy Now</a>
                </div>
              </div>
            </div>

          </div>
        </div>

      </div>
    </div>

    <div class="container my-5">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold mb-0">Featured Categories</h3>
        <div>
          <button class="carousel-control-prev custom-nav me-2" type="button" data-bs-target="#categoryCarousel" data-bs-slide="prev">
            <span class="carousel-control-prev-icon"></span>
          </button>
          <button class="carousel-control-next custom-nav" type="button" data-bs-target="#categoryCarousel" data-bs-slide="next">
            <span class="carousel-control-next-icon"></span>
          </button>
        </div>
      </div>

      <div id="categoryCarousel" class="carousel slide" data-bs-ride="carousel">
        <div class="carousel-inner">

          <!-- First 6 -->
          <div class="carousel-item active">
            <div class="row g-4 text-center">
              <div class="col-6 col-md-4 col-lg-2">
                <div class="card border-0 shadow-sm category-card">
                  <img src="./assets/images/logo-lorem.jpg" class="card-img-top rounded-circle mx-auto mt-3" alt="Category 1" style="width:150px; height:150px; object-fit:cover;">
                  <div class="card-body">
                    <h6 class="fw-bold">Category 1</h6>
                  </div>
                </div>
              </div>
              <div class="col-6 col-md-4 col-lg-2">
                <div class="card border-0 shadow-sm category-card">
                  <img src="./assets/images/abstract-logo.jpg" class="card-img-top rounded-circle mx-auto mt-3" alt="Category 2" style="width:150px; height:150px; object-fit:cover;">
                  <div class="card-body">
                    <h6 class="fw-bold">Category 2</h6>
                  </div>
                </div>
              </div>
              <div class="col-6 col-md-4 col-lg-2">
                <div class="card border-0 shadow-sm category-card">
                  <img src="https://via.placeholder.com/200/dddddd" class="card-img-top rounded-circle mx-auto mt-3" alt="Category 3" style="width:150px; height:150px; object-fit:cover;">
                  <div class="card-body">
                    <h6 class="fw-bold">Category 3</h6>
                  </div>
                </div>
              </div>
              <div class="col-6 col-md-4 col-lg-2">
                <div class="card border-0 shadow-sm category-card">
                  <img src="https://via.placeholder.com/200/cccccc" class="card-img-top rounded-circle mx-auto mt-3" alt="Category 4" style="width:150px; height:150px; object-fit:cover;">
                  <div class="card-body">
                    <h6 class="fw-bold">Category 4</h6>
                  </div>
                </div>
              </div>
              <div class="col-6 col-md-4 col-lg-2">
                <div class="card border-0 shadow-sm category-card">
                  <img src="https://via.placeholder.com/200/bbbbbb" class="card-img-top rounded-circle mx-auto mt-3" alt="Category 5" style="width:150px; height:150px; object-fit:cover;">
                  <div class="card-body">
                    <h6 class="fw-bold">Category 5</h6>
                  </div>
                </div>
              </div>
              <div class="col-6 col-md-4 col-lg-2">
                <div class="card border-0 shadow-sm category-card">
                  <img src="https://via.placeholder.com/200/aaaaaa" class="card-img-top rounded-circle mx-auto mt-3" alt="Category 6" style="width:150px; height:150px; object-fit:cover;">
                  <div class="card-body">
                    <h6 class="fw-bold">Category 6</h6>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Next 6 -->
          <div class="carousel-item">
            <div class="row g-4 text-center">
              <div class="col-6 col-md-4 col-lg-2">
                <div class="card border-0 shadow-sm category-card">
                  <img src="https://via.placeholder.com/200" class="card-img-top rounded-circle mx-auto mt-3" alt="Category 7" style="width:150px; height:150px; object-fit:cover;">
                  <div class="card-body">
                    <h6 class="fw-bold">Category 7</h6>
                  </div>
                </div>
              </div>
              <div class="col-6 col-md-4 col-lg-2">
                <div class="card border-0 shadow-sm category-card">
                  <img src="https://via.placeholder.com/200/eeeeee" class="card-img-top rounded-circle mx-auto mt-3" alt="Category 8" style="width:150px; height:150px; object-fit:cover;">
                  <div class="card-body">
                    <h6 class="fw-bold">Category 8</h6>
                  </div>
                </div>
              </div>
              <div class="col-6 col-md-4 col-lg-2">
                <div class="card border-0 shadow-sm category-card">
                  <img src="https://via.placeholder.com/200/dddddd" class="card-img-top rounded-circle mx-auto mt-3" alt="Category 9" style="width:150px; height:150px; object-fit:cover;">
                  <div class="card-body">
                    <h6 class="fw-bold">Category 9</h6>
                  </div>
                </div>
              </div>
              <div class="col-6 col-md-4 col-lg-2">
                <div class="card border-0 shadow-sm category-card">
                  <img src="https://via.placeholder.com/200/cccccc" class="card-img-top rounded-circle mx-auto mt-3" alt="Category 10" style="width:150px; height:150px; object-fit:cover;">
                  <div class="card-body">
                    <h6 class="fw-bold">Category 10</h6>
                  </div>
                </div>
              </div>
              <div class="col-6 col-md-4 col-lg-2">
                <div class="card border-0 shadow-sm category-card">
                  <img src="https://via.placeholder.com/200/bbbbbb" class="card-img-top rounded-circle mx-auto mt-3" alt="Category 11" style="width:150px; height:150px; object-fit:cover;">
                  <div class="card-body">
                    <h6 class="fw-bold">Category 11</h6>
                  </div>
                </div>
              </div>
              <div class="col-6 col-md-4 col-lg-2">
                <div class="card border-0 shadow-sm category-card">
                  <img src="https://via.placeholder.com/200/aaaaaa" class="card-img-top rounded-circle mx-auto mt-3" alt="Category 12" style="width:150px; height:150px; object-fit:cover;">
                  <div class="card-body">
                    <h6 class="fw-bold">Category 12</h6>
                  </div>
                </div>
              </div>
            </div>
          </div>

        </div>
      </div>
    </div>

    <div class="container my-5">
      <!-- Header -->
      <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold mb-0 text-black">Latest Products</h3>
        <a href="#" class="btn btn-primary btn-sm d-flex align-items-center">
          <span class="me-2">More Products</span>
          <i class="bi bi-arrow-right-circle"></i> <!-- Right arrow icon -->
        </a>
      </div>


      <!-- Product Cards -->
      <div class="row g-4">
        <!-- Card Example -->
        <div class="col-6 col-md-4 col-lg-2 flex-fill">
          <div class="card product-card h-100 shadow-sm">
            <div class="position-relative">
              <img src="./assets/images/logo-lorem.jpg" class="card-img-top" alt="Product 1">
              <span class="badge bg-primary discount-badge">-20%</span>
              <div class="product-icons">
                <button class="btn btn-light btn-sm rounded-circle"><i class="bi bi-heart text-primary"></i></button>
                <button class="btn btn-light btn-sm rounded-circle"><i class="bi bi-search text-primary"></i></button>
              </div>
            </div>
            <div class="card-body d-flex flex-column">
              <h6 class="fw-bold text-black">Product 1</h6>
              <small class="fw-bold text-primary">
                <i class="bi bi-check-circle-fill"></i> In Stock
              </small>
              <p class="mt-2 mb-3"><span class="fw-bold text-black">$12.00</span></p>
              <button class="btn btn-primary w-100 mt-auto">Buy Now</button>
            </div>
          </div>
        </div>

        <!-- Duplicate and adjust for other cards -->
        <div class="col-6 col-md-4 col-lg-2 flex-fill">
          <div class="card product-card h-100 shadow-sm">
            <div class="position-relative">
              <img src="./assets/images/Untitled.png" class="card-img-top" alt="Product 2">
              <span class="badge bg-primary discount-badge">-10%</span>
              <div class="product-icons">
                <button class="btn btn-light btn-sm rounded-circle"><i class="bi bi-heart text-primary"></i></button>
                <button class="btn btn-light btn-sm rounded-circle"><i class="bi bi-search text-primary"></i></button>
              </div>
            </div>
            <div class="card-body d-flex flex-column">
              <h6 class="fw-bold text-black">Product 2</h6>
              <small class="fw-bold text-danger">
                <i class="bi bi-x-circle-fill"></i> Out of Stock
              </small>
              <p class="mt-2 mb-3"><span class="fw-bold text-black">$5 – $8</span></p>
              <button class="btn btn-primary w-100 mt-auto" disabled>Buy Now</button>
            </div>
          </div>
        </div>

        <div class="col-6 col-md-4 col-lg-2 flex-fill">
          <div class="card product-card h-100 shadow-sm">
            <div class="position-relative">
              <img src="./assets/images/logo-lorem.jpg" class="card-img-top" alt="Product 3">
              <span class="badge bg-primary discount-badge">-20%</span>
              <div class="product-icons">
                <button class="btn btn-light btn-sm rounded-circle"><i class="bi bi-heart text-primary"></i></button>
                <button class="btn btn-light btn-sm rounded-circle"><i class="bi bi-search text-primary"></i></button>
              </div>
            </div>
            <div class="card-body d-flex flex-column">
              <h6 class="fw-bold text-black">Product 1</h6>
              <small class="fw-bold text-primary">
                <i class="bi bi-check-circle-fill"></i> In Stock
              </small>
              <p class="mt-2 mb-3"><span class="fw-bold text-black">$12.00</span></p>
              <button class="btn btn-primary w-100 mt-auto">Buy Now</button>
            </div>
          </div>
        </div>
        <!-- Card 3 -->
        <div class="col-6 col-md-4 col-lg-2 flex-fill">
          <div class="card product-card h-100">
            <div class="position-relative"> <img src="./assets/images/abstract-logo.jpg" class="card-img-top" alt="Product 4">
              <span class="badge bg-primary discount-badge">-30%</span>
              <div class="product-icons">
                <button class="btn btn-light btn-sm rounded-circle"><i class="bi bi-heart"></i></button>
                <button class="btn btn-light btn-sm rounded-circle"><i class="bi bi-search"></i></button>
              </div>
            </div>
            <div class="card-body d-flex flex-column">
              <h6 class="fw-bold text-black">Product 3</h6>
              <small class="fw-bold text-primary"><i class="bi bi-check-circle-fill"></i> In Stock</small>
              <p class="mt-2 mb-3">
                <span class="fw-bold text-muted text-decoration-line-through">$20.00</span>
                <span class="fw-bold text-danger">$14.00</span>
              </p>
              <button class="btn btn-primary w-100 mt-auto">Buy Now</button>
            </div>
          </div>
        </div>

        <!-- Duplicate and adjust for other cards -->
        <div class="col-6 col-md-4 col-lg-2 flex-fill">
          <div class="card product-card h-100 shadow-sm">
            <div class="position-relative">
              <img src="./assets/images/Untitled.png" class="card-img-top" alt="Product 5">
              <span class="badge bg-primary discount-badge">-10%</span>
              <div class="product-icons">
                <button class="btn btn-light btn-sm rounded-circle"><i class="bi bi-heart text-primary"></i></button>
                <button class="btn btn-light btn-sm rounded-circle"><i class="bi bi-search text-primary"></i></button>
              </div>
            </div>
            <div class="card-body d-flex flex-column">
              <h6 class="fw-bold text-black">Product 2</h6>
              <small class="fw-bold text-danger">
                <i class="bi bi-x-circle-fill"></i> Out of Stock
              </small>
              <p class="mt-2 mb-3"><span class="fw-bold text-black">$5 – $8</span></p>
              <button class="btn btn-primary w-100 mt-auto" disabled>Buy Now</button>
            </div>
          </div>
        </div>

        <!-- Add other 3 cards in same structure -->
      </div>
    </div>

  </div>

  <?php include './components/footer.php'; ?>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>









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
    <link rel="stylesheet" href="./assets/css/product-details.css">
</head>

<body>

    <!-- Include Header -->
    <?php include './components/header.php'; ?>

    <div class="container my-5">
        <div class="row g-2">
            <!-- Left: Product Images -->
            <div class="col-lg-6">
                <div class="product-image-viewer pro-box p-4 bg-white rounded-4">
                    <div class="main-image position-relative d-flex justify-content-center align-items-center">
                        <img id="mainProductImage" src="./assets/images/logo-lorem.jpg" alt="Product" class="img-fluid rounded shadow-sm" data-bs-toggle="modal" data-bs-target="#imageModal">
                        <span class="badge bg-success position-absolute top-0 start-0 m-2">In Stock</span>
                        <span class="badge bg-warning text-dark position-absolute top-0 end-0 m-2">Best Seller</span>
                    </div>

                    <div class="thumbs d-flex gap-3 mt-4 justify-content-center flex-wrap">
                        <img src="./assets/images/logo-lorem.jpg" class="img-thumbnail thumb" onclick="changeImage(this)">
                        <img src="./assets/images/abstract-logo.jpg" class="img-thumbnail thumb" onclick="changeImage(this)">
                        <img src="./assets/images/Untitled.png" class="img-thumbnail thumb" onclick="changeImage(this)">
                        <img src="https://via.placeholder.com/100x80/dddddd" class="img-thumbnail thumb" onclick="changeImage(this)">
                    </div>
                </div>
                <!-- Extra Info Card -->
                <div class="mt-4 p-4 bg-light rounded-4">
                    <h5 class="fw-bold mb-3 text-primary"><i class="bi bi-truck"></i> Fast Delivery</h5>
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i> 24hr Dispatch</li>
                        <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i> Free Returns within 30 days</li>
                        <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i> Secure Payment</li>
                        <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i> Warranty Included</li>
                    </ul>
                </div>

                <div class="pro-box p-4 bg-white rounded-4 sticky-lg-top mt-4">
                    <!-- Meta Info -->
                    <div class="mb-2">
                        <div class="col-12 col-md-12 mb-2"><span class="fw-bold">SKU:</span> PROD-12345</div>
                        <div class="col-12 col-md-12 mb-2"><span class="fw-bold">Categories:</span> Audio, Electronics</div>
                        <div class="col-12 col-md-12 mb-2"><span class="fw-bold">Tags:</span> Headphones, Wireless, Music</div>
                    </div>

                    <!-- Share -->
                    <div class="d-flex align-items-center">
                        <span class="fw-bold small me-2">Share:</span>
                        <div class="share-icons">
                            <a href="#"><i class="bi bi-facebook"></i></a>
                            <a href="#"><i class="bi bi-twitter"></i></a>
                            <a href="#"><i class="bi bi-instagram"></i></a>
                            <a href="#"><i class="bi bi-link-45deg"></i></a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right: Product Info -->
            <div class="col-lg-6">
                <div class="pro-box p-4 bg-white rounded-4 sticky-lg-top">
                    <!-- Breadcrumb -->
                    <nav class="mb-3">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="#">Home</a></li>
                            <li class="breadcrumb-item"><a href="#">Electronics</a></li>
                            <li class="breadcrumb-item active">Premium Headphones</li>
                        </ol>
                    </nav>

                    <!-- Product Name & Rating -->
                    <div class="d-flex flex-wrap align-items-center mb-2">
                        <h1 class="product-title text-dark me-3">Premium Wireless Headphones</h1>
                        <div class="d-flex align-items-center">
                            <span class="text-warning fs-6">
                                <i class="bi bi-star-fill"></i>
                                <i class="bi bi-star-fill"></i>
                                <i class="bi bi-star-fill"></i>
                                <i class="bi bi-star-fill"></i>
                                <i class="bi bi-star-half"></i>
                            </span>
                            <span class="ms-2 small text-muted">4.7 (234 reviews)</span>
                        </div>
                    </div>

                    <!-- Price -->
                    <h2 class="price text-primary mb-3">$120.00 <span class="fs-6 text-muted ms-2"><del>$150.00</del></span></h2>

                    <!-- Tabs: Description, Reviews, Shipping -->
                    <ul class="nav nav-tabs mb-3" id="productTab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="desc-tab" data-bs-toggle="tab" data-bs-target="#desc" type="button" role="tab">Description</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="reviews-tab" data-bs-toggle="tab" data-bs-target="#reviews" type="button" role="tab">Reviews</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="shipping-tab" data-bs-toggle="tab" data-bs-target="#shipping" type="button" role="tab">Shipping</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="faq-tab" data-bs-toggle="tab" data-bs-target="#faq" type="button" role="tab">FAQ</button>
                        </li>
                    </ul>
                    <div class="tab-content mb-4" id="productTabContent">
                        <div class="tab-pane fade show active" id="desc" role="tabpanel">
                            <h6 class="fw-bold text-dark mb-2">Specifications</h6>
                            <ul class="small text-muted mb-4 ps-3">
                                <li>Bluetooth 5.0</li>
                                <li>Noise Cancelling</li>
                                <li>20 Hours Battery Life</li>
                                <li>1-Year Warranty</li>
                                <li>Foldable Design</li>
                                <li>Fast Charging (2hrs)</li>
                                <li>Lightweight (220g)</li>
                            </ul>
                            <p class="text-muted">Experience premium sound quality and comfort with our wireless headphones. Perfect for music, calls, and gaming. Designed for professionals and audiophiles who demand the best.</p>
                            <ul class="list-unstyled">
                                <li><span class="fw-bold">Color:</span> Black, Silver, Blue</li>
                                <li><span class="fw-bold">Connectivity:</span> Bluetooth, AUX, USB-C</li>
                                <li><span class="fw-bold">Compatibility:</span> iOS, Android, Windows, Mac</li>
                            </ul>
                        </div>
                        <div class="tab-pane fade" id="reviews" role="tabpanel">
                            <div class="review-item">
                                <div class="d-flex align-items-start">
                                    <img src="https://randomuser.me/api/portraits/women/44.jpg" class="rounded-circle me-3" style="width:48px;height:48px;object-fit:cover;" alt="Jane Doe">
                                    <div>
                                        <strong class="fw-bold">Jane Doe</strong> <span class="text-warning"><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star"></i></span>
                                        <p class="small text-muted mb-1 mt-1">"Great sound and battery life! Highly recommend."</p>
                                    </div>
                                </div>
                            </div>
                            <div class="review-item">
                                <div class="d-flex align-items-start">
                                    <img src="https://randomuser.me/api/portraits/men/65.jpg" class="rounded-circle me-3" style="width:48px;height:48px;object-fit:cover;" alt="John Smith">
                                    <div>
                                        <strong class="fw-bold">John Smith</strong> <span class="text-warning"><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-half"></i><i class="bi bi-star"></i></span>
                                        <p class="small text-muted mb-1 mt-1">"Very comfortable, but wish it had more color options."</p>
                                    </div>
                                </div>
                            </div>
                            <button class="btn btn-outline-primary btn-sm mt-2" data-bs-toggle="modal" data-bs-target="#reviewsModal">Read More Reviews</button>
                        </div>
                        <div class="tab-pane fade" id="shipping" role="tabpanel">
                            <p class="small text-muted mb-2"><strong>Free Shipping</strong> on orders over $50.</p>
                            <p class="small text-muted mb-2">Ships within 24 hours. Delivery in 2-5 business days.</p>
                            <p class="small text-muted mb-2">Easy returns within 30 days.</p>
                            <div class="mt-3">
                                <h6 class="fw-bold">Delivery Options</h6>
                                <ul class="small text-muted ps-3">
                                    <li>Standard Delivery: Free (5-7 business days)</li>
                                    <li>Express Delivery: $9.99 (2-3 business days)</li>
                                    <li>Next Day Delivery: $19.99 (order before 2pm)</li>
                                </ul>
                            </div>
                        </div>
                        <div class="tab-pane fade" id="faq" role="tabpanel">
                            <h6 class="fw-bold mb-3">Frequently Asked Questions</h6>

                            <div class="faq-item">
                                <div class="faq-question">Does it work with iPhone 15?</div>
                                <div class="faq-answer">Yes, our headphones are fully compatible with all iPhones, including the latest iPhone 15 models.</div>
                            </div>

                            <div class="faq-item">
                                <div class="faq-question">Can I use it wired?</div>
                                <div class="faq-answer">Absolutely! The headphones come with both AUX and USB-C connectivity options for wired use.</div>
                            </div>

                            <div class="faq-item">
                                <div class="faq-question">Is it water resistant?</div>
                                <div class="faq-answer">Yes, these headphones are IPX4 rated, making them resistant to sweat and light splashes.</div>
                            </div>

                            <div class="faq-item">
                                <div class="faq-question">How long does the battery last?</div>
                                <div class="faq-answer">With normal usage, the battery lasts up to 20 hours. With noise cancellation enabled, expect about 16 hours of playback.</div>
                            </div>

                            <div class="faq-item">
                                <div class="faq-question">What's included in the box?</div>
                                <div class="faq-answer">You'll receive the headphones, a USB-C charging cable, a 3.5mm audio cable, a carrying case, and documentation.</div>
                            </div>
                        </div>
                    </div>

                    <!-- Options -->
                    <h6 class="fw-bold text-dark mb-2">Storage</h6>
                    <div class="mb-2">
                        <button class="btn btn-outline-dark option-btn">64GB</button>
                        <button class="btn btn-outline-dark option-btn active">128GB</button>
                        <button class="btn btn-outline-dark option-btn">256GB</button>
                    </div>

                    <!-- Points -->
                    <p class="text-muted small mb-2">Earn <span class="fw-bold text-dark">120 points</span> with this purchase</p>

                    <!-- Quantity & Buttons -->
                    <div class="d-flex align-items-center gap-3 mb-4 flex-wrap">
                        <input type="number" value="1" min="1" class="quantity-input">
                        <button class="btn btn-primary flex-fill flex-md-grow-0 px-4 py-2">Add to Cart</button>
                        <button class="btn btn-dark flex-fill flex-md-grow-0 px-4 py-2">Buy Now</button>
                    </div>

                    <!-- WhatsApp -->
                    <a href="https://wa.me/1234567890" class="btn btn-success w-100 mb-3 px-4 py-2"><i class="bi bi-whatsapp"></i> Order Now on WhatsApp</a>

                    <!-- Wishlist -->
                    <button class="btn btn-outline-dark w-100 mb-4 px-4 py-2"><i class="bi bi-heart"></i> Add to Wishlist</button>

                    <hr>

                </div>
            </div>
        </div>
    </div>


    <!-- Related Products Section -->
    <div class="container mb-5">
        <h3 class="fw-bold text-primary mb-4">Related Products</h3>
        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="card related-product-card border-0 shadow-sm h-100">
                    <img src="./assets/images/logo-lorem.jpg" class="card-img-top" alt="Related Product">
                    <div class="card-body">
                        <h6 class="fw-bold mb-1">Wireless Earbuds</h6>
                        <p class="text-primary fw-bold mb-2">$45.00</p>
                        <button class="btn btn-primary btn-sm w-100">View Details</button>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="card related-product-card border-0 shadow-sm h-100">
                    <img src="./assets/images/abstract-logo.jpg" class="card-img-top" alt="Related Product">
                    <div class="card-body">
                        <h6 class="fw-bold mb-1">Bluetooth Speaker</h6>
                        <p class="text-primary fw-bold mb-2">$60.00</p>
                        <button class="btn btn-primary btn-sm w-100">View Details</button>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="card related-product-card border-0 shadow-sm h-100">
                    <img src="./assets/images/Untitled.png" class="card-img-top" alt="Related Product">
                    <div class="card-body">
                        <h6 class="fw-bold mb-1">Gaming Headset</h6>
                        <p class="text-primary fw-bold mb-2">$80.00</p>
                        <button class="btn btn-primary btn-sm w-100">View Details</button>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="card related-product-card border-0 shadow-sm h-100">
                    <img src="https://via.placeholder.com/200x180/0d6efd/fff?text=Product" class="card-img-top" alt="Related Product">
                    <div class="card-body">
                        <h6 class="fw-bold mb-1">Noise Cancelling Earphones</h6>
                        <p class="text-primary fw-bold mb-2">$55.00</p>
                        <button class="btn btn-primary btn-sm w-100">View Details</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal for Image Zoom -->
    <div class="modal fade" id="imageModal" tabindex="-1" aria-labelledby="imageModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content bg-white rounded-4 border-0 position-relative">
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                <div class="modal-body p-0 d-flex justify-content-center align-items-center" style="height:500px;">
                    <img id="zoomedProductImage" src="./assets/images/logo-lorem.jpg" class="img-fluid rounded shadow-lg" style="max-height:480px; max-width:95%; object-fit:cover;" alt="Zoomed Product">
                </div>
            </div>
        </div>
    </div>

    <!-- Modal for More Reviews -->
    <div class="modal fade" id="reviewsModal" tabindex="-1" aria-labelledby="reviewsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content bg-white rounded-4 border-0">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold text-primary" id="reviewsModalLabel"><i class="bi bi-chat-dots"></i> Customer Reviews</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body pt-0">
                    <!-- Review Input -->
                    <div class="mb-4 p-3 bg-light rounded-3">
                        <div class="d-flex align-items-center mb-2 flex-wrap">
                            <img src="https://randomuser.me/api/portraits/men/32.jpg" class="rounded-circle me-2" style="width:48px;height:48px;object-fit:cover;" alt="User">
                            <input type="text" class="form-control me-2 mb-2" placeholder="Your Name" style="max-width:160px;">
                            <div class="star-input">
                                <span class="text-warning fs-5">
                                    <i class="bi bi-star" onclick="setStar(1)"></i>
                                    <i class="bi bi-star" onclick="setStar(2)"></i>
                                    <i class="bi bi-star" onclick="setStar(3)"></i>
                                    <i class="bi bi-star" onclick="setStar(4)"></i>
                                    <i class="bi bi-star" onclick="setStar(5)"></i>
                                </span>
                            </div>
                        </div>
                        <textarea class="form-control mb-2" rows="2" placeholder="Write your review..."></textarea>
                        <button class="btn btn-primary btn-sm">Submit Review</button>
                    </div>
                    <!-- Reviews List -->
                    <div class="reviews-list">
                        <div class="review-item">
                            <div class="d-flex align-items-start">
                                <img src="https://randomuser.me/api/portraits/women/44.jpg" class="rounded-circle me-3" style="width:48px;height:48px;object-fit:cover;" alt="Jane Doe">
                                <div>
                                    <strong class="fw-bold">Jane Doe</strong> <span class="text-warning"><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star"></i></span>
                                    <p class="small text-muted mb-1 mt-1">"Great sound and battery life! Highly recommend."</p>
                                </div>
                            </div>
                        </div>
                        <div class="review-item">
                            <div class="d-flex align-items-start">
                                <img src="https://randomuser.me/api/portraits/men/65.jpg" class="rounded-circle me-3" style="width:48px;height:48px;object-fit:cover;" alt="John Smith">
                                <div>
                                    <strong class="fw-bold">John Smith</strong> <span class="text-warning"><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-half"></i><i class="bi bi-star"></i></span>
                                    <p class="small text-muted mb-1 mt-1">"Very comfortable, but wish it had more color options."</p>
                                </div>
                            </div>
                        </div>
                        <div class="review-item">
                            <div class="d-flex align-items-start">
                                <img src="https://randomuser.me/api/portraits/women/68.jpg" class="rounded-circle me-3" style="width:48px;height:48px;object-fit:cover;" alt="Mary Lee">
                                <div>
                                    <strong class="fw-bold">Mary Lee</strong> <span class="text-warning"><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i></span>
                                    <p class="small text-muted mb-1 mt-1">"Best headphones I've ever owned. The noise cancelling is amazing!"</p>
                                </div>
                            </div>
                        </div>
                        <div class="review-item">
                            <div class="d-flex align-items-start">
                                <img src="https://randomuser.me/api/portraits/men/22.jpg" class="rounded-circle me-3" style="width:48px;height:48px;object-fit:cover;" alt="Ahmed Musa">
                                <div>
                                    <strong class="fw-bold">Ahmed Musa</strong> <span class="text-warning"><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star"></i><i class="bi bi-star"></i></span>
                                    <p class="small text-muted mb-1 mt-1">"Good value for money. Battery lasts long."</p>
                                </div>
                            </div>
                        </div>
                        <div class="review-item">
                            <div class="d-flex align-items-start">
                                <img src="https://randomuser.me/api/portraits/women/12.jpg" class="rounded-circle me-3" style="width:48px;height:48px;object-fit:cover;" alt="Linda Okafor">
                                <div>
                                    <strong class="fw-bold">Linda Okafor</strong> <span class="text-warning"><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-half"></i><i class="bi bi-star"></i></span>
                                    <p class="small text-muted mb-1 mt-1">"Stylish and comfortable. Would buy again."</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function changeImage(el) {
            document.getElementById('mainProductImage').src = el.src;
            document.getElementById('zoomedProductImage').src = el.src;
        }

        // Sync modal image on main image click
        document.getElementById('mainProductImage').onclick = function() {
            document.getElementById('zoomedProductImage').src = this.src;
        }

        // Star input for reviews
        function setStar(star) {
            var stars = document.querySelectorAll('.star-input i');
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

        // Option buttons selection
        document.querySelectorAll('.option-btn').forEach(button => {
            button.addEventListener('click', function() {
                document.querySelectorAll('.option-btn').forEach(btn => {
                    btn.classList.remove('active');
                });
                this.classList.add('active');
            });
        });
    </script>

    <?php include './components/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>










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

    function closeAllSidebars() {
      cartSidebar.classList.remove("open");
      wishlistSidebar.classList.remove("open");
      leftSidebar.classList.remove("open");
      sidebarOverlay.style.display = "none";
    }

    cartToggle.addEventListener("click", function(e) {
      e.preventDefault();
      closeAllSidebars();
      cartSidebar.classList.add("open");
      sidebarOverlay.style.display = "block";
    });

    wishlistToggle.addEventListener("click", function(e) {
      e.preventDefault();
      closeAllSidebars();
      wishlistSidebar.classList.add("open");
      sidebarOverlay.style.display = "block";
    });

    closeCart.addEventListener("click", closeAllSidebars);
    closeWishlist.addEventListener("click", closeAllSidebars);
    sidebarOverlay.addEventListener("click", closeAllSidebars);

    sidebarToggle.addEventListener("click", function(e) {
      e.preventDefault();
      closeAllSidebars();
      leftSidebar.classList.add("open");
      sidebarOverlay.style.display = "block";
    });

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
      // Count items currently rendered in sidebar
      let count = document.querySelectorAll('#wishlistItems .wishlist-item').length;

      // Add any extra localStorage items not yet rendered (failsafe)
      try {
        const localWishlist = JSON.parse(localStorage.getItem('wishlist')) || [];
        count = count + localWishlist.filter(id => {
          return !document.querySelector(`#wishlistItems .wishlist-item[data-product-id='${id}']`);
        }).length;
      } catch (e) {}

      document.getElementById('wishlistCount').textContent = count;
      const wishlistBadge = document.querySelector('.wishlist-badge');
      if (wishlistBadge) wishlistBadge.textContent = count;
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
      if (!item.classList.contains('local')) {
        // Remove from database for logged-in users
        removeFromDatabaseWishlist(productId, item);
      } else {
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
        .then(response => response.json())
        .then(data => {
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

    // Attach remove button events
    function attachWishlistRemoveHandlers() {
      document.querySelectorAll('#wishlistItems .item-remove').forEach(btn => {
        // Remove any existing event listeners
        btn.replaceWith(btn.cloneNode(true));
      });

      // Add new event listeners
      document.querySelectorAll('#wishlistItems .item-remove').forEach(btn => {
        btn.addEventListener('click', function() {
          const item = this.closest('.wishlist-item');
          handleWishlistItemRemoval(item);
        });
      });
    }

    // --- Dynamic Wishlist from Local Storage ---
    async function renderLocalWishlist() {
      const wishlistItemsDiv = document.getElementById('wishlistItems');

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

      if (localWishlist.length === 0) return updateWishlistCount();

      try {
        // 3️⃣ Fetch product details from server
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
          if (!wishlistItemsDiv.querySelector(`[data-product-id='${item.product_id}']`)) {
            const div = document.createElement('div');
            div.className = 'wishlist-item local';
            div.setAttribute('data-product-id', item.product_id);

            const imgSrc = item.image_url || (item.images ? JSON.parse(item.images)[0] : 'https://via.placeholder.com/70');

            div.innerHTML = `
                <img src="../admin-dashboard/${imgSrc}" alt="Product">
                <div class="wishlist-item-details">
                    <div class="wishlist-item-title">${item.product_name}</div>
                    <div class="wishlist-item-price">$${item.price}</div>
                    <div class="stock-status text-success">In Stock</div>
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

    // Initial attachment of event handlers
    attachWishlistRemoveHandlers();

    // Render local wishlist items
    renderLocalWishlist();

    // Demo add-to-cart button
    const demoCartBtn = document.getElementById("demoCart");
    if (demoCartBtn) {
      const cartBadge = document.querySelector(".cart-badge");
      demoCartBtn.addEventListener("click", function() {
        let currentCount = parseInt(cartBadge.textContent);
        cartBadge.textContent = currentCount + 1;
        alert("Demo item added to cart!");
      });
    }
  });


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
    document.getElementById('cartCount').textContent = totalCount;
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
      const price = parseFloat(item.querySelector('.cart-item-price').textContent.replace('$', ''));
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
    const shipping = subtotal > 0 ? (subtotal < 100 ? 9.99 : 0) : 0;
    const grandTotal = subtotal + shipping;

    // Update UI
    document.getElementById('cartSubtotal').textContent = '$' + subtotal.toFixed(2);
    document.getElementById('cartShipping').textContent = '$' + shipping.toFixed(2);
    document.getElementById('cartGrandTotal').textContent = '$' + grandTotal.toFixed(2);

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
    if (!item.classList.contains('local')) {
      // Remove from database for logged-in users
      removeFromDatabaseCart(cartItemId, productId, item);
    } else {
      // Remove from local storage for guests
      removeFromLocalCart(productId, item);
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
  function removeFromLocalCart(productId, itemElement) {
    try {
      let cart = JSON.parse(localStorage.getItem('cart')) || {};
      delete cart[productId];
      localStorage.setItem('cart', JSON.stringify(cart));

      // Remove the item from DOM
      itemElement.remove();

      // Update cart counts and totals
      updateCartCount();
      updateCartTotals();

      showToast('Item removed from cart', 'success');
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
    if (!item.classList.contains('local')) {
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
      const productId = parseInt(item.getAttribute('data-product-id'));
      let cart = JSON.parse(localStorage.getItem('cart')) || {};

      if (cart[productId]) {
        cart[productId].quantity = quantity;
        localStorage.setItem('cart', JSON.stringify(cart));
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
        handleCartItemRemoval(item);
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
    const cartItemsDiv = document.getElementById('cartItems');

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
      // 3️⃣ Fetch product details from server
      const productIds = Object.keys(localCart).map(id => parseInt(id)).filter(id => !isNaN(id));

      if (productIds.length === 0) return;

      const res = await fetch('components/header.php?get_products=1', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: 'ids=' + encodeURIComponent(JSON.stringify(productIds))
      });

      const products = await res.json();

      products.forEach(product => {
        // Skip if already in DB cart
        if (!cartItemsDiv.querySelector(`[data-product-id='${product.product_id}']`)) {
          const cartItem = localCart[product.product_id];
          const div = document.createElement('div');
          div.className = 'cart-item local';
          div.setAttribute('data-product-id', product.product_id);

          const imgSrc = product.image_url || (product.images ? JSON.parse(product.images)[0] : 'https://via.placeholder.com/70');

          div.innerHTML = `
                        <img src="../admin-dashboard/${imgSrc}" alt="Product">
                        <div class="cart-item-details">
                            <div class="cart-item-title">${product.product_name}</div>
                            <div class="cart-item-price">$${product.price}</div>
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

  // Initial attachment of event handlers
  attachCartEventHandlers();

  // Render local cart items
  renderLocalCart();
</script>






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

    function closeAllSidebars() {
        if (cartSidebar) cartSidebar.classList.remove("open");
        if (wishlistSidebar) wishlistSidebar.classList.remove("open");
        if (leftSidebar) leftSidebar.classList.remove("open");
        if (sidebarOverlay) sidebarOverlay.style.display = "none";
        document.body.style.overflow = "auto"; // Re-enable scrolling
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
        // Count items currently rendered in sidebar
        let count = document.querySelectorAll('#wishlistItems .wishlist-item').length;

        // Add any extra localStorage items not yet rendered (failsafe)
        try {
            const localWishlist = JSON.parse(localStorage.getItem('wishlist')) || [];
            count = count + localWishlist.filter(id => {
                return !document.querySelector(`#wishlistItems .wishlist-item[data-product-id='${id}']`);
            }).length;
        } catch (e) {}

        const wishlistCount = document.getElementById('wishlistCount');
        if (wishlistCount) wishlistCount.textContent = count;
        
        const wishlistBadge = document.querySelector('.wishlist-badge');
        if (wishlistBadge) wishlistBadge.textContent = count;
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
        if (!item.classList.contains('local')) {
            // Remove from database for logged-in users
            removeFromDatabaseWishlist(productId, item);
        } else {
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
        .then(response => response.json())
        .then(data => {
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

    // Attach remove button events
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
            // 3️⃣ Fetch product details from server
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
                if (!wishlistItemsDiv.querySelector(`[data-product-id='${item.product_id}']`)) {
                    const div = document.createElement('div');
                    div.className = 'wishlist-item local';
                    div.setAttribute('data-product-id', item.product_id);

                    const imgSrc = item.image_url || (item.images ? JSON.parse(item.images)[0] : 'https://via.placeholder.com/70');

                    div.innerHTML = `
                        <img src="../admin-dashboard/${imgSrc}" alt="Product">
                        <div class="wishlist-item-details">
                            <div class="wishlist-item-title">${item.product_name}</div>
                            <div class="wishlist-item-price">$${item.price}</div>
                            <div class="stock-status text-success">In Stock</div>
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
            const price = parseFloat(item.querySelector('.cart-item-price').textContent.replace('$', ''));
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
        const shipping = subtotal > 0 ? (subtotal < 100 ? 9.99 : 0) : 0;
        const grandTotal = subtotal + shipping;
        
        // Update UI
        const cartSubtotal = document.getElementById('cartSubtotal');
        if (cartSubtotal) cartSubtotal.textContent = '$' + subtotal.toFixed(2);
        
        const cartShipping = document.getElementById('cartShipping');
        if (cartShipping) cartShipping.textContent = '$' + shipping.toFixed(2);
        
        const cartGrandTotal = document.getElementById('cartGrandTotal');
        if (cartGrandTotal) cartGrandTotal.textContent = '$' + grandTotal.toFixed(2);
        
        return { subtotal, shipping, grandTotal };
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
        if (!item.classList.contains('local')) {
            // Remove from database for logged-in users
            removeFromDatabaseCart(cartItemId, productId, item);
        } else {
            // Remove from local storage for guests
            removeFromLocalCart(productId, item);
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
    function removeFromLocalCart(productId, itemElement) {
        try {
            let cart = JSON.parse(localStorage.getItem('cart')) || {};
            delete cart[productId];
            localStorage.setItem('cart', JSON.stringify(cart));
            
            // Remove the item from DOM
            itemElement.remove();
            
            // Update cart counts and totals
            updateCartCount();
            updateCartTotals();
            
            showToast('Item removed from cart', 'success');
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
        if (!item.classList.contains('local')) {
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
            const productId = parseInt(item.getAttribute('data-product-id'));
            let cart = JSON.parse(localStorage.getItem('cart')) || {};
            
            if (cart[productId]) {
                cart[productId].quantity = quantity;
                localStorage.setItem('cart', JSON.stringify(cart));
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
        const cartItemsDiv = document.getElementById('cartItems');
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
            // 3️⃣ Fetch product details from server
            const productIds = Object.keys(localCart).map(id => parseInt(id)).filter(id => !isNaN(id));
            
            if (productIds.length === 0) return;
            
            const res = await fetch('components/header.php?get_products=1', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: 'ids=' + encodeURIComponent(JSON.stringify(productIds))
            });
            
            const products = await res.json();
            
            products.forEach(product => {
                // Skip if already in DB cart
                if (!cartItemsDiv.querySelector(`[data-product-id='${product.product_id}']`)) {
                    const cartItem = localCart[product.product_id];
                    const div = document.createElement('div');
                    div.className = 'cart-item local';
                    div.setAttribute('data-product-id', product.product_id);
                    
                    const imgSrc = product.image_url || (product.images ? JSON.parse(product.images)[0] : 'https://via.placeholder.com/70');
                    
                    div.innerHTML = `
                        <img src="../admin-dashboard/${imgSrc}" alt="Product">
                        <div class="cart-item-details">
                            <div class="cart-item-title">${product.product_name}</div>
                            <div class="cart-item-price">$${product.price}</div>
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

    // Initial attachment of event handlers
    attachWishlistRemoveHandlers();
    attachCartEventHandlers();

    // Render local items
    renderLocalWishlist();
    renderLocalCart();
    
    // Update counts
    updateCartCount();
    updateWishlistCount();
});
</script>
















<?php
require_once './config.php';
session_start();

// Get product ID from URL
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($product_id <= 0) {
    die('<div class="container my-5"><div class="alert alert-danger">Invalid product ID.</div></div>');
}

// Fetch user details if logged in
$user_first_name = '';
$user_last_name = '';
$userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

if ($userId) {
    $user_sql = "SELECT first_name, last_name FROM users WHERE user_id = ?";
    $stmt = $conn->prepare($user_sql);
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $user_result = $stmt->get_result();

    if ($user_result->num_rows > 0) {
        $user_data = $user_result->fetch_assoc();
        $user_first_name = $user_data['first_name'];
        $user_last_name = $user_data['last_name'];
    }
    $stmt->close();
}

// Fetch product details
$product_sql = "SELECT p.*, c.category_name, c.slug AS category_slug FROM products p LEFT JOIN sub_categories sc ON p.sub_category_id = sc.sub_category_id LEFT JOIN categories c ON sc.category_id = c.category_id WHERE p.product_id = ?";
$stmt = $conn->prepare($product_sql);
$stmt->bind_param('i', $product_id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$product) {
    die('<div class="container my-5"><div class="alert alert-danger">Product not found.</div></div>');
}

// Fetch all reviews for the product
$all_reviews = [];
$review_sql = "SELECT r.*, u.first_name, u.last_name FROM product_reviews r LEFT JOIN users u ON r.user_id = u.user_id WHERE r.product_id = ? ORDER BY r.created_at DESC";
$stmt = $conn->prepare($review_sql);
$stmt->bind_param('i', $product_id);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $all_reviews[] = $row;
}
$stmt->close();

// Get only the 2 most recent reviews for the tab
$recent_reviews = array_slice($all_reviews, 0, 2);

// Calculate average rating
$avg_rating = 0;
$review_count = count($all_reviews);
if ($review_count > 0) {
    $total_rating = 0;
    foreach ($all_reviews as $review) {
        $total_rating += (int)$review['rating'];
    }
    $avg_rating = $total_rating / $review_count;
}

// Default user image for reviews
$default_user_img = './assets/images/profile-pic.jpg';

// Handle review submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!isset($_SESSION['user_id'])) {
        echo '<script>alert("Please login to submit a review.");</script>';
    } else {
        $user_id = (int)$_SESSION['user_id'];
        $rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
        $review_text = isset($_POST['review_text']) ? trim($_POST['review_text']) : '';

        // Validate input with more specific error messages
        if ($rating === 0) {
            echo '<script>alert("Please select a rating by clicking on the stars.");</script>';
        } elseif ($rating < 1 || $rating > 5) {
            echo '<script>alert("Please select a valid rating (1-5 stars).");</script>';
        } elseif (empty($review_text)) {
            echo '<script>alert("Please write a review.");</script>';
        } elseif (strlen($review_text) < 10) {
            echo '<script>alert("Please write a more detailed review (at least 10 characters).");</script>';
        } else {
            // Check if user already reviewed this product
            $check_sql = "SELECT * FROM product_reviews WHERE product_id = ? AND user_id = ?";
            $stmt = $conn->prepare($check_sql);
            $stmt->bind_param('ii', $product_id, $user_id);
            $stmt->execute();
            $existing_review = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($existing_review) {
                echo '<script>alert("You have already reviewed this product.");</script>';
            } else {
                // Insert new review
                $insert_sql = "INSERT INTO product_reviews (product_id, user_id, rating, review_text) VALUES (?, ?, ?, ?)";
                $stmt = $conn->prepare($insert_sql);
                $stmt->bind_param('iiis', $product_id, $user_id, $rating, $review_text);

                if ($stmt->execute()) {
                    echo '<script>alert("Thank you for your review!"); window.location.reload();</script>';
                } else {
                    echo '<script>alert("Error submitting review. Please try again.");</script>';
                }
                $stmt->close();
            }
        }
    }
}

// Parse product attributes
$colors = !empty($product['colors']) ? json_decode($product['colors']) : [];
$storage_options = !empty($product['storage_size']) ? [$product['storage_size']] : [];
if (!empty($product['storage'])) {
    $storage_options = array_merge($storage_options, json_decode($product['storage']));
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
    <link rel="stylesheet" href="./assets/css/product-details.css">
    <style>
        .color-option {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 10px;
            cursor: pointer;
            border: 2px solid transparent;
            transition: all 0.3s;
        }
        .color-option.selected {
            border-color: #fd7e14;
            transform: scale(1.1);
        }
        .color-option:hover {
            transform: scale(1.1);
        }
        .option-btn {
            margin-right: 8px;
            margin-bottom: 8px;
        }
        .option-btn.selected {
            background-color: #fd7e14;
            border-color: #fd7e14;
            color: white;
        }
    </style>
</head>

<body>

    <!-- Include Header -->
    <?php include './components/header.php'; ?>

    <div class="container my-5">
        <div class="row g-2">
            <!-- Left: Product Images -->
            <div class="col-lg-6">
                <div class="product-image-viewer pro-box p-4 bg-white rounded-4">
                    <div class="main-image position-relative d-flex justify-content-center align-items-center">
                        <img id="mainProductImage"
                            src="./admin-dashboard/<?= htmlspecialchars($product['images'] ? json_decode($product['images'])[0] : './assets/images/logo-lorem.jpg') ?>"
                            alt="Product"
                            class="img-fluid rounded shadow-sm"
                            data-bs-toggle="modal"
                            data-bs-target="#imageModal">

                        <span class="badge bg-success position-absolute top-0 start-0 m-2">
                            <?= htmlspecialchars($product['stock_quantity']) ?> In Stock
                        </span>
                        <span class="badge bg-warning text-dark position-absolute top-0 end-0 m-2">Best Seller</span>
                    </div>

                    <div class="thumbs d-flex gap-3 mt-4 justify-content-center flex-wrap">
                        <?php
                        $thumbs = $product['images'] ? json_decode($product['images']) : ['./assets/images/logo-lorem.jpg'];
                        $first = true;
                        foreach ($thumbs as $img): ?>
                            <img src="./admin-dashboard/<?= htmlspecialchars($img) ?>"
                                class="img-thumbnail thumb <?= $first ? 'active-thumb' : '' ?>"
                                onclick="changeImage(this)">
                            <?php $first = false; ?>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Extra Info Card -->
                <div class="mt-4 p-4 bg-light rounded-4">
                    <h5 class="fw-bold mb-3 text-primary"><i class="bi bi-truck"></i> Fast Delivery</h5>
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i> 24hr Dispatch</li>
                        <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i> Free Returns within 30 days</li>
                        <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i> Secure Payment</li>
                        <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i> Warranty Included</li>
                    </ul>
                </div>

                <div class="pro-box p-4 bg-white rounded-4 sticky-lg-top mt-4">
                    <!-- Meta Info -->
                    <div class="mb-2">
                        <div class="col-12 col-md-12 mb-2"><span class="fw-bold">SKU:</span> <?= htmlspecialchars($product['sku']) ?></div>
                        <div class="col-12 col-md-12 mb-2"><span class="fw-bold">Category:</span> <?= htmlspecialchars($product['category_name']) ?></div>
                        <div class="col-12 col-md-12 mb-2"><span class="fw-bold">Tags:</span> <?php if (!empty($product['tags'])) {
                                                                                                    $tags = json_decode($product['tags']);
                                                                                                    echo htmlspecialchars(implode(', ', $tags));
                                                                                                } else {
                                                                                                    echo '—';
                                                                                                } ?></div>
                    </div>

                    <!-- Share -->
                    <div class="d-flex align-items-center">
                        <span class="fw-bold small me-2">Share:</span>
                        <div class="share-icons">
                            <a href="#"><i class="bi bi-facebook"></i></a>
                            <a href="#"><i class="bi bi-twitter"></i></a>
                            <a href="#"><i class="bi bi-instagram"></i></a>
                            <a href="#"><i class="bi bi-link-45deg"></i></a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right: Product Info -->
            <div class="col-lg-6">
                <div class="pro-box p-4 bg-white rounded-4 sticky-lg-top">
                    <!-- Breadcrumb -->
                    <nav class="mb-3">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                            <li class="breadcrumb-item"><a href="category.php?slug=<?= urlencode($product['category_slug']) ?>"><?= htmlspecialchars($product['category_name']) ?></a></li>
                            <li class="breadcrumb-item active"><?= htmlspecialchars($product['product_name']) ?></li>
                        </ol>
                    </nav>

                    <!-- Product Name & Rating -->
                    <div class="d-flex flex-wrap align-items-center mb-2">
                        <h1 class="product-title text-dark me-3"><?= htmlspecialchars($product['product_name']) ?></h1>
                        <div class="d-flex align-items-center">
                            <span class="text-warning fs-6">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="bi bi-star<?= $avg_rating >= $i ? '-fill' : ($avg_rating >= $i - 0.5 ? '-half' : '') ?>"></i>
                                <?php endfor; ?>
                            </span>
                            <span class="ms-2 small text-muted"><?= number_format($avg_rating, 1) ?> (<?= $review_count ?> reviews)</span>
                        </div>
                    </div>

                    <!-- Price -->
                    <h2 class="price text-primary mb-3">
                        ₦<?= number_format((float)$product['price'], 2) ?>
                        <?php if (!empty($product['discount']) && $product['discount'] > 0): ?>
                            <span class="fs-6 text-danger ms-2">-<?= number_format((float)$product['discount'], 2) ?>% OFF</span>
                            <span class="fs-6 text-muted ms-2"><del>₦<?= number_format((float)$product['price'] / (1 - ($product['discount'] / 100)), 2) ?></del></span>
                        <?php endif; ?>
                    </h2>

                    <!-- Tabs: Description, Reviews, Shipping -->
                    <ul class="nav nav-tabs mb-3" id="productTab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="desc-tab" data-bs-toggle="tab" data-bs-target="#desc" type="button" role="tab">Description</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="reviews-tab" data-bs-toggle="tab" data-bs-target="#reviews" type="button" role="tab">Reviews</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="shipping-tab" data-bs-toggle="tab" data-bs-target="#shipping" type="button" role="tab">Shipping</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="faq-tab" data-bs-toggle="tab" data-bs-target="#faq" type="button" role="tab">FAQ</button>
                        </li>
                    </ul>
                    <div class="tab-content mb-4" id="productTabContent">
                        <div class="tab-pane fade show active" id="desc" role="tabpanel">
                            <h6 class="fw-bold text-dark mb-2">Specifications</h6>
                            <ul class="small text-muted mb-4 ps-3">
                                <?php if (!empty($product['specification'])):
                                    $specs = explode("\n", $product['specification']);
                                    foreach ($specs as $spec):
                                        if (trim($spec)) echo '<li>' . htmlspecialchars(trim($spec)) . '</li>';
                                    endforeach;
                                else: ?>
                                    <li>—</li>
                                <?php endif; ?>
                            </ul>
                            <p class="text-muted">
                                <?= !empty($product['description']) ? nl2br(htmlspecialchars($product['description'])) : 'No description available.' ?>
                            </p>
                            <ul class="list-unstyled">
                                <li><span class="fw-bold">Color:</span> <?php if (!empty($product['colors'])) {
                                                                            $colors = json_decode($product['colors']);
                                                                            echo htmlspecialchars(implode(', ', $colors));
                                                                        } else {
                                                                            echo '—';
                                                                        } ?></li>
                                <li><span class="fw-bold">Compatibility:</span> <?php if (!empty($product['compatibility'])) {
                                                                                    $compat = json_decode($product['compatibility']);
                                                                                    echo htmlspecialchars(implode(', ', $compat));
                                                                                } else {
                                                                                    echo '—';
                                                                                } ?></li>
                                <li><span class="fw-bold">Tags:</span> <?php if (!empty($product['tags'])) {
                                                                            $tags = json_decode($product['tags']);
                                                                            echo htmlspecialchars(implode(', ', $tags));
                                                                        } else {
                                                                            echo '—';
                                                                        } ?></li>
                            </ul>
                        </div>
                        <div class="tab-pane fade" id="reviews" role="tabpanel">
                            <?php if (empty($recent_reviews)): ?>
                                <div class="text-muted">No reviews yet.</div>
                                <?php else:
                                foreach ($recent_reviews as $r): ?>
                                    <div class="review-item mb-3">
                                        <div class="d-flex align-items-start">
                                            <img src="<?= $default_user_img ?>" class="rounded-circle me-3" style="width:48px;height:48px;object-fit:cover;" alt="User">
                                            <div>
                                                <strong class="fw-bold"><?= htmlspecialchars($r['first_name'] . ' ' . $r['last_name']) ?></strong>
                                                <span class="text-warning">
                                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                                        <i class="bi bi-star<?= $r['rating'] >= $i ? '-fill' : '' ?>"></i>
                                                    <?php endfor; ?>
                                                </span>
                                                <p class="small text-muted mb-1 mt-1">"<?= htmlspecialchars($r['review_text']) ?>"</p>
                                                <small class="text-muted"><?= date('M j, Y', strtotime($r['created_at'])) ?></small>
                                            </div>
                                        </div>
                                    </div>
                            <?php endforeach;
                            endif; ?>

                            <button class="btn btn-outline-primary btn-sm mt-2" data-bs-toggle="modal" data-bs-target="#reviewsModal">
                                <?= count($all_reviews) > 2 ? 'View All ' . count($all_reviews) . ' Reviews' : 'Read Reviews' ?>
                            </button>
                        </div>
                        <div class="tab-pane fade" id="shipping" role="tabpanel">
                            <p class="small text-muted mb-2"><strong>Free Shipping</strong> on orders over ₦50.</p>
                            <p class="small text-muted mb-2">Ships within 24 hours. Delivery in 2-5 business days.</p>
                            <p class="small text-muted mb-2">Easy returns within 30 days.</p>
                            <div class="mt-3">
                                <h6 class="fw-bold">Delivery Options</h6>
                                <ul class="small text-muted ps-3">
                                    <li>Standard Delivery: Free (5-7 business days)</li>
                                    <li>Express Delivery: ₦9.99 (2-3 business days)</li>
                                    <li>Next Day Delivery: ₦19.99 (order before 2pm)</li>
                                </ul>
                            </div>
                        </div>
                        <div class="tab-pane fade" id="faq" role="tabpanel">
                            <h6 class="fw-bold mb-3">Frequently Asked Questions</h6>

                            <div class="faq-item">
                                <div class="faq-question">What is your return policy?</div>
                                <div class="faq-answer">We offer a 30-day return policy for all products. Items must be in original condition with all packaging and accessories. Return shipping is free for defective items.</div>
                            </div>

                            <div class="faq-item">
                                <div class="faq-question">How long does shipping take?</div>
                                <div class="faq-answer">Standard shipping takes 3-5 business days. Express shipping is available for 1-2 business day delivery. International shipping typically takes 7-14 business days depending on the destination.</div>
                            </div>

                            <div class="faq-item">
                                <div class="faq-question">Do you offer international shipping?</div>
                                <div class="faq-answer">Yes, we ship to most countries worldwide. International shipping rates and delivery times vary by location. Customs duties and taxes may apply depending on your country's regulations.</div>
                            </div>

                            <div class="faq-item">
                                <div class="faq-question">What payment methods do you accept?</div>
                                <div class="faq-answer">We accept all major credit cards (Visa, MasterCard, American Express), PayPal, Apple Pay, Google Pay, and bank transfers for larger orders.</div>
                            </div>

                            <div class="faq-item">
                                <div class="faq-question">Is my personal information secure?</div>
                                <div class="faq-answer">Yes, we use industry-standard SSL encryption to protect your personal and payment information. We never share your data with third parties without your consent.</div>
                            </div>

                            <div class="faq-item">
                                <div class="faq-question">Do products come with warranty?</div>
                                <div class="faq-answer">Most products come with a manufacturer's warranty ranging from 1-3 years depending on the product category. Please check the product description for specific warranty details.</div>
                            </div>

                            <div class="faq-item">
                                <div class="faq-question">How can I track my order?</div>
                                <div class="faq-answer">Once your order ships, you'll receive a tracking number via email. You can also track your order by logging into your account on our website.</div>
                            </div>

                            <div class="faq-item">
                                <div class="faq-question">What if I receive a damaged product?</div>
                                <div class="faq-answer">If you receive a damaged product, please contact our customer support within 48 hours of delivery. We'll arrange for a replacement or refund and cover return shipping costs.</div>
                            </div>

                            <div class="faq-item">
                                <div class="faq-question">Do you offer bulk discounts?</div>
                                <div class="faq-answer">Yes, we offer quantity discounts for bulk orders. Please contact our sales team at sales@orangestore.com for pricing on large quantity purchases.</div>
                            </div>

                            <div class="faq-item">
                                <div class="faq-question">How do I contact customer support?</div>
                                <div class="faq-answer">You can reach our customer support team by email at support@orangestore.com, by phone at 1-800-ORANGE-1, or through the live chat on our website during business hours (9 AM - 6 PM EST, Monday-Friday).</div>
                            </div>
                        </div>
                    </div>

                    <!-- Color Selection -->
                    <?php if (!empty($colors)): ?>
                    <h6 class="fw-bold text-dark mb-2">Color</h6>
                    <div class="mb-3">
                        <?php foreach ($colors as $i => $color): ?>
                            <div class="color-option <?= $i === 0 ? 'selected' : '' ?>" 
                                 style="background-color: <?= htmlspecialchars($color) ?>;"
                                 data-color="<?= htmlspecialchars($color) ?>"
                                 title="<?= htmlspecialchars($color) ?>"></div>
                        <?php endforeach; ?>
                        <input type="hidden" id="selectedColor" name="color" value="<?= htmlspecialchars($colors[0]) ?>">
                    </div>
                    <?php endif; ?>

                    <!-- Storage Selection -->
                    <?php if (!empty($storage_options)): ?>
                    <h6 class="fw-bold text-dark mb-2">Storage</h6>
                    <div class="mb-3">
                        <?php foreach ($storage_options as $i => $storage): ?>
                            <button class="btn btn-outline-dark option-btn <?= $i === 0 ? 'selected' : '' ?>" 
                                    data-storage="<?= htmlspecialchars($storage) ?>">
                                <?= htmlspecialchars($storage) ?>
                            </button>
                        <?php endforeach; ?>
                        <input type="hidden" id="selectedStorage" name="storage" value="<?= htmlspecialchars($storage_options[0]) ?>">
                    </div>
                    <?php endif; ?>

                    <!-- Points -->
                    <p class="text-muted small mb-2">Earn <span class="fw-bold text-dark">120 points</span> with this purchase</p>

                    <!-- Quantity & Buttons -->
                    <div class="d-flex align-items-center gap-3 mb-4 flex-wrap">
                        <input type="number" value="1" min="1" max="<?= htmlspecialchars($product['stock_quantity']) ?>" class="quantity-input form-control" style="width: 80px;">
                        <button class="btn btn-primary add-to-cart-btn flex-fill flex-md-grow-0 px-4 py-2">
                            <i class="bi bi-cart-plus"></i> Add to Cart
                        </button>
                        <a href="https://wa.me/1234567890" class="btn btn-success px-4 py-2"><i class="bi bi-whatsapp"></i> Order Now on WhatsApp</a>
                        <button class="btn btn-light btn-sm rounded-circle wishlist-btn" data-product-id="<?= $product['product_id'] ?>">
                            <i class="bi bi-heart text-primary"></i>
                        </button>
                    </div>

                    <hr>

                </div>
            </div>
        </div>
    </div>

    <!-- The rest of your product details page remains the same -->

    <script>
        // Color selection
        document.querySelectorAll('.color-option').forEach(colorOption => {
            colorOption.addEventListener('click', function() {
                document.querySelectorAll('.color-option').forEach(opt => {
                    opt.classList.remove('selected');
                });
                this.classList.add('selected');
                document.getElementById('selectedColor').value = this.dataset.color;
            });
        });

        // Storage selection
        document.querySelectorAll('.option-btn').forEach(optionBtn => {
            optionBtn.addEventListener('click', function() {
                if (this.dataset.storage) {
                    document.querySelectorAll('.option-btn').forEach(btn => {
                        btn.classList.remove('selected');
                    });
                    this.classList.add('selected');
                    document.getElementById('selectedStorage').value = this.dataset.storage;
                }
            });
        });

        // Function to handle adding to cart with attributes
        function addToCart(productId, quantity = 1) {
            const addToCartBtn = document.querySelector('.add-to-cart-btn');
            const quantityInput = document.querySelector('.quantity-input');
            
            // Get selected attributes
            const color = document.getElementById('selectedColor') ? document.getElementById('selectedColor').value : '';
            const storage = document.getElementById('selectedStorage') ? document.getElementById('selectedStorage').value : '';

            // Disable button during processing
            addToCartBtn.disabled = true;
            addToCartBtn.innerHTML = '<i class="bi bi-arrow-repeat spinner"></i> Adding...';

            // Create form data
            const formData = new URLSearchParams();
            formData.append('add_to_cart', '1');
            formData.append('product_id', productId);
            formData.append('quantity', quantity);
            if (color) formData.append('color', color);
            if (storage) formData.append('storage', storage);

            // Send AJAX request to add to cart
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
                        if (data.message === 'guest') {
                            // Handle guest user - add to local storage
                            if (addToLocalCart(data.product_id, data.quantity, color, storage)) {
                                showSuccessNotification('Product added to cart successfully!');
                                updateCartButtonState(productId, true);

                                // Update stock display if available
                                if (data.new_stock !== undefined) {
                                    updateStockDisplay(data.new_stock);
                                }
                            }
                        } else {
                            // Logged in user - added to database
                            showSuccessNotification('Product added to cart successfully!');
                            updateCartButtonState(productId, true);

                            // Update stock display if available
                            if (data.new_stock !== undefined) {
                                updateStockDisplay(data.new_stock);
                            }

                            // Refresh cart sidebar if open
                            if (document.getElementById('cartSidebar').classList.contains('open')) {
                                renderLocalCart();
                            }
                        }

                        // Update cart count
                        updateCartCount();
                    } else {
                        showToast('Error: ' + data.message, 'error');

                        // If stock error, update the quantity input max value
                        if (data.message.includes('Only') && data.message.includes('available')) {
                            const stockMatch = data.message.match(/\d+/);
                            if (stockMatch) {
                                const availableStock = parseInt(stockMatch[0]);
                                if (quantityInput) {
                                    quantityInput.max = availableStock;
                                    if (quantity > availableStock) {
                                        quantityInput.value = availableStock;
                                    }
                                }
                            }
                        }
                    }

                    // Re-enable button
                    addToCartBtn.disabled = false;
                    updateCartButtonState(productId);
                })
                .catch(error => {
                    console.error('Network error:', error);
                    showToast('Network error. Please try again.', 'error');

                    // Re-enable button
                    addToCartBtn.disabled = false;
                    updateCartButtonState(productId);
                });
        }

        // Function to add item to local storage cart with attributes
        function addToLocalCart(productId, quantity = 1, color = '', storage = '') {
            try {
                let cart = JSON.parse(localStorage.getItem('cart')) || {};

                // Get current stock from the page
                const stockBadge = document.querySelector('.badge.bg-success');
                let currentStock = 10; // Default fallback
                if (stockBadge && stockBadge.textContent.includes('In Stock')) {
                    const stockMatch = stockBadge.textContent.match(/\d+/);
                    if (stockMatch) {
                        currentStock = parseInt(stockMatch[0]);
                    }
                }

                // Create a unique key based on product ID and attributes
                const cartKey = `${productId}-${color}-${storage}`;

                if (cart[cartKey]) {
                    const newQuantity = cart[cartKey].quantity + quantity;

                    // Check if new quantity exceeds stock
                    if (newQuantity > currentStock) {
                        showToast('Cannot add more than available stock. You already have ' + cart[cartKey].quantity + ' in cart.', 'error');
                        return false;
                    }

                    cart[cartKey].quantity = newQuantity;
                } else {
                    // Check if quantity exceeds stock
                    if (quantity > currentStock) {
                        showToast('Only ' + currentStock + ' items available in stock', 'error');
                        return false;
                    }

                    // We need to get product details to store in local storage
                    const productName = document.querySelector('.product-title')?.textContent || 'Product';
                    const productPrice = parseFloat(document.querySelector('.price')?.textContent.replace('₦', '')) || 0;
                    const productImage = document.getElementById('mainProductImage')?.src || '';

                    cart[cartKey] = {
                        product_id: productId,
                        quantity: quantity,
                        name: productName,
                        price: productPrice,
                        image: productImage,
                        color: color,
                        storage: storage
                    };
                }

                localStorage.setItem('cart', JSON.stringify(cart));

                // Update local storage stock (simulated)
                const newStock = currentStock - quantity;
                updateStockDisplay(newStock);

                return true;
            } catch (error) {
                console.error('Error adding to local cart:', error);
                showToast('Error adding to cart', 'error');
                return false;
            }
        }

        // Update the Add to Cart button in the product page
        document.addEventListener('DOMContentLoaded', function() {
            // Get the product ID from the page
            const productId = <?= $product_id ?>;

            // Validate quantity input
            validateQuantityInput();

            // Update the Add to Cart button
            const addToCartBtn = document.querySelector('.add-to-cart-btn');
            if (addToCartBtn) {
                // Add click event to the button
                addToCartBtn.addEventListener('click', function() {
                    const quantity = parseInt(document.querySelector('.quantity-input')?.value) || 1;
                    addToCart(productId, quantity);
                });

                // Update button state based on whether product is in cart
                updateCartButtonState(productId);
            }
        });
    </script>
</body>
</html>