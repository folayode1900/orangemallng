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

// Decode color and storage options
$color_options = !empty($product['colors']) ? json_decode($product['colors']) : [];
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
</head>

<body>

    <!-- Include Header -->
    <?php include './components/header.php'; ?>
    <style>
        .cart-badge,
        .wishlist-badge {
            background:#ffc107;
        }

      
        .navbar-custom .dropdown-menu.mega {
            display: none;
            /* grid-template-columns: repeat(3, minmax(200px, 1fr)); */
            grid-template-columns: 1fr 1fr 1fr;
            /* gap: 20px; */
            width: 400px;
            padding: 20px;
    }
    </style>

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
                                $specs = json_decode($product['specification'], true); // decode JSON into array
                                if (is_array($specs)) {
                                    foreach ($specs as $spec) {
                                        if (trim($spec)) echo '<li>' . htmlspecialchars(trim($spec)) . '</li>';
                                    }
                                } else {
                                    // fallback if it's plain text with new lines
                                    $specs = explode("\n", $product['specification']);
                                    foreach ($specs as $spec) {
                                        if (trim($spec)) echo '<li>' . htmlspecialchars(trim($spec)) . '</li>';
                                    }
                                }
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

                    <!-- Points -->
                    <p class="text-muted small mb-2">Earn <span class="fw-bold text-dark">120 points</span> with this purchase</p>

                    <!-- Color selection - Dropdown version -->
                    <?php if (!empty($color_options) && is_array($color_options)): ?>
                        <div class="mb-3">
                            <label class="fw-bold mb-2">Color:</label>
                            <select class="form-select color-select" name="color" style="width:100%;" required>
                                <option value="">Select Color</option>
                                <?php foreach ($color_options as $color): ?>
                                    <option value="<?= htmlspecialchars($color) ?>"><?= htmlspecialchars($color) ?></option>
                                <?php endforeach; ?>
                            </select>

                        </div>
                    <?php endif; ?>

                    <!-- Quantity & Buttons -->
                    <div class="d-flex align-items-center gap-3 mb-4 flex-wrap">
                        <!-- Quantity -->
                        <input type="number" value="1" min="1" max="<?= htmlspecialchars($product['stock_quantity']) ?>"
                            class="quantity-input form-control" style="width: 80px;">

                        <!-- Add to cart -->
                        <button type="button" class="btn btn-primary add-to-cart-btn flex-fill flex-md-grow-0 px-4 py-2">
                            <i class="bi bi-cart-plus"></i> Add to Cart
                        </button>

                        <!-- WhatsApp order -->
                        <a href="https://wa.me/2349031679713" class="btn btn-success px-4 py-2">
                            <i class="bi bi-whatsapp"></i> Order Now on WhatsApp
                        </a>

                        <!-- Wishlist -->
                        <button class="btn btn-light btn-sm rounded-circle wishlist-btn" data-product-id="<?= $product['product_id'] ?>">
                            <i class="bi bi-heart text-primary"></i>
                        </button>
                    </div>

                    <hr>

                </div>
            </div>
        </div>
    </div>

    <!-- Related Products Section -->
    <div class="container mb-5">
        <h3 class="fw-bold text-primary mb-4">Related Products</h3>
        <div class="row g-4">
            <?php
            // Fetch related products from the same category, excluding the current product
            $related_sql = "SELECT p.* FROM products p LEFT JOIN sub_categories sc ON p.sub_category_id = sc.sub_category_id WHERE sc.category_id = ? AND p.product_id != ? LIMIT 4";
            $stmt = $conn->prepare($related_sql);
            $stmt->bind_param('ii', $product['category_id'], $product['product_id']);
            $stmt->execute();
            $related_res = $stmt->get_result();
            if ($related_res->num_rows > 0) {
                while ($rel = $related_res->fetch_assoc()) {
                    $rel_images = !empty($rel['images']) ? json_decode($rel['images']) : [];
                    $rel_img = isset($rel_images[0]) ? './admin-dashboard/' . htmlspecialchars($rel_images[0]) : './assets/images/logo-lorem.jpg';
            ?>
                    <div class="col-md-6 col-lg-3">
                        <div class="card related-product-card border-0 shadow-sm h-100">
                            <img src="<?= $rel_img ?>" class="card-img-top" alt="Related Product">
                            <div class="card-body">
                                <h6 class="fw-bold mb-1"><?= htmlspecialchars($rel['product_name']) ?></h6>
                                <p class="text-primary fw-bold mb-2">₦<?= number_format((float)$rel['price'], 2) ?></p>
                                <a href="product-details.php?id=<?= $rel['product_id'] ?>" class="btn btn-primary btn-sm w-100">View Details</a>
                            </div>
                        </div>
                    </div>
                <?php
                }
            } else {
                ?>
                <div class="col-12">
                    <div class="alert alert-info">No related products found.</div>
                </div>
            <?php }
            $stmt->close(); ?>
        </div>
    </div>

    <div class="modal fade" id="imageModal" tabindex="-1" aria-labelledby="imageModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl"><!-- use xl for larger modal -->
            <div class="modal-content bg-white rounded-4 border-0 position-relative overflow-hidden">
                <button type="button"
                    class="btn-close position-absolute top-0 end-0 m-3"
                    data-bs-dismiss="modal"
                    aria-label="Close"></button>

                <div class="modal-body p-0 d-flex justify-content-center align-items-center"
                    style="height:80vh; overflow:hidden;"><!-- full viewport height -->

                    <!-- Prev Button -->
                    <button class="btn btn-light position-absolute start-0 top-50 translate-middle-y" id="prevImage">‹</button>

                    <!-- Image Zoom Container -->
                    <div id="zoomContainer"
                        style="cursor: grab; overflow:hidden; height:100%; width:100%; display:flex; justify-content:center; align-items:center;">
                        <img id="zoomedProductImage"
                            class="img-fluid rounded shadow-lg"
                            style="max-height:100%; max-width:100%; transform-origin:center center; transition: transform 0.2s ease;"
                            alt="Zoomed Product">
                    </div>

                    <!-- Next Button -->
                    <button class="btn btn-light position-absolute end-0 top-50 translate-middle-y" id="nextImage">›</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal for More Reviews -->
    <div class="modal fade" id="reviewsModal" tabindex="-1" aria-labelledby="reviewsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content bg-white rounded-4 border-0">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold text-primary" id="reviewsModalLabel">
                        <i class="bi bi-chat-dots"></i> Customer Reviews (<?= count($all_reviews) ?>)
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body pt-0">
                    <!-- Review Input -->
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <div class="mb-4 p-3 bg-light rounded-3">
                            <form method="POST" action="">
                                <div class="d-flex align-items-center mb-2 flex-wrap">
                                    <img src="<?= $default_user_img ?>" class="rounded-circle me-2" style="width:48px;height:48px;object-fit:cover;" alt="User">
                                    <span class="fw-bold me-3"><?= htmlspecialchars($user_first_name . ' ' . $user_last_name) ?></span>
                                    <div class="star-input">
                                        <span class="text-warning fs-5">
                                            <input type="hidden" name="rating" id="ratingValue" value="0">
                                            <i class="bi bi-star" onclick="setStar(1)"></i>
                                            <i class="bi bi-star" onclick="setStar(2)"></i>
                                            <i class="bi bi-star" onclick="setStar(3)"></i>
                                            <i class="bi bi-star" onclick="setStar(4)"></i>
                                            <i class="bi bi-star" onclick="setStar(5)"></i>
                                        </span>
                                    </div>
                                </div>
                                <textarea class="form-control mb-2" name="review_text" rows="3" placeholder="Write your review..." required></textarea>
                                <button type="submit" name="submit_review" class="btn btn-primary btn-sm">Submit Review</button>
                            </form>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info mb-4">
                            <a href="login.php" class="btn btn-sm btn-outline-primary">Login</a> to submit a review.
                        </div>
                    <?php endif; ?>

                    <!-- Reviews List -->
                    <div class="reviews-list">
                        <?php if (empty($all_reviews)): ?>
                            <div class="text-muted text-center py-3">No reviews yet. Be the first to review!</div>
                            <?php else:
                            foreach ($all_reviews as $r): ?>
                                <div class="review-item mb-4 pb-3 border-bottom">
                                    <div class="d-flex align-items-start">
                                        <img src="<?= $default_user_img ?>" class="rounded-circle me-3" style="width:48px;height:48px;object-fit:cover;" alt="User">
                                        <div class="flex-grow-1">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div>
                                                    <strong class="fw-bold"><?= htmlspecialchars($r['first_name'] . ' ' . $r['last_name']) ?></strong>
                                                    <span class="text-warning">
                                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                                            <i class="bi bi-star<?= $r['rating'] >= $i ? '-fill' : '' ?>"></i>
                                                        <?php endfor; ?>
                                                    </span>
                                                </div>
                                                <small class="text-muted"><?= date('M j, Y', strtotime($r['created_at'])) ?></small>
                                            </div>
                                            <p class="small text-muted mb-1 mt-1">"<?= htmlspecialchars($r['review_text']) ?>"</p>
                                        </div>
                                    </div>
                                </div>
                        <?php endforeach;
                        endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        let thumbs = Array.from(document.querySelectorAll('.thumb'));
        let currentIndex = thumbs.findIndex(t => t.classList.contains('active-thumb'));

        function changeImage(el) {
            const main = document.getElementById('mainProductImage');
            const zoom = document.getElementById('zoomedProductImage');

            main.src = el.src;
            zoom.src = el.src;

            thumbs.forEach(img => img.classList.remove('active-thumb'));
            el.classList.add('active-thumb');

            currentIndex = thumbs.indexOf(el);

            // Reset zoom when switching images
            resetZoom();
        }

        document.getElementById('imageModal').addEventListener('show.bs.modal', function() {
            document.getElementById('zoomedProductImage').src = document.getElementById('mainProductImage').src;
            resetZoom();
        });

        document.getElementById('prevImage').addEventListener('click', function() {
            currentIndex = (currentIndex - 1 + thumbs.length) % thumbs.length;
            changeImage(thumbs[currentIndex]);
        });

        document.getElementById('nextImage').addEventListener('click', function() {
            currentIndex = (currentIndex + 1) % thumbs.length;
            changeImage(thumbs[currentIndex]);
        });

        // === Zoom & Pan ===
        const zoomImg = document.getElementById('zoomedProductImage');
        const zoomContainer = document.getElementById('zoomContainer');
        let scale = 1,
            posX = 0,
            posY = 0,
            isDragging = false,
            startX, startY;

        function resetZoom() {
            scale = 1;
            posX = 0;
            posY = 0;
            zoomImg.style.transform = `translate(0px, 0px) scale(1)`;
        }

        // Zoom with mouse wheel
        zoomContainer.addEventListener('wheel', (e) => {
            e.preventDefault();
            scale += e.deltaY * -0.001;
            scale = Math.min(Math.max(1, scale), 4); // limit between 1x and 4x
            zoomImg.style.transform = `translate(${posX}px, ${posY}px) scale(${scale})`;
        });

        // Drag to pan
        zoomContainer.addEventListener('mousedown', (e) => {
            if (scale <= 1) return;
            isDragging = true;
            startX = e.clientX - posX;
            startY = e.clientY - posY;
            zoomContainer.style.cursor = "grabbing";
        });

        window.addEventListener('mousemove', (e) => {
            if (!isDragging) return;
            posX = e.clientX - startX;
            posY = e.clientY - startY;
            zoomImg.style.transform = `translate(${posX}px, ${posY}px) scale(${scale})`;
        });

        window.addEventListener('mouseup', () => {
            isDragging = false;
            zoomContainer.style.cursor = "grab";
        });

        // Double-click to zoom toggle
        zoomContainer.addEventListener('dblclick', () => {
            if (scale === 1) {
                scale = 2; // zoom in
            } else {
                scale = 1;
                posX = 0;
                posY = 0; // reset
            }
            zoomImg.style.transform = `translate(${posX}px, ${posY}px) scale(${scale})`;
        });
    </script>

    <script>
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

        // Initialize stars when modal is shown
        document.getElementById('reviewsModal').addEventListener('show.bs.modal', function() {
            // Reset stars
            currentRating = 0;
            document.getElementById('ratingValue').value = 0;

            var stars = document.querySelectorAll('#reviewsModal .star-input i');
            stars.forEach(function(s) {
                s.classList.remove('bi-star-fill');
                s.classList.add('bi-star');
            });
        });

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

    <script>
        document.addEventListener("DOMContentLoaded", () => {
            const btn = document.querySelector(".add-to-cart-btn");
            const productId = <?= $product_id ?>; // Use actual PHP variable
            const isLoggedIn = <?= isset($_SESSION['user_id']) ? 'true' : 'false' ?>; // Check if user is logged in

            if (!btn) return;

            // ✅ Validate quantity input on load
            validateQuantityInput();

            // ✅ Check if already in cart (DB or LocalStorage) and disable if so
            updateCartButtonState(productId);

            // ✅ Handle Add to Cart button
            btn.addEventListener("click", e => {
                e.preventDefault();

                // Get quantity
                let quantity = parseInt(document.querySelector('.quantity-input')?.value) || 1;

                // Get color
                const colorSelect = document.querySelector('select[name="color"]');
                const selectedColor = colorSelect ? colorSelect.value.trim() : '';
                if (!selectedColor) {
                    alert("Please select a color before adding to cart");
                    return;
                }

                // Validate quantity against stock
                const stockBadge = document.querySelector('.badge.bg-success');
                let maxStock = 999;
                if (stockBadge && stockBadge.textContent.includes('In Stock')) {
                    const stockMatch = stockBadge.textContent.match(/\d+/);
                    if (stockMatch) maxStock = parseInt(stockMatch[0]);
                }
                if (quantity > maxStock) {
                    quantity = maxStock;
                    showToast('Maximum available quantity is ' + maxStock, 'warning');
                }

                console.log("DEBUG selectedColor =", selectedColor, "quantity =", quantity);

                // ✅ Add to server cart
                const formData = new URLSearchParams();
                formData.append("add_to_cart", "1");
                formData.append("product_id", productId);
                formData.append("quantity", quantity);
                formData.append("color", selectedColor);

                fetch("cart-action.php", {
                        method: "POST",
                        headers: {
                            "Content-Type": "application/x-www-form-urlencoded"
                        },
                        body: formData.toString()
                    })
                    .then(res => res.text())
                    .then(data => {
                        console.log("DEBUG response text:", data);

                        if (data.includes("success") || data.includes("added")) {
                            // ✅ Only add to local storage for guest users
                            if (!isLoggedIn) {
                                addToLocalCart(productId, quantity, selectedColor);
                            }

                            // ✅ Update UI
                            btn.disabled = true;
                            btn.innerHTML = '<i class="bi bi-cart-check"></i> In Cart';
                            showSuccessNotification("Item added to cart successfully");

                            // ✅ Refresh after short delay
                            setTimeout(() => {
                                window.location.reload();
                            }, 800);
                        }
                    })
                    .catch(err => console.error("DEBUG error:", err));
            });
        });


        // ✅ Success notification
        function showSuccessNotification(message) {
            const notification = document.createElement('div');
            notification.className = 'alert alert-success alert-dismissible fade show position-fixed';
            notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
            notification.innerHTML = `
        <i class="bi bi-check-circle-fill me-2"></i>
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
            document.body.appendChild(notification);
            setTimeout(() => notification.remove(), 5000);
        }


        // ✅ Update stock badge
        function updateStockDisplay(newStock) {
            const stockBadge = document.querySelector('.badge.bg-success, .badge.bg-danger');
            if (stockBadge) {
                if (newStock > 0) {
                    stockBadge.textContent = newStock + ' In Stock';
                    stockBadge.classList.remove('bg-danger');
                    stockBadge.classList.add('bg-success');
                } else {
                    stockBadge.textContent = 'Out of Stock';
                    stockBadge.classList.remove('bg-success');
                    stockBadge.classList.add('bg-danger');

                    const addToCartBtn = document.querySelector('.add-to-cart-btn');
                    if (addToCartBtn) {
                        addToCartBtn.disabled = true;
                        addToCartBtn.innerHTML = '<i class="bi bi-cart-x"></i> Out of Stock';
                    }
                    const quantityInput = document.querySelector('.quantity-input');
                    if (quantityInput) {
                        quantityInput.style.display = 'none';
                    }
                }
            }
        }


        // ✅ Add to local storage cart
        function addToLocalCart(productId, quantity = 1, color = '', storage = '') {
            try {
                let cart = JSON.parse(localStorage.getItem('cart')) || {};

                const cartKey = `${productId}_${color}_${storage}`;

                // Get stock
                const stockBadge = document.querySelector('.badge.bg-success');
                let currentStock = 10;
                if (stockBadge && stockBadge.textContent.includes('In Stock')) {
                    const stockMatch = stockBadge.textContent.match(/\d+/);
                    if (stockMatch) currentStock = parseInt(stockMatch[0]);
                }

                if (cart[cartKey]) {
                    const newQuantity = cart[cartKey].quantity + quantity;
                    if (newQuantity > currentStock) {
                        showToast('Cannot add more than available stock. You already have ' + cart[cartKey].quantity + ' in cart.', 'error');
                        return false;
                    }
                    cart[cartKey].quantity = newQuantity;
                } else {
                    if (quantity > currentStock) {
                        showToast('Only ' + currentStock + ' items available in stock', 'error');
                        return false;
                    }
                    const productName = document.querySelector('.product-title')?.textContent || 'Product';
                    const productPrice = parseFloat(document.querySelector('.price')?.textContent.replace(/[₦,]/g, '')) || 0;
                    const productImage = document.getElementById('mainProductImage')?.src || '';
                    cart[cartKey] = {
                        quantity,
                        name: productName,
                        price: productPrice,
                        image: productImage,
                        color,
                        storage,
                        product_id: productId
                    };
                }

                localStorage.setItem('cart', JSON.stringify(cart));

                // Update UI stock
                updateStockDisplay(currentStock - quantity);

                return true;
            } catch (error) {
                console.error('Error adding to local cart:', error);
                showToast('Error adding to cart', 'error');
                return false;
            }
        }


        // ✅ Update button state - CORRECTED VERSION
        function updateCartButtonState(productId, isInCart = null) {
            const addToCartBtn = document.querySelector('.add-to-cart-btn');
            const quantityInput = document.querySelector('.quantity-input');
            if (!addToCartBtn) return;

            // Check stock availability first
            const stockBadge = document.querySelector('.badge.bg-success');
            let inStock = true;
            if (stockBadge && stockBadge.textContent.includes('Out of Stock')) {
                inStock = false;
            }

            if (!inStock) {
                addToCartBtn.innerHTML = '<i class="bi bi-cart-x"></i> Out of Stock';
                addToCartBtn.classList.add('btn-secondary');
                addToCartBtn.classList.remove('btn-primary', 'btn-success');
                addToCartBtn.disabled = true;
                if (quantityInput) quantityInput.style.display = 'none';
                return;
            }

            // Check DB cart items (only for logged-in users)
            let inDbCart = false;
            try {
                const cartItems = document.querySelectorAll('#cartItems .cart-item:not(.local)');
                cartItems.forEach(item => {
                    if (parseInt(item.getAttribute('data-product-id')) === productId) {
                        inDbCart = true;
                    }
                });
            } catch (e) {}

            // Check localStorage cart (for guests)
            let inLocalCart = false;
            try {
                const localCart = JSON.parse(localStorage.getItem('cart')) || {};
                for (const key in localCart) {
                    if (key.startsWith(productId + "_")) {
                        inLocalCart = true;
                        break;
                    }
                }
            } catch (e) {}

            // Determine if product is in cart
            isInCart = isInCart !== null ? isInCart : (inDbCart || inLocalCart);

            if (isInCart) {
                // Product is in cart - show "In Cart" button
                addToCartBtn.innerHTML = '<i class="bi bi-cart-check"></i> In Cart';
                addToCartBtn.classList.add('btn-success');
                addToCartBtn.classList.remove('btn-primary', 'btn-secondary');
                addToCartBtn.disabled = true; // Disable when in cart
                if (quantityInput) quantityInput.style.display = 'none';
            } else {
                // Product not in cart - show "Add to Cart" button
                addToCartBtn.innerHTML = '<i class="bi bi-cart-plus"></i> Add to Cart';
                addToCartBtn.classList.add('btn-primary');
                addToCartBtn.classList.remove('btn-success', 'btn-secondary');
                addToCartBtn.disabled = false; // Enable when not in cart
                if (quantityInput) quantityInput.style.display = 'block';
            }
        }


        // ✅ Validate quantity input
        function validateQuantityInput() {
            const quantityInput = document.querySelector('.quantity-input');
            if (!quantityInput) return;

            const stockBadge = document.querySelector('.badge.bg-success');
            let maxStock = 999;
            if (stockBadge && stockBadge.textContent.includes('In Stock')) {
                const stockMatch = stockBadge.textContent.match(/\d+/);
                if (stockMatch) maxStock = parseInt(stockMatch[0]);
            }

            quantityInput.max = maxStock;

            quantityInput.addEventListener('change', function() {
                let value = parseInt(this.value);
                if (isNaN(value) || value < 1) {
                    this.value = 1;
                } else if (value > maxStock) {
                    this.value = maxStock;
                    showToast('Maximum available quantity is ' + maxStock, 'warning');
                }
            });

            quantityInput.addEventListener('keypress', function(e) {
                if (e.key < '0' || e.key > '9') {
                    e.preventDefault();
                }
            });
        }


        // ✅ Reusable toast
        function showToast(message, type = 'info') {
            console.log(`[${type.toUpperCase()}] ${message}`); // for debugging
            // You can replace with a nicer UI toast if desired
        }
    </script>

    <script>
        // Wishlist functionality
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize wishlist buttons
            initWishlist();

            // Make FAQ items collapsible
            const faqItems = document.querySelectorAll('.faq-item');
            faqItems.forEach(item => {
                const question = item.querySelector('.faq-question');
                const answer = item.querySelector('.faq-answer');

                // Initially hide all answers
                answer.style.display = 'none';

                question.addEventListener('click', function() {
                    // Toggle the current answer
                    if (answer.style.display === 'none') {
                        answer.style.display = 'block';
                        question.classList.add('active');
                    } else {
                        answer.style.display = 'none';
                        question.classList.remove('active');
                    }

                    // Optional: Close other FAQ items when one is opened
                    faqItems.forEach(otherItem => {
                        if (otherItem !== item) {
                            otherItem.querySelector('.faq-answer').style.display = 'none';
                            otherItem.querySelector('.faq-question').classList.remove('active');
                        }
                    });
                });
            });
        });

        // Initialize wishlist functionality
        function initWishlist() {
            const isLoggedIn = <?= isset($_SESSION['user_id']) ? 'true' : 'false' ?>;

            if (isLoggedIn) {
                // For logged-in users, we might need to fetch the wishlist from server
                console.log('User is logged in - wishlist will be managed on server');
            }

            // Update wishlist button states
            updateWishlistButtons();

            // Add event listeners to wishlist buttons
            document.querySelectorAll('.wishlist-btn').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const productId = parseInt(this.getAttribute('data-product-id'));
                    const isActive = this.classList.contains('active');

                    if (isActive) {
                        // Remove from wishlist
                        removeFromWishlist(productId, this);
                    } else {
                        // Add to wishlist
                        addToWishlist(productId, this);
                    }
                });
            });
        }

        // Add product to wishlist
        function addToWishlist(productId, button) {
            const isLoggedIn = <?= isset($_SESSION['user_id']) ? 'true' : 'false' ?>;

            if (isLoggedIn) {
                // User is logged in - add to server wishlist
                addToServerWishlist(productId, button);
            } else {
                // User is not logged in - add to localStorage
                addToLocalWishlist(productId, button);
            }
        }

        // Add to localStorage wishlist (for guests)
        function addToLocalWishlist(productId, button) {
            // Get current wishlist from localStorage
            let wishlist = [];
            try {
                wishlist = JSON.parse(localStorage.getItem('wishlist')) || [];
            } catch (e) {
                console.error('Error parsing wishlist from localStorage:', e);
            }

            // Check if product is already in wishlist
            if (!wishlist.includes(productId)) {
                // Add product to wishlist
                wishlist.push(productId);
                localStorage.setItem('wishlist', JSON.stringify(wishlist));

                // Update button state
                updateWishlistButtonState(button, true);

                // Show success message
                showToast('Product added to wishlist!', 'success');

                // Update wishlist count
                updateWishlistCount();
            } else {
                showToast('Product is already in your wishlist!', 'info');
            }
        }

        // Add to server wishlist (for logged-in users)
        function addToServerWishlist(productId, button) {
            const formData = new FormData();
            formData.append('product_id', productId);

            fetch('wishlist-action.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update button state
                        updateWishlistButtonState(button, true);

                        // Show success message
                        showToast('Product added to wishlist!', 'success');

                        // Update wishlist count
                        updateWishlistCount();
                    } else {
                        console.error('Error adding to server wishlist:', data.message);
                        showToast('Error adding to wishlist: ' + data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error adding to server wishlist:', error);
                    showToast('Network error. Please try again.', 'error');
                });
        }

        // Remove product from wishlist
        function removeFromWishlist(productId, button) {
            const isLoggedIn = <?= isset($_SESSION['user_id']) ? 'true' : 'false' ?>;

            if (isLoggedIn) {
                // User is logged in - remove from server wishlist
                removeFromServerWishlist(productId, button);
            } else {
                // User is not logged in - remove from localStorage
                removeFromLocalWishlist(productId, button);
            }
        }

        // Remove from localStorage wishlist (for guests)
        function removeFromLocalWishlist(productId, button) {
            // Get current wishlist from localStorage
            let wishlist = [];
            try {
                wishlist = JSON.parse(localStorage.getItem('wishlist')) || [];
            } catch (e) {
                console.error('Error parsing wishlist from localStorage:', e);
            }

            // Remove product from wishlist
            wishlist = wishlist.filter(id => id !== productId);
            localStorage.setItem('wishlist', JSON.stringify(wishlist));

            // Update button state
            updateWishlistButtonState(button, false);

            // Show success message
            showToast('Product removed from wishlist!', 'success');

            // Update wishlist count
            updateWishlistCount();
        }

        // Remove from server wishlist (for logged-in users)
        function removeFromServerWishlist(productId, button) {
            const formData = new FormData();
            formData.append('remove', 1);
            formData.append('product_id', productId);

            fetch('wishlist-action.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update button state
                        updateWishlistButtonState(button, false);

                        // Show success message
                        showToast('Product removed from wishlist!', 'success');

                        // Update wishlist count
                        updateWishlistCount();
                    } else {
                        console.error('Error removing from server wishlist:', data.message);
                        showToast('Error removing from wishlist: ' + data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error removing from server wishlist:', error);
                    showToast('Network error. Please try again.', 'error');
                });
        }

        // Update wishlist button state
        function updateWishlistButtonState(button, isInWishlist) {
            const icon = button.querySelector('i');

            if (isInWishlist) {
                // Product is in wishlist
                button.classList.add('active');
                if (icon) {
                    icon.classList.remove('bi-heart', 'text-primary');
                    icon.classList.add('bi-heart-fill', 'text-danger');
                }
            } else {
                // Product is not in wishlist
                button.classList.remove('active');
                if (icon) {
                    icon.classList.remove('bi-heart-fill', 'text-danger');
                    icon.classList.add('bi-heart', 'text-primary');
                }
            }
        }

        // Update wishlist button states based on current wishlist
        function updateWishlistButtons() {
            const isLoggedIn = <?= isset($_SESSION['user_id']) ? 'true' : 'false' ?>;

            if (isLoggedIn) {
                // For logged-in users, we need to fetch the wishlist from the server
                // This would require an AJAX call to get the user's wishlist
                // For now, we'll assume the page already knows which products are in the wishlist
                // You'll need to implement server-side wishlist checking

                // This is a placeholder - you'll need to implement proper server-side checking
                console.log('User is logged in - need server-side wishlist check');
            } else {
                // For guests, check localStorage
                let wishlist = [];
                try {
                    wishlist = JSON.parse(localStorage.getItem('wishlist')) || [];
                } catch (e) {
                    console.error('Error parsing wishlist from localStorage:', e);
                }

                // Update all wishlist buttons
                document.querySelectorAll('.wishlist-btn').forEach(btn => {
                    const productId = parseInt(btn.getAttribute('data-product-id'));
                    const isInWishlist = wishlist.includes(productId);

                    updateWishlistButtonState(btn, isInWishlist);
                });
            }

            // Update wishlist count
            updateWishlistCount();
        }

        // Update wishlist count in the UI
        function updateWishlistCount() {
            const isLoggedIn = <?= isset($_SESSION['user_id']) ? 'true' : 'false' ?>;

            if (isLoggedIn) {
                // For logged-in users, we would need to fetch the count from the server
                // This is a placeholder
                console.log('User is logged in - need server-side wishlist count');
            } else {
                // For guests, get count from localStorage
                let wishlist = [];
                try {
                    wishlist = JSON.parse(localStorage.getItem('wishlist')) || [];
                } catch (e) {
                    console.error('Error parsing wishlist from localStorage:', e);
                }

                // Update wishlist count badge
                const wishlistBadge = document.querySelector('.wishlist-badge');
                if (wishlistBadge) {
                    wishlistBadge.textContent = wishlist.length;
                }

                // Update wishlist count in header if exists
                const headerWishlistCount = document.getElementById('wishlistCount');
                if (headerWishlistCount) {
                    headerWishlistCount.textContent = wishlist.length;
                }
            }
        }

        // Show toast notification
        function showToast(message, type = 'info') {
            // Create toast element if it doesn't exist
            let toastContainer = document.getElementById('toast-container');
            if (!toastContainer) {
                toastContainer = document.createElement('div');
                toastContainer.id = 'toast-container';
                toastContainer.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 9999;';
                document.body.appendChild(toastContainer);
            }

            // Create toast
            const toast = document.createElement('div');
            toast.className = `alert alert-${type} alert-dismissible fade show`;
            toast.style.cssText = 'min-width: 250px; margin-bottom: 10px;';
            toast.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;

            // Add toast to container
            toastContainer.appendChild(toast);

            // Remove toast after 3 seconds
            setTimeout(() => {
                if (toast.parentNode) {
                    toast.parentNode.removeChild(toast);
                }
            }, 3000);
        }
    </script>

    <?php include './components/footer.php'; ?>

</body>

</html>