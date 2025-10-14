<?php
/* For licensing terms, see /license.txt */

/**
 * Enhanced Server Error Handler for SmartEdu LMS
 * Sistem error handling dengan pesan ganda (pengguna dan developer)
 */

// Prevent direct access
if (!defined('IN_CHAMILO')) {
    define('IN_CHAMILO', true);
}

// Set error reporting for production
error_reporting(0);
ini_set('display_errors', 0);

/**
 * Enhanced server error handler function
 * @param string $error_type Type of error
 * @param string $technical_message Technical message for developers
 * @param int $error_code HTTP error code
 */
function display_server_error($error_type = 'server_error', $technical_message = '', $error_code = 500) {
    // Check if SmartEduErrorHandler is available
    if (class_exists('SmartEduErrorHandler')) {
        // Map old error types to new system
        $errorTypeMapping = [
            'general' => 'server_error',
            'memory' => 'memory_limit',
            'timeout' => 'timeout',
            'permission' => 'permission_denied',
            'file_not_found' => 'file_not_found',
            'maintenance' => 'server_error',
            'overload' => 'timeout',
            'database' => 'database_connection'
        ];
        
        $mappedType = $errorTypeMapping[$error_type] ?? 'server_error';
        
        // Add context to technical message
        if (empty($technical_message)) {
            $technical_message = "Server error type: " . $error_type;
        }
        
        // Use the new error handler system
        SmartEduErrorHandler::renderErrorPage($mappedType, $technical_message, $error_code);
    } else {
        // Fallback to basic error display if class not available
        displayBasicServerError($error_type, $technical_message, $error_code);
    }
}

/**
 * Basic server error display as fallback
 */
function displayBasicServerError($error_type, $technical_message, $error_code) {
    http_response_code($error_code);
    
    $title = 'Terjadi Kesalahan Server';
    $message = 'Maaf, server mengalami masalah teknis. Tim kami sedang menangani masalah ini.';
    
    switch ($error_type) {
        case 'memory':
            $title = 'Memori Server Tidak Cukup';
            $message = 'Server kekurangan memori untuk memproses permintaan Anda.';
            break;
        case 'timeout':
            $title = 'Waktu Proses Habis';
            $message = 'Permintaan membutuhkan waktu terlalu lama untuk diproses.';
            break;
        case 'permission':
            $title = 'Masalah Izin Akses';
            $message = 'Server mengalami masalah izin akses file.';
            break;
    }
    
    echo '<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>' . $error_code . ' - ' . $title . '</title>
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
        <div class="error-code">' . $error_code . '</div>
        <h1>' . $title . '</h1>
        <div class="error-message">' . $message . '</div>
        <a href="javascript:location.reload()" class="btn">Coba Lagi</a>
        <a href="/" class="btn">Beranda</a>
    </div>
</body>
</html>';
}

/**
 * Handle fatal errors
 */
function handle_fatal_error() {
    $error = error_get_last();
    
    if ($error !== null && in_array($error['type'], [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_PARSE])) {
        $technical_message = sprintf(
            "Fatal error: %s in %s on line %d",
            $error['message'],
            $error['file'],
            $error['line']
        );
        
        $error_type = 'server_error';
        
        // Detect specific error types
        if (strpos($error['message'], 'memory') !== false) {
            $error_type = 'memory_limit';
        } elseif (strpos($error['message'], 'execution time') !== false) {
            $error_type = 'timeout';
        }
        
        display_server_error($error_type, $technical_message, 500);
    }
}

/**
 * Handle uncaught exceptions
 */
function handle_exception($exception) {
    $technical_message = sprintf(
        "Uncaught exception '%s': %s in %s on line %d",
        get_class($exception),
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine()
    );
    
    $error_type = 'server_error';
    
    // Detect specific exception types
    if (strpos(strtolower($exception->getMessage()), 'database') !== false) {
        $error_type = 'database_connection';
    } elseif (strpos(strtolower($exception->getMessage()), 'permission') !== false) {
        $error_type = 'permission_denied';
    } elseif (strpos(strtolower($exception->getMessage()), 'memory') !== false) {
        $error_type = 'memory_limit';
    }
    
    display_server_error($error_type, $technical_message, 500);
}

// Load SmartEdu error handler if available
$errorHandlerPath = __DIR__.'/main/inc/smartedu_error_handler.php';
if (file_exists($errorHandlerPath)) {
    try {
        require_once $errorHandlerPath;
    } catch (Exception $e) {
        error_log("Could not load SmartEdu error handler: " . $e->getMessage());
    }
}

// Register error handlers if not in CLI mode
if (php_sapi_name() !== 'cli') {
    register_shutdown_function('handle_fatal_error');
    set_exception_handler('handle_exception');
}

// Legacy compatibility function
function display_user_friendly_server_error($error_type = 'general', $technical_message = '', $error_code = 500) {
    display_server_error($error_type, $technical_message, $error_code);
}
?>