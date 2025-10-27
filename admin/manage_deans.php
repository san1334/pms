<?php
// 1. Include Auth Check FIRST
require_once '../includes/auth_check.php';
auth_check(['admin']); // Only 'admin' can access this page

// 2. Include DB connection
require_once '../config/db.php';

$message = '';
$message_type = '';

// --- Handle Add Dean Form (POST Request) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_dean'])) {
    
    $full_name = trim($_POST['full_name']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    // Use '0' as NULL for faculty_id if "Super Dean" is chosen
    $faculty_id = !empty($_POST['faculty_id']) ? (int)$_POST['faculty_id'] : NULL;
    
    // Set a default password. The Dean can change it later.
    $default_password = 'password123';
    $hashed_password = password_hash($default_password, PASSWORD_DEFAULT);
    
    if (empty($full_name) || empty($username) || empty($email)) {
        $message = "Full Name, Username, and Email are required.";
        $message_type = 'danger';
    } else {
        // Check if username or email is already taken
        $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $check_stmt->bind_param("ss", $username, $email);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $message = "Username or Email already exists.";
            $message_type = 'danger';
        } else {
            // Insert new Dean
            $stmt = $conn->prepare("INSERT INTO users (username, password, full_name, email, role, faculty_id) VALUES (?, ?, ?, ?, 'dean', ?)");
            $stmt->bind_param("ssssi", $username, $hashed_password, $full_name, $email, $faculty_id);
            
            if ($stmt->execute()) {
                $message = "New Dean registered successfully. Default password is 'password123'.";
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

// Fetch faculties for the dropdown
$faculties = [];
$faculty_sql = "SELECT id, name FROM faculties ORDER BY name";
$faculty_result = $conn->query($faculty_sql);
if ($faculty_result->num_rows > 0) {
    while ($row = $faculty_result->fetch_assoc()) {
        $faculties[] = $row;
    }
}

// Fetch existing Deans for the list
$deans = [];
$dean_sql = "SELECT u.id, u.username, u.full_name, u.email, f.name AS faculty_name 
             FROM users u 
             LEFT JOIN faculties f ON u.faculty_id = f.id
             WHERE u.role = 'dean'
             ORDER BY u.full_name";
$dean_result = $conn->query($dean_sql);
if ($dean_result->num_rows > 0) {
    while ($row = $dean_result->fetch_assoc()) {
        $deans[] = $row;
    }
}

// 3. Include Header
$page_title = "Manage Deans"; // Set the page title
require_once '../includes/header.php';
?>

<h1 class="page-header">Manage Deans</h1>

<?php if (!empty($message)): ?>
    <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<!-- Two-Column Layout -->
<div class="form-and-table-layout">

    <!-- Add New Dean Form Card -->
    <div class="form-container card">
        <div class="card-header">
            Register New Dean
        </div>
        <div class="card-content">
            <form action="manage_deans.php" method="POST">
                <input type="hidden" name="add_dean" value="1">
                
                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <input type="text" id="full_name" name="full_name" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="username">Username (e.g., dean_cs)</label>
                    <input type="text" id="username" name="username" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="faculty_id">Assign to Faculty</label>
                    <select id="faculty_id" name="faculty_id" class="form-control">
                        <option value="0">-- Assign as Super-Dean (All Faculties) --</option>
                        <?php foreach ($faculties as $faculty): ?>
                            <option value="<?php echo $faculty['id']; ?>">
                                <?php echo htmlspecialchars($faculty['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <button type="submit" class="btn-submit" style="width: 100%;">Register Dean</button>
            </form>
        </div>
    </div>

    <!-- Existing Deans List Card -->
    <div class="table-container card">
        <div class="card-header">
            Current Deans
        </div>
        <div class="card-content">
            <table class="styled-table">
                <thead>
                    <tr>
                        <th>Full Name</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Faculty</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($deans)): ?>
                        <tr>
                            <td colspan="5" style="text-align: center;">No Deans found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($deans as $dean): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($dean['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($dean['username']); ?></td>
                                <td><?php echo htmlspecialchars($dean['email']); ?></td>
                                <td>
                                    <?php if (empty($dean['faculty_name'])): ?>
                                        <span class="role-super">Super-Dean</span>
                                    <?php else: ?>
                                        <?php echo htmlspecialchars($dean['faculty_name']); ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="edit_dean.php?id=<?php echo $dean['id']; ?>" class="btn-action edit">Edit</a>
                                    <a href="delete_dean.php?id=<?php echo $dean['id']; ?>" class="btn-action delete" 
                                       onclick="return confirm('Are you sure you want to delete this dean? This will unassign them from their faculty.');">Delete</a>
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
