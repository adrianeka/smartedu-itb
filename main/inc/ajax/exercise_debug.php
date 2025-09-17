<?php
/* Debug script for exercise AJAX 500 error */

use ChamiloSession as Session;

require_once __DIR__.'/../global.inc.php';
$current_course_tool = TOOL_QUIZ;

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

// Check if the user has access to the contextual course/session
api_protect_course_script(true);

$action = $_REQUEST['a'] ?? '';
$course_id = api_get_course_int_id();
$session_id = isset($_REQUEST['session_id']) ? (int) $_REQUEST['session_id'] : api_get_session_id();
$course_code = isset($_REQUEST['cidReq']) ? $_REQUEST['cidReq'] : api_get_course_id();
$currentUserId = api_get_user_id();
$exeId = isset($_REQUEST['exe_id']) ? $_REQUEST['exe_id'] : 0;

echo "Debug info:\n";
echo "Action: " . $action . "\n";
echo "Course ID: " . $course_id . "\n";
echo "Session ID: " . $session_id . "\n";
echo "User ID: " . $currentUserId . "\n";
echo "Exe ID: " . $exeId . "\n";

if ($action === 'save_exercise_by_now') {
    echo "=== Debugging save_exercise_by_now ===\n";
    
    // Check course info
    $course_info = api_get_course_info_by_id($course_id);
    if (empty($course_info)) {
        echo "ERROR: Course info is empty\n";
        exit;
    }
    echo "Course info OK\n";
    
    // Check session edit permissions
    if (false === api_is_allowed_to_session_edit()) {
        echo "ERROR: User does not have session edit permissions\n";
        exit;
    }
    echo "Session edit permissions OK\n";
    
    // Check session variables
    $objExercise = Session::read('objExercise');
    $question_list = Session::read('questionList');
    
    echo "objExercise: " . (empty($objExercise) ? "EMPTY" : "OK") . "\n";
    echo "question_list: " . (empty($question_list) ? "EMPTY" : "OK") . "\n";
    
    if (empty($question_list) || empty($objExercise)) {
        echo "ERROR: Missing session variables\n";
        if (empty($question_list)) {
            echo "- question_list is empty\n";
        }
        if (empty($objExercise)) {
            echo "- objExercise is empty\n";
        }
        exit;
    }
    
    // Check exercise stat info
    $exercise_stat_info = $objExercise->get_stat_track_exercise_info_by_exe_id($exeId);
    if (empty($exercise_stat_info)) {
        echo "ERROR: Exercise stat info is empty for exe_id: $exeId\n";
        exit;
    }
    echo "Exercise stat info OK\n";
    
    // Check request data
    $type = $_REQUEST['type'] ?? null;
    $choice = $_REQUEST['choice'] ?? [];
    $question_id = isset($_REQUEST['question_id']) ? (int) $_REQUEST['question_id'] : null;
    
    echo "Type: " . ($type ?: 'NULL') . "\n";
    echo "Choice data: " . (empty($choice) ? "EMPTY" : "OK") . "\n";
    echo "Question ID: " . ($question_id ?: 'NULL') . "\n";
    
    echo "All checks passed - the AJAX should work\n";
} else {
    echo "Not the save_exercise_by_now action\n";
}
?>
