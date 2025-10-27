<?php
// 1. Include Auth Check FIRST
require_once '../includes/auth_check.php';
auth_check(['hod']);

// 2. Include DB connection
require_once '../config/db.php';
error_reporting(E_ALL); // Enable error reporting for debugging
ini_set('display_errors', 1);

$message = '';
$message_type = '';
$hod_id = $_SESSION['user_id'];
$hod_dept_id = $_SESSION['department_id'];

// --- Handle Approval Form Submission ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['approve_entry'])) {
    $diary_id = (int)$_POST['diary_id'];

    if (empty($diary_id)) {
        $message = "Invalid diary entry ID.";
        $message_type = 'danger';
    } else {
        // Security check: Ensure this diary entry belongs to a student in this HOD's dept and is pending
        $check_stmt = $conn->prepare("SELECT pd.id
                                      FROM project_diary pd
                                      JOIN users u ON pd.student_id = u.id
                                      WHERE pd.id = ? AND u.department_id = ? AND pd.status = 'Pending'");
        if (!$check_stmt) { die("Prepare failed (check): (" . $conn->errno . ") " . $conn->error); }
        $check_stmt->bind_param("ii", $diary_id, $hod_dept_id);
        $check_stmt->execute();

        if ($check_stmt->get_result()->num_rows == 1) {
            // Authorized. Proceed with update.
            $update_stmt = $conn->prepare("UPDATE project_diary SET status = 'Approved', approved_by_hod_id = ?, approved_at = NOW() WHERE id = ?");
             if (!$update_stmt) { die("Prepare failed (update): (" . $conn->errno . ") " . $conn->error); }
            $update_stmt->bind_param("ii", $hod_id, $diary_id);
            if ($update_stmt->execute()) {
                $message = "Diary entry approved successfully.";
                $message_type = 'success';
            } else {
                $message = "Error approving entry: " . $update_stmt->error;
                $message_type = 'danger';
            }
            $update_stmt->close();
        } else {
            $message = "Error: Diary entry not found, already processed, or you are not authorized.";
            $message_type = 'danger';
        }
        $check_stmt->close();
    }
}


// --- Fetch Pending Diary Entries ---
$pending_entries = [];
$sql = "SELECT pd.id, pd.entry_date, pd.entry_text,
               u.full_name AS student_name, p.title AS project_title
        FROM project_diary pd
        JOIN users u ON pd.student_id = u.id
        LEFT JOIN projects p ON pd.project_id = p.id -- Join project table
        WHERE u.department_id = ? AND pd.status = 'Pending'
        ORDER BY pd.entry_date ASC, pd.created_at ASC"; // Show oldest first
$stmt = $conn->prepare($sql);
if (!$stmt) { die("Prepare failed (fetch): (" . $conn->errno . ") " . $conn->error); }
$stmt->bind_param("i", $hod_dept_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $pending_entries[] = $row;
}
$stmt->close();

// 3. Include Header
$page_title = "Approve Diary"; // Set page title
require_once '../includes/header.php';
?>

<h1 class="page-header">Approve Project Diary Entries</h1>

<?php if (!empty($message)): ?>
    <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<!-- Pending List Card -->
<div class="card table-container"> <!-- Use table-container for full width -->
    <div class="card-header">
        Pending Diary Submissions
    </div>
    <div class="card-content">
        <table class="styled-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Student</th>
                    <th>Project</th>
                    <th>Entry Text</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pending_entries)): ?>
                    <tr><td colspan="5" style="text-align: center;">No pending diary entries found.</td></tr>
                <?php else: ?>
                    <?php foreach ($pending_entries as $entry): ?>
                        <tr>
                            <td><?php echo date('d M Y', strtotime($entry['entry_date'])); ?></td>
                            <td><?php echo htmlspecialchars($entry['student_name']); ?></td>
                            <td><?php echo htmlspecialchars($entry['project_title'] ?? 'N/A'); ?></td>
                            <td style="white-space: pre-wrap; max-width: 400px;"><?php echo htmlspecialchars($entry['entry_text']); ?></td>
                            <td>
                                <form action="approve_diary.php" method="POST" style="display: inline-block;">
                                    <input type="hidden" name="diary_id" value="<?php echo $entry['id']; ?>">
                                    <button type="submit" name="approve_entry" value="1" class="btn-action edit" style="border:none; cursor: pointer;"
                                            onclick="return confirm('Are you sure you want to approve this entry? It cannot be changed later.');">
                                        Approve
                                    </button>
                                </form>
                                <!-- Optional: Add Reject functionality later if needed -->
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
