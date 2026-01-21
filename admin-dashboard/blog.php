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

// Get all categories
function getCategories()
{
    global $conn;
    $result = $conn->query("SELECT * FROM blog_categories ORDER BY created_at DESC");
    return $result->fetch_all(MYSQLI_ASSOC);
}

// Add new category
function addCategory($name, $description)
{
    global $conn;
    $stmt = $conn->prepare("INSERT INTO blog_categories (category_name, description) VALUES (?, ?)");
    $stmt->bind_param("ss", $name, $description);
    return $stmt->execute();
}

// Delete category
function deleteCategory($id)
{
    global $conn;
    $stmt = $conn->prepare("DELETE FROM blog_categories WHERE category_id = ?");
    $stmt->bind_param("i", $id);
    return $stmt->execute();
}

// Get all tags
function getTags()
{
    global $conn;
    $result = $conn->query("SELECT * FROM blog_tags ORDER BY created_at DESC");
    return $result->fetch_all(MYSQLI_ASSOC);
}

// Add new tag
function addTag($name)
{
    global $conn;
    $stmt = $conn->prepare("INSERT INTO blog_tags (tag_name) VALUES (?)");
    $stmt->bind_param("s", $name);
    return $stmt->execute();
}

// Delete tag
function deleteTag($id)
{
    global $conn;
    $stmt = $conn->prepare("DELETE FROM blog_tags WHERE tag_id = ?");
    $stmt->bind_param("i", $id);
    return $stmt->execute();
}

// Get counts for dashboard
function getCounts()
{
    global $conn;

    $counts = [];

    // Blog posts count
    $result = $conn->query("SELECT COUNT(*) as count FROM blogs");
    $counts['posts'] = $result->fetch_assoc()['count'];

    // Categories count
    $result = $conn->query("SELECT COUNT(*) as count FROM blog_categories");
    $counts['categories'] = $result->fetch_assoc()['count'];

    // Tags count
    $result = $conn->query("SELECT COUNT(*) as count FROM blog_tags");
    $counts['tags'] = $result->fetch_assoc()['count'];

    return $counts;
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_category'])) {
        $name = $_POST['category_name'];
        $description = $_POST['category_description'];

        if (addCategory($name, $description)) {
            header("Location: " . $_SERVER['PHP_SELF'] . "?category_added=1");
            exit();
        } else {
            $error = "Failed to add category";
        }
    }

    if (isset($_POST['delete_category'])) {
        $id = $_POST['category_id'];
        if (deleteCategory($id)) {
            header("Location: " . $_SERVER['PHP_SELF'] . "?category_deleted=1");
            exit();
        } else {
            $error = "Failed to delete category";
        }
    }

    if (isset($_POST['add_tag'])) {
        $name = $_POST['tag_name'];

        if (addTag($name)) {
            header("Location: " . $_SERVER['PHP_SELF'] . "?tag_added=1");
            exit();
        } else {
            $error = "Failed to add tag";
        }
    }

    if (isset($_POST['delete_tag'])) {
        $id = $_POST['tag_id'];
        if (deleteTag($id)) {
            header("Location: " . $_SERVER['PHP_SELF'] . "?tag_deleted=1");
            exit();
        } else {
            $error = "Failed to delete tag";
        }
    }
}

$categories = getCategories();
$tags = getTags();
$counts = getCounts();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orange Mall - Blogs Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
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

        .card {
            border: none;
            border-radius: 0.35rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.1);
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

        .table th {
            border-top: none;
            font-weight: 700;
            color: var(--dark-color);
        }

        .action-buttons .btn {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }

        .badge-published {
            background-color: #1cc88a;
        }

        .badge-draft {
            background-color: #f6c23e;
        }

        .badge-archived {
            background-color: #e74a3b;
        }

        .modal-content {
            border: none;
            border-radius: 0.5rem;
        }

        .modal-header {
            background-color: var(--primary-color);
            color: white;
            border-top-left-radius: 0.5rem;
            border-top-right-radius: 0.5rem;
        }

        .stats-card {
            border-left: 4px solid var(--primary-color);
        }

        .stats-card.categories {
            border-left-color: #1cc88a;
        }

        .stats-card.tags {
            border-left-color: #36b9cc;
        }

        .alert {
            border-radius: 0.5rem;
            margin-bottom: 1rem;
        }
    </style>
