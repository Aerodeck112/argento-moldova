<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Variant;
use App\Services\CartService;
use App\Services\QuoteService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cart, private readonly QuoteService $quotes) {}

    public function show(Request $request)
    {
        $qty = $this->cart->quantities();
        $quote = $qty ? $this->quotes->quote($request->user(), $qty, 'delivery', null, null) : null;

        return view('shop.cart', ['quote' => $quote, 'qty' => $qty]);
    }

    /** Adaugă una sau mai multe variante: items[variant_id] = cantitate. */
    public function add(Request $request)
    {
        $items = array_filter(array_map('intval', (array) $request->input('items', [])), fn ($q) => $q > 0);
        if ($items === []) {
            return back()->with('error', 'Introduceți cantitatea pentru cel puțin o variantă.');
        }
        $notes = [];
        $added = 0;
        foreach (Variant::query()->with('product')->whereIn('id', array_keys($items))->get() as $v) {
            if (! $v->isSellable() || $v->product?->status !== 'published') {
                $notes[] = "Articolul {$v->sku} nu poate fi comandat momentan.";

                continue;
            }
            if ($n = $this->cart->set($v, $items[$v->id], add: true)) {
                $notes[] = $n;
            }
            $added++;
        }

        return go('/cos/')->with('ok', $added ? 'Coșul a fost actualizat.' : null)->with('notes', $notes);
    }

    public function update(Request $request)
    {
        $notes = [];
        $items = array_map('intval', (array) $request->input('items', []));
        foreach (Variant::query()->whereIn('id', array_keys($items))->get() as $v) {
            if ($n = $this->cart->set($v, max(0, $items[$v->id]))) {
                $notes[] = $n;
            }
        }
        if ($remove = (int) $request->input('remove')) {
            $this->cart->remove($remove);
        }

        return go('/cos/')->with('notes', $notes);
    }
}
