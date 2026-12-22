<?php

namespace Tests\Feature;

use App\Models\OfferRequest;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_dashboard_shows_what_needs_attention_and_recent_orders(): void
    {
        $this->actingAs($this->user('admin'))->get('/admin')->assertOk()
            ->assertSee('Nimic în așteptare')->assertSee('Încă nu există comenzi')->assertSee('Starea sistemului')->assertSee('Nu au rulat niciodată');

    }

    public function test_dashboard_counts_and_accountant_view(): void
    {
        Order::query()->forceCreate(['number' => 'ARG-T-1', 'public_token' => str_repeat('a', 40), 'idempotency_key' => 'test-1', 'district' => 'Chișinău', 'locality_name' => 'Chișinău', 'list_total_minor' => 123400, 'channel' => 'web', 'status' => 'new', 'payment_method' => 'cash', 'delivery_method' => 'pickup',
            'customer_name' => 'Client Probă', 'customer_phone' => '+37360000000', 'goods_total_minor' => 123400, 'total_minor' => 123400, 'placed_at' => now()]);
        OfferRequest::query()->forceCreate(['reference' => 'OF-T-1', 'type' => 'oferta', 'message' => 'Vreau ofertă', 'name' => 'Ion', 'phone' => '+37360000001', 'status' => 'new']);

        $this->actingAs($this->user('accountant'))->get('/admin')->assertOk()
            ->assertSee('De rezolvat acum: 2')->assertSee('Comenzi noi de confirmat')->assertSee('Cereri de ofertă noi')
            ->assertSee('ARG-T-1')->assertSee('Client Probă')->assertSee('1.234,00 MDL')
            ->assertDontSee('Starea sistemului');   // doar pentru administrator
    }
}
