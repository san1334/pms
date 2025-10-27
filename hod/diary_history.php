<?php
// 1. Include Auth Check FIRST
require_once '../includes/auth_check.php';
auth_check(['hod']); // Only HOD

// 2. Include DB connection
require_once '../config/db.php';

$hod_dept_id = $_SESSION['department_id'] ?? null;

// --- Get Filter Values ---
$filter_project_id = $_GET['project_id'] ?? null;
$filter_student_id = $_GET['student_id'] ?? null; // Optional: Filter by student

// --- Fetch Filter Options ---
$projects = [];
$students = [];

if ($hod_dept_id) {
    // Fetch projects within HOD's department
    $proj_stmt = $conn->prepare("SELECT id, title FROM projects WHERE department_id = ? ORDER BY title");
    if ($proj_stmt) {
        $proj_stmt->bind_param("i", $hod_dept_id);
        $proj_stmt->execute();
        $proj_result = $proj_stmt->get_result();
        while ($row = $proj_result->fetch_assoc()) $projects[] = $row;
        $proj_stmt->close();
    }

    // Fetch students within HOD's department
    $stud_stmt = $conn->prepare("SELECT id, full_name, username FROM users WHERE department_id = ? AND role = 'student' ORDER BY full_name");
     if ($stud_stmt) {
        $stud_stmt->bind_param("i", $hod_dept_id);
        $stud_stmt->execute();
        $stud_result = $stud_stmt->get_result();
        while ($row = $stud_result->fetch_assoc()) $students[] = $row;
        $stud_stmt->close();
     }
}


// --- Fetch Diary History Data ---
$diary_history = [];
$sql = "SELECT
            pd.id, pd.entry_date, pd.entry_text, pd.status, pd.approved_at,
            p.title AS project_title,
            u_stud.full_name AS student_name,
            u_hod.full_name AS approved_by_hod_name
        FROM project_diary pd
        JOIN projects p ON pd.project_id = p.id
        JOIN users u_stud ON pd.student_id = u_stud.id
        LEFT JOIN users u_hod ON pd.approved_by_hod_id = u_hod.id
        WHERE u_stud.department_id = ?"; // Filter by HOD's department

$params = [$hod_dept_id];
$types = 'i';

if (!empty($filter_project_id)) {
    $sql .= " AND pd.project_id = ?";
    $params[] = $filter_project_id;
    $types .= 'i';
}
if (!empty($filter_student_id)) {
    $sql .= " AND pd.student_id = ?";
    $params[] = $filter_student_id;
    $types .= 'i';
}

// UPDATED: Order by project title first to group entries
$sql .= " ORDER BY p.title ASC, pd.entry_date DESC, pd.created_at DESC";

$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $diary_history[] = $row;
    }
    $stmt->close();
} else {
    error_log("Error preparing HOD diary history query: " . $conn->error);
}


// 3. Include Header
$page_title = "Project Diary History"; // Set page title
require_once '../includes/header.php';
?>

<style>
.styled-table .entry-text-col { max-width: 400px; white-space: pre-wrap; word-break: break-word; }

/* NEW: Style for project group headers in the table */
.project-group-header td {
    background-color: var(--bg-dark-secondary);
    color: var(--primary-accent);
    font-weight: 600;
    font-size: 1.1rem;
    padding-top: 1rem;
    padding-bottom: 1rem;
    /* Remove bottom border or change color */
    border-bottom: 2px solid var(--primary-accent);
}
</style>

<h1 class="page-header">Project Diary History (Your Department)</h1>

<!-- Filter Form -->
<div class="filter-container card">
     <div class="card-header" style="border: none; padding-bottom: 0.5rem; margin-bottom: 0;">Filter Entries</div>
     <div class="card-content" style="padding-top: 0.5rem;">
        <form action="" method="GET" id="filter-form" style="display: flex; flex-wrap: wrap; gap: 1rem; align-items: flex-end;">
             <div class="filter-group">
                <label for="project_id">Filter by Project</label>
                <select name="project_id" id="project_id" class="form-control">
                    <option value="">-- All Projects --</option>
                    <?php foreach ($projects as $proj): ?>
                        <option value="<?php echo $proj['id']; ?>" <?php echo ($filter_project_id == $proj['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($proj['title']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                 <label for="student_id">Filter by Student</label>
                 <select name="student_id" id="student_id" class="form-control">
                     <option value="">-- All Students --</option>
                     <?php foreach ($students as $stud): ?>
                         <option value="<?php echo $stud['id']; ?>" <?php echo ($filter_student_id == $stud['id']) ? 'selected' : ''; ?>>
                             <?php echo htmlspecialchars($stud['full_name'] . ' (' . $stud['username'] . ')'); ?>
                         </option>
                     <?php endforeach; ?>
                 </select>
             </div>

            <button type="submit" class="btn-submit" style="padding: 0.6rem 1.2rem; font-size: 0.9rem;">Filter</button>
            <a href="diary_history.php" class="btn-action" style="padding: 0.6rem 1.2rem; font-size: 0.9rem;">Reset</a>
        </form>
    </div>
</div>


<div class="card table-container">
    <div class="card-header">
        Diary Entries
    </div>
    <div class="card-content">
        <table class="styled-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Student</th>
                    <!-- REMOVED Project Column -->
                    <th class="entry-text-col">Entry Text</th>
                    <th>Status</th>
                    <th>Approved By</th>
                    <th>Approved On</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($diary_history)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center;">No diary entries found<?php echo (!empty($filter_project_id) || !empty($filter_student_id)) ? ' matching your filters' : ''; ?> in your department.</td>
                    </tr>
                <?php else: ?>
                    <?php
                    $current_project_title = ""; // Tracker for group
                    ?>
                    <?php foreach ($diary_history as $entry): ?>
                        <?php
                        // Check if the project title has changed
                        if ($entry['project_title'] !== $current_project_title) {
                            $current_project_title = $entry['project_title'];
                            // Print the project title header row
                            echo '<tr class="project-group-header">';
                            echo '<td colspan="6">' . htmlspecialchars($current_project_title) . '</td>'; // Colspan is 6
                            echo '</tr>';
                        }
                        ?>
                        <tr>
                            <td><?php echo date('d M Y', strtotime($entry['entry_date'])); ?></td>
                            <td style="white-space: nowrap;"><?php echo htmlspecialchars($entry['student_name']); ?></td>
                            <!-- REMOVED Project Column -->
                            <td class="entry-text-col"><?php echo nl2br(htmlspecialchars($entry['entry_text'])); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo strtolower($entry['status']); ?>">
                                    <?php echo htmlspecialchars($entry['status']); ?>
                                </span>
                            </td>
                             <td style="white-space: nowrap;"><?php echo htmlspecialchars($entry['approved_by_hod_name'] ?? '-'); ?></td>
                             <td><?php echo $entry['approved_at'] ? date('d M Y H:i', strtotime($entry['approved_at'])) : '-'; ?></td>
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

