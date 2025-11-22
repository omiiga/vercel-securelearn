<?php
/**
 * Module Auto Scanner - Windows Compatible Version
 * Continuously monitors the modules folder and automatically updates the database
 * Compatible with Windows/XAMPP environments
 */

// Prevent script timeout for long-running process
set_time_limit(0);
ini_set('memory_limit', '256M');

// Database configuration (same as modules.php)
$host = 'localhost';
$dbname = '_sms';
$username = 'root';
$password = '';

// Configuration
$SCAN_INTERVAL = isset($argv[1]) && is_numeric($argv[1]) ? (int)$argv[1] : 10; // Default: scan every 10 seconds
$BASE_DIR = dirname(__FILE__); // Adjust this path based on where you place this script
$MODULES_DIR = $BASE_DIR . '/modules';
$LOG_FILE = $BASE_DIR . '/module_scanner.log';
$PID_FILE = $BASE_DIR . '/module_scanner.pid';

// Supported file extensions for modules
$SUPPORTED_EXTENSIONS = ['php', 'html', 'htm'];

/**
 * Logging function
 */
function logMessage($message) {
    global $LOG_FILE;
    $timestamp = date('Y-m-d H:i:s');
    $logEntry = "[$timestamp] $message" . PHP_EOL;
    file_put_contents($LOG_FILE, $logEntry, FILE_APPEND | LOCK_EX);
    echo $logEntry;
}

/**
 * Check if script is already running (Windows compatible)
 */
function checkIfRunning() {
    global $PID_FILE;
    
    if (file_exists($PID_FILE)) {
        $pid = file_get_contents($PID_FILE);
        
        // Windows-compatible process check
        if (isProcessRunning($pid)) {
            logMessage("Script already running with PID: $pid");
            exit(1);
        } else {
            logMessage("Removing stale PID file");
            unlink($PID_FILE);
        }
    }
    
    file_put_contents($PID_FILE, getmypid());
}

/**
 * Windows-compatible process check
 */
function isProcessRunning($pid) {
    if (PHP_OS_FAMILY === 'Windows') {
        $output = shell_exec("tasklist /FI \"PID eq $pid\" 2>NUL");
        return strpos($output, (string)$pid) !== false;
    } else {
        // Unix/Linux fallback
        return file_exists("/proc/$pid");
    }
}

/**
 * Clean up on exit
 */
function cleanup() {
    global $PID_FILE;
    if (file_exists($PID_FILE)) {
        unlink($PID_FILE);
    }
    logMessage("Module scanner stopped");
}

/**
 * Initialize database connection
 */
