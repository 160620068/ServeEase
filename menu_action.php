<?php
require_once 'config.php';

if (!isset($_SESSION['user_id']) || getUserRole($_SESSION['user_id']) !== ROLE_ADMIN) {
    header('Location: login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'add':
        case 'edit':
            $name = $_POST['name'] ?? '';
            $description = $_POST['description'] ?? '';
            $price = $_POST['price'] ?? 0;
            $category_id = $_POST['category_id'] ?? '';
            $id = $_POST['id'] ?? null;

            $image_data = null;
            $image_type = null;

            if (isset($_FILES['item_image']) && $_FILES['item_image']['error'] === UPLOAD_ERR_OK) {
                $image_data = file_get_contents($_FILES['item_image']['tmp_name']);
                $image_type = $_FILES['item_image']['type'];
                
                // Validate image
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
                if (!in_array($image_type, $allowed_types)) {
                    $_SESSION['error'] = "Invalid image type. Only JPG, PNG, and GIF are allowed.";
                    header('Location: menu.php');
                    exit();
                }
                
                // Resize image if too large
                if ($_FILES['item_image']['size'] > 500000) { // 500KB limit
                    $image = imagecreatefromstring($image_data);
                    $width = imagesx($image);
                    $height = imagesy($image);
                    
                    // Calculate new dimensions
                    $new_width = 800;
                    $new_height = floor($height * ($new_width / $width));
                    
                    // Create new image
                    $new_image = imagecreatetruecolor($new_width, $new_height);
                    imagecopyresampled($new_image, $image, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
                    
                    // Capture the resized image
                    ob_start();
                    imagejpeg($new_image, null, 80);
                    $image_data = ob_get_clean();
                    
                    // Clean up
                    imagedestroy($image);
                    imagedestroy($new_image);
                }
                
                error_log("Image successfully read. Size: " . strlen($image_data) . " bytes");
            }

            try {
                if ($action === 'add') {
                    $stmt = $conn->prepare("INSERT INTO menu_items (name, description, price, category_id, image_data, image_type) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$name, $description, $price, $category_id, $image_data, $image_type]);
                    $_SESSION['success'] = "Menu item added successfully!";
                } else {
                    if ($image_data) {
                        $stmt = $conn->prepare("UPDATE menu_items SET name = ?, description = ?, price = ?, category_id = ?, image_data = ?, image_type = ? WHERE id = ?");
                        $stmt->execute([$name, $description, $price, $category_id, $image_data, $image_type, $id]);
                    } else {
                        $stmt = $conn->prepare("UPDATE menu_items SET name = ?, description = ?, price = ?, category_id = ? WHERE id = ?");
                        $stmt->execute([$name, $description, $price, $category_id, $id]);
                    }
                    $_SESSION['success'] = "Menu item updated successfully!";
                }
            } catch (PDOException $e) {
                $_SESSION['error'] = "Error: " . $e->getMessage();
            }
            break;

        case 'delete':
            if (isset($_POST['id'])) {
                try {
                    $stmt = $conn->prepare("DELETE FROM menu_items WHERE id = ?");
                    $stmt->execute([$_POST['id']]);
                    $_SESSION['success'] = "Menu item deleted successfully!";
                } catch (PDOException $e) {
                    $_SESSION['error'] = "Error: " . $e->getMessage();
                }
            }
            break;
    }
    
    header('Location: menu.php');
    exit();
} 