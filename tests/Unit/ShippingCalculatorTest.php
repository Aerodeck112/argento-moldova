<?php

namespace Tests\Unit;

use App\Domain\Shipping\ShippingCalculator;
use App\Domain\Shipping\ShippingRules;
use PHPUnit\Framework\TestCase;

class ShippingCalculatorTest extends TestCase
{
    private function rules(bool $inclusive = false, int $pickup = 0): ShippingRules
    {
        return new ShippingRules(
            version: 7,
            zones: [
                'chisinau' => ['name' => 'Municipiul Chișinău', 'fee_minor' => 10000, 'free_eligible' => true],
                'adiacent' => ['name' => 'Zona adiacentă', 'fee_minor' => 25000, 'free_eligible' => true],
            ],
            localityZone: [
                ShippingRules::localityKey('Chișinău', 'Chișinău') => 'chisinau',
                ShippingRules::localityKey('Ialoveni', 'Ialoveni') => 'adiacent',
            ],
            freeThresholdMinor: 3000000,
            thresholdInclusive: $inclusive,
            pickupFeeMinor: $pickup,
        );
    }

    private function q(int $goods, ?string $loc, ?string $district, string $method = 'delivery', ?ShippingRules $r = null)
    {
        return (new ShippingCalculator)->quote($r ?? $this->rules(), $method, $goods, $loc ? ShippingRules::localityKey($loc, $district) : null);
    }

    public function test_chisinau_costa_100_mdl(): void
    {
        $q = $this->q(50000, 'Chișinău', 'Chișinău');
        $this->assertSame(10000, $q->feeMinor);
        $this->assertSame('chisinau', $q->zoneCode);
        $this->assertSame(7, $q->ruleVersion);
    }

    public function test_zona_adiacenta_costa_250_mdl(): void
    {
        $this->assertSame(25000, $this->q(50000, 'Ialoveni', 'Ialoveni')->feeMinor);
    }

    public function test_la_exact_30000_se_aplica_tariful_zonei(): void
    {
        $this->assertSame(10000, $this->q(3000000, 'Chișinău', 'Chișinău')->feeMinor);
        $this->assertSame(25000, $this->q(3000000, 'Ialoveni', 'Ialoveni')->feeMinor);
        $this->assertFalse($this->q(3000000, 'Chișinău', 'Chișinău')->freeApplied);
    }

    public function test_la_30000_01_transportul_este_gratuit_in_zonele_deservite(): void
    {
        $this->assertSame(0, $this->q(3000001, 'Chișinău', 'Chișinău')->feeMinor);
        $this->assertSame(0, $this->q(3000001, 'Ialoveni', 'Ialoveni')->feeMinor);
        $this->assertTrue($this->q(3000001, 'Ialoveni', 'Ialoveni')->freeApplied);
    }

    public function test_un_ban_sub_prag_plateste(): void
    {
        $this->assertSame(10000, $this->q(2999999, 'Chișinău', 'Chișinău')->feeMinor);
    }

    public function test_alte_localitati_cer_oferta_chiar_si_peste_prag(): void
    {
        foreach ([50000, 9000000] as $goods) {
            $q = $this->q($goods, 'Cahul', 'Cahul');
            $this->assertSame('quote_required', $q->status);
            $this->assertNull($q->feeMinor);
        }
        $this->assertSame('quote_required', $this->q(50000, null, null)->status);
    }

    public function test_ridicare_din_depozit_foloseste_tariful_configurat(): void
    {
        $this->assertSame(0, $this->q(50000, null, null, 'pickup')->feeMinor);
        $this->assertSame(1500, $this->q(50000, null, null, 'pickup', $this->rules(pickup: 1500))->feeMinor);
    }

    public function test_pragul_poate_fi_configurat_inclusiv(): void
    {
        $this->assertSame(0, $this->q(3000000, 'Chișinău', 'Chișinău', 'delivery', $this->rules(inclusive: true))->feeMinor);
    }

    public function test_cheia_localitatii_ignora_diacritice_si_majuscule(): void
    {
        $this->assertSame(ShippingRules::localityKey('CHISINAU', 'chisinau'), ShippingRules::localityKey('Chișinău', 'Chișinău'));
        $this->assertSame(10000, $this->q(1000, 'chisinau', 'CHISINAU')->feeMinor);
    }

    public function test_metoda_necunoscuta_este_respinsa(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->q(1000, 'Chișinău', 'Chișinău', 'drona');
    }
}
