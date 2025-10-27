<?php
// 1. Include Auth Check FIRST
require_once 'includes/auth_check.php';
// This page is for EVERYONE who is logged in
auth_check(['admin', 'dean', 'hod', 'student']);

// 2. Include DB connection
require_once 'config/db.php';

$message = '';
$message_type = '';
$user_id = $_SESSION['user_id'];

// --- Handle Profile Update (Name/Email) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_profile'])) {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);

    if (empty($full_name) || empty($email)) {
        $message = "Full Name and Email are required.";
        $message_type = 'danger';
    } else {
        // Check if the new email is already taken by ANOTHER user
        $check_stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $check_stmt->bind_param("si", $email, $user_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {
            $message = "That email address is already in use by another account.";
            $message_type = 'danger';
        } else {
            // Update the user's info
            $update_stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ? WHERE id = ?");
            $update_stmt->bind_param("ssi", $full_name, $email, $user_id);
            
            if ($update_stmt->execute()) {
                $message = "Profile updated successfully!";
                $message_type = 'success';
                // IMPORTANT: Update the session variable so the header shows the new name
                $_SESSION['full_name'] = $full_name;
            } else {
                $message = "Error updating profile: " . $update_stmt->error;
                $message_type = 'danger';
            }
            $update_stmt->close();
        }
        $check_stmt->close();
    }
}

// --- Handle Password Change ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['change_password'])) {
    $current_pass = $_POST['current_password'];
    $new_pass = $_POST['new_password'];
    $confirm_pass = $_POST['confirm_password'];

    if (empty($current_pass) || empty($new_pass) || empty($confirm_pass)) {
        $message = "All password fields are required.";
        $message_type = 'danger';
    } elseif ($new_pass !== $confirm_pass) {
        $message = "New passwords do not match.";
        $message_type = 'danger';
    } else {
        // 1. Get user's current password hash from DB
        $pass_stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $pass_stmt->bind_param("i", $user_id);
        $pass_stmt->execute();
        $pass_result = $pass_stmt->get_result();
        $user_data = $pass_result->fetch_assoc();
        $current_hash = $user_data['password'];
        $pass_stmt->close();

        // 2. Verify current password is correct
        if (password_verify($current_pass, $current_hash)) {
            // 3. Hash and update new password
            $new_hash = password_hash($new_pass, PASSWORD_DEFAULT);
            $update_pass_stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $update_pass_stmt->bind_param("si", $new_hash, $user_id);
            
            if ($update_pass_stmt->execute()) {
                $message = "Password changed successfully!";
                $message_type = 'success';
            } else {
                $message = "Error changing password: " . $update_pass_stmt->error;
                $message_type = 'danger';
            }
            $update_pass_stmt->close();

        } else {
            $message = "Your 'Current Password' was incorrect.";
            $message_type = 'danger';
        }
    }
}


// --- Fetch current user data for the form ---
$stmt = $conn->prepare("SELECT username, full_name, email, role FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// Update session variable in case it was stale
$_SESSION['full_name'] = $user['full_name'];

// 3. Include Header
$page_title = "My Profile";
require_once 'includes/header.php';
?>

<h1 class="page-header">My Profile</h1>

<?php if (!empty($message)): ?>
    <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<!-- Two-Column Layout -->
<div class="form-and-table-layout">

    <!-- Column 1: Update Profile -->
    <div class="form-container card">
        <div class="card-header">
            Update My Information
        </div>
        <div class="card-content">
            <form action="profile.php" method="POST">
                <input type="hidden" name="update_profile" value="1">
                
                <div class="form-group">
                    <label for="username">Username (Cannot be changed)</label>
                    <input type="text" id="username" name="username" class="form-control" 
                           value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                </div>
                
                <div class="form-group">
                    <label for="role">My Role (Cannot be changed)</label>
                    <input type="text" id="role" name="role" class="form-control" 
                           value="<?php echo ucfirst(htmlspecialchars($user['role'])); ?>" disabled>
                </div>
                
                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <input type="text" id="full_name" name="full_name" class="form-control" 
                           value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" class="form-control" 
                           value="<?php echo htmlspecialchars($user['email']); ?>" required>
                </div>
                
                <button type="submit" class="btn-submit" style="width: 100%;">Update Profile</button>
            </form>
        </div>
    </div>

    <!-- Column 2: Change Password -->
    <div class="form-container card">
        <div class="card-header">
            Change My Password
        </div>
        <div class="card-content">
            <form action="profile.php" method="POST">
                <input type="hidden" name="change_password" value="1">

                <div class="form-group">
                    <label for="current_password">Current Password</label>
                    <input type="password" id="current_password" name="current_password" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" id="new_password" name="new_password" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                </div>
                
                <button type="submit" class="btn-submit" style="width: 100%;">Change Password</button>
            </form>
        </div>
    </div>
</div>

<?php
// 4. Include Footer
require_once 'includes/footer.php';
$conn->close();
?>
