<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $errorCode; ?> - <?php echo $userMsg['title']; ?></title>
    <style>
        /* Reset dan base styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            line-height: 1.6;
            color: #2c3e50;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        /* Container utama */
        .error-container {
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            max-width: 600px;
            width: 100%;
            overflow: hidden;
        }
        
        /* Header dengan kode error */
        .error-header {
            background: #f8f9fa;
            padding: 30px;
            text-align: center;
            border-bottom: 3px solid #e9ecef;
        }
        
        .error-code {
            font-size: 48px;
            font-weight: 700;
            color: #dc3545;
            margin-bottom: 10px;
        }
        
        .error-icon {
            font-size: 32px;
            margin-bottom: 15px;
            display: block;
        }
        
        .error-title {
            font-size: 24px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 10px;
        }
        
        /* Konten utama */
        .error-content {
            padding: 30px;
        }
        
        .error-message {
            font-size: 16px;
            color: #6c757d;
            margin-bottom: 25px;
            line-height: 1.6;
        }
        
        /* Suggestions */
        .error-suggestions {
            margin-bottom: 25px;
        }
        
        .suggestions-title {
            font-size: 18px;
            font-weight: 600;
            color: #495057;
            margin-bottom: 15px;
        }
        
        .suggestions-list {
            list-style: none;
            padding: 0;
        }
        
        .suggestions-list li {
            padding: 8px 0;
            padding-left: 25px;
            position: relative;
            color: #6c757d;
        }
        
        .suggestions-list li::before {
            content: "✓";
            position: absolute;
            left: 0;
            color: #28a745;
            font-weight: bold;
        }
        
        /* Action buttons */
        .error-actions {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 120px;
        }
        
        .btn-primary {
            background: #007bff;
            color: white;
        }
        
        .btn-primary:hover {
            background: #0056b3;
            transform: translateY(-1px);
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #545b62;
            transform: translateY(-1px);
        }
        
        /* Developer info section */
        .developer-section {
            border-top: 2px solid #e9ecef;
            background: #f8f9fa;
            padding: 20px 30px;
            margin-top: 20px;
        }
        
        .developer-toggle {
            background: #6c757d;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            margin-bottom: 15px;
        }
        
        .developer-info {
            display: none;
            background: #ffffff;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            padding: 15px;
            margin-top: 10px;
        }
        
        .developer-info.show {
            display: block;
        }
        
        .dev-item {
            margin-bottom: 10px;
            font-size: 13px;
        }
        
        .dev-label {
            font-weight: 600;
            color: #495057;
            display: inline-block;
            width: 100px;
        }
        
        .dev-value {
            color: #6c757d;
            font-family: 'Courier New', monospace;
        }
        
        .error-id {
            background: #fff3cd;
            color: #856404;
            padding: 8px 12px;
            border-radius: 4px;
            font-family: 'Courier New', monospace;
            font-size: 12px;
            margin-bottom: 15px;
            border: 1px solid #ffeaa7;
        }
        
        /* Responsive design */
        @media (max-width: 768px) {
            .error-container {
                margin: 10px;
                border-radius: 8px;
            }
            
            .error-header {
                padding: 20px;
            }
            
            .error-code {
                font-size: 36px;
            }
            
            .error-title {
                font-size: 20px;
            }
            
            .error-content {
                padding: 20px;
            }
            
            .error-actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
            }
            
            .developer-section {
                padding: 15px 20px;
            }
        }
        
        @media (max-width: 480px) {
            body {
                padding: 10px;
            }
            
            .error-header {
                padding: 15px;
            }
            
            .error-content {
                padding: 15px;
            }
            
            .error-message {
                font-size: 14px;
            }
            
            .suggestions-title {
                font-size: 16px;
            }
            
            .suggestions-list li {
                font-size: 14px;
                padding: 6px 0 6px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="error-container">
        <!-- Header Section -->
        <div class="error-header">
            <div class="error-code"><?php echo $errorCode; ?></div>
            <div class="error-icon"><?php echo $userMsg['icon']; ?></div>
            <div class="error-title"><?php echo $userMsg['title']; ?></div>
        </div>
        
        <!-- Content Section -->
        <div class="error-content">
            <div class="error-message">
                <?php echo $userMsg['message']; ?>
            </div>
            
            <!-- Suggestions -->
            <div class="error-suggestions">
                <div class="suggestions-title">Yang dapat Anda lakukan:</div>
                <ul class="suggestions-list">
                    <?php foreach ($userMsg['suggestions'] as $suggestion): ?>
                        <li><?php echo $suggestion; ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            
            <!-- Action Buttons -->
            <div class="error-actions">
                <?php foreach ($userMsg['actions'] as $action): ?>
                    <a href="<?php echo $action['action'] === 'reload' ? 'javascript:location.reload()' : 
                                      ($action['action'] === 'back' ? 'javascript:history.back()' : $action['action']); ?>" 
                       class="btn btn-<?php echo $action['type']; ?>">
                        <?php echo $action['label']; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Developer Section -->
        <?php if ($errorData['showDeveloper']): ?>
        <div class="developer-section">
            <div class="error-id">
                <strong>Error ID:</strong> <?php echo $devMsg['errorId']; ?>
            </div>
            
            <button class="developer-toggle" onclick="toggleDeveloperInfo()">
                Informasi Teknis untuk Developer
            </button>
            
            <div class="developer-info" id="developerInfo">
                <div class="dev-item">
                    <span class="dev-label">Tipe:</span>
                    <span class="dev-value"><?php echo $devMsg['type']; ?></span>
                </div>
                <div class="dev-item">
                    <span class="dev-label">Waktu:</span>
                    <span class="dev-value"><?php echo $devMsg['timestamp']; ?></span>
                </div>
                <div class="dev-item">
                    <span class="dev-label">Server:</span>
                    <span class="dev-value"><?php echo $devMsg['server']; ?></span>
                </div>
                <div class="dev-item">
                    <span class="dev-label">URI:</span>
                    <span class="dev-value"><?php echo $devMsg['uri']; ?></span>
                </div>
                <div class="dev-item">
                    <span class="dev-label">Method:</span>
                    <span class="dev-value"><?php echo $devMsg['method']; ?></span>
                </div>
                <div class="dev-item">
                    <span class="dev-label">IP:</span>
                    <span class="dev-value"><?php echo $devMsg['ip']; ?></span>
                </div>
                <?php if (!empty($devMsg['message'])): ?>
                <div class="dev-item">
                    <span class="dev-label">Pesan:</span>
                    <span class="dev-value"><?php echo htmlspecialchars($devMsg['message']); ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <script>
        function toggleDeveloperInfo() {
            const info = document.getElementById('developerInfo');
            info.classList.toggle('show');
        }
        
        // Auto-hide developer info after 30 seconds if shown
        setTimeout(function() {
            const info = document.getElementById('developerInfo');
            if (info && info.classList.contains('show')) {
                info.classList.remove('show');
            }
        }, 30000);
    </script>
</body>
</html>