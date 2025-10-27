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
$is_super_dean = is_null($dean_faculty_id);

// --- Handle HOD Registration Form (POST Request) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['register_hod'])) {
    
    $full_name = trim($_POST['full_name']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $department_id = (int)$_POST['department_id'];
    
    // Set a default password. The HOD can change it later.
    $default_password = 'password123'; // You can make this more secure
    $hashed_password = password_hash($default_password, PASSWORD_DEFAULT);
    
    // Determine the faculty_id for the new HOD
    $hod_faculty_id = $dean_faculty_id;
    
    // If Super-Dean, get faculty from the chosen department
    if ($is_super_dean) {
        if (empty($department_id)) {
             $message = "Department is required.";
             $message_type = 'danger';
        } else {
            $dept_stmt = $conn->prepare("SELECT faculty_id FROM departments WHERE id = ?");
            $dept_stmt->bind_param("i", $department_id);
            $dept_stmt->execute();
            $dept_result = $dept_stmt->get_result();
            if ($dept_result->num_rows > 0) {
                $hod_faculty_id = $dept_result->fetch_assoc()['faculty_id'];
            } else {
                $hod_faculty_id = NULL; // Should not happen
            }
            $dept_stmt->close();
        }
    }

    // Check for empty fields
    if (empty($full_name) || empty($username) || empty($department_id) || empty($email)) {
        $message = "All fields are required.";
        $message_type = 'danger';
    } elseif(empty($message)) { // Only proceed if no errors so far
        // Check if username, email, or department is already taken
        $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ? OR (role = 'hod' AND department_id = ?)");
        $check_stmt->bind_param("ssi", $username, $email, $department_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $message = "Username or Email already exists, or a HOD is already assigned to this department.";
            $message_type = 'danger';
        } else {
            // Insert new HOD
            $stmt = $conn->prepare("INSERT INTO users (username, password, full_name, email, role, faculty_id, department_id) VALUES (?, ?, ?, ?, 'hod', ?, ?)");
            $stmt->bind_param("ssssii", $username, $hashed_password, $full_name, $email, $hod_faculty_id, $department_id);
            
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
$dept_sql = "SELECT id, name FROM departments d WHERE NOT EXISTS (SELECT 1 FROM users u WHERE u.role = 'hod' AND u.department_id = d.id)"; // Only show unassigned departments
if (!$is_super_dean) {
    $dept_sql .= " AND faculty_id = ?";
}
$dept_sql .= " ORDER BY name";

$dept_stmt = $conn->prepare($dept_sql);
if (!$is_super_dean) {
    $dept_stmt->bind_param("i", $dean_faculty_id);
}
$dept_stmt->execute();
$dept_result = $dept_stmt->get_result();
if ($dept_result->num_rows > 0) {
    while ($row = $dept_result->fetch_assoc()) {
        $departments[] = $row;
    }
}
$dept_stmt->close();


// Fetch existing HODs for the list
$hods = [];
$hod_sql = "SELECT u.id, u.username, u.full_name, d.name AS department_name, f.name as faculty_name
            FROM users u 
            LEFT JOIN departments d ON u.department_id = d.id
            LEFT JOIN faculties f ON u.faculty_id = f.id
            WHERE u.role = 'hod'";
if (!$is_super_dean) {
    $hod_sql .= " AND u.faculty_id = ?";
}
$hod_sql .= " ORDER BY u.full_name";

$hod_stmt = $conn->prepare($hod_sql);
if (!$is_super_dean) {
    $hod_stmt->bind_param("i", $dean_faculty_id);
}
$hod_stmt->execute();
$hod_result = $hod_stmt->get_result();
if ($hod_result->num_rows > 0) {
    while ($row = $hod_result->fetch_assoc()) {
        $hods[] = $row;
    }
}
$hod_stmt->close();


// 3. Include Header
$page_title = "Manage HODs";
require_once '../includes/header.php';
?>

<h1 class="page-header">Manage HODs</h1>

<?php if (!empty($message)): ?>
    <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<!-- Two-Column Layout -->
<div class="form-and-table-layout">
    
    <!-- Registration Form Card -->
    <div class="form-container card">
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
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="department_id">Assign to Department</label>
                    <select id="department_id" name="department_id" class="form-control" required>
                        <option value="">-- Select Unassigned Department --</option>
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
    
    <!-- Existing HODs List Card -->
    <div class="table-container card">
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
                        <?php if ($is_super_dean) echo "<th>Faculty</th>"; ?>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($hods)): ?>
                        <tr>
                            <td colspan="<?php echo $is_super_dean ? '5' : '4'; ?>" style="text-align: center;">No HODs found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($hods as $hod): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($hod['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($hod['username']); ?></td>
                                <td><?php echo htmlspecialchars($hod['department_name'] ?? 'N/A'); ?></td>
                                <?php if ($is_super_dean) echo "<td>" . htmlspecialchars($hod['faculty_name'] ?? 'N/A') . "</td>"; ?>
                                Read
                                <td>
                                    <a href="edit_hod.php?id=<?php echo $hod['id']; ?>" class="btn-action edit">Edit</a>
                                    <a href="delete_hod.php?id=<?php echo $hod['id']; ?>" class="btn-action delete" 
                                       onclick="return confirm('Are you sure you want to delete this HOD?');">Delete</a>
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
