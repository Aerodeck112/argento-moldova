<?php

namespace App\Domain\Pricing;

final class PricingResult
{
    /**
     * @param  list<PricedLine>  $lines
     * @param  array{min_minor: int, bp: int}|null  $thresholdTier
     * @param  list<string>  $notes
     */
    public function __construct(
        public readonly array $lines,
        public readonly int $listTotalMinor,
        public readonly int $contractTotalMinor,
        public readonly int $thresholdBaseMinor,
        public readonly ?array $thresholdTier,
        public readonly int $goodsTotalMinor,
        public readonly array $notes,
    ) {}

    public function discountTotalMinor(): int
    {
        return $this->listTotalMinor - $this->goodsTotalMinor;
    }

    public function toArray(): array
    {
        return [
            'lines' => array_map(fn (PricedLine $l) => $l->toArray(), $this->lines),
            'list_total_minor' => $this->listTotalMinor,
            'contract_total_minor' => $this->contractTotalMinor,
            'threshold_base_minor' => $this->thresholdBaseMinor,
            'threshold_tier' => $this->thresholdTier,
            'goods_total_minor' => $this->goodsTotalMinor,
            'notes' => $this->notes,
        ];
    }
}
