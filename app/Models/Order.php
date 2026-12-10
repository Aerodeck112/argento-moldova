<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $guarded = [];

    protected $casts = ['shipping_breakdown' => 'array', 'pricing_snapshot' => 'array', 'placed_at' => 'datetime'];

    public const STATUS_LABELS = [
        'new' => 'Primită', 'awaiting_quote' => 'Așteaptă oferta de transport', 'awaiting_approval' => 'Așteaptă aprobare',
        'confirmed' => 'Confirmată', 'processing' => 'În pregătire', 'shipped' => 'Expediată',
        'ready_for_pickup' => 'Gata de ridicare', 'completed' => 'Finalizată', 'cancelled' => 'Anulată', 'rejected' => 'Refuzată',
    ];

    public const ACCOUNTING_LABELS = [
        'approved' => 'Aprobată', 'to_pick' => 'De preluat', 'sent' => 'Trimisă', 'confirmed_1c' => 'Confirmată de 1C',
        'mapping_error' => 'Eroare de mapare', 'invoiced_partial' => 'Facturată parțial', 'invoiced_full' => 'Facturată integral',
    ];

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function events()
    {
        return $this->hasMany(OrderEvent::class)->orderBy('id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function trackUrl(): string
    {
        return url('/comanda/'.$this->public_token);
    }

    public function logEvent(string $type, ?string $from, ?string $to, ?string $message = null, bool $public = false): void
    {
        $this->events()->create(['type' => $type, 'from' => $from, 'to' => $to, 'message' => $message, 'is_public' => $public, 'user_id' => auth()->id()]);
    }
}
