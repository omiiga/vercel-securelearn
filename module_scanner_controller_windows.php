<?php
/**
 * Module Scanner Controller - Windows Compatible Version (FIXED)
 * Simple web interface to control the module auto scanner
 */

// Security check - adjust as needed for your admin system
session_start();
// Add your admin authentication check here
// if (!isset($_SESSION['admin_logged_in'])) { exit('Unauthorized'); }

$BASE_DIR = dirname(__FILE__);
$SCANNER_SCRIPT = $BASE_DIR . '/module_auto_scanner_windows.php';
$PID_FILE = $BASE_DIR . '/module_scanner.pid';
$LOG_FILE = $BASE_DIR . '/module_scanner.log';

/**
 * Get the PHP executable path for Windows/XAMPP
 */
function getPhpPath() {
    // First try to detect XAMPP installation
    $possible_paths = [
        'C:\\xampp\\php\\php.exe',
        'C:\\xampp7\\php\\php.exe',
        'D:\\xampp\\php\\php.exe',
        'E:\\xampp\\php\\php.exe',
        // Also try relative paths in case XAMPP is in different location
        $_SERVER['DOCUMENT_ROOT'] . '\\..\\..\\php\\php.exe'
    ];
    
    foreach ($possible_paths as $path) {
        if (file_exists($path)) {
            return $path;
        }
    }
    
    // Fallback to system PATH (might not work on Windows without proper setup)
    return 'php';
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
 * Check if scanner is running
 */
function isScannerRunning() {
    global $PID_FILE;
    
    if (!file_exists($PID_FILE)) {
        return false;
    }
    
    $pid = file_get_contents($PID_FILE);
    return isProcessRunning($pid);
}

/**
 * Start the scanner (Windows compatible)
 */
function startScanner($interval = 10) {
    global $SCANNER_SCRIPT;
    
    if (isScannerRunning()) {
        return ['success' => false, 'message' => 'Scanner is already running'];
    }
    
    $php_path = getPhpPath();
    
    if (PHP_OS_FAMILY === 'Windows') {
        // Windows command with full PHP path
        $command = "start /B \"$php_path\" \"$SCANNER_SCRIPT\" $interval";
        pclose(popen($command, 'r'));
    } else {
        // Unix/Linux command
        $command = "'$php_path' '$SCANNER_SCRIPT' $interval > /dev/null 2>&1 &";
        exec($command);
    }
    
    // Wait a moment and check if it started
    sleep(2);
    
    if (isScannerRunning()) {
        return ['success' => true, 'message' => 'Scanner started successfully'];
    } else {
        return ['success' => false, 'message' => "Failed to start scanner. PHP path: $php_path"];
    }
}

/**
 * Stop the scanner (Windows compatible)
 */
function stopScanner() {
    global $PID_FILE;
    
    if (!isScannerRunning()) {
        return ['success' => false, 'message' => 'Scanner is not running'];
    }
    
    $pid = file_get_contents($PID_FILE);
    
    if (PHP_OS_FAMILY === 'Windows') {
        // Windows command to kill process
        exec("taskkill /F /PID $pid 2>NUL", $output, $return_code);
        $killed = ($return_code === 0);
    } else {
        // Unix/Linux command
        $killed = posix_kill($pid, SIGTERM);
    }
    
    if ($killed) {
        // Wait for graceful shutdown
        sleep(2);
        
        // Force kill if still running
        if (isProcessRunning($pid)) {
            if (PHP_OS_FAMILY === 'Windows') {
                exec("taskkill /F /PID $pid 2>NUL");
            } else {
                posix_kill($pid, SIGKILL);
            }
        }
        
        // Clean up PID file
        if (file_exists($PID_FILE)) {
            unlink($PID_FILE);
        }
        
        return ['success' => true, 'message' => 'Scanner stopped successfully'];
    } else {
        return ['success' => false, 'message' => 'Failed to stop scanner'];
    }
}

/**
 * Get scanner status
 */
function getScannerStatus() {
    global $PID_FILE, $LOG_FILE;
    
    $status = [
        'running' => isScannerRunning(),
        'pid' => file_exists($PID_FILE) ? file_get_contents($PID_FILE) : null,
        'log_size' => file_exists($LOG_FILE) ? filesize($LOG_FILE) : 0,
        'last_log_entries' => []
    ];
    
    // Get last 10 log entries
    if (file_exists($LOG_FILE)) {
        $lines = file($LOG_FILE, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $status['last_log_entries'] = array_slice($lines, -10);
    }
    
    return $status;
}

/**
 * Clear log file
 */
function clearLog() {
    global $LOG_FILE;
    
    if (file_exists($LOG_FILE)) {
        file_put_contents($LOG_FILE, '');
        return ['success' => true, 'message' => 'Log cleared successfully'];
    }
    
    return ['success' => false, 'message' => 'Log file not found'];
}

// Handle AJAX requests
if (isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    switch ($_POST['action']) {
        case 'start':
            $interval = isset($_POST['interval']) ? (int)$_POST['interval'] : 10;
            echo json_encode(startScanner($interval));
            break;
            
        case 'stop':
            echo json_encode(stopScanner());
            break;
            
        case 'status':
            echo json_encode(getScannerStatus());
            break;
            
        case 'clear_log':
            echo json_encode(clearLog());
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
    exit;
}

$status = getScannerStatus();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Module Scanner Controller (Windows Compatible - FIXED)</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .status {
            padding: 10px;
            border-radius: 4px;
            margin: 10px 0;
            font-weight: bold;
        }
        .status.running {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .status.stopped {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .controls {
            margin: 20px 0;
        }
        .btn {
            padding: 8px 16px;
            margin: 5px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
        }
        .btn-success {
            background-color: #28a745;
            color: white;
        }
        .btn-danger {
            background-color: #dc3545;
            color: white;
        }
        .btn-info {
            background-color: #17a2b8;
            color: white;
        }
        .btn-warning {
            background-color: #ffc107;
            color: #212529;
        }
        .btn:hover {
            opacity: 0.8;
        }
        .log-container {
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            padding: 10px;
            margin: 20px 0;
            max-height: 300px;
            overflow-y: auto;
            font-family: monospace;
            font-size: 12px;
        }
        .form-group {
            margin: 10px 0;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .form-group input {
            padding: 5px;
            border: 1px solid #ddd;
            border-radius: 4px;
            width: 100px;
        }
        #message {
            margin: 10px 0;
            padding: 10px;
            border-radius: 4px;
            display: none;
        }
        .message-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .message-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .platform-info {
            background-color: #e9ecef;
            padding: 10px;
            border-radius: 4px;
            margin: 10px 0;
            font-size: 12px;
            color: #495057;
        }
        .fix-notice {
            background-color: #d1ecf1;
            color: #0c5460;
            padding: 10px;
            border-radius: 4px;
            margin: 10px 0;
            border: 1px solid #bee5eb;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Module Auto Scanner Controller</h1>
        <div class="fix-notice">
            <strong>🔧 FIXED VERSION:</strong> This version automatically detects your XAMPP PHP path to resolve the "Windows cannot find 'php'" error.
        </div>
        <div class="platform-info">
            Platform: <?php echo PHP_OS_FAMILY; ?> | PHP Version: <?php echo PHP_VERSION; ?> | Windows Compatible Version<br>
            PHP Executable: <?php echo htmlspecialchars(getPhpPath()); ?>
        </div>
        
        <div class="status <?php echo $status['running'] ? 'running' : 'stopped'; ?>">
            Status: <?php echo $status['running'] ? 'Running' : 'Stopped'; ?>
            <?php if ($status['running']): ?>
                (PID: <?php echo $status['pid']; ?>)
            <?php endif; ?>
        </div>
        
        <div id="message"></div>
        
        <div class="controls">
            <?php if (!$status['running']): ?>
                <div class="form-group">
                    <label for="scan_interval">Scan Interval (seconds):</label>
                    <input type="number" id="scan_interval" value="10" min="5" max="3600">
                </div>
                <button class="btn btn-success" onclick="startScanner()">Start Scanner</button>
            <?php else: ?>
                <button class="btn btn-danger" onclick="stopScanner()">Stop Scanner</button>
            <?php endif; ?>
            
            <button class="btn btn-info" onclick="refreshStatus()">Refresh Status</button>
            <button class="btn btn-warning" onclick="clearLog()">Clear Log</button>
        </div>
        
        <h3>Recent Log Entries:</h3>
        <div class="log-container" id="log-container">
            <?php foreach ($status['last_log_entries'] as $entry): ?>
                <div><?php echo htmlspecialchars($entry); ?></div>
            <?php endforeach; ?>
        </div>
        
        <div style="margin-top: 20px; font-size: 12px; color: #666;">
            Log file size: <?php echo number_format($status['log_size']); ?> bytes
        </div>
        
        <div style="margin-top: 20px; padding: 10px; background-color: #fff3cd; border: 1px solid #ffeaa7; border-radius: 4px;">
            <strong>Windows Usage Note:</strong> This version is optimized for Windows/XAMPP environments and doesn't require Unix-specific extensions.
        </div>
    </div>

    <script>
        function showMessage(message, isSuccess = true) {
            const messageDiv = document.getElementById('message');
            messageDiv.textContent = message;
            messageDiv.className = isSuccess ? 'message-success' : 'message-error';
            messageDiv.style.display = 'block';
            
            setTimeout(() => {
                messageDiv.style.display = 'none';
            }, 5000);
        }
        
        function startScanner() {
            const interval = document.getElementById('scan_interval').value;
            
            fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=start&interval=${interval}`
            })
            .then(response => response.json())
            .then(data => {
                showMessage(data.message, data.success);
                if (data.success) {
                    setTimeout(() => location.reload(), 2000);
                }
            })
            .catch(error => {
                showMessage('Error: ' + error.message, false);
            });
        }
        
        function stopScanner() {
            fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=stop'
            })
            .then(response => response.json())
            .then(data => {
                showMessage(data.message, data.success);
                if (data.success) {
                    setTimeout(() => location.reload(), 2000);
                }
            })
            .catch(error => {
                showMessage('Error: ' + error.message, false);
            });
        }
        
        function refreshStatus() {
            location.reload();
        }
        
        function clearLog() {
            fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=clear_log'
            })
            .then(response => response.json())
            .then(data => {
                showMessage(data.message, data.success);
                if (data.success) {
                    document.getElementById('log-container').innerHTML = '';
                }
            })
            .catch(error => {
                showMessage('Error: ' + error.message, false);
            });
        }
        
        // Auto-refresh every 30 seconds
        setInterval(refreshStatus, 30000);
    </script>
</body>
</html>