<?php
return [
    'name' => 'DH Motorsport Workshop Finder',
    'short_name' => 'DH Motorsport',
    'base_url' => '', // Leave empty for automatic detection. Set a full base path only when required.
    'timezone' => 'Asia/Kuala_Lumpur',
    'environment' => 'production', // Use development locally only when troubleshooting.
    'currency' => 'RM',
    'uploads_dir' => dirname(__DIR__) . '/uploads/workshops',
    'max_upload_bytes' => 2 * 1024 * 1024,
    // Demo credentials should never be shown on a public production website.
    'show_demo_credentials' => false,
];
