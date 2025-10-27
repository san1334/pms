<?php
// 1. Include Auth Check FIRST
require_once '../includes/auth_check.php';
auth_check(['student']); // Only students

// 2. Include DB connection
require_once '../config/db.php';
// error_reporting(E_ALL); ini_set('display_errors', 1); // Uncomment for debugging

$student_id = $_SESSION['user_id'];
$syndicate_id = $_SESSION['syndicate_id'] ?? null;
$message = 'An unexpected error occurred.'; // Default error
$message_type = 'danger';

// Check if it's a POST request and essential data exists
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['allotment_id']) && isset($_FILES['pres_file'])) {
    
    $allotment_id = (int)$_POST['allotment_id'];
    $file_info = $_FILES['pres_file'];
    $submitted_password = $_POST['project_password'] ?? null;
    $project = null;

    // --- Get Project Type and Password Hash (via syndicate) ---
    if (!empty($syndicate_id)) {
        $proj_stmt = $conn->prepare("SELECT type, project_password FROM projects WHERE syndicate_id = ?");
        if ($proj_stmt) {
            $proj_stmt->bind_param("i", $syndicate_id);
            $proj_stmt->execute();
            $proj_result = $proj_stmt->get_result();
            if ($proj_data = $proj_result->fetch_assoc()) {
                $project = $proj_data;
            }
            $proj_stmt->close();
        }
    }

    // --- Security Check & Password Verification ---
    $security_passed = false;
    if (empty($project)) {
         $message = "Error: You must be assigned to a project to upload presentations.";
    } elseif ($project['type'] == 'Confidential') {
        if (empty($submitted_password)) {
            $message = "Error: Password is required for this confidential project.";
        } elseif (empty($project['project_password'])) {
            $message = "Error: Confidential project has no password set. Please inform Dean.";
        } elseif (!password_verify($submitted_password, $project['project_password'])) {
            $message = "Error: Incorrect project password.";
        } else {
             $security_passed = true; // Passed confidential checks
        }
    } else {
         $security_passed = true; // Passed normal project checks
    }

    // --- Security Check 2: Verify allotment belongs to student's syndicate ---
    if ($security_passed) {
        $check_stmt = $conn->prepare("SELECT id FROM presentation_allotments WHERE id = ? AND syndicate_id = ? AND status = 'Pending'");
        if ($check_stmt) {
            $check_stmt->bind_param("ii", $allotment_id, $syndicate_id);
            $check_stmt->execute();
            if ($check_stmt->get_result()->num_rows == 0) {
                $security_passed = false;
                $message = "Error: Presentation allotment not found, already submitted, or not assigned to your syndicate.";
            }
            $check_stmt->close();
        } else {
             $security_passed = false;
             $message = "Database check error.";
        }
    }


    // --- Process File Upload if security passed ---
    if ($security_passed && $file_info['error'] == UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/presentations/';
        $db_upload_dir = 'uploads/presentations/'; // Path for DB

        if (!is_dir($upload_dir)) {
            if (!mkdir($upload_dir, 0777, true)) {
                 $message = "Error: Failed to create upload directory ({$upload_dir}). Check permissions.";
                 $security_passed = false;
            }
        }
        
        if ($security_passed) {
            $file_name = basename($file_info['name']);
            $file_tmp = $file_info['tmp_name'];
            $file_size = $file_info['size'];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            
            $allowed_extensions = ['pdf', 'ppt', 'pptx'];
            $max_file_size = 10 * 1024 * 1024; // 10 MB

            if (!in_array($file_ext, $allowed_extensions)) {
                $message = "Error: Invalid file type. Allowed: ppt, pptx, pdf.";
            } elseif ($file_size > $max_file_size) {
                $message = "Error: File size exceeds the 10MB limit.";
            } else {
                $unique_filename = uniqid('pres_', true) . '.' . $file_ext;
                $target_file = $upload_dir . $unique_filename;
                $db_path = $db_upload_dir . $unique_filename;

                if (move_uploaded_file($file_tmp, $target_file)) {
                    // File moved, update database
                    $update_stmt = $conn->prepare("UPDATE presentation_allotments 
                                                   SET file_name = ?, file_path = ?, upload_date = NOW(), status = 'Pending'
                                                   WHERE id = ? AND syndicate_id = ?");
                    if ($update_stmt) {
                        $update_stmt->bind_param("ssii", $file_name, $db_path, $allotment_id, $syndicate_id);
                        if ($update_stmt->execute()) {
                            $message = "Presentation uploaded successfully and submitted for approval!";
                            $message_type = 'success';
                        } else {
                            $message = "Database error saving presentation info: " . $update_stmt->error;
                            unlink($target_file); 
                        }
                        $update_stmt->close();
                    }
                } else {
                    $message = "Error moving uploaded file. Check server permissions.";
                }
            }
        }
    } elseif ($security_passed && $file_info['error'] != UPLOAD_ERR_OK) {
         $message = "File upload error (Code: {$file_info['error']}).";
    }

    // If any error occurred, ensure message_type is danger
    if ($message_type != 'success') {
        $message_type = 'danger';
    }

} else {
    $message = "Invalid request or missing data.";
}

$conn->close();

// --- Redirect back to dashboard with message ---
$_SESSION['upload_message'] = $message;
$_SESSION['upload_message_type'] = $message_type;
header("Location: dashboard.php#tab-2"); // Redirect back to the presentation tab
exit;
?>

