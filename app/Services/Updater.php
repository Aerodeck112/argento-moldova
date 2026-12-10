<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use ZipArchive;

/**
 * Actualizare din arhivă ZIP semnată (ed25519).
 *   update.json  — {"version", "from", "files": {cale: sha256}, "delete": [căi]}
 *   update.sig   — semnătura detașată (base64) a conținutului exact al update.json
 *   files/...    — fișierele noi sau modificate
 * Pași: verificare semnătură și sume de control → copie de siguranță (fișiere atinse + baza de date) → mentenanță →
 * fișiere → migrări → verificare → ieșire din mentenanță. La orice eroare se revine automat la copia de siguranță.
 */
class Updater
{
    /** zone pe care o actualizare nu are voie să le atingă */
    private const PROTECTED = ['.env', 'storage/', 'public/media/', 'bootstrap/cache/'];

    public function __construct(private readonly string $root, private readonly string $publicKeyB64) {}

    public static function make(): self
    {
        return new self(base_path(), (string) config('argento.update_public_key'));
    }

    public function currentVersion(): string
    {
        return trim((string) @file_get_contents($this->root.'/VERSION')) ?: '0.0.0';
    }

    /** @return array{version: string, from: string, files: array<string,string>, delete: list<string>} */
    public function verify(string $zipPath): array
    {
        if ($this->publicKeyB64 === '') {
            throw new RuntimeException('Cheia publică de actualizare nu este configurată (ARGENTO_UPDATE_PUBLIC_KEY).');
        }
        $key = base64_decode($this->publicKeyB64, true);
        if ($key === false || strlen($key) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
            throw new RuntimeException('Cheia publică de actualizare este invalidă.');
        }
        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('Arhiva nu poate fi deschisă.');
        }
        $json = $zip->getFromName('update.json');
        $sig = base64_decode(trim((string) $zip->getFromName('update.sig')), true);
        if ($json === false || $sig === false || strlen($sig) !== SODIUM_CRYPTO_SIGN_BYTES || ! sodium_crypto_sign_verify_detached($sig, $json, $key)) {
            throw new RuntimeException('Semnătura arhivei nu este validă. Actualizarea a fost respinsă.');
        }
        $m = json_decode($json, true);
        if (! is_array($m) || ! isset($m['version'], $m['from'], $m['files']) || ! is_array($m['files'])) {
            throw new RuntimeException('Manifest invalid.');
        }
        $m['delete'] = array_values($m['delete'] ?? []);
        if (version_compare($m['version'], $this->currentVersion(), '<=')) {
            throw new RuntimeException("Arhiva conține versiunea {$m['version']}, iar versiunea instalată este {$this->currentVersion()}.");
        }
        if ($m['from'] !== $this->currentVersion()) {
            throw new RuntimeException("Arhiva actualizează de la {$m['from']}, dar versiunea instalată este {$this->currentVersion()}.");
        }
        foreach ([...array_keys($m['files']), ...$m['delete']] as $path) {
            $this->assertSafe((string) $path);
        }
        foreach ($m['files'] as $path => $sha) {
            $data = $zip->getFromName('files/'.$path);
            if ($data === false || ! hash_equals((string) $sha, hash('sha256', $data))) {
                throw new RuntimeException("Fișier lipsă sau alterat în arhivă: {$path}");
            }
        }
        $zip->close();