</head>

<body>

    <?php include './components/header.php'; ?>

    <!-- Content -->
    <div id="content">
        <div class="container-fluid py-4">
            <!-- Display success/error messages -->
            <?php if (isset($_GET['category_added'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    Category added successfully!
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['category_deleted'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    Category deleted successfully!
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['tag_added'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    Tag added successfully!
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['tag_deleted'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    Tag deleted successfully!
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- Stats Cards -->
            <div class="row mb-4">
                <div class="col-xl-4 col-md-6 mb-4">
                    <div class="card stats-card h-100">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col">
                                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Blog Posts</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $counts['posts']; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-newspaper fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-4 col-md-6 mb-4">
                    <div class="card stats-card categories h-100">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col">
                                    <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Categories</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $counts['categories']; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-folder fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-4 col-md-6 mb-4">
                    <div class="card stats-card tags h-100">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col">
                                    <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Tags</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $counts['tags']; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-tags fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Categories Section -->
            <div class="row">
                <div class="col-12">
                    <div class="card mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h6 class="m-0 font-weight-bold">Blog Categories</h6>
                            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                                <i class="fas fa-plus me-1"></i> Add Category
                            </button>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Category Name</th>
                                            <th>Description</th>
                                            <th>Created At</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($categories as $category): ?>
                                            <tr>
                                                <td><?php echo $category['category_id']; ?></td>
                                                <td><?php echo htmlspecialchars($category['category_name']); ?></td>
                                                <td><?php echo htmlspecialchars($category['description']); ?></td>
                                                <td><?php echo date('Y-m-d', strtotime($category['created_at'])); ?></td>
                                                <td class="action-buttons">
                                                    <button class="btn btn-sm btn-info"><i class="fas fa-edit"></i></button>
                                                    <form method="POST" style="display: inline-block;">
                                                        <input type="hidden" name="category_id" value="<?php echo $category['category_id']; ?>">
                                                        <button type="submit" name="delete_category" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this category?')">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tags Section -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h6 class="m-0 font-weight-bold">Blog Tags</h6>
                            <button class="btn btn-sm btn-secondary" data-bs-toggle="modal" data-bs-target="#addTagModal">
                                <i class="fas fa-plus me-1"></i> Add Tag
                            </button>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Tag Name</th>
                                            <th>Created At</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($tags as $tag): ?>
                                            <tr>
                                                <td><?php echo $tag['tag_id']; ?></td>
                                                <td><span class="badge bg-primary"><?php echo htmlspecialchars($tag['tag_name']); ?></span></td>
                                                <td><?php echo date('Y-m-d', strtotime($tag['created_at'])); ?></td>
                                                <td class="action-buttons">
                                                    <button class="btn btn-sm btn-info"><i class="fas fa-edit"></i></button>
                                                    <form method="POST" style="display: inline-block;">
                                                        <input type="hidden" name="tag_id" value="<?php echo $tag['tag_id']; ?>">
                                                        <button type="submit" name="delete_tag" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this tag?')">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Category Modal -->
    <div class="modal fade" id="addCategoryModal" tabindex="-1" aria-labelledby="addCategoryModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addCategoryModalLabel">Add New Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="categoryName" class="form-label">Category Name</label>
                            <input type="text" class="form-control" id="categoryName" name="category_name" required>
                        </div>
                        <div class="mb-3">
                            <label for="categoryDescription" class="form-label">Description</label>
                            <textarea class="form-control" id="categoryDescription" name="category_description" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_category" class="btn btn-primary">Add Category</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Add Tag Modal -->
    <div class="modal fade" id="addTagModal" tabindex="-1" aria-labelledby="addTagModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addTagModalLabel">Add New Tag</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="tagName" class="form-label">Tag Name</label>
                            <input type="text" class="form-control" id="tagName" name="tag_name" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_tag" class="btn btn-primary">Add Tag</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-close alerts after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);

        // Clear form fields when modal is hidden
        document.getElementById('addCategoryModal').addEventListener('hidden.bs.modal', function() {
            document.getElementById('categoryName').value = '';
            document.getElementById('categoryDescription').value = '';
        });

        document.getElementById('addTagModal').addEventListener('hidden.bs.modal', function() {
            document.getElementById('tagName').value = '';
        });
    </script>
    <script src="./assets/js/index.js"></script>
</body>

</html>