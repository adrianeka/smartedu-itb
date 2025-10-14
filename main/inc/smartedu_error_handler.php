<?php
/* For licensing terms, see /license.txt */

/**
 * SmartEdu Enhanced Error Handler System
 * Sistem error handling dengan pesan ganda (pengguna dan developer)
 * menggunakan bahasa Indonesia yang baik dan benar
 */

class SmartEduErrorHandler 
{
    private static $isDebugMode = false;
    private static $logFile = null;
    
    /**
     * Initialize error handler
     */
    public static function init() {
        self::$isDebugMode = defined('CHAMILO_DEBUG') ? CHAMILO_DEBUG : false;
        self::$logFile = __DIR__ . '/../../app/logs/error.log';
        
        // Ensure log directory exists
        $logDir = dirname(self::$logFile);
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
    }
    
    /**
     * Get dual error messages (user-friendly + technical)
     * @param string $errorType Type of error (database, server, permission, etc.)
     * @param string $technicalMessage Technical error message for developers
     * @param int $errorCode HTTP error code
     * @return array Array containing user and developer messages
     */
    public static function getDualErrorMessage($errorType, $technicalMessage = '', $errorCode = 500) {
        $errorId = self::generateErrorId();
        
        // Log technical error for developers
        self::logTechnicalError($errorType, $technicalMessage, $errorCode, $errorId);
        
        $userMessage = self::getUserMessage($errorType, $errorCode);
        $developerMessage = self::getDeveloperMessage($errorType, $technicalMessage, $errorCode, $errorId);
        
        return [
            'user' => $userMessage,
            'developer' => $developerMessage,
            'errorId' => $errorId,
            'showDeveloper' => self::$isDebugMode || self::isAdminUser()
        ];
    }
    
    /**
     * Get user-friendly error message
     */
    private static function getUserMessage($errorType, $errorCode) {
        $messages = [
            'database_connection' => [
                'title' => 'Layanan Tidak Tersedia Sementara',
                'message' => 'Maaf, sistem sedang mengalami gangguan teknis. Tim kami sedang bekerja untuk memperbaikinya secepat mungkin.',
                'suggestions' => [
                    'Tunggu beberapa menit dan coba lagi',
                    'Periksa koneksi internet Anda',
                    'Hubungi administrator jika masalah berlanjut'
                ],
                'actions' => [
                    ['label' => 'Coba Lagi', 'action' => 'reload', 'type' => 'primary'],
                    ['label' => 'Beranda', 'action' => '/', 'type' => 'secondary']
                ],
                'icon' => '⚠️'
            ],
            'database_query' => [
                'title' => 'Kesalahan Pemrosesan Data',
                'message' => 'Terjadi kesalahan saat memproses permintaan Anda. Silakan coba lagi atau hubungi administrator.',
                'suggestions' => [
                    'Periksa kembali data yang Anda masukkan',
                    'Coba muat ulang halaman',
                    'Laporkan masalah jika terus terjadi'
                ],
                'actions' => [
                    ['label' => 'Muat Ulang', 'action' => 'reload', 'type' => 'primary'],
                    ['label' => 'Kembali', 'action' => 'back', 'type' => 'secondary']
                ],
                'icon' => '❌'
            ],
            'file_not_found' => [
                'title' => 'Halaman Tidak Ditemukan',
                'message' => 'Halaman yang Anda cari tidak dapat ditemukan. Mungkin halaman telah dipindahkan atau alamat salah.',
                'suggestions' => [
                    'Periksa kembali alamat URL',
                    'Gunakan menu navigasi',
                    'Kembali ke halaman utama'
                ],
                'actions' => [
                    ['label' => 'Beranda', 'action' => '/', 'type' => 'primary'],
                    ['label' => 'Portal Saya', 'action' => '/user_portal.php', 'type' => 'secondary']
                ],
                'icon' => '🔍'
            ],
            'permission_denied' => [
                'title' => 'Akses Ditolak',
                'message' => 'Anda tidak memiliki izin untuk mengakses halaman atau sumber daya ini.',
                'suggestions' => [
                    'Pastikan Anda sudah login',
                    'Periksa hak akses Anda',
                    'Hubungi instruktur atau administrator'
                ],
                'actions' => [
                    ['label' => 'Login', 'action' => '/main/auth/login.php', 'type' => 'primary'],
                    ['label' => 'Portal Saya', 'action' => '/user_portal.php', 'type' => 'secondary']
                ],
                'icon' => '🔒'
            ],
            'server_error' => [
                'title' => 'Kesalahan Server',
                'message' => 'Server mengalami masalah internal. Tim teknis telah diberitahu dan sedang menangani masalah ini.',
                'suggestions' => [
                    'Coba akses kembali dalam beberapa menit',
                    'Simpan pekerjaan Anda jika memungkinkan',
                    'Laporkan jika masalah terus terjadi'
                ],
                'actions' => [
                    ['label' => 'Coba Lagi', 'action' => 'reload', 'type' => 'primary'],
                    ['label' => 'Beranda', 'action' => '/', 'type' => 'secondary']
                ],
                'icon' => '🛠️'
            ],
            'timeout' => [
                'title' => 'Waktu Tunggu Habis',
                'message' => 'Permintaan membutuhkan waktu terlalu lama. Hal ini mungkin karena tingginya aktivitas pengguna.',
                'suggestions' => [
                    'Tunggu beberapa saat dan coba lagi',
                    'Periksa koneksi internet',
                    'Coba di waktu yang berbeda'
                ],
                'actions' => [
                    ['label' => 'Coba Lagi', 'action' => 'reload', 'type' => 'primary'],
                    ['label' => 'Kembali', 'action' => 'back', 'type' => 'secondary']
                ],
                'icon' => '⏱️'
            ],
            'memory_limit' => [
                'title' => 'Sumber Daya Tidak Cukup',
                'message' => 'Server tidak memiliki cukup sumber daya untuk memproses permintaan ini.',
                'suggestions' => [
                    'Coba kurangi ukuran file yang diunggah',
                    'Tutup aplikasi lain yang tidak perlu',
                    'Coba lagi nanti saat server tidak sibuk'
                ],
                'actions' => [
                    ['label' => 'Coba Lagi', 'action' => 'reload', 'type' => 'primary'],
                    ['label' => 'Beranda', 'action' => '/', 'type' => 'secondary']
                ],
                'icon' => '💾'
            ]
        ];
        
        return $messages[$errorType] ?? $messages['server_error'];
    }
    
