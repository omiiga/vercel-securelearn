<?php
/**
 * Module Scanner Setup Script - Windows Compatible Version
 * One-time setup to configure and test the module auto scanner
 */

$BASE_DIR = dirname(__FILE__);
$SCANNER_SCRIPT = $BASE_DIR . '/module_auto_scanner_windows.php';
$CONTROLLER_SCRIPT = $BASE_DIR . '/module_scanner_controller_windows.php';
$MODULES_DIR = $BASE_DIR . '/modules';

echo "=== Module Auto Scanner Setup (Windows Compatible) ===\n\n";

// Check PHP CLI availability
if (php_sapi_name() !== 'cli') {
    echo "❌ This setup script must be run from command line\n";
    echo "Usage: php scanner_setup_windows.php\n";
    exit(1);
}

echo "✅ Running from CLI\n";
echo "✅ Platform: " . PHP_OS_FAMILY . "\n";

// Check required PHP extensions (Windows compatible)
$required_extensions = ['pdo', 'pdo_mysql'];
$optional_extensions = ['pcntl', 'posix']; // These are optional for Windows
$missing_extensions = [];

foreach ($required_extensions as $ext) {
    if (!extension_loaded($ext)) {
        $missing_extensions[] = $ext;
    }
}

if (!empty($missing_extensions)) {
    echo "❌ Missing PHP extensions: " . implode(', ', $missing_extensions) . "\n";
    echo "Please install these extensions before proceeding.\n";
    exit(1);
}

echo "✅ Required PHP extensions available\n";

// Check optional extensions
$missing_optional = [];
foreach ($optional_extensions as $ext) {
    if (!extension_loaded($ext)) {
        $missing_optional[] = $ext;
    }
}

if (!empty($missing_optional)) {
    echo "⚠️  Optional extensions not available: " . implode(', ', $missing_optional) . "\n";
    echo "   This is normal for Windows/XAMPP and won't affect functionality.\n";
} else {
    echo "✅ Optional extensions available\n";
}

// Check if files exist
if (!file_exists($SCANNER_SCRIPT)) {
    echo "❌ Scanner script not found: $SCANNER_SCRIPT\n";
    exit(1);
}

echo "✅ Scanner script found\n";

if (!file_exists($CONTROLLER_SCRIPT)) {
    echo "❌ Controller script not found: $CONTROLLER_SCRIPT\n";
    exit(1);
}

echo "✅ Controller script found\n";

// Check modules directory
if (!is_dir($MODULES_DIR)) {
    echo "⚠️  Modules directory not found: $MODULES_DIR\n";
    echo "Creating modules directory...\n";
    
    if (!mkdir($MODULES_DIR, 0755, true)) {
        echo "❌ Failed to create modules directory\n";
        exit(1);
    }
    
    echo "✅ Modules directory created\n";
} else {
    echo "✅ Modules directory exists\n";
}

// Check directory permissions
if (!is_writable($BASE_DIR)) {
    echo "❌ Base directory is not writable: $BASE_DIR\n";
    echo "Please ensure the web server has write permissions.\n";
    exit(1);
}

echo "✅ Directory permissions OK\n";

// Test database connection
echo "Testing database connection...\n";

$host = 'localhost';
$dbname = '_sms';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Database connection successful\n";
    
    // Check if modules table exists
    $result = $pdo->query("SHOW TABLES LIKE 'modules'");
    if ($result->rowCount() > 0) {
        echo "✅ Modules table exists\n";
        
        // Check table structure
        $columns = $pdo->query("SHOW COLUMNS FROM modules")->fetchAll(PDO::FETCH_COLUMN);
        $required_columns = ['id', 'module_folder_name', 'file_name', 'alias', 'file_path', 'status_flag', 'created_at', 'updated_at'];
        
        $missing_columns = array_diff($required_columns, $columns);
        if (empty($missing_columns)) {
            echo "✅ Table structure is correct\n";
        } else {
            echo "⚠️  Missing columns in modules table: " . implode(', ', $missing_columns) . "\n";
            echo "The scanner will attempt to fix this automatically.\n";
        }
    } else {
        echo "⚠️  Modules table doesn't exist - will be created automatically\n";
    }
    
} catch (PDOException $e) {
    echo "❌ Database connection failed: " . $e->getMessage() . "\n";
    echo "Please check your database configuration in the scanner script.\n";
    exit(1);
}

// Create sample modules for testing
echo "\nCreating sample test modules...\n";

$test_modules = [
    'TestFolder1' => [
        'index.php' => '<?php echo "Test Module 1 - Home"; ?>',
        'level1.php' => '<?php echo "Test Module 1 - Level 1"; ?>',
    ],
    'TestFolder2' => [
        'index.php' => '<?php echo "Test Module 2 - Home"; ?>',
        'advanced.php' => '<?php echo "Test Module 2 - Advanced"; ?>',
    ]
];

foreach ($test_modules as $folder => $files) {
    $folder_path = $MODULES_DIR . '/' . $folder;
    
    if (!is_dir($folder_path)) {
        if (!mkdir($folder_path, 0755, true)) {
            echo "❌ Failed to create test folder: $folder_path\n";
            continue;
        }
    }
    
    foreach ($files as $filename => $content) {
        $file_path = $folder_path . '/' . $filename;
        if (!file_exists($file_path)) {
            file_put_contents($file_path, $content);
            echo "✅ Created test file: $folder/$filename\n";
        }
    }
}

