<?php
require_once 'config.php';
requireLogin();
requireRole(ROLE_KITCHEN);

// Get pending orders
$stmt = $conn->query("
    SELECT oi.*, o.id as order_id, t.table_number, mi.name as item_name, mi.description as item_description 
    FROM order_items oi 
    JOIN orders o ON oi.order_id = o.id 
    JOIN tables t ON o.table_id = t.id 
    JOIN menu_items mi ON oi.menu_item_id = mi.id 
    WHERE oi.status = 'pending' 
    ORDER BY oi.created_at ASC
");
$pendingOrders = $stmt->fetchAll();

// Get preparing orders
$stmt = $conn->query("
    SELECT oi.*, o.id as order_id, t.table_number, mi.name as item_name, mi.description as item_description 
    FROM order_items oi 
    JOIN orders o ON oi.order_id = o.id 
    JOIN tables t ON o.table_id = t.id 
    JOIN menu_items mi ON oi.menu_item_id = mi.id 
    WHERE oi.status = 'preparing' 
    ORDER BY oi.created_at ASC
");
$preparingOrders = $stmt->fetchAll();

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_item_id']) && isset($_POST['status'])) {
    try {
        $conn->beginTransaction();

        // Update order item status
        $stmt = $conn->prepare("UPDATE order_items SET status = ? WHERE id = ?");
        $stmt->execute([$_POST['status'], $_POST['order_item_id']]);

        // Get order ID for this item
        $stmt = $conn->prepare("SELECT order_id FROM order_items WHERE id = ?");
        $stmt->execute([$_POST['order_item_id']]);
        $orderId = $stmt->fetchColumn();

        // Check if all items in the order are ready
        $stmt = $conn->prepare("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'ready' THEN 1 ELSE 0 END) as ready,
                SUM(CASE WHEN status = 'preparing' THEN 1 ELSE 0 END) as preparing
            FROM order_items 
            WHERE order_id = ?
        ");
        $stmt->execute([$orderId]);
        $result = $stmt->fetch();

        // Update order status based on items status
        if ($result['total'] === $result['ready']) {
            // All items are ready
            $orderStatus = 'ready';
        } elseif ($result['preparing'] > 0) {
            // Some items are being prepared
            $orderStatus = 'preparing';
        } else {
            // Items are pending
            $orderStatus = 'pending';
        }

        // Update order status
        $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->execute([$orderStatus, $orderId]);

        $conn->commit();
        header('Location: kitchen.php');
        exit();

    } catch (Exception $e) {
        $conn->rollBack();
        $error = 'Error updating order status: ' . $e->getMessage();
    }
}

$pageTitle = 'Kitchen View';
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
        .order-item {
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 15px;
            margin-bottom: 15px;
            transition: transform 0.2s;
        }
        .order-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .order-item.pending {
            border-left: 4px solid #ffc107;
        }
        .order-item.preparing {
            border-left: 4px solid #0dcaf0;
        }
        .order-item.ready {
            border-left: 4px solid #198754;
        }
        .special-instructions {
            font-size: 0.9em;
            color: #dc3545;
            margin-top: 5px;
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
                            <a class="nav-link active" href="kitchen.php">
                                <i class="fas fa-utensils me-2"></i> Kitchen Orders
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
                    <h2>Kitchen Orders</h2>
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

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <!-- Pending Orders -->
                <div class="card mb-4">
                    <div class="card-header bg-warning text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-clock me-2"></i>Pending Orders
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($pendingOrders)): ?>
                            <p class="text-muted">No pending orders.</p>
                        <?php else: ?>
                            <?php foreach ($pendingOrders as $order): ?>
                                <div class="order-item pending">
                                    <div class="row align-items-center">
                                        <div class="col-md-4">
                                            <h6 class="mb-1"><?php echo htmlspecialchars($order['item_name']); ?></h6>
                                            <small class="text-muted">Table <?php echo htmlspecialchars($order['table_number']); ?></small>
                                            <div class="mt-1">
                                                <span class="badge bg-secondary"><?php echo $order['quantity']; ?>x</span>
                                            </div>
                                            <?php if ($order['special_instructions']): ?>
                                                <div class="special-instructions">
                                                    <i class="fas fa-info-circle me-1"></i>
                                                    <?php echo htmlspecialchars($order['special_instructions']); ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="col-md-4">
                                            <small class="text-muted"><?php echo htmlspecialchars($order['item_description']); ?></small>
                                        </div>
                                        <div class="col-md-4 text-end">
                                            <form method="POST" action="" class="d-inline">
                                                <input type="hidden" name="order_item_id" value="<?php echo $order['id']; ?>">
                                                <input type="hidden" name="status" value="preparing">
                                                <button type="submit" class="btn btn-primary btn-sm">
                                                    <i class="fas fa-play me-1"></i> Start Preparing
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Preparing Orders -->
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-utensils me-2"></i>Preparing Orders
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($preparingOrders)): ?>
                            <p class="text-muted">No orders being prepared.</p>
                        <?php else: ?>
                            <?php foreach ($preparingOrders as $order): ?>
                                <div class="order-item preparing">
                                    <div class="row align-items-center">
                                        <div class="col-md-4">
                                            <h6 class="mb-1"><?php echo htmlspecialchars($order['item_name']); ?></h6>
                                            <small class="text-muted">Table <?php echo htmlspecialchars($order['table_number']); ?></small>
                                            <div class="mt-1">
                                                <span class="badge bg-secondary"><?php echo $order['quantity']; ?>x</span>
                                            </div>
                                            <?php if ($order['special_instructions']): ?>
                                                <div class="special-instructions">
                                                    <i class="fas fa-info-circle me-1"></i>
                                                    <?php echo htmlspecialchars($order['special_instructions']); ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="col-md-4">
                                            <small class="text-muted"><?php echo htmlspecialchars($order['item_description']); ?></small>
                                        </div>
                                        <div class="col-md-4 text-end">
                                            <form method="POST" action="" class="d-inline">
                                                <input type="hidden" name="order_item_id" value="<?php echo $order['id']; ?>">
                                                <input type="hidden" name="status" value="ready">
                                                <button type="submit" class="btn btn-success btn-sm">
                                                    <i class="fas fa-check me-1"></i> Mark Ready
                                                </button>
                                            </form>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-refresh the page every 30 seconds
        setTimeout(function() {
            location.reload();
        }, 30000);
    </script>
</body>
</html> 