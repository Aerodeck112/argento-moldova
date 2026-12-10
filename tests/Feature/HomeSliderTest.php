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
}
