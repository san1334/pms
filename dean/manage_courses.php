<?php
// 1. Include Auth Check FIRST
require_once '../includes/auth_check.php';
auth_check(['dean']);

// 2. Include DB connection
require_once '../config/db.php';

$message = '';
$message_type = '';
$dean_faculty_id = $_SESSION['faculty_id'];
$is_super_dean = is_null($dean_faculty_id);

// --- Handle Add Course Form ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_course'])) {
    $course_name = trim($_POST['course_name']);
    $department_id = (int)$_POST['department_id'];

    if (empty($course_name) || empty($department_id)) {
        $message = "Both Course Name and Department are required.";
        $message_type = 'danger';
    } else {
        // Security check: Ensure Dean is adding course to a dept in their faculty
        if (!$is_super_dean) {
            $check_stmt = $conn->prepare("SELECT id FROM departments WHERE id = ? AND faculty_id = ?");
            $check_stmt->bind_param("ii", $department_id, $dean_faculty_id);
            $check_stmt->execute();
            if ($check_stmt->get_result()->num_rows == 0) {
                $message = "Unauthorized: You can only add courses to your own faculty's departments.";
                $message_type = 'danger';
            }
            $check_stmt->close();
        }
        
        if (empty($message)) { // If no error, proceed
            $stmt = $conn->prepare("INSERT INTO courses (name, department_id) VALUES (?, ?)");
            $stmt->bind_param("si", $course_name, $department_id);
            if ($stmt->execute()) {
                $message = "New course added successfully.";
                $message_type = 'success';
            } else {
                $message = "Error: " . $stmt->error;
                $message_type = 'danger';
            }
            $stmt->close();
        }
    }
}

// --- Fetch Data for Page Display ---

// Fetch departments for the dropdown (filtered by Dean's faculty)
$departments = [];
$dept_sql = "SELECT id, name FROM departments";
if (!$is_super_dean) {
    $dept_sql .= " WHERE faculty_id = ?";
}
$dept_sql .= " ORDER BY name";

$dept_stmt = $conn->prepare($dept_sql);
if (!$is_super_dean) {
    $dept_stmt->bind_param("i", $dean_faculty_id);
}
$dept_stmt->execute();
$dept_result = $dept_stmt->get_result();
while ($row = $dept_result->fetch_assoc()) {
    $departments[] = $row;
}
$dept_stmt->close();


// Fetch existing courses (filtered by Dean's faculty)
$courses = [];
$course_sql = "SELECT c.id, c.name, d.name AS department_name 
               FROM courses c
               JOIN departments d ON c.department_id = d.id";
if (!$is_super_dean) {
    $course_sql .= " WHERE d.faculty_id = ?";
}
$course_sql .= " ORDER BY c.name";

$course_stmt = $conn->prepare($course_sql);
if (!$is_super_dean) {
    $course_stmt->bind_param("i", $dean_faculty_id);
}
$course_stmt->execute();
$course_result = $course_stmt->get_result();
while ($row = $course_result->fetch_assoc()) {
    $courses[] = $row;
}
$course_stmt->close();

// Check for session messages (from delete action)
if (isset($_SESSION['success_message'])) {
    $message = $_SESSION['success_message'];
    $message_type = 'success';
    unset($_SESSION['success_message']);
}
if (isset($_SESSION['error_message'])) {
    $message = $_SESSION['error_message'];
    $message_type = 'danger';
    unset($_SESSION['error_message']);
}

// 3. Include Header
$page_title = "Manage Courses";
require_once '../includes/header.php';
?>

<h1 class="page-header">Manage Courses</h1>

<?php if (!empty($message)): ?>
    <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<!-- Two-Column Layout -->
<div class="form-and-table-layout">

    <!-- Add New Course Form Card -->
    <div class="form-container card">
        <div class="card-header">
            Add New Course
        </div>
        <div class="card-content">
            <form action="manage_courses.php" method="POST">
                <input type="hidden" name="add_course" value="1">
                
                <div class="form-group">
                    <label for="course_name">Course Name</label>
                    <input type="text" id="course_name" name="course_name" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="department_id">Assign to Department</label>
                    <select id="department_id" name="department_id" class="form-control" required>
                        <option value="">-- Select Department --</option>
                        <?php foreach ($departments as $dept): ?>
                            <option value="<?php echo $dept['id']; ?>">
                                <?php echo htmlspecialchars($dept['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <button type="submit" class="btn-submit" style="width: 100%;">Add Course</button>
            </form>
        </div>
    </div>

    <!-- Existing Courses List Card -->
    <div class="table-container card">
        <div class="card-header">
            Existing Courses
        </div>
        <div class="card-content">
            <table class="styled-table">
                <thead>
                    <tr>
                        <th>Course Name</th>
                        <th>Department</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($courses)): ?>
                        <tr>
                            <td colspan="3" style="text-align: center;">No courses found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($courses as $course): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($course['name']); ?></td>
                                <td><?php echo htmlspecialchars($course['department_name']); ?></td>
                                <td>
                                    <a href="edit_course.php?id=<?php echo $course['id']; ?>" class="btn-action edit">Edit</a>
                                    <!-- THIS IS THE MISSING BUTTON -->
                                    <a href="delete_course.php?id=<?php echo $course['id']; ?>" class="btn-action delete" 
                                       onclick="return confirm('Are you sure you want to delete this course? This cannot be undone.');">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
// 4. Include Footer
require_once '../includes/footer.php';
$conn->close();
?>

