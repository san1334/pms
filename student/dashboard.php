<?php
// 1. Include Auth Check FIRST
require_once '../includes/auth_check.php';
auth_check(['student']); // Only students can access this page

// 2. Include DB connection
require_once '../config/db.php';
// error_reporting(E_ALL); ini_set('display_errors', 1); // Uncomment for debugging

// --- Page-Specific Logic ---
$student_id = $_SESSION['user_id'];
$syndicate_id = $_SESSION['syndicate_id'] ?? null;
$hod_dept_id = $_SESSION['department_id'] ?? null;

// --- Fetch student's project details ---
$project = null;
$project_id = null;
if (!empty($syndicate_id)) {
    $stmt = $conn->prepare("SELECT id, title, description, requirements, type, project_password, status, image_path
                            FROM projects
                            WHERE syndicate_id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $syndicate_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $project = $result->fetch_assoc();
            $project_id = $project['id'];
        }
        $stmt->close();
    } else { error_log("Error preparing project fetch statement: " . $conn->error); }
}

// --- Fetch HOD's document categories ---
$doc_categories = [];
if ($project && $hod_dept_id) {
    $cat_stmt = $conn->prepare("SELECT dc.id, dc.name FROM document_categories dc JOIN users hod ON dc.hod_id = hod.id WHERE hod.department_id = ? ORDER BY dc.name");
     if ($cat_stmt) { $cat_stmt->bind_param("i", $hod_dept_id); $cat_stmt->execute(); $cat_result = $cat_stmt->get_result(); while ($row = $cat_result->fetch_assoc()) { $doc_categories[] = $row; } $cat_stmt->close(); }
     else { error_log("Error preparing statement to fetch document categories: " . $conn->error); }
}

// --- Fetch Document Upload History ---
$document_history = [];
if ($project_id) {
    $hist_sql = "SELECT pd.file_name, pd.upload_date, pd.status, pd.notes, dc.name AS category_name FROM project_documents pd JOIN document_categories dc ON pd.category_id = dc.id WHERE pd.student_id = ? AND pd.project_id = ? ORDER BY pd.upload_date DESC";
    $hist_stmt = $conn->prepare($hist_sql);
    if ($hist_stmt) { $hist_stmt->bind_param("ii", $student_id, $project_id); $hist_stmt->execute(); $hist_result = $hist_stmt->get_result(); while($row = $hist_result->fetch_assoc()) { $document_history[] = $row; } $hist_stmt->close(); }
    else { error_log("Error preparing history fetch statement: " . $conn->error); }
}

// --- Fetch Diary History ---
$diary_history = [];
if ($project_id) {
    $diary_sql = "SELECT entry_date, entry_text, status, approved_at FROM project_diary WHERE student_id = ? AND project_id = ? ORDER BY entry_date DESC";
    $diary_stmt = $conn->prepare($diary_sql);
    if ($diary_stmt) { $diary_stmt->bind_param("ii", $student_id, $project_id); $diary_stmt->execute(); $diary_result = $diary_stmt->get_result(); while($row = $diary_result->fetch_assoc()) { $diary_history[] = $row; } $diary_stmt->close(); }
    else { error_log("Error preparing diary history fetch statement: " . $conn->error); }
}

// --- NEW: Fetch Allotted Technical Presentations ---
$tech_presentations = [];
if ($syndicate_id) {
    $pres_sql = "SELECT tp.topic, tp.presentation_date, pa.id AS allotment_id, pa.status, pa.file_name
                 FROM presentation_allotments pa
                 JOIN technical_presentations tp ON pa.presentation_id = tp.id
                 WHERE pa.syndicate_id = ?
                 ORDER BY tp.presentation_date DESC";
    $pres_stmt = $conn->prepare($pres_sql);
    if ($pres_stmt) {
        $pres_stmt->bind_param("i", $syndicate_id);
        $pres_stmt->execute();
        $pres_result = $pres_stmt->get_result();
        while($row = $pres_result->fetch_assoc()) {
            $tech_presentations[] = $row;
        }
        $pres_stmt->close();
    } else {
        error_log("Error preparing presentation fetch statement: " . $conn->error);
    }
}


// --- Check for session messages ---
$message = $_SESSION['upload_message'] ?? '';
$message_type = $_SESSION['upload_message_type'] ?? '';
unset($_SESSION['upload_message'], $_SESSION['upload_message_type']);


// 3. Include Header
$page_title = "My Dashboard";
require_once '../includes/header.php';

?>

<h1 class="page-header">My Dashboard</h1>

<?php if (!empty($message)): ?>
    <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>


