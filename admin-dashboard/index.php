<?php
session_start();
require_once 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin-signup.php");
    exit();
}

// Get admin details
$admin_id = $_SESSION['admin_id'];
$admin_query = "SELECT * FROM admins WHERE admin_id = ?";
$admin_stmt = $conn->prepare($admin_query);
$admin_stmt->bind_param("i", $admin_id);
$admin_stmt->execute();
$admin_result = $admin_stmt->get_result();
$admin = $admin_result->fetch_assoc();
$admin_stmt->close();

// Get statistics
$total_orders = $conn->query("SELECT COUNT(*) as count FROM orders")->fetch_assoc()['count'];
$total_revenue = $conn->query("SELECT COALESCE(SUM(total_amount), 0) as total 
                               FROM orders 
                               WHERE order_status LIKE '%Delivered%'")
    ->fetch_assoc()['total'];
$total_customers = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$total_products = $conn->query("SELECT COUNT(*) as count FROM products")->fetch_assoc()['count'];

// Get recent orders
$recent_orders_query = "
    SELECT o.*, u.first_name, u.last_name 
    FROM orders o 
    LEFT JOIN users u ON o.user_id = u.user_id 
    ORDER BY o.created_at DESC 
    LIMIT 5
";
$recent_orders = $conn->query($recent_orders_query)->fetch_all(MYSQLI_ASSOC);

// Get recent blogs
$recent_blogs_query = "
    SELECT b.*, a.first_name, a.last_name, bc.category_name
    FROM blogs b
    LEFT JOIN admins a ON b.author_id = a.admin_id
    LEFT JOIN blog_categories bc ON b.category_id = bc.category_id
    WHERE b.status = 'Published'
    ORDER BY b.published_at DESC 
    LIMIT 3
";
$recent_blogs = $conn->query($recent_blogs_query)->fetch_all(MYSQLI_ASSOC);

// Get top selling products
$top_products_query = "
    SELECT p.product_id, p.product_name, p.price, c.category_name,
           (SELECT SUM(quantity) FROM order_items oi WHERE oi.product_id = p.product_id) as total_sold,
           (SELECT images FROM products WHERE product_id = p.product_id) as images
    FROM products p
    LEFT JOIN sub_categories sc ON p.sub_category_id = sc.sub_category_id
    LEFT JOIN categories c ON sc.category_id = c.category_id
    WHERE (SELECT SUM(quantity) FROM order_items oi WHERE oi.product_id = p.product_id) > 0
    ORDER BY total_sold DESC 
    LIMIT 3
";
$top_products = $conn->query($top_products_query)->fetch_all(MYSQLI_ASSOC);

// Get revenue data for chart (last 6 months)
$revenue_data = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $revenue_query = "
    SELECT COALESCE(SUM(total_amount), 0) as revenue 
    FROM orders 
    WHERE DATE_FORMAT(created_at, '%Y-%m') = '$month' 
    AND order_status LIKE '%Delivered%'
";
    $revenue = $conn->query($revenue_query)->fetch_assoc()['revenue'];
    $revenue_data[] = [
        'month' => date('M Y', strtotime($month . '-01')),
        'revenue' => $revenue
    ];
}

// Get traffic sources data (dynamic from orders)
$traffic_sources_query = "
    SELECT 
        CASE 
            WHEN source IS NULL THEN 'Direct' 
            WHEN source = '' THEN 'Direct'
            ELSE source 
        END as source,
        COUNT(*) as count
    FROM orders 
    GROUP BY CASE 
        WHEN source IS NULL THEN 'Direct' 
        WHEN source = '' THEN 'Direct'
        ELSE source 
    END
    ORDER BY count DESC
    LIMIT 5
";

$traffic_sources_result = $conn->query($traffic_sources_query);
$traffic_sources = [];
$total_orders_for_traffic = 0;

// Calculate total for percentage calculation
while ($row = $traffic_sources_result->fetch_assoc()) {
    $total_orders_for_traffic += $row['count'];
}

// Reset pointer and create percentage data
$traffic_sources_result->data_seek(0);
while ($row = $traffic_sources_result->fetch_assoc()) {
    $percentage = round(($row['count'] / $total_orders_for_traffic) * 100);
    $traffic_sources[] = [
        'source' => $row['source'],
        'value' => $percentage
    ];
}

// If no traffic sources data, use default
if (empty($traffic_sources)) {
    $traffic_sources = [
        ['source' => 'Direct', 'value' => 45],
        ['source' => 'Organic Search', 'value' => 25],
        ['source' => 'Social Media', 'value' => 15],
        ['source' => 'Referral', 'value' => 10],
        ['source' => 'Email', 'value' => 5]
    ];
}
?>

