<?php
/* Custom Question Type Cleanup Script */

use ChamiloSession as Session;

require_once __DIR__.'/../global.inc.php';

header('Content-Type: text/html; charset=UTF-8');

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Custom Question Type Cleanup</h2>\n";
echo "<pre>\n";

if (($_POST['action'] ?? '') === 'cleanup') {
    echo "=== Starting Custom Question Type Cleanup ===\n";
    
    try {
        // Get table names
        $c_quiz_question = Database::get_course_table(TABLE_QUIZ_QUESTION);
        $c_quiz_rel_question = Database::get_course_table(TABLE_QUIZ_TEST_QUESTION);
        $track_exercises = Database::get_main_table(TABLE_STATISTIC_TRACK_E_EXERCISES);
        $track_attempts = Database::get_main_table(TABLE_STATISTIC_TRACK_E_ATTEMPT);
        
        echo "Table names:\n";
        echo "- Questions: $c_quiz_question\n";
        echo "- Quiz-Question relations: $c_quiz_rel_question\n";
        echo "- Exercise tracking: $track_exercises\n";
        echo "- Attempt tracking: $track_attempts\n\n";
        
        // 1. Find custom question types (usually have type > 30, as Chamilo has expanded to include more built-in types)
        echo "1. Finding custom question types...\n";
        $sql = "SELECT iid, question, type FROM $c_quiz_question WHERE type > 30 OR type NOT IN (1,2,3,4,5,6,7,8,9,10,11,12,13,14,15,16,17,18,19,20,21,22,23,24,25,26,27,28,29,30)";
        $result = Database::query($sql);
        
        $custom_questions = [];
        while ($row = Database::fetch_array($result)) {
            $custom_questions[] = $row;
            echo "   Found custom question: ID {$row['iid']}, Type {$row['type']}, Text: " . substr($row['question'], 0, 50) . "...\n";
        }
        
        if (empty($custom_questions)) {
            echo "   No custom question types found.\n";
        }
        
        // 2. Find exercises using these questions
        echo "\n2. Finding exercises using custom questions...\n";
        $affected_exercises = [];
        foreach ($custom_questions as $question) {
            $sql = "SELECT DISTINCT exercice_id FROM $c_quiz_rel_question WHERE question_id = {$question['iid']}";
            $result = Database::query($sql);
            while ($row = Database::fetch_array($result)) {
                $affected_exercises[] = $row['exercice_id'];
                echo "   Exercise {$row['exercice_id']} uses custom question {$question['iid']}\n";
            }
        }
        
        // 3. Find attempts for these exercises
        echo "\n3. Finding attempts for affected exercises...\n";
        $affected_attempts = [];
        foreach (array_unique($affected_exercises) as $exercise_id) {
            $sql = "SELECT exe_id FROM $track_exercises WHERE exe_exo_id = $exercise_id";
            $result = Database::query($sql);
            while ($row = Database::fetch_array($result)) {
                $affected_attempts[] = $row['exe_id'];
                echo "   Found attempt: exe_id {$row['exe_id']}\n";
            }
        }
        
        // 4. Cleanup process
            if (($_POST['confirm_cleanup'] ?? '') === 'yes') {
                echo "\n4. Starting cleanup process...\n";            $cleanup_count = 0;
            
            // Remove attempts for affected exercises
            foreach ($affected_attempts as $exe_id) {
                echo "   Removing attempts for exe_id $exe_id...\n";
                
                // Remove from track_e_attempt
                $sql = "DELETE FROM $track_attempts WHERE exe_id = $exe_id";
                Database::query($sql);
                
                // Remove from track_e_exercises
                $sql = "DELETE FROM $track_exercises WHERE exe_id = $exe_id";
                Database::query($sql);
                
                $cleanup_count++;
            }
            
            // Remove quiz-question relationships
            foreach ($custom_questions as $question) {
                echo "   Removing quiz relationships for question {$question['iid']}...\n";
                $sql = "DELETE FROM $c_quiz_rel_question WHERE question_id = {$question['iid']}";
                Database::query($sql);
            }
            
            // Remove custom questions
            foreach ($custom_questions as $question) {
                echo "   Removing custom question {$question['iid']}...\n";
                $sql = "DELETE FROM $c_quiz_question WHERE iid = {$question['iid']}";
                Database::query($sql);
            }
            
            echo "\n=== Cleanup Complete ===\n";
            echo "Removed $cleanup_count exercise attempts\n";
            echo "Removed " . count($custom_questions) . " custom questions\n";
            echo "Removed relationships for " . count(array_unique($affected_exercises)) . " exercises\n";
            
        } else {
            echo "\n4. Cleanup not performed (confirmation required)\n";
            echo "   Found " . count($affected_attempts) . " attempts that would be removed\n";
            echo "   Found " . count($custom_questions) . " custom questions that would be removed\n";
        }
        
    } catch (Exception $e) {
        echo "ERROR: " . $e->getMessage() . "\n";
        echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
    }
    
} else {
    echo "=== Custom Question Type Analysis ===\n";
    
    try {
        $c_quiz_question = Database::get_course_table(TABLE_QUIZ_QUESTION);
        
        echo "Checking for custom question types...\n\n";
        
        // Show all question types
        $sql = "SELECT type, COUNT(*) as count FROM $c_quiz_question GROUP BY type ORDER BY type";
        $result = Database::query($sql);
        
        echo "Question types in database:\n";
        $standard_types = [
            1 => 'Multiple choice (unique answer)',
            2 => 'Multiple choice (multiple answers)',
            3 => 'Fill in blanks',
            4 => 'Matching',
            5 => 'Free answer',
            6 => 'Hot spot',
            7 => 'Exact match',
            8 => 'Unique answer with unknown',
            9 => 'Multiple answer true/false',
            10 => 'Combination true/false/don\'t know',
            11 => 'Exact selection',
            12 => 'Combination multiple choice true/false/don\'t know',
            13 => 'Global multiple answer',
            14 => 'Calculated answer',
            15 => 'Upload answer',
            16 => 'Oral expression',
            17 => 'Multiple answer combination',
            18 => 'Multiple answer combination true/false',
            19 => 'Reading comprehension',
            20 => 'Matching draggable',
            21 => 'Matching draggable combination',
            22 => 'Annotation',
            23 => 'Hot spot delineation',
            24 => 'Hot spot combination',
            25 => 'Multiple answer true/false degree certainty',
            26 => 'Draggable',
            27 => 'Multiple answer dropdown',
            28 => 'Multiple answer dropdown combination',
            29 => 'Multiple answer dropdown with exact selection',
            30 => 'Answer in office document'
        ];
        
        $custom_found = false;
        while ($row = Database::fetch_array($result)) {
            $type = $row['type'];
            $count = $row['count'];
            
            if (isset($standard_types[$type])) {
                echo "  Type $type: {$standard_types[$type]} ($count questions)\n";
            } else {
                echo "  Type $type: CUSTOM/UNKNOWN ($count questions) ⚠\n";
                $custom_found = true;
            }
        }
        
        if ($custom_found) {
            echo "\n⚠ WARNING: Custom question types found!\n";
            echo "These may be causing the 500 error.\n\n";
        } else {
            echo "\n✓ No custom question types found.\n\n";
        }
        
    } catch (Exception $e) {
        echo "ERROR: " . $e->getMessage() . "\n";
    }
    
    echo "</pre>\n";
    
    echo "<h3>Cleanup Options</h3>\n";
    echo "<form method='post'>\n";
    echo "<input type='hidden' name='action' value='cleanup'>\n";
    echo "<p>⚠ <strong>CAUTION:</strong> This will permanently delete custom questions and related test attempts!</p>\n";
    echo "<label><input type='checkbox' name='confirm_cleanup' value='yes'> I understand and want to remove custom question types and related data</label><br><br>\n";
    echo "<input type='submit' value='Run Cleanup' onclick='return confirm(\"This will permanently delete data. Are you sure?\")'>\n";
    echo "</form>\n";
}
?>
