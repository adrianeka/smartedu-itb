<?php
/* For licensing terms, see /license.txt */

/**
 * AI Evaluation helper library — PLUGIN VERSION.
 * Lokasi file : plugin/ai_evaluation/lib/AiEvaluationLib.php
 *
 * Versi simpel:
 * - Queue: pending → running → completed / error
 * - Output AI: score + feedback
 * - Expected answer dari extra_field_values
 */
class AiEvaluationLib
{
    public const TABLE = 'ai_evaluation_queue';
    public const LOG_TABLE = 'ai_evaluation_log';
    private const DEFAULT_MAX_CONCURRENT_RUNNING = 5;
    private const DEFAULT_RETRY_DELAY_SECONDS = 30;
    private const DEFAULT_MAX_RETRY_DELAY_SECONDS = 300;
    private const DEFAULT_RUNNING_TIMEOUT_MINUTES = 10;
    private static bool $backgroundWorkerTriggered = false;
    private static bool $backgroundWorkerScheduled = false;

    // =========================================================================
    // BOOTSTRAP
    // =========================================================================

    public static function ensureTable(): void
    {
        $tbl = Database::get_main_table(self::TABLE);

        $sql = "CREATE TABLE IF NOT EXISTS $tbl (
            id            INT AUTO_INCREMENT PRIMARY KEY,
            exe_id        INT NOT NULL,
            question_id   INT NOT NULL,
            student_id    INT NOT NULL,
            status        VARCHAR(20)   NOT NULL DEFAULT 'pending',
            provider      VARCHAR(40)   DEFAULT NULL,
            model         VARCHAR(120)  DEFAULT NULL,
            requested_at  DATETIME      NOT NULL,
            started_at    DATETIME      DEFAULT NULL,
            completed_at  DATETIME      DEFAULT NULL,
            next_attempt_at DATETIME    DEFAULT NULL,
            last_error_at DATETIME      DEFAULT NULL,
            ai_score          DECIMAL(10,2) DEFAULT NULL,
            confidence_score  DECIMAL(4,3)  DEFAULT NULL,
            ai_feedback       TEXT          NULL,
            raw_response  LONGTEXT      NULL,
            error_message TEXT          NULL,
            retry_count   INT           NOT NULL DEFAULT 0,
            UNIQUE KEY uq_exe_question (exe_id, question_id),
            KEY idx_status_next_attempt (status, next_attempt_at, requested_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

        Database::query($sql);

        // Backward compatibility untuk instalasi lama yang belum punya kolom retry scheduling.
        $hasNextAttempt = Database::query("SHOW COLUMNS FROM $tbl LIKE 'next_attempt_at'");
        if (!Database::num_rows($hasNextAttempt)) {
            Database::query("ALTER TABLE $tbl ADD COLUMN next_attempt_at DATETIME DEFAULT NULL AFTER completed_at");
        }

        $hasLastErrorAt = Database::query("SHOW COLUMNS FROM $tbl LIKE 'last_error_at'");
        if (!Database::num_rows($hasLastErrorAt)) {
            Database::query("ALTER TABLE $tbl ADD COLUMN last_error_at DATETIME DEFAULT NULL AFTER next_attempt_at");
        }

        $hasIndex = Database::query("SHOW INDEX FROM $tbl WHERE Key_name = 'idx_status_next_attempt'");
        if (!Database::num_rows($hasIndex)) {
            Database::query("ALTER TABLE $tbl ADD INDEX idx_status_next_attempt (status, next_attempt_at, requested_at)");
        }

        $hasModel = Database::query("SHOW COLUMNS FROM $tbl LIKE 'model'");
        if (!Database::num_rows($hasModel)) {
            Database::query("ALTER TABLE $tbl ADD COLUMN model VARCHAR(120) DEFAULT NULL AFTER provider");
        }

        self::ensureLogTable();
    }

    public static function ensureLogTable(): void
    {
        $tbl = Database::get_main_table(self::LOG_TABLE);

        $sql = "CREATE TABLE IF NOT EXISTS $tbl (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

        Database::query($sql);

        $hasModel = Database::query("SHOW COLUMNS FROM $tbl LIKE 'model'");
        if (!Database::num_rows($hasModel)) {
            Database::query("ALTER TABLE $tbl ADD COLUMN model VARCHAR(120) DEFAULT NULL AFTER provider");
        }
    }

    // =========================================================================
    // CONFIGURATION
    // =========================================================================

    public static function getConfig(): ?array
    {
        $cfg = api_get_configuration_value('ai_evaluation');
        if (!is_array($cfg)) {
            $cfg = [];
        }

        $pluginKeys = [
            'enabled',
            'provider',
            'api_key',
            'endpoint',
            'model',
            'temperature',
            'max_output_tokens',
            'thinking_budget',
            'timeout_seconds',
            'default_max_score',
            'fallback_local',
            'max_retries',
            'verify_ssl',
            'prompt_template',
        ];

        foreach ($pluginKeys as $key) {
            $pluginValue = api_get_plugin_setting('ai_evaluation', $key);
            if ($pluginValue === null || $pluginValue === '') {
                continue;
            }
            $cfg[$key] = $pluginValue;
        }

        $enabled = self::toBool($cfg['enabled'] ?? false);
        if (!$enabled) {
            return null;
        }

        $cfg['enabled'] = true;
        $cfg['provider'] = self::normalizeProvider((string) ($cfg['provider'] ?? 'gemini'));

        if (isset($cfg['verify_ssl'])) {
            $cfg['verify_ssl'] = self::toBool($cfg['verify_ssl']);
        }

        if (isset($cfg['temperature'])) {
            $cfg['temperature'] = (float) $cfg['temperature'];
        }

        if (isset($cfg['max_output_tokens'])) {
            $cfg['max_output_tokens'] = (int) $cfg['max_output_tokens'];
        }

        if (isset($cfg['timeout_seconds'])) {
            $cfg['timeout_seconds'] = (int) $cfg['timeout_seconds'];
        }

        if (isset($cfg['thinking_budget'])) {
            $cfg['thinking_budget'] = (int) $cfg['thinking_budget'];
        }

        if (isset($cfg['default_max_score'])) {
            $cfg['default_max_score'] = (float) $cfg['default_max_score'];
        }

        if (isset($cfg['max_retries'])) {
            $cfg['max_retries'] = (int) $cfg['max_retries'];
        }

        $cfg['model'] = trim((string) ($cfg['model'] ?? ''));
        $cfg['endpoint'] = trim((string) ($cfg['endpoint'] ?? ''));
        if ($cfg['endpoint'] === '') {
            $cfg['endpoint'] = self::defaultEndpoint($cfg['provider'], $cfg['model']);
        }

        return $cfg;
    }

    private static function normalizeProvider(string $provider): string
    {
        $provider = strtolower(trim($provider));

        if ($provider === '' || $provider === 'google') {
            return 'gemini';
        }

        $aliases = [
            'gpt' => 'openai',
            'chatgpt' => 'openai',
            'anthropic' => 'claude',
        ];

        return $aliases[$provider] ?? $provider;
    }

    private static function defaultModel(string $provider): string
    {
        switch ($provider) {
            case 'openai':
                return 'gpt-4o-mini';
            case 'claude':
                return 'claude-3-5-haiku-latest';
            case 'deepseek':
                return 'deepseek-chat';
            case 'ollama':
                return 'llama3:latest';
            case 'gemini':
                return 'gemini-2.5-flash';
            default:
                return 'gpt-4o-mini';
        }
    }

    private static function defaultEndpoint(string $provider, string $model = ''): string
    {
        $model = $model !== '' ? $model : self::defaultModel($provider);

        switch ($provider) {
            case 'openai':
                return 'https://api.openai.com/v1/chat/completions';
            case 'claude':
                return 'https://api.anthropic.com/v1/messages';
            case 'deepseek':
                return 'https://api.deepseek.com/chat/completions';
            case 'ollama':
                return 'http://localhost:11434/api/chat';
            case 'gemini':
                return 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent';
            default:
                return '';
        }
    }

    private static function toBool($value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        $normalized = strtolower(trim((string) $value));
        return in_array($normalized, ['1', 'true', 'yes', 'on'], true);
    }

    // =========================================================================
    // QUEUE MANAGEMENT
    // =========================================================================

    public static function queue(
        int $exeId,
        int $questionId,
        int $studentId,
        float $maxScore = 0.0
    ): void {
        if (!self::getConfig()) {
            return;
        }

        self::scheduleBackgroundWorker();

        self::ensureTable();
        $tbl = Database::get_main_table(self::TABLE);

        $exists = Database::select('id', $tbl, [
            'where' => ['exe_id = ? AND question_id = ?' => [$exeId, $questionId]],
            'limit' => 1,
        ]);

        if ($exists) {
            self::triggerBackgroundWorker();
            return;
        }

        $logContent = self::getExecutionLogContent($exeId, $questionId);

        $queuedAt = api_get_utc_datetime();

        $cfg = self::getConfig();

        $queueId = Database::insert($tbl, [
            'exe_id'       => $exeId,
            'question_id'  => $questionId,
            'student_id'   => $studentId,
            'status'       => 'pending',
            'provider'     => $cfg['provider'] ?? null,
            'model'        => $cfg['model'] ?? null,
            'requested_at' => $queuedAt,
            'retry_count'  => 0,
        ]);

        if ($queueId) {
            self::writeExecutionLog([
                'queue_id'      => (int) $queueId,
                'exe_id'        => $exeId,
                'question_id'   => $questionId,
                'student_id'    => $studentId,
                'teacher_id'    => null,
                'student_name'  => self::getLogDisplayName($studentId, 'Student'),
                'teacher_name'  => 'System',
                'question_text' => $logContent['question_text'],
                'answer_text'   => $logContent['answer_text'],
                'ai_answer'     => null,
                'status'        => 'pending',
                'error_message' => null,
                'provider'      => $cfg['provider'] ?? null,
                'model'         => $cfg['model'] ?? null,
                'retry_count'   => 0,
                'start_date'    => $queuedAt,
                'end_date'      => $queuedAt,
            ]);
        }

        self::triggerBackgroundWorker();
    }

    public static function getStatus(int $exeId, int $questionId): ?array
    {
        if (!self::getConfig()) {
            return null;
        }

        self::ensureTable();
        $tbl  = Database::get_main_table(self::TABLE);
        $rows = Database::select('*', $tbl, [
            'where' => ['exe_id = ? AND question_id = ?' => [$exeId, $questionId]],
            'limit' => 1,
        ]);

        return $rows ? $rows[0] : null;
    }

    public static function getResult(int $exeId, int $questionId): ?array
    {
        $row = self::getStatus($exeId, $questionId);

        if (!$row || $row['status'] !== 'completed') {
            return null;
        }

        return [
            'score'    => (float) $row['ai_score'],
            'feedback' => (string) $row['ai_feedback'],
            'status'   => $row['status'],
        ];
    }

    // =========================================================================
    // UI RENDERING
    // =========================================================================

    public static function renderStatusBadge(int $exeId, int $questionId): string
    {
        $row = self::getStatus($exeId, $questionId);
        if (!$row) {
            return '';
        }

        $badges = [
            'pending'   => '<span class="badge badge-warning">⏳ Menunggu Penilaian AI</span>',
            'running'   => '<span class="badge badge-info">🔄 Sedang Dinilai AI</span>',
            'completed' => '<span class="badge badge-success">✅ Dinilai AI</span>',
            'error'     => '<span class="badge badge-danger">❌ Gagal, Perlu Review Manual</span>',
        ];

        return $badges[$row['status']] ?? $badges['pending'];
    }

    public static function renderResult(int $exeId, int $questionId, float $maxScore): string
    {
        $row = self::getStatus($exeId, $questionId);
        if (!$row) {
            return '';
        }

        $html = self::renderStatusBadge($exeId, $questionId);

        if ($row['status'] === 'completed' && $row['ai_score'] !== null) {
            $html .= '
            <div style="border-left:4px solid #28a745;padding:10px;margin-top:8px;background:#f9fff9;border-radius:4px;">
                <strong>🤖 Hasil Penilaian AI</strong><br>
                Skor : <b>' . htmlspecialchars((string) $row['ai_score']) . '</b> / ' . htmlspecialchars((string) $maxScore) . '<br>
                <div style="margin-top:8px;padding:8px;background:rgba(0,0,0,0.04);border-radius:3px;">
                    <strong>Feedback AI:</strong><br>
                    ' . nl2br(htmlspecialchars((string) $row['ai_feedback'])) . '
                </div>
            </div>';
        }

        if ($row['status'] === 'error') {
            $html .= '
            <div style="border-left:4px solid #dc3545;padding:10px;margin-top:8px;background:#fff5f5;border-radius:4px;">
                ❌ AI tidak dapat menilai jawaban ini. Silakan nilai secara manual.
            </div>';
        }

        return $html;
    }

    // =========================================================================
    // PROCESS ENGINE
    // =========================================================================

    public static function processOne(bool $ignoreSchedule = false): bool
    {
        $cfg = self::getConfig();
        if (!$cfg) {
            return false;
        }

        self::ensureTable();
        $tbl   = Database::get_main_table(self::TABLE);
        $debug = (PHP_SAPI === 'cli' && in_array('--debug', $_SERVER['argv'] ?? []));

        $maxRunning = max(1, (int) ($cfg['queue_max_running'] ?? self::DEFAULT_MAX_CONCURRENT_RUNNING));
        $runningTimeoutMinutes = max(1, (int) ($cfg['running_timeout_minutes'] ?? self::DEFAULT_RUNNING_TIMEOUT_MINUTES));

        // Recovery untuk job yang stuck di running terlalu lama.
        Database::query(
            "UPDATE $tbl
             SET status = 'pending',
                 next_attempt_at = UTC_TIMESTAMP(),
                 error_message = 'Recovered from stale running state',
                 last_error_at = UTC_TIMESTAMP()
             WHERE status = 'running'
               AND started_at IS NOT NULL
               AND started_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL $runningTimeoutMinutes MINUTE)"
        );

        $runningRes = Database::query(
            "SELECT COUNT(*) AS c
             FROM $tbl
             WHERE status = 'running'
               AND (started_at IS NULL OR started_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL $runningTimeoutMinutes MINUTE))"
        );
        $runningRow = Database::fetch_array($runningRes, 'ASSOC');
        $runningCount = (int) ($runningRow['c'] ?? 0);

