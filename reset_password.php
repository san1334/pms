<?php
require_once 'config/db.php';

$token = $_GET['token'] ?? '';
$message = '';
$message_type = 'danger';
$show_form = false;
$user_id = null;

if (empty($token)) {
    $message = "No reset token provided.";
} else {
    // Check if token is valid and not expired
    $stmt = $conn->prepare("SELECT id FROM users WHERE reset_token = ? AND reset_token_expires > NOW()");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $show_form = true;
        $user = $result->fetch_assoc();
        $user_id = $user['id'];
    } else {
        $message = "This password reset link is invalid or has expired.";
    }
    $stmt->close();
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $posted_token = $_POST['token'];
    $pass1 = $_POST['password'];
    $pass2 = $_POST['password_confirm'];
    
    // Re-validate token on POST
    $stmt = $conn->prepare("SELECT id FROM users WHERE reset_token = ? AND reset_token_expires > NOW()");
    $stmt->bind_param("s", $posted_token);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        $user_id = $user['id'];

        if (empty($pass1) || empty($pass2)) {
            $message = "Please enter and confirm your new password.";
            $show_form = true; // Keep form visible
        } elseif ($pass1 !== $pass2) {
            $message = "Passwords do not match.";
            $show_form = true; // Keep form visible
        } else {
            // All checks passed! Update password and clear token.
            $hashed_password = password_hash($pass1, PASSWORD_DEFAULT);
            
            $update_stmt = $conn->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_token_expires = NULL WHERE id = ?");
            $update_stmt->bind_param("si", $hashed_password, $user_id);
            $update_stmt->execute();
            $update_stmt->close();
            
            $message = "Password has been reset successfully!";
            $message_type = 'success';
            $show_form = false; // Hide form on success
        }
    } else {
        $message = "Your password reset session has expired. Please try again.";
        $show_form = false;
    }
    $stmt->close();
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - MCEME Portal</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <div class="login-wrapper">
        <div class="login-container">
            <div class="login-header">
                <h1>MCEME PORTAL</h1>
                <p>Reset Your Password</p>
            </div>

            <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <?php if ($show_form): ?>
                <form action="reset_password.php?token=<?php echo htmlspecialchars($token); ?>" method="POST">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                    
                    <div class="form-group">
                        <label for="password">New Password</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    <div class="form-group">
                        <label for="password_confirm">Confirm New Password</label>
                        <input type="password" id="password_confirm" name="password_confirm" required>
                    </div>
                    <button type="submit" class="btn-submit">Set New Password</button>
                </form>
            <?php endif; ?>

            <div class="login-footer">
                <a href="login.php">Back to Login</a>
            </div>
        </div>
    </div>

</body>
</html>