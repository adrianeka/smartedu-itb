<?php
/* For licensing terms, see /license.txt */

require_once __DIR__.'/AiEvaluationPlugin.php';

$plugin_info = AiEvaluationPlugin::create()->get_info();
$plugin_info['title']   = 'AI Essay Evaluation';
$plugin_info['comment'] = 'Penilaian esai otomatis menggunakan AI (Gemini, OpenAI, Claude, DeepSeek, Ollama)';

// Inject JS untuk auto-select radio button berdasarkan nilai tersimpan di DB
$enabledValue = api_get_plugin_setting('ai_evaluation', 'enabled');
$jsValue = ($enabledValue === 'true') ? 'true' : 'false';

$plugin_info['extra'] = "
<script>
document.addEventListener('DOMContentLoaded', function() {
    var val = " . json_encode($jsValue) . ";
    // Cari semua radio button untuk field enabled
    var radios = document.querySelectorAll('input[type=\"radio\"]');
    radios.forEach(function(r) {
        var name = r.getAttribute('name') || '';
        if (name.indexOf('enabled') === -1) return;
        if (val === 'true' && r.value === '1') {
            r.checked = true;
        } else if (val !== 'true' && r.value === '0') {
            r.checked = true;
        }
    });
});
</script>
";
