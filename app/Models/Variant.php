<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Variant extends Model
{
    protected $guarded = [];

    protected $casts = ['attributes' => 'array', 'is_active' => 'boolean', 'price_synced_at' => 'datetime', 'stock_synced_at' => 'datetime'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function image()
    {
        return $this->belongsTo(Media::class, 'image_media_id');
    }

    public function stockLevels()
    {
        return $this->hasMany(StockLevel::class);
    }

    public function isSellable(): bool
    {
        return $this->is_active && $this->price_minor !== null && $this->price_minor > 0 && $this->stock_status !== 'out_of_stock';
    }

    /** Cantitate validă: minim + multiplu de pas. Returnează mesajul de eroare sau null. */
    public function qtyError(int $qty): ?string
    {
        if ($qty < $this->min_qty) {
            return "Cantitatea minimă pentru {$this->sku} este {$this->min_qty} {$this->unit}.";
        }
        if ($this->qty_step > 1 && $qty % $this->qty_step !== 0) {
            return "{$this->sku} se comandă în multipli de {$this->qty_step} {$this->unit}.";
        }

        return null;
    }
}
