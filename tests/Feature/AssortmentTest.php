<?php

namespace Tests\Feature;

use App\Models\OrderItem;
use App\Models\Setting;
use App\Services\Assortment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AssortmentTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_bundled_list_is_readable_and_373_codes_match_the_same_article(): void
    {
        $a = app(Assortment::class);
        $list = $a->read(base_path(Assortment::BUNDLED));
        $this->assertCount(1227, $list);

        $keepExact = $this->variant(1000, ['sku' => '102076 040Z']);
        $keepMd = $this->variant(1000, ['sku' => '103946 000']);           // în listă ca 373946 000
        $extra = $this->variant(1000, ['sku' => '999EXTRA 001']);
        $sibling = \App\Models\Variant::query()->forceCreate(['product_id' => $keepExact->product_id, 'sku' => '999SIB 002', 'price_minor' => 500, 'is_active' => true, 'unit' => 'buc']);
        $plan = $a->plan($list);
        $this->assertEqualsCanonicalizing([$keepExact->id, $keepMd->id], $plan['keep']);
        $this->assertSame(1, $plan['exact']);
        $this->assertSame(1, $plan['md']);
        $this->assertContains($extra->id, $plan['remove']);
        $this->assertSame([$extra->product_id], $plan['products_gone']);
        $this->assertSame(1, $plan['products_partial']);

        // o listă care se potrivește cu prea puțin nu are voie să golească site-ul
        try {
            $a->apply($plan, 'test');
            $this->fail('trebuia refuzat');
        } catch (ValidationException) {
            $this->assertTrue($extra->fresh()->is_active);
        }
    }

    public function test_apply_hides_extras_keeps_orders_and_undo_restores(): void
    {
        $a = app(Assortment::class);
        $cat = $this->category('Categorie care se golește');
        $keep = collect(range(1, 25))->map(fn ($i) => $this->variant(1000 + $i, ['sku' => 'KEEP'.str_pad($i, 3, '0', STR_PAD_LEFT)]));
        $extra = $this->variant(700, ['sku' => 'GONE001'], $cat);
        $sibling = \App\Models\Variant::query()->forceCreate(['product_id' => $keep[0]->product_id, 'sku' => 'GONE002', 'price_minor' => 100, 'is_active' => true, 'unit' => 'buc']);
        $keep[0]->product->refreshPriceRange();
        $this->assertSame(100, $keep[0]->product->fresh()->min_price_minor);
        $extra->product->rebuildSearchText();

        $list = $keep->map(fn ($v) => ['code' => $v->sku, 'name' => 'x'])->all();
        $r = $a->apply($a->plan($list), 'test');
        $this->assertSame(2, $r['variants_off']);
        $this->assertSame(1, $r['products_archived']);
        $this->assertFalse($extra->fresh()->is_active);
        $this->assertSame('archived', $extra->product->fresh()->status);
        $this->assertFalse($cat->fresh()->is_active);
        $this->assertSame(1001, $keep[0]->product->fresh()->min_price_minor);      // prețul „de la” nu mai vine din varianta scoasă
        $this->assertTrue($keep[5]->fresh()->is_active);
        $this->get($extra->product->url())->assertNotFound();
        $this->get($keep[0]->product->url())->assertOk()->assertSee('KEEP001')->assertDontSee('GONE002');
        $this->post('/cos/adauga', ['items' => [$sibling->id => 1]]);
        $this->assertSame(0, \App\Models\CartItem::query()->count());
        $this->assertDatabaseHas('variants', ['id' => $extra->id]);                 // nimic șters

        // a doua aplicare nu mai schimbă nimic
        $this->assertSame(0, $a->apply($a->plan($list), 'test')['variants_off']);
        Setting::put('assortment_last', array_merge(Setting::get('assortment_last'), ['variants_off' => [$extra->id, $sibling->id], 'products_archived' => [$extra->product_id], 'categories_off' => [$cat->id]]));

        $u = $a->undo();
        $this->assertSame(2, $u['variants']);
        $this->assertTrue($extra->fresh()->is_active);
        $this->assertSame('published', $extra->product->fresh()->status);
        $this->assertTrue($cat->fresh()->is_active);
        $this->assertNull($a->undo());
    }

    public function test_reads_csv_with_name_comma_code_and_admin_page_shows_the_comparison(): void
    {
        $f = tempnam(sys_get_temp_dir(), 'as').'.csv';
        file_put_contents($f, "\"Denumire, cod\",cantitatea\n".implode("\n", array_map(fn ($i) => "\"COLTAR 50x50, model {$i}, 10{$i}180 050Z\",12", range(10, 16)))."\n");
        $list = app(Assortment::class)->read($f);
        $this->assertCount(7, $list);
        $this->assertSame('1010180 050Z', $list[0]['code']);
        $this->assertSame('COLTAR 50x50, model 10', $list[0]['name']);
        unlink($f);

        $this->actingAs($this->user('accountant'));
        $this->assertFalse(\App\Filament\Pages\StockAssortment::canAccess());
        $this->actingAs($this->user('admin'));
        $this->get('/admin/stock-assortment')->assertOk()->assertSee('1227 coduri')->assertSee('Aplică lista pe site');
    }

    public function test_update_migration_applies_the_list_once_and_never_empties_a_shop_that_does_not_match(): void
    {
        $m = require database_path('migrations/2026_12_22_000150_apply_stock_list.php');
        $other = $this->variant(1000, ['sku' => 'ALTCEVA 001']);
        $m->up();                                             // lista nu se potrivește cu acest magazin: nu se schimbă nimic
        $this->assertTrue($other->fresh()->is_active);
        $this->assertNull(Setting::get('assortment_last'));

        $codes = array_slice(array_column(app(Assortment::class)->read(base_path(Assortment::BUNDLED)), 'code'), 0, 30);
        $kept = array_map(fn ($c) => $this->variant(1000, ['sku' => $c]), $codes);
        $noVariants = \App\Models\Product::query()->forceCreate(['name' => 'Fără variante', 'slug' => 'fara-variante', 'type' => 'simple', 'status' => 'published']);
        $m->up();
        $this->assertFalse($other->fresh()->is_active);
        $this->assertSame('archived', $other->product->fresh()->status);
        $this->assertSame('archived', $noVariants->fresh()->status);
        $this->assertTrue($kept[0]->fresh()->is_active);
        $this->assertSame(30, \App\Models\Product::query()->published()->count());

        $late = $this->variant(1000, ['sku' => 'ADAUGAT DUPA 001']);   // a doua rulare nu mai atinge nimic
        $m->up();
        $this->assertTrue($late->fresh()->is_active);
    }

    public function test_search_by_moldova_code_opens_the_article(): void
    {
        $v = $this->variant(1000, ['sku' => '103946 000']);
        $this->get('/cautare/?q=373946+000')->assertRedirect();
        $this->get('/cautare/?q=373999+999')->assertOk();
    }
}
