<?php
/**
 * Teacher Name System Diagnostic Script
 * This script checks all components of the teacher name system
 * Run this in your browser to diagnose issues
 */

// Database Configuration
$host = 'localhost';
$dbname = '_sms';
$username = 'root';
$password = '';

$pdo = null;
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db_status = "✅ Connected";
    $db_error = null;
} catch(PDOException $e) {
    $db_status = "❌ Failed: " . $e->getMessage();
    $db_error = $e->getMessage();
    $pdo = null;
}

session_start();

// Test session variables
$session_status = [];
$session_vars = ['user_id', 'role', 'teacher_id', 'first_name', 'last_name', 'teacher_name'];

foreach ($session_vars as $var) {
    if (isset($_SESSION[$var])) {
        $session_status[$var] = $_SESSION[$var];
    } else {
        $session_status[$var] = null;
    }
}

// Test teacher info query
$teacher_data = null;
$teacher_error = null;
if ($pdo && isset($_SESSION['user_id'])) {
    try {
        $stmt = $pdo->prepare("SELECT id, teacher_id, first_name, last_name, subject, sections FROM teacher_info WHERE (id = ? OR teacher_id = ?) AND status = 'active' LIMIT 1");
        $stmt->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
        $teacher_data = $stmt->fetch();
        if ($teacher_data) {
            $teacher_status = "✅ Found: " . $teacher_data['first_name'] . " " . $teacher_data['last_name'];
        } else {
            $teacher_status = "❌ No teacher found for ID: " . $_SESSION['user_id'];
        }
    } catch(PDOException $e) {
        $teacher_status = "❌ Query failed: " . $e->getMessage();
        $teacher_error = $e->getMessage();
    }
} else {
    $teacher_status = "⚠️ Cannot query: No database connection or session";
}

// Test student_quizzes table
$quiz_table_status = null;
$quiz_columns = [];
if ($pdo) {
    try {
        $columns = $pdo->query("SHOW COLUMNS FROM student_quizzes");
        while ($column = $columns->fetch()) {
            $quiz_columns[] = $column['Field'];
        }
        $quiz_table_status = "✅ Table exists with " . count($quiz_columns) . " columns";
    } catch(PDOException $e) {
        $quiz_table_status = "❌ Table query failed: " . $e->getMessage();
    }
}

