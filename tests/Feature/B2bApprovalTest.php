<?php

namespace Tests\Feature;

use App\Filament\Pages\Settings;
use App\Models\Approval;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\StockReservation;
use App\Services\AccountingQueue;
use App\Services\ApprovalService;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class B2bApprovalTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function b2bOrder(array $over = [], int $days = 45): array
    {
        $cat = $this->category('Clești');
        $v = $this->variant(10000, [], $cat);
        [$c, $outlet, $owner] = $this->company('1000000000017', ['onec_partner_id' => 'P-1']);
        $this->terms($c, ['payment_term_days' => $days], [$cat->id => 1000]);
        $order = app(OrderService::class)->place($this->checkoutData(array_merge(['payment_method' => 'term', 'outlet_id' => $outlet->id, 'items' => [$v->id => 10]], $over)), $owner, $c);

        return [$order, $c, $owner, $v, $cat];
    }

    public function test_comanda_la_termen_asteapta_aprobarea_iar_aprobarea_o_trimite_in_coada_contabilei(): void
    {
        [$order] = $this->b2bOrder();
        $this->assertSame('awaiting_approval', $order->status);
        $this->assertSame('pending', $order->approval_status);
        $this->assertNull($order->accounting_status);
        $this->assertSame(90000, $order->goods_total_minor); // 10 × 100,00 − 10%
        $this->assertSame(45, $order->payment_term_days);

        app(ApprovalService::class)->decideOrder($order, $this->user('admin'), 'approved', null);
        $order->refresh();
        $this->assertSame('confirmed', $order->status);
        $this->assertSame('approved', $order->accounting_status);
        $this->assertSame('approved', Approval::query()->where('type', 'order')->first()->status);
    }

    public function test_refuzul_cere_motiv_elibereaza_stocul_si_nu_ajunge_la_contabila(): void
    {
        [$order] = $this->b2bOrder();
        $admin = $this->user('admin');
        try {
            app(ApprovalService::class)->decideOrder($order, $admin, 'rejected', '  ');
            $this->fail('Refuzul fără motiv trebuia respins.');
        } catch (ValidationException) {
        }
        app(ApprovalService::class)->decideOrder($order, $admin, 'rejected', 'Sold restant.');
        $order->refresh();
        $this->assertSame('rejected', $order->status);
        $this->assertNull($order->accounting_status);
        $this->assertSame(0, StockReservation::query()->where('order_id', $order->id)->where('status', 'active')->count());
    }

    public function test_numai_administratorul_aproba(): void
    {
        [$order, , $owner] = $this->b2bOrder();
        foreach ([$owner, $this->user('agent'), $this->user('accountant')] as $u) {
            try {
                app(ApprovalService::class)->decideOrder($order, $u, 'approved', null);
                $this->fail('Rolul '.$u->role.' nu are voie să aprobe.');
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
                $this->assertSame(403, $e->getStatusCode());
            }
        }
        $this->assertSame('pending', $order->refresh()->approval_status);
    }

    public function test_schimbarea_conditiilor_inainte_de_expediere_cere_reverificare_si_pastreaza_preturile_acceptate(): void
    {
        [$order, $c, , , $cat] = $this->b2bOrder();
        $admin = $this->user('admin');
        $svc = app(ApprovalService::class);
        $svc->decideOrder($order, $admin, 'approved', null);

        $new = $this->terms($c, ['status' => 'draft', 'payment_term_days' => 15], [$cat->id => 500]);
        $svc->submitTerms($new, $this->user('agent'));
        $svc->decideTerms($new->refresh(), $admin, 'approved', null);

        $order->refresh();
        $this->assertSame('recheck', $order->approval_status);
        $this->assertSame('awaiting_approval', $order->status);
        $this->assertNull($order->accounting_status);
        $this->assertSame(90000, $order->goods_total_minor, 'Istoricul păstrează prețurile acceptate.');
        $this->assertSame(1, $order->terms_version);
        $this->assertSame(2, $c->activeTerms()->version);
        $this->assertSame('superseded', $c->terms()->where('version', 1)->first()->status);
    }

    public function test_exceptia_de_90_de_zile_cere_marcaj_si_motivare(): void
    {
        [$c] = $this->company('1000000000025');
        $svc = app(ApprovalService::class);
        $t = $this->terms($c, ['status' => 'draft', 'payment_term_days' => 90]);
        try {
            $svc->submitTerms($t, $this->user('agent'));
            $this->fail('90 de zile fără marcaj de excepție.');
        } catch (ValidationException) {
        }
        $t->update(['term_exception' => true]);
        $svc->submitTerms($t, $this->user('agent'));
        $admin = $this->user('admin');
        try {
            $svc->decideTerms($t->refresh(), $admin, 'approved', null);
            $this->fail('Excepția se aprobă numai cu motivare.');
        } catch (ValidationException) {
        }
        $svc->decideTerms($t->refresh(), $admin, 'approved', 'Contract cadru, garanție bancară.');
        $this->assertSame(90, $c->activeTerms()->payment_term_days);
        $t2 = $this->terms($c, ['status' => 'draft', 'payment_term_days' => 75]);
        $this->expectException(ValidationException::class);
        $svc->submitTerms($t2, $admin);
    }

    public function test_coada_contabilei_trece_prin_stari_si_refuza_trimiterea_fara_cod_sau_partener(): void
    {
        [$order, $c] = $this->b2bOrder();
        app(ApprovalService::class)->decideOrder($order, $this->user('admin'), 'approved', null);
        $acc = $this->user('accountant');
        $q = app(AccountingQueue::class);
        $order->refresh();

        $q->move($order, 'to_pick', $acc);
        $this->assertSame($acc->id, $order->refresh()->accountant_id);

        $c->update(['onec_partner_id' => null]);
        try {
            $q->move($order->refresh(), 'sent', $acc);
            $this->fail('Fără partener 1C comanda nu se trimite.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('partener', $e->getMessage());
        }
        $q->move($order, 'mapping_error', $acc, 'Partener negăsit în 1C.');
        $c->update(['onec_partner_id' => 'P-1']);
        $q->move($order->refresh(), 'to_pick', $acc);
        $q->move($order->refresh(), 'sent', $acc);
        try {
            $q->move($order->refresh(), 'confirmed_1c', $acc);
            $this->fail('Confirmarea cere numărul documentului 1C.');
        } catch (ValidationException) {
        }
        $q->move($order->refresh(), 'confirmed_1c', $acc, null, 'CC-000123');
        $q->move($order->refresh(), 'invoiced_partial', $acc);
        $q->move($order->refresh(), 'invoiced_full', $acc);
        $this->assertSame('invoiced_full', $order->refresh()->accounting_status);
        $this->assertSame('CC-000123', $order->onec_ref);
        $this->assertGreaterThanOrEqual(6, AuditLog::query()->where('action', 'order.accounting')->count());

        $this->expectException(ValidationException::class);
        $q->move($order, 'to_pick', $acc); // nicio întoarcere după facturare integrală
    }

    public function test_exportul_pentru_contabila_contine_codurile_exacte_si_conditiile(): void
    {
        [$order, $c, , $v] = $this->b2bOrder();
        $x = app(AccountingQueue::class)->exportArray($order);
        $this->assertSame('ARG-ORD-'.$order->number, $x['cheie_idempotenta']);
        $this->assertSame($c->idno, $x['partener']['idno']);
        $this->assertSame('P-1', $x['partener']['id_1c']);
        $this->assertSame($v->sku, $x['linii'][0]['cod_articol']);
        $this->assertSame(10, $x['linii'][0]['cantitate']);
        $this->assertSame('90.00', $x['linii'][0]['pret']);
        $this->assertSame('900.00', $x['linii'][0]['valoare']);
        $this->assertSame(45, $x['plata']['termen_zile']);
        $this->assertStringContainsString($v->sku, app(AccountingQueue::class)->exportCsv($order));
    }

    public function test_comanda_b2c_intra_in_coada_la_confirmare_si_nu_se_anuleaza_dupa_document_1c(): void
    {
        $v = $this->variant(5000);
        $svc = app(OrderService::class);
        $order = $svc->place($this->checkoutData(['items' => [$v->id => 2]]), null);
        $this->assertNull($order->accounting_status);
        $svc->changeStatus($order, 'confirmed');
        $this->assertSame('approved', $order->refresh()->accounting_status);
        try {
            $svc->changeStatus($order, 'completed');
            $this->fail('Confirmată → Finalizată nu este o trecere permisă.');
        } catch (ValidationException) {
        }
        $order->update(['onec_ref' => 'CC-1']);
        $this->expectException(ValidationException::class);
        $svc->changeStatus($order, 'cancelled');
    }

    public function test_iban_moldova_se_valideaza_cu_cifra_de_control(): void
    {
        $this->assertTrue(Settings::ibanValid('MD24 AG00 0225 1000 1310 4168')); // exemplul public din registrul IBAN
        $this->assertFalse(Settings::ibanValid('MD25AG000225100013104168'));
        $this->assertFalse(Settings::ibanValid('RO49AAAA1B31007593840000'));
        $this->assertFalse(Settings::ibanValid('MD24AG00022510001310416'));
    }

    public function test_limita_de_expunere_avertizeaza_fara_sa_blocheze(): void
    {
        [$order, $c] = $this->b2bOrder();
        $this->assertNull($c->exposure()['limit_minor']);
        $c->update(['credit_limit_minor' => 50000]);
        app(ApprovalService::class)->decideOrder($order, $this->user('admin'), 'approved', null);
        $ex = $c->refresh()->exposure();
        $this->assertSame(50000, $ex['limit_minor']);
        $this->assertSame((int) $order->refresh()->total_minor - 50000, $ex['over_limit_minor']);
        $this->assertSame('confirmed', $order->status, 'Decizia rămâne a administratorului.');
    }
}
