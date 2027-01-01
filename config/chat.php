<?php

$router = filled(env('OPENROUTER_API_KEY'));

return [
    'provider' => $router ? 'OpenRouter' : 'OpenAI',
    'endpoint' => $router ? 'https://openrouter.ai/api/v1/chat/completions' : 'https://api.openai.com/v1/chat/completions',
    'key' => $router ? env('OPENROUTER_API_KEY') : env('OPENAI_API_KEY'),
    'model' => $router ? env('OPENROUTER_MODEL', 'openrouter/free') : env('OPENAI_MODEL', 'gpt-4o-mini'),
];
