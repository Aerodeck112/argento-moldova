<?php

return [
    // Staging: fără indexare și fără expedierea notificărilor reale (emailurile rămân în jurnal, marcate „suppressed”).
    'staging' => (bool) env('ARGENTO_STAGING', true),
    'timezone' => 'Europe/Chisinau',
    'version' => trim((string) @file_get_contents(base_path('VERSION'))) ?: '0.0.0',
    'install_secret' => env('ARGENTO_INSTALL_SECRET'),
    // Schimbul cu 1C. „simulated” = 1C pe fișiere, pentru teste de contract; adaptorul real se adaugă după confirmarea accesului.
    'onec' => [
        'driver' => env('ARGENTO_ONEC_DRIVER', 'simulated'),
        'sim_dir' => env('ARGENTO_ONEC_SIM_DIR', storage_path('app/onec-sim')),
        'stock_every_minutes' => (int) env('ARGENTO_ONEC_STOCK_EVERY', 15),
        'invoices_every_minutes' => (int) env('ARGENTO_ONEC_INVOICES_EVERY', 30),
        // trecut pe true numai după un schimb complet validat de contabilă cu instanța desemnată
        'verified_with_real_instance' => false,
    ],
    'update_public_key' => env('ARGENTO_UPDATE_PUBLIC_KEY', ''),
];
