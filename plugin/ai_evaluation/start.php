<?php
/* For licensing terms, see /license.txt */

require_once __DIR__.'/lib/AiEvaluationLib.php';

// Inject JS fix radio button di halaman configure plugin
$currentUrl = $_SERVER['REQUEST_URI'] ?? '';
if (strpos($currentUrl, 'configure_plugin.php') !== false 
    && strpos($currentUrl, 'ai_evaluation') !== false) {
    
    $enabledValue = api_get_plugin_setting('ai_evaluation', 'enabled');
    $jsVal = ($enabledValue === 'true') ? 'true' : 'false';
    
    echo "<script>
    document.addEventListener('DOMContentLoaded', function() {
        var val = " . json_encode($jsVal) . ";
        Array.from(document.querySelectorAll('input[type=\"radio\"][name=\"enabled\"]')).forEach(function(r) {
            r.checked = (r.value === val);
        });
    });
    </script>";
}
