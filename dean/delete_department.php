<?php
// 1. Include Auth Check FIRST
require_once '../includes/auth_check.php';
auth_check(['dean']);

// 2. Include DB connection
require_once '../config/db.php';

$department_id = $_GET['id'] ?? null;
$dean_faculty_id = $_SESSION['faculty_id'];
$is_super_dean = is_null($dean_faculty_id);

if (!$department_id) {
    header("Location: manage_departments.php");
    exit;
}

// --- SECURITY CHECK: Verify this Dean is allowed to delete this department ---
$stmt = $conn->prepare("SELECT faculty_id FROM departments WHERE id = ?");
$stmt->bind_param("i", $department_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    $_SESSION['error_message'] = "Department not found.";
    header("Location: manage_departments.php");
    exit;
}
$department = $result->fetch_assoc();

if (!$is_super_dean && $department['faculty_id'] != $dean_faculty_id) {
    $_SESSION['error_message'] = "Unauthorized: You can only delete departments in your own faculty.";
    header("Location: manage_departments.php");
    exit;
}
$stmt->close();

// --- SAFETY CHECK: Check for assigned HODs ---
$check_stmt = $conn->prepare("SELECT COUNT(id) AS count FROM users WHERE department_id = ? AND role = 'hod'");
$check_stmt->bind_param("i", $department_id);
$check_stmt->execute();
$hod_count = $check_stmt->get_result()->fetch_assoc()['count'];
$check_stmt->close();

if ($hod_count > 0) {
    $_SESSION['error_message'] = "Cannot delete: This department has $hod_count HOD(s) assigned. Please re-assign them first.";
    header("Location: manage_departments.php");
    exit;
}

// --- SAFETY CHECK: Check for assigned courses ---
$check_stmt = $conn->prepare("SELECT COUNT(id) AS count FROM courses WHERE department_id = ?");
$check_stmt->bind_param("i", $department_id);
$check_stmt->execute();
$course_count = $check_stmt->get_result()->fetch_assoc()['count'];
$check_stmt->close();

if ($course_count > 0) {
    $_SESSION['error_message'] = "Cannot delete: This department has $course_count course(s). Please delete them first.";
    header("Location: manage_departments.php");
    exit;
}


// --- Proceed with Deletion ---
$delete_stmt = $conn->prepare("DELETE FROM departments WHERE id = ?");
$delete_stmt->bind_param("i", $department_id);

if ($delete_stmt->execute()) {
    $_SESSION['success_message'] = "Department deleted successfully.";
} else {
    $_SESSION['error_message'] = "Error deleting department: " . $delete_stmt->error;
}

$delete_stmt->close();
$conn->close();

header("Location: manage_departments.php");
exit;
?>
