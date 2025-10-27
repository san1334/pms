<?php
// 1. Include Auth Check FIRST
require_once '../includes/auth_check.php';
auth_check(['hod']);

// 2. Include DB connection
require_once '../config/db.php';

$category_id = $_GET['id'] ?? null;
$hod_id = $_SESSION['user_id'];

if (!$category_id) {
    header("Location: document_categories.php");
    exit;
}

// --- SAFETY CHECK: Check if any documents are using this category ---
$check_stmt = $conn->prepare("SELECT COUNT(id) AS count FROM project_documents WHERE category_id = ?");
if (!$check_stmt) { die("Prepare failed: (" . $conn->errno . ") " . $conn->error); }
$check_stmt->bind_param("i", $category_id);
$check_stmt->execute();
$doc_count = $check_stmt->get_result()->fetch_assoc()['count'];
$check_stmt->close();

if ($doc_count > 0) {
    $_SESSION['error_message'] = "Cannot delete category: $doc_count document(s) are currently using it. Please re-categorize them first.";
    header("Location: document_categories.php");
    exit;
}

// --- Proceed with Deletion (Security check included in WHERE clause) ---
$delete_stmt = $conn->prepare("DELETE FROM document_categories WHERE id = ? AND hod_id = ?");
if (!$delete_stmt) { die("Prepare failed: (" . $conn->errno . ") " . $conn->error); }
$delete_stmt->bind_param("ii", $category_id, $hod_id);

if ($delete_stmt->execute()) {
    if ($delete_stmt->affected_rows > 0) {
         $_SESSION['success_message'] = "Category deleted successfully.";
    } else {
        // Might happen if ID was wrong or didn't belong to HOD
         $_SESSION['error_message'] = "Category not found or you are not authorized to delete it.";
    }
} else {
    $_SESSION['error_message'] = "Error deleting category: " . $delete_stmt->error;
}

$delete_stmt->close();
$conn->close();

header("Location: document_categories.php");
exit;
?>
