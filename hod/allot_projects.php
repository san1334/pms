<?php
// 1. Include Auth Check FIRST
require_once '../includes/auth_check.php';
auth_check(['hod']);

// 2. Include DB connection
require_once '../config/db.php';

$message = '';
$message_type = '';
$hod_id = $_SESSION['user_id'];
$hod_dept_id = $_SESSION['department_id'];

// --- Handle Project Allotment Form ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['allot_project'])) {
    $project_id = (int)$_POST['project_id'];
    $syndicate_id = (int)$_POST['syndicate_id'];

    if (empty($project_id) || empty($syndicate_id)) {
        $message = "Please select a syndicate.";
        $message_type = 'danger';
    } else {
        // Security Check: Verify project belongs to this HOD's department
        $check_stmt = $conn->prepare("SELECT id FROM projects WHERE id = ? AND department_id = ? AND status = 'Allotted-Dept'");
        $check_stmt->bind_param("ii", $project_id, $hod_dept_id);
        $check_stmt->execute();
        
        if ($check_stmt->get_result()->num_rows == 1) {
            // Project is valid. Now update it.
            $update_stmt = $conn->prepare("UPDATE projects SET syndicate_id = ?, status = 'Allotted-Syndicate' WHERE id = ?");
            $update_stmt->bind_param("ii", $syndicate_id, $project_id);
            if ($update_stmt->execute()) {
                $message = "Project allotted to syndicate successfully!";
                $message_type = 'success';
            } else {
                $message = "Error allotting project: " . $update_stmt->error;
                $message_type = 'danger';
            }
            $update_stmt->close();
        } else {
            $message = "Error: Project not found or is not ready for allotment.";
            $message_type = 'danger';
        }
        $check_stmt->close();
    }
}


// --- Fetch Data for Page Display ---

// Fetch 'Allotted-Dept' projects for this HOD's department
$projects = [];
$proj_sql = "SELECT p.id, p.title, c.name AS category_name
             FROM projects p
             LEFT JOIN project_categories c ON p.category_id = c.id
             WHERE p.department_id = ? AND p.status = 'Allotted-Dept'";
$proj_stmt = $conn->prepare($proj_sql);
$proj_stmt->bind_param("i", $hod_dept_id);
$proj_stmt->execute();
$proj_result = $proj_stmt->get_result();
while ($row = $proj_result->fetch_assoc()) {
    $projects[] = $row;
}
$proj_stmt->close();


// Fetch syndicates in this HOD's department
$syndicates = [];
$synd_stmt = $conn->prepare("SELECT id, name FROM syndicates WHERE department_id = ?");
$synd_stmt->bind_param("i", $hod_dept_id);
$synd_stmt->execute();
$synd_result = $synd_stmt->get_result();
while ($row = $synd_result->fetch_assoc()) {
    $syndicates[] = $row;
}
$synd_stmt->close();


// 3. Include Header
$page_title = "Allot Projects";
require_once '../includes/header.php';
?>

<h1 class="page-header">Allot Projects to Syndicates</h1>

<?php if (!empty($message)): ?>
    <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<!-- Allotment List Card -->
<div class="card">
    <div class="card-header">
        Available Projects (Allotted by Dean)
    </div>
    <div class="card-content">
        <table class="styled-table">
            <thead>
                <tr>
                    <th>Project Title</th>
                    <th>Category</th>
                    <th>Allot to Syndicate</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($projects)): ?>
                    <tr><td colspan="4" style="text-align: center;">No projects are awaiting syndicate allotment.</td></tr>
                <?php else: ?>
                    <?php foreach ($projects as $proj): ?>
                        <tr>
                            <form action="allot_projects.php" method="POST">
                                <input type="hidden" name="project_id" value="<?php echo $proj['id']; ?>">
                                
                                <td style="font-weight: 500; color: var(--text-primary);"><?php echo htmlspecialchars($proj['title']); ?></td>
                                
                                <td><?php echo htmlspecialchars($proj['category_name'] ?? 'N/A'); ?></td>
                                
                                <td>
                                    <select name="syndicate_id" class="form-control" required>
                                        <option value="">-- Select Syndicate --</option>
                                        <?php if (empty($syndicates)): ?>
                                            <option value="" disabled>No syndicates found</option>
                                        <?php else: ?>
                                            <?php foreach ($syndicates as $synd): ?>
                                                <option value="<?php echo $synd['id']; ?>"><?php echo htmlspecialchars($synd['name']); ?></option>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </select>
                                </td>
                                <td>
                                    <button type="submit" name="allot_project" class="btn-action edit" style="border: none; cursor: pointer;">Allot</button>
                                </td>
                            </form>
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
