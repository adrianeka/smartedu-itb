<?php
/* For licensing terms, see /license.txt */

class AiEvaluationPlugin extends Plugin
{
    public const NAME = 'ai_evaluation';

    protected function __construct()
    {
        $settings = [
            'enabled' => 'boolean',
        ];

        parent::__construct('1.1', 'Tim SmartEDU', $settings);
    }

    public static function create(): self
    {
        static $instance = null;
        return $instance ?? ($instance = new self());
    }

    public function get_info(): array
    {
        $info = parent::get_info();
        $info['title']   = 'AI Essay Evaluation';
        $info['comment'] = 'Penilaian esai otomatis menggunakan AI (Gemini, OpenAI, Claude)';

        // Inject JS untuk auto-select radio button
        if (!empty($info['settings_form'])) {
            $enabledValue = api_get_plugin_setting('ai_evaluation', 'enabled');
            $jsVal = ($enabledValue === 'true') ? 'true' : 'false';
            $info['settings_form']->addElement('html', "
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                var val = " . json_encode($jsVal) . ";
                Array.from(document.querySelectorAll('input[type=\"radio\"][name=\"enabled\"]')).forEach(function(r) {
                    r.checked = (r.value === val);
                });
            });
            setTimeout(function() {
                var val = " . json_encode($jsVal) . ";
                Array.from(document.querySelectorAll('input[type=\"radio\"][name=\"enabled\"]')).forEach(function(r) {
                    r.checked = (r.value === val);
                });
            }, 100);
            </script>
            ");
        }

        return $info;
    }

    public function install(): void
    {
        require_once __DIR__.'/install.php';
    }

    public function uninstall(): void
    {
        require_once __DIR__.'/uninstall.php';
    }
}
