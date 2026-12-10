<?php

namespace App\Services;

use App\Domain\Pricing\PricingContext;
use App\Domain\Pricing\PricingEngine;
use App\Domain\Pricing\PricingLine;
use App\Domain\Pricing\PricingResult;
use App\Models\Company;
use App\Models\Setting;
use App\Models\User;
use App\Models\Variant;
use Illuminate\Support\Facades\DB;

/**
 * Construiește contextul de preț PE SERVER din utilizatorul autentificat și condițiile aprobate ale firmei sale.
 * Nimic din ce trimite clientul (browser, agent, AI) nu poate schimba contextul.
 */
class PricingService
{
    public function __construct(private readonly PricingEngine $engine) {}

    public function contextFor(?User $user, string $deliveryMethod, ?Company $company = null): PricingContext
    {
        $company ??= ($user && $user->isB2b()) ? $user->company : null;
        if ($company === null || $company->status !== 'approved') {
            return PricingContext::retail($deliveryMethod);
        }
        $terms = $company->activeTerms();
        $th = Setting::get('wholesale_thresholds', []);

        return new PricingContext(
            companyId: $company->id,
            termsVersion: $terms?->version,
            categoryDiscounts: $terms ? $terms->discounts()->pluck('percent_bp', 'category_id')->map(fn ($v) => (int) $v)->all() : [],
            itemExceptions: $terms ? $terms->itemExceptions->mapWithKeys(fn ($i) => [$i->variant_id => ['type' => $i->type, 'value' => (int) $i->value, 'threshold_eligible' => (bool) $i->threshold_eligible]])->all() : [],
            pickupWholesale: (bool) $company->pickup_wholesale,
            deliveryMethod: $deliveryMethod,
            thresholdTiers: array_map(fn ($t) => ['min_minor' => (int) $t['min_minor'], 'bp' => isset($t['bp']) && $t['bp'] !== '' && $t['bp'] !== null ? (int) $t['bp'] : null], $th['tiers'] ?? []),
            thresholdInclusive: (bool) ($th['inclusive'] ?? true),
            thresholdStacking: (string) ($th['stacking'] ?? PricingContext::STACK_CUMULATIVE),
            thresholdsActive: (bool) ($th['active'] ?? false),
        );
    }

    /**
     * @param  array<int, int>  $qtyByVariant  variant_id => cantitate
     * @return array{result: PricingResult, variants: \Illuminate\Support\Collection<int, Variant>}
     */
    public function price(array $qtyByVariant, PricingContext $ctx): array
    {
        $variants = Variant::query()->with('product')->whereIn('id', array_keys($qtyByVariant))->get()->keyBy('id');
        $catDepth = $this->categoryDepths($variants->pluck('product_id')->unique()->all());
        $lines = [];
        foreach ($qtyByVariant as $vid => $qty) {
            $v = $variants[$vid] ?? null;
            if (! $v || $v->price_minor === null) {
                continue;
            }
            $lines[] = new PricingLine($v->id, (string) $v->sku, (int) $v->price_minor, (int) $qty, $catDepth[$v->product_id] ?? []);
        }

        return ['result' => $this->engine->price($lines, $ctx), 'variants' => $variants];
    }

    /** Prețul unitar contractual pentru afișare în catalog (fără prag, care depinde de coș). */
    public function unitPrices(iterable $variants, PricingContext $ctx): array
    {
        $qty = [];
        foreach ($variants as $v) {
            $qty[$v->id] = 1;
        }
        $out = [];
        foreach ($this->price($qty, $ctx)['result']->lines as $l) {
            $out[$l->variantId] = $l->contractUnitMinor;
        }

        return $out;
    }

    /** product_id => [category_id => adâncime], incluzând strămoșii (discountul pe categoria părinte acoperă subcategoriile). */
    private function categoryDepths(array $productIds): array
    {
        if ($productIds === []) {
            return [];
        }
        $cats = DB::table('categories')->get(['id', 'parent_id', 'depth'])->keyBy('id');
        $out = [];
        foreach (DB::table('category_product')->whereIn('product_id', $productIds)->get() as $row) {
            $c = $cats[$row->category_id] ?? null;
            while ($c) {
                $out[$row->product_id][$c->id] = (int) $c->depth;
                $c = $c->parent_id ? ($cats[$c->parent_id] ?? null) : null;
            }
        }

        return $out;
    }
}
