<?php

$router = filled(env('OPENROUTER_API_KEY'));
$openai = filled(env('OPENAI_API_KEY'));

return [
    'desktop' => env('NEMAT_DESKTOP', false),
    'default' => $router ? 'OpenRouter' : ($openai ? 'OpenAI' : 'Ollama'),
    'providers' => [
        'Ollama' => [
            'endpoint' => 'http://127.0.0.1:11434/v1/chat/completions',
            'model' => env('OLLAMA_MODEL', 'llama3.2'),
        ],
        'OpenRouter' => [
            'portal' => 'https://openrouter.ai/settings/keys',
            'models' => [
                'openrouter/free', 'google/gemma-4-31b-it:free', 'z-ai/glm-5.3:free',
                'nvidia/nemotron-3.5-lightning:free', 'anthropic/claude-sonnet-4.6',
                'google/gemini-3.5-flash', 'qwen/qwen3-coder-next', 'openai/gpt-4.1-mini',
            ],
            'endpoint' => 'https://openrouter.ai/api/v1/chat/completions',
            'key' => env('OPENROUTER_API_KEY'),
            'model' => env('OPENROUTER_MODEL', 'openrouter/free'),
        ],
        'Gemini' => [
            'portal' => 'https://aistudio.google.com/apikey',
            'endpoint' => 'https://generativelanguage.googleapis.com/v1beta/openai/chat/completions',
            'key' => env('GEMINI_API_KEY'),
            'model' => env('GEMINI_MODEL', 'gemini-3.5-flash'),
            'models' => ['gemini-3.5-flash', 'gemini-3.1-flash-lite', 'gemini-helium'],
        ],
        'Groq' => [
            'portal' => 'https://console.groq.com/keys',
            'endpoint' => 'https://api.groq.com/openai/v1/chat/completions',
            'key' => env('GROQ_API_KEY'),
            'model' => env('GROQ_MODEL', 'openai/gpt-oss-20b'),
            'models' => ['openai/gpt-oss-20b', 'openai/gpt-oss-120b', 'llama-3.3-70b-versatile'],
        ],
        'OpenAI' => [
            'portal' => 'https://platform.openai.com/api-keys',
            'models' => ['gpt-4o-mini', 'gpt-4.1-mini', 'gpt-4.1', 'gpt-5-mini', 'gpt-5'],
            'endpoint' => 'https://api.openai.com/v1/chat/completions',
            'key' => env('OPENAI_API_KEY'),
            'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
        ],
    ],
    'tools' => [
        'Chat' => '',
        'Summarize' => 'Summarize the supplied material with key points and decisions.',
        'Action items' => 'Extract action items, owners and deadlines. Flag missing information.',
        'Rewrite' => 'Rewrite the supplied text clearly while preserving meaning.',
        'Review code' => 'Review the code for correctness, maintainability and missing tests.',
    ],
];
