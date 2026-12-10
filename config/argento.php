<?php

return [
    // Staging: fără indexare și fără expedierea notificărilor reale (emailurile rămân în jurnal, marcate „suppressed”).
    'staging' => (bool) env('ARGENTO_STAGING', true),
    'timezone' => 'Europe/Chisinau',
    'version' => trim((string) @file_get_contents(base_path('VERSION'))) ?: '0.0.0',
    'install_secret' => env('ARGENTO_INSTALL_SECRET'),
    'update_public_key' => env('ARGENTO_UPDATE_PUBLIC_KEY', ''),
];
