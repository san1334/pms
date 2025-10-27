<?php
// 1. Include Auth Check FIRST
require_once '../includes/auth_check.php';
auth_check(['dean']);

// 2. Include DB connection
require_once '../config/db.php';

$message = '';
$message_type = '';
$course_id = $_GET['id'] ?? null;

// Dean's info for security check
$dean_faculty_id = $_SESSION['faculty_id'];
$is_super_dean = is_null($dean_faculty_id);

if (!$course_id) {
    header("Location: manage_courses.php");
    exit;
}

// --- Fetch current course data ---
$stmt = $conn->prepare("SELECT c.name, c.department_id, d.faculty_id 
                        FROM courses c
                        JOIN departments d ON c.department_id = d.id
                        WHERE c.id = ?");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: manage_courses.php");
    exit;
}
$course = $result->fetch_assoc();
$current_dept_id = $course['department_id'];
$stmt->close();

// --- SECURITY CHECK: Is this Dean allowed to edit this course? ---
if (!$is_super_dean && $course['faculty_id'] != $dean_faculty_id) {
    $_SESSION['error_message'] = "Unauthorized: You can only edit courses in your own faculty.";
    header("Location: manage_courses.php");
    exit;
}


// --- Handle Form Update (POST Request) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_course'])) {
    $course_name = trim($_POST['course_name']);
    $department_id = (int)$_POST['department_id'];
    
    if (empty($course_name) || empty($department_id)) {
        $message = "All fields are required.";
        $message_type = 'danger';
    } else {
        // Check if new name is already taken (optional, depends on rules)
        
        // Update Course
        $update_stmt = $conn->prepare("UPDATE courses SET name = ?, department_id = ? WHERE id = ?");
        $update_stmt->bind_param("sii", $course_name, $department_id, $course_id);
        
        if ($update_stmt->execute()) {
            $message = "Course updated successfully.";
            $message_type = 'success';
            // Update local variable for the form
            $current_dept_id = $department_id;
        } else {
            $message = "Error: " . $update_stmt->error;
            $message_type = 'danger';
        }
        $update_stmt->close();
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


// 3. Include Header
$page_title = "Edit Course";
require_once '../includes/header.php';
?>

<h1 class="page-header">Edit Course</h1>

<div class="card" style="max-width: 600px; margin: 0 auto;">
    <div class="card-header">
        Editing: <?php echo htmlspecialchars($course['name']); ?>
    </div>
    <div class="card-content">
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <form action="edit_course.php?id=<?php echo $course_id; ?>" method="POST">
            <input type="hidden" name="update_course" value="1">
            
            <div class="form-group">
                <label for="course_name">Course Name</label>
                <input type="text" id="course_name" name="course_name" class="form-control" 
                       value="<?php echo htmlspecialchars($course['name']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="department_id">Assign to Department</label>
                <select id="department_id" name="department_id" class="form-control" required>
                    <option value="">-- Select Department --</option>
                    <?php foreach ($departments as $dept): ?>
                        <option value="<?php echo $dept['id']; ?>" <?php echo ($dept['id'] == $current_dept_id) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($dept['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <button type="submit" class="btn-submit">Update Course</button>
            <a href="manage_courses.php" class="btn-action" style="background-color: #555; color: white; padding: 0.75rem 1rem;">Back to List</a>
        </form>
    </div>
</div>

<?php
// 4. Include Footer
require_once '../includes/footer.php';
$conn->close();
?>
