<?php
/* For licensing terms, see /license.txt */

class AiEvaluationPlugin extends Plugin
{
    public const NAME = 'ai_evaluation';

    protected function __construct()
    {
        $settings = [
            'enabled' => 'boolean',
            'provider' => [
                'type' => 'select',
                'options' => $this->getProviderOptions(),
            ],
            'model' => 'text',
            'endpoint' => 'text',
            'api_key' => 'text',
            'temperature' => 'text',
            'max_output_tokens' => 'text',
            'timeout_seconds' => 'text',
            'verify_ssl' => 'boolean',
        ];

        parent::__construct('1.1', 'Tim SmartEDU', $settings);
    }

    private function getProviderOptions(): array
    {
        return [
            'gemini' => 'Google Gemini',
            'openai' => 'GPT (OpenAI)',
            'claude' => 'Claude (Anthropic)',
            'deepseek' => 'DeepSeek',
            'ollama' => 'Ollama (Local)',
            'custom' => 'Custom (OpenAI-compatible)',
        ];
    }

    private function getProviderPresets(): array
    {
        return [
            'gemini' => [
                'model' => 'gemini-2.5-flash',
                'endpoint' => 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent',
                'temperature' => '0.1',
                'max_output_tokens' => '512',
                'timeout_seconds' => '60',
                'verify_ssl' => 'false',
            ],
            'openai' => [
                'model' => 'gpt-4o-mini',
                'endpoint' => 'https://api.openai.com/v1/chat/completions',
                'temperature' => '0.2',
                'max_output_tokens' => '512',
                'timeout_seconds' => '60',
                'verify_ssl' => 'true',
            ],
            'claude' => [
                'model' => 'claude-3-5-haiku-latest',
                'endpoint' => 'https://api.anthropic.com/v1/messages',
                'temperature' => '0.2',
                'max_output_tokens' => '512',
                'timeout_seconds' => '60',
                'verify_ssl' => 'true',
            ],
            'deepseek' => [
                'model' => 'deepseek-chat',
                'endpoint' => 'https://api.deepseek.com/chat/completions',
                'temperature' => '0.2',
                'max_output_tokens' => '512',
                'timeout_seconds' => '60',
                'verify_ssl' => 'true',
            ],
            'ollama' => [
                'model' => 'llama3:latest',
                'endpoint' => 'http://localhost:11434/api/chat',
                'temperature' => '0.2',
                'max_output_tokens' => '512',
                'timeout_seconds' => '120',
                'verify_ssl' => 'false',
            ],
            'custom' => [
                'model' => 'gpt-4o-mini',
                'endpoint' => '',
                'temperature' => '0.2',
                'max_output_tokens' => '512',
                'timeout_seconds' => '60',
                'verify_ssl' => 'true',
            ],
        ];
    }

    private function getProviderEndpoint(string $provider, string $model = ''): string
    {
        $provider = strtolower(trim($provider));
        $model = trim($model);

        if ($provider === 'gpt' || $provider === 'chatgpt') {
            $provider = 'openai';
        } elseif ($provider === 'anthropic') {
            $provider = 'claude';
        } elseif ($provider === 'google' || $provider === '') {
            $provider = 'gemini';
        }

        $presets = $this->getProviderPresets();

        if ($provider === 'gemini') {
            $resolvedModel = $model !== '' ? $model : ($presets['gemini']['model'] ?? 'gemini-2.5-flash');
            return 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($resolvedModel) . ':generateContent';
        }

        return (string) ($presets[$provider]['endpoint'] ?? '');
    }

