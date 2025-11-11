<?php
require_once 'config.php';
requireLogin();

// Get JSON data
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['order_id']) || !isset($data['status'])) {
    echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
    exit();
}

try {
    $conn->beginTransaction();

    // Update order status
    $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->execute([$data['status'], $data['order_id']]);

    // If order is marked as paid (completed), update table status to available
    if ($data['status'] === 'paid') {
        // Get table_id for this order
        $stmt = $conn->prepare("SELECT table_id FROM orders WHERE id = ?");
        $stmt->execute([$data['order_id']]);
        $table_id = $stmt->fetchColumn();

        if ($table_id) {
            // Update table status to available
            $stmt = $conn->prepare("UPDATE tables SET status = ? WHERE id = ?");
            $stmt->execute(['available', $table_id]);
        }
    }

    $conn->commit();
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    $conn->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} 