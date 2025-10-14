<?php
/* For licensing terms, see /license.txt */

/**
 * SmartEdu Error Handler Configuration
 * Konfigurasi sistem error handling yang disempurnakan
 */

// Load the enhanced error handler
require_once __DIR__.'/main/inc/smartedu_error_handler.php';

// Set custom error handlers
if (!defined('SMARTEDU_ERROR_HANDLER_LOADED')) {
    define('SMARTEDU_ERROR_HANDLER_LOADED', true);
    
    // Set error reporting based on environment
    if (defined('CHAMILO_DEBUG') && CHAMILO_DEBUG) {
        error_reporting(E_ALL);
        ini_set('display_errors', 1);
    } else {
        error_reporting(E_ALL);
        ini_set('display_errors', 0);
    }
    
    // Set custom error handler for PHP errors
    set_error_handler(function($severity, $message, $filename, $lineno) {
        // Don't handle suppressed errors
        if (!(error_reporting() & $severity)) {
            return false;
        }
        
        $errorType = 'server_error';
        $technicalMessage = sprintf(
            "PHP Error [%s]: %s in %s on line %d",
            $severity,
            $message,
            $filename,
            $lineno
        );
        
        // Determine error type based on severity and message
        if ($severity === E_ERROR || $severity === E_CORE_ERROR || $severity === E_COMPILE_ERROR) {
            if (strpos($message, 'memory') !== false) {
                $errorType = 'memory_limit';
            } elseif (strpos($message, 'execution time') !== false) {
                $errorType = 'timeout';
            }
            
            SmartEduErrorHandler::renderErrorPage($errorType, $technicalMessage, 500);
            return true;
        }
        
        // Log non-fatal errors
        error_log($technicalMessage);
        return false; // Let PHP handle non-fatal errors normally
    });
    
    // Set custom exception handler
    set_exception_handler(function($exception) {
        $errorType = 'server_error';
        $technicalMessage = sprintf(
            "Uncaught Exception [%s]: %s in %s on line %d",
            get_class($exception),
            $exception->getMessage(),
            $exception->getFile(),
            $exception->getLine()
        );
        
        // Analyze exception type
        $lowerMsg = strtolower($exception->getMessage());
        if (strpos($lowerMsg, 'database') !== false || $exception instanceof PDOException) {
            $errorType = 'database_connection';
        } elseif (strpos($lowerMsg, 'permission') !== false || strpos($lowerMsg, 'access') !== false) {
            $errorType = 'permission_denied';
        } elseif (strpos($lowerMsg, 'timeout') !== false) {
            $errorType = 'timeout';
        } elseif (strpos($lowerMsg, 'memory') !== false) {
            $errorType = 'memory_limit';
        }
        
        SmartEduErrorHandler::renderErrorPage($errorType, $technicalMessage, 500);
    });
    
    // Set fatal error handler
    register_shutdown_function(function() {
        $error = error_get_last();
        
        if ($error !== null && in_array($error['type'], [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_PARSE])) {
            $errorType = 'server_error';
            $technicalMessage = sprintf(
                "Fatal Error: %s in %s on line %d",
                $error['message'],
                $error['file'],
                $error['line']
            );
            
            // Detect specific fatal error types
            if (strpos($error['message'], 'memory') !== false) {
                $errorType = 'memory_limit';
            } elseif (strpos($error['message'], 'execution time') !== false) {
                $errorType = 'timeout';
            }
            
            // Check if headers can still be sent
            if (!headers_sent()) {
                SmartEduErrorHandler::renderErrorPage($errorType, $technicalMessage, 500);
            } else {
                // If headers already sent, log the error
                error_log("Fatal error occurred after headers sent: " . $technicalMessage);
            }
        }
    });
}

/**
 * Helper functions for easy error triggering
 */

/**
 * Trigger a user-friendly 404 error
 * @param string $message Optional technical message
 */
function trigger_404($message = '') {
    $requestUri = $_SERVER['REQUEST_URI'] ?? 'unknown';
    $technicalMessage = empty($message) ? "404 Not Found: {$requestUri}" : $message;
    SmartEduErrorHandler::renderErrorPage('file_not_found', $technicalMessage, 404);
}

/**
 * Trigger a user-friendly 403 error
 * @param string $message Optional technical message
 */
function trigger_403($message = '') {
    $technicalMessage = empty($message) ? "403 Forbidden: Access denied" : $message;
    SmartEduErrorHandler::renderErrorPage('permission_denied', $technicalMessage, 403);
}

/**
 * Trigger a user-friendly 500 error
 * @param string $message Optional technical message
 */
function trigger_500($message = '') {
    $technicalMessage = empty($message) ? "500 Internal Server Error" : $message;
    SmartEduErrorHandler::renderErrorPage('server_error', $technicalMessage, 500);
}

/**
 * Trigger a database error
 * @param string $message Optional technical message
 */
function trigger_database_error($message = '') {
    $technicalMessage = empty($message) ? "Database connection failed" : $message;
    SmartEduErrorHandler::renderErrorPage('database_connection', $technicalMessage, 500);
}

/**
 * Display maintenance mode
 * @param string $message Optional maintenance message
 */
function display_maintenance_mode($message = '') {
    $technicalMessage = empty($message) ? "System under maintenance" : $message;
    SmartEduErrorHandler::renderErrorPage('server_error', $technicalMessage, 503);
}
?>