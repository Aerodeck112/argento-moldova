<?php

namespace Tests\Unit;

use App\Support\Ui;
use Tests\TestCase;

class LocalMediaTest extends TestCase
{
    public function test_links_use_the_local_copy_only_when_it_exists(): void
    {
        $dir = public_path('media/maistor/_test');
        @mkdir($dir, 0775, true);
        file_put_contents($dir.'/fisa tehnica.pdf', 'x');
        try {
            $html = '<a href="https://maistor.ro/wp-content/uploads/_test/fisa%20tehnica.pdf">Fișă</a> <img src="https://maistor.ro/wp-content/uploads/_test/lipsa.png"> <a href="https://maistor.ro/wp-content/uploads/../../.env">x</a>';
            $out = Ui::localMedia($html);
            $this->assertStringContainsString('/media/maistor/_test/fisa%20tehnica.pdf"', $out);
            $this->assertStringNotContainsString('maistor.ro/wp-content/uploads/_test/fisa', $out);
            $this->assertStringContainsString('https://maistor.ro/wp-content/uploads/_test/lipsa.png', $out);   // fără copie: rămâne legătura originală
            $this->assertStringContainsString('https://maistor.ro/wp-content/uploads/../../.env', $out);
        } finally {
            @unlink($dir.'/fisa tehnica.pdf');
            @rmdir($dir);
        }
    }
}
