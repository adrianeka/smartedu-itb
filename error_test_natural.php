<?php
/**
 * Test Simulation untuk Error Handling SmartEdu
 * File ini mensimulasikan berbagai jenis error yang mungkin terjadi secara natural
 */

// Include Chamilo configuration
require_once '../app/config/configuration.php';
require_once '../main/inc/global.inc.php';

// Simulasi berbagai jenis error
$test_type = $_GET['test'] ?? 'menu';

?>
<!DOCTYPE html>
<html>
<head>
    <title>SmartEdu Error Testing - Natural Simulation</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .test-button { display: inline-block; margin: 10px; padding: 12px 20px; background: #3498db; color: white; text-decoration: none; border-radius: 4px; }
        .test-button:hover { background: #2980b9; }
        .warning { background: #ffe6e6; border: 1px solid #ff9999; padding: 15px; margin: 10px 0; border-radius: 4px; }
        .info { background: #e6f3ff; border: 1px solid #99ccff; padding: 15px; margin: 10px 0; border-radius: 4px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🧪 SmartEdu Error Testing - Natural Simulation</h1>
        
        <div class="info">
            <strong>Petunjuk:</strong> Klik tombol di bawah untuk mensimulasikan berbagai jenis error yang mungkin terjadi dalam penggunaan normal SmartEdu.
        </div>

        <?php if ($test_type === 'menu'): ?>
        
        <h2>📋 Pilih Jenis Test Error:</h2>
        
        <h3>🔍 1. Error 404 (Not Found)</h3>
        <a href="?test=course_not_found" class="test-button">Course Tidak Ditemukan</a>
        <a href="?test=document_not_found" class="test-button">Document Tidak Ada</a>
        <a href="?test=exercise_not_found" class="test-button">Exercise Invalid</a>
        
        <h3>💾 2. Database Error</h3>
        <a href="?test=db_connection" class="test-button">Simulasi DB Connection Error</a>
        <a href="?test=db_query" class="test-button">Invalid Query Error</a>
        
        <h3>⚠️ 3. Server Error (500)</h3>
        <a href="?test=fatal_error" class="test-button">PHP Fatal Error</a>
        <a href="?test=memory_error" class="test-button">Memory Limit Exceeded</a>
        <a href="?test=permission_error" class="test-button">Permission Denied</a>
        
        <h3>🔒 4. Access Error (403)</h3>
        <a href="?test=admin_access" class="test-button">Unauthorized Admin Access</a>
        <a href="?test=teacher_only" class="test-button">Teacher-Only Feature</a>
        
        <h3>👤 5. Session Error</h3>
        <a href="?test=session_expired" class="test-button">Session Expired</a>
        <a href="?test=invalid_session" class="test-button">Invalid Session</a>

        <?php elseif ($test_type === 'course_not_found'): ?>
        
        <div class="warning">
            <strong>Test:</strong> Simulasi akses ke course yang tidak ditemukan
        </div>
        
        <?php
        // Redirect ke course yang tidak ada
        $fake_course_id = 'NONEXISTENT_COURSE_' . time();
        header("Location: ../main/course_home/course_home.php?cidReq=" . $fake_course_id);
        exit();
        ?>
        
        <?php elseif ($test_type === 'document_not_found'): ?>
        
        <div class="warning">
            <strong>Test:</strong> Simulasi akses ke document yang tidak ditemukan
        </div>
        
        <?php
        // Redirect ke document yang tidak ada
        header("Location: ../main/document/document.php?cidReq=MATH101&id=999999");
        exit();
        ?>
        
        <?php elseif ($test_type === 'exercise_not_found'): ?>
        
        <div class="warning">
            <strong>Test:</strong> Simulasi akses ke exercise yang tidak valid
        </div>
        
        <?php
        // Redirect ke exercise yang tidak ada
        header("Location: ../main/exercise/exercise.php?cidReq=MATH101&exerciseId=999999");
        exit();
        ?>
        
        <?php elseif ($test_type === 'db_connection'): ?>
        
        <div class="warning">
            <strong>Test:</strong> Simulasi database connection error
        </div>
        
        <?php
        // Simulasi database error dengan connection yang salah
        try {
            $fake_dsn = "mysql:host=nonexistent_host;dbname=fake_db";
            $fake_pdo = new PDO($fake_dsn, 'fake_user', 'fake_pass');
        } catch (Exception $e) {
            // Trigger database error handler
            require_once '../database_error_handler.php';
            display_database_error($e);
            exit();
        }
        ?>
        
        <?php elseif ($test_type === 'db_query'): ?>
        
        <div class="warning">
            <strong>Test:</strong> Simulasi invalid database query
        </div>
        
        <?php
        try {
            // Gunakan connection yang ada tapi query yang salah
            $db = Database::getManager();
            $fake_query = $db->getConnection()->prepare("SELECT * FROM nonexistent_table WHERE invalid_column = ?");
            $fake_query->execute(['test']);
        } catch (Exception $e) {
            require_once '../database_error_handler.php';
            display_database_error($e);
            exit();
        }
        ?>
        
        <?php elseif ($test_type === 'fatal_error'): ?>
        
        <div class="warning">
            <strong>Test:</strong> Simulasi PHP Fatal Error
        </div>
        
        <?php
        // Trigger fatal error dengan memanggil function yang tidak ada
        call_to_undefined_function_that_will_cause_fatal_error();
        ?>
        
        <?php elseif ($test_type === 'memory_error'): ?>
        
        <div class="warning">
            <strong>Test:</strong> Simulasi Memory Limit Exceeded
        </div>
        
        <?php
        // Simulasi memory error (hati-hati, ini benar-benar akan menghabiskan memory)
        ini_set('memory_limit', '1M'); // Set limit sangat rendah
        $big_array = array();
        for ($i = 0; $i < 1000000; $i++) {
            $big_array[] = str_repeat('x', 1000);
        }
        ?>
        
        <?php elseif ($test_type === 'permission_error'): ?>
        
        <div class="warning">
            <strong>Test:</strong> Simulasi Permission Error
        </div>
        
        <?php
        // Coba akses file yang tidak ada permission
        $restricted_file = '/etc/passwd'; // Linux system file
        if (file_exists($restricted_file)) {
            $content = file_get_contents($restricted_file);
        } else {
            // Simulasi permission error
            throw new Exception("Permission denied: Cannot access restricted system file");
        }
        ?>
        
        <?php elseif ($test_type === 'admin_access'): ?>
        
        <div class="warning">
            <strong>Test:</strong> Simulasi Unauthorized Admin Access
        </div>
        
        <?php
        // Simulasi akses admin tanpa permission
        // Reset session untuk simulasi user biasa
        $_SESSION['_user']['status'] = STUDENT;
        $_SESSION['_user']['user_id'] = 999;
        
        // Redirect ke admin area
        header("Location: ../main/admin/index.php");
        exit();
        ?>
        
        <?php elseif ($test_type === 'teacher_only'): ?>
        
        <div class="warning">
            <strong>Test:</strong> Simulasi akses fitur Teacher-Only oleh Student
        </div>
        
        <?php
        // Set session sebagai student
        $_SESSION['_user']['status'] = STUDENT;
        
        // Redirect ke gradebook yang hanya bisa diakses teacher
        header("Location: ../main/gradebook/gradebook.php?cidReq=MATH101");
        exit();
        ?>
        
        <?php elseif ($test_type === 'session_expired'): ?>
        
        <div class="warning">
            <strong>Test:</strong> Simulasi Session Expired
        </div>
        
        <?php
        // Hapus session untuk simulasi expired
        session_destroy();
        
        // Redirect ke halaman yang memerlukan login
        header("Location: ../main/user/user.php");
        exit();
        ?>
        
        <?php elseif ($test_type === 'invalid_session'): ?>
        
        <div class="warning">
            <strong>Test:</strong> Simulasi Invalid Session
        </div>
        
        <?php
        // Corrupt session data
        $_SESSION['_user'] = 'invalid_data';
        $_SESSION['_course'] = array('invalid' => 'data');
        
        // Redirect ke protected area
        header("Location: ../main/user/user.php");
        exit();
        ?>
        
        <?php endif; ?>
        
        <hr style="margin: 30px 0;">
        <p><a href="?test=menu" style="color: #3498db;">← Kembali ke Menu Testing</a></p>
        <p><small>🔗 <a href="../" style="color: #7f8c8d;">Kembali ke SmartEdu</a></small></p>
    </div>
</body>
</html>