<?php
// 1. Include Auth Check FIRST
require_once '../includes/auth_check.php';
auth_check(['dean']);

// 2. Include DB connection
require_once '../config/db.php';

$message = '';
$message_type = '';
$dean_id = $_SESSION['user_id'];
$dean_faculty_id = $_SESSION['faculty_id'] ?? null; // Use null coalescing
$is_super_dean = is_null($dean_faculty_id);

// --- Fetch Dashboard Stats ---
$stats = [
    'hod_count' => 0,
    'dept_count' => 0,
    'project_count' => 0,
    'course_count' => 0
];

// --- Build dynamic SQL based on role ---
$hod_sql = "SELECT COUNT(id) AS count FROM users WHERE role = 'hod'"; // Has WHERE
$dept_sql = "SELECT COUNT(id) AS count FROM departments"; // No WHERE
$project_sql = "SELECT COUNT(id) AS count FROM projects"; // No WHERE
$course_sql = "SELECT COUNT(c.id) AS count FROM courses c JOIN departments d ON c.department_id = d.id"; // No WHERE

$params = [];
$types = '';
if (!$is_super_dean) {
    // Queries that already have a WHERE clause must use AND
    $hod_sql .= " AND faculty_id = ?"; // <-- FIXED (was WHERE)
    
    // Queries that do NOT have a WHERE clause must use WHERE
    $dept_sql .= " WHERE faculty_id = ?"; // <-- CORRECT
    $project_sql .= " WHERE faculty_id = ?"; // <-- CORRECT
    $course_sql .= " WHERE d.faculty_id = ?"; // <-- CORRECT
    
    $params[] = $dean_faculty_id;
    $types = 'i';
}
// *** END CORRECTION ***

// Execute counts...
try {
    $stmt = $conn->prepare($hod_sql);
    if ($stmt) {
        if (!$is_super_dean) $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $stats['hod_count'] = $stmt->get_result()->fetch_assoc()['count'] ?? 0;
        $stmt->close();
    }

    $stmt = $conn->prepare($dept_sql);
     if ($stmt) {
        if (!$is_super_dean) $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $stats['dept_count'] = $stmt->get_result()->fetch_assoc()['count'] ?? 0;
        $stmt->close();
     }

    $stmt = $conn->prepare($project_sql);
     if ($stmt) {
        if (!$is_super_dean) $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $stats['project_count'] = $stmt->get_result()->fetch_assoc()['count'] ?? 0;
        $stmt->close();
     }

    $stmt = $conn->prepare($course_sql);
    if ($stmt) {
        if (!$is_super_dean) $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $stats['course_count'] = $stmt->get_result()->fetch_assoc()['count'] ?? 0;
        $stmt->close();
    }
} catch (mysqli_sql_exception $e) {
    error_log("Error fetching dashboard stats: " . $e->getMessage());
    // Optionally set an error message for the user
    $message = "Error loading dashboard statistics.";
    $message_type = 'danger';
}


// --- Fetch Data for Charts ---

// Chart 1: Project Status Distribution (Pie Chart)
$project_status_data = [];
$status_sql = "SELECT status, COUNT(id) as count FROM projects ";
$status_params = []; $status_types = '';
if (!$is_super_dean) {
    $status_sql .= " WHERE faculty_id = ? ";
    $status_params[] = $dean_faculty_id; $status_types = 'i';
}
$status_sql .= " GROUP BY status";
$status_stmt = $conn->prepare($status_sql);
if($status_stmt){
    if(!$is_super_dean) $status_stmt->bind_param($status_types, ...$status_params);
    $status_stmt->execute();
    $status_result = $status_stmt->get_result();
    while ($row = $status_result->fetch_assoc()) {
        // Use htmlspecialchars on labels for safety in JS
        $project_status_data[htmlspecialchars($row['status'])] = $row['count'];
    }
    $status_stmt->close();
}
$project_status_labels = json_encode(array_keys($project_status_data));
$project_status_counts = json_encode(array_values($project_status_data));

// Chart 2: Projects per Department (Bar Chart)
$projects_per_dept_data = [];
$dept_proj_sql = "SELECT d.name, COUNT(p.id) as count
                  FROM departments d
                  LEFT JOIN projects p ON d.id = p.department_id ";
$dept_proj_params = []; $dept_proj_types = '';
if (!$is_super_dean) {
    $dept_proj_sql .= " WHERE d.faculty_id = ? ";
    $dept_proj_params[] = $dean_faculty_id; $dept_proj_types = 'i';
}
$dept_proj_sql .= " GROUP BY d.id, d.name ORDER BY d.name";
$dept_proj_stmt = $conn->prepare($dept_proj_sql);
if($dept_proj_stmt){
     if(!$is_super_dean) $dept_proj_stmt->bind_param($dept_proj_types, ...$dept_proj_params);
     $dept_proj_stmt->execute();
     $dept_proj_result = $dept_proj_stmt->get_result();
     while ($row = $dept_proj_result->fetch_assoc()) {
         // Use htmlspecialchars on labels for safety in JS
         $projects_per_dept_data[htmlspecialchars($row['name'])] = $row['count'];
     }
     $dept_proj_stmt->close();
}
$dept_proj_labels = json_encode(array_keys($projects_per_dept_data));
$dept_proj_counts = json_encode(array_values($projects_per_dept_data));


