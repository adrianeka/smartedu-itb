<?php

/* For licensing terms, see /license.txt */

/**
 * AI Evaluation helper library.
 * Provides queue management and provider-agnostic API calling for free-answer question evaluation.
 */
class AiEvaluationLib
{
    public const TABLE = 'ai_evaluation_queue';

    /** Ensure queue table exists (simple runtime bootstrap, idempotent). */
    public static function ensureTable(): void
    {
        $tbl = Database::get_main_table(self::TABLE);
        $sql = "CREATE TABLE IF NOT EXISTS $tbl (\n            id INT AUTO_INCREMENT PRIMARY KEY,\n            exe_id INT NOT NULL,\n            question_id INT NOT NULL,\n            student_id INT NOT NULL,\n            status VARCHAR(20) NOT NULL DEFAULT 'pending',\n            provider VARCHAR(40) DEFAULT NULL,\n            requested_at DATETIME NOT NULL,\n            started_at DATETIME DEFAULT NULL,\n            completed_at DATETIME DEFAULT NULL,\n            ai_score DECIMAL(10,2) DEFAULT NULL,\n            ai_feedback TEXT NULL,\n            raw_response LONGTEXT NULL,\n            error_message TEXT NULL,\n            UNIQUE KEY uq_exe_question (exe_id, question_id)\n        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        Database::query($sql);
        // Add retry_count column if it doesn't exist (idempotent)
        $check = Database::query("SHOW COLUMNS FROM $tbl LIKE 'retry_count'");
        if (!Database::num_rows($check)) {
            Database::query("ALTER TABLE $tbl ADD COLUMN retry_count INT NOT NULL DEFAULT 0 AFTER error_message");
        }
    }

    /** Get queue status row for a given exe/question or null. */
    public static function getStatus(int $exeId, int $questionId)
    {
        if (!self::getConfig()) {
            return null;
        }
        self::ensureTable();
        $tbl = Database::get_main_table(self::TABLE);
        $rows = Database::select('*', $tbl, [
            'where' => [ 'exe_id = ? AND question_id = ?' => [$exeId, $questionId] ],
            'limit' => 1,
        ]);
        if ($rows) {
            return $rows[0];
        }
        return null;
    }

    /** Returns global configuration array or null if disabled. */
    public static function getConfig()
    {
        $cfg = api_get_configuration_value('ai_evaluation');
        if (!$cfg || empty($cfg['enabled'])) {
            return null;
        }
        return $cfg;
    }

    /** Schedule AI evaluation for a question attempt if not already queued. */
    public static function queue(int $exeId, int $questionId, int $studentId, float $maxScore): void
    {
        if (!self::getConfig()) {
            return; // disabled
        }
        self::ensureTable();
        $tbl = Database::get_main_table(self::TABLE);
        $exists = Database::select('id', $tbl, [
            'where' => [
                'exe_id = ? AND question_id = ?' => [$exeId, $questionId],
            ],
            'limit' => 1,
        ]);
        if ($exists) {
            return;
        }
        Database::insert($tbl, [
            'exe_id' => $exeId,
            'question_id' => $questionId,
            'student_id' => $studentId,
            'status' => 'pending',
            'provider' => self::getConfig()['provider'] ?? null,
            'requested_at' => api_get_utc_datetime(),
            'retry_count' => 0,
        ]);
    }

