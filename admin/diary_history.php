<?php
// 1. Include Auth Check FIRST
require_once '../includes/auth_check.php';
auth_check(['admin']); // Only Admin

// 2. Include DB connection
require_once '../config/db.php';

// --- Get Filter Values ---
$filter_faculty_id = $_GET['faculty_id'] ?? null;
$filter_dept_id = $_GET['department_id'] ?? null;
$filter_project_id = $_GET['project_id'] ?? null;
$filter_student_id = $_GET['student_id'] ?? null; // Optional: Filter by student

// --- Fetch Filter Options ---
$faculties = [];
$departments = [];
$projects = [];
$students = []; // Maybe too many students, consider limiting this or using AJAX search

$fac_result = $conn->query("SELECT id, name FROM faculties ORDER BY name");
while ($row = $fac_result->fetch_assoc()) $faculties[] = $row;

$dept_sql = "SELECT id, name, faculty_id FROM departments ORDER BY name";
$dept_result = $conn->query($dept_sql);
while ($row = $dept_result->fetch_assoc()) $departments[] = $row;

$proj_sql = "SELECT id, title FROM projects WHERE status != 'New' ORDER BY title"; // Exclude 'New' projects
$proj_result = $conn->query($proj_sql);
while ($row = $proj_result->fetch_assoc()) $projects[] = $row;

// Optional: Fetch students for filter (could be very long)
// $stud_sql = "SELECT id, full_name, username FROM users WHERE role = 'student' ORDER BY full_name";
// $stud_result = $conn->query($stud_sql);
// while ($row = $stud_result->fetch_assoc()) $students[] = $row;


// --- Fetch Diary History Data ---
$diary_history = [];
$sql = "SELECT
            pd.id, pd.entry_date, pd.entry_text, pd.status, pd.approved_at,
            p.title AS project_title,
            u_stud.full_name AS student_name,
            u_hod.full_name AS approved_by_hod_name,
            d.name AS department_name,
            f.name AS faculty_name
        FROM project_diary pd
        JOIN projects p ON pd.project_id = p.id
        JOIN users u_stud ON pd.student_id = u_stud.id
        LEFT JOIN users u_hod ON pd.approved_by_hod_id = u_hod.id
        LEFT JOIN departments d ON u_stud.department_id = d.id
        LEFT JOIN faculties f ON d.faculty_id = f.id
        WHERE 1=1"; // Base condition

$params = [];
$types = '';

if (!empty($filter_faculty_id)) {
    $sql .= " AND d.faculty_id = ?";
    $params[] = $filter_faculty_id;
    $types .= 'i';
}
if (!empty($filter_dept_id)) {
    $sql .= " AND u_stud.department_id = ?";
    $params[] = $filter_dept_id;
    $types .= 'i';
}
if (!empty($filter_project_id)) {
    $sql .= " AND pd.project_id = ?";
    $params[] = $filter_project_id;
    $types .= 'i';
}
// if (!empty($filter_student_id)) { // Add if student filter is implemented
//     $sql .= " AND pd.student_id = ?";
//     $params[] = $filter_student_id;
//     $types .= 'i';
// }


$sql .= " ORDER BY pd.entry_date DESC, pd.created_at DESC"; // Show newest entries first

$stmt = $conn->prepare($sql);
if ($stmt) {
     if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $diary_history[] = $row;
    }
    $stmt->close();
} else {
    error_log("Error preparing diary history query: " . $conn->error);
}


// 3. Include Header
$page_title = "Project Diary History"; // Set page title
require_once '../includes/header.php';
?>

<style>
/* Adjust table column widths if needed */
.styled-table .entry-text-col {
    max-width: 350px; /* Limit width of entry text column */
    white-space: pre-wrap; /* Allow text wrapping */
    word-break: break-word;
}
</style>

<h1 class="page-header">Project Diary History (Admin View)</h1>

