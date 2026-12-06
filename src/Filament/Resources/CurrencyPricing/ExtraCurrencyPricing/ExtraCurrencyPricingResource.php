<?php

namespace Wsmallnews\Product\Filament\Resources\CurrencyPricing\ExtraCurrencyPricing;

use UnitEnum;
use Wsmallnews\Product\Filament\Resources\CurrencyPricing\ExtraCurrencyPricing\Pages\EditExtraCurrencyPricing;
use Wsmallnews\Product\Filament\Resources\CurrencyPricing\ExtraCurrencyPricing\Pages\ListExtraCurrencyPricing;
use Wsmallnews\Product\Models\Extra;
use Wsmallnews\Support\Filament\Concerns\CanBeConfigured;
use Wsmallnews\Support\Filament\Resources\CurrencyPricing\BaseCurrencyPricingResource;
use Wsmallnews\Support\Filament\Resources\ResourceConfiguration;

/**
 * Currency-specific prices of the extra library options.
 * The subject definition itself is registered in ProductServiceProvider.
 */
final class ExtraCurrencyPricingResource extends BaseCurrencyPricingResource
{
    use CanBeConfigured;

    protected static ?string $configurationClass = ResourceConfiguration::class;

    protected static ?string $model = Extra::class;

    protected static ?string $slug = 'extra-currency-pricing';

    protected static ?int $navigationSort = 2;

    public static function getPages(): array
    {
        return [
            'index' => ListExtraCurrencyPricing::route('/'),
            'edit' => EditExtraCurrencyPricing::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return self::$modelLabel ?? __('sn-product::product.currency_pricing.extra_model_label');
    }

    public static function getPluralModelLabel(): string
    {
        return self::$pluralModelLabel ?? __('sn-product::product.currency_pricing.extra_plural_model_label');
    }

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return self::$navigationGroup ?? __('sn-product::product.product_resource.navigation_group');
    }
}
