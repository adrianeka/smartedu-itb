<?php<?php

/* For licensing terms, see /license.txt *//* For licensing terms, see /license.txt */



/**/**

 * Enhanced 404 Error Handler for SmartEdu LMS * Custom 404 Error Handler for Chamilo LMS

 * Sistem error handling dengan pesan ganda (pengguna dan developer) * Provides user-friendly 404 error pages with attractive design

 */ */



// Include the new SmartEdu error handlerrequire_once __DIR__.'/global.inc.php';

require_once __DIR__.'/main/inc/smartedu_error_handler.php';

// Get the requested URI

// Try to include global.inc.php if available$requestUri = $_SERVER['REQUEST_URI'] ?? '';

if (file_exists(__DIR__.'/main/inc/global.inc.php')) {$requestPath = parse_url($requestUri, PHP_URL_PATH);

    try {

        require_once __DIR__.'/main/inc/global.inc.php';// Determine the type of content that was being accessed

    } catch (Exception $e) {$errorType = 'general';

        error_log("Could not load global.inc.php: " . $e->getMessage());$errorData = [];

    }

}if (strpos($requestPath, '/course') !== false || strpos($requestPath, '/courses') !== false) {

    $errorType = 'course';

// Get the requested URI and analyze the context    $errorData = [

$requestUri = $_SERVER['REQUEST_URI'] ?? '';        'title' => 'Kursus Tidak Ditemukan',

$requestPath = parse_url($requestUri, PHP_URL_PATH);        'icon' => 'fa-graduation-cap',

$technicalMessage = "404 Not Found: " . $requestUri;        'message' => 'Maaf, kursus yang Anda cari tidak tersedia atau mungkin sudah dipindahkan.',

        'suggestions' => [

// Determine specific 404 context for better user messaging            'Periksa kembali alamat URL yang Anda masukkan',

$errorType = 'file_not_found'; // default            'Kembali ke portal dan cari kursus melalui menu navigasi',

            'Hubungi instruktur jika Anda yakin kursus seharusnya tersedia'

if (strpos($requestPath, '/course') !== false || strpos($requestPath, '/courses') !== false) {        ],

    $technicalMessage .= " (Course context)";        'actions' => [

} elseif (strpos($requestPath, '/exercise') !== false || strpos($requestPath, '/quiz') !== false) {            ['url' => '/user_portal.php', 'text' => 'Portal Saya', 'class' => 'btn-primary'],

    $technicalMessage .= " (Exercise context)";            ['url' => '/main/auth/courses.php', 'text' => 'Lihat Semua Kursus', 'class' => 'btn-default']

} elseif (strpos($requestPath, '/document') !== false) {        ]

    $technicalMessage .= " (Document context)";    ];

} elseif (strpos($requestPath, '/user') !== false) {} elseif (strpos($requestPath, '/exercise') !== false || strpos($requestPath, '/quiz') !== false) {

    $technicalMessage .= " (User context)";    $errorType = 'exercise';

} elseif (strpos($requestPath, '/admin') !== false) {    $errorData = [

    $technicalMessage .= " (Admin context)";        'title' => 'Latihan Tidak Ditemukan',

}        'icon' => 'fa-question-circle',

        'message' => 'Latihan atau quiz yang Anda akses tidak ditemukan atau sudah tidak tersedia.',

// Log the 404 for analysis        'suggestions' => [

error_log("404 Error: " . $requestUri . " from " . ($_SERVER['HTTP_REFERER'] ?? 'direct'));            'Pastikan Anda mengakses latihan dari dalam kursus yang tepat',

            'Periksa apakah latihan masih dalam periode yang ditentukan',

// Render the error page using the new system            'Hubungi instruktur untuk memastikan ketersediaan latihan'

SmartEduErrorHandler::renderErrorPage($errorType, $technicalMessage, 404);        ],