        // Batas paralel global: jika sudah 5 running, item berikutnya tetap pending.
        if ($runningCount >= $maxRunning) {
            return false;
        }

        $where = $ignoreSchedule
            ? ['status = ?' => ['pending']]
            : ['status = ? AND (next_attempt_at IS NULL OR next_attempt_at <= UTC_TIMESTAMP())' => ['pending']];

        $row = Database::select('*', $tbl, [
            'where' => $where,
            'order' => 'requested_at ASC',
            'limit' => 1,
        ]);

        if (empty($row)) {
            return false;
        }

        $item = array_shift($row);
        if (empty($item['id'])) {
            return false;
        }

        $exeId = (int) $item['exe_id'];
        $qId   = (int) $item['question_id'];
        $retryCount = (int) ($item['retry_count'] ?? 0);
        $maxRetries = (int) ($cfg['max_retry_count'] ?? 0);
        $startDate = !empty($item['started_at']) ? (string) $item['started_at'] : api_get_utc_datetime();
        $studentId = (int) ($item['student_id'] ?? 0);
        $studentName = self::getLogDisplayName($studentId, 'Student');
        $teacherId = null;
        $teacherName = 'System';
        $qText = null;
        $aText = null;

        // Transisi ke running
        Database::update($tbl, [
            'status'     => 'running',
            'started_at' => api_get_utc_datetime(),
        ], ['id = ?' => [$item['id']]]);

