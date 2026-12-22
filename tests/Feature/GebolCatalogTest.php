<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Media;
use App\Models\Product;
use App\Models\Variant;
use App\Services\Assortment;
use App\Services\GebolCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GebolCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_gebol_gloves_from_stock_are_added_once_with_prices_in_mdl(): void
    {
        $this->assertSame('categoria „Echipamente de protecție / Mănuși” nu există', app(GebolCatalog::class)->run()['skipped']);
        $parent = Category::query()->create(['name' => 'Echipamente de protecție', 'slug' => 'echipamente-de-protectie', 'path' => 'echipamente-de-protectie', 'depth' => 0, 'is_active' => true]);
        $cat = Category::query()->create(['name' => 'Mănuși', 'slug' => 'manusi', 'path' => 'echipamente-de-protectie/manusi', 'parent_id' => $parent->id, 'depth' => 1, 'is_active' => false]);
        $other = $this->variant(5000);

        $r = app(GebolCatalog::class)->run();
        $this->assertSame(['added' => 19, 'variants' => 50, 'skipped' => ''], $r);

        // prețul de pe maistor.ro (21,90 lei) × 4 = 87,60 MDL; vânzare la cutie de 12 perechi
        $v = Variant::query()->where('sku', '709290')->firstOrFail();
        $this->assertSame([8760, 12, 12, 'Mărimea 10', true], [$v->price_minor, $v->min_qty, $v->qty_step, $v->label, $v->is_active]);
        $p = $v->product;
        $this->assertSame(['Mănuși de protecție Cool Grip', 'published', 'GEBOL', $cat->id], [$p->name, $p->status, $p->brand->name, $p->primary_category_id]);
        $this->assertStringNotContainsString('<img', $p->description);
        $this->assertSame(3, $p->variants()->count());                       // doar mărimile din lista de stoc
        $this->assertNull(Variant::query()->where('sku', '709829')->first()); // Eco Cut C Plus mărimea 11 nu e în stoc
        $this->assertTrue($cat->fresh()->is_active);
        $this->assertNotNull($cat->fresh()->image_media_id);
        // fotografiile sunt livrate cu aplicația
        $this->assertSame(0, Media::query()->where('path', 'like', 'ro/%')->where('status', '!=', 'ok')->count());
        $this->assertFileExists(public_path('media/'.$p->media()->first()->path));
        // restul catalogului rămâne neatins, iar lista de stoc păstrează toate codurile adăugate
        $this->assertSame('published', $other->product->fresh()->status);
        $plan = app(Assortment::class)->plan(app(Assortment::class)->read(base_path(Assortment::BUNDLED)));
        $this->assertEmpty(array_intersect($plan['remove'], Variant::query()->where('wc_id', '>', 9000000)->pluck('id')->all()));

        $this->get('/produs/manusi-de-protectie-cool-grip/')->assertOk()->assertSee('87,60 MDL')->assertSee('709288');

        // a doua rulare nu dublează și nu suprascrie prețurile schimbate în panou
        $v->update(['price_minor' => 9000]);
        $this->assertSame(0, app(GebolCatalog::class)->run()['added']);
        $this->assertSame(9000, $v->fresh()->price_minor);
        $this->assertSame(20, Product::query()->count());
    }
}
