<?php
$table = Database::get_main_table('ai_evaluation_queue');
$sql = "CREATE TABLE IF NOT EXISTS {$table} (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    attempt_id  INT NOT NULL,
    question_id INT NOT NULL,
    status      ENUM('pending','running','completed','failed') DEFAULT 'pending',
    score       FLOAT,
    feedback    TEXT,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";
Database::query($sql);