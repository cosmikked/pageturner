<?php

return [
    'gemini' => [
        'enabled' => env('GEMINI_RECOMMENDATION_EXPLANATIONS_ENABLED', false),
        'model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
        'timeout' => (int) env('GEMINI_TIMEOUT', 15),
        'cache_ttl' => (int) env('GEMINI_RECOMMENDATION_CACHE_TTL', 60),
    ],
];
