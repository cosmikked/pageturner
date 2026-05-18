<?php

return [
    'scopes' => [
        'auth-strict' => [
            'max_attempts' => 10,
            'decay_seconds' => 60,
        ],
        'public-catalog' => [
            'max_attempts' => 30,
            'decay_seconds' => 60,
        ],
    ],
];
