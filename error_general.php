<?php
/* For licensing terms, see /license.txt */

/**
 * Enhanced General Error Handler for SmartEdu LMS
 * Sistem error handling dengan pesan ganda (pengguna dan developer)
 */

/**
 * Basic error display function as fallback
 */
function displayBasicError() {
    $statusCode = $_SERVER['REDIRECT_STATUS'] ?? $_GET['code'] ?? '500';
    $requestUri = $_SERVER['REQUEST_URI'] ?? '';
    
    http_response_code((int)$statusCode);
    
    echo '<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>' . $statusCode . ' - Terjadi Kesalahan</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: #f5f5f5; }
        .error-container { max-width: 600px; margin: 50px auto; background: white; padding: 40px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); text-align: center; }
        h1 { color: #e74c3c; margin-bottom: 20px; }
        .error-code { font-size: 48px; font-weight: bold; color: #e74c3c; margin-bottom: 20px; }
        .error-message { color: #666; margin-bottom: 30px; line-height: 1.6; }
        .btn { background: #3498db; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; display: inline-block; margin: 5px; }
        .btn:hover { background: #2980b9; }
    </style>
</head>
<body>
    <div class="error-container">
        <div class="error-code">' . $statusCode . '</div>
        <h1>Terjadi Kesalahan</h1>
        <div class="error-message">
            Maaf, terjadi kesalahan pada server. Tim teknis kami sedang menangani masalah ini.
        </div>
        <a href="javascript:location.reload()" class="btn">Coba Lagi</a>
        <a href="/" class="btn">Beranda</a>
    </div>
</body>
</html>';
}

// Check if SmartEdu error handler exists before including
$errorHandlerPath = __DIR__.'/main/inc/smartedu_error_handler.php';
if (file_exists($errorHandlerPath)) {
    try {
        require_once $errorHandlerPath;
    } catch (Exception $e) {
        // If error handler fails, use basic error display
        error_log("Could not load SmartEdu error handler: " . $e->getMessage());
        displayBasicError();
        exit;
    }
} else {
    // If error handler doesn't exist, use basic error display
    displayBasicError();
    exit;
}

// Try to include global.inc.php if available, but don't fail if it's not
if (file_exists(__DIR__.'/main/inc/global.inc.php')) {
    try {
        require_once __DIR__.'/main/inc/global.inc.php';
    } catch (Exception $e) {
        // If global.inc.php fails, continue without it
        error_log("Could not load global.inc.php: " . $e->getMessage());
    }
}

// Get error information
$statusCode = $_SERVER['REDIRECT_STATUS'] ?? $_GET['code'] ?? '500';
$requestUri = $_SERVER['REQUEST_URI'] ?? '';
$technicalMessage = $_GET['message'] ?? '';

// Determine error type based on status code and context
$errorType = 'server_error'; // default

switch ($statusCode) {
    case '500':
        $errorType = 'server_error';
        break;
    case '403':
        $errorType = 'permission_denied';
        break;
    case '404':
        $errorType = 'file_not_found';
        break;
    case '504':
    case '408':
        $errorType = 'timeout';
        break;
    default:
        $errorType = 'server_error';
        break;
}

// Auto-detect specific error types from technical message
if (!empty($technicalMessage)) {
    $lowerMsg = strtolower($technicalMessage);
    
    if (strpos($lowerMsg, 'memory') !== false) {
        $errorType = 'memory_limit';
    } elseif (strpos($lowerMsg, 'timeout') !== false || strpos($lowerMsg, 'execution time') !== false) {
        $errorType = 'timeout';
    } elseif (strpos($lowerMsg, 'permission') !== false || strpos($lowerMsg, 'access denied') !== false) {
        $errorType = 'permission_denied';
    } elseif (strpos($lowerMsg, 'database') !== false || strpos($lowerMsg, 'connection') !== false) {
        $errorType = 'database_connection';
    }
}

// Check if SmartEduErrorHandler class exists before using it
if (class_exists('SmartEduErrorHandler')) {
    // Render the error page using the new system
    SmartEduErrorHandler::renderErrorPage($errorType, $technicalMessage, (int)$statusCode);
} else {
    // Fall back to basic error display
    displayBasicError();
}
?>