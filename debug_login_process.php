<?php
require_once "assets/config.php";

echo "<h2>Debug Login Process Step-by-Step</h2>";

$test_email = "teacher1@gmail.com";
$test_role = "teacher";
$test_password = "123"; // Replace with the actual password you're trying

echo "<p><strong>Testing with:</strong></p>";
echo "<ul>";
echo "<li>Email: '$test_email'</li>";
echo "<li>Role: '$test_role'</li>";
echo "<li>Password: " . str_repeat('*', strlen($test_password)) . "</li>";
echo "</ul>";

// Step 1: Prepare statement (exactly like login.php)
echo "<h3>Step 1: Database Query</h3>";
$stmt = mysqli_prepare($conn, "SELECT id, password_hash, role FROM users WHERE email=?");
if (!$stmt) {
    echo "<p style='color:red'>❌ Database prepare error: " . mysqli_error($conn) . "</p>";
    exit;
}
echo "<p style='color:green'>✅ Statement prepared successfully</p>";

// Step 2: Execute query
mysqli_stmt_bind_param($stmt, "s", $test_email);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);
echo "<p><strong>Rows found:</strong> " . mysqli_stmt_num_rows($stmt) . "</p>";

// Step 3: Bind results (exactly like login.php)
mysqli_stmt_bind_result($stmt, $uid, $password_hash, $db_role);

// Step 4: Fetch results
$fetch_result = mysqli_stmt_fetch($stmt);
echo "<p><strong>Fetch result:</strong> " . ($fetch_result ? "TRUE" : "FALSE") . "</p>";

// Step 5: Check what we got
echo "<h3>Step 2: Retrieved Data</h3>";
echo "<p><strong>\$uid:</strong> ";
if (isset($uid)) {
    echo "'$uid' (type: " . gettype($uid) . ", length: " . strlen($uid) . ")";
    echo "<br><strong>\$uid boolean check:</strong> " . ($uid ? "TRUE" : "FALSE");
} else {
    echo "NULL";
}
echo "</p>";

echo "<p><strong>\$password_hash:</strong> ";
if (isset($password_hash)) {
    echo "'" . substr($password_hash, 0, 20) . "...' (length: " . strlen($password_hash) . ")";
} else {
    echo "NULL";
}
echo "</p>";

echo "<p><strong>\$db_role:</strong> ";
if (isset($db_role)) {
    echo "'$db_role' (length: " . strlen($db_role) . ")";
} else {
    echo "NULL";
}
echo "</p>";

// Step 6: Password verification test
echo "<h3>Step 3: Password Verification</h3>";
if (isset($password_hash) && !empty($password_hash)) {
    $password_check = password_verify($test_password, $password_hash);
    echo "<p><strong>Password verification:</strong> " . ($password_check ? "TRUE" : "FALSE") . "</p>";
    
    if (!$password_check) {
        echo "<p style='color:orange'>⚠️ Password verification failed. Please ensure you're using the correct password.</p>";
    }
} else {
    echo "<p style='color:red'>❌ No password hash to verify against</p>";
}

// Step 7: Role check
echo "<h3>Step 4: Role Verification</h3>";
if (isset($db_role)) {
    $role_match = ($test_role === $db_role);
    echo "<p><strong>Role match:</strong> " . ($role_match ? "TRUE" : "FALSE") . "</p>";
    echo "<p>Expected: '$test_role' | Database: '$db_role'</p>";
} else {
    echo "<p style='color:red'>❌ No role retrieved from database</p>";
}

// Step 8: Simulate the login logic
echo "<h3>Step 5: Login Logic Simulation</h3>";
if (isset($uid) && isset($password_hash) && isset($db_role)) {
    echo "<p><strong>Data retrieval:</strong> ✅ All values retrieved</p>";
    
    // This is the exact condition from login.php
    if ($uid && password_verify($test_password, $password_hash)) {
        echo "<p style='color:green'>✅ User exists and password verified</p>";
        
        if ($test_role !== $db_role) {
            echo "<p style='color:orange'>⚠️ Role mismatch error would occur</p>";
        } else {
            echo "<p style='color:green'>✅ Role matches - login should succeed</p>";
        }
    } else {
        echo "<p style='color:red'>❌ Login would fail due to:</p>";
        echo "<ul>";
        if (!$uid) {
            echo "<li>UID is falsy: '$uid'</li>";
        }
        if (!password_verify($test_password, $password_hash)) {
            echo "<li>Password verification failed</li>";
        }
        echo "</ul>";
        
        // Simulate error message logic
        if ($uid) {
            echo "<p><strong>Error message would be:</strong> 'Incorrect password for this account.'</p>";
        } else {
            echo "<p><strong>Error message would be:</strong> 'No account found with this email address.'</p>";
        }
    }
} else {
    echo "<p style='color:red'>❌ Failed to retrieve data from database</p>";
}

mysqli_stmt_close($stmt);
mysqli_close($conn);

echo "<hr>";
echo "<p><strong>Please replace 'your_test_password' in this script with the actual password you're trying to use, then run this again.</strong></p>";
?>