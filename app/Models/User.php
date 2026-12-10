<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLES = [
        'customer' => 'Client B2C',
        'b2b_buyer' => 'Cumpărător B2B (punct de vânzare)',
        'b2b_admin' => 'Administrator companie B2B',
        'agent' => 'Agent de teren',
        'accountant' => 'Contabilitate',
        'admin' => 'Administrator Argento',
    ];

    public const INTERNAL_ROLES = ['agent', 'accountant', 'admin'];

    protected $fillable = ['name', 'email', 'password', 'phone', 'locale'];

    protected $hidden = ['password', 'remember_token', 'app_authentication_secret', 'app_authentication_recovery_codes'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'app_authentication_secret' => 'encrypted',
            'app_authentication_recovery_codes' => 'encrypted:array',
        ];
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function outlets()
    {
        return $this->belongsToMany(Outlet::class);
    }

    public function addresses()
    {
        return $this->hasMany(Address::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isAccountant(): bool
    {
        return $this->role === 'accountant';
    }

    public function isAgent(): bool
    {
        return $this->role === 'agent';
    }

    public function isB2b(): bool
    {
        return in_array($this->role, ['b2b_buyer', 'b2b_admin'], true) && $this->company_id !== null;
    }

    public function isInternal(): bool
    {
        return in_array($this->role, self::INTERNAL_ROLES, true);
    }

    /** Punctele pentru care utilizatorul poate comanda și vedea documente. */
    public function allowedOutletIds(): array
    {
        if (! $this->isB2b()) {
            return [];
        }
        if ($this->role === 'b2b_admin') {
            return Outlet::query()->where('company_id', $this->company_id)->pluck('id')->all();
        }

        return $this->outlets()->where('company_id', $this->company_id)->pluck('outlets.id')->all();
    }

    // --- Filament ---
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && in_array($this->role, ['admin', 'accountant'], true);
    }

    public function getAppAuthenticationSecret(): ?string
    {
        return $this->app_authentication_secret;
    }

    public function saveAppAuthenticationSecret(?string $secret): void
    {
        $this->app_authentication_secret = $secret;
        $this->save();
    }

    public function getAppAuthenticationHolderName(): string
    {
        return $this->email;
    }

    public function getAppAuthenticationRecoveryCodes(): ?array
    {
        return $this->app_authentication_recovery_codes;
    }

    public function saveAppAuthenticationRecoveryCodes(?array $codes): void
    {
        $this->app_authentication_recovery_codes = $codes;
        $this->save();
    }
}
