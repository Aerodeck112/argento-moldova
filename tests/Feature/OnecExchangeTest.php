<?php

namespace Tests\Feature;

use App\Domain\Onec\OnecAdapter;
use App\Domain\Onec\SimulatedOnecAdapter;
use App\Models\ExchangeLog;
use App\Models\Invoice;
use App\Models\StockLevel;
use App\Models\StockReservation;
use App\Models\SyncState;
use App\Services\AccountingQueue;
use App\Services\ApprovalService;
use App\Services\OnecSync;
use App\Services\OrderService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OnecExchangeTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir().'/onec-sim-'.bin2hex(random_bytes(5));
        $this->app->instance(OnecAdapter::class, new SimulatedOnecAdapter($this->dir));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    private function sim(string $file, array $data): void
    {
        file_put_contents($this->dir.'/'.$file, json_encode($data));
    }

    /** comandă B2B aprobată și preluată de contabilă */
    private function pickedOrder(array $qty = [10]): array
    {
        $cat = $this->category('Discuri');
        [$c, $outlet, $owner] = $this->company('1000000000017', ['onec_partner_id' => 'P-1']);
        $this->terms($c, ['payment_term_days' => 30]);
        $items = [];
        $variants = [];
        foreach ($qty as $q) {
            $v = $this->variant(10000, [], $cat);
            $items[$v->id] = $q;
            $variants[] = $v;
        }
        $order = app(OrderService::class)->place($this->checkoutData(['payment_method' => 'term', 'outlet_id' => $outlet->id, 'items' => $items]), $owner, $c);
        app(ApprovalService::class)->decideOrder($order, $this->user('admin'), 'approved', null);
        app(AccountingQueue::class)->move($order->refresh(), 'to_pick', $this->user('accountant'));

        return [$order->refresh(), $variants, $c];
    }

    public function test_comanda_trimisa_primeste_referinta_iar_retrimiterea_nu_creeaza_dublura(): void
    {
        [$order] = $this->pickedOrder();
        $sync = app(OnecSync::class);
        $log = $sync->pushOrder($order);
        $this->assertSame('confirmed', $log->status);
        $this->assertSame('SIM-CC-000001', $order->refresh()->onec_ref);
        $this->assertSame('confirmed_1c', $order->accounting_status);

        $again = $sync->pushOrder($order);
        $this->assertSame($log->id, $again->id);
        $this->assertCount(1, glob($this->dir.'/orders/*.json'));
        $this->assertSame(1, ExchangeLog::query()->where('entity', 'order')->count());
        $doc = json_decode(file_get_contents(glob($this->dir.'/orders/*.json')[0]), true)['document'];
        $this->assertSame($order->items->first()->sku, $doc['linii'][0]['cod_articol']);
    }

    public function test_timeout_dupa_acceptare_se_reconciliaza_fara_al_doilea_document(): void
    {
        [$order] = $this->pickedOrder();
        $this->sim('mode.json', ['push' => 'timeout_after_accept']);
        $sync = app(OnecSync::class);
        $log = $sync->pushOrder($order);
        $this->assertSame('sent', $log->status);
        $this->assertSame('sent', $order->refresh()->accounting_status);
        $this->assertNull($order->onec_ref);
        $this->assertNotNull($log->next_attempt_at);
        $this->assertSame(0, $sync->retryDue(), 'Nu se reia înainte de termen.');

        $this->travel(5)->minutes();
        $this->assertSame(1, $sync->retryDue());
        $this->assertSame('confirmed', $log->refresh()->status);
        $this->assertSame('SIM-CC-000001', $order->refresh()->onec_ref);
        $this->assertCount(1, glob($this->dir.'/orders/*.json'));
        $this->assertSame(2, $log->attempts);
    }

    public function test_1c_indisponibil_reincearca_cu_pauze_si_apoi_cere_interventie(): void
    {
        [$order] = $this->pickedOrder();
        $this->sim('mode.json', ['push' => 'unavailable']);
        $sync = app(OnecSync::class);
        $log = $sync->pushOrder($order);
        $this->assertSame('pending', $log->status);
        for ($i = 0; $i < 8; $i++) {
            $this->travel(7)->hours();
            $sync->retryDue();
        }
        $log->refresh();
        $this->assertSame('failed', $log->status);
        $this->assertSame(OnecSync::MAX_ATTEMPTS, $log->attempts);
        $this->assertSame('admin', $log->owner);
        $this->assertNull($order->refresh()->onec_ref);

        $this->sim('mode.json', ['push' => 'ok']);
        $this->assertSame('confirmed', $sync->pushOrder($order)->status); // reluare manuală după remediere
    }

    public function test_articol_necunoscut_in_1c_devine_eroare_de_mapare_cu_responsabil(): void
    {
        [$order] = $this->pickedOrder();
        $this->sim('catalog.json', ['skus' => ['ALT-COD'], 'partners' => ['P-1']]);
        $log = app(OnecSync::class)->pushOrder($order);
        $this->assertSame('mapping_error', $log->status);
        $this->assertSame('accounting', $log->owner);
        $this->assertStringContainsString($order->items->first()->sku, $log->error);
        $this->assertSame('mapping_error', $order->refresh()->accounting_status);
        $this->assertNull($log->next_attempt_at, 'Erorile de mapare nu se reîncearcă automat.');
    }

    public function test_stocul_din_1c_nu_se_scade_de_doua_ori_si_ultimul_exemplar_nu_se_vinde_dublu(): void
    {
        $v = $this->variant(10000, ['sku' => 'LAST-1']);
        $this->sim('stock.json', [['sku' => 'LAST-1', 'warehouse' => 'DEP-CHISINAU', 'qty' => 1, 'as_of' => now()->toIso8601String()], ['sku' => 'NECUNOSCUT', 'warehouse' => 'DEP-CHISINAU', 'qty' => 5, 'as_of' => now()->toIso8601String()]]);
        $sync = app(OnecSync::class);
        $res = $sync->syncStock();
        $this->assertSame(1, $res['updated']);
        $this->assertSame(['NECUNOSCUT@DEP-CHISINAU'], $res['unknown']);
        $stock = app(StockService::class);
        $this->assertSame(1.0, $stock->availability($v)['available']);

        $orders = app(OrderService::class);
        $first = $orders->place($this->checkoutData(['items' => [$v->id => 1]]), null);
        $this->assertSame(0.0, $stock->availability($v)['available']);
        try {
            $orders->place($this->checkoutData(['items' => [$v->id => 1]]), null);
            $this->fail('Al doilea client nu poate cumpăra ultimul exemplar.');
        } catch (ValidationException) {
        }

        // 1C preia comanda și raportează stocul deja scăzut: rezervarea nu se mai scade încă o dată
        $orders->changeStatus($first, 'confirmed');
        app(AccountingQueue::class)->move($first->refresh(), 'to_pick', $this->user('accountant'));
        $sync->pushOrder($first->refresh());
        $this->assertSame('taken_by_1c', StockReservation::query()->where('order_id', $first->id)->value('status'));
        $this->sim('stock.json', [['sku' => 'LAST-1', 'warehouse' => 'DEP-CHISINAU', 'qty' => 0, 'as_of' => now()->toIso8601String()]]);
        $sync->syncStock();
        $this->assertSame(0.0, $stock->availability($v)['available']);
    }

    public function test_lipsa_raspunsului_1c_nu_pune_stocul_pe_zero(): void
    {
        $v = $this->variant(10000, ['sku' => 'KEEP-1']);
        $this->sim('stock.json', [['sku' => 'KEEP-1', 'warehouse' => 'DEP-CHISINAU', 'qty' => 7, 'as_of' => now()->toIso8601String()]]);
        $sync = app(OnecSync::class);
        $sync->syncStock();
        $this->sim('mode.json', ['all' => 'unavailable']);
        try {
            $sync->syncStock();
            $this->fail('Sincronizarea trebuia să eșueze.');
        } catch (\Throwable) {
        }
        $this->assertSame(7.0, (float) StockLevel::query()->where('variant_id', $v->id)->value('qty'));
        $state = SyncState::query()->find('stock');
        $this->assertNotNull($state->last_error);
        $this->assertNotNull($state->last_success_at);
        // un răspuns care nu mai conține articolul păstrează ultimul stoc cunoscut
        $this->sim('mode.json', ['all' => 'ok']);
        $this->sim('stock.json', []);
        $sync->syncStock();
        $this->assertSame(7.0, (float) StockLevel::query()->where('variant_id', $v->id)->value('qty'));
    }

    public function test_facturare_partiala_pe_linii_apoi_integrala_cu_plata_si_stornare(): void
    {
        [$order, $vs, $c] = $this->pickedOrder([10, 4]);
        $sync = app(OnecSync::class);
        $sync->pushOrder($order);
        $key = 'ARG-ORD-'.$order->number;
        $inv1 = ['ref' => 'F-1', 'number' => 'AAA0001', 'partner_id' => 'P-1', 'idno' => null, 'order_key' => $key, 'issued_on' => '2026-12-10', 'due_on' => '2027-01-09', 'total' => '600.00',
            'lines' => [['sku' => $vs[0]->sku, 'name' => 'A', 'qty' => 6, 'price' => '100.00', 'total' => '600.00']]];
        $this->sim('invoices.json', [$inv1]);
        $sync->syncInvoices();
        $order->refresh();
        $this->assertSame('invoiced_partial', $order->accounting_status);
        $this->assertSame([6, 0], $order->items->pluck('qty_invoiced')->all());
        $this->assertSame(60000, $c->exposure()['invoices_minor']);

        $inv2 = ['ref' => 'F-2', 'number' => 'AAA0002', 'partner_id' => 'P-1', 'idno' => null, 'order_key' => $key, 'issued_on' => '2026-12-12', 'due_on' => '2027-01-11', 'total' => '800.00',
            'lines' => [['sku' => $vs[0]->sku, 'name' => 'A', 'qty' => 4, 'price' => '100.00', 'total' => '400.00'], ['sku' => $vs[1]->sku, 'name' => 'B', 'qty' => 4, 'price' => '100.00', 'total' => '400.00']]];
        $this->sim('invoices.json', [$inv1, $inv2]);
        $this->sim('payments.json', [['ref' => 'P-1', 'invoice_ref' => 'F-1', 'partner_id' => 'P-1', 'paid_on' => '2026-12-15', 'amount' => '250.00']]);
        $sync->syncInvoices();
        $sync->syncInvoices(); // reluarea nu dublează nimic
        $order->refresh();
        $this->assertSame('invoiced_full', $order->accounting_status);
        $this->assertSame([10, 4], $order->items->pluck('qty_invoiced')->all());
        $this->assertSame(2, Invoice::query()->count());
        $f1 = Invoice::query()->where('onec_ref', 'F-1')->first();
        $this->assertSame('partial', $f1->status);
        $this->assertSame(35000, (int) $f1->balance_minor);
        $this->assertSame('2027-01-09', $f1->due_on->toDateString());

        // stornarea plății readuce soldul
        $this->sim('payments.json', [['ref' => 'P-1', 'invoice_ref' => 'F-1', 'partner_id' => 'P-1', 'paid_on' => '2026-12-15', 'amount' => '250.00'], ['ref' => 'P-2', 'invoice_ref' => 'F-1', 'partner_id' => 'P-1', 'paid_on' => '2026-12-16', 'amount' => '-250.00']]);
        $sync->syncInvoices();
        $this->assertSame(60000, (int) $f1->refresh()->balance_minor);
        $this->assertSame('open', $f1->status);
    }
}
