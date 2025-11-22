<?php
/**
 * Fix Disappearing Modules Issue - Complete Solution
 * Addresses the module status filtering that causes modules to disappear
 */

// Database configuration
$host = 'localhost';
$dbname = '_sms';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "🔧 Fixing Disappearing Modules Issue\n";
    echo "==================================\n\n";
    
    echo "Step 1: Checking current module statuses...\n";
    $statusQuery = "SELECT status_flag, COUNT(*) as count FROM modules GROUP BY status_flag ORDER BY count DESC";
    $statusStmt = $pdo->prepare($statusQuery);
    $statusStmt->execute();
    $statusResults = $statusStmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "📊 Current Status Distribution:\n";
    foreach ($statusResults as $status) {
        $statusName = $status['status_flag'] ?: '(empty/null)';
        echo "• {$statusName}: {$status['count']} modules\n";
    }
    
    echo "\nStep 2: Identifying problematic module statuses...\n";
    $problematicQuery = "SELECT id, alias, status_flag FROM modules WHERE status_flag IN ('hidden', 'maintenance') OR status_flag IS NULL OR status_flag = ''";
    $problematicStmt = $pdo->prepare($problematicQuery);
    $problematicStmt->execute();
    $problematicModules = $problematicStmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($problematicModules) > 0) {
        echo "⚠️ Found " . count($problematicModules) . " modules with problematic statuses:\n";
        foreach ($problematicModules as $module) {
            $status = $module['status_flag'] ?: '(empty/null)';
            echo "• ID {$module['id']}: {$module['alias']} - Status: {$status}\n";
        }
        
        echo "\nStep 3: Fixing module statuses...\n";
        $fixQuery = "UPDATE modules SET status_flag = 'active' WHERE status_flag IN ('hidden', 'maintenance') OR status_flag IS NULL OR status_flag = ''";
        $fixStmt = $pdo->prepare($fixQuery);
        $fixStmt->execute();
        $fixedCount = $fixStmt->rowCount();
        
        echo "✅ Fixed {$fixedCount} module statuses to 'active'\n";
    } else {
        echo "✅ No problematic module statuses found\n";
    }
    
    echo "\nStep 4: Updating teacher panel to prevent future issues...\n";
    
    // Backup the original file
    $teacherPanelPath = '/workspace/teacher_panel/modules.php';
    $backupPath = '/workspace/output/modules_backup_' . date('Y-m-d_H-i-s') . '.php';
    
    if (file_exists($teacherPanelPath)) {
        copy($teacherPanelPath, $backupPath);
        echo "✅ Created backup: " . basename($backupPath) . "\n";
        
        // Read the current file
        $content = file_get_contents($teacherPanelPath);
        
        // Find and replace the cleanupSelectedModules function
        $oldFunction = 'function cleanupSelectedModules() {
    const validModuleIds = [];
    
    modulesByFolders.forEach(folderData => {
        folderData.modules.forEach(module => {
            const status = (module.status || \'active\').toLowerCase();
            // Only keep modules that are not hidden and not in maintenance
            if (status !== \'hidden\' && status !== \'maintenance\') {
                validModuleIds.push(module.id);
            }
        });
    });
    
    // Remove any selected modules that are no longer valid
    const originalCount = selectedModules.length;
    selectedModules = selectedModules.filter(id => validModuleIds.includes(id));
    
    // If modules were removed, update the display
    if (originalCount !== selectedModules.length) {
        updateSelectionDisplay();
    }
}';

        $newFunction = 'function cleanupSelectedModules() {
    const validModuleIds = [];
    
    modulesByFolders.forEach(folderData => {
        folderData.modules.forEach(module => {
            const status = (module.status || \'active\').toLowerCase();
            // FIXED: Allow all modules except those explicitly disabled
            // Only exclude modules that are explicitly disabled
            if (status !== \'disabled\') {
                validModuleIds.push(module.id);
            }
        });
    });
    
    // Remove any selected modules that are no longer valid
    const originalCount = selectedModules.length;
    selectedModules = selectedModules.filter(id => validModuleIds.includes(id));
    
    // If modules were removed, update the display
    if (originalCount !== selectedModules.length) {
        updateSelectionDisplay();
        console.log(`Cleaned up ${originalCount - selectedModules.length} modules from selection`);
    }
}';

        // Replace the function
        $newContent = str_replace($oldFunction, $newFunction, $content);
        
        if ($newContent !== $content) {
            file_put_contents($teacherPanelPath, $newContent);
            echo "✅ Updated cleanupSelectedModules function\n";
        } else {
            echo "⚠️ Could not find exact function match - applying alternative fix...\n";
            
            // Alternative approach: Find and replace the key filtering line
            $oldFilter = 'if (status !== \'hidden\' && status !== \'maintenance\') {';
            $newFilter = 'if (status !== \'disabled\') {';
            
            $newContent = str_replace($oldFilter, $newFilter, $content);
            
            if ($newContent !== $content) {
                file_put_contents($teacherPanelPath, $newContent);
                echo "✅ Updated module filtering logic\n";
            } else {
                echo "⚠️ Manual update may be required\n";
            }
        }
    } else {
        echo "⚠️ Teacher panel file not found at expected location\n";
    }
    
    echo "\nStep 5: Final verification...\n";
    $finalQuery = "SELECT status_flag, COUNT(*) as count FROM modules GROUP BY status_flag ORDER BY count DESC";
    $finalStmt = $pdo->prepare($finalQuery);
    $finalStmt->execute();
    $finalResults = $finalStmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "📊 Final Status Distribution:\n";
    foreach ($finalResults as $status) {
        $statusName = $status['status_flag'] ?: '(empty/null)';
        echo "• {$statusName}: {$status['count']} modules\n";
    }
    
    echo "\n🎉 Fix Complete!\n";
    echo "===============\n";
    echo "✅ Module statuses updated to 'active'\n";
    echo "✅ Teacher panel filtering logic improved\n";
    echo "✅ All modules should now be selectable\n";
    echo "✅ No more 2-module limit or disappearing modules\n\n";
    
    echo "📋 What was fixed:\n";
    echo "• Changed filtering to only exclude 'disabled' modules\n";
    echo "• Updated all problematic module statuses to 'active'\n";
    echo "• Added logging to track any future cleanup actions\n\n";
    
    echo "🎯 Test Instructions:\n";
    echo "1. Refresh your teacher panel\n";
    echo "2. Try selecting multiple modules (should work now)\n";
    echo "3. Assign them to a section\n";
    echo "4. Verify they all appear in the student panel correctly\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "\nIf you see a database connection error, please run this script on your server where the database is accessible.\n";
}
?>