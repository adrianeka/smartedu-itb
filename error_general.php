<?php
/* For licensing terms, see /license.txt */

/**
 * General Error Handler for Chamilo LMS
 * Handles 500, 403, and other HTTP errors with user-friendly design
 */

// Include server error handler
require_once __DIR__.'/server_error_handler.php';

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
$errorType = 'general';

// Determine error type and data
switch ($statusCode) {
    case '500':
        $errorData = [
            'code' => '500',
            'title' => 'Server Mengalami Masalah',
            'icon' => 'fa-exclamation-triangle',
            'message' => 'Maaf, terjadi kesalahan pada server. Tim teknis kami telah diberitahu dan sedang menangani masalah ini.',
            'suggestions' => [
                'Coba muat ulang halaman setelah beberapa saat',
                'Periksa koneksi internet Anda',
                'Jika masalah berlanjut, hubungi administrator sistem',
                'Anda dapat melaporkan masalah ini melalui sistem tiket'
            ],
            'actions' => [
                ['url' => 'javascript:location.reload()', 'text' => 'Muat Ulang', 'class' => 'btn-primary'],
                ['url' => '/', 'text' => 'Beranda', 'class' => 'btn-default'],
                ['url' => 'javascript:history.back()', 'text' => 'Kembali', 'class' => 'btn-default']
            ],
            'color' => '#e74c3c'
        ];
        break;
        
    case '403':
        $errorData = [
            'code' => '403',
            'title' => 'Akses Ditolak',
            'icon' => 'fa-ban',
            'message' => 'Maaf, Anda tidak memiliki izin untuk mengakses halaman atau resource ini.',
            'suggestions' => [
                'Pastikan Anda sudah login dengan akun yang tepat',
                'Periksa apakah Anda terdaftar dalam kursus yang dimaksud',
                'Hubungi instruktur untuk mendapatkan akses yang diperlukan',
                'Pastikan akun Anda masih aktif dan memiliki hak akses'
            ],
            'actions' => [
                ['url' => '/main/auth/login.php', 'text' => 'Login', 'class' => 'btn-primary'],
                ['url' => '/user_portal.php', 'text' => 'Portal Saya', 'class' => 'btn-default'],
                ['url' => 'javascript:history.back()', 'text' => 'Kembali', 'class' => 'btn-default']
            ],
            'color' => '#f39c12'
        ];
        break;
        
    default:
        $errorData = [
            'code' => $statusCode,
            'title' => 'Terjadi Kesalahan',
            'icon' => 'fa-warning',
            'message' => 'Maaf, terjadi kesalahan yang tidak terduga. Silakan coba lagi atau hubungi administrator jika masalah berlanjut.',
            'suggestions' => [
                'Coba muat ulang halaman',
                'Periksa koneksi internet Anda',
                'Pastikan browser Anda up-to-date',
                'Hubungi support jika masalah berlanjut'
            ],
            'actions' => [
                ['url' => 'javascript:location.reload()', 'text' => 'Muat Ulang', 'class' => 'btn-primary'],
                ['url' => '/', 'text' => 'Beranda', 'class' => 'btn-default']
            ],
            'color' => '#9b59b6'
        ];
        break;
}

// Set appropriate HTTP status
http_response_code((int)$statusCode);

