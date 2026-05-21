# AI Evaluation — Dokumentasi Semua File

Ringkasan singkat setiap file dan perubahan/kustomisasi yang dibuat oleh plugin `ai_evaluation`.

| File | Path | Purpose | Key functions / classes | Perubahan terhadap Chamilo |
|---|---|---|---|---|
| AiEvaluationPlugin.php | [plugin/ai_evaluation/AiEvaluationPlugin.php](plugin/ai_evaluation/AiEvaluationPlugin.php) | Definisi plugin (metadata, settings, provider presets, model options) | `AiEvaluationPlugin` class, `getProviderOptions()`, `getProviderPresets()`, `getDefaultSettingsValues()`, `get_info()` | Menambah konfigurasi plugin dan UI helper (presets, model suggestions, Ollama discovery). Tidak mengganti core Chamilo, hanya registrasi plugin.
| plugin.php | [plugin/ai_evaluation/plugin.php](plugin/ai_evaluation/plugin.php) | Entry metadata untuk registrasi plugin di Chamilo | sets `$plugin_info`, injects small JS to sync `enabled` radio | Menyuntikkan sedikit JS pada halaman plugin list untuk memperbaiki pemilihan radio berdasarkan DB.
| start.php | [plugin/ai_evaluation/start.php](plugin/ai_evaluation/start.php) | Autoload / early hook untuk plugin saat dijalankan | `require_once 'lib/AiEvaluationLib.php'`, JS injection for configure page | Hook ringan: menambahkan JS saat halaman konfigurasi plugin dibuka; memuat library plugin.
| install.php | [plugin/ai_evaluation/install.php](plugin/ai_evaluation/install.php) | Skrip instalasi plugin (membuat tabel, extra fields) | SQL create table `ai_evaluation_queue` & `ai_evaluation_log`; ExtraField creation for question: `ai_eval`, `expected_answer`, `ai_prompt_style`, `ai_prompt_template`, `ai_auto_grade` | Menambahkan tabel DB (queue + log) dan beberapa extra fields untuk soal; memperluas skema data Chamilo untuk mendukung AI grading.
| uninstall.php | [plugin/ai_evaluation/uninstall.php](plugin/ai_evaluation/uninstall.php) | Skrip uninstall plugin | Drops `ai_evaluation_queue` table | Menghapus tabel queue saja (menjaga extra fields agar data soal tidak hilang).
| OLLAMA_SETUP.md | [plugin/ai_evaluation/OLLAMA_SETUP.md](plugin/ai_evaluation/OLLAMA_SETUP.md) | Panduan setup Ollama lokal untuk provider Ollama | Instalasi Ollama, `ollama pull`, endpoint, troubleshooting, normalisasi skor | Dokumentasi tambahan — tidak mengubah Chamilo.
| lib/AiEvaluationLib.php | [plugin/ai_evaluation/lib/AiEvaluationLib.php](plugin/ai_evaluation/lib/AiEvaluationLib.php) | Inti logika plugin: queue, processing engine, provider integration, parsing, UI helpers | `AiEvaluationLib` class dengan metode utama: `ensureTable()`, `ensureLogTable()`, `getConfig()`, `queue()`, `getStatus()`, `getResult()`, `renderStatusBadge()`, `renderResult()`, `processOne()`, `processBatch()`, `callProvider()`, `parseAiResult()`, `normalizeAiScore()`, `getExpectedAnswer()`, `saveExpectedAnswer()`, `triggerBackgroundWorker()` | Perubahan fungsi: menambah mekanisme penilaian AI tanpa memodifikasi file core; menulis skor/komentar ke tabel attempt/track saat `ai_auto_grade` aktif; menambah tabel & kolom baru di DB.
| lang/Indonesian.php | [plugin/ai_evaluation/lang/Indonesian.php](plugin/ai_evaluation/lang/Indonesian.php) | Terjemahan bahasa Indonesia untuk plugin | array `$strings` berisi label, help text (provider, model, endpoint, api_key, temperature, dll.) | Menambahkan berkas bahasa untuk UI plugin (tidak mengubah core language files).
| lang/english.php | [plugin/ai_evaluation/lang/english.php](plugin/ai_evaluation/lang/english.php) | English translations for the plugin | array `$strings` with labels and help texts | Menambahkan berkas bahasa (en) untuk plugin.
| AiEvaluation_FEATURES.md | [plugin/ai_evaluation/AiEvaluation_FEATURES.md](plugin/ai_evaluation/AiEvaluation_FEATURES.md) | Dokumentasi fitur & ringkasan fungsi (dibuat oleh tim) | Tabel fitur, fungsi, path dan perubahan Chamilo | Dokumentasi internal plugin.
| patches/ | [plugin/ai_evaluation/patches/](plugin/ai_evaluation/patches/) | (Opsional) kumpulan patch ringkas yang dibuat selama review | berbagai `.patch` files (AiEvaluationLib.php.patch, plugin.php.patch, dll.) | Draft patch/ringkasan; tidak diperlukan untuk operasi plugin, hanya untuk review/CI.

---

Catatan ringkas implementasi teknis:
- Storage: plugin menambah dua tabel utama: `ai_evaluation_queue` (menyimpan job) dan `ai_evaluation_log` (arsip eksekusi). Kolom tambahan seperti `ai_score`, `confidence_score`, `raw_response`, `next_attempt_at`, `last_error_at`, `retry_count` ditambahkan.
- Workflow: saat jawaban siswa disubmit, `AiEvaluationLib::queue()` membuat job; background worker (`processOne()`/`processBatch()`) memproses job, memanggil `callProvider()` lalu `parseAiResult()`; hasil disimpan dan dapat meng-update marks/teacher_comment di tabel attempt jika `ai_auto_grade` aktif dan confidence cukup tinggi.
- Provider: multi-provider integration — Gemini, OpenAI, Claude, DeepSeek, Ollama, plus `custom` (OpenAI-compatible). Plugin memaksa JSON-only output dan menyediakan normalisasi hasil.
- Safety: retry exponential backoff, transient error detection, recovery for stuck jobs.

Jika Anda ingin, saya bisa:
- Menambahkan potongan kode lengkap tiap fungsi besar ke file ini.
- Menghasilkan unified diffs (patch) yang berisi perubahan baris-per-baris terhadap file Chamilo core (berguna untuk PR).