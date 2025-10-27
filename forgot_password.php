<?php
require_once 'config/db.php'; // Will auto-start session
require_once 'includes/auth_check.php'; // For get_dashboard_by_role()

$message = '';
$message_type = 'success'; // Default to success for security

// --- THIS IS A PLACEHOLDER for email sending ---
// XAMPP cannot send email by default. You MUST use a library like PHPMailer
// See notes at the end of this response.
function send_reset_email($email, $token) {
    $reset_link = "http://localhost/mceme_portal/reset_password.php?token=" . $token;
    $subject = "Password Reset Request for MCEME Portal";
    $body = "You are receiving this email because a password reset request was made for your account.\n\n";
    $body .= "Click this link to reset your password (link is valid for 1 hour):\n";
    $body .= $reset_link . "\n\n";
    $body .= "If you did not request this, please ignore this email.";
    $headers = "From: no-reply@mceme.com";

    // mail() function is unreliable. This is just a placeholder.
    // if (mail($email, $subject, $body, $headers)) {
    //     return true;
    // }
    // return false;

    // For testing, we'll just return true
    error_log("Password reset link for $email: $reset_link");
    return true;
}
// --- END OF PLACEHOLDER ---


if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username_or_email = $_POST['username_or_email'];

    // Find the user by either username or email
    $stmt = $conn->prepare("SELECT id, username, email, role FROM users WHERE username = ? OR email = ?");
    $stmt->bind_param("ss", $username_or_email, $username_or_email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        $user_id = $user['id'];
        $role = $user['role'];
        $email = $user['email'];

        // --- Handle based on role, as per your project brief ---
        if ($role == 'student' || $role == 'hod') {
            // APPROVAL-BASED FLOW for Student and HOD
            
            // Check if a pending request already exists
            $check_stmt = $conn->prepare("SELECT id FROM password_resets WHERE user_id = ? AND status = 'Pending'");
            $check_stmt->bind_param("i", $user_id);
            $check_stmt->execute();
            if ($check_stmt->get_result()->num_rows == 0) {
                // No pending request, so create one
                $insert_stmt = $conn->prepare("INSERT INTO password_resets (user_id, status) VALUES (?, 'Pending')");
                $insert_stmt->bind_param("i", $user_id);
                $insert_stmt->execute();
                $insert_stmt->close();
            }
            $check_stmt->close();
            
            $approver = ($role == 'student') ? 'HOD' : 'Dean';
            $message = "A reset request has been sent to your $approver for approval. Please contact them.";
            $message_type = 'success';

        } elseif ($role == 'admin' || $role == 'dean') {
            // TOKEN-BASED (EMAIL) FLOW for Admin and Dean
            if (empty($email)) {
                $message = "Error: No email address is associated with this account. Please contact system support.";
                $message_type = 'danger';
            } else {
                $token = bin2hex(random_bytes(32));
                $expires = date("Y-m-d H:i:s", time() + 3600); // 1 hour expiry

                $update_stmt = $conn->prepare("UPDATE users SET reset_token = ?, reset_token_expires = ? WHERE id = ?");
                $update_stmt->bind_param("ssi", $token, $expires, $user_id);
                $update_stmt->execute();

                if ($update_stmt->affected_rows > 0) {
                    if (send_reset_email($email, $token)) {
                        $message = "If an account exists for that user, a password reset link has been sent to the associated email address.";
                        $message_type = 'success';
                    } else {
                        $message = "Could not send reset email. Please try again later.";
                        $message_type = 'danger';
                    }
                }
                $update_stmt->close();
            }
        }
    } else {
        // Security: Don't reveal if user exists or not
        $message = "If an account exists for that user, instructions have been sent or a request has been filed.";
        $message_type = 'success';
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
    <title>Forgot Password - MCEME Portal</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <div class="login-wrapper">
        <div class="login-container">
            <div class="login-header">
                <h1>MCEME PORTAL</h1>
                <p>Forgot Password</p>
            </div>

            <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <form action="forgot_password.php" method="POST">
                <div class="form-group">
                    <label for="username_or_email">Username or Email</label>
                    <input type="text" id="username_or_email" name="username_or_email" required>
                </div>
                <button type="submit" class="btn-submit">Send Reset Instructions</button>
            </form>

            <div class="login-footer">
                <a href="login.php">Back to Login</a>
            </div>
        </div>
    </div>

</body>
</html>