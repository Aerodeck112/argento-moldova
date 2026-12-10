<?php

namespace App\Domain\Onec;

/**
 * 1C simulat, pe fișiere JSON într-un director (implicit storage/app/onec-sim):
 *   stock.json, invoices.json, payments.json  — ce „răspunde” 1C
 *   orders/{cheie}.json                       — comenzile „primite” de 1C
 *   catalog.json (opțional)                   — {"skus": [...], "partners": [...]} pentru a provoca erori de mapare
 *   mode.json (opțional)                      — {"push": "ok|timeout_after_accept|timeout_before_accept|unavailable"}
 * Servește testelor de contract și demonstrațiilor; NU dovedește conectarea la 1C real.
 */
class SimulatedOnecAdapter implements OnecAdapter
{
    public function __construct(private readonly string $dir)
    {
        if (! is_dir($dir.'/orders')) {
            mkdir($dir.'/orders', 0770, true);
        }
    }

    public function name(): string
    {
        return 'simulat';
    }

    private function read(string $file, mixed $default = []): mixed
    {
        $p = $this->dir.'/'.$file;
        if (! is_file($p)) {
            return $default;
        }
        $data = json_decode((string) file_get_contents($p), true);
        if (! is_array($data)) {
            throw new OnecUnavailable("Fișierul simulat {$file} nu este JSON valid.");
        }

        return $data;
    }

    private function assertUp(): void
    {
        if (($this->read('mode.json')['all'] ?? 'ok') === 'unavailable') {
            throw new OnecUnavailable('1C (simulat) nu răspunde.');
        }
    }

    public function fetchStock(): array
    {
        $this->assertUp();

        return $this->read('stock.json');
    }

    public function fetchInvoices(?string $cursor): array
    {
        $this->assertUp();

        return $this->read('invoices.json');
    }

    public function fetchPayments(?string $cursor): array
    {
        $this->assertUp();

        return $this->read('payments.json');
    }

    public function pushOrder(array $document, string $idempotencyKey): array
    {
        $this->assertUp();
        $mode = $this->read('mode.json')['push'] ?? 'ok';
        if ($mode === 'unavailable') {
            throw new OnecUnavailable('1C (simulat) nu răspunde.');
        }
        if ($mode === 'timeout_before_accept') {
            throw new OnecTimeout('Timp de răspuns depășit (comanda nu a ajuns).');
        }
        if ($existing = $this->findOrder($idempotencyKey)) {
            return $existing; // aceeași cheie => același document, fără dublură
        }
        $catalog = $this->read('catalog.json', null);
        if (is_array($catalog)) {
            foreach ($document['linii'] as $l) {
                if (isset($catalog['skus']) && ! in_array($l['cod_articol'], $catalog['skus'], true)) {
                    throw new OnecMappingError("Articolul {$l['cod_articol']} nu există în nomenclatorul 1C.");
                }
            }
            if (isset($catalog['partners']) && ! $document['partener']['persoana_fizica'] && ! in_array($document['partener']['id_1c'], $catalog['partners'], true)) {
                throw new OnecMappingError('Partenerul '.($document['partener']['id_1c'] ?: '(fără ID)').' nu există în 1C.');
            }
        }
        $n = count(glob($this->dir.'/orders/*.json')) + 1;
        $ref = 'SIM-CC-'.str_pad((string) $n, 6, '0', STR_PAD_LEFT);
        file_put_contents($this->path($idempotencyKey), json_encode(['ref' => $ref, 'document' => $document], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
        if ($mode === 'timeout_after_accept') {
            throw new OnecTimeout('Timp de răspuns depășit (1C a primit comanda, răspunsul s-a pierdut).');
        }

        return ['ref' => $ref];
    }

    public function findOrder(string $idempotencyKey): ?array
    {
        $p = $this->path($idempotencyKey);
        if (! is_file($p)) {
            return null;
        }

        return ['ref' => json_decode((string) file_get_contents($p), true)['ref']];
    }

    private function path(string $key): string
    {
        return $this->dir.'/orders/'.preg_replace('/[^A-Za-z0-9_-]/', '_', $key).'.json';
    }
}
