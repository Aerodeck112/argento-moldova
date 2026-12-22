<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CronStatusTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_panel_says_never_then_shows_the_last_run(): void
    {
        $this->actingAs($this->user('admin'));
        $this->get('/admin/system')->assertOk()->assertSee('nu a rulat niciodată')->assertSee('argento:cron >>', false)->assertSee('cron.log');

        $this->artisan('argento:cron')->assertSuccessful();
        $last = Setting::get('cron_last');
        $this->assertSame('linie de comandă (cron)', $last['via']);
        $this->assertGreaterThanOrEqual(8, $last['tasks']);
        $this->get('/admin/system')->assertOk()->assertSee('funcționează')->assertDontSee('nu a rulat niciodată');

        Setting::put('cron_last', ['at' => now()->subHours(2)->toIso8601String(), 'via' => 'linie de comandă (cron)', 'tasks' => 9, 'seconds' => 1, 'php' => PHP_VERSION, 'errors' => [['name' => 'e-mailuri', 'error' => 'SMTP refuzat']]]);
        $this->get('/admin/system')->assertSee('ultima rulare acum 120 minute')->assertSee('SMTP refuzat');
    }
}
