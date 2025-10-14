<?php
/**
 * Error Testing Monitor & Logger
 * Script untuk monitoring error yang terjadi selama testing
 */

// Set error log file
$error_log_file = __DIR__ . '/app/logs/error_testing.log';
$test_log_file = __DIR__ . '/app/logs/test_results.log';

// Buat direktori logs jika belum ada
if (!file_exists(dirname($error_log_file))) {
    mkdir(dirname($error_log_file), 0755, true);
}

/**
 * Log test hasil
 */
function log_test_result($test_type, $expected_result, $actual_result, $status) {
    global $test_log_file;
    
    $timestamp = date('Y-m-d H:i:s');
    $log_entry = sprintf(
        "[%s] TEST: %s | EXPECTED: %s | ACTUAL: %s | STATUS: %s\n",
        $timestamp,
        $test_type,
        $expected_result,
        $actual_result,
        $status
    );
    
    file_put_contents($test_log_file, $log_entry, FILE_APPEND | LOCK_EX);
}

/**
 * Check error logs
 */
function get_recent_errors($hours = 1) {
    $log_files = [
        'Apache Error Log' => 'C:/wamp64/logs/apache_error.log',
        'PHP Error Log' => 'C:/wamp64/logs/php_error.log',
        'SmartEdu Error Log' => __DIR__ . '/app/logs/error.log',
        'Test Error Log' => __DIR__ . '/app/logs/error_testing.log'
    ];
    
    $recent_errors = [];
    $since_time = time() - ($hours * 3600);
    
    foreach ($log_files as $name => $file) {
        if (file_exists($file)) {
            $lines = file($file, FILE_IGNORE_NEW_LINES);
            $recent_lines = array_filter($lines, function($line) use ($since_time) {
                // Simple time check - bisa diperbaiki untuk parsing yang lebih akurat
                return strpos($line, date('Y-m-d H:', $since_time)) !== false ||
                       strpos($line, date('Y-m-d H:', time())) !== false;
            });
            
            if (!empty($recent_lines)) {
                $recent_errors[$name] = array_slice($recent_lines, -10); // Last 10 entries
            }
        }
    }
    
    return $recent_errors;
}

/**
 * Test URL dan return hasil
 */
function test_url($url, $expected_status = 200) {
    $start_time = microtime(true);
    
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => 10,
            'ignore_errors' => true,
            'header' => 'User-Agent: SmartEdu-ErrorTester/1.0'
        ]
    ]);
    
    $response = @file_get_contents($url, false, $context);
    $end_time = microtime(true);
    
    $status_line = $http_response_header[0] ?? 'No Response';
    preg_match('/HTTP\/\d\.\d\s+(\d+)/', $status_line, $matches);
    $status_code = $matches[1] ?? 0;
    
    return [
        'url' => $url,
        'status_code' => (int)$status_code,
        'expected_status' => $expected_status,
        'response_time' => round(($end_time - $start_time) * 1000, 2),
        'success' => ($status_code == $expected_status),
        'response_size' => strlen($response ?? ''),
        'has_error_layout' => (strpos($response ?? '', 'SmartEdu Error') !== false),
        'has_dual_message' => (strpos($response ?? '', 'developer-info') !== false)
    ];
}

