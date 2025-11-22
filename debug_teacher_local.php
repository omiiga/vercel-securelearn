<?php
session_start();
include 'assets/config.php';

echo "<h2>🔍 Debug: Teacher Settings API</h2>";

// Simulate teacher session like login sets it
$_SESSION['uid'] = 1;
$_SESSION['user_id'] = 1;
$_SESSION['role'] = 'teacher';
$_SESSION['teacher_id'] = '22-16-093';

echo "<h3>📋 Session Variables:</h3>";
echo "uid: " . ($_SESSION['uid'] ?? 'NOT SET') . "<br>";
echo "role: " . ($_SESSION['role'] ?? 'NOT SET') . "<br>";
echo "teacher_id: " . ($_SESSION['teacher_id'] ?? 'NOT SET') . "<br>";

// Test direct database query
echo "<h3>🔍 Direct Database Test:</h3>";
$query = "SELECT teacher_id, first_name, last_name, subject, sections, phone, gender, date_of_birth, status FROM `teacher_info` WHERE `teacher_id`='22-16-093'";
$result = mysqli_query($conn, $query);

if ($result && mysqli_num_rows($result) > 0) {
    $row = mysqli_fetch_assoc($result);
    echo "<strong>✅ Found Teacher in Database:</strong><br>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Field</th><th>Value</th><th>Empty?</th></tr>";
    
    foreach ($row as $field => $value) {
        $isEmpty = ($value === null || $value === '' || trim($value) === '');
        echo "<tr>";
        echo "<td><strong>$field</strong></td>";
        echo "<td>" . ($value === null ? 'NULL' : "'" . htmlspecialchars($value) . "'") . "</td>";
        echo "<td>" . ($isEmpty ? '❌ YES' : '✅ NO') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "❌ No teacher found in database<br>";
}

// Test the API call
echo "<h3>🧪 API Call Test:</h3>";
$_POST['message'] = 'test';
$_SERVER['REQUEST_METHOD'] = 'POST';

ob_start();
include 'assets/fetchProfileDetails.php';
$api_response = ob_get_clean();

echo "<h4>Raw API Response:</h4>";
echo "<pre>" . htmlspecialchars($api_response) . "</pre>";

$decoded = json_decode($api_response, true);
if ($decoded) {
    echo "<h4>📊 Parsed API Response:</h4>";
    
    if ($decoded['status'] === 'success') {
        echo "✅ <strong>API Status: SUCCESS</strong><br>";
        echo "Role: " . ($decoded['role'] ?? 'MISSING') . "<br><br>";
        
        echo "<strong>🎯 Critical Fields Check:</strong><br>";
        echo "subject: '" . ($decoded['subject'] ?? 'MISSING') . "'<br>";
        echo "sections: '" . ($decoded['sections'] ?? 'MISSING') . "'<br>";
        echo "phone: '" . ($decoded['phone'] ?? 'MISSING') . "'<br>";
        echo "gender: '" . ($decoded['gender'] ?? 'MISSING') . "'<br>";
        echo "teacher_id: '" . ($decoded['teacher_id'] ?? 'MISSING') . "'<br>";
        echo "first_name: '" . ($decoded['first_name'] ?? 'MISSING') . "'<br>";
        echo "last_name: '" . ($decoded['last_name'] ?? 'MISSING') . "'<br>";
        echo "date_of_birth: '" . ($decoded['date_of_birth'] ?? 'MISSING') . "'<br>";
        
        // Check if any are empty
        $empty_fields = [];
        if (empty($decoded['subject']) || $decoded['subject'] === 'Not assigned') $empty_fields[] = 'subject';
        if (empty($decoded['sections']) || $decoded['sections'] === 'Not assigned') $empty_fields[] = 'sections';
        if (empty($decoded['phone'])) $empty_fields[] = 'phone';
        if (empty($decoded['gender']) || $decoded['gender'] === 'Not specified') $empty_fields[] = 'gender';
        
        if (empty($empty_fields)) {
            echo "<br><strong>✅ All critical fields have values!</strong><br>";
        } else {
            echo "<br><strong>⚠️ Empty/default fields: " . implode(', ', $empty_fields) . "</strong><br>";
        }
        
    } else {
        echo "❌ <strong>API Status: ERROR</strong><br>";
        echo "Message: " . ($decoded['message'] ?? 'No message') . "<br>";
    }
} else {
    echo "❌ <strong>Failed to parse JSON response</strong><br>";
}

// Show all session data
echo "<h3>🔍 All Session Data:</h3>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";
?>
