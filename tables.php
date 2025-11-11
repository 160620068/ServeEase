<?php
require_once 'config.php';
requireLogin();
requireRole(ROLE_WAITER);

// Get all tables
$stmt = $conn->query("SELECT * FROM tables ORDER BY table_number");
$tables = $stmt->fetchAll();

// Get active orders for each table
$stmt = $conn->query("
    SELECT o.*, t.id as table_id, t.table_number, t.status as table_status,
           (SELECT COUNT(*) FROM order_items WHERE order_id = o.id AND status = 'ready') as ready_items,
           (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as total_items
    FROM orders o
    JOIN tables t ON o.table_id = t.id
    WHERE o.status != 'completed'
");
$activeOrders = $stmt->fetchAll();

// Group orders by table
$tableOrders = [];
foreach ($activeOrders as $order) {
    $tableOrders[$order['table_id']] = $order;
}

$pageTitle = 'Table Management';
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
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .table-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        .status-available { background-color: #28a745; }
        .status-occupied { background-color: #dc3545; }
        .status-reserved { background-color: #ffc107; }
        .table-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            padding: 20px;
        }
        .table-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        .order-info {
            background-color: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
            margin-top: 10px;
        }
        .table-number {
            font-size: 1.5rem;
            font-weight: bold;
            color: #343a40;
        }
        .status-badge {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.9rem;
        }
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
                    <h2>Table Management</h2>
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

                <!-- Table Grid -->
                <div class="table-grid">
                    <?php foreach ($tables as $table): ?>
                        <div class="card table-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h5 class="card-title mb-0 table-number">Table <?php echo htmlspecialchars($table['table_number']); ?></h5>
                                    <span class="badge status-badge bg-<?php echo $table['status'] === 'available' ? 'success' : ($table['status'] === 'occupied' ? 'danger' : 'warning'); ?>">
                                        <?php echo ucfirst($table['status']); ?>
                                    </span>
                                </div>
                                
                                <p class="card-text">
                                    <i class="fas fa-users me-2"></i>Capacity: <?php echo $table['capacity']; ?> seats
                                </p>

                                <?php if (isset($tableOrders[$table['id']])): ?>
                                    <?php $order = $tableOrders[$table['id']]; ?>
                                    <div class="order-info">
                                        <h6 class="alert-heading">Active Order</h6>
                                        <p class="mb-1">
                                            Order #<?php echo $order['id']; ?><br>
                                            Amount: ₹<?php echo number_format($order['total_amount'], 2); ?><br>
                                            Status: <?php echo ucfirst($order['status']); ?>
                                        </p>
                                    </div>
                                <?php endif; ?>

                                <div class="table-actions">
                                    <?php if ($table['status'] === 'available'): ?>
                                        <button class="btn btn-primary btn-sm" onclick="markTableOccupied(<?php echo $table['id']; ?>)">
                                            <i class="fas fa-user-plus me-1"></i> Mark Occupied
                                        </button>
                                    <?php elseif ($table['status'] === 'occupied'): ?>
                                        <button class="btn btn-success btn-sm" onclick="markTableAvailable(<?php echo $table['id']; ?>)">
                                            <i class="fas fa-check me-1"></i> Mark Available
                                        </button>
                                        <a href="new_order.php?table_id=<?php echo $table['id']; ?>" class="btn btn-primary btn-sm">
                                            <i class="fas fa-plus me-1"></i> New Order
                                        </a>
                                    <?php endif; ?>
                                    
                                    <?php if (isset($tableOrders[$table['id']])): ?>
                                        <a href="order.php?id=<?php echo $tableOrders[$table['id']]['id']; ?>" class="btn btn-info btn-sm">
                                            <i class="fas fa-eye me-1"></i> View Order
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function markTableOccupied(tableId) {
            if (confirm('Are you sure you want to mark this table as occupied?')) {
                fetch('update_table_status.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        table_id: tableId,
                        status: 'occupied'
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error updating table status');
                    }
                });
            }
        }

        function markTableAvailable(tableId) {
            if (confirm('Are you sure you want to mark this table as available?')) {
                fetch('update_table_status.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        table_id: tableId,
                        status: 'available'
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('THE ORDER IS NOT COMPLETED YET');
                    }
                });
            }
        }

        // Refresh the page every 30 seconds to update order statuses
        setTimeout(function() {
            location.reload();
        }, 30000);
    </script>
</body>
</html> 