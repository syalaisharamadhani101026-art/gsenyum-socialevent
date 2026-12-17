<?php

return [
    'api_key' => env('GEMINI_API_KEY'),
    'model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
    'fallback_models' => array_values(array_filter(array_map('trim', explode(',', (string) env('GEMINI_FALLBACK_MODELS', 'gemini-3.6-flash,gemini-3-flash-preview'))))),
    'timeout' => 20,
    'connect_timeout' => 3,
    'max_candidates' => 24,
    'max_message' => 500,
    'requests_per_minute' => 12,
    'context_seconds' => 1200,
];