?>        'actions' => [
            ['url' => 'javascript:history.back()', 'text' => 'Kembali', 'class' => 'btn-primary'],
            ['url' => '/user_portal.php', 'text' => 'Portal Saya', 'class' => 'btn-default']
        ]
    ];
} elseif (strpos($requestPath, '/document') !== false) {
    $errorType = 'document';
    $errorData = [
        'title' => 'Dokumen Tidak Ditemukan',
        'icon' => 'fa-file-o',
        'message' => 'Dokumen yang Anda cari tidak ditemukan atau mungkin sudah dihapus.',
        'suggestions' => [
            'Periksa kembali link atau alamat dokumen',
            'Pastikan Anda memiliki akses ke dokumen tersebut',
            'Hubungi instruktur jika dokumen seharusnya tersedia'
        ],
        'actions' => [
            ['url' => 'javascript:history.back()', 'text' => 'Kembali', 'class' => 'btn-primary']
        ]
    ];
} else {
    $errorType = 'general';
    $errorData = [
        'title' => 'Halaman Tidak Ditemukan',
        'icon' => 'fa-search',
        'message' => 'Maaf, halaman yang Anda cari tidak dapat ditemukan. Mungkin halaman telah dipindahkan atau tidak lagi tersedia.',
        'suggestions' => [
            'Periksa kembali alamat URL yang Anda masukkan',
            'Gunakan menu navigasi untuk menemukan halaman yang Anda butuhkan',
            'Kembali ke halaman utama dan mulai dari sana'
        ],
        'actions' => [
            ['url' => '/', 'text' => 'Beranda', 'class' => 'btn-primary'],
            ['url' => '/user_portal.php', 'text' => 'Portal Saya', 'class' => 'btn-default'],
            ['url' => 'javascript:history.back()', 'text' => 'Kembali', 'class' => 'btn-default']
        ]
    ];
}

// Set HTTP 404 status
http_response_code(404);

