<?php
/* For licensing terms, see /license.txt */

/**
 * Enhanced Database Error Handler for SmartEdu LMS
 * Sistem error handling database dengan pesan ganda (pengguna dan developer)
 */

// Include the new SmartEdu error handler
require_once __DIR__.'/main/inc/smartedu_error_handler.php';

// Set error reporting
error_reporting(0);
ini_set('display_errors', 0);

/**
 * Enhanced database error handler function
 * @param string $error_type Type of database error
 * @param string $technical_message Technical message for developers
 */
function display_database_error($error_type = 'connection', $technical_message = '') {
    // Map old database error types to new system
    $errorTypeMapping = [
        'connection' => 'database_connection',
        'query' => 'database_query',
        'timeout' => 'timeout',
        'overload' => 'timeout',
        'disk_full' => 'server_error',
        'permission' => 'permission_denied'
    ];
    
    $mappedType = $errorTypeMapping[$error_type] ?? 'database_connection';
    
    // Add database context to technical message
    if (empty($technical_message)) {
        $technical_message = "Database error type: " . $error_type;
    } else {
        $technical_message = "Database error: " . $technical_message;
    }
    
    // Use the new error handler system
    SmartEduErrorHandler::renderErrorPage($mappedType, $technical_message, 500);
}

/**
 * Handle PDO exceptions specifically
 */
function handle_database_exception($exception) {
    $errorCode = $exception->getCode();
    $errorMessage = $exception->getMessage();
    
    $error_type = 'database_connection';
    
    // Analyze the error message to determine specific type
    $lowerMsg = strtolower($errorMessage);
    
    if (strpos($lowerMsg, 'you have an error in your sql syntax') !== false ||
        strpos($lowerMsg, 'table') !== false && strpos($lowerMsg, 'doesn\'t exist') !== false ||
        strpos($lowerMsg, 'duplicate entry') !== false ||
        strpos($lowerMsg, 'column') !== false && strpos($lowerMsg, 'cannot be null') !== false) {
        $error_type = 'database_query';
    } elseif (strpos($lowerMsg, 'execution time') !== false ||
              strpos($lowerMsg, 'timeout') !== false ||
              strpos($lowerMsg, 'lock wait timeout') !== false) {
        $error_type = 'timeout';
    } elseif (strpos($lowerMsg, 'too many connections') !== false) {
        $error_type = 'timeout'; // Server overload
    } elseif (strpos($lowerMsg, 'disk full') !== false ||
              strpos($lowerMsg, 'no space left') !== false) {
        $error_type = 'server_error';
    } elseif (strpos($lowerMsg, 'access denied') !== false ||
              strpos($lowerMsg, 'authentication failed') !== false) {
        $error_type = 'permission_denied';
    }
    
    $technical_message = sprintf(
        "Database Exception [%s]: %s in %s on line %d",
        $errorCode,
        $errorMessage,
        $exception->getFile(),
        $exception->getLine()
    );
    
    SmartEduErrorHandler::renderErrorPage($error_type, $technical_message, 500);
}

/**
 * Legacy compatibility function for old error handling
 */
function display_user_friendly_database_error($error_type = 'connection', $technical_message = '') {
    display_database_error($error_type, $technical_message);
}

/**
 * Quick function to handle common database errors
 */
function handle_db_error($message = '', $code = 0) {
    $error_type = 'database_connection';
    
    if (!empty($message)) {
        $lowerMsg = strtolower($message);
        
        if (strpos($lowerMsg, 'syntax') !== false || strpos($lowerMsg, 'table') !== false) {
            $error_type = 'database_query';
        } elseif (strpos($lowerMsg, 'timeout') !== false) {
            $error_type = 'timeout';
        } elseif (strpos($lowerMsg, 'denied') !== false) {
            $error_type = 'permission_denied';
        }
    }
    
    display_database_error($error_type, $message);
}
?>