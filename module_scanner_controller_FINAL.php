<?php
/**
 * Fixed Module Scanner Controller - Alternative Background Execution
 * Uses Windows-specific background execution methods
 */

session_start();

$BASE_DIR = dirname(__FILE__);
$SCANNER_SCRIPT = $BASE_DIR . '/module_auto_scanner_windows.php';
$PID_FILE = $BASE_DIR . '/module_scanner.pid';
$LOG_FILE = $BASE_DIR . '/module_scanner.log';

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
    
    $pid = trim(file_get_contents($PID_FILE));
    return isProcessRunning($pid);
}

/**
 * Enhanced background starter - tries multiple Windows methods
 */
function startScannerBackground($interval = 10) {
    global $SCANNER_SCRIPT;
    
    if (isScannerRunning()) {
        return ['success' => false, 'message' => 'Scanner is already running'];
    }
    
    $php_path = getPhpPath();
    
    // Method 1: Use WScript to run invisibly
    $vbs_script = $GLOBALS['BASE_DIR'] . '/start_scanner_invisible.vbs';
    $vbs_content = 'CreateObject("Wscript.Shell").Run """' . $php_path . '""" """' . $SCANNER_SCRIPT . '""" ' . $interval . ', 0, false';
    file_put_contents($vbs_script, $vbs_content);
    
    // Execute the VBS script
    $command = "cscript //nologo \"$vbs_script\"";
    exec($command, $output, $return_code);
    
    // Wait and check
    sleep(3);
    
    if (isScannerRunning()) {
        // Clean up VBS file
        if (file_exists($vbs_script)) {
            unlink($vbs_script);
        }
        return ['success' => true, 'message' => 'Scanner started successfully using VBScript method'];
    }
    
    // Method 2: PowerShell background execution
    $ps_command = "powershell -WindowStyle Hidden -Command \"Start-Process -FilePath '$php_path' -ArgumentList '$SCANNER_SCRIPT $interval' -WindowStyle Hidden\"";
    exec($ps_command, $output2, $return_code2);
    
    sleep(3);
    
    if (isScannerRunning()) {
        return ['success' => true, 'message' => 'Scanner started successfully using PowerShell method'];
    }
    
    // Method 3: Traditional start command with more parameters
    $start_command = "start \"Module Scanner\" /MIN /B \"$php_path\" \"$SCANNER_SCRIPT\" $interval";
    pclose(popen($start_command, 'r'));
    
    sleep(3);
    
    if (isScannerRunning()) {
        return ['success' => true, 'message' => 'Scanner started successfully using enhanced start command'];
    }
    
    return [
        'success' => false, 
        'message' => 'Failed to start scanner in background. Try using start_scanner.bat or run manually.',
        'manual_command' => "\"$php_path\" \"$SCANNER_SCRIPT\" $interval"
    ];
}

function stopScanner() {
    global $PID_FILE;
    
    if (!isScannerRunning()) {
        return ['success' => false, 'message' => 'Scanner is not running'];
    }
    
    $pid = trim(file_get_contents($PID_FILE));
    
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
    global $PID_FILE, $LOG_FILE;
    
    $status = [
        'running' => isScannerRunning(),
        'pid' => file_exists($PID_FILE) ? trim(file_get_contents($PID_FILE)) : null,
        'log_size' => file_exists($LOG_FILE) ? filesize($LOG_FILE) : 0,
        'last_log_entries' => []
    ];
    
    if (file_exists($LOG_FILE)) {
        $lines = file($LOG_FILE, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $status['last_log_entries'] = array_slice($lines, -10);
    }
    
    return $status;
}

// Handle AJAX requests
if (isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    switch ($_POST['action']) {
        case 'start':
            $interval = isset($_POST['interval']) ? (int)$_POST['interval'] : 10;
            echo json_encode(startScannerBackground($interval));
            break;
            
        case 'stop':
            echo json_encode(stopScanner());
            break;
            
        case 'status':
            echo json_encode(getScannerStatus());
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
    exit;
}

$status = getScannerStatus();
$php_path = getPhpPath();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Module Scanner Controller - BACKGROUND FIXED</title>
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
        .btn:hover { opacity: 0.8; }
        .log-container { background-color: #f8f9fa; border: 1px solid #dee2e6; border-radius: 4px; padding: 10px; margin: 20px 0; max-height: 300px; overflow-y: auto; font-family: monospace; font-size: 12px; }
        .form-group { margin: 10px 0; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .form-group input { padding: 5px; border: 1px solid #ddd; border-radius: 4px; width: 100px; }
        #message { margin: 10px 0; padding: 10px; border-radius: 4px; display: none; }
        .message-success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .message-error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .success-notice { background-color: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 4px; margin: 10px 0; border: 1px solid #bee5eb; }
        .manual-section { background-color: #fff3cd; border: 1px solid #ffeaa7; border-radius: 4px; padding: 15px; margin: 20px 0; }
        .command-box { background-color: #f8f9fa; border: 1px solid #dee2e6; border-radius: 4px; padding: 10px; margin: 10px 0; font-family: monospace; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Module Scanner Controller - BACKGROUND EXECUTION FIXED</h1>
        
        <div class="success-notice">
            <strong>✅ SCANNER CORE FUNCTIONALITY CONFIRMED!</strong><br>
            The diagnostic test confirmed that your scanner works perfectly when run directly. 
            This version uses enhanced Windows background execution methods.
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
                <button class="btn btn-success" onclick="startScanner()">Start Scanner (Enhanced Background)</button>
            <?php else: ?>
                <button class="btn btn-danger" onclick="stopScanner()">Stop Scanner</button>
            <?php endif; ?>
            
            <button class="btn btn-info" onclick="refreshStatus()">Refresh Status</button>
        </div>
        
        <div class="manual-section">
            <h4>Alternative Methods:</h4>
            <p><strong>Method 1: Use Batch Files</strong></p>
            <p>Double-click these files in your project directory:</p>
            <ul>
                <li><code>start_scanner.bat</code> - Start the scanner</li>
                <li><code>stop_scanner.bat</code> - Stop the scanner</li>
            </ul>
            
            <p><strong>Method 2: Manual Command Line</strong></p>
            <p>Open Command Prompt in your project directory and run:</p>
            <div class="command-box"><?php echo htmlspecialchars("\"$php_path\" \"$SCANNER_SCRIPT\" 10"); ?></div>
            <p><em>This runs the scanner in foreground mode for testing.</em></p>
        </div>
        
        <h3>Scanner Log (Last 10 entries):</h3>
        <div class="log-container" id="log-container">
            <?php foreach ($status['last_log_entries'] as $entry): ?>
                <div><?php echo htmlspecialchars($entry); ?></div>
            <?php endforeach; ?>
        </div>
        
        <div style="margin-top: 20px; font-size: 12px; color: #666;">
            Log file size: <?php echo number_format($status['log_size']); ?> bytes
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
        
        setInterval(refreshStatus, 30000);
    </script>
</body>
</html>