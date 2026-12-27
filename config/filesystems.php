<?php

return [
    'disks' => [
        // Images live under public/ so the relative paths stored by the original app keep working.
        'uploads' => [
            'driver' => 'local',
            'root' => public_path(),
            'url' => rtrim((string) env('APP_URL', 'http://localhost:8000'), '/'),
            'visibility' => 'public',
            'throw' => true,
        ],
    ],
];
