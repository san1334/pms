<?php
// includes/header.php
if (session_status() == PHP_SESSION_NONE) { session_start(); }

// Simple check, rely on auth_check.php on each page for robust security
$isLoggedIn = isset($_SESSION['user_id']);

// Determine if the current page is a public page (login, forgot, reset)
$scriptName = basename($_SERVER['PHP_SELF']);
$publicPages = ['login.php', 'forgot_password.php', 'reset_password.php'];
$isPublicPage = in_array($scriptName, $publicPages);

// Redirect to login if trying to access a protected page while not logged in
if (!$isLoggedIn && !$isPublicPage) {
    header("Location: /mceme_portal/login.php");
    exit;
}

// Only define these if logged in
$role = $isLoggedIn ? ($_SESSION['role'] ?? '') : '';
$full_name = $isLoggedIn ? htmlspecialchars($_SESSION['full_name'] ?? 'User') : '';
$current_page = $page_title ?? ''; // $page_title should be set before including this header

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo !empty($current_page) ? htmlspecialchars($current_page) . ' - ' : ''; ?>MCEME Portal</title>
    <!-- Link to LOCAL Font Awesome CSS -->
    <link rel="stylesheet" href="/mceme_portal/assets/css/all.min.css"> <!-- Correct path -->
    <!-- Link to your LOCAL styles -->
    <link rel="stylesheet" href="/mceme_portal/assets/css/style.css">
    <!-- Chart.js CDN (Keep if charts are used on any page) -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="<?php echo $isPublicPage ? 'login-page' : ''; // Used by CSS to hide header on login ?>">

<?php if (!$isPublicPage): // Only show header if NOT on a public page (and thus logged in) ?>
    <header class="main-header">
        <div class="logo-container">
            MCEME Portal
        </div>

        <nav class="main-nav">
            <ul>
                <!-- Dynamic Navigation based on Role -->
                <?php if ($role == 'admin'): ?>
                    <li><a href="/mceme_portal/admin/dashboard.php" class="<?php echo $current_page == 'Admin Dashboard' ? 'active' : ''; ?>">Dashboard</a></li>
                    <li><a href="/mceme_portal/admin/manage_faculties.php" class="<?php echo $current_page == 'Manage Faculties' ? 'active' : ''; ?>">Faculties</a></li>
                    <li><a href="/mceme_portal/admin/manage_deans.php" class="<?php echo $current_page == 'Manage Deans' ? 'active' : ''; ?>">Deans</a></li>
                    <li><a href="/mceme_portal/admin/project_history.php" class="<?php echo $current_page == 'Project History' ? 'active' : ''; ?>">Proj History</a></li>
                    <li><a href="/mceme_portal/admin/diary_history.php" class="<?php echo $current_page == 'Project Diary History' ? 'active' : ''; ?>">Diary History</a></li>

                <?php elseif ($role == 'dean'): ?>
                    <li><a href="/mceme_portal/dean/dashboard.php" class="<?php echo $current_page == 'Dean Dashboard' ? 'active' : ''; ?>">Dashboard</a></li>
                    <li><a href="/mceme_portal/dean/manage_hods.php" class="<?php echo $current_page == 'Manage HODs' ? 'active' : ''; ?>">HODs</a></li>
                    <li><a href="/mceme_portal/dean/manage_departments.php" class="<?php echo $current_page == 'Manage Departments' ? 'active' : ''; ?>">Departments</a></li>
                    <li><a href="/mceme_portal/dean/projects.php" class="<?php echo $current_page == 'Manage Projects' ? 'active' : ''; ?>">Projects</a></li>
                    <li><a href="/mceme_portal/dean/allot_projects.php" class="<?php echo $current_page == 'Allot Projects' ? 'active' : ''; ?>">Allot Proj</a></li>
                    <li><a href="/mceme_portal/dean/manage_courses.php" class="<?php echo $current_page == 'Manage Courses' ? 'active' : ''; ?>">Courses</a></li>
                    <li><a href="/mceme_portal/dean/import_nominal_roll.php" class="<?php echo ($current_page == 'Import Nominal Roll' || $current_page == 'Print Nominal Roll') ? 'active' : ''; ?>">Nominal Roll</a></li>
                    <li><a href="/mceme_portal/dean/find_projects.php" class="<?php echo $current_page == 'Find Projects' ? 'active' : ''; ?>">Find Proj</a></li>

                <?php elseif ($role == 'hod'): ?>
                     <li><a href="/mceme_portal/hod/dashboard.php" class="<?php echo $current_page == 'HOD Dashboard' ? 'active' : ''; ?>">Dashboard</a></li>
                     <li><a href="/mceme_portal/hod/manage_syndicates.php" class="<?php echo $current_page == 'Manage Syndicates' ? 'active' : ''; ?>">Syndicates</a></li>
                     <li><a href="/mceme_portal/hod/allot_projects.php" class="<?php echo $current_page == 'Allot Projects' ? 'active' : ''; ?>">Allot Proj</a></li>
                     <li><a href="/mceme_portal/hod/document_categories.php" class="<?php echo $current_page == 'Doc Categories' ? 'active' : ''; ?>">Doc Cats</a></li>
                     <li><a href="/mceme_portal/hod/tech_presentations.php" class="<?php echo $current_page == 'Tech Presentations' ? 'active' : ''; ?>">Tech Pres</a></li>
                     <!-- Consolidated Approvals Link -->
                     <li><a href="/mceme_portal/hod/approve_documents.php" class="<?php echo ($current_page == 'Approve Documents' || $current_page == 'Approve Presentations' || $current_page == 'Approve Diary') ? 'active' : ''; ?>">Approvals</a></li>
                     <li><a href="/mceme_portal/dean/print_nominal_roll.php" class="<?php echo $current_page == 'Print Nominal Roll' ? 'active' : ''; ?>">Nominal Roll</a></li>
                     <li><a href="/mceme_portal/hod/find_projects.php" class="<?php echo $current_page == 'Find Projects' ? 'active' : ''; ?>">Find Proj</a></li>
                     <li><a href="/mceme_portal/hod/diary_history.php" class="<?php echo $current_page == 'Project Diary History' ? 'active' : ''; ?>">Diary Hist</a></li>

                <?php elseif ($role == 'student'): ?>
                    <li><a href="/mceme_portal/student/dashboard.php" class="<?php echo $current_page == 'My Dashboard' ? 'active' : ''; ?>">My Dashboard</a></li>
                    <li><a href="/mceme_portal/student/document_retrieval.php" class="<?php echo $current_page == 'Find Projects' ? 'active' : ''; ?>">Find Projects</a></li>
                <?php endif; ?>
            </ul>
        </nav>

        <div class="user-menu">
            <span>Welcome, <?php echo $full_name; ?></span>
            <!-- Notification Bell -->
            <a href="#" id="notification-bell" title="Notifications">
                <i class="fas fa-bell"></i>
                <span class="notification-count" style="display: none;"></span>
            </a>
            <a href="/mceme_portal/profile.php" title="My Profile"><i class="fas fa-user-cog"></i></a>
            <a href="/mceme_portal/logout.php" class="logout-btn">Logout</a>
        </div>
    </header>
<?php endif; ?>

<!-- Main Content Wrapper (closed in footer) -->
<main class="main-content <?php echo $isPublicPage ? 'full-width' : ''; ?>">
    <!-- Page specific content starts here -->

