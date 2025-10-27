<?php
// 1. Start the session
// This is necessary to access and destroy the session data.
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// 2. Unset all session variables
// This clears all data stored in the session.
$_SESSION = [];

// 3. Destroy the session
// This removes the session from the server.
session_destroy();

// 4. Redirect to the login page
// Send the user back to the login screen.
header("Location: login.php?message=Logged out successfully");

// 5. Exit
// Ensure no further code is executed after the redirect.
exit;
?>
