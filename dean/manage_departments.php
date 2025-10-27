<?php
// 1. Include Auth Check FIRST
require_once '../includes/auth_check.php';
auth_check(['dean']);

// 2. Include DB connection
require_once '../config/db.php';

$message = '';
$message_type = '';
$dean_faculty_id = $_SESSION['faculty_id'];
$is_super_dean = is_null($dean_faculty_id);

// --- Handle Add Department Form ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_department'])) {
    $dept_name = trim($_POST['department_name']);
    
    // Determine faculty_id
    $faculty_id_to_add = $dean_faculty_id;
    if ($is_super_dean) {
        $faculty_id_to_add = (int)$_POST['faculty_id']; // Super-dean must select a faculty
    }

    if (empty($dept_name) || (empty($faculty_id_to_add) && $is_super_dean)) {
        $message = "Department Name and Faculty are required.";
        $message_type = 'danger';
    } else {
        // Check if dept already exists
        $check_stmt = $conn->prepare("SELECT id FROM departments WHERE name = ? AND faculty_id = ?");
        $check_stmt->bind_param("si", $dept_name, $faculty_id_to_add);
        $check_stmt->execute();
        if ($check_stmt->get_result()->num_rows > 0) {
            $message = "This department already exists in that faculty.";
            $message_type = 'danger';
        } else {
            // Insert new department
            $stmt = $conn->prepare("INSERT INTO departments (name, faculty_id) VALUES (?, ?)");
            $stmt->bind_param("si", $dept_name, $faculty_id_to_add);
            if ($stmt->execute()) {
                $message = "New department added successfully.";
                $message_type = 'success';
            } else {
                $message = "Error: " . $stmt->error;
                $message_type = 'danger';
            }
            $stmt->close();
        }
        $check_stmt->close();
    }
}

// --- Fetch Data for Page Display ---

// Fetch faculties (for Super-Dean's dropdown)
$faculties = [];
if ($is_super_dean) {
    $fac_result = $conn->query("SELECT id, name FROM faculties ORDER BY name");
    while ($row = $fac_result->fetch_assoc()) $faculties[] = $row;
}

// Fetch existing departments (filtered by Dean's faculty)
$departments = [];
$dept_sql = "SELECT d.id, d.name, u.full_name AS hod_name 
             FROM departments d
             LEFT JOIN users u ON d.id = u.department_id AND u.role = 'hod'";
if (!$is_super_dean) {
    $dept_sql .= " WHERE d.faculty_id = ?";
}
$dept_sql .= " ORDER BY d.name";

$dept_stmt = $conn->prepare($dept_sql);
if (!$is_super_dean) {
    $dept_stmt->bind_param("i", $dean_faculty_id);
}
$dept_stmt->execute();
$dept_result = $dept_stmt->get_result();
while ($row = $dept_result->fetch_assoc()) {
    $departments[] = $row;
}
$dept_stmt->close();

// Check for session messages (from delete action)
if (isset($_SESSION['success_message'])) {
    $message = $_SESSION['success_message'];
    $message_type = 'success';
    unset($_SESSION['success_message']);
}
if (isset($_SESSION['error_message'])) {
    $message = $_SESSION['error_message'];
    $message_type = 'danger';
    unset($_SESSION['error_message']);
}

// 3. Include Header
$page_title = "Manage Departments";
require_once '../includes/header.php';
?>

<h1 class="page-header">Manage Departments</h1>

<?php if (!empty($message)): ?>
    <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<!-- Two-Column Layout -->
<div class="form-and-table-layout">

    <!-- Add New Department Form Card -->
    <div class="form-container card">
        <div class="card-header">
            Add New Department
        </div>
        <div class="card-content">
            <form action="manage_departments.php" method="POST">
                <input type="hidden" name="add_department" value="1">
                
                <div class="form-group">
                    <label for="department_name">Department Name</label>
                    <input type="text" id="department_name" name="department_name" class="form-control" required>
                </div>
                
                <?php if ($is_super_dean): // Super-dean must select a faculty ?>
                <div class="form-group">
                    <label for="faculty_id">Assign to Faculty</label>
                    <select id="faculty_id" name="faculty_id" class="form-control" required>
                        <option value="">-- Select Faculty --</option>
                        <?php foreach ($faculties as $fac): ?>
                            <option value="<?php echo $fac['id']; ?>">
                                <?php echo htmlspecialchars($fac['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                
                <button type="submit" class="btn-submit" style="width: 100%;">Add Department</button>
            </form>
        </div>
    </div>

    <!-- Existing Departments List Card -->
    <div class="table-container card">
        <div class="card-header">
            Existing Departments
        </div>
        <div class="card-content">
            <table class="styled-table">
                <thead>
                    <tr>
                        <th>Department Name</th>
                        <th>Assigned HOD</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($departments)): ?>
                        <tr>
                            <td colspan="3" style="text-align: center;">No departments found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($departments as $dept): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($dept['name']); ?></td>
                                <td><?php echo htmlspecialchars($dept['hod_name'] ?? 'N/A'); ?></td>
                                <td>
                                    <a href="edit_department.php?id=<?php echo $dept['id']; ?>" class="btn-action edit">Edit</a>
                                    <!-- THIS IS THE MISSING BUTTON -->
                                    <a href="delete_department.php?id=<?php echo $dept['id']; ?>" class="btn-action delete" 
                                       onclick="return confirm('Are you sure you want to delete this department?');">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
// 4. Include Footer
require_once '../includes/footer.php';
$conn->close();
?>