<!-- Filter Form -->
<div class="filter-container card">
     <div class="card-header" style="border: none; padding-bottom: 0.5rem; margin-bottom: 0;">Filter Entries</div>
     <div class="card-content" style="padding-top: 0.5rem;">
        <form action="" method="GET" id="filter-form" style="display: flex; flex-wrap: wrap; gap: 1rem; align-items: flex-end;">
            <div class="filter-group">
                <label for="faculty_id">Faculty</label>
                <select name="faculty_id" id="faculty_id" class="form-control" onchange="filterDepartments()">
                    <option value="">-- All --</option>
                    <?php foreach ($faculties as $fac): ?>
                        <option value="<?php echo $fac['id']; ?>" <?php echo ($filter_faculty_id == $fac['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($fac['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label for="department_id">Department</label>
                <select name="department_id" id="department_id" class="form-control" <?php echo empty($filter_faculty_id) ? 'disabled' : ''; ?>>
                    <option value="">-- All --</option>
                    <?php foreach ($departments as $dept): ?>
                         <option value="<?php echo $dept['id']; ?>" class="dept-option faculty-<?php echo $dept['faculty_id']; ?>"
                                 <?php echo ($filter_dept_id == $dept['id']) ? 'selected' : ''; ?>
                                 style="<?php echo (!empty($filter_faculty_id) && $filter_faculty_id != $dept['faculty_id']) ? 'display: none;' : ''; ?>">
                            <?php echo htmlspecialchars($dept['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
             <div class="filter-group">
                <label for="project_id">Project</label>
                <select name="project_id" id="project_id" class="form-control">
                    <option value="">-- All --</option>
                    <?php foreach ($projects as $proj): ?>
                        <option value="<?php echo $proj['id']; ?>" <?php echo ($filter_project_id == $proj['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($proj['title']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <!-- Optional Student Filter -->
            <!-- <div class="filter-group"> <label for="student_id">Student</label> <select>...</select> </div> -->

            <button type="submit" class="btn-submit" style="padding: 0.6rem 1.2rem; font-size: 0.9rem;">Filter</button>
            <a href="diary_history.php" class="btn-action" style="padding: 0.6rem 1.2rem; font-size: 0.9rem;">Reset</a>
        </form>
    </div>
</div>


<div class="card table-container"> <!-- Use table-container for full width -->
    <div class="card-header">
        All Diary Entries
    </div>
    <div class="card-content">
        <table class="styled-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Student</th>
                    <th>Project</th>
                    <th>Department</th>
                    <th>Faculty</th>
                    <th class="entry-text-col">Entry Text</th>
                    <th>Status</th>
                    <th>Approved By</th>
                    <th>Approved On</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($diary_history)): ?>
                    <tr>
                        <td colspan="9" style="text-align: center;">No diary entries found<?php echo (!empty($params)) ? ' matching your filters' : ''; ?>.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($diary_history as $entry): ?>
                        <tr>
                            <td><?php echo date('d M Y', strtotime($entry['entry_date'])); ?></td>
                            <td style="white-space: nowrap;"><?php echo htmlspecialchars($entry['student_name']); ?></td>
                            <td><?php echo htmlspecialchars($entry['project_title']); ?></td>
                            <td><?php echo htmlspecialchars($entry['department_name'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($entry['faculty_name'] ?? 'N/A'); ?></td>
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

<script>
// Filter Logic (Copied from Find Projects)
function filterDepartments() {
    const facultySelect = document.getElementById('faculty_id');
    const departmentSelect = document.getElementById('department_id');
    const selectedFacultyId = facultySelect ? facultySelect.value : ''; // Handle if faculty select doesn't exist

    departmentSelect.disabled = !selectedFacultyId; // Disable if no faculty selected

    const deptOptions = departmentSelect.querySelectorAll('.dept-option');
    deptOptions.forEach(option => {
        if (option.value === "") { option.style.display = ''; return; } // Always show "All"

        if (!selectedFacultyId || option.classList.contains('faculty-' + selectedFacultyId)) {
            option.style.display = ''; // Show
        } else {
            option.style.display = 'none'; // Hide
        }
    });

     // Reset dept selection if current selection is now hidden
     if (departmentSelect.value !== "" && departmentSelect.options[departmentSelect.selectedIndex].style.display === 'none') {
        departmentSelect.value = "";
     }
}
// Run on page load
document.addEventListener('DOMContentLoaded', filterDepartments);
</script>


<?php
// 4. Include Footer
require_once '../includes/footer.php';
$conn->close();
?>
