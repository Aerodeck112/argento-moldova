<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;

/** A doua parte a fotografiilor GEBOL: se copiază la locul lor și se marchează ca disponibile. */
return new class extends Migration
{
    public function up(): void
    {
        try {
            Log::info('GEBOL fotografii: '.app(\App\Services\GebolCatalog::class)->refreshMedia().' rămase fără fișier.');
        } catch (\Throwable $e) {
            Log::warning('GEBOL fotografii: '.$e->getMessage());
        }
    }

    public function down(): void {}
};
