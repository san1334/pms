<?php
// 1. Include Auth Check FIRST
require_once '../includes/auth_check.php';
auth_check(['dean']);

// 2. Include DB connection
require_once '../config/db.php';

$message = '';
$message_type = '';
$department_id = $_GET['id'] ?? null;

// Dean's info for security check
$dean_faculty_id = $_SESSION['faculty_id'];
$is_super_dean = is_null($dean_faculty_id);

if (!$department_id) {
    header("Location: manage_departments.php");
    exit;
}

// --- Fetch current department data ---
$stmt = $conn->prepare("SELECT name, faculty_id FROM departments WHERE id = ?");
$stmt->bind_param("i", $department_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    // Department not found
    header("Location: manage_departments.php");
    exit;
}
$department = $result->fetch_assoc();
$current_name = $department['name'];
$current_faculty_id = $department['faculty_id'];
$stmt->close();

// --- SECURITY CHECK: Is this Dean allowed to edit this department? ---
if (!$is_super_dean && $current_faculty_id != $dean_faculty_id) {
    $_SESSION['error_message'] = "Unauthorized: You can only edit departments in your own faculty.";
    header("Location: manage_departments.php");
    exit;
}


// --- Handle Form Update (POST Request) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_department'])) {
    $department_name = trim($_POST['department_name']);
    $new_faculty_id = $current_faculty_id; // Assume no change

    // If Super-Dean, they might be changing the faculty
    if ($is_super_dean) {
        $new_faculty_id = (int)$_POST['faculty_id'];
    }

    if (empty($department_name)) {
        $message = "Department name cannot be empty.";
        $message_type = 'danger';
    } else {
        // Check for duplicate name within the same faculty
        $check_stmt = $conn->prepare("SELECT id FROM departments WHERE name = ? AND faculty_id = ? AND id != ?");
        $check_stmt->bind_param("sii", $department_name, $new_faculty_id, $department_id);
        $check_stmt->execute();
        
        if ($check_stmt->get_result()->num_rows > 0) {
            $message = "Another department with this name already exists in that faculty.";
            $message_type = 'danger';
        } else {
            // Update Department
            $update_stmt = $conn->prepare("UPDATE departments SET name = ?, faculty_id = ? WHERE id = ?");
            $update_stmt->bind_param("sii", $department_name, $new_faculty_id, $department_id);
            
            if ($update_stmt->execute()) {
                $message = "Department updated successfully.";
                $message_type = 'success';
                $current_name = $department_name; // Update display
            } else {
                $message = "Error: " . $update_stmt->error;
                $message_type = 'danger';
            }
            $update_stmt->close();
        }
        $check_stmt->close();
    }
}

// --- Fetch faculties (for Super-Dean's dropdown) ---
$faculties = [];
if ($is_super_dean) {
    $faculty_sql = "SELECT id, name FROM faculties ORDER BY name";
    $faculty_result = $conn->query($faculty_sql);
    if ($faculty_result->num_rows > 0) {
        while ($row = $faculty_result->fetch_assoc()) {
            $faculties[] = $row;
        }
    }
}

// 3. Include Header
$page_title = "Edit Department";
require_once '../includes/header.php';
?>

<h1 class="page-header">Edit Department</h1>

<div class="card" style="max-width: 600px; margin: 0 auto;">
    <div class="card-header">
        Editing: <?php echo htmlspecialchars($current_name); ?>
    </div>
    <div class="card-content">
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <form action="edit_department.php?id=<?php echo $department_id; ?>" method="POST">
            <input type="hidden" name="update_department" value="1">
            
            <div class="form-group">
                <label for="department_name">Department Name</label>
                <input type="text" id="department_name" name="department_name" class="form-control" 
                       value="<?php echo htmlspecialchars($current_name); ?>" required>
            </div>
            
            <?php if ($is_super_dean): ?>
            <div class="form-group">
                <label for="faculty_id">Assign to Faculty</label>
                <select id="faculty_id" name="faculty_id" class="form-control" required>
                    <?php foreach ($faculties as $faculty): ?>
                        <option value="<?php echo $faculty['id']; ?>" <?php echo ($faculty['id'] == $current_faculty_id) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($faculty['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            
            <button type="submit" class="btn-submit">Update Department</button>
            <a href="manage_departments.php" class="btn-action" style="background-color: #555; color: white; padding: 0.75rem 1rem;">Back to List</a>
        </form>
    </div>
</div>

<?php
// 4. Include Footer
require_once '../includes/footer.php';
$conn->close();
?>
