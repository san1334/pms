<?php
// 1. Include Auth Check FIRST
require_once '../includes/auth_check.php';
auth_check(['hod']);

// 2. Include DB connection
require_once '../config/db.php';
// REMOVED: Error reporting settings - turn back on if needed for other issues
// error_reporting(E_ALL);
// ini_set('display_errors', 1);
error_reporting(0); // Turn off errors for production
ini_set('display_errors', 0); // Turn off errors for production


$hod_id = $_SESSION['user_id'];
$hod_dept_id = $_SESSION['department_id'] ?? null;

// --- Fetch Dashboard Stats ---
// ... (Keep existing stat count queries) ...
$reset_count = 0; $doc_count = 0; $pres_count = 0;
if ($hod_dept_id) {
    $reset_sql = "SELECT COUNT(pr.id) AS count FROM password_resets pr JOIN users u ON pr.user_id = u.id WHERE pr.status = 'Pending' AND u.role = 'student' AND u.department_id = ?";
    $reset_stmt = $conn->prepare($reset_sql); if($reset_stmt){ $reset_stmt->bind_param("i", $hod_dept_id); $reset_stmt->execute(); $reset_count = $reset_stmt->get_result()->fetch_assoc()['count'] ?? 0; $reset_stmt->close(); }
    $doc_sql = "SELECT COUNT(pd.id) AS count FROM project_documents pd JOIN users u ON pd.student_id = u.id WHERE u.department_id = ? AND pd.status = 'Pending'";
    $doc_stmt = $conn->prepare($doc_sql); if($doc_stmt){ $doc_stmt->bind_param("i", $hod_dept_id); $doc_stmt->execute(); $doc_count = $doc_stmt->get_result()->fetch_assoc()['count'] ?? 0; $doc_stmt->close(); }
    $pres_sql = "SELECT COUNT(pa.id) AS count FROM presentation_allotments pa JOIN syndicates s ON pa.syndicate_id = s.id WHERE s.department_id = ? AND pa.status = 'Pending' AND pa.file_path IS NOT NULL";
    $pres_stmt = $conn->prepare($pres_sql); if($pres_stmt){ $pres_stmt->bind_param("i", $hod_dept_id); $pres_stmt->execute(); $pres_count = $pres_stmt->get_result()->fetch_assoc()['count'] ?? 0; $pres_stmt->close(); }
}


// --- Fetch Data for Charts ---
$project_status_data = [];
$doc_approval_data = ['Pending' => 0, 'Approved' => 0, 'Rejected' => 0]; // Initialize with defaults

if ($hod_dept_id) {
    // Chart 1: Project Status within Department (Pie Chart)
    $status_sql = "SELECT status, COUNT(id) as count FROM projects WHERE department_id = ? GROUP BY status";
    $status_stmt = $conn->prepare($status_sql);
    if($status_stmt){
        $status_stmt->bind_param("i", $hod_dept_id);
        $status_stmt->execute();
        $status_result = $status_stmt->get_result();
        while ($row = $status_result->fetch_assoc()) {
            // Use raw status from DB as key
            $project_status_data[$row['status']] = $row['count'];
        }
        $status_stmt->close();
    } else { error_log("Error preparing project status query: ".$conn->error); }

    // Chart 2: Document Approval Status (Bar Chart)
    $doc_appr_sql = "SELECT pd.status, COUNT(pd.id) as count
                     FROM project_documents pd
                     JOIN users u ON pd.student_id = u.id
                     WHERE u.department_id = ?
                     GROUP BY pd.status";
    $doc_appr_stmt = $conn->prepare($doc_appr_sql);
    if ($doc_appr_stmt){
        $doc_appr_stmt->bind_param("i", $hod_dept_id);
        $doc_appr_stmt->execute();
        $doc_appr_result = $doc_appr_stmt->get_result();
        while ($row = $doc_appr_result->fetch_assoc()) {
             // Only update if the status is one we expect (Pending, Approved, Rejected)
             if (array_key_exists($row['status'], $doc_approval_data)) {
                 $doc_approval_data[$row['status']] = $row['count'];
             }
        }
         $doc_appr_stmt->close();
    } else { error_log("Error preparing doc approval query: ".$conn->error); }
}