        try {
            $exeId = (int) $item['exe_id'];
            $qId   = (int) $item['question_id'];
            $retryCount = (int) ($item['retry_count'] ?? 0);
            $maxRetries = self::getMaxRetries($cfg);

            // Ambil course dari tracking
            $trackTable = Database::get_main_table(TABLE_STATISTIC_TRACK_E_EXERCISES);
            $trackRes   = Database::query(
                "SELECT c_id FROM $trackTable WHERE exe_id = $exeId LIMIT 1"
            );
            if (!Database::num_rows($trackRes)) {
                throw new Exception("Tracking row not found for exe_id=$exeId");
            }
            $trackRow   = Database::fetch_array($trackRes, 'ASSOC');
            $courseInfo = api_get_course_info_by_id($trackRow['c_id']);
            if (!$courseInfo) {
                throw new Exception("Course not found for c_id={$trackRow['c_id']}");
            }

            // Load soal
            $question = Question::read($qId, $courseInfo);
            if (!$question || $question->type != FREE_ANSWER) {
                throw new Exception('Question not found or not free-answer');
            }

            // Ambil jawaban siswa
            $attemptTable = Database::get_main_table(TABLE_STATISTIC_TRACK_E_ATTEMPT);
            $res = Database::query(
                "SELECT answer FROM $attemptTable
                 WHERE exe_id = $exeId AND question_id = $qId LIMIT 1"
            );
            if (!Database::num_rows($res)) {
                throw new Exception('Student answer not found');
            }

            $attempt       = Database::fetch_array($res, 'ASSOC');
            $studentAnswer = trim($attempt['answer']);
            $maxScore      = $question->weighting > 0
                ? $question->weighting
                : ($cfg['default_max_score'] ?? 10);

            $qText          = mb_substr(strip_tags($question->question), 0, 1500);
            $aText          = mb_substr($studentAnswer, 0, 2000);
            $expectedAnswer = mb_substr(trim(strip_tags(self::getExpectedAnswer($qId))), 0, 500);

            // Validasi poin 4: expected_answer wajib ada jika ai_eval diaktifkan
            if (empty($expectedAnswer)) {
                throw new Exception('Jawaban ekspektasi belum diisi. Silakan lengkapi soal sebelum penilaian AI dijalankan.');
            }

            if ($retryCount > 0) {
                $retryQ = mb_substr($qText, 0, 600);
                $retryA = mb_substr($aText, 0, 1000);
                $prompt = "Return ONLY valid JSON (single line) with keys score, confidence, feedback. "
                    . "The score field MUST be the final mark on the question scale 0-$maxScore. "
                    . "Do not return a percentage unless the maximum score is 100. "
                    . "If your internal grade is a percentage, convert it first: score = percentage / 100 * $maxScore. "
                    . "Question: $retryQ Answer: $retryA";
            } else {
                $promptType = self::getPromptType($qId);
                $questionPromptTemplate = self::getQuestionPromptTemplate($qId);
                $prompt = self::buildPrompt($cfg, $qText, $aText, $maxScore, $expectedAnswer, $promptType, $questionPromptTemplate);
            }

            $apiResult = self::callProvider($cfg, $prompt, $maxScore);
            $parsed    = self::parseAiResult($apiResult, $maxScore);

            // Retry jika response kosong / malformed: tetap pending dengan jeda.
            if (!empty($parsed['empty']) && ($maxRetries <= 0 || $retryCount < $maxRetries)) {
                $delaySeconds = self::computeRetryDelaySeconds($retryCount, $cfg);
                Database::update($tbl, [
                    'status'          => 'pending',
                    'error_message'   => 'Empty response, retry #' . ($retryCount + 1),
                    'raw_response'    => $apiResult,
                    'retry_count'     => $retryCount + 1,
                    'next_attempt_at' => self::utcNowPlusSeconds($delaySeconds),
                    'last_error_at'   => api_get_utc_datetime(),
                    'started_at'      => null,
                ], ['id = ?' => [$item['id']]]);

                self::writeExecutionLog([
                    'queue_id'      => (int) $item['id'],
                    'exe_id'        => $exeId,
                    'question_id'   => $qId,
                    'student_id'    => $studentId,
                    'teacher_id'    => $teacherId,
                    'student_name'  => $studentName,
                    'teacher_name'  => $teacherName,
                    'question_text' => $qText,
                    'answer_text'   => $aText,
                    'ai_answer'     => null,
                    'status'        => 'retry',
                    'error_message' => 'Empty response, retry #' . ($retryCount + 1),
                    'provider'      => $cfg['provider'] ?? null,
                    'model'         => $cfg['model'] ?? null,
                    'retry_count'   => $retryCount + 1,
                    'start_date'    => $startDate,
                    'end_date'      => api_get_utc_datetime(),
                ]);
                return true;
            }

            $statusFinal = empty($parsed['empty']) ? 'completed' : 'error';
            $errorMsg    = empty($parsed['empty']) ? null : 'AI returned no content after max retries';
            $aiAnswerText = $statusFinal === 'completed'
                ? self::buildAiAnswerText($parsed, $maxScore)
                : null;

            // Simpan ke queue
            Database::update($tbl, [
                'status'           => $statusFinal,
                'completed_at'     => api_get_utc_datetime(),
                'next_attempt_at'  => null,
                'ai_score'         => $parsed['score'],
                'confidence_score' => $parsed['confidence'] ?? null,
                'ai_feedback'      => $parsed['feedback'],
                'raw_response'     => $apiResult,
                'error_message'    => $errorMsg,
                'last_error_at'    => empty($errorMsg) ? null : api_get_utc_datetime(),
                'retry_count'      => $retryCount,
            ], ['id = ?' => [$item['id']]]);

            self::writeExecutionLog([
                'queue_id'      => (int) $item['id'],
                'exe_id'        => $exeId,
                'question_id'   => $qId,
                'student_id'    => $studentId,
                'teacher_id'    => $teacherId,
                'student_name'  => $studentName,
                'teacher_name'  => $teacherName,
                'question_text' => $qText,
                'answer_text'   => $aText,
                'ai_answer'     => $aiAnswerText,
                'status'        => $statusFinal,
                'error_message' => $errorMsg,
                'provider'      => $cfg['provider'] ?? null,
                'model'         => $cfg['model'] ?? null,
                'retry_count'   => $retryCount,
                'start_date'    => $startDate,
                'end_date'      => api_get_utc_datetime(),
            ]);

            // Simpan skor ke attempt berdasarkan confidence
            if ($statusFinal === 'completed') {
                $confidence   = $parsed['confidence'] ?? null;
                $autoValidate = false;

                // Cek apakah soal ini punya ai_auto_grade diaktifkan
                $extraFieldVal  = new ExtraFieldValue('question');
                $autoGradeVal   = $extraFieldVal->get_values_by_handler_and_field_variable($qId, 'ai_auto_grade');
                $aiAutoGrade    = !empty($autoGradeVal['value']) && $autoGradeVal['value'] == 1;

                if (!$aiAutoGrade) {
                    // ai_auto_grade tidak diaktifkan → jangan update teacher_comment/marks
                    // Feedback AI tersimpan di ai_evaluation_queue.ai_feedback untuk ditampilkan ke guru saja
                    if ($debug) {
                        echo "[AI-EVAL] ai_auto_grade=off, skip update attempt for exe=$exeId q=$qId\n";
                    }
                } elseif ($confidence === null || $confidence > 0.8) {
                    // Confidence tinggi > 80% -> langsung simpan + auto validate
                    $teacherComment = '<p>[Dinilai AI - Confidence Tinggi]</p>'
                        . '<p>' . htmlspecialchars($parsed['feedback']) . '</p>';
                    Database::update(
                        $attemptTable,
                        ['teacher_comment' => $teacherComment, 'marks' => $parsed['score']],
                        ['exe_id = ? AND question_id = ?' => [$exeId, $qId]]
                    );
                    $autoValidate = true;
                } elseif ($confidence >= 0.6) {
                    // Confidence sedang 60-80% -> simpan + ragu-ragu + auto validate
                    $confPct = round($confidence * 100);
                    $teacherComment = '<p>[Dinilai AI - Perlu Verifikasi (Confidence: ' . $confPct . '%)]</p>'
                        . '<p>' . htmlspecialchars($parsed['feedback']) . '</p>';
                    Database::update(
                        $attemptTable,
                        ['teacher_comment' => $teacherComment, 'marks' => $parsed['score']],
                        ['exe_id = ? AND question_id = ?' => [$exeId, $qId]]
                    );
                    $autoValidate = true;
                } else {
                    // Confidence rendah < 60% -> flag, jangan auto validate
                    $confPct = round($confidence * 100);
                    $teacherComment = '<p>[Dinilai AI - Perlu Review Manual (Confidence: ' . $confPct . '%)]</p>'
                        . '<p>' . htmlspecialchars($parsed['feedback']) . '</p>';
                    Database::update(
                        $attemptTable,
                        ['teacher_comment' => $teacherComment],
                        ['exe_id = ? AND question_id = ?' => [$exeId, $qId]]
                    );
                    Database::update($tbl, ['status' => 'flagged'], ['id = ?' => [$item['id']]]);
                }

                // Auto validate: hitung total skor semua soal lalu update exe_result
                // + insert ke track_e_attempt_recording agar Chamilo anggap "Validated"
                if ($autoValidate) {
                    $totalRes   = Database::query("SELECT SUM(marks) as total FROM $attemptTable WHERE exe_id = $exeId");
                    $totalRow   = Database::fetch_array($totalRes, 'ASSOC');
                    $totalScore = (float) ($totalRow['total'] ?? 0);

                    $questionTable = Database::get_course_table(TABLE_QUIZ_QUESTION);
                    $maxRes = Database::query(
                        "SELECT SUM(q.ponderation) AS total
                         FROM $attemptTable a
                         INNER JOIN $questionTable q ON q.iid = a.question_id
                         WHERE a.exe_id = $exeId"
                    );
                    $maxRow = Database::fetch_array($maxRes, 'ASSOC');
                    $totalMaxScore = (float) ($maxRow['total'] ?? 0);

                    if ($totalMaxScore > 0) {
                        Database::query("UPDATE $trackTable SET exe_result = $totalScore, exe_weighting = $totalMaxScore WHERE exe_id = $exeId");
                    } else {
                        Database::query("UPDATE $trackTable SET exe_result = $totalScore WHERE exe_id = $exeId");
                    }

                    // Insert recording per soal agar $revised = 1 di exercise_result.class.php
                    // Chamilo cek: SELECT dari track_e_attempt_recording WHERE author != '' AND exe_id = X
                    $recordingTable = Database::get_main_table(TABLE_STATISTIC_TRACK_E_ATTEMPT_RECORDING);
                    $sessionId = (int) api_get_session_id();
                    $aiUserId  = 0; // 0 = sistem AI, bukan user manusia — tapi harus != '' (int 0 lolos karena kolom int)

                    // Cek apakah sudah ada recording untuk exe_id ini
                    $checkRes = Database::query("SELECT id FROM $recordingTable WHERE exe_id = $exeId AND question_id = $qId LIMIT 1");
                    if (Database::num_rows($checkRes) === 0) {
                        $feedbackEscaped = Database::escape_string($parsed['feedback'] ?? '');
                        Database::query("INSERT INTO $recordingTable
                            (exe_id, question_id, marks, insert_date, author, teacher_comment, session_id)
                            VALUES ($exeId, $qId, {$parsed['score']}, NOW(), 1, '$feedbackEscaped', $sessionId)");
                    }
                }

                if ($debug) {
                    $conf = $parsed['confidence'] ?? 'null';
                    echo "[AI-EVAL] Score={$parsed['score']} confidence={$conf} autoValidate=" . ($autoValidate ? 'yes' : 'no') . " exe=$exeId q=$qId\n";
                }
            }
        } catch (Exception $e) {
            $retryCount = (int) ($item['retry_count'] ?? 0);
            $maxRetries = self::getMaxRetries($cfg);
            $errorMessage = (string) $e->getMessage();
            $isTransient = self::isTransientError($errorMessage);
            $startDate = !empty($item['started_at']) ? (string) $item['started_at'] : api_get_utc_datetime();
            $studentId = (int) ($item['student_id'] ?? 0);
            $studentName = self::getLogDisplayName($studentId, 'Student');

            if ($qText === null || $aText === null) {
                $logContent = self::getExecutionLogContent((int) $item['exe_id'], (int) $item['question_id']);
                $qText = $qText ?? $logContent['question_text'];
                $aText = $aText ?? $logContent['answer_text'];
            }

            if ($isTransient && ($maxRetries <= 0 || $retryCount < $maxRetries)) {
                $delaySeconds = self::computeRetryDelaySeconds($retryCount, $cfg);
                Database::update($tbl, [
                    'status'          => 'pending',
                    'error_message'   => $errorMessage,
                    'next_attempt_at' => self::utcNowPlusSeconds($delaySeconds),
                    'last_error_at'   => api_get_utc_datetime(),
                    'retry_count'     => $retryCount + 1,
                    'started_at'      => null,
                ], ['id = ?' => [$item['id']]]);

                self::writeExecutionLog([
                    'queue_id'      => (int) $item['id'],
                    'exe_id'        => (int) $item['exe_id'],
                    'question_id'   => (int) $item['question_id'],
                    'student_id'    => $studentId,
                    'teacher_id'    => null,
                    'student_name'  => $studentName,
                    'teacher_name'  => 'System',
                    'question_text' => $qText,
                    'answer_text'   => $aText,
                    'ai_answer'     => null,
                    'status'        => 'retry',
                    'error_message' => $errorMessage,
                    'provider'      => $cfg['provider'] ?? null,
                    'model'         => $cfg['model'] ?? null,
                    'retry_count'   => $retryCount + 1,
                    'start_date'    => $startDate,
                    'end_date'      => api_get_utc_datetime(),
                ]);

                if ($debug) {
                    echo "[AI-EVAL] Transient error, back to pending in {$delaySeconds}s: " . $errorMessage . "\n";
                }
            } else {
                Database::update($tbl, [
                    'status'        => 'error',
                    'error_message' => $errorMessage,
                    'completed_at'  => api_get_utc_datetime(),
                    'last_error_at' => api_get_utc_datetime(),
                ], ['id = ?' => [$item['id']]]);

                self::writeExecutionLog([
                    'queue_id'      => (int) $item['id'],
                    'exe_id'        => (int) $item['exe_id'],
                    'question_id'   => (int) $item['question_id'],
                    'student_id'    => $studentId,
                    'teacher_id'    => null,
                    'student_name'  => $studentName,
                    'teacher_name'  => 'System',
                    'question_text' => null,
                    'answer_text'   => null,
                    'ai_answer'     => null,
                    'status'        => 'error',
                    'error_message' => $errorMessage,
                    'provider'      => $cfg['provider'] ?? null,
                    'model'         => $cfg['model'] ?? null,
                    'retry_count'   => $retryCount,
                    'start_date'    => $startDate,
                    'end_date'      => api_get_utc_datetime(),
                ]);

                if ($debug) {
                    echo "[AI-EVAL] Error: " . $errorMessage . "\n";
                }
            }
        }

        return true;
    }

