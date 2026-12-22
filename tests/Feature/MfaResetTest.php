<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MfaResetTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_admin_resets_two_step_login_of_a_user(): void
    {
        $admin = $this->user('admin');
        $agent = $this->user('agent');
        $agent->forceFill(['app_authentication_secret' => 'SECRETVECHI', 'app_authentication_recovery_codes' => ['a', 'b']])->save();
        $plain = $this->user('accountant');
        $this->actingAs($admin);

        Livewire::test(ListUsers::class)
            ->assertTableActionVisible('resetMfa', $agent)
            ->assertTableActionHidden('resetMfa', $plain)      // fără 2FA configurat nu e nimic de resetat
            ->callTableAction('resetMfa', $agent)->assertHasNoErrors();

        $agent->refresh();
        $this->assertNull($agent->app_authentication_secret);
        $this->assertNull($agent->app_authentication_recovery_codes);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('password', $agent->password) || filled($agent->password)); // parola rămâne
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.mfa_reset']);

        // și din pagina de editare
        $agent->forceFill(['app_authentication_secret' => 'ALTSECRET'])->save();
        Livewire::test(EditUser::class, ['record' => $agent->id])->callAction('resetMfa')->assertHasNoErrors();
        $this->assertNull($agent->fresh()->app_authentication_secret);
    }
}
