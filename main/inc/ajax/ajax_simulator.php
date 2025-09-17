<?php
/* AJAX Call Simulator */

use ChamiloSession as Session;

require_once __DIR__.'/../global.inc.php';

header('Content-Type: text/html; charset=UTF-8');
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>AJAX Call Simulator</h2>\n";

if (($_POST['action'] ?? '') === 'simulate_ajax') {
    echo "<h3>Simulating AJAX Call</h3>\n";
    echo "<pre>\n";
    
    // Simulate the exact parameters from the AJAX call
    $exe_id = $_POST['exe_id'] ?? '';
    $question_id = $_POST['question_id'] ?? '';
    $choice_value = $_POST['choice_value'] ?? '';
    
    echo "Parameters:\n";
    echo "  exe_id: $exe_id\n";
    echo "  question_id: $question_id\n";
    echo "  choice_value: $choice_value\n\n";
    
    // Build the request data like the JavaScript does
    $cidReq = api_get_course_id();
    $session_id = api_get_session_id();
    
    $params = "exe_id=$exe_id&exerciseId=&learnpath_id=0&learnpath_item_id=0&learnpath_item_view_id=0&cidReq=$cidReq&id_session=$session_id&gidReq=0&gradebook=0&origin=&reminder=0";
    
    $post_data = $params . "&type=simple&question_id=$question_id";
    if ($choice_value) {
        $post_data .= "&choice[$question_id]=$choice_value";
    }
    
    echo "Simulated POST data:\n$post_data\n\n";
    
    // Try to make the actual call
    try {
        $url = "http://localhost/main/inc/ajax/exercise.ajax.php?cidReq=$cidReq&id_session=$session_id&gidReq=0&gradebook=0&origin=&a=save_exercise_by_now";
        
        echo "URL: $url\n\n";
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post_data);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_COOKIEFILE, ''); // Use session cookies
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        echo "HTTP Response Code: $http_code\n";
        if ($error) {
            echo "CURL Error: $error\n";
        }
        echo "Response:\n$response\n";
        
    } catch (Exception $e) {
        echo "Error: " . $e->getMessage() . "\n";
    }
    
    echo "</pre>\n";
    
} else {
    echo "<p>This tool simulates the exact AJAX call that's failing to help debug the 500 error.</p>\n";
    
    // Get recent exercise attempts for testing
    try {
        $track_exercises = Database::get_main_table(TABLE_STATISTIC_TRACK_E_EXERCISES);
        $sql = "SELECT exe_id, exe_exo_id, exe_user_id, status FROM $track_exercises WHERE exe_user_id = " . api_get_user_id() . " ORDER BY exe_date DESC LIMIT 5";
        $result = Database::query($sql);
        
        echo "<h3>Your Recent Exercise Attempts:</h3>\n";
        echo "<table border='1' style='border-collapse: collapse;'>\n";
        echo "<tr><th>Exe ID</th><th>Exercise ID</th><th>Status</th><th>Test</th></tr>\n";
        
        while ($row = Database::fetch_array($result)) {
            echo "<tr>";
            echo "<td>{$row['exe_id']}</td>";
            echo "<td>{$row['exe_exo_id']}</td>";
            echo "<td>{$row['status']}</td>";
            echo "<td><button onclick=\"document.getElementById('exe_id').value='{$row['exe_id']}'\">Use This</button></td>";
            echo "</tr>\n";
        }
        echo "</table>\n";
        
    } catch (Exception $e) {
        echo "<p>Could not load exercise attempts: " . $e->getMessage() . "</p>\n";
    }
    
    echo "<form method='post'>\n";
    echo "<input type='hidden' name='action' value='simulate_ajax'>\n";
    echo "<table>\n";
    echo "<tr><td>Exercise Attempt ID (exe_id):</td><td><input type='text' name='exe_id' id='exe_id' required></td></tr>\n";
    echo "<tr><td>Question ID:</td><td><input type='text' name='question_id' value='1'></td></tr>\n";
    echo "<tr><td>Choice Value:</td><td><input type='text' name='choice_value' value='test_answer'></td></tr>\n";
    echo "</table>\n";
    echo "<br><input type='submit' value='Simulate AJAX Call'>\n";
    echo "</form>\n";
    
    echo "<p><strong>Note:</strong> Make sure to enable debug mode first using the <a href='debug_toggle.php'>Debug Toggle</a> tool.</p>\n";
}
?>
