<?php
require_once 'config.php';
requireLogin();
requireRole(ROLE_WAITER);

// Get JSON data
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['table_id']) || !isset($data['status'])) {
    echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
    exit();
}

$tableId = $data['table_id'];
$status = $data['status'];

// Validate status
$validStatuses = ['available', 'occupied', 'reserved'];
if (!in_array($status, $validStatuses)) {
    echo json_encode(['success' => false, 'message' => 'Invalid status']);
    exit();
}

try {
    // Update table status
    $stmt = $conn->prepare("UPDATE tables SET status = ? WHERE id = ?");
    $stmt->execute([$status, $tableId]);

    // If marking as available, check if there are any active orders
    if ($status === 'available') {
        $stmt = $conn->prepare("
            SELECT COUNT(*) FROM orders 
            WHERE table_id = ? AND status != 'completed'
        ");
        $stmt->execute([$tableId]);
        $activeOrders = $stmt->fetchColumn();

        if ($activeOrders > 0) {
            // Revert status if there are active orders
            $stmt = $conn->prepare("UPDATE tables SET status = 'occupied' WHERE id = ?");
            $stmt->execute([$tableId]);
            echo json_encode(['success' => false, 'message' => 'Cannot mark table as available while it has active orders']);
            exit();
        }
    }

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
} 