<?php
// add_product.php
include 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Collect form fields
        $product_name    = $_POST['product_name'] ?? '';
        $sku             = $_POST['sku'] ?? '';
        $sub_category_id = $_POST['sub_category_id'] ?? null;
        $brand           = $_POST['brand'] ?? '';
        $description     = $_POST['description'] ?? '';
        $price           = $_POST['price'] ?? 0;
        $discount        = $_POST['discount'] ?? 0;
        $stock_quantity  = $_POST['stock_quantity'] ?? 0;
        $storage_size    = $_POST['storage_size'] ?? '';

        // --- Handle colors, compatibility, tags ---
        // Convert comma-separated strings from hidden inputs into JSON arrays
        $colors = !empty($_POST['colors']) ? array_filter(array_map('trim', explode(',', $_POST['colors']))) : [];
        $colorsJson = json_encode(array_values($colors));

        $compatibility = !empty($_POST['compatibility']) ? array_filter(array_map('trim', explode(',', $_POST['compatibility']))) : [];
        $compatibilityJson = json_encode(array_values($compatibility));

        $tags = !empty($_POST['tags']) ? array_filter(array_map('trim', explode(',', $_POST['tags']))) : [];
        $tagsJson = json_encode(array_values($tags));

        // --- Handle connectivity checkboxes ---
        // Always encode as JSON, even if empty
        $connectivity = isset($_POST['connectivity']) ? array_map('trim', $_POST['connectivity']) : [];
        $connectivityJson = json_encode(array_values($connectivity));

        // --- Handle specifications ---
        // Each line becomes an array element
        $specification = isset($_POST['specification']) ? trim($_POST['specification']) : '';
        if ($specification !== '') {
            $specArray = array_filter(array_map('trim', preg_split("/\r\n|\n|\r/", $specification)));
            $specificationJson = json_encode(array_values($specArray));
        } else {
            $specificationJson = json_encode([]);
        }

        // Featured product
        $is_featured = isset($_POST['featured']) ? 1 : 0;
        $featured_start = !empty($_POST['featured_start']) ? $_POST['featured_start'] : null;
        $featured_end = !empty($_POST['featured_end']) ? $_POST['featured_end'] : null;

        // Upload images
        $imageUrls = [];
        if (!empty($_FILES['productImages']['name'][0])) {
            $uploadDir = "uploads/products/";
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            foreach ($_FILES['productImages']['tmp_name'] as $key => $tmpName) {
                if ($_FILES['productImages']['error'][$key] === UPLOAD_ERR_OK) {
                    $fileName = time() . "_" . basename($_FILES['productImages']['name'][$key]);
                    $targetFile = $uploadDir . $fileName;

                    if (move_uploaded_file($tmpName, $targetFile)) {
                        $imageUrls[] = $targetFile;
                    }
                }
            }
        }
        $images = !empty($imageUrls) ? json_encode($imageUrls) : '[]';

        // Debug: Check what we're inserting
        error_log("Inserting product: $product_name");
        error_log("Colors: " . $colors);
        error_log("Images: " . $images);

        // Insert into DB - FIXED: Correct number of parameters
        $sql = "INSERT INTO products 
            (sub_category_id, product_name, description, price, discount, stock_quantity, brand, sku, storage_size, 
             colors, connectivity, compatibility, tags, images, specification, is_featured, featured_start, featured_end) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);

        // FIXED: Correct parameter count and types
        $stmt->bind_param(
            "issddisssssssssiss",
            $sub_category_id,
            $product_name,
            $description,
            $price,
            $discount,
            $stock_quantity,
            $brand,
            $sku,
            $storage_size,
            $colorsJson,       // updated
            $connectivityJson, // updated
            $compatibilityJson, // updated
            $tagsJson,         // updated
            $images,
            $specificationJson, // updated
            $is_featured,
            $featured_start,
            $featured_end
        );

        // After the execute() call
        if ($stmt->execute()) {
            // Success
            header("Location: products.php?added=1");
            exit;
        } else {
            // Show SQL error
            error_log("SQL Error: " . $stmt->error);
            throw new Exception("Database insert failed: " . $stmt->error);
        }
    } catch (Exception $e) {
        // Show detailed error
        echo "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>";
        error_log("Product insertion error: " . $e->getMessage());
    }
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

        /* Form styles */
        .form-section {
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #e9ecef;
        }

        .form-section-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--dark-blue);
            margin-bottom: 1rem;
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
    </style>
