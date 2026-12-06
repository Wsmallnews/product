<?php

namespace Wsmallnews\Product\Filament\Resources\CurrencyPricing\ProductCurrencyPricing;

use UnitEnum;
use Wsmallnews\Product\Filament\Resources\CurrencyPricing\ProductCurrencyPricing\Pages\EditProductCurrencyPricing;
use Wsmallnews\Product\Filament\Resources\CurrencyPricing\ProductCurrencyPricing\Pages\ListProductCurrencyPricing;
use Wsmallnews\Product\Models\Product;
use Wsmallnews\Support\Filament\Concerns\CanBeConfigured;
use Wsmallnews\Support\Filament\Resources\CurrencyPricing\BaseCurrencyPricingResource;
use Wsmallnews\Support\Filament\Resources\ResourceConfiguration;

/**
 * Currency-specific prices of a product: per variant and per extra option override price.
 * The subject definition itself is registered in ProductServiceProvider.
 */
final class ProductCurrencyPricingResource extends BaseCurrencyPricingResource
{
    use CanBeConfigured;

    protected static ?string $configurationClass = ResourceConfiguration::class;

    protected static ?string $model = Product::class;

    protected static ?string $slug = 'product-currency-pricing';

    protected static ?int $navigationSort = 2;

    public static function getPages(): array
    {
        return [
            'index' => ListProductCurrencyPricing::route('/'),
            'edit' => EditProductCurrencyPricing::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return self::$modelLabel ?? __('sn-product::product.currency_pricing.product_model_label');
    }

    public static function getPluralModelLabel(): string
    {
        return self::$pluralModelLabel ?? __('sn-product::product.currency_pricing.product_plural_model_label');
    }

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return self::$navigationGroup ?? __('sn-product::product.product_resource.navigation_group');
    }
}
