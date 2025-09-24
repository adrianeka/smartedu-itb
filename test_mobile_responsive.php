<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, shrink-to-fit=no">
    <title>Test Mobile Responsiveness - Chamilo LMS Error Pages</title>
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
            padding: 20px;
            color: white;
        }
        
        .test-container {
            max-width: 800px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 30px;
            backdrop-filter: blur(10px);
        }
        
        .test-title {
            text-align: center;
            font-size: 28px;
            margin-bottom: 30px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }
        
        .device-info {
            background: rgba(255, 255, 255, 0.1);
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 30px;
        }
        
        .device-info h3 {
            font-size: 20px;
            margin-bottom: 15px;
            color: #ffd700;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .info-item {
            background: rgba(255, 255, 255, 0.1);
            padding: 12px;
            border-radius: 8px;
            font-size: 14px;
        }
        
        .info-label {
            font-weight: 600;
            color: #ffd700;
        }
        
        .test-links {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }
        
        .test-link {
            display: flex;
            align-items: center;
            padding: 20px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            text-decoration: none;
            color: white;
            transition: all 0.3s ease;
            border: 2px solid rgba(255, 255, 255, 0.2);
        }
        
        .test-link:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        }
        
        .test-link i {
            font-size: 24px;
            margin-right: 15px;
            color: #ffd700;
        }
        
        .test-link-content h4 {
            font-size: 16px;
            margin-bottom: 5px;
        }
        
        .test-link-content p {
            font-size: 13px;
            opacity: 0.8;
            line-height: 1.4;
        }
        
        .test-instructions {
            background: rgba(255, 255, 255, 0.1);
            padding: 20px;
            border-radius: 15px;
            margin-top: 30px;
            border-left: 5px solid #ffd700;
        }
        
        .test-instructions h3 {
            color: #ffd700;
            margin-bottom: 15px;
        }
        
        .test-instructions ul {
            list-style: none;
            padding: 0;
        }
        
        .test-instructions li {
            padding: 8px 0;
            display: flex;
            align-items: flex-start;
        }
        
        .test-instructions li i {
            margin-right: 10px;
            margin-top: 2px;
            color: #ffd700;
            width: 16px;
        }
        
        /* Mobile responsive */
        @media (max-width: 480px) {
            body {
                padding: 10px;
            }
            
            .test-container {
                padding: 20px;
                border-radius: 15px;
            }
            
            .test-title {
                font-size: 22px;
                margin-bottom: 20px;
            }
            
            .device-info {
                padding: 15px;
            }
            
            .device-info h3 {
                font-size: 18px;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
                gap: 10px;
            }
            
            .info-item {
                font-size: 13px;
                padding: 10px;
            }
            
            .test-links {
                grid-template-columns: 1fr;
                gap: 15px;
                margin-top: 20px;
            }
            
            .test-link {
                padding: 15px;
            }
            
            .test-link i {
                font-size: 20px;
                margin-right: 12px;
            }
            
            .test-link-content h4 {
                font-size: 14px;
            }
            
            .test-link-content p {
                font-size: 12px;
            }
            
            .test-instructions {
                padding: 15px;
                margin-top: 20px;
            }
            
            .test-instructions h3 {
                font-size: 16px;
            }
            
            .test-instructions li {
                font-size: 13px;
            }
        }
        
        @media (max-width: 320px) {
            .test-container {
                padding: 15px;
            }
            
            .test-title {
                font-size: 20px;
            }
            
            .test-link {
                padding: 12px;
            }
            
            .test-instructions {
                padding: 12px;
            }
        }
    </style>
