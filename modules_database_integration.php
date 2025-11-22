<?php
/**
 * Module Database Integration Functions
 * Handles database operations for module management system
 */

// Database connection for modules
function getModulesDBConnection() {
    $host = 'localhost';
    $username = 'root';
    $password = '';
    $database = '_sms'; // Using the main SMS database
    
    $connection = new mysqli($host, $username, $password, $database);
    
    if ($connection->connect_error) {
        throw new Exception("Database connection failed: " . $connection->connect_error);
    }
    
    return $connection;
}

/**
 * Auto-register a new module in the database when created
 */
function autoRegisterModule($folderName, $fileName, $alias = null) {
    try {
        $db = getModulesDBConnection();
        
        // Generate alias if not provided
        if (!$alias) {
            $alias = ucwords(str_replace(['_', '-'], ' ', $fileName));
        }
        
        // Check if module already exists
        $checkQuery = "SELECT id FROM modules WHERE module_folder_name = ? AND module_name = ?";
        $checkStmt = $db->prepare($checkQuery);
        $checkStmt->bind_param("ss", $folderName, $fileName);
        $checkStmt->execute();
        $result = $checkStmt->get_result();
        
        if ($result->num_rows > 0) {
            // Module already exists, update it
            $updateQuery = "UPDATE modules SET alias = ?, status_flag = 'active', updated_at = CURRENT_TIMESTAMP WHERE module_folder_name = ? AND module_name = ?";
            $updateStmt = $db->prepare($updateQuery);
            $updateStmt->bind_param("sss", $alias, $folderName, $fileName);
            $updateStmt->execute();
            
            $moduleId = $result->fetch_assoc()['id'];
            $action = 'updated';
        } else {
            // Insert new module
            $insertQuery = "INSERT INTO modules (module_folder_name, module_name, alias, status_flag) VALUES (?, ?, ?, 'active')";
            $insertStmt = $db->prepare($insertQuery);
            $insertStmt->bind_param("sss", $folderName, $fileName, $alias);
            $insertStmt->execute();
            
            $moduleId = $db->insert_id;
            $action = 'created';
        }
        
        $db->close();
        
        return [
            'success' => true,
            'action' => $action,
            'module_id' => $moduleId,
            'folder' => $folderName,
            'file' => $fileName,
            'alias' => $alias
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    }
}

/**
 * Get all modules from database with their status
 */
function getAllModulesFromDB() {
    try {
        $db = getModulesDBConnection();
        
        $query = "SELECT * FROM modules ORDER BY module_folder_name, module_name";
        $result = $db->query($query);
        
        $modules = [];
        while ($row = $result->fetch_assoc()) {
            $modules[] = $row;
        }
        
        $db->close();
        
        return [
            'success' => true,
            'modules' => $modules
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    }
}

/**
 * Update module status in database
 */
function updateModuleStatus($moduleId, $status) {
    try {
        $db = getModulesDBConnection();
        
        $allowedStatuses = ['active', 'under maintenance', 'hidden'];
        if (!in_array($status, $allowedStatuses)) {
            throw new Exception("Invalid status. Allowed: " . implode(', ', $allowedStatuses));
        }
        
        $query = "UPDATE modules SET status_flag = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->bind_param("si", $status, $moduleId);
        $stmt->execute();
        
        $affected = $stmt->affected_rows;
        $db->close();
        
        return [
            'success' => $affected > 0,
            'affected_rows' => $affected
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    }
}

/**
 * Update module alias in database
 */
function updateModuleAlias($moduleId, $alias) {
    try {
        $db = getModulesDBConnection();
        
        $query = "UPDATE modules SET alias = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->bind_param("si", $alias, $moduleId);
        $stmt->execute();
        
        $affected = $stmt->affected_rows;
        $db->close();
        
        return [
            'success' => $affected > 0,
            'affected_rows' => $affected
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    }
}

/**
 * Get active modules for teacher panel
 */
function getActiveModulesForTeacher() {
    try {
        $db = getModulesDBConnection();
        
        $query = "SELECT * FROM modules WHERE status_flag = 'active' ORDER BY module_folder_name, alias";
        $result = $db->query($query);
        
        $modules = [];
        $groupedModules = [];
        
        while ($row = $result->fetch_assoc()) {
            $modules[] = $row;
            
            // Group by folder for easier display
            $folder = $row['module_folder_name'];
            if (!isset($groupedModules[$folder])) {
                $groupedModules[$folder] = [];
            }
            $groupedModules[$folder][] = $row;
        }
        
        $db->close();
        
        return [
            'success' => true,
            'modules' => $modules,
            'grouped_modules' => $groupedModules
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    }
}

/**
 * Remove module from database when file is deleted
 */
function removeModuleFromDB($folderName, $fileName) {
    try {
        $db = getModulesDBConnection();
        
        $query = "DELETE FROM modules WHERE module_folder_name = ? AND module_name = ?";
        $stmt = $db->prepare($query);
        $stmt->bind_param("ss", $folderName, $fileName);
        $stmt->execute();
        
        $affected = $stmt->affected_rows;
        $db->close();
        
        return [
            'success' => true,
            'deleted_rows' => $affected
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    }
}

/**
 * Sync file system with database (bulk operation)
 */
function syncModulesWithDatabase($baseDir) {
    try {
        $syncResults = [
            'scanned' => 0,
            'added' => 0,
            'updated' => 0,
            'errors' => []
        ];
        
        // Scan file system
        $folders = array_filter(glob($baseDir . '/*'), 'is_dir');
        
        foreach ($folders as $folderPath) {
            $folderName = basename($folderPath);
            $files = glob($folderPath . '/*.php');
            
            foreach ($files as $filePath) {
                $fileName = basename($filePath, '.php');
                $syncResults['scanned']++;
                
                $result = autoRegisterModule($folderName, $fileName);
                
                if ($result['success']) {
                    if ($result['action'] === 'created') {
                        $syncResults['added']++;
                    } else {
                        $syncResults['updated']++;
                    }
                } else {
                    $syncResults['errors'][] = "Failed to sync {$folderName}/{$fileName}: " . $result['error'];
                }
            }
        }
        
        return [
            'success' => true,
            'results' => $syncResults
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    }
}

/**
 * Get module statistics from database
 */
function getModuleStatsFromDB() {
    try {
        $db = getModulesDBConnection();
        
        $query = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status_flag = 'active' THEN 1 ELSE 0 END) as active,
                    SUM(CASE WHEN status_flag = 'hidden' THEN 1 ELSE 0 END) as hidden,
                    SUM(CASE WHEN status_flag = 'under maintenance' THEN 1 ELSE 0 END) as maintenance
                  FROM modules";
        
        $result = $db->query($query);
        $stats = $result->fetch_assoc();
        
        $db->close();
        
        return [
            'success' => true,
            'stats' => $stats
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    }
}
?>
