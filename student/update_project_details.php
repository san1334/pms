<?php
// 1. Include Auth Check FIRST
require_once '../includes/auth_check.php';
auth_check(['student']); // Only students

// 2. Include DB connection
require_once '../config/db.php';

$student_id = $_SESSION['user_id'];
$syndicate_id = $_SESSION['syndicate_id'];
$message = '';
$message_type = 'danger'; // Default to error

// Check if it's a POST request and form data exists
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['project_id'], $_POST['requirements'])) {
    
    $project_id = (int)$_POST['project_id'];
    $requirements = trim($_POST['requirements']);
    $new_image_path = null; // Will store the path if upload is successful

    // --- Security Check: Verify student belongs to this project's syndicate ---
    $stmt = $conn->prepare("SELECT id, syndicate_id, image_path FROM projects WHERE id = ?");
    $stmt->bind_param("i", $project_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $project = $result->fetch_assoc();
        
        // Check if student's syndicate matches the project's syndicate
        if ($project['syndicate_id'] != $syndicate_id) {
            $message = "Error: You are not authorized to update this project.";
        } else {
            // --- Authorization successful, proceed with update ---
            $old_image_path = $project['image_path'];
            $new_image_path = $old_image_path; // Default to old path unless new one is uploaded

            // --- Handle Image Upload ---
            if (isset($_FILES['project_image']) && $_FILES['project_image']['error'] == UPLOAD_ERR_OK) {
                
                $upload_dir = '../uploads/images/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true); // Create directory if it doesn't exist
                }
                
                $file_info = $_FILES['project_image'];
                $file_name = $file_info['name'];
                $file_tmp = $file_info['tmp_name'];
                $file_size = $file_info['size'];
                $file_ext_parts = explode('.', $file_name);
                $file_ext = strtolower(end($file_ext_parts));
                
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
                $max_file_size = 10 * 1024 * 1024; // 10 MB

                if (!in_array($file_ext, $allowed_extensions)) {
                    $message = "Error: Invalid image file type. Only JPG, JPEG, PNG, GIF allowed.";
                } elseif ($file_size > $max_file_size) {
                    $message = "Error: Image file size exceeds the 10MB limit.";
                } else {
                    // Generate unique filename
                    $unique_filename = uniqid('proj_img_', true) . '.' . $file_ext;
                    $target_file = $upload_dir . $unique_filename;

                    if (move_uploaded_file($file_tmp, $target_file)) {
                        // Upload successful, set the new path
                        $new_image_path = $target_file; 
                        
                        // Delete old image if it exists and is different
                        if ($old_image_path && $old_image_path != $new_image_path && file_exists($old_image_path)) {
                            unlink($old_image_path);
                        }
                    } else {
                        $message = "Error moving uploaded image file.";
                    }
                }
            } elseif (isset($_FILES['project_image']) && $_FILES['project_image']['error'] != UPLOAD_ERR_NO_FILE) {
                // Handle other upload errors if needed
                $message = "An error occurred during image upload (Error code: " . $_FILES['project_image']['error'] . ").";
            }
            // If no new file uploaded or error occurred, $new_image_path remains the old path or null


            // --- Update Database (only if no upload error occurred) ---
            if (empty($message)) {
                $update_stmt = $conn->prepare("UPDATE projects SET requirements = ?, image_path = ? WHERE id = ? AND syndicate_id = ?");
                $update_stmt->bind_param("ssii", $requirements, $new_image_path, $project_id, $syndicate_id);
                
                if ($update_stmt->execute()) {
                    $message = "Project details updated successfully!";
                    $message_type = 'success';
                } else {
                    $message = "Error updating project details in database: " . $update_stmt->error;
                }
                $update_stmt->close();
            }
        }
    } else {
        $message = "Error: Project not found.";
    }
    $stmt->close();

} else {
    // Redirect if accessed directly or form data missing
    $message = "Invalid request.";
}

$conn->close();

// --- Redirect back to dashboard with message ---
$_SESSION['upload_message'] = $message;
$_SESSION['upload_message_type'] = $message_type;
header("Location: dashboard.php");
exit;
?>
