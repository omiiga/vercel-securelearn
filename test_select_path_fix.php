<?php
/**
 * Test script to update the existing CommandExec-2.php module to 'activities'
 * so you can test that the Activities tab works
 */

// Database configuration
$host = 'localhost';
$dbname = '_sms';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>Testing select_path fix</h2>";
    
    // Show current module
    $stmt = $pdo->query("SELECT * FROM student_modules WHERE section = 'A'");
    $modules = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Current modules:</h3>";
    foreach ($modules as $module) {
        echo "<p><strong>{$module['module_name']}</strong> - select_path: <em>{$module['select_path']}</em></p>";
    }
    
    // Update the CommandExec-2.php to activities for testing
    $stmt = $pdo->prepare("UPDATE student_modules SET select_path = 'activities' WHERE module_name = 'CommandExec-2.php'");
    $stmt->execute();
    $updated = $stmt->rowCount();
    
    if ($updated > 0) {
        echo "<h3>✅ Updated CommandExec-2.php to 'activities' for testing</h3>";
    } else {
        echo "<h3>❌ No modules were updated</h3>";
    }
    
    // Show final result
    $stmt = $pdo->query("SELECT * FROM student_modules WHERE section = 'A'");
    $modules = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Updated modules:</h3>";
    foreach ($modules as $module) {
        echo "<p><strong>{$module['module_name']}</strong> - select_path: <em>{$module['select_path']}</em></p>";
    }
    
    echo "<hr>";
    echo "<h3>Now test the student panel:</h3>";
    echo "<ul>";
    echo "<li><strong>Activities tab</strong> should show: CommandExec-2.php</li>";
    echo "<li><strong>Exams tab</strong> should be empty</li>";
    echo "</ul>";
    
    echo "<h3>Then test the teacher panel fix:</h3>";
    echo "<ul>";
    echo "<li>Go to teacher panel modules.php</li>";
    echo "<li>Assign a new module and select 'Exams' path</li>";
    echo "<li>The new module should appear in the Exams tab</li>";
    echo "<li>Assign another module and select 'Activities' path</li>";
    echo "<li>The new module should appear in the Activities tab alongside CommandExec-2.php</li>";
    echo "</ul>";
    
} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage();
}
?>