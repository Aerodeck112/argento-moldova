<?php

namespace App\Domain\Pricing;

final class PricedLine
{
    /** @param  list<string>  $explanation */
    public function __construct(
        public readonly int $variantId,
        public readonly string $sku,
        public readonly int $qty,
        public readonly int $listUnitMinor,
        public readonly int $contractUnitMinor,
        public readonly int $finalUnitMinor,
        public readonly int $lineTotalMinor,
        public readonly string $winner,          // list | item_price | item_percent | category | threshold
        public readonly int $contractBp,
        public readonly int $thresholdBp,
        public readonly bool $thresholdEligible,
        public readonly array $explanation,
    ) {}

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
