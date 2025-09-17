<?php
/* Session Cleanup Script */

use ChamiloSession as Session;

require_once __DIR__.'/../global.inc.php';

header('Content-Type: text/html; charset=UTF-8');
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Session Data Management</h2>\n";
echo "<pre>\n";

if (($_POST['action'] ?? '') === 'clear_session') {
    echo "=== Clearing Exercise Session Data ===\n";
    
    $keys_to_clear = [
        'objExercise',
        'questionList', 
        'exerciseResult',
        'exe_id',
        'duration_time',
        'duration_time_previous',
        'question_start'
    ];
    
    foreach ($keys_to_clear as $key) {
        if (Session::read($key)) {
            Session::erase($key);
            echo "✓ Cleared: $key\n";
        } else {
            echo "- Not set: $key\n";
        }
    }
    
    echo "\nSession data cleared. Try the exercise again.\n";
    
} else {
    echo "=== Current Session Data ===\n";
    
    $session_keys = [
        'objExercise' => 'Exercise object',
        'questionList' => 'Question list',
        'exerciseResult' => 'Exercise results',
        'exe_id' => 'Exercise execution ID',
        'duration_time' => 'Duration time tracking',
        'duration_time_previous' => 'Previous duration time',
        'question_start' => 'Question start times'
    ];
    
    foreach ($session_keys as $key => $description) {
        $value = Session::read($key);
        if ($value) {
            if (is_object($value)) {
                echo "✓ $description: " . get_class($value) . " object\n";
                if ($key === 'objExercise' && isset($value->iid)) {
                    echo "    Exercise ID: {$value->iid}\n";
                    echo "    Exercise Title: " . ($value->selectTitle() ?? 'N/A') . "\n";
                }
            } elseif (is_array($value)) {
                echo "✓ $description: Array with " . count($value) . " items\n";
                if ($key === 'questionList') {
                    echo "    Questions: " . implode(', ', array_slice($value, 0, 10)) . 
                         (count($value) > 10 ? '...' : '') . "\n";
                }
            } else {
                echo "✓ $description: $value\n";
            }
        } else {
            echo "✗ $description: Not set\n";
        }
    }
    
    echo "\n=== Session Info ===\n";
    echo "Session ID: " . session_id() . "\n";
    echo "User ID: " . api_get_user_id() . "\n";
    echo "Course ID: " . api_get_course_int_id() . "\n";
    echo "Session ID: " . api_get_session_id() . "\n";
    
    echo "</pre>\n";
    
    echo "<h3>Actions</h3>\n";
    echo "<form method='post'>\n";
    echo "<input type='hidden' name='action' value='clear_session'>\n";
    echo "<p>Clear all exercise-related session data (this might fix session-related issues):</p>\n";
    echo "<input type='submit' value='Clear Session Data'>\n";
    echo "</form>\n";
    
    echo "<p><strong>Recommendations:</strong></p>\n";
    echo "<ul>\n";
    echo "<li>If objExercise or questionList is missing, clear session data and restart the exercise</li>\n";
    echo "<li>If exercise ID doesn't match your current exercise, clear session data</li>\n";
    echo "<li>Check the custom question cleanup if you have type errors</li>\n";
    echo "</ul>\n";
}
?>