</head>

<body>

    <?php include './components/header.php'; ?>

    <!-- Content -->
    <div id="content">

        <!-- Add Product Page -->
        <div class="page-content active" id="add-product">
            <div class="container-fluid">
                <div class="d-sm-flex align-items-center justify-content-between mb-4">
                    <h1 class="h3 mb-0 text-gray-800">Add New Product</h1>
                </div>

                <div class="card dashboard-card mb-4">
                    <div class="card-body">
                        <form id="addProductForm" action="" method="POST" enctype="multipart/form-data">
                            <!-- Basic Information Section -->
                            <div class="form-section">

                                <h5 class="form-section-title">Basic Information</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="productName" class="form-label">Product Name *</label>
                                            <input type="text" class="form-control" id="productName" name="product_name" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="productSKU" class="form-label">SKU *</label>
                                            <input type="text" class="form-control" id="productSKU" name="sku" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="productCategory" class="form-label">Category *</label>
                                            <select class="form-select" id="productCategory" name="sub_category_id" required>
                                                <option value="">Select Category</option>
                                                <?php
                                                $sql = "
                SELECT c.category_name, sc.sub_category_id, sc.sub_category_name
                FROM sub_categories sc
                INNER JOIN categories c ON sc.category_id = c.category_id
                WHERE sc.status = 'active' AND c.status = 'active'
                ORDER BY c.category_name, sc.sub_category_name
            ";
                                                $result = $conn->query($sql);

                                                if ($result && $result->num_rows > 0) {
                                                    $currentCategory = null;
                                                    while ($row = $result->fetch_assoc()) {
                                                        if ($currentCategory !== $row['category_name']) {
                                                            if ($currentCategory !== null) {
                                                                echo "</optgroup>"; // close previous group
                                                            }
                                                            $currentCategory = $row['category_name'];
                                                            echo "<optgroup label='" . htmlspecialchars($currentCategory) . "'>";
                                                        }
                                                        echo "<option value='" . $row['sub_category_id'] . "'>" . htmlspecialchars($row['sub_category_name']) . "</option>";
                                                    }
                                                    if ($currentCategory !== null) {
                                                        echo "</optgroup>"; // close last group
                                                    }
                                                } else {
                                                    echo "<option disabled>No categories found</option>";
                                                }
                                                ?>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="productBrand" class="form-label">Brand</label>
                                            <input type="text" class="form-control" id="productBrand" name="brand">
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="productDescription" class="form-label">Description</label>
                                    <textarea class="form-control" id="productDescription" name="description" rows="4"></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="productSpecification" class="form-label">Specifications <span class="text-muted">(each line will be a bullet)</span></label>
                                    <textarea class="form-control" id="productSpecification" name="specification" rows="4" placeholder="e.g.\nBluetooth 5.0\nNoise Cancelling\n20 Hours Battery Life\n1-Year Warranty"></textarea>
                                </div>
                            </div>

                            <!-- Pricing & Inventory Section -->
                            <div class="form-section">
                                <h5 class="form-section-title">Pricing & Inventory</h5>
                                <div class="row">
                                    <div class="col-md-3">
                                        <div class="mb-3">
                                            <label for="productPrice" class="form-label">Price *</label>
                                            <div class="input-group">
                                                <span class="input-group-text">$</span>
                                                <input type="number" class="form-control" id="productPrice" name="price" step="0.01" min="0" required>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="mb-3">
                                            <label for="productDiscount" class="form-label">Discount (%)</label>
                                            <div class="input-group">
                                                <span class="input-group-text">%</span>
                                                <input type="number" class="form-control" id="productDiscount" name="discount" step="0.01" min="0" max="100">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="mb-3">
                                            <label for="productStock" class="form-label">Stock Quantity *</label>
                                            <input type="number" class="form-control" id="productStock" name="stock_quantity" min="0" required>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="mb-3">
                                            <label for="productStorage" class="form-label">Storage Size</label>
                                            <select class="form-select" id="productStorage" name="storage_size">
                                                <option value="">Not Applicable</option>
                                                <option value="64GB">64GB</option>
                                                <option value="128GB">128GB</option>
                                                <option value="256GB">256GB</option>
                                                <option value="512GB">512GB</option>
                                                <option value="1TB">1TB</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Images Section -->
                            <div class="form-section">
                                <h5 class="form-section-title">Product Images</h5>
                                <div class="mb-3">
                                    <label for="productImages" class="form-label">Upload Images</label>
                                    <input class="form-control" type="file" id="productImages" name="productImages[]" multiple accept="image/*">
                                    <div class="form-text">You can select multiple images. The first image will be set as featured.</div>
                                </div>
                                <div id="imagePreviews" class="d-flex flex-wrap mt-3"></div>
                            </div>

                            <!-- Colors Section -->
                            <div class="form-section">
                                <h5 class="form-section-title">Product Colors</h5>
                                <div class="mb-3">
                                    <div class="d-flex align-items-center">
                                        <input type="text" class="form-control me-2" id="newColor" placeholder="Add a color (e.g., Black)">
                                        <button type="button" class="btn btn-outline-primary" id="addColorBtn">Add Color</button>
                                    </div>
                                </div>
                                <div id="colorTags" class="d-flex flex-wrap"></div>
                            </div>

                            <!-- Connectivity Section -->
                            <div class="form-section">
                                <h5 class="form-section-title">Connectivity Options</h5>
                                <div class="mb-3">
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="checkbox" id="connectivityBluetooth" name="connectivity[]" value="Bluetooth">
                                        <label class="form-check-label" for="connectivityBluetooth">Bluetooth</label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="checkbox" id="connectivityWifi" name="connectivity[]" value="Wi-Fi">
                                        <label class="form-check-label" for="connectivityWifi">Wi-Fi</label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="checkbox" id="connectivityNFC" name="connectivity[]" value="NFC">
                                        <label class="form-check-label" for="connectivityNFC">NFC</label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="checkbox" id="connectivity5G" name="connectivity[]" value="5G">
                                        <label class="form-check-label" for="connectivity5G">5G</label>
                                    </div>
                                </div>
                            </div>

                            <!-- Compatibility Section -->
                            <div class="form-section">
                                <h5 class="form-section-title">Compatibility</h5>
                                <div class="mb-3">
                                    <div class="d-flex align-items-center">
                                        <input type="text" class="form-control me-2" id="newCompatibility" placeholder="Add compatibility (e.g., iPhone 12)">
                                        <button type="button" class="btn btn-outline-primary" id="addCompatibilityBtn">Add</button>
                                    </div>
                                </div>
                                <div id="compatibilityTags" class="d-flex flex-wrap"></div>
                            </div>

                            <!-- Tags Section -->
                            <div class="form-section">
                                <h5 class="form-section-title">Product Tags</h5>
                                <div class="mb-3">
                                    <div class="d-flex align-items-center">
                                        <input type="text" class="form-control me-2" id="newTag" placeholder="Add a tag (e.g., wireless)">
                                        <button type="button" class="btn btn-outline-secondary" id="addTagBtn">Add Tag</button>
                                    </div>
                                </div>
                                <div id="tagList" class="d-flex flex-wrap"></div>
                            </div>

                            <!-- Featured Product Section -->
                            <div class="form-section">
                                <h5 class="form-section-title">Featured Product</h5>
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" id="featuredProduct" name="featured">
                                    <label class="form-check-label" for="featuredProduct">Feature this product</label>
                                </div>
                                <div id="featuredDates" class="row" style="display: none;">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="featuredStart" class="form-label">Start Date</label>
                                            <input type="datetime-local" class="form-control" id="featuredStart" name="featured_start">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="featuredEnd" class="form-label">End Date</label>
                                            <input type="datetime-local" class="form-control" id="featuredEnd" name="featured_end">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Hidden inputs for dynamic values -->
                            <input type="hidden" name="colors" id="colorsInput">
                            <input type="hidden" name="compatibility" id="compatibilityInput">
                            <input type="hidden" name="tags" id="tagsInput">

                            <button type="submit" class="btn btn-primary">Add Product</button>
                            <button type="reset" class="btn btn-outline-secondary ms-2">Reset</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            // Featured product toggle
            document.getElementById('featuredProduct').addEventListener('change', function() {
                document.getElementById('featuredDates').style.display = this.checked ? 'flex' : 'none';
            });

            // Add color functionality
            document.getElementById('addColorBtn').addEventListener('click', function() {
                const colorInput = document.getElementById('newColor');
                const color = colorInput.value.trim();

                if (color) {
                    const colorBadge = document.createElement('span');
                    colorBadge.className = 'badge bg-primary tag-badge me-2 mb-2';
                    colorBadge.textContent = color;
                    colorBadge.innerHTML += ' <i class="bi bi-x"></i>';

                    colorBadge.addEventListener('click', function(e) {
                        if (e.target.tagName === 'I') {
                            this.remove();
                        }
                    });

                    document.getElementById('colorTags').appendChild(colorBadge);
                    colorInput.value = '';
                }
            });

            // Add compatibility functionality
            document.getElementById('addCompatibilityBtn').addEventListener('click', function() {
                const compatibilityInput = document.getElementById('newCompatibility');
                const compatibility = compatibilityInput.value.trim();

                if (compatibility) {
                    const compatibilityBadge = document.createElement('span');
                    compatibilityBadge.className = 'badge bg-info tag-badge me-2 mb-2';
                    compatibilityBadge.textContent = compatibility;
                    compatibilityBadge.innerHTML += ' <i class="bi bi-x"></i>';

                    compatibilityBadge.addEventListener('click', function(e) {
                        if (e.target.tagName === 'I') {
                            this.remove();
                        }
                    });

                    document.getElementById('compatibilityTags').appendChild(compatibilityBadge);
                    compatibilityInput.value = '';
                }
            });

            // Add tag functionality
            document.getElementById('addTagBtn').addEventListener('click', function() {
                const tagInput = document.getElementById('newTag');
                const tag = tagInput.value.trim();

                if (tag) {
                    const tagBadge = document.createElement('span');
                    tagBadge.className = 'badge bg-secondary tag-badge me-2 mb-2';
                    tagBadge.textContent = tag;
                    tagBadge.innerHTML += ' <i class="bi bi-x"></i>';

                    tagBadge.addEventListener('click', function(e) {
                        if (e.target.tagName === 'I') {
                            this.remove();
                        }
                    });

                    document.getElementById('tagList').appendChild(tagBadge);
                    tagInput.value = '';
                }
            });

            // Image preview functionality
            document.getElementById('productImages').addEventListener('change', function(e) {
                const previewContainer = document.getElementById('imagePreviews');
                previewContainer.innerHTML = '';

                for (const file of e.target.files) {
                    if (file.type.startsWith('image/')) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            const img = document.createElement('img');
                            img.src = e.target.result;
                            img.className = 'image-preview me-2 mb-2';
                            img.style.height = '80px';
                            img.style.objectFit = 'cover';
                            previewContainer.appendChild(img);
                        };
                        reader.readAsDataURL(file);
                    }
                }
            });

            // Before form submit: gather dynamic values - FIXED
            document.getElementById('addProductForm').addEventListener('submit', function() {
                // Get values as arrays
                const colors = [...document.querySelectorAll('#colorTags .badge')].map(b =>
                    b.textContent.replace('×', '').trim()
                );

                const compatibility = [...document.querySelectorAll('#compatibilityTags .badge')].map(b =>
                    b.textContent.replace('×', '').trim()
                );

                const tags = [...document.querySelectorAll('#tagList .badge')].map(b =>
                    b.textContent.replace('×', '').trim()
                );

                // Convert to comma-separated strings for PHP processing
                document.getElementById('colorsInput').value = colors.join(',');
                document.getElementById('compatibilityInput').value = compatibility.join(',');
                document.getElementById('tagsInput').value = tags.join(',');

                // Debug: Check what's being sent
                console.log("Colors:", colors);
                console.log("Compatibility:", compatibility);
                console.log("Tags:", tags);
            });

        });
    </script>

    <script src="./assets/js/index.js"></script>

</body>

</html>