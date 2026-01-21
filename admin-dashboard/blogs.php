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

// Handle delete action
if (isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];

    // Start transaction
    $conn->begin_transaction();

    try {
        // Delete from blog_blog_tags first (due to foreign key constraints)
        $stmt = $conn->prepare("DELETE FROM blog_blog_tags WHERE blog_id = ?");
        $stmt->bind_param("i", $delete_id);
        $stmt->execute();

        // Then delete the blog
        $stmt = $conn->prepare("DELETE FROM blogs WHERE blog_id = ?");
        $stmt->bind_param("i", $delete_id);
        $stmt->execute();

        // Commit transaction
        $conn->commit();

        // Redirect back to blog page with success message
        header("Location: blogs.php?delete_success=1");
        exit();
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();

        // Redirect back with error message
        header("Location: blogs.php?delete_error=1");
        exit();
    }
}

// Handle update action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_blog'])) {
    $blog_id = $_POST['blog_id'];
    $title = $_POST['title'];
    $content = $_POST['content'];
    $excerpt = $_POST['excerpt'];
    $category_id = $_POST['category_id'];
    $status = $_POST['status'];
    $seo_title = $_POST['seo_title'];
    $seo_description = $_POST['seo_description'];
    $seo_keywords = $_POST['seo_keywords'];

    // Handle featured image upload
    $featured_image = $_POST['current_featured_image'];
    if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $file_name = time() . '_' . basename($_FILES['featured_image']['name']);
        $target_path = $upload_dir . $file_name;

        if (move_uploaded_file($_FILES['featured_image']['tmp_name'], $target_path)) {
            $featured_image = $target_path;

            // Delete old image if it exists
            if (!empty($_POST['current_featured_image']) && file_exists($_POST['current_featured_image'])) {
                unlink($_POST['current_featured_image']);
            }
        }
    }

    // Update blog in database
    $stmt = $conn->prepare("UPDATE blogs SET title = ?, content = ?, excerpt = ?, category_id = ?, status = ?, seo_title = ?, seo_description = ?, seo_keywords = ?, featured_image = ?, updated_at = NOW() WHERE blog_id = ?");
    $stmt->bind_param("sssisssssi", $title, $content, $excerpt, $category_id, $status, $seo_title, $seo_description, $seo_keywords, $featured_image, $blog_id);

    if ($stmt->execute()) {
        // Handle tags update
        if (isset($_POST['tags']) && !empty($_POST['tags'])) {
            // Convert comma-separated string to array
            $tags = explode(',', $_POST['tags']);

            // First remove existing tags
            $delete_stmt = $conn->prepare("DELETE FROM blog_blog_tags WHERE blog_id = ?");
            $delete_stmt->bind_param("i", $blog_id);
            $delete_stmt->execute();
            $delete_stmt->close();

            // Add new tags if any are selected
            if (!empty($tags) && $tags[0] !== '') {
                $insert_stmt = $conn->prepare("INSERT INTO blog_blog_tags (blog_id, tag_id) VALUES (?, ?)");
                foreach ($tags as $tag_id) {
                    if (!empty($tag_id)) {
                        $insert_stmt->bind_param("ii", $blog_id, $tag_id);
                        $insert_stmt->execute();
                    }
                }
                $insert_stmt->close();
            }
        } else {
            // If no tags are selected, remove all tags for this blog
            $delete_stmt = $conn->prepare("DELETE FROM blog_blog_tags WHERE blog_id = ?");
            $delete_stmt->bind_param("i", $blog_id);
            $delete_stmt->execute();
            $delete_stmt->close();
        }

        header("Location: blogs.php?update_success=1");
        exit();
    } else {
        header("Location: blogs.php?update_error=1");
        exit();
    }
}

