# Ollama Setup Guide untuk AI Evaluation Plugin

## Persiapan Awal

### 1. Install Ollama
- Download Ollama dari: https://ollama.com
- Install sesuai sistem operasi Anda (Windows, macOS, Linux)
- Jalankan Ollama

### 2. Pull Model
Buka terminal/command prompt dan jalankan:

```bash
ollama pull llama3
```

Atau gunakan model lain sesuai kebutuhan:

```bash
ollama pull mistral
ollama pull qwen2.5
ollama pull llama3:8b
ollama pull gemma3:1b
```

Daftar model lengkap tersedia di: https://ollama.com/library

### 3. Verifikasi Ollama Berjalan
Ollama biasanya berjalan di `http://localhost:11434` secara default.

Cek model yang tersedia lokal:

```bash
curl http://localhost:11434/api/tags
```

Cek model yang sedang loaded/running:

```bash
curl http://localhost:11434/api/ps
```

Jika muncul response JSON, Ollama sudah siap.

## Konfigurasi di SmartEDU

### 1. Login sebagai Admin
Masuk ke panel administrator SmartEDU.

### 2. Buka Pengaturan Plugin
- Navigasi ke: **Administrasi > Plugin > Plugin Tools > AI Essay Evaluation**
- Atau langsung ke: `[URL]/plugin.php?app=ai_evaluation`

### 3. Aktifkan AI Evaluation
- **Enable AI Evaluation**: Pilih Ya

### 4. Konfigurasi Provider
- **Provider**: Pilih **Ollama (Local)**
- **Model**: Ketik atau pilih model yang sudah di-pull
  - Field model tetap berupa input teks, jadi masih bisa diisi bebas.
  - Saat provider **Ollama (Local)** dipilih, SmartEDU membaca suggestion model dari Ollama lokal:
    - `http://localhost:11434/api/ps` untuk model yang sedang running/loaded
    - `http://localhost:11434/api/tags` untuk model yang tersedia lokal
  - Model yang sedang running akan muncul dengan label `(running)`.
  - Jika Ollama tidak bisa diakses saat halaman konfigurasi dibuka, SmartEDU memakai fallback list.
  - Default Ollama: `llama3:latest`

### 5. Atur Endpoint
- **Endpoint**: `http://localhost:11434/api/chat`
- Ubah `localhost` jika Ollama berada di server lain.
- Format: `http://[IP_OLLAMA]:11434/api/chat`

### 6. Atur Parameter Evaluasi
- **API Key**: Kosongkan untuk Ollama lokal
- **Temperature**: `0.2` direkomendasikan agar hasil lebih konsisten
- **Max Output Tokens**: `512` atau lebih jika feedback sering terpotong
- **Timeout (seconds)**: `120` atau lebih jika model lambat
- **Verify SSL**: Tidak perlu untuk endpoint lokal HTTP

### 7. Simpan Konfigurasi
Klik **Save** dan tunggu pesan sukses.

### 8. Test Koneksi
Buka halaman evaluasi soal. System akan auto-test koneksi ke Ollama.

## Model yang Direkomendasikan

| Model | Kecepatan | RAM Min | Catatan |
|-------|-----------|---------|---------|
| `qwen2.5:7b` | Sedang | 8 GB | Bagus untuk instruksi dan evaluasi teks |
| `mistral:latest` | Cepat | 8 GB | Ringkas dan cukup stabil |
| `llama3:latest` | Sedang | 8 GB | Default fallback untuk Ollama |
| `llama3:8b` | Sedang | 8 GB | Alternatif eksplisit Llama 3 8B |
| `gemma3:1b` | Cepat | 4 GB | Ringan, cocok untuk mesin terbatas |

Catatan: daftar di atas hanya rekomendasi. Field model bisa diisi model Ollama lain selama model tersebut tersedia di `ollama list`.

## Field Model Tetap Bisa Custom

Field **Model** bukan dropdown yang mengunci nilai. Field ini adalah input teks dengan suggestion.

Artinya:
- Untuk Ollama, Anda bisa memilih suggestion dari model lokal.
- Untuk Gemini, OpenAI, Claude, DeepSeek, atau custom OpenAI-compatible, Anda tetap bisa mengetik model custom.
- Suggestion model hanya bantuan, bukan pembatas.

