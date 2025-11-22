<?php
/**
 * Scanner Diagnostic Tool
 * Tests all components to identify the startup issue
 */

echo "=== Module Scanner Diagnostic Tool ===\n\n";

$BASE_DIR = dirname(__FILE__);
$SCANNER_SCRIPT = $BASE_DIR . '/module_auto_scanner_windows.php';
$MODULES_DIR = $BASE_DIR . '/modules';
$LOG_FILE = $BASE_DIR . '/module_scanner.log';
$PID_FILE = $BASE_DIR . '/module_scanner.pid';

// Test 1: Check file existence
echo "1. File Existence Tests:\n";
echo "   Scanner script: " . (file_exists($SCANNER_SCRIPT) ? "✅ EXISTS" : "❌ MISSING") . " ($SCANNER_SCRIPT)\n";
echo "   Modules dir: " . (is_dir($MODULES_DIR) ? "✅ EXISTS" : "❌ MISSING") . " ($MODULES_DIR)\n";
echo "   Base dir writable: " . (is_writable($BASE_DIR) ? "✅ YES" : "❌ NO") . " ($BASE_DIR)\n\n";

// Test 2: Database connection
echo "2. Database Connection Test:\n";
try {
    $pdo = new PDO("mysql:host=localhost;dbname=_sms", 'root', '');
    echo "   Database: ✅ CONNECTED\n";
    
    // Check if modules table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'modules'");
    if ($stmt->rowCount() > 0) {
        echo "   Modules table: ✅ EXISTS\n";
    } else {
        echo "   Modules table: ❌ MISSING\n";
    }
} catch (Exception $e) {
    echo "   Database: ❌ FAILED - " . $e->getMessage() . "\n";
}
echo "\n";

// Test 3: Try to run scanner with basic syntax check
echo "3. Scanner Script Syntax Test:\n";
$output = [];
$return_code = 0;
exec("php -l \"$SCANNER_SCRIPT\" 2>&1", $output, $return_code);
if ($return_code === 0) {
    echo "   Syntax: ✅ VALID\n";
} else {
    echo "   Syntax: ❌ ERRORS\n";
    foreach ($output as $line) {
        echo "   Error: $line\n";
    }
}
echo "\n";

// Test 4: Try to run scanner for 5 seconds to see what happens
echo "4. Scanner Execution Test:\n";
echo "   Attempting to run scanner for 5 seconds...\n";

// Find PHP path
function getPhpPath() {
    $possible_paths = [
        'C:\\xampp\\php\\php.exe',
        'C:\\xampp7\\php\\php.exe',
        'D:\\xampp\\php\\php.exe',
        'E:\\xampp\\php\\php.exe'
    ];
    
    foreach ($possible_paths as $path) {
        if (file_exists($path)) {
            return $path;
        }
    }
    return 'php';
}

$php_path = getPhpPath();
echo "   Using PHP: $php_path\n";

// Clear any existing PID file
if (file_exists($PID_FILE)) {
    unlink($PID_FILE);
}

// Start scanner with timeout
$command = "\"$php_path\" \"$SCANNER_SCRIPT\" 5";
echo "   Command: $command\n";

// Execute and capture output
$output = [];
$return_code = 0;
exec("$command 2>&1", $output, $return_code);

echo "   Return code: $return_code\n";
echo "   Output:\n";
foreach ($output as $line) {
    echo "   > $line\n";
}

// Check if log file was created/updated
if (file_exists($LOG_FILE)) {
    echo "\n   Log file contents:\n";
    $log_lines = file($LOG_FILE, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $recent_lines = array_slice($log_lines, -5); // Last 5 lines
    foreach ($recent_lines as $line) {
        echo "   LOG: $line\n";
    }
} else {
    echo "\n   Log file: ❌ NOT CREATED\n";
}

echo "\n=== Diagnostic Complete ===\n";
?>