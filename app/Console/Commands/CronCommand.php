<?php

namespace App\Console\Commands;

use App\Models\OutboxEmail;
use App\Models\SyncState;
use App\Services\Mailer;
use App\Services\OnecSync;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Singura intrare de cron pentru cPanel (la 5 minute):  php artisan argento:cron
 * Blocarea împiedică suprapunerea a două rulări; fiecare sarcină e independentă, iar eșecul uneia nu le oprește pe celelalte.
 * Sarcinile sunt idempotente, deci o rulare ratată se recuperează la următoarea.
 */
class CronCommand extends Command
{
    protected $signature = 'argento:cron';

    protected $description = 'Rulează sarcinile periodice (e-mailuri, schimb 1C) fără suprapunere';

    private array $log = [];

    public function handle(): int
    {
        $this->log = [];
        $started = microtime(true);
        $lock = Cache::lock('argento:cron', 600);
        if (! $lock->get()) {
            $this->line('O rulare anterioară este încă activă; ies.');

            return self::SUCCESS;
        }
        try {
            $this->task('configurare inițială', fn () => json_encode(app(\App\Services\InitialSetup::class)->run()));
            $this->task('e-mailuri', function () {
                $n = 0;
                foreach (OutboxEmail::query()->whereIn('status', ['queued', 'failed'])->where('attempts', '<', 5)->orderBy('id')->limit(40)->get() as $m) {
                    app(Mailer::class)->send($m);
                    $n++;
                }

                return $n;
            });
            $this->task('campanii email', fn () => app(\App\Services\Marketing::class)->tick());
            $this->task('prospectare AI', function () {
                $s = app(\App\Services\Ai\AiProspector::class)->runNext();

                return $s ? "{$s->district} / {$s->sector}: {$s->status}, {$s->added} adăugate" : 'nimic în coadă';
            });
            $this->task('imagini categorii', fn () => app(\App\Services\CategoryImages::class)->fill()['filled'].' completate');
            $this->task('jurnal chat: curățare', fn () => \App\Models\ChatLog::query()->where('created_at', '<', now()->subDays(90))->delete());
            $this->task('1C: comenzi de reluat', fn () => app(OnecSync::class)->retryDue());
            $this->task('1C: stoc', fn () => $this->due('stock', config('argento.onec.stock_every_minutes')) ? json_encode(app(OnecSync::class)->syncStock()['updated']) : 'nu e scadent');
            $this->task('1C: facturi și plăți', fn () => $this->due('invoices', config('argento.onec.invoices_every_minutes')) ? json_encode(app(OnecSync::class)->syncInvoices()) : 'nu e scadent');
            $this->task('agenți: apeluri de scadență', fn () => json_encode(app(\App\Services\FieldRules::class)->dueCalls()));
            $this->task('agenți: poze mașină', fn () => json_encode(app(\App\Services\FieldRules::class)->carPhotos()));
        } finally {
            $lock->release();
            // urma ultimei rulări, afișată în Panou → Sistem: fără ea nu se poate ști dacă sarcina din cPanel chiar pornește
            try {
                \App\Models\Setting::put('cron_last', ['at' => now()->toIso8601String(), 'seconds' => round(microtime(true) - $started, 1), 'php' => PHP_VERSION,
                    'via' => PHP_SAPI === 'cli' ? 'linie de comandă (cron)' : 'buton din panou', 'errors' => array_values(array_filter($this->log, fn ($l) => $l['error'])), 'tasks' => count($this->log)]);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return self::SUCCESS;
    }

    private function due(string $stream, int $minutes): bool
    {
        $last = SyncState::query()->find($stream)?->last_attempt_at;

        return $last === null || $last->diffInMinutes(now()) >= $minutes;
    }

    private function task(string $name, \Closure $run): void
    {
        try {
            $this->line($name.': '.$run());
            $this->log[] = ['name' => $name, 'error' => null];
        } catch (\Throwable $e) {
            report($e);
            $this->error($name.': '.$e->getMessage());
            $this->log[] = ['name' => $name, 'error' => mb_substr($e->getMessage(), 0, 300)];
        }
    }
}