// Handle comment status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_comment_status'])) {
    $comment_id = $_POST['comment_id'];
    $status = $_POST['status'];
    
    $stmt = $conn->prepare("UPDATE blog_comments SET status = ? WHERE comment_id = ?");
    $stmt->bind_param("si", $status, $comment_id);
    
    if ($stmt->execute()) {
        header("Location: blogs.php?comment_update_success=1");
        exit();
    } else {
        header("Location: blogs.php?comment_update_error=1");
        exit();
    }
}

// Initialize filter variables
$statusFilter = isset($_GET['status']) ? $_GET['status'] : '';
$categoryFilter = isset($_GET['category']) ? $_GET['category'] : '';
$dateFilter = isset($_GET['date']) ? $_GET['date'] : '';
$searchQuery = isset($_GET['search']) ? $_GET['search'] : '';

// Build the query with filters
$query = "SELECT b.*, c.category_name, a.first_name as author_name 
          FROM blogs b 
          LEFT JOIN blog_categories c ON b.category_id = c.category_id 
          LEFT JOIN admins a ON b.author_id = a.admin_id 
          WHERE 1=1";

$params = array();
$types = '';

if (!empty($statusFilter)) {
    $query .= " AND b.status = ?";
    $params[] = $statusFilter;
    $types .= 's';
}

if (!empty($categoryFilter)) {
    $query .= " AND b.category_id = ?";
    $params[] = $categoryFilter;
    $types .= 'i';
}

if (!empty($searchQuery)) {
    $query .= " AND (b.title LIKE ? OR b.content LIKE ?)";
    $searchParam = "%$searchQuery%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $types .= 'ss';
}

// Add date filter logic
if (!empty($dateFilter)) {
    if ($dateFilter === 'today') {
        $query .= " AND DATE(b.created_at) = CURDATE()";
    } elseif ($dateFilter === 'week') {
        $query .= " AND YEARWEEK(b.created_at) = YEARWEEK(CURDATE())";
    } elseif ($dateFilter === 'month') {
        $query .= " AND MONTH(b.created_at) = MONTH(CURDATE()) AND YEAR(b.created_at) = YEAR(CURDATE())";
    }
}

$query .= " ORDER BY b.created_at DESC";

// Prepare and execute query
$stmt = $conn->prepare($query);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();
$blogs = $result->fetch_all(MYSQLI_ASSOC);

// Get counts for stats
$totalCount = $conn->query("SELECT COUNT(*) FROM blogs")->fetch_row()[0];
$publishedCount = $conn->query("SELECT COUNT(*) FROM blogs WHERE status = 'Published'")->fetch_row()[0];
$draftCount = $conn->query("SELECT COUNT(*) FROM blogs WHERE status = 'Draft'")->fetch_row()[0];
$archivedCount = $conn->query("SELECT COUNT(*) FROM blogs WHERE status = 'Archived'")->fetch_row()[0];

// Get categories for filter dropdown
$categories = $conn->query("SELECT * FROM blog_categories ORDER BY category_name")->fetch_all(MYSQLI_ASSOC);

// Get all tags for edit modal
$all_tags = $conn->query("SELECT * FROM blog_tags ORDER BY tag_name")->fetch_all(MYSQLI_ASSOC);

