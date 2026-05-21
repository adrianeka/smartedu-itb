# Dokumentasi Pengembang — Plugin `ai_evaluation`

Tujuan: dokumentasi lengkap agar pengembang selanjutnya cepat paham struktur, alur, dan cara mengembangkan plugin `ai_evaluation`.

Isi dokumen ini:

- Ikhtisar plugin
- Panduan instalasi & konfigurasi
- Arsitektur dan alur pemrosesan
- Skema database dan perubahan terhadap Chamilo
- Dokumentasi file-per-file (path, tujuan, fungsi utama)
- Integrasi provider AI dan cara menambah provider baru
- Cara menjalankan worker/manual processing dan debugging
- Troubleshooting umum
- Keamanan, privasi, dan pembersihan data
- Petunjuk kontribusi untuk dev selanjutnya

---

## Ikhtisar

`ai_evaluation` adalah plugin Chamilo yang menambahkan kemampuan penilaian esai otomatis menggunakan model AI (Google Gemini, OpenAI, Claude, DeepSeek, Ollama lokal, dan provider custom OpenAI-compatible). Plugin ini:

- Mengantri jawaban siswa untuk dievaluasi oleh AI (`ai_evaluation_queue`).
- Menyimpan log eksekusi pada `ai_evaluation_log`.
- Menyediakan opsi extra field pada pertanyaan: `ai_eval`, `expected_answer`, `ai_prompt_style`, `ai_prompt_template`, `ai_auto_grade`.
- Opsional: menerapkan auto-grade ke tabel attempt/track Chamilo ketika confidence memadai.

Dirancang agar tidak mengubah file core Chamilo; semua fungsi diletakkan di folder plugin.

## Quick Start (admin)

1. Salin folder `plugin/ai_evaluation` ke server Chamilo (sudah ada di repo).
2. Login sebagai admin Chamilo.
3. Install plugin via halaman plugin atau jalankan `install.php` plugin.
4. Konfigurasi provider di `Plugin settings > AI Essay Evaluation`:
   - `Provider`: pilih salah satu (Gemini, OpenAI, Claude, DeepSeek, Ollama, Custom)
   - `Model`, `Endpoint`, `API Key`, `Temperature`, `Max Output Tokens`, `Timeout`.
5. Pastikan `OLLAMA` jika dipilih tersedia di network (`http://localhost:11434` biasanya).
6. Uji dengan submission esai pada course yang berisi pertanyaan bertipe essay.

## Instalasi & Uninstall

- `install.php` membuat tabel dan menambahkan extra fields. Perhatikan hak akses DB.
- `uninstall.php` hanya menghapus tabel `ai_evaluation_queue` (extra fields dipertahankan agar data soal tidak hilang).

Jika perlu mengulang instalasi pada lingkungan dev: backup DB, jalankan uninstall, lalu install lagi.

## Arsitektur & Alur Kerja

1. Saat siswa submit jawaban tipe essay, plugin (via hook atau integrasi ExtraField) memanggil `AiEvaluationLib::queue()` untuk membuat job di `ai_evaluation_queue`.
2. Background worker (`AiEvaluationLib::processOne()`/`processBatch()`) mengambil job, memanggil `AiEvaluationLib::callProvider()` sesuai provider, lalu mem-parsing hasil via `parseAiResult()`.
3. Hasil diekstrak: `ai_score`, `confidence_score`, `feedback_text`, `raw_response`.
4. Jika `ai_auto_grade` diaktifkan dan confidence cukup, plugin akan memperbarui `track_e_attempt.marks` dan record terkait, serta menulis entri log ke `ai_evaluation_log`.
5. Jika gagal transient, plugin menerapkan retry/backoff dan mencatat error.

Diagram singkat (textual):

Submission -> `ai_evaluation_queue` -> Worker -> Provider API -> Parse -> Simpan hasil -> (Opsional) Update Chamilo attempt/track

## Skema Database

- `ai_evaluation_queue` (inti):
  - `id` INT PK
  - `question_id` INT
  - `attempt_id` INT
  - `user_id` INT
  - `ai_score` FLOAT NULL
  - `confidence_score` FLOAT NULL
  - `raw_response` TEXT
  - `status` ENUM('pending','processing','done','error')
  - `next_attempt_at` DATETIME NULL
  - `retry_count` INT
  - `last_error_at` DATETIME NULL
  - `created_at` DATETIME
  - `updated_at` DATETIME

- `ai_evaluation_log` (arsip): menyimpan snapshot hasil, waktu, dan meta-request/response.

Perubahan terhadap Chamilo:

- Menambah tabel di DB (tidak mengubah tabel core langsung). Namun pada saat auto-grade aktif, plugin menulis ke `track_e_attempt.marks` dan memicu perhitungan ulang pada `track_e_exercises` (mengubah data core secara runtime, bukan skema).

## File-per-file (ringkasan)

Berikut daftar file penting beserta penjelasan, fungsi utama, dan lokasi.

- `plugin/ai_evaluation/AiEvaluationPlugin.php`
  - Tujuan: definisi plugin, metadata, helper untuk opsi provider/model.
  - Fungsi penting: `getProviderPresets()`, `getModelOptions()`, `getDefaultSettingsValues()`, `get_info()`.
  - Catatan: gunakan fungsi ini untuk menambah preset provider atau opsi default.

- `plugin/ai_evaluation/plugin.php`
  - Tujuan: registrasi plugin dan kecil JS helper untuk UI.
  - Isi: variabel `$plugin_info` dan injeksi JS untuk memperbaiki radio buttons.

