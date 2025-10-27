<?php
// 1. Include Auth Check FIRST
require_once '../includes/auth_check.php';
auth_check(['dean']);

// 2. Include DB connection
require_once '../config/db.php';

$course_id = $_GET['id'] ?? null;
$dean_faculty_id = $_SESSION['faculty_id'];
$is_super_dean = is_null($dean_faculty_id);

if (!$course_id) {
    header("Location: manage_courses.php");
    exit;
}

// --- SECURITY CHECK: Verify this Dean is allowed to delete this course ---
$stmt = $conn->prepare("SELECT d.faculty_id 
                        FROM courses c
                        JOIN departments d ON c.department_id = d.id
                        WHERE c.id = ?");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    $_SESSION['error_message'] = "Course not found.";
    header("Location: manage_courses.php");
    exit;
}
$course = $result->fetch_assoc();

if (!$is_super_dean && $course['faculty_id'] != $dean_faculty_id) {
    $_SESSION['error_message'] = "Unauthorized: You can only delete courses in your own faculty.";
    header("Location: manage_courses.php");
    exit;
}
$stmt->close();


// --- SAFETY CHECK: Check if any students are assigned to this course ---
$check_stmt = $conn->prepare("SELECT COUNT(id) AS count FROM users WHERE course_id = ?");
$check_stmt->bind_param("i", $course_id);
$check_stmt->execute();
$student_count = $check_stmt->get_result()->fetch_assoc()['count'];
$check_stmt->close();

if ($student_count > 0) {
    $_SESSION['error_message'] = "Cannot delete: This course has $student_count student(s) assigned to it. Please re-assign them first.";
    header("Location: manage_courses.php");
    exit;
}

// --- Proceed with Deletion ---
$delete_stmt = $conn->prepare("DELETE FROM courses WHERE id = ?");
$delete_stmt->bind_param("i", $course_id);

if ($delete_stmt->execute()) {
    $_SESSION['success_message'] = "Course deleted successfully.";
} else {
    $_SESSION['error_message'] = "Error deleting course: " . $delete_stmt->error;
}

$delete_stmt->close();
$conn->close();

header("Location: manage_courses.php");
exit;
?>
