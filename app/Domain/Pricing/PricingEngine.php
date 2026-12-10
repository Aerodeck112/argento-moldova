<?php

namespace App\Domain\Pricing;

use App\Domain\Support\Money;

/**
 * Motor de preț determinist, în doi pași, fără recalculare circulară:
 *   1. preț contractual pe linie (excepție pe articol > discount pe cea mai specifică categorie > preț de listă);
 *   2. prag angro pentru ridicare din depozit, stabilit O SINGURĂ DATĂ pe valoarea eligibilă
 *      dinaintea discountului de prag; se aplică cel mai mare prag atins.
 * Rotunjire: prețul unitar net se rotunjește la ban (jumătatea în sus), linia = preț unitar × cantitate.
 */
final class PricingEngine
{
    /** @param  list<PricingLine>  $lines */
    public function price(array $lines, PricingContext $ctx): PricingResult
    {
        $stage = [];
        $listTotal = 0;
        $contractTotal = 0;
        $thresholdBase = 0;

        foreach ($lines as $line) {
            [$unit, $winner, $bp, $why, $eligible] = $this->contractPrice($line, $ctx);
            $stage[] = [$line, $unit, $winner, $bp, $why, $eligible];
            $listTotal += $line->listUnitMinor * $line->qty;
            $contractTotal += $unit * $line->qty;
            if ($eligible) {
                $thresholdBase += $unit * $line->qty;
            }
        }

        $notes = [];
        $tier = $this->resolveTier($ctx, $thresholdBase, $notes);

        $priced = [];
        $goods = 0;
        foreach ($stage as [$line, $unit, $winner, $bp, $why, $eligible]) {
            $final = $unit;
            $thBp = 0;
            if ($tier !== null && $eligible) {
                if ($ctx->thresholdStacking === PricingContext::STACK_CUMULATIVE) {
                    $final = $unit - Money::percentOf($unit, $tier['bp']);
                    $thBp = $tier['bp'];
                    $why[] = 'Prag angro '.Money::format($tier['min_minor']).': −'.Money::percentLabel($tier['bp']).' peste prețul contractual.';
                    $winner = $winner === 'list' ? 'threshold' : $winner.'+threshold';
                } else {
                    $viaThreshold = $line->listUnitMinor - Money::percentOf($line->listUnitMinor, $tier['bp']);
                    if ($viaThreshold < $unit) {
                        $final = $viaThreshold;
                        $thBp = $tier['bp'];
                        $winner = 'threshold';
                        $why[] = 'Prag angro '.Money::format($tier['min_minor']).': −'.Money::percentLabel($tier['bp']).' din prețul de listă, mai avantajos decât condiția contractuală.';
                    } else {
                        $why[] = 'Pragul angro ('.Money::percentLabel($tier['bp']).') nu depășește condiția contractuală; rămâne prețul contractual.';
                    }
                }
            }
            $total = $final * $line->qty;
            $why[] = 'Rotunjire: preț unitar la ban, jumătatea în sus; linie = '.Money::format($final, false).' × '.$line->qty.' = '.Money::format($total).'.';
            $goods += $total;
            $priced[] = new PricedLine($line->variantId, $line->sku, $line->qty, $line->listUnitMinor, $unit, $final, $total, $winner, $bp, $thBp, $eligible, $why);
        }

        return new PricingResult($priced, $listTotal, $contractTotal, $thresholdBase, $tier, $goods, $notes);
    }

    /** @return array{0: int, 1: string, 2: int, 3: list<string>, 4: bool} */
    private function contractPrice(PricingLine $line, PricingContext $ctx): array
    {
        $list = $line->listUnitMinor;
        $why = ['Preț de listă: '.Money::format($list).'.'];

        $ex = $ctx->itemExceptions[$line->variantId] ?? null;
        if ($ex !== null) {
            $eligible = (bool) ($ex['threshold_eligible'] ?? false);
            if ($ex['type'] === 'price') {
                $why[] = 'Excepție pe articol: preț negociat '.Money::format($ex['value']).' (prioritate față de discountul pe categorie).';

                return [(int) $ex['value'], 'item_price', 0, $why, $eligible];
            }
            $unit = $list - Money::percentOf($list, (int) $ex['value']);
            $why[] = 'Excepție pe articol: −'.Money::percentLabel((int) $ex['value']).' (prioritate față de discountul pe categorie).';

            return [$unit, 'item_percent', (int) $ex['value'], $why, $eligible];
        }

        // Câștigă cea mai specifică (adâncă) categorie cu discount; la egalitate de adâncime, procentul mai mare.
        $best = null;
        foreach ($line->categoryDepth as $catId => $depth) {
            if (! isset($ctx->categoryDiscounts[$catId])) {
                continue;
            }
            $bp = $ctx->categoryDiscounts[$catId];
            if ($best === null || $depth > $best[1] || ($depth === $best[1] && $bp > $best[2])) {
                $best = [$catId, $depth, $bp];
            }
        }
        if ($best !== null && $best[2] > 0) {
            $unit = $list - Money::percentOf($list, $best[2]);
            $why[] = 'Discount pe categorie (#'.$best[0].', cea mai specifică): −'.Money::percentLabel($best[2]).'.';

            return [$unit, 'category', $best[2], $why, true];
        }

        return [$list, 'list', 0, $why, true];
    }

    /** @return array{min_minor: int, bp: int}|null */
    private function resolveTier(PricingContext $ctx, int $base, array &$notes): ?array
    {
        if (! $ctx->pickupWholesale || $ctx->thresholdTiers === []) {
            return null;
        }
        if (! $ctx->thresholdsActive) {
            $notes[] = 'Pragurile angro nu sunt activate (procente sau decizie comercială lipsă).';

            return null;
        }
        if ($ctx->deliveryMethod !== 'pickup') {
            $notes[] = 'Pragurile angro se aplică numai la ridicare din depozit; comanda are livrare cu transport.';

            return null;
        }
        $hit = null;
        foreach ($ctx->thresholdTiers as $t) {
            $reached = $ctx->thresholdInclusive ? $base >= $t['min_minor'] : $base > $t['min_minor'];
            if ($reached && $t['bp'] !== null && ($hit === null || $t['min_minor'] > $hit['min_minor'])) {
                $hit = ['min_minor' => (int) $t['min_minor'], 'bp' => (int) $t['bp']];
            }
        }
        $notes[] = $hit
            ? 'Valoare eligibilă '.Money::format($base).': prag atins '.Money::format($hit['min_minor']).' (−'.Money::percentLabel($hit['bp']).').'
            : 'Valoare eligibilă '.Money::format($base).': niciun prag angro atins.';

        return $hit;
    }
}
