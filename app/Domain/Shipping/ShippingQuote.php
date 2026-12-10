<?php

namespace App\Domain\Shipping;

final class ShippingQuote
{
    public const PRICED = 'priced';

    public const QUOTE_REQUIRED = 'quote_required';

    /** @param  list<string>  $explanation */
    public function __construct(
        public readonly string $status,
        public readonly ?int $feeMinor,
        public readonly string $method,
        public readonly ?string $zoneCode,
        public readonly ?string $zoneName,
        public readonly bool $freeApplied,
        public readonly int $baseMinor,
        public readonly int $ruleVersion,
        public readonly array $explanation,
    ) {}

    public function isPriced(): bool
    {
        return $this->status === self::PRICED;
    }

    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'fee_minor' => $this->feeMinor,
            'method' => $this->method,
            'zone_code' => $this->zoneCode,
            'zone_name' => $this->zoneName,
            'free_applied' => $this->freeApplied,
            'base_minor' => $this->baseMinor,
            'rule_version' => $this->ruleVersion,
            'explanation' => $this->explanation,
        ];
    }
}