## Skala Nilai AI

Plugin menggunakan **max score per soal** dari bobot soal Chamilo (`c_quiz_question.ponderation`). Nilai dari AI akan dinormalisasi sebelum disimpan ke:

- `ai_evaluation_queue.ai_score`
- `track_e_attempt.marks`

Contoh normalisasi:

| Max score soal | Output AI mentah | Nilai tersimpan |
|----------------|------------------|-----------------|
| 10 | 85 | 8.5 |
| 10 | 8.5 | 8.5 |
| 5 | 85 | 4.25 |
| 100 | 85 | 85 |

Normalisasi dilakukan di:

```php
AiEvaluationLib::normalizeAiScore()
```

Prompt juga diperkuat agar AI mengembalikan nilai akhir sesuai max score soal, bukan persen 0-100, kecuali max score soal memang 100.

Saat auto-grade aktif, plugin juga menghitung ulang:
- `track_e_exercises.exe_result` dari total `track_e_attempt.marks`
- `track_e_exercises.exe_weighting` dari total bobot soal yang dikerjakan

## Troubleshooting

### Error: "Provider AI offline atau tidak bisa diakses"
Solusi:

1. Pastikan Ollama sudah running:

```bash
ollama serve
```

2. Cek endpoint di config: harus `http://localhost:11434/api/chat`

3. Test manual:

```bash
curl -X POST http://localhost:11434/api/chat -d '{"model":"llama3:latest","messages":[{"role":"user","content":"test"}],"stream":false}'
```

### Response lambat / timeout
Solusi:

1. Naikkan timeout di settings: **Timeout (seconds): 180-300**
2. Gunakan model yang lebih kecil, misalnya `gemma3:1b`
3. Pastikan tidak ada proses berat lain di sistem

### Model error / tidak ditemukan
Solusi:

1. Check model tersedia:

```bash
ollama list
```

2. Pull model yang diinginkan:

```bash
ollama pull [model-name]
```

3. Pastikan nama model di SmartEDU sesuai dengan output `ollama list`
4. Refresh halaman konfigurasi plugin agar suggestion model terbaca ulang dari Ollama

### Memory/RAM penuh
Solusi:

1. Stop Ollama dengan `Ctrl+C` di terminal Ollama
2. Hapus model besar yang tidak dipakai:

```bash
ollama rm [model-name]
```

3. Pull model lebih kecil atau gunakan cloud provider

### Nilai AI muncul 85 padahal max score soal 10
Solusi:

1. Pastikan kode terbaru sudah terpasang.
2. Jalankan ulang evaluasi untuk attempt tersebut, atau koreksi data lama.
3. Untuk data baru, plugin otomatis mengubah `85` menjadi `8.5` jika max score soal `10`.

## Tips Performa

### Untuk Server dengan Resource Terbatas

```bash
ollama pull gemma3:1b
```

Batasi jumlah model yang loaded:

```bash
OLLAMA_MAX_LOADED_MODELS=1 ollama serve
```

### Untuk Performa Maksimal

Windows/macOS biasanya auto-detect GPU. Linux dengan NVIDIA GPU mungkin perlu CUDA.

```bash
ollama pull llama3:8b
ollama pull mistral
```

## Perpindahan dari Cloud Provider ke Ollama

Jika sebelumnya menggunakan OpenAI/Gemini/Claude:

1. Buka **Admin > Plugin > AI Essay Evaluation**
2. Ubah **Provider** dari `OpenAI/Gemini/Claude` ke `Ollama (Local)`
3. Ubah **Model** sesuai yang sudah di-pull atau pilih dari suggestion
4. Ubah **Endpoint** ke `http://localhost:11434/api/chat`
5. Kosongkan **API Key**
6. Klik **Save**

Semua evaluasi yang baru akan menggunakan Ollama lokal.

## Monitoring

Untuk melihat status Ollama:

```bash
# Model yang tersedia lokal
curl http://localhost:11434/api/tags

# Model yang sedang loaded
curl http://localhost:11434/api/ps
```

## Dokumentasi Resmi
- Ollama: https://github.com/ollama/ollama
- Model Library: https://ollama.com/library
- API Docs: https://github.com/ollama/ollama/blob/main/docs/api.md
