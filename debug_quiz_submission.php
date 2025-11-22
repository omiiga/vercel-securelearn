<?php
/**
 * Quiz Submission Error Debugger
 * 
 * This script helps identify submission errors in the quiz system
 * by adding detailed logging and error reporting.
 */

// Enable all error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>🐛 Quiz Submission Error Debugger</h1>";

// Database Configuration
$host = 'localhost';
$dbname = '_sms';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Start session
session_start();

// Verify teacher authentication
if (!isset($_SESSION['uid']) || $_SESSION['role'] !== 'teacher') {
    echo "<p style='color: red;'>❌ Not logged in as teacher!</p>";
    echo "<p>Please log in first to test submission errors.</p>";
    exit;
}

echo "<p>✅ Logged in as: " . ($_SESSION['teacher_name'] ?? 'Unknown') . "</p>";

// Check POST data if form was submitted
echo "<h2>📨 POST Data Analysis</h2>";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<p><strong>Method:</strong> POST</p>";
    echo "<p><strong>Action:</strong> " . ($_POST['action'] ?? 'No action specified') . "</p>";
    
    echo "<table border='1' cellpadding='8' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Field</th><th>Value</th><th>Status</th></tr>";
    
    foreach ($_POST as $key => $value) {
        if ($key === 'questions') {
            // Parse questions JSON
            $questions = json_decode($value, true);
            $status = json_last_error() === JSON_ERROR_NONE ? 
                '<span style="color: green;">✅ Valid JSON (' . count($questions) . ' questions)</span>' :
                '<span style="color: red;">❌ Invalid JSON: ' . json_last_error_msg() . '</span>';
            echo "<tr><td><strong>$key</strong></td><td><em>Questions data (JSON)</em></td><td>$status</td></tr>";
        } else {
            $status = empty($value) ? '<span style="color: red;">❌ Empty</span>' : '<span style="color: green;">✅ Set</span>';
            $display_value = empty($value) ? '<em>(empty)</em>' : htmlspecialchars($value);
            echo "<tr><td><strong>$key</strong></td><td>$display_value</td><td>$status</td></tr>";
        }
    }
    echo "</table>";
    
    // Test the actual submission logic
    echo "<h2>🧪 Submission Logic Test</h2>";
    
    try {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'save_quiz') {
            echo "<p><strong>Testing save_quiz action...</strong></p>";
            
            // Validate required fields
            $required_fields = ['title', 'section', 'questions'];
            $missing_fields = [];
            
            foreach ($required_fields as $field) {
                if (empty($_POST[$field])) {
                    $missing_fields[] = $field;
                }
            }
            
            if (!empty($missing_fields)) {
                echo "<p style='color: red;'>❌ <strong>Missing required fields:</strong> " . implode(', ', $missing_fields) . "</p>";
            } else {
                echo "<p style='color: green;'>✅ All required fields present</p>";
            }
            
            // Check section authorization
            $section = $_POST['section'] ?? '';
            $assigned_sections = [];
            
            $current_teacher_sections = $_SESSION['teacher_sections'] ?? '';
            if (!empty($current_teacher_sections)) {
                $sections_raw = str_replace(['|', ';'], ',', $current_teacher_sections);
                $assigned_sections = array_map('trim', explode(',', $sections_raw));
                $assigned_sections = array_filter($assigned_sections);
            }
            
            echo "<p><strong>Teacher's assigned sections:</strong> " . implode(', ', $assigned_sections) . "</p>";
            echo "<p><strong>Selected section:</strong> $section</p>";
            
            if (!in_array($section, $assigned_sections)) {
                echo "<p style='color: red;'>❌ <strong>Section authorization failed!</strong> Teacher cannot create quiz for section $section</p>";
            } else {
                echo "<p style='color: green;'>✅ Section authorization passed</p>";
            }
            
            // Test database operations
            echo "<h3>🗄️ Database Test</h3>";
            
            // Check if student_quizzes table exists and has required columns
            $columns = $pdo->query("SHOW COLUMNS FROM student_quizzes")->fetchAll();
            $column_names = array_column($columns, 'Field');
            
            echo "<p><strong>Available columns:</strong> " . implode(', ', $column_names) . "</p>";
            
            $required_columns = ['id', 'teacher_id', 'title', 'section', 'status'];
            $missing_columns = [];
            
            foreach ($required_columns as $col) {
                if (!in_array($col, $column_names)) {
                    $missing_columns[] = $col;
                }
            }
            
            if (!empty($missing_columns)) {
                echo "<p style='color: red;'>❌ <strong>Missing database columns:</strong> " . implode(', ', $missing_columns) . "</p>";
            } else {
                echo "<p style='color: green;'>✅ All required columns present</p>";
            }
            
        } else {
            echo "<p><strong>Unknown action:</strong> $action</p>";
        }
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ <strong>Error during submission test:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    }
    
} else {
    echo "<p><em>No POST data detected. Submit a quiz form to see error analysis.</em></p>";
    echo "<p><strong>To test submission errors:</strong></p>";
    echo "<ol>";
    echo "<li>Go to the Quiz Management page</li>";
    echo "<li>Fill out the quiz creation form</li>";
    echo "<li>Submit it and come back here to see the analysis</li>";
    echo "</ol>";
}

