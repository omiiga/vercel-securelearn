<?php
session_start();
include 'MARU-HTDOCS-SECURELEARN/assets/config.php';

// Simulate exact teacher session like login would set
$_SESSION['uid'] = 1;
$_SESSION['user_id'] = 1;
$_SESSION['role'] = 'teacher';
$_SESSION['teacher_id'] = '22-16-093';

echo "<h2>🔍 Focused Test: Missing Fields Debug</h2>";

echo "<h3>📋 Session Variables:</h3>";
echo "uid: " . ($_SESSION['uid'] ?? 'NOT SET') . "<br>";
echo "role: " . ($_SESSION['role'] ?? 'NOT SET') . "<br>";
echo "teacher_id: " . ($_SESSION['teacher_id'] ?? 'NOT SET') . "<br>";

// Test the exact query that fetchProfileDetails.php should use
echo "<h3>🔍 Testing Exact Query Logic:</h3>";

if(isset($_SESSION['role']) && $_SESSION['role'] == 'teacher') {
    echo "✅ Teacher role detected<br>";
    
    $teacher_id = $_SESSION['teacher_id'] ?? $_SESSION['uid'];
    echo "Using teacher_id: " . $teacher_id . "<br>";
    
    $query = "SELECT * FROM `teacher_info` WHERE `teacher_id`=? AND `status`='active'";
    $stmt = mysqli_prepare($conn, $query);
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "s", $teacher_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($result) > 0) {
            echo "✅ Found teacher record<br>";
            $row = mysqli_fetch_assoc($result);
            
            echo "<h4>🎯 Critical Fields Check:</h4>";
            echo "<table border='1' style='border-collapse: collapse;'>";
            echo "<tr><th>Field</th><th>Database Value</th><th>Is Empty?</th><th>Expected JS Value</th></tr>";
            
            $fields = [
                'subject' => $row['subject'] ?? null,
                'sections' => $row['sections'] ?? null,
                'phone' => $row['phone'] ?? null,
                'gender' => $row['gender'] ?? null
            ];
            
            foreach ($fields as $field => $value) {
                $isEmpty = ($value === null || $value === '' || $value === '0');
                $jsValue = '';
                
                if ($field === 'subject') {
                    $jsValue = $value ?? 'Not assigned';
                } elseif ($field === 'sections') {
                    $jsValue = $value ?? 'Not assigned';
                } elseif ($field === 'phone') {
                    $jsValue = $value ?? '';
                } elseif ($field === 'gender') {
                    $jsValue = $value ?? 'Not specified';
                }
                
                echo "<tr>";
                echo "<td><strong>$field</strong></td>";
                echo "<td>" . ($value === null ? 'NULL' : "'" . htmlspecialchars($value) . "'") . "</td>";
                echo "<td>" . ($isEmpty ? '❌ YES' : '✅ NO') . "</td>";
                echo "<td>'" . htmlspecialchars($jsValue) . "'</td>";
                echo "</tr>";
            }
            echo "</table>";
            
        } else {
            echo "❌ No teacher found with teacher_id: $teacher_id<br>";
        }
    } else {
        echo "❌ Failed to prepare statement<br>";
    }
} else {
    echo "❌ Not teacher role<br>";
}

// Now test the actual API call
echo "<h3>🧪 Testing Full API Call:</h3>";
$_POST['message'] = 'test';
$_SERVER['REQUEST_METHOD'] = 'POST';

ob_start();
include 'MARU-HTDOCS-SECURELEARN/assets/fetchProfileDetails.php';
$api_response = ob_get_clean();

$decoded = json_decode($api_response, true);
if ($decoded && $decoded['status'] === 'success') {
    echo "<h4>✅ API Success - Field Values:</h4>";
    echo "API subject: '" . ($decoded['subject'] ?? 'MISSING') . "'<br>";
    echo "API sections: '" . ($decoded['sections'] ?? 'MISSING') . "'<br>";  
    echo "API phone: '" . ($decoded['phone'] ?? 'MISSING') . "'<br>";
    echo "API gender: '" . ($decoded['gender'] ?? 'MISSING') . "'<br>";
} else {
    echo "❌ API Failed<br>";
    echo "Response: " . htmlspecialchars($api_response) . "<br>";
}
?>
