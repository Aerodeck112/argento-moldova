<?php

namespace App\Services;

use App\Models\AgentTask;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Order;
use App\Models\Outlet;
use App\Models\Prospect;
use App\Models\ProspectImport;
use App\Models\Stand;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use OpenSpout\Reader\CSV\Options as CsvOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;

/**
 * Argento Radar: prospecție din fișiere proprii (CSV / XLSX). Nu există conectori către surse externe;
 * Radar nu trimite nicio comunicare către firmele importate.
 */
class RadarService
{
    /** antet din fișier (normalizat) => câmp */
    private const COLUMNS = [
        'denumire' => 'name', 'nume' => 'name', 'name' => 'name', 'firma' => 'name',
        'idno' => 'idno', 'cod fiscal' => 'idno',
        'sector' => 'sector', 'tip' => 'sector',
        'activitate' => 'activity', 'activity' => 'activity',
        'raion' => 'district', 'municipiu' => 'district', 'district' => 'district',
        'localitate' => 'locality_name', 'oras' => 'locality_name', 'sat' => 'locality_name', 'locality' => 'locality_name',
        'adresa' => 'address', 'address' => 'address',
        'telefon' => 'phone', 'phone' => 'phone',
        'email' => 'email', 'site' => 'website', 'website' => 'website', 'web' => 'website',
        'contact' => 'contact_name', 'persoana de contact' => 'contact_name',
        'punct comercial' => 'has_outlet',
    ];

    public function __construct(private readonly ProspectService $prospects) {}

