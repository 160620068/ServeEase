<?php
require_once 'config.php';
requireLogin();
requireRole(ROLE_WAITER);

// Get table ID and order ID from URL
$tableId = $_GET['table_id'] ?? null;
$orderId = $_GET['order_id'] ?? null;
$existingOrder = null;

if (!$tableId) {
    header('Location: tables.php');
    exit();
}

// Get table details
$stmt = $conn->prepare("SELECT * FROM tables WHERE id = ?");
$stmt->execute([$tableId]);
$table = $stmt->fetch();

if (!$table) {
    header('Location: tables.php');
    exit();
}

// If order ID is provided, get existing order details
if ($orderId) {
    $stmt = $conn->prepare("
        SELECT o.*, oi.menu_item_id, oi.quantity, oi.special_instructions 
        FROM orders o 
        LEFT JOIN order_items oi ON o.id = oi.order_id 
        WHERE o.id = ? AND o.status IN ('pending', 'preparing')
    ");
    $stmt->execute([$orderId]);
    $existingOrderItems = $stmt->fetchAll();
    
    if (!empty($existingOrderItems)) {
        $existingOrder = [
            'id' => $existingOrderItems[0]['id'],
            'status' => $existingOrderItems[0]['status'],
            'items' => []
        ];
        foreach ($existingOrderItems as $item) {
            if ($item['menu_item_id']) {
                $existingOrder['items'][$item['menu_item_id']] = [
                    'quantity' => $item['quantity'],
                    'instructions' => $item['special_instructions']
                ];
            }
        }
    }
}

// Get menu categories
$stmt = $conn->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll();

// Get menu items
$stmt = $conn->query("
    SELECT mi.*, c.name as category_name 
    FROM menu_items mi 
    JOIN categories c ON mi.category_id = c.id 
    WHERE mi.is_available = 1 
    ORDER BY c.name, mi.name
");
$menuItems = $stmt->fetchAll();

// Group menu items by category
$itemsByCategory = [];
foreach ($menuItems as $item) {
    $itemsByCategory[$item['category_name']][] = $item;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check if any items are selected
    $hasItems = false;
    foreach ($_POST['items'] ?? [] as $quantity) {
        if ($quantity > 0) {
            $hasItems = true;
            break;
        }
    }

    if (!$hasItems) {
        $error = 'Please select at least one item to place the order.';
    } else {
        try {
            $conn->beginTransaction();

            if ($existingOrder) {
                // Adding items to existing order
                $totalAmount = 0;
                
                // Calculate new total including existing items
                $stmt = $conn->prepare("SELECT total_amount FROM orders WHERE id = ?");
                $stmt->execute([$orderId]);
                $totalAmount = $stmt->fetchColumn();

                // Add new order items
                foreach ($_POST['items'] as $itemId => $quantity) {
                    if ($quantity > 0) {
                        // Get item price
                        $stmt = $conn->prepare("SELECT price FROM menu_items WHERE id = ?");
                        $stmt->execute([$itemId]);
                        $item = $stmt->fetch();

                        // Check if item already exists in order
                        $stmt = $conn->prepare("
                            SELECT id, quantity FROM order_items 
                            WHERE order_id = ? AND menu_item_id = ?
                        ");
                        $stmt->execute([$orderId, $itemId]);
                        $existingItem = $stmt->fetch();

                        if ($existingItem) {
                            // Update existing item
                            $stmt = $conn->prepare("
                                UPDATE order_items 
                                SET quantity = quantity + ?, 
                                    special_instructions = COALESCE(?, special_instructions)
                                WHERE id = ?
                            ");
                            $stmt->execute([
                                $quantity,
                                $_POST['instructions'][$itemId] ?? null,
                                $existingItem['id']
                            ]);
                        } else {
                            // Add new item
                            $stmt = $conn->prepare("
                                INSERT INTO order_items (order_id, menu_item_id, quantity, unit_price, special_instructions) 
                                VALUES (?, ?, ?, ?, ?)
                            ");
                            $stmt->execute([
                                $orderId,
                                $itemId,
                                $quantity,
                                $item['price'],
                                $_POST['instructions'][$itemId] ?? null
                            ]);
                        }

                        $totalAmount += $item['price'] * $quantity;
                    }
                }

                // Update order total
                $stmt = $conn->prepare("UPDATE orders SET total_amount = total_amount + ? WHERE id = ?");
                $stmt->execute([$totalAmount, $orderId]);

            } else {
                // Create new order
                $stmt = $conn->prepare("
                    INSERT INTO orders (table_id, waiter_id, status, total_amount) 
                    VALUES (?, ?, 'pending', 0)
                ");
                $stmt->execute([$tableId, $_SESSION['user_id']]);
                $orderId = $conn->lastInsertId();

                $totalAmount = 0;

                // Add order items
                foreach ($_POST['items'] as $itemId => $quantity) {
                    if ($quantity > 0) {
                        // Get item price
                        $stmt = $conn->prepare("SELECT price FROM menu_items WHERE id = ?");
                        $stmt->execute([$itemId]);
                        $item = $stmt->fetch();

                        // Add order item
                        $stmt = $conn->prepare("
                            INSERT INTO order_items (order_id, menu_item_id, quantity, unit_price, special_instructions) 
                            VALUES (?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([
                            $orderId,
                            $itemId,
                            $quantity,
                            $item['price'],
                            $_POST['instructions'][$itemId] ?? null
                        ]);

                        $totalAmount += $item['price'] * $quantity;
                    }
                }

                // Update order total
                $stmt = $conn->prepare("UPDATE orders SET total_amount = ? WHERE id = ?");
                $stmt->execute([$totalAmount, $orderId]);
            }

            $conn->commit();

            // Redirect to order details page
            header("Location: order.php?id=" . ($orderId ?? $conn->lastInsertId()));
            exit();

        } catch (Exception $e) {
            $conn->rollBack();
            $error = 'Error ' . ($existingOrder ? 'updating' : 'creating') . ' order: ' . $e->getMessage();
        }
    }
}

$pageTitle = $existingOrder ? 'Add to Order #' . $existingOrder['id'] : 'New Order';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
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
        .menu-item {
            border: 1px solid #dee2e6;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            transition: all 0.3s ease;
            background: white;
        }
        
        .menu-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .menu-item-image {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 8px;
            margin-right: 15px;
        }
        
        .no-image-placeholder {
            width: 120px;
            height: 120px;
            background-color: #f8f9fa;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #adb5bd;
            margin-right: 15px;
        }
        
        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .quantity-btn {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            border: none;
            background: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
            color: #343a40;
        }
        
        .quantity-btn.minus {
            background-color: #ffe5e5;
            color: #dc3545;
        }
        
        .quantity-btn.plus {
            background-color: #e5f7e5;
            color: #28a745;
        }
        
        .quantity-btn:hover {
            transform: scale(1.1);
        }
        
        .quantity-btn.minus:hover {
            background-color: #ffd1d1;
        }
        
        .quantity-btn.plus:hover {
            background-color: #d1f7d1;
        }
        
        .quantity-input {
            width: 60px;
            text-align: center;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 5px;
        }
        
        .category-tabs {
            overflow-x: auto;
            white-space: nowrap;
            margin-bottom: 20px;
            padding: 10px 0;
        }
        
        .category-tab {
            display: inline-block;
            padding: 8px 16px;
            margin-right: 10px;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            color: #495057;
        }
        
        .category-tab:hover {
            background: #e9ecef;
            transform: translateY(-2px);
        }
        
        .category-tab.active {
            background: #4e73df;
            color: white;
            border-color: #4e73df;
            box-shadow: 0 2px 8px rgba(78, 115, 223, 0.3);
        }
        
        .special-instructions {
            margin-top: 10px;
            display: none;
        }
        
        .show-instructions .special-instructions {
            display: block;
        }
        
        .instructions-toggle {
            color: #4e73df;
            cursor: pointer;
            font-size: 0.9rem;
            transition: all 0.2s ease;
        }
        
        .instructions-toggle:hover {
            color: #36b9cc;
        }
        
        .cart-preview {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: linear-gradient(45deg, #4e73df, #36b9cc);
            color: white;
            padding: 15px 25px;
            border-radius: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            cursor: pointer;
            z-index: 1000;
            transition: all 0.3s ease;
            border: none;
        }
        
        .cart-preview:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.3);
            background: linear-gradient(45deg, #36b9cc, #4e73df);
        }
        
        @media (max-width: 768px) {
            .menu-item-image, .no-image-placeholder {
                width: 80px;
                height: 80px;
            }
            
            .quantity-controls {
                margin-top: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <button class="mobile-nav-toggle d-md-none" type="button">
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
                <div class="container-fluid px-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <div class="d-flex align-items-center gap-3">
                                <h2><?php echo $existingOrder ? 'Add to Order #' . $existingOrder['id'] : 'New Order'; ?> - Table <?php echo htmlspecialchars($table['table_number']); ?></h2>
                                <?php if (!$existingOrder): ?>
                                    <?php
                                    // Get pending/preparing orders for this table
                                    $stmt = $conn->prepare("
                                        SELECT id, status, created_at 
                                        FROM orders 
                                        WHERE table_id = ? 
                                        AND status IN ('pending', 'preparing')
                                        AND payment_status = 'unpaid'
                                        ORDER BY created_at DESC
                                    ");
                                    $stmt->execute([$tableId]);
                                    $activeOrders = $stmt->fetchAll();
                                    if (!empty($activeOrders)): ?>
                                        <div class="dropdown">
                                            <button class="btn btn-outline-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                                <i class="fas fa-edit me-2"></i>Edit Existing Order
                                            </button>
                                            <ul class="dropdown-menu">
                                                <?php foreach ($activeOrders as $order): ?>
                                                    <li>
                                                        <a class="dropdown-item" href="?table_id=<?php echo $tableId; ?>&order_id=<?php echo $order['id']; ?>">
                                                            Order #<?php echo $order['id']; ?> 
                                                            <span class="badge bg-<?php echo $order['status'] === 'pending' ? 'warning' : 'info'; ?> ms-2">
                                                                <?php echo ucfirst($order['status']); ?>
                                                            </span>
                                                            <br>
                                                            <small class="text-muted">
                                                                Created: <?php echo date('h:i A', strtotime($order['created_at'])); ?>
                                                            </small>
                                                        </a>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                            <?php if ($existingOrder): ?>
                                <p class="text-muted mb-0">
                                    Current Status: <span class="badge bg-<?php echo $existingOrder['status'] === 'pending' ? 'warning' : 'info'; ?>">
                                        <?php echo ucfirst($existingOrder['status']); ?>
                                    </span>
                                    <a href="?table_id=<?php echo $tableId; ?>" class="btn btn-sm btn-outline-primary ms-3">
                                        <i class="fas fa-plus me-2"></i>Create New Order Instead
                                    </a>
                                </p>
                            <?php endif; ?>
                        </div>
                        <div class="dropdown">
                            <button class="btn btn-outline-secondary dropdown-toggle" type="button" id="userDropdown" data-bs-toggle="dropdown">
                                <i class="fas fa-user me-2"></i><?php echo htmlspecialchars($_SESSION['username']); ?>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="profile.php">Profile</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                            </ul>
                        </div>
                    </div>

                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <!-- Category Tabs -->
                    <div class="category-tabs">
                        <?php foreach ($categories as $index => $category): ?>
                            <div class="category-tab <?php echo $index === 0 ? 'active' : ''; ?>" 
                                 data-category="<?php echo htmlspecialchars($category['name']); ?>">
                                <?php echo htmlspecialchars($category['name']); ?>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <form method="POST" action="" id="orderForm">
                        <?php foreach ($categories as $category): ?>
                            <div class="category-items" data-category="<?php echo htmlspecialchars($category['name']); ?>" 
                                 style="<?php echo $category === reset($categories) ? '' : 'display: none;'; ?>">
                                <?php if (isset($itemsByCategory[$category['name']])): ?>
                                    <?php foreach ($itemsByCategory[$category['name']] as $item): ?>
                                        <div class="menu-item">
                                            <div class="d-flex flex-wrap">
                                                <!-- Item Image -->
                                                <?php if ($item['image_data']): ?>
                                                    <img src="data:<?php echo $item['image_type']; ?>;base64,<?php echo base64_encode($item['image_data']); ?>"
                                                         alt="<?php echo htmlspecialchars($item['name']); ?>"
                                                         class="menu-item-image">
                                                <?php else: ?>
                                                    <div class="no-image-placeholder">
                                                        <i class="fas fa-utensils fa-2x"></i>
                                                    </div>
                                                <?php endif; ?>

                                                <!-- Item Details -->
                                                <div class="flex-grow-1">
                                                    <div class="d-flex justify-content-between align-items-start">
                                                        <div>
                                                            <h5 class="mb-1"><?php echo htmlspecialchars($item['name']); ?></h5>
                                                            <p class="text-muted mb-2"><?php echo htmlspecialchars($item['description']); ?></p>
                                                            <h6 class="mb-0">₹<?php echo number_format($item['price'], 2); ?></h6>
                                                        </div>
                                                        <div class="quantity-controls">
                                                            <button type="button" class="quantity-btn minus" onclick="updateQuantity(<?php echo $item['id']; ?>, -1)">
                                                                <i class="fas fa-minus"></i>
                                                            </button>
                                                            <input type="number" 
                                                                   class="quantity-input" 
                                                                   name="items[<?php echo $item['id']; ?>]" 
                                                                   value="0" 
                                                                   min="0" 
                                                                   data-price="<?php echo $item['price']; ?>"
                                                                   onchange="updateTotal()">
                                                            <button type="button" class="quantity-btn plus" onclick="updateQuantity(<?php echo $item['id']; ?>, 1)">
                                                                <i class="fas fa-plus"></i>
                                                            </button>
                                                        </div>
                                                    </div>
                                                    
                                                    <!-- Special Instructions -->
                                                    <div class="mt-2">
                                                        <span class="instructions-toggle" onclick="toggleInstructions(this)">
                                                            <i class="fas fa-plus-circle"></i> Add Special Instructions
                                                        </span>
                                                        <div class="special-instructions">
                                                            <input type="text" 
                                                                   class="form-control form-control-sm" 
                                                                   name="instructions[<?php echo $item['id']; ?>]" 
                                                                   placeholder="Enter special instructions">
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p class="text-muted">No items available in this category.</p>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>

                        <!-- Cart Preview -->
                        <div class="cart-preview" onclick="validateAndSubmit()">
                            <i class="fas fa-shopping-cart me-2"></i>
                            <?php echo $existingOrder ? 'Add Items' : 'Place Order'; ?> (₹<span id="totalAmount">0.00</span>)
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Category tabs
        document.querySelectorAll('.category-tab').forEach(tab => {
            tab.addEventListener('click', function() {
                // Update active tab
                document.querySelectorAll('.category-tab').forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                
                // Show corresponding items
                const category = this.dataset.category;
                document.querySelectorAll('.category-items').forEach(items => {
                    items.style.display = items.dataset.category === category ? 'block' : 'none';
                });
            });
        });

        // Quantity controls
        function updateQuantity(itemId, change) {
            const input = document.querySelector(`input[name="items[${itemId}]"]`);
            const newValue = Math.max(0, parseInt(input.value) + change);
            input.value = newValue;
            updateTotal();
        }

        // Update total amount
        function updateTotal() {
            let total = 0;
            document.querySelectorAll('.quantity-input').forEach(input => {
                const price = parseFloat(input.dataset.price);
                const quantity = parseInt(input.value) || 0;
                total += price * quantity;
            });
            document.getElementById('totalAmount').textContent = total.toFixed(2);
        }

        // Toggle special instructions
        function toggleInstructions(element) {
            const menuItem = element.closest('.menu-item');
            const instructionsDiv = menuItem.querySelector('.special-instructions');
            const icon = element.querySelector('i');
            
            if (instructionsDiv.style.display === 'block') {
                instructionsDiv.style.display = 'none';
                icon.classList.replace('fa-minus-circle', 'fa-plus-circle');
            } else {
                instructionsDiv.style.display = 'block';
                icon.classList.replace('fa-plus-circle', 'fa-minus-circle');
            }
        }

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

        // Pre-fill existing order items if any
        <?php if ($existingOrder): ?>
        window.addEventListener('DOMContentLoaded', function() {
            <?php foreach ($existingOrder['items'] as $itemId => $item): ?>
            const input = document.querySelector(`input[name="items[<?php echo $itemId; ?>]"]`);
            if (input) {
                input.value = <?php echo $item['quantity']; ?>;
                if (<?php echo !empty($item['instructions']) ? 'true' : 'false'; ?>) {
                    const menuItem = input.closest('.menu-item');
                    const instructionsDiv = menuItem.querySelector('.special-instructions');
                    const instructionsInput = instructionsDiv.querySelector('input');
                    const instructionsToggle = menuItem.querySelector('.instructions-toggle');
                    
                    instructionsDiv.style.display = 'block';
                    instructionsInput.value = <?php echo json_encode($item['instructions']); ?>;
                    instructionsToggle.querySelector('i').classList.replace('fa-plus-circle', 'fa-minus-circle');
                }
            }
            <?php endforeach; ?>
            updateTotal();
        });
        <?php endif; ?>

        // Add form validation
        function validateAndSubmit() {
            let hasItems = false;
            document.querySelectorAll('.quantity-input').forEach(input => {
                if (parseInt(input.value) > 0) {
                    hasItems = true;
                }
            });

            if (!hasItems) {
                alert('Please select at least one item to proceed.');
                return;
            }

            document.getElementById('orderForm').submit();
        }
    </script>
</body>
</html> 