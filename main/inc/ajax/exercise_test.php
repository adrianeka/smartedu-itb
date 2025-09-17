<?php
/* Comprehensive exercise system test */

use ChamiloSession as Session;

require_once __DIR__.'/../global.inc.php';

header('Content-Type: text/html; charset=UTF-8');

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Exercise System Test</h2>\n";

// Check if exe_id is provided
$exe_id = isset($_GET['exe_id']) ? (int)$_GET['exe_id'] : null;

if ($exe_id) {
    echo "<h3>Testing exe_id: $exe_id</h3>\n";
    echo "<pre>\n";
    
    try {
        // Test 1: Check if exe_id exists
        echo "1. Checking if exe_id exists in database...\n";
        $track_exercises = Database::get_main_table(TABLE_STATISTIC_TRACK_E_EXERCISES);
        $sql = "SELECT * FROM $track_exercises WHERE exe_id = $exe_id";
        $result = Database::query($sql);
        
        if ($row = Database::fetch_array($result)) {
            echo "   ✓ Found exercise attempt\n";
            echo "   - Exercise ID: {$row['exe_exo_id']}\n";
            echo "   - User ID: {$row['exe_user_id']}\n";
            echo "   - Status: {$row['status']}\n";
            echo "   - Data tracking: " . ($row['data_tracking'] ?: 'EMPTY') . "\n";
            
            $exercise_id = $row['exe_exo_id'];
            $user_id = $row['exe_user_id'];
            
            // Test 2: Check if exercise exists
            echo "\n2. Checking if exercise exists...\n";
            $c_quiz = Database::get_course_table(TABLE_QUIZ_TEST);
            $sql2 = "SELECT iid, title, active FROM $c_quiz WHERE iid = $exercise_id";
            $result2 = Database::query($sql2);
            
            if ($quiz_row = Database::fetch_array($result2)) {
                echo "   ✓ Exercise found: {$quiz_row['title']}\n";
                echo "   - Active: {$quiz_row['active']}\n";
                
                if ($quiz_row['active'] != 1) {
                    echo "   ⚠ WARNING: Exercise is not active!\n";
                }
            } else {
                echo "   ✗ ERROR: Exercise not found!\n";
            }
            
            // Test 3: Check questions
            echo "\n3. Checking questions...\n";
            if (!empty($row['data_tracking'])) {
                $questions = explode(',', $row['data_tracking']);
                echo "   Questions in tracking: " . count($questions) . "\n";
                
                $c_quiz_question = Database::get_course_table(TABLE_QUIZ_QUESTION);
                foreach ($questions as $q_id) {
                    $sql3 = "SELECT iid, question FROM $c_quiz_question WHERE iid = " . intval($q_id);
                    $result3 = Database::query($sql3);
                    if ($q_row = Database::fetch_array($result3)) {
                        echo "   ✓ Question $q_id: " . substr($q_row['question'], 0, 50) . "...\n";
                    } else {
                        echo "   ✗ Question $q_id: NOT FOUND\n";
                    }
                }
            } else {
                echo "   ⚠ No questions tracked\n";
                
                // Try to find questions from attempts
                $track_attempts = Database::get_main_table(TABLE_STATISTIC_TRACK_E_ATTEMPT);
                $sql3 = "SELECT DISTINCT question_id FROM $track_attempts WHERE exe_id = $exe_id";
                $result3 = Database::query($sql3);
                
                if (Database::num_rows($result3) > 0) {
                    echo "   Found questions in attempts table:\n";
                    while ($attempt_row = Database::fetch_array($result3)) {
                        echo "   - Question: {$attempt_row['question_id']}\n";
                    }
                }
            }
            
            // Test 4: Check user permissions
            echo "\n4. Checking user permissions...\n";
            $current_user = api_get_user_id();
            echo "   Current user: $current_user\n";
            echo "   Exercise user: $user_id\n";
            
            if ($current_user == $user_id) {
                echo "   ✓ User matches\n";
            } else {
                echo "   ⚠ User mismatch\n";
            }
            
            if (api_is_allowed_to_session_edit()) {
                echo "   ✓ Has session edit permissions\n";
            } else {
                echo "   ✗ No session edit permissions\n";
            }
            
            // Test 5: Session data
            echo "\n5. Checking session data...\n";
            $objExercise = Session::read('objExercise');
            $questionList = Session::read('questionList');
            
            if ($objExercise) {
                echo "   ✓ objExercise in session: Exercise ID {$objExercise->iid}\n";
                if ($objExercise->iid == $exercise_id) {
                    echo "   ✓ Session exercise matches database\n";
                } else {
                    echo "   ⚠ Session exercise mismatch (session: {$objExercise->iid}, db: $exercise_id)\n";
                }
            } else {
                echo "   ✗ objExercise missing from session\n";
            }
            
            if ($questionList) {
                echo "   ✓ questionList in session: " . count($questionList) . " questions\n";
            } else {
                echo "   ✗ questionList missing from session\n";
            }
            
        } else {
            echo "   ✗ Exercise attempt not found!\n";
        }
        
    } catch (Exception $e) {
        echo "ERROR: " . $e->getMessage() . "\n";
    }
    
    echo "</pre>\n";
    echo "<p><a href='?'>← Back to main test</a></p>\n";
    
} else {
    // Show recent exercises to test
    echo "<h3>Recent Exercise Attempts (click to test):</h3>\n";
    
    try {
        $track_exercises = Database::get_main_table(TABLE_STATISTIC_TRACK_E_EXERCISES);
        $sql = "SELECT exe_id, exe_exo_id, exe_user_id, exe_date, status 
                FROM $track_exercises 
                ORDER BY exe_date DESC 
                LIMIT 20";
        $result = Database::query($sql);
        
        echo "<table border='1' style='border-collapse: collapse;'>\n";
        echo "<tr><th>Exe ID</th><th>Exercise ID</th><th>User ID</th><th>Date</th><th>Status</th><th>Test</th></tr>\n";
        
        while ($row = Database::fetch_array($result)) {
            echo "<tr>";
            echo "<td>{$row['exe_id']}</td>";
            echo "<td>{$row['exe_exo_id']}</td>";
            echo "<td>{$row['exe_user_id']}</td>";
            echo "<td>{$row['exe_date']}</td>";
            echo "<td>{$row['status']}</td>";
            echo "<td><a href='?exe_id={$row['exe_id']}'>Test</a></td>";
            echo "</tr>\n";
        }
        
        echo "</table>\n";
        
    } catch (Exception $e) {
        echo "<p>Error: " . $e->getMessage() . "</p>\n";
    }
    
    echo "<h3>Quick Actions:</h3>\n";
    echo "<ul>\n";
    echo "<li><a href='db_diagnostic.php'>Run Database Diagnostic</a></li>\n";
    echo "<li><a href='db_repair.php'>Run Database Repair</a></li>\n";
    echo "<li><a href='exercise_debug.php?a=save_exercise_by_now'>Test Exercise Debug</a></li>\n";
    echo "</ul>\n";
}
?>
