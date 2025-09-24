<?php
/* For licensing terms, see /license.txt */

use Chamilo\CoreBundle\Entity\TrackEExercises;

require_once __DIR__.'/../inc/global.inc.php';
require_once __DIR__.'/../inc/lib/ai_evaluation.lib.php';

api_protect_course_script(true);

if (!isset($_REQUEST['exercise'])) {
    api_not_allowed(true);
}

$exerciseId = (int) $_REQUEST['exercise'];

$is_allowedToEdit = api_is_allowed_to_edit(null, true) ||
    api_is_drh() ||
    api_is_student_boss() ||
    api_is_session_admin();

if (!$is_allowedToEdit) {
    api_not_allowed(true);
}

$result = ExerciseLib::get_exam_results_data(
    0,
    0,
    null,
    'asc',
    $exerciseId,
    '',
    false,
    null,
    false,
    false,
    [],
    false,
    false,
    true
);

foreach ($result as $track) {
    /** @var TrackEExercises $trackedExercise */
    $trackedExercise = ExerciseLib::recalculateResult(
        $track['id'],
        $track['user_id'],
        $exerciseId
    );

    if (!$trackedExercise) {
        Display::addFlash(
            Display::return_message(get_lang('BadFormData').'<br>ID: '.$track['id'], 'warning', false)
        );
    }

    // Trigger AI evaluation for free answer questions that haven't been evaluated yet
    if (AiEvaluationLib::getConfig()) {
        $attemptData = Event::get_exercise_results_by_attempt($track['id']);
        if ($attemptData && isset($attemptData[$track['id']]['question_list'])) {
            $queuedCount = 0;
            foreach ($attemptData[$track['id']]['question_list'] as $questionId => $questionData) {
                $question = Question::read($questionId);
                if ($question && $question->type == FREE_ANSWER) {
                    // Check if AI evaluation already exists or is queued
                    $aiStatus = AiEvaluationLib::getStatus($track['id'], $questionId);
                    if (!$aiStatus) {
                        // No AI evaluation found, queue it
                        AiEvaluationLib::queue($track['id'], $questionId, $track['user_id'], $question->weighting);
                        $queuedCount++;
                    }
                }
            }
            if ($queuedCount > 0) {
                Display::addFlash(
                    Display::return_message("$queuedCount AI evaluations queued for processing.", 'info', false)
                );
            }
        }
    }
}

$url = api_get_path(WEB_CODE_PATH).'exercise/exercise_report.php?'
    .api_get_cidreq()
    ."&exerciseId=$exerciseId";

header("Location: $url");