        return $m;
    }

    private function assertSafe(string $path): void
    {
        if ($path === '' || str_contains($path, '..') || str_starts_with($path, '/') || str_contains($path, "\0") || str_contains($path, '\\')) {
            throw new RuntimeException("Cale nepermisă în manifest: {$path}");
        }
        foreach (self::PROTECTED as $p) {
            if ($path === rtrim($p, '/') || str_starts_with($path, $p)) {
                throw new RuntimeException("Actualizarea nu poate modifica {$path}.");
            }
        }
    }

    /** @return array{version: string, backup: string, files: int, deleted: int} */
    public function apply(string $zipPath): array
    {
        $m = $this->verify($zipPath);
        $from = $this->currentVersion();
        $backup = $this->backup(array_merge(array_keys($m['files']), $m['delete']), "inainte-de-{$m['version']}");
        Artisan::call('down', ['--retry' => 30]);
        try {
            $zip = new ZipArchive;
            $zip->open($zipPath);
            foreach ($m['files'] as $path => $sha) {
                $target = $this->root.'/'.$path;
                @mkdir(dirname($target), 0775, true);
                $tmp = $target.'.upd-tmp';
                if (file_put_contents($tmp, $zip->getFromName('files/'.$path)) === false || ! rename($tmp, $target)) {
                    throw new RuntimeException("Nu pot scrie {$path}.");
                }
            }
            $zip->close();
            foreach ($m['delete'] as $path) {
                @unlink($this->root.'/'.$path);
            }
            $this->refreshRuntime();
            if (Artisan::call('migrate', ['--force' => true]) !== 0) {
                throw new RuntimeException('Migrările au eșuat: '.Artisan::output());
            }
            if ($this->currentVersion() !== $m['version']) {
                throw new RuntimeException('Fișierul VERSION nu corespunde manifestului după copiere.');
            }
        } catch (\Throwable $e) {
            $this->restore($backup);
            Artisan::call('up');
            throw new RuntimeException("Actualizarea a eșuat și a fost anulată (revenire la {$from}): ".$e->getMessage(), 0, $e);
        }
        Artisan::call('up');
        AuditLog::record('system.updated', null, ['version' => $from], ['version' => $m['version'], 'backup' => basename($backup), 'files' => count($m['files'])]);

        return ['version' => $m['version'], 'backup' => basename($backup), 'files' => count($m['files']), 'deleted' => count($m['delete'])];
    }

    private function refreshRuntime(): void
    {
        foreach (glob($this->root.'/bootstrap/cache/*.php') ?: [] as $f) {
            @unlink($f);
        }
        foreach (glob($this->root.'/storage/framework/views/*.php') ?: [] as $f) {
            @unlink($f);
        }
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
    }

    // ————————————————————————— copii de siguranță —————————————————————————

    public function backupsDir(): string
    {
        return $this->root.'/storage/app/backups';
    }

    /** Copie restaurabilă: baza de date completă + fișierele indicate (cele pe care o actualizare le atinge). */
    public function backup(array $paths = [], string $label = 'manual'): string
    {
        $dir = $this->backupsDir().'/'.gmdate('Ymd-His').'-'.preg_replace('/[^A-Za-z0-9._-]/', '_', $label);
        if (! mkdir($dir.'/files', 0770, true)) {
            throw new RuntimeException('Nu pot crea directorul copiei de siguranță.');
        }
        $existing = [];
        $absent = [];
        foreach (array_unique($paths) as $path) {
            $src = $this->root.'/'.$path;
            if (is_file($src)) {
                @mkdir(dirname($dir.'/files/'.$path), 0770, true);
                if (! copy($src, $dir.'/files/'.$path)) {
                    throw new RuntimeException("Nu pot salva {$path}.");
                }
                $existing[] = $path;
            } else {
                $absent[] = $path; // fișier nou adus de actualizare: la revenire se șterge
            }
        }
        $tables = $this->dumpDatabase($dir.'/db.jsonl.gz');
        file_put_contents($dir.'/backup.json', json_encode(['version' => $this->currentVersion(), 'created_at' => gmdate('c'), 'files' => $existing, 'absent' => $absent, 'tables' => $tables,
            'db_sha256' => hash_file('sha256', $dir.'/db.jsonl.gz')], JSON_PRETTY_PRINT));

        return $dir;
    }

    /** @return array<string,int> tabel => număr de rânduri */
    private function dumpDatabase(string $file): array
    {
        $gz = gzopen($file, 'wb6');
        $counts = [];
        $enc = fn ($v) => $v === null || mb_check_encoding((string) $v, 'UTF-8') ? $v : ['b64' => base64_encode($v)];
        foreach (DB::select('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"') as $row) {
            $table = array_values((array) $row)[0];
            $create = ((array) DB::selectOne("SHOW CREATE TABLE `{$table}`"))['Create Table'];
            gzwrite($gz, json_encode(['table' => $table, 'create' => $create], JSON_UNESCAPED_UNICODE)."\n");
            $counts[$table] = 0;
            foreach (DB::table($table)->cursor() as $r) {
                gzwrite($gz, json_encode(['t' => $table, 'r' => array_map($enc, (array) $r)], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)."\n");
                $counts[$table]++;
            }
        }
        gzclose($gz);

        return $counts;
    }

    /** Readuce fișierele și baza de date la starea din copia de siguranță. */
    public function restore(string $dir): array
    {
        $meta = json_decode((string) @file_get_contents($dir.'/backup.json'), true);
        if (! is_array($meta) || ! is_file($dir.'/db.jsonl.gz') || ! hash_equals($meta['db_sha256'], hash_file('sha256', $dir.'/db.jsonl.gz'))) {
            throw new RuntimeException('Copia de siguranță este incompletă sau alterată.');
        }
        foreach ($meta['files'] as $path) {
            @mkdir(dirname($this->root.'/'.$path), 0775, true);
            copy($dir.'/files/'.$path, $this->root.'/'.$path);
        }
        foreach ($meta['absent'] as $path) {
            @unlink($this->root.'/'.$path);
        }
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        foreach (DB::select('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"') as $row) {
            DB::statement('DROP TABLE `'.array_values((array) $row)[0].'`');
        }
        $gz = gzopen($dir.'/db.jsonl.gz', 'rb');
        $rows = 0;
        while (($line = gzgets($gz)) !== false) {
            $j = json_decode($line, true);
            if (isset($j['create'])) {
                DB::statement($j['create']);
            } elseif (isset($j['t'])) {
                DB::table($j['t'])->insert(array_map(fn ($v) => is_array($v) ? base64_decode($v['b64']) : $v, $j['r']));
                $rows++;
            }
        }
        gzclose($gz);
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
        $this->refreshRuntime();

        return ['version' => $meta['version'], 'rows' => $rows, 'files' => count($meta['files'])];
    }

    /** @return list<array{name: string, version: ?string, created_at: ?string}> */
    public function backups(): array
    {
        $out = [];
        foreach (array_reverse(glob($this->backupsDir().'/*', GLOB_ONLYDIR) ?: []) as $d) {
            $m = json_decode((string) @file_get_contents($d.'/backup.json'), true) ?: [];
            $out[] = ['name' => basename($d), 'version' => $m['version'] ?? null, 'created_at' => $m['created_at'] ?? null];
        }

        return $out;
    }
}
