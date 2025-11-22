<?php
/**
 * Teacher Sections Diagnostic Script
 * 
 * This script helps diagnose why teacher sections aren't showing correctly
 * in the quiz management form.
 */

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

// Start session to check current teacher
session_start();

// Show current session data
echo "<h2>🔍 Current Session Data</h2>";
echo "<table border='1' cellpadding='8'>";
echo "<tr><th>Session Variable</th><th>Value</th></tr>";
foreach ($_SESSION as $key => $value) {
    if (strpos($key, 'teacher') === 0 || strpos($key, 'uid') === 0 || strpos($key, 'role') === 0) {
        echo "<tr><td><strong>$key</strong></td><td>" . htmlspecialchars($value) . "</td></tr>";
    }
}
echo "</table>";

// Check all teachers in database
echo "<h2>📊 All Teachers in Database</h2>";
$teachers = $pdo->query("SELECT id, teacher_id, first_name, last_name, subject, sections, status FROM teacher_info ORDER BY id")->fetchAll();

echo "<table border='1' cellpadding='8'>";
echo "<tr><th>ID</th><th>Teacher ID</th><th>Name</th><th>Subject</th><th>Sections</th><th>Status</th></tr>";
foreach ($teachers as $teacher) {
    $sections_display = empty($teacher['sections']) ? '<span style="color:red">❌ EMPTY</span>' : $teacher['sections'];
    echo "<tr>";
    echo "<td>{$teacher['id']}</td>";
    echo "<td>{$teacher['teacher_id']}</td>";
    echo "<td>{$teacher['first_name']} {$teacher['last_name']}</td>";
    echo "<td>{$teacher['subject']}</td>";
    echo "<td>$sections_display</td>";
    echo "<td>{$teacher['status']}</td>";
    echo "</tr>";
}
echo "</table>";

// Parse current teacher's sections if logged in
if (isset($_SESSION['uid']) && $_SESSION['role'] === 'teacher') {
    echo "<h2>🎯 Current Teacher Section Analysis</h2>";
    
    $teacher_id = $_SESSION['uid'];
    $stmt = $pdo->prepare("SELECT teacher_id, first_name, last_name, subject, sections FROM teacher_info WHERE id = ?");
    $stmt->execute([$teacher_id]);
    $teacher = $stmt->fetch();
    
    if ($teacher) {
        echo "<p><strong>Teacher:</strong> {$teacher['first_name']} {$teacher['last_name']}</p>";
        echo "<p><strong>Teacher ID:</strong> {$teacher['teacher_id']}</p>";
        echo "<p><strong>Subject:</strong> {$teacher['subject']}</p>";
        echo "<p><strong>Sections in DB:</strong> <code>" . htmlspecialchars($teacher['sections'] ?? 'NULL') . "</code></p>";
        
        // Parse sections like the quiz system does
        $current_teacher_sections = $teacher['sections'] ?? '';
        $assigned_sections = [];
        
        if (!empty($current_teacher_sections)) {
            $sections_raw = str_replace(['|', ';'], ',', $current_teacher_sections);
            $assigned_sections = array_map('trim', explode(',', $sections_raw));
            $assigned_sections = array_filter($assigned_sections);
            
            echo "<p><strong>Parsed Sections:</strong> " . implode(', ', $assigned_sections) . "</p>";
            echo "<p><strong>Assigned Sections Count:</strong> " . count($assigned_sections) . "</p>";
        } else {
            echo "<p style='color:red'><strong>❌ NO SECTIONS ASSIGNED!</strong></p>";
        }
        
        // Show what the frontend will receive
        echo "<h3>📋 JavaScript Section Filter</h3>";
        $assigned_sections_js = json_encode($assigned_sections);
        echo "<p><strong>JSON for JavaScript:</strong> <code>$assigned_sections_js</code></p>";
        
        // Show all available sections vs filtered
        $all_sections = ['A', 'B', 'C', 'D', 'E'];
        echo "<h3>🔄 Section Comparison</h3>";
        echo "<table border='1' cellpadding='8'>";
        echo "<tr><th>Section</th><th>Available</th><th>User Can Access</th></tr>";
        foreach ($all_sections as $section) {
            $can_access = in_array($section, $assigned_sections) ? '✅ YES' : '❌ NO';
            $color = in_array($section, $assigned_sections) ? 'green' : 'red';
            echo "<tr><td><strong>$section</strong></td><td>✅ YES</td><td style='color:$color'><strong>$can_access</strong></td></tr>";
        }
        echo "</table>";
        
    } else {
        echo "<p style='color:red'>❌ Teacher not found in database!</p>";
    }
} else {
    echo "<p><em>⚠️ Not logged in as teacher. Please log in first to see analysis.</em></p>";
}

echo "<h2>🔧 Fix Instructions</h2>";
echo "<div style='background-color: #f8f9fa; padding: 15px; border-radius: 5px;'>";
echo "<h3>Recommended Actions:</h3>";
echo "<ol>";
echo "<li><strong>If sections are empty:</strong> Use the admin panel or database to assign sections to teachers</li>";
echo "<li><strong>If sections exist but form still shows all:</strong> Check the JavaScript section filtering in quizzes.php</li>";
echo "<li><strong>If you're not logged in:</strong> Login as a teacher to see your specific section assignments</li>";
echo "</ol>";
echo "</div>";

?>

<style>
body {
    font-family: Arial, sans-serif;
    max-width: 1200px;
    margin: 20px auto;
    padding: 20px;
    background-color: #f5f5f5;
}
table {
    width: 100%;
    margin: 10px 0;
    background-color: white;
    border-collapse: collapse;
}
th {
    background-color: #007bff;
    color: white;
}
code {
    background-color: #f8f9fa;
    padding: 2px 6px;
    border-radius: 3px;
    font-family: monospace;
}
</style>