    /**
     * Get developer-friendly error message
     */
    private static function getDeveloperMessage($errorType, $technicalMessage, $errorCode, $errorId) {
        return [
            'errorId' => $errorId,
            'type' => $errorType,
            'code' => $errorCode,
            'message' => $technicalMessage,
            'timestamp' => date('Y-m-d H:i:s'),
            'server' => $_SERVER['SERVER_NAME'] ?? 'unknown',
            'uri' => $_SERVER['REQUEST_URI'] ?? 'unknown',
            'method' => $_SERVER['REQUEST_METHOD'] ?? 'unknown',
            'userAgent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            'ip' => self::getUserIP(),
            'backtrace' => self::$isDebugMode ? debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS) : null
        ];
    }
    
    /**
     * Generate unique error ID
     */
    private static function generateErrorId() {
        return 'ERR-' . strtoupper(substr(md5(microtime()), 0, 8));
    }
    
    /**
     * Log technical error
     */
    private static function logTechnicalError($errorType, $technicalMessage, $errorCode, $errorId) {
        $logEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'errorId' => $errorId,
            'type' => $errorType,
            'code' => $errorCode,
            'message' => $technicalMessage,
            'uri' => $_SERVER['REQUEST_URI'] ?? 'unknown',
            'ip' => self::getUserIP(),
            'userAgent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ];
        
        $logLine = json_encode($logEntry) . "\n";
        @file_put_contents(self::$logFile, $logLine, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Check if current user is admin
     */
    private static function isAdminUser() {
        if (function_exists('api_is_platform_admin')) {
            return api_is_platform_admin();
        }
        return false;
    }
    
    /**
     * Get user IP address
     */
    private static function getUserIP() {
        $ipKeys = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR'];
        
        foreach ($ipKeys as $key) {
            if (array_key_exists($key, $_SERVER) === true) {
                $ip = $_SERVER[$key];
                if (strpos($ip, ',') !== false) {
                    $ip = explode(',', $ip)[0];
                }
                $ip = trim($ip);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }
    
    /**
     * Render error page with dual messages
     */
    public static function renderErrorPage($errorType, $technicalMessage = '', $errorCode = 500) {
        $errorData = self::getDualErrorMessage($errorType, $technicalMessage, $errorCode);
        $userMsg = $errorData['user'];
        $devMsg = $errorData['developer'];
        
        http_response_code($errorCode);
        
        include __DIR__ . '/error_template.php';
        exit;
    }
}

// Initialize the error handler
SmartEduErrorHandler::init();