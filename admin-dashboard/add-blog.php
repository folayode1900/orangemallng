<?php
// Start the session at the very beginning
session_start();

// Database connection
require_once 'config.php';

// Ensure the admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin-signup.php");
    exit();
}

// Get admin details from database
$admin_id = $_SESSION['admin_id'];
$query = "SELECT * FROM admins WHERE admin_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$result = $stmt->get_result();

// Check if admin exists
if ($result->num_rows === 0) {
    // Admin not found, log out and redirect
    session_destroy();
    header("Location: ../admin-signup.php");
    exit();
}

$admin = $result->fetch_assoc();
$stmt->close();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    // If no admin is logged in, redirect to login or signup page
    header("Location: ../admin-signup.php");
    exit();
}

// Get the admin ID from session
$author_id = $_SESSION['admin_id']; // Use the logged-in admin's ID

// Fetch categories dynamically
$categories = [];
$cat_result = $conn->query("SELECT * FROM blog_categories ORDER BY category_name ASC");
if ($cat_result) {
    while ($row = $cat_result->fetch_assoc()) {
        $categories[] = $row;
    }
}

// Fetch tags dynamically
$tags = [];
$tag_result = $conn->query("SELECT * FROM blog_tags ORDER BY tag_name ASC");
if ($tag_result) {
    while ($row = $tag_result->fetch_assoc()) {
        $tags[] = $row;
    }
}

// Handle form submission
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $conn->real_escape_string($_POST['title']);
    $content = $conn->real_escape_string($_POST['content']);
    $excerpt = $conn->real_escape_string($_POST['excerpt'] ?? '');
    $status = $conn->real_escape_string($_POST['status']);
    $category_id = !empty($_POST['category_id']) ? intval($_POST['category_id']) : null;
    $published_at = !empty($_POST['published_at']) ? $conn->real_escape_string($_POST['published_at']) : null;
    $seo_title = $conn->real_escape_string($_POST['seo_title'] ?? '');
    $seo_description = $conn->real_escape_string($_POST['seo_description'] ?? '');
    $seo_keywords = $conn->real_escape_string($_POST['seo_keywords'] ?? '');
    $selected_tags = !empty($_POST['tags']) ? explode(',', $_POST['tags']) : [];

    // Handle featured image upload
    $featured_image = '';
    if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/blog/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

        $file_name = time() . '_' . basename($_FILES['featured_image']['name']);
        $target_path = $upload_dir . $file_name;

        if (move_uploaded_file($_FILES['featured_image']['tmp_name'], $target_path)) {
            $featured_image = $conn->real_escape_string($target_path);
        }
    }

    // Insert blog
    $stmt = $conn->prepare("INSERT INTO blogs 
        (title, content, excerpt, author_id, category_id, status, published_at, seo_title, seo_description, seo_keywords, featured_image)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param(
        "sssisssssss",
        $title,
        $content,
        $excerpt,
        $author_id, // Use the logged-in admin's ID
        $category_id,
        $status,
        $published_at,
        $seo_title,
        $seo_description,
        $seo_keywords,
        $featured_image
    );

    if ($stmt->execute()) {
        $blog_id = $stmt->insert_id;

        // Insert tags if selected
        if (!empty($selected_tags)) {
            $tag_stmt = $conn->prepare("INSERT INTO blog_blog_tags (blog_id, tag_id) VALUES (?, ?)");
            foreach ($selected_tags as $tag_id) {
                $tid = intval($tag_id);
                $tag_stmt->bind_param("ii", $blog_id, $tid);
                $tag_stmt->execute();
            }
            $tag_stmt->close();
        }

        $stmt->close();
        // Redirect to the newly created blog page
        header("Location: blogs.php?id=" . $blog_id);
        exit();
    } else {
        $error = "Error inserting blog: " . $conn->error;
    }
}
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orange Mall - Add New Blog Post</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="./assets/css/index.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <link rel="icon" type="image/x-icon" href="../favicon/favicon.ico">

    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #6f42c1;
            --light-color: #f8f9fc;
            --dark-color: #5a5c69;
        }

        body {
            background-color: #f8f9fc;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .card {
            border: none;
            border-radius: 0.35rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, .1);
            margin-bottom: 1.5rem;
        }

        .card-header {
            background-color: #f8f9fc;
            border-bottom: 1px solid #e3e6f0;
            font-weight: 700;
            padding: 0.75rem 1.25rem;
        }

        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .btn-primary:hover {
            background-color: #2e59d9;
            border-color: #2e59d9;
        }

        .btn-secondary {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
        }

        .btn-secondary:hover {
            background-color: #5a32a3;
            border-color: #5a32a3;
        }

        .featured-image-preview {
            max-width: 100%;
            max-height: 300px;
            border-radius: 5px;
            display: none;
            margin-top: 10px;
        }

        .tag-badge {
            margin-right: 5px;
            margin-bottom: 5px;
            cursor: pointer;
        }

        .tag-badge.selected {
            background-color: var(--secondary-color);
        }

        .editor-toolbar {
            background-color: #f8f9fc;
            padding: 10px;
            border-top-left-radius: 5px;
            border-top-right-radius: 5px;
            border: 1px solid #e3e6f0;
            border-bottom: none;
        }

        .editor-content {
            min-height: 300px;
            border-bottom-left-radius: 5px;
            border-bottom-right-radius: 5px;
            padding: 15px;
            border: 1px solid #e3e6f0;
        }

        .required-field::after {
            content: "*";
            color: red;
            margin-left: 4px;
        }
    </style>
