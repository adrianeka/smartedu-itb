<?php
/* For licensing terms, see /license.txt */

/**
 * Enhanced User-friendly error messages for SmartEdu LMS
 * Mengintegrasikan pesan error lama dengan sistem baru SmartEduErrorHandler
 */

// Include the new SmartEdu error handler
require_once __DIR__.'/smartedu_error_handler.php';

/**
 * Get user-friendly database error message
 * @param Exception $e Original exception
 * @return array User-friendly message data
 */
function getUserFriendlyDatabaseError($e) {
    $errorCode = $e->getCode();
    $errorMessage = strtolower($e->getMessage());
    
    // Determine error type for new system
    $errorType = 'database_connection';
    
    if (strpos($errorMessage, 'connection refused') !== false || 
        strpos($errorMessage, 'can\'t connect') !== false) {
        $errorType = 'database_connection';
    } elseif (strpos($errorMessage, 'access denied') !== false || 
              strpos($errorMessage, 'authentication failed') !== false) {
        $errorType = 'permission_denied';
    } elseif (strpos($errorMessage, 'unknown database') !== false || 
              (strpos($errorMessage, 'database') !== false && strpos($errorMessage, 'doesn\'t exist') !== false)) {
        $errorType = 'database_connection';
    } elseif (strpos($errorMessage, 'timeout') !== false || 
              strpos($errorMessage, 'lock wait') !== false) {
        $errorType = 'timeout';
    } elseif (strpos($errorMessage, 'syntax') !== false || 
              strpos($errorMessage, 'table') !== false) {
        $errorType = 'database_query';
    }
    
    // Get dual message using new system
    $errorData = SmartEduErrorHandler::getDualErrorMessage($errorType, $e->getMessage(), 500);
    
    // Return in legacy format for compatibility
    $userMsg = $errorData['user'];
    return [
        'title' => $userMsg['title'],
        'message' => $userMsg['message'],
        'suggestion' => implode(' ', $userMsg['suggestions']),
        'icon' => $userMsg['icon'],
        'type' => 'error'
    ];
}

/**
 * Legacy wrapper function for backward compatibility
 * @param Exception $e
 * @return void
 */
function displayUserFriendlyDatabaseError($e) {
    $errorMessage = $e->getMessage();
    $errorType = 'database_connection';
    
    // Auto-detect error type
    $lowerMsg = strtolower($errorMessage);
    if (strpos($lowerMsg, 'syntax') !== false || strpos($lowerMsg, 'table') !== false) {
        $errorType = 'database_query';
    } elseif (strpos($lowerMsg, 'timeout') !== false) {
        $errorType = 'timeout';
    } elseif (strpos($lowerMsg, 'denied') !== false) {
        $errorType = 'permission_denied';
    }
    
    // Use new error handler
    SmartEduErrorHandler::renderErrorPage($errorType, $errorMessage, 500);
}

/**
 * Convert legacy error array to new system
 * @param array $errorArray Legacy error array
 * @return void
 */
function displayLegacyError($errorArray) {
    $errorType = 'server_error';
    $technicalMessage = $errorArray['message'] ?? 'Legacy error occurred';
    $errorCode = $errorArray['code'] ?? 500;
    
    // Try to map error type
    if (isset($errorArray['type'])) {
        switch (strtolower($errorArray['type'])) {
            case 'database':
                $errorType = 'database_connection';
                break;
            case 'permission':
                $errorType = 'permission_denied';
                break;
            case 'timeout':
                $errorType = 'timeout';
                break;
            case 'memory':
                $errorType = 'memory_limit';
                break;
            default:
                $errorType = 'server_error';
        }
    }
    
    SmartEduErrorHandler::renderErrorPage($errorType, $technicalMessage, $errorCode);
}

/**
 * Quick error display function
 * @param string $message Error message
 * @param string $type Error type
 * @param int $code HTTP error code
 */
