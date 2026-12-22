<?php

namespace App\Filament\Pages;

use App\Models\Company;
use App\Models\OfferRequest;
use App\Models\Order;
use App\Models\OutboxEmail;
use App\Models\PartnerRequest;
use App\Models\Product;
use App\Models\Setting;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;

/** Prima pagină a panoului: ce este de rezolvat acum, cifrele principale și starea sistemului. */
class Dashboard extends Page
{
    protected string $view = 'filament.pages.dashboard';

    /** Prima pagină a panoului: /admin */
    public static function getRoutePath(\Filament\Panel $panel): string
    {
        return '/';
    }

    protected static ?string $navigationLabel = 'Panoul de control';

    protected static ?string $title = 'Panoul de control';

    protected static ?int $navigationSort = -2;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-home';

    private const DEAD = ['cancelled', 'rejected'];

    protected function getViewData(): array
    {
        $tz = 'Europe/Chisinau';
        $now = Carbon::now($tz);
        $admin = auth()->user()?->role === 'admin';
        $orders = fn (Carbon $from) => Order::query()->whereNotIn('status', self::DEAD)->whereRaw('COALESCE(placed_at, created_at) >= ?', [$from->copy()->utc()]);
        $sum = fn ($q) => ['n' => (int) (clone $q)->count(), 'v' => (int) (clone $q)->sum('goods_total_minor')];
        $count = fn (string $status) => Order::query()->where('status', $status)->count();

        // tot ce așteaptă o acțiune a echipei; fiecare rând duce la lista respectivă
        $todo = [
            ['n' => $count('new'), 'label' => 'Comenzi noi de confirmat', 'url' => url('/admin/orders')],
            ['n' => $count('awaiting_quote'), 'label' => 'Comenzi care așteaptă oferta de transport', 'url' => url('/admin/orders')],
            ['n' => $count('awaiting_approval'), 'label' => 'Comenzi B2B care așteaptă aprobare', 'url' => url('/admin/orders')],
            ['n' => Order::query()->whereIn('accounting_status', ['to_pick', 'mapping_error'])->count(), 'label' => 'Comenzi de preluat în contabilitate', 'url' => url('/admin/orders')],
            ['n' => OfferRequest::query()->where('status', 'new')->count(), 'label' => 'Cereri de ofertă noi', 'url' => url('/admin/offer-requests')],
            ['n' => PartnerRequest::query()->where('status', 'new')->count(), 'label' => 'Cereri de parteneriat noi', 'url' => url('/admin/partner-requests')],
            ['n' => Company::query()->where('status', 'pending')->count(), 'label' => 'Firme care așteaptă aprobare', 'url' => url('/admin/companies')],
        ];
        if ($admin) {
            $todo[] = ['n' => OutboxEmail::query()->where('status', 'failed')->count(), 'label' => 'Emailuri care nu s-au putut trimite', 'url' => url('/admin/outbox-emails')];
        }

        $cron = Setting::get('cron_last');
        $cronAt = ! empty($cron['at']) ? Carbon::parse($cron['at'])->timezone($tz) : null;

        return [
            'todo' => $todo, 'todoTotal' => array_sum(array_column($todo, 'n')),
            'today' => $sum($orders($now->copy()->startOfDay())), 'week' => $sum($orders($now->copy()->subDays(7))), 'month' => $sum($orders($now->copy()->subDays(30))),
            'recent' => Order::query()->with('company:id,name')->latest('id')->limit(8)->get(),
            'products' => Product::query()->published()->count(), 'companies' => Company::query()->where('status', 'approved')->count(),
            'admin' => $admin, 'version' => trim((string) @file_get_contents(base_path('VERSION'))), 'staging' => (bool) config('argento.staging'),
            'cronAt' => $cronAt, 'cronLate' => ! $cronAt || $cronAt->lt($now->copy()->subMinutes(30)), 'cronErrors' => count($cron['errors'] ?? []),
        ];
    }
}
