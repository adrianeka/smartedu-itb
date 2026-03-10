<?php
/* For licensing terms, see /license.txt */

// Buat tabel ai_evaluation_queue
$tbl = Database::get_main_table('ai_evaluation_queue');

Database::query("CREATE TABLE IF NOT EXISTS $tbl (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    exe_id        INT NOT NULL,
    question_id   INT NOT NULL,
    student_id    INT NOT NULL,
    status        VARCHAR(20)   NOT NULL DEFAULT 'pending',
    provider      VARCHAR(40)   DEFAULT NULL,
    requested_at  DATETIME      NOT NULL,
    started_at    DATETIME      DEFAULT NULL,
    completed_at  DATETIME      DEFAULT NULL,
    ai_score      DECIMAL(10,2) DEFAULT NULL,
    ai_feedback   TEXT          NULL,
    raw_response  LONGTEXT      NULL,
    error_message TEXT          NULL,
    retry_count   INT           NOT NULL DEFAULT 0,
    UNIQUE KEY uq_exe_question (exe_id, question_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Buat extra field ai_eval dan expected_answer untuk question
$extraField = new ExtraField('question');

// field ai_eval (checkbox, type 13)
$existAiEval = $extraField->get_handler_field_info_by_field_variable('ai_eval');
if (empty($existAiEval)) {
    $extraField->save([
        'field_type'    => ExtraField::FIELD_TYPE_CHECKBOX,
        'variable'      => 'ai_eval',
        'display_text'  => 'AI Evaluation',
        'visible_to_self' => 1,
        'changeable'    => 1,
    ]);
}

// field expected_answer (textarea, type 3)
$existExpected = $extraField->get_handler_field_info_by_field_variable('expected_answer');
if (empty($existExpected)) {
    $extraField->save([
        'field_type'    => ExtraField::FIELD_TYPE_TEXTAREA,
        'variable'      => 'expected_answer',
        'display_text'  => 'Kunci Jawaban (Expected Answer)',
        'visible_to_self' => 1,
        'changeable'    => 1,
    ]);
}
