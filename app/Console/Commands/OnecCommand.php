<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\OnecSync;
use Illuminate\Console\Command;

class OnecCommand extends Command
{
    protected $signature = 'argento:onec {action : stock|invoices|push|retry} {order? : numărul comenzii, pentru push}';

    protected $description = 'Schimb cu 1C: stoc, facturi și plăți, trimiterea unei comenzi, reluarea trimiterilor scadente';

    public function handle(OnecSync $sync): int
    {
        try {
            $out = match ($this->argument('action')) {
                'stock' => $sync->syncStock(),
                'invoices' => $sync->syncInvoices(),
                'retry' => ['reluate' => $sync->retryDue()],
                'push' => (function () use ($sync) {
                    $log = $sync->pushOrder(Order::query()->where('number', $this->argument('order'))->firstOrFail());

                    return ['stare' => $log->status, 'ref_1c' => $log->external_key, 'incercari' => $log->attempts, 'eroare' => $log->error];
                })(),
                default => throw new \InvalidArgumentException('Acțiune necunoscută.'),
            };
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->line(json_encode($out, JSON_UNESCAPED_UNICODE));

        return self::SUCCESS;
    }
}