// Test basic functionality
echo "\nTesting basic scanner functionality...\n";

try {
    // Test the directory scanning function
    $test_scan_result = testDirectoryScanning($MODULES_DIR);
    echo "✅ Directory scanning test passed - found {$test_scan_result['count']} test modules\n";
    
    // Test database operations
    $test_db_result = testDatabaseOperations($pdo);
    echo "✅ Database operations test passed\n";
    
} catch (Exception $e) {
    echo "❌ Functionality test failed: " . $e->getMessage() . "\n";
    exit(1);
}

// Create batch files for easy Windows management
createWindowsBatchFiles($BASE_DIR, $SCANNER_SCRIPT, $CONTROLLER_SCRIPT);

echo "\n=== Setup Complete ===\n\n";
echo "✅ All checks passed!\n\n";

echo "WINDOWS USAGE OPTIONS:\n\n";

echo "1. Web Interface (Recommended):\n";
echo "   Open: http://localhost/your-project/module_scanner_controller_windows.php\n\n";

echo "2. Command Line (Foreground):\n";
echo "   C:\\xampp\\php\\php.exe module_auto_scanner_windows.php\n\n";

echo "3. Command Line (Background):\n";
echo "   start /B C:\\xampp\\php\\php.exe module_auto_scanner_windows.php 10\n\n";

echo "4. Using Batch Files (Created for you):\n";
echo "   start_scanner.bat - Start the scanner\n";
echo "   stop_scanner.bat - Stop the scanner\n\n";

echo "CONFIGURATION:\n";
echo "- Scan interval: Default 10 seconds (configurable)\n";
echo "- Modules directory: $MODULES_DIR\n";
echo "- Log file: module_scanner.log\n";
echo "- PID file: module_scanner.pid\n\n";

echo "The scanner will automatically:\n";
echo "- Detect new modules and add them to the database\n";
echo "- Remove database entries for deleted modules\n";
echo "- Update module information if files are moved/renamed\n";
echo "- Generate appropriate aliases for modules\n";
echo "- Log all activities for monitoring\n\n";

echo "NEXT STEPS:\n";
echo "1. Open the web controller in your browser\n";
echo "2. Click 'Start Scanner' to begin automatic monitoring\n";
echo "3. Add some test modules to your modules folder\n";
echo "4. Watch the log to see them being automatically detected!\n\n";

echo "Happy module scanning on Windows! 🚀\n";

/**
 * Test directory scanning functionality
 */
function testDirectoryScanning($modulesDir) {
    if (!is_dir($modulesDir)) {
        throw new Exception("Modules directory not found: $modulesDir");
    }
    
    $count = 0;
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($modulesDir, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::LEAVES_ONLY
    );
    
    foreach ($iterator as $file) {
        if ($file->isFile() && in_array(strtolower($file->getExtension()), ['php', 'html', 'htm'])) {
            $count++;
        }
    }
    
    return ['count' => $count];
}

/**
 * Test database operations
 */
function testDatabaseOperations($pdo) {
    // Test simple query
    $result = $pdo->query("SELECT COUNT(*) FROM modules");
    if (!$result) {
        throw new Exception("Failed to query modules table");
    }
    
    return true;
}

/**
 * Create Windows batch files for easy management
 */
function createWindowsBatchFiles($baseDir, $scannerScript, $controllerScript) {
    echo "Creating Windows batch files for easy management...\n";
    
    // Start scanner batch file
    $startBatch = "@echo off\n";
    $startBatch .= "echo Starting Module Scanner...\n";
    $startBatch .= "cd /d \"$baseDir\"\n";
    $startBatch .= "start /B C:\\xampp\\php\\php.exe \"$scannerScript\" 10\n";
    $startBatch .= "echo Scanner started in background!\n";
    $startBatch .= "pause\n";
    
    file_put_contents($baseDir . '/start_scanner.bat', $startBatch);
    
    // Stop scanner batch file
    $stopBatch = "@echo off\n";
    $stopBatch .= "echo Stopping Module Scanner...\n";
    $stopBatch .= "cd /d \"$baseDir\"\n";
    $stopBatch .= "if exist module_scanner.pid (\n";
    $stopBatch .= "    set /p PID=<module_scanner.pid\n";
    $stopBatch .= "    taskkill /F /PID %PID% 2>NUL\n";
    $stopBatch .= "    del module_scanner.pid 2>NUL\n";
    $stopBatch .= "    echo Scanner stopped!\n";
    $stopBatch .= ") else (\n";
    $stopBatch .= "    echo Scanner is not running.\n";
    $stopBatch .= ")\n";
    $stopBatch .= "pause\n";
    
    file_put_contents($baseDir . '/stop_scanner.bat', $stopBatch);
    
    // Open web interface batch file
    $webBatch = "@echo off\n";
    $webBatch .= "echo Opening Module Scanner Web Interface...\n";
    $webBatch .= "start http://localhost/MARU-HTDOCS-SECURELEARN/module_scanner_controller_windows.php\n";
    
    file_put_contents($baseDir . '/open_web_interface.bat', $webBatch);
    
    echo "✅ Created batch files:\n";
    echo "   - start_scanner.bat (Start the scanner)\n";
    echo "   - stop_scanner.bat (Stop the scanner)\n";
    echo "   - open_web_interface.bat (Open web controller)\n";
}
?>