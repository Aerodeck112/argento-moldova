<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\Outlet;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function world(): array
    {
        $cat = $this->category('Feronerie');
        $v = $this->variant(10000, [], $cat);
        // firma A: două puncte sub același IDNO, patron + responsabil pentru punctul 2
        [$a, $a1, $ownerA] = $this->company('1000000000017');
        $a2 = Outlet::query()->create(['company_id' => $a->id, 'name' => 'Magazin Ialoveni', 'district' => 'Ialoveni', 'locality_name' => 'Ialoveni', 'street' => 'str. 2']);
        $managerA = $this->user('b2b_buyer', $a);
        $managerA->outlets()->attach($a2->id);
        $this->terms($a, ['payment_term_days' => 45], [$cat->id => 1000]);
        // firma B: alte condiții
        [$b, $b1, $ownerB] = $this->company('1000000000025');
        $this->terms($b, ['payment_term_days' => 15], [$cat->id => 2500]);

        $svc = app(OrderService::class);
        $oA1 = $svc->place($this->checkoutData(['payment_method' => 'term', 'outlet_id' => $a1->id, 'items' => [$v->id => 10]]), $ownerA);
        $oA2 = $svc->place($this->checkoutData(['payment_method' => 'term', 'outlet_id' => $a2->id, 'items' => [$v->id => 5]]), $managerA);
        $oB = $svc->place($this->checkoutData(['payment_method' => 'term', 'outlet_id' => $b1->id, 'items' => [$v->id => 10]]), $ownerB);
        $mkInv = fn (string $ref, Order $o, int $minor) => Invoice::query()->create(['onec_ref' => $ref, 'number' => $ref, 'company_id' => $o->company_id, 'order_id' => $o->id,
            'issued_on' => '2026-12-01', 'due_on' => '2026-12-31', 'total_minor' => $minor, 'balance_minor' => $minor, 'status' => 'open', 'synced_at' => now()]);
        $mkInv('FA1', $oA1, 90000);
        $mkInv('FA2', $oA2, 45000);
        $mkInv('FB1', $oB, 75000);

        return compact('v', 'a', 'a1', 'a2', 'ownerA', 'managerA', 'b', 'b1', 'ownerB', 'oA1', 'oA2', 'oB');
    }

    public function test_fiecare_firma_primeste_propriile_preturi_si_termene(): void
    {
        $w = $this->world();
        $this->assertSame(90000, $w['oA1']->goods_total_minor);
        $this->assertSame(45, $w['oA1']->payment_term_days);
        $this->assertSame(75000, $w['oB']->goods_total_minor);
        $this->assertSame(15, $w['oB']->payment_term_days);
    }

    public function test_o_firma_nu_vede_comenzile_facturile_sau_soldul_alteia(): void
    {
        $w = $this->world();
        $this->actingAs($w['ownerB']);
        $this->get('/portal/comenzi/'.$w['oA1']->id)->assertNotFound();
        $this->post('/portal/comenzi/'.$w['oA1']->id.'/repeta')->assertNotFound();
        $this->post('/portal/comenzi/'.$w['oA1']->id.'/accept-transport')->assertNotFound();
        $this->get('/portal/comenzi')->assertOk()->assertSee($w['oB']->number)->assertDontSee($w['oA1']->number)->assertDontSee($w['oA2']->number);
        $this->get('/portal/facturi')->assertOk()->assertSee('FB1')->assertDontSee('FA1')->assertDontSee('FA2')->assertSee('750,00 MDL')->assertDontSee('1.350,00');
        $this->get('/portal')->assertOk()->assertSee($w['b']->name)->assertDontSee($w['a']->name)->assertSee('15 zile')->assertDontSee('45 zile');
    }

    public function test_responsabilul_de_magazin_vede_si_comanda_numai_pentru_punctul_sau(): void
    {
        $w = $this->world();
        $this->actingAs($w['managerA']);
        $this->get('/portal/comenzi')->assertOk()->assertSee($w['oA2']->number)->assertDontSee($w['oA1']->number);
        $this->get('/portal/comenzi/'.$w['oA1']->id)->assertNotFound();
        $this->get('/portal/comenzi/'.$w['oA2']->id)->assertOk();
        $this->get('/portal/facturi')->assertOk()->assertSee('FA2')->assertDontSee('FA1')->assertSee('450,00 MDL');

        // încercare de comandă pentru punctul 1 al aceleiași firme, cu identificator modificat în formular
        $this->post('/cos/adauga', ['items' => [$w['v']->id => 2]]);
        $before = Order::query()->count();
        $this->post('/portal/comanda', ['idempotency_key' => (string) \Illuminate\Support\Str::uuid(), 'outlet_id' => $w['a1']->id, 'delivery_method' => 'delivery', 'payment_method' => 'term'])->assertForbidden();
        $this->post('/portal/comanda', ['idempotency_key' => (string) \Illuminate\Support\Str::uuid(), 'outlet_id' => $w['b1']->id, 'delivery_method' => 'delivery', 'payment_method' => 'term'])->assertForbidden();
        $this->assertSame($before, Order::query()->count());
    }

    public function test_proprietarul_de_retea_vede_ambele_puncte_ale_aceluiasi_idno(): void
    {
        $w = $this->world();
        $this->actingAs($w['ownerA']);
        $this->get('/portal/comenzi')->assertOk()->assertSee($w['oA1']->number)->assertSee($w['oA2']->number)->assertDontSee($w['oB']->number);
        $this->get('/portal/facturi')->assertOk()->assertSee('FA1')->assertSee('FA2')->assertSee('1.350,00 MDL');
    }

    public function test_comanda_din_portal_foloseste_adresa_punctului_si_merge_la_aprobare(): void
    {
        $w = $this->world();
        $this->actingAs($w['managerA']);
        $resp = $this->post('/cos/adauga', ['items' => [$w['v']->id => 3]]);
        $cookie = collect($resp->headers->getCookies())->firstWhere(fn ($c) => $c->getName() === 'argento_cart');
        $this->withUnencryptedCookie('argento_cart', $cookie->getValue());
        $this->get('/portal/comanda')->assertOk()->assertSee('Magazin Ialoveni')->assertDontSee('Magazin central')->assertSee('Plată la termen (45 zile)');
        $key = (string) \Illuminate\Support\Str::uuid();
        $data = ['idempotency_key' => $key, 'outlet_id' => $w['a2']->id, 'delivery_method' => 'delivery', 'payment_method' => 'term'];
        $this->post('/portal/comanda', $data)->assertRedirect();
        $this->post('/portal/comanda', $data); // dublu clic
        $o = Order::query()->where('idempotency_key', $key)->firstOrFail();
        $this->assertSame(1, Order::query()->where('idempotency_key', $key)->count());
        $this->assertSame('portal', $o->channel);
        $this->assertSame($w['a2']->id, $o->outlet_id);
        $this->assertSame('Ialoveni', $o->locality_name);
        $this->assertSame(27000, $o->goods_total_minor);
        $this->assertSame('awaiting_quote', $o->status); // Ialoveni nu are încă tarif: ofertă de transport, apoi aprobare
        $this->assertSame('pending', $o->approval_status);
    }

    public function test_clientul_retail_agentul_si_vizitatorul_nu_intra_in_portal(): void
    {
        $this->world();
        $this->get('/portal')->assertRedirect();
        $this->actingAs($this->user('customer'))->get('/portal')->assertForbidden();
        $this->actingAs($this->user('agent'))->get('/portal/facturi')->assertForbidden();
    }
}
