<?php
require_once 'config/db.php'; // Will auto-start session
require_once 'includes/auth_check.php'; // For get_dashboard_by_role()

$error_message = '';

// If already logged in, redirect to their dashboard
if (isset($_SESSION['user_id'])) {
    $dashboard = get_dashboard_by_role($_SESSION['role']);
    header("Location: $dashboard");
    exit;
}

// Handle Login Form Submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $error_message = "Username and password are required.";
    } else {
        // Use prepared statements to prevent SQL injection
        $stmt = $conn->prepare("SELECT id, username, password, full_name, role, faculty_id, department_id, course_id, syndicate_id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();

            // Verify the hashed password
            if (password_verify($password, $user['password'])) {
                // Password is correct! Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['faculty_id'] = $user['faculty_id'];
                $_SESSION['department_id'] = $user['department_id'];
                $_SESSION['course_id'] = $user['course_id'];
                $_SESSION['syndicate_id'] = $user['syndicate_id'];

                // Redirect to the correct dashboard
                $dashboard = get_dashboard_by_role($user['role']);
                header("Location: $dashboard");
                exit;
            } else {
                $error_message = "Invalid username or password.";
            }
        } else {
            $error_message = "Invalid username or password.";
        }
        $stmt->close();
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - MCEME Project Portal</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <div class="login-wrapper">
        <div class="login-container">
            <div class="login-header">
                <h1>MCEME PORTAL</h1>
                <p>Project Management System</p>
            </div>

            <?php if (!empty($error_message)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>

            <form action="login.php" method="POST">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <button type="submit" class="btn-submit">Login</button>
            </form>

            <div class="login-footer">
                <a href="forgot_password.php">Forgot Password?</a>
            </div>
        </div>
    </div>

</body>
</html>