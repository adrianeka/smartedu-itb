<?php
/* For licensing terms, see /license.txt */

$strings['plugin_title']        = 'AI Essay Evaluation';
$strings['plugin_comment']      = 'Penilaian esai otomatis menggunakan AI (Gemini, OpenAI, Claude)';
$strings['enabled']             = 'Aktifkan AI Evaluation';
$strings['enabled_help']        = 'Aktifkan atau nonaktifkan penilaian esai otomatis menggunakan AI. Ketika diaktifkan, esai siswa akan dinilai menggunakan penyedia AI yang dikonfigurasi.';
$strings['provider']            = 'Provider AI';
$strings['provider_help']       = 'Pilih layanan AI yang akan digunakan untuk penilaian esai. Setiap provider memerlukan API key khusus dan mungkin memiliki harga berbeda. Provider yang didukung: Google Gemini, OpenAI, Claude, DeepSeek, dan Ollama lokal.';
$strings['model']               = 'Model';
$strings['model_help']          = 'Model AI spesifik yang akan digunakan (misal: "gemini-2.5-flash" untuk Google Gemini). Kosongkan untuk menggunakan model default dari provider yang dipilih.';
$strings['endpoint']            = 'URL Endpoint';
$strings['endpoint_help']       = 'URL endpoint API untuk provider yang dipilih. Untuk provider cloud, biasanya sudah otomatis terisi. Untuk provider khusus atau lokal, masukkan URL lengkap (misal: http://localhost:11434/api/chat untuk Ollama).';
$strings['api_key']             = 'API Key';
$strings['api_key_help']        = 'Kunci API Anda untuk autentikasi dengan penyedia AI. Jaga keamanan dan jangan bagikan secara publik. Diperlukan untuk provider berbasis cloud (Gemini, OpenAI, Claude, DeepSeek).';
$strings['temperature']         = 'Temperature';
$strings['temperature_help']    = 'Mengontrol keacakan respons AI (0.0 = deterministik, 1.0 = sangat acak). Default 0.2 direkomendasikan untuk penilaian esai yang konsisten. Nilai lebih rendah menghasilkan nilai yang lebih fokus dan andal.';
$strings['max_output_tokens']   = 'Max Output Tokens';
$strings['max_output_tokens_help'] = 'Jumlah token maksimum dalam respons AI. Nilai lebih tinggi memungkinkan evaluasi lebih panjang tetapi meningkatkan biaya. Direkomendasikan: 512-1024 token untuk umpan balik esai.';
$strings['timeout_seconds']     = 'Timeout (detik)';
$strings['timeout_seconds_help'] = 'Waktu tunggu maksimum untuk respons AI dalam detik. Jika AI memerlukan waktu lebih lama, evaluasi akan timeout. Direkomendasikan: 30-120 detik. Naikkan untuk koneksi lambat.';
$strings['verify_ssl']          = 'Verifikasi Sertifikat SSL';
$strings['verify_ssl_help']     = 'Ketika diaktifkan, validasi sertifikat SSL dilakukan untuk koneksi HTTPS ke endpoint API. Disarankan untuk tetap diaktifkan demi keamanan. Hanya nonaktifkan jika menggunakan sertifikat self-signed.';
$strings['default_max_score']   = 'Skor Maksimum Default';
