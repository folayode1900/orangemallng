<?php
require_once './config.php';
session_start();

// Get blog ID from URL
$blog_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$blog_id) {
    header("Location: blog.php");
    exit();
}

// Get blog details
$blog_query = "
    SELECT b.*, c.category_name, a.first_name, a.last_name 
    FROM blogs b 
    LEFT JOIN blog_categories c ON b.category_id = c.category_id 
    LEFT JOIN admins a ON b.author_id = a.admin_id 
    WHERE b.blog_id = ? AND b.status = 'Published'
";

$stmt = $conn->prepare($blog_query);
$stmt->bind_param("i", $blog_id);
$stmt->execute();
$blog_result = $stmt->get_result();

if ($blog_result->num_rows === 0) {
    header("Location: blog.php");
    exit();
}

$blog = $blog_result->fetch_assoc();
$stmt->close();

// Get blog tags
$tags_query = "
    SELECT t.tag_name 
    FROM blog_tags t 
    INNER JOIN blog_blog_tags bt ON t.tag_id = bt.tag_id 
    WHERE bt.blog_id = ?
";
$tags_stmt = $conn->prepare($tags_query);
$tags_stmt->bind_param("i", $blog_id);
$tags_stmt->execute();
$tags_result = $tags_stmt->get_result();
$tags = $tags_result->fetch_all(MYSQLI_ASSOC);
$tags_stmt->close();

// Get approved comments for this blog (limit to 2 for display)
$comments_query = "
    SELECT c.*, u.first_name, u.last_name 
    FROM blog_comments c 
    LEFT JOIN users u ON c.user_id = u.user_id 
    WHERE c.blog_id = ? AND c.status = 'Approved' 
    ORDER BY c.created_at DESC 
    LIMIT 2
";
$comments_stmt = $conn->prepare($comments_query);
$comments_stmt->bind_param("i", $blog_id);
$comments_stmt->execute();
$comments_result = $comments_stmt->get_result();
$comments = $comments_result->fetch_all(MYSQLI_ASSOC);
$comments_stmt->close();

// Get total comment count
$comment_count_query = "
    SELECT COUNT(*) as total 
    FROM blog_comments 
    WHERE blog_id = ? AND status = 'Approved'
";
$count_stmt = $conn->prepare($comment_count_query);
$count_stmt->bind_param("i", $blog_id);
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$comment_count = $count_result->fetch_assoc()['total'];
$count_stmt->close();

// Get related articles (same category, excluding current blog)
$related_query = "
    SELECT blog_id, title, published_at 
    FROM blogs 
    WHERE category_id = ? AND blog_id != ? AND status = 'Published' 
    ORDER BY published_at DESC 
    LIMIT 4
";
$related_stmt = $conn->prepare($related_query);
$related_stmt->bind_param("ii", $blog['category_id'], $blog_id);
$related_stmt->execute();
$related_result = $related_stmt->get_result();
$related_articles = $related_result->fetch_all(MYSQLI_ASSOC);
$related_stmt->close();

// Get popular categories
$categories_query = "
    SELECT c.category_name, COUNT(b.blog_id) as blog_count 
    FROM blog_categories c 
    LEFT JOIN blogs b ON c.category_id = b.category_id AND b.status = 'Published' 
    GROUP BY c.category_id 
    ORDER BY blog_count DESC 
    LIMIT 4
";
$categories_result = $conn->query($categories_query);
$popular_categories = $categories_result->fetch_all(MYSQLI_ASSOC);

// Handle comment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_comment'])) {

    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        // Redirect to signup/login page
        header("Location: sign-up.php?redirect=blog-details.php?id=$blog_id");
        exit();
    }

    $user_id = $_SESSION['user_id'];
    $comment_text = trim($_POST['comment_text']);

    if (!empty($comment_text)) {
        // Insert comment
        $insert_comment = "
            INSERT INTO blog_comments (blog_id, user_id, comment_text, status, created_at) 
            VALUES (?, ?, ?, 'Approved', NOW())
        ";
        $comment_stmt = $conn->prepare($insert_comment);
        $comment_stmt->bind_param("iis", $blog_id, $user_id, $comment_text);

        if ($comment_stmt->execute()) {
            $success_message = "Thank you for your comment";
        } else {
            $error_message = "Error submitting comment. Please try again.";
        }
        $comment_stmt->close();

        // Refresh page to show new comment if approved
        header("Location: blog-details.php?id=$blog_id&success=1");
        exit();
    } else {
        $error_message = "Please enter a comment.";
    }
}

