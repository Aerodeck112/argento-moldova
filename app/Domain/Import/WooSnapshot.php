<?php

namespace App\Domain\Import;

/** Citește un instantaneu în formatul WooCommerce Store API (fișiere .json sau .json.gz). */
final class WooSnapshot
{
    public function __construct(public readonly string $dir)
    {
        if (! is_dir($dir)) {
            throw new \RuntimeException("Directorul instantaneului nu există: {$dir}");
        }
    }

    public function has(string $name): bool
    {
        return is_file("{$this->dir}/{$name}.json") || is_file("{$this->dir}/{$name}.json.gz");
    }

    public function load(string $name): array
    {
        $plain = "{$this->dir}/{$name}.json";
        $raw = is_file($plain) ? file_get_contents($plain) : (is_file($plain.'.gz') ? gzdecode((string) file_get_contents($plain.'.gz')) : null);
        if ($raw === null || $raw === false) {
            return [];
        }

        return json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    }
}
