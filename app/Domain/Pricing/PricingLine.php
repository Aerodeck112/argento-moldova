<?php

namespace App\Domain\Pricing;

final class PricingLine
{
    /** @param  list<int>  $categoryPath  ID-urile categoriilor produsului, de la rădăcină spre cea mai specifică; mai multe ramuri sunt concatenate cu adâncimea în $categoryDepth */
    public function __construct(
        public readonly int $variantId,
        public readonly string $sku,
        public readonly int $listUnitMinor,
        public readonly int $qty,
        /** @var array<int, int> category_id => adâncime (0 = rădăcină) */
        public readonly array $categoryDepth = [],
    ) {
        if ($qty < 1) {
            throw new \InvalidArgumentException('Cantitatea trebuie să fie cel puțin 1.');
        }
    }
}