    public static function processBatch(int $limit = 20, bool $ignoreSchedule = false): int
    {
        $processed = 0;
        $limit = max(1, $limit);

        for ($i = 0; $i < $limit; $i++) {
            if (!self::processOne($ignoreSchedule)) {
                break;
            }
            $processed++;
        }

        return $processed;
    }

    // =========================================================================
    // EXPECTED ANSWER
    // =========================================================================

    public static function getExpectedAnswer(int $questionId): string
    {
        $extraFieldValue = new ExtraFieldValue('question');
        $val = $extraFieldValue->get_values_by_handler_and_field_variable(
            $questionId,
            'expected_answer'
        );
        return $val['value'] ?? '';
    }

    public static function saveExpectedAnswer(int $questionId, string $value): void
    {
        $extraField = new ExtraFieldValue('question');
        $extraField->save([
            'item_id'  => $questionId,
            'variable' => 'expected_answer',
            'value'    => $value,
        ]);
    }

    public static function getPromptType(int $questionId): string
    {
        $extraFieldValue = new ExtraFieldValue('question');
        $val = $extraFieldValue->get_values_by_handler_and_field_variable($questionId, 'ai_prompt_style');

        $promptType = self::normalizePromptType((string) ($val['value'] ?? 'standard'));
        $available = array_keys(self::getPromptTemplates());

        return in_array($promptType, $available, true) || $promptType === 'custom' ? $promptType : 'standard';
    }

