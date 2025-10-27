<?php
// 1. Include Auth Check FIRST
require_once '../includes/auth_check.php';
auth_check(['dean']);

// 2. Include DB connection
require_once '../config/db.php';

$project_id = $_GET['id'] ?? null;
$dean_faculty_id = $_SESSION['faculty_id'];
$is_super_dean = is_null($dean_faculty_id);

if (!$project_id) {
    header("Location: projects.php");
    exit;
}

// --- Fetch project data to check security and get image path ---
$stmt = $conn->prepare("SELECT faculty_id, image_path, status FROM projects WHERE id = ?");
$stmt->bind_param("i", $project_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    $_SESSION['error_message'] = "Project not found.";
    header("Location: projects.php");
    exit;
}
$project = $result->fetch_assoc();
$stmt->close();

// --- SECURITY CHECK 1: Faculty permission ---
if (!$is_super_dean && $project['faculty_id'] != $dean_faculty_id) {
    $_SESSION['error_message'] = "Unauthorized: You can only delete projects in your own faculty.";
    header("Location: projects.php");
    exit;
}

// --- SAFETY CHECK 2: Can only delete 'New' projects ---
if ($project['status'] != 'New') {
    $_SESSION['error_message'] = "Cannot delete: This project is already allotted or in progress. Only 'New' projects can be deleted.";
    header("Location: projects.php");
    exit;
}


// --- Proceed with Deletion ---
$delete_stmt = $conn->prepare("DELETE FROM projects WHERE id = ?");
$delete_stmt->bind_param("i", $project_id);

if ($delete_stmt->execute()) {
    // Delete associated image file, if it exists
    if (!empty($project['image_path']) && file_exists($project['image_path'])) {
        unlink($project['image_path']);
    }
    $_SESSION['success_message'] = "Project deleted successfully.";
} else {
    $_SESSION['error_message'] = "Error deleting project: " . $delete_stmt->error;
}

$delete_stmt->close();
$conn->close();

header("Location: projects.php");
exit;
?>
