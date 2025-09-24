<?php
/* For licensing terms, see /license.txt */

/**
 * Database Error Handler for Chamilo LMS
 * Provides user-friendly database connection error pages
 */

// Set error reporting
error_reporting(0);
ini_set('display_errors', 0);

/**
 * Display user-friendly database error
 */
function display_database_error($error_type = 'connection', $technical_message = '') {
    $error_data = [];
    
    // Auto-detect error type from technical message if not specified
    if ($error_type === 'connection' && !empty($technical_message)) {
        if (strpos($technical_message, 'You have an error in your SQL syntax') !== false ||
            strpos($technical_message, 'Table') !== false && strpos($technical_message, 'doesn\'t exist') !== false ||
            strpos($technical_message, 'Duplicate entry') !== false ||
            strpos($technical_message, 'Column') !== false && strpos($technical_message, 'cannot be null') !== false) {
            $error_type = 'query';
        } elseif (strpos($technical_message, 'execution time') !== false ||
                  strpos($technical_message, 'timeout') !== false ||
                  strpos($technical_message, 'Lock wait timeout') !== false) {
            $error_type = 'timeout';
        } elseif (strpos($technical_message, 'Too many connections') !== false) {
            $error_type = 'overload';
        } elseif (strpos($technical_message, 'Disk full') !== false ||
                  strpos($technical_message, 'No space left') !== false) {
            $error_type = 'disk_full';
        }
    }
    
    switch ($error_type) {
        case 'connection':
            $error_data = [
                'title' => 'Tidak Dapat Terhubung ke Database',
                'icon' => 'fa-database',
                'message' => 'Maaf, sistem sedang mengalami masalah koneksi database. Tim teknis kami sedang menangani masalah ini.',
                'suggestions' => [
                    'Coba akses kembali dalam beberapa menit',
                    'Periksa koneksi internet Anda',
                    'Hubungi administrator sistem jika masalah berlanjut',
                    'Anda dapat melaporkan masalah ini melalui email support'
                ],
                'actions' => [
                    ['url' => 'javascript:location.reload()', 'text' => 'Coba Lagi', 'class' => 'btn-primary'],
                    ['url' => '/', 'text' => 'Beranda', 'class' => 'btn-default'],
                    ['url' => 'mailto:admin@smartedu.com?subject=Database Connection Error', 'text' => 'Laporkan', 'class' => 'btn-default']
                ],
                'color' => '#e74c3c'
            ];
            break;
            
        case 'query':
            $error_data = [
                'title' => 'Kesalahan Database Query',
                'icon' => 'fa-exclamation-triangle',
                'message' => 'Terjadi kesalahan saat memproses data. Sistem sedang mencoba mengatasi masalah ini secara otomatis.',
                'suggestions' => [
                    'Coba muat ulang halaman',
                    'Pastikan data yang dimasukkan sudah benar',
                    'Coba akses dari halaman sebelumnya',
                    'Hubungi support jika error terus muncul'
                ],
                'actions' => [
                    ['url' => 'javascript:location.reload()', 'text' => 'Muat Ulang', 'class' => 'btn-primary'],
                    ['url' => 'javascript:history.back()', 'text' => 'Kembali', 'class' => 'btn-default']
                ],
                'color' => '#f39c12'
            ];
            break;
            
        case 'timeout':
            $error_data = [
                'title' => 'Database Timeout',
                'icon' => 'fa-clock-o',
                'message' => 'Sistem membutuhkan waktu lebih lama dari biasanya. Hal ini mungkin karena tingginya aktivitas pengguna.',
                'suggestions' => [
                    'Tunggu beberapa saat dan coba lagi',
                    'Pastikan koneksi internet stabil',
                    'Coba akses di waktu yang berbeda',
                    'Gunakan fitur simpan draft jika tersedia'
                ],
                'actions' => [
                    ['url' => 'javascript:setTimeout(() => location.reload(), 5000)', 'text' => 'Auto Retry (5s)', 'class' => 'btn-primary'],
                    ['url' => 'javascript:location.reload()', 'text' => 'Coba Sekarang', 'class' => 'btn-default']
                ],
                'color' => '#3498db'
            ];
            break;
            
        case 'overload':
            $error_data = [
                'title' => 'Server Terlalu Sibuk',
                'icon' => 'fa-users',
                'message' => 'Saat ini terlalu banyak pengguna yang mengakses sistem. Mohon tunggu beberapa saat dan coba lagi.',
                'suggestions' => [
                    'Tunggu 2-3 menit sebelum mencoba lagi',
                    'Coba akses di waktu yang berbeda',
                    'Tutup tab browser yang tidak diperlukan',
                    'Hubungi administrator jika masalah berlanjut'
                ],
                'actions' => [
                    ['url' => 'javascript:setTimeout(() => location.reload(), 3000)', 'text' => 'Auto Retry (3s)', 'class' => 'btn-primary'],
                    ['url' => '/', 'text' => 'Beranda', 'class' => 'btn-default']
                ],
                'color' => '#f39c12'
            ];
            break;
            
        case 'disk_full':
            $error_data = [
                'title' => 'Ruang Penyimpanan Penuh',
                'icon' => 'fa-hdd-o',
                'message' => 'Server mengalami masalah ruang penyimpanan. Tim teknis sedang menangani masalah ini.',
                'suggestions' => [
                    'Coba lagi dalam beberapa menit',
                    'Hindari upload file besar sementara waktu',
                    'Hapus file yang tidak diperlukan jika memungkinkan',
                    'Hubungi administrator untuk bantuan'
                ],
                'actions' => [
                    ['url' => 'javascript:location.reload()', 'text' => 'Coba Lagi', 'class' => 'btn-primary'],
                    ['url' => '/', 'text' => 'Beranda', 'class' => 'btn-default']
                ],
                'color' => '#e67e22'
            ];
            break;
            
        case 'maintenance':
            $error_data = [
                'title' => 'Sistem Dalam Maintenance',
                'icon' => 'fa-wrench',
                'message' => 'Sistem sedang dalam pemeliharaan untuk meningkatkan kualitas layanan. Mohon bersabar menunggu.',
                'suggestions' => [
                    'Sistem akan kembali normal dalam waktu singkat',
                    'Coba akses kembali dalam 15-30 menit',
                    'Ikuti pengumuman resmi untuk update status',
                    'Simpan pekerjaan Anda untuk melanjutkan nanti'
                ],
                'actions' => [
                    ['url' => 'javascript:setTimeout(() => location.reload(), 10000)', 'text' => 'Auto Check (10s)', 'class' => 'btn-primary'],
                    ['url' => '/', 'text' => 'Beranda', 'class' => 'btn-default']
                ],
                'color' => '#95a5a6'
            ];
            break;
            
        default:
            $error_data = [
                'title' => 'Kesalahan Database',
                'icon' => 'fa-warning',
                'message' => 'Terjadi kesalahan pada sistem database. Tim teknis telah diberitahu dan sedang menangani masalah ini.',
                'suggestions' => [
                    'Coba akses kembali dalam beberapa menit',
                    'Simpan pekerjaan Anda jika memungkinkan',
                    'Hubungi administrator untuk bantuan',
                    'Gunakan fitur offline jika tersedia'
                ],
                'actions' => [
                    ['url' => 'javascript:location.reload()', 'text' => 'Coba Lagi', 'class' => 'btn-primary'],
                    ['url' => '/', 'text' => 'Beranda', 'class' => 'btn-default']
                ],
                'color' => '#9b59b6'
            ];
            break;
    }
    
    // Log technical error for administrators (if needed)
    if (!empty($technical_message)) {
        error_log("Chamilo Database Error: " . $technical_message);
    }
    
    // Set HTTP 500 status
    http_response_code(500);
    
    // Create the HTML content
    $html_content = generate_error_html($error_data);
    
    // Output and exit
    echo $html_content;
    exit;
}

