<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Models\AgentTask;
use App\Models\AuditLog;
use App\Models\CallLog;
use App\Models\CarReport;
use App\Models\Company;
use App\Models\CompanyTerms;
use App\Models\Contract;
use App\Models\FieldFile;
use App\Models\Invoice;
use App\Models\Locality;
use App\Models\Outlet;
use App\Models\Prospect;
use App\Models\Stand;
use App\Models\StandEvent;
use App\Models\StandModel;
use App\Models\User;
use App\Models\Variant;
use App\Models\Visit;
use App\Services\ApprovalService;
use App\Services\FieldFiles;
use App\Services\FieldRules;
use App\Services\OrderService;
use App\Services\PricingService;
use App\Services\ProspectService;
use App\Services\QuoteService;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Aplicația agentului. Regula de izolare: agentul lucrează numai cu firmele care îi sunt alocate și cu
 * prospecții alocați lui sau adăugați de el. Orice identificator venit din telefon se caută în acest filtru.
 */
class AgentController extends Controller
{
    public function __construct(private readonly FieldFiles $files) {}

    private function companies(User $u)
    {
        return Company::query()->where('agent_id', $u->id);
    }

    private function prospects(User $u)
    {
        return Prospect::query()->where(fn ($q) => $q->where('agent_id', $u->id)->orWhere(fn ($q) => $q->whereNull('agent_id')->where('created_by', $u->id)));
    }

    private function today(): Carbon
    {
        return now(FieldRules::TZ)->startOfDay();
    }

    // ---------------------------------------------------------------- Astăzi

    public function index(Request $request)
    {
        $u = $request->user();
        $today = $this->today()->toDateString();
        $tasks = AgentTask::query()->where('agent_id', $u->id)->where('status', 'open')->with('company:id,name,contact_phone', 'invoice', 'prospect:id,name,locality_name,district,address')
            ->orderByRaw('due_on is null')->orderBy('due_on')->orderBy('id')->get();
        $visitTasks = $tasks->where('type', 'visit');

        return view('agent.today', [
            'user' => $u, 'today' => $today,
            'calls' => $tasks->where('type', 'due_call'),
            'visits' => $visitTasks,
            'nextVisit' => $visitTasks->first(),
            // „traseu propus”: vizitele scadente grupate pe raion și localitate (fără hartă și fără calcul de distanțe)
            'route' => $visitTasks->filter(fn ($t) => $t->due_on === null || $t->due_on->toDateString() <= $today)
                ->groupBy(fn ($t) => trim(($t->prospect?->district ?? $this->companyPlace($t->company_id)[0] ?? '—').' / '.($t->prospect?->locality_name ?? $this->companyPlace($t->company_id)[1] ?? '—'))),
            'other' => $tasks->whereIn('type', ['admin', 'car_photo']),
            'stock' => app(StockService::class)->streamState('invoices'),
            'visitsToday' => Visit::query()->where('agent_id', $u->id)->where('visited_at', '>=', $this->today()->utc())->count(),
        ]);
    }

    private function companyPlace(?int $companyId): array
    {
        static $cache = [];
        if (! $companyId) {
            return [null, null];
        }

        return $cache[$companyId] ??= (($o = Outlet::query()->where('company_id', $companyId)->orderBy('id')->first()) ? [$o->district, $o->locality_name] : [null, null]);
    }

    // ---------------------------------------------------------------- Clienți și zonă

    public function clients(Request $request)
    {
        $u = $request->user();
        $q = trim((string) $request->query('q'));
        $list = $this->companies($u)->when($q !== '', fn ($x) => $x->where(fn ($y) => $y->where('name', 'like', "%{$q}%")->orWhere('idno', 'like', "{$q}%")))
            ->withCount('outlets')->orderBy('name')->paginate(40)->withQueryString();

        return view('agent.clients', ['list' => $list, 'q' => $q]);
    }

    public function client(Request $request, int $company)
    {
        $u = $request->user();
        $c = $this->companies($u)->with('outlets')->findOrFail($company);
        $open = Invoice::query()->where('company_id', $c->id)->whereIn('status', ['open', 'partial']);

        return view('agent.client', [
            'c' => $c, 'terms' => $c->activeTerms(), 'pendingTerms' => $c->terms()->where('status', 'pending')->latest('id')->first(),
            'exposure' => $c->exposure(), 'invoices' => (clone $open)->orderBy('due_on')->limit(20)->get(), 'todayStr' => $this->today()->toDateString(),
            'orders' => $c->orders()->latest('id')->limit(6)->get(),
            'visits' => Visit::query()->where('company_id', $c->id)->with('outlet:id,name', 'agent:id,name')->latest('visited_at')->limit(6)->get(),
            'contracts' => Contract::query()->where('company_id', $c->id)->withCount('files')->latest('id')->get(),
            'stands' => Stand::query()->where('company_id', $c->id)->with('outlet:id,name', 'model:id,name')->get(),
            'termDays' => [...CompanyTerms::TERM_DAYS, CompanyTerms::TERM_DAYS_EXCEPTION],
        ]);
    }

