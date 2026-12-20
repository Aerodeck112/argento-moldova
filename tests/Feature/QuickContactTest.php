<?php

namespace Tests\Feature;

use App\Filament\Pages\SalesBoard;
use App\Models\OfferRequest;
use App\Models\Order;
use App\Models\OutboxEmail;
use App\Models\Product;
use App\Models\Setting;
use App\Services\SalesReport;
use App\Support\Contact;
use App\Support\Quality;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuickContactTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private array $ok = ['name' => 'Ion Rusu', 'phone' => '+373 69 123 456', 'message' => 'Colțare 90x90, 500 buc', 'consent' => '1'];

    public function test_dock_shows_only_confirmed_channels(): void
    {
        $r = $this->get('/')->assertOk()->assertSee('data-qc', false)->assertSee('https://wa.me/37361206767', false)->assertSee('Solicită o ofertă');
        $r->assertDontSee('facebook.com', false)->assertDontSee('instagram.com', false);   // fără adrese confirmate nu apar
        $this->assertNull(Contact::social('https://evil.example/facebook.com', ['facebook.com']));
        $this->assertNull(Contact::social('javascript:alert(1)', ['facebook.com']));
        $this->assertNull(Contact::social('http://facebook.com/argento', ['facebook.com']));
        $this->assertSame('https://www.facebook.com/argento', Contact::social('https://www.facebook.com/argento', ['facebook.com']));
    }

    public function test_social_links_appear_after_they_are_set(): void
    {
        Setting::put('contact', ['dock' => true, 'whatsapp' => '+37361206767', 'facebook' => 'https://www.facebook.com/argentomoldova', 'instagram' => 'https://www.instagram.com/argentomoldova/']);
        $this->get('/magazin/')->assertSee('https://www.facebook.com/argentomoldova', false)->assertSee('https://www.instagram.com/argentomoldova/', false);
    }

    public function test_dock_can_be_turned_off(): void
    {
        Setting::put('contact', ['dock' => false, 'whatsapp' => '+37361206767']);
        $this->get('/livrare/orhei/')->assertOk()->assertDontSee('data-qc', false);
    }

    public function test_offer_request_is_saved_and_staff_is_notified_without_real_email_in_staging(): void
    {
        $p = $this->variant()->product;
        $this->get('/solicita-oferta/?produs='.$p->slug)->assertOk()->assertSee($p->name)->assertDontSee('data-qc', false);
        $r = $this->postJson('/solicita-oferta', $this->ok + ['type' => 'oferta', 'product_id' => $p->id, 'page_url' => '//evil.example/x'])->assertOk()->assertJson(['ok' => true]);
        $o = OfferRequest::query()->sole();
        $this->assertSame($r->json('reference'), $o->reference);
        $this->assertSame($p->id, $o->product_id);
        $this->assertNull($o->page_url);
        $this->assertSame('new', $o->status);
        $mail = OutboxEmail::query()->where('template', 'offer_request')->sole();
        $this->assertSame('office@argento.md', $mail->to);
        $this->assertSame('suppressed', $mail->status);
        $this->assertStringContainsString('Colțare 90x90', $mail->body);

        $this->post('/solicita-oferta', $this->ok)->assertRedirect();
        $this->get('/solicita-oferta/')->assertOk();
        $this->assertSame(2, OfferRequest::query()->count());
    }

    public function test_offer_validation_honeypot_and_samples_need_a_company(): void
    {
        $this->postJson('/solicita-oferta', ['name' => 'X', 'phone' => 'abc', 'message' => 'colțare multe'])->assertStatus(422)->assertJsonValidationErrors(['phone', 'consent']);
        $this->postJson('/solicita-oferta', $this->ok + ['type' => 'mostre'])->assertStatus(422)->assertJsonValidationErrors(['company_name']);
        $this->postJson('/solicita-oferta', $this->ok + ['website' => 'http://spam'])->assertOk();
        $this->assertSame(0, OfferRequest::query()->count());
        $this->postJson('/solicita-oferta', $this->ok + ['type' => 'mostre', 'company_name' => 'Acoperiș SRL'])->assertOk();
        $this->assertSame('mostre', OfferRequest::query()->sole()->type);
    }

    public function test_quality_page_stays_private_until_confirmed(): void
    {
        $this->get('/calitate/')->assertNotFound();
        $this->get('/')->assertDontSee('/calitate/', false);
        $this->assertNotEmpty(Quality::unfinished(Quality::data()));

        $this->actingAs($this->user('admin'));
        $this->get('/calitate/')->assertOk()->assertSee('Ciornă')->assertSee('noindex', false);
        auth()->logout();

        Setting::put('quality', ['published' => true, 'title' => 'Calitatea produselor Argento', 'intro' => 'Text confirmat.',
            'points' => [['title' => 'Fabricat în România', 'text' => 'Confirmat de firmă.'], ['title' => 'Zincare', 'text' => 'Confirmat.']],
            'specs' => [['label' => 'Grosimea tablei', 'value' => '2 mm'], ['label' => 'Strat de zinc', 'value' => '']]]);
        $this->get('/calitate/')->assertOk()->assertSee('Text confirmat.')->assertSee('2 mm')->assertDontSee('Strat de zinc</th>', false)->assertDontSee('Ciornă')->assertDontSee('[de completat');
        $this->get('/sitemap-pagini.xml')->assertSee('/calitate/', false)->assertSee('/solicita-oferta/', false);
    }

    public function test_sales_report_counts_live_orders_and_lists_lapsed_companies(): void
    {
        [$company] = $this->company('1003600012345');
        [$quiet] = $this->company('1003600054321', ['name' => 'Firma Tăcută SRL']);
        $mk = fn (array $a) => Order::query()->forceCreate($a + ['number' => 'T'.random_int(10000, 99999), 'public_token' => bin2hex(random_bytes(16)), 'idempotency_key' => bin2hex(random_bytes(8)),
            'channel' => 'web', 'status' => 'confirmed', 'payment_method' => 'cash', 'delivery_method' => 'pickup', 'customer_name' => 'Test', 'customer_phone' => '+37360000000',
            'list_total_minor' => 100000, 'discount_total_minor' => 0, 'goods_total_minor' => 100000, 'shipping_minor' => 0, 'total_minor' => 100000, 'placed_at' => now()->subDays(2)]);
        Order::query()->delete();
        $mk(['company_id' => $company->id, 'district' => 'Orhei']);
        $mk(['district' => 'Orhei', 'goods_total_minor' => 50000]);
        $mk(['district' => 'Cahul', 'status' => 'cancelled']);
        $mk(['company_id' => $quiet->id, 'district' => 'Soroca', 'placed_at' => now()->subDays(70)]);

        $r = app(SalesReport::class)->build(30);
        $this->assertSame(['n' => 2, 'v' => 150000], $r['cur']);
        $this->assertSame(100000, $r['b2b']['v']);
        $this->assertSame(50000, $r['retail']['v']);
        $this->assertSame('Orhei', $r['districts'][0]->d);
        $this->assertCount(1, $r['districts']);
        $this->assertSame(['Firma Tăcută SRL'], $r['lapsed']->pluck('name')->all());
        $this->assertSame(100000, $r['prev']['v'] + 100000);   // comanda veche este în afara perioadei anterioare de 30 de zile

        $this->actingAs($this->user('agent'));
        $this->assertFalse(SalesBoard::canAccess());
        $this->actingAs($this->user('admin'));
        $this->get('/admin/sales-board')->assertOk()->assertSee('Firma Tăcută SRL')->assertSee('prețurile de achiziție');
        $this->get('/admin/offer-requests')->assertOk();
        $this->get('/admin/contact-settings')->assertOk();
        $this->get('/admin/quality-page')->assertOk();
    }

    public function test_portal_shows_usual_items_only_from_own_company(): void
    {
        [$company, $outlet, $buyer] = $this->company('1003600012345');
        [$other, $otherOutlet] = $this->company('1003600054321');
        $v = $this->variant();
        $v2 = $this->variant();
        $mk = function ($c, $o, $variant) {
            $order = Order::query()->forceCreate(['number' => 'T'.random_int(10000, 99999), 'public_token' => bin2hex(random_bytes(16)), 'idempotency_key' => bin2hex(random_bytes(8)), 'company_id' => $c->id, 'outlet_id' => $o->id,
                'channel' => 'portal', 'status' => 'confirmed', 'payment_method' => 'cash', 'delivery_method' => 'pickup', 'customer_name' => 'Test', 'customer_phone' => '+37360000000',
                'list_total_minor' => 1000, 'discount_total_minor' => 0, 'goods_total_minor' => 1000, 'shipping_minor' => 0, 'total_minor' => 1000, 'placed_at' => now()]);
            \App\Models\OrderItem::query()->forceCreate(['order_id' => $order->id, 'variant_id' => $variant->id, 'sku' => $variant->sku, 'name' => $variant->product->name, 'unit' => 'buc', 'qty' => 1, 'list_unit_minor' => 1000, 'unit_minor' => 1000, 'line_total_minor' => 1000]);
        };
        $mk($company, $outlet, $v);
        $mk($other, $otherOutlet, $v2);
        $r = $this->actingAs($buyer)->get('/portal/')->assertOk()->assertSee('Comandați de obicei')->assertSee($v->sku);
        $r->assertDontSee($v2->sku);
    }
}
