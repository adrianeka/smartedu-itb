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
            requested_at  DATETIME      NOT NULL,
            started_at    DATETIME      DEFAULT NULL,
            completed_at  DATETIME      DEFAULT NULL,
            ai_score      DECIMAL(10,2) DEFAULT NULL,
            ai_feedback   TEXT          NULL,
            raw_response  LONGTEXT      NULL,
            error_message TEXT          NULL,
            retry_count   INT           NOT NULL DEFAULT 0,
            UNIQUE KEY uq_exe_question (exe_id, question_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

        Database::query($sql);
    }

    // =========================================================================
    // CONFIGURATION
    // =========================================================================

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

        Database::insert($tbl, [
            'exe_id'       => $exeId,
            'question_id'  => $questionId,
            'student_id'   => $studentId,
            'status'       => 'pending',
            'provider'     => self::getConfig()['provider'] ?? null,
            'requested_at' => api_get_utc_datetime(),
            'retry_count'  => 0,
        ]);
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

    public static function processOne(): bool
    {
        $cfg = self::getConfig();
        if (!$cfg) {
            return false;
        }

        self::ensureTable();
        $tbl   = Database::get_main_table(self::TABLE);
        $debug = (PHP_SAPI === 'cli' && in_array('--debug', $_SERVER['argv'] ?? []));

        $row = Database::select('*', $tbl, [
            'where' => ['status = ?' => ['pending']],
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

        // Transisi ke running
        Database::update($tbl, [
            'status'     => 'running',
            'started_at' => api_get_utc_datetime(),
        ], ['id = ?' => [$item['id']]]);

        try {
            $exeId = (int) $item['exe_id'];
            $qId   = (int) $item['question_id'];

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
            $retryCount     = (int) ($item['retry_count'] ?? 0);

            $prompt = $retryCount > 0
                ? "Return ONLY JSON {\"score\": <0-$maxScore>, \"feedback\": \"brief\"}. Q: $qText A: $aText"
                : self::buildPrompt($cfg, $qText, $aText, $maxScore, $expectedAnswer);

            $apiResult = self::callProvider($cfg, $prompt);
            $parsed    = self::parseAiResult($apiResult, $maxScore);

            // Retry jika response kosong
            if (!empty($parsed['empty']) && $retryCount < 2) {
                Database::update($tbl, [
                    'status'        => 'pending',
                    'error_message' => 'Empty response, retry #' . ($retryCount + 1),
                    'retry_count'   => $retryCount + 1,
                ], ['id = ?' => [$item['id']]]);
                return true;
            }

            $statusFinal = empty($parsed['empty']) ? 'completed' : 'error';
            $errorMsg    = empty($parsed['empty']) ? null : 'AI returned no content after max retries';

            // Simpan ke queue
            Database::update($tbl, [
                'status'        => $statusFinal,
                'completed_at'  => api_get_utc_datetime(),
                'ai_score'      => $parsed['score'],
                'ai_feedback'   => $parsed['feedback'],
                'raw_response'  => $apiResult,
                'error_message' => $errorMsg,
                'retry_count'   => $retryCount,
            ], ['id = ?' => [$item['id']]]);

            // Simpan skor ke attempt jika completed
            if ($statusFinal === 'completed') {
                $teacherComment = '<p>[Reviewed by AI]</p>'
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

    // =========================================================================
    // PRIVATE HELPERS
    // =========================================================================

    private static function buildPrompt(
        array $cfg,
        string $question,
        string $answer,
        float $maxScore,
        string $expectedAnswer = ''
    ): string {
        $defaultTpl = "Anda adalah evaluator esai akademik tingkat lanjut.
Soal: {question_text}
Jawaban Ekspektasi: {expected_answer}
Jawaban Siswa: {student_answer}
Instruksi Evaluasi:
Identifikasi ide pokok dari Jawaban Ekspektasi.
Identifikasi ide pokok dari Jawaban Siswa.
Bandingkan secara langsung apakah ide siswa sejajar dengan ekspektasi. Perhatikan struktur makna dan logika kalimatnya, BUKAN hanya keberadaan kata kunci. Jika siswa merangkai kata kunci dengan logika yang salah atau terbalik, berikan penalti yang besar.
Tentukan skor akhir (0-{max_score}) berdasarkan seberapa banyak informasi yang cocok dan logis. dan jangan takut untuk memberikan skor rendah jika jawaban siswa tidak memenuhi ekspektasi, bahkan jika ada beberapa kata kunci yang cocok.
Nilai 0-{max_score} dan beri output JSON dan untuk confidence score 0-1 dengan format berikut: { \"score\": number, \"reasoning\": \"langkah-langkah evaluasi singkat Anda hingga mencapai skor ini\", \"confidence\": decimal }
";

        $tpl  = $cfg['prompt_template'] ?? $defaultTpl;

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

        return strtr($tpl, $repl);
    }

    private static function callProvider(array $cfg, string $prompt): string
    {
        $provider    = strtolower($cfg['provider'] ?? 'gemini');
        $endpoint    = $cfg['endpoint'] ?? '';
        $apiKey      = $cfg['api_key'] ?: getenv('CHAMILO_AI_EVAL_API_KEY');
        $temperature = $cfg['temperature'] ?? 0.2;
        $maxTokens   = $cfg['max_output_tokens'] ?? 512;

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
                        ['role' => 'system', 'content' => 'You are an academic essay evaluator. Respond in JSON only.'],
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
                    'messages'    => [['role' => 'user', 'content' => $prompt]],
                ]);
                break;

            case 'gemini':
            default:
                $headers = ['Content-Type: application/json'];
                if (false === strpos($endpoint, 'key=')) {
                    $endpoint .= (strpos($endpoint, '?') === false ? '?' : '&') . 'key=' . $apiKey;
                }
                $prompt = "Return ONLY compact JSON {\"score\": <number>, \"feedback\": \"text\"}. No explanation outside JSON.\n\n" . $prompt;
                $body   = json_encode([
                    'contents'         => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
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
            throw new Exception("HTTP $httpCode: $response");
        }

        return $response;
    }

    private static function parseAiResult(string $raw, float $maxScore): array
    {
        $score    = null;
        $feedback = '';
        $empty    = false;
        $json     = json_decode($raw, true);

        if (is_array($json)) {
            // Handle Gemini nested response
            if (isset($json['candidates'][0]['content']['parts'][0]['text'])) {
                $inner  = preg_replace('/```json\s*|```\s*$/', '', $json['candidates'][0]['content']['parts'][0]['text']);
                $parsed = json_decode(trim($inner), true);
                if (is_array($parsed)) {
                    $json = $parsed;
                } elseif (preg_match('/\{[^{}]*"score"[^{}]*\}/', trim($inner), $m)) {
                    $json = json_decode($m[0], true) ?: $json;
                }
            }

            if (isset($json['score'])) {
                $score = max(0.0, min((float) $maxScore, (float) $json['score']));
            }
            // Support field 'feedback' dan 'reasoning' (dari prompt configuration.php)
            if (isset($json['reasoning'])) {
                $feedback = (string) $json['reasoning'];
            } elseif (isset($json['feedback'])) {
                $feedback = (string) $json['feedback'];
            }

            if (!isset($json['score']) && isset($json['candidates'])) {
                $empty = true;
            }
        }

        // Fallback regex score
        if ($score === null) {
            if (preg_match('/score\s*[:=]\s*(\d+(?:\.\d+)?)/i', $raw, $m)) {
                $score = max(0.0, min((float) $maxScore, (float) $m[1]));
            } else {
                $score = 0.0;
                $empty = true;
            }
        }

        if (!$feedback) {
            $feedback = mb_substr(strip_tags($raw), 0, 300);
        }

        return [
            'score'    => $score,
            'feedback' => $feedback,
            'empty'    => $empty,
        ];
    }
}