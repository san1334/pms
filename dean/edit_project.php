<?php
// 1. Include Auth Check FIRST
require_once '../includes/auth_check.php';
auth_check(['dean']);

// 2. Include DB connection
require_once '../config/db.php';

$message = '';
$message_type = '';
$project_id = $_GET['id'] ?? null;
$dean_id = $_SESSION['user_id'];
$dean_faculty_id = $_SESSION['faculty_id'];
$is_super_dean = is_null($dean_faculty_id);

if (!$project_id) {
    header("Location: projects.php");
    exit;
}

// --- Fetch current project data ---
$stmt = $conn->prepare("SELECT * FROM projects WHERE id = ?");
$stmt->bind_param("i", $project_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: projects.php");
    exit;
}
$project = $result->fetch_assoc();
$stmt->close();

// --- SECURITY CHECK ---
if (!$is_super_dean && $project['faculty_id'] != $dean_faculty_id) {
    $_SESSION['error_message'] = "Unauthorized: You can only edit projects in your own faculty.";
    header("Location: projects.php");
    exit;
}


// --- Handle Form Update (POST Request) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_project'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $requirements = trim($_POST['requirements']);
    $category_id = (int)$_POST['category_id'];
    $faculty_id = $is_super_dean ? (int)$_POST['faculty_id'] : $project['faculty_id']; // Only super-dean can change faculty
    
    // ... (Add image update logic if needed, more complex) ...
    
    $update_stmt = $conn->prepare("UPDATE projects SET title = ?, description = ?, requirements = ?, category_id = ?, faculty_id = ? WHERE id = ?");
    $update_stmt->bind_param("sssiii", $title, $description, $requirements, $category_id, $faculty_id, $project_id);
    
    if ($update_stmt->execute()) {
        $message = "Project updated successfully.";
        $message_type = 'success';
        // Re-fetch data to show updated info
        $stmt = $conn->prepare("SELECT * FROM projects WHERE id = ?");
        $stmt->bind_param("i", $project_id);
        $stmt->execute();
        $project = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    } else {
        $message = "Error: " . $update_stmt->error;
        $message_type = 'danger';
    }
    $update_stmt->close();
}


// --- Fetch Data for Page Display ---
$categories = [];
$cat_stmt = $conn->prepare("SELECT id, name FROM project_categories WHERE created_by_dean_id = ? ORDER BY name");
$cat_stmt->bind_param("i", $dean_id);
$cat_stmt->execute();
$cat_result = $cat_stmt->get_result();
while ($row = $cat_result->fetch_assoc()) $categories[] = $row;
$cat_stmt->close();

$faculties = [];
if ($is_super_dean) {
    $fac_result = $conn->query("SELECT id, name FROM faculties ORDER BY name");
    while ($row = $fac_result->fetch_assoc()) $faculties[] = $row;
}

// 3. Include Header
$page_title = "Edit Project";
require_once '../includes/header.php';
?>

<h1 class="page-header">Edit Project</h1>

<div class="card" style="max-width: 800px; margin: 0 auto;">
    <div class="card-header">
        Editing: <?php echo htmlspecialchars($project['title']); ?>
    </div>
    <div class="card-content">
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <form action="edit_project.php?id=<?php echo $project_id; ?>" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="update_project" value="1">
            
            <div class="form-group">
                <label for="title">Project Title</label>
                <input type="text" id="title" name="title" class="form-control" 
                       value="<?php echo htmlspecialchars($project['title']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" class="form-control" rows="3"><?php echo htmlspecialchars($project['description']); ?></textarea>
            </div>
            
            <div class="form-group">
                <label for="requirements">Requirements / Scope</label>
                <textarea id="requirements" name="requirements" class="form-control" rows="3"><?php echo htmlspecialchars($project['requirements']); ?></textarea>
            </div>

            <?php if ($is_super_dean): ?>
            <div class="form-group">
                <label for="faculty_id">Faculty</label>
                <select id="faculty_id" name="faculty_id" class="form-control" required>
                    <?php foreach ($faculties as $fac): ?>
                        <option value="<?php echo $fac['id']; ?>" <?php echo ($fac['id'] == $project['faculty_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($fac['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            
            <div class="form-group">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id" class="form-control" required>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo ($cat['id'] == $project['category_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <!-- Note: File re-upload logic is complex and omitted here for simplicity. -->
            
            <button type="submit" class="btn-submit">Update Project</button>
            <a href="projects.php" class="btn-action" style="background-color: #555; color: white; padding: 0.75rem 1rem;">Back to List</a>
        </form>
    </div>
</div>

<?php
// 4. Include Footer
require_once '../includes/footer.php';
$conn->close();
?>
