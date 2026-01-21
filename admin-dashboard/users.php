<?php
session_start();
require_once 'config.php';

// Ensure admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin-signup.php");
    exit();
}

// Get admin details
$admin_id = $_SESSION['admin_id'];
$query = "SELECT * FROM admins WHERE admin_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    session_destroy();
    header("Location: ../admin-signup.php");
    exit();
}

$admin = $result->fetch_assoc();
$stmt->close();

// Initialize variables
$statusFilter = $_GET['status'] ?? '';
$dateFilter   = $_GET['date_range'] ?? '';
$searchQuery  = $_GET['search'] ?? '';

// Pagination
$rowsPerPage = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $rowsPerPage;

// Build main query
$query = "SELECT 
            u.user_id,
            u.first_name,
            u.last_name,
            u.email,
            u.phone_number,
            u.status,
            u.created_at,
            COUNT(o.order_id) as order_count
          FROM users u
          LEFT JOIN orders o ON u.user_id = o.user_id
          WHERE 1=1";

if (!empty($statusFilter)) {
    $query .= " AND u.status = '" . $conn->real_escape_string($statusFilter) . "'";
}

if (!empty($searchQuery)) {
    $query .= " AND (u.first_name LIKE '%" . $conn->real_escape_string($searchQuery) . "%' 
                OR u.last_name LIKE '%" . $conn->real_escape_string($searchQuery) . "%'
                OR u.email LIKE '%" . $conn->real_escape_string($searchQuery) . "%'
                OR u.phone_number LIKE '%" . $conn->real_escape_string($searchQuery) . "%')";
}

if (!empty($dateFilter)) {
    $today = date('Y-m-d');
    switch ($dateFilter) {
        case 'today':
            $query .= " AND DATE(u.created_at) = '$today'";
            break;
        case 'week':
            $query .= " AND YEARWEEK(u.created_at) = YEARWEEK('$today')";
            break;
        case 'month':
            $query .= " AND MONTH(u.created_at) = MONTH('$today') AND YEAR(u.created_at) = YEAR('$today')";
            break;
    }
}

$query .= " GROUP BY u.user_id";
$query .= " ORDER BY u.created_at DESC LIMIT $offset, $rowsPerPage";
$result = $conn->query($query);

// Fetch users into array
$users = [];
if ($result && $result->num_rows > 0) {
    $users = $result->fetch_all(MYSQLI_ASSOC);
}

// Count for pagination
$countQuery = "SELECT COUNT(DISTINCT u.user_id) as total 
               FROM users u 
               LEFT JOIN orders o ON u.user_id = o.user_id 
               WHERE 1=1";
if (!empty($statusFilter)) {
    $countQuery .= " AND u.status = '" . $conn->real_escape_string($statusFilter) . "'";
}
if (!empty($searchQuery)) {
    $countQuery .= " AND (u.first_name LIKE '%" . $conn->real_escape_string($searchQuery) . "%' 
                    OR u.last_name LIKE '%" . $conn->real_escape_string($searchQuery) . "%'
                    OR u.email LIKE '%" . $conn->real_escape_string($searchQuery) . "%'
                    OR u.phone_number LIKE '%" . $conn->real_escape_string($searchQuery) . "%')";
}
if (!empty($dateFilter)) {
    $today = date('Y-m-d');
    switch ($dateFilter) {
        case 'today':
            $countQuery .= " AND DATE(u.created_at) = '$today'";
            break;
        case 'week':
            $countQuery .= " AND YEARWEEK(u.created_at) = YEARWEEK('$today')";
            break;
        case 'month':
            $countQuery .= " AND MONTH(u.created_at) = MONTH('$today') AND YEAR(u.created_at) = YEAR('$today')";
            break;
    }
}
$countResult = $conn->query($countQuery);
$totalRows   = $countResult->fetch_assoc()['total'] ?? 0;
$totalPages  = ceil($totalRows / $rowsPerPage);

// Stats for cards
$statsQuery = "SELECT 
    COUNT(*) as total,
    COUNT(CASE WHEN status = 'Active' THEN 1 END) as active,
    COUNT(CASE WHEN status = 'Inactive' THEN 1 END) as inactive,
    COUNT(CASE WHEN status = 'Suspended' THEN 1 END) as suspended
    FROM users";
$statsResult = $conn->query($statsQuery);
$stats = $statsResult->fetch_assoc();

