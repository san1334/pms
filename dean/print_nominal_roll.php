<?php
// 1. Include Auth Check FIRST
require_once '../includes/auth_check.php';
auth_check(['dean', 'hod']); // Both Deans and HODs can print

// 2. Include DB connection
require_once '../config/db.php';

$dean_faculty_id = $_SESSION['faculty_id'];
$is_super_dean = is_null($dean_faculty_id);
$user_role = $_SESSION['role'];
$user_dept_id = $_SESSION['department_id']; // For HOD

$selected_course_id = $_GET['course_id'] ?? null;
$students = [];
$course_name = '';

// --- Fetch Courses for the Dropdown ---
$courses = [];
$course_sql = "SELECT c.id, c.name, d.name AS department_name 
               FROM courses c
               JOIN departments d ON c.department_id = d.id";

if ($user_role == 'dean' && !$is_super_dean) {
    $course_sql .= " WHERE d.faculty_id = ?";
} elseif ($user_role == 'hod') {
    $course_sql .= " WHERE d.id = ?";
}
$course_sql .= " ORDER BY c.name";

$course_stmt = $conn->prepare($course_sql);
if ($user_role == 'dean' && !$is_super_dean) {
    $course_stmt->bind_param("i", $dean_faculty_id);
} elseif ($user_role == 'hod') {
    $course_stmt->bind_param("i", $user_dept_id);
}
$course_stmt->execute();
$course_result = $course_stmt->get_result();
while ($row = $course_result->fetch_assoc()) {
    $courses[] = $row;
}
$course_stmt->close();


// --- Fetch Students if a Course is Selected ---
if ($selected_course_id) {
    $stmt = $conn->prepare("SELECT u.username, u.full_name, u.email 
                            FROM users u
                            JOIN courses c ON u.course_id = c.id
                            WHERE u.role = 'student' AND u.course_id = ?
                            ORDER BY u.username"); // Sorted by username
    $stmt->bind_param("i", $selected_course_id);
    $stmt->execute();
    $student_result = $stmt->get_result();
    while ($row = $student_result->fetch_assoc()) {
        $students[] = $row;
    }
    
    // Get course name for title
    $course_name_stmt = $conn->prepare("SELECT name FROM courses WHERE id = ?");
    $course_name_stmt->bind_param("i", $selected_course_id);
    $course_name_stmt->execute();
    $course_name = $course_name_stmt->get_result()->fetch_assoc()['name'];
    $course_name_stmt->close();
}


// 3. Include Header
$page_title = "Print Nominal Roll";
require_once '../includes/header.php';
?>

<style>
/* Add print-specific styles */
@media print {
    body {
        background: #fff;
    }
    .main-header, .btn-submit, .form-container, .page-header {
        display: none;
    }
    .print-container {
        width: 100%;
        box-shadow: none;
        border: none;
        padding: 0;
    }
    .print-header h1 {
        color: #000;
        font-size: 20pt;
    }
    .styled-table th, .styled-table td {
        border: 1px solid #999;
        color: #000;
    }
}
</style>

<h1 class="page-header">Print Nominal Roll</h1>

<!-- Selection Form Card -->
<div class="form-container card">
    <div class="card-header">
        Select Course
    </div>
    <div class="card-content">
        <form action="print_nominal_roll.php" method="GET">
            <div class="form-group">
                <label for="course_id">Select a course to view its nominal roll:</label>
                <select id="course_id" name="course_id" class="form-control" onchange="this.form.submit()">
                    <option value="">-- Select Course --</option>
                    <?php foreach ($courses as $course): ?>
                        <option value="<?php echo $course['id']; ?>" <?php echo ($selected_course_id == $course['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($course['name'] . " (" . $course['department_name'] . ")"); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
    </div>
</div>

<?php if ($selected_course_id && !empty($course_name)): ?>
<!-- Printable Results Card -->
<div class="card print-container">
    <div class="card-header print-header" style="display: flex; justify-content: space-between; align-items: center;">
        <h1 style="margin: 0; font-size: 1.5rem;">Nominal Roll: <?php echo htmlspecialchars($course_name); ?></h1>
        <button class="btn-submit" style="width: auto; padding: 0.7rem 1.5rem;" onclick="window.print()">Print</button>
    </div>
    <div class="card-content">
        <table class="styled-table">
            <thead>
                <tr>
                    <th>Sr. No.</th>
                    <th>Username</th>
                    <th>Full Name</th>
                    <th>Email</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($students)): ?>
                    <tr><td colspan="4" style="text-align: center;">No students found for this course.</td></tr>
                <?php else: ?>
                    <?php foreach ($students as $index => $student): ?>
                        <tr>
                            <td><?php echo $index + 1; ?></td>
                            <td><?php echo htmlspecialchars($student['username']); ?></td>
                            <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($student['email']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php
// 4. Include Footer
require_once '../includes/footer.php';
$conn->close();
?>
