<?php

use App\Services\InitialSetup;
use Illuminate\Database\Migrations\Migration;

/**
 * Magazin fără produse (instalare nouă sau actualizare peste o instalare goală): catalogul se importă
 * singur din instantaneul livrat. Un eșec aici nu oprește instalarea; importul rămâne disponibil în panou.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }
        try {
            app(InitialSetup::class)->run();
        } catch (Throwable $e) {
            report($e);
        }
    }

    public function down(): void {}
};
