<?php
/* For licensing terms, see /license.txt */

/**
 * Test Script for SmartEdu Enhanced Error Handling System
 * Script untuk menguji berbagai jenis error handling
 */

// Load error configuration
require_once __DIR__.'/error_config.php';

// Get test type from URL parameter
$test_type = $_GET['test'] ?? 'help';

echo "<h2>SmartEdu Error Handling Test</h2>";
echo "<p>Pilih jenis test error:</p>";
echo "<ul>";
echo "<li><a href='?test=404'>Test 404 Not Found</a></li>";
echo "<li><a href='?test=403'>Test 403 Forbidden</a></li>";
echo "<li><a href='?test=500'>Test 500 Server Error</a></li>";
echo "<li><a href='?test=database'>Test Database Error</a></li>";
echo "<li><a href='?test=memory'>Test Memory Limit Error</a></li>";
echo "<li><a href='?test=timeout'>Test Timeout Error</a></li>";
echo "<li><a href='?test=fatal'>Test Fatal Error</a></li>";
echo "<li><a href='?test=exception'>Test Exception</a></li>";
echo "</ul>";
echo "<hr>";

switch ($test_type) {
    case '404':
        echo "<h3>Testing 404 Error...</h3>";
        trigger_404("Test 404 error from error test script");
        break;
        
    case '403':
        echo "<h3>Testing 403 Error...</h3>";
        trigger_403("Test 403 error - access denied to test resource");
        break;
        
    case '500':
        echo "<h3>Testing 500 Error...</h3>";
        trigger_500("Test 500 error - internal server error simulation");
        break;
        
    case 'database':
        echo "<h3>Testing Database Error...</h3>";
        trigger_database_error("Test database error - connection failed to test_db");
        break;
        
    case 'memory':
        echo "<h3>Testing Memory Limit Error...</h3>";
        // Simulate memory error
        SmartEduErrorHandler::renderErrorPage(
            'memory_limit', 
            'Fatal error: Allowed memory size of 134217728 bytes exhausted (tried to allocate 8192 bytes) in test_error.php on line 45', 
            500
        );
        break;
        
    case 'timeout':
        echo "<h3>Testing Timeout Error...</h3>";
        SmartEduErrorHandler::renderErrorPage(
            'timeout', 
            'Fatal error: Maximum execution time of 30 seconds exceeded in test_error.php on line 52', 
            504
        );
        break;
        
    case 'fatal':
        echo "<h3>Testing Fatal Error...</h3>";
        // This will cause a fatal error
        call_undefined_function();
        break;
        
    case 'exception':
        echo "<h3>Testing Exception...</h3>";
        throw new Exception("Test exception from error test script");
        break;
        
    default:
        echo "<p>Pilih salah satu test di atas untuk melihat error handling dalam aksi.</p>";
        echo "<p><strong>Catatan:</strong> Beberapa test akan menampilkan halaman error dan keluar dari script ini.</p>";
        break;
}
?>