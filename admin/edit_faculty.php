<?php
require_once '../includes/auth_check.php';
auth_check(['admin']);
require_once '../config/db.php';

$message = '';
$message_type = '';
$faculty_id = $_GET['id'] ?? null;
$faculty_name = '';

if (!$faculty_id) {
    header("Location: manage_faculties.php");
    exit;
}

// Handle Update
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_faculty'])) {
    $faculty_name = trim($_POST['faculty_name']);
    
    if (empty($faculty_name)) {
        $message = "Faculty name cannot be empty.";
        $message_type = 'danger';
    } else {
        // Check for duplicate name
        $check_stmt = $conn->prepare("SELECT id FROM faculties WHERE name = ? AND id != ?");
        $check_stmt->bind_param("si", $faculty_name, $faculty_id);
        $check_stmt->execute();
        if ($check_stmt->get_result()->num_rows > 0) {
            $message = "Another faculty with this name already exists.";
            $message_type = 'danger';
        } else {
            $stmt = $conn->prepare("UPDATE faculties SET name = ? WHERE id = ?");
            $stmt->bind_param("si", $faculty_name, $faculty_id);
            if ($stmt->execute()) {
                $message = "Faculty updated successfully.";
                $message_type = 'success';
            } else {
                $message = "Error updating faculty: " . $stmt->error;
                $message_type = 'danger';
            }
            $stmt->close();
        }
        $check_stmt->close();
    }
}

// Fetch current faculty data
$stmt = $conn->prepare("SELECT name FROM faculties WHERE id = ?");
$stmt->bind_param("i", $faculty_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows == 1) {
    $faculty_name = $result->fetch_assoc()['name'];
} else {
    header("Location: manage_faculties.php"); // Not found
    exit;
}
$stmt->close();

$page_title = "Edit Faculty";
require_once '../includes/header.php';
?>

<h1 class="page-header">Edit Faculty</h1>

<div class="card" style="max-width: 600px; margin: 0 auto;">
    <div class="card-header">
        Editing: <?php echo htmlspecialchars($faculty_name); ?>
    </div>
    <div class="card-content">
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <form action="edit_faculty.php?id=<?php echo $faculty_id; ?>" method="POST">
            <input type="hidden" name="update_faculty" value="1">
            <div class="form-group">
                <label for="faculty_name">Faculty Name</label>
                <input type="text" id="faculty_name" name="faculty_name" class="form-control" 
                       value="<?php echo htmlspecialchars($faculty_name); ?>" required>
            </div>
            <button type="submit" class="btn-submit">Update Faculty</button>
            <a href="manage_faculties.php" class="btn-action" style="background-color: #555; color: white; padding: 0.75rem 1rem;">Cancel</a>
        </form>
    </div>
</div>

<?php
require_once '../includes/footer.php';
$conn->close();
?>