// --- REMOVED DEBUGGING DUMPS ---
// echo "DEBUGGING - Project Status Data:<pre>";
// var_dump($project_status_data);
// echo "</pre>";
// echo "DEBUGGING - Document Approval Data:<pre>";
// var_dump($doc_approval_data);
// echo "</pre>";
// // die("--- End Debug ---");


// Encode data for JavaScript, ensuring keys/values are preserved
$project_status_labels = json_encode(array_keys($project_status_data));
$project_status_counts = json_encode(array_values($project_status_data));
$doc_approval_labels = json_encode(array_keys($doc_approval_data));
$doc_approval_counts = json_encode(array_values($doc_approval_data));


// --- Fetch Pending Student Password Resets List ---
// ... (Keep existing reset list query) ...
$pending_resets = [];
if ($hod_dept_id) {
    $reset_list_sql = "SELECT pr.id, u.username, u.full_name FROM password_resets pr JOIN users u ON pr.user_id = u.id WHERE pr.status = 'Pending' AND u.role = 'student' AND u.department_id = ?";
    $reset_list_stmt = $conn->prepare($reset_list_sql); if($reset_list_stmt){ $reset_list_stmt->bind_param("i", $hod_dept_id); $reset_list_stmt->execute(); $reset_result = $reset_list_stmt->get_result(); while ($row = $reset_result->fetch_assoc()) { $pending_resets[] = $row; } $reset_list_stmt->close(); }
}

// 3. Include Header
$page_title = "HOD Dashboard";
require_once '../includes/header.php';
?>

<h1 class="page-header">HOD Dashboard</h1>

<!-- Stat Cards Container -->
<div class="stat-cards-container">
     <a href="#pending-resets" class="stat-card"> <div class="stat-icon icon-students"><i class="fas fa-key"></i></div> <div class="stat-info"> <span class="stat-number"><?php echo $reset_count; ?></span> <span class="stat-title">Pending Student Resets</span> </div> </a>
     <a href="approve_documents.php" class="stat-card"> <div class="stat-icon icon-projects"><i class="fas fa-file-alt"></i></div> <div class="stat-info"> <span class="stat-number"><?php echo $doc_count; ?></span> <span class="stat-title">Pending Documents</span> </div> </a>
     <a href="approve_presentations.php" class="stat-card"> <div class="stat-icon icon-courses"><i class="fas fa-chalkboard-teacher"></i></div> <div class="stat-info"> <span class="stat-number"><?php echo $pres_count; ?></span> <span class="stat-title">Pending Presentations</span> </div> </a>
</div>

<!-- Chart Container - Uses the grid layout from CSS -->
<div class="dashboard-charts-layout">
     <div class="card chart-container">
         <div class="card-header">Project Status (Dept)</div>
         <div class="card-content"><canvas id="projectStatusChartHod"></canvas></div>
     </div>
     <div class="card chart-container">
         <div class="card-header">Document Approval Status</div>
         <div class="card-content"><canvas id="docApprovalChart"></canvas></div>
     </div>
</div>

<!-- Lower Dashboard Content - Uses the grid layout from CSS -->
<div class="dashboard-lower-layout">
    <!-- Pending Student Resets Card -->
    <div id="pending-resets" class="card">
         <div class="card-header"> Pending Student Password Resets </div>
         <div class="card-content">
             <table class="styled-table">
                 <thead> <tr> <th>Student Name</th> <th>Username</th> <th>Action</th> </tr> </thead>
                 <tbody>
                     <?php if (empty($pending_resets)): ?>
                         <tr><td colspan="3" style="text-align: center;">No pending requests.</td></tr>
                     <?php else: ?>
                         <?php foreach ($pending_resets as $request): ?>
                             <tr>
                                 <td><?php echo htmlspecialchars($request['full_name']); ?></td>
                                 <td><?php echo htmlspecialchars($request['username']); ?></td>
                                 <td>
                                     <a href="approve_student_reset.php?id=<?php echo $request['id']; ?>" class="btn-action edit"
                                        onclick="return confirm('Approve password reset for <?php echo htmlspecialchars(addslashes($request['full_name'])); ?>? Their password will be set to 123456.');">Approve</a>
                                 </td>
                             </tr>
                         <?php endforeach; ?>
                     <?php endif; ?>
                 </tbody>
             </table>
         </div>
    </div>
     <!-- Placeholder -->
     <div class="card">
          <div class="card-header"> Department Overview </div>
          <div class="card-content"> <p style="color: var(--text-secondary);">Syndicate progress or other relevant information could go here.</p> </div>
     </div>
