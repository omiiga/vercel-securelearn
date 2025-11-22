<?php
session_start();
require_once "assets/config.php";

// ===========================================
// 🚨 DEBUGGING BACKDOOR - REMOVE IN PRODUCTION 🚨
// ===========================================
// Handle debug clear lockout request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'clear_debug_lockout') {
    // Clear all progressive login attempt data
    unset($_SESSION['progressive_login_attempts']);
    
    // Clear any session error variables  
    unset($_SESSION['login_error'], $_SESSION['login_role'], $_SESSION['login_attempts'], $_SESSION['locked_until']);
    
    // Clear captcha sessions as well
    unset($_SESSION['captchas']);
    
    // Return success response
    header('Content-Type: application/json');
    echo json_encode(['status' => 'success', 'message' => 'Debug lockout cleared']);
    exit;
}
// ===========================================
// 🚨 END DEBUGGING BACKDOOR 🚨  
// ===========================================

// Progressive timeout system: Applied after 3 failed attempts
// Timeout sequence: 3, 5, 7, 9, 11, 13, 15... seconds
function getProgressiveTimeout($attemptCount) {
    if ($attemptCount <= 0) return 0;
    
    // Progressive timeouts: 3, 5, 7, 9, 11, 13, 15, 17, 19, 21...
    if ($attemptCount <= 4) {
        $timeouts = [3, 5, 7, 9];
        return $timeouts[$attemptCount - 1];
    }
    
    // After 4 attempts, continue with pattern: 11, 13, 15, 17...
    return 9 + (($attemptCount - 4) * 2);
}