/**
 * Generate HTML content for error display
 */
function generate_error_html($error_data) {
    return '
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, shrink-to-fit=no">
    <title>Database Error - ' . $error_data['title'] . '</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, ' . $error_data['color'] . ' 0%, #2c3e50 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }
        
        /* Animated background elements */
        .bg-animation {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 0;
        }
        
        .bg-animation::before {
            content: "";
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: repeating-linear-gradient(
                45deg,
                transparent,
                transparent 20px,
                rgba(255, 255, 255, 0.03) 20px,
                rgba(255, 255, 255, 0.03) 40px
            );
            animation: slide 20s linear infinite;
        }
        
        @keyframes slide {
            0% { transform: translateX(-50px) translateY(-50px); }
            100% { transform: translateX(50px) translateY(50px); }
        }
        
        .error-container {
            max-width: 800px;
            width: 100%;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 25px;
            padding: 60px 50px;
            text-align: center;
            box-shadow: 0 40px 80px rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(20px);
            position: relative;
            z-index: 1;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .error-container::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 6px;
            background: linear-gradient(90deg, ' . $error_data['color'] . ', #fff, ' . $error_data['color'] . ');
            border-radius: 25px 25px 0 0;
            animation: pulse-border 2s ease-in-out infinite;
        }
        
        @keyframes pulse-border {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }
        
        .db-icon-container {
            position: relative;
            margin-bottom: 30px;
        }
        
        .db-icon-main {
            font-size: 100px;
            color: ' . $error_data['color'] . ';
            animation: database-pulse 2s ease-in-out infinite;
            text-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
        }
        
        @keyframes database-pulse {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.05); opacity: 0.8; }
        }
        
        .db-icon-warning {
            position: absolute;
            top: -10px;
            right: -10px;
            font-size: 40px;
            color: #e74c3c;
            animation: bounce-warning 1s ease-in-out infinite;
        }
        
        @keyframes bounce-warning {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        
        .error-title {
            font-size: 42px;
            font-weight: 800;
            color: #2c3e50;
            margin-bottom: 25px;
            text-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            line-height: 1.2;
        }
        
        .error-message {
            font-size: 20px;
            color: #555;
            line-height: 1.7;
            margin-bottom: 45px;
            padding: 30px;
            background: linear-gradient(145deg, #f8f9fa, #e9ecef);
            border-radius: 20px;
            border-left: 6px solid ' . $error_data['color'] . ';
            box-shadow: inset 0 4px 8px rgba(0, 0, 0, 0.1);
            position: relative;
        }
        
        .error-message::before {
            content: "⚠️";
            position: absolute;
            top: 15px;
            left: 20px;
            font-size: 24px;
        }
        
        .error-suggestions {
            text-align: left;
            margin-bottom: 45px;
            background: #fff;
            padding: 35px;
            border-radius: 25px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            border-top: 4px solid ' . $error_data['color'] . ';
            position: relative;
        }
        
        .error-suggestions::before {
            content: "";
            position: absolute;
            top: -2px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 4px;
            background: linear-gradient(90deg, transparent, ' . $error_data['color'] . ', transparent);
            border-radius: 0 0 10px 10px;
        }
        
        .error-suggestions h4 {
            font-size: 22px;
            color: #2c3e50;
            margin-bottom: 25px;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
        }
        
        .error-suggestions h4 i {
            margin-right: 15px;
            color: #ffd700;
            animation: glow 2s ease-in-out infinite;
            font-size: 26px;
        }
        
        @keyframes glow {
            0%, 100% { text-shadow: 0 0 10px #ffd700; }
            50% { text-shadow: 0 0 20px #ffd700, 0 0 30px #ffd700; }
        }
        
        .error-suggestions ul {
            list-style: none;
            padding: 0;
        }
        
        .error-suggestions li {
            padding: 15px 0;
            color: #555;
            display: flex;
            align-items: flex-start;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border-radius: 12px;
            margin-bottom: 10px;
            padding-left: 20px;
            position: relative;
        }
        
        .error-suggestions li::before {
            content: "";
            position: absolute;
            left: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 4px;
            height: 0;
            background: ' . $error_data['color'] . ';
            border-radius: 2px;
            transition: height 0.4s ease;
        }
        
        .error-suggestions li:hover {
            background: linear-gradient(145deg, #f1f3f4, #e8eaed);
            transform: translateX(15px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .error-suggestions li:hover::before {
            height: 60%;
        }
        
        .error-suggestions li i {
            margin-right: 18px;
            margin-top: 4px;
            color: ' . $error_data['color'] . ';
            width: 20px;
            font-size: 18px;
            transition: transform 0.3s ease;
        }
        
        .error-suggestions li:hover i {
            transform: scale(1.2);
        }
        
        .error-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 25px;
            margin-top: 40px;
        }
        
        .error-actions .btn {
            display: inline-flex;
            align-items: center;
            padding: 20px 40px;
            border: none;
            border-radius: 50px;
            font-size: 18px;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            position: relative;
            overflow: hidden;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .error-actions .btn::before {
            content: "";
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            background: rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }
        
        .error-actions .btn:hover::before {
            width: 300px;
            height: 300px;
        }
        
        .error-actions .btn-primary {
            background: linear-gradient(45deg, ' . $error_data['color'] . ', #2c3e50);
            color: white;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.25);
        }
        
        .error-actions .btn-primary:hover {
            background: linear-gradient(45deg, #2c3e50, ' . $error_data['color'] . ');
            transform: translateY(-8px) scale(1.05);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.35);
        }
        
        .error-actions .btn-default {
            background: linear-gradient(145deg, #ffffff, #f8f9fa);
            color: ' . $error_data['color'] . ';
            border: 3px solid ' . $error_data['color'] . ';
        }
        
        .error-actions .btn-default:hover {
            background: linear-gradient(145deg, ' . $error_data['color'] . ', #2c3e50);
            color: white;
            transform: translateY(-8px) scale(1.05);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.25);
        }
        
        .error-actions .btn i {
            margin-right: 12px;
            font-size: 20px;
            transition: transform 0.3s ease;
        }
        
        .error-actions .btn:hover i {
            transform: scale(1.2) rotate(5deg);
        }
        
        /* Status indicator */
        .status-indicator {
            position: absolute;
            top: 30px;
            right: 30px;
            display: flex;
            align-items: center;
            background: rgba(0, 0, 0, 0.1);
            padding: 10px 15px;
            border-radius: 25px;
            font-size: 14px;
            color: ' . $error_data['color'] . ';
            font-weight: 600;
        }
        
        .status-indicator i {
            margin-right: 8px;
            animation: spin 2s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* Mobile-first responsive design */
        @media (max-width: 480px) {
            body {
                padding: 10px;
                min-height: 100vh;
            }
            
            .bg-animation {
                display: none; /* Reduce animations on mobile for performance */
            }
            
            .error-container {
                padding: 25px 15px;
                margin: 0;
                border-radius: 15px;
                max-width: 100%;
                width: calc(100% - 20px);
                box-shadow: 0 25px 50px rgba(0, 0, 0, 0.3);
            }
            
            .error-container::before {
                height: 4px;
            }
            
            .status-indicator {
                position: static;
                margin: 0 auto 20px auto;
                padding: 8px 12px;
                font-size: 12px;
                border-radius: 20px;
                display: flex;
                justify-content: center;
                width: fit-content;
            }
            
            .status-indicator i {
                margin-right: 6px;
                font-size: 12px;
            }
            
            .db-icon-container {
                margin-bottom: 20px;
            }
            
            .db-icon-main {
                font-size: 60px;
                margin-bottom: 5px;
            }
            
            .db-icon-warning {
                font-size: 25px;
                top: -5px;
                right: -5px;
            }
            
            .error-title {
                font-size: 24px;
                margin-bottom: 15px;
                line-height: 1.3;
            }
            
            .error-message {
                font-size: 15px;
                padding: 20px;
                margin-bottom: 25px;
                line-height: 1.5;
                border-radius: 12px;
            }
            
            .error-message::before {
                font-size: 18px;
                top: 12px;
                left: 15px;
            }
            
            .error-suggestions {
                padding: 20px;
                margin-bottom: 25px;
                border-radius: 18px;
            }
            
            .error-suggestions::before {
                width: 50px;
                height: 3px;
            }
            
            .error-suggestions h4 {
                font-size: 18px;
                margin-bottom: 15px;
            }
            
            .error-suggestions h4 i {
                margin-right: 12px;
                font-size: 20px;
            }
            
            .error-suggestions li {
                padding: 12px 0;
                font-size: 13px;
                line-height: 1.4;
                padding-left: 18px;
            }
            
            .error-suggestions li::before {
                width: 3px;
            }
            
            .error-suggestions li i {
                margin-right: 15px;
                width: 16px;
                font-size: 14px;
            }
            
            .error-actions {
                flex-direction: column;
                gap: 12px;
                margin-top: 25px;
            }
            
            .error-actions .btn {
                width: 100%;
                justify-content: center;
                padding: 15px 25px;
                font-size: 14px;
                font-weight: 700;
                border-radius: 25px;
                min-height: 50px; /* Touch-friendly */
                letter-spacing: 0.5px;
            }
            
            .error-actions .btn i {
                margin-right: 10px;
                font-size: 16px;
            }
        }
        
        /* Tablet responsive */
        @media (min-width: 481px) and (max-width: 768px) {
            .error-container {
                padding: 40px 30px;
                margin: 15px;
                max-width: calc(100% - 30px);
                border-radius: 20px;
            }
            
            .status-indicator {
                top: 25px;
                right: 25px;
                padding: 10px 14px;
                font-size: 13px;
            }
            
            .db-icon-main {
                font-size: 80px;
            }
            
            .db-icon-warning {
                font-size: 35px;
                top: -8px;
                right: -8px;
            }
            
            .error-title {
                font-size: 34px;
                margin-bottom: 20px;
            }
            
            .error-message {
                font-size: 17px;
                padding: 25px;
                margin-bottom: 35px;
            }
            
            .error-suggestions {
                padding: 30px;
                margin-bottom: 35px;
            }
            
            .error-suggestions h4 {
                font-size: 20px;
                margin-bottom: 20px;
            }
            
            .error-suggestions li {
                padding: 13px 0;
                font-size: 15px;
            }
            
            .error-actions {
                flex-wrap: wrap;
                justify-content: center;
                gap: 18px;
            }
            
            .error-actions .btn {
                min-width: 160px;
                padding: 18px 32px;
                font-size: 16px;
            }
        }
        
        /* Large mobile landscape */
        @media (max-width: 768px) and (orientation: landscape) {
            .error-container {
                padding: 25px 30px;
                margin: 8px;
            }
            
            .status-indicator {
                position: static;
                margin: 0 auto 15px auto;
                font-size: 12px;
                padding: 8px 12px;
            }
            
            .db-icon-container {
                margin-bottom: 15px;
            }
            
            .db-icon-main {
                font-size: 65px;
            }
            
            .db-icon-warning {
                font-size: 28px;
            }
            
            .error-title {
                font-size: 28px;
                margin-bottom: 15px;
            }
            
            .error-message {
                font-size: 15px;
                padding: 20px;
                margin-bottom: 20px;
            }
            
            .error-suggestions {
                padding: 20px;
                margin-bottom: 20px;
            }
            
            .error-suggestions h4 {
                font-size: 17px;
                margin-bottom: 15px;
            }
            
            .error-suggestions li {
                padding: 10px 0;
                font-size: 13px;
            }
            
            .error-actions .btn {
                padding: 14px 22px;
                font-size: 14px;
            }
        }
        
        /* Very small screens */
        @media (max-width: 320px) {
            .error-container {
                padding: 20px 12px;
                width: calc(100% - 24px);
            }
            
            .db-icon-main {
                font-size: 50px;
            }
            
            .db-icon-warning {
                font-size: 20px;
            }
            
            .error-title {
                font-size: 20px;
            }
            
            .error-message {
                font-size: 13px;
                padding: 16px;
            }
            
            .error-suggestions {
                padding: 16px;
            }
            
            .error-suggestions h4 {
                font-size: 16px;
            }
            
            .error-suggestions li {
                font-size: 12px;
                padding: 10px 0;
            }
            
            .error-actions .btn {
                padding: 12px 20px;
                font-size: 13px;
                min-height: 46px;
            }
        }
        
        /* High DPI displays */
        @media (-webkit-min-device-pixel-ratio: 2), (min-resolution: 192dpi) {
            .error-container {
                box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
            }
            
            .error-actions .btn {
                box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
            }
        }
        
        /* Additional animations */
        .error-container {
            animation: slideIn 1s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        @keyframes slideIn {
            0% {
                opacity: 0;
                transform: translateY(50px) scale(0.9);
            }
            100% {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }
        
        .error-suggestions li {
            animation: fadeInUp 0.8s ease-out forwards;
            opacity: 0;
        }
        
        @keyframes fadeInUp {
            0% {
                opacity: 0;
                transform: translateY(30px);
            }
            100% {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .error-suggestions li:nth-child(1) { animation-delay: 0.1s; }
        .error-suggestions li:nth-child(2) { animation-delay: 0.2s; }
        .error-suggestions li:nth-child(3) { animation-delay: 0.3s; }
        .error-suggestions li:nth-child(4) { animation-delay: 0.4s; }
        .error-suggestions li:nth-child(5) { animation-delay: 0.5s; }
    </style>
</head>
<body>
    <div class="bg-animation"></div>
    
    <div class="error-container">
        <div class="status-indicator">
            <i class="fa fa-cog"></i>
            System Status: Error
        </div>
        
        <div class="db-icon-container">
            <i class="fa ' . $error_data['icon'] . ' db-icon-main"></i>
            <i class="fa fa-exclamation-triangle db-icon-warning"></i>
        </div>
        
        <h1 class="error-title">' . $error_data['title'] . '</h1>
        <div class="error-message">
            ' . $error_data['message'] . '
        </div>
        
        <div class="error-suggestions">
            <h4><i class="fa fa-lightbulb-o"></i> Solusi yang dapat dicoba:</h4>
            <ul>';

    foreach ($error_data['suggestions'] as $suggestion) {
        $html_content .= '<li><i class="fa fa-arrow-circle-right"></i>' . $suggestion . '</li>';
    }

    $html_content .= '
            </ul>
        </div>
        
        <div class="error-actions">';

    foreach ($error_data['actions'] as $action) {
        $html_content .= '<a href="' . $action['url'] . '" class="btn ' . $action['class'] . '">';
        
        // Add appropriate icon based on action text
        if (strpos($action['text'], 'Coba') !== false) {
            $html_content .= '<i class="fa fa-refresh"></i>';
        } elseif (strpos($action['text'], 'Kembali') !== false) {
            $html_content .= '<i class="fa fa-arrow-left"></i>';
        } elseif (strpos($action['text'], 'Beranda') !== false) {
            $html_content .= '<i class="fa fa-home"></i>';
        } elseif (strpos($action['text'], 'Laporkan') !== false) {
            $html_content .= '<i class="fa fa-envelope"></i>';
        } elseif (strpos($action['text'], 'Retry') !== false) {
            $html_content .= '<i class="fa fa-clock-o"></i>';
        } else {
            $html_content .= '<i class="fa fa-external-link"></i>';
        }
        
        $html_content .= $action['text'] . '</a>';
    }

    $html_content .= '
        </div>
    </div>
    
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            // Enhanced button interactions
            const buttons = document.querySelectorAll(".btn");
            buttons.forEach(button => {
                button.addEventListener("click", function(e) {
                    // Add ripple effect
                    const ripple = document.createElement("span");
                    ripple.style.cssText = `
                        position: absolute;
                        border-radius: 50%;
                        background: rgba(255, 255, 255, 0.6);
                        transform: scale(0);
                        animation: ripple 0.6s linear;
                        pointer-events: none;
                    `;
                    
                    const rect = this.getBoundingClientRect();
                    const size = Math.max(rect.width, rect.height);
                    ripple.style.width = ripple.style.height = size + "px";
                    ripple.style.left = (e.clientX - rect.left - size / 2) + "px";
                    ripple.style.top = (e.clientY - rect.top - size / 2) + "px";
                    
                    this.appendChild(ripple);
                    
                    setTimeout(() => {
                        ripple.remove();
                    }, 600);
                });
            });
            
            // Auto-refresh functionality for connection errors
            if (window.location.search.includes("auto_retry=true")) {
                let retryCount = 0;
                const maxRetries = 3;
                
                const autoRetry = () => {
                    if (retryCount < maxRetries) {
                        retryCount++;
                        
                        // Show retry message
                        const statusIndicator = document.querySelector(".status-indicator");
                        statusIndicator.innerHTML = `<i class="fa fa-refresh"></i>Auto Retry ${retryCount}/${maxRetries}`;
                        
                        setTimeout(() => {
                            window.location.reload();
                        }, 10000 * retryCount); // Increasing delay
                    }
                };
                
                // Start auto retry after 15 seconds
                setTimeout(autoRetry, 15000);
            }
            
            // Connection status checker
            const checkConnection = () => {
                fetch("/ping.php", { method: "HEAD", mode: "no-cors" })
                    .then(() => {
                        document.querySelector(".status-indicator").innerHTML = 
                            `<i class="fa fa-check-circle"></i>Connection OK`;
                        document.querySelector(".status-indicator").style.color = "#27ae60";
                    })
                    .catch(() => {
                        // Connection still not available
                    });
            };
            
            // Check connection every 30 seconds
            setInterval(checkConnection, 30000);
            
            // Keyboard shortcuts
            document.addEventListener("keydown", function(e) {
                if (e.key === "r" && e.ctrlKey) {
                    e.preventDefault();
                    location.reload();
                } else if (e.key === "Escape") {
                    history.back();
                }
            });
        });
        
        // Add CSS for ripple animation
        const style = document.createElement("style");
        style.textContent = `
            @keyframes ripple {
                to {
                    transform: scale(4);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>';
}

// Check if this file is called directly for testing
if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
    $test_error = $_GET['test'] ?? 'connection';
    display_database_error($test_error, 'Test error message for debugging');
}
?>