<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
     require_once 'includes/auth_check.php';
    
    $dashboard_url = get_dashboard_by_role($_SESSION['role']);
       header("Location: " . $dashboard_url);
    exit;

} else {
   header("Location: login.php");
    exit;
}

?>
