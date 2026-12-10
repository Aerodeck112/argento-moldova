<?php

namespace Tests\Feature;

use App\Models\AgentTask;
use App\Models\OutboxEmail;
use App\Models\Prospect;
use App\Services\RadarService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RadarTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function csv(string $body): string
    {
        $p = tempnam(sys_get_temp_dir(), 'radar');
        file_put_contents($p, $body);

        return $p;
    }

    public function test_file_import_deduplicates_and_reports(): void
    {
        $admin = $this->user('admin');
        $path = $this->csv("\xEF\xBB\xBFDenumire;IDNO;Sector;Raion;Localitate;Adresa;Telefon;Punct comercial\n"
            ."Feronerie Nord;1003600000011;feronerie;Bălți;Bălți;str. Independenței 10;+373 231 20 000;da\n"
            ."Feronerie Nord SRL;;feronerie;Bălți;Bălți;Strada Independenței nr. 10;;da\n"        // aceeași adresă
            ."Alt nume;;magazin_materiale;Bălți;Bălți;str. Decebal 1;0231 20000;\n"               // același telefon
            ."Feronerie Nord filiala;1003600000011;feronerie;Soroca;Soroca;str. Ștefan cel Mare 3;+373 230 11 111;da\n" // sucursală
            .";;feronerie;Soroca;Soroca;;;\n"                                                     // fără denumire
            ."Atelier X;123;atelier;Orhei;Orhei;str. Unirii 2;;nu\n");                             // IDNO greșit: ignorat, rândul rămâne
        $b = app(RadarService::class)->import($path, 'lista.csv', 'listă proprie', 'date proprii ale firmei', '2026-12-01', $admin);

        $this->assertSame([6, 3, 2, 1], [$b->rows_total, $b->rows_created, $b->rows_duplicate, $b->rows_invalid]);
        $this->assertSame(3, Prospect::query()->count());
        $this->assertSame(2, Prospect::query()->where('idno', '1003600000011')->count());
        $this->assertNull(Prospect::query()->where('name', 'Atelier X')->value('idno'));
        $this->assertSame('new', Prospect::query()->first()->status);
        $this->assertSame('listă proprie', Prospect::query()->first()->source);
        $this->assertSame(0, OutboxEmail::query()->count());                   // nicio comunicare către firme

        // reimportul aceluiași fișier nu dublează nimic
        $b2 = app(RadarService::class)->import($path, 'lista.csv', 'listă proprie', 'date proprii', null, $admin);
        $this->assertSame(0, $b2->rows_created);
        $this->assertSame(3, Prospect::query()->count());
    }

    public function test_score_is_explainable_and_approval_creates_visit_task(): void
    {
        $admin = $this->user('admin');
        $agent = $this->user('agent');
        $this->company('1003600000022', ['agent_id' => $agent->id]);            // client în Chișinău
        $p = Prospect::query()->create(['name' => 'Magazin Y', 'sector' => 'magazin_materiale', 'district' => 'Chișinău', 'locality_name' => 'Chișinău', 'address' => 'str. A 1',
            'source' => 'test', 'verified_on' => now()->subDays(10)->toDateString(), 'has_outlet' => true]);
        $s = app(RadarService::class)->score($p);
        $this->assertSame(100, $s['score']);
        $this->assertSame([40, 25, 15, 20], array_column($s['parts'], 'points'));
        $old = Prospect::query()->create(['name' => 'Vechi', 'sector' => 'altul', 'district' => 'Cahul', 'locality_name' => 'Cahul', 'source' => 'test']);
        $this->assertSame(5 + 10, app(RadarService::class)->score($old)['score']);

        app(RadarService::class)->approve($p, $agent, now()->addDays(5)->toDateString(), $admin);
        app(RadarService::class)->approve($p, $agent, now()->addDays(6)->toDateString(), $admin);   // repetat: o singură sarcină
        $this->assertSame('approved', $p->fresh()->status);
        $this->assertSame(1, AgentTask::query()->where('prospect_id', $p->id)->where('type', 'visit')->count());
        $this->assertSame(0, OutboxEmail::query()->count());

        $this->actingAs($agent)->get('/agent/')->assertOk()->assertSee('Magazin Y');
        $this->get('/agent/zona/?raion='.urlencode('Chișinău'))->assertOk()->assertSee('Magazin Y');
        $cov = collect(app(RadarService::class)->coverage())->keyBy('district');
        $this->assertSame(1, $cov['Chișinău']['count']);
        $this->assertSame(0, $cov['Orhei']['count'] ?? 0);
    }
}
