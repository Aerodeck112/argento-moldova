<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegalPagesTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (\App\Support\Legal::PAGES as $slug => $title) {
            Page::query()->firstOrCreate(['slug' => $slug], ['locale' => 'ro', 'title' => $title, 'body' => \App\Support\Legal::source($slug), 'is_published' => true]);
        }
    }

    public function test_fresh_import_uses_argento_texts_instead_of_the_old_site(): void
    {
        Page::query()->delete();
        (require database_path('migrations/2026_12_22_000160_legal_pages.php'))->up();
        $this->assertSame(0, Page::query()->count());          // magazin gol: migrarea nu creează nimic, importul o face
        if (! ($dir = \App\Services\InitialSetup::snapshotDir())) {
            $this->markTestSkipped('Instantaneul catalogului nu este în acest pachet.');
        }
        app(\App\Domain\Import\CatalogImporter::class)->run(new \App\Domain\Import\WooSnapshot($dir));
        foreach (array_keys(\App\Support\Legal::PAGES) as $slug) {
            $this->assertStringContainsString('[[', Page::query()->where('slug', $slug)->value('body'), $slug);
        }
        foreach (Page::query()->where('is_published', true)->get() as $p) {
            $this->assertDoesNotMatchRegularExpression('/maistor|euro\s*narcis/iu', $p->title.' '.strip_tags($p->body), $p->slug);
        }
    }

    public function test_legal_pages_speak_for_argento_metal_and_moldova(): void
    {
        foreach (['termeni-si-conditii', 'politica-de-confidentialitate', 'politica-de-cookie'] as $slug) {
            $html = $this->get("/{$slug}/")->assertOk()->assertSee('Argento Metal SRL')->getContent();
            $this->assertDoesNotMatchRegularExpression('/maistor|euro\s*narcis|2016\/679|ANPC|ANSPDCP|\[\[/iu', $html, $slug);
            $this->assertStringNotContainsString('Rom&acirc;nia', $html);
            $this->assertStringNotContainsString('România', strip_tags(substr($html, strpos($html, '<h1'), strpos($html, '<footer') - strpos($html, '<h1'))));
        }
        $this->get('/termeni-si-conditii/')->assertSee('Legea nr. 105/2003')->assertSee('14 zile')->assertSee('office@argento.md');
        $this->get('/politica-de-confidentialitate/')->assertSee('Centrul Național pentru Protecția Datelor cu Caracter Personal')->assertSee('Anthropic')->assertSee('90 de zile');
        $this->get('/politica-de-cookie/')->assertSee('argento_cart')->assertSee('XSRF-TOKEN');
    }

    public function test_company_data_comes_from_settings_and_missing_idno_is_not_invented(): void
    {
        $this->get('/termeni-si-conditii/')->assertDontSee('IDNO');
        Setting::put('company', ['name' => 'Argento Metal SRL', 'idno' => '1012600012345', 'address' => 'str. Exemplu 1, Chișinău', 'phone' => '+373 22 000 000', 'email' => 'legal@argento.md']);
        $this->get('/politica-de-confidentialitate/')->assertSee('IDNO 1012600012345')->assertSee('str. Exemplu 1, Chișinău')->assertSee('legal@argento.md');
    }

    public function test_migration_replaces_the_romanian_texts_but_not_pages_rewritten_by_the_admin(): void
    {
        $m = require database_path('migrations/2026_12_22_000160_legal_pages.php');
        Page::query()->where('slug', 'termeni-si-conditii')->update(['body' => '<p>Website-ul www.maistor.ro, SC Euro Narcis SRL</p>']);
        Page::query()->where('slug', 'politica-de-cookie')->update(['body' => '<p>Textul nostru, scris de avocat.</p>']);
        $blog = Page::query()->create(['slug' => 'blog/vechi', 'locale' => 'ro', 'title' => 'Spiritul Maistor', 'body' => '<p>La Maistor…</p>', 'is_published' => true]);
        $ok = Page::query()->create(['slug' => 'blog/bun', 'locale' => 'ro', 'title' => 'Cum aleg vinclul', 'body' => '<p>Text general.</p><img src="https://maistor.ro/wp-content/uploads/vinclu.jpg" alt="">', 'is_published' => true]);
        $m->up();
        $this->assertStringContainsString('[[identificare]]', Page::query()->where('slug', 'termeni-si-conditii')->value('body'));
        $this->assertSame('<p>Textul nostru, scris de avocat.</p>', Page::query()->where('slug', 'politica-de-cookie')->value('body'));
        $this->assertFalse($blog->fresh()->is_published);
        $this->assertTrue($ok->fresh()->is_published);
    }
}
