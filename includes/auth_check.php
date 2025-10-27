<?php
// includes/auth_check.php

// Ensure session is started (db.php should do this, but as a fallback)
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

/**
 * Checks if a user is logged in and has one of the allowed roles.
 * @param array $allowed_roles An array of roles, e.g., ['admin', 'dean']
 */
function auth_check($allowed_roles) {
    // 1. Check if user is logged in
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
        header("Location: /mceme_portal/login.php?error=Not logged in");
        exit;
    }

    // 2. Check if user has the correct role for this page
    if (!in_array($_SESSION['role'], $allowed_roles)) {
        // Redirect to their own dashboard if they are in the wrong section
        $role_dashboard = get_dashboard_by_role($_SESSION['role']);
        header("Location: /mceme_portal/$role_dashboard?error=Unauthorized");
        exit;
    }

    // If we reach here, the user is authenticated and authorized.
}

/**
 * Returns the path to the user's dashboard based on their role.
 * @param string $role
 * @return string
 */
function get_dashboard_by_role($role) {
    switch ($role) {
        case 'admin':
            return 'admin/dashboard.php';
        case 'dean':
            return 'dean/dashboard.php';
        case 'hod':
            return 'hod/dashboard.php';
        case 'student':
            return 'student/dashboard.php';
        default:
            return 'login.php';
    }
}
?>