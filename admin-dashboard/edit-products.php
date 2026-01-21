<?php
// edit-products.php
include 'config.php';

// ✅ Get product_id from POST
if (!isset($_POST['product_id'])) {
    header("Location: products.php");
    exit;
}
$product_id = (int)$_POST['product_id'];

// ✅ Fetch product
$sql = "SELECT * FROM products WHERE product_id = $product_id";
$productResult = $conn->query($sql);
if ($productResult->num_rows === 0) {
    echo "<div class='alert alert-danger'>Product not found</div>";
    exit;
}
$product = $productResult->fetch_assoc();

// ✅ Fetch categories + subcategories
$catSql = "SELECT sc.sub_category_id, sc.sub_category_name, c.category_name 
           FROM sub_categories sc 
           JOIN categories c ON sc.category_id = c.category_id 
           ORDER BY c.category_name, sc.sub_category_name";
$catResult = $conn->query($catSql);

// ✅ Decode JSON fields safely
function decodeJsonArray($field)
{
    $decoded = json_decode($field, true);
    return is_array($decoded) ? $decoded : [];
}

$colors        = decodeJsonArray($product['colors']);
$tags          = decodeJsonArray($product['tags']);
$compatibility = decodeJsonArray($product['compatibility']);
$connectivity  = decodeJsonArray($product['connectivity']);

// ✅ Featured info
$isFeatured    = $product['is_featured'] ? true : false;
$featuredStart = !empty($product['featured_start']) ? $product['featured_start'] : null;
$featuredEnd   = !empty($product['featured_end']) ? $product['featured_end'] : null;

// ✅ Handle form submit (Update logic)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_product'])) {
    // Fetch current product
    $result = $conn->query("SELECT * FROM products WHERE product_id = $product_id");
    $currentProduct = $result->fetch_assoc();

    // Sanitize input
    $product_name   = !empty($_POST['product_name']) ? $conn->real_escape_string($_POST['product_name']) : $currentProduct['product_name'];
    $sku            = !empty($_POST['sku']) ? $conn->real_escape_string($_POST['sku']) : $currentProduct['sku'];
    $sub_category   = !empty($_POST['sub_category_id']) ? (int)$_POST['sub_category_id'] : $currentProduct['sub_category_id'];
    $brand          = isset($_POST['brand']) ? $conn->real_escape_string($_POST['brand']) : $currentProduct['brand'];
    $description    = isset($_POST['description']) ? $conn->real_escape_string($_POST['description']) : $currentProduct['description'];
// Handle specifications as JSON (one line per bullet)
if (isset($_POST['specification']) && trim($_POST['specification']) !== '') {
    $specArray = array_map('trim', explode("\n", $_POST['specification'])); // split by lines
    $specArray = array_filter($specArray); // remove empty lines
    $specification = json_encode(array_values($specArray)); // encode as JSON
} else {
    $specification = $currentProduct['specification'];
}

    $price          = isset($_POST['price']) ? (float)$_POST['price'] : (float)$currentProduct['price'];
    $discount       = isset($_POST['discount']) ? (float)$_POST['discount'] : (float)$currentProduct['discount'];
    $stock_quantity = isset($_POST['stock_quantity']) ? (int)$_POST['stock_quantity'] : (int)$currentProduct['stock_quantity'];
    $storage_size   = isset($_POST['storage_size']) ? $conn->real_escape_string($_POST['storage_size']) : $currentProduct['storage_size'];
    $isFeatured     = isset($_POST['is_featured']) ? 1 : 0;

    // Handle datetime inputs correctly
    $featuredStart = null;
    $featuredEnd = null;

    if (!empty($_POST['featured_start'])) {
        $featuredStart = date('Y-m-d H:i:s', strtotime(str_replace('T', ' ', $_POST['featured_start'])));
    }

    if (!empty($_POST['featured_end'])) {
        $featuredEnd = date('Y-m-d H:i:s', strtotime(str_replace('T', ' ', $_POST['featured_end'])));
    }

    // JSON fields