// Delete user
if (isset($_GET['delete_id'])) {
    $deleteId = (int)$_GET['delete_id'];
    $deleteQuery = "DELETE FROM users WHERE user_id = $deleteId";
    if ($conn->query($deleteQuery)) {
        header("Location: users.php?deleted=1&page=$page" .
            (!empty($statusFilter) ? "&status=$statusFilter" : "") .
            (!empty($dateFilter) ? "&date_range=$dateFilter" : "") .
            (!empty($searchQuery) ? "&search=$searchQuery" : ""));
        exit();
    } else {
        $error = "Error deleting user: " . $conn->error;
    }
}

// Export
if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=users_export.csv');

    $output = fopen('php://output', 'w');
    fputcsv($output, array('User ID', 'Name', 'Email', 'Phone', 'Status', 'Orders', 'Joined Date'));

    $exportQuery = "SELECT u.user_id, CONCAT(u.first_name, ' ', u.last_name) as name, 
                    u.email, u.phone_number, u.status, COUNT(o.order_id) as order_count, u.created_at
                    FROM users u 
                    LEFT JOIN orders o ON u.user_id = o.user_id 
                    GROUP BY u.user_id
                    ORDER BY u.created_at DESC";
    $exportResult = $conn->query($exportQuery);

    while ($row = $exportResult->fetch_assoc()) {
        fputcsv($output, array(
            '#' . $row['user_id'],
            $row['name'],
            $row['email'],
            $row['phone_number'],
            $row['status'],
            $row['order_count'],
            date('d M Y', strtotime($row['created_at']))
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
    <title>Orange Mall - Users Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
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
            --info: #0dcaf0;
        }

        body {
            background-color: #f5f7fb;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .dashboard-card {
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
        }

        .user-row {
            transition: all 0.2s;
        }

        .user-row:hover {
            background-color: #f8f9fa;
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

        .stats-card.total {
            background: linear-gradient(45deg, var(--primary), var(--primary-dark));
        }

        .stats-card.active {
            background: linear-gradient(45deg, var(--success), #20c997);
        }

        .stats-card.inactive {
            background: linear-gradient(45deg, var(--secondary), #8595a6);
        }

        .stats-card.suspended {
            background: linear-gradient(45deg, var(--danger), #e35d6a);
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

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
        }

        .status-update-form {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-top: 10px;
            display: none;
        }

        .bg-light {
            background-color: rgba(253, 126, 20, 0.1) !important;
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
                    User deleted successfully!
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['updated'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    User status updated successfully!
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
                <h2 class="h4 mb-0">Users Management</h2>
            </div>

            <!-- Stats Cards -->
            <div class="row mb-4">
                <div class="col-xl-3 col-md-6 mb-3">
                    <div class="stats-card total">
                        <i class="bi bi-people"></i>
                        <h3><?php echo $stats['total'] ?? 0; ?></h3>
                        <p>Total Users</p>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6 mb-3">
                    <div class="stats-card active">
                        <i class="bi bi-check-circle"></i>
                        <h3><?php echo $stats['active'] ?? 0; ?></h3>
                        <p>Active Users</p>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6 mb-3">
                    <div class="stats-card inactive">
                        <i class="bi bi-dash-circle"></i>
                        <h3><?php echo $stats['inactive'] ?? 0; ?></h3>
                        <p>Inactive Users</p>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6 mb-3">
                    <div class="stats-card suspended">
                        <i class="bi bi-slash-circle"></i>
                        <h3><?php echo $stats['suspended'] ?? 0; ?></h3>
                        <p>Suspended Users</p>
                    </div>
                </div>
            </div>

            <!-- Filters and Actions -->
            <div class="filter-section">
                <form method="GET" action="">
                    <input type="hidden" name="page" value="1">
                    <div class="row align-items-center">
                        <div class="col-md-3 mb-2">
                            <label class="form-label">Status Filter</label>
                            <select class="form-select" name="status">
                                <option value="">All Statuses</option>
                                <option value="Active" <?php echo $statusFilter == 'Active' ? 'selected' : ''; ?>>Active</option>
                                <option value="Inactive" <?php echo $statusFilter == 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
                                <option value="Suspended" <?php echo $statusFilter == 'Suspended' ? 'selected' : ''; ?>>Suspended</option>
                            </select>
                        </div>
                        <div class="col-md-3 mb-2">
                            <label class="form-label">Registration Date</label>
                            <select class="form-select" name="date_range">
                                <option value="">All Time</option>
                                <option value="today" <?php echo $dateFilter == 'today' ? 'selected' : ''; ?>>Today</option>
                                <option value="week" <?php echo $dateFilter == 'week' ? 'selected' : ''; ?>>This Week</option>
                                <option value="month" <?php echo $dateFilter == 'month' ? 'selected' : ''; ?>>This Month</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-2">
                            <label class="form-label">Search Users</label>
                            <div class="input-group">
                                <input type="text" class="form-control" name="search" placeholder="Name, email, phone..." value="<?php echo htmlspecialchars($searchQuery); ?>">
                                <button class="btn btn-primary" type="submit">
                                    <i class="bi bi-search"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-2 mb-2">
                            <label class="form-label d-block">&nbsp;</label>
                            <a href="users.php?export=1<?php echo !empty($statusFilter) ? "&status=$statusFilter" : "";
                                                        echo !empty($dateFilter) ? "&date_range=$dateFilter" : "";
                                                        echo !empty($searchQuery) ? "&search=$searchQuery" : ""; ?>" class="btn btn-outline-secondary w-100">
                                <i class="bi bi-download"></i> Export
                            </a>
                        </div>
                    </div>
                    <div class="row mt-2">
                        <div class="col-12 text-end">
                            <button type="submit" class="btn btn-primary me-2">Apply Filters</button>
                            <a href="users.php" class="btn btn-outline-secondary">Clear Filters</a>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Users Table -->
            <div class="card dashboard-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>All Users (<?php echo $totalRows; ?> total)</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Status</th>
                                    <th>Orders</th>
                                    <th>Joined</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($users)): ?>
                                    <?php foreach ($users as $user): ?>
                                        <?php
                                        $statusClass = match ($user['status']) {
                                            'Active'    => 'bg-success',
                                            'Inactive'  => 'bg-secondary',
                                            'Suspended' => 'bg-danger',
                                            default     => 'bg-secondary'
                                        };
                                        ?>
                                        <tr class="user-row" id="userRow<?= $user['user_id'] ?>">
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <img src="./assets/images/profile-pic.jpg" class="user-avatar me-3" alt="<?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?>">
                                                    <div>
                                                        <div class="fw-bold"><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></div>
                                                        <small class="text-muted">ID: #<?= $user['user_id'] ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><?= htmlspecialchars($user['email']) ?></td>
                                            <td><?= htmlspecialchars($user['phone_number'] ?? 'N/A') ?></td>
                                            <td><span class="status-badge <?= $statusClass ?>"><?= $user['status'] ?></span></td>
                                            <td><?= $user['order_count'] ?></td>
                                            <td><?= date('M j, Y', strtotime($user['created_at'])) ?></td>
                                            <td>
                                                <a href="users.php?delete_id=<?= $user['user_id'] ?>&page=<?= $page ?>"
                                                    class="btn btn-sm btn-light action-btn"
                                                    onclick="return confirm('Are you sure you want to delete this user?')">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-4">No users found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>

                        </table>
                    </div>
                </div>
                <div class="card-footer">
                    <nav aria-label="Users pagination">
                        <ul class="pagination justify-content-center mb-0">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page - 1;
                                                                        echo !empty($statusFilter) ? "&status=$statusFilter" : "";
                                                                        echo !empty($dateFilter) ? "&date_range=$dateFilter" : "";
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
                                                                        echo !empty($searchQuery) ? "&search=$searchQuery" : ""; ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>

                            <?php if ($page < $totalPages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page + 1;
                                                                        echo !empty($statusFilter) ? "&status=$statusFilter" : "";
                                                                        echo !empty($dateFilter) ? "&date_range=$dateFilter" : "";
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            // Confirm delete
            document.querySelectorAll('.delete-btn').forEach(btn => {
                btn.addEventListener('click', e => {
                    if (!confirm('Are you sure you want to delete this user?')) {
                        e.preventDefault();
                    }
                });
            });

            // Filter functionality
            const filterSelects = document.querySelectorAll('.form-select');
            filterSelects.forEach(select => {
                select.addEventListener('change', function() {
                    this.closest('form').submit();
                });
            });
        });
    </script>

    <script src="./assets/js/index.js"></script>
</body>

</html>