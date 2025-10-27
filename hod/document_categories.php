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

// --- Handle Add Category Form ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_category'])) {
    $category_name = trim($_POST['category_name']);

    if (empty($category_name)) {
        $message = "Category name is required.";
        $message_type = 'danger';
    } else {
        // Check if category already exists for this HOD
        $check_stmt = $conn->prepare("SELECT id FROM document_categories WHERE name = ? AND hod_id = ?");
         if (!$check_stmt) { die("Prepare failed: (" . $conn->errno . ") " . $conn->error); }
        $check_stmt->bind_param("si", $category_name, $hod_id);
        $check_stmt->execute();
        if($check_stmt->get_result()->num_rows > 0){
            $message = "You already have a category with this name.";
            $message_type = 'danger';
        } else {
            $stmt = $conn->prepare("INSERT INTO document_categories (name, hod_id) VALUES (?, ?)");
            if (!$stmt) { die("Prepare failed: (" . $conn->errno . ") " . $conn->error); }
            $stmt->bind_param("si", $category_name, $hod_id);
            if ($stmt->execute()) {
                $message = "New category created successfully.";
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

// --- Fetch categories for this HOD ---
$categories = [];
$cat_stmt = $conn->prepare("SELECT id, name FROM document_categories WHERE hod_id = ? ORDER BY name");
if (!$cat_stmt) { die("Prepare failed: (" . $conn->errno . ") " . $conn->error); }
$cat_stmt->bind_param("i", $hod_id);
$cat_stmt->execute();
$cat_result = $cat_stmt->get_result();
while ($row = $cat_result->fetch_assoc()) {
    $categories[] = $row;
}
$cat_stmt->close();

// Check for session messages (from delete/edit action)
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
$page_title = "Doc Categories";
require_once '../includes/header.php';
?>

<h1 class="page-header">Manage Document Categories</h1>

<?php if (!empty($message)): ?>
    <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<!-- Two-Column Layout -->
<div class="form-and-table-layout">

    <!-- Add New Category Form -->
    <div class="form-container card">
        <div class="card-header">
            Add New Category
        </div>
        <div class="card-content">
            <form action="document_categories.php" method="POST">
                <input type="hidden" name="add_category" value="1">

                <div class="form-group"> <!-- Corrected class attribute -->
                    <label for="category_name">Category Name</label>
                    <input type="text" id="category_name" name="category_name" class="form-control"
                           placeholder="e.g., Feasibility Report, Simulation Code" required>
                </div>

                <button type="submit" class="btn-submit" style="width: 100%; margin-top: 1rem;">Create Category</button>
            </form>
        </div>
    </div>

    <!-- Existing Categories List -->
    <div class="table-container card">
        <div class="card-header">
            Existing Categories
        </div>
        <div class="card-content">
            <table class="styled-table">
                <thead>
                    <tr>
                        <th>Category Name</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($categories)): ?>
                        <tr><td colspan="2" style="text-align: center;">No categories found. Add one to get started.</td></tr>
                    <?php else: ?>
                        <?php foreach ($categories as $cat): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($cat['name']); ?></td>
                                <td>
                                    <!-- Edit Button Link -->
                                    <a href="edit_category.php?id=<?php echo $cat['id']; ?>"
                                       class="btn-action edit">
                                       <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <!-- Delete Button Link -->
                                    <a href="delete_category.php?id=<?php echo $cat['id']; ?>"
                                       class="btn-action delete"
                                       onclick="return confirm('Are you sure? This cannot be undone if documents are not using it.');">
                                       <i class="fas fa-trash"></i> Delete
                                    </a>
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

