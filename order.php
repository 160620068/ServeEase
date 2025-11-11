<?php
require_once 'config.php';
requireLogin();

// Get order ID from URL
$orderId = $_GET['id'] ?? null;
if (!$orderId) {
    header('Location: index.php');
    exit();
}

// Get order details
$stmt = $conn->prepare("
    SELECT o.*, 
           t.table_number, 
           u.full_name as waiter_name,
           COALESCE(o.payment_status, 'unpaid') as payment_status
    FROM orders o 
    JOIN tables t ON o.table_id = t.id 
    JOIN users u ON o.waiter_id = u.id 
    WHERE o.id = ?
");
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: index.php');
    exit();
}

// Ensure payment_status has a default value
$order['payment_status'] = $order['payment_status'] ?? 'unpaid';

// Get order items
$stmt = $conn->prepare("
    SELECT oi.*, mi.name as item_name, mi.description as item_description 
    FROM order_items oi 
    JOIN menu_items mi ON oi.menu_item_id = mi.id 
    WHERE oi.order_id = ?
");
$stmt->execute([$orderId]);
$orderItems = $stmt->fetchAll();

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status'])) {
    try {
        $conn->beginTransaction();

        // Update order status
        $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->execute([$_POST['status'], $orderId]);

        // If marking as completed, update table status
        if ($_POST['status'] === 'completed') {
            $stmt = $conn->prepare("UPDATE tables SET status = 'available' WHERE id = ?");
            $stmt->execute([$order['table_id']]);
        }

        $conn->commit();
        header("Location: order.php?id=$orderId");
        exit();

    } catch (Exception $e) {
        $conn->rollBack();
        $error = 'Error updating order status: ' . $e->getMessage();
    }
}

// Handle payment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['payment_method'])) {
    try {
        $conn->beginTransaction();

        // Create payment record
        $stmt = $conn->prepare("
            INSERT INTO payments (order_id, amount, payment_method, status) 
            VALUES (?, ?, ?, 'completed')
        ");
        $stmt->execute([
            $orderId,
            $order['total_amount'],
            $_POST['payment_method']
        ]);

        // Update order payment status
        $stmt = $conn->prepare("UPDATE orders SET payment_status = 'paid', status = 'completed' WHERE id = ?");
        $stmt->execute([$orderId]);

        // Free the table
        $stmt = $conn->prepare("UPDATE tables SET status = 'available' WHERE id = ?");
        $stmt->execute([$order['table_id']]);

        $conn->commit();
        header("Location: order.php?id=$orderId");
        exit();

    } catch (Exception $e) {
        $conn->rollBack();
        $error = 'Error processing payment: ' . $e->getMessage();
    }
}