function displayQuickError($message, $type = 'server_error', $code = 500) {
    SmartEduErrorHandler::renderErrorPage($type, $message, $code);
}

/**
 * Get user-friendly 404 error message
 * @param string $requestedPath
 * @return array
 */
function getUserFriendly404Error($requestedPath = '') {
    // Detect what type of content was being accessed
    if (strpos($requestedPath, '/course') !== false || strpos($requestedPath, '/courses') !== false) {
        return [
            'title' => 'Kursus Tidak Ditemukan',
            'message' => 'Maaf, kursus yang Anda cari tidak tersedia atau mungkin sudah dipindahkan.',
            'suggestions' => [
                'Periksa kembali alamat URL yang Anda masukkan',
                'Kembali ke halaman utama dan cari kursus melalui menu navigasi',
                'Hubungi instruktur jika Anda yakin kursus seharusnya tersedia'
            ],
            'links' => [
                ['url' => '/user_portal.php', 'text' => 'Kembali ke Portal Saya'],
                ['url' => '/main/auth/courses.php', 'text' => 'Lihat Semua Kursus']
            ]
        ];
    }
    
    if (strpos($requestedPath, '/exercise') !== false || strpos($requestedPath, '/quiz') !== false) {
        return [
            'title' => 'Latihan/Quiz Tidak Ditemukan',
            'message' => 'Latihan atau quiz yang Anda akses tidak ditemukan atau sudah tidak tersedia.',
            'suggestions' => [
                'Pastikan Anda mengakses latihan dari dalam kursus yang tepat',
                'Periksa apakah latihan masih dalam periode yang ditentukan',
                'Hubungi instruktur untuk memastikan ketersediaan latihan'
            ],
            'links' => [
                ['url' => 'javascript:history.back()', 'text' => 'Kembali ke Halaman Sebelumnya'],
                ['url' => '/user_portal.php', 'text' => 'Kembali ke Portal Saya']
            ]
        ];
    }
    
    if (strpos($requestedPath, '/document') !== false) {
        return [
            'title' => 'Dokumen Tidak Ditemukan',
            'message' => 'Dokumen yang Anda cari tidak ditemukan atau mungkin sudah dihapus.',
            'suggestions' => [
                'Periksa kembali link atau alamat dokumen',
                'Pastikan Anda memiliki akses ke dokumen tersebut',
                'Hubungi instruktur jika dokumen seharusnya tersedia'
            ],
            'links' => [
                ['url' => 'javascript:history.back()', 'text' => 'Kembali ke Halaman Sebelumnya']
            ]
        ];
    }
    
    // Generic 404
    return [
        'title' => 'Halaman Tidak Ditemukan',
        'message' => 'Maaf, halaman yang Anda cari tidak dapat ditemukan. Mungkin halaman telah dipindahkan atau tidak lagi tersedia.',
        'suggestions' => [
            'Periksa kembali alamat URL yang Anda masukkan',
            'Gunakan menu navigasi untuk menemukan halaman yang Anda butuhkan',
            'Kembali ke halaman utama dan mulai dari sana'
        ],
        'links' => [
            ['url' => '/', 'text' => 'Kembali ke Beranda'],
            ['url' => '/user_portal.php', 'text' => 'Portal Saya'],
            ['url' => 'javascript:history.back()', 'text' => 'Halaman Sebelumnya']
        ]
    ];
}

/**
 * Get user-friendly file upload error message
 * @param int $errorCode PHP file upload error code
 * @param string $fileName
 * @return array
 */
