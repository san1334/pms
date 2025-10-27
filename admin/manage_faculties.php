<?php
// 1. Include Auth Check FIRST
require_once '../includes/auth_check.php';
auth_check(['admin']); // Only 'admin' can access this page

// 2. Include DB connection
require_once '../config/db.php';

$message = '';
$message_type = '';

// --- Handle Add Faculty Form (POST Request) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_faculty'])) {
    $faculty_name = trim($_POST['faculty_name']);

    if (empty($faculty_name)) {
        $message = "Faculty name is required.";
        $message_type = 'danger';
    } else {
        // Check if faculty already exists
        $check_stmt = $conn->prepare("SELECT id FROM faculties WHERE name = ?");
        $check_stmt->bind_param("s", $faculty_name);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {
            $message = "A faculty with this name already exists.";
            $message_type = 'danger';
        } else {
            // Insert new faculty
            $stmt = $conn->prepare("INSERT INTO faculties (name) VALUES (?)");
            $stmt->bind_param("s", $faculty_name);

            if ($stmt->execute()) {
                $message = "New faculty added successfully.";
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

// --- Fetch all faculties for the list ---
$faculties = [];
$sql = "SELECT f.id, f.name, COUNT(d.id) AS dept_count, COUNT(u.id) AS dean_count
        FROM faculties f
        LEFT JOIN departments d ON f.id = d.faculty_id
        LEFT JOIN users u ON f.id = u.faculty_id AND u.role = 'dean'
        GROUP BY f.id, f.name
        ORDER BY f.name";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $faculties[] = $row;
    }
}

// 3. Include Header
$page_title = "Manage Faculties"; // Set the page title
require_once '../includes/header.php';
?>

<h1 class="page-header">Manage Faculties</h1>

<?php if (!empty($message)): ?>
    <div classs="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<!-- Two-Column Layout -->
<div class="form-and-table-layout">

    <!-- Add New Faculty Form Card -->
    <div class="form-container card">
        <div class="card-header">
            Add New Faculty
        </div>
        <div class="card-content">
            <form action="manage_faculties.php" method="POST">
                <input type="hidden" name="add_faculty" value="1">
                <div class="form-group">
                    <label for="faculty_name">Faculty Name</label>
                    <input type="text" id="faculty_name" name="faculty_name" class="form-control" required>
                </div>
                <button type="submit" class="btn-submit" style="width: 100%;">Add Faculty</button>
            </form>
        </div>
    </div>

    <!-- Existing Faculties List Card -->
    <div class="table-container card">
        <div class="card-header">
            Existing Faculties
        </div>
        <div class="card-content">
            <table class="styled-table">
                <thead>
                    <tr>
                        <th>Faculty Name</th>
                        <th>Assigned Dean(s)</th>
                        <th>Departments</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($faculties)): ?>
                        <tr>
                            <td colspan="4" style="text-align: center;">No faculties found. Add one to get started.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($faculties as $faculty): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($faculty['name']); ?></td>
                                <td><?php echo $faculty['dean_count']; ?></td>
                                <td><?php echo $faculty['dept_count']; ?></td>
                                <td>
                                    <a href="edit_faculty.php?id=<?php echo $faculty['id']; ?>" class="btn-action edit">Edit</a>
                                    <a href="delete_faculty.php?id=<?php echo $faculty['id']; ?>" class="btn-action delete" 
                                       onclick="return confirm('Are you sure you want to delete this faculty? This action cannot be undone.');">Delete</a>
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
