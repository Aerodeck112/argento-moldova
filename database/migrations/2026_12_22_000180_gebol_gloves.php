<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;

/** Adaugă mănușile GEBOL din stoc (date de pe maistor.ro). O eroare aici nu oprește actualizarea. */
return new class extends Migration
{
    public function up(): void
    {
        try {
            if (\App\Models\Product::query()->count() === 0) {
                return; // magazin încă gol: se adaugă după importul inițial
            }
            Log::info('GEBOL: '.json_encode(app(\App\Services\GebolCatalog::class)->run(), JSON_UNESCAPED_UNICODE));
        } catch (\Throwable $e) {
            Log::warning('GEBOL: '.$e->getMessage());
        }
    }

    public function down(): void {}
};