    public static function getQuestionPromptTemplate(int $questionId): string
    {
        $extraFieldValue = new ExtraFieldValue('question');
        $val = $extraFieldValue->get_values_by_handler_and_field_variable($questionId, 'ai_prompt_template');

        return trim((string) ($val['value'] ?? ''));
    }

    private static function normalizePromptType(string $promptType): string
    {
        $promptType = trim($promptType);
        $normalized = strtolower($promptType);
        $normalized = str_replace([' ', '-'], '_', $normalized);

        $map = [
            'prompt_standar_(seimbang_&_umum)' => 'standard',
            'prompt_ketat_konsep_(abaikan_tata_bahasa_/_typo)' => 'concept_strict',
            'prompt_ketat_konsep' => 'concept_strict',
            'prompt_analitis_berjenjang_(partial_credit)' => 'partial_credit',
            'prompt_analitis_berjenjang' => 'partial_credit',
            'prompt_sangat_ketat_(strict_keyword_matching)' => 'strict_keyword',
            'prompt_sangat_ketat' => 'strict_keyword',
            'prompt_step_by_step_(tingkat_konsistensi_tertinggi)' => 'step_by_step',
            'prompt_step_by_step' => 'step_by_step',
            'custom_(gunakan_template_manual)' => 'custom',
        ];

        return $map[$normalized] ?? $normalized;
    }

    // =========================================================================
    // PRIVATE HELPERS
    // =========================================================================

    private static function getLogDisplayName(?int $userId, string $fallback): string
    {
        if ($userId === null || $userId <= 0) {
            return $fallback;
        }

        $userInfo = api_get_user_info($userId);
        if (!empty($userInfo['complete_name'])) {
            return (string) $userInfo['complete_name'];
        }

        return $fallback . ' #' . $userId;
    }

    private static function getExecutionLogContent(int $exeId, int $questionId): array
    {
        $content = [
            'question_text' => null,
            'answer_text'   => null,
        ];

        $trackTable = Database::get_main_table(TABLE_STATISTIC_TRACK_E_EXERCISES);
        $trackRes = Database::query("SELECT c_id FROM $trackTable WHERE exe_id = $exeId LIMIT 1");
        if (!Database::num_rows($trackRes)) {
            return $content;
        }

        $trackRow = Database::fetch_array($trackRes, 'ASSOC');
        $courseInfo = api_get_course_info_by_id($trackRow['c_id']);
        if (!$courseInfo) {
            return $content;
        }

        $question = Question::read($questionId, $courseInfo);
        if ($question) {
            $content['question_text'] = mb_substr(strip_tags((string) $question->question), 0, 1500);
        }

        $attemptTable = Database::get_main_table(TABLE_STATISTIC_TRACK_E_ATTEMPT);
        $attemptRes = Database::query(
            "SELECT answer FROM $attemptTable WHERE exe_id = $exeId AND question_id = $questionId LIMIT 1"
        );
        if (Database::num_rows($attemptRes)) {
            $attempt = Database::fetch_array($attemptRes, 'ASSOC');
            $content['answer_text'] = mb_substr(trim((string) ($attempt['answer'] ?? '')), 0, 2000);
        }

        return $content;
    }

    private static function writeExecutionLog(array $payload): void
    {
        self::ensureLogTable();
        $tbl = Database::get_main_table(self::LOG_TABLE);

        Database::insert($tbl, [
            'queue_id'      => $payload['queue_id'] ?? null,
            'exe_id'        => (int) ($payload['exe_id'] ?? 0),
            'question_id'   => (int) ($payload['question_id'] ?? 0),
            'student_id'    => (int) ($payload['student_id'] ?? 0),
            'teacher_id'    => !empty($payload['teacher_id']) ? (int) $payload['teacher_id'] : null,
            'student_name'  => $payload['student_name'] ?? null,
            'teacher_name'  => $payload['teacher_name'] ?? null,
            'question_text' => $payload['question_text'] ?? null,
            'answer_text'   => $payload['answer_text'] ?? null,
            'ai_answer'     => $payload['ai_answer'] ?? null,
            'status'        => (string) ($payload['status'] ?? 'error'),
            'error_message' => $payload['error_message'] ?? null,
            'provider'      => $payload['provider'] ?? null,
            'model'         => $payload['model'] ?? null,
            'retry_count'   => (int) ($payload['retry_count'] ?? 0),
            'start_date'    => $payload['start_date'] ?? null,
            'end_date'      => $payload['end_date'] ?? null,
            'created_at'    => api_get_utc_datetime(),
        ]);
    }

    private static function buildAiAnswerText(array $parsed, float $maxScore): string
    {
        $score = isset($parsed['score']) ? (float) $parsed['score'] : 0.0;
        $feedback = trim((string) ($parsed['feedback'] ?? ''));
        $parts = [
            'Score: ' . $score . ' / ' . $maxScore,
        ];

        if ($feedback !== '') {
            $parts[] = 'Feedback: ' . $feedback;
        }

        if (isset($parsed['confidence'])) {
            $parts[] = 'Confidence: ' . round((float) $parsed['confidence'] * 100) . ' %';
        }

        return implode("\n", $parts);
    }

