<?php
// 1. Include Auth Check FIRST
require_once '../includes/auth_check.php';
auth_check(['dean']);

// 2. Include DB connection
require_once '../config/db.php';

$message = '';
$message_type = '';
$dean_id = $_SESSION['user_id'];
$dean_faculty_id = $_SESSION['faculty_id'];
$is_super_dean = is_null($dean_faculty_id);

// --- Handle Project Allotment Form ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['allot_project'])) {
    $project_id = (int)$_POST['project_id'];
    $department_id = (int)$_POST['department_id'];

    if (empty($project_id) || empty($department_id)) {
        $message = "Please select a department.";
        $message_type = 'danger';
    } else {
        // Security Check: Verify Dean is allowed to allot this project
        $check_sql = "SELECT faculty_id FROM projects WHERE id = ? AND status = 'New'";
        if (!$is_super_dean) $check_sql .= " AND faculty_id = ?";
        
        $check_stmt = $conn->prepare($check_sql);
        if (!$is_super_dean) {
            $check_stmt->bind_param("ii", $project_id, $dean_faculty_id);
        } else {
            $check_stmt->bind_param("i", $project_id);
        }
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows == 1) {
            // Project is valid. Now update it.
            $update_stmt = $conn->prepare("UPDATE projects SET department_id = ?, status = 'Allotted-Dept' WHERE id = ?");
            $update_stmt->bind_param("ii", $department_id, $project_id);
            if ($update_stmt->execute()) {
                $message = "Project allotted to department successfully!";
                $message_type = 'success';
            } else {
                $message = "Error allotting project: " . $update_stmt->error;
                $message_type = 'danger';
            }
            $update_stmt->close();
        } else {
            $message = "Error: Project not found or you are not authorized to allot it.";
            $message_type = 'danger';
        }
        $check_stmt->close();
    }
}


// --- Fetch Data for Page Display ---

// Fetch 'New' projects
$projects = [];
$proj_sql = "SELECT p.id, p.title, p.faculty_id, f.name AS faculty_name
             FROM projects p
             LEFT JOIN faculties f ON p.faculty_id = f.id
             WHERE p.status = 'New'";
if (!$is_super_dean) {
    $proj_sql .= " AND p.faculty_id = ?";
}
$proj_sql .= " ORDER BY p.faculty_id, p.title";

$proj_stmt = $conn->prepare($proj_sql);
if (!$is_super_dean) {
    $proj_stmt->bind_param("i", $dean_faculty_id);
}
$proj_stmt->execute();
$proj_result = $proj_stmt->get_result();
while ($row = $proj_result->fetch_assoc()) $projects[] = $row;
$proj_stmt->close();


// Fetch all eligible departments and group them by faculty_id
$departments_by_faculty = [];
$dept_sql = "SELECT id, name, faculty_id FROM departments d
             WHERE NOT EXISTS (SELECT 1 FROM projects p WHERE p.department_id = d.id)"; // Only show depts without a project? Or allow multiple? Let's allow multiple for now.
$dept_sql_all = "SELECT id, name, faculty_id FROM departments";
if (!$is_super_dean) {
    $dept_sql_all .= " WHERE faculty_id = ?";
}
$dept_stmt = $conn->prepare($dept_sql_all);
if (!$is_super_dean) {
    $dept_stmt->bind_param("i", $dean_faculty_id);
}
$dept_stmt->execute();
$dept_result = $dept_stmt->get_result();
while ($row = $dept_result->fetch_assoc()) {
    $departments_by_faculty[$row['faculty_id']][] = $row;
}
$dept_stmt->close();


// 3. Include Header
$page_title = "Allot Projects";
require_once '../includes/header.php';
?>

<h1 class="page-header">Allot New Projects to Departments</h1>

<?php if (!empty($message)): ?>
    <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<!-- Allotment List Card -->
<div class="card">
    <div class="card-header">
        Available 'New' Projects
    </div>
    <div class="card-content">
        <table class="styled-table">
            <thead>
                <tr>
                    <th>Project Title</th>
                    <?php if ($is_super_dean) echo "<th>Faculty</th>"; ?>
                    <th>Allot to Department</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($projects)): ?>
                    <tr><td colspan="<?php echo $is_super_dean ? '4' : '3'; ?>" style="text-align: center;">No 'New' projects are available for allotment.</td></tr>
                <?php else: ?>
                    <?php foreach ($projects as $proj): ?>
                        <tr>
                            <form action="allot_projects.php" method="POST">
                                <input type="hidden" name="project_id" value="<?php echo $proj['id']; ?>">
                                
                                <td style="font-weight: 500; color: var(--text-primary);"><?php echo htmlspecialchars($proj['title']); ?></td>
                                
                                <?php if ($is_super_dean) echo "<td>" . htmlspecialchars($proj['faculty_name'] ?? 'N/A') . "</td>"; ?>
                                
                                <td>
                                    <select name="department_id" class="form-control" required>
                                        <option value="">-- Select Department --</option>
                                        <?php 
                                        $proj_faculty_id = $proj['faculty_id'];
                                        if (isset($departments_by_faculty[$proj_faculty_id])):
                                            foreach ($departments_by_faculty[$proj_faculty_id] as $dept):
                                        ?>
                                            <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['name']); ?></option>
                                        <?php 
                                            endforeach;
                                        endif;
                                        ?>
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
