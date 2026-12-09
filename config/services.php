<?php

return [
    'mars_primary' => [
        'url' => rtrim((string) env('MARS_PRIMARY_URL', ''), '/'),
        'token' => (string) env('MARS_SYNC_TOKEN', ''),
        'timeout' => (int) env('MARS_SYNC_TIMEOUT', 60),
    ],
    'tomtom' => [
        'key' => (string) env('TOMMTOM_KEY', env('TOMTOM_KEY', '')),
    ],
    'gemini' => [
        'key' => (string) env('GEMINI_API_KEY', ''),
    ],
    'proxycheck' => [
        'key' => (string) env('PROXYCHECK_API_KEY', ''),
    ],
];
