<?php
/**
 * Enhanced Module Scanner Controller - With Detailed Debugging
 * Windows Compatible Version with extensive error reporting
 */

session_start();

$BASE_DIR = dirname(__FILE__);
$SCANNER_SCRIPT = $BASE_DIR . '/module_auto_scanner_windows.php';
$PID_FILE = $BASE_DIR . '/module_scanner.pid';
$LOG_FILE = $BASE_DIR . '/module_scanner.log';
$DEBUG_LOG = $BASE_DIR . '/scanner_debug.log';

function getPhpPath() {
    $possible_paths = [
        'C:\\xampp\\php\\php.exe',
        'C:\\xampp7\\php\\php.exe',
        'D:\\xampp\\php\\php.exe',
        'E:\\xampp\\php\\php.exe',
        $_SERVER['DOCUMENT_ROOT'] . '\\..\\..\\php\\php.exe'
    ];
    
    foreach ($possible_paths as $path) {
        if (file_exists($path)) {
            return $path;
        }
    }
    return 'php';
}

function debugLog($message) {
    global $DEBUG_LOG;
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($DEBUG_LOG, "[$timestamp] $message\n", FILE_APPEND | LOCK_EX);
}

function isProcessRunning($pid) {
    if (PHP_OS_FAMILY === 'Windows') {
        $output = shell_exec("tasklist /FI \"PID eq $pid\" 2>NUL");
        return strpos($output, (string)$pid) !== false;
    }
    return false;
}

function isScannerRunning() {
    global $PID_FILE;
    
    if (!file_exists($PID_FILE)) {
        return false;
    }
    
    $pid = file_get_contents($PID_FILE);
    return isProcessRunning($pid);
}

function startScannerDetailed($interval = 10) {
    global $SCANNER_SCRIPT, $DEBUG_LOG;
    
    debugLog("Starting scanner startup process...");
    
    if (isScannerRunning()) {
        return ['success' => false, 'message' => 'Scanner is already running'];
    }
    
    $php_path = getPhpPath();
    debugLog("PHP path detected: $php_path");
    
    // Verify PHP path exists
    if (!file_exists($php_path) && $php_path !== 'php') {
        debugLog("PHP executable not found at: $php_path");
        return ['success' => false, 'message' => "PHP executable not found: $php_path"];
    }
    
    // Verify scanner script exists
    if (!file_exists($SCANNER_SCRIPT)) {
        debugLog("Scanner script not found: $SCANNER_SCRIPT");
        return ['success' => false, 'message' => "Scanner script not found: $SCANNER_SCRIPT"];
    }
    
    // Test PHP syntax first
    debugLog("Testing scanner script syntax...");
    $syntax_output = [];
    $syntax_return = 0;
    exec("\"$php_path\" -l \"$SCANNER_SCRIPT\" 2>&1", $syntax_output, $syntax_return);
    
    if ($syntax_return !== 0) {
        debugLog("Syntax error in scanner script: " . implode(' ', $syntax_output));
        return ['success' => false, 'message' => 'Scanner script has syntax errors: ' . implode(' ', $syntax_output)];
    }
    
    debugLog("Scanner script syntax is valid");
    
    // Try different command approaches
    $attempts = [
        "start /B \"$php_path\" \"$SCANNER_SCRIPT\" $interval",
        "\"$php_path\" \"$SCANNER_SCRIPT\" $interval",
        "start \"Module Scanner\" /B \"$php_path\" \"$SCANNER_SCRIPT\" $interval"
    ];
    
    foreach ($attempts as $i => $command) {
        debugLog("Attempt " . ($i + 1) . ": $command");
        
        if ($i === 0) {
            // Use popen for the first attempt
            $process = popen($command, 'r');
            if ($process) {
                pclose($process);
                debugLog("Command executed with popen");
            } else {
                debugLog("Failed to execute with popen");
                continue;
            }
        } else {
            // Use exec for other attempts
            $output = [];
            $return_code = 0;
            exec("$command 2>&1", $output, $return_code);
            debugLog("Command return code: $return_code");
            debugLog("Command output: " . implode(' ', $output));
        }
        
        // Wait and check if it started
        sleep(3);
        
        if (isScannerRunning()) {
            debugLog("Scanner started successfully on attempt " . ($i + 1));
            return ['success' => true, 'message' => "Scanner started successfully (attempt " . ($i + 1) . ")"];
        }
        
        debugLog("Scanner not running after attempt " . ($i + 1));
    }
    
    // If all attempts failed, provide detailed diagnostic
    $diagnostic = [
        "PHP path: $php_path",
        "Scanner script: $SCANNER_SCRIPT",
        "Working directory: " . getcwd(),
        "PHP version: " . PHP_VERSION,
        "Platform: " . PHP_OS_FAMILY
    ];
    
    debugLog("All startup attempts failed. Diagnostic info: " . implode(', ', $diagnostic));
    
    return [
        'success' => false, 
        'message' => 'Failed to start scanner after multiple attempts. Check debug log for details.',
        'diagnostic' => $diagnostic
    ];
}

function stopScanner() {
    global $PID_FILE;
    
    if (!isScannerRunning()) {
        return ['success' => false, 'message' => 'Scanner is not running'];
    }
    
    $pid = file_get_contents($PID_FILE);
    
    exec("taskkill /F /PID $pid 2>NUL", $output, $return_code);
    
    if ($return_code === 0) {
        sleep(2);
        if (file_exists($PID_FILE)) {
            unlink($PID_FILE);
        }
        return ['success' => true, 'message' => 'Scanner stopped successfully'];
    }
    
    return ['success' => false, 'message' => 'Failed to stop scanner'];
}

