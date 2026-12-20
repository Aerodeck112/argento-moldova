<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Outlet;
use App\Models\User;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\QuoteService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Regula de izolare: un utilizator vede numai firma sa; responsabilul de magazin numai punctele sale,
 * proprietarul de rețea toate punctele firmei. Orice identificator primit din browser se caută în interiorul acestui filtru.
 */
class PortalController extends Controller
{
    public function __construct(private readonly CartService $cart, private readonly QuoteService $quotes, private readonly OrderService $orders) {}

    private function ordersFor(User $u)
    {
        return Order::query()->where('company_id', $u->company_id)->whereIn('outlet_id', $u->allowedOutletIds() ?: [0]);
    }

    /** Produsele pe care firma le comandă cel mai des: doar din comenzile pe care utilizatorul are voie să le vadă. */
    private function usual(User $u)
    {
        $rows = \App\Models\OrderItem::query()->whereIn('order_id', $this->ordersFor($u)->whereNotIn('status', ['cancelled', 'rejected'])->select('id'))->whereNotNull('variant_id')
            ->selectRaw('variant_id, COUNT(DISTINCT order_id) n, MAX(created_at) last_at')->groupBy('variant_id')->orderByDesc('n')->orderByDesc('last_at')->limit(8)->get();
        $variants = \App\Models\Variant::query()->whereIn('id', $rows->pluck('variant_id'))->where('is_active', true)->with('product:id,name,slug,status')->get()->keyBy('id');

        return $rows->map(fn ($r) => ($v = $variants[$r->variant_id] ?? null) && $v->product?->status === 'published' ? ['variant' => $v, 'n' => (int) $r->n, 'last' => \Illuminate\Support\Carbon::parse($r->last_at)] : null)->filter()->values();
    }

    /** Ritmul de comandă: la câte zile comandă firma, în medie, și câte au trecut de la ultima comandă. */
    private function rhythm(User $u): ?array
    {
        $dates = $this->ordersFor($u)->whereNotIn('status', ['cancelled', 'rejected'])->orderBy('id')->get(['placed_at', 'created_at'])->map(fn ($o) => $o->placed_at ?? $o->created_at);
        if ($dates->count() < 3) {
            return null;
        }
        $avg = (int) round($dates->first()->diffInDays($dates->last()) / ($dates->count() - 1));
        $since = (int) $dates->last()->diffInDays(now());

        return $avg >= 3 ? ['avg' => $avg, 'since' => $since, 'due' => $since >= $avg] : null;
    }

    private function invoicesFor(User $u)
    {
        $q = Invoice::query()->where('company_id', $u->company_id);
        if ($u->role !== 'b2b_admin') { // responsabilul de magazin: numai facturile comenzilor punctelor sale
            $q->whereIn('order_id', $this->ordersFor($u)->select('id'));
        }

        return $q;
    }

    private function outletsFor(User $u)
    {
        return Outlet::query()->where('company_id', $u->company_id)->whereIn('id', $u->allowedOutletIds() ?: [0])->where('is_active', true)->orderBy('name')->get();
    }

    public function index(Request $request)
    {
        $u = $request->user();
        $company = $u->company;
        $terms = $company->status === 'approved' ? $company->activeTerms() : null;
        $open = $this->invoicesFor($u)->whereIn('status', ['open', 'partial']);

        return view('portal.index', [
            'user' => $u, 'company' => $company, 'terms' => $terms?->load('discounts.category:id,name', 'itemExceptions.variant:id,sku,label'),
            'outlets' => $this->outletsFor($u),
            'orders' => $this->ordersFor($u)->with('outlet:id,name')->latest('id')->limit(8)->get(),
            'balance' => (int) (clone $open)->sum('balance_minor'),
            'overdue' => (int) (clone $open)->where('due_on', '<', now('Europe/Chisinau')->toDateString())->sum('balance_minor'),
            'nextDue' => (clone $open)->whereNotNull('due_on')->orderBy('due_on')->first(),
            'syncedAt' => $this->invoicesFor($u)->max('synced_at'),
            'pendingTerms' => $company->terms()->where('status', 'pending')->exists(),
            'usual' => $this->usual($u),
            'rhythm' => $this->rhythm($u),
        ]);
    }

