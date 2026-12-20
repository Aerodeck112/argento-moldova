<?php

namespace Tests\Feature;

use App\Filament\Pages\LocalSeo;
use App\Models\LocalPage;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalSeoTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_every_region_has_a_page_in_both_languages(): void
    {
        $regions = config('local_seo.regions');
        $this->assertCount(35, $regions);
        foreach (array_keys($regions) as $slug) {
            $this->get("/livrare/{$slug}/")->assertOk()->assertSee($regions[$slug]['district']);
            $this->get("/ru/dostavka/{$slug}/")->assertOk()->assertSee($regions[$slug]['ru']);
        }
        $this->get('/livrare-in-moldova/')->assertOk()->assertSee('Soroca')->assertSee('hreflang="ru"', false);
        $this->get('/ru/dostavka/')->assertOk()->assertSee(config('local_seo.regions.soroca.ru'));
    }

    public function test_page_tells_the_truth_about_delivery(): void
    {
        // Chișinău are tarif fix; un raion fără zonă nu primește niciun preț inventat
        $this->get('/livrare/chisinau/')->assertOk()->assertSee('100,00 MDL')->assertSee('FAQPage', false)->assertSee('areaServed', false);
        $r = $this->get('/livrare/cahul/')->assertOk()->assertSee('ofertă de transport')->assertSee('Solicită parteneriat')->assertSee('Persoane fizice');
        $r->assertDontSee('google-site-verification', false);
        $main = substr($r->getContent(), strpos($r->getContent(), '<h1'));   // fără bara de sus a site-ului
        $this->assertStringNotContainsString('100,00 MDL', $main);
        $this->assertStringNotContainsString('250,00 MDL', $main);
        $this->assertStringContainsString('<link rel="canonical" href="'.LocalPage::url('cahul').'"', $r->getContent());
    }

    public function test_unknown_and_excluded_regions_are_404(): void
    {
        $this->get('/livrare/bender/')->assertNotFound();
        $this->get('/livrare/tiraspol/')->assertNotFound();
        $this->get('/ru/dostavka/nu-exista/')->assertNotFound();
    }

    public function test_note_and_unpublish(): void
    {
        LocalPage::create(['slug' => 'orhei', 'note_ro' => 'Livrăm în Orhei în fiecare joi.', 'note_ru' => 'Доставка по четвергам.', 'is_published' => true]);
        $this->get('/livrare/orhei/')->assertSee('Livrăm în Orhei în fiecare joi.');
        $this->get('/ru/dostavka/orhei/')->assertSee('Доставка по четвергам.')->assertDontSee('fiecare joi');
        LocalPage::query()->update(['is_published' => false]);
        $this->get('/livrare/orhei/')->assertNotFound();
        $this->get('/livrare-in-moldova/')->assertDontSee(LocalPage::url('orhei'), false);
        $this->get('/sitemap-livrare.xml')->assertOk()->assertDontSee('/livrare/orhei/', false)->assertSee('/livrare/soroca/', false)->assertSee('/ru/dostavka/soroca/', false);
    }

    public function test_robots_sitemap_llms_and_verification(): void
    {
        $this->get('/robots.txt')->assertSee('Disallow: /')->assertDontSee('GPTBot');   // staging: totul blocat
        config(['argento.staging' => false]);
        $this->get('/robots.txt')->assertSee('GPTBot')->assertSee('ClaudeBot')->assertSee('Disallow: /portal/')->assertSee('Sitemap:');
        $this->get('/sitemap.xml')->assertSee('sitemap-livrare.xml', false);
        $t = $this->get('/llms.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=utf-8')->getContent();
        $this->assertStringContainsString('Republica Moldova', $t);
        $this->assertStringContainsString(LocalPage::hubUrl(), $t);
        $this->assertStringNotContainsString('portal/', $t);

        Setting::put('seo', ['google' => 'abcDEF_123-x', 'bing' => 'B1NG']);
        $this->get('/')->assertSee('<meta name="google-site-verification" content="abcDEF_123-x">', false)->assertSee('<meta name="msvalidate.01" content="B1NG">', false)->assertSee('Livrare în toată Moldova');
    }

    public function test_admin_page_is_admin_only(): void
    {
        $this->actingAs($this->user('accountant'));
        $this->assertFalse(LocalSeo::canAccess());
        $this->actingAs($this->user('admin'));
        $this->assertTrue(LocalSeo::canAccess());
        $this->get('/admin/local-seo')->assertOk()->assertSee('Profil de companie Google');
    }
}
