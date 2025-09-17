# 🤖 AI Evaluation System for Free Answer Questions

Sistem evaluasi otomatis menggunakan AI untuk soal-soal jawaban bebas (Free Answer) di Chamilo LMS.

## 📋 Daftar Isi
- [Fitur Utama](#fitur-utama)
- [Konfigurasi Sistem](#konfigurasi-sistem)
- [Cara Penggunaan untuk Teacher](#cara-penggunaan-untuk-teacher)
- [Cara Penggunaan untuk Student](#cara-penggunaan-untuk-student)
- [Cara Penggunaan untuk Admin](#cara-penggunaan-untuk-admin)
- [Troubleshooting](#troubleshooting)
- [Technical Details](#technical-details)

## ✨ Fitur Utama

### 🎯 **Automatic Scoring**
- AI memberikan skor otomatis untuk jawaban siswa
- Skor langsung mengisi form "Assign a grade" 
- Mendukung berbagai provider AI (Gemini, OpenAI, Claude, DeepSeek)

### 💬 **Smart Feedback**
- AI memberikan feedback konstruktif
- Feedback muncul di teacher comment dengan flag `[Reviewed by AI]`
- Format yang bersih dan mudah dibaca

### ⚡ **Real-time Processing**
- Tidak perlu menunggu cron job
- Processing otomatis saat teacher membuka halaman result
- Status indicator untuk tracking progress

### 🔄 **Robust Error Handling**
- Retry mechanism untuk API failures
- Fallback scoring menggunakan keyword matching
- Comprehensive error logging

## ⚙️ Konfigurasi Sistem

### 1. **Konfigurasi AI Provider**

Edit file `app/config/configuration.php`:

```php
$_configuration['ai_evaluation'] = [
    'enabled' => true,
    'provider' => 'gemini', // gemini|openai|claude|deepseek
    'endpoint' => 'https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent',
    'api_key' => 'YOUR_API_KEY_HERE',
    'model' => 'gemini-1.5-flash',
    'temperature' => 0.1,
    'max_output_tokens' => 150,
    'timeout_seconds' => 60,
    'prompt_template' => "Score 0-{{max_score}}. Q: {{question}} A: {{answer}} Return only: {\"score\":X,\"feedback\":\"comment\"}",
    'default_max_score' => 10,
    'fallback_local' => true,
    'max_retries' => 2,
];
```

### 2. **API Key Setup**

**Pilihan A: Langsung di konfigurasi**
```php
'api_key' => 'YOUR_API_KEY_HERE',
```

**Pilihan B: Environment Variable**
```bash
set CHAMILO_AI_EVAL_API_KEY=YOUR_API_KEY_HERE
```

### 3. **Provider Configuration**

#### **Google Gemini (Recommended)**
```php
'provider' => 'gemini',
'endpoint' => 'https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent',
'model' => 'gemini-1.5-flash',
'api_key' => 'YOUR_GEMINI_API_KEY',
```

#### **OpenAI**
```php
'provider' => 'openai',
'endpoint' => 'https://api.openai.com/v1/chat/completions',
'model' => 'gpt-4o-mini',
'api_key' => 'YOUR_OPENAI_API_KEY',
```

#### **Anthropic Claude**
```php
'provider' => 'claude',
'endpoint' => 'https://api.anthropic.com/v1/messages',
'model' => 'claude-3-haiku-20240307',
'api_key' => 'YOUR_CLAUDE_API_KEY',
```

## 👨‍🏫 Cara Penggunaan untuk Teacher

### 1. **Membuat Soal dengan AI Evaluation**

1. **Buat Exercise** baru atau edit yang sudah ada
2. **Add Question** → pilih **"Open answer"** 
3. Saat membuat pertanyaan, **centang checkbox "AI Evaluation"** 
4. **Save** pertanyaan

### 2. **Melihat Hasil AI Evaluation**

1. **Buka Exercise Results** dari menu teacher
2. **Pilih student attempt** yang ingin dilihat
3. Untuk soal Free Answer, Anda akan melihat:
   - **Auto-filled score** di form "Assign a grade"
   - **AI feedback** di teacher comment dengan flag `[Reviewed by AI]`
   - **Status AI** (Pending/Processing/Completed/Error)

### 3. **Validasi dan Edit Hasil AI**

#### **Jika Setuju dengan AI:**
1. **Review** skor dan feedback AI
2. **Click "Validate"** untuk menyimpan

#### **Jika Perlu Edit:**
1. **Edit score** di form "Assign a grade" 
2. **Edit atau tambah comment** di text area
3. **Click "Validate"** untuk menyimpan

### 4. **Status Indicator AI**

- 🟡 **Pending**: AI evaluation sedang dalam antrian
- 🔵 **Processing**: AI sedang memproses jawaban  
- 🟢 **Completed**: AI sudah selesai, hasil tersedia
- 🔴 **Error**: Ada masalah, menggunakan fallback scoring

## 👨‍🎓 Cara Penggunaan untuk Student

### 1. **Mengerjakan Soal AI-Enabled**

1. **Buka Exercise** yang diberikan teacher
2. **Jawab pertanyaan** Free Answer seperti biasa
3. **Submit** jawaban
4. **Tunggu hasil** - AI akan otomatis mengevaluasi

### 2. **Melihat Hasil**

1. **Buka Exercise Results** 
2. **Lihat score dan feedback** yang diberikan AI
3. **Review comment** teacher (yang sudah include feedback AI)

**Note**: Student tidak perlu melakukan apa-apa khusus, AI evaluation berjalan transparan di background.

## 👨‍💻 Cara Penggunaan untuk Admin

### 1. **Monitoring System**

#### **Check Queue Status**
```bash
php main/cron/ai_evaluation_process.php --status
```

#### **Process Queue Manually** 
```bash
php main/cron/ai_evaluation_process.php
```

#### **Debug Mode**
```bash
php main/cron/ai_evaluation_process.php --debug
```

### 2. **Setup Cron Job (Optional)**

Meskipun sistem sudah auto-processing, Anda bisa setup cron job untuk backup:

#### **Windows Task Scheduler**
```
Program: php
Arguments: "C:\inetpub\wwwroot\main\cron\ai_evaluation_process.php"
Schedule: Every 5 minutes
```

#### **Linux Cron**
```bash
*/5 * * * * cd /var/www/html && php main/cron/ai_evaluation_process.php
```

### 3. **Database Maintenance**

#### **View Queue Table**
```sql
SELECT * FROM ai_evaluation_queue ORDER BY requested_at DESC;
```

#### **Clean Old Entries** (Optional)
```sql
DELETE FROM ai_evaluation_queue 
WHERE status = 'completed' 
AND completed_at < DATE_SUB(NOW(), INTERVAL 30 DAY);
```

## 🔧 Troubleshooting

### **Problem: Stuck di Status Pending**

**Solusi:**
1. **Check API Key** - pastikan valid dan belum expired
2. **Test manual processing**:
   ```bash
   php main/cron/ai_evaluation_process.php --debug
   ```
3. **Check API quota** - pastikan tidak exceed limit
4. **Reload halaman teacher** - auto-processing akan jalan

### **Problem: Error "MAX_TOKENS"**

**Solusi:**
1. **Reduce max_output_tokens** di konfigurasi
2. **Shorten prompt_template** 
3. **Check fallback_local** sudah enabled

### **Problem: API Error**

**Solusi:**
1. **Check internet connection**
2. **Verify API endpoint** URL
3. **Check API provider status**
4. **Review error logs** untuk detail

### **Problem: Skor Tidak Muncul di Form**

**Solusi:**
1. **Refresh halaman** teacher result
2. **Check AI evaluation status** - pastikan completed
3. **Verify question type** - harus FREE_ANSWER
4. **Check ai_eval checkbox** - pastikan dicentang saat buat soal

## 🛠️ Technical Details

### **Database Tables**

#### **ai_evaluation_queue**
```sql
CREATE TABLE ai_evaluation_queue (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exe_id INT NOT NULL,
    question_id INT NOT NULL, 
    student_id INT NOT NULL,
    status VARCHAR(20) DEFAULT 'pending',
    provider VARCHAR(40),
    requested_at DATETIME NOT NULL,
    started_at DATETIME,
    completed_at DATETIME,
    ai_score DECIMAL(10,2),
    ai_feedback TEXT,
    raw_response LONGTEXT,
    error_message TEXT,
    retry_count INT DEFAULT 0
);
```

### **Processing Flow**

1. **Student submits** answer → `exercise_result.php`
2. **System checks** if question has ai_eval enabled
3. **Queue evaluation** → `AiEvaluationLib::queue()`
4. **Auto-process** → `AiEvaluationLib::processOne()`
5. **AI API call** → Provider (Gemini/OpenAI/etc)
6. **Parse response** → Extract score & feedback
7. **Update database** → Set marks & teacher_comment
8. **Teacher reviews** → `exercise_show.php`

### **Security Notes**

- ✅ **API keys** disimpan secure di konfigurasi
- ✅ **Input sanitization** untuk semua user input
- ✅ **SQL injection protection** menggunakan prepared statements
- ✅ **XSS protection** untuk output display
- ✅ **Rate limiting** melalui retry mechanism

### **Performance Optimization**

- ✅ **Async processing** - tidak block user interface
- ✅ **Smart batching** - maksimal 3 items per request
- ✅ **Caching** - avoid duplicate API calls
- ✅ **Fallback scoring** - jika AI gagal
- ✅ **Token optimization** - prompt efficiency

## 📞 Support

Jika ada masalah atau pertanyaan:

1. **Check troubleshooting section** dulu
2. **Run debug command** untuk detail error
3. **Check system logs** untuk error messages
4. **Contact system administrator** jika masih belum resolved

---

## 🎉 **AI Evaluation System Ready to Use!**

Sistem sudah siap digunakan untuk meningkatkan efisiensi penilaian soal-soal essay/free answer di Chamilo LMS Anda.

**Happy Teaching! 📚✨**