</div>

<!-- Chart Initialization Script -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // --- REMOVED Console Logs ---
        // console.log("Project Status Labels:", <?php echo $project_status_labels; ?>);
        // console.log("Project Status Counts:", <?php echo $project_status_counts; ?>);
        // console.log("Doc Approval Labels:", <?php echo $doc_approval_labels; ?>);
        // console.log("Doc Approval Counts:", <?php echo $doc_approval_counts; ?>);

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
        const statusColors = {
            'Pending': 'rgba(255, 193, 7, 0.7)', // Yellow
            'Approved': 'rgba(22, 163, 74, 0.7)',  // Green
            'Rejected': 'rgba(247, 37, 133, 0.7)' // Magenta
        };


        // --- HOD Project Status Pie Chart ---
        const statusCtxHod = document.getElementById('projectStatusChartHod');
        if (statusCtxHod) {
             // Use JSON parsed data directly
             const statusLabelsHod = <?php echo $project_status_labels; ?> || [];
             const statusCountsHod = <?php echo $project_status_counts; ?> || [];
             // Check if BOTH arrays have data
             if (statusLabelsHod.length > 0 && statusCountsHod.length > 0 && statusCountsHod.some(c => c > 0)) {
                 new Chart(statusCtxHod, {
                     type: 'pie',
                     data: {
                         labels: statusLabelsHod,
                         datasets: [{
                             label: 'Project Count',
                             data: statusCountsHod,
                             backgroundColor: chartColors.slice(0, statusCountsHod.length),
                             borderColor: 'rgba(26, 35, 75, 0.5)',
                             borderWidth: 1
                         }]
                      },
                     options: {
                         responsive: true,
                         maintainAspectRatio: false,
                         plugins: { legend: { position: 'top', labels: { color: chartTextColor } } }
                     }
                 });
             } else {
                  statusCtxHod.parentNode.innerHTML = '<p style="text-align: center; color: var(--text-secondary); padding-top: 2rem;">No project data available for status chart.</p>';
             }
        } else { console.error("Canvas element 'projectStatusChartHod' not found."); }

        // --- Document Approval Bar Chart ---
        const docApprCtx = document.getElementById('docApprovalChart');
        if (docApprCtx) {
            // Use JSON parsed data directly
            const docApprLabels = <?php echo $doc_approval_labels; ?> || [];
            const docApprCounts = <?php echo $doc_approval_counts; ?> || [];
             // Check if labels exist and counts have at least one non-zero value
             if (docApprLabels.length > 0 && docApprCounts.length > 0 && docApprCounts.some(count => count > 0)) {
                 new Chart(docApprCtx, {
                     type: 'bar',
                     data: {
                         labels: docApprLabels,
                         datasets: [{
                             label: 'Document Count',
                             data: docApprCounts,
                             backgroundColor: docApprLabels.map(label => statusColors[label] || 'rgba(108, 117, 125, 0.7)'),
                             borderColor: docApprLabels.map(label => statusColors[label]?.replace('0.7', '1') || 'rgba(108, 117, 125, 1)'),
                             borderWidth: 1
                         }]
                      },
                     options: {
                         responsive: true,
                         maintainAspectRatio: false,
                         scales: {
                             y: { beginAtZero: true, ticks: { color: chartTextColor, stepSize: 1 }, grid: { color: chartGridColor } },
                             x: { ticks: { color: chartTextColor }, grid: { display: false } }
                         },
                         plugins: { legend: { display: false } }
                     }
                 });
             } else {
                  docApprCtx.parentNode.innerHTML = '<p style="text-align: center; color: var(--text-secondary); padding-top: 2rem;">No document data available for approval chart.</p>';
             }
        } else { console.error("Canvas element 'docApprovalChart' not found."); }
    });
</script>


<?php
// 4. Include Footer
require_once '../includes/footer.php';
// Turn off error display before closing connection / ending script
// error_reporting(0); // Keep errors on for now if still debugging other things
// ini_set('display_errors', 0);
$conn->close();
?>

