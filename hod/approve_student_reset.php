<?php
// 1. Include Auth Check FIRST
require_once '../includes/auth_check.php';
auth_check(['hod']);

// 2. Include DB connection
require_once '../config/db.php';

$reset_id = $_GET['id'] ?? null;
$hod_id = $_SESSION['user_id'];
$hod_dept_id = $_SESSION['department_id'];

if ($reset_id) {
    // Security Check: Ensure this reset request is for a student in this HOD's dept
    $check_stmt = $conn->prepare("SELECT pr.id, pr.user_id 
                                  FROM password_resets pr
                                  JOIN users u ON pr.user_id = u.id
                                  WHERE pr.id = ? AND pr.status = 'Pending' AND u.department_id = ?");
    $check_stmt->bind_param("ii", $reset_id, $hod_dept_id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows == 1) {
        $request = $result->fetch_assoc();
        $student_id = $request['user_id'];
        
        // 1. Reset the student's password to '123456'
        $default_password = '123456';
        $hashed_password = password_hash($default_password, PASSWORD_DEFAULT);
        
        $update_pass_stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $update_pass_stmt->bind_param("si", $hashed_password, $student_id);
        $update_pass_stmt->execute();
        $update_pass_stmt->close();
        
        // 2. Mark the request as 'Approved'
        $update_req_stmt = $conn->prepare("UPDATE password_resets SET status = 'Approved', approved_by_id = ? WHERE id = ?");
        $update_req_stmt->bind_param("ii", $hod_id, $reset_id);
        $update_req_stmt->execute();
        $update_req_stmt->close();
        
        $_SESSION['success_message'] = "Student password has been reset to '123456'.";
        
    } else {
        $_SESSION['error_message'] = "Error: Request not found or you are not authorized.";
    }
    $check_stmt->close();
}

$conn->close();
header("Location: dashboard.php");
exit;
?>
