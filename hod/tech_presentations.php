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

// --- Handle Add Presentation Form ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_presentation'])) {
    $topic = trim($_POST['topic']);
    $date = trim($_POST['presentation_date']);
    // $type = trim($_POST['presentation_type']); // REMOVED
    $syndicate_id = (int)$_POST['syndicate_id'];

    if (empty($topic) || empty($date) || empty($syndicate_id)) {
        $message = "All fields are required.";
        $message_type = 'danger';
    } else {
        // 1. Create the presentation topic
        // $stmt = $conn->prepare("INSERT INTO technical_presentations (topic, presentation_date, type, hod_id) VALUES (?, ?, ?, ?)"); // OLD
        $stmt = $conn->prepare("INSERT INTO technical_presentations (topic, presentation_date, hod_id) VALUES (?, ?, ?)"); // NEW
        $stmt->bind_param("ssi", $topic, $date, $hod_id);
        
        if ($stmt->execute()) {
            $presentation_id = $stmt->insert_id;
            
            // 2. Allot it to the syndicate
            $allot_stmt = $conn->prepare("INSERT INTO presentation_allotments (presentation_id, syndicate_id, status) VALUES (?, ?, 'Pending')");
            $allot_stmt->bind_param("ii", $presentation_id, $syndicate_id);
            if ($allot_stmt->execute()) {
                $message = "Presentation topic allotted successfully.";
                $message_type = 'success';
            } else {
                $message = "Error allotting presentation: " . $allot_stmt->error;
                $message_type = 'danger';
            }
            $allot_stmt->close();
        } else {
            $message = "Error creating presentation: " . $stmt->error;
            $message_type = 'danger';
        }
        $stmt->close();
    }
}

// --- Fetch syndicates for this HOD ---
$syndicates = [];
$synd_stmt = $conn->prepare("SELECT id, name FROM syndicates WHERE department_id = ?");
$synd_stmt->bind_param("i", $hod_dept_id);
$synd_stmt->execute();
$synd_result = $synd_stmt->get_result();
while ($row = $synd_result->fetch_assoc()) {
    $syndicates[] = $row;
}
$synd_stmt->close();

// --- Fetch existing presentation allotments ---
$allotments = [];
// The query must now join through syndicates to projects to find the 'type'
$allot_sql = "SELECT tp.topic, tp.presentation_date, s.name AS syndicate_name, pa.status, p.type AS project_type
              FROM technical_presentations tp
              JOIN presentation_allotments pa ON tp.id = pa.presentation_id
              JOIN syndicates s ON pa.syndicate_id = s.id
              LEFT JOIN projects p ON s.id = p.syndicate_id -- Find the syndicate's project
              WHERE tp.hod_id = ?
              ORDER BY tp.presentation_date DESC";
$allot_stmt = $conn->prepare($allot_sql);
$allot_stmt->bind_param("i", $hod_id);
$allot_stmt->execute();
$allot_result = $allot_stmt->get_result();
while ($row = $allot_result->fetch_assoc()) {
    $allotments[] = $row;
}
$allot_stmt->close();


// 3. Include Header
$page_title = "Tech Presentations";
require_once '../includes/header.php';
?>

<h1 class="page-header">Allot Technical Presentations</h1>

<?php if (!empty($message)): ?>
    <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<!-- Two-Column Layout -->
<div class="form-and-table-layout">

    <!-- Allot Presentation Form -->
    <div class="form-container card">
        <div class="card-header">
            Allot New Presentation
        </div>
        <div class="card-content">
            <form action="tech_presentations.php" method="POST">
                <input type="hidden" name="add_presentation" value="1">
                
                <div class.form-group">
                    <label for="topic">Presentation Topic</label>
                    <input type="text" id="topic" name="topic" class="form-control" required>
                </div>

                <div class.form-group" style="margin-top: 1rem;">
                    <label for="presentation_date">Presentation Date</label>
                    <input type="date" id="presentation_date" name="presentation_date" class="form-control" required>
                </div>
                
                <!-- REMOVED Presentation Type -->

                <div class.form-group" style="margin-top: 1rem;">
                    <label for="syndicate_id">Allot to Syndicate</label>
                    <select id="syndicate_id" name="syndicate_id" class="form-control" required>
                        <option value="">-- Select Syndicate --</option>
                        <?php foreach ($syndicates as $synd): ?>
                            <option value="<?php echo $synd['id']; ?>"><?php echo htmlspecialchars($synd['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <button type="submit" class="btn-submit" style="width: 100%; margin-top: 1rem;">Allot Presentation</button>
            </form>
        </div>
    </div>

    <!-- Existing Allotments List -->
    <div class="table-container card">
        <div class="card-header">
            Existing Allotments
        </div>
        <div class="card-content">
            <table class="styled-table">
                <thead>
                    <tr>
                        <th>Topic</th>
                        <th>Syndicate</th>
                        <th>Date</th>
                        <th>Project Type</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($allotments)): ?>
                        <tr><td colspan="5" style="text-align: center;">No presentations allotted.</td></tr>
                    <?php else: ?>
                        <?php foreach ($allotments as $allot): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($allot['topic']); ?></td>
                                <td><?php echo htmlspecialchars($allot['syndicate_name']); ?></td>
                                <td><?php echo date('d M, Y', strtotime($allot['presentation_date'])); ?></td>
                                <td>
                                    <!-- Logic changed to check project type -->
                                    <?php if ($allot['project_type'] == 'Confidential'): ?>
                                        <span class="status-badge status-allotted-dept" style="font-size: 0.8rem; padding: 2px 5px;">
                                            <i class="fas fa-lock"></i>
                                        </span>
                                    <?php else: ?>
                                        <span class="status-badge status-new" style="font-size: 0.8rem; padding: 2px 5px;">
                                            Normal
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                     <span class="status-badge status-<?php echo strtolower($allot['status']); ?>">
                                        <?php echo htmlspecialchars($allot['status']); ?>
                                    </span>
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

