<?php
include 'config.php';

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header('Location: admin.php');
    exit;
}

$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
$action = $_POST['action'] ?? '';

function goAlert($message) {
    $redirect = $_SERVER['HTTP_REFERER'] ?? 'admin.php';
    $escaped = htmlspecialchars($message, ENT_QUOTES);
    echo "<script>alert('$escaped'); window.location.href='$redirect';</script>";
    exit;
}

if ($id <= 0) {
    goAlert('Invalid booking ID');
}

switch ($action) {
case 'approved':
    $stmt = mysqli_prepare($conn, "UPDATE bookings SET status='approved' WHERE id=?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    if (mysqli_stmt_errno($stmt)) goAlert('DB error: ' . mysqli_stmt_error($stmt));

    // Insert notification with service
    $userQ = mysqli_query($conn, "SELECT user_id, service, preferred_date FROM bookings WHERE id=$id");
    if ($userQ && $urow = mysqli_fetch_assoc($userQ)) {
        $uid = $urow['user_id'];
        $service = mysqli_real_escape_string($conn, $urow['service']);
        $date = $urow['preferred_date'];

        $msg = "Your booking for \"$service\" on $date has been approved.";
        mysqli_query($conn, "INSERT INTO notifications (user_id, message) VALUES ($uid, '$msg')");
    }

    goAlert('Booking Approved');
    break;

case 'rejected':
    $stmt = mysqli_prepare($conn, "UPDATE bookings SET status='rejected' WHERE id=?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    if (mysqli_stmt_errno($stmt)) goAlert('DB error: ' . mysqli_stmt_error($stmt));

    // Insert notification with service
    $userQ = mysqli_query($conn, "SELECT user_id, service, preferred_date FROM bookings WHERE id=$id");
    if ($userQ && $urow = mysqli_fetch_assoc($userQ)) {
        $uid = $urow['user_id'];
        $service = mysqli_real_escape_string($conn, $urow['service']);
        $date = $urow['preferred_date'];

        $msg = "Your booking for \"$service\" on $date has been rejected.";
        mysqli_query($conn, "INSERT INTO notifications (user_id, message) VALUES ($uid, '$msg')");
    }

    goAlert('Booking Rejected');
    break;



 case 'delete':
    mysqli_begin_transaction($conn);

    // Fetch booking info
    $sel = mysqli_query($conn, "SELECT * FROM bookings WHERE id=$id FOR UPDATE");
    if (!$sel) { mysqli_rollback($conn); goAlert('DB error: ' . mysqli_error($conn)); }
    $row = mysqli_fetch_assoc($sel);
    if (!$row) { mysqli_rollback($conn); goAlert('Booking not found'); }

    if ($row['deleted_at'] !== null) {
        mysqli_rollback($conn);
        goAlert('Booking already deleted.');
    }

    // Prepare JSON details for Trash Bin
    $details = [
        'service_name' => $row['service'],
        'vehicle_type' => $row['vehicle_type'],
        'vehicle_model' => $row['vehicle_model'],
        'full_name' => $row['full_name'],
        'phone' => $row['phone_number'],
        'special_request' => $row['special_requests'],
        'username' => '',
        'email' => ''
    ];

    // Try to fetch username + email
    $userQ = mysqli_query($conn, "SELECT username, email FROM users WHERE id = " . intval($row['user_id']));
    if ($userQ && $u = mysqli_fetch_assoc($userQ)) {
        $details['username'] = $u['username'];
        $details['email'] = $u['email'];
    }

    $encodedDetails = json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $safeName = mysqli_real_escape_string($conn, $row['full_name'] . '|' . $encodedDetails);

    // Insert into trash_bin
    $ins = mysqli_query($conn, "
        INSERT INTO trash_bin (item_id, item_name, source, deleted_at)
        VALUES ($id, '$safeName', 'bookings', NOW())
    ");
    if (!$ins) { mysqli_rollback($conn); goAlert('DB error inserting trash: ' . mysqli_error($conn)); }

    // Mark booking as deleted
    $upd = mysqli_query($conn, "UPDATE bookings SET deleted_at = NOW() WHERE id = $id");
    if (!$upd) { mysqli_rollback($conn); goAlert('DB error updating booking: ' . mysqli_error($conn)); }

    mysqli_commit($conn);
    goAlert('Booking moved to Trash Bin');
    break;


    case 'restore':
        $upd = mysqli_prepare($conn, "UPDATE bookings SET deleted_at = NULL WHERE id = ?");
        mysqli_stmt_bind_param($upd, 'i', $id);
        mysqli_stmt_execute($upd);
        if (mysqli_stmt_errno($upd)) goAlert('DB error: ' . mysqli_stmt_error($upd));
        goAlert('Booking Restored');
        break;

    case 'undo':
        // set status back to pending (used for approved/rejected undo)
        $upd = mysqli_prepare($conn, "UPDATE bookings SET status='pending' WHERE id = ?");
        mysqli_stmt_bind_param($upd, 'i', $id);
        mysqli_stmt_execute($upd);
        if (mysqli_stmt_errno($upd)) goAlert('DB error: ' . mysqli_stmt_error($upd));
        goAlert('Action undone status set to pending');
        break;

    case 'permanent_delete':
        // (optional) remove from trash_bin as well
        $del1 = mysqli_prepare($conn, "DELETE FROM bookings WHERE id = ?");
        mysqli_stmt_bind_param($del1, 'i', $id);
        mysqli_stmt_execute($del1);
        if (mysqli_stmt_errno($del1)) goAlert('DB error: ' . mysqli_stmt_error($del1));

        // If you want to remove corresponding trash_bin rows:
        mysqli_query($conn, "DELETE FROM trash_bin WHERE source='bookings' AND item_id = $id");

        goAlert('Booking Permanently Deleted');
        break;

    default:
        goAlert('Unknown action: ' . $action);
}
