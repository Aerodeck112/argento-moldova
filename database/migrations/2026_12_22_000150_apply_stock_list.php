<?php

use App\Models\Setting;
use App\Services\Assortment;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;

/**
 * Aplică o singură dată lista de stoc din 22.12.2026: pe site rămân doar articolele din listă.
 * Cerut explicit de firmă. Nu șterge nimic (dezactivează și arhivează) și poate fi anulat din
 * Panou → Catalog → Asortiment din stoc. Un magazin gol sau o listă care nu se potrivește rămâne neatins.
 */
return new class extends Migration
{
    public function up(): void
    {
        try {
            $last = Setting::get('assortment_last');
            if ($last && empty($last['undone_at'])) {
                return;   // deja aplicată din panou
            }
            $a = app(Assortment::class);
            $r = $a->apply($a->plan($a->read(base_path(Assortment::BUNDLED))), 'lista de stoc din 22.12.2026 (aplicată automat la actualizare)');
            Log::info('Asortiment aplicat la actualizare', $r);
        } catch (\Throwable $e) {
            // actualizarea nu are voie să eșueze din cauza acestui pas; lista se poate aplica din panou
            Log::warning('Lista de stoc nu a fost aplicată automat: '.$e->getMessage());
        }
    }

    public function down(): void {}
};
