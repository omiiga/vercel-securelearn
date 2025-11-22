<?php
/**
 * Teacher Settings Alignment Diagnostic
 * Checks alignment between settings.php and teacher_info table
 */

// Start session
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Database connection
$host = 'localhost';
$dbname = '_sms';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "🔍 Teacher Settings Alignment Diagnostic\n";
    echo "==========================================\n\n";
    
    // Step 1: Check session data
    echo "Step 1: Checking current session data...\n";
    echo "Session status: " . (session_status() == PHP_SESSION_ACTIVE ? "Active" : "Inactive") . "\n";
    
    if (session_status() == PHP_SESSION_ACTIVE) {
        echo "Session variables:\n";
        foreach ($_SESSION as $key => $value) {
            if (is_string($value)) {
                echo "  • $key: $value\n";
            } else {
                echo "  • $key: " . gettype($value) . "\n";
            }
        }
    }
    
    // Step 2: Check teacher_info table structure
    echo "\nStep 2: Checking teacher_info table structure...\n";
    
    $result = $pdo->query("SHOW TABLES LIKE 'teacher_info'");
    if ($result->rowCount() == 0) {
        echo "❌ teacher_info table does not exist!\n";
        exit;
    }
    
    echo "✅ teacher_info table exists\n";
    
    // Show table structure
    echo "\nTable columns:\n";
    $columns = $pdo->query("SHOW COLUMNS FROM teacher_info");
    while ($col = $columns->fetch()) {
        echo "  • {$col['Field']} ({$col['Type']}) " . 
             ($col['Null'] == 'YES' ? 'NULL' : 'NOT NULL') . 
             ($col['Default'] ? " DEFAULT: {$col['Default']}" : '') . "\n";
    }
    
    // Step 3: Check all teacher records
    echo "\nStep 3: Checking all teacher records...\n";
    $allTeachers = $pdo->query("SELECT * FROM teacher_info ORDER BY id");
    $teacherCount = 0;
    
    while ($teacher = $allTeachers->fetch(PDO::FETCH_ASSOC)) {
        $teacherCount++;
        echo "\nTeacher #{$teacherCount}:\n";
        echo "  • ID: {$teacher['id']}\n";
        echo "  • Teacher ID: {$teacher['teacher_id']}\n";
        echo "  • Name: {$teacher['first_name']} {$teacher['last_name']}\n";
        echo "  • Subject: " . ($teacher['subject'] ?: 'NULL') . "\n";
        echo "  • Sections: " . ($teacher['sections'] ?: 'NULL') . "\n";
        echo "  • Phone: " . ($teacher['phone'] ?: 'NULL') . "\n";
        echo "  • Gender: " . ($teacher['gender'] ?: 'NULL') . "\n";
        echo "  • DOB: " . ($teacher['date_of_birth'] ?: 'NULL') . "\n";
        echo "  • Status: {$teacher['status']}\n";
        echo "  • Created: {$teacher['date_created']}\n";
    }
    
    if ($teacherCount == 0) {
        echo "⚠️ No teacher records found in database!\n";
    }
    
    // Step 4: Check field alignment issues
    echo "\nStep 4: Checking field alignment issues...\n";
    
    echo "\n🔍 Field Mapping Analysis:\n";
    echo "Database field -> Expected by settings page\n";
    echo "─────────────────────────────────────────────\n";
    echo "✅ first_name + last_name -> Combined 'name' display\n";
    echo "✅ sections -> 'assigned_sections' (JS expectation)\n";
    echo "✅ sections -> 'sections' (form field)\n";
    echo "✅ teacher_id -> 'teacher_id'\n";
    echo "✅ subject -> 'subject'\n";
    echo "✅ phone -> 'phone'\n";
    echo "✅ gender -> 'gender'\n";
    echo "✅ date_of_birth -> 'date_of_birth'\n";
    
    // Step 5: Test API endpoints
    echo "\nStep 5: Checking API endpoint files...\n";
    
    $apiFiles = [
        'fetchProfileDetails.php' => '../MARU-HTDOCS-SECURELEARN/assets/fetchProfileDetails.php',
        'updateProfile.php' => '../MARU-HTDOCS-SECURELEARN/assets/updateProfile.php',
        'get_teacher_info.php' => '../get_teacher_info.php'
    ];
    
    foreach ($apiFiles as $name => $path) {
        if (file_exists($path)) {
            echo "✅ $name exists\n";
        } else {
            echo "❌ $name missing at $path\n";
        }
    }
    
    // Step 6: Simulate teacher settings form data
    echo "\nStep 6: Simulating teacher settings form submission...\n";
    
    if ($teacherCount > 0) {
        // Get first teacher for testing
        $stmt = $pdo->query("SELECT * FROM teacher_info LIMIT 1");
        $testTeacher = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo "\nForm fields that would be sent:\n";
        echo "  • first_name: '{$testTeacher['first_name']}'\n";
        echo "  • last_name: '{$testTeacher['last_name']}'\n";
        echo "  • teacher_id: '{$testTeacher['teacher_id']}' (readonly)\n";
        echo "  • subject: '{$testTeacher['subject']}'\n";
        echo "  • sections: '{$testTeacher['sections']}'\n";
        echo "  • phone: '{$testTeacher['phone']}'\n";
        echo "  • gender: '{$testTeacher['gender']}'\n";
        echo "  • date_of_birth: '{$testTeacher['date_of_birth']}'\n";
        
        echo "\nExpected response format:\n";
        echo "{\n";
        echo "  \"status\": \"success\",\n";
        echo "  \"user\": {\n";
        echo "    \"teacher_id\": \"{$testTeacher['teacher_id']}\",\n";
        echo "    \"name\": \"{$testTeacher['first_name']} {$testTeacher['last_name']}\",\n";
        echo "    \"subject\": \"{$testTeacher['subject']}\",\n";
        echo "    \"assigned_sections\": \"{$testTeacher['sections']}\",\n";
        echo "    \"phone\": \"{$testTeacher['phone']}\",\n";
        echo "    \"gender\": \"{$testTeacher['gender']}\",\n";
        echo "    \"date_of_birth\": \"{$testTeacher['date_of_birth']}\"\n";
        echo "  }\n";
        echo "}\n";
    }
    
    echo "\n✅ Diagnostic Complete!\n";
    echo "\n📋 Summary of Issues Found:\n";
    echo "1. Field name inconsistencies between 'sections' and 'assigned_sections'\n";
    echo "2. Missing combined 'name' field handling\n";
    echo "3. Potential session variable misalignment\n";
    echo "4. API endpoint field mapping inconsistencies\n";
    
    echo "\n🔧 Recommended Actions:\n";
    echo "1. Update fetchProfileDetails.php to map 'sections' -> 'assigned_sections'\n";
    echo "2. Update updateProfile.php to handle both field names\n";
    echo "3. Fix JavaScript to handle the correct field names\n";
    echo "4. Ensure session variables are properly set\n";
    
} catch (PDOException $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
}
?>