<!-- Tabbed Interface -->
<div class="tabs-container">
    <div class="tab-nav">
        <div class="tab-link" data-tab="1">My Project</div>
        <div class="tab-link" data-tab="2">Tech Presentations</div>
        <div class="tab-link" data-tab="3">Upload Document</div>
        <div class="tab-link" data-tab="4">View Progress</div>
        <div class="tab-link" data-tab="5">Project Diary</div> <!-- Added Tab -->
    </div>

    <!-- Tab 1: My Project -->
    <div class="tab-content" id="tab-1">
        <div class="card">
            <?php if ($project): ?> <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;"> <span><?php echo htmlspecialchars($project['title']); ?></span> <?php if ($project['type'] == 'Confidential'): ?> <span class="status-badge status-allotted-dept" style="font-size: 0.9rem; padding: 4px 8px;"> <i class="fas fa-lock"></i> Confidential </span> <?php else: ?> <span class="status-badge status-new" style="font-size: 0.9rem; padding: 4px 8px;"> Normal </span> <?php endif; ?> </div> <div class="card-content"> <p><span class="label">Description:</span> <?php echo nl2br(htmlspecialchars($project['description'] ?? 'N/A')); ?></p> <hr style="border-color: var(--border-color); margin: 1.5rem 0;"> <form action="update_project_details.php" method="POST" enctype="multipart/form-data"> <input type="hidden" name="project_id" value="<?php echo $project['id']; ?>"> <div class="form-group"> <label for="requirements">Requirements / Scope (Editable by Student)</label> <textarea id="requirements" name="requirements" class="form-control" rows="4"><?php echo htmlspecialchars($project['requirements'] ?? ''); ?></textarea> <p style="font-size: 0.9rem; color: var(--text-secondary); margin-top: 0.5rem;"> You can add more details or updates to the project requirements here. </p> </div> <div class="form-group"> <label for="project_image">Project Image</label> <?php $display_image_path = ''; if (!empty($project['image_path'])) { $relative_path = str_replace('../', '', $project['image_path']); $display_image_path = '/mceme_portal/' . $relative_path; $image_exists = file_exists($project['image_path']); } else { $image_exists = false; } ?> <?php if ($image_exists): ?> <img src="<?php echo htmlspecialchars($display_image_path); ?>" alt="Current Project Image" style="max-width: 200px; height: auto; display: block; margin-bottom: 1rem; border-radius: 8px;"> <?php else: ?> <p style="font-size: 0.9rem; color: var(--text-secondary); margin-bottom: 1rem;">No project image uploaded yet.</p> <?php endif; ?> <input type="file" name="project_image" id="project_image" class="form-control" accept="image/jpeg, image/png, image/gif"> <p style="font-size: 0.9rem; color: var(--text-secondary); margin-top: 0.5rem;"> Upload an image to represent your project (JPG, PNG, GIF, max 10MB). </p> </div> <button type="submit" class="btn-submit" style="width: auto; padding: 0.7rem 1.5rem;">Update Details</button> </form> </div>
            <?php else: ?> <div class="card-header">No Project Allotted</div> <div class="card-content"> <p>Your HOD has not allotted a project to your syndicate yet.</p> </div> <?php endif; ?>
        </div>
    </div>

    <!-- Tab 2: Tech Presentations (UPDATED) -->
    <div class="tab-content" id="tab-2">
        <?php if (!$syndicate_id): ?>
             <div class="card">
                 <div class="card-header">My Presentation</div>
                 <div class="card-content"><p style="color: var(--text-secondary);">You must be assigned to a syndicate to view presentations.</p></div>
            </div>
        <?php elseif (empty($tech_presentations)): ?>
            <div class="card">
                 <div class="card-header">My Presentation</div>
                 <div class="card-content"><p style="color: var(--text-secondary);">Your HOD has not allotted any technical presentations to your syndicate yet.</p></div>
            </div>
        <?php else: ?>
            <!-- Loop through each allotted presentation -->
            <?php foreach ($tech_presentations as $pres): ?>
            <div class="card" style="margin-bottom: 1.5rem;">
                 <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                    <span>My Presentation</span>
                    <span class="status-badge status-<?php echo strtolower($pres['status']); ?>"><?php echo htmlspecialchars($pres['status']); ?></span>
                </div>
                 <div class="card-content">
                    <p><span class="label">Topic:</span> <?php echo htmlspecialchars($pres['topic']); ?></p>
                    <p><span class="label">Date:</span> <?php echo date('d M, Y', strtotime($pres['presentation_date'])); ?></p>
                    
                    <?php if ($pres['status'] == 'Pending' && empty($pres['file_name'])): // Show upload form if pending and not yet uploaded ?>
                        <hr style="border-color: var(--border-color); margin: 1.5rem 0;">
                        <form action="upload_presentation.php" method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="allotment_id" value="<?php echo $pres['allotment_id']; ?>">
                            
                             <!-- Check if project is confidential -->
                            <?php if ($project && $project['type'] == 'Confidential'): ?>
                                <div class="form-group">
                                    <label>Project Type:</label>
                                    <span class="status-badge status-allotted-dept">
                                        <i class="fas fa-lock"></i> Confidential
                                    </span>
                                    <p style="font-size: 0.9rem; color: var(--text-secondary); margin-top: 0.5rem;">
                                        Your project is confidential. Please enter the project password to upload.
                                    </p>
                                </div>
                                <div class="form-group">
                                    <label for="project_password_<?php echo $pres['allotment_id']; ?>">Project Password</label>
                                    <input type="password" name="project_password" id="project_password_<?php echo $pres['allotment_id']; ?>" class="form-control" required>
                                </div>
                            <?php endif; ?>

                            <div class="form-group">
                                <label for="pres_file_<?php echo $pres['allotment_id']; ?>">Upload Presentation File</label>
                                <input type="file" name="pres_file" id="pres_file_<?php echo $pres['allotment_id']; ?>" class="form-control" required>
                                <p style="font-size: 0.9rem; color: var(--text-secondary); margin-top: 0.5rem;">Allowed types: ppt, pptx, pdf. Max 10MB.</p>
                            </div>
                            <button type="submit" class="btn-submit" style="width: auto; padding: 0.7rem 1.5rem;">Submit Presentation</button>
                        </form>
                    
                    <?php elseif (!empty($pres['file_name'])): ?>
                         <hr style="border-color: var(--border-color); margin: 1.5rem 0;">
                         <p><span class="label">Submitted File:</span> <?php echo htmlspecialchars($pres['file_name']); ?></p>
                         <?php if($pres['status'] == 'Pending'): ?>
                             <p style="font-size: 0.9rem; color: var(--text-secondary); font-style: italic;">Your file is awaiting HOD approval.</p>
                         <?php endif; ?>
                    <?php endif; ?>
                 </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>


    <!-- Tab 3: Upload Document -->
    <div class="tab-content" id="tab-3">
        <div class="card"> <div class="card-header">Submit Project Document</div> <div class="card-content"> <?php if (!$project): ?> <p style="color: var(--text-secondary);">You must be assigned to a project before you can upload documents.</p> <?php else: ?> <form action="upload_document.php" method="POST" enctype="multipart/form-data"> <input type="hidden" name="project_id" value="<?php echo $project['id']; ?>"> <div class="form-group"> <label>Project Type:</label> <?php if ($project['type'] == 'Confidential'): ?> <span class="status-badge status-allotted-dept"> <i class="fas fa-lock"></i> Confidential </span> <p style="font-size: 0.9rem; color: var(--text-secondary); margin-top: 0.5rem;"> This project is confidential. You must enter the project password to upload documents. </p> <?php else: ?> <span class="status-badge status-new">Normal</span> <?php endif; ?> </div> <div class="form-group"> <label for="doc_category">Document Category</label> <select name="doc_category" id="doc_category" class="form-control" required> <option value="">-- Select Category --</option> <?php if (empty($doc_categories)): ?> <option value="" disabled>No categories defined by HOD</option> <?php else: ?> <?php foreach ($doc_categories as $cat): ?> <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option> <?php endforeach; ?> <?php endif; ?> </select> </div> <?php if ($project['type'] == 'Confidential'): ?> <div class="form-group"> <label for="project_password">Project Password</label> <input type="password" name="project_password" id="project_password" class="form-control" required> </div> <?php endif; ?> <div class="form-group"> <label for="doc_file">Upload File:</label> <input type="file" name="doc_file" id="doc_file" class="form-control" required> <p style="font-size: 0.9rem; color: var(--text-secondary); margin-top: 0.5rem;"> Allowed types: pdf, doc, docx, ppt, pptx, zip, rar, txt, jpg, png. Max size: 10MB. </p> </div> <button type="submit" class="btn-submit" style="width: auto; padding: 0.7rem 1.5rem;">Submit for Approval</button> </form> <?php endif; ?> </div> </div>
    </div>

    <!-- Tab 4: View Progress -->
    <div class="tab-content" id="tab-4">
        <div class="card"> <div class="card-header">My Document History</div> <div class="card-content"> <?php if (!$project): ?> <p style="color: var(--text-secondary);">You must be assigned to a project to view upload history.</p> <?php elseif (empty($document_history)): ?> <p style="color: var(--text-secondary);">You have not uploaded any documents for this project yet.</p> <?php else: ?> <table class="styled-table"> <thead> <tr> <th>Category</th> <th>File Name</th> <th>Upload Date</th> <th>Status</th> <th>HOD Notes</th> </tr> </thead> <tbody> <?php foreach ($document_history as $doc): ?> <tr> <td><?php echo htmlspecialchars($doc['category_name']); ?></td> <td><?php echo htmlspecialchars($doc['file_name']); ?></td> <td><?php echo date('d M, Y H:i', strtotime($doc['upload_date'])); ?></td> <td> <span class="status-badge status-<?php echo strtolower($doc['status']); ?>"> <?php echo htmlspecialchars($doc['status']); ?> </span> </td> <td style="font-size: 0.85rem; color: var(--text-secondary);"> <?php echo !empty($doc['notes']) ? nl2br(htmlspecialchars($doc['notes'])) : '-'; ?> </td> </tr> <?php endforeach; ?> </tbody> </table> <?php endif; ?> </div> </div>
    </div>

    <!-- Tab 5: Project Diary -->
    <div class="tab-content" id="tab-5">
        <div class="card"> <div class="card-header">Add New Diary Entry</div> <div class="card-content"> <?php if (!$project): ?> <p style="color: var(--text-secondary);">You must be assigned to a project to add diary entries.</p> <?php else: ?> <form action="dashboard.php#tab-5" method="POST"> <input type="hidden" name="add_diary_entry" value="1"> <div class="form-group"> <label for="entry_date">Date</label> <input type="date" name="entry_date" id="entry_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required> </div> <div class="form-group"> <label for="entry_text">Daily Action / Progress Update</label> <textarea name="entry_text" id="entry_text" class="form-control" rows="5" required></textarea> </div> <button type="submit" class="btn-submit" style="width: auto; padding: 0.7rem 1.5rem;">Save Entry for Approval</button> </form> <?php endif; ?> </div> </div> <div class="card" style="margin-top: 2rem;"> <div class="card-header">My Diary History</div> <div class="card-content"> <?php if (!$project): ?> <p style="color: var(--text-secondary);">Project not assigned.</p> <?php elseif (empty($diary_history)): ?> <p style="color: var(--text-secondary);">You have not submitted any diary entries yet.</p> <?php else: ?> <table class="styled-table"> <thead> <tr> <th>Date</th> <th>Entry</th> <th>Status</th> <th>Approved On</th> </tr> </thead> <tbody> <?php foreach ($diary_history as $entry): ?> <tr> <td><?php echo date('d M, Y', strtotime($entry['entry_date'])); ?></td> <td style="white-space: pre-wrap;"><?php echo htmlspecialchars($entry['entry_text']); ?></td> <td> <span class="status-badge status-<?php echo strtolower($entry['status']); ?>"> <?php echo htmlspecialchars($entry['status']); ?> </span> </td> <td><?php echo $entry['approved_at'] ? date('d M Y H:i', strtotime($entry['approved_at'])) : '-'; ?></td> </tr> <?php endforeach; ?> </tbody> </table> <?php endif; ?> </div> </div>
    </div>

