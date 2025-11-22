<?php
/**
 * Diagnostic script to debug the exam tab issue
 * This will show exactly what's in the database vs what the session contains
 */

session_start();

// Database configuration
$host = 'localhost';
$dbname = '_sms';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>🔍 Enhanced Modules Exam Tab Diagnostic</h2>";
    echo "<hr>";
    
    // Show session data
    echo "<h3>📋 Session Data:</h3>";
    echo "<ul>";
    foreach ($_SESSION as $key => $value) {
        if (is_string($value) || is_numeric($value)) {
            echo "<li><strong>$key:</strong> $value</li>";
        }
    }
    echo "</ul>";
    
    $student_section = $_SESSION['section'] ?? '';
    echo "<p><strong>Student Section from Session:</strong> '<em>$student_section</em>'</p>";
    
    // Show all modules in database
    echo "<h3>📚 All Modules in student_modules Table:</h3>";
    $stmt = $pdo->query("SELECT * FROM student_modules ORDER BY section, select_path, module_name");
    $all_modules = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($all_modules)) {
        echo "<p><strong>❌ No modules found in student_modules table!</strong></p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; width: 100%; font-size: 12px;'>";
        echo "<tr style='background: #f0f0f0;'>";
        echo "<th>ID</th><th>Section</th><th>Module Name</th><th>Alias</th><th>Select Path</th><th>Module Path</th><th>Status</th>";
        echo "</tr>";
        
        foreach ($all_modules as $module) {
            $rowColor = '';
            if ($module['section'] === $student_section) {
                $rowColor = $module['select_path'] === 'exams' ? 'background: #ffe6e6;' : 'background: #e6ffe6;';
            }
            
            echo "<tr style='$rowColor'>";
            echo "<td>{$module['id']}</td>";
            echo "<td><strong>{$module['section']}</strong></td>";
            echo "<td>{$module['module_name']}</td>";
            echo "<td>{$module['alias_name']}</td>";
            echo "<td><strong>{$module['select_path']}</strong></td>";
            echo "<td style='font-size: 10px;'>{$module['module_path']}</td>";
            echo "<td>{$module['status']}</td>";
            echo "</tr>";
        }
        echo "</table>";
        echo "<p><em>Red background = should appear in Exams tab, Green background = should appear in Activities tab</em></p>";
    }
    
    // Test the exact API query for exams
    echo "<h3>🎯 Testing Exams API Query:</h3>";
    if (!empty($student_section)) {
        $query = "
            SELECT * FROM student_modules 
            WHERE section = :section 
            AND status = 'active'
            AND (select_path = 'exams' OR module_path LIKE '%/exams/%')
            ORDER BY created_at DESC
        ";
        
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':section', $student_section, PDO::PARAM_STR);
        $stmt->execute();
        $exam_modules = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<p><strong>Query used:</strong></p>";
        echo "<code style='background: #f0f0f0; padding: 10px; display: block;'>$query</code>";
        echo "<p><strong>Parameters:</strong> section = '$student_section'</p>";
        echo "<p><strong>Results found:</strong> " . count($exam_modules) . "</p>";
        
        if (!empty($exam_modules)) {
            echo "<table border='1' style='border-collapse: collapse; width: 100%; font-size: 12px;'>";
            echo "<tr style='background: #f0f0f0;'>";
            echo "<th>Module Name</th><th>Alias</th><th>Select Path</th><th>Module Path</th><th>Matches Condition</th>";
            echo "</tr>";
            
            foreach ($exam_modules as $module) {
                $matchReason = [];
                if ($module['select_path'] === 'exams') $matchReason[] = "select_path='exams'";
                if (strpos($module['module_path'], '/exams/') !== false) $matchReason[] = "path contains '/exams/'";
                
                echo "<tr>";
                echo "<td>{$module['module_name']}</td>";
                echo "<td>{$module['alias_name']}</td>";
                echo "<td><strong>{$module['select_path']}</strong></td>";
                echo "<td style='font-size: 10px;'>{$module['module_path']}</td>";
                echo "<td style='color: green;'>" . implode(' + ', $matchReason) . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<p><strong>❌ No modules match the exams criteria!</strong></p>";
            
            // Let's see why
            echo "<h4>🔍 Debugging why no modules match:</h4>";
            
            // Check if any modules exist for this section
            $section_check = $pdo->prepare("SELECT COUNT(*) as count FROM student_modules WHERE section = :section");
            $section_check->bindParam(':section', $student_section);
            $section_check->execute();
            $section_count = $section_check->fetch()['count'];
            
            echo "<p>• Modules in section '$student_section': <strong>$section_count</strong></p>";
            
            if ($section_count > 0) {
                // Check active status
                $active_check = $pdo->prepare("SELECT COUNT(*) as count FROM student_modules WHERE section = :section AND status = 'active'");
                $active_check->bindParam(':section', $student_section);
                $active_check->execute();
                $active_count = $active_check->fetch()['count'];
                
                echo "<p>• Active modules in section: <strong>$active_count</strong></p>";
                
                if ($active_count > 0) {
                    // Check exam criteria
                    $exam_select_check = $pdo->prepare("SELECT COUNT(*) as count FROM student_modules WHERE section = :section AND status = 'active' AND select_path = 'exams'");
                    $exam_select_check->bindParam(':section', $student_section);
                    $exam_select_check->execute();
                    $exam_select_count = $exam_select_check->fetch()['count'];
                    
                    $exam_path_check = $pdo->prepare("SELECT COUNT(*) as count FROM student_modules WHERE section = :section AND status = 'active' AND module_path LIKE '%/exams/%'");
                    $exam_path_check->bindParam(':section', $student_section);
                    $exam_path_check->execute();
                    $exam_path_count = $exam_path_check->fetch()['count'];
                    
                    echo "<p>• Modules with select_path='exams': <strong>$exam_select_count</strong></p>";
                    echo "<p>• Modules with path containing '/exams/': <strong>$exam_path_count</strong></p>";
                }
            }
        }
    } else {
        echo "<p><strong>❌ No student section found in session!</strong></p>";
        echo "<p>This means the student is not properly logged in or the session is missing section data.</p>";
    }
    
    // Test activities too for comparison
    echo "<h3>🎯 Testing Activities API Query (for comparison):</h3>";
    if (!empty($student_section)) {
        $activities_query = "
            SELECT * FROM student_modules 
            WHERE section = :section 
            AND status = 'active'
            AND (select_path = 'activities' OR module_path LIKE '%/activities/%')
            ORDER BY created_at DESC
        ";
        
        $stmt = $pdo->prepare($activities_query);
        $stmt->bindParam(':section', $student_section, PDO::PARAM_STR);
        $stmt->execute();
        $activity_modules = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<p><strong>Activities Results found:</strong> " . count($activity_modules) . "</p>";
        
        if (!empty($activity_modules)) {
            foreach ($activity_modules as $module) {
                echo "<p>• {$module['module_name']} (select_path: {$module['select_path']})</p>";
            }
        }
    }
    
    echo "<hr>";
    echo "<h3>💡 Recommendations:</h3>";
    echo "<ul>";
    
    if (empty($student_section)) {
        echo "<li><strong>Fix session issue:</strong> Student section is not set in session. Check login process.</li>";
    } else {
        $section_exists = false;
        foreach ($all_modules as $module) {
            if ($module['section'] === $student_section) {
                $section_exists = true;
                break;
            }
        }
        
        if (!$section_exists) {
            echo "<li><strong>Section mismatch:</strong> No modules found for section '$student_section'. Check if modules are assigned to a different section format.</li>";
        } else {
            echo "<li><strong>Section OK:</strong> Modules exist for section '$student_section'.</li>";
            
            $has_exams = false;
            foreach ($all_modules as $module) {
                if ($module['section'] === $student_section && 
                    ($module['select_path'] === 'exams' || strpos($module['module_path'], '/exams/') !== false)) {
                    $has_exams = true;
                    break;
                }
            }
            
            if (!$has_exams) {
                echo "<li><strong>No exam modules:</strong> All modules for this section are set to 'activities' or don't match exam criteria.</li>";
            } else {
                echo "<li><strong>Exam modules exist:</strong> There should be modules in the Exams tab. Check JavaScript console for errors.</li>";
            }
        }
    }
    
    echo "</ul>";
    
} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage();
}
?>