- `plugin/ai_evaluation/start.php`
  - Tujuan: autoload library pada runtime; mengeksekusi hooking awal.
  - Isi: `require_once 'lib/AiEvaluationLib.php'` dan logika kecil untuk page-specific JS injeksi.

- `plugin/ai_evaluation/install.php`
  - Tujuan: membuat tabel `ai_evaluation_queue`, `ai_evaluation_log` dan menambahkan ExtraFields ke question.
  - Periksa: skrip membuat ExtraFieldOption untuk pilihan prompt style.

- `plugin/ai_evaluation/uninstall.php`
  - Tujuan: hapus tabel queue; tidak menghapus extra fields agar data aman.

- `plugin/ai_evaluation/OLLAMA_SETUP.md`
  - Tujuan: panduan setup Ollama lokal; berisi contoh `curl` dan rekomendasi model.

- `plugin/ai_evaluation/lib/AiEvaluationLib.php`
  - Tujuan: inti logika plugin — queueing, processing, parsing, provider abstraction, rendering status.
  - Fungsi utama (ringkas):
    - `ensureTable()` / `ensureLogTable()` — buat/cek tabel DB.
    - `getConfig()` — baca pengaturan plugin.
    - `queue($questionId, $attemptId, $userId)` — enqueue job.
    - `getStatus($jobId)` / `getResult($jobId)` — ambil status/result.
    - `renderStatusBadge($job)` / `renderResult($job)` — helper UI.
    - `processOne()` / `processBatch($limit)` — worker utama.
    - `callProvider($provider, $payload)` — panggil provider sesuai konfigurasi.
    - `parseAiResult($raw)` — ekstraksi nilai, confidence, dan feedback.
    - `normalizeAiScore($rawScore, $maxScore)` — normalisasi skor sesuai bobot soal.
    - `saveExpectedAnswer()` / `getExpectedAnswer()` — manajemen expected answer extra field.
    - `triggerBackgroundWorker()` — helper untuk memicu worker (non-blocking jika tersedia).

  - Catatan pengembangan:
    - Jaga agar `callProvider()` tetap terpisah per provider untuk memudahkan penambahan.
    - `parseAiResult()` mengandalkan format JSON yang distandarisasi oleh prompt.

- `plugin/ai_evaluation/lang/Indonesian.php` dan `lang/english.php`
  - Tujuan: string UI. Tambah entri jika menambah opsi baru.

- `plugin/ai_evaluation/AiEvaluation_FEATURES.md`
  - Ringkasan fitur dan perubahan; bisa dijadikan ikhtisar untuk product.

## Menambah / Mengubah Provider AI

1. Di `AiEvaluationLib::callProvider()` tambahkan case baru untuk provider Anda.
2. Pastikan membuat adaptasi untuk header/auth dan body sesuai API provider.
3. Buat `parseAiResult()` handling yang sesuai atau map ke output JSON umum: `{ "score": <number>, "confidence": <0-1>, "feedback": "..." }`.
4. Tambahkan opsi di `AiEvaluationPlugin::getProviderPresets()` untuk memperlihatkan default endpoint/model jika perlu.

## Menjalankan Worker & Debugging

- Cara manual (PHP CLI):

```bash
php plugin/ai_evaluation/worker.php --once
```

- Cron: buat cron job dengan interval sesuai kebutuhan untuk memproses queue.
- Debugging: aktifkan log DB `ai_evaluation_log` dan periksa `raw_response` + `last_error_at`.
- Untuk memaksa reprocess: ubah status job menjadi `pending` dan set `next_attempt_at` ke sekarang.

## Contoh Prompt Standar

Pedoman: prompt harus memaksa output JSON terstruktur. Contoh minimal:

```
You are an essay grading assistant. Return a JSON object with keys: score, confidence, feedback.
Max score: {{max_score}}.
Answer: {{student_answer}}
Expected: {{expected_answer}}
Return only JSON.
```

`AiEvaluationLib::callProvider()` biasanya menyuntikkan `max_score`, `student_answer`, `expected_answer` ke dalam template.

## Troubleshooting Umum

- Jika tidak ada job diproses: cek koneksi ke provider, periksa `ai_evaluation_queue.status`, periksa logs.
- Jika hasil tidak ter-parse: periksa `raw_response` di `ai_evaluation_log`.
- Timeout: tingkatkan `timeout_seconds` di plugin settings.
- Ollama unreachable: pastikan `ollama serve` berjalan di host yang benar dan port default 11434.

## Keamanan & Privasi

- API keys harus disimpan di konfigurasi plugin dan tidak dicantumkan dalam repo.
- Pertimbangkan anonimisasi teks sensitif sebelum mengirim ke provider cloud.
- Untuk Ollama lokal, gunakan jaringan internal dan non-ekspos port publik.

## Migrasi & Backup

- Backup DB sebelum mengubah skema/menjalankan uninstall di prod.
- `install.php` menambahkan tabel; gunakan dump DB untuk migrasi antar server.

## Panduan Kontribusi untuk Dev Selanjutnya

- Ikuti pola: provider-specific logic dipecah, parsing output distandarisasi.
- Tambah unit tests pada fungsi parsing `parseAiResult()`.
- Dokumentasikan setiap perubahan konfigurasi di `lang/*.php` dan `AiEvaluationPlugin.php`.
- Untuk PR: sertakan sample `raw_response` dari provider dan test parsing.

---

Jika Anda ingin saya juga menambahkan:

- File markdown per-file yang berisi potongan kode fungsi utama.
- Skrip `worker.php` kecil untuk menjalankan worker sekali jalan.
- Contoh unit test untuk `parseAiResult()`.

Beritahu mana yang diinginkan selanjutnya.
