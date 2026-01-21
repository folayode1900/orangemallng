<?php
require_once './config.php';
session_start();

// Get page number from URL, default to page 1
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 6; // Number of blogs per page
$offset = ($page - 1) * $limit;

// Get published blogs with pagination
$query = "SELECT b.*, c.category_name, a.first_name, a.last_name 
          FROM blogs b 
          LEFT JOIN blog_categories c ON b.category_id = c.category_id 
          LEFT JOIN admins a ON b.author_id = a.admin_id 
          WHERE b.status = 'Published' 
          ORDER BY b.published_at DESC 
          LIMIT ? OFFSET ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $limit, $offset);
$stmt->execute();
$result = $stmt->get_result();
$blogs = $result->fetch_all(MYSQLI_ASSOC);

// Get total count of published blogs for pagination
$count_query = "SELECT COUNT(*) as total FROM blogs WHERE status = 'Published'";
$count_result = $conn->query($count_query);
$total_blogs = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_blogs / $limit);

// Get popular categories with blog counts
$categories_query = "
    SELECT c.category_name, COUNT(b.blog_id) as blog_count 
    FROM blog_categories c 
    LEFT JOIN blogs b ON c.category_id = b.category_id AND b.status = 'Published' 
    GROUP BY c.category_id 
    ORDER BY blog_count DESC 
    LIMIT 5
";
$categories_result = $conn->query($categories_query);
$popular_categories = $categories_result->fetch_all(MYSQLI_ASSOC);

// Get recent posts
$recent_query = "
    SELECT title, blog_id 
    FROM blogs 
    WHERE status = 'Published' 
    ORDER BY published_at DESC 
    LIMIT 5
";
$recent_result = $conn->query($recent_query);
$recent_posts = $recent_result->fetch_all(MYSQLI_ASSOC);

