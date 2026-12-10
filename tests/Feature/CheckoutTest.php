<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OutboxEmail;
use App\Models\Setting;
use App\Models\StockLevel;
use App\Models\Warehouse;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function addToCart($variant, int $qty): void
    {
        $this->post('/cos/adauga', ['items' => [$variant->id => $qty]])->assertRedirect();
    }

    /** Browserul păstrează cookie-ul coșului între cereri. */
    private function withCart($variant, int $qty): static
    {
        $resp = $this->post('/cos/adauga', ['items' => [$variant->id => $qty]]);
        $cookie = collect($resp->headers->getCookies())->firstWhere(fn ($c) => $c->getName() === 'argento_cart');

        return $this->withUnencryptedCookie('argento_cart', $cookie->getValue());
    }

    public function test_comanda_b2c_cu_numerar_in_chisinau(): void
    {
        $v = $this->variant(12390, ['min_qty' => 6]);
        $data = $this->checkoutData();
        $resp = $this->withCart($v, 6)->post('/finalizare', $data);

        $order = Order::query()->firstOrFail();
        $resp->assertRedirect($order->trackUrl().'/?nou=1');
        $this->assertSame(74340, (int) $order->goods_total_minor);
        $this->assertSame(10000, (int) $order->shipping_minor);
        $this->assertSame(84340, (int) $order->total_minor);
        $this->assertSame('cod', $order->payment_method);
        $this->assertSame('new', $order->status);
        $this->assertSame(1, (int) $order->shipping_rule_version);
        $this->assertSame('chisinau', $order->shipping_breakdown['zone_code']);
        $this->assertMatchesRegularExpression('/^ARG-\d{4}-\d{5}$/', $order->number);
        $this->assertSame($v->sku, $order->items->first()->sku);

        // email tranzacțional salvat, dar neexpediat în staging
        $mail = OutboxEmail::query()->where('to', 'ion@example.test')->firstOrFail();
        $this->assertSame('suppressed', $mail->status);
        $this->assertStringContainsString($order->number, $mail->subject);
        $this->assertStringContainsString('100,00 MDL', $mail->body);

        $this->get('/comanda/'.$order->public_token.'/')->assertOk()->assertSee($order->number)->assertSee('843,40 MDL');
    }

    public function test_dublu_clic_nu_dubleaza_comanda(): void
    {
        $v = $this->variant(5000);
        $data = $this->checkoutData();
        $client = $this->withCart($v, 2);
        $client->post('/finalizare', $data)->assertRedirect();
        // al doilea clic: coșul e deja golit de prima cerere; simulăm retrimiterea aceluiași formular prin serviciu
        $again = app(OrderService::class)->place($data + ['items' => [$v->id => 2]], null);
        $this->assertSame(1, Order::query()->count());
        $this->assertSame(Order::query()->first()->id, $again->id);
        $this->assertSame(1, OutboxEmail::query()->where('template', 'order_placed')->count());
    }

    public function test_transferul_bancar_este_blocat_pana_la_completarea_datelor(): void
    {
        $v = $this->variant(5000);
        $client = $this->withCart($v, 1);
        $client->get('/finalizare/')->assertOk()->assertSee('Indisponibil momentan');
        $client->post('/finalizare', $this->checkoutData(['payment_method' => 'bank_transfer']))->assertSessionHasErrors('payment_method');
        $this->assertSame(0, Order::query()->count());

        // date incomplete: tot blocat, chiar dacă cineva bifează „activ”
        Setting::put('bank_transfer', ['enabled' => true, 'beneficiary' => 'Argento Metal SRL', 'idno' => '', 'bank' => 'Banca X', 'iban' => '']);
        $client->post('/finalizare', $this->checkoutData(['payment_method' => 'bank_transfer']))->assertSessionHasErrors('payment_method');

        Setting::put('bank_transfer', ['enabled' => true, 'beneficiary' => 'Argento Metal SRL', 'idno' => '1000000000000', 'bank' => 'Banca de Test', 'iban' => 'MD00TEST000000000000']);
        $client->get('/finalizare/')->assertOk()->assertSee('MD00TEST000000000000');
        $client->post('/finalizare', $this->checkoutData(['payment_method' => 'bank_transfer']))->assertRedirect();
        $order = Order::query()->firstOrFail();
        $this->get('/comanda/'.$order->public_token.'/')->assertSee('MD00TEST000000000000')->assertSee('Referința plății')->assertSee($order->number);
        $mail = OutboxEmail::query()->where('template', 'order_placed')->firstOrFail();
        $this->assertStringContainsString('MD00TEST000000000000', $mail->body);
        $this->assertStringContainsString('1000000000000', $mail->body);
    }

    public function test_limita_de_30000_pentru_transport_gratuit(): void
    {
        $exact = $this->variant(3000000);
        $this->withCart($exact, 1)->post('/finalizare', $this->checkoutData())->assertRedirect();
        $this->assertSame(10000, (int) Order::query()->latest('id')->first()->shipping_minor);

        $this->flushSession();
        $over = $this->variant(3000001);
        $this->withCart($over, 1)->post('/finalizare', $this->checkoutData())->assertRedirect();
        $o = Order::query()->latest('id')->first();
        $this->assertSame(0, (int) $o->shipping_minor);
        $this->assertTrue($o->shipping_breakdown['free_applied']);
    }

    public function test_ridicare_din_depozit(): void
    {
        $v = $this->variant(5000);
        $this->withCart($v, 1)->post('/finalizare', $this->checkoutData(['delivery_method' => 'pickup', 'district' => null, 'locality_name' => null, 'street' => null]))->assertRedirect();
        $o = Order::query()->firstOrFail();
        $this->assertSame(0, (int) $o->shipping_minor);
        $this->assertSame(5000, (int) $o->total_minor);
        $this->assertNull($o->locality_name);
    }

    public function test_alte_localitati_primesc_oferta_care_trebuie_acceptata(): void
    {
        $v = $this->variant(5000);
        $this->withCart($v, 1)->post('/finalizare', $this->checkoutData(['district' => 'Cahul', 'locality_name' => 'Cahul']))->assertRedirect();
        $o = Order::query()->firstOrFail();
        $this->assertSame('awaiting_quote', $o->status);
        $this->assertNull($o->shipping_minor);
        $this->assertNull($o->total_minor);

        app(OrderService::class)->setShippingQuote($o, 18000, 'curier');
        $o->refresh();
        $this->assertSame('quote_sent', $o->shipping_status);
        $this->assertSame('awaiting_quote', $o->status, 'Comanda nu e fermă până la acceptarea costului.');
        $this->get('/comanda/'.$o->public_token.'/')->assertSee('Accept costul transportului')->assertSee('180,00 MDL');

        $this->post('/comanda/'.$o->public_token.'/accept-transport')->assertRedirect();
        $o->refresh();
        $this->assertSame('quote_accepted', $o->shipping_status);
        $this->assertSame('new', $o->status);
        $this->assertSame(23000, (int) $o->total_minor);
    }

    public function test_cantitatea_minima_si_plata_la_termen_pentru_b2c(): void
    {
        $v = $this->variant(1000, ['min_qty' => 10, 'qty_step' => 5]);
        $svc = app(OrderService::class);
        try {
            $svc->place($this->checkoutData() + ['items' => [$v->id => 7]], null);
            $this->fail('Trebuia respinsă cantitatea sub minim.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertStringContainsString('minimă', implode(' ', $e->validator->errors()->all()));
        }
        try {
            $svc->place($this->checkoutData(['payment_method' => 'term']) + ['items' => [$v->id => 10]], null);
            $this->fail('Plata la termen nu aparține clientului B2C.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('payment_method', $e->errors());
        }
        $this->assertSame(0, Order::query()->count());
    }

    public function test_doi_clienti_comanda_ultima_bucata(): void
    {
        $v = $this->variant(5000);
        StockLevel::query()->create(['variant_id' => $v->id, 'warehouse_id' => Warehouse::query()->first()->id, 'qty' => 1, 'as_of' => now()]);
        $svc = app(OrderService::class);
        $first = $svc->place($this->checkoutData() + ['items' => [$v->id => 1]], null);
        $this->assertSame('new', $first->status);
        try {
            $svc->place($this->checkoutData() + ['items' => [$v->id => 1]], null);
            $this->fail('A doua comandă pentru ultima bucată trebuia respinsă.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertStringContainsString('Stoc insuficient', implode(' ', $e->validator->errors()->all()));
        }
        $this->assertSame(1, Order::query()->count());

        // anularea eliberează rezervarea
        $svc->changeStatus($first, 'cancelled', 'Anulată la cererea clientului');
        $this->assertSame('new', $svc->place($this->checkoutData() + ['items' => [$v->id => 1]], null)->status);
    }

    public function test_stoc_vechi_trimite_comanda_la_verificare_iar_lipsa_datelor_nu_inseamna_zero(): void
    {
        $noData = $this->variant(5000);
        $svc = app(OrderService::class);
        $this->assertSame('new', $svc->place($this->checkoutData() + ['items' => [$noData->id => 50]], null)->status);

        $stale = $this->variant(5000);
        StockLevel::query()->create(['variant_id' => $stale->id, 'warehouse_id' => Warehouse::query()->first()->id, 'qty' => 0, 'as_of' => now()->subDay()]);
        $o = $svc->place($this->checkoutData() + ['items' => [$stale->id => 2]], null);
        $this->assertStringContainsString('Stoc de verificat', (string) $o->internal_note);

        Setting::put('stock', ['max_age_minutes' => 180, 'stale_policy' => 'block']);
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $svc->place($this->checkoutData() + ['items' => [$stale->id => 2]], null);
    }
}