    /** @return iterable<int, array<int, string>> */
    private function rows(string $path, string $ext): iterable
    {
        if ($ext === 'xlsx') {
            $reader = new XlsxReader;
        } else {
            $first = (string) fgets(fopen($path, 'r'));
            $opt = new CsvOptions;
            $opt->FIELD_DELIMITER = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
            $reader = new CsvReader($opt);
        }
        $reader->open($path);
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                yield array_map(fn ($v) => trim((string) ($v instanceof \DateTimeInterface ? $v->format('Y-m-d') : $v)), $row->toArray());
            }
            break; // numai prima foaie
        }
        $reader->close();
    }

    public function import(string $path, string $filename, string $source, string $license, ?string $verifiedOn, ?User $by): ProspectImport
    {
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (! in_array($ext, ['csv', 'xlsx'], true)) {
            throw ValidationException::withMessages(['file' => 'Se acceptă numai fișiere CSV sau XLSX.']);
        }
        $batch = ProspectImport::query()->create(['filename' => $filename, 'source' => $source, 'license_note' => $license, 'verified_on' => $verifiedOn, 'user_id' => $by?->id]);
        $map = null;
        $stats = ['total' => 0, 'created' => 0, 'duplicate' => 0, 'invalid' => 0];
        $report = [];
        $sectors = array_keys(Prospect::SECTORS);
        foreach ($this->rows($path, $ext) as $n => $cells) {
            if ($map === null) {
                $map = [];
                foreach ($cells as $i => $h) {
                    $key = trim(preg_replace('/[^a-z ]+/', ' ', strtolower(Str::ascii(preg_replace('/^\xEF\xBB\xBF/', '', $h)))));
                    if (isset(self::COLUMNS[$key])) {
                        $map[$i] = self::COLUMNS[$key];
                    }
                }
                if (! in_array('name', $map, true)) {
                    $batch->delete();
                    throw ValidationException::withMessages(['file' => 'Fișierul nu are coloana „denumire”. Coloane recunoscute: denumire, idno, sector, activitate, raion, localitate, adresa, telefon, email, site, contact, punct comercial.']);
                }

                continue;
            }
            if (implode('', $cells) === '') {
                continue;
            }
            $stats['total']++;
            $in = [];
            foreach ($map as $i => $field) {
                $in[$field] = ($cells[$i] ?? '') !== '' ? $cells[$i] : null;
            }
            $line = $n; // numărul rândului din fișier
            if (empty($in['name'])) {
                $stats['invalid']++;
                $report[] = ['row' => $line, 'result' => 'invalid', 'why' => 'fără denumire'];

                continue;
            }
            if (! empty($in['idno']) && ! preg_match('/^\d{13}$/', $in['idno'])) {
                $report[] = ['row' => $line, 'result' => 'note', 'why' => 'IDNO ignorat (nu are 13 cifre): '.$in['idno']];
                $in['idno'] = null;
            }
            $sector = $in['sector'] ? Str::slug($in['sector'], '_') : null;
            $in['sector'] = in_array($sector, $sectors, true) ? $sector : (array_search($in['sector'], Prospect::SECTORS, true) ?: ($in['sector'] ? 'altul' : null));
            $ho = isset($in['has_outlet']) ? strtolower(Str::ascii($in['has_outlet'])) : null;
            $in['has_outlet'] = $ho === null ? null : (in_array($ho, ['da', '1', 'yes', 'true'], true) ? true : (in_array($ho, ['nu', '0', 'no', 'false'], true) ? false : null));

            $dupes = $this->prospects->duplicates($in);
            if ($block = collect($dupes)->first(fn ($d) => $d['kind'] !== 'branch')) {
                $stats['duplicate']++;
                $report[] = ['row' => $line, 'result' => 'duplicate', 'why' => $in['name'].': '.$block['why'].' → '.$block['label']];

                continue;
            }
            Prospect::query()->create([...$in, 'name' => mb_substr($in['name'], 0, 255), 'source' => $source, 'verified_on' => $verifiedOn, 'confirmed' => [], 'status' => 'new',
                'import_batch_id' => $batch->id, 'created_by' => $by?->id]);
            $stats['created']++;
            if ($dupes) {
                $report[] = ['row' => $line, 'result' => 'branch', 'why' => $in['name'].': '.$dupes[0]['why']];
            }
        }
        $batch->update(['rows_total' => $stats['total'], 'rows_created' => $stats['created'], 'rows_duplicate' => $stats['duplicate'], 'rows_invalid' => $stats['invalid'], 'report' => array_slice($report, 0, 2000)]);
        AuditLog::record('radar.import', $batch, null, $stats + ['source' => $source]);

        return $batch;
    }

    /**
     * Scor explicabil (0–100): fiecare componentă are punctajul și motivul ei.
     *
     * @return array{score: int, parts: list<array{label: string, points: int, max: int, why: string}>}
     */
    public function score(Prospect $p): array
    {
        $fit = ['magazin_materiale' => 40, 'feronerie' => 40, 'distribuitor' => 30, 'constructii' => 25, 'atelier' => 20, 'altul' => 5][$p->sector] ?? 0;
        $parts = [['label' => 'Potrivirea sortimentului', 'points' => $fit, 'max' => 40, 'why' => $p->sector ? (Prospect::SECTORS[$p->sector] ?? $p->sector) : 'sector necunoscut']];

        $outlet = $p->has_outlet === true ? 25 : ($p->has_outlet === null ? 10 : 0);
        $parts[] = ['label' => 'Punct comercial', 'points' => $outlet, 'max' => 25, 'why' => $p->has_outlet === true ? 'confirmat' : ($p->has_outlet === null ? 'necunoscut' : 'nu are')];

        $near = 0;
        $why = 'niciun client Argento în raion';
        if ($p->district) {
            $q = Outlet::query()->whereIn('company_id', Company::query()->where('status', 'approved')->select('id'))->where('district', $p->district);
            if ($p->locality_name && (clone $q)->where('locality_name', $p->locality_name)->exists()) {
                [$near, $why] = [15, 'există clienți în aceeași localitate'];
            } elseif ($q->exists()) {
                [$near, $why] = [8, 'există clienți în același raion'];
            }
        }
        $parts[] = ['label' => 'Proximitatea traseului', 'points' => $near, 'max' => 15, 'why' => $why];

        $days = $p->verified_on ? (int) $p->verified_on->diffInDays(now()) : null;
        $fresh = $days === null ? 0 : ($days <= 90 ? 20 : ($days <= 365 ? 10 : 0));
        $parts[] = ['label' => 'Prospețimea datelor', 'points' => $fresh, 'max' => 20, 'why' => $days === null ? 'neverificat' : "verificat acum {$days} zile"];

        return ['score' => array_sum(array_column($parts, 'points')), 'parts' => $parts];
    }

    /** Aprobarea alocă prospectul unui agent și creează sarcina de vizită. Nu se trimite nimic firmei. */
    public function approve(Prospect $p, User $agent, ?string $dueOn, User $by): void
    {
        abort_unless($agent->role === 'agent' && $agent->is_active, 422, 'Alegeți un agent activ.');
        $p->update(['status' => in_array($p->status, ['visited', 'converted'], true) ? $p->status : 'approved', 'agent_id' => $agent->id, 'approved_by' => $by->id, 'approved_at' => now(), 'reject_reason' => null]);
        $task = AgentTask::query()->firstOrNew(['dedup_key' => 'papp:'.$p->id]);
        if (! $task->exists || $task->status === 'open') {
            $task->fill(['agent_id' => $agent->id, 'type' => 'visit', 'prospect_id' => $p->id, 'title' => 'Vizită prospect: '.$p->name,
                'details' => trim(($p->locality_name ?? '').($p->address ? ', '.$p->address : '')), 'due_on' => $dueOn, 'created_by' => $by->id])->save();
        }
        AuditLog::record('radar.approved', $p, null, ['agent_id' => $agent->id]);
    }

    /** Acoperire pe raioane: câți prospecți, din ce surse, cât de proaspeți; raioanele fără date apar explicit. */
    public function coverage(?string $sector = null): array
    {
        $rows = Prospect::query()->when($sector, fn ($q) => $q->where('sector', $sector))
            ->selectRaw("coalesce(district, '') d, count(*) n, sum(status = 'new') fresh, sum(agent_id is not null) assigned, max(verified_on) verified, count(distinct locality_name) localities")
            ->groupBy('d')->get()->keyBy('d');
        $out = [];
        foreach (config('moldova.districts') as $d) {
            $r = $rows[$d] ?? null;
            $out[] = ['district' => $d, 'count' => (int) ($r->n ?? 0), 'new' => (int) ($r->fresh ?? 0), 'assigned' => (int) ($r->assigned ?? 0), 'localities' => (int) ($r->localities ?? 0), 'verified' => $r->verified ?? null];
        }
        foreach ($rows as $d => $r) {
            if (! in_array($d, config('moldova.districts'), true)) {
                $out[] = ['district' => $d === '' ? '(fără raion)' : $d.' (denumire nerecunoscută)', 'count' => (int) $r->n, 'new' => (int) $r->fresh, 'assigned' => (int) $r->assigned, 'localities' => (int) $r->localities, 'verified' => $r->verified];
            }
        }

        return $out;
    }

    /** Parcursul prospect → vizită → condiții aprobate → stand instalat → prima comandă. */
    public function funnel(): array
    {
        $ids = Prospect::query()->pluck('company_id', 'id');
        $companyIds = $ids->filter()->unique()->values();

        return [
            'Prospecți' => $ids->count(),
            'Alocați unui agent' => Prospect::query()->whereNotNull('agent_id')->count(),
            'Vizitați' => Visit::query()->whereNotNull('prospect_id')->distinct()->count('prospect_id'),
            'Deveniți clienți' => $companyIds->count(),
            'Cu condiții aprobate' => Company::query()->whereIn('id', $companyIds)->whereHas('terms', fn ($q) => $q->where('status', 'approved'))->count(),
            'Cu stand instalat' => Stand::query()->whereIn('company_id', $companyIds)->where('status', 'installed')->distinct()->count('company_id'),
            'Cu prima comandă' => Order::query()->whereIn('company_id', $companyIds)->whereNotIn('status', ['cancelled'])->distinct()->count('company_id'),
        ];
    }
}
