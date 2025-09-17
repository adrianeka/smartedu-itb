<?php
/* Master Diagnostic Dashboard */

require_once __DIR__.'/../global.inc.php';

header('Content-Type: text/html; charset=UTF-8');

echo "<h1>Exercise 500 Error Diagnostic Dashboard</h1>\n";

echo "<style>
.tool-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin: 20px 0; }
.tool-card { border: 1px solid #ddd; padding: 15px; border-radius: 5px; background: #f9f9f9; }
.tool-card h3 { margin-top: 0; color: #333; }
.tool-card p { margin: 10px 0; }
.tool-card a { display: inline-block; padding: 8px 12px; background: #007cba; color: white; text-decoration: none; border-radius: 3px; margin: 5px 5px 0 0; }
.tool-card a:hover { background: #005a87; }
.status { padding: 5px 10px; border-radius: 3px; display: inline-block; margin: 5px 0; }
.status.ok { background: #d4edda; color: #155724; }
.status.warning { background: #fff3cd; color: #856404; }
.status.error { background: #f8d7da; color: #721c24; }
</style>\n";

// Quick status check
echo "<h2>Quick Status Check</h2>\n";

try {
    // Check database connection
    $connection = Database::getManager()->getConnection();
    echo "<span class='status ok'>✓ Database Connected</span>\n";
    
    // Check course context
    $course_info = api_get_course_info();
    if ($course_info) {
        echo "<span class='status ok'>✓ Course Context OK</span>\n";
    } else {
        echo "<span class='status warning'>⚠ No Course Context</span>\n";
    }
    
    // Check session data
    $objExercise = ChamiloSession::read('objExercise');
    $questionList = ChamiloSession::read('questionList');
    
    if ($objExercise && $questionList) {
        echo "<span class='status ok'>✓ Session Data OK</span>\n";
    } elseif ($objExercise || $questionList) {
        echo "<span class='status warning'>⚠ Partial Session Data</span>\n";
    } else {
        echo "<span class='status error'>✗ No Session Data</span>\n";
    }
    
    // Check for custom question types (> 30 is truly custom)
    $c_quiz_question = Database::get_course_table(TABLE_QUIZ_QUESTION);
    $sql = "SELECT COUNT(*) as count FROM $c_quiz_question WHERE type > 30";
    $result = Database::query($sql);
    $row = Database::fetch_array($result);
    
    if ($row['count'] > 0) {
        echo "<span class='status error'>✗ {$row['count']} Custom Question Types Found</span>\n";
    } else {
        echo "<span class='status ok'>✓ No Custom Question Types</span>\n";
    }
    
} catch (Exception $e) {
    echo "<span class='status error'>✗ Error: " . $e->getMessage() . "</span>\n";
}

echo "<div class='tool-grid'>\n";

// Diagnostic Tools
echo "<div class='tool-card'>
<h3>🔍 Diagnostic Tools</h3>
<p>Identify the root cause of the 500 error</p>
<a href='table_diagnostic.php'>Table Names</a>
<a href='db_diagnostic.php'>Database Health</a>
<a href='session_cleanup.php'>Session Data</a>
</div>\n";

// Cleanup Tools
echo "<div class='tool-card'>
<h3>🧹 Cleanup Tools</h3>
<p>Fix common database issues</p>
<a href='type31_cleanup.php'>Type 31 Questions</a>
<a href='custom_question_cleanup.php'>All Custom Questions</a>
<a href='db_repair.php'>Database Repair</a>
<a href='session_cleanup.php'>Clear Sessions</a>
</div>\n";

// Testing Tools
echo "<div class='tool-card'>
<h3>🧪 Testing Tools</h3>
<p>Test and debug the AJAX calls</p>
<a href='ajax_simulator.php'>AJAX Simulator</a>
<a href='exercise_test.php'>Exercise Test</a>
<a href='debug_toggle.php'>Debug Toggle</a>
</div>\n";

// Quick Actions
echo "<div class='tool-card'>
<h3>⚡ Quick Actions</h3>
<p>Common fixes for immediate resolution</p>
<a href='session_cleanup.php?action=clear_session' onclick='return confirm(\"Clear session data?\")'>Clear Session</a>
<a href='debug_toggle.php?action=toggle_debug' onclick='return confirm(\"Toggle debug mode?\")'>Enable Debug</a>
</div>\n";

echo "</div>\n";

echo "<h2>📋 Troubleshooting Steps</h2>\n";
echo "<ol>
<li><strong>Check Table Names</strong> - Run the Table Diagnostic to see if table names are generated correctly</li>
<li><strong>Clean Custom Questions</strong> - Remove any custom question types that were deleted from code but remain in database</li>
<li><strong>Clear Session Data</strong> - Remove corrupted session variables</li>
<li><strong>Enable Debug Mode</strong> - Get detailed error information from the AJAX calls</li>
<li><strong>Test AJAX Calls</strong> - Use the simulator to reproduce the exact error</li>
<li><strong>Repair Database</strong> - Fix any remaining database inconsistencies</li>
</ol>\n";

echo "<h2>🚨 Common Error Causes</h2>\n";
echo "<ul>
<li><strong>Custom Question Types</strong> - Deleted from code but still in database</li>
<li><strong>Table Name Issues</strong> - Double prefixes (c_c_quiz instead of c_quiz)</li>
<li><strong>Session Corruption</strong> - Outdated or mismatched session data</li>
<li><strong>Database Inconsistencies</strong> - Orphaned records or NULL fields</li>
<li><strong>Permission Issues</strong> - User lacks proper exercise edit permissions</li>
</ul>\n";

echo "<p><em>Current User ID: " . api_get_user_id() . " | Course: " . (api_get_course_id() ?: 'None') . " | Session: " . (api_get_session_id() ?: 'None') . "</em></p>\n";
?>
