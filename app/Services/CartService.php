<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Variant;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

class CartService
{
    public const COOKIE = 'argento_cart';

    private ?Cart $cart = null;

    public function current(bool $create = false): ?Cart
    {
        if ($this->cart) {
            return $this->cart;
        }
        $token = request()->cookie(self::COOKIE);
        $cart = is_string($token) && strlen($token) === 40 ? Cart::query()->where('token', $token)->first() : null;
        if (! $cart && $create) {
            $cart = Cart::query()->create(['token' => Str::random(40), 'user_id' => auth()->id()]);
            Cookie::queue(self::COOKIE, $cart->token, 60 * 24 * 30, null, null, null, true, false, 'lax');
        }

        return $this->cart = $cart;
    }

    /** @return array<int, int> variant_id => qty */
    public function quantities(): array
    {
        $cart = $this->current();

        return $cart ? $cart->items()->pluck('qty', 'variant_id')->map(fn ($q) => (int) $q)->all() : [];
    }

    public function count(): int
    {
        return count($this->quantities());
    }

    /** Adaugă sau setează; cantitatea este adusă la minim și la multiplul de pas. Returnează mesaj dacă a fost ajustată. */
    public function set(Variant $variant, int $qty, bool $add = false): ?string
    {
        $cart = $this->current(true);
        $item = $cart->items()->firstOrNew(['variant_id' => $variant->id]);
        $wanted = max(0, $add ? (int) $item->qty + $qty : $qty);
        if ($wanted === 0) {
            $item->exists && $item->delete();

            return null;
        }
        $adj = max($wanted, $variant->min_qty);
        if ($variant->qty_step > 1 && $adj % $variant->qty_step !== 0) {
            $adj = (int) (ceil($adj / $variant->qty_step) * $variant->qty_step);
        }
        $item->qty = min($adj, 1000000);
        $item->save();

        return $adj !== $wanted ? "Cantitatea pentru {$variant->sku} a fost ajustată la {$adj} {$variant->unit} (minim {$variant->min_qty}".($variant->qty_step > 1 ? ", multiplu de {$variant->qty_step}" : '').').' : null;
    }

    public function remove(int $variantId): void
    {
        $this->current()?->items()->where('variant_id', $variantId)->delete();
    }

    public function clear(): void
    {
        $this->current()?->items()->delete();
    }
}
