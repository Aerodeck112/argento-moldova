<?php

namespace Tests\Feature;

use App\Models\HomeBlock;
use App\Models\Product;
use App\Models\Variant;
use App\Services\SizeFinder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class HomeSliderTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_home_shows_slider_and_configurator(): void
    {
        $r = $this->get('/')->assertOk();
        $r->assertSee('data-slider', false)->assertSee('media/slider/productie.webp', false)->assertSee('id="configurator"', false);
        $this->assertSame(4, substr_count($r->getContent(), 'data-go='));
        $this->assertSame(1, substr_count($r->getContent(), '<h1'));
    }

    public function test_slide_with_missing_image_is_skipped(): void
    {
        $b = HomeBlock::query()->where('type', 'slider')->firstOrFail();
        $d = $b->data;
        $d['slides'][0]['image'] = 'slider/nu-exista.webp';
        $b->update(['data' => $d]);
        $this->get('/')->assertOk()->assertDontSee('nu-exista.webp', false);
        $this->assertCount(3, $b->fresh()->slides());
    }

    public function test_size_parser(): void
    {
        $this->assertSame([6.0, 80.0, false], SizeFinder::parse('6,0×80'));
        $this->assertSame([10.0, 160.0, true], SizeFinder::parse('M10 x 160 mm'));
        $this->assertSame([12.0, 50.0, false], SizeFinder::parse('12X050'));
        $this->assertNull(SizeFinder::parse('115x2x22.23mm'));
        $this->assertNull(SizeFinder::parse('M12'));
        $this->assertNull(SizeFinder::parse('TX30x25mm'));
        $this->assertSame('bolt', SizeFinder::shape('Șurub metric cap hexagonal', true));
        $this->assertSame('drill', SizeFinder::shape('Burghiu beton', false));
        $this->assertSame('rod', SizeFinder::shape('Diblu fixare izolație', false));
    }

    public function test_index_lists_only_sellable_variants_with_both_dimensions(): void
    {
        Cache::forget(SizeFinder::CACHE_KEY);
        $p = Product::query()->create(['name' => 'Șurub de probă', 'slug' => 'surub-de-proba', 'status' => 'published']);
        $ok = Variant::query()->create(['product_id' => $p->id, 'sku' => 'T-6X80', 'label' => '6×80', 'price_minor' => 250, 'min_qty' => 10]);
        Variant::query()->create(['product_id' => $p->id, 'sku' => 'T-FARA-PRET', 'label' => '6×100']);
        Variant::query()->create(['product_id' => $p->id, 'sku' => 'T-M8', 'label' => 'M8', 'price_minor' => 100]);
        $j = $this->getJson('/configurator/dimensiuni.json')->assertOk()->json();
        $skus = array_column($j['variants'], 4);
        $this->assertContains('T-6X80', $skus);
        $this->assertNotContains('T-FARA-PRET', $skus);
        $this->assertNotContains('T-M8', $skus);
        $row = collect($j['variants'])->firstWhere(4, 'T-6X80');
        $this->assertSame([$ok->id, 6, 80, 250, 10], [$row[0], $row[2], $row[3], $row[5], $row[7]]);
        $this->assertSame('/produs/surub-de-proba/', $j['products'][$row[1]][1]);
    }

    public function test_search_suggestions_and_quick_add_from_card(): void
    {
        $p = Product::query()->create(['name' => 'Balama de probă zincată', 'slug' => 'balama-de-proba', 'status' => 'published', 'min_price_minor' => 1500, 'max_price_minor' => 1500]);
        $v = Variant::query()->create(['product_id' => $p->id, 'sku' => 'T-BAL-1', 'price_minor' => 1500, 'min_qty' => 4]);
        $p->rebuildSearchText();
        Product::query()->create(['name' => 'Balama ascunsă', 'slug' => 'balama-ascunsa', 'status' => 'draft'])->rebuildSearchText();

        $j = $this->getJson('/cautare/sugestii.json?q=balama+proba')->assertOk()->json();
        $this->assertSame(['Balama de probă zincată'], array_column($j['products'], 'name'));
        $this->assertSame('/produs/balama-de-proba/', $j['products'][0]['url']);
        $this->assertSame(1500, $j['products'][0]['price']);
        $this->assertSame(0, $this->getJson('/cautare/sugestii.json?q=a')->json('total'));

        // cardul unui produs cu o singură variantă adaugă direct cantitatea minimă
        $this->get('/cautare/?q=balama+proba+zincata&page=1')->assertOk()->assertSee('name="items['.$v->id.']" value="4"', false);
        $this->post('/cos/adauga', ['items' => [$v->id => 4]])->assertRedirect();
        $this->get('/cos/')->assertOk()->assertSee('T-BAL-1');
    }

    public function test_header_has_full_category_menu(): void
    {
        $this->get('/')->assertOk()->assertSee('id="mega"', false)->assertSee('data-mega-open', false)->assertSee('data-suggest', false);
    }

    public function test_live_switch_overrides_staging_and_mail_falls_back(): void
    {
        config(['argento.staging' => true, 'mail.default' => 'smtp', 'mail.mailers.smtp.host' => null, 'mail.from.address' => null, 'app.url' => 'https://www.exemplu.md']);
        $this->get('/')->assertSee('Mediu de probă');
        $this->get('/robots.txt')->assertSee('Disallow: /');

        \App\Models\Setting::put('site_live', true);
        $boot = new \ReflectionMethod(\App\Providers\AppServiceProvider::class, 'applyLiveMode');
        $boot->invoke(app()->getProvider(\App\Providers\AppServiceProvider::class));

        $this->assertFalse(config('argento.staging'));
        $this->assertSame('sendmail', config('mail.default'));
        $this->assertNotEmpty(config('mail.from.address'));
        $this->get('/')->assertDontSee('Mediu de probă')->assertDontSee('noindex', false);
    }

    public function test_initial_setup_imports_bundled_catalog_once_without_network(): void
    {
        \Illuminate\Support\Facades\Http::fake(fn () => throw new \RuntimeException('rețeaua nu trebuie folosită'));
        $this->assertSame(0, Product::query()->count());
        $r = app(\App\Services\InitialSetup::class)->run();
        $this->assertTrue($r['imported']);
        $this->assertSame(552, $r['products']);   // 533 din site-ul vechi + 19 produse GEBOL din stoc
        $this->assertGreaterThan(700, \App\Models\Media::query()->where('status', 'ok')->count());
        $this->assertFalse(app(\App\Services\InitialSetup::class)->run()['imported']);
        $this->get('/produs/cleste-cu-taiere-laterala/')->assertOk()->assertSee('119MSTCLD160');
    }
}
