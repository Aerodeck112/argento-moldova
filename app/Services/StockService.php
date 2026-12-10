<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\StockLevel;
use App\Models\StockReservation;
use App\Models\SyncState;
use App\Models\Variant;

/**
 * Disponibil = stoc 1C (pe depozit, la momentul as_of) − rezervări ACTIVE din platformă.
 * Când 1C confirmă preluarea unei comenzi, rezervarea trece în „taken_by_1c”: din acel moment stocul
 * raportat de 1C o include deja, deci nu se mai scade a doua oară.
 * Fără nicio sincronizare 1C pentru articol, disponibilul este „necunoscut” (nu zero).
 */
class StockService
{
    /** @return array{known: bool, available: ?float, as_of: ?\Illuminate\Support\Carbon, stale: bool} */
    public function availability(Variant $variant): array
    {
        $levels = StockLevel::query()->where('variant_id', $variant->id)->get();
        if ($levels->isEmpty()) {
            return ['known' => false, 'available' => null, 'as_of' => null, 'stale' => false];
        }
        $reserved = (int) StockReservation::query()->where('variant_id', $variant->id)->where('status', 'active')->sum('qty');
        $asOf = $levels->min('as_of');

        return ['known' => true, 'available' => (float) $levels->sum('qty') - $reserved, 'as_of' => $asOf, 'stale' => $this->isStale($asOf)];
    }

    public function isStale(?\DateTimeInterface $asOf): bool
    {
        $maxAge = (int) (Setting::get('stock', [])['max_age_minutes'] ?? 180);

        return $asOf === null || now()->diffInMinutes($asOf, true) > $maxAge;
    }

    /** blochează comanda („block”) sau o trimite la verificare („verify”) când sincronizarea e veche */
    public function stalePolicy(): string
    {
        return (string) (Setting::get('stock', [])['stale_policy'] ?? 'verify');
    }

    public function streamState(string $stream = 'stock'): ?SyncState
    {
        return SyncState::query()->find($stream);
    }
}