    /** Process one pending item (called by cron). */
    public static function processOne(): bool
    {
        $cfg = self::getConfig();
        if (!$cfg) {
            return false;
        }
        self::ensureTable();
        $tbl = Database::get_main_table(self::TABLE);
        $row = Database::select('*', $tbl, [
            'where' => ['status = ?' => ['pending']],
            'order' => 'requested_at ASC',
            'limit' => 1,
        ]);
        if (empty($row)) {
            return false; // nothing to do
        }
        // Database::select returns array keyed by id or iid, so use array_shift
        $debug = (PHP_SAPI === 'cli' && isset($_SERVER['argv']) && in_array('--debug', $_SERVER['argv']));
        if ($debug) { echo '[AI-EVAL] Raw select result: '.json_encode($row)."\n"; }
        $item = array_shift($row);
    if (empty($item) || empty($item['id'])) {
            if ($debug) {
                echo "[AI-EVAL] Warning: could not extract queue row data. Skipping.\n";
            }
            return false;
        }
        // $debug already defined
        $updateRes = Database::update($tbl, [
            'status' => 'running',
            'started_at' => api_get_utc_datetime(),
        ], ['id = ?' => [$item['id']]]);
        if ($debug) {
            echo "[AI-EVAL] Attempted to set status=running for id {$item['id']} (exe={$item['exe_id']} q={$item['question_id']}) result=".var_export($updateRes,true)."\n";
        }
        // Re-read row to confirm transition
        $checkRow = Database::select('*', $tbl, [
            'where' => ['id = ?' => [$item['id']]],
            'limit' => 1,
        ]);
        if ($checkRow && $checkRow[0]['status'] === 'pending') {
            // Fallback raw SQL update
            $idInt = (int)$item['id'];
            Database::query("UPDATE $tbl SET status='running', started_at='".api_get_utc_datetime()."' WHERE id=$idInt");
            $checkRow2 = Database::select('status', $tbl, ['where' => ['id = ?' => [$idInt]], 'limit' => 1]);
            if ($debug) {
                echo "[AI-EVAL] Fallback update applied. New status=".($checkRow2?$checkRow2[0]['status']:'?')."\n";
            }
            if ($checkRow2 && $checkRow2[0]['status'] === 'pending') {
                if ($debug) { echo "[AI-EVAL] Could not transition row to running; aborting.\n"; }
                return true; // avoid infinite loop, but count as processed to move on
            }
        }

        try {
            // Need course context: get c_id + exercise id from track_e_exercises
            $trackTable = Database::get_main_table(TABLE_STATISTIC_TRACK_E_EXERCISES);
            $exeId = (int)$item['exe_id'];
            $qId = (int)$item['question_id'];
            $trackRes = Database::query("SELECT c_id, exe_exo_id FROM $trackTable WHERE exe_id = $exeId LIMIT 1");
            if (!Database::num_rows($trackRes)) {
                throw new Exception('Exercise tracking row not found for exe_id='.$exeId);
            }
            $trackRow = Database::fetch_array($trackRes, 'ASSOC');
            $courseInfo = api_get_course_info_by_id($trackRow['c_id']);
            if (!$courseInfo) {
                throw new Exception('Course info not found for c_id='.$trackRow['c_id']);
            }
            $question = Question::read($qId, $courseInfo);
            if (!$question || $question->type != FREE_ANSWER) {
                throw new Exception('Question not found or not free-answer');
            }
            // Retrieve the student's answer from track_e_attempt table.
            $attemptTable = Database::get_main_table(TABLE_STATISTIC_TRACK_E_ATTEMPT);
            $sql = "SELECT answer, marks FROM $attemptTable WHERE exe_id = $exeId AND question_id = $qId LIMIT 1";
            $res = Database::query($sql);
            if (!Database::num_rows($res)) {
                throw new Exception('Attempt answer not found');
            }
            $attempt = Database::fetch_array($res, 'ASSOC');
            $studentAnswer = trim($attempt['answer']);
            $maxScore = $question->weighting > 0 ? $question->weighting : ($cfg['default_max_score'] ?? 10);
            // Trim very long question/answer to keep within token limits
            $qText = mb_substr(strip_tags($question->question), 0, 1500);
            $aText = mb_substr($studentAnswer, 0, 2000);
            $retryCount = isset($item['retry_count']) ? (int)$item['retry_count'] : 0;
            $prompt = self::buildPrompt($cfg, $qText, $aText, $maxScore);
            if ($retryCount > 0) {
                // Simplify prompt on retries to encourage concise JSON output
                $prompt = "Return ONLY JSON {\"score\": <0-{$maxScore}>, \"feedback\": \"short advice\"}. Q: $qText A: $aText";
            }
            $apiResult = self::callProvider($cfg, $prompt);
            $parsed = self::parseAiResult($apiResult, $maxScore);
            // Save AI suggestion into queue row
            $statusFinal = !empty($parsed['empty']) ? 'error' : 'completed';
            $errorMsg = !empty($parsed['empty']) ? 'AI returned no evaluative content' : null;
            // Retry mechanism if empty and retry_count < 2
            $retryCount = isset($item['retry_count']) ? (int)$item['retry_count'] : 0;
            if (!empty($parsed['empty']) && $retryCount < 2) {
                Database::update($tbl, [
                    'status' => 'pending',
                    'error_message' => 'Empty/truncated response, retrying (attempt '.($retryCount+1).')',
                    'retry_count' => $retryCount + 1,
                ], ['id = ?' => [$item['id']]]);
                if ($debug) { echo "[AI-EVAL] Empty response -> requeued (retry #".($retryCount+1).")\n"; }
                return true; // count as processed this cycle
            }
            // Local heuristic fallback if still empty after retries and config flag set
            if (!empty($parsed['empty']) && $retryCount >= 2 && !empty($cfg['fallback_local'])) {
                $local = self::localHeuristicEvaluate($qText, $aText, $maxScore);
                $parsed['score'] = $local['score'];
                $parsed['feedback'] = $local['feedback'];
                $statusFinal = 'completed';
                $errorMsg = 'Used local heuristic fallback';
            }
            $resComplete = Database::update($tbl, [
                'status' => $statusFinal,
                'completed_at' => api_get_utc_datetime(),
                'ai_score' => $parsed['score'],
                'ai_feedback' => $parsed['feedback'],
                'raw_response' => $apiResult,
                'error_message' => $errorMsg,
                'retry_count' => $retryCount,
            ], ['id = ?' => [$item['id']]]);
            if ($debug) { echo "[AI-EVAL] Completion update result=".var_export($resComplete,true)."\n"; }
            if (!$resComplete) {
                // Fallback raw SQL
                $idInt = (int)$item['id'];
                $sql = "UPDATE $tbl SET status='".$statusFinal."', completed_at='".api_get_utc_datetime()."', ai_score='".$parsed['score']."', ai_feedback='".Database::escape_string($parsed['feedback'])."', error_message=".($errorMsg?"'".Database::escape_string($errorMsg)."'":"NULL")." WHERE id=$idInt";
                Database::query($sql);
                if ($debug) { echo "[AI-EVAL] Fallback completion update executed.\n"; }
            }
            // Store AI feedback in teacher_comment and marks (pending validation)
            if ($statusFinal === 'completed') {
                // Format feedback dengan flag yang lebih sederhana
                $teacherComment = '<p>[Reviewed by AI]</p>' . "\n" . '<p>' . $parsed['feedback'] . '</p>';

                // Update both teacher_comment and marks
                Database::update(
                    $attemptTable,
                    [
                        'teacher_comment' => $teacherComment,
                        'marks' => $parsed['score'] // Set skor AI langsung ke marks untuk form 'Assign a grade'
                    ],
                    ['exe_id = ? AND question_id = ?' => [$exeId, $qId]]
                );
                if ($debug) { echo "[AI-EVAL] Teacher comment and score stored for exe=$exeId q=$qId (score: {$parsed['score']}).\n"; }
            } else {
                if ($debug) { echo "[AI-EVAL] Skipped storing teacher comment due to empty AI content.\n"; }
            }
        } catch (Exception $e) {
            Database::update($tbl, [
                'status' => 'error',
                'error_message' => $e->getMessage(),
                'completed_at' => api_get_utc_datetime(),
            ], ['id = ?' => [$item['id']]]);
            if ($debug) { echo "[AI-EVAL] Error: ".$e->getMessage()."\n"; }
        }

        return true;
    }

