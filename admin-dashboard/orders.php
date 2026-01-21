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

// Initialize variables
$statusFilter = isset($_GET['status']) ? $_GET['status'] : '';
$dateFilter = isset($_GET['date_range']) ? $_GET['date_range'] : '';
$customerFilter = isset($_GET['customer']) ? $_GET['customer'] : '';
$searchQuery = isset($_GET['search']) ? $_GET['search'] : '';

// Pagination settings
$rowsPerPage = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $rowsPerPage;

// Base query for filtering (without ORDER BY or LIMIT)
$baseQuery = "FROM orders o 
              JOIN users u ON o.user_id = u.user_id 
              LEFT JOIN payments p ON o.order_id = p.order_id 
              WHERE 1=1";

// Apply filters
if (!empty($statusFilter)) {
    $baseQuery .= " AND o.order_status LIKE '%" . $conn->real_escape_string($statusFilter) . "%'";
}

if (!empty($customerFilter)) {
    $baseQuery .= " AND o.user_id = " . (int)$customerFilter;
}

if (!empty($searchQuery)) {
    $baseQuery .= " AND (o.order_id LIKE '%" . $conn->real_escape_string($searchQuery) . "%' 
                    OR CONCAT(u.first_name, ' ', u.last_name) LIKE '%" . $conn->real_escape_string($searchQuery) . "%')";
}

if (!empty($dateFilter)) {
    $today = date('Y-m-d');
    switch ($dateFilter) {
        case 'today':
            $baseQuery .= " AND DATE(o.created_at) = '$today'";
            break;
        case 'week':
            $baseQuery .= " AND YEARWEEK(o.created_at) = YEARWEEK('$today')";
            break;
        case 'month':
            $baseQuery .= " AND MONTH(o.created_at) = MONTH('$today') AND YEAR(o.created_at) = YEAR('$today')";
            break;
        case 'quarter':
            $quarter = ceil(date('n') / 3);
            $baseQuery .= " AND QUARTER(o.created_at) = $quarter AND YEAR(o.created_at) = YEAR('$today')";
            break;
        case 'year':
            $baseQuery .= " AND YEAR(o.created_at) = YEAR('$today')";
            break;
    }
}

// Count query
$countQuery = "SELECT COUNT(*) as total " . $baseQuery;
$countResult = $conn->query($countQuery);
$totalRows = $countResult->fetch_assoc()['total'];
$totalPages = ceil($totalRows / $rowsPerPage);

// Main query
$query = "SELECT o.*, u.first_name, u.last_name, p.payment_status 
          " . $baseQuery . " 
          ORDER BY o.created_at DESC 
          LIMIT $offset, $rowsPerPage";
$result = $conn->query($query);
$orders = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

// Get stats for cards - count orders with each status
$statsQuery = "SELECT 
    COUNT(CASE WHEN order_status LIKE '%Pending%' THEN 1 END) as pending,
    COUNT(CASE WHEN order_status LIKE '%Processing%' THEN 1 END) as processing,
    COUNT(CASE WHEN order_status LIKE '%Shipped%' THEN 1 END) as shipped,
    COUNT(CASE WHEN order_status LIKE '%Delivered%' THEN 1 END) as delivered,
    COUNT(CASE WHEN order_status LIKE '%Paid%' THEN 1 END) as paid
    FROM orders";
$statsResult = $conn->query($statsQuery);
$stats = $statsResult->fetch_assoc();

// Get customers for filter dropdown
$customersQuery = "SELECT user_id, first_name, last_name FROM users ORDER BY first_name, last_name";
$customersResult = $conn->query($customersQuery);

// Handle status update action
if (isset($_POST['update_status'])) {
    $orderId = (int)$_POST['order_id'];

    // Check if any statuses are selected
    $newStatus = [];
    if (isset($_POST['order_status']) && is_array($_POST['order_status'])) {
        $newStatus = $_POST['order_status'];
    }

    // Join selected statuses with commas, or set to empty string if none
    $newStatusStr = !empty($newStatus) ? implode(',', $newStatus) : '';

    $updateQuery = "UPDATE orders SET order_status = '" . $conn->real_escape_string($newStatusStr) . "' 
                    WHERE order_id = $orderId";

    if ($conn->query($updateQuery)) {
        header("Location: orders.php?updated=1&page=$page"
            . (!empty($statusFilter) ? "&status=$statusFilter" : "")
            . (!empty($dateFilter) ? "&date_range=$dateFilter" : "")
            . (!empty($customerFilter) ? "&customer=$customerFilter" : "")
            . (!empty($searchQuery) ? "&search=$searchQuery" : ""));
        exit();
    } else {
        $error = "Error updating order status: " . $conn->error;
    }
}

