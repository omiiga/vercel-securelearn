<?php
session_start();
require_once "assets/config.php";

echo "<!DOCTYPE html><html><head><title>Migration to New Student System</title></head><body>";
echo "<h1>🔄 Migration to New Student System</h1>";

// Security check - only allow if admin is logged in or in development
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo "<p style='color: red;'><strong>⚠️ Access Denied:</strong> This tool requires admin access.</p>";
    echo "<p>Please login as admin first, or temporarily comment out this check for development.</p>";
    echo "</body></html>";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'backup_and_migrate') {
        echo "<h2>🔄 Starting Migration Process...</h2>";
        
        try {
            // Step 1: Backup existing data
            echo "<h3>📋 Step 1: Backing up existing data</h3>";
            $backupQuery = "CREATE TABLE IF NOT EXISTS `student_info_backup_" . date('Y_m_d_H_i_s') . "` AS SELECT * FROM `student_info`";
            if (mysqli_query($conn, $backupQuery)) {
                echo "<p style='color: green;'>✓ Backup created successfully</p>";
            } else {
                throw new Exception("Failed to create backup: " . mysqli_error($conn));
            }
            
            // Step 2: Create new table structure
            echo "<h3>🏗️ Step 2: Creating new table structure</h3>";
            
            // Drop existing table
            mysqli_query($conn, "DROP TABLE IF EXISTS `student_info`");
            
            // Create new structure
            $createTableQuery = "CREATE TABLE `student_info` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `student_id` varchar(50) NOT NULL UNIQUE,
                `first_name` varchar(100) NOT NULL,
                `last_name` varchar(100) NOT NULL,
                `password` varchar(255) NOT NULL,
                `section` enum('A','B','C','D','E') NOT NULL,
                `phone` varchar(20) DEFAULT NULL,
                `gender` enum('Male','Female','Other') DEFAULT NULL,
                `status` enum('active','inactive','suspended') DEFAULT 'active',
                `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
                `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_student_id` (`student_id`),
                KEY `idx_section` (`section`),
                KEY `idx_created_at` (`created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
            
            if (mysqli_query($conn, $createTableQuery)) {
                echo "<p style='color: green;'>✓ New table structure created successfully</p>";
            } else {
                throw new Exception("Failed to create new table: " . mysqli_error($conn));
            }
            
            // Step 3: Migrate data (if any exists in backup)
            echo "<h3>📁 Step 3: Migrating existing data (if any)</h3>";
            
            // Check if backup has data
            $backupTableName = "student_info_backup_" . date('Y_m_d_H_i_s');
            $checkBackupQuery = "SELECT COUNT(*) as count FROM `{$backupTableName}`";
            $result = mysqli_query($conn, $checkBackupQuery);
            $row = mysqli_fetch_assoc($result);
            
            if ($row['count'] > 0) {
                echo "<p style='color: orange;'>⚠️ Found {$row['count']} existing records</p>";
                echo "<p style='color: red;'><strong>IMPORTANT:</strong> Manual data migration required!</p>";
                echo "<p>The old table had email and password_hash fields, but the new table uses student_id and plain text password.</p>";
                echo "<p>You'll need to manually migrate the data and convert passwords.</p>";
            } else {
                echo "<p style='color: blue;'>ℹ️ No existing data to migrate</p>";
            }
            
            // Step 4: Clean up users table (optional)
            echo "<h3>🧹 Step 4: Cleaning up users table</h3>";
            if (isset($_POST['cleanup_users']) && $_POST['cleanup_users'] === 'yes') {
                $deleteUsersQuery = "DELETE FROM `users` WHERE `role` = 'student'";
                if (mysqli_query($conn, $deleteUsersQuery)) {
                    $deletedCount = mysqli_affected_rows($conn);
                    echo "<p style='color: green;'>✓ Removed {$deletedCount} student entries from users table</p>";
                } else {
                    echo "<p style='color: red;'>⚠️ Failed to clean up users table: " . mysqli_error($conn) . "</p>";
                }
            } else {
                echo "<p style='color: blue;'>ℹ️ Skipped users table cleanup (as requested)</p>";
            }
            
            echo "<h3>✅ Migration Completed!</h3>";
            echo "<div style='background-color: #f0f0f0; padding: 15px; border-left: 4px solid #4CAF50; margin: 20px 0;'>";
            echo "<h4>🎉 New Student System Features:</h4>";
            echo "<ul>";
            echo "<li>✓ Students login with Student ID instead of email</li>";
            echo "<li>✓ Simplified password storage (plain text)</li>";
            echo "<li>✓ No email field required</li>";
            echo "<li>✓ Individual student accounts with sections</li>";
            echo "</ul>";
            echo "</div>";
            
            echo "<div style='background-color: #fff3cd; padding: 15px; border-left: 4px solid #ffc107; margin: 20px 0;'>";
            echo "<h4>⚠️ Important Security Notes:</h4>";
            echo "<ul>";
            echo "<li>Passwords are now stored as plain text (security risk!)</li>";
            echo "<li>Consider implementing proper password hashing in production</li>";
            echo "<li>Email authentication has been completely removed</li>";
            echo "</ul>";
            echo "</div>";
            
        } catch (Exception $e) {
            echo "<p style='color: red;'><strong>❌ Migration Failed:</strong> " . $e->getMessage() . "</p>";
        }
    }
}
?>