    /** Build provider-agnostic prompt text. */
    private static function buildPrompt(array $cfg, string $question, string $answer, $maxScore): string
    {
        $tpl = $cfg['prompt_template'] ?? 'Evaluate the answer. Question: {{question}} Answer: {{answer}}';
        
        // Aggressively trim content for Gemini to avoid MAX_TOKENS
        $qText = strip_tags($question);
        $aText = $answer;
        
        // If using Gemini, keep it very short to avoid MAX_TOKENS issues
        if (strtolower($cfg['provider'] ?? 'gemini') === 'gemini') {
            $qText = mb_substr($qText, 0, 200); // Much shorter for Gemini
            $aText = mb_substr($aText, 0, 300);  // Much shorter for Gemini
        } else {
            $qText = mb_substr($qText, 0, 1000);
            $aText = mb_substr($aText, 0, 1500);
        }
        
        $repl = [
            '{{question}}' => $qText,
            '{{answer}}' => $aText,
            '{{max_score}}' => $maxScore,
            '{{maxScore}}' => $maxScore,
        ];
        return strtr($tpl, $repl);
    }

    /** Call the configured provider and return raw string response. */
    private static function callProvider(array $cfg, string $prompt): string
    {
        $provider = strtolower($cfg['provider'] ?? 'gemini');
        $endpoint = $cfg['endpoint'] ?? '';
        $apiKey = $cfg['api_key'] ?: getenv('CHAMILO_AI_EVAL_API_KEY');
        if (!$endpoint || !$apiKey) {
            throw new Exception('AI endpoint or API key not configured');
        }
        $temperature = $cfg['temperature'] ?? 0.2;
        $maxTokens = $cfg['max_output_tokens'] ?? 512;
        $headers = [];
        $body = '';
        switch ($provider) {
            case 'openai':
                $headers = [
                    'Content-Type: application/json',
                    'Authorization: Bearer '.$apiKey,
                ];
                $body = json_encode([
                    'model' => $cfg['model'] ?? 'gpt-4o-mini',
                    'temperature' => $temperature,
                    'max_tokens' => $maxTokens,
                    'messages' => [
                        ['role' => 'system', 'content' => 'You are an educational assessment assistant.'],
                        ['role' => 'user', 'content' => $prompt],
                    ],
                ]);
                break;
            case 'claude':
                $headers = [
                    'Content-Type: application/json',
                    'x-api-key: '.$apiKey,
                    'anthropic-version: 2023-06-01',
                ];
                $body = json_encode([
                    'model' => $cfg['model'] ?? 'claude-3-haiku-20240307',
                    'max_tokens' => $maxTokens,
                    'temperature' => $temperature,
                    'messages' => [
                        ['role' => 'user', 'content' => $prompt],
                    ],
                ]);
                break;
            case 'deepseek':
                $headers = [
                    'Content-Type: application/json',
                    'Authorization: Bearer '.$apiKey,
                ];
                $body = json_encode([
                    'model' => $cfg['model'] ?? 'deepseek-chat',
                    'temperature' => $temperature,
                    'max_tokens' => $maxTokens,
                    'messages' => [
                        ['role' => 'user', 'content' => $prompt],
                    ],
                ]);
                break;
            case 'gemini':
            default:
                $headers = [ 'Content-Type: application/json' ];
                if (false === strpos($endpoint, 'key=')) {
                    $endpoint .= (strpos($endpoint, '?') === false ? '?' : '&').'key='.$apiKey;
                }
                $forceJson = !isset($cfg['enforce_json']) || $cfg['enforce_json'];
                if ($forceJson) {
                    $prompt = "Return ONLY compact JSON like {\"score\": <number>, \"feedback\": \"text\"}. Max score={{max_score}}. Do not add explanations.\n\n".$prompt;
                }
                $body = json_encode([
                    'contents' => [[ 'role' => 'user', 'parts' => [['text' => $prompt]]]],
                    'generationConfig' => [
                        'temperature' => (float)$temperature,
                        'maxOutputTokens' => (int)$maxTokens,
                    ],
                ]);
                break;
        }

        $ch = curl_init($endpoint);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, (int)($cfg['timeout_seconds'] ?? 20));
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        // Optional SSL verification control: set ai_evaluation['verify_ssl'] = false to bypass (not recommended for production)
        if (isset($cfg['verify_ssl']) && !$cfg['verify_ssl']) {
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        }
        $response = curl_exec($ch);
        if ($response === false) {
            $err = curl_error($ch);
            curl_close($ch);
            throw new Exception('cURL error: '.$err);
        }
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($httpCode < 200 || $httpCode >= 300) {
            throw new Exception('HTTP '.$httpCode.' response: '.$response);
        }
        return $response;
    }

    /** Extract score & feedback from raw response (best effort). */
    private static function parseAiResult(string $raw, float $maxScore): array
    {
        $score = null; $feedback = '';
        $json = json_decode($raw, true);
        $empty = false;
        if (is_array($json)) {
            if (isset($json['candidates'][0]['content']['parts'][0]['text'])) {
                $inner = $json['candidates'][0]['content']['parts'][0]['text'];
                
                // Clean markdown code blocks from the response
                $inner = preg_replace('/```json\s*/', '', $inner);
                $inner = preg_replace('/```\s*$/', '', $inner);
                $inner = trim($inner);
                
                $jsonInner = json_decode($inner, true);
                if (is_array($jsonInner)) {
                    $json = $jsonInner;
                } else {
                    // Try to extract JSON from text if it's embedded
                    if (preg_match('/\{[^{}]*"score"[^{}]*\}/', $inner, $matches)) {
                        $jsonInner = json_decode($matches[0], true);
                        if (is_array($jsonInner)) {
                            $json = $jsonInner;
                        }
                    }
                }
            }
            if (isset($json['score'])) {
                $score = (float)$json['score'];
            }
            if (isset($json['feedback'])) {
                $feedback = (string)$json['feedback'];
            }
            // Detect missing text parts entirely
            if (!isset($json['score']) && !isset($json['feedback']) && isset($json['candidates']) && !preg_match('/\{\s*"score"/i', $raw)) {
                $empty = true;
            }
        }
        if ($score === null) {
            if (preg_match('/score\s*[:=]\s*(\d+(?:\.\d+)?)/i', $raw, $m)) {
                $score = (float)$m[1];
            } else {
                $score = 0.0;
            }
        }
        if ($score > $maxScore) { $score = $maxScore; }
        if ($score < 0) { $score = 0; }
        if (!$feedback) {
            // If Gemini returned empty candidates (e.g. safety or token limit), provide diagnostic message.
            if (strpos($raw, 'MAX_TOKENS') !== false && strpos($raw, 'candidates') !== false && strpos($raw, 'parts') !== false) {
                $feedback = 'AI model response truncated (MAX_TOKENS) and provided no evaluation content.';
                $empty = true;
            } else {
                $feedback = substr(strip_tags($raw), 0, 500);
            }
        }
        return ['score' => $score, 'feedback' => $feedback, 'empty' => $empty];
    }

    /** Simple keyword overlap heuristic fallback used when provider returns empty. */
    private static function localHeuristicEvaluate(string $question, string $answer, float $maxScore): array
    {
        $qWords = array_unique(array_filter(preg_split('/[^a-z0-9]+/i', strtolower($question))));
        $aWords = array_unique(array_filter(preg_split('/[^a-z0-9]+/i', strtolower($answer))));
        if (!$qWords || !$aWords) {
            return ['score' => 0, 'feedback' => 'Heuristic: insufficient content.'];
        }
        $common = array_intersect($qWords, $aWords);
        $ratio = count($common) / max(1, count($qWords));
        $score = round($ratio * $maxScore, 2);
        if ($score > $maxScore) { $score = $maxScore; }
        $missing = array_slice(array_diff($qWords, $aWords), 0, 6);
        $feedback = 'Heuristic fallback: overlap '.count($common).'/'.count($qWords).($missing ? '. Consider: '.implode(', ', $missing) : '');
        return ['score' => $score, 'feedback' => $feedback];
    }
}