<?php include './components/header.php'; ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orange Mall - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="./assets/css/index.css">
  <link rel="icon" type="image/x-icon" href="../favicon/favicon.ico">
  
  

  <meta name="theme-color" content="#ffffff">
    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #6f42c1;
            --success-color: #1cc88a;
            --warning-color: #f6c23e;
            --danger-color: #e74a3b;
            --light-bg: #f8f9fc;
        }

        body {
            background-color: var(--light-bg);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .dashboard-card {
            border: none;
            border-radius: 0.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.1);
            margin-bottom: 1.5rem;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .dashboard-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 2rem 0 rgba(58, 59, 69, 0.2);
        }

        .stat-card {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border-radius: 0.5rem;
            padding: 1.5rem;
            height: 100%;
        }

        .stat-card i {
            font-size: 2rem;
            margin-bottom: 1rem;
            opacity: 0.9;
        }

        .stat-card h2 {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .stat-card p {
            margin-bottom: 0;
            opacity: 0.9;
        }

        .card-header {
            background-color: white;
            border-bottom: 1px solid #e3e6f0;
            font-weight: 700;
            padding: 1rem 1.5rem;
        }

        .table th {
            border-top: none;
            font-weight: 700;
            color: #5a5c69;
        }

        .badge-success {
            background-color: var(--success-color);
        }

        .badge-warning {
            background-color: var(--warning-color);
        }

        .badge-danger {
            background-color: var(--danger-color);
        }

        .activity-item {
            border-left: 3px solid var(--primary-color);
            padding: 1rem;
            margin-bottom: 0.5rem;
            background: white;
            border-radius: 0.25rem;
        }

        .activity-item.success {
            border-left-color: var(--success-color);
        }

        .activity-item.warning {
            border-left-color: var(--warning-color);
        }

        .activity-item.danger {
            border-left-color: var(--danger-color);
        }

        .product-img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 0.25rem;
        }

        .chart-container {
            position: relative;
            height: 300px;
        }

        @media (max-width: 768px) {
            .stat-card h2 {
                font-size: 1.5rem;
            }

            .stat-card i {
                font-size: 1.5rem;
            }

            .chart-container {
                height: 250px;
            }

            .table-responsive {
                font-size: 0.875rem;
            }
        }

        @media (max-width: 576px) {
            .stat-card {
                padding: 1rem;
            }

            .stat-card h2 {
                font-size: 1.3rem;
            }

            .card-header {
                padding: 0.75rem 1rem;
            }

            .activity-item {
                padding: 0.75rem;
            }
        }

        .naira-symbol:before {
            content: "₦";
            margin-right: 2px;
        }
    </style>
</head>