// Check for common issues
echo "<h2>🔍 Common Submission Error Causes</h2>";
echo "<div style='background: #fff3cd; padding: 20px; border-radius: 5px; border-left: 4px solid #ffc107;'>";
echo "<h3>💡 Most Common Issues:</h3>";
echo "<ul>";

if (empty($_SESSION['teacher_sections'])) {
    echo "<li>❌ <strong>No sections assigned to teacher</strong> - Cannot create quizzes</li>";
} else {
    echo "<li>✅ Sections assigned: " . $_SESSION['teacher_sections'] . "</li>";
}

echo "<li>📝 <strong>Missing required fields</strong> - title, section, questions must all be filled</li>";
echo "<li>🔒 <strong>Section authorization</strong> - Can only create quizzes for assigned sections</li>";
echo "<li>🗄️ <strong>Database issues</strong> - Missing tables or columns</li>";
echo "<li>📡 <strong>JSON parsing errors</strong> - Questions data must be valid JSON</li>";
echo "<li>🔐 <strong>Authentication problems</strong> - Session not properly set</li>";

echo "</ul>";
echo "</div>";

// Provide step-by-step fix
echo "<h2>🔧 Step-by-Step Fix Process</h2>";
echo "<div style='background: #d4edda; padding: 20px; border-radius: 5px; border-left: 4px solid #28a745;'>";

echo "<h3>Step 1: Check Teacher Authentication</h3>";
echo "<p>✅ You're logged in as: " . ($_SESSION['teacher_name'] ?? 'Unknown') . "</p>";

echo "<h3>Step 2: Verify Section Assignment</h3>";
if (empty($_SESSION['teacher_sections'])) {
    echo "<p>❌ <strong>Action required:</strong> Assign sections to this teacher in admin panel or database</p>";
    echo "<p>💡 Set sections to something like: <code>A,C</code> or <code>B,D,E</code></p>";
} else {
    echo "<p>✅ Assigned sections: " . $_SESSION['teacher_sections'] . "</p>";
}

echo "<h3>Step 3: Test Form Submission</h3>";
echo "<p>1. Go to <code>teacher_panel/quizzes.php</code></p>";
echo "<p>2. Fill out the quiz form completely</p>";
echo "<p>3. Check browser console for JavaScript errors</p>";
echo "<p>4. Come back here to see the POST analysis</p>";

echo "</div>";

echo "<hr>";
echo "<p><em>Debug completed at: " . date('Y-m-d H:i:s') . "</em></p>";
?>

<style>
body {
    font-family: Arial, sans-serif;
    max-width: 1200px;
    margin: 20px auto;
    padding: 20px;
    background-color: #f9f9f9;
}
table {
    margin: 15px 0;
    border-collapse: collapse;
}
th {
    background-color: #007bff;
    color: white;
    text-align: left;
}
pre {
    overflow-x: auto;
    background: #f8f9fa;
    padding: 10px;
    border-radius: 5px;
}
code {
    background-color: #f8f9fa;
    padding: 2px 4px;
    border-radius: 3px;
}
</style>