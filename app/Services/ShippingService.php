<?php

namespace App\Services;

use App\Domain\Shipping\ShippingCalculator;
use App\Domain\Shipping\ShippingQuote;
use App\Domain\Shipping\ShippingRules;
use App\Models\Locality;
use App\Models\Setting;
use App\Models\ShippingRuleVersion;
use App\Models\ShippingZone;

/**
 * Punctul unic prin care aplicația obține costul de transport.
 * Regulile curente = ultima versiune publicată; orice modificare de zone/tarife publică o versiune nouă.
 */
class ShippingService
{
    private ?ShippingRules $rules = null;

    public function __construct(private readonly ShippingCalculator $calculator) {}

    public function rules(): ShippingRules
    {
        if ($this->rules === null || app()->runningUnitTests()) {
            $v = ShippingRuleVersion::query()->orderByDesc('version')->first() ?? $this->publish('Versiune inițială');
            $this->rules = ShippingRules::fromArray($v->rules);
        }

        return $this->rules;
    }

    public function rulesVersion(int $version): ?ShippingRules
    {
        $v = ShippingRuleVersion::query()->where('version', $version)->first();

        return $v ? ShippingRules::fromArray($v->rules) : null;
    }

    /** Construiește regulile din configurarea administrabilă și publică o versiune nouă dacă s-a schimbat ceva. */
    public function publish(?string $note = null): ShippingRuleVersion
    {
        $zones = [];
        foreach (ShippingZone::query()->where('is_active', true)->get() as $z) {
            $zones[$z->code] = ['name' => $z->name, 'fee_minor' => (int) $z->fee_minor, 'free_eligible' => (bool) $z->free_eligible];
        }
        $map = [];
        foreach (Locality::query()->whereNotNull('shipping_zone_id')->with('zone')->get() as $l) {
            if ($l->zone && $l->zone->is_active) {
                $map[$l->key] = $l->zone->code;
            }
        }
        ksort($zones);
        ksort($map);
        $cfg = Setting::get('shipping', []);
        $last = ShippingRuleVersion::query()->orderByDesc('version')->first();
        $rules = [
            'zones' => $zones,
            'locality_zone' => $map,
            'free_threshold_minor' => (int) ($cfg['free_threshold_minor'] ?? 3000000),
            'threshold_inclusive' => (bool) ($cfg['threshold_inclusive'] ?? false),
            'pickup_fee_minor' => (int) ($cfg['pickup_fee_minor'] ?? 0),
            'base' => 'goods_after_discounts',
        ];
        if ($last && array_diff_key($last->rules, ['version' => 1]) == $rules) {
            return $last;
        }
        $version = ($last->version ?? 0) + 1;
        $this->rules = null;

        return ShippingRuleVersion::query()->create([
            'version' => $version, 'rules' => ['version' => $version] + $rules, 'created_by' => auth()->id(), 'note' => $note,
        ]);
    }

    public function quote(string $method, int $goodsAfterDiscountsMinor, ?string $district, ?string $locality): ShippingQuote
    {
        $key = ($locality !== null && trim($locality) !== '') ? ShippingRules::localityKey($locality, $district) : null;

        return $this->calculator->quote($this->rules(), $method, $goodsAfterDiscountsMinor, $key);
    }
}
