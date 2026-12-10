<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    protected $guarded = [];

    protected $casts = ['pickup_wholesale' => 'boolean', 'approved_at' => 'datetime'];

    public function outlets()
    {
        return $this->hasMany(Outlet::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function agent()
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function terms()
    {
        return $this->hasMany(CompanyTerms::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    /** Condițiile aprobate, valabile la data dată (cea mai nouă versiune). */
    public function activeTerms(?\DateTimeInterface $on = null): ?CompanyTerms
    {
        $d = ($on ? \Illuminate\Support\Carbon::instance($on) : now('Europe/Chisinau'))->toDateString();

        return $this->terms()->where('status', 'approved')
            ->where(fn ($q) => $q->whereNull('valid_from')->orWhere('valid_from', '<=', $d))
            ->where(fn ($q) => $q->whereNull('valid_to')->orWhere('valid_to', '>=', $d))
            ->orderByDesc('version')->first();
    }

    /** Expunere curentă: sold facturi deschise (1C) + comenzi aprobate încă nefacturate integral. */
    public function exposure(): array
    {
        $invoices = (int) $this->invoices()->whereIn('status', ['open', 'partial'])->sum('balance_minor');
        $orders = (int) $this->orders()->whereIn('status', ['confirmed', 'processing', 'shipped', 'ready_for_pickup'])
            ->where(fn ($q) => $q->whereNull('accounting_status')->orWhereNotIn('accounting_status', ['invoiced_full']))->sum('total_minor');

        $limit = $this->credit_limit_minor === null ? null : (int) $this->credit_limit_minor;

        return ['invoices_minor' => $invoices, 'orders_minor' => $orders, 'synced_at' => $this->invoices()->max('synced_at'),
            'limit_minor' => $limit, 'over_limit_minor' => $limit === null ? 0 : max(0, $invoices + $orders - $limit)];
    }
}