$colors        = !empty($_POST['colors']) ? $_POST['colors'] : $currentProduct['colors'];
$tags          = !empty($_POST['tags']) ? $_POST['tags'] : $currentProduct['tags'];
$compatibility = !empty($_POST['compatibility']) ? $_POST['compatibility'] : $currentProduct['compatibility'];
$connectivity  = !empty($_POST['connectivity']) ? json_encode($_POST['connectivity']) : $currentProduct['connectivity'];

    // Images
    $currentImages = !empty($currentProduct['images']) ? json_decode($currentProduct['images'], true) : [];

    $removedImages = !empty($_POST['removed_images']) ? json_decode($_POST['removed_images'], true) : [];
    if (!empty($removedImages)) {
        foreach ($removedImages as $img) {
            $path = "uploads/products/" . $img;
            if (file_exists($path)) unlink($path);
            $currentImages = array_diff($currentImages, [$img]);
        }
    }

    if (!empty($_FILES['new_images']['name'][0])) {
        foreach ($_FILES['new_images']['name'] as $key => $name) {
            if ($_FILES['new_images']['error'][$key] === UPLOAD_ERR_OK) {
                $tmpName = $_FILES['new_images']['tmp_name'][$key];
                $ext = pathinfo($name, PATHINFO_EXTENSION);
                $newName = uniqid("img_") . "." . $ext;
                $dest = "uploads/products/" . $newName;
                if (move_uploaded_file($tmpName, $dest)) {
                    $currentImages[] = $newName;
                }
            }
        }
    }
    $imagesJson = json_encode(array_values($currentImages));

    // Fix the SQL statement to handle NULL values properly
    $sql = "UPDATE products SET 
        product_name=?, sku=?, sub_category_id=?, brand=?, description=?, price=?, discount=?, stock_quantity=?, storage_size=?, 
        colors=?, tags=?, compatibility=?, connectivity=?, specification=?, is_featured=?, 
        featured_start=?, featured_end=?, images=? 
        WHERE product_id=?";

    $stmt = $conn->prepare($sql);

    // Handle NULL values for datetime fields
    $fs = $featuredStart;
    $fe = $featuredEnd;

    // Bind parameters with correct types
    $stmt->bind_param(
        "ssissddissssssssssi",
        $product_name,
        $sku,
        $sub_category,
        $brand,
        $description,
        $price,
        $discount,
        $stock_quantity,
        $storage_size,
        $colors,
        $tags,
        $compatibility,
        $connectivity,
        $specification,
        $isFeatured,
        $fs,
        $fe,
        $imagesJson,
        $product_id
    );

    // Execute
    if ($stmt->execute()) {
        header("Location: products.php?updated=1");
        exit;
    } else {
        echo "<div class='alert alert-danger'>Error: " . $stmt->error . "</div>";
    }

    $stmt->close();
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
                    <h1 class="h3 mb-0 text-gray-800">Edit Product</h1>
                </div>

                <div class="card dashboard-card mb-4">
                    <div class="card-body">

                        <form action="" method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="product_id" value="<?= $product['product_id'] ?>">
                            <input type="hidden" name="update_product" value="1">

                            <!-- Basic Information -->
                            <div class="form-section">
                                <h5 class="form-section-title">Basic Information</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <label class="form-label">Product Name *</label>
                                        <input type="text" class="form-control" name="product_name" value="<?= htmlspecialchars($product['product_name']) ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">SKU *</label>
                                        <input type="text" class="form-control" name="sku" value="<?= htmlspecialchars($product['sku']) ?>" required>
                                    </div>
                                </div>
                                <div class="row mt-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Category *</label>
                                        <select class="form-select" name="sub_category_id" required>
                                            <option value="">Select Category</option>
                                            <?php
                                            // Reset pointer and loop through categories again
                                            $catResult->data_seek(0);
                                            while ($row = $catResult->fetch_assoc()): ?>
                                                <option value="<?= $row['sub_category_id'] ?>"
                                                    <?= $row['sub_category_id'] == $product['sub_category_id'] ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($row['category_name'] . " > " . $row['sub_category_name']) ?>
                                                </option>
                                            <?php endwhile; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Brand</label>
                                        <input type="text" class="form-control" name="brand" value="<?= htmlspecialchars($product['brand']) ?>">
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <label class="form-label">Description</label>
                                    <textarea class="form-control" name="description" rows="4"><?= htmlspecialchars($product['description']) ?></textarea>
                                </div>
