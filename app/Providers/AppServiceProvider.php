<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Setting;
use App\Services\CartService;
use App\Services\ShippingService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CartService::class);
        $this->app->singleton(ShippingService::class);
    }

    private function bindOnec(): void
    {
        $this->app->singleton(\App\Domain\Onec\OnecAdapter::class, function () {
            return match (config('argento.onec.driver')) {
                'simulated' => new \App\Domain\Onec\SimulatedOnecAdapter(config('argento.onec.sim_dir')),
                default => throw new \RuntimeException('Adaptor 1C necunoscut: '.config('argento.onec.driver')),
            };
        });
    }

    public function boot(): void
    {
        $this->bindOnec();
        $this->applyLiveMode();
        try {
            \App\Services\MailSetup::apply();
        } catch (\Throwable) {
            // înainte de instalare nu există încă baza de date
        }
        Paginator::defaultView('shop.partials.pager');
        // date comune antetului și paginilor magazinului, calculate o singură dată pe cerere
        $shared = null;
        View::composer(['layouts.shop', 'shop.*', 'errors.*'], function ($view) use (&$shared) {
            $shared ??= [
                'navCategories' => Category::query()->whereNull('parent_id')->where('is_active', true)->with(['image', 'children' => fn ($q) => $q->where('is_active', true)->orderBy('position')->orderBy('name'), 'children.image'])->orderBy('position')->orderBy('name')->get(),
                'menu' => MenuItem::query()->orderBy('position')->get()->groupBy('menu'),
                'cartCount' => app(CartService::class)->count(),
                'co' => Setting::get('company', []),
                'ship' => app(ShippingService::class)->rules(),
                'seo' => Setting::get('seo', []),
                'qc' => \App\Support\Contact::channels(),
                'qualityOn' => (bool) (Setting::get('quality', [])['published'] ?? false),
                'chatOn' => \App\Services\Ai\ShopAssistant::enabled(),
            ];
            $view->with($shared);
        });
    }

    /**
     * Trecerea pe „live” din panou (Sistem → Stare): are prioritate față de ARGENTO_STAGING din .env.
     * Fără date SMTP în .env, e-mailurile pleacă prin serviciul de e-mail al găzduirii (sendmail).
     */
    private function applyLiveMode(): void
    {
        try {
            if (! config('argento.staging') || Setting::get('site_live') !== true) {
                return;
            }
        } catch (\Throwable) {
            return; // înainte de instalare nu există încă baza de date
        }
        config(['argento.staging' => false]);
        if (config('mail.default') === 'smtp' && ! config('mail.mailers.smtp.host')) {
            config(['mail.default' => 'sendmail']);
        }
        if (! config('mail.from.address') || config('mail.from.address') === 'hello@example.com') {
            $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost';
            config(['mail.from.address' => Setting::get('company', [])['email'] ?? 'no-reply@'.preg_replace('/^www\./', '', $host)]);
        }
    }
}
