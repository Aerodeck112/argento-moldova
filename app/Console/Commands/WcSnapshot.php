<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class WcSnapshot extends Command
{
    protected $signature = 'argento:wc-snapshot {dir : Unde se salvează} {--url=https://argento.md : Magazinul sursă}';

    protected $description = 'Descarcă un instantaneu public al catalogului prin WooCommerce Store API (fără date private)';

    public function handle(): int
    {
        $dir = rtrim($this->argument('dir'), '/');
        @mkdir($dir, 0775, true);
        $base = rtrim($this->option('url'), '/').'/wp-json/';
        $sets = [
            'products' => 'wc/store/v1/products', 'variations' => 'wc/store/v1/products',
            'categories' => 'wc/store/v1/products/categories', 'tags' => 'wc/store/v1/products/tags',
            'brands' => 'wc/store/v1/products/brands', 'pages' => 'wp/v2/pages', 'posts' => 'wp/v2/posts',
        ];
        foreach ($sets as $name => $path) {
            $all = [];
            for ($page = 1; ; $page++) {
                $resp = Http::retry(3, 1500)->timeout(90)->withUserAgent('argento-migration')->get($base.$path, ['per_page' => 100, 'page' => $page] + ($name === 'variations' ? ['type' => 'variation'] : []));
                if (! $resp->successful()) {
                    $this->error("{$name}: HTTP {$resp->status()}");

                    return self::FAILURE;
                }
                $all = array_merge($all, $resp->json());
                $pages = (int) ($resp->header('X-WP-TotalPages') ?: 1);
                if ($page >= $pages) {
                    break;
                }
                usleep(300000);
            }
            file_put_contents("{$dir}/{$name}.json.gz", gzencode(json_encode($all, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 9));
            $this->line(sprintf('%-11s %d', $name, count($all)));
        }

        return self::SUCCESS;
    }
}
