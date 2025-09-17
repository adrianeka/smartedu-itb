<?php
/* Table Name Diagnostic */

require_once __DIR__.'/../global.inc.php';

header('Content-Type: text/html; charset=UTF-8');
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Table Name Diagnostic</h2>\n";
echo "<pre>\n";

try {
    echo "=== Checking Table Name Generation ===\n";
    
    // Test the table name functions
    echo "Testing table name functions:\n";
    
    $tables_to_test = [
        'TABLE_QUIZ_TEST' => 'c_quiz',
        'TABLE_QUIZ_QUESTION' => 'c_quiz_question', 
        'TABLE_QUIZ_TEST_QUESTION' => 'c_quiz_rel_question',
        'TABLE_STATISTIC_TRACK_E_EXERCISES' => 'track_e_exercises',
        'TABLE_STATISTIC_TRACK_E_ATTEMPT' => 'track_e_attempt'
    ];
    
    foreach ($tables_to_test as $constant => $expected) {
        if (defined($constant)) {
            $constant_value = constant($constant);
            echo "  $constant = '$constant_value'\n";
            
            if (strpos($expected, 'c_') === 0) {
                $generated = Database::get_course_table($constant_value);
                echo "    Course table: $generated\n";
            } else {
                $generated = Database::get_main_table($constant_value);
                echo "    Main table: $generated\n";
            }
        } else {
            echo "  $constant: NOT DEFINED\n";
        }
    }
    
    echo "\n=== Listing All Quiz-Related Tables ===\n";
    
    // List all tables with 'quiz' in the name
    $sql = "SHOW TABLES LIKE '%quiz%'";
    $result = Database::query($sql);
    
    echo "Tables with 'quiz' in name:\n";
    while ($row = Database::fetch_array($result)) {
        $table_name = $row[0];
        echo "  - $table_name\n";
        
        try {
            $count_sql = "SELECT COUNT(*) as count FROM `$table_name`";
            $count_result = Database::query($count_sql);
            $count_row = Database::fetch_array($count_result);
            echo "    Records: {$count_row['count']}\n";
        } catch (Exception $e) {
            echo "    Error counting: " . $e->getMessage() . "\n";
        }
    }
    
    echo "\n=== Database Configuration ===\n";
    
    // Check database configuration
    $connection = Database::getManager()->getConnection();
    echo "Database name: " . $connection->getDatabase() . "\n";
    
    // Check global configuration
    global $_configuration;
    if (isset($_configuration['main_database'])) {
        echo "Main database from config: " . $_configuration['main_database'] . "\n";
    }
    
    if (isset($_configuration['db_prefix'])) {
        echo "Database prefix: " . $_configuration['db_prefix'] . "\n";
    }
    
    // Check course configuration
    $course_info = api_get_course_info();
    if ($course_info) {
        echo "Current course: " . ($course_info['code'] ?? 'N/A') . " (ID: " . ($course_info['real_id'] ?? 'N/A') . ")\n";
        echo "Course DB name: " . ($course_info['db_name'] ?? 'Not set') . "\n";
        echo "Course title: " . ($course_info['title'] ?? 'N/A') . "\n";
        
        // Show all available course info keys for debugging
        echo "Available course info keys: " . implode(', ', array_keys($course_info)) . "\n";
    } else {
        echo "No course context\n";
    }
    
    echo "\n=== Testing Table Name Functions ===\n";
    
    // Test with a known table
    try {
        echo "Testing Database::get_course_table('c_quiz'):\n";
        $test_table = Database::get_course_table('c_quiz');
        echo "  Result: $test_table\n";
        
        // Test if this table exists
        $test_sql = "SHOW TABLES LIKE '$test_table'";
        $test_result = Database::query($test_sql);
        if (Database::num_rows($test_result) > 0) {
            echo "  ✓ Table exists\n";
        } else {
            echo "  ✗ Table does not exist\n";
        }
    } catch (Exception $e) {
        echo "  Error: " . $e->getMessage() . "\n";
    }
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}

echo "</pre>\n";
?>