</head>
<body>
    <div class="test-container">
        <h1 class="test-title">
            <i class="fa fa-mobile"></i>
            Test Mobile Responsiveness
        </h1>
        
        <div class="device-info">
            <h3><i class="fa fa-info-circle"></i> Informasi Device</h3>
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Screen Resolution:</div>
                    <div id="screen-resolution">Loading...</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Window Size:</div>
                    <div id="window-size">Loading...</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Device Pixel Ratio:</div>
                    <div id="pixel-ratio">Loading...</div>
                </div>
                <div class="info-item">
                    <div class="info-label">User Agent:</div>
                    <div id="user-agent">Loading...</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Touch Support:</div>
                    <div id="touch-support">Loading...</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Orientation:</div>
                    <div id="orientation">Loading...</div>
                </div>
            </div>
        </div>
        
        <div class="test-instructions">
            <h3><i class="fa fa-lightbulb-o"></i> Instruksi Testing</h3>
            <ul>
                <li><i class="fa fa-check"></i> Klik setiap link error page di bawah ini</li>
                <li><i class="fa fa-check"></i> Pastikan tidak ada horizontal scroll</li>
                <li><i class="fa fa-check"></i> Pastikan tidak ada zoom in/out otomatis</li>
                <li><i class="fa fa-check"></i> Test di berbagai orientasi (landscape/portrait)</li>
                <li><i class="fa fa-check"></i> Pastikan tombol mudah di tap (min 44px height)</li>
                <li><i class="fa fa-check"></i> Text harus mudah dibaca tanpa zoom</li>
            </ul>
        </div>
        
        <div class="test-links">
            <a href="/error_404.php" class="test-link" target="_blank">
                <i class="fa fa-search"></i>
                <div class="test-link-content">
                    <h4>404 Not Found</h4>
                    <p>Test responsive design untuk halaman 404 dengan context-aware messages</p>
                </div>
            </a>
            
            <a href="/error_general.php" class="test-link" target="_blank">
                <i class="fa fa-exclamation-triangle"></i>
                <div class="test-link-content">
                    <h4>General Server Error</h4>
                    <p>Test responsive design untuk 500, 403, dan error umum lainnya</p>
                </div>
            </a>
            
            <a href="/database_error_handler.php?test=connection" class="test-link" target="_blank">
                <i class="fa fa-database"></i>
                <div class="test-link-content">
                    <h4>Database Connection Error</h4>
                    <p>Test responsive design untuk error koneksi database</p>
                </div>
            </a>
            
            <a href="/database_error_handler.php?test=query" class="test-link" target="_blank">
                <i class="fa fa-bug"></i>
                <div class="test-link-content">
                    <h4>Database Query Error</h4>
                    <p>Test responsive design untuk query error dengan suggestions</p>
                </div>
            </a>
            
            <a href="/database_error_handler.php?test=timeout" class="test-link" target="_blank">
                <i class="fa fa-clock-o"></i>
                <div class="test-link-content">
                    <h4>Database Timeout</h4>
                    <p>Test responsive design untuk database timeout dengan auto-retry</p>
                </div>
            </a>
            
            <a href="/ping.php" class="test-link" target="_blank">
                <i class="fa fa-heartbeat"></i>
                <div class="test-link-content">
                    <h4>Server Status Check</h4>
                    <p>Test JSON response dan connection testing functionality</p>
                </div>
            </a>
        </div>
    </div>
    
    <script>
        function updateDeviceInfo() {
            // Screen resolution
            document.getElementById('screen-resolution').textContent = 
                screen.width + ' x ' + screen.height + ' px';
            
            // Window size
            document.getElementById('window-size').textContent = 
                window.innerWidth + ' x ' + window.innerHeight + ' px';
            
            // Device pixel ratio
            document.getElementById('pixel-ratio').textContent = 
                window.devicePixelRatio || 1;
            
            // User agent (shortened)
            const ua = navigator.userAgent;
            let shortUA = ua;
            if (ua.length > 50) {
                shortUA = ua.substring(0, 50) + '...';
            }
            document.getElementById('user-agent').textContent = shortUA;
            
            // Touch support
            const hasTouch = 'ontouchstart' in window || navigator.maxTouchPoints > 0;
            document.getElementById('touch-support').textContent = hasTouch ? 'Yes' : 'No';
            
            // Orientation
            const orientation = screen.orientation ? screen.orientation.type : 
                (window.innerWidth > window.innerHeight ? 'landscape' : 'portrait');
            document.getElementById('orientation').textContent = orientation;
        }
        
        // Update info on load and resize
        updateDeviceInfo();
        window.addEventListener('resize', updateDeviceInfo);
        window.addEventListener('orientationchange', function() {
            setTimeout(updateDeviceInfo, 100);
        });
        
        // Add click feedback for touch devices
        document.querySelectorAll('.test-link').forEach(link => {
            link.addEventListener('touchstart', function() {
                this.style.background = 'rgba(255, 255, 255, 0.3)';
            });
            
            link.addEventListener('touchend', function() {
                setTimeout(() => {
                    this.style.background = 'rgba(255, 255, 255, 0.1)';
                }, 150);
            });
        });
        
        // Prevent zoom on double tap
        let lastTouchEnd = 0;
        document.addEventListener('touchend', function (event) {
            const now = (new Date()).getTime();
            if (now - lastTouchEnd <= 300) {
                event.preventDefault();
            }
            lastTouchEnd = now;
        }, false);
        
        // Log viewport meta tag
        const viewport = document.querySelector('meta[name="viewport"]');
        console.log('Viewport meta:', viewport ? viewport.getAttribute('content') : 'Not found');
        
        // Log CSS media queries
        console.log('Mobile CSS activated:', window.innerWidth <= 480);
        console.log('Tablet CSS activated:', window.innerWidth > 480 && window.innerWidth <= 768);
    </script>
</body>
</html>