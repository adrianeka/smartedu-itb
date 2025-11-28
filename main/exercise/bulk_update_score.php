<?php

/* For licensing terms, see /license.txt */

use ChamiloSession as Session;

/**
 * Bulk Update Score
 * This script allows to update scores for multiple questions at once based on question type
 */
require_once __DIR__.'/../inc/global.inc.php';

$current_course_tool = TOOL_QUIZ;
$this_section = SECTION_COURSES;

// Access control
api_protect_course_script(true);

$is_allowedToEdit = api_is_allowed_to_edit(null, true, false, false);
$sessionId = api_get_session_id();

if (!$is_allowedToEdit) {
    api_not_allowed(true);
}

// Get exercise ID
$exerciseId = isset($_GET['exerciseId']) ? (int) $_GET['exerciseId'] : 0;

if (empty($exerciseId)) {
    api_not_allowed(true);
}

// Load exercise
$objExercise = new Exercise();
$objExercise->read($exerciseId, true);

if (empty($objExercise)) {
    api_not_allowed(true);
}

// Exercise can be edited in their course.
if ($objExercise->sessionId != $sessionId) {
    api_not_allowed(true);
}

$interbreadcrumb[] = ['url' => 'exercise.php?'.api_get_cidreq(), 'name' => get_lang('Exercises')];
$interbreadcrumb[] = [
    'url' => 'admin.php?exerciseId='.$objExercise->iid.'&'.api_get_cidreq(),
    'name' => Security::remove_XSS($objExercise->selectTitle(true)),
];

$nameTools = get_lang('BulkUpdateScore');

// Get all questions from the exercise
$questionList = $objExercise->selectQuestionList(true, true);

// Group questions by type
$questionsByType = [];
$questionTypeNames = [];

