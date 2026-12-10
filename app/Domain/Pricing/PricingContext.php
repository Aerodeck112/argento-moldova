<?php

namespace App\Domain\Pricing;

/**
 * Tot ce are nevoie motorul de preț, deja încărcat și autorizat pe server.
 * Pentru retail (B2C) se folosește PricingContext::retail().
 */
final class PricingContext
{
    public const STACK_CUMULATIVE = 'cumulative';   // pragul se aplică peste prețul contractual

    public const STACK_BEST_OF = 'best_of';         // pe linie câștigă reducerea mai mare

    /**
     * @param  array<int, int>  $categoryDiscounts  category_id => sutimi de procent (1250 = 12,5%)
     * @param  array<int, array{type: string, value: int, threshold_eligible?: bool}>  $itemExceptions  variant_id => ['type' => 'price'|'percent', 'value' => bani|bp]
     * @param  list<array{min_minor: int, bp: int|null}>  $thresholdTiers  praguri angro ridicare din depozit
     */
    public function __construct(
        public readonly ?int $companyId = null,
        public readonly ?int $termsVersion = null,
        public readonly array $categoryDiscounts = [],
        public readonly array $itemExceptions = [],
        public readonly bool $pickupWholesale = false,
        public readonly string $deliveryMethod = 'delivery',
        public readonly array $thresholdTiers = [],
        public readonly bool $thresholdInclusive = true,
        public readonly string $thresholdStacking = self::STACK_CUMULATIVE,
        public readonly bool $thresholdsActive = false,
    ) {}

    public static function retail(string $deliveryMethod = 'delivery'): self
    {
        return new self(deliveryMethod: $deliveryMethod);
    }

    public function withDeliveryMethod(string $method): self
    {
        return new self($this->companyId, $this->termsVersion, $this->categoryDiscounts, $this->itemExceptions,
            $this->pickupWholesale, $method, $this->thresholdTiers, $this->thresholdInclusive,
            $this->thresholdStacking, $this->thresholdsActive);
    }
}
