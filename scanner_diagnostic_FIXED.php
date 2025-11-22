<?php
/**
 * Scanner Diagnostic Tool - FIXED VERSION
 * Tests all components to identify the startup issue
 */

echo "=== Module Scanner Diagnostic Tool (FIXED) ===\n\n";

$BASE_DIR = dirname(__FILE__);
$SCANNER_SCRIPT = $BASE_DIR . '/module_auto_scanner_windows.php';
$MODULES_DIR = $BASE_DIR . '/modules';
$LOG_FILE = $BASE_DIR . '/module_scanner.log';
$PID_FILE = $BASE_DIR . '/module_scanner.pid';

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

// Test 1: Check file existence
echo "1. File Existence Tests:\n";
echo "   Scanner script: " . (file_exists($SCANNER_SCRIPT) ? "✅ EXISTS" : "❌ MISSING") . " ($SCANNER_SCRIPT)\n";
echo "   Modules dir: " . (is_dir($MODULES_DIR) ? "✅ EXISTS" : "❌ MISSING") . " ($MODULES_DIR)\n";
echo "   Base dir writable: " . (is_writable($BASE_DIR) ? "✅ YES" : "❌ NO") . " ($BASE_DIR)\n";
echo "   PHP executable: " . (file_exists($php_path) ? "✅ EXISTS" : "❌ MISSING") . " ($php_path)\n\n";

// Test 2: Database connection
echo "2. Database Connection Test:\n";
try {
    $pdo = new PDO("mysql:host=localhost;dbname=_sms", 'root', '');
    echo "   Database: ✅ CONNECTED\n";
    
    // Check if modules table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'modules'");
    if ($stmt->rowCount() > 0) {
        echo "   Modules table: ✅ EXISTS\n";
        
        // Count existing modules
        $stmt = $pdo->query("SELECT COUNT(*) FROM modules");
        $count = $stmt->fetchColumn();
        echo "   Current modules in database: $count\n";
    } else {
        echo "   Modules table: ❌ MISSING\n";
    }
} catch (Exception $e) {
    echo "   Database: ❌ FAILED - " . $e->getMessage() . "\n";
}
echo "\n";

// Test 3: Try to run scanner with basic syntax check
echo "3. Scanner Script Syntax Test:\n";
echo "   Using PHP: $php_path\n";

$output = [];
$return_code = 0;
exec("\"$php_path\" -l \"$SCANNER_SCRIPT\" 2>&1", $output, $return_code);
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

echo "   Using PHP: $php_path\n";

// Clear any existing PID file
if (file_exists($PID_FILE)) {
    unlink($PID_FILE);
    echo "   Cleared existing PID file\n";
}

// Clear any existing log entries for this test
if (file_exists($LOG_FILE)) {
    $existing_size = filesize($LOG_FILE);
    echo "   Log file exists, current size: $existing_size bytes\n";
} else {
    echo "   No existing log file\n";
}

// Test direct execution (foreground)
echo "\n   Test 4a: Direct Execution (Foreground)\n";
$command = "\"$php_path\" \"$SCANNER_SCRIPT\" 5";
echo "   Command: $command\n";

$start_time = time();
$output = [];
$return_code = 0;

// Use proc_open for better control
$descriptorspec = array(
    0 => array("pipe", "r"),  // stdin
    1 => array("pipe", "w"),  // stdout 
    2 => array("pipe", "w")   // stderr
);

$process = proc_open($command, $descriptorspec, $pipes);

if (is_resource($process)) {
    // Close stdin
    fclose($pipes[0]);
    
    // Read output with timeout
    $timeout = 8; // Wait up to 8 seconds
    $end_time = time() + $timeout;
    
    $stdout_output = '';
    $stderr_output = '';
    
    while (time() < $end_time) {
        $stdout_output .= fgets($pipes[1], 1024);
        $stderr_output .= fgets($pipes[2], 1024);
        
        // Check if process has finished
        $status = proc_get_status($process);
        if (!$status['running']) {
            break;
        }
        
        usleep(500000); // Wait 0.5 seconds
    }
    
    // Clean up
    fclose($pipes[1]);
    fclose($pipes[2]);
    $return_code = proc_close($process);
    
    echo "   Execution time: " . (time() - $start_time) . " seconds\n";
    echo "   Return code: $return_code\n";
    
    if (!empty($stdout_output)) {
        echo "   STDOUT Output:\n";
        foreach (explode("\n", trim($stdout_output)) as $line) {
            if (!empty($line)) {
                echo "   > $line\n";
            }
        }
    }
    
    if (!empty($stderr_output)) {
        echo "   STDERR Output:\n";
        foreach (explode("\n", trim($stderr_output)) as $line) {
            if (!empty($line)) {
                echo "   ERROR: $line\n";
            }
        }
    }
    
} else {
    echo "   ❌ Failed to start process\n";
}

// Check if PID file was created
if (file_exists($PID_FILE)) {
    $pid = file_get_contents($PID_FILE);
    echo "   PID file created with PID: $pid\n";
} else {
    echo "   PID file: ❌ NOT CREATED\n";
}

// Check if log file was updated
if (file_exists($LOG_FILE)) {
    $new_size = filesize($LOG_FILE);
    echo "   Log file size after test: $new_size bytes\n";
    
    // Show recent log entries
    echo "   Recent log entries:\n";
    $log_lines = file($LOG_FILE, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $recent_lines = array_slice($log_lines, -5); // Last 5 lines
    foreach ($recent_lines as $line) {
        echo "   LOG: $line\n";
    }
} else {
    echo "   Log file: ❌ NOT CREATED\n";
}

echo "\n=== Diagnostic Complete ===\n";
echo "Analysis:\n";

if ($return_code === 0) {
    echo "✅ Scanner executed successfully\n";
} else {
    echo "❌ Scanner execution failed (return code: $return_code)\n";
}

if (file_exists($PID_FILE)) {
    echo "✅ PID file created - background process capability works\n";
} else {
    echo "❌ PID file not created - background process issues\n";
}

if (file_exists($LOG_FILE) && filesize($LOG_FILE) > 0) {
    echo "✅ Logging works\n";
} else {
    echo "❌ Logging failed\n";
}

echo "\nNext steps:\n";
echo "- If syntax is valid but execution fails, check error messages above\n";
echo "- If PID file isn't created, there might be permission issues\n";
echo "- If logging fails, check directory write permissions\n";
echo "- Try running: $php_path \"$SCANNER_SCRIPT\" 10\n";
?>