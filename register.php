<?php
// 1. Include Auth Check FIRST
require_once '../includes/auth_check.php';
auth_check(['dean']); // Only Deans can access this page

// 2. Include DB connection
require_once '../config/db.php';

// --- Page-Specific Logic ---

$message = '';
$message_type = '';
$dean_faculty_id = $_SESSION['faculty_id']; // NULL if Super-Dean

// --- Handle HOD Registration Form (POST Request) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['register_hod'])) {
    
    $full_name = trim($_POST['full_name']);
    $username = trim($_POST['username']);
    $department_id = (int)$_POST['department_id'];
    
    // Set a default password. The HOD can change it later.
    $default_password = 'password123'; // You can make this more secure
    $hashed_password = password_hash($default_password, PASSWORD_DEFAULT);
    
    // Determine the faculty_id for the new HOD
    // If Super-Dean, get faculty from the chosen department
    if (is_null($dean_faculty_id)) {
        $dept_stmt = $conn->prepare("SELECT faculty_id FROM departments WHERE id = ?");
        $dept_stmt->bind_param("i", $department_id);
        $dept_stmt->execute();
        $dept_result = $dept_stmt->get_result();
        if ($dept_result->num_rows > 0) {
            $hod_faculty_id = $dept_result->fetch_assoc()['faculty_id'];
        } else {
            $hod_faculty_id = NULL; // Should not happen if form is correct
        }
        $dept_stmt->close();
    } else {
        // Regular Dean assigns their own faculty
        $hod_faculty_id = $dean_faculty_id;
    }

    // Check for empty fields
    if (empty($full_name) || empty($username) || empty($department_id)) {
        $message = "All fields are required.";
        $message_type = 'danger';
    } else {
        // Check if username or department is already taken
        $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR (role = 'hod' AND department_id = ?)");
        $check_stmt->bind_param("si", $username, $department_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $message = "Username already exists or a HOD is already assigned to this department.";
            $message_type = 'danger';
        } else {
            // Insert new HOD
            $stmt = $conn->prepare("INSERT INTO users (username, password, full_name, role, faculty_id, department_id) VALUES (?, ?, ?, 'hod', ?, ?)");
            $stmt->bind_param("sssii", $username, $hashed_password, $full_name, $hod_faculty_id, $department_id);
            
            if ($stmt->execute()) {
                $message = "New HOD registered successfully. Default password is 'password123'.";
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

// Fetch departments for the dropdown
$departments = [];
if (is_null($dean_faculty_id)) {
    // Super-Dean: Get all departments
    $dept_sql = "SELECT id, name FROM departments";
    $dept_result = $conn->query($dept_sql);
} else {
    // Faculty-Specific Dean: Get only their departments
    $dept_sql = "SELECT id, name FROM departments WHERE faculty_id = ?";
    $dept_stmt = $conn->prepare($dept_sql);
    $dept_stmt->bind_param("i", $dean_faculty_id);
    $dept_stmt->execute();
    $dept_result = $dept_stmt->get_result();
}
if ($dept_result->num_rows > 0) {
    while ($row = $dept_result->fetch_assoc()) {
        $departments[] = $row;
    }
}
if (isset($dept_stmt)) $dept_stmt->close();


// Fetch existing HODs for the list
$hods = [];
if (is_null($dean_faculty_id)) {
    // Super-Dean: Get all HODs
    $hod_sql = "SELECT u.id, u.username, u.full_name, d.name AS department_name 
                FROM users u 
                LEFT JOIN departments d ON u.department_id = d.id
                WHERE u.role = 'hod'";
    $hod_result = $conn->query($hod_sql);
} else {
    // Faculty-Specific Dean: Get only their HODs
    $hod_sql = "SELECT u.id, u.username, u.full_name, d.name AS department_name 
                FROM users u 
                LEFT JOIN departments d ON u.department_id = d.id
                WHERE u.role = 'hod' AND u.faculty_id = ?";
    $hod_stmt = $conn->prepare($hod_sql);
    $hod_stmt->bind_param("i", $dean_faculty_id);
    $hod_stmt->execute();
    $hod_result = $hod_stmt->get_result();
}
if ($hod_result->num_rows > 0) {
    while ($row = $hod_result->fetch_assoc()) {
        $hods[] = $row;
    }
}
if (isset($hod_stmt)) $hod_stmt->close();


// 3. Include Header
require_once '../includes/header.php';
?>

<h1 class="page-header">Manage HODs</h1>

<?php if (!empty($message)): ?>
    <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        Register New HOD
    </div>
    <div class="card-content">
        <form action="manage_hods.php" method="POST">
            <input type="hidden" name="register_hod" value="1">
            
            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label for="username">Username (e.g., hod_mech)</label>
                <input type="text" id="username" name="username" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label for="department_id">Assign to Department</label>
                <select id="department_id" name="department_id" class="form-control" required>
                    <option value="">-- Select Department --</option>
                    <?php foreach ($departments as $dept): ?>
                        <option value="<?php echo $dept['id']; ?>">
                            <?php echo htmlspecialchars($dept['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <button type="submit" class="btn-submit" style="width: auto; padding: 0.7rem 1.5rem;">Register HOD</button>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        Current HODs
    </div>
    <div class="card-content">
        <table class="styled-table">
            <thead>
                <tr>
                    <th>Full Name</th>
                    <th>Username</th>
                    <th>Department</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($hods)): ?>
                    <tr>
                        <td colspan="4" style="text-align: center;">No HODs found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($hods as $hod): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($hod['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($hod['username']); ?></td>
                            <td><?php echo htmlspecialchars($hod['department_name']); ?></td>
                            <td>
                                <a href="edit_hod.php?id=<?php echo $hod['id']; ?>" class="btn-action edit">Edit</a>
                                <a href="delete_hod.php?id=<?php echo $hod['id']; ?>" class="btn-action delete" onclick="return confirm('Are you sure? This will also remove them from any syndicates.');">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>


<?php
// 4. Include Footer
require_once '../includes/footer.php';
$conn->close();
?>