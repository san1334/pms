<?php
require_once '../includes/auth_check.php';
auth_check(['admin']);
require_once '../config/db.php';

$faculty_id = $_GET['id'] ?? null;

if (!$faculty_id) {
    header("Location: manage_faculties.php");
    exit;
}

// Safety Check: Check if any departments are assigned
$check_stmt = $conn->prepare("SELECT COUNT(id) AS count FROM departments WHERE faculty_id = ?");
$check_stmt->bind_param("i", $faculty_id);
$check_stmt->execute();
$dept_count = $check_stmt->get_result()->fetch_assoc()['count'];
$check_stmt->close();

if ($dept_count > 0) {
    // Cannot delete - set a session message
    $_SESSION['error_message'] = "Cannot delete faculty: It has $dept_count department(s) assigned. Please re-assign them first.";
    header("Location: manage_faculties.php");
    exit;
}

// Safety Check: Check if any deans are assigned
$check_stmt = $conn->prepare("SELECT COUNT(id) AS count FROM users WHERE faculty_id = ? AND role = 'dean'");
$check_stmt->bind_param("i", $faculty_id);
$check_stmt->execute();
$dean_count = $check_stmt->get_result()->fetch_assoc()['count'];
$check_stmt->close();

if ($dean_count > 0) {
    $_SESSION['error_message'] = "Cannot delete faculty: It has $dean_count dean(s) assigned. Please re-assign them first.";
    header("Location: manage_faculties.php");
    exit;
}


// Proceed with deletion
$stmt = $conn->prepare("DELETE FROM faculties WHERE id = ?");
$stmt->bind_param("i", $faculty_id);
$stmt->execute();
$stmt->close();
$conn->close();

$_SESSION['success_message'] = "Faculty deleted successfully.";
header("Location: manage_faculties.php");
exit;
?>
