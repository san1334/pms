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

// --- Handle Add Syndicate Form ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_syndicate'])) {
    $syndicate_name = trim($_POST['syndicate_name']);
    
    if (empty($syndicate_name)) {
        $message = "Syndicate name is required.";
        $message_type = 'danger';
    } else {
        // Check for duplicates
        $check_stmt = $conn->prepare("SELECT id FROM syndicates WHERE name = ? AND department_id = ?");
        $check_stmt->bind_param("si", $syndicate_name, $hod_dept_id);
        $check_stmt->execute();
        if ($check_stmt->get_result()->num_rows > 0) {
            $message = "A syndicate with this name already exists in your department.";
            $message_type = 'danger';
        } else {
            // Insert new syndicate
            $stmt = $conn->prepare("INSERT INTO syndicates (name, department_id) VALUES (?, ?)");
            $stmt->bind_param("si", $syndicate_name, $hod_dept_id);
            if ($stmt->execute()) {
                $message = "New syndicate created successfully.";
                $message_type = 'success';
            } else {
                $message = "Error: " . $stmt->error;
                $message_type = 'danger';
            }
            $stmt->close();
        }
        $check_stmt->close();
    }
}

// --- Handle Update DS/ADS Form ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_staff'])) {
    $syndicate_id = (int)$_POST['syndicate_id'];
    $ds_name = !empty($_POST['ds_name']) ? trim($_POST['ds_name']) : NULL;
    $ads_name = !empty($_POST['ads_name']) ? trim($_POST['ads_name']) : NULL;

    $stmt = $conn->prepare("UPDATE syndicates SET ds_name = ?, ads_name = ? WHERE id = ? AND department_id = ?");
    $stmt->bind_param("ssii", $ds_name, $ads_name, $syndicate_id, $hod_dept_id);
    if ($stmt->execute()) {
        $message = "Syndicate staff updated successfully.";
        $message_type = 'success';
    } else {
        $message = "Error updating staff: " . $stmt->error;
        $message_type = 'danger';
    }
    $stmt->close();
}

// --- Handle Assign Student Form ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['assign_students'])) {
    $assignments = $_POST['student_assignment'] ?? [];
    $assigned_count = 0;
    
    $update_stmt = $conn->prepare("UPDATE users SET syndicate_id = ? WHERE id = ? AND department_id = ? AND role = 'student'");
    
    foreach ($assignments as $student_id => $syndicate_id) {
        $student_id = (int)$student_id;
        $syndicate_id = !empty($syndicate_id) ? (int)$syndicate_id : NULL; // Allow unassigning by selecting empty

        // Basic check: Ensure syndicate belongs to HOD's department if assigning
        if ($syndicate_id !== NULL) {
             $check_synd_stmt = $conn->prepare("SELECT id FROM syndicates WHERE id = ? AND department_id = ?");
             $check_synd_stmt->bind_param("ii", $syndicate_id, $hod_dept_id);
             $check_synd_stmt->execute();
             if ($check_synd_stmt->get_result()->num_rows == 0) {
                 continue; // Skip if syndicate is invalid or not in dept
             }
             $check_synd_stmt->close();
        }

        $update_stmt->bind_param("iii", $syndicate_id, $student_id, $hod_dept_id);
        if ($update_stmt->execute() && $update_stmt->affected_rows > 0) {
            $assigned_count++;
        }
    }
    $update_stmt->close();
    
    if ($assigned_count > 0) {
        $message = "$assigned_count student assignment(s) updated successfully.";
        $message_type = 'success';
    } else {
        // Potentially show a different message if nothing changed or failed
        // $message = "No student assignments were changed.";
        // $message_type = 'info';
    }
}

