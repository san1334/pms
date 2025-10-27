<?php
// 1. Include Auth Check FIRST
require_once '../includes/auth_check.php';
auth_check(['hod']);

// 2. Include DB connection
require_once '../config/db.php';
// ADDED: Enable detailed error reporting for mysqli & PHP for debugging
// mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); // Can cause issues with headers already sent
error_reporting(E_ALL);
ini_set('display_errors', 1);


$message = '';
$message_type = '';
$hod_id = $_SESSION['user_id'];
$hod_dept_id = $_SESSION['department_id'];

// --- Handle Approval/Rejection Form ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_status'])) {
    $allotment_id = (int)$_POST['allotment_id'];
    $status = $_POST['status']; // 'Approved' or 'Rejected'

    // Security check
    $check_stmt = $conn->prepare("SELECT pa.id
                                  FROM presentation_allotments pa
                                  JOIN syndicates s ON pa.syndicate_id = s.id
                                  WHERE pa.id = ? AND s.department_id = ? AND pa.status = 'Pending'"); // Check status too
    if (!$check_stmt) { die("Prepare failed (check): (" . $conn->errno . ") " . $conn->error); } // Check prepare
    $check_stmt->bind_param("ii", $allotment_id, $hod_dept_id);
    $check_stmt->execute();

    if ($check_stmt->get_result()->num_rows == 1) {
        $update_stmt = $conn->prepare("UPDATE presentation_allotments SET status = ? WHERE id = ?");
        if (!$update_stmt) { die("Prepare failed (update): (" . $conn->errno . ") " . $conn->error); } // Check prepare
        $update_stmt->bind_param("si", $status, $allotment_id);
        if ($update_stmt->execute()) {
            $message = "Presentation status updated.";
            $message_type = 'success';
        } else {
            $message = "Error updating status: " . $update_stmt->error;
            $message_type = 'danger';
        }
        $update_stmt->close();
    } else {
        $message = "Error: Presentation not found, already processed, or you are not authorized.";
        $message_type = 'danger';
    }
    $check_stmt->close();
}


// --- Fetch Pending Presentations ---
$pending_pres = [];
// UPDATED SQL: Get project type via syndicate
$sql = "SELECT pa.id, pa.file_name, pa.upload_date,
               s.name AS syndicate_name,
               tp.topic, p.type AS project_type
        FROM presentation_allotments pa
        JOIN syndicates s ON pa.syndicate_id = s.id
        JOIN technical_presentations tp ON pa.presentation_id = tp.id
        LEFT JOIN projects p ON s.id = p.syndicate_id -- Find project type
        WHERE s.department_id = ? AND pa.status = 'Pending' AND pa.file_name IS NOT NULL
        ORDER BY pa.upload_date DESC";
$stmt = $conn->prepare($sql);

// ADDED: Check if prepare failed right after the call (around line 57)
if ($stmt === false) {
    die("Error preparing statement to fetch pending presentations: (" . $conn->errno . ") " . $conn->error);
}

$stmt->bind_param("i", $hod_dept_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $pending_pres[] = $row;
}
$stmt->close();

// 3. Include Header
$page_title = "Approve Presentations";
require_once '../includes/header.php';
?>

<h1 class="page-header">Approve Technical Presentations</h1>

<?php if (!empty($message)): ?>
    <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<!-- Pending List Card -->
<div class="card">
    <div class="card-header">
        Pending Submissions
    </div>
    <div class="card-content">
        <table class="styled-table">
            <thead>
                <tr>
                    <th>Syndicate</th>
                    <th>Topic</th>
                    <th>File Name</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pending_pres)): ?>
                    <tr><td colspan="5" style="text-align: center;">No pending presentation uploads found.</td></tr>
                <?php else: ?>
                    <?php foreach ($pending_pres as $pres): ?>
                        <tr>
                             <!-- Separate form for actions -->
                            <td><?php echo htmlspecialchars($pres['syndicate_name']); ?></td>
                            <td>
                                <?php echo htmlspecialchars($pres['topic']); ?>
                                <?php if ($pres['project_type'] == 'Confidential'): ?>
                                    <span class="status-badge status-allotted-dept" style="font-size: 0.8rem; padding: 2px 5px;">
                                        <i class="fas fa-lock"></i>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="../download.php?type=presentation&id=<?php echo $pres['id']; ?>" target="_blank">
                                    <?php echo htmlspecialchars($pres['file_name']); ?>
                                </a>
                            </td>
                            <td><?php echo $pres['upload_date'] ? date('d M, Y', strtotime($pres['upload_date'])) : 'N/A'; ?></td>
                            <td>
                                <form action="approve_presentations.php" method="POST" style="display: inline-block; margin-right: 5px;">
                                    <input type="hidden" name="allotment_id" value="<?php echo $pres['id']; ?>">
                                    <button type="submit" name="status" value="Approved" class="btn-action edit" style="border:none; cursor: pointer;">Approve</button>
                                </form>
                                <form action="approve_presentations.php" method="POST" style="display: inline-block;">
                                    <input type="hidden" name="allotment_id" value="<?php echo $pres['id']; ?>">
                                    <button type="submit" name="status" value="Rejected" class="btn-action delete" style="border:none; cursor: pointer;"
                                            onclick="return confirm('Are you sure you want to reject this presentation?');">Reject</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
// Turn off error display before footer
error_reporting(0);
ini_set('display_errors', 0);
// 4. Include Footer
require_once '../includes/footer.php';
$conn->close();
?>

