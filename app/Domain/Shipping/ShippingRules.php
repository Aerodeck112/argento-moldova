<?php

namespace App\Domain\Shipping;

/**
 * O versiune imuabilă a regulilor de transport. Versiunea se salvează pe comandă.
 */
final class ShippingRules
{
    /**
     * @param  array<string, array{name: string, fee_minor: int, free_eligible: bool}>  $zones  cheie = cod zonă
     * @param  array<string, string>  $localityZone  cheie = cheie localitate normalizată, valoare = cod zonă
     */
    public function __construct(
        public readonly int $version,
        public readonly array $zones,
        public readonly array $localityZone,
        public readonly int $freeThresholdMinor,
        public readonly bool $thresholdInclusive,
        public readonly int $pickupFeeMinor,
        public readonly string $base = 'goods_after_discounts',
    ) {}

    public static function fromArray(array $a): self
    {
        return new self(
            (int) $a['version'],
            $a['zones'] ?? [],
            $a['locality_zone'] ?? [],
            (int) ($a['free_threshold_minor'] ?? 3000000),
            (bool) ($a['threshold_inclusive'] ?? false),
            (int) ($a['pickup_fee_minor'] ?? 0),
            (string) ($a['base'] ?? 'goods_after_discounts'),
        );
    }

    public function toArray(): array
    {
        return [
            'version' => $this->version,
            'zones' => $this->zones,
            'locality_zone' => $this->localityZone,
            'free_threshold_minor' => $this->freeThresholdMinor,
            'threshold_inclusive' => $this->thresholdInclusive,
            'pickup_fee_minor' => $this->pickupFeeMinor,
            'base' => $this->base,
        ];
    }

    public static function localityKey(string $locality, ?string $district = null): string
    {
        $norm = static function (string $s): string {
            $s = mb_strtolower(trim($s));
            $s = strtr($s, ['ă' => 'a', 'â' => 'a', 'î' => 'i', 'ș' => 's', 'ş' => 's', 'ț' => 't', 'ţ' => 't']);

            return preg_replace('/[^a-z0-9]+/', '-', $s) ?? $s;
        };

        return trim($norm((string) $district), '-').'|'.trim($norm($locality), '-');
    }
}
