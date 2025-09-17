<?php
/* Database diagnostic script for exercise errors */

use ChamiloSession as Session;

require_once __DIR__.'/../global.inc.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

echo "<h2>Database Diagnostic Report</h2>\n";
echo "<pre>\n";

try {
    // Check database connection
    echo "=== Database Connection Test ===\n";
    $connection = Database::getManager()->getConnection();
    echo "Database connection: OK\n";
    echo "Database name: " . $connection->getDatabase() . "\n";
    
    // Get exercise tables info
    echo "\n=== Exercise Tables Check ===\n";
    
    $tables_to_check = [
        'c_quiz' => 'Exercises/Quizzes table',
        'track_e_exercises' => 'Exercise attempts tracking',
        'track_e_attempt' => 'Question attempts tracking',
        'c_quiz_question' => 'Quiz questions table',
        'c_quiz_rel_question' => 'Quiz-Question relationships'
    ];
    
    foreach ($tables_to_check as $table => $description) {
        try {
            if (strpos($table, 'c_') === 0) {
                $full_table = Database::get_course_table($table);
            } else {
                $full_table = Database::get_main_table($table);
            }
            
            echo "Checking $description...\n";
            echo "  Generated table name: $full_table\n";
            
            $sql = "SELECT COUNT(*) as count FROM $full_table LIMIT 1";
            $result = Database::query($sql);
            if ($result) {
                $row = Database::fetch_array($result);
                echo "  ✓ OK - {$row['count']} records\n";
            }
        } catch (Exception $e) {
            echo "  ✗ ERROR - " . $e->getMessage() . "\n";
            
            // Try to find the correct table name
            if (strpos($e->getMessage(), "doesn't exist") !== false) {
                echo "  Attempting to find correct table name...\n";
                try {
                    $sql = "SHOW TABLES LIKE '%quiz%'";
                    $result = Database::query($sql);
                    echo "  Available quiz-related tables:\n";
                    while ($row = Database::fetch_array($result)) {
                        echo "    - " . $row[0] . "\n";
                    }
                } catch (Exception $e2) {
                    echo "    Could not list tables: " . $e2->getMessage() . "\n";
                }
            }
        }
        echo "\n";
    }
    
    // Check for recent exercise attempts
    echo "\n=== Recent Exercise Attempts ===\n";
    try {
        $track_exercises = Database::get_main_table(TABLE_STATISTIC_TRACK_E_EXERCISES);
        $sql = "SELECT exe_id, exe_exo_id, exe_user_id, exe_date, status, data_tracking 
                FROM $track_exercises 
                ORDER BY exe_date DESC 
                LIMIT 10";
        $result = Database::query($sql);
        
        if (Database::num_rows($result) > 0) {
            echo "Recent exercise attempts:\n";
            while ($row = Database::fetch_array($result)) {
                echo "- exe_id: {$row['exe_id']}, exercise: {$row['exe_exo_id']}, user: {$row['exe_user_id']}, status: {$row['status']}\n";
                echo "  Date: {$row['exe_date']}, Questions: " . (empty($row['data_tracking']) ? "NONE" : $row['data_tracking']) . "\n";
            }
        } else {
            echo "No recent exercise attempts found\n";
        }
    } catch (Exception $e) {
        echo "Error checking exercise attempts: " . $e->getMessage() . "\n";
    }
    
    // Check for exercises with missing data
    echo "\n=== Data Integrity Check ===\n";
    try {
        $track_exercises = Database::get_main_table(TABLE_STATISTIC_TRACK_E_EXERCISES);
        
        // Check for attempts without data_tracking
        $sql = "SELECT COUNT(*) as count FROM $track_exercises WHERE (data_tracking IS NULL OR data_tracking = '')";
        $result = Database::query($sql);
        $row = Database::fetch_array($result);
        echo "Exercise attempts without question tracking: {$row['count']}\n";
        
        // Check for attempts with status 'incomplete'
        $sql = "SELECT COUNT(*) as count FROM $track_exercises WHERE status = 'incomplete'";
        $result = Database::query($sql);
        $row = Database::fetch_array($result);
        echo "Incomplete exercise attempts: {$row['count']}\n";
        
        // Check for orphaned attempts (exercises that don't exist)
        $c_quiz = Database::get_course_table(TABLE_QUIZ_TEST);
        $sql = "SELECT COUNT(*) as count 
                FROM $track_exercises t 
                LEFT JOIN $c_quiz q ON t.exe_exo_id = q.iid 
                WHERE q.iid IS NULL";
        $result = Database::query($sql);
        $row = Database::fetch_array($result);
        echo "Orphaned exercise attempts (exercise doesn't exist): {$row['count']}\n";
        
    } catch (Exception $e) {
        echo "Error during integrity check: " . $e->getMessage() . "\n";
    }
    
    // Check current session data
    echo "\n=== Current Session Data ===\n";
    echo "objExercise: " . (Session::read('objExercise') ? "Present" : "Missing") . "\n";
    echo "questionList: " . (Session::read('questionList') ? "Present" : "Missing") . "\n";
    echo "exe_id: " . (Session::read('exe_id') ?: "Not set") . "\n";
    
    // Check for specific exercise if exe_id is provided
    if (!empty($_GET['exe_id'])) {
        $exe_id = (int)$_GET['exe_id'];
        echo "\n=== Specific Exercise Check (exe_id: $exe_id) ===\n";
        
        $sql = "SELECT * FROM $track_exercises WHERE exe_id = $exe_id";
        $result = Database::query($sql);
        
        if ($row = Database::fetch_array($result)) {
            echo "Exercise found:\n";
            foreach ($row as $key => $value) {
                if (!is_numeric($key)) {
                    echo "  $key: " . (strlen($value) > 100 ? substr($value, 0, 100) . "..." : $value) . "\n";
                }
            }
            
            // Check if the exercise still exists
            $c_quiz = Database::get_course_table(TABLE_QUIZ_TEST);
            $sql2 = "SELECT title, active FROM $c_quiz WHERE iid = {$row['exe_exo_id']}";
            $result2 = Database::query($sql2);
            if ($quiz_row = Database::fetch_array($result2)) {
                echo "\nLinked exercise:\n";
                echo "  Title: {$quiz_row['title']}\n";
                echo "  Active: {$quiz_row['active']}\n";
            } else {
                echo "\nERROR: Linked exercise (id: {$row['exe_exo_id']}) not found!\n";
            }
        } else {
            echo "Exercise attempt not found!\n";
        }
    }
    
} catch (Exception $e) {
    echo "Fatal error: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}

echo "</pre>\n";
echo "<h3>Quick Links</h3>\n";
echo "<ul>\n";
echo "<li><a href='table_diagnostic.php'>Table Name Diagnostic</a></li>\n";
echo "<li><a href='custom_question_cleanup.php'>Custom Question Cleanup</a></li>\n";
echo "<li><a href='session_cleanup.php'>Session Data Management</a></li>\n";
echo "<li><a href='db_repair.php'>Database Repair</a></li>\n";
echo "</ul>\n";
echo "<p><a href='?exe_id='>Add &exe_id=X to check specific exercise</a></p>\n";
?>
