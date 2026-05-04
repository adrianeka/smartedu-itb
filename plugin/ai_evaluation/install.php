<?php
/* For licensing terms, see /license.txt */

// Buat tabel ai_evaluation_queue
$tbl = Database::get_main_table('ai_evaluation_queue');

Database::query("CREATE TABLE IF NOT EXISTS $tbl (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    exe_id           INT NOT NULL,
    question_id      INT NOT NULL,
    student_id       INT NOT NULL,
    status           VARCHAR(20)   NOT NULL DEFAULT 'pending',
    provider         VARCHAR(40)   DEFAULT NULL,
    model            VARCHAR(120)  DEFAULT NULL,
    requested_at     DATETIME      NOT NULL,
    started_at       DATETIME      DEFAULT NULL,
    completed_at     DATETIME      DEFAULT NULL,
    ai_score         DECIMAL(10,2) DEFAULT NULL,
    confidence_score DECIMAL(4,3)  DEFAULT NULL,
    ai_feedback      TEXT          NULL,
    raw_response     LONGTEXT      NULL,
    error_message    TEXT          NULL,
    retry_count      INT           NOT NULL DEFAULT 0,
    UNIQUE KEY uq_exe_question (exe_id, question_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$logTbl = Database::get_main_table('ai_evaluation_log');
Database::query("CREATE TABLE IF NOT EXISTS $logTbl (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    queue_id        INT DEFAULT NULL,
    exe_id          INT NOT NULL,
    question_id     INT NOT NULL,
    student_id      INT NOT NULL,
    teacher_id      INT DEFAULT NULL,
    student_name    VARCHAR(255) DEFAULT NULL,
    teacher_name    VARCHAR(255) DEFAULT NULL,
    question_text   LONGTEXT NULL,
    answer_text     LONGTEXT NULL,
    ai_answer       LONGTEXT NULL,
    status          VARCHAR(20) NOT NULL,
    error_message   LONGTEXT NULL,
    provider        VARCHAR(40) DEFAULT NULL,
    model           VARCHAR(120) DEFAULT NULL,
    retry_count     INT NOT NULL DEFAULT 0,
    start_date      DATETIME DEFAULT NULL,
    end_date        DATETIME DEFAULT NULL,
    created_at      DATETIME NOT NULL,
    KEY idx_status_created (status, created_at),
    KEY idx_exe_question (exe_id, question_id),
    KEY idx_student (student_id),
    KEY idx_queue (queue_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Tambah kolom confidence_score jika tabel sudah ada tapi kolom belum ada
$columns = Database::query("SHOW COLUMNS FROM $tbl LIKE 'confidence_score'");
if (Database::num_rows($columns) === 0) {
    Database::query("ALTER TABLE $tbl ADD COLUMN confidence_score DECIMAL(4,3) DEFAULT NULL AFTER ai_score");
}

// Buat extra field ai_eval dan expected_answer untuk question
$extraField = new ExtraField('question');

// field ai_eval (checkbox, type 13)
$existAiEval = $extraField->get_handler_field_info_by_field_variable('ai_eval');
if (empty($existAiEval)) {
    $extraField->save([
        'field_type'      => ExtraField::FIELD_TYPE_CHECKBOX,
        'variable'        => 'ai_eval',
        'display_text'    => 'AI Evaluation',
        'visible_to_self' => 1,
        'changeable'      => 1,
    ]);
}

// field expected_answer (textarea, type 3)
$existExpected = $extraField->get_handler_field_info_by_field_variable('expected_answer');
if (empty($existExpected)) {
    $extraField->save([
        'field_type'      => ExtraField::FIELD_TYPE_TEXTAREA,
        'variable'        => 'expected_answer',
        'display_text'    => 'Kunci Jawaban (Expected Answer)',
        'visible_to_self' => 1,
        'changeable'      => 1,
    ]);
}

// field ai_prompt_style (select) - preset prompt selector shown in question form
$existPromptStyle = $extraField->get_handler_field_info_by_field_variable('ai_prompt_style');
if (empty($existPromptStyle)) {
    $promptStyleFieldId = $extraField->save([
        'field_type'      => ExtraField::FIELD_TYPE_SELECT,
        'variable'        => 'ai_prompt_style',
        'display_text'    => 'Preset Prompt AI',
        'default_value'   => 'standard',
        'visible_to_self' => 1,
        'changeable'      => 1,
    ]);
} else {
    $promptStyleFieldId = (int) $existPromptStyle['id'];
}

$option = new ExtraFieldOption('question');
$labels = [
    'standard' => 'Prompt Standar (Seimbang & Umum)',
    'concept_strict' => 'Prompt Ketat Konsep (Abaikan Tata Bahasa / Typo)',
    'partial_credit' => 'Prompt Analitis Berjenjang (Partial Credit)',
    'strict_keyword' => 'Prompt Sangat Ketat (Strict Keyword Matching)',
    'step_by_step' => 'Prompt Step-by-Step (Tingkat Konsistensi Tertinggi)',
    'custom' => 'Custom (Gunakan Template Manual)',
];
foreach ($labels as $value => $label) {
    Database::query(
        "UPDATE extra_field_options SET option_value = '".Database::escape_string($value)."'
         WHERE field_id = ".(int) $promptStyleFieldId."
         AND display_text = '".Database::escape_string($label)."'"
    );
    $option->save_one_item([
        'field_id' => (int) $promptStyleFieldId,
        'option_value' => $value,
        'display_text' => $label,
    ], false, false);
}

// field ai_prompt_template (textarea) - optional custom prompt
$existPromptTemplate = $extraField->get_handler_field_info_by_field_variable('ai_prompt_template');
if (empty($existPromptTemplate)) {
    $extraField->save([
        'field_type'      => ExtraField::FIELD_TYPE_TEXTAREA,
        'variable'        => 'ai_prompt_template',
        'display_text'    => 'Template Prompt AI (Opsional)',
        'visible_to_self' => 1,
        'changeable'      => 1,
    ]);
}

// field ai_auto_grade (checkbox)
$existAutoGrade = $extraField->get_handler_field_info_by_field_variable('ai_auto_grade');
if (empty($existAutoGrade)) {
    $extraField->save([
        'field_type'      => ExtraField::FIELD_TYPE_CHECKBOX,
        'variable'        => 'ai_auto_grade',
        'display_text'    => 'Otomatis Kirim Nilai AI ke Siswa',
        'visible_to_self' => 1,
        'changeable'      => 1,
    ]);
}