<h2>📋 Current System Status</h2>
<?php
// Check current table structure
$checkTableQuery = "SHOW CREATE TABLE `student_info`";
$result = mysqli_query($conn, $checkTableQuery);

if ($result && $row = mysqli_fetch_assoc($result)) {
    echo "<h3>Current student_info Table Structure:</h3>";
    echo "<pre style='background-color: #f5f5f5; padding: 10px; border-radius: 5px;'>";
    echo htmlspecialchars($row['Create Table']);
    echo "</pre>";
    
    // Check if it's the old or new structure
    if (strpos($row['Create Table'], 'email') !== false) {
        echo "<div style='background-color: #f8d7da; padding: 10px; border-left: 4px solid #dc3545; margin: 10px 0;'>";
        echo "<h4>🔴 Old Structure Detected</h4>";
        echo "<p>Your table still uses the old structure with email and password_hash fields.</p>";
        echo "</div>";
    } else {
        echo "<div style='background-color: #d1edff; padding: 10px; border-left: 4px solid #0d6efd; margin: 10px 0;'>";
        echo "<h4>🔵 New Structure Already in Place</h4>";
        echo "<p>Your table is using the new structure without email and with plain text password.</p>";
        echo "</div>";
    }
} else {
    echo "<p style='color: red;'>❌ Could not retrieve table structure: " . mysqli_error($conn) . "</p>";
}

// Count current students
$countQuery = "SELECT COUNT(*) as count FROM `student_info`";
$result = mysqli_query($conn, $countQuery);
if ($result && $row = mysqli_fetch_assoc($result)) {
    echo "<p><strong>Current student count:</strong> {$row['count']}</p>";
}
?>

<h2>🚀 Run Migration</h2>
<div style="background-color: #fff3cd; padding: 15px; border-left: 4px solid #ffc107; margin: 20px 0;">
    <h4>⚠️ Warning</h4>
    <p>This will permanently modify your database structure. Make sure you have a backup!</p>
    <ul>
        <li>This will drop the current student_info table and recreate it</li>
        <li>A backup will be created automatically</li>
        <li>You may need to manually migrate existing data</li>
    </ul>
</div>

<form method="POST" onsubmit="return confirm('Are you sure you want to proceed with the migration? This cannot be undone.')">
    <input type="hidden" name="action" value="backup_and_migrate">
    
    <div style="margin: 15px 0;">
        <label>
            <input type="checkbox" name="cleanup_users" value="yes" checked>
            Also remove student entries from users table (recommended)
        </label>
    </div>
    
    <input type="submit" value="🔄 Start Migration" 
           style="padding: 15px 30px; background-color: #007bff; color: white; border: none; border-radius: 5px; font-size: 16px; cursor: pointer;">
</form>

<h2>📚 Next Steps After Migration</h2>
<ol>
    <li><strong>Test the system:</strong> Try creating a new student account</li>
    <li><strong>Test login:</strong> Use the debug tools to verify login works</li>
    <li><strong>Update any custom code:</strong> Remove references to email fields</li>
    <li><strong>Consider security:</strong> Plan to implement password hashing if moving to production</li>
</ol>

<h2>🔧 Useful Tools</h2>
<p>After migration, you can use these tools:</p>
<ul>
    <li><a href="debug_student_login.php">🔍 Debug Student Login</a> - Test login functionality</li>
    <li><a href="fix_student_passwords.php">🔧 Password Management Tool</a> - Manage student passwords</li>
    <li><a href="admin_panel/student.php">👥 Student Management</a> - Add/edit students</li>
</ul>

</body></html>
