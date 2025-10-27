<?php
// 1. Include Auth Check FIRST
require_once '../includes/auth_check.php';
auth_check(['dean']);

// 2. Include DB connection
require_once '../config/db.php';

$message = '';
$message_type = '';
$dean_id = $_SESSION['user_id'];
$dean_faculty_id = $_SESSION['faculty_id'];
$is_super_dean = is_null($dean_faculty_id);

// --- Handle Add Category Form ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_category'])) {
    $category_name = trim($_POST['category_name']);
    if (!empty($category_name)) {
        // Check if category already exists for this dean
        $check_stmt = $conn->prepare("SELECT id FROM project_categories WHERE name = ? AND created_by_dean_id = ?");
        $check_stmt->bind_param("si", $category_name, $dean_id);
        $check_stmt->execute();
        if ($check_stmt->get_result()->num_rows > 0) {
            $message = "You have already added a category with this name.";
            $message_type = 'danger';
        } else {
            $stmt = $conn->prepare("INSERT INTO project_categories (name, created_by_dean_id) VALUES (?, ?)");
            $stmt->bind_param("si", $category_name, $dean_id);
            if ($stmt->execute()) {
                $message = "New category added!";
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

// --- Handle Add Project Form ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_project'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $requirements = trim($_POST['requirements']);
    $category_id = (int)$_POST['category_id'];
    $project_type = $_POST['project_type']; // 'Normal' or 'Confidential'
    $project_password = NULL;

    // Determine faculty_id
    $project_faculty_id = $dean_faculty_id;
    if ($is_super_dean) {
        // Super-dean must select a faculty
        if (empty($_POST['faculty_id'])) {
             $message = "Super-Deans must assign a faculty to the project.";
             $message_type = 'danger';
        } else {
            $project_faculty_id = (int)$_POST['faculty_id'];
        }
    }

    if (empty($title) || empty($category_id)) {
        $message = "Project Title and Category are required.";
        $message_type = 'danger';
    }

    // Handle password if Confidential
    if ($project_type == 'Confidential') {
        if (empty($_POST['project_password'])) {
            $message = "A password is required for 'Confidential' projects.";
            $message_type = 'danger';
        } else {
            $project_password = password_hash($_POST['project_password'], PASSWORD_DEFAULT);
        }
    }

    // Insert project if no errors
    if (empty($message)) {
        $stmt = $conn->prepare("INSERT INTO projects (title, description, requirements, category_id, faculty_id, created_by_dean_id, status, type, project_password)
                               VALUES (?, ?, ?, ?, ?, ?, 'New', ?, ?)");
        $stmt->bind_param("sssiiiss", $title, $description, $requirements, $category_id, $project_faculty_id, $dean_id, $project_type, $project_password);

        if ($stmt->execute()) {
            $message = "New project added successfully! You can now allot it to a department.";
            $message_type = 'success';
        } else {
            $message = "Error: " . $stmt->error;
            $message_type = 'danger';
        }
        $stmt->close();
    }
}


// --- Fetch Data for Page Display ---

// Fetch categories created by this Dean
$categories = [];
$cat_stmt = $conn->prepare("SELECT id, name FROM project_categories WHERE created_by_dean_id = ? ORDER BY name");
$cat_stmt->bind_param("i", $dean_id);
$cat_stmt->execute();
$cat_result = $cat_stmt->get_result();
while ($row = $cat_result->fetch_assoc()) $categories[] = $row;
$cat_stmt->close();

// Fetch faculties (for Super-Dean's dropdown)
$faculties = [];
if ($is_super_dean) {
    $fac_result = $conn->query("SELECT id, name FROM faculties ORDER BY name");
    while ($row = $fac_result->fetch_assoc()) $faculties[] = $row;
}

// Fetch existing projects
$projects = [];
$proj_sql = "SELECT p.*, c.name AS category_name, f.name AS faculty_name, d.name AS department_name
             FROM projects p
             LEFT JOIN project_categories c ON p.category_id = c.id
             LEFT JOIN faculties f ON p.faculty_id = f.id
             LEFT JOIN departments d ON p.department_id = d.id";
if (!$is_super_dean) {
    $proj_sql .= " WHERE p.faculty_id = ?";
}
$proj_sql .= " ORDER BY p.id DESC";

$proj_stmt = $conn->prepare($proj_sql);
if (!$is_super_dean) {
    $proj_stmt->bind_param("i", $dean_faculty_id);
}
$proj_stmt->execute();
$proj_result = $proj_stmt->get_result();
while ($row = $proj_result->fetch_assoc()) $projects[] = $row;
$proj_stmt->close();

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
$page_title = "Manage Projects";
require_once '../includes/header.php';
?>

<h1 class="page-header">Manage Projects</h1>

<?php if (!empty($message)): ?>
    <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<!-- Two-Column Layout -->
<div class="form-and-table-layout">

    <!-- Column 1: Forms -->
    <div class="form-container">
        <!-- Add Category Card -->
        <div class="card">
            <div class="card-header">Add Project Category</div>
            <div class="card-content">
                <form action="projects.php" method="POST">
                    <input type="hidden" name="add_category" value="1">
                    <div class="form-group">
                        <label for="category_name">Category Name (e.g., "AI", "Cyber", "Dynamics")</label>
                        <input type="text" id="category_name" name="category_name" class="form-control" required>
                    </div>
                    <button type="submit" class="btn-submit">Add Category</button>
                </form>
            </div>
        </div>

        <!-- Add Project Card -->
        <div class="card" style="margin-top: 2rem;">
            <div class="card-header">Add New Project</div>
            <div class="card-content">
                <form action="projects.php" method="POST">
                    <input type="hidden" name="add_project" value="1">

                    <div class="form-group">
                        <label for="title">Project Title</label>
                        <input type="text" id="title" name="title" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" class="form-control" rows="3"></textarea>
                    </div>

                    <div class="form-group">
                        <label for="requirements">Requirements / Scope</label>
                        <textarea id="requirements" name="requirements" class="form-control" rows="3"></textarea>
                    </div>

                    <?php if ($is_super_dean): ?>
                    <div class="form-group">
                        <label for="faculty_id">Assign to Faculty</label>
                        <select id="faculty_id" name="faculty_id" class="form-control" required>
                            <option value="">-- Select Faculty --</option>
                            <?php foreach ($faculties as $fac): ?>
                                <option value="<?php echo $fac['id']; ?>"><?php echo htmlspecialchars($fac['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="category_id">Category (managed by you)</label>
                        <select id="category_id" name="category_id" class="form-control" required>
                            <option value="">-- Select Category --</option>
                            <?php if (empty($categories)): ?>
                                <option value="" disabled>Please add a category first</option>
                            <?php else: ?>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <!-- NEW: Project Type -->
                    <div class="form-group">
                        <label>Project Type</label>
                        <div style="display: flex; gap: 1rem; margin-top: 0.5rem;">
                            <label>
                                <input type="radio" name="project_type" value="Normal" checked
                                       onclick="document.getElementById('password-field').style.display='none'"> Normal
                            </label>
                            <label>
                                <input type="radio" name="project_type" value="Confidential"
                                       onclick="document.getElementById('password-field').style.display='block'"> Confidential
                            </label>
                        </div>
                    </div>

                    <!-- NEW: Project Password (Hidden by default) -->
                    <div class="form-group" id="password-field" style="display: none;">
                        <label for="project_password">Project Password</label>
                        <input type="password" id="project_password" name="project_password" class="form-control">
                        <p style="font-size: 0.9rem; color: var(--text-secondary); margin-top: 0.5rem;">
                            Set one password for this project. Students will be required to enter this.
                        </p>
                    </div>

                    <button type="submit" class="btn-submit" style="width: 100%;">Add Project</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Column 2: Projects List -->
    <div class="table-container card">
        <div class="card-header">
            Existing Projects
        </div>
        <div class="card-content">
            <table class="styled-table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Category</th>
                        <?php if ($is_super_dean) echo "<th>Faculty</th>"; ?>
                        <th>Type</th> <!-- ADDED TYPE Header -->
                        <th>Status</th>
                        <th>Allotted To</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($projects)): ?>
                        <tr><td colspan="<?php echo $is_super_dean ? '7' : '6'; ?>" style="text-align: center;">No projects found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($projects as $proj): ?>
                            <tr>
                                <td style="font-weight: 500; color: var(--text-primary);"><?php echo htmlspecialchars($proj['title']); ?></td>
                                <td><?php echo htmlspecialchars($proj['category_name'] ?? 'N/A'); ?></td>
                                <?php if ($is_super_dean) echo "<td>" . htmlspecialchars($proj['faculty_name'] ?? 'N/A') . "</td>"; ?>
                                <!-- ADDED TYPE Data Cell -->
                                <td>
                                    <?php if ($proj['type'] == 'Confidential'): ?>
                                        <span class="status-badge status-allotted-dept" style="font-size: 0.8rem; padding: 2px 5px;">
                                            <i class="fas fa-lock"></i> Confidential
                                        </span>
                                    <?php else: ?>
                                        <span class="status-badge status-new" style="font-size: 0.8rem; padding: 2px 5px;">
                                            Normal
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $proj['status'])); // Handle multi-word statuses ?>">
                                        <?php echo htmlspecialchars($proj['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($proj['department_name'] ?? 'N/A'); ?></td>
                                <td>
                                    <a href="edit_project.php?id=<?php echo $proj['id']; ?>" class="btn-action edit">Edit</a>
                                    <?php if ($proj['status'] == 'New'): // Only allow delete if 'New' ?>
                                        <a href="delete_project.php?id=<?php echo $proj['id']; ?>" class="btn-action delete"
                                           onclick="return confirm('Are you sure you want to delete this project?');">Delete</a>
                                    <?php endif; ?>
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