if (!empty($questionList)) {
    foreach ($questionList as $questionId) {
        $objQuestion = Question::read($questionId);
        if ($objQuestion) {
            $type = $objQuestion->selectType();
            if (!isset($questionsByType[$type])) {
                $questionsByType[$type] = [];
                $questionTypeInfo = Question::get_question_type($type);
                if ($questionTypeInfo) {
                    $questionTypeNames[$type] = get_lang($questionTypeInfo[1]);
                } else {
                    $questionTypeNames[$type] = 'Type '.$type;
                }
            }
            $questionsByType[$type][] = [
                'id' => $questionId,
                'title' => $objQuestion->selectTitle(),
                'weighting' => $objQuestion->selectWeighting(),
            ];
        }
    }
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_bulk_update'])) {
    $updatedCount = 0;
    $errors = [];

    foreach ($questionsByType as $type => $questions) {
        if (!isset($_POST['update_type_'.$type]) || $_POST['update_type_'.$type] != '1') {
            continue;
        }

        $correctScore = isset($_POST['correct_score_'.$type]) ? floatval($_POST['correct_score_'.$type]) : null;
        $incorrectScore = isset($_POST['incorrect_score_'.$type]) ? floatval($_POST['incorrect_score_'.$type]) : null;
        $singleScore = isset($_POST['single_score_'.$type]) ? floatval($_POST['single_score_'.$type]) : null;

        foreach ($questions as $questionData) {
            try {
                $questionId = $questionData['id'];
                $objQuestion = Question::read($questionId);
                
                if (!$objQuestion) {
                    continue;
                }
                
                $objAnswer = new Answer($questionId, api_get_course_int_id(), $objExercise, true);

                // Determine which scoring method to use based on question type
                if (in_array($type, [
                    FREE_ANSWER, ORAL_EXPRESSION, ANNOTATION, READING_COMPREHENSION,
                    UPLOAD_ANSWER, ANSWER_IN_OFFICE_DOC, MEDIA_QUESTION
                ])) {
                    // Single score questions
                    if ($singleScore !== null) {
                        $objQuestion->updateWeighting($singleScore);
                        $objQuestion->save($objExercise);
                        $updatedCount++;
                    }
                } elseif (in_array($type, [
                    FILL_IN_BLANKS, FILL_IN_BLANKS_COMBINATION, CALCULATED_ANSWER, HOT_SPOT_DELINEATION
                ])) {
                    // Calculated answer types - update based on correct score per blank/area
                    if ($correctScore !== null && $objAnswer->nbrAnswers > 0) {
                        $totalWeight = $correctScore * $objAnswer->nbrAnswers;
                        $objQuestion->updateWeighting($totalWeight);
                        $objQuestion->save($objExercise);

                        for ($i = 1; $i <= $objAnswer->nbrAnswers; $i++) {
                            if (!isset($objAnswer->iid[$i])) {
                                continue;
                            }
                            $objAnswer->updateAnswers(
                                $objAnswer->iid[$i],
                                $objAnswer->answer[$i],
                                $objAnswer->comment[$i],
                                $objAnswer->correct[$i],
                                $correctScore,
                                $objAnswer->position[$i],
                                $objAnswer->destination[$i],
                                isset($objAnswer->hotspot_coordinates[$i]) ? $objAnswer->hotspot_coordinates[$i] : '',
                                isset($objAnswer->hotspot_type[$i]) ? $objAnswer->hotspot_type[$i] : ''
                            );
                        }
                        $updatedCount++;
                    }
                } else {
                    // Questions with correct/incorrect options
                    if ($correctScore !== null || $incorrectScore !== null) {
                        $totalWeight = 0;
                        $correctAnswerCount = 0;

                        // First pass: count correct answers and calculate total weight
                        for ($i = 1; $i <= $objAnswer->nbrAnswers; $i++) {
                            if ($objAnswer->correct[$i] > 0 || 
                                (in_array($type, [MATCHING, MATCHING_COMBINATION, MATCHING_DRAGGABLE, MATCHING_DRAGGABLE_COMBINATION]) && !empty($objAnswer->correct[$i]))) {
                                $correctAnswerCount++;
                                if ($correctScore !== null) {
                                    $totalWeight += $correctScore;
                                }
                            } else {
                                if ($incorrectScore !== null) {
                                    $totalWeight += $incorrectScore;
                                }
                            }
                        }

                        // Update question weighting (use absolute value for question total)
                        if ($correctScore !== null && $correctAnswerCount > 0) {
                            $objQuestion->updateWeighting($correctScore * $correctAnswerCount);
                            $objQuestion->save($objExercise);
                        }

                        // Second pass: update answer scores
                        for ($i = 1; $i <= $objAnswer->nbrAnswers; $i++) {
                            if (!isset($objAnswer->iid[$i])) {
                                continue;
                            }
                            
                            $isCorrect = $objAnswer->correct[$i] > 0 || 
                                (in_array($type, [MATCHING, MATCHING_COMBINATION, MATCHING_DRAGGABLE, MATCHING_DRAGGABLE_COMBINATION]) && !empty($objAnswer->correct[$i]));
                            
                            $newWeight = null;
                            if ($isCorrect && $correctScore !== null) {
                                $newWeight = $correctScore;
                            } elseif (!$isCorrect && $incorrectScore !== null) {
                                $newWeight = $incorrectScore;
                            }

                            if ($newWeight !== null) {
                                $objAnswer->updateAnswers(
                                    $objAnswer->iid[$i],
                                    $objAnswer->answer[$i],
                                    isset($objAnswer->comment[$i]) ? $objAnswer->comment[$i] : '',
                                    $objAnswer->correct[$i],
                                    $newWeight,
                                    $objAnswer->position[$i],
                                    isset($objAnswer->destination[$i]) ? $objAnswer->destination[$i] : '',
                                    isset($objAnswer->hotspot_coordinates[$i]) ? $objAnswer->hotspot_coordinates[$i] : '',
                                    isset($objAnswer->hotspot_type[$i]) ? $objAnswer->hotspot_type[$i] : ''
                                );
                            }
                        }
                        $updatedCount++;
                    }
                }
            } catch (Exception $e) {
                $errors[] = sprintf(
                    'Error updating question "%s": %s',
                    Security::remove_XSS($questionData['title']),
                    $e->getMessage()
                );
                error_log('Bulk Update Score Error - Question ID '.$questionData['id'].': '.$e->getMessage());
            }
        }
    }

    if ($updatedCount > 0) {
        Display::addFlash(
            Display::return_message(
                sprintf(get_lang('XQuestionsUpdated'), $updatedCount),
                'success'
            )
        );
    }

    if (!empty($errors)) {
        foreach ($errors as $error) {
            Display::addFlash(Display::return_message($error, 'error'));
        }
    }

    header('Location: '.api_get_self().'?exerciseId='.$exerciseId.'&'.api_get_cidreq());
    exit;
}

