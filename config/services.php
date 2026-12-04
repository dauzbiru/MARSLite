<?php

return [
    'mars_primary' => [
        'url' => rtrim((string) env('MARS_PRIMARY_URL', ''), '/'),
        'token' => (string) env('MARS_SYNC_TOKEN', ''),
        'timeout' => (int) env('MARS_SYNC_TIMEOUT', 60),
    ],
];