function initDatabase() {
    global $host, $dbname, $username, $password;
    
    try {
        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Ensure modules table exists with correct structure
        $createModulesTable = "
        CREATE TABLE IF NOT EXISTS modules (
            id INT(11) NOT NULL AUTO_INCREMENT,
            module_folder_name VARCHAR(255) NOT NULL COMMENT 'The folder name where this file belongs',
            file_name VARCHAR(255) NOT NULL COMMENT 'The actual filename (e.g., module1.php)',
            alias VARCHAR(255) NOT NULL COMMENT 'Display name for the module in admin interface',
            file_path VARCHAR(500) NOT NULL COMMENT 'Full relative path to the file',
            status_flag ENUM('active','hidden','maintenance') NOT NULL DEFAULT 'active' COMMENT 'Module status: active, hidden, or maintenance',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_module_folder (module_folder_name),
            KEY idx_status (status_flag),
            KEY idx_created_at (created_at),
            UNIQUE KEY unique_module_path (file_path)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Simplified module management table combining folders and files'
        ";
        
        $pdo->exec($createModulesTable);
        logMessage("Database connection established and table verified");
        return $pdo;
        
    } catch (PDOException $e) {
        logMessage("Database connection failed: " . $e->getMessage());
        exit(1);
    }
}

/**
 * Scan modules directory recursively
 */
function scanModulesDirectory($modulesDir) {
    global $SUPPORTED_EXTENSIONS;
    $foundModules = [];
    
    if (!is_dir($modulesDir)) {
        logMessage("Modules directory not found: $modulesDir");
        return $foundModules;
    }
    
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($modulesDir, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::LEAVES_ONLY
    );
    
    foreach ($iterator as $file) {
        if ($file->isFile()) {
            $extension = strtolower($file->getExtension());
            
            if (in_array($extension, $SUPPORTED_EXTENSIONS)) {
                $relativePath = str_replace($modulesDir . DIRECTORY_SEPARATOR, '', $file->getPathname());
                $relativePath = str_replace('\\', '/', $relativePath); // Normalize for Windows
                
                // Extract folder name (first directory in path)
                $pathParts = explode('/', $relativePath);
                $folderName = $pathParts[0];
                $fileName = $file->getFilename();
                
                // Generate alias from filename (remove extension and format)
                $alias = generateAlias($folderName, $fileName);
                
                $foundModules[] = [
                    'module_folder_name' => $folderName,
                    'file_name' => $fileName,
                    'alias' => $alias,
                    'file_path' => 'modules/' . $relativePath,
                    'full_path' => $file->getPathname(),
                    'status_flag' => 'active'
                ];
            }
        }
    }
    
    return $foundModules;
}

/**
 * Generate a user-friendly alias for a module
 */
function generateAlias($folderName, $fileName) {
    // Remove extension
    $nameWithoutExt = pathinfo($fileName, PATHINFO_FILENAME);
    
    // If filename is index, use folder name
    if (strtolower($nameWithoutExt) === 'index') {
        $alias = ucwords(str_replace(['_', '-'], ' ', $folderName)) . ' - Home';
    } else {
        // Try to extract level information
        $levelMatch = [];
        if (preg_match('/(\d+)/', $nameWithoutExt, $levelMatch)) {
            $folderFormatted = ucwords(str_replace(['_', '-'], ' ', $folderName));
            $alias = $folderFormatted . ' - Level ' . $levelMatch[1];
        } else {
            // General formatting
            $folderFormatted = ucwords(str_replace(['_', '-'], ' ', $folderName));
            $fileFormatted = ucwords(str_replace(['_', '-'], ' ', $nameWithoutExt));
            $alias = $folderFormatted . ' - ' . $fileFormatted;
        }
    }
    
    return $alias;
}

/**
 * Get current modules from database
 */
function getCurrentModulesFromDB($pdo) {
    try {
        $stmt = $pdo->query("SELECT id, module_folder_name, file_name, alias, file_path, status_flag FROM modules");
        $modules = [];
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $modules[$row['file_path']] = $row;
        }
        
        return $modules;
    } catch (PDOException $e) {
        logMessage("Error fetching modules from database: " . $e->getMessage());
        return [];
    }
}

/**
 * Add new module to database
 */
function addModuleToDatabase($pdo, $module) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO modules (module_folder_name, file_name, alias, file_path, status_flag) 
            VALUES (?, ?, ?, ?, ?)
        ");
        
        $result = $stmt->execute([
            $module['module_folder_name'],
            $module['file_name'],
            $module['alias'],
            $module['file_path'],
            $module['status_flag']
        ]);
        
        if ($result) {
            logMessage("Added new module: {$module['file_path']} - {$module['alias']}");
            return true;
        }
        
    } catch (PDOException $e) {
        logMessage("Error adding module {$module['file_path']}: " . $e->getMessage());
        return false;
    }
    
    return false;
}

/**
 * Remove module from database
 */
function removeModuleFromDatabase($pdo, $filePath) {
    try {
        $stmt = $pdo->prepare("DELETE FROM modules WHERE file_path = ?");
        $result = $stmt->execute([$filePath]);
        
        if ($result && $stmt->rowCount() > 0) {
            logMessage("Removed deleted module: $filePath");
            return true;
        }
        
    } catch (PDOException $e) {
        logMessage("Error removing module $filePath: " . $e->getMessage());
        return false;
    }
    
    return false;
}

/**
 * Update existing module in database
 */
