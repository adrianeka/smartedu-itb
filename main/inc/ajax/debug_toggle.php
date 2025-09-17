<?php
/* Quick Debug Toggle for Exercise AJAX */

require_once __DIR__.'/../global.inc.php';

header('Content-Type: text/html; charset=UTF-8');

echo "<h2>Exercise AJAX Debug Toggle</h2>\n";

$ajax_file = __DIR__ . '/exercise.ajax.php';

if (($_POST['action'] ?? '') === 'toggle_debug') {
    $content = file_get_contents($ajax_file);
    
    if (strpos($content, '$debug = false;') !== false) {
        // Enable debug
        $content = str_replace('$debug = false;', '$debug = true;', $content);
        file_put_contents($ajax_file, $content);
        echo "<p>✅ Debug mode ENABLED</p>\n";
    } elseif (strpos($content, '$debug = true;') !== false) {
        // Disable debug
        $content = str_replace('$debug = true;', '$debug = false;', $content);
        file_put_contents($ajax_file, $content);
        echo "<p>❌ Debug mode DISABLED</p>\n";
    } else {
        echo "<p>⚠️ Could not find debug setting</p>\n";
    }
}

// Check current debug status
$content = file_get_contents($ajax_file);
if (strpos($content, '$debug = true;') !== false) {
    $debug_status = "ENABLED";
    $action_text = "Disable Debug";
} else {
    $debug_status = "DISABLED";  
    $action_text = "Enable Debug";
}

echo "<p>Current debug status: <strong>$debug_status</strong></p>\n";

echo "<form method='post'>\n";
echo "<input type='hidden' name='action' value='toggle_debug'>\n";
echo "<input type='submit' value='$action_text'>\n";
echo "</form>\n";

echo "<h3>Instructions:</h3>\n";
echo "<ol>\n";
echo "<li>Enable debug mode using the button above</li>\n";
echo "<li>Try to reproduce the 500 error in your exercise</li>\n";
echo "<li>Check the web server error logs for detailed debug output</li>\n";
echo "<li>Disable debug mode when done (for security)</li>\n";
echo "</ol>\n";

echo "<h3>Log Locations to Check:</h3>\n";
echo "<ul>\n";
echo "<li>IIS Error Logs: <code>C:\\inetpub\\logs\\LogFiles\\</code></li>\n";
echo "<li>PHP Error Log: <code>C:\\Windows\\Temp\\php-errors.log</code></li>\n";
echo "<li>Application Event Log (Windows Event Viewer)</li>\n";
echo "</ul>\n";

echo "<h3>Other Tools:</h3>\n";
echo "<ul>\n";
echo "<li><a href='table_diagnostic.php'>Table Diagnostic</a></li>\n";
echo "<li><a href='custom_question_cleanup.php'>Custom Question Cleanup</a></li>\n";
echo "<li><a href='session_cleanup.php'>Session Cleanup</a></li>\n";
echo "<li><a href='db_diagnostic.php'>Database Diagnostic</a></li>\n";
echo "</ul>\n";
?>
