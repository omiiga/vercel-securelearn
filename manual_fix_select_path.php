<?php
/**
 * Simple script to fix select_path values in student_modules table
 * Run this file once to correct the data
 */

// Database configuration
$host = 'localhost';
$dbname = '_sms';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>Fixing select_path values in student_modules table</h2>";
    
    // Get all current modules
    $stmt = $pdo->query("
        SELECT id, section, module_name, alias_name, module_path, select_path 
        FROM student_modules 
        ORDER BY section, module_name
    ");
    $modules = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Current modules before fix:</h3>";
    echo "<table border='1' style='border-collapse: collapse; margin: 10px;'>";
    echo "<tr><th>ID</th><th>Section</th><th>Module Name</th><th>Alias</th><th>Current select_path</th><th>Module Path</th></tr>";
    
    foreach ($modules as $module) {
        echo "<tr>";
        echo "<td>{$module['id']}</td>";
        echo "<td>{$module['section']}</td>";
        echo "<td>{$module['module_name']}</td>";
        echo "<td>{$module['alias_name']}</td>";
        echo "<td><strong>{$module['select_path']}</strong></td>";
        echo "<td>{$module['module_path']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Now fix the select_path based on patterns
    echo "<h3>Applying fixes...</h3>";
    
    // Method 1: Fix based on keywords in module_path or module_name
    $activitiesKeywords = ['quiz', 'activity', 'assignment', 'homework', 'practice'];
    $examsKeywords = ['exam', 'test', 'midterm', 'final'];
    
    $updatedCount = 0;
    
    foreach ($modules as $module) {
        $newSelectPath = null;
        $reason = '';
        
        $searchText = strtolower($module['module_name'] . ' ' . $module['alias_name'] . ' ' . $module['module_path']);
        
        // Check for activities keywords
        foreach ($activitiesKeywords as $keyword) {
            if (strpos($searchText, $keyword) !== false) {
                $newSelectPath = 'activities';
                $reason = "Contains keyword: $keyword";
                break;
            }
        }
        
        // Check for exams keywords (only if not already set to activities)
        if (!$newSelectPath) {
            foreach ($examsKeywords as $keyword) {
                if (strpos($searchText, $keyword) !== false) {
                    $newSelectPath = 'exams';
                    $reason = "Contains keyword: $keyword";
                    break;
                }
            }
        }
        
        // If still no match, check path structure
        if (!$newSelectPath) {
            if (strpos($module['module_path'], '/activities/') !== false) {
                $newSelectPath = 'activities';
                $reason = "Path contains /activities/";
            } elseif (strpos($module['module_path'], '/exams/') !== false) {
                $newSelectPath = 'exams';
                $reason = "Path contains /exams/";
            }
        }
        
        // Update if we determined a different select_path
        if ($newSelectPath && $newSelectPath !== $module['select_path']) {
            $updateStmt = $pdo->prepare("
                UPDATE student_modules 
                SET select_path = ? 
                WHERE id = ?
            ");
            $updateStmt->execute([$newSelectPath, $module['id']]);
            
            echo "<p>✅ Updated module ID {$module['id']} ({$module['module_name']}) from '{$module['select_path']}' to '$newSelectPath' - $reason</p>";
            $updatedCount++;
        }
    }
    
    echo "<h3>Update complete: $updatedCount modules updated</h3>";
    
    // Show final results
    $stmt = $pdo->query("
        SELECT section, select_path, COUNT(*) as count
        FROM student_modules 
        GROUP BY section, select_path
        ORDER BY section, select_path
    ");
    $summary = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Final summary:</h3>";
    echo "<table border='1' style='border-collapse: collapse; margin: 10px;'>";
    echo "<tr><th>Section</th><th>Select Path</th><th>Module Count</th></tr>";
    
    foreach ($summary as $row) {
        echo "<tr>";
        echo "<td>{$row['section']}</td>";
        echo "<td><strong>{$row['select_path']}</strong></td>";
        echo "<td>{$row['count']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<p><strong>Done! You can now test your student panel.</strong></p>";
    echo "<p>The Activities tab should show modules with select_path = 'activities'</p>";
    echo "<p>The Exams tab should show modules with select_path = 'exams'</p>";
    
} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage();
}
?>