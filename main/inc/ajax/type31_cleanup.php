<?php
/* Specific Question Type 31 Diagnostic */

use ChamiloSession as Session;

require_once __DIR__.'/../global.inc.php';

header('Content-Type: text/html; charset=UTF-8');
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Question Type 31 Diagnostic</h2>\n";
echo "<pre>\n";

try {
    $c_quiz_question = Database::get_course_table(TABLE_QUIZ_QUESTION);
    $c_quiz_rel_question = Database::get_course_table(TABLE_QUIZ_TEST_QUESTION);
    $track_exercises = Database::get_main_table(TABLE_STATISTIC_TRACK_E_EXERCISES);
    $track_attempts = Database::get_main_table(TABLE_STATISTIC_TRACK_E_ATTEMPT);
    
    echo "=== Looking for Question Type 31 ===\n";
    
    // Find questions with type 31
    $sql = "SELECT iid, question, type, description FROM $c_quiz_question WHERE type = 31";
    $result = Database::query($sql);
    
    if (Database::num_rows($result) > 0) {
        echo "Found questions with type 31:\n";
        while ($row = Database::fetch_array($result)) {
            echo "  Question ID: {$row['iid']}\n";
            echo "  Question: " . substr(strip_tags($row['question']), 0, 100) . "...\n";
            echo "  Type: {$row['type']}\n";
            echo "  Description: " . substr(strip_tags($row['description']), 0, 50) . "...\n\n";
            
            $question_id = $row['iid'];
            
            // Find exercises using this question
            echo "  Exercises using this question:\n";
            $sql2 = "SELECT exercice_id FROM $c_quiz_rel_question WHERE question_id = $question_id";
            $result2 = Database::query($sql2);
            
            $affected_exercises = [];
            while ($row2 = Database::fetch_array($result2)) {
                $exercise_id = $row2['exercice_id'];
                $affected_exercises[] = $exercise_id;
                echo "    - Exercise ID: $exercise_id\n";
                
                // Check if exercise still exists
                $c_quiz = Database::get_course_table(TABLE_QUIZ_TEST);
                $sql3 = "SELECT title, active FROM $c_quiz WHERE iid = $exercise_id";
                $result3 = Database::query($sql3);
                if ($ex_row = Database::fetch_array($result3)) {
                    echo "      Title: {$ex_row['title']}\n";
                    echo "      Active: {$ex_row['active']}\n";
                } else {
                    echo "      ERROR: Exercise not found!\n";
                }
            }
            
            // Find attempts for this question
            echo "  Attempts for this question:\n";
            $sql4 = "SELECT exe_id, user_id, answer FROM $track_attempts WHERE question_id = $question_id LIMIT 10";
            $result4 = Database::query($sql4);
            
            while ($row4 = Database::fetch_array($result4)) {
                echo "    - Attempt: exe_id {$row4['exe_id']}, user {$row4['user_id']}\n";
                
                // Check if the exercise attempt exists
                $sql5 = "SELECT status, exe_exo_id FROM $track_exercises WHERE exe_id = {$row4['exe_id']}";
                $result5 = Database::query($sql5);
                if ($ex_attempt = Database::fetch_array($result5)) {
                    echo "      Status: {$ex_attempt['status']}, Exercise: {$ex_attempt['exe_exo_id']}\n";
                } else {
                    echo "      ERROR: Exercise attempt not found!\n";
                }
            }
            
            echo "\n";
        }
        
        echo "=== Cleanup Actions Available ===\n";
        echo "1. Remove all questions with type 31\n";
        echo "2. Remove exercise-question relationships for type 31\n";
        echo "3. Remove attempts for exercises using type 31 questions\n";
        echo "4. Remove exercise attempts that reference missing exercises\n\n";
        
        if (($_POST['action'] ?? '') === 'cleanup_type_31') {
            echo "=== PERFORMING CLEANUP ===\n";
            
            $cleanup_count = 0;
            
            // Get all question IDs with type 31
            $sql = "SELECT iid FROM $c_quiz_question WHERE type = 31";
            $result = Database::query($sql);
            $type31_questions = [];
            while ($row = Database::fetch_array($result)) {
                $type31_questions[] = $row['iid'];
            }
            
            // Get exercises using these questions
            $affected_exercises = [];
            foreach ($type31_questions as $q_id) {
                $sql = "SELECT DISTINCT exercice_id FROM $c_quiz_rel_question WHERE question_id = $q_id";
                $result = Database::query($sql);
                while ($row = Database::fetch_array($result)) {
                    $affected_exercises[] = $row['exercice_id'];
                }
            }
            
            // Remove attempts for affected exercises
            foreach (array_unique($affected_exercises) as $exercise_id) {
                echo "Removing attempts for exercise $exercise_id...\n";
                $sql = "DELETE FROM $track_exercises WHERE exe_exo_id = $exercise_id";
                Database::query($sql);
                $cleanup_count++;
            }
            
            // Remove question attempts
            foreach ($type31_questions as $q_id) {
                echo "Removing attempts for question $q_id...\n";
                $sql = "DELETE FROM $track_attempts WHERE question_id = $q_id";
                Database::query($sql);
            }
            
            // Remove exercise-question relationships
            foreach ($type31_questions as $q_id) {
                echo "Removing exercise relationships for question $q_id...\n";
                $sql = "DELETE FROM $c_quiz_rel_question WHERE question_id = $q_id";
                Database::query($sql);
            }
            
            // Remove the questions themselves
            foreach ($type31_questions as $q_id) {
                echo "Removing question $q_id...\n";
                $sql = "DELETE FROM $c_quiz_question WHERE iid = $q_id";
                Database::query($sql);
            }
            
            echo "\n✅ Cleanup completed!\n";
            echo "Removed " . count($type31_questions) . " questions of type 31\n";
            echo "Removed attempts for " . count(array_unique($affected_exercises)) . " exercises\n";
        }
        
    } else {
        echo "No questions with type 31 found.\n";
        
        // Check for any questions with type > 30
        echo "\nChecking for other custom question types (> 30):\n";
        $sql = "SELECT type, COUNT(*) as count FROM $c_quiz_question WHERE type > 30 GROUP BY type";
        $result = Database::query($sql);
        
        if (Database::num_rows($result) > 0) {
            while ($row = Database::fetch_array($result)) {
                echo "  Type {$row['type']}: {$row['count']} questions\n";
            }
        } else {
            echo "  No custom question types found.\n";
        }
    }
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}

echo "</pre>\n";

if (($_POST['action'] ?? '') !== 'cleanup_type_31') {
    echo "<form method='post'>\n";
    echo "<input type='hidden' name='action' value='cleanup_type_31'>\n";
    echo "<p><strong>⚠️ WARNING:</strong> This will permanently delete all questions of type 31 and related data!</p>\n";
    echo "<input type='submit' value='Clean Up Type 31 Questions' onclick='return confirm(\"This will permanently delete type 31 questions and all related data. Are you sure?\")'>\n";
    echo "</form>\n";
}

echo "<p><a href='diagnostic_dashboard.php'>← Back to Dashboard</a></p>\n";
?>
