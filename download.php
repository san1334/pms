<?php
// 1. Include Auth Check FIRST
// Allow any logged-in user initially, specific checks happen later
require_once 'includes/auth_check.php';
auth_check(['admin', 'dean', 'hod', 'student']);

// 2. Include DB connection
require_once 'config/db.php';

// ADDED: Enable detailed error reporting for mysqli & PHP for debugging downloads
error_reporting(E_ALL);
ini_set('display_errors', 1); // Turn off in production


// --- Get Request Parameters ---
$type = $_GET['type'] ?? $_POST['type'] ?? null; // 'document' or 'presentation'
$id = $_GET['id'] ?? $_POST['id'] ?? null;
$submitted_password = $_POST['password'] ?? null; // Only present for POST requests (confidential downloads)

if (empty($type) || empty($id) || !ctype_digit((string)$id)) {
    die("Invalid request parameters.");
}
$id = (int)$id;

// --- User Information ---
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];
// ... (other session variables if needed for more complex permissions)


// --- Fetch File Details based on Type ---
$file_path_from_db = null; // Path stored in DB (e.g., 'uploads/documents/...')
$file_name = null;
$project_type = 'Normal'; // Default
$project_password_hash = null;
$project_id_for_check = null;

try {
    if ($type === 'document') {
        // Ensure project_id is selected
        $stmt = $conn->prepare("SELECT pd.file_path, pd.file_name, pd.project_id, p.type, p.project_password
                                FROM project_documents pd
                                LEFT JOIN projects p ON pd.project_id = p.id
                                WHERE pd.id = ? AND pd.status = 'Approved'");
        if (!$stmt) throw new Exception("Prepare failed (document): " . $conn->error);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $file_path_from_db = $row['file_path']; // Should be like 'uploads/documents/...'
            $file_name = $row['file_name'];
            $project_type = $row['type'] ?? 'Normal';
            $project_password_hash = $row['project_password'];
            $project_id_for_check = $row['project_id'];
        }
        $stmt->close();

    } elseif ($type === 'presentation') {
        // Ensure project details are selected correctly
        $stmt = $conn->prepare("SELECT pa.file_path, pa.file_name, pa.syndicate_id, p.id AS project_id, p.type, p.project_password
                                FROM presentation_allotments pa
                                LEFT JOIN syndicates s ON pa.syndicate_id = s.id
                                LEFT JOIN projects p ON s.id = p.syndicate_id
                                WHERE pa.id = ? AND pa.status = 'Approved'");
         if (!$stmt) throw new Exception("Prepare failed (presentation): " . $conn->error);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $file_path_from_db = $row['file_path']; // Should be like 'uploads/presentations/...'
            $file_name = $row['file_name'];
            $project_type = $row['type'] ?? 'Normal';
            $project_password_hash = $row['project_password'];
            $project_id_for_check = $row['project_id'];
        }
        $stmt->close();

    } else {
        die("Invalid file type requested.");
    }

    // --- File Record Found Check ---
    if (empty($file_path_from_db) || empty($file_name)) {
        die("Error: File record not found in database or it's not approved.");
    }

    // --- Physical File Existence Check ---
    // IMPORTANT: Construct the FULL path for file system functions
    // __DIR__ gives the directory of the current script (mceme_portal/)
    // Ensure $file_path_from_db starts correctly (e.g., 'uploads/...')
    $full_file_path = rtrim(__DIR__, '/\\') . DIRECTORY_SEPARATOR . ltrim($file_path_from_db, '/\\');
    // Clean up path (e.g., replace / with DIRECTORY_SEPARATOR if needed, handle double slashes)
    $full_file_path = realpath($full_file_path); // Resolves '.' '..' and redundant separators

    if ($full_file_path === false || !file_exists($full_file_path) || !is_readable($full_file_path)) {
         error_log("Download Error: File not found or not readable. DB path: '{$file_path_from_db}', Calculated full path: '" . rtrim(__DIR__, '/\\') . DIRECTORY_SEPARATOR . ltrim($file_path_from_db, '/\\') . "', Realpath result: " . ($full_file_path ?: 'false')); // Log server-side
        die("Error: File not found on the server or is not readable. Please contact administrator.");
    }


    // --- Permission Check (Basic - can be expanded) ---
    // For now: Any logged-in user can attempt download, password check handles confidential.


    // --- Password Check for Confidential Projects ---
    if ($project_type === 'Confidential') {
        if (!empty($project_password_hash)) {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($submitted_password)) {
                 die("Error: Password required via POST for this confidential file.");
            }
            if (!password_verify($submitted_password, $project_password_hash)) {
                 // Provide feedback without dying immediately for modal
                 echo "<script>
                        alert('Incorrect password.');
                        window.history.back(); // Go back to allow retry
                       </script>";
                 exit;
                 // For AJAX modal: return json_encode(['success' => false, 'message' => 'Incorrect password.']); exit;
            }
        } else {
             error_log("SECURITY: Attempt to download confidential project ID {$project_id_for_check} with no password hash set in DB.");
             die("Error: Configuration problem. This confidential project has no password set. Please contact the Dean or Administrator.");
        }
    }

    // --- If all checks pass, proceed to download ---

    // Prevent caching issues, especially with IE
    header('Expires: 0');
    header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
    header('Pragma: public');
    // Set content type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $full_file_path);
    finfo_close($finfo);
    header('Content-Type: ' . ($mime_type ?: 'application/octet-stream')); // Use detected mime type or fallback
    // Force download dialog
    header('Content-Disposition: attachment; filename="' . basename($file_name) . '"'); // Use original filename
    // Set content length
    header('Content-Length: ' . filesize($full_file_path));
    // Required for some browsers, especially for larger files or SSL
    // header('Content-Transfer-Encoding: binary');
    // header('Accept-Ranges: bytes'); // Optional

    // IMPORTANT: Clear output buffer BEFORE sending file content
    if (ob_get_level()) {
      ob_end_clean();
    }

    // Read the file and output its contents in chunks (safer for large files)
    $file = @fopen($full_file_path, 'rb');
    if ($file) {
        while (!feof($file)) {
            print(@fread($file, 1024 * 8)); // Output 8KB chunks
            flush(); // Flush buffer to browser
            // Optional: check connection status if needed
            // if (connection_status() != 0) {
            //     @fclose($file);
            //     die();
            // }
        }
        @fclose($file);
    } else {
         error_log("Failed to open file for reading: " . $full_file_path);
         // Don't die here if headers already sent, but log the error
    }


    $conn->close();
    exit; // Stop script execution after attempting download

} catch (mysqli_sql_exception $db_exception) {
    error_log("Download DB Error: " . $db_exception->getMessage());
    die("A database error occurred. Please try again later.");
} catch (Exception $e) {
    error_log("Download General Error: " . $e->getMessage()); // Log detailed error server-side
    die("An error occurred while processing your request. Please try again later."); // Generic error for user
}

// Close connection if script failed before try-catch or after catch
if (isset($conn) && $conn instanceof mysqli && $conn->thread_id) {
    $conn->close();
}
?>