    /** Scanare de zonă: prospecții și clienții agentului dintr-un raion / localitate, ca listă. */
    public function zone(Request $request)
    {
        $u = $request->user();
        $district = trim((string) $request->query('raion'));
        $locality = trim((string) $request->query('localitate'));
        $prospects = collect();
        $outlets = collect();
        if ($district !== '') {
            $prospects = $this->prospects($u)->where('district', $district)->when($locality !== '', fn ($q) => $q->where('locality_name', $locality))
                ->whereNotIn('status', ['rejected', 'converted'])->orderBy('locality_name')->orderBy('name')->limit(200)->get();
            $outlets = Outlet::query()->whereIn('company_id', $this->companies($u)->select('id'))->where('district', $district)
                ->when($locality !== '', fn ($q) => $q->where('locality_name', $locality))->with('company:id,name')->orderBy('locality_name')->limit(200)->get();
        }

        return view('agent.zone', [
            'district' => $district, 'locality' => $locality, 'prospects' => $prospects, 'outlets' => $outlets,
            'districts' => Locality::query()->select('district')->distinct()->orderBy('district')->pluck('district'),
            'localities' => $district !== '' ? Locality::query()->where('district', $district)->orderBy('name')->pluck('name') : collect(),
        ]);
    }

    // ---------------------------------------------------------------- Client nou (prospect)

    public function prospectForm(Request $request)
    {
        return view('agent.prospect-form', ['dupes' => [], 'in' => ['district' => $request->query('raion'), 'locality_name' => $request->query('localitate')]]);
    }

    public function prospectStore(Request $request, ProspectService $svc)
    {
        $u = $request->user();
        $data = $request->validate([
            'client_uuid' => ['nullable', 'uuid'],
            'name' => ['required', 'string', 'max:255'],
            'idno' => ['nullable', 'digits:13'],
            'sector' => ['required', Rule::in(array_keys(Prospect::SECTORS))],
            'district' => ['required', 'string', 'max:120'],
            'locality_name' => ['required', 'string', 'max:160'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:190'],
            'source' => ['required', 'string', 'max:100'],
            'potential' => ['nullable', Rule::in(['mic', 'mediu', 'mare'])],
            'space_available' => ['nullable', Rule::in(['1', '0'])],
            'discussed_terms' => ['nullable', 'string', 'max:2000'],
            'next_action' => ['nullable', 'string', 'max:255'],
            'next_on' => ['nullable', 'date'],
            'confirm_duplicate' => ['nullable'],
        ]);
        $dupes = $svc->duplicates($data);
        $blocking = collect($dupes)->contains(fn ($d) => $d['kind'] !== 'branch');
        if ($blocking && ! $request->boolean('confirm_duplicate')) {
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'needs_review' => true, 'message' => 'Posibil duplicat: '.$dupes[0]['label'].' ('.$dupes[0]['why'].'). Deschideți formularul și confirmați.'], 409);
            }