    private static function buildPrompt(
        array $cfg,
        string $question,
        string $answer,
        float $maxScore,
        string $expectedAnswer = '',
        string $promptType = 'standard',
        string $questionPromptTemplate = ''
    ): string {
                $defaultTpl = "Anda adalah evaluator esai akademik yang ketat dan objektif.

SOAL:
{question_text}

JAWABAN EKSPEKTASI (kunci jawaban):
{expected_answer}

JAWABAN SISWA:
{student_answer}

LANGKAH EVALUASI:
1. Identifikasi ide pokok dari Jawaban Ekspektasi.
2. Identifikasi ide pokok dari Jawaban Siswa.
3. Bandingkan secara langsung apakah ide siswa sejajar dengan ekspektasi. Perhatikan struktur makna dan logika kalimatnya, BUKAN hanya keberadaan kata kunci. Jika siswa merangkai kata kunci dengan logika yang salah atau terbalik, berikan penalti yang besar.
4. Tentukan skor akhir (0-100) berdasarkan seberapa banyak informasi yang cocok dan logis.

RUBRIK SKOR:
- 100%: Semua ide pokok ada, logika benar, penjelasan lengkap.
- 75%: Sebagian besar ide pokok ada dan logika benar, ada 1-2 poin minor yang kurang.
- 50%: Hanya setengah ide pokok yang benar, atau ada kekeliruan logika signifikan.
- 25%: Hanya sedikit poin relevan, banyak yang salah atau tidak ada.
- 0%: Jawaban tidak relevan, kosong, atau logika sepenuhnya terbalik.

OUTPUT wajib JSON dengan SEMUA field berikut (jangan ada yang dilewati):
{
    \"confidence\": <nilai 0.0-1.0, WAJIB diisi>,
    \"score\": <angka 0-{max_score}>,
    \"feedback\": \"<komentar konstruktif untuk siswa, serta alasan skor yang diberikan, dan saran perbaikan>\"
}

Aturan confidence:
- 0.9-1.0: Jawaban SANGAT jelas benar atau SANGAT jelas salah
- 0.6-0.8: Jawaban cukup jelas tapi ada ambiguitas minor
- 0.3-0.5: Jawaban ambigu, bisa diinterpretasi dua cara
- 0.0-0.2: Sangat tidak yakin, jawaban ekspektasi tidak jelas

PENTING: confidence HARUS selalu ada di output JSON, tidak boleh dilewati.";

        $promptTemplates = self::getPromptTemplates();
        if ($questionPromptTemplate !== '') {
            $tpl = $questionPromptTemplate;
        } elseif ($promptType === 'custom') {
            $tpl = $questionPromptTemplate ?: ($cfg['prompt_template'] ?? $defaultTpl);
        } else {
            $tpl = $promptTemplates[$promptType] ?? $promptTemplates['standard'];
        }

        // Support semua format placeholder
        $repl = [
            // Format {{double curly}}
            '{{question}}'        => $question,
            '{{answer}}'          => $answer,
            '{{expected_answer}}' => $expectedAnswer ?: 'Tidak disediakan',
            '{{max_score}}'       => $maxScore,
            // Format {single curly} — dipakai di configuration.php
            '{question_text}'     => $question,
            '{student_answer}'    => $answer,
            '{expected_answer}'   => $expectedAnswer ?: 'Tidak disediakan',
            '{max_score}'         => $maxScore,
        ];

        $resolvedPrompt = strtr($tpl, $repl);

        $resolvedPrompt .= "\n\nATURAN SKALA NILAI WAJIB:\n"
            . "- Field score HARUS berupa nilai akhir pada skala soal 0-{$maxScore}.\n"
            . "- JANGAN mengembalikan skor persen 0-100 kecuali max_score soal memang 100.\n"
            . "- Jika penilaian internal memakai persen, konversi dulu: score = (persentase / 100) * {$maxScore}.\n"
            . "- Contoh: jika max_score 10 dan kualitas jawaban 85%, score harus 8.5, bukan 85.\n"
            . "- Contoh: jika max_score 5 dan kualitas jawaban 85%, score harus 4.25, bukan 85 atau 8.5.";

        return $resolvedPrompt;
    }

    private static function getPromptTemplates(): array
    {
        return [
                        'standard' => 'Anda adalah evaluator esai akademik yang ketat dan objektif.

SOAL:
{question_text}

JAWABAN EKSPEKTASI (kunci jawaban):
{expected_answer}

JAWABAN SISWA:
{student_answer}

LANGKAH EVALUASI:
1. Identifikasi ide pokok dari Jawaban Ekspektasi.
2. Identifikasi ide pokok dari Jawaban Siswa.
3. Bandingkan secara langsung apakah ide siswa sejajar dengan ekspektasi. Perhatikan struktur makna dan logika kalimatnya, BUKAN hanya keberadaan kata kunci. Jika siswa merangkai kata kunci dengan logika yang salah atau terbalik, berikan penalti yang besar.
4. Tentukan skor akhir (0-100) berdasarkan seberapa banyak informasi yang cocok dan logis.

RUBRIK SKOR:
- 100%: Semua ide pokok ada, logika benar, penjelasan lengkap.
- 75%: Sebagian besar ide pokok ada dan logika benar, ada 1-2 poin minor yang kurang.
- 50%: Hanya setengah ide pokok yang benar, atau ada kekeliruan logika signifikan.
- 25%: Hanya sedikit poin relevan, banyak yang salah atau tidak ada.
- 0%: Jawaban tidak relevan, kosong, atau logika sepenuhnya terbalik.

OUTPUT wajib JSON dengan SEMUA field berikut (jangan ada yang dilewati):
{
    "confidence": <nilai 0.0-1.0, WAJIB diisi>,
    "score": <angka 0-{max_score}>,
    "feedback": "<komentar konstruktif untuk siswa, serta alasan skor yang diberikan, dan saran perbaikan>"
}

Aturan confidence:
- 0.9-1.0: Jawaban SANGAT jelas benar atau SANGAT jelas salah
- 0.6-0.8: Jawaban cukup jelas tapi ada ambiguitas minor
- 0.3-0.5: Jawaban ambigu, bisa diinterpretasi dua cara
- 0.0-0.2: Sangat tidak yakin, jawaban ekspektasi tidak jelas

PENTING: confidence HARUS selalu ada di output JSON, tidak boleh dilewati.',
            'concept_strict' => 'Anda adalah sistem penilai esai akademik yang fokus murni pada kebenaran konsep faktual.

Soal:
{question_text}

Jawaban Ekspektasi:
{expected_answer}

Jawaban Siswa:
{student_answer}

Instruksi:
Fokus HANYA pada kebenaran fakta, logika, dan kata kunci yang ada di Jawaban Siswa dibandingkan Jawaban Ekspektasi. ABAIKAN kesalahan ejaan (typo), tata bahasa, atau struktur kalimat yang buruk. Jika inti maknanya benar dan mencakup poin ekspektasi, berikan nilai maksimal.

Nilai 0-{max_score} dan beri output JSON dan untuk confidence score 0-1 dengan format berikut:

{
  "score": number,
  "reasoning": "penjelasan singkat poin mana yang benar atau salah",
  "confidence": decimal
}',
            'partial_credit' => 'Anda adalah sistem penilai esai akademik yang sangat analitis.

Soal:
{question_text}

Jawaban Ekspektasi:
{expected_answer}

Jawaban Siswa:
{student_answer}

Instruksi:
Pecah Jawaban Ekspektasi menjadi beberapa poin inti secara internal. Periksa berapa banyak poin inti tersebut yang berhasil dijawab oleh siswa. Berikan nilai secara proporsional (parsial). Jika siswa hanya menjawab separuh poin dengan benar, berikan nilai sekitar setengah dari skor maksimal.

Nilai 0-{max_score} dan beri output JSON dan untuk confidence score 0-1 dengan format berikut:

{
  "score": number,
  "reasoning": "penjelasan singkat poin apa yang berhasil dan gagal dijawab siswa",
  "confidence": decimal
}',
            'strict_keyword' => 'Anda adalah asisten penilai ujian yang sangat ketat, kaku, dan deterministik.

Soal:
{question_text}

Jawaban Ekspektasi:
{expected_answer}

Jawaban Siswa:
{student_answer}

Instruksi:
Evaluasi Jawaban Siswa secara ketat berdasarkan informasi yang ADA di Jawaban Ekspektasi. Jika Jawaban Siswa melenceng, mengandung informasi yang salah, atau tidak memuat elemen kunci dari Jawaban Ekspektasi, berikan penalti skor yang besar. Jangan berasumsi.

Nilai 0-{max_score} dan beri output JSON dan untuk confidence score 0-1 dengan format berikut:

{
  "score": number,
  "reasoning": "penjelasan singkat kesalahan fatal atau kekurangan jawaban siswa",
  "confidence": decimal
}',
            'step_by_step' => 'Anda adalah evaluator esai akademik tingkat lanjut.

Soal:
{question_text}

Jawaban Ekspektasi:
{expected_answer}

Jawaban Siswa:
{student_answer}

Instruksi Evaluasi:
1. Identifikasi ide pokok dari Jawaban Ekspektasi.
2. Identifikasi ide pokok dari Jawaban Siswa.
3. Bandingkan secara langsung apakah ide siswa sejajar dengan ekspektasi.
4. Tentukan skor akhir (0-{max_score}) berdasarkan seberapa banyak informasi yang cocok.

Nilai 0-{max_score} dan beri output JSON dan untuk confidence score 0-1 dengan format berikut:

{
  "score": number,
  "reasoning": "langkah-langkah evaluasi singkat Anda hingga mencapai skor ini",
  "confidence": decimal
}',
        ];
    }

