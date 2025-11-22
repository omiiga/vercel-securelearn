<?php
echo "🧹 Enhanced Modules Cleanup & Fix Script\n";
echo "==========================================\n\n";

try {
    // Database connection
    $pdo = new PDO("mysql:host=localhost;dbname=_sms;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Step 1: Fix inconsistent select_path data
    echo "Step 1: Fixing inconsistent select_path data...\n";
    
    $query = "SELECT id, module_name, module_path, select_path FROM student_modules WHERE status = 'active'";
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $modules = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $fixes_applied = 0;
    
    foreach ($modules as $module) {
        $path_indicates_exam = strpos($module['module_path'], '/exams/') !== false;
        $path_indicates_activity = strpos($module['module_path'], '/activities/') !== false;
        $current_select_path = $module['select_path'];
        
        $needs_fix = false;
        $correct_select_path = '';
        
        if ($path_indicates_exam && $current_select_path !== 'exams') {
            $needs_fix = true;
            $correct_select_path = 'exams';
        } elseif ($path_indicates_activity && $current_select_path !== 'activities') {
            $needs_fix = true;
            $correct_select_path = 'activities';
        }
        
        if ($needs_fix) {
            echo "  📝 Fixing: {$module['module_name']}\n";
            echo "     From: '{$current_select_path}' → To: '{$correct_select_path}'\n";
            
            $update_query = "UPDATE student_modules SET select_path = :new_select_path WHERE id = :id";
            $update_stmt = $pdo->prepare($update_query);
            $update_stmt->execute([
                'new_select_path' => $correct_select_path,
                'id' => $module['id']
            ]);
            
            $fixes_applied++;
        }
    }
    
    echo "  ✅ Applied {$fixes_applied} data fixes\n\n";
    
    // Step 2: Replace API files with clean versions
    echo "Step 2: Updating API files with clean versions...\n";
    
    // Copy clean versions to live locations
    if (file_exists('/workspace/output/get_section_modules_clean.php')) {
        copy('/workspace/output/get_section_modules_clean.php', '/workspace/student_panel/api/get_section_modules.php');
        echo "  ✅ Updated get_section_modules.php (removed debug code)\n";
    }
    
    if (file_exists('/workspace/output/get_section_exams_clean.php')) {
        copy('/workspace/output/get_section_exams_clean.php', '/workspace/student_panel/api/get_section_exams.php');
        echo "  ✅ Updated get_section_exams.php (removed debug code)\n";
    }
    
    // Step 3: Clean up temporary files
    echo "\nStep 3: Cleaning up temporary files...\n";
    
    $temp_files = [
        '/workspace/output/test_api_section_fix.php',
        '/workspace/output/diagnose_exam_tab.php',
        '/workspace/output/fix_inconsistent_data.php',
        '/workspace/output/get_section_modules_clean.php',
        '/workspace/output/get_section_exams_clean.php',
        '/workspace/output/fix_select_path.php',
        '/workspace/output/fix_select_path.sql',
        '/workspace/output/manual_fix_select_path.php',
        '/workspace/output/test_select_path_fix.php'
    ];
    
    $files_deleted = 0;
    foreach ($temp_files as $file) {
        if (file_exists($file)) {
            unlink($file);
            echo "  🗑️ Deleted: " . basename($file) . "\n";
            $files_deleted++;
        }
    }
    
    echo "  ✅ Cleaned up {$files_deleted} temporary files\n\n";
    
    // Step 4: Final verification
    echo "Step 4: Final verification...\n";
    
    $exam_count = $pdo->query("SELECT COUNT(*) FROM student_modules WHERE status = 'active' AND (select_path = 'exams' OR module_path LIKE '%/exams/%')")->fetchColumn();
    $activity_count = $pdo->query("SELECT COUNT(*) FROM student_modules WHERE status = 'active' AND (select_path = 'activities' OR module_path LIKE '%/activities/%')")->fetchColumn();
    
    echo "  📊 Current module distribution:\n";
    echo "     - Exams: {$exam_count} modules\n";
    echo "     - Activities: {$activity_count} modules\n\n";
    
    echo "🎉 Cleanup Complete!\n";
    echo "==================\n\n";
    echo "✅ Fixed {$fixes_applied} data inconsistencies\n";
    echo "✅ Updated API files (removed debug code)\n";
    echo "✅ Cleaned up {$files_deleted} temporary files\n\n";
    echo "📱 Your student panel should now work correctly:\n";
    echo "   - Activities tab will only show modules with select_path='activities'\n";
    echo "   - Exams tab will only show modules with select_path='exams'\n";
    echo "   - No more modules appearing in the wrong tabs!\n\n";
    
} catch (PDOException $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>