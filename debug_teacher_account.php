<?php
require_once "assets/config.php";

echo "<h2>Debug Teacher Account</h2>";

// Check if the teacher email exists and display details
$email_to_check = "teacher1@gmail.com";

$stmt = mysqli_prepare($conn, "SELECT id, email, role, password_hash FROM users WHERE email=?");
if (!$stmt) {
    die("Database prepare error: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, "s", $email_to_check);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);
mysqli_stmt_bind_result($stmt, $id, $email, $role, $password_hash);

echo "<p><strong>Searching for email:</strong> '$email_to_check'</p>";
echo "<p><strong>Number of rows found:</strong> " . mysqli_stmt_num_rows($stmt) . "</p>";

if (mysqli_stmt_fetch($stmt)) {
    echo "<h3>Record Found:</h3>";
    echo "<p><strong>ID:</strong> $id</p>";
    echo "<p><strong>Email:</strong> '$email' (length: " . strlen($email) . ")</p>";
    echo "<p><strong>Role:</strong> '$role' (length: " . strlen($role) . ")</p>";
    echo "<p><strong>Password Hash:</strong> " . substr($password_hash, 0, 20) . "...</p>";
    
    // Check for hidden characters
    echo "<h3>Character Analysis:</h3>";
    echo "<p><strong>Email bytes:</strong> ";
    for ($i = 0; $i < strlen($email); $i++) {
        echo ord($email[$i]) . " ";
    }
    echo "</p>";
    
    echo "<p><strong>Role bytes:</strong> ";
    for ($i = 0; $i < strlen($role); $i++) {
        echo ord($role[$i]) . " ";
    }
    echo "</p>";
    
} else {
    echo "<h3>No record found!</h3>";
    
    // Let's check all users to see what's in the database
    echo "<h3>All users in database:</h3>";
    $stmt2 = mysqli_prepare($conn, "SELECT id, email, role FROM users ORDER BY id");
    mysqli_stmt_execute($stmt2);
    mysqli_stmt_store_result($stmt2);
    mysqli_stmt_bind_result($stmt2, $id2, $email2, $role2);
    
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>Email</th><th>Role</th><th>Email Length</th></tr>";
    
    while (mysqli_stmt_fetch($stmt2)) {
        echo "<tr>";
        echo "<td>$id2</td>";
        echo "<td>'$email2'</td>";
        echo "<td>'$role2'</td>";
        echo "<td>" . strlen($email2) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    mysqli_stmt_close($stmt2);
}

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>