    public function orderForm(Request $request)
    {
        $u = $request->user();
        $qty = $this->cart->quantities();
        if ($qty === []) {
            return go('/cos/');
        }
        $outlets = $this->outletsFor($u);
        $outlet = $outlets->firstWhere('id', (int) old('outlet_id', $request->query('punct'))) ?? $outlets->first();
        $method = old('delivery_method', $request->query('livrare', 'delivery')) === 'pickup' ? 'pickup' : 'delivery';

        return view('portal.order-form', [
            'user' => $u, 'company' => $u->company, 'outlets' => $outlets, 'outlet' => $outlet, 'method' => $method,
            'quote' => $this->quotes->quote($u, $qty, $method, $outlet?->district, $outlet?->locality_name),
            'payments' => $this->orders->paymentMethods($u),
            'idempotencyKey' => old('idempotency_key', (string) Str::uuid()),
        ]);
    }

    public function placeOrder(Request $request)
    {
        $u = $request->user();
        $data = $request->validate([
            'idempotency_key' => ['required', 'uuid'],
            'outlet_id' => ['required', 'integer'],
            'delivery_method' => ['required', Rule::in(['delivery', 'pickup'])],
            'payment_method' => ['required', Rule::in(['cod', 'bank_transfer', 'term'])],
            'customer_note' => ['nullable', 'string', 'max:1000'],
        ]);
        abort_unless($u->company->status === 'approved', 403, 'Firma nu este aprobată pentru comenzi.');
        $outlet = $this->outletsFor($u)->firstWhere('id', (int) $data['outlet_id']);
        abort_unless($outlet, 403, 'Nu aveți drept de comandă pentru acest punct.');

        $order = $this->orders->place($data + [
            'channel' => 'portal', 'items' => $this->cart->quantities(), 'customer_name' => $u->name, 'customer_phone' => $u->phone ?: ($outlet->contact_phone ?? ''),
            'customer_email' => $u->email, 'district' => $outlet->district, 'locality_name' => $outlet->locality_name, 'street' => $outlet->street,
        ], $u);
        $this->cart->clear();

        return go('/portal/comenzi/'.$order->id.'/?nou=1');
    }

    public function orders(Request $request)
    {
        $u = $request->user();

        return view('portal.orders', ['orders' => $this->ordersFor($u)->with('outlet:id,name')->latest('id')->paginate(30), 'user' => $u]);
    }

    public function order(Request $request, int $order)
    {
        $o = $this->ordersFor($request->user())->with(['items', 'outlet', 'invoices', 'events' => fn ($q) => $q->where('is_public', true)])->findOrFail($order);

        return view('portal.order', ['o' => $o, 'fresh' => $request->boolean('nou')]);
    }

    public function acceptQuote(Request $request, int $order)
    {
        $o = $this->ordersFor($request->user())->findOrFail($order);
        $this->orders->acceptShippingQuote($o);

        return go('/portal/comenzi/'.$o->id.'/');
    }

    /** Repetă comanda: produsele ajung în coș, iar prețul și stocul se recalculează la zi. */
    public function reorder(Request $request, int $order)
    {
        $o = $this->ordersFor($request->user())->with('items')->findOrFail($order);
        $notes = ['Produsele din comanda '.$o->number.' au fost adăugate în coș. Prețurile și stocul sunt cele de azi.'];
        foreach ($o->items as $i) {
            $v = $i->variant_id ? \App\Models\Variant::query()->with('product')->find($i->variant_id) : null;
            if (! $v || ! $v->isSellable() || $v->product?->status !== 'published') {
                $notes[] = "{$i->sku} ({$i->name}) nu mai este disponibil și nu a fost adăugat.";

                continue;
            }
            if ($n = $this->cart->set($v, $i->qty, add: true)) {
                $notes[] = $n;
            }
        }

        return go('/cos/')->with('status', implode(' ', $notes));
    }

    public function invoices(Request $request)
    {
        $u = $request->user();
        $q = $this->invoicesFor($u);

        return view('portal.invoices', [
            'user' => $u, 'invoices' => (clone $q)->with('order:id,number,outlet_id', 'order.outlet:id,name')->orderByRaw("status in ('open','partial') desc")->orderBy('due_on')->paginate(40),
            'balance' => (int) (clone $q)->whereIn('status', ['open', 'partial'])->sum('balance_minor'),
            'syncedAt' => (clone $q)->max('synced_at'), 'today' => now('Europe/Chisinau')->toDateString(),
        ]);
    }
}