    private static function jsonOnlyPrompt(string $prompt, float $maxScore): string
    {
        return "Return ONLY compact JSON {\"score\": <number 0-$maxScore>, \"feedback\": \"text\", \"confidence\": <decimal 0-1>}. "
            . "The score must already be converted to the question maximum score, not a percentage unless the maximum score is 100.\n\n"
            . $prompt;
    }

    private static function extractProviderText(array $json): ?string
    {
        // Gemini
        if (isset($json['candidates']) && is_array($json['candidates'])) {
            $partsText = [];
            foreach ($json['candidates'] as $candidate) {
                if (empty($candidate['content']['parts']) || !is_array($candidate['content']['parts'])) {
                    continue;
                }
                foreach ($candidate['content']['parts'] as $part) {
                    if (isset($part['text']) && is_string($part['text'])) {
                        $partsText[] = $part['text'];
                    }
                }
            }
            if (!empty($partsText)) {
                return implode("\n", $partsText);
            }
        }

        // OpenAI / DeepSeek style
        if (isset($json['choices'][0]['message']['content'])) {
            $content = $json['choices'][0]['message']['content'];
            if (is_string($content)) {
                return $content;
            }
            if (is_array($content)) {
                $partsText = [];
                foreach ($content as $part) {
                    if (isset($part['text']) && is_string($part['text'])) {
                        $partsText[] = $part['text'];
                    }
                }
                if (!empty($partsText)) {
                    return implode("\n", $partsText);
                }
            }
        }

        if (isset($json['choices'][0]['text']) && is_string($json['choices'][0]['text'])) {
            return $json['choices'][0]['text'];
        }

        // Claude style
        if (isset($json['content']) && is_array($json['content'])) {
            $partsText = [];
            foreach ($json['content'] as $part) {
                if (isset($part['text']) && is_string($part['text'])) {
                    $partsText[] = $part['text'];
                }
            }
            if (!empty($partsText)) {
                return implode("\n", $partsText);
            }
        }

        return null;
    }

