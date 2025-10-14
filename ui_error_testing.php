<?php
/**
 * Integration Test untuk Error Handling dalam UI Normal Chamilo
 * File ini membuat broken links dan scenarios dalam interface normal
 */

require_once __DIR__ . '/app/config/configuration.php';
require_once __DIR__ . '/main/inc/global.inc.php';

// Check if user is admin (untuk keamanan testing)
$is_admin = api_is_platform_admin();

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>SmartEdu - Testing Area</title>
    <link rel="stylesheet" href="<?php echo api_get_path(WEB_CSS_PATH) . 'bootstrap.min.css'; ?>">
    <link rel="stylesheet" href="<?php echo api_get_path(WEB_CSS_PATH) . 'chamilo.css'; ?>">
</head>
<body>

<?php
// Include header Chamilo normal
$show_learnpath = false;
$show_header = 1;
$show_footer = 1;

// Tampilkan header normal Chamilo
echo Display::page_header('Testing Error Handling');
?>

<div class="container">
    <div class="row">
        <div class="col-md-12">
            
            <div class="panel panel-info">
                <div class="panel-heading">
                    <h3 class="panel-title">🧪 SmartEdu Error Testing - UI Integration</h3>
                </div>
                <div class="panel-body">
                    <p>Halaman ini menguji error handling dalam konteks UI normal SmartEdu. Semua link di bawah akan mengarah ke situasi error yang realistis.</p>
                    
                    <?php if (!$is_admin): ?>
                    <div class="alert alert-warning">
                        <strong>Perhatian:</strong> Untuk testing yang aman, sebaiknya login sebagai administrator terlebih dahulu.
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Course Related Errors -->
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h4>📚 Course & Content Errors</h4>
                </div>
                <div class="panel-body">
                    <div class="row">
                        <div class="col-md-4">
                            <h5>Course Navigation</h5>
                            <ul class="list-unstyled">
                                <li><a href="main/course_home/course_home.php?cidReq=INVALID_COURSE_2024" class="btn btn-link">Course Tidak Ditemukan</a></li>
                                <li><a href="courses/NONEXISTENT/index.php" class="btn btn-link">Direct Course Access</a></li>
                                <li><a href="main/course_info/infocours.php?cidReq=DELETED_COURSE" class="btn btn-link">Course Info Invalid</a></li>
                            </ul>
                        </div>
                        <div class="col-md-4">
                            <h5>Documents & Files</h5>
                            <ul class="list-unstyled">
                                <li><a href="main/document/document.php?cidReq=MATH101&id=999999" class="btn btn-link">Document Missing</a></li>
                                <li><a href="main/document/download.php?doc_url=/missing_file.pdf" class="btn btn-link">File Download Error</a></li>
                                <li><a href="courses/MATH101/document/nonexistent.pdf" class="btn btn-link">Direct File Access</a></li>
                            </ul>
                        </div>
                        <div class="col-md-4">
                            <h5>Exercises & Assignments</h5>
                            <ul class="list-unstyled">
                                <li><a href="main/exercise/exercise.php?exerciseId=999999" class="btn btn-link">Exercise Not Found</a></li>
                                <li><a href="main/work/work.php?cidReq=MATH101&id=999999" class="btn btn-link">Assignment Missing</a></li>
                                <li><a href="main/exercise/exercise_submit.php?exerciseId=888888" class="btn btn-link">Submit to Invalid Exercise</a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- User & Permission Errors -->
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h4>👤 User & Permission Errors</h4>
                </div>
                <div class="panel-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h5>Admin Access (Jika bukan admin)</h5>
                            <ul class="list-unstyled">
                                <li><a href="main/admin/index.php" class="btn btn-link">Admin Dashboard</a></li>
                                <li><a href="main/admin/user_list.php" class="btn btn-link">User Management</a></li>
                                <li><a href="main/admin/course_list.php" class="btn btn-link">Course Management</a></li>
                                <li><a href="main/admin/settings/platform.php" class="btn btn-link">Platform Settings</a></li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <h5>Teacher Features (Jika student)</h5>
                            <ul class="list-unstyled">
                                <li><a href="main/gradebook/gradebook.php" class="btn btn-link">Gradebook Access</a></li>
                                <li><a href="main/course_description/index.php?action=edit" class="btn btn-link">Edit Course Description</a></li>
                                <li><a href="main/tracking/courseLog.php" class="btn btn-link">Course Statistics</a></li>
                                <li><a href="main/user/user.php?action=edit" class="btn btn-link">Edit User Profile</a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Form Errors -->
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h4>📝 Form & Data Errors</h4>
                </div>
                <div class="panel-body">
                    <div class="row">
                        <div class="col-md-12">
                            <h5>Test Forms dengan Data Invalid</h5>
                            
                            <!-- Form Upload dengan File Besar -->
                            <form action="main/document/upload.php" method="post" enctype="multipart/form-data" style="margin-bottom: 15px;">
                                <div class="form-group">
                                    <label>Upload File Besar (untuk test memory error):</label>
                                    <input type="file" name="file" class="form-control">
                                    <small class="text-muted">Coba upload file > 100MB untuk test memory limit</small>
                                </div>
                                <button type="submit" class="btn btn-warning">Test Upload Error</button>
                            </form>

                            <!-- Form dengan Data Invalid -->
                            <form action="main/user/user.php" method="post" style="margin-bottom: 15px;">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="user_id" value="999999"> <!-- ID yang tidak ada -->
                                <div class="form-group">
                                    <label>Update User Yang Tidak Ada:</label>
                                    <input type="text" name="firstname" value="Test User" class="form-control">
                                </div>
                                <button type="submit" class="btn btn-warning">Test User Update Error</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Database Simulation -->
            <div class="panel panel-danger">
                <div class="panel-heading">
                    <h4>💾 Database Error Simulation</h4>
                </div>
                <div class="panel-body">
                    <div class="alert alert-danger">
                        <strong>Perhatian:</strong> Test ini akan mensimulasikan database error. Pastikan Anda memiliki backup!
                    </div>
                    
                    <p>Untuk test database error secara natural:</p>
                    <ol>
                        <li><strong>Stop MySQL Service:</strong> Matikan MySQL di WAMP Control Panel</li>
                        <li><strong>Test Login:</strong> <a href="index.php?logout=1" class="btn btn-sm btn-danger">Logout</a> kemudian coba login lagi</li>
                        <li><strong>Test User Profile:</strong> <a href="main/user/user.php" class="btn btn-sm btn-danger">Akses Profile</a></li>
                        <li><strong>Test Course List:</strong> <a href="user_portal.php" class="btn btn-sm btn-danger">Portal Courses</a></li>
                    </ol>
                    
                    <p><small><em>Jangan lupa nyalakan MySQL kembali setelah testing!</em></small></p>
                </div>
            </div>

            <!-- Real User Scenarios -->
            <div class="panel panel-success">
                <div class="panel-heading">
                    <h4>🎭 Skenario User Natural</h4>
                </div>
                <div class="panel-body">
                    <h5>Skenario yang sering terjadi dalam penggunaan normal:</h5>
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Student Scenarios:</h6>
                            <ul>
                                <li>Akses course yang sudah di-delete teacher</li>
                                <li>Download file yang sudah dipindah/dihapus</li>
                                <li>Submit assignment setelah deadline</li>
                                <li>Akses quiz yang sudah ditutup</li>
                                <li>Bookmark link yang sudah tidak valid</li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <h6>Teacher Scenarios:</h6>
                            <ul>
                                <li>Edit course yang tidak ada permission</li>
                                <li>Upload file ke direktori yang full</li>
                                <li>Import course dengan format invalid</li>
                                <li>Backup course dengan file corruption</li>
                                <li>Akses statistik course yang di-archive</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Testing Checklist -->
            <div class="panel panel-info">
                <div class="panel-heading">
                    <h4>✅ Testing Checklist</h4>
                </div>
                <div class="panel-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h5>Yang Harus Diperiksa:</h5>
                            <ul class="list-unstyled">
                                <li><label><input type="checkbox"> Pesan error dalam bahasa Indonesia</label></li>
                                <li><label><input type="checkbox"> Ada dua jenis pesan (user & developer)</label></li>
                                <li><label><input type="checkbox"> Layout konsisten dengan theme SmartEdu</label></li>
                                <li><label><input type="checkbox"> Tidak ada animasi berlebihan</label></li>
                                <li><label><input type="checkbox"> Responsive di mobile & desktop</label></li>
                                <li><label><input type="checkbox"> HTTP status code yang benar</label></li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <h5>Fungsi yang Harus Bekerja:</h5>
                            <ul class="list-unstyled">
                                <li><label><input type="checkbox"> Toggle developer info berfungsi</label></li>
                                <li><label><input type="checkbox"> Navigation breadcrumb tetap ada</label></li>
                                <li><label><input type="checkbox"> Link "Back to SmartEdu" bekerja</label></li>
                                <li><label><input type="checkbox"> Error logging tercatat</label></li>
                                <li><label><input type="checkbox"> Fallback ketika error handler error</label></li>
                                <li><label><input type="checkbox"> Session handling tetap aman</label></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<?php
// Include footer Chamilo normal
echo Display::page_footer();
?>

</body>
</html>