function updateModuleInDatabase($pdo, $module) {
    try {
        $stmt = $pdo->prepare("
            UPDATE modules 
            SET module_folder_name = ?, file_name = ?, alias = ?, updated_at = CURRENT_TIMESTAMP 
            WHERE file_path = ?
        ");
        
        $result = $stmt->execute([
            $module['module_folder_name'],
            $module['file_name'],
            $module['alias'],
            $module['file_path']
        ]);
        
        if ($result && $stmt->rowCount() > 0) {
            logMessage("Updated module: {$module['file_path']} - {$module['alias']}");
            return true;
        }
        
    } catch (PDOException $e) {
        logMessage("Error updating module {$module['file_path']}: " . $e->getMessage());
        return false;
    }
    
    return false;
}

/**
 * Synchronize modules between filesystem and database
 */
function synchronizeModules($pdo, $modulesDir) {
    $scannedModules = scanModulesDirectory($modulesDir);
    $dbModules = getCurrentModulesFromDB($pdo);
    
    $scannedPaths = [];
    $addedCount = 0;
    $updatedCount = 0;
    $removedCount = 0;
    
    // Process scanned modules
    foreach ($scannedModules as $module) {
        $filePath = $module['file_path'];
        $scannedPaths[] = $filePath;
        
        if (!isset($dbModules[$filePath])) {
            // New module found
            if (addModuleToDatabase($pdo, $module)) {
                $addedCount++;
            }
        } else {
            // Existing module - check if it needs updating
            $dbModule = $dbModules[$filePath];
            
            if ($dbModule['module_folder_name'] !== $module['module_folder_name'] ||
                $dbModule['file_name'] !== $module['file_name'] ||
                $dbModule['alias'] !== $module['alias']) {
                
                if (updateModuleInDatabase($pdo, $module)) {
                    $updatedCount++;
                }
            }
        }
    }
    
    // Remove modules that no longer exist in filesystem
    foreach ($dbModules as $filePath => $dbModule) {
        if (!in_array($filePath, $scannedPaths)) {
            if (removeModuleFromDatabase($pdo, $filePath)) {
                $removedCount++;
            }
        }
    }
    
    if ($addedCount > 0 || $updatedCount > 0 || $removedCount > 0) {
        logMessage("Sync complete - Added: $addedCount, Updated: $updatedCount, Removed: $removedCount");
    }
    
    return [
        'added' => $addedCount,
        'updated' => $updatedCount,
        'removed' => $removedCount,
        'total_scanned' => count($scannedModules),
        'total_in_db' => count($dbModules)
    ];
}

/**
 * Main execution function
 */
function main() {
    global $SCAN_INTERVAL, $MODULES_DIR;
    
    // Check if already running
    checkIfRunning();
    
    // Set up cleanup on exit
    register_shutdown_function('cleanup');
    
    logMessage("Module Auto Scanner started (Windows Compatible)");
    logMessage("Scanning interval: {$SCAN_INTERVAL} seconds");
    logMessage("Modules directory: $MODULES_DIR");
    
    // Initialize database
    $pdo = initDatabase();
    
    $scanCount = 0;
    
    // Main scanning loop
    while (true) {
        try {
            $scanCount++;
            logMessage("Starting scan #$scanCount...");
            
            $results = synchronizeModules($pdo, $MODULES_DIR);
            
            if ($results['added'] === 0 && $results['updated'] === 0 && $results['removed'] === 0) {
                logMessage("No changes detected (Total modules: {$results['total_scanned']})");
            }
            
            // Sleep for specified interval
            sleep($SCAN_INTERVAL);
            
        } catch (Exception $e) {
            logMessage("Error during scan: " . $e->getMessage());
            sleep($SCAN_INTERVAL);
        }
    }
}

// Check if script is being run from command line
if (php_sapi_name() === 'cli') {
    main();
} else {
    echo "This script must be run from command line\n";
    echo "Usage: php module_auto_scanner_windows.php [scan_interval_seconds]\n";
    exit(1);
}
?>