<?php
$specsDisplay = '';
if (!empty($product['specification'])) {
    $specArray = json_decode($product['specification'], true);
    if (is_array($specArray)) {
        $specsDisplay = implode("\n", $specArray);
    } else {
        $specsDisplay = $product['specification'];
    }
}
?>
<div class="mt-3">
    <label class="form-label">Specifications <span class="text-muted">(each line will be a bullet)</span></label>
    <textarea class="form-control" name="specification" rows="4"><?= htmlspecialchars($specsDisplay) ?></textarea>
</div>

                            </div>

                            <!-- Pricing & Inventory -->
                            <div class="form-section">
                                <h5 class="form-section-title">Pricing & Inventory</h5>
                                <div class="row">
                                    <div class="col-md-3">
                                        <label class="form-label">Price *</label>
                                        <div class="input-group">
                                            <span class="input-group-text">₦</span>
                                            <input type="number" step="0.01" min="0" class="form-control" name="price" value="<?= $product['price'] ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Discount (%)</label>
                                        <div class="input-group">
                                            <span class="input-group-text">%</span>
                                            <input type="number" step="0.01" min="0" max="100" class="form-control" name="discount" value="<?= isset($product['discount']) ? $product['discount'] : 0 ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Stock Quantity *</label>
                                        <input type="number" min="0" class="form-control" name="stock_quantity" value="<?= $product['stock_quantity'] ?>" required>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Storage Size</label>
                                        <select class="form-select" name="storage_size">
                                            <option value="">Not Applicable</option>
                                            <?php foreach (["64GB", "128GB", "256GB", "512GB", "1TB"] as $size): ?>
                                                <option value="<?= $size ?>" <?= $product['storage_size'] == $size ? 'selected' : '' ?>><?= $size ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <!-- Images -->
                            <div class="form-section">
                                <h5 class="form-section-title">Product Images</h5>

                                <!-- Upload more images -->
                                <input class="form-control" type="file" name="new_images[]" multiple accept="image/*">

                                <!-- Current images -->
                                <div class="d-flex flex-wrap mt-3">
                                    <?php
                                    if (!empty($product['images'])) {
                                        $images = json_decode($product['images'], true);
                                        foreach ($images as $index => $img) {
                                            echo "
                <div class='position-relative me-2 mb-2'>
                    <img src='$img' class='image-preview'>
                    <button type='button' class='btn btn-sm btn-danger position-absolute top-0 end-0 remove-image-btn' data-img='$img'>
                        <i class='bi bi-x'></i>
                    </button>
                </div>";
                                        }
                                    }
                                    ?>
                                </div>

                                <!-- Hidden input to track removed images -->
                                <input type="hidden" name="removed_images" id="removedImages">
                            </div>

                            <!-- Colors -->
                            <div class="form-section">
                                <h5>Product Colors</h5>
                                <div class="mb-2 d-flex">
                                    <input type="text" id="newColor" class="form-control me-2" placeholder="Add color">
                                    <button type="button" class="btn btn-outline-primary" id="addColorBtn">Add</button>
                                </div>
                                <div class="d-flex flex-wrap" id="colorTags">
                                    <?php foreach ($colors as $c): ?>
                                        <span class="badge bg-primary tag-badge"><?= htmlspecialchars($c) ?> <i class="bi bi-x"></i></span>
                                    <?php endforeach; ?>
                                </div>
                                <input type="hidden" name="colors" id="colorsInput">
                            </div>

                            <!-- Connectivity -->
                            <div class="form-section">
                                <h5 class="form-section-title">Connectivity Options</h5>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox" name="connectivity[]" value="Bluetooth" <?= in_array("Bluetooth", $connectivity) ? "checked" : "" ?>>
                                    <label class="form-check-label">Bluetooth</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox" name="connectivity[]" value="Wi-Fi" <?= in_array("Wi-Fi", $connectivity) ? "checked" : "" ?>>
                                    <label class="form-check-label">Wi-Fi</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox" name="connectivity[]" value="NFC" <?= in_array("NFC", $connectivity) ? "checked" : "" ?>>
                                    <label class="form-check-label">NFC</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox" name="connectivity[]" value="5G" <?= in_array("5G", $connectivity) ? "checked" : "" ?>>
                                    <label class="form-check-label">5G</label>
                                </div>
                            </div>

                            <!-- Compatibility -->
                            <div class="form-section">
                                <h5>Compatibility</h5>
                                <div class="mb-2 d-flex">
                                    <input type="text" id="newCompatibility" class="form-control me-2" placeholder="Add compatibility">
                                    <button type="button" class="btn btn-outline-primary" id="addCompatibilityBtn">Add</button>
                                </div>
                                <div class="d-flex flex-wrap" id="compatibilityTags">
                                    <?php foreach ($compatibility as $c): ?>
                                        <span class="badge bg-info tag-badge"><?= htmlspecialchars($c) ?> <i class="bi bi-x"></i></span>
                                    <?php endforeach; ?>
                                </div>
                                <input type="hidden" name="compatibility" id="compatibilityInput">
                            </div>

                            <!-- Tags -->
                            <div class="form-section">
                                <h5>Product Tags</h5>
                                <div class="mb-2 d-flex">
                                    <input type="text" id="newTag" class="form-control me-2" placeholder="Add tag">
                                    <button type="button" class="btn btn-outline-primary" id="addTagBtn">Add</button>
                                </div>
                                <div class="d-flex flex-wrap" id="tagList">
                                    <?php foreach ($tags as $t): ?>
                                        <span class="badge bg-secondary tag-badge"><?= htmlspecialchars($t) ?> <i class="bi bi-x"></i></span>
                                    <?php endforeach; ?>
                                </div>
                                <input type="hidden" name="tags" id="tagsInput">
                            </div>

                            <div class="form-section">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="is_featured" id="isFeatured"
                                        <?= $isFeatured ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="isFeatured">Featured Product</label>
                                </div>

                                <div class="row mt-2">
                                    <div class="col-md-6">
                                        <label class="form-label">Featured Start</label>
                                        <input type="datetime-local" class="form-control" name="featured_start"
                                            value="<?= !empty($featuredStart) ? date('Y-m-d\TH:i', strtotime($featuredStart)) : '' ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Featured End</label>
                                        <input type="datetime-local" class="form-control" name="featured_end"
                                            value="<?= !empty($featuredEnd) ? date('Y-m-d\TH:i', strtotime($featuredEnd)) : '' ?>">
                                    </div>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary">Update Product</button>
                            <a href="products.php" class="btn btn-outline-secondary">Cancel</a>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
