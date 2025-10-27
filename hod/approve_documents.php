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

// --- Handle Approval/Rejection Form ---
// CORRECTED: Check for 'status' from the button, not 'update_status'
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['status'], $_POST['doc_id'])) {
    $doc_id = (int)$_POST['doc_id'];
    $status = $_POST['status']; // 'Approved' or 'Rejected'
    // Get notes ONLY if rejecting via the modal
    $notes = ($status == 'Rejected' && isset($_POST['notes'])) ? trim($_POST['notes']) : NULL;

    // Validate rejection notes if status is Rejected
    if ($status == 'Rejected' && empty($notes)) {
        // This case should ideally only happen if the modal form had an issue
        // or if someone tried to bypass the modal. We'll set an error.
        $message = "Rejection failed: Notes are required when rejecting.";
        $message_type = 'danger';
    } else {
        // Security check: Ensure this doc_id belongs to a student in this HOD's dept
        $check_stmt = $conn->prepare("SELECT pd.id
                                      FROM project_documents pd
                                      JOIN users u ON pd.student_id = u.id
                                      WHERE pd.id = ? AND u.department_id = ? AND pd.status = 'Pending'"); // Also check status
        if (!$check_stmt) { die("Prepare failed (check): (" . $conn->errno . ") " . $conn->error); }
        $check_stmt->bind_param("ii", $doc_id, $hod_dept_id);
        $check_stmt->execute();

        if ($check_stmt->get_result()->num_rows == 1) {
            // Authorized. Proceed with update.
            $update_stmt = $conn->prepare("UPDATE project_documents SET status = ?, notes = ? WHERE id = ?");
             if (!$update_stmt) { die("Prepare failed (update): (" . $conn->errno . ") " . $conn->error); }
            $update_stmt->bind_param("ssi", $status, $notes, $doc_id);
            if ($update_stmt->execute()) {
                $message = "Document status updated successfully.";
                $message_type = 'success';
            } else {
                $message = "Error updating status: " . $update_stmt->error;
                $message_type = 'danger';
            }
            $update_stmt->close();
        } else {
            $message = "Error: Document not found, already processed, or you are not authorized.";
            $message_type = 'danger';
        }
        $check_stmt->close();
    }
}


// --- Fetch Pending Documents ---
$pending_docs = [];
// UPDATED SQL: Get project type
$sql = "SELECT pd.id, pd.file_name, pd.upload_date,
               u.full_name AS student_name, p.title AS project_title, p.type AS project_type,
               dc.name AS category_name
        FROM project_documents pd
        JOIN users u ON pd.student_id = u.id
        LEFT JOIN syndicates s ON u.syndicate_id = s.id
        LEFT JOIN projects p ON s.id = p.syndicate_id OR pd.project_id = p.id -- Join project via syndicate OR direct link if student has no syndicate? Adjust join as needed. Check DB constraints.
        JOIN document_categories dc ON pd.category_id = dc.id
        WHERE u.department_id = ? AND pd.status = 'Pending'
        ORDER BY pd.upload_date DESC";
$stmt = $conn->prepare($sql);
if (!$stmt) { die("Prepare failed (fetch): (" . $conn->errno . ") " . $conn->error); }
$stmt->bind_param("i", $hod_dept_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $pending_docs[] = $row;
}
$stmt->close();

// 3. Include Header
$page_title = "Approve Documents";
require_once '../includes/header.php';
?>

<h1 class="page-header">Approve Project Documents</h1>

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
                    <th>Student</th>
                    <th>Project</th>
                    <th>Category</th>
                    <th>File Name</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pending_docs)): ?>
                    <tr><td colspan="6" style="text-align: center;">No pending documents found.</td></tr>
                <?php else: ?>
                    <?php foreach ($pending_docs as $doc): ?>
                        <tr>
                            <!-- Form now wraps only the action buttons -->
                            <td><?php echo htmlspecialchars($doc['student_name']); ?></td>
                            <td>
                                <?php echo htmlspecialchars($doc['project_title']); ?>
                                <!-- UPDATED: Check project_type -->
                                <?php if ($doc['project_type'] == 'Confidential'): ?>
                                    <span class="status-badge status-allotted-dept" style="font-size: 0.8rem; padding: 2px 5px;">
                                        <i class="fas fa-lock"></i>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($doc['category_name']); ?></td>
                            <td>
                                <!-- This download link needs a secure download.php file -->
                                <a href="../download.php?type=document&id=<?php echo $doc['id']; ?>" target="_blank">
                                    <?php echo htmlspecialchars($doc['file_name']); ?>
                                </a>
                            </td>
                            <td><?php echo date('d M, Y', strtotime($doc['upload_date'])); ?></td>
                            <td>
                                <!-- Separate form for Approve -->
                                <form action="approve_documents.php" method="POST" style="display: inline-block; margin-right: 5px;">
                                    <input type="hidden" name="doc_id" value="<?php echo $doc['id']; ?>">
                                    <button type="submit" name="status" value="Approved" class="btn-action edit" style="border:none; cursor: pointer;">Approve</button>
                                </form>
                                <!-- Button to trigger Reject modal -->
                                <button type="button" class="btn-action delete" onclick="showRejectModal(<?php echo $doc['id']; ?>)">Reject</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Reject Modal (Hidden by default) -->
<div id="reject-modal" class="modal-backdrop" style="display: none;">
    <div class="modal-content card">
        <div class="card-header">
            Reject Document
            <span class="modal-close" onclick="hideRejectModal()">&times;</span>
        </div>
        <!-- Form inside modal submits the rejection -->
        <form action="approve_documents.php" method="POST">
            <div class="card-content">
                <!-- Removed update_status hidden input, using button name now -->
                <input type="hidden" id="modal-doc-id" name="doc_id" value="">
                <input type="hidden" name="status" value="Rejected">

                <div class="form-group"> <!-- Corrected class attribute -->
                    <label for="notes">Rejection Notes (Required)</label>
                    <textarea id="notes" name="notes" class="form-control" rows="4" required></textarea>
                </div>

                <button type="submit" class="btn-submit" style="width: 100%; margin-top: 1rem;">Submit Rejection</button>
            </div>
        </form>
    </div>
</div>

<style>
/* Modal Styles */
.modal-backdrop {
    position: fixed; z-index: 1000; left: 0; top: 0;
    width: 100%; height: 100%;
    background-color: rgba(0,0,0,0.6);
    display: none; /* Changed initial state */
    align-items: center; justify-content: center;
}
.modal-content {
    width: 100%; max-width: 500px;
    margin: 1rem;
    animation: fadeIn 0.3s;
}
.modal-close {
    float: right; font-size: 1.5rem;
    font-weight: bold; cursor: pointer;
}
</style>

<script>
function showRejectModal(docId) {
    document.getElementById('modal-doc-id').value = docId;
    document.getElementById('reject-modal').style.display = 'flex';
}
function hideRejectModal() {
    document.getElementById('reject-modal').style.display = 'none';
    // Clear notes field when closing
    document.getElementById('notes').value = '';
}
// Close modal if backdrop is clicked
window.onclick = function(event) {
  const modal = document.getElementById('reject-modal');
  if (event.target == modal) {
    hideRejectModal();
  }
}
</script>

<?php
// 4. Include Footer
require_once '../includes/footer.php';
$conn->close();
?>

