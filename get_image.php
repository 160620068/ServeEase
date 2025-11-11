<?php
require_once 'config.php';

if (isset($_GET['id'])) {
    try {
        $stmt = $conn->prepare("SELECT image_data, image_type FROM menu_items WHERE id = ?");
        $stmt->execute([$_GET['id']]);
        $image = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($image && $image['image_data']) {
            // Convert BLOB to base64
            $base64 = base64_encode($image['image_data']);
            
            // Set headers
            header("Content-Type: " . $image['image_type']);
            header("Content-Length: " . strlen(base64_decode($base64)));
            
            // Output image data
            echo base64_decode($base64);
            exit;
        }
    } catch (PDOException $e) {
        error_log("Image fetch error: " . $e->getMessage());
    }
}

// If no image found, return a default image
header("Content-Type: image/png");
readfile("assets/no-image.png"); // Make sure this default image exists 