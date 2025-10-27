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

// --- Handle CSV Upload ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['import_roll'])) {
    
    $course_id = (int)$_POST['course_id'];
    
    // Check if file is uploaded
    if (!isset($_FILES['nominal_roll_file']) || $_FILES['nominal_roll_file']['error'] != 0) {
        $message = "Error: No file uploaded or an error occurred during upload.";
        $message_type = 'danger';
    } elseif (empty($course_id)) {
        $message = "Error: Please select a course to assign students to.";
        $message_type = 'danger';
    } else {
        
        $file_name = $_FILES['nominal_roll_file']['name'];
        $file_tmp = $_FILES['nominal_roll_file']['tmp_name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if ($file_ext != 'csv') {
            $message = "Error: Invalid file type. Only .csv files are allowed.";
            $message_type = 'danger';
        } else {
            // --- Valid file, start processing ---
            
            // 1. Get Course details (dept_id, faculty_id) for the new users
            $stmt_course = $conn->prepare("SELECT c.department_id, d.faculty_id 
                                           FROM courses c
                                           JOIN departments d ON c.department_id = d.id
                                           WHERE c.id = ?");
            $stmt_course->bind_param("i", $course_id);
            $stmt_course->execute();
            $course_data = $stmt_course->get_result()->fetch_assoc();
            
            if (!$course_data) {
                $message = "Error: Selected course not found.";
                $message_type = 'danger';
            }
            // 2. Security Check: Is Dean allowed to import for this course?
            elseif (!$is_super_dean && $course_data['faculty_id'] != $dean_faculty_id) {
                $message = "Error: You can only import students for courses in your own faculty.";
                $message_type = 'danger';
            } else {
                // --- All checks passed. Begin transaction ---
                $conn->begin_transaction();
                
                try {
                    $default_password = '123456';
                    $hashed_password = password_hash($default_password, PASSWORD_DEFAULT);
                    $new_users = 0;
                    $updated_users = 0;

                    // Prepare statements for performance
                    $stmt_check = $conn->prepare("SELECT id FROM users WHERE username = ?");
                    $stmt_insert = $conn->prepare("INSERT INTO users (username, full_name, email, password, role, course_id, department_id, faculty_id) VALUES (?, ?, ?, ?, 'student', ?, ?, ?)");
                    $stmt_update = $conn->prepare("UPDATE users SET course_id = ?, department_id = ?, faculty_id = ? WHERE username = ?");
                    
                    if (($handle = fopen($file_tmp, "r")) !== FALSE) {
                        // Skip header row
                        fgetcsv($handle); 
                        
                        while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                            $username = trim($data[0]);
                            $full_name = trim($data[1]);
                            $email = trim($data[2]); // Assuming email is the third column

                            if (empty($username) || empty($full_name)) {
                                continue; // Skip empty rows
                            }

                            // Check if user exists
                            $stmt_check->bind_param("s", $username);
                            $stmt_check->execute();
                            $result_check = $stmt_check->get_result();
                            
                            if ($result_check->num_rows == 0) {
                                // User does not exist - CREATE
                                $stmt_insert->bind_param("ssssiii", $username, $full_name, $email, $hashed_password, $course_id, $course_data['department_id'], $course_data['faculty_id']);
                                $stmt_insert->execute();
                                $new_users++;
                            } else {
                                // User exists - UPDATE (assign to new course)
                                $stmt_update->bind_param("iiis", $course_id, $course_data['department_id'], $course_data['faculty_id'], $username);
                                $stmt_update->execute();
                                $updated_users++;
                            }
                        }
                        fclose($handle);
                    }
                    
                    // Commit transaction
                    $conn->commit();
                    $message = "Import successful! Created $new_users new students and updated $updated_users existing students.";
                    $message_type = 'success';

                } catch (mysqli_sql_exception $exception) {
                    $conn->rollback(); // Roll back if any query fails
                    $message = "Error during import: " . $exception->getMessage();
                    $message_type = 'danger';
                }
                
                $stmt_check->close();
                $stmt_insert->close();
                $stmt_update->close();
            }
            $stmt_course->close();
        }
    }
}


// --- Fetch Data for Page Display ---

// Fetch courses for the dropdown (filtered by Dean's faculty)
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


// 3. Include Header
$page_title = "Import Nominal Roll";
require_once '../includes/header.php';
?>

<h1 class="page-header">Import Nominal Roll</h1>

<?php if (!empty($message)): ?>
    <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<!-- Two-Column Layout -->
<div class="form-and-table-layout">

    <!-- Import Form Card -->
    <div class="form-container card">
        <div class="card-header">
            Upload CSV File
        </div>
        <div class="card-content">
            <form action="import_nominal_roll.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="import_roll" value="1">
                
                <div class="form-group">
                    <label for="course_id">Assign to Course</label>
                    <select id="course_id" name="course_id" class="form-control" required>
                        <option value="">-- Select Course --</option>
                        <?php foreach ($courses as $course): ?>
                            <option value="<?php echo $course['id']; ?>">
                                <?php echo htmlspecialchars($course['name'] . " (" . $course['department_name'] . ")"); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="nominal_roll_file">Nominal Roll File (.csv format only)</label>
                    <input type="file" id="nominal_roll_file" name="nominal_roll_file" class="form-control" accept=".csv" required>
                </div>
                
                <button type="submit" class="btn-submit" style="width: 100%;">Import Students</button>
            </form>
        </div>
    </div>

    <!-- Instructions Card -->
    <div class="table-container card">
        <div class="card-header">
            CSV File Instructions
        </div>
        <div class="card-content">
            <p style="color: var(--text-secondary); line-height: 1.6;">
                Please ensure your `.csv` file is formatted correctly before uploading.
            </p>
            <ul style="color: var(--text-secondary); margin-top: 1rem; margin-left: 1.5rem;">
                <li>The file **must** be a `.csv` (Comma Separated Values) file.</li>
                <li>The first row **must** be a header row (it will be skipped).</li>
                <li>The columns **must** be in this exact order:
                    <ol style="margin: 0.5rem 0 0 1.5rem;">
                        <li><strong>username</strong> (e.g., 17024239A)</li>
                        <li><strong>full_name</strong> (e.g., Atapadkar Santosh)</li>
                        <li><strong>email</strong> (e.g., 17024239A@example.com)</li>
                    </ol>
                </li>
                <li>A default password of <strong>123456</strong> will be assigned to all new users.</li>
                <li>If a `username` already exists, the student will be updated and assigned to the selected course.</li>
            </ul>
        </div>
    </div>
</div>

<?php
// 4. Include Footer
require_once '../includes/footer.php';
$conn->close();
?>
