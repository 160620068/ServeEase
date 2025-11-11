<?php
require_once 'config.php';

if (!isset($_SESSION['user_id']) || getUserRole($_SESSION['user_id']) !== ROLE_ADMIN) {
    header('Location: login.php');
    exit();
}

// Fetch categories
$stmt = $conn->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll();

// Fetch menu items with categories
$stmt = $conn->query("
    SELECT m.*, c.name as category_name 
    FROM menu_items m 
    JOIN categories c ON m.category_id = c.id 
    ORDER BY c.name, m.name
");
$menu_items = $stmt->fetchAll();

// Get item for editing if edit_id is set
$edit_item = null;
if (isset($_GET['edit_id'])) {
    $stmt = $conn->prepare("SELECT * FROM menu_items WHERE id = ?");
    $stmt->execute([$_GET['edit_id']]);
    $edit_item = $stmt->fetch();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu Management - <?php echo SITE_NAME; ?></title>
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
        .menu-item-image {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
        }
        .no-image-placeholder {
            width: 80px;
            height: 80px;
            background-color: #e9ecef;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #6c757d;
            font-size: 12px;
        }
        .card {
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            border: none;
            margin-bottom: 2rem;
        }
        .card-header {
            background-color: #f8f9fa;
            border-bottom: 1px solid #e9ecef;
        }
        .table th {
            background-color: #f8f9fa;
        }
        .btn-group-sm > .btn {
            margin-right: 0.25rem;
        }
        .alert {
            margin-bottom: 1.5rem;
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
                            <a class="nav-link active" href="menu.php">
                                <i class="fas fa-list me-2"></i> Menu Management
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="users.php">
                                <i class="fas fa-users me-2"></i> User Management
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

            <!-- Main content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Menu Management</h2>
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

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                

                <!-- Menu Items Table Card -->
                <div class="card">
                    <div class="card-header py-3">
                        <h5 class="mb-0">Menu Items</h5>
                    </div>
                    <div class="card-body">
                <div class="table-responsive">
                            <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Name</th>
                                <th>Description</th>
                                <th>Price</th>
                                <th>Category</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($menu_items as $item): ?>
                            <tr>
                                <td>
                                    <?php if ($item['image_data']): ?>
                                        <div style="width: 80px; height: 80px; overflow: hidden;">
                                            <img src="data:<?php echo $item['image_type']; ?>;base64,<?php echo base64_encode($item['image_data']); ?>"
                                                 alt="<?php echo htmlspecialchars($item['name']); ?>"
                                                 style="width: 100%; height: 100%; object-fit: cover;">
                                        </div>
                                    <?php else: ?>
                                        <div class="no-image-placeholder">
                                            No Image
                                        </div>
                                    <?php endif; ?>
                                </td>
                                        <td><strong><?php echo htmlspecialchars($item['name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($item['description']); ?></td>
                                <td>₹<?php echo number_format($item['price'], 2); ?></td>
                                <td><?php echo htmlspecialchars($item['category_name']); ?></td>
                                <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="menu.php?edit_id=<?php echo $item['id']; ?>" 
                                                   class="btn btn-primary">Edit</a>
                                    <form action="menu_action.php" method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
                                                    <button type="submit" class="btn btn-danger" 
                                                onclick="return confirm('Are you sure you want to delete this item?');">
                                            Delete
                                        </button>
                                    </form>
                                            </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                        </div>
                    </div>
                </div>

                <!-- Add/Edit Form Card -->
                <div class="card">
                    <div class="card-header py-3">
                        <h5 class="mb-0"><?php echo $edit_item ? 'Edit Menu Item' : 'Add New Menu Item'; ?></h5>
                    </div>
                    <div class="card-body">
                        <form action="menu_action.php" method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="<?php echo $edit_item ? 'edit' : 'add'; ?>">
                            <?php if ($edit_item): ?>
                                <input type="hidden" name="id" value="<?php echo $edit_item['id']; ?>">
                            <?php endif; ?>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Item Name</label>
                                    <input type="text" class="form-control" name="name" 
                                           value="<?php echo $edit_item ? htmlspecialchars($edit_item['name']) : ''; ?>" required>
                                </div>
                                
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Price (₹)</label>
                                    <input type="number" step="0.01" class="form-control" name="price" 
                                           value="<?php echo $edit_item ? $edit_item['price'] : ''; ?>" required>
                            </div>

                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Category</label>
                                    <select class="form-control" name="category_id" required>
                                        <?php foreach ($categories as $category): ?>
                                            <option value="<?php echo $category['id']; ?>" 
                                                <?php echo ($edit_item && $edit_item['category_id'] == $category['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($category['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <textarea class="form-control" name="description" rows="3" required><?php echo $edit_item ? htmlspecialchars($edit_item['description']) : ''; ?></textarea>
                                </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Item Image</label>
                                    <input type="file" class="form-control" name="item_image" accept="image/*">
                                    <div class="form-text">Accepted formats: JPG, PNG, GIF</div>
                                </div>

                                    <?php if ($edit_item && $edit_item['image_data']): ?>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Current Image</label>
                                    <div>
                                        <img src="data:<?php echo $edit_item['image_type']; ?>;base64,<?php echo base64_encode($edit_item['image_data']); ?>"
                                             alt="Current image"
                                             style="max-width: 200px; max-height: 200px; object-fit: cover;">
                                        <div class="form-text">Upload new image to replace current one</div>
                                    </div>
                                </div>
                                    <?php endif; ?>
                            </div>

                            <div class="mt-3">
                                <button type="submit" class="btn btn-primary">
                                    <?php echo $edit_item ? 'Update Item' : 'Add Item'; ?>
                                </button>
                                <?php if ($edit_item): ?>
                                    <a href="menu.php" class="btn btn-secondary">Cancel</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 