    private function getModelOptions(): array
    {
        $options = [
            'gemini' => [
                'gemini-2.5-flash' => 'Gemini 2.5 Flash',
                'gemini-2.5-pro' => 'Gemini 2.5 Pro',
                'gemini-1.5-flash' => 'Gemini 1.5 Flash',
                'gemini-1.5-pro' => 'Gemini 1.5 Pro',
            ],
            'openai' => [
                'gpt-4o' => 'GPT-4 Omni',
                'gpt-4o-mini' => 'GPT-4 Omni Mini',
                'gpt-4-turbo' => 'GPT-4 Turbo',
                'gpt-3.5-turbo' => 'GPT-3.5 Turbo',
            ],
            'claude' => [
                'claude-3-5-sonnet-latest' => 'Claude 3.5 Sonnet',
                'claude-3-5-haiku-latest' => 'Claude 3.5 Haiku',
                'claude-3-opus-latest' => 'Claude 3 Opus',
            ],
            'deepseek' => [
                'deepseek-chat' => 'DeepSeek Chat',
                'deepseek-coder' => 'DeepSeek Coder',
            ],
            'ollama' => [
                'llama3:latest' => 'Llama 3 Latest',
            ],
            'custom' => [
                'gpt-4o-mini' => 'Custom Model',
            ],
        ];

        $options['ollama'] = $this->getOllamaModelOptions();

        return $options;
    }

    private function getOllamaModelOptions(): array
    {
        $fallback = [
            'mistral:latest' => 'Mistral Latest',
            'qwen2.5:7b' => 'Qwen 2.5 7B',
            'llama3:latest' => 'Llama 3 Latest',
            'llava:latest' => 'LLaVA Latest',
            'gemma3:1b' => 'Gemma 3 1B',
            'llama3:8b' => 'Llama 3 8B',
        ];

        $runningModels = $this->fetchOllamaModels('http://localhost:11434/api/ps');
        $installedModels = $this->fetchOllamaModels('http://localhost:11434/api/tags');
        $models = array_values(array_unique(array_merge($runningModels, $installedModels)));

        if (empty($models)) {
            return $fallback;
        }

        $options = [];
        foreach ($models as $model) {
            $label = $this->formatOllamaModelLabel($model);
            if (in_array($model, $runningModels, true)) {
                $label .= ' (running)';
            }
            $options[$model] = $label;
        }

        return $options;
    }

    private function fetchOllamaModels(string $url): array
    {
        $json = $this->fetchJson($url);
        if (!is_array($json) || empty($json['models']) || !is_array($json['models'])) {
            return [];
        }

        $models = [];
        foreach ($json['models'] as $item) {
            if (!is_array($item)) {
                continue;
            }

            $name = trim((string) ($item['name'] ?? $item['model'] ?? ''));
            if ($name !== '') {
                $models[] = $name;
            }
        }

        return $models;
    }

