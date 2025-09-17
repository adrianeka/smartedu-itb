# 🚀 Quick Start - AI Evaluation System

## 📋 Setup Cepat (5 Menit)

### 1. **Enable AI Evaluation**
Edit `app/config/configuration.php`:
```php
$_configuration['ai_evaluation']['enabled'] = true;
$_configuration['ai_evaluation']['api_key'] = 'YOUR_GEMINI_API_KEY';
```

### 2. **Buat Soal dengan AI**
1. **Exercise → Add Question → Open Answer**
2. **Centang "AI Evaluation"** 
3. **Save**

### 3. **Lihat Hasil**
1. **Teacher buka Exercise Results**
2. **Skor otomatis terisi** di "Assign a grade"
3. **Feedback AI** muncul di comment `[Reviewed by AI]`

## 🎯 Cara Kerja

```
Student Answer → AI Processing → Auto Score & Feedback → Teacher Review → Final Grade
```

## 📖 **Panduan Lengkap**: [AI_EVALUATION_README.md](./AI_EVALUATION_README.md)

---

## ⚡ Status: **READY TO USE!**

✅ Auto-processing (no cron needed)  
✅ Auto-fill grade form  
✅ Clean feedback format  
✅ Real-time updates  
✅ Error handling & fallback  

**Happy Teaching! 🎉**
