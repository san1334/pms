<?php
// 1. Include Auth Check FIRST
require_once '../includes/auth_check.php';
auth_check(['dean']);

// 2. Include DB connection
require_once '../config/db.php';

$message = '';
$message_type = '';
$hod_id = $_GET['id'] ?? null;

// Dean's info for security check
$dean_faculty_id = $_SESSION['faculty_id'];
$is_super_dean = is_null($dean_faculty_id);

if (!$hod_id) {
    header("Location: manage_hods.php");
    exit;
}

// --- Fetch current HOD data ---
$stmt = $conn->prepare("SELECT full_name, username, email, department_id, faculty_id FROM users WHERE id = ? AND role = 'hod'");
$stmt->bind_param("i", $hod_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    // HOD not found
    header("Location: manage_hods.php");
    exit;
}
$hod = $result->fetch_assoc();
$current_dept_id = $hod['department_id'];
$stmt->close();

// --- SECURITY CHECK: Is this Dean allowed to edit this HOD? ---
if (!$is_super_dean && $hod['faculty_id'] != $dean_faculty_id) {
    $_SESSION['error_message'] = "Unauthorized: You can only edit HODs in your own faculty.";
    header("Location: manage_hods.php");
    exit;
}


// --- Handle Form Update (POST Request) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_hod'])) {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $department_id = (int)$_POST['department_id'];
    
    // Determine the new faculty_id based on the selected department
    $dept_stmt = $conn->prepare("SELECT faculty_id FROM departments WHERE id = ?");
    $dept_stmt->bind_param("i", $department_id);
    $dept_stmt->execute();
    $new_faculty_id = $dept_stmt->get_result()->fetch_assoc()['faculty_id'];
    $dept_stmt->close();

    if (empty($full_name) || empty($email) || empty($department_id)) {
        $message = "All fields are required.";
        $message_type = 'danger';
    } else {
        // Check if email or department is already taken by ANOTHER user
        $check_stmt = $conn->prepare("SELECT id FROM users WHERE (email = ? AND id != ?) OR (role = 'hod' AND department_id = ? AND id != ?)");
        $check_stmt->bind_param("siii", $email, $hod_id, $department_id, $hod_id);
        $check_stmt->execute();
        
        if ($check_stmt->get_result()->num_rows > 0) {
            $message = "Email is already in use, or that department is already assigned to another HOD.";
            $message_type = 'danger';
        } else {
            // Update HOD
            $update_stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ?, department_id = ?, faculty_id = ? WHERE id = ?");
            $update_stmt->bind_param("ssiii", $full_name, $email, $department_id, $new_faculty_id, $hod_id);
            
            if ($update_stmt->execute()) {
                $message = "HOD updated successfully.";
                $message_type = 'success';
                // Update local variable for the form
                $current_dept_id = $department_id;
            } else {
                $message = "Error: " . $update_stmt->error;
                $message_type = 'danger';
            }
            $update_stmt->close();
        }
        $check_stmt->close();
    }
}


// --- Fetch Data for Page Display ---

// Fetch departments for the dropdown
// Logic: Show all unassigned departments, PLUS the HOD's current department
$departments = [];
$dept_sql = "SELECT id, name FROM departments d 
             WHERE (NOT EXISTS (SELECT 1 FROM users u WHERE u.role = 'hod' AND u.department_id = d.id) OR d.id = ?)";
if (!$is_super_dean) {
    $dept_sql .= " AND faculty_id = ?";
}
$dept_sql .= " ORDER BY name";

$dept_stmt = $conn->prepare($dept_sql);
if (!$is_super_dean) {
    $dept_stmt->bind_param("ii", $current_dept_id, $dean_faculty_id);
} else {
    $dept_stmt->bind_param("i", $current_dept_id);
}
$dept_stmt->execute();
$dept_result = $dept_stmt->get_result();
while ($row = $dept_result->fetch_assoc()) {
    $departments[] = $row;
}
$dept_stmt->close();


// 3. Include Header
$page_title = "Edit HOD";
require_once '../includes/header.php';
?>

<h1 class="page-header">Edit HOD</h1>

<div class="card" style="max-width: 600px; margin: 0 auto;">
    <div class="card-header">
        Editing: <?php echo htmlspecialchars($hod['full_name']); ?>
    </div>
    <div class="card-content">
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <form action="edit_hod.php?id=<?php echo $hod_id; ?>" method="POST">
            <input type="hidden" name="update_hod" value="1">
            
            <div class="form-group">
                <label for="username">Username (Cannot be changed)</label>
                <input type="text" id="username" name="username" class="form-control" 
                       value="<?php echo htmlspecialchars($hod['username']); ?>" disabled>
            </div>
            
            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name" class="form-control" 
                       value="<?php echo htmlspecialchars($hod['full_name']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" class="form-control" 
                       value="<?php echo htmlspecialchars($hod['email']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="department_id">Assign to Department</label>
                <select id="department_id" name="department_id" class="form-control" required>
                    <option value="">-- Select Department --</option>
                    <?php foreach ($departments as $dept): ?>
                        <option value="<?php echo $dept['id']; ?>" <?php echo ($dept['id'] == $current_dept_id) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($dept['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <button type="submit" class="btn-submit">Update HOD</button>
            <a href="manage_hods.php" class="btn-action" style="background-color: #555; color: white; padding: 0.75rem 1rem;">Back to List</a>
        </form>
    </div>
</div>

<?php
// 4. Include Footer
require_once '../includes/footer.php';
$conn->close();
?>
