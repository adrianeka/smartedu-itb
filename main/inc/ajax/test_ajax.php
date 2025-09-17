<?php
header('Content-Type: application/json');

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    echo json_encode([
        'status' => 'working',
        'get' => $_GET,
        'post' => $_POST,
        'action' => $_REQUEST['a'] ?? 'none',
        'timestamp' => date('Y-m-d H:i:s')
    ]);
} catch (Exception $e) {
    echo json_encode([
        'error' => true,
        'message' => $e->getMessage()
    ]);
}
?>