</head>

<body>

    <?php include './components/header.php'; ?>

    <!-- Content -->
    <div id="content">
        <div class="container py-4">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= $error ?></div>
                    <?php endif; ?>
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h4 class="m-0 font-weight-bold">Add New Blog Post</h4>
                            <a href="blogs.php" class="btn btn-sm btn-secondary"><i class="fas fa-arrow-left me-1"></i> Back to Blogs</a>
                        </div>
                        <div class="card-body">
                            <form id="blogForm" enctype="multipart/form-data" action="" method="POST">
                                <div class="row">
                                    <div class="col-md-8">
                                        <div class="mb-3">
                                            <label for="blogTitle" class="form-label required-field">Title</label>
                                            <input type="text" class="form-control" id="blogTitle" name="title" required>
                                        </div>

                                        <div class="mb-3">
                                            <label for="blogContent" class="form-label required-field">Content</label>
                                            <div class="editor-toolbar">
                                                <button type="button" class="btn btn-sm btn-light" onclick="formatText('bold')"><i class="fas fa-bold"></i></button>
                                                <button type="button" class="btn btn-sm btn-light" onclick="formatText('italic')"><i class="fas fa-italic"></i></button>
                                                <button type="button" class="btn btn-sm btn-light" onclick="formatText('underline')"><i class="fas fa-underline"></i></button>
                                                <button type="button" class="btn btn-sm btn-light" onclick="insertLink()"><i class="fas fa-link"></i></button>
                                                <button type="button" class="btn btn-sm btn-light" onclick="insertImage()"><i class="fas fa-image"></i></button>
                                                <button type="button" class="btn btn-sm btn-light" onclick="formatText('insertUnorderedList')"><i class="fas fa-list-ul"></i></button>
                                                <button type="button" class="btn btn-sm btn-light" onclick="formatText('insertOrderedList')"><i class="fas fa-list-ol"></i></button>
                                            </div>
                                            <div class="editor-content" id="blogContent" contenteditable="true"></div>
                                            <textarea name="content" id="hiddenContent" style="display: none;"></textarea>
                                        </div>

                                        <div class="mb-3">
                                            <label for="blogExcerpt" class="form-label">Excerpt</label>
                                            <textarea class="form-control" id="blogExcerpt" name="excerpt" rows="3"></textarea>
                                            <div class="form-text">A short summary of your blog post (optional).</div>
                                        </div>

                                        <div class="card mb-4">
                                            <div class="card-header">
                                                <h6 class="m-0 font-weight-bold">Featured Image</h6>
                                            </div>
                                            <div class="card-body">
                                                <input type="file" class="form-control" id="featuredImage" name="featured_image" accept="image/*">
                                                <img id="imagePreview" class="featured-image-preview" alt="Featured image preview">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-md-4">
                                        <div class="card mb-4">
                                            <div class="card-header">
                                                <h6 class="m-0 font-weight-bold">Publish</h6>
                                            </div>
                                            <div class="card-body">
                                                <div class="mb-3">
                                                    <label for="blogStatus" class="form-label">Status</label>
                                                    <select class="form-select" id="blogStatus" name="status">
                                                        <option value="Draft">Draft</option>
                                                        <option value="Published">Published</option>
                                                        <option value="Archived">Archived</option>
                                                    </select>
                                                </div>

                                                <div class="mb-3">
                                                    <label for="publishDate" class="form-label">Publish Date & Time</label>
                                                    <input type="datetime-local" class="form-control" id="publishDate" name="published_at">
                                                </div>

                                                <div class="d-grid">
                                                    <button type="submit" class="btn btn-primary">Publish</button>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="card mb-4">
                                            <div class="card-header">
                                                <h6 class="m-0 font-weight-bold">Categories</h6>
                                            </div>
                                            <div class="card-body">
                                                <select class="form-select" name="category_id">
                                                    <option value="">Select a category</option>
                                                    <?php foreach ($categories as $cat): ?>
                                                        <option value="<?= $cat['category_id'] ?>"><?= htmlspecialchars($cat['category_name']) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>

                                        <div class="card mb-4">
                                            <div class="card-header">
                                                <h6 class="m-0 font-weight-bold">Tags</h6>
                                            </div>
                                            <div class="card-body">
                                                <div id="tagsContainer">
                                                    <?php foreach ($tags as $tag): ?>
                                                        <span class="badge bg-primary tag-badge" data-id="<?= $tag['tag_id'] ?>"><?= htmlspecialchars($tag['tag_name']) ?></span>
                                                    <?php endforeach; ?>
                                                </div>
                                                <input type="hidden" name="tags" id="selectedTags">
                                            </div>
                                        </div>

                                        <div class="card">
                                            <div class="card-header">
                                                <h6 class="m-0 font-weight-bold">SEO Settings</h6>
                                            </div>
                                            <div class="card-body">
                                                <input type="text" class="form-control mb-2" name="seo_title" placeholder="SEO Title">
                                                <textarea class="form-control mb-2" name="seo_description" placeholder="SEO Description" rows="2"></textarea>
                                                <input type="text" class="form-control" name="seo_keywords" placeholder="Comma separated keywords">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Image preview
            const featuredImage = document.getElementById('featuredImage');
            const imagePreview = document.getElementById('imagePreview');
            featuredImage.addEventListener('change', function() {
                const file = this.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        imagePreview.src = e.target.result;
                        imagePreview.style.display = 'block';
                    }
                    reader.readAsDataURL(file);
                }
            });

            // Tag selection
            const tagBadges = document.querySelectorAll('.tag-badge');
            const selectedTagsInput = document.getElementById('selectedTags');
            let selectedTags = [];

            tagBadges.forEach(badge => {
                badge.addEventListener('click', function() {
                    this.classList.toggle('selected');
                    const tagId = this.dataset.id;
                    if (this.classList.contains('selected')) {
                        if (!selectedTags.includes(tagId)) selectedTags.push(tagId);
                    } else {
                        selectedTags = selectedTags.filter(id => id !== tagId);
                    }
                    selectedTagsInput.value = selectedTags.join(',');
                });
            });

            // Form submission
            const blogForm = document.getElementById('blogForm');
            const blogContent = document.getElementById('blogContent');
            const hiddenContent = document.getElementById('hiddenContent');

            blogForm.addEventListener('submit', function(e) {
                hiddenContent.value = blogContent.innerHTML;
                if (!hiddenContent.value || hiddenContent.value === '<br>') {
                    e.preventDefault();
                    alert('Please enter blog content');
                }
            });
        });

        // Rich text editor functions
        function formatText(command, value = null) {
            document.getElementById('blogContent').focus();
            document.execCommand(command, false, value);
        }

        function insertLink() {
            const url = prompt('Enter URL:');
            if (url) formatText('createLink', url);
        }

        function insertImage() {
            const url = prompt('Enter Image URL:');
            if (url) formatText('insertImage', url);
        }
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="./assets/js/index.js"></script>

</body>

</html>