function getScannerStatus() {
    global $PID_FILE, $LOG_FILE, $DEBUG_LOG;
    
    $status = [
        'running' => isScannerRunning(),
        'pid' => file_exists($PID_FILE) ? file_get_contents($PID_FILE) : null,
        'log_size' => file_exists($LOG_FILE) ? filesize($LOG_FILE) : 0,
        'debug_log_size' => file_exists($DEBUG_LOG) ? filesize($DEBUG_LOG) : 0,
        'last_log_entries' => [],
        'last_debug_entries' => []
    ];
    
    if (file_exists($LOG_FILE)) {
        $lines = file($LOG_FILE, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $status['last_log_entries'] = array_slice($lines, -5);
    }
    
    if (file_exists($DEBUG_LOG)) {
        $lines = file($DEBUG_LOG, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $status['last_debug_entries'] = array_slice($lines, -5);
    }
    
    return $status;
}

// Handle AJAX requests
if (isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    switch ($_POST['action']) {
        case 'start':
            $interval = isset($_POST['interval']) ? (int)$_POST['interval'] : 10;
            echo json_encode(startScannerDetailed($interval));
            break;
            
        case 'stop':
            echo json_encode(stopScanner());
            break;
            
        case 'status':
            echo json_encode(getScannerStatus());
            break;
            
        case 'clear_debug':
            if (file_exists($DEBUG_LOG)) {
                file_put_contents($DEBUG_LOG, '');
            }
            echo json_encode(['success' => true, 'message' => 'Debug log cleared']);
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
    <title>Enhanced Module Scanner Controller (Debug Version)</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 900px; margin: 0 auto; padding: 20px; background-color: #f5f5f5; }
        .container { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .status { padding: 10px; border-radius: 4px; margin: 10px 0; font-weight: bold; }
        .status.running { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .status.stopped { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .btn { padding: 8px 16px; margin: 5px; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; }
        .btn-success { background-color: #28a745; color: white; }
        .btn-danger { background-color: #dc3545; color: white; }
        .btn-info { background-color: #17a2b8; color: white; }
        .btn-warning { background-color: #ffc107; color: #212529; }
        .btn:hover { opacity: 0.8; }
        .log-container { background-color: #f8f9fa; border: 1px solid #dee2e6; border-radius: 4px; padding: 10px; margin: 20px 0; max-height: 200px; overflow-y: auto; font-family: monospace; font-size: 12px; }
        .debug-section { background-color: #fff3cd; border: 1px solid #ffeaa7; border-radius: 4px; padding: 15px; margin: 20px 0; }
        .form-group { margin: 10px 0; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .form-group input { padding: 5px; border: 1px solid #ddd; border-radius: 4px; width: 100px; }
        #message { margin: 10px 0; padding: 10px; border-radius: 4px; display: none; }
        .message-success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .message-error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Enhanced Module Scanner Controller (Debug Version)</h1>
        
        <div class="debug-section">
            <strong>🔧 DEBUG VERSION:</strong> This version provides detailed diagnostic information to help identify startup issues.
            <br>PHP Executable: <?php echo htmlspecialchars(getPhpPath()); ?>
            <br>Scanner Script: <?php echo htmlspecialchars($SCANNER_SCRIPT); ?>
            <br>Base Directory: <?php echo htmlspecialchars($BASE_DIR); ?>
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
            <button class="btn btn-warning" onclick="clearDebugLog()">Clear Debug Log</button>
        </div>
        
        <h3>Scanner Log (Last 5 entries):</h3>
        <div class="log-container" id="log-container">
            <?php foreach ($status['last_log_entries'] as $entry): ?>
                <div><?php echo htmlspecialchars($entry); ?></div>
            <?php endforeach; ?>
        </div>
        
        <h3>Debug Log (Last 5 entries):</h3>
        <div class="log-container" id="debug-container">
            <?php foreach ($status['last_debug_entries'] as $entry): ?>
                <div><?php echo htmlspecialchars($entry); ?></div>
            <?php endforeach; ?>
        </div>
        
        <div style="margin-top: 20px; font-size: 12px; color: #666;">
            Scanner Log: <?php echo number_format($status['log_size']); ?> bytes | 
            Debug Log: <?php echo number_format($status['debug_log_size']); ?> bytes
        </div>
    </div>

    <script>
        function showMessage(message, isSuccess = true) {
            const messageDiv = document.getElementById('message');
            messageDiv.textContent = message;
            messageDiv.className = isSuccess ? 'message-success' : 'message-error';
            messageDiv.style.display = 'block';
            setTimeout(() => messageDiv.style.display = 'none', 8000);
        }
        
        function startScanner() {
            const interval = document.getElementById('scan_interval').value;
            
            fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=start&interval=${interval}`
            })
            .then(response => response.json())
            .then(data => {
                showMessage(data.message, data.success);
                if (data.success) {
                    setTimeout(() => location.reload(), 2000);
                }
            })
            .catch(error => showMessage('Error: ' + error.message, false));
        }
        
        function stopScanner() {
            fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'action=stop'
            })
            .then(response => response.json())
            .then(data => {
                showMessage(data.message, data.success);
                if (data.success) {
                    setTimeout(() => location.reload(), 2000);
                }
            })
            .catch(error => showMessage('Error: ' + error.message, false));
        }
        
        function refreshStatus() { location.reload(); }
        
        function clearDebugLog() {
            fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'action=clear_debug'
            })
            .then(response => response.json())
            .then(data => {
                showMessage(data.message, data.success);
                if (data.success) {
                    document.getElementById('debug-container').innerHTML = '';
                }
            });
        }
        
        setInterval(refreshStatus, 30000);
    </script>
</body>
</html>