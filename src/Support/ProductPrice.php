<?php

namespace Wsmallnews\Product\Support;

use Money\Money;

/**
 * A product-facing price in one currency: the amount to charge plus the strike-through amount.
 *
 * Product semantics ("a price and a strike-through price") live here, not in support: support
 * quotes one named field at a time and knows nothing about how the fields relate.
 */
final class ProductPrice
{
    public function __construct(
        public readonly Money $price,
        public readonly ?Money $originalPrice = null,
        public readonly string $rate = '1',
        public readonly bool $converted = false,
        public readonly bool $specific = false,
    ) {}

    /** Currency of the quoted amounts. */
    public function currency(): string
    {
        return $this->price->getCurrency()->getCode();
    }

    /** Snapshot for an order line: amounts in minor units plus the rate that produced them. */
    public function toArray(): array
    {
        return [
            'price' => (int) $this->price->getAmount(),
            'currency' => $this->currency(),
            'original_price' => $this->originalPrice === null ? null : (int) $this->originalPrice->getAmount(),
            'rate' => $this->rate,
            'converted' => $this->converted,
            'specific' => $this->specific,
        ];
    }
}
