<?php
// 1. Include Auth Check FIRST
require_once '../includes/auth_check.php';
auth_check(['dean']);

// 2. Include DB connection
require_once '../config/db.php';

$hod_id = $_GET['id'] ?? null;
$dean_faculty_id = $_SESSION['faculty_id'];
$is_super_dean = is_null($dean_faculty_id);

if (!$hod_id) {
    header("Location: manage_hods.php");
    exit;
}

// --- SECURITY CHECK: Verify this Dean is allowed to delete this HOD ---
$stmt = $conn->prepare("SELECT faculty_id FROM users WHERE id = ? AND role = 'hod'");
$stmt->bind_param("i", $hod_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    // HOD not found
    $_SESSION['error_message'] = "HOD not found.";
    header("Location: manage_hods.php");
    exit;
}

$hod = $result->fetch_assoc();

if (!$is_super_dean && $hod['faculty_id'] != $dean_faculty_id) {
    // Unauthorized attempt
    $_SESSION['error_message'] = "Unauthorized: You can only delete HODs in your own faculty.";
    header("Location: manage_hods.php");
    exit;
}
$stmt->close();


// --- Proceed with Deletion ---
// The database schema uses ON DELETE SET NULL for foreign keys
// (like syndicate ds_id), so deleting the user record is safe.
$delete_stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'hod'");
$delete_stmt->bind_param("i", $hod_id);

if ($delete_stmt->execute()) {
    $_SESSION['success_message'] = "HOD account deleted successfully.";
} else {
    $_SESSION['error_message'] = "Error deleting HOD: " . $delete_stmt->error;
}

$delete_stmt->close();
$conn->close();

header("Location: manage_hods.php");
exit;
?>