// --- Fetch Pending HOD Password Resets ---
$pending_resets = [];
$reset_sql = "SELECT pr.id, u.username, u.full_name
              FROM password_resets pr
              JOIN users u ON pr.user_id = u.id
              WHERE pr.status = 'Pending' AND u.role = 'hod'";
$reset_params = []; $reset_types = '';
if (!$is_super_dean) {
    $reset_sql .= " AND u.faculty_id = ?";
    $reset_params[] = $dean_faculty_id; $reset_types = 'i';
}
$reset_stmt = $conn->prepare($reset_sql);
if($reset_stmt){
    if (!$is_super_dean) { $reset_stmt->bind_param($reset_types, ...$reset_params); }
    $reset_stmt->execute();
    $reset_result = $reset_stmt->get_result();
    while ($row = $reset_result->fetch_assoc()) { $pending_resets[] = $row; }
    $reset_stmt->close();
}

// --- Fetch Recent HOD Registrations ---
$recent_hods = [];
$recent_sql = "SELECT full_name, created_at
               FROM users
               WHERE role = 'hod'";
$recent_params = []; $recent_types = '';
if (!$is_super_dean) {
    $recent_sql .= " AND faculty_id = ?";
    $recent_params[] = $dean_faculty_id; $recent_types = 'i';
}
$recent_sql .= " ORDER BY created_at DESC LIMIT 5";

$recent_stmt = $conn->prepare($recent_sql);
if($recent_stmt){
    if (!$is_super_dean) { $recent_stmt->bind_param($recent_types, ...$recent_params); }
    $recent_stmt->execute();
    $recent_result = $recent_stmt->get_result();
    while ($row = $recent_result->fetch_assoc()) { $recent_hods[] = $row; }
    $recent_stmt->close();
}

// 3. Include Header
$page_title = "Dean Dashboard"; // Set page title *before* including header
require_once '../includes/header.php'; // Header now includes Chart.js
?>

<h1 class="page-header">
    Dean Dashboard
    <span style="font-size: 1.5rem; color: var(--text-secondary);"><?php echo $is_super_dean ? '(Super-Dean View)' : '(Faculty View)'; ?></span>
</h1>

<!-- Stat Cards Container -->
<div class="stat-cards-container">
    <a href="manage_hods.php" class="stat-card"> <div class="stat-icon icon-hods"><i class="fas fa-user-shield"></i></div> <div class="stat-info"> <span class="stat-number"><?php echo $stats['hod_count']; ?></span> <span class="stat-title">Total HODs</span> </div> </a>
    <a href="manage_departments.php" class="stat-card"> <div class="stat-icon icon-deans"><i class="fas fa-building"></i></div> <div class="stat-info"> <span class="stat-number"><?php echo $stats['dept_count']; ?></span> <span class="stat-title">Total Departments</span> </div> </a>
    <a href="projects.php" class="stat-card"> <div class="stat-icon icon-projects"><i class="fas fa-project-diagram"></i></div> <div class="stat-info"> <span class="stat-number"><?php echo $stats['project_count']; ?></span> <span class="stat-title">Total Projects</span> </div> </a>
    <a href="manage_courses.php" class="stat-card"> <div class="stat-icon icon-courses"><i class="fas fa-book"></i></div> <div class="stat-info"> <span class="stat-number"><?php echo $stats['course_count']; ?></span> <span class="stat-title">Total Courses</span> </div> </a>
</div>

<!-- Chart Container -->
<div class="dashboard-charts-layout" style="margin-top: 2rem;">
     <div class="card chart-container">
         <div class="card-header">Project Status Distribution</div>
         <div class="card-content"><canvas id="projectStatusChart"></canvas></div>
     </div>
     <div class="card chart-container">
         <div class="card-header">Projects per Department</div>
         <div class="card-content"><canvas id="projectsPerDeptChart"></canvas></div>
     </div>
</div>