Display::display_header($nameTools, 'Exercise');

// Display back button
echo '<div class="actions">';
echo '<a href="'.api_get_path(WEB_CODE_PATH).'exercise/admin.php?exerciseId='.$exerciseId.'&'.api_get_cidreq().'">'.
    Display::return_icon('back.png', get_lang('GoBackToQuestionList'), '', ICON_SIZE_MEDIUM).'</a>';
echo '</div>';

// Display form
?>

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-default">
            <div class="panel-body">
                <h3><?php echo get_lang('BulkUpdateScore'); ?></h3>
                <p class="help-block">
                    <?php echo get_lang('BulkUpdateScoreHelp'); ?>
                </p>

                <form method="POST" action="" class="form-horizontal" id="bulk_update_form">
                    <?php foreach ($questionsByType as $type => $questions): ?>
                        <?php
                        $typeName = isset($questionTypeNames[$type]) ? $questionTypeNames[$type] : 'Type '.$type;
                        $isSingleScore = in_array($type, [
                            FREE_ANSWER, ORAL_EXPRESSION, ANNOTATION, READING_COMPREHENSION,
                            UPLOAD_ANSWER, ANSWER_IN_OFFICE_DOC, MEDIA_QUESTION
                        ]);
                        $isCalculated = in_array($type, [
                            FILL_IN_BLANKS, FILL_IN_BLANKS_COMBINATION, CALCULATED_ANSWER, HOT_SPOT_DELINEATION
                        ]);
                        $hasOptions = !$isSingleScore && !$isCalculated;
                        ?>

                        <div class="panel panel-info" style="margin-top: 20px;">
                            <div class="panel-heading">
                                <h4 class="panel-title">
                                    <label>
                                        <input type="checkbox" 
                                               name="update_type_<?php echo $type; ?>" 
                                               value="1" 
                                               class="type-checkbox"
                                               data-type="<?php echo $type; ?>">
                                        <?php echo $typeName; ?>
                                        <small>(<?php echo count($questions); ?> <?php echo count($questions) == 1 ? get_lang('Question') : get_lang('Questions'); ?>)</small>
                                    </label>
                                </h4>
                            </div>
                            <div class="panel-body" id="type-body-<?php echo $type; ?>" style="display: none;">
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <h5><?php echo get_lang('QuestionsInThisType'); ?>:</h5>
                                        <ul class="list-unstyled">
                                            <?php foreach ($questions as $q): ?>
                                                <li>
                                                    <i class="fa fa-question-circle"></i>
                                                    <?php echo Security::remove_XSS($q['title']); ?>
                                                    <small class="text-muted">(<?php echo get_lang('CurrentScore'); ?>: <?php echo $q['weighting']; ?>)</small>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <h5><?php echo get_lang('NewScoreSettings'); ?>:</h5>
                                        
                                        <?php if ($isSingleScore): ?>
                                            <div class="form-group">
                                                <label class="col-sm-4 control-label">
                                                    <?php echo get_lang('Score'); ?>:
                                                </label>
                                                <div class="col-sm-8">
                                                    <input type="number" 
                                                           step="0.01" 
                                                           name="single_score_<?php echo $type; ?>" 
                                                           class="form-control"
                                                           placeholder="<?php echo get_lang('EnterScore'); ?>">
                                                    <small class="help-block">
                                                        <?php echo get_lang('SingleScoreHelp'); ?>
                                                    </small>
                                                </div>
                                            </div>
                                        <?php elseif ($isCalculated): ?>
                                            <div class="form-group">
                                                <label class="col-sm-4 control-label">
                                                    <?php echo get_lang('ScorePerItem'); ?>:
                                                </label>
                                                <div class="col-sm-8">
                                                    <input type="number" 
                                                           step="0.01" 
                                                           name="correct_score_<?php echo $type; ?>" 
                                                           class="form-control"
                                                           placeholder="<?php echo get_lang('EnterScore'); ?>">
                                                    <small class="help-block">
                                                        <?php echo get_lang('CalculatedScoreHelp'); ?>
                                                    </small>
                                                </div>
                                            </div>
                                        <?php else: ?>
                                            <div class="form-group">
                                                <label class="col-sm-4 control-label">
                                                    <?php echo get_lang('CorrectAnswerScore'); ?>:
                                                </label>
                                                <div class="col-sm-8">
                                                    <input type="number" 
                                                           step="0.01" 
                                                           name="correct_score_<?php echo $type; ?>" 
                                                           class="form-control"
                                                           placeholder="<?php echo get_lang('EnterPositiveScore'); ?>">
                                                </div>
                                            </div>
                                            
                                            <div class="form-group">
                                                <label class="col-sm-4 control-label">
                                                    <?php echo get_lang('IncorrectAnswerScore'); ?>:
                                                </label>
                                                <div class="col-sm-8">
                                                    <input type="number" 
                                                           step="0.01" 
                                                           name="incorrect_score_<?php echo $type; ?>" 
                                                           class="form-control"
                                                           placeholder="<?php echo get_lang('EnterNegativeOrZeroScore'); ?>">
                                                    <small class="help-block">
                                                        <?php echo get_lang('IncorrectScoreHelp'); ?>
                                                    </small>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <?php if (empty($questionsByType)): ?>
                        <div class="alert alert-info">
                            <?php echo get_lang('NoQuestionsInExercise'); ?>
                        </div>
                    <?php else: ?>
                        <div class="form-group">
                            <div class="col-sm-12 text-center">
                                <button type="submit" 
                                        name="submit_bulk_update" 
                                        class="btn btn-primary btn-lg">
                                    <i class="fa fa-save"></i> <?php echo get_lang('UpdateScores'); ?>
                                </button>
                                <a href="admin.php?exerciseId=<?php echo $exerciseId; ?>&<?php echo api_get_cidreq(); ?>" 
                                   class="btn btn-default btn-lg">
                                    <i class="fa fa-times"></i> <?php echo get_lang('Cancel'); ?>
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Toggle panel body when checkbox is checked
    $('.type-checkbox').change(function() {
        var type = $(this).data('type');
        var bodyId = '#type-body-' + type;
        
        if ($(this).is(':checked')) {
            $(bodyId).slideDown();
        } else {
            $(bodyId).slideUp();
        }
    });
    
    // Form validation
    $('#bulk_update_form').submit(function(e) {
        var atLeastOneChecked = false;
        var hasError = false;
        
        $('.type-checkbox:checked').each(function() {
            atLeastOneChecked = true;
            var type = $(this).data('type');
            
            // Check if at least one score field is filled for this type
            var hasValue = false;
            $('input[name^="correct_score_' + type + '"], input[name^="incorrect_score_' + type + '"], input[name^="single_score_' + type + '"]').each(function() {
                if ($(this).val() !== '') {
                    hasValue = true;
                }
            });
            
            if (!hasValue) {
                hasError = true;
                alert('<?php echo get_lang('PleaseEnterScoreForSelectedType'); ?>: ' + $(this).closest('.panel-heading').find('.panel-title').text());
                return false;
            }
        });
        
        if (!atLeastOneChecked) {
            e.preventDefault();
            alert('<?php echo get_lang('PleaseSelectAtLeastOneQuestionType'); ?>');
            return false;
        }
        
        if (hasError) {
            e.preventDefault();
            return false;
        }
        
        return confirm('<?php echo get_lang('ConfirmBulkUpdateScore'); ?>');
    });
});
</script>

<?php
Display::display_footer();
