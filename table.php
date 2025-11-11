<?php
require_once 'config.php';
requireLogin();

// Get table ID from URL
$tableId = $_GET['id'] ?? null;
if (!$tableId) {
    header('Location: tables.php');
    exit();
}

// Get table details
$stmt = $conn->prepare("
    SELECT t.*, 
           o.id as current_order_id,
           o.status as order_status,
           o.total_amount,
           o.payment_status,
           u.full_name as waiter_name
    FROM tables t
    LEFT JOIN orders o ON t.id = o.table_id AND o.status NOT IN ('completed', 'cancelled')
    LEFT JOIN users u ON o.waiter_id = u.id
    WHERE t.id = ?
");
$stmt->execute([$tableId]);
$table = $stmt->fetch();

if (!$table) {
    header('Location: tables.php');
    exit();
}

// Get table's order history
$stmt = $conn->prepare("
    SELECT o.*, u.full_name as waiter_name
    FROM orders o
    JOIN users u ON o.waiter_id = u.id
    WHERE o.table_id = ?
    ORDER BY o.created_at DESC
    LIMIT 5
");
$stmt->execute([$tableId]);
$orderHistory = $stmt->fetchAll();

$pageTitle = 'Table Details';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background: #343a40;
            color: white;
        }
        .sidebar .nav-link {
            color: rgba(255,255,255,.75);
        }
        .sidebar .nav-link:hover {
            color: white;
        }
        .sidebar .nav-link.active {
            color: white;
            background: rgba(255,255,255,.1);
        }
        .main-content {
            padding: 20px;
        }
        .table-status {
            font-size: 1.2rem;
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            display: inline-block;
        }
        .table-status.available {
            background-color: #d4edda;
            color: #155724;
        }
        .table-status.occupied {
            background-color: #f8d7da;
            color: #721c24;
        }
        .table-status.reserved {
            background-color: #fff3cd;
            color: #856404;
        }
        .order-history-item {
            border-bottom: 1px solid #dee2e6;
            padding: 15px 0;
        }
        .order-history-item:last-child {
            border-bottom: none;
        }
        .status-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 0.25rem;
            font-size: 0.875rem;
            font-weight: 500;
        }
        .status-badge.pending { background-color: #fff3cd; color: #856404; }
        .status-badge.preparing { background-color: #cce5ff; color: #004085; }
        .status-badge.ready { background-color: #d4edda; color: #155724; }
        .status-badge.completed { background-color: #d1e7dd; color: #0f5132; }
        .status-badge.cancelled { background-color: #f8d7da; color: #721c24; }
        .status-badge.paid { background-color: #d4edda; color: #155724; }
        .status-badge.unpaid { background-color: #fff3cd; color: #856404; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 px-0 sidebar">
                <div class="p-3">
                    <div class="d-flex align-items-center mb-3">
                        <img src="logo.png" alt="Logo" class="me-2" style="width: 40px; height: 40px;">
                        <h4 class="mb-0"><?php echo SITE_NAME; ?></h4>

                    </div>
                    <hr>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="index.php">
                                <i class="fas fa-home me-2"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="tables.php">
                                <i class="fas fa-chair me-2"></i> Tables
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="orders.php">
                                <i class="fas fa-clipboard-list me-2"></i> Orders
                            </a>
                        </li>
                        <li class="nav-item mt-3">
                            <a class="nav-link" href="logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i> Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Table #<?php echo $table['table_number']; ?></h2>
                    <div class="dropdown">
                        <button class="btn btn-outline-secondary dropdown-toggle" type="button" id="userDropdown" data-bs-toggle="dropdown">
                            <i class="fas fa-user me-2"></i><?php echo htmlspecialchars($_SESSION['username']); ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="profile.php">Profile</a></li>
                            <li><a class="dropdown-item" href="settings.php">Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                        </ul>
                    </div>
                </div>

                <div class="row">
                    <!-- Table Status -->
                    <div class="col-md-4">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Table Information</h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <h6>Status</h6>
                                    <span class="table-status <?php echo $table['status']; ?>">
                                        <i class="fas fa-<?php 
                                            echo $table['status'] === 'available' ? 'check-circle' : 
                                                ($table['status'] === 'occupied' ? 'users' : 'clock'); 
                                        ?> me-2"></i>
                                        <?php echo ucfirst($table['status']); ?>
                                    </span>
                                </div>
                                <div class="mb-3">
                                    <h6>Capacity</h6>
                                    <p class="mb-0"><?php echo $table['capacity']; ?> seats</p>
                                </div>
                                <?php if ($table['current_order_id']): ?>
                                    <div class="mb-3">
                                        <h6>Current Order</h6>
                                        <p class="mb-1">Order #<?php echo $table['current_order_id']; ?></p>
                                        <p class="mb-1">Waiter: <?php echo htmlspecialchars($table['waiter_name']); ?></p>
                                        <p class="mb-0">Amount: ₹<?php echo number_format($table['total_amount'], 2); ?></p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Table Actions -->
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Actions</h5>
                            </div>
                            <div class="card-body">
                                <?php if ($table['status'] === 'available'): ?>
                                    <a href="new_order.php?table_id=<?php echo $tableId; ?>" 
                                       class="btn btn-primary w-100 mb-2">
                                        <i class="fas fa-plus me-2"></i>New Order
                                    </a>
                                <?php elseif ($table['current_order_id']): ?>
                                    <a href="order.php?id=<?php echo $table['current_order_id']; ?>" 
                                       class="btn btn-info w-100 mb-2">
                                        <i class="fas fa-eye me-2"></i>View Current Order
                                    </a>
                                    <?php if ($table['order_status'] !== 'completed'): ?>
                                        <a href="new_order.php?table_id=<?php echo $tableId; ?>&order_id=<?php echo $table['current_order_id']; ?>" 
                                           class="btn btn-outline-primary w-100">
                                            <i class="fas fa-plus me-2"></i>Add More Items
                                        </a>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Order History -->
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Recent Orders</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($orderHistory)): ?>
                                    <p class="text-muted mb-0">No order history for this table.</p>
                                <?php else: ?>
                                    <?php foreach ($orderHistory as $order): ?>
                                        <div class="order-history-item">
                                            <div class="row align-items-center">
                                                <div class="col-md-4">
                                                    <h6 class="mb-1">Order #<?php echo $order['id']; ?></h6>
                                                    <small class="text-muted">
                                                        <?php echo date('M d, Y H:i', strtotime($order['created_at'])); ?>
                                                    </small>
                                                </div>
                                                <div class="col-md-3">
                                                    <span class="status-badge <?php echo $order['status']; ?>">
                                                        <?php echo ucfirst($order['status']); ?>
                                                    </span>
                                                </div>
                                                <div class="col-md-3">
                                                    <span class="status-badge <?php echo $order['payment_status']; ?>">
                                                        <?php echo ucfirst($order['payment_status']); ?>
                                                    </span>
                                                </div>
                                                <div class="col-md-2 text-end">
                                                    <a href="order.php?id=<?php echo $order['id']; ?>" 
                                                       class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 