// Create the HTML content
$htmlContent = '
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, shrink-to-fit=no">
    <title>404 - ' . $errorData['title'] . '</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .error-404-container {
            max-width: 600px;
            width: 100%;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 50px 40px;
            text-align: center;
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.2);
            backdrop-filter: blur(10px);
        }
        
        .error-404-number {
            font-size: 120px;
            font-weight: 900;
            color: #667eea;
            text-shadow: 0 5px 10px rgba(102, 126, 234, 0.3);
            margin-bottom: 20px;
            animation: bounce 2s infinite;
        }
        
        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% {
                transform: translateY(0);
            }
            40% {
                transform: translateY(-20px);
            }
            60% {
                transform: translateY(-10px);
            }
        }
        
        .error-404-icon {
            font-size: 60px;
            color: #764ba2;
            margin-bottom: 20px;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }
        
        .error-404-title {
            font-size: 32px;
            font-weight: 700;
            color: #333;
            margin-bottom: 20px;
        }
        
        .error-404-message {
            font-size: 16px;
            color: #666;
            line-height: 1.6;
            margin-bottom: 30px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
            border-left: 4px solid #667eea;
        }
        
        .error-404-suggestions {
            text-align: left;
            margin-bottom: 30px;
            background: #fff;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .error-404-suggestions h4 {
            font-size: 18px;
            color: #333;
            margin-bottom: 15px;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .error-404-suggestions h4 i {
            margin-right: 10px;
            color: #ffd700;
        }
        
        .error-404-suggestions ul {
            list-style: none;
            padding: 0;
        }
        
        .error-404-suggestions li {
            padding: 10px 0;
            color: #555;
            display: flex;
            align-items: flex-start;
        }
        
        .error-404-suggestions li i {
            margin-right: 12px;
            margin-top: 2px;
            color: #667eea;
            width: 16px;
        }
        
        .error-404-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 15px;
        }
        
        .error-404-actions .btn {
            display: inline-flex;
            align-items: center;
            padding: 15px 25px;
            border: none;
            border-radius: 50px;
            font-size: 16px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            cursor: pointer;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }
        
        .error-404-actions .btn-primary {
            background: linear-gradient(45deg, #667eea, #764ba2);
            color: white;
        }
        
        .error-404-actions .btn-primary:hover {
            background: linear-gradient(45deg, #764ba2, #667eea);
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
        }
        
        .error-404-actions .btn-default {
            background: white;
            color: #667eea;
            border: 2px solid #667eea;
        }
        
        .error-404-actions .btn-default:hover {
            background: #667eea;
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
        }
        
        .error-404-actions .btn i {
            margin-right: 8px;
        }
        
        /* Mobile-first responsive design */
        @media (max-width: 480px) {
            body {
                padding: 10px;
                min-height: 100vh;
            }
            
            .error-404-container {
                padding: 25px 15px;
                margin: 0;
                border-radius: 15px;
                max-width: 100%;
                width: calc(100% - 20px);
                box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2);
            }
            
            .error-404-number {
                font-size: 60px;
                margin-bottom: 15px;
                line-height: 1;
            }
            
            .error-404-icon {
                font-size: 35px;
                margin-bottom: 15px;
            }
            
            .error-404-title {
                font-size: 20px;
                margin-bottom: 15px;
                line-height: 1.3;
            }
            
            .error-404-message {
                font-size: 14px;
                padding: 15px;
                margin-bottom: 20px;
                line-height: 1.5;
            }
            
            .error-404-suggestions {
                padding: 15px;
                margin-bottom: 20px;
            }
            
            .error-404-suggestions h4 {
                font-size: 16px;
                margin-bottom: 12px;
            }
            
            .error-404-suggestions h4 i {
                margin-right: 8px;
                font-size: 18px;
            }
            
            .error-404-suggestions li {
                padding: 8px 0;
                font-size: 13px;
                line-height: 1.4;
            }
            
            .error-404-suggestions li i {
                margin-right: 10px;
                width: 12px;
                font-size: 12px;
            }
            
            .error-404-actions {
                flex-direction: column;
                gap: 10px;
                margin-top: 20px;
            }
            
            .error-404-actions .btn {
                width: 100%;
                justify-content: center;
                padding: 12px 20px;
                font-size: 14px;
                font-weight: 600;
                border-radius: 25px;
                min-height: 48px; /* Touch-friendly */
            }
            
            .error-404-actions .btn i {
                margin-right: 6px;
                font-size: 16px;
            }
        }
        
        /* Tablet responsive */
        @media (min-width: 481px) and (max-width: 768px) {
            .error-404-container {
                padding: 35px 25px;
                margin: 15px;
                max-width: calc(100% - 30px);
            }
            
            .error-404-number {
                font-size: 90px;
            }
            
            .error-404-icon {
                font-size: 50px;
            }
            
            .error-404-title {
                font-size: 28px;
            }
            
            .error-404-message {
                font-size: 15px;
                padding: 20px;
            }
            
            .error-404-suggestions {
                padding: 20px;
            }
            
            .error-404-actions {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .error-404-actions .btn {
                min-width: 140px;
                padding: 14px 22px;
                font-size: 15px;
            }
        }
        
        /* Large mobile landscape */
        @media (max-width: 768px) and (orientation: landscape) {
            .error-404-container {
                padding: 20px 25px;
                margin: 10px;
            }
            
            .error-404-number {
                font-size: 70px;
                margin-bottom: 10px;
            }
            
            .error-404-icon {
                font-size: 40px;
                margin-bottom: 10px;
            }
            
            .error-404-title {
                font-size: 24px;
                margin-bottom: 12px;
            }
            
            .error-404-message {
                font-size: 14px;
                padding: 15px;
                margin-bottom: 15px;
            }
            
            .error-404-suggestions {
                padding: 15px;
                margin-bottom: 15px;
            }
            
            .error-404-actions .btn {
                padding: 10px 18px;
                font-size: 13px;
            }
        }
        
        /* Additional animations */
        .error-404-container {
            animation: fadeInUp 0.8s ease-out;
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
        
        .error-404-suggestions li {
            animation: slideInLeft 0.6s ease-out forwards;
            opacity: 0;
        }
        
        @keyframes slideInLeft {
            0% {
                opacity: 0;
                transform: translateX(-30px);
            }
            100% {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        .error-404-suggestions li:nth-child(1) { animation-delay: 0.1s; }
        .error-404-suggestions li:nth-child(2) { animation-delay: 0.2s; }
        .error-404-suggestions li:nth-child(3) { animation-delay: 0.3s; }
        .error-404-suggestions li:nth-child(4) { animation-delay: 0.4s; }
    </style>
</head>
<body>
    <div class="error-404-container">
        <div class="error-404-number">404</div>
        <div class="error-404-icon">
            <i class="fa ' . $errorData['icon'] . '"></i>
        </div>
        <h1 class="error-404-title">' . $errorData['title'] . '</h1>
        <div class="error-404-message">
            ' . $errorData['message'] . '
        </div>
        
        <div class="error-404-suggestions">
            <h4><i class="fa fa-lightbulb-o"></i> Yang dapat Anda lakukan:</h4>
            <ul>';

foreach ($errorData['suggestions'] as $suggestion) {
    $htmlContent .= '<li><i class="fa fa-check-circle"></i>' . $suggestion . '</li>';
}

$htmlContent .= '
            </ul>
        </div>
        
        <div class="error-404-actions">';

foreach ($errorData['actions'] as $action) {
    $htmlContent .= '<a href="' . $action['url'] . '" class="btn ' . $action['class'] . '">';
    
    // Add appropriate icon based on action text
    if (strpos($action['text'], 'Kembali') !== false) {
        $htmlContent .= '<i class="fa fa-arrow-left"></i>';
    } elseif (strpos($action['text'], 'Beranda') !== false) {
        $htmlContent .= '<i class="fa fa-home"></i>';
    } elseif (strpos($action['text'], 'Portal') !== false) {
        $htmlContent .= '<i class="fa fa-user"></i>';
    } elseif (strpos($action['text'], 'Kursus') !== false) {
        $htmlContent .= '<i class="fa fa-graduation-cap"></i>';
    } else {
        $htmlContent .= '<i class="fa fa-external-link"></i>';
    }
    
    $htmlContent .= $action['text'] . '</a>';
}

$htmlContent .= '
        </div>
    </div>
    
    <script>
        // Add some interactive elements
        document.addEventListener("DOMContentLoaded", function() {
            // Add click sound effect (optional)
            const buttons = document.querySelectorAll(".btn");
            buttons.forEach(button => {
                button.addEventListener("mouseenter", function() {
                    this.style.transform = "translateY(-3px) scale(1.02)";
                });
                button.addEventListener("mouseleave", function() {
                    this.style.transform = "translateY(0) scale(1)";
                });
            });
            
            // Auto-redirect countdown for specific cases (optional)
            if (window.location.search.includes("auto=true")) {
                let countdown = 10;
                const countdownElement = document.createElement("div");
                countdownElement.style.cssText = `
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    background: rgba(0,0,0,0.8);
                    color: white;
                    padding: 10px 15px;
                    border-radius: 25px;
                    font-size: 14px;
                `;
                document.body.appendChild(countdownElement);
                
                const timer = setInterval(() => {
                    countdownElement.textContent = `Redirect dalam ${countdown} detik...`;
                    countdown--;
                    
                    if (countdown < 0) {
                        clearInterval(timer);
                        window.location.href = "/";
                    }
                }, 1000);
            }
        });
    </script>
</body>
</html>';

// Output the content
echo $htmlContent;
exit;
?>