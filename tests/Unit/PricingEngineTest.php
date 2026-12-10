<?php

namespace Tests\Unit;

use App\Domain\Pricing\PricingContext;
use App\Domain\Pricing\PricingEngine;
use App\Domain\Pricing\PricingLine;
use App\Domain\Support\Money;
use PHPUnit\Framework\TestCase;

class PricingEngineTest extends TestCase
{
    private const TIERS = [
        ['min_minor' => 2000000, 'bp' => 300],
        ['min_minor' => 5000000, 'bp' => 500],
        ['min_minor' => 10000000, 'bp' => 800],
    ];

    private function ctx(array $over = []): PricingContext
    {
        return new PricingContext(...array_merge([
            'companyId' => 1, 'termsVersion' => 1, 'pickupWholesale' => true, 'deliveryMethod' => 'pickup',
            'thresholdTiers' => self::TIERS, 'thresholdInclusive' => true, 'thresholdsActive' => true,
        ], $over));
    }

    private function line(int $unit, int $qty = 1, int $id = 1, array $cats = []): PricingLine
    {
        return new PricingLine($id, "SKU{$id}", $unit, $qty, $cats);
    }

    public function test_retail_plateste_pretul_de_lista(): void
    {
        $r = (new PricingEngine)->price([$this->line(12390, 6)], PricingContext::retail());
        $this->assertSame(74340, $r->goodsTotalMinor);
        $this->assertSame('list', $r->lines[0]->winner);
        $this->assertNull($r->thresholdTier);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('thresholds')]
    public function test_pragurile_la_limita_si_cu_un_ban_sub(int $base, ?int $expectedBp): void
    {
        $r = (new PricingEngine)->price([$this->line($base)], $this->ctx());
        $this->assertSame($expectedBp, $r->thresholdTier['bp'] ?? null);
        $this->assertSame($base - ($expectedBp ? Money::percentOf($base, $expectedBp) : 0), $r->goodsTotalMinor);
        $this->assertSame($base, $r->thresholdBaseMinor, 'Baza pragului este valoarea dinaintea discountului de prag.');
    }

    public static function thresholds(): array
    {
        return [
            '19.999,99 – sub primul prag' => [1999999, null],
            '20.000,00 – exact primul prag' => [2000000, 300],
            '49.999,99 – un ban sub al doilea' => [4999999, 300],
            '50.000,00 – exact al doilea' => [5000000, 500],
            '99.999,99 – un ban sub al treilea' => [9999999, 500],
            '100.000,00 – exact al treilea' => [10000000, 800],
            '250.000,00 – cel mai mare prag atins' => [25000000, 800],
        ];
    }

    public function test_pragul_nu_se_recalculeaza_circular(): void
    {
        // 20.000 − 3% = 19.400, sub prag; pragul rămâne totuși aplicat, fiind stabilit pe valoarea dinaintea discountului.
        $r = (new PricingEngine)->price([$this->line(2000000)], $this->ctx());
        $this->assertSame(1940000, $r->goodsTotalMinor);
        $this->assertSame(300, $r->thresholdTier['bp']);
    }

    public function test_schimbarea_din_ridicare_in_transport_anuleaza_pragul(): void
    {
        $ctx = $this->ctx();
        $pickup = (new PricingEngine)->price([$this->line(5000000)], $ctx);
        $delivery = (new PricingEngine)->price([$this->line(5000000)], $ctx->withDeliveryMethod('delivery'));
        $this->assertSame(4750000, $pickup->goodsTotalMinor);
        $this->assertSame(5000000, $delivery->goodsTotalMinor);
        $this->assertNull($delivery->thresholdTier);
        $this->assertStringContainsString('numai la ridicare', implode(' ', $delivery->notes));
    }