// Handle AJAX requests
if (isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    switch ($_GET['action']) {
        case 'test_url':
            $url = $_GET['url'] ?? '';
            $expected = $_GET['expected'] ?? 200;
            $result = test_url($url, $expected);
            echo json_encode($result);
            exit;
            
        case 'get_errors':
            $hours = $_GET['hours'] ?? 1;
            $errors = get_recent_errors($hours);
            echo json_encode($errors);
            exit;
            
        case 'clear_logs':
            $test_log_file = __DIR__ . '/app/logs/test_results.log';
            if (file_exists($test_log_file)) {
                file_put_contents($test_log_file, '');
            }
            echo json_encode(['status' => 'cleared']);
            exit;
    }
}

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>SmartEdu Error Testing Monitor</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; margin: 0; padding: 20px; background: #f8f9fa; }
        .container { max-width: 1200px; margin: 0 auto; }
        .header { background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .panel { background: #fff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .panel-header { background: #007bff; color: white; padding: 15px 20px; border-radius: 8px 8px 0 0; }
        .panel-body { padding: 20px; }
        .test-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 15px; }
        .test-card { border: 1px solid #ddd; border-radius: 6px; padding: 15px; }
        .test-card.success { border-color: #28a745; background: #f8fff9; }
        .test-card.error { border-color: #dc3545; background: #fff8f8; }
        .test-card.warning { border-color: #ffc107; background: #fffdf5; }
        .btn { padding: 8px 16px; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; display: inline-block; }
        .btn-primary { background: #007bff; color: white; }
        .btn-success { background: #28a745; color: white; }
        .btn-danger { background: #dc3545; color: white; }
        .btn-warning { background: #ffc107; color: black; }
        .btn:hover { opacity: 0.9; }
        .status-indicator { display: inline-block; width: 12px; height: 12px; border-radius: 50%; margin-right: 8px; }
        .status-success { background: #28a745; }
        .status-error { background: #dc3545; }
        .status-warning { background: #ffc107; }
        .log-entry { font-family: monospace; font-size: 12px; background: #f8f9fa; padding: 8px; margin: 4px 0; border-radius: 4px; border-left: 3px solid #007bff; }
        .error-log { border-left-color: #dc3545; }
        .loading { opacity: 0.6; pointer-events: none; }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin-bottom: 20px; }
        .stat-card { text-align: center; padding: 15px; background: #f8f9fa; border-radius: 6px; }
        .stat-number { font-size: 24px; font-weight: bold; color: #007bff; }
        .stat-label { font-size: 12px; color: #6c757d; text-transform: uppercase; }
    </style>
</head>
<body>
    <div class="container">
        
        <!-- Header -->
        <div class="header">
            <h1>🔍 SmartEdu Error Testing Monitor</h1>
            <p>Real-time monitoring dan testing error handling SmartEdu dalam konteks natural usage.</p>
            
            <div class="stats" id="stats">
                <div class="stat-card">
                    <div class="stat-number" id="total-tests">0</div>
                    <div class="stat-label">Total Tests</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" id="success-tests">0</div>
                    <div class="stat-label">Success</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" id="failed-tests">0</div>
                    <div class="stat-label">Failed</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" id="avg-response">0ms</div>
                    <div class="stat-label">Avg Response</div>
                </div>
            </div>
            
            <div style="margin-top: 15px;">
                <button onclick="runAllTests()" class="btn btn-primary">🚀 Run All Tests</button>
                <button onclick="clearResults()" class="btn btn-warning">🧹 Clear Results</button>
                <button onclick="refreshLogs()" class="btn btn-success">📄 Refresh Logs</button>
                <a href="ui_error_testing.php" class="btn btn-primary">🎭 UI Testing Page</a>
            </div>
        </div>

        <!-- Test Results -->
        <div class="panel">
            <div class="panel-header">
                <h3>🧪 Automatic Test Results</h3>
            </div>
            <div class="panel-body">
                <div class="test-grid" id="test-results">
                    <div class="test-card">
                        <div class="stat-label">Loading tests...</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Error Logs -->
        <div class="panel">
            <div class="panel-header">
                <h3>📋 Recent Error Logs</h3>
            </div>
            <div class="panel-body">
                <div id="error-logs">
                    <div class="stat-label">Loading logs...</div>
                </div>
            </div>
        </div>

    </div>

    <script>
        let testResults = [];
        
        // Define test cases
        const testCases = [
            // Normal pages (should return 200)
            { url: 'http://localhost/', expected: 200, name: 'Homepage' },
            { url: 'http://localhost/index.php', expected: 200, name: 'Login Page' },
            { url: 'http://localhost/user_portal.php', expected: 200, name: 'User Portal' },
            
            // 404 errors
            { url: 'http://localhost/nonexistent_page.php', expected: 404, name: '404 - Missing Page' },
            { url: 'http://localhost/main/course_home/course_home.php?cidReq=INVALID_COURSE', expected: 404, name: '404 - Invalid Course' },
            { url: 'http://localhost/courses/NONEXISTENT/index.php', expected: 404, name: '404 - Missing Course Directory' },
            
            // 500 errors
            { url: 'http://localhost/test_500.php', expected: 500, name: '500 - Server Error' },
            
            // Test our error handlers directly
            { url: 'http://localhost/error_general.php?error_type=500', expected: 500, name: 'Error Handler - 500' },
            { url: 'http://localhost/error_404.php', expected: 404, name: 'Error Handler - 404' }
        ];
        
        async function testUrl(testCase) {
            try {
                const response = await fetch(`?action=test_url&url=${encodeURIComponent(testCase.url)}&expected=${testCase.expected}`);
                const result = await response.json();
                result.name = testCase.name;
                return result;
            } catch (error) {
                return {
                    name: testCase.name,
                    url: testCase.url,
                    success: false,
                    error: error.message
                };
            }
        }
        
        async function runAllTests() {
            const button = event.target;
            button.textContent = '⏳ Running Tests...';
            button.disabled = true;
            
            testResults = [];
            
            for (let testCase of testCases) {
                const result = await testUrl(testCase);
                testResults.push(result);
                updateTestResults();
                updateStats();
            }
            
            button.textContent = '🚀 Run All Tests';
            button.disabled = false;
        }
        
        function updateTestResults() {
            const container = document.getElementById('test-results');
            container.innerHTML = '';
            
            testResults.forEach(result => {
                const card = document.createElement('div');
                card.className = `test-card ${result.success ? 'success' : 'error'}`;
                
                const status = result.success ? 'success' : 'error';
                card.innerHTML = `
                    <div style="display: flex; align-items: center; margin-bottom: 8px;">
                        <span class="status-indicator status-${status}"></span>
                        <strong>${result.name}</strong>
                    </div>
                    <div style="font-size: 12px; color: #6c757d; margin-bottom: 8px;">
                        ${result.url}
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 12px;">
                        <span>Status: ${result.status_code}</span>
                        <span>Time: ${result.response_time}ms</span>
                    </div>
                    ${result.has_error_layout ? '<div style="font-size: 11px; color: #28a745;">✓ Error layout detected</div>' : ''}
                    ${result.has_dual_message ? '<div style="font-size: 11px; color: #28a745;">✓ Dual message system</div>' : ''}
                `;
                
                container.appendChild(card);
            });
        }
        
        function updateStats() {
            const total = testResults.length;
            const success = testResults.filter(r => r.success).length;
            const failed = total - success;
            const avgResponse = total > 0 ? Math.round(testResults.reduce((sum, r) => sum + (r.response_time || 0), 0) / total) : 0;
            
            document.getElementById('total-tests').textContent = total;
            document.getElementById('success-tests').textContent = success;
            document.getElementById('failed-tests').textContent = failed;
            document.getElementById('avg-response').textContent = avgResponse + 'ms';
        }
        
        async function refreshLogs() {
            try {
                const response = await fetch('?action=get_errors&hours=1');
                const logs = await response.json();
                
                const container = document.getElementById('error-logs');
                container.innerHTML = '';
                
                if (Object.keys(logs).length === 0) {
                    container.innerHTML = '<div class="stat-label">No recent errors found</div>';
                    return;
                }
                
                Object.entries(logs).forEach(([logName, entries]) => {
                    const section = document.createElement('div');
                    section.innerHTML = `<h5>${logName}</h5>`;
                    
                    entries.forEach(entry => {
                        const logDiv = document.createElement('div');
                        logDiv.className = 'log-entry error-log';
                        logDiv.textContent = entry;
                        section.appendChild(logDiv);
                    });
                    
                    container.appendChild(section);
                });
                
            } catch (error) {
                console.error('Error refreshing logs:', error);
            }
        }
        
        function clearResults() {
            testResults = [];
            updateTestResults();
            updateStats();
            
            // Clear server-side logs
            fetch('?action=clear_logs');
        }
        
        // Auto-refresh logs every 30 seconds
        setInterval(refreshLogs, 30000);
        
        // Load initial data
        refreshLogs();
    </script>
</body>
</html>