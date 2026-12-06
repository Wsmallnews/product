<?php

namespace Wsmallnews\Product\Support;

use Money\Money;
use Wsmallnews\Product\Models\ExtraItem;
use Wsmallnews\Product\Models\Product;
use Wsmallnews\Product\Models\Variant;
use Wsmallnews\Support\Features\Money\CurrencyResolver;
use Wsmallnews\Support\Features\Money\FieldQuote;
use Wsmallnews\Support\Features\Money\Pricer;

/**
 * Prices of products, variants and extra options in the currency a visitor sees.
 *
 * The front end never shows a stored price as is: every price goes through Pricer, which
 * prefers the owner's sn_prices row for the display currency and otherwise converts the
 * base price (site default currency). The order pipeline resolves in the order currency the same way.
 *
 * The field names and the "price + strike-through price" pairing are product's own: support
 * stores and quotes one named field at a time.
 */
class Pricing
{
    /** sn_prices field names this package registers and reads. */
    public const FIELD_PRICE = 'price';

    public const FIELD_ORIGINAL_PRICE = 'original_price';

    public function __construct(
        protected Pricer $pricer,
        protected CurrencyResolver $currencies,
    ) {}

    /** The visitor's display currency: switched in the session, else the site default. */
    public function currency(): string
    {
        return $this->currencies->display();
    }

    /** Price of one variant; null when the variant has no price yet. */
    public function variant(Variant $variant, ?string $currency = null): ?ProductPrice
    {
        $currency ??= $this->currency();

        if ($variant->price === null) {
            return null;
        }

        $quotes = $this->pricer->quoteMany($variant, [
            self::FIELD_PRICE => $variant->price,
            self::FIELD_ORIGINAL_PRICE => $variant->original_price,
        ], $currency);

        // A specific strike-through price stands on its own: the base column may be empty
        if ($quotes[self::FIELD_ORIGINAL_PRICE] === null
            && ($specific = $variant->specific($currency, self::FIELD_ORIGINAL_PRICE)) !== null) {
            $quotes[self::FIELD_ORIGINAL_PRICE] = new FieldQuote($specific, $quotes[self::FIELD_PRICE]->rate, specific: true);
        }

        return $this->combine($quotes);
    }

    /**
     * Price of a product = its lowest-priced on-sale variant (the main table price is that
     * minimum), quoted in the display currency. Null when nothing is on sale.
     */
    public function product(Product $product, ?string $currency = null): ?ProductPrice
    {
        $currency ??= $this->currency();

        $quotes = $product->variants
            ->filter(fn (Variant $variant): bool => $variant->price !== null)
            ->map(fn (Variant $variant): ?ProductPrice => $this->variant($variant, $currency))
            ->filter();

        // All quotes share one currency, so the smallest minor amount is the lowest price
        return $quotes->sortBy(fn (ProductPrice $quote): int => (int) $quote->price->getAmount())->first();
    }

    /**
     * Price of a mounted extra option in a currency. The base amount is the product's override
     * when set, else the library option's own price. On top of it, the mounted row's specific
     * price for the currency wins, then (when there is no override) the option's specific price.
     */
    public function extra(ExtraItem $item, ?string $currency = null): ?ProductPrice
    {
        $currency ??= $this->currency();

        $option = $item->extra;
        $override = $item->price_override;
        $base = $override ?? $option?->price;

        if ($base === null) {
            // No base amount at all: only a currency-specific price of the mounted row can price it
            $specific = $item->specific($currency, self::FIELD_PRICE);

            return $specific === null ? null : $this->wrap(new FieldQuote($specific, '1', specific: true));
        }

        $quote = $this->pricer->quote($item, $base, $currency, self::FIELD_PRICE);

        if ($quote->specific || $override !== null || $option === null) {
            return $this->wrap($quote);
        }

        return $this->wrap($this->pricer->quote($option, $base, $currency, self::FIELD_PRICE));
    }

    /** Minor units of a price in its currency, for client-side totals. */
    public function minor(?ProductPrice $price): int
    {
        return $price === null ? 0 : (int) $price->price->getAmount();
    }

    /** Money of a price, or zero in the display currency. */
    public function money(?ProductPrice $price): Money
    {
        return $price?->price ?? sn_money()->fromMinor(0, $this->currency());
    }

    /**
     * Pair the quoted fields into a product price; null when the price field has no base.
     *
     * @param  array<string, FieldQuote|null>  $quotes
     */
    protected function combine(array $quotes): ?ProductPrice
    {
        $price = $quotes[self::FIELD_PRICE] ?? null;

        if ($price === null) {
            return null;
        }

        return new ProductPrice(
            $price->amount,
            $quotes[self::FIELD_ORIGINAL_PRICE]?->amount,
            $price->rate,
            $price->converted,
            $price->specific,
        );
    }

    /** A single-field quote as a product price (extras have no strike-through price). */
    protected function wrap(FieldQuote $quote): ProductPrice
    {
        return new ProductPrice($quote->amount, null, $quote->rate, $quote->converted, $quote->specific);
    }
}
