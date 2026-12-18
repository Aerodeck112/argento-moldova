<?php

namespace App\Domain\Import;

use App\Models\Media;
use Illuminate\Support\Facades\Http;

/**
 * Copiază efectiv fișierele media în public/media și le verifică integritatea
 * (cod HTTP, lungime declarată, semnătura formatului, sha256). După copiere site-ul nu mai depinde de WordPress.
 */
final class MediaSync
{
    public function root(): string
    {
        return public_path('media');
    }

    /** @return array{ok: int, missing: int, invalid: int, skipped: int} */
    public function sync(?int $limit = null, bool $force = false, ?callable $progress = null, bool $localOnly = false): array
    {
        $stats = ['ok' => 0, 'missing' => 0, 'invalid' => 0, 'skipped' => 0];
        $q = Media::query()->orderByRaw("status = 'ok'")->orderBy('id'); // întâi fișierele încă neverificate
        if ($limit) {
            $q->limit($limit);
        }
        foreach ($q->cursor() as $m) {
            $changed = false;
            if ($force || $m->status !== 'ok' || ! is_file($this->root().'/'.$m->path)) {
                $r = $this->fetch($m->source_url, $m->path, $force, $localOnly);
                $m->fill(['status' => $r['status'], 'error' => $r['error'], 'bytes' => $r['bytes'], 'sha256' => $r['sha256'], 'mime' => $r['mime'], 'width' => $r['width'], 'height' => $r['height']]);
                $stats[$r['status']]++;
                $changed = true;
            } else {
                $stats['skipped']++;
            }
            $rend = $m->renditions ?? [];
            foreach ($rend as $k => $info) {
                if ($force || ($info['status'] ?? '') !== 'ok' || ! is_file($this->root().'/'.$info['path'])) {
                    $r = $this->fetch($info['source_url'], $info['path'], $force, $localOnly);
                    $rend[$k] = ['source_url' => $info['source_url'], 'path' => $info['path'], 'status' => $r['status'], 'width' => $r['width'], 'height' => $r['height']];
                    $changed = true;
                }
            }
            if ($changed) {
                $m->renditions = $rend ?: null;
                $m->save();
            }
            $progress && $progress($m);
        }

        return $stats;
    }

    /** @return array{status: string, error: ?string, bytes: ?int, sha256: ?string, mime: ?string, width: ?int, height: ?int} */
    private function fetch(string $url, string $relPath, bool $force = false, bool $localOnly = false): array
    {
        $fail = fn (string $status, string $error) => ['status' => $status, 'error' => $error, 'bytes' => null, 'sha256' => null, 'mime' => null, 'width' => null, 'height' => null];
        if (str_contains($relPath, '..')) {
            return $fail('invalid', 'Cale nepermisă.');
        }
        // fișier deja copiat (ex. reluare după întrerupere): se verifică local, fără o nouă descărcare
        $dest = $this->root().'/'.$relPath;
        if (! $force && is_file($dest) && ($body = file_get_contents($dest)) !== false && ($info = self::probe($body)) !== null) {
            return ['status' => 'ok', 'error' => null, 'bytes' => strlen($body), 'sha256' => hash('sha256', $body), 'mime' => $info[0], 'width' => $info[1], 'height' => $info[2]];
        }
        if ($localOnly) {
            return $fail('missing', 'Fișierul nu există în copia locală.');
        }
        try {
            $resp = Http::retry(3, 1000, throw: false)->timeout(60)->withUserAgent('argento-migration')->get($url);
        } catch (\Throwable $e) {
            return $fail('missing', 'Eroare de rețea: '.mb_substr($e->getMessage(), 0, 200));
        }
        if (! $resp->successful()) {
            return $fail('missing', 'HTTP '.$resp->status());
        }
        $body = $resp->body();
        $declared = $resp->header('Content-Length');
        if ($declared !== '' && $declared !== null && ! $resp->header('Content-Encoding') && (int) $declared !== strlen($body)) {
            return $fail('invalid', "Lungime primită ".strlen($body)." ≠ declarată {$declared}.");
        }
        $info = self::probe($body);
        if ($info === null) {
            return $fail('invalid', 'Conținutul nu este o imagine recunoscută (AVIF/WebP/JPEG/PNG/GIF/SVG).');
        }
        @mkdir(dirname($dest), 0775, true);
        $tmp = $dest.'.part';
        if (file_put_contents($tmp, $body) !== strlen($body) || ! rename($tmp, $dest)) {
            return $fail('invalid', 'Scriere eșuată pe disc.');
        }

        return ['status' => 'ok', 'error' => null, 'bytes' => strlen($body), 'sha256' => hash('sha256', $body), 'mime' => $info[0], 'width' => $info[1], 'height' => $info[2]];
    }

    /** @return array{0: string, 1: ?int, 2: ?int}|null  [mime, lățime, înălțime] */
    public static function probe(string $bytes): ?array
    {
        if (strlen($bytes) < 16) {
            return null;
        }
        // AVIF: ISO-BMFF cu brand avif/avis; dimensiunile sunt în caseta „ispe”
        if (substr($bytes, 4, 4) === 'ftyp' && preg_match('/avi[fs]/', substr($bytes, 8, 24))) {
            $w = $h = null;
            if (($p = strpos($bytes, 'ispe')) !== false && strlen($bytes) >= $p + 16) {
                $w = unpack('N', substr($bytes, $p + 8, 4))[1];
                $h = unpack('N', substr($bytes, $p + 12, 4))[1];
            }

            return ['image/avif', $w, $h];
        }
        if (str_starts_with(ltrim(substr($bytes, 0, 512)), '<?xml') || stripos(substr($bytes, 0, 512), '<svg') !== false) {
            return stripos($bytes, '<script') === false ? ['image/svg+xml', null, null] : null;
        }
        $i = @getimagesizefromstring($bytes);
        if ($i && in_array($i['mime'], ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
            return [$i['mime'], $i[0], $i[1]];
        }

        return null;
    }
}