<body>



    <!-- Content -->
    <div id="content">
        <div class="container-fluid">
            <!-- Page Heading -->
            <div class="d-sm-flex align-items-center justify-content-between mb-4">
                <h1 class="h3 mb-0 text-gray-800">Dashboard</h1>
                <a href="#" class="d-none d-sm-inline-block btn btn-sm btn-primary shadow-sm">
                    <i class="bi bi-download text-white-50 me-1"></i> Generate Report
                </a>
            </div>

            <!-- Stats Row -->
            <div class="row">
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="stat-card">
                        <i class="bi bi-cart"></i>
                        <h2><?php echo number_format($total_orders); ?></h2>
                        <p>Total Orders</p>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="stat-card">
                        <i class="bi bi-currency-exchange"></i>
                        <h2><span class="naira-symbol"></span><?php echo number_format($total_revenue, 2); ?></h2>
                        <p>Total Revenue</p>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="stat-card">
                        <i class="bi bi-people"></i>
                        <h2><?php echo number_format($total_customers); ?></h2>
                        <p>Total Customers</p>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="stat-card">
                        <i class="bi bi-box-seam"></i>
                        <h2><?php echo number_format($total_products); ?></h2>
                        <p>Products</p>
                    </div>
                </div>
            </div>

            <!-- Charts and Tables Row -->
            <div class="row">
                <!-- Area Chart -->
                <div class="col-xl-8 col-lg-7">
                    <div class="card dashboard-card mb-4">
                        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                            <h6 class="m-0 font-weight-bold text-primary">Revenue Overview (Last 6 Months)</h6>
                        </div>
                        <div class="card-body">
                            <div class="chart-container">
                                <canvas id="revenueChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pie Chart -->
                <div class="col-xl-4 col-lg-5">
                    <div class="card dashboard-card mb-4">
                        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                            <h6 class="m-0 font-weight-bold text-primary">Traffic Sources</h6>
                        </div>
                        <div class="card-body">
                            <div class="chart-container">
                                <canvas id="trafficChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- DataTables Row -->
            <div class="row">
                <div class="col-12">
                    <div class="card dashboard-card mb-4">
                        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                            <h6 class="m-0 font-weight-bold text-primary">Recent Orders</h6>
                            <a href="orders.php" class="btn btn-sm btn-primary">View All</a>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Order ID</th>
                                            <th>Customer</th>
                                            <th>Date</th>
                                            <th>Amount</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_orders as $order):
                                            $order_date = date('M j, Y', strtotime($order['created_at']));
                                            $status_class = '';
                                            if ($order['order_status'] === 'Delivered') {
                                                $status_class = 'badge-success';
                                            } elseif ($order['order_status'] === 'Pending') {
                                                $status_class = 'badge-warning';
                                            } else {
                                                $status_class = 'badge-danger';
                                            }
                                        ?>
                                            <tr>
                                                <td>#ORD-<?php echo $order['order_id']; ?></td>
                                                <td><?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></td>
                                                <td><?php echo $order_date; ?></td>
                                                <td><span class="naira-symbol"></span><?php echo number_format($order['total_amount'], 2); ?></td>
                                                <td><span class="badge <?php echo $status_class; ?>"><?php echo $order['order_status']; ?></span></td>
                                                <td>
                                                    <a href="order-details.php?id=<?php echo $order['order_id']; ?>" class="btn btn-sm btn-outline-primary">View</a>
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

            <!-- Recent Blogs and Top Products -->
            <div class="row">
                <div class="col-lg-6 mb-4">
                    <div class="card dashboard-card">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">Recent Blog Posts</h6>
                        </div>
                        <div class="card-body">
                            <?php foreach ($recent_blogs as $blog):
                                $time_ago = time_elapsed_string($blog['published_at']);
                            ?>
                                <div class="activity-item">
                                    <div class="d-flex">
                                        <div class="me-3">
                                            <i class="bi bi-file-post fs-4 text-primary"></i>
                                        </div>
                                        <div class="flex-grow-1">
                                            <h6 class="mb-1"><?php echo htmlspecialchars($blog['title']); ?></h6>
                                            <p class="mb-0 text-muted">Category: <?php echo htmlspecialchars($blog['category_name']); ?></p>
                                            <p class="mb-0">By: <?php echo htmlspecialchars($blog['first_name'] . ' ' . $blog['last_name']); ?></p>
                                            <small class="text-muted"><?php echo $time_ago; ?></small>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6 mb-4">
                    <div class="card dashboard-card">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">Top Selling Products</h6>
                        </div>
                        <div class="card-body">
                            <?php foreach ($top_products as $product):
                                $images = json_decode($product['images'], true);
                                $first_image = !empty($images) ? $images[0] : 'https://via.placeholder.com/60';
                            ?>
                                <div class="d-flex align-items-center p-3">
                                    <img src="<?php echo htmlspecialchars($first_image); ?>" class="product-img me-3" alt="Product">
                                    <div class="flex-grow-1">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($product['product_name']); ?></h6>
                                        <p class="mb-0 text-muted"><?php echo htmlspecialchars($product['category_name']); ?></p>
                                    </div>
                                    <div class="flex-shrink-0 text-end">
                                        <h6 class="mb-0 text-primary"><span class="naira-symbol"></span><?php echo number_format($product['price'], 2); ?></h6>
                                        <small class="text-muted"><?php echo number_format($product['total_sold']); ?> sold</small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Revenue Chart
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        const revenueChart = new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_column($revenue_data, 'month')); ?>,
                datasets: [{
                    label: 'Revenue (₦)',
                    data: <?php echo json_encode(array_column($revenue_data, 'revenue')); ?>,
                    borderColor: '#4e73df',
                    backgroundColor: 'rgba(78, 115, 223, 0.05)',
                    pointBackgroundColor: '#4e73df',
                    pointBorderColor: '#4e73df',
                    pointHoverBackgroundColor: '#fff',
                    pointHoverBorderColor: '#4e73df',
                    fill: true,
                    tension: 0.3
                }]
            },
            options: {
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '₦' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });

        // Traffic Sources Chart
        const trafficCtx = document.getElementById('trafficChart').getContext('2d');
        const trafficChart = new Chart(trafficCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode(array_column($traffic_sources, 'source')); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_column($traffic_sources, 'value')); ?>,
                    backgroundColor: [
                        '#4e73df', '#1cc88a', '#36b9cc', '#f6c23e', '#e74a3b'
                    ],
                    hoverBackgroundColor: [
                        '#2e59d9', '#17a673', '#2c9faf', '#dda20a', '#be2617'
                    ],
                    hoverBorderColor: "rgba(234, 236, 244, 1)",
                }]
            },
            options: {
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right',
                        labels: {
                            usePointStyle: true
                        }
                    }
                },
                cutout: '70%'
            }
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

</body>

</html>

<?php
// Function to display time ago
function time_elapsed_string($datetime, $full = false)
{
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    // Calculate weeks manually
    $weeks = floor($diff->d / 7);
    $days = $diff->d % 7;

    // Map of time units
    $string = array(
        'y' => 'year',
        'm' => 'month',
        'w' => 'week',
        'd' => 'day',
        'h' => 'hour',
        'i' => 'minute',
        's' => 'second',
    );

    // Use a separate array for the values
    $diff_array = [
        'y' => $diff->y,
        'm' => $diff->m,
        'w' => $weeks,
        'd' => $days,
        'h' => $diff->h,
        'i' => $diff->i,
        's' => $diff->s,
    ];

    foreach ($diff_array as $k => $v) {
        if ($v) {
            $string[$k] = $v . ' ' . $string[$k] . ($v > 1 ? 's' : '');
        } else {
            unset($string[$k]);
        }
    }

    if (!$full) $string = array_slice($string, 0, 1);

    return $string ? implode(', ', $string) . ' ago' : 'just now';
}

?>