// Close statements
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orange Store - Blog</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Poppins:wght@300;400;500;600&family=Roboto+Mono:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./assets/css/index.css">
    <link rel="stylesheet" href="./assets/css/blog.css">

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
    <style>
        .article-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            margin-bottom: 2rem;
            border: none;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }

        .article-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
        }

        .article-meta {
            font-size: 0.9rem;
            color: #6c757d;
            margin-bottom: 0.75rem;
        }

        .category-badge {
            background: linear-gradient(135deg, #ff7e5f, #feb47b);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-weight: 500;
            font-size: 0.8rem;
        }

        .article-title {
            font-family: 'Montserrat', sans-serif;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 1rem;
            line-height: 1.4;
        }

        .article-excerpt {
            color: #5a6a7d;
            line-height: 1.7;
            margin-bottom: 1.5rem;
        }

        .continue-reading {
            color: #ff7e5f;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            transition: color 0.3s ease;
        }

        .continue-reading:hover {
            color: #e06b4c;
        }

        .article-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 1.5rem;
            padding-top: 1rem;
            border-top: 1px solid #e9ecef;
        }

        .author {
            color: #6c757d;
            font-size: 0.9rem;
        }

        .verified-badge {
            color: #28a745;
        }

        .associate {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.06);
        }

        .associate-title {
            font-family: 'Montserrat', sans-serif;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 1.5rem;
            border-bottom: 2px solid #ff7e5f;
            padding-bottom: 0.5rem;
        }

        .subscribe-form .form-control {
            border: 2px solid #e9ecef;
            border-radius: 8px;
            padding: 0.75rem 1rem;
            transition: border-color 0.3s ease;
        }

        .subscribe-form .form-control:focus {
            border-color: #ff7e5f;
            box-shadow: 0 0 0 0.2rem rgba(255, 126, 95, 0.25);
        }

        .subscribe-btn {
            background: linear-gradient(135deg, #ff7e5f, #feb47b);
            border: none;
            color: white;
            padding: 0.75rem 2rem;
            border-radius: 8px;
            font-weight: 600;
            width: 100%;
            transition: transform 0.3s ease;
        }

        .subscribe-btn:hover {
            transform: translateY(-2px);
            color: white;
        }

        .social-links {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
        }

        .social-links a {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background: #f8f9fa;
            border-radius: 50%;
            color: #6c757d;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .social-links a:hover {
            background: #ff7e5f;
            color: white;
            transform: translateY(-2px);
        }

        .list-group-item {
            border: none;
            padding: 0.75rem 0;
            color: #5a6a7d;
            transition: color 0.3s ease;
        }

        .list-group-item:hover {
            color: #ff7e5f;
            background: transparent;
        }

        .badge {
            font-weight: 500;
        }

        .pagination .page-link {
            color: #ff7e5f;
            border: 1px solid #dee2e6;
            padding: 0.5rem 1rem;
            margin: 0 0.25rem;
            border-radius: 8px;
        }

        .pagination .page-item.active .page-link {
            background: linear-gradient(135deg, #ff7e5f, #feb47b);
            border-color: #ff7e5f;
            color: white;
        }

        .pagination .page-link:hover {
            background-color: #f8f9fa;
            border-color: #dee2e6;
        }

        .article-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
    </style>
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
    <!-- Main Content -->
    <div class="main-content">
        <div class="container py-4">

            <div class="row">
                <!-- Main Content -->
                <div class="col-lg-8">
                    <?php if (count($blogs) > 0): ?>
                        <?php foreach ($blogs as $blog):
                            // Format date
                            $publish_date = date('d M Y', strtotime($blog['published_at']));
                            // Get excerpt or generate from content
                            $excerpt = !empty($blog['excerpt']) ? $blog['excerpt'] : substr(strip_tags($blog['content']), 0, 200) . '...';
                            // Get author name
                            $author_name = $blog['first_name'] . ' ' . $blog['last_name'];
                        ?>
                            <div class="article-card card">
                                <div class="card-body">
                                    <?php if (!empty($blog['featured_image'])): ?>
                                        <img src="./admin-dashboard/<?php echo htmlspecialchars($blog['featured_image']); ?>" alt="<?php echo htmlspecialchars($blog['title']); ?>" class="article-image">
                                    <?php endif; ?>

                                    <div class="article-meta">
                                        <span class="category-badge"><?php echo htmlspecialchars($blog['category_name']); ?></span> / <span><?php echo $publish_date; ?></span>
                                    </div>

                                    <h3 class="article-title"><?php echo htmlspecialchars($blog['title']); ?></h3>

                                    <p class="article-excerpt">
                                        <?php echo htmlspecialchars($excerpt); ?>
                                    </p>

                                    <a href="blog-details.php?id=<?php echo $blog['blog_id']; ?>" class="continue-reading">
                                        Continue Reading <i class="bi bi-arrow-right ms-2"></i>
                                    </a>

                                    <div class="article-footer">
                                        <div class="author">
                                            <i class="bi bi-person-circle me-2"></i> <?php echo htmlspecialchars($author_name); ?>
                                        </div>
                                        <div class="verified">
                                            <i class="bi bi-patch-check-fill verified-badge"></i> Verified
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="bi bi-newspaper" style="font-size: 4rem; color: #dee2e6;"></i>
                            <h3 class="mt-3">No Blog Posts Yet</h3>
                            <p class="text-muted">Check back later for new articles and updates.</p>
                        </div>
                    <?php endif; ?>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <nav aria-label="Article navigation">
                            <ul class="pagination justify-content-center mt-5">
                                <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>" tabindex="<?php echo $page <= 1 ? '-1' : ''; ?>">Previous</a>
                                </li>

                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>

                                <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>">Next</a>
                                </li>
                            </ul>
                        </nav>
                    <?php endif; ?>
                </div>

                <!-- Sidebar -->
                <div class="col-lg-4">
                    <div class="associate">
                        <h4 class="associate-title">Subscribe to Our Newsletter</h4>
                        <p class="mb-4">Get the latest tech insights and product reviews directly to your inbox.</p>
                        <form class="subscribe-form">
                            <div class="mb-3">
                                <input type="email" class="form-control" placeholder="Your email address" required>
                            </div>
                            <button type="submit" class="subscribe-btn">Subscribe Now</button>
                        </form>

                        <div class="social-links justify-content-center">
                            <a href="#"><i class="bi bi-facebook"></i></a>
                            <a href="#"><i class="bi bi-twitter"></i></a>
                            <a href="#"><i class="bi bi-instagram"></i></a>
                            <a href="#"><i class="bi bi-linkedin"></i></a>
                        </div>
                    </div>

                    <div class="associate">
                        <h4 class="associate-title">Popular Categories</h4>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($popular_categories as $category): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <?php echo htmlspecialchars($category['category_name']); ?>
                                    <span class="badge bg-primary rounded-pill"><?php echo $category['blog_count']; ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <div class="associate">
                        <h4 class="associate-title">Recent Posts</h4>
                        <div class="list-group list-group-flush">
                            <?php foreach ($recent_posts as $post): ?>
                                <a href="blog-details.php?id=<?php echo $post['blog_id']; ?>" class="list-group-item list-group-item-action">
                                    <?php echo htmlspecialchars($post['title']); ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <?php include './components/footer.php'; ?>

    <script>
        // Newsletter subscription form handling
        document.querySelector('.subscribe-form').addEventListener('submit', function(e) {
            e.preventDefault();
            const email = this.querySelector('input[type="email"]').value;

            if (email) {
                // Simulate subscription success
                alert('Thank you for subscribing to our newsletter!');
                this.reset();
            }
        });
    </script>
</body>

</html>