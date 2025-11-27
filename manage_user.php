<?php
session_start();
include 'config.php';
header('Content-Type: application/json');

// --- SECURITY CHECK ---
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        // --- ADD NEW USER ---
        case 'add':
            $username = $_POST['username'] ?? '';
            $email = $_POST['email'] ?? '';
            $password = $_POST['password'] ?? '';
            $role = $_POST['role'] ?? 'user';

            if (empty($username) || empty($email) || empty($password) || empty($role)) {
                throw new Exception('Please fill in all required fields.');
            }
            if (strlen($password) < 8 || !preg_match("/[a-z]/i", $password) || !preg_match("/[0-9]/", $password)) {
                 throw new Exception('Password must be at least 8 characters and include a letter and a number.');
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                 throw new Exception('Invalid email format.');
            }

            // Check if email already exists
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                throw new Exception('An account with this email already exists.');
            }
            $stmt->close();
            
            // Hash password and insert user
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $username, $email, $password_hash, $role);
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true]);
            } else {
                throw new Exception('Failed to create user: ' . $stmt->error);
            }
            $stmt->close();
            break;

        // --- UPDATE EXISTING USER ---
        case 'update':
            $id = $_POST['id'] ?? 0;
            $username = $_POST['username'] ?? '';
            $email = $_POST['email'] ?? '';
            $role = $_POST['role'] ?? 'user';

            if (empty($id) || empty($username) || empty($email) || empty($role)) {
                throw new Exception('Please fill in all required fields.');
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                 throw new Exception('Invalid email format.');
            }
            
            // Check if email is already taken by *another* user
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->bind_param("si", $email, $id);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                throw new Exception('This email is already in use by another account.');
            }
            $stmt->close();

            // Update user
            $stmt = $conn->prepare("UPDATE users SET username = ?, email = ?, role = ? WHERE id = ?");
            $stmt->bind_param("sssi", $username, $email, $role, $id);
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true]);
            } else {
                throw new Exception('Failed to update user: ' . $stmt->error);
            }
            $stmt->close();
            break;

        // --- DELETE USER ---
        case 'delete':
            $id = $_POST['id'] ?? 0;

            if (empty($id)) {
                throw new Exception('Invalid user ID.');
            }

            // *** CRITICAL: Prevent admin from deleting their own account ***
            if ($id == $_SESSION['user_id']) {
                throw new Exception('You cannot delete your own account.');
            }
            
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmt->bind_param("i", $id);
            
            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    echo json_encode(['success' => true, 'message' => 'User deleted successfully.']);
                } else {
                    throw new Exception('User not found or already deleted.');
                }
            } else {
                throw new Exception('Failed to delete user: ' . $stmt->error);
            }
            $stmt->close();
            break;

        default:
            throw new Exception('Invalid action.');
            break;
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>