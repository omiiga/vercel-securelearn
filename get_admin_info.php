<?php
session_start();
include("assets/config.php");

header('Content-Type: application/json');

try {
    // Check if user is logged in as admin
    if (!isset($_SESSION['admin_id']) || $_SESSION['role'] !== 'admin') {
        throw new Exception('Admin not logged in');
    }
    
    $adminId = $_SESSION['admin_id'];
    
    // Use enhanced session data if available (same pattern as teacher)
    if (isset($_SESSION['admin_name'])) {
        // Use session data for faster response
        $userData = [
            'admin_id' => $_SESSION['admin_id'],
            'name' => $_SESSION['admin_name'],
            'created_at' => $_SESSION['admin_created_at'] ?? '',
            'last_login' => $_SESSION['admin_last_login'] ?? '',
            'status' => $_SESSION['admin_status'] ?? 'active'
        ];
        
        echo json_encode([
            'status' => 'success',
            'user' => $userData
        ]);
    } else {
        // Fallback to database query (same pattern as teacher)
        $query = "SELECT * FROM admin_info WHERE admin_id = ? AND status = 'active'";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "s", $adminId);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($result && mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result);
            
            // Update session with retrieved data (same as teacher pattern)
            $_SESSION['admin_name'] = $row['first_name'] . ' ' . $row['last_name'];
            $_SESSION['admin_created_at'] = $row['created_at'];
            $_SESSION['admin_last_login'] = $row['last_login'];
            $_SESSION['admin_status'] = $row['status'];
            
            // Format response to match expected structure
            $userData = [
                'admin_id' => $row['admin_id'],
                'name' => $row['first_name'] . ' ' . $row['last_name'],
                'first_name' => $row['first_name'],
                'last_name' => $row['last_name'],
                'created_at' => $row['created_at'],
                'last_login' => $row['last_login'],
                'status' => $row['status']
            ];
            
            echo json_encode([
                'status' => 'success',
                'user' => $userData
            ]);
        } else {
            throw new Exception('Admin not found');
        }
    }
    
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
?>