</div>

<script>
// Basic JS for tabs (including handling hash on load/click)
document.addEventListener('DOMContentLoaded', function() {
    const tabLinks = document.querySelectorAll('.tab-link');
    const tabContents = document.querySelectorAll('.tab-content');

    function showTab(tabId) {
        tabLinks.forEach(item => item.classList.remove('active'));
        tabContents.forEach(item => item.classList.remove('active'));
        const activeLink = document.querySelector(`.tab-link[data-tab="${tabId}"]`);
        const activeContent = document.getElementById('tab-' + tabId);
        if (activeLink) activeLink.classList.add('active');
        if (activeContent) activeContent.classList.add('active');
    }

    tabLinks.forEach(link => {
        link.addEventListener('click', (e) => {
            // e.preventDefault(); // Prevent default only if necessary
            const tabId = link.getAttribute('data-tab');
            if (history.pushState) {
                history.pushState(null, null, '#tab-' + tabId);
            } else {
                location.hash = '#tab-' + tabId;
            }
            showTab(tabId);
        });
    });

    const hash = window.location.hash;
    let initialTab = '1'; // Default tab
    if (hash && hash.startsWith('#tab-')) {
        const tabIdFromHash = hash.substring(5);
        // Check if tab exists before setting
        if (document.getElementById('tab-' + tabIdFromHash)) {
             initialTab = tabIdFromHash;
        }
    }
    showTab(initialTab);

     // Optional: Add event listener for hash changes (back/forward button)
     window.addEventListener('hashchange', function() {
        const hash = window.location.hash;
        let tabId = '1';
         if (hash && hash.startsWith('#tab-')) {
             const tabIdFromHash = hash.substring(5);
             if (document.getElementById('tab-' + tabIdFromHash)) {
                tabId = tabIdFromHash;
             }
         }
         showTab(tabId);
     });
});
</script>

<?php
// 4. Include Footer
require_once '../includes/footer.php';
$conn->close(); // Close connection at the end
?>