// --- Handle Unassign Student Action ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['unassign_student'])) {
    $student_id_to_unassign = (int)$_POST['student_id'];
    
    $unassign_stmt = $conn->prepare("UPDATE users SET syndicate_id = NULL WHERE id = ? AND department_id = ? AND role = 'student'");
    $unassign_stmt->bind_param("ii", $student_id_to_unassign, $hod_dept_id);
    if ($unassign_stmt->execute() && $unassign_stmt->affected_rows > 0) {
        $message = "Student unassigned successfully.";
        $message_type = 'success';
    } else {
        $message = "Error unassigning student.";
        $message_type = 'danger';
    }
    $unassign_stmt->close();
}


// --- Fetch Data for Page Display ---

// Fetch syndicates in this HOD's department
$syndicates = [];
$synd_sql = "SELECT s.id, s.name, s.ds_name, s.ads_name
             FROM syndicates s
             WHERE s.department_id = ?";
$synd_stmt = $conn->prepare($synd_sql);
$synd_stmt->bind_param("i", $hod_dept_id);
$synd_stmt->execute();
$synd_result = $synd_stmt->get_result();
while ($row = $synd_result->fetch_assoc()) {
    $syndicates[$row['id']] = $row; // Use ID as key
}
$synd_stmt->close();

// Fetch students in this HOD's department, grouped by syndicate_id
$students_by_syndicate = [];
$unassigned_students = [];
$student_sql = "SELECT id, username, full_name, syndicate_id 
                FROM users 
                WHERE department_id = ? AND role = 'student'
                ORDER BY full_name";
$student_stmt = $conn->prepare($student_sql);
$student_stmt->bind_param("i", $hod_dept_id);
$student_stmt->execute();
$student_result = $student_stmt->get_result();
while ($row = $student_result->fetch_assoc()) {
    if ($row['syndicate_id'] === NULL) {
        $unassigned_students[] = $row;
    } else {
        $students_by_syndicate[$row['syndicate_id']][] = $row;
    }
}
$student_stmt->close();

// 3. Include Header
$page_title = "Manage Syndicates";
require_once '../includes/header.php';
?>

<h1 class="page-header">Manage Syndicates & Assign Students</h1>

<?php if (!empty($message)): ?>
    <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<!-- Section 1: Add Syndicate & Assign Staff -->