// Close statement
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orange Mall - Blogs Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="./assets/css/index.css">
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

        .blog-image {
            width: 80px;
            height: 50px;
            object-fit: cover;
            border-radius: 4px;
        }

        .filter-section {
            background-color: white;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.1);
        }

        .pagination {
            justify-content: center;
            margin-top: 20px;
        }

        .stats-card {
            border-left: 4px solid var(--primary-color);
        }

        .stats-card.published {
            border-left-color: #1cc88a;
        }

        .stats-card.draft {
            border-left-color: #f6c23e;
        }

        .stats-card.archived {
            border-left-color: #e74a3b;
        }

        .blog-title {
            max-width: 300px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .tag-badge {
            margin-right: 5px;
            margin-bottom: 5px;
            cursor: pointer;
        }

        .tag-badge.selected {
            background-color: var(--secondary-color);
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

        .featured-image-preview {
            max-width: 100%;
            max-height: 200px;
            border-radius: 5px;
            display: block;
            margin-top: 10px;
        }

        .comment-badge {
            cursor: pointer;
        }

        .comment-badge:hover {
            opacity: 0.8;
        }

        @media (max-width: 768px) {
            .blog-title {
                max-width: 200px;
            }
        }
    </style>
</head>

<body>

    <?php include './components/header.php'; ?>

    <!-- Content -->
    <div id="content">
        <div class="container-fluid py-4">
            <!-- Display success/error messages -->
            <?php if (isset($_GET['delete_success'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    Blog deleted successfully!
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['delete_error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    Error deleting blog. Please try again.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['update_success'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    Blog updated successfully!
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['update_error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    Error updating blog. Please try again.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['comment_update_success'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    Comment status updated successfully!
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['comment_update_error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    Error updating comment status. Please try again.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="row mb-4">
                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center">
                        <h2 class="mb-0">Blog Management</h2>
                        <a href="add-blog.php" class="btn btn-primary">
                            <i class="fas fa-plus me-1"></i> Add New Blog
                        </a>
                    </div>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="row mb-4">
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card stats-card h-100">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col">
                                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Blogs</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $totalCount; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-newspaper fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card stats-card published h-100">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col">
                                    <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Published</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $publishedCount; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card stats-card draft h-100">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col">
                                    <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Drafts</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $draftCount; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-edit fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card stats-card archived h-100">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col">
                                    <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">Archived</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $archivedCount; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-archive fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filter Section -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="filter-section">
                        <form method="GET" action="">
                            <div class="row">
                                <div class="col-md-3 mb-2">
                                    <label for="statusFilter" class="form-label">Status</label>
                                    <select class="form-select" id="statusFilter" name="status">
                                        <option value="">All Statuses</option>
                                        <option value="Published" <?php echo ($statusFilter === 'Published') ? 'selected' : ''; ?>>Published</option>
                                        <option value="Draft" <?php echo ($statusFilter === 'Draft') ? 'selected' : ''; ?>>Draft</option>
                                        <option value="Archived" <?php echo ($statusFilter === 'Archived') ? 'selected' : ''; ?>>Archived</option>
                                    </select>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <label for="categoryFilter" class="form-label">Category</label>
                                    <select class="form-select" id="categoryFilter" name="category">
                                        <option value="">All Categories</option>
                                        <?php foreach ($categories as $category): ?>
                                            <option value="<?php echo $category['category_id']; ?>"
                                                <?php echo ($categoryFilter == $category['category_id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($category['category_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <label for="dateFilter" class="form-label">Date</label>
                                    <select class="form-select" id="dateFilter" name="date">
                                        <option value="">All Dates</option>
                                        <option value="today" <?php echo ($dateFilter === 'today') ? 'selected' : ''; ?>>Today</option>
                                        <option value="week" <?php echo ($dateFilter === 'week') ? 'selected' : ''; ?>>This Week</option>
                                        <option value="month" <?php echo ($dateFilter === 'month') ? 'selected' : ''; ?>>This Month</option>
                                    </select>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <label for="searchInput" class="form-label">Search</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" id="searchInput" name="search" placeholder="Search blogs..." value="<?php echo htmlspecialchars($searchQuery); ?>">
                                        <button class="btn btn-outline-secondary" type="submit">
                                            <i class="fas fa-search"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="row mt-3">
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary me-2">Apply Filters</button>
                                    <a href="blogs.php" class="btn btn-outline-secondary">Clear Filters</a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Blogs Table -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h6 class="m-0 font-weight-bold">Blog Posts</h6>
                            <div class="d-flex">
                                <button class="btn btn-sm btn-outline-secondary" onclick="window.location.reload()">
                                    <i class="fas fa-sync-alt"></i>
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <?php if (count($blogs) > 0): ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Title</th>
                                                <th>Author</th>
                                                <th>Category</th>
                                                <th>Comments</th>
                                                <th>Status</th>
                                                <th>Date</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($blogs as $blog):
                                                // Get tags for this blog
                                                $blogId = $blog['blog_id'];
                                                $tagsQuery = $conn->prepare("
                                                SELECT t.tag_name 
                                                FROM blog_tags t 
                                                INNER JOIN blog_blog_tags bt ON t.tag_id = bt.tag_id 
                                                WHERE bt.blog_id = ?
                                            ");
                                                $tagsQuery->bind_param("i", $blogId);
                                                $tagsQuery->execute();
                                                $tagsResult = $tagsQuery->get_result();
                                                $tags = $tagsResult->fetch_all(MYSQLI_ASSOC);
                                                $tagsQuery->close();

                                                // Get comment counts for this blog
                                                $commentsQuery = $conn->prepare("
                                                SELECT status, COUNT(*) as count 
                                                FROM blog_comments 
                                                WHERE blog_id = ? 
                                                GROUP BY status
                                            ");
                                                $commentsQuery->bind_param("i", $blogId);
                                                $commentsQuery->execute();
                                                $commentsResult = $commentsQuery->get_result();
                                                $commentCounts = [
                                                    'Pending' => 0,
                                                    'Approved' => 0,
                                                    'Spam' => 0
                                                ];
                                                
                                                while ($row = $commentsResult->fetch_assoc()) {
                                                    $commentCounts[$row['status']] = $row['count'];
                                                }
                                                
                                                $totalComments = array_sum($commentCounts);
                                                $commentsQuery->close();

                                                // Format date
                                                $createdDate = date('M j, Y', strtotime($blog['created_at']));
                                            ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <?php if (!empty($blog['featured_image'])): ?>
                                                                <img src="<?php echo htmlspecialchars($blog['featured_image']); ?>" class="blog-image me-3" alt="Blog image">
                                                            <?php else: ?>
                                                                <img src="https://via.placeholder.com/80x50" class="blog-image me-3" alt="Blog image">
                                                            <?php endif; ?>
                                                            <div class="blog-title" title="<?php echo htmlspecialchars($blog['title']); ?>">
                                                                <?php echo htmlspecialchars($blog['title']); ?>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($blog['author_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($blog['category_name']); ?></td>
                                                    <td>
                                                        <?php if ($totalComments > 0): ?>
                                                            <span class="badge bg-primary comment-badge" 
                                                                  title="Total: <?php echo $totalComments; ?> | Approved: <?php echo $commentCounts['Approved']; ?> | Pending: <?php echo $commentCounts['Pending']; ?> | Spam: <?php echo $commentCounts['Spam']; ?>"
                                                                  onclick="viewComments(<?php echo $blogId; ?>)">
                                                                <?php echo $totalComments; ?>
                                                                <i class="fas fa-comments ms-1"></i>
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="text-muted">0</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php
                                                        $statusClass = '';
                                                        if ($blog['status'] === 'Published') {
                                                            $statusClass = 'badge-published';
                                                        } elseif ($blog['status'] === 'Draft') {
                                                            $statusClass = 'badge-draft';
                                                        } elseif ($blog['status'] === 'Archived') {
                                                            $statusClass = 'badge-archived';
                                                        }
                                                        ?>
                                                        <span class="badge <?php echo $statusClass; ?>"><?php echo $blog['status']; ?></span>
                                                    </td>
                                                    <td><?php echo $createdDate; ?></td>
                                                    <td class="action-buttons">
                                                        <button class="btn btn-sm btn-info" title="Edit" onclick="openEditModal(<?php echo htmlspecialchars(json_encode($blog)); ?>, <?php echo htmlspecialchars(json_encode($tags)); ?>)">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <button class="btn btn-sm btn-danger" title="Delete" onclick="confirmDelete(<?php echo $blog['blog_id']; ?>, '<?php echo htmlspecialchars(addslashes($blog['title'])); ?>')">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                        <button class="btn btn-sm btn-secondary" title="View" onclick="openDetailsModal(<?php echo htmlspecialchars(json_encode($blog)); ?>, '<?php echo htmlspecialchars($blog['category_name']); ?>', <?php echo htmlspecialchars(json_encode($tags)); ?>)">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-info text-center">
                                    <i class="fas fa-info-circle me-2"></i> No blogs found matching your criteria.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Details Modal -->
    <div class="modal fade" id="detailsModal" tabindex="-1" aria-labelledby="detailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="detailsModalLabel">Blog Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-4">
                            <img id="detailFeaturedImage" src="" class="img-fluid rounded mb-3" alt="Featured image">
                        </div>
                        <div class="col-md-8">
                            <h4 id="detailTitle"></h4>
                            <p class="text-muted" id="detailDate"></p>
                            <div class="mb-3">
                                <p>Status</p>
                                <span class="badge bg-primary" id="detailStatus"></span>
                                <p class="mt-2">Categories</p>
                                <span class="badge bg-secondary ms-2" id="detailCategory"></span>
                            </div>
                            <p>Tags:</p>
                            <div id="detailTags" class="mb-3"></div>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-12">
                            <h5>Excerpt</h5>
                            <p id="detailExcerpt" class="text-muted"></p>

                            <h5>Content</h5>
                            <div id="detailContent" class="border p-3 rounded"></div>

                            <h5 class="mt-3">SEO Information</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>SEO Title:</strong> <span id="detailSeoTitle"></span></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>SEO Keywords:</strong> <span id="detailSeoKeywords"></span></p>
                                </div>
                            </div>
                            <p><strong>SEO Description:</strong> <span id="detailSeoDescription"></span></p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Comments Modal -->
    <div class="modal fade" id="commentsModal" tabindex="-1" aria-labelledby="commentsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="commentsModalLabel">Comments for: <span id="commentsBlogTitle"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="commentsContainer"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editModalLabel">Edit Blog</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="editForm" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="update_blog" value="1">
                    <input type="hidden" id="editBlogId" name="blog_id">
                    <input type="hidden" id="currentFeaturedImage" name="current_featured_image">

                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label for="editTitle" class="form-label">Title</label>
                                    <input type="text" class="form-control" id="editTitle" name="title" required>
                                </div>

                                <div class="mb-3">
                                    <label for="editContent" class="form-label">Content</label>
                                    <textarea class="form-control" id="editContent" name="content" rows="6" required></textarea>
                                </div>

                                <div class="mb-3">
                                    <label for="editExcerpt" class="form-label">Excerpt</label>
                                    <textarea class="form-control" id="editExcerpt" name="excerpt" rows="3"></textarea>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="editStatus" class="form-label">Status</label>
                                    <select class="form-select" id="editStatus" name="status">
                                        <option value="Draft">Draft</option>
                                        <option value="Published">Published</option>
                                        <option value="Archived">Archived</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="editCategory" class="form-label">Category</label>
                                    <select class="form-select" id="editCategory" name="category_id">
                                        <option value="">Select Category</option>
                                        <?php foreach ($categories as $category): ?>
                                            <option value="<?php echo $category['category_id']; ?>">
                                                <?php echo htmlspecialchars($category['category_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Tags</label>
                                    <div id="editTagsContainer" class="border p-2 rounded" style="max-height: 150px; overflow-y: auto;">
                                        <?php foreach ($all_tags as $tag): ?>
                                            <span class="badge bg-primary tag-badge" data-id="<?php echo $tag['tag_id']; ?>">
                                                <?php echo htmlspecialchars($tag['tag_name']); ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                    <input type="hidden" name="tags" id="selectedTags">
                                </div>

                                <div class="mb-3">
                                    <label for="editFeaturedImage" class="form-label">Featured Image</label>
                                    <input type="file" class="form-control" id="editFeaturedImage" name="featured_image" accept="image/*">
                                    <img id="editImagePreview" class="featured-image-preview mt-2" src="" alt="Featured image preview">
                                </div>
                            </div>
                        </div>

                        <div class="row mt-3">
                            <div class="col-12">
                                <h5>SEO Settings</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="editSeoTitle" class="form-label">SEO Title</label>
                                            <input type="text" class="form-control" id="editSeoTitle" name="seo_title">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="editSeoKeywords" class="form-label">SEO Keywords</label>
                                            <input type="text" class="form-control" id="editSeoKeywords" name="seo_keywords" placeholder="Comma separated keywords">
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="editSeoDescription" class="form-label">SEO Description</label>
                                    <textarea class="form-control" id="editSeoDescription" name="seo_description" rows="3"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Blog</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Function to confirm delete
        function confirmDelete(blogId, blogTitle) {
            if (confirm(`Are you sure you want to delete "${blogTitle}"?`)) {
                window.location.href = `blogs.php?delete_id=${blogId}`;
            }
        }

        // Function to open details modal
        function openDetailsModal(blog, categoryName, tags) {
            // Populate modal with blog data
            document.getElementById('detailTitle').textContent = blog.title;
            document.getElementById('detailDate').textContent = 'Created: ' + new Date(blog.created_at).toLocaleDateString();
            document.getElementById('detailStatus').textContent = blog.status;
            document.getElementById('detailCategory').textContent = categoryName;
            document.getElementById('detailExcerpt').textContent = blog.excerpt || 'No excerpt available';
            document.getElementById('detailContent').innerHTML = blog.content;
            document.getElementById('detailSeoTitle').textContent = blog.seo_title || 'Not set';
            document.getElementById('detailSeoKeywords').textContent = blog.seo_keywords || 'Not set';
            document.getElementById('detailSeoDescription').textContent = blog.seo_description || 'Not set';

            // Set featured image
            const featuredImage = document.getElementById('detailFeaturedImage');
            if (blog.featured_image) {
                featuredImage.src = blog.featured_image;
                featuredImage.style.display = 'block';
            } else {
                featuredImage.style.display = 'none';
            }

            // Display tags
            const tagsContainer = document.getElementById('detailTags');
            tagsContainer.innerHTML = '';
            if (tags.length > 0) {
                tags.forEach(tag => {
                    const badge = document.createElement('span');
                    badge.className = 'badge bg-primary me-1';
                    badge.textContent = tag.tag_name;
                    tagsContainer.appendChild(badge);
                });
            } else {
                tagsContainer.innerHTML = '<span class="text-muted">No tags</span>';
            }

            // Show modal
            new bootstrap.Modal(document.getElementById('detailsModal')).show();
        }

        // Function to view comments for a blog
        function viewComments(blogId) {
            // Fetch comments via AJAX
            fetch(`get_comments.php?blog_id=${blogId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const commentsContainer = document.getElementById('commentsContainer');
                        commentsContainer.innerHTML = '';
                        
                        // Set blog title
                        document.getElementById('commentsBlogTitle').textContent = data.blog_title;
                        
                        if (data.comments.length > 0) {
                            data.comments.forEach(comment => {
                                const commentCard = document.createElement('div');
                                commentCard.className = 'card mb-3';
                                
                                let statusBadgeClass = 'bg-secondary';
                                if (comment.status === 'Approved') statusBadgeClass = 'bg-success';
                                if (comment.status === 'Spam') statusBadgeClass = 'bg-danger';
                                if (comment.status === 'Pending') statusBadgeClass = 'bg-warning';
                                
                                commentCard.innerHTML = `
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <h6 class="card-title">${comment.user_name || 'Anonymous'}</h6>
                                                <p class="card-text">${comment.comment_text}</p>
                                                <small class="text-muted">${new Date(comment.created_at).toLocaleString()}</small>
                                            </div>
                                            <div>
                                                <span class="badge ${statusBadgeClass}">${comment.status}</span>
                                            </div>
                                        </div>
                                        <div class="mt-3">
                                            <form method="POST" action="blogs.php" class="d-inline">
                                                <input type="hidden" name="comment_id" value="${comment.comment_id}">
                                                <input type="hidden" name="update_comment_status" value="1">
                                                <button type="submit" name="status" value="Approved" class="btn btn-sm btn-success">Approve</button>
                                                <button type="submit" name="status" value="Spam" class="btn btn-sm btn-danger">Mark as Spam</button>
                                                <button type="submit" name="status" value="Pending" class="btn btn-sm btn-warning">Pending</button>
                                            </form>
                                        </div>
                                    </div>
                                `;
                                
                                commentsContainer.appendChild(commentCard);
                            });
                        } else {
                            commentsContainer.innerHTML = '<p class="text-center text-muted">No comments found for this blog.</p>';
                        }
                        
                        // Show modal
                        new bootstrap.Modal(document.getElementById('commentsModal')).show();
                    } else {
                        alert('Error loading comments: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error loading comments');
                });
        }

        // Function to open edit modal
        function openEditModal(blog, tags) {
            // Populate form with blog data
            document.getElementById('editBlogId').value = blog.blog_id;
            document.getElementById('editTitle').value = blog.title;
            document.getElementById('editContent').value = blog.content;
            document.getElementById('editExcerpt').value = blog.excerpt || '';
            document.getElementById('editStatus').value = blog.status;
            document.getElementById('editCategory').value = blog.category_id;
            document.getElementById('editSeoTitle').value = blog.seo_title || '';
            document.getElementById('editSeoKeywords').value = blog.seo_keywords || '';
            document.getElementById('editSeoDescription').value = blog.seo_description || '';
            document.getElementById('currentFeaturedImage').value = blog.featured_image || '';

            // Set featured image preview
            const imagePreview = document.getElementById('editImagePreview');
            if (blog.featured_image) {
                imagePreview.src = blog.featured_image;
                imagePreview.style.display = 'block';
            } else {
                imagePreview.style.display = 'none';
            }

            // Set selected tags
            const tagBadges = document.querySelectorAll('#editTagsContainer .tag-badge');
            tagBadges.forEach(badge => {
                badge.classList.remove('selected');
                const tagId = badge.getAttribute('data-id');

                // Check if this tag is associated with the blog
                if (tags.some(tag => parseInt(tag.tag_id) === parseInt(tagId))) {
                    badge.classList.add('selected');
                }
            });

            // Update hidden tags field
            updateSelectedTags();

            // Show modal
            new bootstrap.Modal(document.getElementById('editModal')).show();
        }

        // Tag selection functionality
        document.addEventListener('DOMContentLoaded', function() {
            const tagBadges = document.querySelectorAll('#editTagsContainer .tag-badge');
            tagBadges.forEach(badge => {
                badge.addEventListener('click', function() {
                    this.classList.toggle('selected');
                    updateSelectedTags();
                });
            });

            // Image preview for edit form
            document.getElementById('editFeaturedImage').addEventListener('change', function() {
                const file = this.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        document.getElementById('editImagePreview').src = e.target.result;
                        document.getElementById('editImagePreview').style.display = 'block';
                    }
                    reader.readAsDataURL(file);
                }
            });
        });

        function updateSelectedTags() {
            const selectedTags = [];
            document.querySelectorAll('#editTagsContainer .tag-badge.selected').forEach(badge => {
                selectedTags.push(badge.getAttribute('data-id'));
            });
            document.getElementById('selectedTags').value = selectedTags.join(',');
        }

        // Auto-submit form when filter changes
        document.getElementById('statusFilter').addEventListener('change', function() {
            this.form.submit();
        });

        document.getElementById('categoryFilter').addEventListener('change', function() {
            this.form.submit();
        });

        document.getElementById('dateFilter').addEventListener('change', function() {
            this.form.submit();
        });

        // Auto-close alerts after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="./assets/js/index.js"></script>

</body>

</html>