    public function test_procentele_necompletate_lasa_pragul_inactiv(): void
    {
        $tiers = [['min_minor' => 2000000, 'bp' => null], ['min_minor' => 5000000, 'bp' => null]];
        $r = (new PricingEngine)->price([$this->line(6000000)], $this->ctx(['thresholdTiers' => $tiers]));
        $this->assertNull($r->thresholdTier);
        $this->assertSame(6000000, $r->goodsTotalMinor);

        $r = (new PricingEngine)->price([$this->line(6000000)], $this->ctx(['thresholdsActive' => false]));
        $this->assertNull($r->thresholdTier);
    }

    public function test_firma_fara_conditia_de_ridicare_nu_primeste_prag(): void
    {
        $r = (new PricingEngine)->price([$this->line(6000000)], $this->ctx(['pickupWholesale' => false]));
        $this->assertNull($r->thresholdTier);
    }

    public function test_cea_mai_specifica_categorie_castiga(): void
    {
        $ctx = $this->ctx(['categoryDiscounts' => [10 => 500, 11 => 1200], 'pickupWholesale' => false]);
        $r = (new PricingEngine)->price([$this->line(10000, 2, 1, [10 => 0, 11 => 1])], $ctx);
        $this->assertSame(8800, $r->lines[0]->finalUnitMinor);
        $this->assertSame('category', $r->lines[0]->winner);
        $this->assertStringContainsString('#11', implode(' ', $r->lines[0]->explanation));
    }

    public function test_exceptia_pe_articol_bate_categoria_si_nu_intra_in_prag(): void
    {
        $ctx = $this->ctx([
            'categoryDiscounts' => [10 => 1000],
            'itemExceptions' => [1 => ['type' => 'price', 'value' => 7000]],
        ]);
        $r = (new PricingEngine)->price([
            $this->line(10000, 100, 1, [10 => 0]),      // excepție: 7.000 bani × 100 = 7.000 MDL, neeligibil
            $this->line(2500000, 1, 2, [10 => 0]),      // 25.000 − 10% = 22.500 MDL eligibil => pragul 20.000
        ], $ctx);
        $this->assertSame('item_price', $r->lines[0]->winner);
        $this->assertSame(700000, $r->lines[0]->lineTotalMinor);
        $this->assertSame(2250000, $r->thresholdBaseMinor);
        $this->assertSame(300, $r->thresholdTier['bp']);
        $this->assertSame(2250000 - 67500, $r->lines[1]->lineTotalMinor);
    }

    public function test_cumulare_versus_cel_mai_bun_dintre_doua(): void
    {
        $base = ['categoryDiscounts' => [10 => 1000]];
        $lines = [$this->line(3000000, 1, 1, [10 => 0])]; // contractual 27.000 => prag 20.000 (3%)
        $cum = (new PricingEngine)->price($lines, $this->ctx($base));
        $best = (new PricingEngine)->price($lines, $this->ctx($base + ['thresholdStacking' => PricingContext::STACK_BEST_OF]));
        $this->assertSame(2700000 - 81000, $cum->goodsTotalMinor);
        $this->assertSame(2700000, $best->goodsTotalMinor, 'Discountul pe categorie (10%) e mai bun decât pragul (3%).');
    }

    public function test_rotunjirea_se_face_pe_pret_unitar_jumatatea_in_sus(): void
    {
        // 123,90 MDL − 12,5% = 108,4125 => 108,41; 15,49 din 12390: 1548,75 => 1549 bani reducere => 108,41
        $ctx = $this->ctx(['categoryDiscounts' => [10 => 1250], 'pickupWholesale' => false]);
        $r = (new PricingEngine)->price([$this->line(12390, 7, 1, [10 => 0])], $ctx);
        $this->assertSame(10841, $r->lines[0]->finalUnitMinor);
        $this->assertSame(75887, $r->lines[0]->lineTotalMinor);
        $this->assertSame(5, Money::percentOf(33, 1500)); // 4,95 => 5
        $this->assertSame(1, Money::percentOf(10, 500));  // 0,5 => 1
    }
}
