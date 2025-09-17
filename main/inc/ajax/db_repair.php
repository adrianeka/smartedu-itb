<?php
/* Database repair script for exercise issues */

use ChamiloSession as Session;

require_once __DIR__.'/../global.inc.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Database Repair Utility</h2>\n";
echo "<pre>\n";

if (($_POST['action'] ?? '') === 'repair') {
    echo "=== Starting Database Repair ===\n";
    
    try {
        $track_exercises = Database::get_main_table(TABLE_STATISTIC_TRACK_E_EXERCISES);
        $track_attempts = Database::get_main_table(TABLE_STATISTIC_TRACK_E_ATTEMPT);
        $c_quiz = Database::get_course_table(TABLE_QUIZ_TEST);
        
        $repairs_made = 0;
        
        // 1. Fix NULL data_tracking fields
        echo "1. Fixing NULL data_tracking fields...\n";
        $sql = "UPDATE $track_exercises 
                SET data_tracking = '' 
                WHERE data_tracking IS NULL";
        $result = Database::query($sql);
        $affected = Database::affected_rows($result);
        echo "   Fixed $affected records with NULL data_tracking\n";
        $repairs_made += $affected;
        
        // 2. Fix inconsistent status fields
        echo "2. Fixing inconsistent status fields...\n";
        $sql = "UPDATE $track_exercises 
                SET status = 'incomplete' 
                WHERE status NOT IN ('complete', 'incomplete', 'deleted')";
        $result = Database::query($sql);
        $affected = Database::affected_rows($result);
        echo "   Fixed $affected records with invalid status\n";
        $repairs_made += $affected;
        
        // 3. Remove orphaned exercise attempts
        echo "3. Checking for orphaned exercise attempts...\n";
        $sql = "SELECT COUNT(*) as count 
                FROM $track_exercises t 
                LEFT JOIN $c_quiz q ON t.exe_exo_id = q.iid 
                WHERE q.iid IS NULL";
        $result = Database::query($sql);
        $row = Database::fetch_array($result);
        
        if ($row['count'] > 0) {
            echo "   Found {$row['count']} orphaned attempts\n";
            if (($_POST['remove_orphaned'] ?? '') === 'yes') {
                $sql = "DELETE t FROM $track_exercises t 
                        LEFT JOIN $c_quiz q ON t.exe_exo_id = q.iid 
                        WHERE q.iid IS NULL";
                $result = Database::query($sql);
                $affected = Database::affected_rows($result);
                echo "   Removed $affected orphaned attempts\n";
                $repairs_made += $affected;
            } else {
                echo "   (Skipped - not requested)\n";
            }
        } else {
            echo "   No orphaned attempts found\n";
        }
        
        // 4. Rebuild missing data_tracking from attempts
        echo "4. Rebuilding missing data_tracking...\n";
        $sql = "SELECT exe_id FROM $track_exercises WHERE (data_tracking = '' OR data_tracking IS NULL)";
        $result = Database::query($sql);
        $rebuilt = 0;
        
        while ($row = Database::fetch_array($result)) {
            $exe_id = $row['exe_id'];
            
            // Get questions from attempts
            $sql2 = "SELECT DISTINCT question_id 
                     FROM $track_attempts 
                     WHERE exe_id = $exe_id 
                     ORDER BY question_id";
            $result2 = Database::query($sql2);
            
            $questions = [];
            while ($row2 = Database::fetch_array($result2)) {
                $questions[] = $row2['question_id'];
            }
            
            if (!empty($questions)) {
                $data_tracking = implode(',', $questions);
                $sql3 = "UPDATE $track_exercises 
                         SET data_tracking = '$data_tracking' 
                         WHERE exe_id = $exe_id";
                Database::query($sql3);
                $rebuilt++;
            }
        }
        
        echo "   Rebuilt data_tracking for $rebuilt exercises\n";
        $repairs_made += $rebuilt;
        
        echo "\n=== Repair Complete ===\n";
        echo "Total repairs made: $repairs_made\n";
        
    } catch (Exception $e) {
        echo "Error during repair: " . $e->getMessage() . "\n";
    }
    
} else {
    echo "=== Database Repair Options ===\n";
    echo "This script can fix common database issues:\n\n";
    echo "1. Fix NULL data_tracking fields\n";
    echo "2. Fix inconsistent status fields\n";
    echo "3. Remove orphaned exercise attempts\n";
    echo "4. Rebuild missing data_tracking from attempts\n\n";
    
    echo "</pre>\n";
    echo "<form method='post'>\n";
    echo "<input type='hidden' name='action' value='repair'>\n";
    echo "<label><input type='checkbox' name='remove_orphaned' value='yes'> Remove orphaned exercise attempts (CAUTION)</label><br><br>\n";
    echo "<input type='submit' value='Run Repair' onclick='return confirm(\"Are you sure? This will modify the database.\")'>\n";
    echo "</form>\n";
    echo "<pre>\n";
}

echo "</pre>\n";
?>