// Server-side captcha verification helper
function server_verify_captcha($captcha_id, $captcha_answer) {
    if (!$captcha_id || $captcha_answer === '') {
        return ['ok' => false, 'msg' => 'Captcha required'];
    }
    if (!isset($_SESSION['captchas'][$captcha_id])) {
        return ['ok' => false, 'msg' => 'Captcha not found. Refresh and try again.'];
    }
    $meta = &$_SESSION['captchas'][$captcha_id];

    if (!empty($meta['used'])) {
        return ['ok' => false, 'msg' => 'Captcha already used. Refresh.'];
    }
    if (time() - ($meta['created'] ?? 0) > 10 * 60) { // 10 minute expiry
        unset($_SESSION['captchas'][$captcha_id]);
        return ['ok' => false, 'msg' => 'Captcha expired. Refresh.'];
    }
    if (!is_numeric($meta['answer']) || intval($meta['answer']) !== intval($captcha_answer)) {
        $meta['attempts'] = ($meta['attempts'] ?? 0) + 1;
        if ($meta['attempts'] > 4) {
            $meta['used'] = true;
            return ['ok' => false, 'msg' => 'Too many attempts. Captcha reset.'];
        }
        return ['ok' => false, 'msg' => 'Wrong answer. Try again.'];
    }

    // mark used (one-time)
    $meta['used'] = true;
    return ['ok' => true];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = trim($_POST['role'] ?? '');
    $email = trim($_POST['Email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $captcha_id = $_POST['captcha_id'] ?? '';
    $captcha_answer = trim((string)($_POST['captcha_answer'] ?? ''));
    $honeypot = trim($_POST['hp_name'] ?? '');

    if (empty($role) || empty($email) || empty($password)) {
        // Set session variables that index.php expects
        $_SESSION['login_error'] = "Email, Password and Role are required.";
        $_SESSION['login_role'] = $role;
        $_SESSION['login_attempts'] = 0;
        $_SESSION['locked_until'] = 0;
        
        header("Location: index.php");
        exit;
    }

    // honeypot check
    if (!empty($honeypot)) {
        $_SESSION['login_error'] = "Invalid submission.";
        $_SESSION['login_role'] = $role;
        $_SESSION['login_attempts'] = 0;
        $_SESSION['locked_until'] = 0;
        
        header("Location: index.php");
        exit;
    }

    // verify captcha
    $cv = server_verify_captcha($captcha_id, $captcha_answer);
    if (!$cv['ok']) {
        $_SESSION['login_error'] = "Captcha failed: " . $cv['msg'];
        $_SESSION['login_role'] = $role;
        $_SESSION['login_attempts'] = 0;
        $_SESSION['locked_until'] = 0;
        
        header("Location: index.php");
        exit;
    }

    // Initialize login attempts tracking using the structure your index.php expects
    if (!isset($_SESSION['progressive_login_attempts'])) $_SESSION['progressive_login_attempts'] = [];
    $attempt_key = $role . ':' . $email;
    $attempt_data = $_SESSION['progressive_login_attempts'][$attempt_key] ?? ['count'=>0,'locked_until'=>0, 'last_attempt'=>0];
    $now = time();

    // Check if user is currently locked out
    if ($attempt_data['locked_until'] > $now) {
        $remaining = $attempt_data['locked_until'] - $now;
        
        // Set session variables for your index.php structure
        $_SESSION['login_error'] = "Account temporarily locked. Try again in $remaining seconds.";
        $_SESSION['login_role'] = $role;
        $_SESSION['login_attempts'] = $attempt_data['count'];
        $_SESSION['locked_until'] = $attempt_data['locked_until'];
        
        header("Location: index.php");
        exit;
    }

    // Reset attempt count if lockout period has passed
    if ($attempt_data['locked_until'] > 0 && $attempt_data['locked_until'] <= $now) {
        $attempt_data['count'] = 0;
        $attempt_data['locked_until'] = 0;
    }

    $errMsg = "Incorrect Email/Password or Role.";
    $loginSuccessful = false;
    $uid = null;
    $password_hash = null;
    $db_role = null;

    // Handle student authentication separately using student_info table
    if ($role === 'student') {
        // For students, use email field as student_id (no email authentication)
        $student_id = $email; // Repurpose email field for student ID input
        
        $stmt = mysqli_prepare($conn, "SELECT id, password, student_id FROM student_info WHERE student_id=? AND status='active'");
        if (!$stmt) {
            $_SESSION['login_error'] = "Database error occurred.";
            $_SESSION['login_role'] = $role;
            $_SESSION['login_attempts'] = $attempt_data['count'];
            $_SESSION['locked_until'] = 0;
            
            header("Location: index.php");
            exit;
        }
        
        mysqli_stmt_bind_param($stmt, "s", $student_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        mysqli_stmt_bind_result($stmt, $uid, $stored_password, $db_student_id);
        mysqli_stmt_fetch($stmt);
        mysqli_stmt_close($stmt);
        
        // Validate student credentials using password hashing verification
        if ($uid && password_verify($password, $stored_password)) {
            // Login successful for student
            $loginSuccessful = true;
            $_SESSION['uid'] = $uid;
            
            // Load enhanced student session data
            include_once('assets/configPHP.php');
            $connection = $conn; // Fix database connection variable mismatch
            if (!loadStudentSession($student_id)) {
                $errMsg = "Student account is inactive or not found.";
                $loginSuccessful = false;
            } else {
                // Clear any login attempts for this user
                unset($_SESSION['progressive_login_attempts'][$attempt_key]);
                
                // Clear any session error variables
                unset($_SESSION['login_error'], $_SESSION['login_role'], $_SESSION['login_attempts'], $_SESSION['locked_until']);
                
                header("Location: student_panel/index.php");
                exit;
            }
        }
    } elseif ($role === 'teacher') {
        // Handle teacher authentication using teacher_info table with teacher_id
        $teacher_id = $email; // Repurpose email field for teacher ID input
        
        $stmt = mysqli_prepare($conn, "SELECT id, password, teacher_id, first_name, last_name, subject, sections FROM teacher_info WHERE teacher_id=? AND status='active'");
        if (!$stmt) {
            $_SESSION['login_error'] = "Database error occurred.";
            $_SESSION['login_role'] = $role;
            $_SESSION['login_attempts'] = $attempt_data['count'];
            $_SESSION['locked_until'] = 0;
            
            header("Location: index.php");
            exit;
        }
        
        mysqli_stmt_bind_param($stmt, "s", $teacher_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        mysqli_stmt_bind_result($stmt, $uid, $stored_password, $db_teacher_id, $first_name, $last_name, $subject, $sections);
        mysqli_stmt_fetch($stmt);
        mysqli_stmt_close($stmt);

        // Validate teacher credentials using password hashing verification
        if ($uid && password_verify($password, $stored_password)) {
            // Login successful for teacher
            $loginSuccessful = true;
            $_SESSION['uid'] = $uid;
            $_SESSION['user_id'] = $uid;
            $_SESSION['role'] = $role;
            $_SESSION['teacher_id'] = $db_teacher_id;
            $_SESSION['teacher_name'] = $first_name . ' ' . $last_name;
            $_SESSION['teacher_subject'] = $subject;
            $_SESSION['teacher_sections'] = $sections;
            
            // Clear any login attempts for this user
            unset($_SESSION['progressive_login_attempts'][$attempt_key]);
            
            // Clear any session error variables
            unset($_SESSION['login_error'], $_SESSION['login_role'], $_SESSION['login_attempts'], $_SESSION['locked_until']);
            
            header("Location: teacher_panel/dashboard.php");
            exit;
        }
    } else {
        // Handle admin authentication using admin_info table with admin_id
        $admin_id = $email; // Repurpose email field for admin ID input
        
        $stmt = mysqli_prepare($conn, "SELECT id, password, admin_id, first_name, last_name, phone, gender, date_of_birth, created_at, status FROM admin_info WHERE admin_id=? AND status='active'");
        if (!$stmt) {
            $_SESSION['login_error'] = "Database error occurred.";
            $_SESSION['login_role'] = $role;
            $_SESSION['login_attempts'] = $attempt_data['count'];
            $_SESSION['locked_until'] = 0;
            
            header("Location: index.php");
            exit;
        }
        
        mysqli_stmt_bind_param($stmt, "s", $admin_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        mysqli_stmt_bind_result($stmt, $uid, $stored_password, $db_admin_id, $first_name, $last_name, $phone, $gender, $date_of_birth, $admin_created_at, $admin_status);
        mysqli_stmt_fetch($stmt);
        mysqli_stmt_close($stmt);

        // Validate admin credentials using password hashing verification
        if ($uid && password_verify($password, $stored_password)) {
            // Login successful for admin
            $loginSuccessful = true;
            $_SESSION['uid'] = $uid;
            $_SESSION['user_id'] = $uid;
            $_SESSION['role'] = $role;
            $_SESSION['admin_id'] = $db_admin_id;
            $_SESSION['admin_name'] = $first_name . ' ' . $last_name;
            $_SESSION['admin_phone'] = $phone;
            $_SESSION['admin_gender'] = $gender;
            $_SESSION['admin_dob'] = $date_of_birth;
            $_SESSION['admin_created_at'] = $admin_created_at;
            $_SESSION['admin_status'] = $admin_status;
            
            // Update last login timestamp
            $update_stmt = mysqli_prepare($conn, "UPDATE admin_info SET last_login = CURRENT_TIMESTAMP WHERE admin_id = ?");
            if ($update_stmt) {
                mysqli_stmt_bind_param($update_stmt, "s", $db_admin_id);
                mysqli_stmt_execute($update_stmt);
                mysqli_stmt_close($update_stmt);
                
                // Set last login session variable to current timestamp
                $_SESSION['admin_last_login'] = date('Y-m-d H:i:s');
            }
            
            // Clear any login attempts for this user
            unset($_SESSION['progressive_login_attempts'][$attempt_key]);
            
            // Clear any session error variables
            unset($_SESSION['login_error'], $_SESSION['login_role'], $_SESSION['login_attempts'], $_SESSION['locked_until']);
            
            header("Location: admin_panel/dashboard.php");
            exit;
        }
    }
    
    // Handle authentication failure for both students and admin/teacher
    if (!$loginSuccessful) {
        // Check if user exists but password is wrong
        if ($uid) {
            if ($role === 'student') {
                $errMsg = "Incorrect password for this Student ID.";
            } elseif ($role === 'teacher') {
                $errMsg = "Incorrect password for this Teacher ID.";
            } else {
                $errMsg = "Incorrect password for this Admin ID.";
            }
        } else {
            if ($role === 'student') {
                $errMsg = "No account found with this Student ID.";
            } elseif ($role === 'teacher') {
                $errMsg = "No account found with this Teacher ID.";
            } else {
                $errMsg = "No account found with this Admin ID.";
            }
        }
        
        // Update attempt tracking
        $attempt_data['count']++;
        $attempt_data['last_attempt'] = $now;
        
        // Only apply timeout after 3 failed attempts
        if ($attempt_data['count'] > 3) {
            // Calculate progressive timeout (starting from attempt 4)
            $timeoutDuration = getProgressiveTimeout($attempt_data['count'] - 3);
            $attempt_data['locked_until'] = $now + $timeoutDuration;
        } else {
            // For first 3 attempts, no timeout - just show the error
            $attempt_data['locked_until'] = 0;
        }
        
        // Store updated attempt data
        $_SESSION['progressive_login_attempts'][$attempt_key] = $attempt_data;
        
        // Set session variables that your index.php expects
        $_SESSION['login_error'] = $errMsg;
        $_SESSION['login_role'] = $role;
        $_SESSION['login_attempts'] = $attempt_data['count'];
        $_SESSION['locked_until'] = $attempt_data['locked_until'];
        
        // Redirect back to index.php
        header("Location: index.php");
        exit;
    }
}
?>