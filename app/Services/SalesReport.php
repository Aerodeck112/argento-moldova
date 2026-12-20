<?php

namespace App\Services;

use App\Models\Company;
use App\Models\OfferRequest;
use App\Models\Order;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Cifrele tabloului de vânzări. „Vânzare” înseamnă valoarea mărfii din comenzile care nu au fost anulate sau refuzate,
 * la data plasării. Marja nu se calculează: aplicația nu are prețuri de achiziție.
 */
class SalesReport
{
    public const DEAD = ['cancelled', 'rejected'];

    public function build(int $days, int $lapsedAfter = 30): array
    {
        $to = Carbon::now('Europe/Chisinau');
        $from = $to->copy()->subDays($days)->startOfDay();
        $prevFrom = $from->copy()->subDays($days);
        $at = DB::raw('COALESCE(orders.placed_at, orders.created_at)');
        $base = fn ($a, $b) => Order::query()->whereNotIn('orders.status', self::DEAD)->where($at, '>=', $a->copy()->utc())->where($at, '<', $b->copy()->utc());
        $sum = fn ($q) => ['n' => (int) (clone $q)->count(), 'v' => (int) (clone $q)->sum('goods_total_minor')];

        $cur = $sum($base($from, $to));
        $prev = $sum($base($prevFrom, $from));

        $districts = $base($from, $to)->selectRaw("COALESCE(NULLIF(district, ''), 'necunoscut') d, COUNT(*) n, SUM(goods_total_minor) v")->groupBy('d')->orderByDesc('v')->limit(12)->get();
        $products = $base($from, $to)->join('order_items', 'order_items.order_id', '=', 'orders.id')
            ->selectRaw('order_items.sku, MAX(order_items.name) name, SUM(order_items.qty) q, SUM(order_items.line_total_minor) v, COUNT(DISTINCT orders.id) n')
            ->groupBy('order_items.sku')->orderByDesc('v')->limit(10)->get();

        // agenți: firmele din portofoliu, comenzile lor, vizitele făcute
        $agents = User::query()->where('role', 'agent')->where('is_active', true)->orderBy('name')->get(['id', 'name'])->map(function (User $a) use ($base, $from, $to, $sum) {
            $own = $sum($base($from, $to)->whereIn('company_id', Company::query()->where('agent_id', $a->id)->select('id')));

            return ['name' => $a->name, 'companies' => Company::query()->where('agent_id', $a->id)->where('status', 'approved')->count(),
                'orders' => $own['n'], 'value' => $own['v'],
                'taken' => (int) $base($from, $to)->where('channel', 'agent')->where('created_by', $a->id)->count(),
                'visits' => Visit::query()->where('agent_id', $a->id)->where('visited_at', '>=', $from->copy()->utc())->count()];
        });

        // firme aprobate care nu au mai comandat de $lapsedAfter zile (sau niciodată)
        $last = Order::query()->whereNotIn('status', self::DEAD)->whereNotNull('company_id')->selectRaw('company_id, MAX(COALESCE(placed_at, created_at)) last_at, COUNT(*) n, SUM(goods_total_minor) v')->groupBy('company_id')->get()->keyBy('company_id');
        $limit = $to->copy()->subDays($lapsedAfter);
        $lapsed = Company::query()->where('status', 'approved')->with('agent:id,name')->get(['id', 'name', 'agent_id', 'contact_phone'])
            ->map(function (Company $c) use ($last, $to) {
                $l = $last[$c->id] ?? null;
                $lastAt = $l ? Carbon::parse($l->last_at, 'UTC') : null;

                return ['id' => $c->id, 'name' => $c->name, 'agent' => $c->agent?->name, 'phone' => $c->contact_phone, 'last' => $lastAt, 'days' => $lastAt ? (int) $lastAt->diffInDays($to) : null, 'orders' => (int) ($l->n ?? 0), 'value' => (int) ($l->v ?? 0)];
            })
            ->filter(fn ($r) => $r['last'] === null || $r['last']->lt($limit))
            ->sortByDesc('value')->values();

        return [
            'from' => $from, 'to' => $to, 'days' => $days, 'lapsedAfter' => $lapsedAfter,
            'cur' => $cur, 'prev' => $prev, 'avg' => $cur['n'] ? intdiv($cur['v'], $cur['n']) : 0,
            'b2b' => $sum($base($from, $to)->whereNotNull('company_id')), 'retail' => $sum($base($from, $to)->whereNull('company_id')),
            'channels' => $base($from, $to)->selectRaw('channel, COUNT(*) n, SUM(goods_total_minor) v')->groupBy('channel')->orderByDesc('v')->get(),
            'districts' => $districts, 'products' => $products, 'agents' => $agents, 'lapsed' => $lapsed,
            'waiting' => Order::query()->whereIn('status', ['new', 'awaiting_quote', 'awaiting_approval'])->count(),
            'offers' => ['new' => OfferRequest::query()->where('status', 'new')->count(), 'period' => OfferRequest::query()->where('status', '!=', 'spam')->where('created_at', '>=', $from->copy()->utc())->count()],
        ];
    }
}
