<?php
/* For licensing terms, see /license.txt */

/**
 * Simple ping handler for connection testing
 * Used by error pages to check if the server is responsive
 */

// Set content type
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');
header('Expires: 0');

// Check if this is a HEAD request (for connection test)
if ($_SERVER['REQUEST_METHOD'] === 'HEAD') {
    http_response_code(200);
    exit;
}

// Basic response data
$response = [
    'status' => 'ok',
    'timestamp' => date('c'),
    'server' => $_SERVER['SERVER_NAME'] ?? 'unknown',
    'message' => 'Server is responding'
];

try {
    // Test database connection if configuration exists
    if (file_exists(__DIR__.'/app/config/configuration.php')) {
        require_once __DIR__.'/app/config/configuration.php';
        
        if (isset($_configuration['db_host'])) {
            $dsn = "mysql:host={$_configuration['db_host']};port={$_configuration['db_port']};dbname={$_configuration['main_database']}";
            $pdo = new PDO($dsn, $_configuration['db_user'], $_configuration['db_password'], [
                PDO::ATTR_TIMEOUT => 5,
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
            ]);
            
            $response['database'] = 'connected';
            $response['db_status'] = 'ok';
        }
    }
} catch (Exception $e) {
    $response['database'] = 'error';
    $response['db_status'] = 'failed';
    $response['db_error'] = 'Connection failed';
    // Don't expose detailed error information for security
}

// Add some system info
$response['memory_usage'] = memory_get_usage(true);
$response['php_version'] = PHP_VERSION;

// Return JSON response
echo json_encode($response, JSON_PRETTY_PRINT);
exit;
?>