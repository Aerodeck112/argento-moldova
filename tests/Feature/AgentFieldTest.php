<?php

namespace Tests\Feature;

use App\Models\AgentTask;
use App\Models\CarReport;
use App\Models\Contract;
use App\Models\FieldFile;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OutboxEmail;
use App\Models\Prospect;
use App\Models\Stand;
use App\Models\User;
use App\Models\Visit;
use App\Services\FieldRules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class AgentFieldTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private User $agent;

    private User $other;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->agent = $this->user('agent');
        $this->other = $this->user('agent');
    }

    private function mine(string $idno = '1003600000011'): array
    {
        [$c, $o] = $this->company($idno, ['agent_id' => $this->agent->id, 'contact_phone' => '+373 22 111 222']);

        return [$c, $o];
    }

    private function visitData(array $over = []): array
    {
        return array_merge(['client_uuid' => (string) Str::uuid(), 'lat' => '47.0245000', 'lng' => '28.8322000', 'accuracy_m' => '18', 'notes' => 'Discuție despre stand.'], $over);
    }

    public function test_agent_pages_require_agent_role(): void
    {
        $this->get('/agent/')->assertRedirect();
        $this->actingAs($this->user('customer'))->get('/agent/')->assertForbidden();
        $this->actingAs($this->agent)->get('/agent/')->assertOk()->assertSee('Astăzi');
    }

    public function test_agent_sees_only_assigned_companies(): void
    {
        [$mine] = $this->mine();
        [$theirs] = $this->company('1003600000022', ['agent_id' => $this->other->id]);
        $this->actingAs($this->agent);
        $this->get('/agent/clienti/')->assertOk()->assertSee($mine->name)->assertDontSee($theirs->name);
        $this->get("/agent/clienti/{$mine->id}/")->assertOk();
        $this->get("/agent/clienti/{$theirs->id}/")->assertNotFound();
        $this->post('/agent/vizita', $this->visitData(['company_id' => $theirs->id]))->assertSessionHasErrors('company_id');
        $this->assertSame(0, Visit::query()->count());
    }

    public function test_visit_records_time_coordinates_and_is_not_duplicated_on_resend(): void
    {
        [$c, $o] = $this->mine();
        $data = $this->visitData(['company_id' => $c->id, 'outlet_id' => $o->id, 'return_on' => now()->addDays(7)->toDateString()]);
        $this->actingAs($this->agent)->post('/agent/vizita', $data)->assertRedirect();
        $this->post('/agent/vizita', $data)->assertRedirect();              // retrimitere după pierderea semnalului
        $this->postJson('/agent/vizita', $data)->assertOk()->assertJson(['ok' => true, 'repeat' => true]);

        $this->assertSame(1, Visit::query()->count());
        $v = Visit::query()->first();
        $this->assertSame('ok', $v->geo_status);
        $this->assertEqualsWithDelta(47.0245, $v->lat, 0.00001);
        $this->assertSame(18, $v->accuracy_m);
        $this->assertSame($o->id, $v->outlet_id);
        $this->assertSame(1, AgentTask::query()->where('type', 'visit')->where('dedup_key', 'ret:'.$v->id)->count());
    }

    public function test_visit_without_gps_needs_declared_location_and_reason(): void
    {
        [$c] = $this->mine();
        $this->actingAs($this->agent);
        $base = ['client_uuid' => (string) Str::uuid(), 'company_id' => $c->id];
        $this->post('/agent/vizita', $base)->assertSessionHasErrors('declared_location');
        $this->post('/agent/vizita', $base + ['declared_location' => 'magazinul din centru'])->assertSessionHasErrors('declared_location');
        $this->post('/agent/vizita', $base + ['declared_location' => 'magazinul din centru', 'geo_reason' => 'denied'])->assertSessionHasNoErrors();
        $v = Visit::query()->sole();
        $this->assertSame('declared', $v->geo_status);
        $this->assertNull($v->lat);
        $this->assertSame('denied', $v->geo_reason);
    }

    public function test_visit_photos_are_private(): void
    {
        [$c] = $this->mine();
        $this->actingAs($this->agent)->post('/agent/vizita', $this->visitData(['company_id' => $c->id, 'photos' => [UploadedFile::fake()->image('raft.jpg', 800, 600)]]))->assertRedirect();
        $f = FieldFile::query()->sole();
        $this->assertSame('visit', $f->owner_type);
        $this->assertStringStartsWith('field/visit/', $f->path);
        Storage::disk('local')->assertExists($f->path);

        $this->get("/fisier-teren/{$f->id}/")->assertOk();
        $this->actingAs($this->other)->get("/fisier-teren/{$f->id}/")->assertForbidden();
        $this->actingAs($this->user('customer'))->get("/fisier-teren/{$f->id}/")->assertForbidden();
        $this->actingAs($this->user('accountant'))->get("/fisier-teren/{$f->id}/")->assertForbidden();
        $this->actingAs($this->user('admin'))->get("/fisier-teren/{$f->id}/")->assertOk();
    }

    public function test_agent_notes_client_email_for_new_and_existing_clients(): void
    {
        [$c] = $this->company('1003600000031', ['agent_id' => $this->agent->id, 'contact_email' => null]);
        [$theirs] = $this->company('1003600000032', ['agent_id' => $this->other->id]);
        $this->actingAs($this->agent);

        // client nou: câmpul există și adresa se salvează
        $this->get('/agent/client-nou/')->assertOk()->assertSee('name="email"', false);
        $this->post('/agent/client-nou', $this->prospectData(['email' => 'nu-e-adresa']))->assertSessionHasErrors('email');
        $this->post('/agent/client-nou', $this->prospectData(['email' => 'magazin@construct.md']))->assertRedirect();
        $p = \App\Models\Prospect::query()->where('name', 'Magazin Construct')->firstOrFail();
        $this->assertSame('magazin@construct.md', $p->email);

        // client existent: de pe pagina lui
        $this->get("/agent/clienti/{$c->id}/")->assertOk()->assertSee('name="contact_email"', false);
        $this->post("/agent/clienti/{$c->id}/email", ['contact_email' => 'gresit'])->assertSessionHasErrors('contact_email');
        $this->post("/agent/clienti/{$c->id}/email", ['contact_email' => ' Achizitii@Firma.md '])->assertRedirect();
        $this->assertSame('achizitii@firma.md', $c->fresh()->contact_email);
        $this->post("/agent/clienti/{$theirs->id}/email", ['contact_email' => 'x@y.md'])->assertNotFound();

        // la vizită: adresa nouă se salvează, câmpul gol nu o șterge
        $this->post('/agent/vizita', $this->visitData(['company_id' => $c->id, 'client_email' => 'nou@firma.md']))->assertRedirect();
        $this->assertSame('nou@firma.md', $c->fresh()->contact_email);
        $this->post('/agent/vizita', $this->visitData(['company_id' => $c->id, 'client_email' => '']))->assertRedirect();
        $this->assertSame('nou@firma.md', $c->fresh()->contact_email);
        $this->get("/agent/vizita/?prospect={$p->id}")->assertOk()->assertSee('magazin@construct.md');
        $this->post('/agent/vizita', $this->visitData(['prospect_id' => $p->id, 'client_email' => 'altul@construct.md']))->assertRedirect();
        $this->assertSame('altul@construct.md', $p->fresh()->email);
        $this->assertDatabaseHas('audit_logs', ['action' => 'company.email']);
    }

    private function prospectData(array $over = []): array
    {
        return array_merge(['name' => 'Magazin Construct', 'sector' => 'magazin_materiale', 'district' => 'Orhei', 'locality_name' => 'Orhei', 'address' => 'str. Vasile Lupu 12',
            'phone' => '+373 235 22 333', 'source' => 'observat în teren', 'next_on' => now()->addDays(3)->toDateString(), 'next_action' => 'Prezentare stand'], $over);
    }

    public function test_new_prospect_detects_duplicates_and_keeps_branches(): void
    {
        $this->actingAs($this->agent);
        $this->post('/agent/client-nou', $this->prospectData(['idno' => '1003600000033']))->assertRedirect();
        $p = Prospect::query()->sole();
        $this->assertSame($this->agent->id, $p->agent_id);
        $this->assertSame(1, AgentTask::query()->where('prospect_id', $p->id)->where('type', 'visit')->count());

        // același telefon scris altfel, altă denumire: se cere confirmare, nu se creează
        $this->post('/agent/client-nou', $this->prospectData(['name' => 'Construct SRL', 'phone' => '0235 22333', 'address' => 'alta']))->assertOk()->assertSee('pare să existe deja');
        // aceeași adresă scrisă altfel
        $this->post('/agent/client-nou', $this->prospectData(['name' => 'Altul', 'phone' => '', 'address' => 'Strada Vasile Lupu nr. 12']))->assertOk()->assertSee('aceeași adresă');
        $this->assertSame(1, Prospect::query()->count());

        // același IDNO la altă adresă și alt telefon = sucursală distinctă, se salvează
        $this->post('/agent/client-nou', $this->prospectData(['idno' => '1003600000033', 'address' => 'str. Unirii 5', 'phone' => '+373 235 99 000', 'next_on' => null]))->assertRedirect();
        $this->assertSame(2, Prospect::query()->count());

        // duplicat confirmat explicit de agent
        $this->post('/agent/client-nou', $this->prospectData(['name' => 'Altul', 'phone' => '', 'address' => 'Strada Vasile Lupu nr. 12', 'confirm_duplicate' => '1', 'next_on' => null]))->assertRedirect();
        $this->assertSame(3, Prospect::query()->count());
    }

    public function test_agent_order_uses_company_prices_and_goes_through_approval(): void
    {
        [$c, $o] = $this->mine();
        $cat = $this->category('Feronerie');
        $v = $this->variant(10000, [], $cat);
        $this->terms($c, ['payment_term_days' => 30], [$cat->id => 1000]);
        $this->actingAs($this->agent);
        $this->get("/agent/comanda/?firma={$c->id}&q=".$v->sku)->assertOk()->assertSee($v->sku)->assertSee('90,00');

        $data = ['idempotency_key' => (string) Str::uuid(), 'company_id' => $c->id, 'outlet_id' => $o->id, 'delivery_method' => 'delivery', 'payment_method' => 'term', 'items' => [$v->id => 5]];
        $this->postJson('/agent/comanda', $data)->assertOk()->assertJson(['ok' => true]);
        $this->postJson('/agent/comanda', $data)->assertOk();                 // reluare: aceeași comandă
        $order = Order::query()->sole();
        $this->assertSame('agent', $order->channel);
        $this->assertSame($this->agent->id, $order->created_by);
        $this->assertSame('awaiting_approval', $order->status);
        $this->assertSame('pending', $order->approval_status);
        $this->assertSame(45000, $order->goods_total_minor);
        $this->assertNull($order->accounting_status);                          // la contabilitate ajunge numai după aprobare

        [$theirs, $to] = $this->company('1003600000044', ['agent_id' => $this->other->id]);
        $this->postJson('/agent/comanda', ['idempotency_key' => (string) Str::uuid(), 'company_id' => $theirs->id, 'outlet_id' => $to->id] + $data)->assertForbidden();
    }

    public function test_offline_order_is_rechecked_when_it_returns_online(): void
    {
        [$c, $o] = $this->mine();
        $v = $this->variant(10000);
        $data = ['idempotency_key' => (string) Str::uuid(), 'company_id' => $c->id, 'outlet_id' => $o->id, 'delivery_method' => 'delivery', 'payment_method' => 'cod', 'items' => [$v->id => 2]];
        $v->update(['is_active' => false]);                                    // între timp articolul a fost dezactivat
        $this->actingAs($this->agent)->postJson('/agent/comanda', $data)->assertStatus(422)->assertJson(['ok' => false, 'needs_review' => true]);
        $this->assertSame(0, Order::query()->count());
    }

    private function invoice(int $companyId, string $due, int $balance = 50000, string $status = 'open'): Invoice
    {
        return Invoice::query()->create(['onec_ref' => 'INV-'.Str::random(8), 'number' => 'F-'.random_int(1000, 9999), 'company_id' => $companyId, 'issued_on' => now()->subDays(20)->toDateString(),
            'due_on' => $due, 'total_minor' => 50000, 'paid_minor' => 50000 - $balance, 'balance_minor' => $balance, 'status' => $status, 'synced_at' => now()]);
    }

    public function test_due_call_task_is_created_two_days_before_due_date_once(): void
    {
        [$c] = $this->mine();
        $now = Carbon::parse('2026-12-10 08:00', 'Europe/Chisinau');
        $in2 = $this->invoice($c->id, '2026-12-12');
        $in5 = $this->invoice($c->id, '2026-12-15');
        $paid = $this->invoice($c->id, '2026-12-12', 0, 'paid');
        [$noAgent] = $this->company('1003600000055');
        $this->invoice($noAgent->id, '2026-12-12');

        $rules = app(FieldRules::class);
        $this->assertSame(1, $rules->dueCalls($now)['created']);
        $this->assertSame(0, $rules->dueCalls($now)['created']);              // a doua rulare nu dublează
        $t = AgentTask::query()->where('type', 'due_call')->sole();
        $this->assertSame($in2->id, $t->invoice_id);
        $this->assertSame($this->agent->id, $t->agent_id);
        $this->assertSame('2026-12-10', $t->due_on->toDateString());

        // cron ratat o zi: factura scadentă mâine tot primește sarcină
        $late = $this->invoice($c->id, '2026-12-11');
        $this->assertSame(1, $rules->dueCalls($now)['created']);

        // plată parțială: sarcina rămâne; încasare integrală: se închide
        $in2->update(['paid_minor' => 20000, 'balance_minor' => 30000, 'status' => 'partial']);
        $rules->dueCalls($now);
        $this->assertSame('open', $t->fresh()->status);
        $in2->update(['paid_minor' => 50000, 'balance_minor' => 0, 'status' => 'paid']);
        $late->update(['status' => 'storno']);
        $this->assertSame(2, $rules->dueCalls($now)['closed']);
        $this->assertSame('paid', $t->fresh()->result);
        $this->assertSame('reversed', AgentTask::query()->where('invoice_id', $late->id)->value('result'));
        $this->assertFalse(AgentTask::query()->where('invoice_id', $in5->id)->exists());
        $this->assertFalse(AgentTask::query()->where('invoice_id', $paid->id)->exists());
    }

    public function test_call_button_logs_initiation_and_result_updates_task(): void
    {
        [$c] = $this->mine();
        $inv = $this->invoice($c->id, now('Europe/Chisinau')->addDays(2)->toDateString());
        app(FieldRules::class)->dueCalls();
        $t = AgentTask::query()->sole();
        $this->actingAs($this->agent);
        $this->get("/agent/sarcini/{$t->id}/")->assertOk()->assertSee($inv->number)->assertSee('500,00');
        $this->post("/agent/sarcini/{$t->id}/apel", ['phone' => '+373 22 111 222'])->assertRedirect('tel:+37322111222');
        $this->assertDatabaseHas('call_logs', ['agent_task_id' => $t->id, 'result' => null]);

        $this->post("/agent/sarcini/{$t->id}/rezultat", ['result' => 'promise'])->assertSessionHasErrors('promise_on');
        $this->post("/agent/sarcini/{$t->id}/rezultat", ['result' => 'no_answer'])->assertRedirect();
        $this->assertSame('open', $t->fresh()->status);
        $this->post("/agent/sarcini/{$t->id}/rezultat", ['result' => 'promise', 'promise_on' => now()->addDays(3)->toDateString(), 'note' => 'Plătește vineri'])->assertRedirect();
        $this->assertSame('done', $t->fresh()->status);
        $this->assertSame(2, \App\Models\CallLog::query()->whereNotNull('result')->count());

        $this->actingAs($this->other)->get("/agent/sarcini/{$t->id}/")->assertNotFound();
    }

    public function test_car_photo_rule_friday_reminder_and_monday_late_without_duplicates(): void
    {
        $this->agent->forceFill(['car_plate' => 'ABC 123', 'created_at' => '2026-11-01'])->save();
        $admin = $this->user('admin');
        $rules = app(FieldRules::class);
        $tz = 'Europe/Chisinau';

        $this->assertSame(0, $rules->carPhotos(Carbon::parse('2026-12-11 16:59', $tz))['reminded']);   // vineri, înainte de 17:00
        $this->assertSame(1, $rules->carPhotos(Carbon::parse('2026-12-11 17:00', $tz))['reminded']);
        $this->assertSame(0, $rules->carPhotos(Carbon::parse('2026-12-12 10:00', $tz))['reminded']);   // fără notificări duble
        $r = CarReport::query()->where('week', '2026-W50')->sole();
        $this->assertSame('missing', $r->status);
        $this->assertSame(1, OutboxEmail::query()->where('to', $this->agent->email)->where('template', 'car_photo')->count());
        $this->assertSame(1, AgentTask::query()->where('type', 'car_photo')->where('status', 'open')->count());

        $this->assertSame(0, $rules->carPhotos(Carbon::parse('2026-12-14 08:59', $tz))['late']);
        $this->assertSame(1, $rules->carPhotos(Carbon::parse('2026-12-14 11:30', $tz))['late']);       // cron întârziat: recuperează
        $this->assertSame(0, $rules->carPhotos(Carbon::parse('2026-12-14 11:35', $tz))['late']);
        $this->assertTrue($r->fresh()->is_late);
        $this->assertSame(1, OutboxEmail::query()->where('to', $admin->email)->count());

        // agentul trimite cu întârziere: „trimis”, dar rămâne marcat întârziat
        $this->actingAs($this->agent)->post('/agent/masina', ['week' => '2026-W50', 'photos' => [UploadedFile::fake()->image('auto.jpg')]])->assertRedirect();
        $this->assertSame('submitted', $r->fresh()->status);
        $this->assertTrue($r->fresh()->is_late);
        $this->assertSame(0, AgentTask::query()->where('type', 'car_photo')->where('status', 'open')->count());
    }

    public function test_car_photos_sent_in_time_produce_no_reminder(): void
    {
        $this->agent->forceFill(['car_plate' => 'ABC 123'])->save();
        $this->travelTo(Carbon::parse('2026-12-10 12:00', 'Europe/Chisinau'));
        $this->actingAs($this->agent)->post('/agent/masina', ['week' => '2026-W50', 'photos' => [UploadedFile::fake()->image('auto.jpg')]])->assertRedirect();
        $rules = app(FieldRules::class);
        $this->assertSame(0, $rules->carPhotos(Carbon::parse('2026-12-11 17:05', 'Europe/Chisinau'))['reminded']);
        $this->assertSame(0, $rules->carPhotos(Carbon::parse('2026-12-14 09:05', 'Europe/Chisinau'))['late']);
        $this->assertSame(0, OutboxEmail::query()->where('template', 'car_photo')->count());
    }

    public function test_contract_upload_is_versioned_and_terms_request_links_evidence(): void
    {
        [$c, $o] = $this->mine();
        $this->actingAs($this->agent);
        $up = fn () => $this->post("/agent/clienti/{$c->id}/contract", ['number' => 'C-17', 'outlet_id' => $o->id, 'signed_on' => '2026-12-01', 'expires_on' => '2027-12-01',
            'pages' => [UploadedFile::fake()->image('p1.jpg'), UploadedFile::fake()->create('p2.pdf', 50, 'application/pdf')]]);
        $up()->assertRedirect();
        $up()->assertRedirect();
        $this->assertSame([1, 2], Contract::query()->orderBy('id')->pluck('version')->all());
        $k = Contract::query()->first();
        $this->assertSame(2, $k->files()->count());
        $this->actingAs($this->user('accountant'))->get('/fisier-teren/'.$k->files()->first()->id.'/')->assertOk();
        $this->actingAs($this->other)->get('/fisier-teren/'.$k->files()->first()->id.'/')->assertForbidden();

        $this->actingAs($this->agent)->post('/agent/vizita', $this->visitData(['company_id' => $c->id]));
        $visit = Visit::query()->sole();
        $this->post("/agent/clienti/{$c->id}/conditii", ['payment_term_days' => 90, 'justification' => 'Client vechi, volum mare.'])->assertSessionHasErrors('payment_term_days');
        $this->post("/agent/clienti/{$c->id}/conditii", ['payment_term_days' => 45, 'justification' => 'Stand instalat, volum constant.', 'visit_id' => $visit->id, 'contract_id' => $k->id])->assertSessionHasNoErrors();
        $t = $c->terms()->sole();
        $this->assertSame('pending', $t->status);
        $this->assertSame($visit->id, $t->visit_id);
        $this->assertSame($k->id, $t->contract_id);
        $this->assertDatabaseHas('approvals', ['type' => 'terms', 'subject_id' => $t->id, 'status' => 'pending', 'requested_by' => $this->agent->id]);
        $this->assertNull($c->fresh()->activeTerms());                         // nimic nu se aplică până la aprobare
    }

    public function test_stand_lifecycle_requires_approval_and_installation_photo(): void
    {
        [$c, $o] = $this->mine();
        $o2 = \App\Models\Outlet::query()->create(['company_id' => $c->id, 'name' => 'Filiala 2', 'district' => 'Orhei', 'locality_name' => 'Orhei', 'street' => 'str. Unirii 5']);
        $this->actingAs($this->agent)->post('/agent/standuri', ['company_id' => $c->id, 'outlet_id' => $o->id, 'assortment' => 'Șuruburi, dibluri'])->assertRedirect();
        $s = Stand::query()->sole();
        $this->assertSame('proposed', $s->status);
        $this->assertMatchesRegularExpression('/^ST-\d{5}$/', $s->code);
        $this->post("/agent/standuri/{$s->id}/eveniment", ['type' => 'installed', 'photos' => [UploadedFile::fake()->image('s.jpg')]])->assertSessionHasErrors('type'); // neaprobat

        $s->update(['status' => 'approved']);
        $this->post("/agent/standuri/{$s->id}/eveniment", ['type' => 'installed'])->assertSessionHasErrors('photos');
        $this->post("/agent/standuri/{$s->id}/eveniment", ['type' => 'installed', 'goods_status' => 'custodie', 'photos' => [UploadedFile::fake()->image('s.jpg')]])->assertSessionHasNoErrors();
        $s->refresh();
        $this->assertSame('installed', $s->status);
        $this->assertNotNull($s->installed_on);
        $this->assertSame('custodie', $s->goods_status);

        $this->post("/agent/standuri/{$s->id}/eveniment", ['type' => 'relocated', 'outlet_id' => $o->id])->assertSessionHasErrors('outlet_id');
        $this->post("/agent/standuri/{$s->id}/eveniment", ['type' => 'relocated', 'outlet_id' => $o2->id])->assertSessionHasNoErrors();
        $this->assertSame($o2->id, $s->fresh()->outlet_id);
        $this->post("/agent/standuri/{$s->id}/eveniment", ['type' => 'withdrawn'])->assertSessionHasNoErrors();
        $this->assertSame('withdrawn', $s->fresh()->status);
        $this->assertSame(['proposed', 'installed', 'relocated', 'withdrawn'], $s->events()->orderBy('id')->pluck('type')->all());
        $this->actingAs($this->other)->get("/agent/standuri/{$s->id}/")->assertNotFound();
    }
}
