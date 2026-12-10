<?php

namespace App\Domain\Shipping;

use App\Domain\Support\Money;

/**
 * Singura regulă de calcul a transportului. Magazinul, portalul B2B, comanda de agent,
 * asistentul AI, pagina de livrare și emailurile apelează această clasă.
 * Funcție pură: aceleași reguli + aceeași intrare => același rezultat.
 */
final class ShippingCalculator
{
    public const METHOD_DELIVERY = 'delivery';

    public const METHOD_PICKUP = 'pickup';

    /**
     * @param  int  $goodsAfterDiscountsMinor  valoarea mărfii după reduceri, fără transport
     * @param  string|null  $localityKey  cheie normalizată (ShippingRules::localityKey)
     */
    public function quote(ShippingRules $rules, string $method, int $goodsAfterDiscountsMinor, ?string $localityKey): ShippingQuote
    {
        $base = max(0, $goodsAfterDiscountsMinor);

        if ($method === self::METHOD_PICKUP) {
            return new ShippingQuote(
                ShippingQuote::PRICED, $rules->pickupFeeMinor, $method, null, null, false, $base, $rules->version,
                ['Ridicare din depozit: '.Money::format($rules->pickupFeeMinor).'.'],
            );
        }

        if ($method !== self::METHOD_DELIVERY) {
            throw new \InvalidArgumentException("Metodă de livrare necunoscută: {$method}");
        }

        $zoneCode = $localityKey !== null ? ($rules->localityZone[$localityKey] ?? null) : null;
        $zone = $zoneCode !== null ? ($rules->zones[$zoneCode] ?? null) : null;

        if ($zone === null) {
            return new ShippingQuote(
                ShippingQuote::QUOTE_REQUIRED, null, $method, null, null, false, $base, $rules->version,
                ['Localitatea nu este într-o zonă cu tarif fix. Transportul se ofertează separat și trebuie acceptat înainte de confirmarea fermă.'],
            );
        }

        $reached = $rules->thresholdInclusive ? $base >= $rules->freeThresholdMinor : $base > $rules->freeThresholdMinor;
        $free = $reached && ($zone['free_eligible'] ?? true);
        $cmp = $rules->thresholdInclusive ? 'cel puțin' : 'peste';

        $explanation = ["Zona „{$zone['name']}”: tarif ".Money::format($zone['fee_minor']).'.'];
        $explanation[] = $free
            ? 'Marfă de '.Money::format($base)." ({$cmp} ".Money::format($rules->freeThresholdMinor).'): transport gratuit.'
            : 'Marfă de '.Money::format($base).": gratuitatea se aplică la comenzi de {$cmp} ".Money::format($rules->freeThresholdMinor).'.';

        return new ShippingQuote(
            ShippingQuote::PRICED, $free ? 0 : $zone['fee_minor'], $method, $zoneCode, $zone['name'], $free, $base, $rules->version, $explanation,
        );
    }
}