// Format dates
$publish_date = date('d M Y', strtotime($blog['published_at']));
$read_time = estimate_read_time($blog['content']);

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
    <title><?php echo htmlspecialchars($blog['title']); ?> - Orange Store</title>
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
        <div class="container">

            <!-- Success/Error Messages -->
            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show mt-3" role="alert">
                    Thank you for your comment!
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger alert-dismissible fade show mt-3" role="alert">
                    <?php echo $error_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="article-hero text-center"
                style="background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)), url('./admin-dashboard/<?php echo htmlspecialchars($blog['featured_image']); ?>')">
                <div class="container">
                    <div class="article-meta text-light">
                        <span class="category-badge"><?php echo htmlspecialchars($blog['category_name']); ?></span> /
                        <span><?php echo $publish_date; ?></span> /
                        <span><?php echo $read_time; ?> min read</span>
                    </div>
                    <h1 class="article-title display-4"><?php echo htmlspecialchars($blog['title']); ?></h1>
                    <div class="d-flex justify-content-center align-items-center text-light">
                        <div class="d-flex align-items-center">
                            <img src="./assets/images/profile-pic.jpg" alt="Author" class="author-img">
                            <div>
                                <h5 class="mb-0"><?php echo htmlspecialchars($blog['first_name'] . ' ' . $blog['last_name']); ?></h5>
                                <span>Tech Specialist</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Main Content -->
                <div class="col-lg-8">
                    <div class="article-content">
                        <?php echo $blog['content']; ?>

                        <div class="social-share mt-5">
                            <span class="me-2">Share this article:</span>
                            <a href="#"><i class="bi bi-facebook"></i></a>
                            <a href="#"><i class="bi bi-twitter"></i></a>
                            <a href="#"><i class="bi bi-linkedin"></i></a>
                            <a href="#"><i class="bi bi-link-45deg"></i></a>
                        </div>

                        <div class="article-tags mt-3">
                            <span class="me-2">Tags:</span>
                            <?php foreach ($tags as $tag): ?>
                                <a href="#" class="tag">#<?php echo htmlspecialchars($tag['tag_name']); ?></a>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="author-card">
                        <div class="d-flex author-info">
                            <img src="./assets/images/profile-pic.jpg" alt="Author" class="author-img">
                            <div>
                                <h3>About the Author</h3>
                                <p><?php echo htmlspecialchars($blog['first_name'] . ' ' . $blog['last_name'] . ' is a passionate tech specialist with over 10 years of experience in the industry. As a developer, he focuses on building innovative solutions that drive business growth. When he"s not coding, John enjoys exploring new technologies and sharing his insights with others through blogs and tutorials. '); ?></p>
                                <div class="d-flex">
                                    <a href="#" class="btn btn-outline-primary me-2">View Profile</a>
                                    <a href="#" class="btn btn-primary">More Articles</a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="comment-section">
                        <h3 class="mb-4">Comments (<?php echo $comment_count; ?>)</h3>

                        <?php if (count($comments) > 0): ?>
                            <?php foreach ($comments as $comment):
                                $comment_date = date('M j, Y', strtotime($comment['created_at']));
                            ?>
                                <div class="comment">
                                    <div class="d-flex">
                                        <img src="./assets/images/profile-pic.jpg" alt="User" class="comment-img">
                                        <div>
                                            <h5><?php echo htmlspecialchars($comment['first_name'] . ' ' . $comment['last_name']); ?>
                                                <small class="text-muted">· <?php echo $comment_date; ?></small>
                                            </h5>
                                            <p><?php echo htmlspecialchars($comment['comment_text']); ?></p>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted">No comments yet. Be the first to comment!</p>
                        <?php endif; ?>

                        <?php if ($comment_count > 2): ?>
                            <div class="text-center mt-4">
                                <button type="button" class="btn btn-view-all" data-bs-toggle="modal" data-bs-target="#commentsModal">
                                    View All Comments
                                </button>
                            </div>
                        <?php endif; ?>

                        <h4 class="mt-5 mb-4">Leave a Comment</h4>
                        <form method="POST">
                            <div class="mb-3">
                                <label for="commentName" class="form-label">Name *</label>
                                <input type="text" class="form-control" id="commentName" name="name" required>
                            </div>
                            <div class="mb-3">
                                <label for="commentEmail" class="form-label">Email *</label>
                                <input type="email" class="form-control" id="commentEmail" name="email" required>
                            </div>
                            <div class="mb-3">
                                <label for="commentText" class="form-label">Comment *</label>
                                <textarea class="form-control" id="commentText" name="comment_text" rows="4" required></textarea>
                            </div>
                            <button type="submit" name="submit_comment" class="btn btn-primary">Post Comment</button>
                        </form>
                    </div>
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
                            <button type="submit" class="btn btn-primary w-100">Subscribe Now</button>
                        </form>
                    </div>

                    <div class="associate">
                        <h4 class="associate-title">Related Articles</h4>
                        <?php if (count($related_articles) > 0): ?>
                            <?php foreach ($related_articles as $article):
                                $article_date = date('d M Y', strtotime($article['published_at']));
                            ?>
                                <div class="related-article">
                                    <h5><a href="blog-details.php?id=<?php echo $article['blog_id']; ?>" class="text-dark"><?php echo htmlspecialchars($article['title']); ?></a></h5>
                                    <div class="article-meta">
                                        <span><?php echo $article_date; ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted">No related articles found.</p>
                        <?php endif; ?>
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
                        <h4 class="associate-title">Advertisement</h4>

                        <?php if (!empty($ads)): ?>
                            <?php foreach ($ads as $ad): ?>
                                <div class="bg-light rounded text-center p-4 mb-3">
                                    <!-- If image exists -->
                                    <?php if (!empty($ad['image_url'])): ?>
                                        <img src="<?php echo htmlspecialchars($ad['image_url']); ?>"
                                            alt="<?php echo htmlspecialchars($ad['ad_title']); ?>"
                                            class="img-fluid mb-2 rounded">
                                    <?php endif; ?>

                                    <p class="mb-2"><?php echo htmlspecialchars($ad['ad_title']); ?></p>
                                    <h5><?php echo htmlspecialchars($ad['ad_description']); ?></h5>

                                    <?php if (!empty($ad['link'])): ?>
                                        <a href="<?php echo htmlspecialchars($ad['link']); ?>"
                                            class="btn btn-sm btn-primary" target="_blank">
                                            Shop Now
                                        </a>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="bg-light rounded text-center p-4">
                                <p class="mb-2">No active ads right now</p>
                            </div>
                        <?php endif; ?>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <!-- Comments Modal -->
    <div class="modal fade" id="commentsModal" tabindex="-1" aria-labelledby="commentsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="commentsModalLabel">All Comments (<?php echo $comment_count; ?>)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <?php
                    // Get all approved comments for the modal
                    $all_comments_query = "
                        SELECT c.*, u.first_name, u.last_name 
                        FROM blog_comments c 
                        LEFT JOIN users u ON c.user_id = u.user_id 
                        WHERE c.blog_id = ? AND c.status = 'Approved' 
                        ORDER BY c.created_at DESC
                    ";
                    $all_comments_stmt = $conn->prepare($all_comments_query);
                    $all_comments_stmt->bind_param("i", $blog_id);
                    $all_comments_stmt->execute();
                    $all_comments_result = $all_comments_stmt->get_result();
                    $all_comments = $all_comments_result->fetch_all(MYSQLI_ASSOC);
                    $all_comments_stmt->close();
                    ?>

                    <?php if (count($all_comments) > 0): ?>
                        <?php foreach ($all_comments as $comment):
                            $comment_date = date('M j, Y', strtotime($comment['created_at']));
                        ?>
                            <div class="comment">
                                <div class="d-flex">
                                    <img src="./assets/images/profile-pic.jpg" alt="User" class="comment-img">
                                    <div>
                                        <h5><?php echo htmlspecialchars($comment['first_name'] . ' ' . $comment['last_name']); ?>
                                            <small class="text-muted">· <?php echo $comment_date; ?></small>
                                        </h5>
                                        <p><?php echo htmlspecialchars($comment['comment_text']); ?></p>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted">No comments yet.</p>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <?php include './components/footer.php'; ?>

</body>

</html>

<?php
// Function to estimate read time
function estimate_read_time($content)
{
    $word_count = str_word_count(strip_tags($content));
    $words_per_minute = 200;
    $minutes = ceil($word_count / $words_per_minute);
    return max(1, $minutes); // Minimum 1 minute
}
?>