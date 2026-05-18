<?php

return [
    'enabled' => env('SUPPORT_CHAT_ENABLED', true),
    'gemini' => [
        'model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
        'timeout' => (int) env('SUPPORT_CHAT_TIMEOUT', 20),
    ],
];