            return response()->view('agent.prospect-form', ['dupes' => $dupes, 'in' => $data], 200);
        }

        $p = Prospect::query()->create([
            ...collect($data)->except(['client_uuid', 'confirm_duplicate', 'space_available'])->all(),
            'space_available' => isset($data['space_available']) ? $data['space_available'] === '1' : null,
            'source' => 'agent: '.$data['source'], 'verified_on' => $this->today()->toDateString(),
            'confirmed' => ['name', 'address', 'phone'], 'has_outlet' => true,
            'status' => 'approved', 'agent_id' => $u->id, 'created_by' => $u->id, 'approved_at' => now(),
        ]);
        AuditLog::record('prospect.created', $p, null, ['name' => $p->name, 'duplicates' => count($dupes)]);
        if ($p->next_on) {
            AgentTask::query()->create(['agent_id' => $u->id, 'type' => 'visit', 'prospect_id' => $p->id, 'due_on' => $p->next_on,
                'title' => 'Vizită: '.$p->name, 'details' => $p->next_action, 'created_by' => $u->id, 'dedup_key' => 'pnext:'.$p->id]);
        }
        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'url' => u('/agent/vizita/').'?prospect='.$p->id]);
        }

        return go('/agent/vizita/?prospect='.$p->id)->with('status', 'Prospect salvat. Puteți înregistra vizita.');
    }

    // ---------------------------------------------------------------- Vizită

    public function visitForm(Request $request)
    {
        $u = $request->user();
        $company = $request->filled('firma') ? $this->companies($u)->with('outlets')->find((int) $request->query('firma')) : null;
        $prospect = $request->filled('prospect') ? $this->prospects($u)->find((int) $request->query('prospect')) : null;

        return view('agent.visit-form', [
            'company' => $company, 'prospect' => $prospect, 'outletId' => (int) $request->query('punct'),
            'companies' => $company || $prospect ? collect() : $this->companies($u)->orderBy('name')->get(['id', 'name']),
            'prospects' => $company || $prospect ? collect() : $this->prospects($u)->whereNotIn('status', ['rejected', 'converted'])->orderBy('name')->limit(300)->get(['id', 'name', 'locality_name']),
        ]);
    }

    public function visitStore(Request $request)
    {
        $u = $request->user();
        $data = $request->validate([
            'client_uuid' => ['required', 'uuid'],
            'company_id' => ['nullable', 'integer'],
            'outlet_id' => ['nullable', 'integer'],
            'prospect_id' => ['nullable', 'integer'],
            'visited_at' => ['nullable', 'date'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'accuracy_m' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'declared_location' => ['nullable', 'string', 'max:255'],
            'geo_reason' => ['nullable', Rule::in(['denied', 'weak', 'unsupported', 'other'])],
            'notes' => ['nullable', 'string', 'max:5000'],
            'interests' => ['nullable', 'string', 'max:1000'],
            'objections' => ['nullable', 'string', 'max:1000'],
            'contact' => ['nullable', 'string', 'max:255'],
            'client_email' => ['nullable', 'email', 'max:190'],
            'payment_promise_on' => ['nullable', 'date'],
            'payment_promise_mdl' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'return_on' => ['nullable', 'date'],
            'photos' => ['nullable', 'array', 'max:8'],
            'photos.*' => FieldFiles::RULES,
        ]);

        // retrimitere (semnal căzut, dublu clic): aceeași vizită, fără duplicat
        if ($existing = Visit::query()->where('client_uuid', $data['client_uuid'])->first()) {
            abort_unless($existing->agent_id === $u->id, 403);

            return $this->visitDone($request, $existing, true);
        }

        $company = ! empty($data['company_id']) ? $this->companies($u)->find($data['company_id']) : null;
        $prospect = ! empty($data['prospect_id']) ? $this->prospects($u)->find($data['prospect_id']) : null;
        if (! $company && ! $prospect) {
            throw ValidationException::withMessages(['company_id' => 'Alegeți clientul sau prospectul vizitat (dintre cei alocați dvs.).']);
        }
        $outlet = $company && ! empty($data['outlet_id']) ? Outlet::query()->where('company_id', $company->id)->find($data['outlet_id']) : null;

        $hasGeo = isset($data['lat'], $data['lng']);
        if (! $hasGeo && (empty($data['declared_location']) || empty($data['geo_reason']))) {
            throw ValidationException::withMessages(['declared_location' => 'Fără coordonate GPS: completați locația declarată și motivul.']);
        }
        $visitedAt = isset($data['visited_at']) ? Carbon::parse($data['visited_at']) : now();
        if ($visitedAt->isFuture() || $visitedAt->lt(now()->subDays(14))) {
            $visitedAt = now(); // ceasul telefonului nu e de încredere în afara acestui interval
        }

        $visit = Visit::query()->create([
            'client_uuid' => $data['client_uuid'], 'agent_id' => $u->id, 'company_id' => $company?->id, 'outlet_id' => $outlet?->id, 'prospect_id' => $company ? null : $prospect?->id,
            'visited_at' => $visitedAt, 'received_at' => now(), 'geo_status' => $hasGeo ? 'ok' : 'declared',
            'lat' => $hasGeo ? $data['lat'] : null, 'lng' => $hasGeo ? $data['lng'] : null, 'accuracy_m' => $hasGeo && isset($data['accuracy_m']) ? (int) round($data['accuracy_m']) : null,
            'declared_location' => $data['declared_location'] ?? null, 'geo_reason' => $hasGeo ? null : $data['geo_reason'],
            'notes' => $data['notes'] ?? null, 'interests' => $data['interests'] ?? null, 'objections' => $data['objections'] ?? null, 'contact' => $data['contact'] ?? null,
            'payment_promise_on' => $data['payment_promise_on'] ?? null,
            'payment_promise_minor' => isset($data['payment_promise_mdl']) ? (int) round($data['payment_promise_mdl'] * 100) : null,
            'return_on' => $data['return_on'] ?? null,
        ]);
        $this->files->store('visit', $visit->id, $request->file('photos', []), $u);
        // adresa de email notată la vizită se salvează la client; un câmp gol nu șterge adresa existentă
        if (filled($data['client_email'] ?? null)) {
            $email = mb_strtolower(trim($data['client_email']));
            if ($company && $company->contact_email !== $email) {
                AuditLog::record('company.email', $company, ['contact_email' => $company->contact_email], ['contact_email' => $email, 'visit_id' => $visit->id]);
                $company->update(['contact_email' => $email]);
            } elseif (! $company && $prospect && $prospect->email !== $email) {
                AuditLog::record('prospect.email', $prospect, ['email' => $prospect->email], ['email' => $email, 'visit_id' => $visit->id]);
                $prospect->update(['email' => $email]);
            }
        }

        if ($visit->prospect_id && in_array($prospect->status, ['new', 'approved'], true)) {
            $prospect->update(['status' => 'visited']);
        }
        AgentTask::query()->where('agent_id', $u->id)->where('type', 'visit')->where('status', 'open')
            ->where(fn ($q) => $visit->company_id ? $q->where('company_id', $visit->company_id) : $q->where('prospect_id', $visit->prospect_id))
            ->where(fn ($q) => $q->whereNull('due_on')->orWhere('due_on', '<=', $this->today()->toDateString()))
            ->update(['status' => 'done', 'result' => 'done', 'closed_at' => now(), 'result_note' => 'Vizită înregistrată.']);
        if ($visit->return_on) {
            AgentTask::query()->create(['agent_id' => $u->id, 'type' => 'visit', 'company_id' => $visit->company_id, 'prospect_id' => $visit->prospect_id, 'due_on' => $visit->return_on,
                'title' => 'Revenire: '.$visit->place(), 'created_by' => $u->id, 'dedup_key' => 'ret:'.$visit->id]);
        }

        return $this->visitDone($request, $visit, false);
    }

    private function visitDone(Request $request, Visit $visit, bool $repeat)
    {
        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'repeat' => $repeat, 'url' => u('/agent/vizite/'.$visit->id.'/')]);
        }

        return go('/agent/vizite/'.$visit->id.'/')->with('status', $repeat ? 'Vizita era deja înregistrată.' : 'Vizită înregistrată.');
    }

    public function visit(Request $request, int $visit)
    {
        $v = Visit::query()->where('agent_id', $request->user()->id)->with('company', 'outlet', 'prospect', 'files')->findOrFail($visit);

        return view('agent.visit', ['v' => $v]);
    }

    public function visitPhotos(Request $request, int $visit)
    {
        $v = Visit::query()->where('agent_id', $request->user()->id)->findOrFail($visit);
        $request->validate(['photos' => ['required', 'array', 'max:8'], 'photos.*' => FieldFiles::RULES]);
        $n = $this->files->store('visit', $v->id, $request->file('photos', []), $request->user());

        return go('/agent/vizite/'.$v->id.'/')->with('status', $n.' fișier(e) adăugate.');
    }

    public function visits(Request $request)
    {
        return view('agent.visits', ['list' => Visit::query()->where('agent_id', $request->user()->id)->with('company:id,name', 'outlet:id,name', 'prospect:id,name')->withCount('files')->latest('visited_at')->paginate(30)]);
    }

    // ---------------------------------------------------------------- Comandă

    public function orderForm(Request $request, QuoteService $quotes, OrderService $orders, PricingService $pricing, StockService $stock)
    {
        $u = $request->user();
        $draft = $request->session()->get('agent_order', ['company_id' => null, 'outlet_id' => null, 'method' => 'delivery', 'items' => []]);
        if ($request->filled('firma')) {
            $cid = (int) $request->query('firma');
            if ($cid !== (int) $draft['company_id']) {
                $draft = ['company_id' => $cid, 'outlet_id' => null, 'method' => 'delivery', 'items' => []]; // prețurile sunt ale firmei: alt client, alt coș
            }
        }
        if ($request->filled('punct')) {
            $draft['outlet_id'] = (int) $request->query('punct');
        }
        if ($request->filled('livrare')) {
            $draft['method'] = $request->query('livrare') === 'pickup' ? 'pickup' : 'delivery';
        }
        $company = $draft['company_id'] ? $this->companies($u)->with('outlets')->find($draft['company_id']) : null;
        if (! $company) {
            $draft = ['company_id' => null, 'outlet_id' => null, 'method' => 'delivery', 'items' => []];
        }
        $outlet = $company ? ($company->outlets->firstWhere('id', $draft['outlet_id']) ?? $company->outlets->where('is_active', true)->first()) : null;
        $draft['outlet_id'] = $outlet?->id;
        $request->session()->put('agent_order', $draft);

        $results = collect();
        $q = trim((string) $request->query('q'));
        $prices = [];
        $avail = [];
        if ($company && mb_strlen($q) >= 2) {
            $results = Variant::query()->where('is_active', true)->whereHas('product', fn ($p) => $p->published())
                ->where(fn ($w) => $w->where('sku', 'like', $q.'%')->orWhere('sku', 'like', '%'.$q.'%')->orWhereHas('product', fn ($p) => $p->where('search_text', 'like', '%'.Str::lower(Str::ascii($q)).'%')->orWhere('name', 'like', '%'.$q.'%')))
                ->with('product:id,name,status')->orderByRaw('sku like ? desc', [$q.'%'])->orderBy('sku')->limit(25)->get();
            $prices = $pricing->unitPrices($results, $pricing->contextFor(null, $draft['method'], $company));
            foreach ($results as $v) {
                $avail[$v->id] = $stock->availability($v);
            }
        }

        $quote = $company && $draft['items'] ? $quotes->quote(null, $draft['items'], $draft['method'], $outlet?->district, $outlet?->locality_name, $company) : null;
        if ($quote) {
            foreach ($quote['variants'] as $v) {
                $avail[$v->id] ??= $stock->availability($v);
            }
        }

        return view('agent.order-form', [
            'companies' => $this->companies($u)->orderBy('name')->get(['id', 'name', 'status']), 'company' => $company, 'outlet' => $outlet, 'method' => $draft['method'],
            'q' => $q, 'results' => $results, 'prices' => $prices, 'avail' => $avail, 'items' => $draft['items'], 'quote' => $quote,
            'payments' => $company ? $orders->paymentMethods(null, $company) : [], 'terms' => $company?->status === 'approved' ? $company->activeTerms() : null,
            'idempotencyKey' => old('idempotency_key', (string) Str::uuid()),
        ]);
    }

    public function orderItem(Request $request)
    {
        $data = $request->validate(['variant_id' => ['required', 'integer'], 'qty' => ['required', 'integer', 'min:0', 'max:1000000'], 'q' => ['nullable', 'string', 'max:100']]);
        $draft = $request->session()->get('agent_order');
        abort_unless($draft && $draft['company_id'], 422, 'Alegeți întâi firma.');
        $v = Variant::query()->findOrFail($data['variant_id']);
        if ($data['qty'] === 0) {
            unset($draft['items'][$v->id]);
        } else {
            $draft['items'][$v->id] = $data['qty'];
        }
        $request->session()->put('agent_order', $draft);

        return go('/agent/comanda/'.(! empty($data['q']) ? '?q='.urlencode($data['q']) : '').'#rezumat');
    }

    public function orderPlace(Request $request, OrderService $orders)
    {
        $u = $request->user();
        $data = $request->validate([
            'idempotency_key' => ['required', 'uuid'],
            'company_id' => ['required', 'integer'],
            'outlet_id' => ['required', 'integer'],
            'delivery_method' => ['required', Rule::in(['delivery', 'pickup'])],
            'payment_method' => ['required', Rule::in(['cod', 'bank_transfer', 'term'])],
            'customer_note' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1', 'max:300'],
            'items.*' => ['integer', 'min:1', 'max:1000000'],
        ]);
        $company = $this->companies($u)->find($data['company_id']);
        abort_unless($company, 403, 'Firma nu vă este alocată.');
        if ($company->status !== 'approved') {
            throw ValidationException::withMessages(['company_id' => 'Firma nu este încă aprobată pentru comenzi.']);
        }
        $outlet = Outlet::query()->where('company_id', $company->id)->find($data['outlet_id']);
        abort_unless($outlet, 422, 'Punct de vânzare necunoscut.');

        // Prețul, condițiile și stocul se recalculează aici, la trimitere: ce a văzut agentul offline nu se ia de bun.
        try {
            $order = $orders->place([
                ...$data, 'items' => collect($data['items'])->mapWithKeys(fn ($q, $id) => [(int) $id => (int) $q])->all(), 'channel' => 'agent',
                'customer_name' => $outlet->contact_name ?: $company->name, 'customer_phone' => $outlet->contact_phone ?: ($company->contact_phone ?: $u->phone ?: '-'),
                'customer_email' => $company->contact_email, 'district' => $outlet->district, 'locality_name' => $outlet->locality_name, 'street' => $outlet->street,
            ], null, $company, $u);
        } catch (ValidationException $e) {
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'needs_review' => true, 'message' => collect($e->errors())->flatten()->implode(' ')], 422);
            }
            throw $e;
        }
        $request->session()->forget('agent_order');
        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'url' => u('/agent/comenzi/'.$order->id.'/')]);
        }

        return go('/agent/comenzi/'.$order->id.'/')->with('status', 'Comanda a fost trimisă spre aprobare.');
    }

    public function order(Request $request, int $order)
    {
        $o = \App\Models\Order::query()->whereIn('company_id', $this->companies($request->user())->select('id'))->with('items', 'company', 'outlet', 'events')->findOrFail($order);

        return view('agent.order', ['o' => $o]);
    }

    // ---------------------------------------------------------------- Sarcini și apeluri

    private function task(Request $request, int $id): AgentTask
    {
        return AgentTask::query()->where('agent_id', $request->user()->id)->with('company', 'invoice', 'prospect', 'calls')->findOrFail($id);
    }

    public function taskShow(Request $request, int $task, StockService $stock)
    {
        $t = $this->task($request, $task);
        $company = $t->company;
        $lastTalk = $company ? CallLog::query()->where('company_id', $company->id)->whereNotNull('result')->latest('initiated_at')->first() : null;
        $lastVisit = $company ? Visit::query()->where('company_id', $company->id)->latest('visited_at')->first() : null;
        $sync = $t->invoice?->synced_at;

        return view('agent.task', [
            't' => $t, 'company' => $company, 'lastTalk' => $lastTalk, 'lastVisit' => $lastVisit,
            'phone' => $company?->contact_phone ?: Outlet::query()->where('company_id', $company?->id)->whereNotNull('contact_phone')->value('contact_phone'),
            'stale' => $sync ? $stock->isStale($sync) : true, 'sync' => $sync,
            'pendingCall' => $t->calls->whereNull('result')->sortByDesc('id')->first(),
        ]);
    }

    /** Butonul telefonic: se înregistrează inițierea, apoi telefonul deschide apelul. Durata și conectarea nu sunt confirmate. */
    public function callStart(Request $request, int $task)
    {
        $t = $this->task($request, $task);
        $data = $request->validate(['phone' => ['required', 'string', 'max:32', 'regex:/^[+0-9 ()\-]{6,32}$/']]);
        CallLog::query()->create(['agent_task_id' => $t->id, 'agent_id' => $t->agent_id, 'company_id' => $t->company_id, 'invoice_id' => $t->invoice_id, 'phone' => $data['phone'], 'initiated_at' => now()]);

        return redirect()->away('tel:'.preg_replace('/[^+0-9]/', '', $data['phone']));
    }

    public function taskResult(Request $request, int $task)
    {
        $t = $this->task($request, $task);
        abort_unless($t->status === 'open', 409, 'Sarcina este deja închisă.');
        $isCall = $t->type === 'due_call';
        $data = $request->validate([
            'result' => ['required', Rule::in($isCall ? ['answered', 'no_answer', 'promise', 'callback'] : ['done'])],
            'note' => ['nullable', 'string', 'max:1000'],
            'promise_on' => ['nullable', 'date', 'required_if:result,promise'],
            'callback_on' => ['nullable', 'date', 'required_if:result,callback'],
        ]);
        if ($isCall) {
            $call = $t->calls->whereNull('result')->sortByDesc('id')->first()
                ?? new CallLog(['agent_task_id' => $t->id, 'agent_id' => $t->agent_id, 'company_id' => $t->company_id, 'invoice_id' => $t->invoice_id, 'phone' => $t->company?->contact_phone ?: '-', 'initiated_at' => now()]);
            $call->fill(['result' => $data['result'], 'note' => $data['note'] ?? null, 'promise_on' => $data['promise_on'] ?? null, 'callback_on' => $data['callback_on'] ?? null])->save();
        }
        // fără răspuns / revenire: sarcina rămâne deschisă cu noua dată; răspuns / promisiune: se închide (plata efectivă vine din 1C)
        if ($isCall && in_array($data['result'], ['no_answer', 'callback'], true)) {
            $t->update(['due_on' => $data['callback_on'] ?? $this->today()->addDay()->toDateString(), 'result' => $data['result'], 'result_note' => $data['note'] ?? null]);
        } else {
            $t->update(['status' => 'done', 'result' => $data['result'], 'result_note' => $data['note'] ?? null, 'closed_at' => now()]);
        }

        return go('/agent/')->with('status', 'Rezultat salvat.');
    }

    // ---------------------------------------------------------------- Mașina de firmă

    public function car(Request $request)
    {
        $u = $request->user();
        $week = CarReport::weekOf(now());

        return view('agent.car', [
            'user' => $u, 'week' => $week,
            'current' => $u->car_plate ? CarReport::query()->firstOrCreate(['agent_id' => $u->id, 'week' => $week], ['car_plate' => $u->car_plate, 'status' => 'missing'])->load('files') : null,
            'history' => CarReport::query()->where('agent_id', $u->id)->where('week', '!=', $week)->with('files')->orderByDesc('week')->limit(8)->get(),
        ]);
    }

    public function carStore(Request $request)
    {
        $u = $request->user();
        abort_unless($u->car_plate, 422, 'Nu aveți o mașină de firmă înregistrată.');
        $data = $request->validate(['week' => ['required', 'regex:/^\d{4}-W\d{2}$/'], 'photos' => ['required', 'array', 'min:1', 'max:10'], 'photos.*' => FieldFiles::RULES]);
        $r = CarReport::query()->where('agent_id', $u->id)->where('week', $data['week'])->first();
        if (! $r && $data['week'] === CarReport::weekOf(now())) {
            $r = CarReport::query()->create(['agent_id' => $u->id, 'week' => $data['week'], 'car_plate' => $u->car_plate, 'status' => 'missing']);
        }
        abort_unless($r, 404);
        abort_if($r->status === 'approved', 409, 'Raportul acestei săptămâni este deja aprobat.');
        $n = $this->files->store('car_report', $r->id, $request->file('photos', []), $u);
        if ($n > 0) {
            $r->update(['status' => $r->status === 'rejected' ? 'resubmitted' : ($r->status === 'missing' ? 'submitted' : $r->status), 'submitted_at' => now()]);
            AgentTask::query()->where('dedup_key', "car:{$u->id}:{$r->week}")->where('status', 'open')->update(['status' => 'done', 'result' => 'done', 'closed_at' => now()]);
        }

        return go('/agent/masina/')->with('status', $n > 0 ? 'Poze trimise spre verificare.' : 'Pozele erau deja trimise.');
    }

    // ---------------------------------------------------------------- Contracte

    /** Agentul notează sau corectează adresa de email a unui client din portofoliul său. */
    public function clientEmail(Request $request, int $company)
    {
        $c = $this->companies($request->user())->findOrFail($company);
        $data = $request->validate(['contact_email' => ['nullable', 'email', 'max:190']], ['contact_email.email' => 'Adresa de email nu pare corectă.']);
        $email = filled($data['contact_email'] ?? null) ? mb_strtolower(trim($data['contact_email'])) : null;
        if ($c->contact_email !== $email) {
            AuditLog::record('company.email', $c, ['contact_email' => $c->contact_email], ['contact_email' => $email]);
            $c->update(['contact_email' => $email]);
        }

        return go('/agent/clienti/'.$c->id.'/')->with('status', $email ? 'Adresa de email a fost salvată.' : 'Adresa de email a fost ștearsă.');
    }

    public function contractStore(Request $request, int $company)
    {
        $u = $request->user();
        $c = $this->companies($u)->findOrFail($company);
        $data = $request->validate([
            'outlet_id' => ['nullable', 'integer'], 'number' => ['nullable', 'string', 'max:64'], 'signed_on' => ['nullable', 'date'], 'expires_on' => ['nullable', 'date', 'after_or_equal:signed_on'],
            'note' => ['nullable', 'string', 'max:1000'], 'pages' => ['required', 'array', 'min:1', 'max:30'], 'pages.*' => FieldFiles::RULES,
        ]);
        $outlet = ! empty($data['outlet_id']) ? Outlet::query()->where('company_id', $c->id)->find($data['outlet_id']) : null;
        $version = (int) Contract::query()->where('company_id', $c->id)->where('number', $data['number'] ?? null)->max('version') + 1;
        $contract = Contract::query()->create(['company_id' => $c->id, 'outlet_id' => $outlet?->id, 'number' => $data['number'] ?? null, 'version' => $version,
            'signed_on' => $data['signed_on'] ?? null, 'expires_on' => $data['expires_on'] ?? null, 'note' => $data['note'] ?? null, 'uploaded_by' => $u->id]);
        $this->files->store('contract', $contract->id, $request->file('pages', []), $u);
        AuditLog::record('contract.uploaded', $contract, null, ['company_id' => $c->id, 'version' => $version]);

        return go('/agent/clienti/'.$c->id.'/')->with('status', 'Contract încărcat (versiunea '.$version.').');
    }

    /** Agentul propune condiții: draftul merge direct spre aprobarea administratorului, cu vizita și contractul care îl justifică. */
    public function termsPropose(Request $request, int $company, ApprovalService $approvals)
    {
        $u = $request->user();
        $c = $this->companies($u)->findOrFail($company);
        $data = $request->validate([
            'payment_term_days' => ['required', 'integer', Rule::in([...CompanyTerms::TERM_DAYS, CompanyTerms::TERM_DAYS_EXCEPTION])],
            'term_exception' => ['nullable'], 'justification' => ['required', 'string', 'min:10', 'max:2000'],
            'visit_id' => ['nullable', 'integer'], 'contract_id' => ['nullable', 'integer'],
        ]);
        if ($c->terms()->where('status', 'pending')->exists()) {
            throw ValidationException::withMessages(['payment_term_days' => 'Există deja o cerere de condiții în așteptare pentru această firmă.']);
        }
        $visit = ! empty($data['visit_id']) ? Visit::query()->where('company_id', $c->id)->find($data['visit_id']) : null;
        $contract = ! empty($data['contract_id']) ? Contract::query()->where('company_id', $c->id)->find($data['contract_id']) : null;
        $terms = CompanyTerms::query()->create(['company_id' => $c->id, 'version' => ((int) $c->terms()->max('version')) + 1, 'status' => 'draft',
            'payment_term_days' => (int) $data['payment_term_days'], 'term_exception' => $request->boolean('term_exception'),
            'proposed_by' => $u->id, 'justification' => $data['justification'], 'visit_id' => $visit?->id, 'contract_id' => $contract?->id]);
        try {
            $approvals->submitTerms($terms, $u);
        } catch (ValidationException $e) {
            $terms->delete();
            throw $e;
        }

        return go('/agent/clienti/'.$c->id.'/')->with('status', 'Cererea de condiții a fost trimisă administratorului.');
    }

    // ---------------------------------------------------------------- Standuri

    public function stands(Request $request)
    {
        $u = $request->user();

        return view('agent.stands', [
            'stands' => Stand::query()->whereIn('company_id', $this->companies($u)->select('id'))->with('company:id,name', 'outlet:id,name,locality_name', 'model:id,name')->orderBy('status')->orderBy('code')->get(),
            'companies' => $this->companies($u)->with('outlets:id,company_id,name,locality_name')->orderBy('name')->get(['id', 'name']),
            'models' => StandModel::query()->where('is_active', true)->orderBy('name')->get(),
            'code' => trim((string) $request->query('cod')),
        ]);
    }

    public function standPropose(Request $request)
    {
        $u = $request->user();
        $data = $request->validate(['company_id' => ['required', 'integer'], 'outlet_id' => ['required', 'integer'], 'stand_model_id' => ['nullable', 'integer', 'exists:stand_models,id'],
            'assortment' => ['nullable', 'string', 'max:3000'], 'note' => ['nullable', 'string', 'max:1000']]);
        $c = $this->companies($u)->findOrFail($data['company_id']);
        $outlet = Outlet::query()->where('company_id', $c->id)->findOrFail($data['outlet_id']);
        $stand = Stand::query()->create(['code' => 'TMP-'.Str::random(10), 'stand_model_id' => $data['stand_model_id'] ?? null, 'company_id' => $c->id, 'outlet_id' => $outlet->id,
            'status' => 'proposed', 'responsible_id' => $u->id, 'assortment' => $data['assortment'] ?? null]);
        $stand->update(['code' => 'ST-'.str_pad((string) $stand->id, 5, '0', STR_PAD_LEFT)]);
        StandEvent::query()->create(['stand_id' => $stand->id, 'type' => 'proposed', 'user_id' => $u->id, 'outlet_id' => $outlet->id, 'note' => $data['note'] ?? null]);
        AuditLog::record('stand.proposed', $stand);

        return go('/agent/standuri/'.$stand->id.'/')->with('status', 'Propunere de stand trimisă spre aprobare.');
    }

    private function stand(Request $request, int $id): Stand
    {
        return Stand::query()->whereIn('company_id', $this->companies($request->user())->select('id'))->with('company.outlets', 'outlet', 'model', 'events.user:id,name', 'events.files', 'events.outlet:id,name')->findOrFail($id);
    }

    public function standShow(Request $request, int $stand)
    {
        $s = $this->stand($request, $stand);

        return view('agent.stand', ['s' => $s, 'allowed' => $this->standActions($s)]);
    }

    private function standActions(Stand $s): array
    {
        return match ($s->status) {
            'approved' => ['installed'],
            'installed' => ['checked', 'refilled', 'relocated', 'withdrawn'],
            default => [], // propus: așteaptă administratorul; retras / respins: istoric
        };
    }

    public function standEvent(Request $request, int $stand)
    {
        $u = $request->user();
        $s = $this->stand($request, $stand);
        $data = $request->validate(['type' => ['required', Rule::in($this->standActions($s))], 'note' => ['nullable', 'string', 'max:1000'], 'outlet_id' => ['nullable', 'integer'],
            'goods_status' => ['nullable', Rule::in(array_keys(Stand::GOODS))], 'photos' => ['nullable', 'array', 'max:6'], 'photos.*' => FieldFiles::RULES]);
        if ($data['type'] === 'installed' && ! $request->hasFile('photos')) {
            throw ValidationException::withMessages(['photos' => 'Instalarea se înregistrează cu cel puțin o fotografie.']);
        }
        $outletId = $s->outlet_id;
        if ($data['type'] === 'relocated') {
            $new = Outlet::query()->where('company_id', $s->company_id)->find($data['outlet_id'] ?? 0);
            if (! $new || $new->id === $s->outlet_id) {
                throw ValidationException::withMessages(['outlet_id' => 'Alegeți noul punct de vânzare al aceleiași firme.']);
            }
            $outletId = $new->id;
        }
        $ev = StandEvent::query()->create(['stand_id' => $s->id, 'type' => $data['type'], 'user_id' => $u->id, 'outlet_id' => $outletId, 'note' => $data['note'] ?? null]);
        $this->files->store('stand_event', $ev->id, $request->file('photos', []), $u);
        $today = $this->today()->toDateString();
        $s->update(array_filter([
            'status' => ['installed' => 'installed', 'withdrawn' => 'withdrawn'][$data['type']] ?? null,
            'installed_on' => $data['type'] === 'installed' ? $today : null,
            'last_checked_on' => in_array($data['type'], ['installed', 'checked', 'refilled', 'relocated'], true) ? $today : null,
            'outlet_id' => $data['type'] === 'relocated' ? $outletId : null,
            'goods_status' => $data['goods_status'] ?? null,
        ], fn ($v) => $v !== null));
        AuditLog::record('stand.'.$data['type'], $s);

        return go('/agent/standuri/'.$s->id.'/')->with('status', Stand::EVENTS[$data['type']].' înregistrată.');
    }

    // ---------------------------------------------------------------- Fișiere private

    public function file(Request $request, int $file)
    {
        $f = FieldFile::query()->findOrFail($file);
        abort_unless($this->files->canView($f, $request->user()), 403);

        return $this->files->response($f);
    }
}
