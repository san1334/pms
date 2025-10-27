<?php
// 1. Include Auth Check FIRST
require_once '../includes/auth_check.php';
auth_check(['admin']); // Only Admin

// 2. Include DB connection
require_once '../config/db.php';

// --- Fetch Project History Data ---
$project_history = [];
$sql = "SELECT
            p.id,
            p.title,
            p.created_at,
            p.allotted_dept_at,
            p.allotted_syndicate_at,
            f.name AS faculty_name,
            d.name AS department_name,
            s.name AS syndicate_name,
            p.status
        FROM projects p
        LEFT JOIN faculties f ON p.faculty_id = f.id
        LEFT JOIN departments d ON p.department_id = d.id
        LEFT JOIN syndicates s ON p.syndicate_id = s.id
        ORDER BY p.id DESC"; // Show newest projects first

$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $project_history[] = $row;
    }
} else {
    // Handle query error if needed
    error_log("Error fetching project history: " . $conn->error);
}


// 3. Include Header
$page_title = "Project History"; // Set page title
require_once '../includes/header.php';
?>

<h1 class="page-header">Project Lifecycle History</h1>

<div class="card table-container"> <!-- Use table-container for full width -->
    <div class="card-header">
        Project Timestamps
    </div>
    <div class="card-content">
        <table class="styled-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Project Title</th>
                    <th>Faculty</th>
                    <th>Dept Allotted</th>
                    <th>Syndicate Allotted</th>
                    <th>Created On</th>
                    <th>Dept Allotted On</th>
                    <th>Synd Allotted On</th>
                    <th>Current Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($project_history)): ?>
                    <tr>
                        <td colspan="9" style="text-align: center;">No project history found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($project_history as $project): ?>
                        <tr>
                            <td><?php echo $project['id']; ?></td>
                            <td style="color: var(--text-primary); font-weight: 500;"><?php echo htmlspecialchars($project['title']); ?></td>
                            <td><?php echo htmlspecialchars($project['faculty_name'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($project['department_name'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($project['syndicate_name'] ?? 'N/A'); ?></td>
                            <td><?php echo $project['created_at'] ? date('d M Y H:i', strtotime($project['created_at'])) : 'N/A'; ?></td>
                            <td><?php echo $project['allotted_dept_at'] ? date('d M Y H:i', strtotime($project['allotted_dept_at'])) : '-'; ?></td>
                            <td><?php echo $project['allotted_syndicate_at'] ? date('d M Y H:i', strtotime($project['allotted_syndicate_at'])) : '-'; ?></td>
                            <td>
                                <span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $project['status'])); ?>">
                                    <?php echo htmlspecialchars($project['status']); ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
// 4. Include Footer
require_once '../includes/footer.php';
$conn->close();
?>
