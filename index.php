<?php
require_once './config.php';
session_start();

// ✅ Carousel products (random 3)
$carouselProducts = $conn->query("SELECT * FROM products ORDER BY RAND() LIMIT 3");

// ✅ Featured product (latest featured)
$featuredProduct = $conn->query("SELECT * FROM products WHERE is_featured=1 ORDER BY created_at DESC LIMIT 1")->fetch_assoc();

// ✅ Latest product
$latestProduct = $conn->query("SELECT * FROM products ORDER BY created_at DESC LIMIT 1")->fetch_assoc();

// ✅ Limited stock product
$limitedProduct = $conn->query("SELECT * FROM products WHERE stock_quantity < 5 ORDER BY created_at DESC LIMIT 1")->fetch_assoc();

// ✅ Featured categories (fresh query)
$categoriesResult = $conn->query("SELECT * FROM categories WHERE status='active' ORDER BY category_name ASC");

// ✅ Latest products (12)
$latestProducts = $conn->query("SELECT * FROM products ORDER BY created_at DESC LIMIT 12");

// ✅ Products by category (5 per category)
$productsByCategory = [];
$catResult = $conn->query("SELECT * FROM categories WHERE status='active'");
while ($cat = $catResult->fetch_assoc()) {
  $catId = $cat['category_id'];
  $prods = $conn->query("SELECT * FROM products p 
                           JOIN sub_categories s ON p.sub_category_id = s.sub_category_id 
                           WHERE s.category_id=$catId 
                           ORDER BY p.created_at DESC LIMIT 5");
  $productsByCategory[$catId] = [
    'category' => $cat,
    'products' => $prods
  ];
}
// ✅ Active Ads (limit 3)
$current_date = date('Y-m-d H:i:s');
$ads_query = "
    SELECT * FROM ads 
    WHERE start_date <= ? AND (end_date IS NULL OR end_date >= ?) 
    ORDER BY created_at DESC 
    LIMIT 3
";
$ads_stmt = $conn->prepare($ads_query);
$ads_stmt->bind_param("ss", $current_date, $current_date);
$ads_stmt->execute();
$ads_result = $ads_stmt->get_result();
$ads = $ads_result->fetch_all(MYSQLI_ASSOC);
$ads_stmt->close();

?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Orange Mall</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="stylesheet" href="./assets/css/index.css">
  <link rel="stylesheet" href="./assets/css/styles.css">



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
    <div class="row g-4">

      <!-- ✅ Left: Carousel -->
      <div class="col-md-6">
        <div id="mainCarousel" class="carousel slide" data-bs-ride="carousel" style="height:500px;">
          <div class="carousel-inner rounded shadow h-100">
            <?php
            $first = true;
            while ($p = $carouselProducts->fetch_assoc()):
              $images = json_decode($p['images'], true);
              $img = !empty($images[0]) ? "./admin-dashboard/" . $images[0] : "./assets/images/logo-lorem.jpg";
            ?>
              <div class="carousel-item <?= $first ? 'active' : '' ?> h-100">
                <a href="product-details.php?id=<?= $p['product_id'] ?>">
                  <img src="<?= $img ?>" class="d-block w-100 h-100 object-fit-cover" alt="<?= htmlspecialchars($p['product_name']) ?>">
                </a>
              </div>
            <?php $first = false;
            endwhile; ?>
          </div>
          <button class="carousel-control-prev" type="button" data-bs-target="#mainCarousel" data-bs-slide="prev">
            <span class="carousel-control-prev-icon"></span>
          </button>
          <button class="carousel-control-next" type="button" data-bs-target="#mainCarousel" data-bs-slide="next">
            <span class="carousel-control-next-icon"></span>
          </button>
        </div>
      </div>

      <!-- ✅ Right Column -->
      <div class="col-md-6">
        <div class="row g-4">
          <!-- Featured Product -->
          <?php if ($featuredProduct):
            $images = json_decode($featuredProduct['images'], true);
            $img = !empty($images[0]) ? "./admin-dashboard/" . $images[0] : "./assets/images/logo-lorem.jpg";
          ?>
            <div class="col-12">
              <div class="card product-card shadow-sm border-0" style="height: 300px;">
                <img src="<?= $img ?>" class="w-100 h-100 object-fit-cover" alt="Product">
                <div class="card-overlay">
                  <h6 class="card-title">Featured Product</h6>
                  <h6><?= htmlspecialchars($featuredProduct['product_name']) ?></h6>
                  <a href="product-details.php?id=<?= $featuredProduct['product_id'] ?>" class="btn btn-primary buy-btn">Buy Now</a>
                </div>
              </div>
            </div>
          <?php endif; ?>

          <!-- Latest Product -->
          <?php if ($latestProduct):
            $images = json_decode($latestProduct['images'], true);
            $img = !empty($images[0]) ? "./admin-dashboard/" . $images[0] : "./assets/images/logo-lorem.jpg";
          ?>
            <div class="col-md-6">
              <div class="card product-card shadow-sm border-0" style="height: 180px;">
                <img src="<?= $img ?>" class="w-100 h-100 object-fit-cover">
                <div class="card-overlay">
                  <h6><?= htmlspecialchars($latestProduct['product_name']) ?></h6>
                  <p>New Arrival</p>
                  <a href="product-details.php?id=<?= $latestProduct['product_id'] ?>" class="btn btn-primary buy-btn">Buy Now</a>
                </div>
              </div>
            </div>
          <?php endif; ?>

          <!-- Limited Stock Product -->
          <?php if ($limitedProduct):
            $images = json_decode($limitedProduct['images'], true);
            $img = !empty($images[0]) ? "./admin-dashboard/" . $images[0] : "./assets/images/logo-lorem.jpg";
          ?>
            <div class="col-md-6">
              <div class="card product-card shadow-sm border-0" style="height: 180px;">
                <img src="<?= $img ?>" class="w-100 h-100 object-fit-cover">
                <div class="card-overlay">
                  <h6><?= htmlspecialchars($limitedProduct['product_name']) ?></h6>
                  <p>Limited Stock</p>
                  <a href="product-details.php?id=<?= $limitedProduct['product_id'] ?>" class="btn btn-primary buy-btn">Buy Now</a>
                </div>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- ✅ Featured Categories -->
    <div class="container my-5">
      <h3 class="fw-bold mb-4">Featured Categories</h3>
      <div class="row g-4 text-center">
        <?php while ($cat = $categoriesResult->fetch_assoc()): ?>
          <div class="col-6 col-md-4 col-lg-2">
            <a href="categories.php?slug=<?= urlencode($cat['slug']) ?>" class="text-decoration-none text-dark">
              <div class="card border-0 shadow-sm">
                <img src="<?= !empty($cat['image']) ? './admin-dashboard/' . $cat['image'] : 'https://via.placeholder.com/200' ?>"
                  alt="<?= htmlspecialchars($cat['category_name']) ?>"
                  class="card-img-top rounded-circle mx-auto mt-3"
                  style="width:150px; height:150px; object-fit:cover;">
                <div class="card-body">
                  <h6 class="fw-bold"><?= htmlspecialchars($cat['category_name']) ?></h6>
                </div>
              </div>
            </a>
          </div>
        <?php endwhile; ?>
      </div>
    </div>

    <!-- ✅ Latest Products -->
    <div class="container my-5">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold mb-0">Latest Products</h3>
        <a href="categories.php?type=latest" class="btn btn-primary btn-sm">More Products</a>
      </div>
      <div class="row g-4">
        <?php while ($p = $latestProducts->fetch_assoc()):
          $images = json_decode($p['images'], true);
          $img = !empty($images[0]) ? "./admin-dashboard/" . $images[0] : "./assets/images/logo-lorem.jpg";
          $inStock = $p['stock_quantity'] > 0;
        ?>
          <div class="col-6 col-md-4 col-lg-2 flex-fill">
            <div class="card product-card h-100 shadow-sm">
              <div class="position-relative">
                <!-- Product Image -->
                <a href="product-details.php?id=<?= $p['product_id'] ?>">
                  <img src="<?= $img ?>" class="card-img-top" style="height:220px; object-fit:cover;" alt="<?= htmlspecialchars($p['product_name']) ?>">
                </a>

                <!-- Discount Badge (example static - you can calculate dynamically) -->
                <?php if ($p['discount'] > 0): ?>
                  <span class="badge bg-primary discount-badge"> - (<?= $p['discount'] ?>) %</span>
                <?php endif; ?>

                <!-- Icons -->
                <div class="product-icons position-absolute top-0 end-0 m-2">
                  <button class="btn btn-light btn-sm rounded-circle wishlist-btn" data-product-id="<?= $p['product_id'] ?>">
                    <i class="bi bi-heart text-primary"></i>
                  </button>
                  <a href="product-details.php?id=<?= $p['product_id'] ?>" class="btn btn-light btn-sm rounded-circle"><i class="bi bi-search text-primary"></i></a>
                </div>
              </div>

              <div class="card-body d-flex flex-column">
                <h6 class="fw-bold text-black"><?= htmlspecialchars($p['product_name']) ?></h6>

                <!-- Stock info -->
                <?php if ($inStock): ?>
                  <small class="fw-bold text-success">
                    <i class="bi bi-check-circle-fill"></i> In Stock (<?= $p['stock_quantity'] ?>)
                  </small>
                <?php else: ?>
                  <small class="fw-bold text-danger">
                    <i class="bi bi-x-circle-fill"></i> Out of Stock
                  </small>
                <?php endif; ?>

                <!-- Price -->
                <p class="mt-2 mb-3"><span class="fw-bold text-black">₦<?= number_format($p['price'], 2) ?></span></p>

                <!-- Buy Now -->
                <a href="product-details.php?id=<?= $p['product_id'] ?>" class="btn btn-primary w-100 mt-auto" <?= $inStock ? '' : 'disabled' ?>>Buy Now</a>
              </div>
            </div>
          </div>
        <?php endwhile; ?>
      </div>
    </div>

    <!-- ✅ Products by Category -->
    <?php foreach ($productsByCategory as $catId => $data): ?>
      <?php if ($data['products'] && $data['products']->num_rows > 0): ?>
        <div class="container my-5">
          <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold"><?= htmlspecialchars($data['category']['category_name']) ?></h3>
            <a href="categories.php?id=<?= $catId ?>" class="btn btn-primary btn-sm">More Products</a>
          </div>
          <div class="row g-4">
            <?php while ($p = $data['products']->fetch_assoc()):
              $images = json_decode($p['images'], true);
              $img = !empty($images[0]) ? "./admin-dashboard/" . $images[0] : "./assets/images/logo-lorem.jpg";
            ?>
              <div class="col-6 col-md-4 col-lg-3 flex-fill">
                <div class="card product-card h-100 shadow-sm">
                  <div class="position-relative">
                    <a href="product-details.php?id=<?= $p['product_id'] ?>">
                      <img src="<?= $img ?>" class="card-img-top" style="height:220px; object-fit:cover;" alt="<?= htmlspecialchars($p['product_name']) ?>">
                    </a>
                    <?php if ($p['discount'] > 0): ?>
                      <span class="badge bg-primary discount-badge"> - (<?= $p['discount'] ?>) %</span>
                    <?php endif; ?>
                    <div class="product-icons position-absolute top-0 end-0 m-2">
                      <button class="btn btn-light btn-sm rounded-circle wishlist-btn" data-product-id="<?= $p['product_id'] ?>">
                        <i class="bi bi-heart text-primary"></i>
                      </button>
                      <a href="product-details.php?id=<?= $p['product_id'] ?>" class="btn btn-light btn-sm rounded-circle"><i class="bi bi-search text-primary"></i></a>
                    </div>
                  </div>
                  <div class="card-body d-flex flex-column">
                    <h6 class="fw-bold text-black"><?= htmlspecialchars($p['product_name']) ?></h6>
                    <?php if ($p['stock_quantity'] > 0): ?>
                      <small class="fw-bold text-success"><i class="bi bi-check-circle-fill"></i> In Stock (<?= $p['stock_quantity'] ?>)</small>
                    <?php else: ?>
                      <small class="fw-bold text-danger"><i class="bi bi-x-circle-fill"></i> Out of Stock</small>
                    <?php endif; ?>
                    <p class="mt-2 mb-3"><span class="fw-bold text-black">₦<?= number_format($p['price'], 2) ?></span></p>
                    <a href="product-details.php?id=<?= $p['product_id'] ?>" class="btn btn-primary w-100 mt-auto" <?= $p['stock_quantity'] > 0 ? '' : 'disabled' ?>>Buy Now</a>
                  </div>
                </div>
              </div>

            <?php endwhile; ?>
          </div>
        </div>
      <?php endif; ?>
    <?php endforeach; ?>
  </div>

  <!-- ✅ Advertisement Section -->
  <?php if (!empty($ads)): ?>
    <div class="container my-5">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold mb-4">Sponsored Ads</h3>
      </div>
      <div class="row g-4 justify-content-center">
        <?php foreach ($ads as $ad): ?>
          <div class="col-12 col-md-4">
            <div class="card h-100 shadow-sm border-0 text-center">
              <?php if (!empty($ad['image_url'])): ?>
                <a href="<?= htmlspecialchars($ad['link']) ?>" target="_blank">
                  <img src="<?= htmlspecialchars($ad['image_url']) ?>"
                    class="card-img-top"
                    style="height:200px; object-fit:cover;"
                    alt="<?= htmlspecialchars($ad['ad_title']) ?>">
                </a>
              <?php endif; ?>
              <div class="card-body">
                <h5 class="card-title"><?= htmlspecialchars($ad['ad_title']) ?></h5>
                <p class="card-text small"><?= htmlspecialchars($ad['ad_description']) ?></p>
                <?php if (!empty($ad['link'])): ?>
                  <a href="<?= htmlspecialchars($ad['link']) ?>" target="_blank" class="btn btn-sm btn-primary">
                    Learn More
                  </a>
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

  <?php include './components/footer.php'; ?>

  <script>
    document.querySelectorAll('.wishlist-btn').forEach(btn => {
      btn.addEventListener('click', function(e) {
        e.preventDefault();
        const productId = parseInt(this.getAttribute('data-product-id'));
        const isActive = this.classList.contains('active'); // already in wishlist?

        if (isActive) {
          // 🔻 Removing with confirmation
          if (confirm("Remove this product from your wishlist?")) {
            fetch('wishlist-action.php', {
                method: 'POST',
                headers: {
                  'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: 'remove=1&product_id=' + productId
              })
              .then(res => res.json())
              .then(data => {
                if (data.success) {
                  alert("Removed from wishlist!");
                  renderLocalWishlist().then(syncWishlistHearts);
                } else if (data.message === 'login') {
                  // Remove from localStorage
                  let wishlist = [];
                  try {
                    wishlist = JSON.parse(localStorage.getItem('wishlist')) || [];
                  } catch (e) {}
                  wishlist = wishlist.filter(id => parseInt(id) !== productId);
                  localStorage.setItem('wishlist', JSON.stringify(wishlist));
                  alert("Removed from local wishlist!");
                  renderLocalWishlist().then(syncWishlistHearts);
                } else {
                  alert("Error: " + (data.message || "Could not remove from wishlist."));
                }
              });
          }
        } else {
          // 🔺 Adding
          fetch('wishlist-action.php', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
              },
              body: 'product_id=' + productId
            })
            .then(res => res.json())
            .then(data => {
              if (data.success) {
                alert('Added to wishlist!');
                renderLocalWishlist().then(syncWishlistHearts);
              } else if (data.message === 'login') {
                // Handle localStorage wishlist
                let wishlist = [];
                try {
                  wishlist = JSON.parse(localStorage.getItem('wishlist')) || [];
                } catch (e) {}
                if (!wishlist.includes(productId)) {
                  wishlist.push(productId);
                  localStorage.setItem('wishlist', JSON.stringify(wishlist));
                  alert('Saved to local wishlist. Please log in to sync!');
                  renderLocalWishlist().then(syncWishlistHearts);
                } else {
                  alert('This product is already in your local wishlist.');
                }
              } else {
                alert('Error: ' + (data.message || 'Could not add to wishlist.'));
              }
            });
        }
      });
    });

    // ✅ Update count
    function updateWishlistCount() {
      let count = 0;
      const sidebarItems = document.querySelectorAll('#wishlistItems .wishlist-item');
      count = sidebarItems.length;
      try {
        const localWishlist = JSON.parse(localStorage.getItem('wishlist')) || [];
        count += localWishlist.length;
      } catch (e) {}
      const wishlistCount = document.getElementById('wishlistCount');
      if (wishlistCount) wishlistCount.textContent = count;
      const wishlistBadge = document.querySelector('.wishlist-badge');
      if (wishlistBadge) wishlistBadge.textContent = count;
    }

    // ✅ Update heart icons
    function syncWishlistHearts() {
      let wishlistIds = [];
      document.querySelectorAll('#wishlistItems .wishlist-item').forEach(el => {
        wishlistIds.push(parseInt(el.getAttribute('data-product-id')));
      });
      try {
        const localWishlist = JSON.parse(localStorage.getItem('wishlist')) || [];
        wishlistIds = wishlistIds.concat(localWishlist.map(id => parseInt(id)));
      } catch (e) {}
      wishlistIds = [...new Set(wishlistIds)];
      document.querySelectorAll('.wishlist-btn').forEach(btn => {
        const productId = parseInt(btn.getAttribute('data-product-id'));
        const icon = btn.querySelector('i');
        if (wishlistIds.includes(productId)) {
          btn.classList.add('active');
          if (icon) {
            icon.classList.remove('bi-heart', 'text-primary');
            icon.classList.add('bi-heart-fill', 'text-danger');
          }
        } else {
          btn.classList.remove('active');
          if (icon) {
            icon.classList.remove('bi-heart-fill', 'text-danger');
            icon.classList.add('bi-heart', 'text-primary');
          }
        }
      });
    }

    // ✅ On page load
    document.addEventListener('DOMContentLoaded', function() {
      updateWishlistCount();

      // Ensure renderLocalWishlist runs before syncing hearts
      if (typeof renderLocalWishlist === "function") {
        const result = renderLocalWishlist();
        if (result && typeof result.then === "function") {
          // renderLocalWishlist returns a promise
          result.then(() => {
            syncWishlistHearts();
          });
        } else {
          // fallback: wait a moment, then sync
          setTimeout(syncWishlistHearts, 500);
        }
      } else {
        // If renderLocalWishlist not available, just sync with localStorage
        syncWishlistHearts();
      }
    });
  </script>


  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>