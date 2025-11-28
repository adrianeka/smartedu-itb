<?php
/* For licensing terms, see /license.txt */

/**
 * Question Default Scoring Administration
 * 
 * Halaman untuk mengatur default scoring untuk setiap tipe soal
 * 
 * @author System
 */

require_once __DIR__.'/../inc/global.inc.php';
require_once __DIR__.'/QuestionDefaultScoring.php';

// Check admin permissions
api_protect_admin_script();

$current_course_tool = TOOL_QUIZ;

$this_section = SECTION_PLATFORM_ADMIN;

$htmlHeadXtra[] = '
<script>
$(document).ready(function() {
    $("#reset-all-btn").click(function() {
        if (confirm("'.get_lang('AreYouSure').'")) {
            window.location.href = "default_scoring_admin.php?action=reset_all";
        }
        return false;
    });
    
    $(".reset-type-btn").click(function() {
        var questionType = $(this).data("type");
        if (confirm("'.get_lang('AreYouSure').'")) {
            window.location.href = "default_scoring_admin.php?action=reset&type=" + questionType;
        }
        return false;
    });
});
</script>';

$interbreadcrumb[] = ['url' => api_get_path(WEB_CODE_PATH).'admin/', 'name' => get_lang('PlatformAdmin')];
$tool_name = 'Default Question Scoring Configuration';

// Handle form submission and actions
$action = isset($_GET['action']) ? $_GET['action'] : '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $scoring_data = $_POST['scoring'] ?? [];
    
    foreach ($scoring_data as $questionType => $scores) {
        // Validate and save scores
        $cleanScores = [];
        foreach ($scores as $key => $value) {
            if (is_numeric($value)) {
                $cleanScores[$key] = floatval($value);
            }
        }
        
        if (!empty($cleanScores)) {
            QuestionDefaultScoring::setDefaultScoring($questionType, $cleanScores);
        }
    }
    
    $message = Display::return_message('Settings saved successfully!', 'success');
} elseif ($action === 'reset_all') {
    // Reset all to default
    $questionTypes = [
        UNIQUE_ANSWER, MULTIPLE_ANSWER, MULTIPLE_ANSWER_COMBINATION,
        MULTIPLE_ANSWER_TRUE_FALSE, MULTIPLE_ANSWER_COMBINATION_TRUE_FALSE,
        UNIQUE_ANSWER_NO_OPTION, UNIQUE_ANSWER_IMAGE,
        FILL_IN_BLANKS, FILL_IN_BLANKS_COMBINATION,
        MATCHING, MATCHING_COMBINATION, MATCHING_DRAGGABLE, MATCHING_DRAGGABLE_COMBINATION,
        FREE_ANSWER, ORAL_EXPRESSION,
        HOT_SPOT, HOT_SPOT_ORDER, HOT_SPOT_DELINEATION, HOT_SPOT_COMBINATION,
        GLOBAL_MULTIPLE_ANSWER, CALCULATED_ANSWER, DRAGGABLE,
        ANNOTATION, READING_COMPREHENSION, MULTIPLE_ANSWER_TRUE_FALSE_DEGREE_CERTAINTY,
        UPLOAD_ANSWER, MULTIPLE_ANSWER_DROPDOWN, MULTIPLE_ANSWER_DROPDOWN_COMBINATION,
        ANSWER_IN_OFFICE_DOC, MEDIA_QUESTION
    ];
    
    foreach ($questionTypes as $type) {
        QuestionDefaultScoring::resetToDefault($type);
    }
    
    $message = Display::return_message('All settings reset to default!', 'success');
} elseif ($action === 'reset' && isset($_GET['type'])) {
    $type = intval($_GET['type']);
    QuestionDefaultScoring::resetToDefault($type);
    $message = Display::return_message('Settings reset to default for question type!', 'success');
}

// Get current scoring configuration
$allScoring = QuestionDefaultScoring::getAllDefaultScoring();

Display::display_header($tool_name);

echo $message;

