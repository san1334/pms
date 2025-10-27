<?php
// 1. Include Auth Check FIRST
require_once '../includes/auth_check.php';
auth_check(['hod']);

// 2. Include DB connection
require_once '../config/db.php';

$message = '';
$message_type = '';
$category_id = $_GET['id'] ?? null;
$hod_id = $_SESSION['user_id'];
$category_name = '';

if (!$category_id) {
    header("Location: document_categories.php");
    exit;
}

// --- Fetch current category data & Security Check ---
$stmt = $conn->prepare("SELECT name FROM document_categories WHERE id = ? AND hod_id = ?");
if (!$stmt) { die("Prepare failed: (" . $conn->errno . ") " . $conn->error); } // Error handling
$stmt->bind_param("ii", $category_id, $hod_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows == 1) {
    $category = $result->fetch_assoc();
    $category_name = $category['name'];
} else {
    // Category not found or doesn't belong to this HOD
    $_SESSION['error_message'] = "Category not found or you are not authorized to edit it.";
    header("Location: document_categories.php");
    exit;
}
$stmt->close();


// --- Handle Form Update (POST Request) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_category'])) {
    $new_category_name = trim($_POST['category_name']);

    if (empty($new_category_name)) {
        $message = "Category name cannot be empty.";
        $message_type = 'danger';
    } else {
        // Optional: Check if the new name already exists for this HOD
        $check_stmt = $conn->prepare("SELECT id FROM document_categories WHERE name = ? AND hod_id = ? AND id != ?");
        if (!$check_stmt) { die("Prepare failed: (" . $conn->errno . ") " . $conn->error); }
        $check_stmt->bind_param("sii", $new_category_name, $hod_id, $category_id);
        $check_stmt->execute();
        if($check_stmt->get_result()->num_rows > 0) {
             $message = "Another category with this name already exists.";
             $message_type = 'danger';
        } else {
            // Update Category Name
            $update_stmt = $conn->prepare("UPDATE document_categories SET name = ? WHERE id = ? AND hod_id = ?");
             if (!$update_stmt) { die("Prepare failed: (" . $conn->errno . ") " . $conn->error); }
            $update_stmt->bind_param("sii", $new_category_name, $category_id, $hod_id);

            if ($update_stmt->execute()) {
                $message = "Category updated successfully.";
                $message_type = 'success';
                $category_name = $new_category_name; // Update name displayed on the page
            } else {
                $message = "Error updating category: " . $update_stmt->error;
                $message_type = 'danger';
            }
            $update_stmt->close();
        }
        $check_stmt->close();
    }
}


// 3. Include Header
$page_title = "Edit Doc Category";
require_once '../includes/header.php';
?>

<h1 class="page-header">Edit Document Category</h1>

<div class="card" style="max-width: 600px; margin: 0 auto;">
    <div class="card-header">
        Editing Category
    </div>
    <div class="card-content">
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <form action="edit_category.php?id=<?php echo $category_id; ?>" method="POST">
            <input type="hidden" name="update_category" value="1">

            <div class="form-group">
                <label for="category_name">Category Name</label>
                <input type="text" id="category_name" name="category_name" class="form-control"
                       value="<?php echo htmlspecialchars($category_name); ?>" required>
            </div>

            <button type="submit" class="btn-submit">Update Category</button>
            <a href="document_categories.php" class="btn-action" style="background-color: #555; color: white; padding: 0.75rem 1rem; margin-left: 0.5rem;">Cancel</a>
        </form>
    </div>
</div>

<?php
// 4. Include Footer
require_once '../includes/footer.php';
$conn->close();
?>