function addTagLogic(inputId, containerId, inputHiddenId, badgeClass) {
    const input = document.getElementById(inputId);
    const btn = document.getElementById(inputId.replace("new", "add") + "Btn");

    btn.addEventListener("click", function() {
        const value = input.value.trim();
        if (value) {
            const span = document.createElement("span");
            span.className = `badge ${badgeClass} tag-badge`;
            span.textContent = value;

            const removeIcon = document.createElement("i");
            removeIcon.className = "bi bi-x ms-1";
            removeIcon.style.cursor = "pointer";
            removeIcon.addEventListener("click", () => span.remove());

            span.appendChild(removeIcon);
            document.getElementById(containerId).appendChild(span);
            input.value = "";
        }
    });
}

// Add logic
addTagLogic("newColor", "colorTags", "colorsInput", "bg-primary");
addTagLogic("newCompatibility", "compatibilityTags", "compatibilityInput", "bg-info");
addTagLogic("newTag", "tagList", "tagsInput", "bg-secondary");

// Attach remove event to existing badges
document.querySelectorAll('.tag-badge i').forEach(icon => {
    icon.addEventListener('click', function() {
        this.parentElement.remove();
    });
});

// Before form submit, collect all tags into proper JSON
document.querySelector("form").addEventListener("submit", function() {
    function collectTags(containerId, hiddenInputId) {
        const arr = [...document.querySelectorAll(`#${containerId} .tag-badge`)]
            .map(el => el.firstChild.textContent.trim()); // only text, not icon
        document.getElementById(hiddenInputId).value = JSON.stringify(arr);
    }

    collectTags("colorTags", "colorsInput");
    collectTags("tagList", "tagsInput");
    collectTags("compatibilityTags", "compatibilityInput");
});

    </script>

    <script src="./assets/js/index.js"></script>

</body>

</html>