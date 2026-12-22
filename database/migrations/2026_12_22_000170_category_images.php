<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;

/** Categoriile fără imagine primesc fotografia unui produs din ele. O eroare aici nu oprește actualizarea. */
return new class extends Migration
{
    public function up(): void
    {
        try {
            $r = app(\App\Services\CategoryImages::class)->fill();
            Log::info('Imagini categorii: '.$r['filled'].' completate, '.count($r['empty']).' rămase fără.');
        } catch (\Throwable $e) {
            Log::warning('Imagini categorii: '.$e->getMessage());
        }
    }

    public function down(): void {}
};
