<?php
// 1. Include Auth Check FIRST
require_once '../includes/auth_check.php';
auth_check(['admin']); // Only 'admin' can access this page

// 2. Include DB connection
require_once '../config/db.php';

// --- Page-Specific Logic: Fetch Dashboard Stats ---
$stats = [
    'faculty_count' => 0,
    'dean_count' => 0,
    'hod_count' => 0,
    'student_count' => 0,
    'project_count' => 0
];

// Query to get all counts in one go
$sql = "SELECT
            (SELECT COUNT(id) FROM faculties) AS faculty_count,
            (SELECT COUNT(id) FROM users WHERE role = 'dean') AS dean_count,
            (SELECT COUNT(id) FROM users WHERE role = 'hod') AS hod_count,
            (SELECT COUNT(id) FROM users WHERE role = 'student') AS student_count,
            (SELECT COUNT(id) FROM projects) AS project_count";

$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    $stats = $result->fetch_assoc();
}

// Fetch recent activity (e.g., last 5 registered users)
$recent_users = [];
$sql_recent = "SELECT full_name, role, created_at 
               FROM users 
               ORDER BY created_at DESC 
               LIMIT 5";
$result_recent = $conn->query($sql_recent);
if ($result_recent && $result_recent->num_rows > 0) {
    while ($row = $result_recent->fetch_assoc()) {
        $recent_users[] = $row;
    }
}


// 3. Include Header
require_once '../includes/header.php';
?>

<h1 class="page-header">Admin Dashboard</h1>

<!-- Stat Cards Container -->
<div class="stat-cards-container">
    
    <a href="manage_faculties.php" class="stat-card">
        <div class="stat-icon icon-faculties">
            <i class="fas fa-building"></i>
        </div>
        <div class="stat-info">
            <span class="stat-number"><?php echo $stats['faculty_count']; ?></span>
            <span class="stat-title">Total Faculties</span>
        </div>
    </a>

    <a href="manage_deans.php" class="stat-card">
        <div class="stat-icon icon-deans">
            <i class="fas fa-user-tie"></i>
        </div>
        <div class="stat-info">
            <span class="stat-number"><?php echo $stats['dean_count']; ?></span>
            <span class="stat-title">Total Deans</span>
        </div>
    </a>

    <a href="#" class="stat-card"> <!-- Link to HODs (maybe a read-only list for admin) -->
        <div class="stat-icon icon-hods">
            <i class="fas fa-user-shield"></i>
        </div>
        <div class="stat-info">
            <span class="stat-number"><?php echo $stats['hod_count']; ?></span>
            <span class="stat-title">Total HODs</span>
        </div>
    </a>

    <a href="#" class="stat-card"> <!-- Link to Students (read-only list) -->
        <div class="stat-icon icon-students">
            <i class="fas fa-users"></i>
        </div>
        <div class="stat-info">
            <span class="stat-number"><?php echo $stats['student_count']; ?></span>
            <span class="stat-title">Total Students</span>
        </div>
    </a>

    <a href="#" class="stat-card"> <!-- Link to Projects (read-only list) -->
        <div class="stat-icon icon-projects">
            <i class="fas fa-project-diagram"></i>
        </div>
        <div class="stat-info">
            <span class="stat-number"><?php echo $stats['project_count']; ?></span>
            <span class="stat-title">Total Projects</span>
        </div>
    </a>

</div>

<!-- Modules & Recent Activity Card -->
<div class="card" style="margin-top: 2rem;">
    <div class="card-header">
        Overview & Modules
    </div>
    <div class="card-content">
        
        <!-- Admin Modules (Quick Actions) -->
        <div class="quick-actions">
            <h4>Admin Modules</h4>
            <a href="manage_faculties.php" class="btn-action-lg">
                <i class="fas fa-building"></i> Manage Faculties
            </a>
            <a href="manage_deans.php" class="btn-action-lg">
                <i class="fas fa-user-tie"></i> Manage Deans
            </a>
            <!-- Add other high-level admin actions here -->
        </div>

        <!-- Recent Activity -->
        <div class="recent-activity">
            <h4 style="margin-top: 2rem; border-top: 1px solid var(--border-color); padding-top: 2rem;">Recent Registrations</h4>
            <ul class="recent-activity-list">
                <?php if (empty($recent_users)): ?>
                    <li>No recent activity.</li>
                <?php else: ?>
                    <?php foreach ($recent_users as $user): ?>
                        <li>
                            <div class="activity-info">
                                <span class="activity-name"><?php echo htmlspecialchars($user['full_name']); ?></span>
                                <span class="activity-role"><?php echo ucfirst(htmlspecialchars($user['role'])); ?></span>
                            </div>
                            <span class="activity-time">
                                <?php echo date('M d, Y', strtotime($user['created_at'])); ?>
                            </span>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul>
        </div>

    </div>
</div>


<?php
// 4. Include Footer
require_once '../includes/footer.php';
$conn->close();
?>