<?php
/* For licensing terms, see /license.txt */

/**
 * AI Evaluation helper library — PLUGIN VERSION.
 *
 * Lokasi file : plugin/ai_evaluation/lib/AiEvaluationLib.php
 *
 * Cara pakai dari core Chamilo:
 *   require_once api_get_path(SYS_PLUGIN_PATH).'ai_evaluation/lib/AiEvaluationLib.php';
 *
 * Provides queue management and provider-agnostic API calling
 * for free-answer question evaluation.
 */
class AiEvaluationLib
{
    public const TABLE = 'ai_evaluation_queue';

    // =========================================================================
    // BOOTSTRAP
    // =========================================================================

    /**
     * Ensure queue table exists (idempotent, safe to call on every request).
     */
    public static function ensureTable(): void
    {
        $tbl = Database::get_main_table(self::TABLE);

        $sql = "CREATE TABLE IF NOT EXISTS $tbl (
            id            INT AUTO_INCREMENT PRIMARY KEY,
            exe_id        INT NOT NULL,
            question_id   INT NOT NULL,
            student_id    INT NOT NULL,
            status        VARCHAR(20)    NOT NULL DEFAULT 'pending',
            provider      VARCHAR(40)    DEFAULT NULL,
            requested_at  DATETIME       NOT NULL,
            started_at    DATETIME       DEFAULT NULL,
            completed_at  DATETIME       DEFAULT NULL,
            ai_score      DECIMAL(10,2)  DEFAULT NULL,
            ai_feedback   TEXT           NULL,
            raw_response  LONGTEXT       NULL,
            error_message TEXT           NULL,
            retry_count   INT            NOT NULL DEFAULT 0,
            UNIQUE KEY uq_exe_question (exe_id, question_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

        Database::query($sql);

        // Idempotent: tambah kolom expected_answer jika belum ada
        $check = Database::query("SHOW COLUMNS FROM $tbl LIKE 'expected_answer'");
        if (!Database::num_rows($check)) {
            Database::query(
                "ALTER TABLE $tbl ADD COLUMN expected_answer TEXT NULL AFTER student_id"
            );
        }
    }

    // =========================================================================
    // CONFIGURATION
    // =========================================================================

    /**
     * Returns global AI configuration array or null if disabled.
     */
    public static function getConfig(): ?array
    {
        $cfg = api_get_configuration_value('ai_evaluation');
        if (!$cfg || empty($cfg['enabled'])) {
            return null;
        }
        return $cfg;
    }

    // =========================================================================
    // QUEUE MANAGEMENT
    // =========================================================================

    /**
     * Schedule AI evaluation for a question attempt.
     * Safe to call multiple times — skips if already queued.
     */
    public static function queue(
        int $exeId,
        int $questionId,
        int $studentId,
        float $maxScore
    ): void {
        if (!self::getConfig()) {
            return;
        }

        self::ensureTable();
        $tbl = Database::get_main_table(self::TABLE);

        $exists = Database::select('id', $tbl, [
            'where' => ['exe_id = ? AND question_id = ?' => [$exeId, $questionId]],
            'limit' => 1,
        ]);

        if ($exists) {
            return;
        }

        // Ambil expected_answer dari extra field soal
        $expectedAnswer = self::getExpectedAnswer($questionId);

        Database::insert($tbl, [
            'exe_id'          => $exeId,
            'question_id'     => $questionId,
            'student_id'      => $studentId,
            'status'          => 'pending',
            'provider'        => self::getConfig()['provider'] ?? null,
            'requested_at'    => api_get_utc_datetime(),
            'retry_count'     => 0,
            'expected_answer' => $expectedAnswer,
        ]);
    }

    /**
     * Get queue status row for a given exe/question, or null.
     */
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

    /**
     * Get final AI result (score + feedback) for a completed evaluation.
     * Returns null jika belum completed.
     */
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

    /**
     * Render badge HTML berdasarkan status antrian.
     * Bisa dipanggil langsung dari exercise_show.php.
     */
    public static function renderStatusBadge(int $exeId, int $questionId): string
    {
        $row = self::getStatus($exeId, $questionId);

        if (!$row) {
            return '';
        }

        $badges = [
            'pending'   => '<span class="badge badge-warning">⏳ Menunggu Penilaian AI</span>',
            'running'   => '<span class="badge badge-info">🔄 Sedang Dinilai AI</span>',
            'completed' => '<span class="badge badge-success">✅ Selesai Dinilai AI</span>',
            'error'     => '<span class="badge badge-danger">❌ Gagal, Perlu Review Manual</span>',
        ];

        return $badges[$row['status']] ?? $badges['pending'];
    }

    /**
     * Render hasil penilaian AI (skor + feedback).
     * Bisa dipanggil langsung dari exercise_show.php.
     */
    public static function renderResult(int $exeId, int $questionId, float $maxScore): string
    {
        $result = self::getResult($exeId, $questionId);
        $row    = self::getStatus($exeId, $questionId);

        if (!$row) {
            return '';
        }

        $html = self::renderStatusBadge($exeId, $questionId);

        if ($row['status'] === 'completed' && $result) {
            $html .= '
            <div style="border-left:4px solid #28a745; padding:10px; margin-top:8px; background:#f9fff9; border-radius:4px;">
                <strong>🤖 Hasil Penilaian AI</strong><br>
                Skor : <b>' . htmlspecialchars((string)$result['score']) . '</b> / ' . htmlspecialchars((string)$maxScore) . '<br>
                <div style="margin-top:6px;">' . nl2br(htmlspecialchars($result['feedback'])) . '</div>
            </div>';
        }

        if ($row['status'] === 'error') {
            $html .= '
            <div style="border-left:4px solid #dc3545; padding:10px; margin-top:8px; background:#fff5f5; border-radius:4px;">
                ⚠️ AI tidak dapat menilai jawaban ini. Silakan nilai secara manual.
            </div>';
        }

        return $html;
    }

    // =========================================================================
    // PROCESS ENGINE
    // =========================================================================

    /**
     * Process one pending item (called by cron / exercise_result.php).
     */
    public static function processOne(): bool
    {
        $cfg = self::getConfig();
        if (!$cfg) {
            return false;
        }

        self::ensureTable();
        $tbl  = Database::get_main_table(self::TABLE);
        $debug = (PHP_SAPI === 'cli'
            && isset($_SERVER['argv'])
            && in_array('--debug', $_SERVER['argv']));

        // Ambil 1 item pending tertua
        $row = Database::select('*', $tbl, [
            'where' => ['status = ?' => ['pending']],
            'order' => 'requested_at ASC',
            'limit' => 1,
        ]);

        if (empty($row)) {
            return false;
        }

        $item = array_shift($row);

        if (empty($item) || empty($item['id'])) {
            if ($debug) {
                echo "[AI-EVAL] Warning: could not extract queue row. Skipping.\n";
            }
            return false;
        }

        // Transisi ke status running
        self::transitionToRunning($tbl, $item, $debug);

        try {
            // Ambil konteks course dari track_e_exercises
            $trackTable = Database::get_main_table(TABLE_STATISTIC_TRACK_E_EXERCISES);
            $exeId      = (int) $item['exe_id'];
            $qId        = (int) $item['question_id'];

            $trackRes = Database::query(
                "SELECT c_id, exe_exo_id FROM $trackTable WHERE exe_id = $exeId LIMIT 1"
            );
            if (!Database::num_rows($trackRes)) {
                throw new Exception("Exercise tracking row not found for exe_id=$exeId");
            }

            $trackRow   = Database::fetch_array($trackRes, 'ASSOC');
            $courseInfo = api_get_course_info_by_id($trackRow['c_id']);
            if (!$courseInfo) {
                throw new Exception("Course info not found for c_id={$trackRow['c_id']}");
            }

            // Load soal
            $question = Question::read($qId, $courseInfo);
            if (!$question || $question->type != FREE_ANSWER) {
                throw new Exception('Question not found or not free-answer');
            }

            // Ambil jawaban siswa
            $attemptTable = Database::get_main_table(TABLE_STATISTIC_TRACK_E_ATTEMPT);
            $res = Database::query(
                "SELECT answer, marks FROM $attemptTable
                 WHERE exe_id = $exeId AND question_id = $qId LIMIT 1"
            );
            if (!Database::num_rows($res)) {
                throw new Exception('Attempt answer not found');
            }

            $attempt       = Database::fetch_array($res, 'ASSOC');
            $studentAnswer = trim($attempt['answer']);
            $maxScore      = $question->weighting > 0
                ? $question->weighting
                : ($cfg['default_max_score'] ?? 10);

            // Trim konten agar tidak melebihi token limit
            $qText = mb_substr(strip_tags($question->question), 0, 1500);
            $aText = mb_substr($studentAnswer, 0, 2000);

            // Ambil expected answer (dari queue atau extra field)
            $expectedAnswer = !empty($item['expected_answer'])
                ? $item['expected_answer']
                : self::getExpectedAnswer($qId);

            // Normalisasi & validasi expected answer
            $expectedAnswer = self::normalizeExpectedAnswer($expectedAnswer);

            // Build prompt
            $retryCount = (int) ($item['retry_count'] ?? 0);
            $prompt     = $retryCount > 0
                ? "Return ONLY JSON {\"score\": <0-{$maxScore}>, \"feedback\": \"short advice\"}. Q: $qText A: $aText"
                : self::buildPrompt($cfg, $qText, $aText, $maxScore, $expectedAnswer);

            // Panggil AI provider
            $apiResult = self::callProvider($cfg, $prompt);

            // Parse response
            $parsed = self::parseAiResult($apiResult, $maxScore);

            // Tentukan status final
            $statusFinal = !empty($parsed['empty']) ? 'error' : 'completed';
            $errorMsg    = !empty($parsed['empty']) ? 'AI returned no evaluative content' : null;

            // Retry jika kosong dan belum max retry
            if (!empty($parsed['empty']) && $retryCount < 2) {
                Database::update($tbl, [
                    'status'        => 'pending',
                    'error_message' => 'Empty response, retrying (attempt ' . ($retryCount + 1) . ')',
                    'retry_count'   => $retryCount + 1,
                ], ['id = ?' => [$item['id']]]);

                if ($debug) {
                    echo "[AI-EVAL] Empty response -> requeued (retry #" . ($retryCount + 1) . ")\n";
                }
                return true;
            }

            // Fallback heuristik lokal jika masih kosong
            if (!empty($parsed['empty']) && $retryCount >= 2 && !empty($cfg['fallback_local'])) {
                $local           = self::localHeuristicEvaluate($qText, $aText, $maxScore);
                $parsed['score'] = $local['score'];
                $parsed['feedback'] = $local['feedback'];
                $statusFinal     = 'completed';
                $errorMsg        = 'Used local heuristic fallback';
            }

            // Simpan hasil ke queue
            self::saveQueueResult($tbl, $item['id'], $statusFinal, $parsed, $apiResult, $errorMsg, $retryCount, $debug);

            // Simpan ke teacher_comment dan marks jika completed
            if ($statusFinal === 'completed') {
                $teacherComment = '<p>[Reviewed by AI]</p>' . "\n"
                    . '<p>' . htmlspecialchars($parsed['feedback']) . '</p>';

                Database::update(
                    $attemptTable,
                    [
                        'teacher_comment' => $teacherComment,
                        'marks'           => $parsed['score'],
                    ],
                    ['exe_id = ? AND question_id = ?' => [$exeId, $qId]]
                );

                if ($debug) {
                    echo "[AI-EVAL] Score={$parsed['score']} saved for exe=$exeId q=$qId\n";
                }
            }
        } catch (Exception $e) {
            Database::update($tbl, [
                'status'        => 'error',
                'error_message' => $e->getMessage(),
                'completed_at'  => api_get_utc_datetime(),
            ], ['id = ?' => [$item['id']]]);

            if ($debug) {
                echo "[AI-EVAL] Error: " . $e->getMessage() . "\n";
            }
        }

        return true;
    }

    // =========================================================================
    // EXPECTED ANSWER
    // =========================================================================

    /**
     * Ambil expected answer dari extra field soal.
     */
    public static function getExpectedAnswer(int $questionId): string
    {
        $extraFieldValue = new ExtraFieldValue('question');
        $val = $extraFieldValue->get_values_by_handler_and_field_variable(
            $questionId,
            'expected_answer'
        );
        return $val['value'] ?? '';
    }

    /**
     * Simpan expected answer ke extra field soal.
     */
    public static function saveExpectedAnswer(int $questionId, string $value): void
    {
        $extraField = new ExtraFieldValue('question');
        $extraField->save([
            'item_id'  => $questionId,
            'variable' => 'expected_answer',
            'value'    => $value,
        ]);
    }

    /**
     * Normalisasi expected answer — strip HTML, trim whitespace.
     */
    private static function normalizeExpectedAnswer(string $answer): string
    {
        return trim(strip_tags($answer));
    }

    // =========================================================================
    // NORMALISASI & VALIDASI OUTPUT AI
    // =========================================================================

    /**
     * Normalisasi skor ke range 0 - maxScore.
     */
    public static function normalizeScore(float $score, float $maxScore): float
    {
        // Handle kasus AI return skor dalam skala berbeda
        // Misal: AI return 8.5 tapi maxScore = 100 → scale up
        if ($maxScore > 10 && $score <= 10 && $score > 0) {
            $score = ($score / 10) * $maxScore;
        }

        $score = max(0, min($maxScore, $score));
        return round($score, 2);
    }

    /**
     * Validasi response AI — pastikan ada score dan feedback.
     */
    public static function validateAIResponse(array $response): bool
    {
        if (!isset($response['score']) || !isset($response['feedback'])) {
            return false;
        }
        if (!is_numeric($response['score'])) {
            return false;
        }
        if (empty(trim($response['feedback']))) {
            return false;
        }
        return true;
    }

    // =========================================================================
    // PRIVATE HELPERS
    // =========================================================================

    /**
     * Transisi status queue item dari pending ke running.
     */
    private static function transitionToRunning(string $tbl, array $item, bool $debug): void
    {
        Database::update($tbl, [
            'status'     => 'running',
            'started_at' => api_get_utc_datetime(),
        ], ['id = ?' => [$item['id']]]);

        // Fallback raw SQL jika ORM tidak berhasil
        $checkRow = Database::select('status', $tbl, [
            'where' => ['id = ?' => [$item['id']]],
            'limit' => 1,
        ]);

        if ($checkRow && $checkRow[0]['status'] === 'pending') {
            $idInt = (int) $item['id'];
            Database::query(
                "UPDATE $tbl SET status='running', started_at='"
                    . api_get_utc_datetime()
                    . "' WHERE id=$idInt"
            );
            if ($debug) {
                echo "[AI-EVAL] Fallback transition to running applied for id=$idInt\n";
            }
        }
    }

    /**
     * Simpan hasil AI ke tabel queue.
     */
    private static function saveQueueResult(
        string $tbl,
        int $id,
        string $statusFinal,
        array $parsed,
        string $apiResult,
        ?string $errorMsg,
        int $retryCount,
        bool $debug
    ): void {
        $res = Database::update($tbl, [
            'status'        => $statusFinal,
            'completed_at'  => api_get_utc_datetime(),
            'ai_score'      => $parsed['score'],
            'ai_feedback'   => $parsed['feedback'],
            'raw_response'  => $apiResult,
            'error_message' => $errorMsg,
            'retry_count'   => $retryCount,
        ], ['id = ?' => [$id]]);

        // Fallback raw SQL jika ORM gagal
        if (!$res) {
            $sql = "UPDATE $tbl SET
                status='" . Database::escape_string($statusFinal) . "',
                completed_at='" . api_get_utc_datetime() . "',
                ai_score='" . (float)$parsed['score'] . "',
                ai_feedback='" . Database::escape_string($parsed['feedback']) . "',
                error_message=" . ($errorMsg ? "'" . Database::escape_string($errorMsg) . "'" : 'NULL') . "
                WHERE id=$id";
            Database::query($sql);

            if ($debug) {
                echo "[AI-EVAL] Fallback completion update executed for id=$id\n";
            }
        }
    }

    /**
     * Build prompt untuk dikirim ke AI provider.
     */
    private static function buildPrompt(
        array $cfg,
        string $question,
        string $answer,
        float $maxScore,
        string $expectedAnswer = ''
    ): string {
        // Template default sudah include expected_answer
        $defaultTpl = "Evaluate the student's answer based on the expected answer.\n"
            . "Question: {{question}}\n"
            . "Expected Answer: {{expected_answer}}\n"
            . "Student Answer: {{answer}}\n"
            . "Max Score: {{max_score}}\n"
            . "Return ONLY JSON: {\"score\": <number 0-{{max_score}}>, \"feedback\": \"brief explanation\"}";

        $tpl = $cfg['prompt_template'] ?? $defaultTpl;

        // Trim lebih agresif untuk Gemini
        $isGemini = strtolower($cfg['provider'] ?? 'gemini') === 'gemini';
        $qMax     = $isGemini ? 200 : 1000;
        $aMax     = $isGemini ? 300 : 1500;
        $eMax     = $isGemini ? 150 : 500;

        $repl = [
            '{{question}}'         => mb_substr(strip_tags($question), 0, $qMax),
            '{{answer}}'           => mb_substr($answer, 0, $aMax),
            '{{expected_answer}}'  => mb_substr($expectedAnswer, 0, $eMax) ?: 'Not provided',
            '{{max_score}}'        => $maxScore,
            '{{maxScore}}'         => $maxScore,
        ];

        return strtr($tpl, $repl);
    }

    /**
     * Call the configured AI provider and return raw string response.
     */
    private static function callProvider(array $cfg, string $prompt): string
    {
        $provider   = strtolower($cfg['provider'] ?? 'gemini');
        $endpoint   = $cfg['endpoint'] ?? '';
        $apiKey     = $cfg['api_key'] ?: getenv('CHAMILO_AI_EVAL_API_KEY');
        $temperature = $cfg['temperature'] ?? 0.2;
        $maxTokens  = $cfg['max_output_tokens'] ?? 512;

        if (!$endpoint || !$apiKey) {
            throw new Exception('AI endpoint or API key not configured');
        }

        $headers = [];
        $body    = '';

        switch ($provider) {
            case 'openai':
                $headers = [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $apiKey,
                ];
                $body = json_encode([
                    'model'       => $cfg['model'] ?? 'gpt-4o-mini',
                    'temperature' => $temperature,
                    'max_tokens'  => $maxTokens,
                    'messages'    => [
                        ['role' => 'system', 'content' => 'You are an educational assessment assistant.'],
                        ['role' => 'user',   'content' => $prompt],
                    ],
                ]);
                break;

            case 'claude':
                $headers = [
                    'Content-Type: application/json',
                    'x-api-key: ' . $apiKey,
                    'anthropic-version: 2023-06-01',
                ];
                $body = json_encode([
                    'model'       => $cfg['model'] ?? 'claude-3-haiku-20240307',
                    'max_tokens'  => $maxTokens,
                    'temperature' => $temperature,
                    'messages'    => [
                        ['role' => 'user', 'content' => $prompt],
                    ],
                ]);
                break;

            case 'deepseek':
                $headers = [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $apiKey,
                ];
                $body = json_encode([
                    'model'       => $cfg['model'] ?? 'deepseek-chat',
                    'temperature' => $temperature,
                    'max_tokens'  => $maxTokens,
                    'messages'    => [
                        ['role' => 'user', 'content' => $prompt],
                    ],
                ]);
                break;

            case 'gemini':
            default:
                $headers = ['Content-Type: application/json'];
                if (false === strpos($endpoint, 'key=')) {
                    $endpoint .= (strpos($endpoint, '?') === false ? '?' : '&') . 'key=' . $apiKey;
                }
                $forceJson = !isset($cfg['enforce_json']) || $cfg['enforce_json'];
                if ($forceJson) {
                    $prompt = "Return ONLY compact JSON like {\"score\": <number>, \"feedback\": \"text\"}. "
                        . "Do not add explanations.\n\n" . $prompt;
                }
                $body = json_encode([
                    'contents'        => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                    'generationConfig' => [
                        'temperature'     => (float) $temperature,
                        'maxOutputTokens' => (int) $maxTokens,
                    ],
                ]);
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
            throw new Exception("HTTP $httpCode response: $response");
        }

        return $response;
    }

    /**
     * Extract score & feedback dari raw AI response (best effort).
     */
    private static function parseAiResult(string $raw, float $maxScore): array
    {
        $score    = null;
        $feedback = '';
        $empty    = false;
        $json     = json_decode($raw, true);

        if (is_array($json)) {
            // Handle Gemini nested response
            if (isset($json['candidates'][0]['content']['parts'][0]['text'])) {
                $inner = $json['candidates'][0]['content']['parts'][0]['text'];
                $inner = preg_replace('/```json\s*/', '', $inner);
                $inner = preg_replace('/```\s*$/', '', $inner);
                $inner = trim($inner);

                $jsonInner = json_decode($inner, true);
                if (is_array($jsonInner)) {
                    $json = $jsonInner;
                } else {
                    // Coba extract JSON dari teks embed
                    if (preg_match('/\{[^{}]*"score"[^{}]*\}/', $inner, $matches)) {
                        $jsonInner = json_decode($matches[0], true);
                        if (is_array($jsonInner)) {
                            $json = $jsonInner;
                        }
                    }
                }
            }

            if (isset($json['score'])) {
                $score = (float) $json['score'];
                // Normalisasi skor jika perlu (scale mismatch)
                $score = self::normalizeScore($score, $maxScore);
            }

            if (isset($json['feedback'])) {
                $feedback = (string) $json['feedback'];
            }

            // Deteksi response kosong
            if (
                !isset($json['score']) && !isset($json['feedback'])
                && isset($json['candidates'])
                && !preg_match('/\{\s*"score"/i', $raw)
            ) {
                $empty = true;
            }
        }

        // Fallback regex untuk score
        if ($score === null) {
            if (preg_match('/score\s*[:=]\s*(\d+(?:\.\d+)?)/i', $raw, $m)) {
                $score = self::normalizeScore((float) $m[1], $maxScore);
            } else {
                $score = 0.0;
            }
        }

        // Fallback feedback
        if (!$feedback) {
            if (
                strpos($raw, 'MAX_TOKENS') !== false
                && strpos($raw, 'candidates') !== false
            ) {
                $feedback = 'AI model response truncated (MAX_TOKENS). No evaluation content.';
                $empty    = true;
            } else {
                $feedback = mb_substr(strip_tags($raw), 0, 500);
            }
        }

        return [
            'score'    => $score,
            'feedback' => $feedback,
            'empty'    => $empty,
        ];
    }

    /**
     * Simple keyword overlap heuristic fallback.
     * Digunakan ketika provider AI gagal setelah max retry.
     */
    private static function localHeuristicEvaluate(
        string $question,
        string $answer,
        float $maxScore
    ): array {
        $qWords = array_unique(
            array_filter(preg_split('/[^a-z0-9]+/i', strtolower($question)))
        );
        $aWords = array_unique(
            array_filter(preg_split('/[^a-z0-9]+/i', strtolower($answer)))
        );

        if (!$qWords || !$aWords) {
            return ['score' => 0, 'feedback' => 'Heuristic: insufficient content.'];
        }

        $common  = array_intersect($qWords, $aWords);
        $ratio   = count($common) / max(1, count($qWords));
        $score   = self::normalizeScore(round($ratio * $maxScore, 2), $maxScore);
        $missing = array_slice(array_diff($qWords, $aWords), 0, 6);

        $feedback = 'Heuristic fallback: overlap ' . count($common) . '/' . count($qWords)
            . ($missing ? '. Consider: ' . implode(', ', $missing) : '');

        return ['score' => $score, 'feedback' => $feedback];
    }
}
