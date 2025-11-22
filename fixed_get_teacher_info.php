<?php
/**
 * Teacher Settings API Fix
 * Aligns teacher settings with teacher_info table structure
 */

session_start();
include("../assets/config.php");

header('Content-Type: application/json');

try {
    // Check if user is logged in as teacher
    if (!isset($_SESSION['uid']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'teacher') {
        throw new Exception('Teacher not logged in');
    }
    
    $teacherId = $_SESSION['teacher_id'] ?? $_SESSION['uid'];
    
    // Query teacher_info table with correct field mapping
    $query = "SELECT * FROM teacher_info WHERE teacher_id = ? AND status = 'active'";
    $stmt = mysqli_prepare($conn, $query);
    
    if (!$stmt) {
        throw new Exception('Database prepare failed: ' . mysqli_error($conn));
    }
    
    mysqli_stmt_bind_param($stmt, "s", $teacherId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        
        // Create response with proper field mapping
        $userData = [
            'teacher_id' => $row['teacher_id'],
            'name' => trim($row['first_name'] . ' ' . $row['last_name']), // Combined name
            'first_name' => $row['first_name'],
            'last_name' => $row['last_name'],
            'subject' => $row['subject'] ?? '',
            'assigned_sections' => $row['sections'] ?? '', // Map sections to assigned_sections
            'sections' => $row['sections'] ?? '', // Keep original for compatibility
            'date_of_birth' => $row['date_of_birth'] ?? '',
            'phone' => $row['phone'] ?? '',
            'gender' => $row['gender'] ?? '',
            'status' => $row['status'] ?? 'active',
            'profile_picture' => $row['profile_picture'] ?? ''
        ];
        
        // Update session variables for consistency
        $_SESSION['teacher_first_name'] = $row['first_name'];
        $_SESSION['teacher_last_name'] = $row['last_name'];
        $_SESSION['teacher_name'] = $userData['name'];
        $_SESSION['teacher_subject'] = $row['subject'];
        $_SESSION['teacher_sections'] = $row['sections'];
        $_SESSION['teacher_dob'] = $row['date_of_birth'];
        $_SESSION['teacher_phone'] = $row['phone'];
        $_SESSION['teacher_gender'] = $row['gender'];
        
        echo json_encode([
            'status' => 'success',
            'user' => $userData
        ]);
        
    } else {
        throw new Exception('Teacher not found in database');
    }
    
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}

mysqli_close($conn);
?>