<!-- Lower Dashboard Content -->
<div class="dashboard-lower-layout" style="margin-top: 2rem;">
    <!-- Pending Resets Card -->
    <div class="card form-container"> <!-- Using form-container class for flex sizing -->
         <div class="card-header">Pending HOD Password Resets</div>
         <div class="card-content">
             <table class="styled-table">
                 <thead><tr><th>HOD Name</th><th>Username</th><th>Action</th></tr></thead>
                 <tbody>
                     <?php if (empty($pending_resets)): ?>
                         <tr><td colspan="3" style="text-align: center;">No pending requests.</td></tr>
                     <?php else: ?>
                         <?php foreach ($pending_resets as $request): ?>
                             <tr>
                                 <td><?php echo htmlspecialchars($request['full_name']); ?></td>
                                 <td><?php echo htmlspecialchars($request['username']); ?></td>
                                 <td>
                                     <a href="approve_reset.php?id=<?php echo $request['id']; ?>" class="btn-action edit"
                                        onclick="return confirm('Approve password reset for <?php echo htmlspecialchars(addslashes($request['full_name'])); ?>? Their password will be set to the default.');">Approve</a>
                                 </td>
                             </tr>
                         <?php endforeach; ?>
                     <?php endif; ?>
                 </tbody>
             </table>
         </div>
    </div>
    <!-- Recent Registrations Card -->
    <div class="card table-container"> <!-- Using table-container class for flex sizing -->
         <div class="card-header">Recent HOD Registrations</div>
         <div class="card-content">
             <ul class="recent-activity-list">
                 <?php if (empty($recent_hods)): ?>
                     <li style="text-align: center; color: var(--text-secondary); border: none;">No recent HOD registrations found.</li>
                 <?php else: ?>
                     <?php foreach ($recent_hods as $hod): ?>
                         <li>
                             <div class="activity-info"><span class="activity-name"><?php echo htmlspecialchars($hod['full_name']); ?></span></div>
                             <span class="activity-time"><?php echo date('M d, Y', strtotime($hod['created_at'])); ?></span>
                         </li>
                     <?php endforeach; ?>
                 <?php endif; ?>
             </ul>
         </div>
    </div>
</div>

<!-- Chart Initialization Script -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const chartTextColor = 'rgba(240, 240, 240, 0.8)';
        const chartGridColor = 'rgba(0, 245, 212, 0.1)';
        const chartColors = [
            'rgba(0, 245, 212, 0.7)', // Teal
            'rgba(247, 37, 133, 0.7)', // Magenta
            'rgba(114, 9, 183, 0.7)',  // Purple
            'rgba(59, 130, 246, 0.7)', // Blue
            'rgba(255, 193, 7, 0.7)',  // Yellow
            'rgba(22, 163, 74, 0.7)',   // Green
            'rgba(108, 117, 125, 0.7)' // Gray
        ];

        // --- Project Status Pie Chart ---
        const statusCtx = document.getElementById('projectStatusChart');
        if (statusCtx) {
             const statusLabels = <?php echo $project_status_labels; ?> || []; // Ensure arrays exist
             const statusCounts = <?php echo $project_status_counts; ?> || [];
             if (statusLabels.length > 0 && statusCounts.length > 0) {
                 new Chart(statusCtx, {
                     type: 'pie',
                     data: {
                         labels: statusLabels,
                         datasets: [{
                             label: 'Project Count',
                             data: statusCounts,
                             backgroundColor: chartColors.slice(0, statusCounts.length), // Use appropriate number of colors
                             borderColor: 'rgba(26, 35, 75, 0.5)',
                             borderWidth: 1
                         }]
                     },
                     options: {
                         responsive: true,
                         maintainAspectRatio: false, // Allow chart to fill container height
                         plugins: {
                             legend: { position: 'top', labels: { color: chartTextColor } },
                             tooltip: { bodyColor: chartTextColor, titleColor: chartTextColor }
                         }
                     }
                 });
             } else {
                  statusCtx.parentNode.innerHTML = '<p style="text-align: center; color: var(--text-secondary); padding-top: 2rem;">No project data available for status chart.</p>';
             }
        }

        // --- Projects per Department Bar Chart ---
        const deptCtx = document.getElementById('projectsPerDeptChart');
        if (deptCtx) {
            const deptLabels = <?php echo $dept_proj_labels; ?> || []; // Ensure arrays exist
            const deptCounts = <?php echo $dept_proj_counts; ?> || [];
             if (deptLabels.length > 0 && deptCounts.length > 0) {
                 new Chart(deptCtx, {
                     type: 'bar',
                     data: {
                         labels: deptLabels,
                         datasets: [{
                             label: 'Number of Projects',
                             data: deptCounts,
                             backgroundColor: 'rgba(0, 245, 212, 0.6)',
                             borderColor: 'rgba(0, 245, 212, 1)',
                             borderWidth: 1
                         }]
                     },
                     options: {
                         responsive: true,
                         maintainAspectRatio: false, // Allow chart to fill container height
                          indexAxis: 'y', // Horizontal bars are often better for category names
                         scales: {
                             x: {
                                 beginAtZero: true,
                                 ticks: { color: chartTextColor, stepSize: Math.max(1, Math.ceil(Math.max(...deptCounts)/5)) }, // Auto step size
                                 grid: { color: chartGridColor }
                             },
                             y: {
                                 ticks: { color: chartTextColor },
                                 grid: { display: false }
                             }
                         },
                         plugins: {
                             legend: { display: false },
                             tooltip: { bodyColor: chartTextColor, titleColor: chartTextColor }
                         }
                     }
                 });
             } else {
                  deptCtx.parentNode.innerHTML = '<p style="text-align: center; color: var(--text-secondary); padding-top: 2rem;">No department data available for project chart.</p>';
             }
        }
    });
</script>


<?php
// 4. Include Footer
require_once '../includes/footer.php';
$conn->close();
?>

