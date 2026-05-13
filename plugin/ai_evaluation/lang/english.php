<?php
/* For licensing terms, see /license.txt */

$strings['plugin_title']        = 'AI Essay Evaluation';
$strings['plugin_comment']      = 'Automatic essay grading using AI (Gemini, OpenAI, Claude)';
$strings['enabled']             = 'Enable AI Evaluation';
$strings['enabled_help']        = 'Enable or disable automatic essay evaluation using AI. When enabled, students\'s essays will be graded using the configured AI provider.';
$strings['provider']            = 'AI Provider';
$strings['provider_help']       = 'Select the AI service provider to use for essay evaluation. Each provider requires a specific API key and may have different pricing. Supported providers: Google Gemini, OpenAI, Claude, DeepSeek, and local Ollama.';
$strings['model']               = 'Model';
$strings['model_help']          = 'The specific AI model to use (e.g., "gemini-2.5-flash" for Google Gemini). Leave empty to use the default model for the selected provider.';
$strings['endpoint']            = 'Endpoint URL';
$strings['endpoint_help']       = 'The API endpoint URL for the selected provider. For cloud providers, this is usually auto-filled. For custom or local providers, enter the complete endpoint URL (e.g., http://localhost:11434/api/chat for Ollama).';
$strings['api_key']             = 'API Key';
$strings['api_key_help']        = 'Your API key for authentication with the AI provider. Keep this secure and never share it publicly. Required for cloud-based providers (Gemini, OpenAI, Claude, DeepSeek).';
$strings['temperature']         = 'Temperature';
$strings['temperature_help']    = 'Controls the randomness of AI responses (0.0 = deterministic, 1.0 = very random). Default 0.2 is recommended for consistent essay evaluation. Lower values produce more focused and reliable grades.';
$strings['max_output_tokens']   = 'Max Output Tokens';
$strings['max_output_tokens_help'] = 'Maximum number of tokens in the AI response. Higher values allow longer evaluations but increase costs. Recommended: 512-1024 tokens for essay feedback.';
$strings['timeout_seconds']     = 'Timeout (seconds)';
$strings['timeout_seconds_help'] = 'Maximum wait time for AI response in seconds. If the AI takes longer than this, the evaluation will timeout. Recommended: 30-120 seconds. Increase for slow connections.';
$strings['verify_ssl']          = 'Verify SSL Certificate';
$strings['verify_ssl_help']     = 'When enabled, SSL certificate validation is performed for HTTPS connections to the API endpoint. Recommended to keep enabled for security. Only disable if using self-signed certificates.';
$strings['default_max_score']   = 'Default Max Score';