// Create the HTML content
$htmlContent = '
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, shrink-to-fit=no">
    <title>' . $errorData['code'] . ' - ' . $errorData['title'] . '</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, ' . $errorData['color'] . ' 0%, #2c3e50 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .error-container {
            max-width: 700px;
            width: 100%;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 50px 40px;
            text-align: center;
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.2);
            backdrop-filter: blur(10px);
            position: relative;
            overflow: hidden;
        }
        
        .error-container::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, ' . $errorData['color'] . ', #fff, ' . $errorData['color'] . ');
            animation: shimmer 2s infinite;
        }
        
        @keyframes shimmer {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }
        
        .error-number {
            font-size: 120px;
            font-weight: 900;
            color: ' . $errorData['color'] . ';
            text-shadow: 0 5px 10px rgba(0, 0, 0, 0.2);
            margin-bottom: 20px;
            animation: swing 3s ease-in-out infinite;
        }
        
        @keyframes swing {
            0%, 100% { transform: rotate(0deg); }
            20% { transform: rotate(5deg); }
            40% { transform: rotate(-5deg); }
            60% { transform: rotate(3deg); }
            80% { transform: rotate(-3deg); }
        }
        
        .error-icon {
            font-size: 80px;
            color: ' . $errorData['color'] . ';
            margin-bottom: 30px;
            animation: float 3s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }
        
        .error-title {
            font-size: 36px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 20px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        
        .error-message {
            font-size: 18px;
            color: #555;
            line-height: 1.6;
            margin-bottom: 40px;
            padding: 25px;
            background: linear-gradient(145deg, #f8f9fa, #e9ecef);
            border-radius: 15px;
            border-left: 5px solid ' . $errorData['color'] . ';
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        
        .error-suggestions {
            text-align: left;
            margin-bottom: 40px;
            background: #fff;
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            border-top: 3px solid ' . $errorData['color'] . ';
        }
        
        .error-suggestions h4 {
            font-size: 20px;
            color: #2c3e50;
            margin-bottom: 20px;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .error-suggestions h4 i {
            margin-right: 12px;
            color: #ffd700;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.1); opacity: 0.8; }
            100% { transform: scale(1); opacity: 1; }
        }
        
        .error-suggestions ul {
            list-style: none;
            padding: 0;
        }
        
        .error-suggestions li {
            padding: 12px 0;
            color: #555;
            display: flex;
            align-items: flex-start;
            transition: all 0.3s ease;
            border-radius: 8px;
            margin-bottom: 8px;
            padding-left: 15px;
        }
        
        .error-suggestions li:hover {
            background: linear-gradient(145deg, #f1f3f4, #e8eaed);
            transform: translateX(10px);
        }
        
        .error-suggestions li i {
            margin-right: 15px;
            margin-top: 3px;
            color: ' . $errorData['color'] . ';
            width: 18px;
            font-size: 16px;
        }
        
        .error-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 20px;
            margin-top: 30px;
        }
        
        .error-actions .btn {
            display: inline-flex;
            align-items: center;
            padding: 18px 35px;
            border: none;
            border-radius: 50px;
            font-size: 16px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            position: relative;
            overflow: hidden;
        }
        
        .error-actions .btn::before {
            content: "";
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }
        
        .error-actions .btn:hover::before {
            left: 100%;
        }
        
        .error-actions .btn-primary {
            background: linear-gradient(45deg, ' . $errorData['color'] . ', #2c3e50);
            color: white;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
        }
        
        .error-actions .btn-primary:hover {
            background: linear-gradient(45deg, #2c3e50, ' . $errorData['color'] . ');
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
        }
        
        .error-actions .btn-default {
            background: linear-gradient(145deg, #ffffff, #f8f9fa);
            color: ' . $errorData['color'] . ';
            border: 2px solid ' . $errorData['color'] . ';
        }
        
        .error-actions .btn-default:hover {
            background: linear-gradient(145deg, ' . $errorData['color'] . ', #2c3e50);
            color: white;
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
        }
        
        .error-actions .btn i {
            margin-right: 10px;
            font-size: 18px;
        }
        
        /* Mobile-first responsive design */
        @media (max-width: 480px) {
            body {
                padding: 10px;
                min-height: 100vh;
            }
            
            .error-container {
                padding: 25px 15px;
                margin: 0;
                border-radius: 15px;
                max-width: 100%;
                width: calc(100% - 20px);
                box-shadow: 0 20px 40px rgba(0, 0, 0, 0.25);
            }
            
            .error-container::before {
                height: 4px;
            }
            
            .error-number {
                font-size: 60px;
                margin-bottom: 15px;
                line-height: 1;
            }
            
            .error-icon {
                font-size: 40px;
                margin-bottom: 20px;
            }
            
            .error-title {
                font-size: 22px;
                margin-bottom: 15px;
                line-height: 1.3;
            }
            
            .error-message {
                font-size: 14px;
                padding: 18px;
                margin-bottom: 25px;
                line-height: 1.5;
                border-radius: 12px;
            }
            
            .error-suggestions {
                padding: 20px;
                margin-bottom: 25px;
                border-radius: 15px;
            }
            
            .error-suggestions h4 {
                font-size: 17px;
                margin-bottom: 15px;
            }
            
            .error-suggestions h4 i {
                margin-right: 10px;
                font-size: 19px;
            }
            
            .error-suggestions li {
                padding: 10px 0;
                font-size: 13px;
                line-height: 1.4;
                padding-left: 15px;
            }
            
            .error-suggestions li i {
                margin-right: 12px;
                width: 15px;
                font-size: 13px;
            }
            
            .error-actions {
                flex-direction: column;
                gap: 12px;
                margin-top: 25px;
            }
            
            .error-actions .btn {
                width: 100%;
                justify-content: center;
                padding: 14px 25px;
                font-size: 14px;
                font-weight: 600;
                border-radius: 25px;
                min-height: 50px; /* Touch-friendly */
            }
            
            .error-actions .btn i {
                margin-right: 8px;
                font-size: 16px;
            }
        }
        
        /* Tablet responsive */
        @media (min-width: 481px) and (max-width: 768px) {
            .error-container {
                padding: 35px 30px;
                margin: 15px;
                max-width: calc(100% - 30px);
                border-radius: 18px;
            }
            
            .error-number {
                font-size: 90px;
                margin-bottom: 18px;
            }
            
            .error-icon {
                font-size: 65px;
                margin-bottom: 25px;
            }
            
            .error-title {
                font-size: 30px;
                margin-bottom: 18px;
            }
            
            .error-message {
                font-size: 16px;
                padding: 22px;
                margin-bottom: 30px;
            }
            
            .error-suggestions {
                padding: 25px;
                margin-bottom: 30px;
            }
            
            .error-suggestions h4 {
                font-size: 19px;
                margin-bottom: 18px;
            }
            
            .error-suggestions li {
                padding: 11px 0;
                font-size: 15px;
            }
            
            .error-actions {
                flex-wrap: wrap;
                justify-content: center;
                gap: 18px;
            }
            
            .error-actions .btn {
                min-width: 150px;
                padding: 16px 28px;
                font-size: 15px;
            }
        }
        
        /* Large mobile landscape */
        @media (max-width: 768px) and (orientation: landscape) {
            .error-container {
                padding: 20px 25px;
                margin: 8px;
            }
            
            .error-number {
                font-size: 70px;
                margin-bottom: 12px;
            }
            
            .error-icon {
                font-size: 45px;
                margin-bottom: 15px;
            }
            
            .error-title {
                font-size: 26px;
                margin-bottom: 12px;
            }
            
            .error-message {
                font-size: 14px;
                padding: 16px;
                margin-bottom: 18px;
            }
            
            .error-suggestions {
                padding: 18px;
                margin-bottom: 18px;
            }
            
            .error-suggestions h4 {
                font-size: 16px;
                margin-bottom: 12px;
            }
            
            .error-suggestions li {
                padding: 8px 0;
                font-size: 13px;
            }
            
            .error-actions .btn {
                padding: 12px 20px;
                font-size: 13px;
            }
        }
        
        /* Very small screens */
        @media (max-width: 320px) {
            .error-container {
                padding: 20px 12px;
                width: calc(100% - 24px);
            }
            
            .error-number {
                font-size: 50px;
            }
            
            .error-icon {
                font-size: 35px;
            }
            
            .error-title {
                font-size: 18px;
            }
            
            .error-message {
                font-size: 13px;
                padding: 15px;
            }
            
            .error-suggestions {
                padding: 15px;
            }
            
            .error-suggestions h4 {
                font-size: 15px;
            }
            
            .error-suggestions li {
                font-size: 12px;
            }
            
            .error-actions .btn {
                padding: 12px 18px;
                font-size: 13px;
                min-height: 45px;
            }
        }
        
        /* Additional animations */
        .error-container {
            animation: slideInUp 0.8s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        @keyframes slideInUp {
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
            animation: fadeInLeft 0.6s ease-out forwards;
            opacity: 0;
        }
        
        @keyframes fadeInLeft {
            0% {
                opacity: 0;
                transform: translateX(-50px);
            }
            100% {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        .error-suggestions li:nth-child(1) { animation-delay: 0.1s; }
        .error-suggestions li:nth-child(2) { animation-delay: 0.2s; }
        .error-suggestions li:nth-child(3) { animation-delay: 0.3s; }
        .error-suggestions li:nth-child(4) { animation-delay: 0.4s; }
        .error-suggestions li:nth-child(5) { animation-delay: 0.5s; }
        
        /* Loading animation for buttons */
        .btn.loading {
            pointer-events: none;
            opacity: 0.7;
        }
        
        .btn.loading::after {
            content: "";
            position: absolute;
            top: 50%;
            left: 50%;
            width: 20px;
            height: 20px;
            margin: -10px 0 0 -10px;
            border: 2px solid transparent;
            border-top: 2px solid currentColor;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="error-container">
        <div class="error-number">' . $errorData['code'] . '</div>
        <div class="error-icon">
            <i class="fa ' . $errorData['icon'] . '"></i>
        </div>
        <h1 class="error-title">' . $errorData['title'] . '</h1>
        <div class="error-message">
            ' . $errorData['message'] . '
        </div>
        
        <div class="error-suggestions">
            <h4><i class="fa fa-lightbulb-o"></i> Langkah yang dapat Anda lakukan:</h4>
            <ul>';

foreach ($errorData['suggestions'] as $index => $suggestion) {
    $htmlContent .= '<li><i class="fa fa-check-circle"></i>' . $suggestion . '</li>';
}

$htmlContent .= '
            </ul>
        </div>
        
        <div class="error-actions">';

foreach ($errorData['actions'] as $action) {
    $htmlContent .= '<a href="' . $action['url'] . '" class="btn ' . $action['class'] . '">';
    
    // Add appropriate icon based on action text
    if (strpos($action['text'], 'Muat Ulang') !== false) {
        $htmlContent .= '<i class="fa fa-refresh"></i>';
    } elseif (strpos($action['text'], 'Kembali') !== false) {
        $htmlContent .= '<i class="fa fa-arrow-left"></i>';
    } elseif (strpos($action['text'], 'Beranda') !== false) {
        $htmlContent .= '<i class="fa fa-home"></i>';
    } elseif (strpos($action['text'], 'Login') !== false) {
        $htmlContent .= '<i class="fa fa-sign-in"></i>';
    } elseif (strpos($action['text'], 'Portal') !== false) {
        $htmlContent .= '<i class="fa fa-user"></i>';
    } else {
        $htmlContent .= '<i class="fa fa-external-link"></i>';
    }
    
    $htmlContent .= $action['text'] . '</a>';
}

$htmlContent .= '
        </div>
    </div>
    
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            // Enhanced button interactions
            const buttons = document.querySelectorAll(".btn");
            buttons.forEach(button => {
                button.addEventListener("click", function(e) {
                    // Add loading state
                    this.classList.add("loading");
                    
                    // Remove loading state after 2 seconds if page doesn\'t change
                    setTimeout(() => {
                        this.classList.remove("loading");
                    }, 2000);
                });
                
                button.addEventListener("mouseenter", function() {
                    this.style.transform = "translateY(-5px) scale(1.05)";
                });
                
                button.addEventListener("mouseleave", function() {
                    if (!this.classList.contains("loading")) {
                        this.style.transform = "translateY(0) scale(1)";
                    }
                });
            });
            
            // Auto-retry for server errors (500)
            if ("' . $statusCode . '" === "500") {
                // Show retry countdown after 30 seconds
                setTimeout(() => {
                    const retryButton = document.querySelector(".btn-primary");
                    if (retryButton && retryButton.textContent.includes("Muat Ulang")) {
                        let countdown = 5;
                        const originalText = retryButton.innerHTML;
                        
                        const countdownInterval = setInterval(() => {
                            retryButton.innerHTML = `<i class="fa fa-refresh"></i>Auto-retry dalam ${countdown}s`;
                            countdown--;
                            
                            if (countdown < 0) {
                                clearInterval(countdownInterval);
                                retryButton.innerHTML = originalText;
                                retryButton.click();
                            }
                        }, 1000);
                    }
                }, 30000);
            }
            
            // Error reporting functionality
            const reportError = () => {
                const errorInfo = {
                    code: "' . $statusCode . '",
                    url: window.location.href,
                    referrer: document.referrer,
                    userAgent: navigator.userAgent,
                    timestamp: new Date().toISOString()
                };
                
                // You can send this to your error logging system
                console.log("Error Report:", errorInfo);
                
                // Show success message
                const container = document.querySelector(".error-container");
                const successMsg = document.createElement("div");
                successMsg.style.cssText = `
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    background: #27ae60;
                    color: white;
                    padding: 15px 20px;
                    border-radius: 10px;
                    font-size: 14px;
                    z-index: 1000;
                    animation: slideInRight 0.5s ease-out;
                `;
                successMsg.innerHTML = `<i class="fa fa-check"></i> Laporan error telah dikirim`;
                document.body.appendChild(successMsg);
                
                setTimeout(() => {
                    successMsg.remove();
                }, 3000);
            };
            
            // Add error report button for 500 errors
            if ("' . $statusCode . '" === "500") {
                const actions = document.querySelector(".error-actions");
                const reportBtn = document.createElement("a");
                reportBtn.href = "#";
                reportBtn.className = "btn btn-default";
                reportBtn.innerHTML = `<i class="fa fa-bug"></i>Laporkan Error`;
                reportBtn.onclick = (e) => {
                    e.preventDefault();
                    reportError();
                };
                actions.appendChild(reportBtn);
            }
        });
    </script>
</body>
</html>';

// Use the new server error handler instead
$error_type = 'general';
$technical_message = $_GET['msg'] ?? '';

// Determine error type based on status code
switch ($statusCode) {
    case '500':
        $error_type = 'general';
        break;
    case '403':
        $error_type = 'permission';
        break;
    case '503':
        $error_type = 'maintenance';
        break;
    default:
        $error_type = 'general';
        break;
}

// Display the error using the new handler
display_server_error($error_type, $technical_message, $statusCode);
?>