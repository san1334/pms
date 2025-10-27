<?php
require_once '../includes/auth_check.php';
auth_check(['admin']);
require_once '../config/db.php';

$message = '';
$message_type = '';
$dean_id = $_GET['id'] ?? null;
$dean = null;

if (!$dean_id) {
    header("Location: manage_deans.php");
    exit;
}

// Handle Update
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_dean'])) {
    $full_name = trim($_POST['full_name']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    // Use '0' as NULL for faculty_id if "Super Dean" is chosen
    $faculty_id = !empty($_POST['faculty_id']) ? (int)$_POST['faculty_id'] : NULL;
    
    if (empty($full_name) || empty($username) || empty($email)) {
        $message = "Full Name, Username, and Email are required.";
        $message_type = 'danger';
    } else {
        // Check for duplicate username or email (excluding this user)
        $check_stmt = $conn->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
        $check_stmt->bind_param("ssi", $username, $email, $dean_id);
        $check_stmt->execute();
        if ($check_stmt->get_result()->num_rows > 0) {
            $message = "Another user with this username or email already exists.";
            $message_type = 'danger';
        } else {
            // Update Dean's info
            $stmt = $conn->prepare("UPDATE users SET full_name = ?, username = ?, email = ?, faculty_id = ? WHERE id = ? AND role = 'dean'");
            $stmt->bind_param("sssii", $full_name, $username, $email, $faculty_id, $dean_id);
            
            if ($stmt->execute()) {
                $message = "Dean's information updated successfully.";
                $message_type = 'success';
            } else {
                $message = "Error updating information: " . $stmt->error;
                $message_type = 'danger';
            }
            $stmt->close();
        }
        $check_stmt->close();
    }
}

// --- Fetch current dean data ---
$stmt = $conn->prepare("SELECT full_name, username, email, faculty_id FROM users WHERE id = ? AND role = 'dean'");
$stmt->bind_param("i", $dean_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows == 1) {
    $dean = $result->fetch_assoc();
} else {
    // No dean found with this ID
    $_SESSION['error_message'] = "Dean not found.";
    header("Location: manage_deans.php");
    exit;
}
$stmt->close();

// --- Fetch faculties for the dropdown ---
$faculties = [];
$faculty_sql = "SELECT id, name FROM faculties ORDER BY name";
$faculty_result = $conn->query($faculty_sql);
if ($faculty_result->num_rows > 0) {
    while ($row = $faculty_result->fetch_assoc()) {
        $faculties[] = $row;
    }
}

$page_title = "Edit Dean";
require_once '../includes/header.php';
?>

<h1 class="page-header">Edit Dean</h1>

<div class="card" style="max-width: 700px; margin: 0 auto;">
    <div class="card-header">
        Editing: <?php echo htmlspecialchars($dean['full_name']); ?>
    </div>
    <div class="card-content">
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <form action="edit_dean.php?id=<?php echo $dean_id; ?>" method="POST">
            <input type="hidden" name="update_dean" value="1">
            
            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name" class="form-control" 
                       value="<?php echo htmlspecialchars($dean['full_name']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" class="form-control" 
                       value="<?php echo htmlspecialchars($dean['username']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" class="form-control" 
                       value="<?php echo htmlspecialchars($dean['email']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="faculty_id">Assign to Faculty</label>
                <select id="faculty_id" name="faculty_id" class="form-control">
                    <option value="0">-- Assign as Super-Dean (All Faculties) --</option>
                    <?php foreach ($faculties as $faculty): ?>
                        <option value="<?php echo $faculty['id']; ?>" <?php echo ($dean['faculty_id'] == $faculty['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($faculty['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- You could add a "Reset Password" button here that triggers another action -->
            
            <button type="submit" class="btn-submit">Update Dean Info</button>
            <a href="manage_deans.php" class="btn-action" style="background-color: #555; color: white; padding: 0.75rem 1rem; border-radius: 8px;">Cancel</a>
        </form>
    </div>
</div>

<?php
require_once '../includes/footer.php';
$conn->close();
?>
