<?php
/**
 * Simple Scanner Test - Windows Compatible
 * Just tests if the scanner can start and run for a few seconds
 */

echo "=== Simple Scanner Test ===\n";
echo "Time: " . date('Y-m-d H:i:s') . "\n";

// Basic setup
$BASE_DIR = dirname(__FILE__);
$MODULES_DIR = $BASE_DIR . '/modules';
$LOG_FILE = $BASE_DIR . '/test_scanner.log';

echo "Base directory: $BASE_DIR\n";
echo "Modules directory: $MODULES_DIR\n";

// Test database connection
echo "\nTesting database connection...\n";
try {
    $pdo = new PDO("mysql:host=localhost;dbname=_sms", 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Database connected successfully\n";
    
    // Check modules table
    $stmt = $pdo->query("SHOW TABLES LIKE 'modules'");
    if ($stmt->rowCount() > 0) {
        echo "✅ Modules table exists\n";
        
        // Count existing modules
        $stmt = $pdo->query("SELECT COUNT(*) FROM modules");
        $count = $stmt->fetchColumn();
        echo "Current modules in database: $count\n";
    } else {
        echo "❌ Modules table does not exist\n";
        exit(1);
    }
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
    exit(1);
}

// Test modules directory
echo "\nTesting modules directory...\n";
if (!is_dir($MODULES_DIR)) {
    echo "❌ Modules directory does not exist\n";
    exit(1);
}

echo "✅ Modules directory exists\n";

// Scan for modules
echo "\nScanning for module files...\n";
$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($MODULES_DIR, RecursiveDirectoryIterator::SKIP_DOTS)
);

$found_files = [];
foreach ($iterator as $file) {
    if ($file->isFile()) {
        $extension = strtolower($file->getExtension());
        if (in_array($extension, ['php', 'html', 'htm'])) {
            $found_files[] = $file->getPathname();
        }
    }
}

echo "Found " . count($found_files) . " module files:\n";
foreach ($found_files as $file) {
    echo "  - $file\n";
}

// Test writing to log
echo "\nTesting log file writing...\n";
$test_message = "Test log entry at " . date('Y-m-d H:i:s');
if (file_put_contents($LOG_FILE, $test_message . "\n", FILE_APPEND | LOCK_EX)) {
    echo "✅ Log file write successful\n";
} else {
    echo "❌ Failed to write to log file\n";
}

echo "\n=== Test Complete ===\n";
echo "If all tests passed, the scanner should work.\n";
echo "You can run this test by executing: php simple_scanner_test.php\n";
?>