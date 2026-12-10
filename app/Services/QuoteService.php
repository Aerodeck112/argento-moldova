<?php

namespace App\Services;

use App\Domain\Pricing\PricingResult;
use App\Domain\Shipping\ShippingQuote;
use App\Models\Company;
use App\Models\User;

/**
 * Oferta completă (preț pe linii + transport + total) pentru orice canal:
 * coș, checkout, portal B2B, comandă de agent, asistent AI, emailuri.
 */
class QuoteService
{
    public function __construct(private readonly PricingService $pricing, private readonly ShippingService $shipping) {}

    /**
     * @param  array<int, int>  $qtyByVariant
     * @return array{pricing: PricingResult, shipping: ShippingQuote, total_minor: ?int, variants: \Illuminate\Support\Collection, errors: list<string>, context: \App\Domain\Pricing\PricingContext}
     */
    public function quote(?User $user, array $qtyByVariant, string $deliveryMethod, ?string $district, ?string $locality, ?Company $company = null): array
    {
        $ctx = $this->pricing->contextFor($user, $deliveryMethod, $company);
        ['result' => $result, 'variants' => $variants] = $this->pricing->price($qtyByVariant, $ctx);

        $errors = [];
        foreach ($qtyByVariant as $vid => $qty) {
            $v = $variants[$vid] ?? null;
            if (! $v || ! $v->product || $v->product->status !== 'published') {
                $errors[] = 'Un articol din coș nu mai este disponibil.';

                continue;
            }
            if (! $v->isSellable()) {
                $errors[] = "Articolul {$v->sku} nu poate fi comandat momentan.";

                continue;
            }
            if ($e = $v->qtyError((int) $qty)) {
                $errors[] = $e;
            }
        }

        $ship = $this->shipping->quote($deliveryMethod, $result->goodsTotalMinor, $district, $locality);

        return [
            'pricing' => $result,
            'shipping' => $ship,
            'total_minor' => $ship->isPriced() ? $result->goodsTotalMinor + (int) $ship->feeMinor : null,
            'variants' => $variants,
            'errors' => array_values(array_unique($errors)),
            'context' => $ctx,
        ];
    }
}
