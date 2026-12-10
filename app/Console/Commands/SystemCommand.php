<?php

namespace App\Console\Commands;

use App\Services\Updater;
use Illuminate\Console\Command;

class SystemCommand extends Command
{
    protected $signature = 'argento:system {action : backup|backups|restore|verify-update|update} {target? : arhiva de actualizare sau numele copiei de siguranță}';

    protected $description = 'Copii de siguranță, restaurare și actualizare din arhivă semnată';

    public function handle(): int
    {
        $u = Updater::make();
        try {
            $out = match ($this->argument('action')) {
                'backup' => ['copie' => basename($u->backup([], 'manual'))],
                'backups' => $u->backups(),
                'restore' => $u->restore($u->backupsDir().'/'.basename((string) $this->argument('target'))),
                'verify-update' => array_diff_key($u->verify((string) $this->argument('target')), ['files' => 1]) + ['fisiere' => count($u->verify((string) $this->argument('target'))['files'])],
                'update' => $u->apply((string) $this->argument('target')),
                default => throw new \InvalidArgumentException('Acțiune necunoscută.'),
            };
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->line(json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        return self::SUCCESS;
    }
}
