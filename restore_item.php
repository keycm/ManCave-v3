<?php
require 'config.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    exit;
}

$id = intval($_POST['id']);
$action = $_POST['action'] ?? 'restore';

if (!$id) {
    echo json_encode(['status' => 'error', 'message' => 'Missing ID']);
    exit;
}

$conn->begin_transaction();

try {
    // Fetch trash row
    $stmt = $conn->prepare("SELECT * FROM trash_bin WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows === 0) throw new Exception("Trash item not found");
    $trash = $res->fetch_assoc();
    $stmt->close();

    if ($action === 'restore') {

        // --- ARTWORKS RESTORE ---
        if ($trash['source'] === 'artworks' || $trash['source'] === 'gallery') {
            $parts = explode('|', $trash['item_name'], 2);
            $title = $parts[0];
            $jsonData = $parts[1] ?? null;
            
            if (!$jsonData) throw new Exception("No data to restore");

            $data = json_decode($jsonData, true);
            
            // Insert back into artworks table
            $stmt = $conn->prepare("INSERT INTO artworks (title, artist, price, description, image_path, status) VALUES (?, ?, ?, ?, ?, ?)");
            // Default description to empty if missing, status to Available
            $desc = $data['description'] ?? '';
            $status = $data['status'] ?? 'Available';
            $price = $data['price'] ?? 0;
            $artist = $data['artist'] ?? 'Unknown';
            $img = $data['image'] ?? $data['image_path'] ?? ''; // Handle legacy naming

            $stmt->bind_param("ssdsss", $title, $artist, $price, $desc, $img, $status);
            $stmt->execute();
            $stmt->close();
        }

        // --- BOOKINGS RESTORE ---
        elseif ($trash['source'] === 'bookings') {
            $stmt = $conn->prepare("UPDATE bookings SET deleted_at=NULL WHERE id=?");
            $stmt->bind_param("i", $trash['item_id']);
            $stmt->execute();
            $stmt->close();
        }
        
        // --- USERS RESTORE (If you ever allow user deletion to trash) ---
        elseif ($trash['source'] === 'users') {
             // Logic for users if needed
        }

        // Delete from trash bin after restore
        $del = $conn->prepare("DELETE FROM trash_bin WHERE id=?");
        $del->bind_param("i", $id);
        $del->execute();
        $del->close();

        $conn->commit();
        echo json_encode(['status' => 'success', 'message' => 'Restored successfully']);
        exit;
    }

    // --- PERMANENT DELETE ---
    elseif ($action === 'permanent_delete') {
        // Delete from trash_bin only (Source items are already gone or marked deleted)
        $stmt = $conn->prepare("DELETE FROM trash_bin WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        $conn->commit();
        echo json_encode(['status' => 'success', 'message' => 'Permanently deleted']);
        exit;
    }

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>