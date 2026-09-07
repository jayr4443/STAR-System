<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    */

    'mailgun' => [
        'domain'   => env('MAILGUN_DOMAIN'),
        'secret'   => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme'   => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key'    => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    /*
    |--------------------------------------------------------------------------
    | AI Provider — Dynamic Multi-Provider Config
    |--------------------------------------------------------------------------
    | AI_DRIVER choices: anthropic | openai | gemini | huggingface | ollama
    |
    | .env example:
    |   AI_DRIVER=anthropic
    |   AI_API_KEY=sk-ant-api03-xxxx
    |   AI_MODEL=claude-sonnet-4-6
    |
    | Each provider also has its own fallback key name (backward compat):
    |   ANTHROPIC_API_KEY, OPENAI_API_KEY, GEMINI_API_KEY, etc.
    |
    | AI_TEMPERATURE — sampling temperature sent on every provider call.
    |   0 = deterministic (same question -> same wording, recommended for an
    |   internal ops assistant). Raise to 0.2-0.4 only if answers feel too
    |   repetitive/robotic and a bit of natural variation is preferred.
    |
    | AI_CACHE_TTL — seconds an identical (driver+model+system+messages)
    |   request is served from cache instead of re-calling the provider.
    |   Makes repeated questions instant and guarantees the same answer
    |   within the window. 0 disables caching.
    --------------------------------------------------------------------------
    */
    'ai' => [
        // Active driver — change this one value to switch providers
        'driver' => env('AI_DRIVER', 'anthropic'),

        // Universal key (takes priority over provider-specific keys)
        'api_key' => env('AI_API_KEY'),

        // Universal model override
        'model' => env('AI_MODEL'),

        // Universal vision-model override (used for image/photo analysis features)
        'vision_model' => env('AI_VISION_MODEL'),

        // Deterministic output — same question, same answer (0 = no randomness)
        'temperature' => (float) env('AI_TEMPERATURE', 0),

        // Response cache TTL in seconds — repeated questions are served
        // from cache instead of hitting the provider again
        'cache_ttl' => (int) env('AI_CACHE_TTL', 300),

        // Per-provider settings
        'providers' => [

            'anthropic' => [
                'api_key'      => env('AI_API_KEY') ?: env('ANTHROPIC_API_KEY'),
                'model'        => env('AI_MODEL', 'claude-sonnet-4-6'),
                'vision_model' => env('AI_VISION_MODEL', env('AI_MODEL', 'claude-sonnet-4-6')), // Claude models are natively multimodal
                'endpoint'     => 'https://api.anthropic.com/v1/messages',
                'max_tokens'   => 1536,
                'supports_vision' => true,
            ],

            'openai' => [
                'api_key'      => env('AI_API_KEY') ?: env('OPENAI_API_KEY'),
                'model'        => env('AI_MODEL', 'gpt-4o-mini'),
                'vision_model' => env('AI_VISION_MODEL', 'gpt-4o-mini'), // gpt-4o family is multimodal
                'endpoint'     => 'https://api.openai.com/v1/chat/completions',
                'max_tokens'   => 1536,
                'supports_vision' => true,
            ],

            'gemini' => [
                'api_key'      => env('AI_API_KEY') ?: env('GEMINI_API_KEY'),
                'model'        => env('AI_MODEL', 'gemini-2.0-flash'),
                'vision_model' => env('AI_VISION_MODEL', 'gemini-2.0-flash'), // Gemini Flash is natively multimodal
                'endpoint'     => 'https://generativelanguage.googleapis.com/v1beta/models/{model}:generateContent',
                'max_tokens'   => 1536,
                'supports_vision' => true,
            ],

            'huggingface' => [
                'api_key'      => env('AI_API_KEY') ?: env('HUGGINGFACE_API_KEY'),
                'model'        => env('AI_MODEL', 'mistralai/Mistral-7B-Instruct-v0.3'),
                'vision_model' => env('AI_VISION_MODEL', 'mistralai/Mistral-7B-Instruct-v0.3'),
                'endpoint'     => 'https://router.huggingface.co/hf-inference/models/{model}',
                'max_tokens'   => 512,
                'supports_vision' => false,
            ],

            'ollama' => [
                'api_key'      => null,   // No key needed — self-hosted
                'model'        => env('AI_MODEL', 'llama3.2'),
                'vision_model' => env('AI_VISION_MODEL', 'llama3.2-vision'),
                'endpoint'     => env('OLLAMA_HOST', 'http://localhost:11434') . '/api/generate',
                'max_tokens'   => 1024,
                'supports_vision' => false,
            ],

            // OpenAI-compatible (LM Studio, Together AI, Groq, Mistral, DeepSeek, etc.)
            // Default text model bumped to Groq's llama-3.3-70b-versatile — a much stronger
            // reasoner than the previous 8b-instant default, still free-tier and fast.
            // Vision defaults to Groq's Llama 4 Scout, which supports image_url inputs.
            'openai_compatible' => [
                'api_key'      => env('AI_API_KEY') ?: env('OPENAI_COMPATIBLE_API_KEY'),
                'model'        => env('AI_MODEL', 'llama-3.3-70b-versatile'),
                'vision_model' => env('AI_VISION_MODEL', 'meta-llama/llama-4-scout-17b-16e-instruct'),
                'endpoint'     => env('OPENAI_COMPATIBLE_ENDPOINT', 'http://localhost:1234/v1/chat/completions'),
                'max_tokens'   => 1536,
                'supports_vision' => true,
            ],

        ],
    ],

];