<div class="form-and-table-layout">
    <!-- Add New Syndicate Form -->
    <div class="form-container card">
        <div class="card-header">
            Add New Syndicate
        </div>
        <div class="card-content">
            <form action="manage_syndicates.php" method="POST">
                <input type="hidden" name="add_syndicate" value="1">
                <div class="form-group">
                    <label for="syndicate_name">Syndicate Name (e.g., "Syndicate A")</label>
                    <input type="text" id="syndicate_name" name="syndicate_name" class="form-control" required>
                </div>
                <button type="submit" class="btn-submit" style="width: 100%;">Create Syndicate</button>
            </form>
        </div>
    </div>

    <!-- Assign Staff List -->
    <div class="table-container card">
        <div class="card-header">
            Assign Staff & View Students
        </div>
        <div class="card-content">
            <?php if (empty($syndicates)): ?>
                <p style="text-align: center; color: var(--text-secondary);">No syndicates found. Create one first.</p>
            <?php else: ?>
                <?php foreach ($syndicates as $synd): ?>
                    <div class="syndicate-block card" style="margin-bottom: 1.5rem; background: var(--bg-dark-secondary);">
                        <form action="manage_syndicates.php" method="POST">
                            <input type="hidden" name="syndicate_id" value="<?php echo $synd['id']; ?>">
                            <div class="card-header" style="padding-bottom: 0.8rem; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
                                <span style="font-size: 1.2rem; color: var(--primary-accent);"><?php echo htmlspecialchars($synd['name']); ?></span>
                                <a href="delete_syndicate.php?id=<?php echo $synd['id']; ?>" 
                                   class="btn-action delete" style="font-size: 0.8rem;"
                                   onclick="return confirm('Are you sure? Deleting a syndicate may unassign students and projects.');">
                                   <i class="fas fa-trash"></i> Delete
                                </a>
                            </div>
                            <div class="card-content" style="padding-top: 1rem;">
                                <div style="display: flex; gap: 1rem; margin-bottom: 1rem;">
                                    <div class="form-group" style="flex: 1; margin-bottom: 0;">
                                        <label>Directing Staff (DS)</label>
                                        <input type="text" name="ds_name" class="form-control" 
                                               value="<?php echo htmlspecialchars($synd['ds_name'] ?? ''); ?>" placeholder="Enter DS Name">
                                    </div>
                                    <div class="form-group" style="flex: 1; margin-bottom: 0;">
                                        <label>Addl. Directing Staff (ADS)</label>
                                        <input type="text" name="ads_name" class="form-control" 
                                               value="<?php echo htmlspecialchars($synd['ads_name'] ?? ''); ?>" placeholder="Enter ADS Name">
                                    </div>
                                    <button type="submit" name="update_staff" class="btn-action edit" 
                                            style="border: none; cursor: pointer; align-self: flex-end; padding: 0.75rem 1rem;">Update Staff</button>
                                </div>
                                
                                <!-- Assigned Students List -->
                                <div>
                                    <h5 style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 0.5rem;">Assigned Students:</h5>
                                    <?php if (empty($students_by_syndicate[$synd['id']])): ?>
                                        <p style="font-size: 0.9rem; color: var(--text-secondary); font-style: italic;">No students assigned.</p>
                                    <?php else: ?>
                                        <ul style="list-style: none; padding-left: 0; font-size: 0.9rem;">
                                            <?php foreach ($students_by_syndicate[$synd['id']] as $student): ?>
                                                <li style="display: flex; justify-content: space-between; align-items: center; padding: 0.3rem 0; border-bottom: 1px dashed var(--border-color);">
                                                    <span><?php echo htmlspecialchars($student['full_name']); ?> (<?php echo htmlspecialchars($student['username']); ?>)</span>
                                                    <!-- Unassign Button Form -->
                                                    <form action="manage_syndicates.php" method="POST" style="margin: 0;">
                                                        <input type="hidden" name="student_id" value="<?php echo $student['id']; ?>">
                                                        <button type="submit" name="unassign_student" class="btn-action delete" 
                                                                style="font-size: 0.7rem; padding: 2px 6px; border: none; cursor: pointer;"
                                                                title="Unassign Student">
                                                            <i class="fas fa-times"></i>
                                                        </button>
                                                    </form>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Section 2: Assign Unassigned Students -->
<div class="card" style="margin-top: 2rem;">
    <div class="card-header">
        Assign Unassigned Students
    </div>
    <div class="card-content">
        <?php if (empty($unassigned_students)): ?>
            <p style="text-align: center; color: var(--text-secondary);">All students in your department are currently assigned to a syndicate.</p>
        <?php elseif (empty($syndicates)): ?>
             <p style="text-align: center; color: var(--text-secondary);">You must create a syndicate before assigning students.</p>
        <?php else: ?>
            <form action="manage_syndicates.php" method="POST">
                <input type="hidden" name="assign_students" value="1">
                <table class="styled-table">
                    <thead>
                        <tr>
                            <th>Student Name</th>
                            <th>Username</th>
                            <th>Assign to Syndicate</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($unassigned_students as $student): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($student['username']); ?></td>
                                <td>
                                    <select name="student_assignment[<?php echo $student['id']; ?>]" class="form-control">
                                        <option value="">-- Unassigned --</option>
                                        <?php foreach ($syndicates as $synd): ?>
                                            <option value="<?php echo $synd['id']; ?>">
                                                <?php echo htmlspecialchars($synd['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <button type="submit" class="btn-submit" style="margin-top: 1.5rem;">Save Assignments</button>
            </form>
        <?php endif; ?>
    </div>
</div>


<?php
// 4. Include Footer
require_once '../includes/footer.php';
$conn->close();
?>

