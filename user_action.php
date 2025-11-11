<?php
require_once 'config.php';
requireLogin();
requireRole(ROLE_ADMIN);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'delete':
            if (isset($_POST['id'])) {
                try {
                    // Check if user is trying to delete themselves
                    if ($_POST['id'] == $_SESSION['user_id']) {
                        $_SESSION['error'] = "You cannot delete your own account.";
                        header('Location: users.php');
                        exit();
                    }

                    // Check if user exists
                    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
                    $stmt->execute([$_POST['id']]);
                    $user = $stmt->fetch();

                    if (!$user) {
                        $_SESSION['error'] = "User not found.";
                        header('Location: users.php');
                        exit();
                    }

                    // Delete the user
                    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
                    $stmt->execute([$_POST['id']]);
                    
                    $_SESSION['success'] = "User deleted successfully!";
                } catch (PDOException $e) {
                    $_SESSION['error'] = "Error deleting user: " . $e->getMessage();
                }
            }
            break;
    }
    
    header('Location: users.php');
    exit();
} 