function getUserFriendlyUploadError($errorCode, $fileName = '') {
    switch ($errorCode) {
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return [
                'title' => 'File Terlalu Besar',
                'message' => "File '{$fileName}' terlalu besar untuk diunggah. Ukuran maksimum file yang diizinkan adalah " . ini_get('upload_max_filesize') . ".",
                'suggestions' => [
                    'Kompres file Anda atau kurangi ukurannya',
                    'Gunakan format file yang lebih efisien',
                    'Hubungi administrator jika Anda membutuhkan batas yang lebih besar'
                ],
                'type' => 'warning'
            ];
            
        case UPLOAD_ERR_PARTIAL:
            return [
                'title' => 'Upload Tidak Lengkap',
                'message' => "File '{$fileName}' tidak berhasil diunggah sepenuhnya. Mungkin koneksi internet terputus.",
                'suggestions' => [
                    'Periksa koneksi internet Anda',
                    'Coba unggah file lagi',
                    'Pastikan browser Anda tidak menutup halaman selama upload'
                ],
                'type' => 'error'
            ];
            
        case UPLOAD_ERR_NO_FILE:
            return [
                'title' => 'File Tidak Dipilih',
                'message' => 'Anda belum memilih file untuk diunggah.',
                'suggestions' => [
                    'Klik tombol "Pilih File" dan pilih file yang ingin diunggah',
                    'Pastikan file yang dipilih tidak kosong'
                ],
                'type' => 'info'
            ];
            
        case UPLOAD_ERR_NO_TMP_DIR:
        case UPLOAD_ERR_CANT_WRITE:
            return [
                'title' => 'Masalah Server',
                'message' => 'Terjadi masalah teknis pada server. Administrator telah diberitahu tentang masalah ini.',
                'suggestions' => [
                    'Coba lagi dalam beberapa menit',
                    'Hubungi administrator jika masalah berlanjut'
                ],
                'type' => 'error'
            ];
            
        case UPLOAD_ERR_EXTENSION:
            return [
                'title' => 'Jenis File Tidak Diizinkan',
                'message' => "File '{$fileName}' memiliki jenis yang tidak diperbolehkan untuk diunggah.",
                'suggestions' => [
                    'Gunakan format file yang diizinkan (PDF, DOC, PPT, JPG, PNG, dll)',
                    'Hubungi instruktur untuk mengetahui jenis file yang diperbolehkan'
                ],
                'type' => 'warning'
            ];
            
        default:
            return [
                'title' => 'Upload Gagal',
                'message' => "Terjadi kesalahan saat mengunggah file '{$fileName}'.",
                'suggestions' => [
                    'Periksa koneksi internet Anda',
                    'Pastikan ukuran file tidak terlalu besar',
                    'Coba unggah file lagi'
                ],
                'type' => 'error'
            ];
    }
}

/**
 * Get user-friendly exercise/quiz error message
 * @param string $errorType
 * @param array $context
 * @return array
 */
function getUserFriendlyExerciseError($errorType, $context = []) {
    switch ($errorType) {
        case 'exercise_not_found':
            return [
                'title' => 'Latihan Tidak Ditemukan',
                'message' => 'Latihan yang Anda coba akses tidak ditemukan atau sudah tidak tersedia.',
                'suggestions' => [
                    'Pastikan Anda mengakses latihan dari halaman kursus yang benar',
                    'Periksa apakah latihan masih dalam periode yang ditentukan',
                    'Hubungi instruktur untuk konfirmasi ketersediaan latihan'
                ]
            ];
            
        case 'exercise_expired':
            return [
                'title' => 'Waktu Latihan Habis',
                'message' => 'Maaf, batas waktu untuk mengerjakan latihan ini sudah berakhir.',
                'suggestions' => [
                    'Hubungi instruktur jika Anda memerlukan perpanjangan waktu',
                    'Periksa jadwal latihan lainnya yang masih tersedia'
                ]
            ];
            
        case 'exercise_attempts_exceeded':
            return [
                'title' => 'Batas Percobaan Tercapai',
                'message' => 'Anda sudah mencapai batas maksimum percobaan untuk latihan ini.',
                'suggestions' => [
                    'Tinjau hasil percobaan sebelumnya untuk pembelajaran',
                    'Hubungi instruktur jika Anda memerlukan percobaan tambahan'
                ]
            ];
            
        case 'database_error':
            return [
                'title' => 'Kesalahan Penyimpanan Jawaban',
                'message' => 'Terjadi masalah saat menyimpan jawaban Anda. Jawaban mungkin belum tersimpan.',
                'suggestions' => [
                    'Catat jawaban Anda sebelum melanjutkan',
                    'Refresh halaman dan coba lagi',
                    'Hubungi instruktur jika masalah berlanjut'
                ]
            ];
            
        default:
            return [
                'title' => 'Terjadi Kesalahan',
                'message' => 'Maaf, terjadi kesalahan yang tidak terduga saat mengakses latihan.',
                'suggestions' => [
                    'Refresh halaman dan coba lagi',
                    'Periksa koneksi internet Anda',
                    'Hubungi instruktur atau administrator jika masalah berlanjut'
                ]
            ];
    }
}

