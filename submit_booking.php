<?php
session_start();
require __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Invalid request method.");
}

// Ensure logged in
if (!isset($_SESSION['username'])) {
    die("You must be logged in to book.");
}

// Get logged in user's ID
$stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE username = ? LIMIT 1");
if (!$stmt) {
    die("Prepare failed: " . mysqli_error($conn));
}
mysqli_stmt_bind_param($stmt, "s", $_SESSION['username']);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($res);
if (!$user) {
    die("Logged-in user not found.");
}
$user_id = (int) $user['id'];

// Collect and validate booking data (you can expand validation)
$service = $_POST['service'] ?? '';
$vehicle_type = $_POST['vehicle_type'] ?? '';
$vehicle_model = $_POST['vehicle_model'] ?? '';
$preferred_date = $_POST['preferred_date'] ?? null;
$full_name = $_POST['full_name'] ?? '';
$phone_number = $_POST['phone_number'] ?? '';
$special_requests = $_POST['special_requests'] ?? '';

$sql = "INSERT INTO bookings (user_id, service, vehicle_type, vehicle_model, preferred_date, full_name, phone_number, special_requests, status, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())";

$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    die("Prepare failed: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, "isssssss",
    $user_id, $service, $vehicle_type, $vehicle_model, $preferred_date,
    $full_name, $phone_number, $special_requests
);

if (!mysqli_stmt_execute($stmt)) {
    die("Insert failed: " . mysqli_stmt_error($stmt));
}

header("Location: index.php?success=1");
exit;