$pageTitle = 'Order Details';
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
            border-bottom: 1px solid #dee2e6;
            padding: 15px 0;
        }
        .order-item:last-child {
            border-bottom: none;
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
                            <a class="nav-link" href="tables.php">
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
                    <h2>Order #<?php echo $order['id']; ?></h2>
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

                <div class="row">
                    <!-- Order Details -->
                    <div class="col-md-8">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Order Details</h5>
                            </div>
                            <div class="card-body">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <p class="mb-1"><strong>Table:</strong> <?php echo htmlspecialchars($order['table_number']); ?></p>
                                        <p class="mb-1"><strong>Waiter:</strong> <?php echo htmlspecialchars($order['waiter_name']); ?></p>
                                        <p class="mb-1"><strong>Date:</strong> <?php echo date('M d, Y H:i', strtotime($order['created_at'])); ?></p>
                                    </div>
                                    <div class="col-md-6 text-md-end">
                                        <p class="mb-2">
                                            <strong>Status:</strong> 
                                            <span class="status-badge <?php echo htmlspecialchars($order['status']); ?>">
                                                <?php if ($order['status'] === 'pending'): ?>
                                                    <i class="fas fa-clock"></i>
                                                <?php elseif ($order['status'] === 'preparing'): ?>
                                                    <i class="fas fa-utensils"></i>
                                                <?php elseif ($order['status'] === 'ready'): ?>
                                                    <i class="fas fa-check-circle"></i>
                                                <?php elseif ($order['status'] === 'completed'): ?>
                                                    <i class="fas fa-check-double"></i>
                                                <?php endif; ?>
                                                <?php echo ucfirst($order['status']); ?>
                                            </span>
                                        </p>
                                        <p class="mb-1">
                                            <strong>Payment:</strong> 
                                            <span class="status-badge <?php echo htmlspecialchars($order['payment_status']); ?>">
                                                <i class="fas <?php echo $order['payment_status'] === 'paid' ? 'fa-check-circle' : 'fa-clock'; ?>"></i>
                                                <?php echo ucfirst($order['payment_status']); ?>
                                            </span>
                                        </p>
                                        <?php if ($order['status'] !== 'completed' && $order['status'] !== 'cancelled'): ?>
                                            <div class="mt-3">
                                                <a href="new_order.php?table_id=<?php echo $order['table_id']; ?>&order_id=<?php echo $order['id']; ?>" 
                                                   class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-plus me-2"></i>Add More Items
                                                </a>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <h6 class="mb-3">Order Items</h6>
                                <?php foreach ($orderItems as $item): ?>
                                    <div class="order-item">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <h6 class="mb-1"><?php echo htmlspecialchars($item['item_name']); ?></h6>
                                                <small class="text-muted"><?php echo htmlspecialchars($item['item_description']); ?></small>
                                                <?php if ($item['special_instructions']): ?>
                                                    <div class="mt-1">
                                                        <small class="text-danger">
                                                            <i class="fas fa-info-circle me-1"></i>
                                                            <?php echo htmlspecialchars($item['special_instructions']); ?>
                                                        </small>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="col-md-3 text-center">
                                                <span class="badge bg-secondary"><?php echo $item['quantity']; ?>x</span>
                                            </div>
                                            <div class="col-md-3 text-end">
                                                $<?php echo number_format($item['unit_price'] * $item['quantity'], 2); ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>

                                <div class="row mt-3">
                                    <div class="col-md-6">
                                        <h5 class="mb-0">Total Amount: ₹<?php echo number_format($order['total_amount'], 2); ?></h5>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Order Actions -->
                    <div class="col-md-4">
                        <?php if ($order['status'] !== 'completed'): ?>
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">Update Status</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST" action="">
                                        <div class="mb-3">
                                            <label class="form-label">New Status</label>
                                            <select name="status" class="form-select">
                                                <?php if ($order['status'] === 'pending'): ?>
                                                    <option value="preparing">Preparing</option>
                                                <?php elseif ($order['status'] === 'preparing'): ?>
                                                    <option value="ready">Ready to Serve</option>
                                                <?php elseif ($order['status'] === 'ready'): ?>
                                                    <option value="completed">Completed</option>
                                                <?php endif; ?>
                                            </select>
                                        </div>
                                        <button type="submit" class="btn btn-primary w-100">
                                            <i class="fas fa-sync me-2"></i> Update Status
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($order['payment_status'] !== 'paid'): ?>
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">Process Payment</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST" action="">
                                        <div class="mb-3">
                                            <label class="form-label">Payment Method</label>
                                            <select name="payment_method" class="form-select" required>
                                                <option value="">Select Payment Method</option>
                                                <option value="cash">Cash</option>
                                                <option value="card">Card</option>
                                                <option value="upi">UPI</option>
                                            </select>
                                        </div>
                                        <div class="mb-3 transaction-id-field" style="display: none;">
                                            <label class="form-label">Transaction ID</label>
                                            <input type="text" name="transaction_id" class="form-control" placeholder="Enter transaction ID">
                                            <small class="text-muted">Required for Card and UPI payments</small>
                                        </div>
                                        <button type="submit" class="btn btn-success w-100">
                                            <i class="fas fa-money-bill-wave me-2"></i> Process Payment
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Add this to your existing JavaScript
    document.addEventListener('DOMContentLoaded', function() {
        const paymentMethodSelect = document.querySelector('select[name="payment_method"]');
        const transactionIdField = document.querySelector('.transaction-id-field');
        
        if (paymentMethodSelect) {
            paymentMethodSelect.addEventListener('change', function() {
                if (this.value === 'card' || this.value === 'upi') {
                    transactionIdField.style.display = 'block';
                    transactionIdField.querySelector('input').required = true;
                } else {
                    transactionIdField.style.display = 'none';
                    transactionIdField.querySelector('input').required = false;
                }
            });
        }
    });
    </script>
</body>
</html> 