// Handle delete action
if (isset($_GET['delete_id'])) {
    $deleteId = (int)$_GET['delete_id'];
    $deleteQuery = "DELETE FROM orders WHERE order_id = $deleteId";
    if ($conn->query($deleteQuery)) {
        header("Location: orders.php?deleted=1&page=$page" . (!empty($statusFilter) ? "&status=$statusFilter" : "") .
            (!empty($dateFilter) ? "&date_range=$dateFilter" : "") .
            (!empty($customerFilter) ? "&customer=$customerFilter" : "") .
            (!empty($searchQuery) ? "&search=$searchQuery" : ""));
        exit();
    } else {
        $error = "Error deleting order: " . $conn->error;
    }
}

// Handle export action
if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=orders_export.csv');

    $output = fopen('php://output', 'w');
    fputcsv($output, array('Order ID', 'Customer', 'Date', 'Amount', 'Status', 'Payment'));

    $exportQuery = "SELECT o.order_id, CONCAT(u.first_name, ' ', u.last_name) as customer, 
                    o.created_at, o.total_amount, o.order_status, p.payment_status
                    FROM orders o 
                    JOIN users u ON o.user_id = u.user_id 
                    LEFT JOIN payments p ON o.order_id = p.order_id 
                    ORDER BY o.created_at DESC";
    $exportResult = $conn->query($exportQuery);

    while ($row = $exportResult->fetch_assoc()) {
        fputcsv($output, array(
            '#' . $row['order_id'],
            $row['customer'],
            date('d M Y', strtotime($row['created_at'])),
            '$' . number_format($row['total_amount'], 2),
            $row['order_status'],
            $row['payment_status']
        ));
    }

    fclose($output);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orange Mall - Orders Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="./assets/css/index.css">
  <link rel="icon" type="image/x-icon" href="../favicon/favicon.ico">

    <style>
        :root {
            --primary: #fd7e14;
            --primary-dark: #e76a00;
            --secondary: #6c757d;
            --light: #f8f9fa;
            --dark: #343a40;
            --success: #198754;
            --warning: #ffc107;
            --danger: #dc3545;
        }

        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
        }

        .card-header {
            background: white;
            border-bottom: 1px solid #eee;
            font-weight: 600;
            padding: 15px 20px;
        }

        .status-badge {
            padding: 0.35em 0.65em;
            font-size: 0.75em;
            font-weight: 600;
            border-radius: 6px;
            margin-right: 3px;
        }

        .order-row {
            transition: all 0.2s;
            border-left: 4px solid transparent;
        }

        .order-row:hover {
            background-color: #f8f9fa;
            border-left-color: var(--primary);
        }

        .order-row.pending {
            border-left-color: var(--warning);
        }

        .order-row.processing {
            border-left-color: var(--primary);
        }

        .order-row.shipped {
            border-left-color: var(--secondary);
        }

        .order-row.delivered {
            border-left-color: var(--success);
        }

        .order-row.cancelled {
            border-left-color: var(--danger);
        }

        .filter-section {
            background: white;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.05);
        }

        .stats-card {
            text-align: center;
            padding: 20px;
            border-radius: 10px;
            color: white;
        }

        .stats-card i {
            font-size: 2rem;
            margin-bottom: 10px;
        }

        .stats-card h3 {
            font-size: 1.8rem;
            margin: 10px 0;
        }

        .stats-card.pending {
            background: linear-gradient(45deg, var(--warning), #ffb347);
        }

        .stats-card.processing {
            background: linear-gradient(45deg, var(--primary), #ff9a3d);
        }

        .stats-card.shipped {
            background: linear-gradient(45deg, var(--secondary), #8595a6);
        }

        .stats-card.delivered {
            background: linear-gradient(45deg, var(--success), #20c997);
        }

        .stats-card.paid {
            background: linear-gradient(45deg, #6f42c1, #a370f7);
        }

        .btn-primary {
            background-color: var(--primary);
            border-color: var(--primary);
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
            border-color: var(--primary-dark);
        }

        .table th {
            font-weight: 600;
            color: var(--dark);
            border-top: none;
        }

        .action-btn {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }

        .pagination .page-item.active .page-link {
            background-color: var(--primary);
            border-color: var(--primary);
        }

        .page-link {
            color: var(--dark);
        }

        .page-link:hover {
            color: var(--primary-dark);
        }

        .status-select {
            width: 200px;
            height: 32px;
            font-size: 0.875rem;
        }

        @media (max-width: 992px) {
            .sidebar {
                width: 80px;
                text-align: center;
            }

            .sidebar .nav-link span {
                display: none;
            }

            .sidebar .nav-link i {
                margin-right: 0;
                font-size: 1.2rem;
            }

            .main-content,
            .navbar {
                margin-left: 80px;
                width: calc(100% - 80px);
            }
        }
    </style>
</head>

<body>

    <?php include './components/header.php'; ?>

    <!-- Content -->
    <div id="content">
        <div class="container-fluid">
            <?php if (isset($_GET['deleted'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    Order deleted successfully!
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['updated'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    Order status updated successfully!
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="h4 mb-0">Orders Management</h2>
                <div>
                    <button class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> New Order
                    </button>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="row mb-4">
                <div class="col-md-2 col-sm-4 mb-3">
                    <div class="stats-card pending">
                        <i class="bi bi-clock-history"></i>
                        <h3><?php echo $stats['pending'] ?? 0; ?></h3>
                        <p>Pending</p>
                    </div>
                </div>
                <div class="col-md-2 col-sm-4 mb-3">
                    <div class="stats-card processing">
                        <i class="bi bi-gear"></i>
                        <h3><?php echo $stats['processing'] ?? 0; ?></h3>
                        <p>Processing</p>
                    </div>
                </div>
                <div class="col-md-2 col-sm-4 mb-3">
                    <div class="stats-card shipped">
                        <i class="bi bi-truck"></i>
                        <h3><?php echo $stats['shipped'] ?? 0; ?></h3>
                        <p>Shipped</p>
                    </div>
                </div>
                <div class="col-md-2 col-sm-4 mb-3">
                    <div class="stats-card delivered">
                        <i class="bi bi-check-circle"></i>
                        <h3><?php echo $stats['delivered'] ?? 0; ?></h3>
                        <p>Delivered</p>
                    </div>
                </div>
                <div class="col-md-2 col-sm-4 mb-3">
                    <div class="stats-card paid">
                        <i>₦</i>
                        <h3><?php echo $stats['paid'] ?? 0; ?></h3>
                        <p>Paid</p>
                    </div>
                </div>
                <div class="col-md-2 col-sm-4 mb-3">
                    <div class="stats-card" style="background: linear-gradient(45deg, #6c757d, #a0aec0);">
                        <i class="bi bi-cart"></i>
                        <h3><?php echo $totalRows; ?></h3>
                        <p>Total Orders</p>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="filter-section">
                <form method="GET" action="">
                    <input type="hidden" name="page" value="1">
                    <div class="row">
                        <div class="col-md-3 mb-2">
                            <label class="form-label">Order Status</label>
                            <select class="form-select" name="status">
                                <option value="">All Statuses</option>
                                <option value="Pending" <?php echo $statusFilter == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="Processing" <?php echo $statusFilter == 'Processing' ? 'selected' : ''; ?>>Processing</option>
                                <option value="Shipped" <?php echo $statusFilter == 'Shipped' ? 'selected' : ''; ?>>Shipped</option>
                                <option value="Delivered" <?php echo $statusFilter == 'Delivered' ? 'selected' : ''; ?>>Delivered</option>
                                <option value="Cancelled" <?php echo $statusFilter == 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                <option value="Paid" <?php echo $statusFilter == 'Paid' ? 'selected' : ''; ?>>Paid</option>
                            </select>
                        </div>
                        <div class="col-md-3 mb-2">
                            <label class="form-label">Date Range</label>
                            <select class="form-select" name="date_range">
                                <option value="">All Time</option>
                                <option value="today" <?php echo $dateFilter == 'today' ? 'selected' : ''; ?>>Today</option>
                                <option value="week" <?php echo $dateFilter == 'week' ? 'selected' : ''; ?>>This Week</option>
                                <option value="month" <?php echo $dateFilter == 'month' ? 'selected' : ''; ?>>This Month</option>
                                <option value="quarter" <?php echo $dateFilter == 'quarter' ? 'selected' : ''; ?>>This Quarter</option>
                                <option value="year" <?php echo $dateFilter == 'year' ? 'selected' : ''; ?>>This Year</option>
                            </select>
                        </div>
                        <div class="col-md-3 mb-2">
                            <label class="form-label">Customer</label>
                            <select class="form-select" name="customer">
                                <option value="">All Customers</option>
                                <?php
                                // Reset pointer for customers result
                                $customersResult->data_seek(0);
                                while ($customer = $customersResult->fetch_assoc()): ?>
                                    <option value="<?php echo $customer['user_id']; ?>"
                                        <?php echo $customerFilter == $customer['user_id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-2">
                            <label class="form-label">Search</label>
                            <div class="input-group">
                                <input type="text" class="form-control" name="search" placeholder="Order ID, Customer, etc." value="<?php echo htmlspecialchars($searchQuery); ?>">
                                <button class="btn btn-primary" type="submit">
                                    <i class="bi bi-search"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="row mt-2">
                        <div class="col-12 text-end">
                            <button type="submit" class="btn btn-primary me-2">Apply Filters</button>
                            <a href="orders.php" class="btn btn-outline-secondary">Clear Filters</a>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Orders Table -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Orders (<?php echo $totalRows; ?> total)</span>
                    <div class="btn-group">
                        <a href="orders.php?export=1<?php echo !empty($statusFilter) ? "&status=$statusFilter" : "";
                                                    echo !empty($dateFilter) ? "&date_range=$dateFilter" : "";
                                                    echo !empty($customerFilter) ? "&customer=$customerFilter" : "";
                                                    echo !empty($searchQuery) ? "&search=$searchQuery" : ""; ?>" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-download"></i> Export
                        </a>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Customer</th>
                                    <th>Date</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Payment</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($orders)): ?>
                                    <?php foreach ($orders as $order): ?>
                                        <?php
                                        $statuses = explode(',', $order['order_status']);
                                        $primaryStatus = trim($statuses[0]);
                                        $statusClass = strtolower($primaryStatus);

                                        $paymentStatus = $order['payment_status'] ?? 'Pending';
                                        $paymentBadgeClass = ($paymentStatus == 'Completed' || $paymentStatus == 'Paid')
                                            ? 'bg-success'
                                            : (($paymentStatus == 'Failed') ? 'bg-danger' : 'bg-warning');
                                        ?>
                                        <tr class="order-row <?php echo $statusClass; ?>">
                                            <td>#<?php echo $order['order_id']; ?></td>
                                            <td><?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></td>
                                            <td><?php echo date('d M Y', strtotime($order['created_at'])); ?></td>
                                            <td>₦<?php echo number_format($order['total_amount'], 2); ?></td>
                                            <td>
                                                <?php foreach ($statuses as $status):
                                                    $status = trim($status);
                                                    $badgeClass = '';
                                                    switch (strtolower($status)) {
                                                        case 'pending':
                                                            $badgeClass = 'bg-warning';
                                                            break;
                                                        case 'processing':
                                                            $badgeClass = 'bg-primary';
                                                            break;
                                                        case 'shipped':
                                                            $badgeClass = 'bg-secondary';
                                                            break;
                                                        case 'delivered':
                                                            $badgeClass = 'bg-success';
                                                            break;
                                                        case 'cancelled':
                                                            $badgeClass = 'bg-danger';
                                                            break;
                                                        case 'paid':
                                                            $badgeClass = 'bg-info';
                                                            break;
                                                        default:
                                                            $badgeClass = 'bg-light text-dark';
                                                    }
                                                ?>
                                                    <span class="status-badge <?php echo $badgeClass; ?>"><?php echo $status; ?></span>
                                                <?php endforeach; ?>
                                            </td>
                                            <td><span class="badge <?php echo $paymentBadgeClass; ?>"><?php echo $paymentStatus; ?></span></td>
                                            <td>
                                                <div class="btn-group">
                                                    <a href="order_details.php?id=<?php echo $order['order_id']; ?>" class="btn btn-sm btn-light action-btn" title="View">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                    <button type="button" class="btn btn-sm btn-light action-btn"
                                                        title="Edit Status"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#statusModal"
                                                        data-order-id="<?php echo $order['order_id']; ?>"
                                                        data-current-status="<?php echo htmlspecialchars($order['order_status']); ?>">
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                    <a href="orders.php?delete_id=<?php echo $order['order_id']; ?>&page=<?php echo $page; ?>"
                                                        class="btn btn-sm btn-light action-btn"
                                                        title="Delete"
                                                        onclick="return confirm('Are you sure you want to delete this order?')">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-4">No orders found.</td>
                                    </tr>
                                <?php endif; ?>

                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer">
                    <nav aria-label="Orders pagination">
                        <ul class="pagination justify-content-center mb-0">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page - 1;
                                                                        echo !empty($statusFilter) ? "&status=$statusFilter" : "";
                                                                        echo !empty($dateFilter) ? "&date_range=$dateFilter" : "";
                                                                        echo !empty($customerFilter) ? "&customer=$customerFilter" : "";
                                                                        echo !empty($searchQuery) ? "&search=$searchQuery" : ""; ?>">Previous</a>
                                </li>
                            <?php else: ?>
                                <li class="page-item disabled">
                                    <a class="page-link" href="#">Previous</a>
                                </li>
                            <?php endif; ?>

                            <?php
                            // Show page numbers
                            $startPage = max(1, $page - 2);
                            $endPage = min($totalPages, $startPage + 4);

                            if ($endPage - $startPage < 4) {
                                $startPage = max(1, $endPage - 4);
                            }

                            for ($i = $startPage; $i <= $endPage; $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i;
                                                                        echo !empty($statusFilter) ? "&status=$statusFilter" : "";
                                                                        echo !empty($dateFilter) ? "&date_range=$dateFilter" : "";
                                                                        echo !empty($customerFilter) ? "&customer=$customerFilter" : "";
                                                                        echo !empty($searchQuery) ? "&search=$searchQuery" : ""; ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>

                            <?php if ($page < $totalPages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page + 1;
                                                                        echo !empty($statusFilter) ? "&status=$statusFilter" : "";
                                                                        echo !empty($dateFilter) ? "&date_range=$dateFilter" : "";
                                                                        echo !empty($customerFilter) ? "&customer=$customerFilter" : "";
                                                                        echo !empty($searchQuery) ? "&search=$searchQuery" : ""; ?>">Next</a>
                                </li>
                            <?php else: ?>
                                <li class="page-item disabled">
                                    <a class="page-link" href="#">Next</a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <!-- Status Update Modal -->
    <div class="modal fade" id="statusModal" tabindex="-1" aria-labelledby="statusModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="statusModalLabel">Update Order Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="order_id" id="modalOrderId">
                        <div class="mb-3">
                            <label class="form-label">Order Status</label>
                            <div id="statusCheckboxes">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="order_status[]" value="Pending" id="statusPending">
                                    <label class="form-check-label" for="statusPending">Pending</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="order_status[]" value="Processing" id="statusProcessing">
                                    <label class="form-check-label" for="statusProcessing">Processing</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="order_status[]" value="Shipped" id="statusShipped">
                                    <label class="form-check-label" for="statusShipped">Shipped</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="order_status[]" value="Delivered" id="statusDelivered">
                                    <label class="form-check-label" for="statusDelivered">Delivered</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="order_status[]" value="Cancelled" id="statusCancelled">
                                    <label class="form-check-label" for="statusCancelled">Cancelled</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="order_status[]" value="Paid" id="statusPaid">
                                    <label class="form-check-label" for="statusPaid">Paid</label>
                                </div>
                            </div>
                            <small class="form-text text-muted">Select all applicable statuses</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_status" class="btn btn-primary">Update Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Filter functionality
            const filterSelects = document.querySelectorAll('.form-select');
            filterSelects.forEach(select => {
                select.addEventListener('change', function() {
                    this.closest('form').submit();
                });
            });

            // Status modal functionality
            const statusModal = document.getElementById('statusModal');

            statusModal.addEventListener('show.bs.modal', function(event) {
                const button = event.relatedTarget;
                const orderId = button.getAttribute('data-order-id');
                const currentStatus = button.getAttribute('data-current-status');

                const modalOrderId = statusModal.querySelector('#modalOrderId');

                modalOrderId.value = orderId;

                // Clear all checkboxes first
                const checkboxes = statusModal.querySelectorAll('input[name="order_status[]"]');
                checkboxes.forEach(cb => cb.checked = false);

                // Check current statuses
                if (currentStatus) {
                    const statuses = currentStatus.split(',');
                    checkboxes.forEach(cb => {
                        if (statuses.includes(cb.value)) {
                            cb.checked = true;
                        }
                    });
                }
            });

            // Prevent modal from closing when interacting with multi-select
            // Prevent modal from closing when interacting with multi-select
            const orderStatusSelect = document.getElementById('orderStatus');
            if (orderStatusSelect) {
                ['mousedown', 'mouseup', 'click'].forEach(evt => {
                    orderStatusSelect.addEventListener(evt, function(e) {
                        e.stopPropagation();
                    });
                });
            }

        });
    </script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-dismiss alerts after 5 seconds
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    // Bootstrap 5 alert dismissal
                    const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
                    bsAlert.close();
                }, 5000); // 5000ms = 5 seconds
            });
        });
    </script>

    <script src="./assets/js/index.js"></script>

</body>

</html>