    private static function callProvider(array $cfg, string $prompt, float $maxScore): string
    {
        $provider = self::normalizeProvider((string) ($cfg['provider'] ?? 'gemini'));
        $model = trim((string) ($cfg['model'] ?? ''));
        if ($model === '') {
            $model = self::defaultModel($provider);
        }

        $endpoint = trim((string) ($cfg['endpoint'] ?? ''));
        if ($endpoint === '') {
            $endpoint = self::defaultEndpoint($provider, $model);
        }

        $apiKey = $cfg['api_key'] ?: getenv('CHAMILO_AI_EVAL_API_KEY');
        $temperature = $cfg['temperature'] ?? 0.2;
        $maxTokens = (int) ($cfg['max_output_tokens'] ?? 512);

        if (!$endpoint) {
            throw new Exception('AI endpoint not configured');
        }

        // Sama seperti Gemini: semua provider dipaksa JSON-only
        $prompt = self::jsonOnlyPrompt($prompt, $maxScore);

        $headers = [];
        $body = '';

        switch ($provider) {
            case 'openai':
            case 'deepseek':
            case 'custom':
                if (!$apiKey) {
                    throw new Exception('AI API key not configured');
                }

                $headers = [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $apiKey,
                ];

                $body = json_encode([
                    'model'       => $model,
                    'temperature' => $temperature,
                    'max_tokens'  => $maxTokens,
                    'messages'    => [
                        ['role' => 'system', 'content' => 'You are an academic essay evaluator. Respond in JSON only.'],
                        ['role' => 'user',   'content' => $prompt],
                    ],
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;

            case 'claude':
                if (!$apiKey) {
                    throw new Exception('AI API key not configured');
                }

                $headers = [
                    'Content-Type: application/json',
                    'x-api-key: ' . $apiKey,
                    'anthropic-version: 2023-06-01',
                ];

                $body = json_encode([
                    'model'       => $model,
                    'max_tokens'  => $maxTokens,
                    'temperature' => $temperature,
                    'messages'    => [
                        ['role' => 'user', 'content' => $prompt],
                    ],
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;

            case 'ollama':
                $headers = ['Content-Type: application/json'];

                $body = json_encode([
                    'model'       => $model,
                    'temperature' => $temperature,
                    'messages'    => [
                        ['role' => 'system', 'content' => 'You are an academic essay evaluator. Respond in JSON only.'],
                        ['role' => 'user',   'content' => $prompt],
                    ],
                    'stream'      => false,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;

            case 'gemini':
            default:
                if (!$apiKey) {
                    throw new Exception('AI API key not configured');
                }

                $headers = ['Content-Type: application/json'];
                $maxTokens = max(512, $maxTokens);

                $thinkingBudget = isset($cfg['thinking_budget'])
                    ? max(0, (int) $cfg['thinking_budget'])
                    : 0;

                if (false === strpos($endpoint, 'key=')) {
                    $endpoint .= (strpos($endpoint, '?') === false ? '?' : '&') . 'key=' . $apiKey;
                }

                $body = json_encode([
                    'contents' => [
                        ['role' => 'user', 'parts' => [['text' => $prompt]]],
                    ],
                    'generationConfig' => [
                        'temperature'      => (float) $temperature,
                        'maxOutputTokens'  => (int) $maxTokens,
                        'responseMimeType' => 'application/json',
                        'thinkingConfig'   => [
                            'thinkingBudget' => $thinkingBudget,
                        ],
                    ],
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
        }

        $ch = curl_init($endpoint);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, (int) ($cfg['timeout_seconds'] ?? 20));
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);

        if (isset($cfg['verify_ssl']) && !$cfg['verify_ssl']) {
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        }

        $response = curl_exec($ch);
        if ($response === false) {
            $err = curl_error($ch);
            curl_close($ch);
            throw new Exception('cURL error: ' . $err);
        }

        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode < 200 || $httpCode >= 300) {
            throw new Exception("HTTP $httpCode: $response");
        }

        return $response;
    }

    public static function isProviderReachable(?array $cfg = null): array
    {
        $cfg = $cfg ?: self::getConfig();
        if (!$cfg) {
            return [
                'reachable' => false,
                'message' => 'Konfigurasi AI evaluation belum aktif.',
            ];
        }

        $provider = self::normalizeProvider((string) ($cfg['provider'] ?? 'gemini'));
        $endpoint = trim((string) ($cfg['endpoint'] ?? ''));
        if ($endpoint === '') {
            $endpoint = self::defaultEndpoint($provider, trim((string) ($cfg['model'] ?? '')));
        }
        $apiKey   = $cfg['api_key'] ?: getenv('CHAMILO_AI_EVAL_API_KEY');

        if (!$endpoint || !$apiKey) {
            return [
                'reachable' => false,
                'message' => 'AI endpoint atau API key belum dikonfigurasi.',
            ];
        }

        if ('gemini' === $provider && false === strpos($endpoint, 'key=')) {
            $endpoint .= (strpos($endpoint, '?') === false ? '?' : '&') . 'key=' . $apiKey;
        }

        $ch = curl_init($endpoint);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_NOBODY, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'HEAD');
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);

        if (isset($cfg['verify_ssl']) && !$cfg['verify_ssl']) {
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        }

        $response = curl_exec($ch);
        if ($response === false) {
            $err = curl_error($ch);
            curl_close($ch);

            return [
                'reachable' => false,
                'message' => 'Provider AI offline atau tidak bisa diakses: ' . $err,
            ];
        }

        curl_close($ch);

        return [
            'reachable' => true,
            'message' => 'Provider AI reachable.',
        ];
    }

    private static function parseAiResult(string $raw, float $maxScore): array
    {
        $score = null;
        $feedback = '';
        $empty = false;
        $confidence = null;

        $json = json_decode($raw, true);

        // 🔥 HANDLE OLLAMA FORMAT
        if (is_array($json) && isset($json['message']['content'])) {
            $inner = $json['message']['content'];

            if (is_string($inner)) {
                $decodedInner = json_decode($inner, true);

                if (is_array($decodedInner)) {
                    $json = $decodedInner; // replace jadi JSON asli
                }
            }
        }

        if (is_array($json)) {
            $innerText = self::extractProviderText($json);
            if ($innerText !== null) {
                $parsed = self::decodeJsonFromText($innerText);
                if (is_array($parsed)) {
                    $json = $parsed;
                }
            }

            if (isset($json['score'])) {
                $score = self::normalizeAiScore((float) $json['score'], $maxScore);
            }

            $feedbackParts = [];
            if (isset($json['reasoning'])) {
                $feedbackParts[] = (string) $json['reasoning'];
            } elseif (isset($json['feedback'])) {
                $feedbackParts[] = (string) $json['feedback'];
            }

            if (isset($json['feedback']) && isset($json['reasoning']) && $json['feedback'] !== $json['reasoning']) {
                $feedbackParts = [(string) $json['feedback']];
            }

            if (!empty($json['missing_points']) && is_array($json['missing_points'])) {
                $missing = array_filter($json['missing_points']);
                if (!empty($missing)) {
                    $feedbackParts[] = "Poin yang belum terjawab: " . implode("; ", $missing);
                }
            }

            if (isset($json['confidence'])) {
                $confidence = (float) $json['confidence'];
            }

            if (!empty($feedbackParts)) {
                $feedback = implode("\n", $feedbackParts);
            }
        }

        if ($score === null) {
            if (preg_match('/["\']?score["\']?\s*[:=]\s*(-?\d+(?:\.\d+)?)/i', $raw, $m)) {
                $score = self::normalizeAiScore((float) $m[1], $maxScore);
            } else {
                $score = 0.0;
                $empty = true;
            }
        }

        if ($confidence === null) {
            if (preg_match('/"confidence"\s*:\s*([0-9.]+)/i', $raw, $m)) {
                $confidence = max(0.0, min(1.0, (float) $m[1]));
            }
        }

        if (!$feedback) {
            $feedback = mb_substr(strip_tags($raw), 0, 300);
        }

        return [
            'score'      => $score,
            'feedback'   => $feedback,
            'confidence' => $confidence,
            'empty'      => $empty,
        ];
    }

    private static function normalizeAiScore(float $rawScore, float $maxScore): float
    {
        $maxScore = (float) $maxScore;
        if ($maxScore <= 0) {
            return max(0.0, round($rawScore, 2));
        }

        $score = $rawScore;

        if ($rawScore > $maxScore) {
            if ($rawScore <= 10.0) {
                // AI sometimes returns a 0-10 grade even when the question uses another scale.
                $score = ($rawScore / 10.0) * $maxScore;
            } elseif ($rawScore <= 100.0) {
                // AI sometimes returns a percentage such as 85 for an 85% answer.
                $score = ($rawScore / 100.0) * $maxScore;
            }
        } elseif ($maxScore >= 50.0 && $rawScore <= 10.0 && floor($rawScore) != $rawScore) {
            // For 100-point questions, 8.5 is usually the model using a 0-10 scale.
            $score = ($rawScore / 10.0) * $maxScore;
        }

        return round(max(0.0, min($maxScore, $score)), 2);
    }

    private static function decodeJsonFromText(string $text): ?array
    {
        $clean = trim($text);
        if ($clean === '') {
            return null;
        }

        $clean = preg_replace('/```(?:json)?/i', '', $clean);
        $clean = trim($clean);

        $decoded = json_decode($clean, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        $start = null;
        $depth = 0;
        $len = strlen($clean);

        for ($i = 0; $i < $len; $i++) {
            $char = $clean[$i];
            if ($char === '{') {
                if ($depth === 0) {
                    $start = $i;
                }
                $depth++;
            } elseif ($char === '}') {
                if ($depth > 0) {
                    $depth--;
                    if ($depth === 0 && $start !== null) {
                        $chunk = substr($clean, $start, $i - $start + 1);
                        $decoded = json_decode($chunk, true);
                        if (is_array($decoded)) {
                            return $decoded;
                        }
                        $start = null;
                    }
                }
            }
        }

        return null;
    }

    private static function isTransientError(string $message): bool
    {
        $msg = strtolower($message);
        $keywords = [
            'cURL error',
            'could not resolve host',
            'failed to connect',
            'operation timed out',
            'timed out',
            'connection reset',
            'temporarily unavailable',
            'service unavailable',
            'gateway timeout',
            'http 429',
            'http 500',
            'http 502',
            'http 503',
            'http 504',
        ];

        foreach ($keywords as $kw) {
            if (strpos($msg, strtolower($kw)) !== false) {
                return true;
            }
        }

        return false;
    }

    private static function computeRetryDelaySeconds(int $retryCount, array $cfg): int
    {
        $base = max(5, (int) ($cfg['retry_delay_seconds'] ?? self::DEFAULT_RETRY_DELAY_SECONDS));
        $maxDelay = max($base, (int) ($cfg['max_retry_delay_seconds'] ?? self::DEFAULT_MAX_RETRY_DELAY_SECONDS));
        $delay = $base * (2 ** min(6, max(0, $retryCount)));

        return min($maxDelay, $delay);
    }

    private static function getMaxRetries(array $cfg): int
    {
        if (isset($cfg['max_retry_count'])) {
            return max(0, (int) $cfg['max_retry_count']);
        }

        if (isset($cfg['max_retries'])) {
            return max(0, (int) $cfg['max_retries']);
        }

        return 0;
    }

    private static function utcNowPlusSeconds(int $seconds): string
    {
        return gmdate('Y-m-d H:i:s', time() + max(0, $seconds));
    }

    private static function scheduleBackgroundWorker(): void
    {
        if (self::$backgroundWorkerScheduled || PHP_SAPI === 'cli') {
            return;
        }

        self::$backgroundWorkerScheduled = true;

        if (function_exists('ignore_user_abort')) {
            @ignore_user_abort(true);
        }

        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }

        if (function_exists('session_status') && PHP_SESSION_ACTIVE === session_status()) {
            @session_write_close();
        }

        register_shutdown_function([self::class, 'triggerBackgroundWorker']);
    }

    public static function startBackgroundWorker(): bool
    {
        self::triggerBackgroundWorker();

        return true;
    }

    private static function triggerBackgroundWorker(): void
    {
        if (self::$backgroundWorkerTriggered || PHP_SAPI === 'cli') {
            return;
        }

        self::$backgroundWorkerTriggered = true;

        $workerPath = api_get_path(WEB_CODE_PATH) . 'cron/ai_evaluation_process.php?source=queue';
        if (preg_match('#^https?://#i', $workerPath)) {
            $workerUrl = $workerPath;
        } else {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? ($_SERVER['SERVER_NAME'] ?? 'localhost');
            $workerUrl = $scheme . '://' . $host . $workerPath;
        }

        $parts = parse_url($workerUrl);

        if (empty($parts['host']) || empty($parts['path'])) {
            return;
        }

        $scheme = strtolower($parts['scheme'] ?? 'http');
        $host = $parts['host'];
        $port = isset($parts['port'])
            ? (int) $parts['port']
            : ('https' === $scheme ? 443 : 80);
        $path = $parts['path'] . (isset($parts['query']) ? '?' . $parts['query'] : '');
        $target = ('https' === $scheme ? 'ssl://' : 'tcp://') . $host . ':' . $port;

        $socket = @stream_socket_client($target, $errno, $errstr, 1, STREAM_CLIENT_CONNECT);
        if (false === $socket) {
            return;
        }

        stream_set_timeout($socket, 1);
        fwrite($socket, "GET {$path} HTTP/1.1\r\nHost: {$host}\r\nConnection: Close\r\n\r\n");
        fclose($socket);
    }
}