?>

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-default">
            <div class="panel-header">
                <h3 class="panel-title">Default Question Scoring Configuration</h3>
            </div>
            <div class="panel-body">
                <p class="help-block">
                    Konfigurasi ini akan mengatur nilai default untuk setiap tipe soal saat membuat soal baru.
                    Ketika radio button "Benar" diklik, nilai akan otomatis terisi sesuai konfigurasi ini.
                </p>
                
                <form method="POST" class="form-horizontal">
                    
                    <?php foreach ($allScoring as $questionType => $scores): ?>
                        <?php 
                        $typeName = QuestionDefaultScoring::getQuestionTypeName($questionType);
                        $supportsMultiple = QuestionDefaultScoring::supportsMultipleScoring($questionType);
                        $supportsOption = QuestionDefaultScoring::supportsOptionScoring($questionType);
                        $supportsSingle = QuestionDefaultScoring::supportsSingleScore($questionType);
                        $supportsCalculated = QuestionDefaultScoring::supportsCalculatedScoring($questionType);
                        $supportsDontKnow = QuestionDefaultScoring::supportsDontKnowScoring($questionType);
                        ?>
                        
                        <div class="panel panel-info">
                            <div class="panel-header">
                                <h4 class="panel-title">
                                    <?php echo $typeName; ?> 
                                    <small>(Type: <?php echo $questionType; ?>)</small>
                                    <button type="button" class="btn btn-xs btn-warning pull-right reset-type-btn" 
                                            data-type="<?php echo $questionType; ?>">
                                        Reset to Default
                                    </button>
                                </h4>
                            </div>
                            <div class="panel-body">
                                
                                <?php if ($supportsMultiple): ?>
                                    <!-- True/False type questions -->
                                    <div class="form-group">
                                        <label class="col-sm-3 control-label">Score untuk Jawaban Benar:</label>
                                        <div class="col-sm-2">
                                            <input type="number" step="0.1" 
                                                   name="scoring[<?php echo $questionType; ?>][correct]" 
                                                   value="<?php echo $scores['correct'] ?? 4; ?>" 
                                                   class="form-control" required>
                                        </div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="col-sm-3 control-label">Score untuk Jawaban Salah:</label>
                                        <div class="col-sm-2">
                                            <input type="number" step="0.1" 
                                                   name="scoring[<?php echo $questionType; ?>][incorrect]" 
                                                   value="<?php echo $scores['incorrect'] ?? -1; ?>" 
                                                   class="form-control" required>
                                        </div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="col-sm-3 control-label">Score untuk Ragu-ragu:</label>
                                        <div class="col-sm-2">
                                            <input type="number" step="0.1" 
                                                   name="scoring[<?php echo $questionType; ?>][doubt]" 
                                                   value="<?php echo $scores['doubt'] ?? 0; ?>" 
                                                   class="form-control" required>
                                        </div>
                                    </div>
                                    
                                <?php elseif ($supportsOption): ?>
                                    <!-- Multiple choice type questions -->
                                    <div class="form-group">
                                        <label class="col-sm-3 control-label">Score untuk Jawaban Benar:</label>
                                        <div class="col-sm-2">
                                            <input type="number" step="0.1" 
                                                   name="scoring[<?php echo $questionType; ?>][correct]" 
                                                   value="<?php echo $scores['correct'] ?? 5; ?>" 
                                                   class="form-control" required>
                                        </div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="col-sm-3 control-label">Score untuk Jawaban Salah:</label>
                                        <div class="col-sm-2">
                                            <input type="number" step="0.1" 
                                                   name="scoring[<?php echo $questionType; ?>][incorrect]" 
                                                   value="<?php echo $scores['incorrect'] ?? -1; ?>" 
                                                   class="form-control" required>
                                        </div>
                                    </div>
                                    
                                    <?php if ($supportsDontKnow): ?>
                                    <div class="form-group">
                                        <label class="col-sm-3 control-label">Score untuk "Don't Know":</label>
                                        <div class="col-sm-2">
                                            <input type="number" step="0.1" 
                                                   name="scoring[<?php echo $questionType; ?>][dont_know]" 
                                                   value="<?php echo $scores['dont_know'] ?? 0; ?>" 
                                                   class="form-control" required>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    
                                <?php elseif ($supportsCalculated): ?>
                                    <!-- Fill in blanks, calculated, etc. -->
                                    <div class="form-group">
                                        <label class="col-sm-3 control-label">Score untuk Jawaban Benar:</label>
                                        <div class="col-sm-2">
                                            <input type="number" step="0.1" 
                                                   name="scoring[<?php echo $questionType; ?>][correct]" 
                                                   value="<?php echo $scores['correct'] ?? 10; ?>" 
                                                   class="form-control" required>
                                        </div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="col-sm-3 control-label">Score untuk Jawaban Salah:</label>
                                        <div class="col-sm-2">
                                            <input type="number" step="0.1" 
                                                   name="scoring[<?php echo $questionType; ?>][incorrect]" 
                                                   value="<?php echo $scores['incorrect'] ?? 0; ?>" 
                                                   class="form-control" required>
                                        </div>
                                    </div>
                                    
                                <?php elseif ($supportsSingle): ?>
                                    <!-- Free answer, oral expression, etc. -->
                                    <div class="form-group">
                                        <label class="col-sm-3 control-label">Default Score:</label>
                                        <div class="col-sm-2">
                                            <input type="number" step="0.1" 
                                                   name="scoring[<?php echo $questionType; ?>][score]" 
                                                   value="<?php echo $scores['score'] ?? 10; ?>" 
                                                   class="form-control" required>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <!-- Other question types - use general scoring -->
                                    <div class="form-group">
                                        <label class="col-sm-3 control-label">Default Score:</label>
                                        <div class="col-sm-2">
                                            <input type="number" step="0.1" 
                                                   name="scoring[<?php echo $questionType; ?>][score]" 
                                                   value="<?php echo $scores['score'] ?? ($scores['correct'] ?? 10); ?>" 
                                                   class="form-control" required>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="help-block">
                                    <small>
                                        <?php if ($supportsMultiple): ?>
                                            Untuk soal True/False, sistem akan otomatis menggunakan score sesuai pilihan jawaban (Benar/Salah/Ragu-ragu).
                                        <?php elseif ($supportsOption): ?>
                                            Ketika opsi jawaban ditandai sebagai "Benar", scorenya akan otomatis diisi dengan nilai "Jawaban Benar". Opsi lainnya akan diisi dengan nilai "Jawaban Salah".
                                            <?php if ($supportsDontKnow): ?>
                                            <br><strong>Catatan:</strong> Opsi "Don't Know" akan menggunakan score khusus yang telah dikonfigurasi.
                                            <?php endif; ?>
                                        <?php elseif ($supportsCalculated): ?>
                                            Untuk soal isian/kalkulasi, score akan dihitung berdasarkan kebenaran jawaban. "Jawaban Benar" untuk jawaban yang tepat, "Jawaban Salah" untuk yang tidak tepat.
                                        <?php elseif ($supportsSingle): ?>
                                            Nilai default yang akan digunakan untuk tipe soal ini. Biasanya dinilai secara manual oleh pengajar.
                                        <?php else: ?>
                                            Nilai default yang akan digunakan untuk tipe soal ini.
                                        <?php endif; ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                        
                    <?php endforeach; ?>
                    
                    <div class="form-group">
                        <div class="col-sm-offset-3 col-sm-9">
                            <button type="submit" class="btn btn-primary">Save Configuration</button>
                            <button type="button" id="reset-all-btn" class="btn btn-danger">Reset All to Default</button>
                        </div>
                    </div>
                    
                </form>
                
                <div class="alert alert-info">
                    <h4>Catatan Penting:</h4>
                    <ul>
                        <li>Konfigurasi ini hanya berlaku untuk soal <strong>baru</strong> yang dibuat setelah pengaturan ini disimpan.</li>
                        <li>Soal yang sudah ada tidak akan terpengaruh oleh perubahan ini.</li>
                        <li>JavaScript akan otomatis mengisi nilai scoring ketika radio button diklik saat membuat/mengedit soal.</li>
                        <li>Nilai dapat tetap diubah manual oleh pengguna jika diperlukan.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
Display::display_footer();
?>