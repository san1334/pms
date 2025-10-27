<?php
require_once '../includes/auth_check.php';
auth_check(['admin']);
require_once '../config/db.php';

$dean_id = $_GET['id'] ?? null;

if (!$dean_id) {
    header("Location: manage_deans.php");
    exit;
}

// Optional: Add safety checks here. For example, you might want to prevent
// deletion if the dean is linked to many projects, etc.
// For now, we will just delete the user.

$stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'dean'");
$stmt->bind_param("i", $dean_id);
$stmt->execute();
$stmt->close();
$conn->close();

$_SESSION['success_message'] = "Dean account deleted successfully.";
header("Location: manage_deans.php");
exit;
?>
