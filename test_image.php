<?php
require_once 'config.php';

// Get a test item
$stmt = $conn->query("SELECT id, name, image_data, image_type FROM menu_items WHERE image_data IS NOT NULL LIMIT 1");
$item = $stmt->fetch();

if ($item && $item['image_data']) {
    echo "Image found for item: " . $item['name'] . "<br>";
    echo "Image type: " . $item['image_type'] . "<br>";
    echo "Image size: " . strlen($item['image_data']) . " bytes<br>";
} else {
    echo "No images found in database";
}
?> 