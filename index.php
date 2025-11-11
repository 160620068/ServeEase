<?php
require_once 'config.php';
requireLogin();

$userRole = getUserRole();
$pageTitle = 'Dashboard';

// Get relevant data based on user role
switch ($userRole) {
    case ROLE_WAITER:
        // Get tables and their status
        $stmt = $conn->query("SELECT * FROM tables ORDER BY table_number");
        $tables = $stmt->fetchAll();
        
        // Get active orders for the waiter
        $stmt = $conn->prepare("
            SELECT o.*, t.table_number, u.full_name as waiter_name,
            COUNT(oi.id) as item_count,
            SUM(oi.unit_price * oi.quantity) as total_amount
            FROM orders o
            JOIN tables t ON o.table_id = t.id
            JOIN users u ON o.waiter_id = u.id
            LEFT JOIN order_items oi ON o.id = oi.order_id
            WHERE o.status IN ('pending', 'preparing', 'ready')
            GROUP BY o.id, t.table_number, u.full_name
            ORDER BY o.created_at DESC
        ");
        $stmt->execute();
        $activeOrders = $stmt->fetchAll();
        break;

    case ROLE_KITCHEN:
        // Get pending orders
        $stmt = $conn->prepare("
            SELECT oi.*, o.id as order_id, t.table_number, mi.name as item_name 
            FROM order_items oi 
            JOIN orders o ON oi.order_id = o.id 
            JOIN tables t ON o.table_id = t.id 
            JOIN menu_items mi ON oi.menu_item_id = mi.id 
            WHERE oi.status = 'pending' 
            ORDER BY oi.created_at ASC
        ");
        $stmt->execute();
        $pendingOrders = $stmt->fetchAll();
        break;

    case ROLE_ADMIN:
        // Get system statistics
        $stats = [
            'total_tables' => $conn->query("SELECT COUNT(*) FROM tables")->fetchColumn(),
            'occupied_tables' => $conn->query("SELECT COUNT(*) FROM tables WHERE status = 'occupied'")->fetchColumn(),
            'total_orders' => $conn->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()")->fetchColumn(),
            'total_revenue' => $conn->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE DATE(created_at) = CURDATE()")->fetchColumn()
        ];

        // Get popular items data
        $stmt = $conn->prepare("
            SELECT mi.name, COUNT(*) as count
            FROM order_items oi
            JOIN menu_items mi ON oi.menu_item_id = mi.id
            GROUP BY mi.id, mi.name
            ORDER BY count DESC
            LIMIT 5
        ");
        $stmt->execute();
        $popularItems = $stmt->fetchAll();

        // Get daily sales data
        $stmt = $conn->prepare("
            SELECT 
                DATE(created_at) as date, 
                COUNT(*) as orders,
                SUM(total_amount) as total
            FROM orders
            WHERE DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
            GROUP BY DATE(created_at)
            ORDER BY date
        ");
        $stmt->execute();
        $dailySales = $stmt->fetchAll();
        break;
}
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
        .table-card {
            cursor: pointer;
            transition: transform 0.2s;
        }
        .table-card:hover {
            transform: translateY(-5px);
        }
        .status-available { background-color: #28a745; }
        .status-occupied { background-color: #dc3545; }
        .status-reserved { background-color: #ffc107; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <!-- Mobile Menu Toggle Button -->
        <button class="mobile-nav-toggle d-md-none" type="button" aria-label="Toggle navigation">
            <i class="fas fa-bars"></i>
        </button>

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
                            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : ''; ?>" href="index.php">
                                <i class="fas fa-home me-2"></i> Dashboard
                            </a>
                        </li>
                        <?php if ($userRole === ROLE_WAITER): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="tables.php">
                                    <i class="fas fa-chair me-2"></i> Tables
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="orders.php">
                                    <i class="fas fa-clipboard-list me-2"></i> Orders
                                </a>
                            </li>
                        <?php endif; ?>
                        <?php if ($userRole === ROLE_KITCHEN): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="kitchen.php">
                                    <i class="fas fa-utensils me-2"></i> Kitchen Orders
                                </a>
                            </li>
                        <?php endif; ?>
                        <?php if ($userRole === ROLE_ADMIN): ?>
                            <li class="nav-item">
                                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'menu.php' ? 'active' : ''; ?>" href="menu.php">
                                    <i class="fas fa-list me-2"></i> Menu Management
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'users.php' ? 'active' : ''; ?>" href="users.php">
                                    <i class="fas fa-users me-2"></i> User Management
                                </a>
                            </li>
                        <?php endif; ?>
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
                    <h2>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></h2>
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

                <?php if ($userRole === ROLE_WAITER): ?>
                    <!-- Waiter Dashboard -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <h3>Table Status</h3>
                        </div>
                        <?php foreach ($tables as $table): ?>
                            <div class="col-md-4 mb-3">
                                <div class="card table-card">
                                    <div class="card-body">
                                        <h5 class="card-title">Table <?php echo htmlspecialchars($table['table_number']); ?></h5>
                                        <p class="card-text">
                                            Capacity: <?php echo $table['capacity']; ?> seats<br>
                                            Status: <span class="badge bg-<?php echo $table['status'] === 'available' ? 'success' : ($table['status'] === 'occupied' ? 'danger' : 'warning'); ?>">
                                                <?php echo ucfirst($table['status']); ?>
                                            </span>
                                        </p>
                                        <a href="table.php?id=<?php echo $table['id']; ?>" class="btn btn-primary">View Details</a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="row">
                        <div class="col-12">
                            <h3>Active Orders</h3>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Order ID</th>
                                            <th>Table</th>
                                            <th>Waiter</th>
                                            <th>Status</th>
                                            <th>Amount</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($activeOrders as $order): ?>
                                            <tr>
                                                <td>#<?php echo $order['id']; ?></td>
                                                <td><?php echo htmlspecialchars($order['table_number']); ?></td>
                                                <td><?php echo htmlspecialchars($order['waiter_name']); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php echo $order['status'] === 'pending' ? 'warning' : ($order['status'] === 'preparing' ? 'info' : 'success'); ?>">
                                                        <?php echo ucfirst($order['status']); ?>
                                                    </span>
                                                </td>
                                                <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                                                <td>
                                                    <a href="order.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-primary">View</a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                <?php elseif ($userRole === ROLE_KITCHEN): ?>
                    <!-- Kitchen Dashboard -->
                    <div class="row">
                        <div class="col-12">
                            <h3>Pending Orders</h3>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Order ID</th>
                                            <th>Table</th>
                                            <th>Item</th>
                                            <th>Quantity</th>
                                            <th>Special Instructions</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($pendingOrders as $order): ?>
                                            <tr>
                                                <td>#<?php echo $order['order_id']; ?></td>
                                                <td><?php echo htmlspecialchars($order['table_number']); ?></td>
                                                <td><?php echo htmlspecialchars($order['item_name']); ?></td>
                                                <td><?php echo $order['quantity']; ?></td>
                                                <td><?php echo htmlspecialchars($order['special_instructions'] ?? 'None'); ?></td>
                                                <td>
                                                    <button class="btn btn-sm btn-success" onclick="updateOrderStatus(<?php echo $order['id']; ?>, 'preparing')">
                                                        Start Preparing
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                <?php elseif ($userRole === ROLE_ADMIN): ?>
                    <!-- Admin Dashboard -->
                    <div class="row">
                        <div class="col-12 mb-4">
                            <div class="d-flex justify-content-between align-items-center">
                                <h2>Admin Dashboard</h2>
                                <div class="d-flex gap-2">
                                    <a href="download_report.php" class="btn btn-primary" target="_blank">
                                        <i class="fas fa-file-pdf me-2"></i>Download Statistics Report
                                    </a>
                                    <a href="menu.php" class="btn btn-success">
                                        <i class="fas fa-utensils me-2"></i>Manage Menu
                                    </a>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Statistics Cards -->
                        <div class="col-md-3 mb-4">
                            <div class="card bg-primary text-white h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title mb-0">Total Tables</h6>
                                            <h2 class="mt-2 mb-0"><?php echo $stats['total_tables']; ?></h2>
                                            <small class="text-white-50">Active tables in the system</small>
                                        </div>
                                        <div class="fs-1">
                                            <i class="fas fa-chair"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-4">
                            <div class="card bg-success text-white h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title mb-0">Occupied Tables</h6>
                                            <h2 class="mt-2 mb-0"><?php echo $stats['occupied_tables']; ?></h2>
                                            <small class="text-white-50">Currently in use</small>
                                        </div>
                                        <div class="fs-1">
                                            <i class="fas fa-users"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-4">
                            <div class="card bg-info text-white h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title mb-0">Today's Orders</h6>
                                            <h2 class="mt-2 mb-0"><?php echo $stats['total_orders']; ?></h2>
                                            <small class="text-white-50">Orders placed today</small>
                                        </div>
                                        <div class="fs-1">
                                            <i class="fas fa-clipboard-list"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-4">
                            <div class="card bg-warning text-white h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title mb-0">Today's Revenue</h6>
                                            <h2 class="mt-2 mb-0">₹<?php echo number_format($stats['total_revenue'], 2); ?></h2>
                                            <small class="text-white-50">Total earnings today</small>
                                        </div>
                                        <div class="fs-1">
                                            <i class="fas fa-rupee-sign"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Charts Row -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="card h-100">
                                <div class="card-header bg-white">
                                    <h5 class="card-title mb-0">
                                        <i class="fas fa-chart-line me-2"></i>Daily Sales (Last 7 Days)
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <canvas id="salesChart" height="300"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card h-100">
                                <div class="card-header bg-white">
                                    <h5 class="card-title mb-0">
                                        <i class="fas fa-chart-pie me-2"></i>Popular Items
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <canvas id="itemsChart" height="300"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Detailed Sales Report -->
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header bg-white">
                                    <h5 class="card-title mb-0">
                                        <i class="fas fa-table me-2"></i>Detailed Sales Report
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Date</th>
                                                    <th>Orders</th>
                                                    <th>Revenue</th>
                                                    <th>Average Order Value</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($dailySales as $sale): ?>
                                                <tr>
                                                    <td><?php echo date('M d, Y', strtotime($sale['date'])); ?></td>
                                                    <td><?php echo $sale['orders']; ?></td>
                                                    <td>₹<?php echo number_format($sale['total'], 2); ?></td>
                                                    <td>₹<?php echo number_format($sale['total'] / $sale['orders'], 2); ?></td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        function updateOrderStatus(orderItemId, status) {
            // Add AJAX call to update order status
            fetch('update_order_status.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    order_item_id: orderItemId,
                    status: status
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Error updating order status');
                }
            });
        }

        // Sales Chart
        const salesCtx = document.getElementById('salesChart').getContext('2d');
        new Chart(salesCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_column($dailySales, 'date')); ?>,
                datasets: [{
                    label: 'Daily Sales (₹)',
                    data: <?php echo json_encode(array_column($dailySales, 'total')); ?>,
                    borderColor: 'rgb(75, 192, 192)',
                    tension: 0.1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '₹' + value;
                            }
                        }
                    }
                }
            }
        });

        // Popular Items Chart
        const itemsCtx = document.getElementById('itemsChart').getContext('2d');
        new Chart(itemsCtx, {
            type: 'pie',
            data: {
                labels: <?php echo json_encode(array_column($popularItems, 'name')); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_column($popularItems, 'count')); ?>,
                    backgroundColor: [
                        '#FF6384',
                        '#36A2EB',
                        '#FFCE56',
                        '#4BC0C0',
                        '#9966FF'
                    ]
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'right'
                    }
                }
            }
        });

        // Mobile navigation toggle
        document.querySelector('.mobile-nav-toggle').addEventListener('click', function(e) {
            e.stopPropagation();
            document.querySelector('.sidebar').classList.toggle('active');
            this.classList.toggle('active');
        });

        // Close sidebar when clicking outside
        document.addEventListener('click', function(e) {
            const sidebar = document.querySelector('.sidebar');
            const toggle = document.querySelector('.mobile-nav-toggle');
            
            if (!sidebar.contains(e.target) && !toggle.contains(e.target)) {
                sidebar.classList.remove('active');
                toggle.classList.remove('active');
            }
        });
    </script>
</body>
</html> 