// Test recent quizzes
$recent_quizzes = [];
if ($pdo) {
    try {
        $stmt = $pdo->query("SELECT id, title, created_by_first_name, created_by_last_name, created_at FROM student_quizzes ORDER BY created_at DESC LIMIT 5");
        $recent_quizzes = $stmt->fetchAll();
    } catch(PDOException $e) {
        $recent_quizzes = [];
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Name System Diagnostic</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f8f9fa;
        }
        .container {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .status {
            padding: 12px 15px;
            border-radius: 5px;
            margin: 10px 0;
            font-weight: bold;
            border-left: 4px solid;
        }
        .status.success {
            background-color: #d4edda;
            color: #155724;
            border-color: #28a745;
        }
        .status.error {
            background-color: #f8d7da;
            color: #721c24;
            border-color: #dc3545;
        }
        .status.warning {
            background-color: #fff3cd;
            color: #856404;
            border-color: #ffc107;
        }
        .status.info {
            background-color: #d1ecf1;
            color: #0c5460;
            border-color: #17a2b8;
        }
        .grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin: 20px 0;
        }
        .card {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 20px;
        }
        .card h4 {
            margin-top: 0;
            color: #495057;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }
        th, td {
            padding: 8px 12px;
            text-align: left;
            border-bottom: 1px solid #dee2e6;
        }
        th {
            background-color: #f8f9fa;
            font-weight: 600;
        }
        .code {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 4px;
            font-family: 'Courier New', monospace;
            overflow-x: auto;
            border: 1px solid #e9ecef;
        }
        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: bold;
            margin: 2px;
        }
        .badge.success { background-color: #28a745; color: white; }
        .badge.error { background-color: #dc3545; color: white; }
        .badge.warning { background-color: #ffc107; color: #212529; }
    </style>
</head>
<body>
    <h1>🔍 Teacher Name System Diagnostic</h1>
    
    <div class="container">
        <h2>📊 System Overview</h2>
        <div class="grid">
            <div class="card">
                <h4>Database Connection</h4>
                <div class="status <?php echo strpos($db_status, '✅') !== false ? 'success' : 'error'; ?>">
                    <?php echo $db_status; ?>
                </div>
                <?php if ($db_error): ?>
                    <div class="code"><?php echo htmlspecialchars($db_error); ?></div>
                <?php endif; ?>
            </div>
            
            <div class="card">
                <h4>Teacher Data</h4>
                <div class="status <?php echo strpos($teacher_status, '✅') !== false ? 'success' : 'warning'; ?>">
                    <?php echo $teacher_status; ?>
                </div>
                <?php if ($teacher_data): ?>
                    <table>
                        <tr><th>ID</th><td><?php echo htmlspecialchars($teacher_data['id']); ?></td></tr>
                        <tr><th>Name</th><td><?php echo htmlspecialchars($teacher_data['first_name'] . ' ' . $teacher_data['last_name']); ?></td></tr>
                        <tr><th>Subject</th><td><?php echo htmlspecialchars($teacher_data['subject']); ?></td></tr>
                        <tr><th>Sections</th><td><?php echo htmlspecialchars($teacher_data['sections']); ?></td></tr>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="container">
        <h2>🔑 Session Variables</h2>
        <table>
            <thead>
                <tr>
                    <th>Variable</th>
                    <th>Status</th>
                    <th>Value</th>
                    <th>Required</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($session_status as $var => $value): ?>
                <tr>
                    <td><code>$_SESSION['<?php echo $var; ?>']</code></td>
                    <td>
                        <?php if ($value !== null): ?>
                            <span class="badge success">Set</span>
                        <?php else: ?>
                            <span class="badge error">Missing</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($value !== null): ?>
                            <code><?php echo htmlspecialchars($value); ?></code>
                        <?php else: ?>
                            <em>Not set</em>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (in_array($var, ['user_id', 'role'])): ?>
                            <span class="badge error">Required</span>
                        <?php else: ?>
                            <span class="badge warning">Optional</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <?php if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'teacher'): ?>
        <div class="status error">
            <strong>⚠️ Authentication Issue:</strong> Teacher session not properly set. 
            Please ensure you are logged in as a teacher.
        </div>
        <?php endif; ?>
    </div>

    <div class="container">
        <h2>📚 Quiz Database Structure</h2>
        <div class="status <?php echo strpos($quiz_table_status, '✅') !== false ? 'success' : 'error'; ?>">
            <?php echo $quiz_table_status; ?>
        </div>
        
        <?php if (!empty($quiz_columns)): ?>
        <h4>Table Columns:</h4>
        <div style="display: flex; flex-wrap: wrap; gap: 5px;">
            <?php foreach ($quiz_columns as $column): ?>
                <span class="badge <?php echo in_array($column, ['created_by_first_name', 'created_by_last_name']) ? 'success' : 'info'; ?>">
                    <?php echo htmlspecialchars($column); ?>
                </span>
            <?php endforeach; ?>
        </div>
        
        <h4>Teacher Name Columns Check:</h4>
        <?php if (in_array('created_by_first_name', $quiz_columns) && in_array('created_by_last_name', $quiz_columns)): ?>
            <div class="status success">✅ Teacher name columns exist</div>
        <?php else: ?>
            <div class="status error">❌ Missing teacher name columns</div>
        <?php endif; ?>
        <?php endif; ?>
    </div>

    <div class="container">
        <h2>📝 Recent Quizzes</h2>
        <?php if (empty($recent_quizzes)): ?>
            <div class="status info">No quizzes found in database</div>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Title</th>
                        <th>Created By</th>
                        <th>Created At</th>
                        <th>Teacher Attribution</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_quizzes as $quiz): ?>
                    <tr>
                        <td><?php echo $quiz['id']; ?></td>
                        <td><?php echo htmlspecialchars($quiz['title']); ?></td>
                        <td><?php echo htmlspecialchars($quiz['created_by_first_name'] . ' ' . $quiz['created_by_last_name']); ?></td>
                        <td><?php echo $quiz['created_at']; ?></td>
                        <td>
                            <?php if (!empty($quiz['created_by_first_name']) && !empty($quiz['created_by_last_name'])): ?>
                                <span class="badge success">✅ Has Names</span>
                            <?php else: ?>
                                <span class="badge error">❌ Missing Names</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <div class="container">
        <h2>🧪 System Components Test</h2>
        
        <h3>1. Teacher Panel (quizzes.php)</h3>
        <div class="status info">
            <strong>Test:</strong> Open teacher_panel/quizzes.php and check:
            <ul>
                <li>Page loads without errors</li>
                <li>Session variables are accessible</li>
                <li>Teacher name extraction works</li>
                <li>Hidden input fields are populated</li>
            </ul>
        </div>
        
        <h3>2. API Endpoint (get_student_quizzes.php)</h3>
        <div class="code">
            // Test API directly:
            student_panel/api/get_student_quizzes.php
            
            // Expected fields in response:
            {
              "status": "success",
              "quizzes": [{
                "id": 1,
                "title": "Quiz Title",
                "assigned_by": "Teacher Full Name",
                "created_by_first_name": "Teacher",
                "created_by_last_name": "Name"
              }]
            }
        </div>
        
        <h3>3. Student Panel (enhanced_modules.php)</h3>
        <div class="status info">
            <strong>Test:</strong> Open student_panel/enhanced_modules.php and check:
            <ul>
                <li>Quiz cards display teacher attribution</li>
                <li>Teacher badges are visible</li>
                <li>Fallback text works for missing data</li>
            </ul>
        </div>
    </div>

    <div class="container">
        <h2>🎯 Recommendations</h2>
        
        <?php if ($pdo && $teacher_data): ?>
            <div class="status success">
                <strong>✅ System Ready:</strong> All components appear to be working correctly.
                <br><br>
                <strong>Next Steps:</strong>
                <ol>
                    <li>Create a test quiz via teacher_panel/quizzes.php</li>
                    <li>Verify quiz appears in student panel with teacher name</li>
                    <li>Check browser console for any JavaScript errors</li>
                </ol>
            </div>
        <?php elseif (!$pdo): ?>
            <div class="status error">
                <strong>❌ Database Issue:</strong> Cannot connect to database. Check your MySQL connection settings.
            </div>
        <?php elseif (!$teacher_data): ?>
            <div class="status warning">
                <strong>⚠️ Teacher Data Missing:</strong> Teacher information not found in database.
                <br><br>
                <strong>Solutions:</strong>
                <ol>
                    <li>Ensure teacher is properly registered in teacher_info table</li>
                    <li>Check teacher status is 'active'</li>
                    <li>Verify user_id matches teacher_info record</li>
                </ol>
            </div>
        <?php endif; ?>
        
        <h3>Common Issues:</h3>
        <ul>
            <li><strong>Session not set:</strong> Login as teacher first</li>
            <li><strong>Database error:</strong> Check MySQL connection and table structure</li>
            <li><strong>Missing columns:</strong> Run database migration script</li>
            <li><strong>JavaScript errors:</strong> Check browser console during quiz creation</li>
        </ul>
    </div>

    <div class="container">
        <h2>🔧 Quick Fix Commands</h2>
        <div class="code">
-- Add missing columns to student_quizzes table:
ALTER TABLE student_quizzes 
ADD COLUMN created_by_first_name varchar(100) NOT NULL DEFAULT 'Teacher',
ADD COLUMN created_by_last_name varchar(100) NOT NULL DEFAULT 'User';

-- Update existing quizzes with default teacher:
UPDATE student_quizzes 
SET created_by_first_name = 'System',
    created_by_last_name = 'Administrator'
WHERE created_by_first_name = '' OR created_by_last_name = '';

-- Check teacher data:
SELECT * FROM teacher_info WHERE status = 'active' LIMIT 5;
        </div>
    </div>
</body>
</html>