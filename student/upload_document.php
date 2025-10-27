<?php
// 1. Include Auth Check FIRST
require_once '../includes/auth_check.php';
auth_check(['student']); // Only students

// 2. Include DB connection
require_once '../config/db.php';

// ADDED: Check if DB connection was successful
if (!$conn) {
    // Set session message and redirect immediately if connection failed
    $_SESSION['upload_message'] = "Database connection error. Please contact administrator.";
    $_SESSION['upload_message_type'] = 'danger';
    header("Location: dashboard.php#tab-3");
    exit;
}
// ADDED: Enable detailed error reporting for mysqli
// mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); // Temporarily disable strict report to allow testing die()
error_reporting(E_ALL); // Report all PHP errors
ini_set('display_errors', 1); // Display errors directly (for debugging only!)

$student_id = $_SESSION['user_id'];
$message = 'An unexpected error occurred.'; // Default error
$message_type = 'danger';

// Check if it's a POST request and essential data exists
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['project_id'], $_POST['doc_category']) && isset($_FILES['doc_file'])) {

    $project_id = (int)$_POST['project_id'];
    $category_id = (int)$_POST['doc_category'];
    $file_info = $_FILES['doc_file'];
    $submitted_password = $_POST['project_password'] ?? null; // Password for confidential projects

    // --- Basic Input Validation ---
    if ($file_info['error'] != UPLOAD_ERR_OK) {
        $message = "File upload error: ";
        switch ($file_info['error']) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                $message .= "File is too large (Check server limits: upload_max_filesize, post_max_size).";
                break;
            case UPLOAD_ERR_PARTIAL:
                $message .= "File was only partially uploaded.";
                break;
            case UPLOAD_ERR_NO_FILE:
                $message .= "No file was uploaded.";
                break;
            default:
                $message .= "Unknown upload error (Code: {$file_info['error']}).";
                break;
        }
    } elseif (empty($project_id) || empty($category_id)) {
        $message = "Missing project or category information.";
    } else {
        // --- Get Project Type and Password Hash ---
        $proj_stmt = $conn->prepare("SELECT type, project_password, syndicate_id FROM projects WHERE id = ?");
        $project_type = 'Normal'; // Default
        $project_password_hash = null;
        $syndicate_id = null;
        $project_data = null; // For debugging

        if (!$proj_stmt) {
             $message = "Error preparing project details query: " . $conn->error;
        } else {
            $proj_stmt->bind_param("i", $project_id);
            $proj_stmt->execute();
            $proj_result = $proj_stmt->get_result();
            if ($proj_data = $proj_result->fetch_assoc()) {
                $project_type = $proj_data['type'];
                $project_password_hash = $proj_data['project_password'];
                $syndicate_id = $proj_data['syndicate_id']; // Get syndicate_id for security check
            } else {
                 $message = "Error: Project not found (ID: $project_id)."; // More specific
            }
            $proj_stmt->close();
        }

        // --- Security Check & Password Verification (only if project details were fetched successfully) ---
        $security_passed = false; // Flag for security checks
        if (!isset($proj_data) || $proj_data === null){ // Check if project data was actually fetched
            // Message already set if project not found
        } elseif (empty($syndicate_id)) {
             $message = "Error: Could not determine project syndicate assignment.";
        } elseif (!isset($_SESSION['syndicate_id']) || $_SESSION['syndicate_id'] != $syndicate_id) { // Check session variable exists
             $message = "Error: Your session syndicate ID does not match the project's syndicate.";
             // Add more debug info if needed: error_log("Session Syndicate: ".$_SESSION['syndicate_id']." vs Project Syndicate: ".$syndicate_id);
        } elseif ($project_type == 'Confidential') {
            if (empty($submitted_password)) {
                $message = "Error: Password is required for this confidential project.";
            } elseif (empty($project_password_hash)) {
                $message = "Error: Confidential project has no password set. Please inform Dean.";
            } elseif (!password_verify($submitted_password, $project_password_hash)) {
                $message = "Error: Incorrect project password.";
            } else {
                 $security_passed = true; // Passed confidential checks
            }
        } else {
             $security_passed = true; // Passed normal project checks
        }

        // --- Process File Upload if security passed ---
        if ($security_passed) {
             // Path relative to *this* script (student/) for moving the file
            $upload_dir_relative = '../uploads/documents/';
             // Path relative to the *project root* for storing in the DB
            $db_upload_dir = 'uploads/documents/';

            // Check directory existence and writability using the relative path for moving
            $dir_ok = false;
            if (!is_dir($upload_dir_relative)) {
                if (!mkdir($upload_dir_relative, 0777, true)) {
                     $message = "Error: Failed to create upload directory ({$upload_dir_relative}). Check permissions.";
                } else {
                     $dir_ok = true; // Directory created
                }
            } elseif (!is_writable($upload_dir_relative)) {
                 $message = "Error: Upload directory ({$upload_dir_relative}) is not writable. Check permissions.";
            } else {
                 $dir_ok = true; // Directory exists and is writable
            }

            if ($dir_ok) {
                $file_name = basename($file_info['name']); // Use basename for security
                $file_tmp = $file_info['tmp_name'];
                $file_size = $file_info['size'];
                $file_ext_parts = explode('.', $file_name);
                $file_ext = strtolower(end($file_ext_parts));

                $allowed_extensions = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'zip', 'rar', 'txt', 'jpg', 'jpeg', 'png'];
                $max_file_size = 10 * 1024 * 1024; // 10 MB

                if (!in_array($file_ext, $allowed_extensions)) {
                    $message = "Error: Invalid file type. Allowed: " . implode(', ', $allowed_extensions);
                } elseif ($file_size > $max_file_size) {
                    $message = "Error: File size exceeds the 10MB limit.";
                } else {
                    $unique_filename = uniqid('doc_', true) . '.' . $file_ext;
                    $target_file = $upload_dir_relative . $unique_filename; // Path for moving
                    $db_path = $db_upload_dir . $unique_filename; // Path for storing in DB

                    if (move_uploaded_file($file_tmp, $target_file)) {
                        // File moved successfully, save info to database
                        $insert_stmt = $conn->prepare("INSERT INTO project_documents (project_id, student_id, category_id, file_name, file_path, status)
                                                       VALUES (?, ?, ?, ?, ?, 'Pending')");
                        if (!$insert_stmt) {
                             $message = "Database error preparing insert statement: " . $conn->error;
                             unlink($target_file); // Clean up uploaded file
                        } else {
                            // Use the ORIGINAL filename for display, but the ROOT RELATIVE path for storage
                            $insert_stmt->bind_param("iiiss", $project_id, $student_id, $category_id, $file_name, $db_path);
                            if ($insert_stmt->execute()) {
                                $message = "Document uploaded successfully and submitted for approval!";
                                $message_type = 'success';
                            } else {
                                $message = "Database error saving document info: " . $insert_stmt->error;
                                unlink($target_file); // Clean up uploaded file
                            }
                            $insert_stmt->close();
                        }
                    } else {
                        $message = "Error moving uploaded file to destination. Check permissions on {$upload_dir_relative}. PHP Error: " . error_get_last()['message']; // Add PHP error detail
                    }
                }
            } // end if($dir_ok)
        } // end if($security_passed)

        // If any error occurred during the checks above, ensure message_type is danger
        if ($message_type != 'success' && !empty($message)) {
            $message_type = 'danger';
        }

    } // end basic validation else
} else {
    // Improve initial error message
    if ($_SERVER["REQUEST_METHOD"] != "POST") {
        $message = "Invalid request method.";
    } elseif (!isset($_FILES['doc_file'])) {
         $message = "No file data received. Check form `enctype` and server limits (post_max_size).";
    } else {
         $message = "Invalid request or missing form data (project_id or doc_category likely missing)."; // More specific
    }
}

// Turn off detailed error display before redirecting
error_reporting(0);
ini_set('display_errors', 0);
$conn->close();

// --- Redirect back to dashboard with message ---
$_SESSION['upload_message'] = $message;
$_SESSION['upload_message_type'] = $message_type;
header("Location: dashboard.php#tab-3"); // Redirect back to the upload tab
exit;
?>