/**
 * Display user-friendly error page
 * @param array $errorData
 * @param string $backUrl
 */
function displayUserFriendlyError($errorData, $backUrl = '') {
    $iconClass = isset($errorData['icon']) ? $errorData['icon'] : 'fa-exclamation-triangle';
    $alertType = isset($errorData['type']) ? $errorData['type'] : 'warning';
    
    $alertClass = '';
    switch ($alertType) {
        case 'error':
            $alertClass = 'alert-danger';
            break;
        case 'warning':
            $alertClass = 'alert-warning';
            break;
        case 'info':
            $alertClass = 'alert-info';
            break;
        case 'success':
            $alertClass = 'alert-success';
            break;
        default:
            $alertClass = 'alert-warning';
    }
    
    $html = '
    <div class="row">
        <div class="col-md-8 col-md-offset-2">
            <div class="panel panel-default">
                <div class="panel-body text-center">
                    <div class="error-icon" style="font-size: 64px; color: #f39c12; margin-bottom: 20px;">
                        <i class="fa ' . $iconClass . '"></i>
                    </div>
                    
                    <h2 class="error-title">' . $errorData['title'] . '</h2>
                    
                    <div class="alert ' . $alertClass . '">
                        <p class="error-message">' . $errorData['message'] . '</p>
                    </div>';
    
    if (isset($errorData['suggestions']) && is_array($errorData['suggestions'])) {
        $html .= '
                    <div class="error-suggestions">
                        <h4>Saran untuk mengatasi masalah:</h4>
                        <ul class="list-unstyled text-left" style="display: inline-block;">';
        foreach ($errorData['suggestions'] as $suggestion) {
            $html .= '<li><i class="fa fa-lightbulb-o"></i> ' . $suggestion . '</li>';
        }
        $html .= '
                        </ul>
                    </div>';
    }
    
    if (isset($errorData['suggestion'])) {
        $html .= '
                    <div class="error-suggestion">
                        <p><i class="fa fa-lightbulb-o"></i> ' . $errorData['suggestion'] . '</p>
                    </div>';
    }
    
    $html .= '
                    <div class="error-actions" style="margin-top: 30px;">';
    
    if (isset($errorData['links']) && is_array($errorData['links'])) {
        foreach ($errorData['links'] as $link) {
            $html .= '<a href="' . $link['url'] . '" class="btn btn-primary" style="margin: 5px;">' . $link['text'] . '</a>';
        }
    } else {
        if (!empty($backUrl)) {
            $html .= '<a href="' . $backUrl . '" class="btn btn-primary">Kembali</a>';
        } else {
            $html .= '<a href="javascript:history.back()" class="btn btn-default">Kembali</a>';
            $html .= '<a href="/" class="btn btn-primary" style="margin-left: 10px;">Halaman Utama</a>';
        }
    }
    
    $html .= '
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <style>
    .error-icon { animation: pulse 2s infinite; }
    @keyframes pulse {
        0% { transform: scale(1); }
        50% { transform: scale(1.05); }
        100% { transform: scale(1); }
    }
    .error-suggestions ul { margin: 0 auto; }
    .error-suggestions li { margin: 5px 0; }
    </style>';
    
    return $html;
}