    private function fetchJson(string $url): ?array
    {
        $body = null;

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 1,
                CURLOPT_TIMEOUT => 2,
            ]);
            $response = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($response !== false && $status >= 200 && $status < 300) {
                $body = $response;
            }
        } elseif (ini_get('allow_url_fopen')) {
            $context = stream_context_create([
                'http' => [
                    'timeout' => 2,
                ],
            ]);
            $response = @file_get_contents($url, false, $context);
            if ($response !== false) {
                $body = $response;
            }
        }

        if ($body === null || trim($body) === '') {
            return null;
        }

        $decoded = json_decode($body, true);

        return is_array($decoded) ? $decoded : null;
    }

    private function formatOllamaModelLabel(string $model): string
    {
        $label = str_replace([':', '-', '_'], ' ', $model);
        $label = preg_replace('/\s+/', ' ', $label);
        $label = trim((string) $label);

        return $label !== '' ? ucwords($label) : $model;
    }

    private function getDefaultSettingsValues(): array
    {
        $cfg = api_get_configuration_value('ai_evaluation');
        if (!is_array($cfg)) {
            $cfg = [];
        }

        $provider = strtolower(trim((string) ($cfg['provider'] ?? 'gemini')));
        if ($provider === 'gpt' || $provider === 'chatgpt') {
            $provider = 'openai';
        }
        if ($provider === 'anthropic') {
            $provider = 'claude';
        }
        if ($provider === 'google' || $provider === '') {
            $provider = 'gemini';
        }

        $presets = $this->getProviderPresets();
        $preset = $presets[$provider] ?? $presets['gemini'];

        return [
            'enabled' => !empty($cfg['enabled']) ? 'true' : 'false',
            'provider' => $provider,
            'model' => (string) ($cfg['model'] ?? $preset['model']),
            'endpoint' => (string) ($cfg['endpoint'] ?? $this->getProviderEndpoint($provider, (string) ($cfg['model'] ?? $preset['model']))),
            'api_key' => (string) ($cfg['api_key'] ?? ''),
            'temperature' => (string) ($cfg['temperature'] ?? $preset['temperature']),
            'max_output_tokens' => (string) ($cfg['max_output_tokens'] ?? $preset['max_output_tokens']),
            'timeout_seconds' => (string) ($cfg['timeout_seconds'] ?? $preset['timeout_seconds']),
            'verify_ssl' => !empty($cfg['verify_ssl']) ? 'true' : $preset['verify_ssl'],
        ];
    }

    public static function create(): self
    {
        static $instance = null;
        return $instance ?? ($instance = new self());
    }

    public function get_name(): string
    {
        return self::NAME;
    }

    public function get_info(): array
    {
        $info = parent::get_info();
        $info['title']   = 'AI Essay Evaluation';
        $info['comment'] = 'Penilaian esai otomatis menggunakan AI (Gemini, OpenAI, Claude)';

        if (!empty($info['settings_form'])) {
            $defaults = $this->getDefaultSettingsValues();
            $keys = [
                'enabled',
                'provider',
                'model',
                'endpoint',
                'api_key',
                'temperature',
                'max_output_tokens',
                'timeout_seconds',
                'verify_ssl',
            ];

            $settingsValues = $defaults;
            foreach ($keys as $key) {
                $stored = api_get_plugin_setting(self::NAME, $key);
                if ($stored !== null && $stored !== '') {
                    $settingsValues[$key] = (string) $stored;
                }
            }

            $provider = strtolower(trim((string) ($settingsValues['provider'] ?? 'gemini')));
            if ($provider === 'gpt' || $provider === 'chatgpt') {
                $provider = 'openai';
            } elseif ($provider === 'anthropic') {
                $provider = 'claude';
            } elseif ($provider === 'google' || $provider === '') {
                $provider = 'gemini';
            }
            $settingsValues['provider'] = $provider;

            $script = <<<'HTML'
<script>
document.addEventListener('DOMContentLoaded', function() {
    var values = __VALUES__;
    var presets = __PRESETS__;
    var modelOptions = __MODEL_OPTIONS__;
    var endpointTouched = false;
    var lastAutoEndpoint = '';

    function findInputByName(name) {
        var selectors = [
            '[name="' + name + '"]',
            '[name$="[' + name + ']"]'
        ];
        return document.querySelector(selectors.join(', '));
    }

    function getField(name) {
        return findInputByName(name);
    }

    function setIfEmpty(field, value) {
        if (!field || value === undefined || value === null) {
            return;
        }
        if ((field.value || '').trim() === '') {
            field.value = String(value);
        }
    }

    function getDefaultEndpoint(provider, model) {
        var preset = presets[provider] || null;
        if (!preset) {
            return '';
        }

        if (provider === 'gemini') {
            var baseUrl = 'https://generativelanguage.googleapis.com/v1beta/models/';
            var resolvedModel = model || preset.model || 'gemini-2.5-flash';
            return baseUrl + encodeURIComponent(resolvedModel) + ':generateContent';
        }

        return preset.endpoint || '';
    }

    function syncEndpoint(provider, model, force) {
        var endpointField = getField('endpoint');
        if (!endpointField) {
            return;
        }

        var defaultEndpoint = getDefaultEndpoint(provider, model);
        if (!defaultEndpoint) {
            return;
        }

        if (force || !endpointTouched || endpointField.value === '' || endpointField.value === lastAutoEndpoint) {
            endpointField.value = defaultEndpoint;
            lastAutoEndpoint = defaultEndpoint;
            endpointTouched = false;
        }
    }

    function setRadio(name, boolString) {
        var radios = document.querySelectorAll('input[type="radio"][name="' + name + '"], input[type="radio"][name$="[' + name + ']"]');
        if (!radios.length) {
            return;
        }
        var normalized = String(boolString) === 'true' ? 'true' : 'false';
        radios.forEach(function(radio) {
            radio.checked = (radio.value === normalized);
        });
    }

    function ensureModelDatalist(modelField) {
        var listId = 'ai-evaluation-model-options';
        var dataList = document.getElementById(listId);
        if (!dataList) {
            dataList = document.createElement('datalist');
            dataList.id = listId;
            modelField.parentNode.appendChild(dataList);
        }

        modelField.setAttribute('list', listId);
        return dataList;
    }

    function updateModelOptions(provider) {
        var modelField = getField('model');
        if (!modelField || !modelOptions[provider]) {
            return;
        }

        var opts = modelOptions[provider];
        var dataList = ensureModelDatalist(modelField);
        dataList.innerHTML = '';

        for (var modelKey in opts) {
            if (opts.hasOwnProperty(modelKey)) {
                var option = document.createElement('option');
                option.value = modelKey;
                option.label = opts[modelKey];
                dataList.appendChild(option);
            }
        }
    }

    function applyProviderDefaults(provider) {
        var preset = presets[provider] || null;
        if (!preset) {
            return;
        }

        syncEndpoint(provider, getField('model') ? getField('model').value : '', false);
        setIfEmpty(getField('temperature'), preset.temperature);
        setIfEmpty(getField('max_output_tokens'), preset.max_output_tokens);
        setIfEmpty(getField('timeout_seconds'), preset.timeout_seconds);
        setRadio('verify_ssl', preset.verify_ssl);
    }

    function applyModelDefaults(provider, model) {
        var preset = presets[provider];
        if (!preset) {
            return;
        }

        if (provider === 'gemini' && model) {
            var geminModel = model || 'gemini-2.5-flash';
            var baseUrl = 'https://generativelanguage.googleapis.com/v1beta/models/';
            var endpoint = baseUrl + encodeURIComponent(geminModel) + ':generateContent';
            var endpointField = getField('endpoint');
            if (endpointField && (endpointField.value === '' || endpointField.value.indexOf(baseUrl) === 0)) {
                endpointField.value = endpoint;
            }
        }
    }

    var enabledValue = values.enabled === 'true' ? 'true' : 'false';
    setRadio('enabled', enabledValue);
    setRadio('verify_ssl', values.verify_ssl === 'true' ? 'true' : 'false');

    var providerEl = getField('provider');
    if (providerEl && values.provider) {
        providerEl.value = values.provider;
        updateModelOptions(values.provider);
    }

    var modelEl = getField('model');
    setIfEmpty(modelEl, values.model);
    setIfEmpty(getField('endpoint'), values.endpoint);
    setIfEmpty(getField('api_key'), values.api_key);
    setIfEmpty(getField('temperature'), values.temperature);
    setIfEmpty(getField('max_output_tokens'), values.max_output_tokens);
    setIfEmpty(getField('timeout_seconds'), values.timeout_seconds);

    var activeProvider = providerEl ? providerEl.value : values.provider;
    applyProviderDefaults(activeProvider);
    if (modelEl) {
        applyModelDefaults(activeProvider, modelEl.value);
    }

    var endpointEl = getField('endpoint');
    if (endpointEl) {
        lastAutoEndpoint = endpointEl.value || getDefaultEndpoint(activeProvider, modelEl ? modelEl.value : '');
        endpointEl.addEventListener('input', function() {
            endpointTouched = true;
        });
        endpointEl.addEventListener('change', function() {
            endpointTouched = true;
        });
    }

    if (providerEl) {
        providerEl.addEventListener('change', function() {
            updateModelOptions(providerEl.value);
            applyProviderDefaults(providerEl.value);
            if (modelEl) {
                applyModelDefaults(providerEl.value, modelEl.value);
            }
        });
    }

    if (modelEl) {
        modelEl.addEventListener('change', function() {
            var provider = providerEl ? providerEl.value : values.provider;
            applyModelDefaults(provider, modelEl.value);
            syncEndpoint(provider, modelEl.value, false);
        });
    }
});
</script>
HTML;
            $script = str_replace(
                ['__VALUES__', '__PRESETS__', '__MODEL_OPTIONS__'],
                [json_encode($settingsValues), json_encode($this->getProviderPresets()), json_encode($this->getModelOptions())],
                $script
            );
            $info['settings_form']->addElement('html', $script);
        }

        return $info;
    }

    public function install(): void
    {
        require_once __DIR__ . '/install.php';
    }



    public function uninstall(): void
    {
        require_once __DIR__ . '/uninstall.php';
    }
}
