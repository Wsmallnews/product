<?php

namespace Wsmallnews\Product\Filament;

use Wsmallnews\Category\Filament\Pages\Category\CategoryPage;
use Wsmallnews\Product\Filament\Resources\CurrencyPricing\ExtraCurrencyPricing\ExtraCurrencyPricingResource;
use Wsmallnews\Product\Filament\Resources\CurrencyPricing\ProductCurrencyPricing\ProductCurrencyPricingResource;
use Wsmallnews\Product\Filament\Resources\Extras\ExtraResource;
use Wsmallnews\Product\Filament\Resources\Products\ProductResource;
use Wsmallnews\Support\Filament\Resources\ResourceBundle;

/**
 * The product package's panel components, registered as one unit by the
 * site-owning plugin:
 *
 *     ShopPlugin::make()->site('main', ...)->bundle(ProductBundle::make());
 *     ShopPlugin::make()->site('main', ...)->bundle(ProductBundle::make()->suffix('product'));
 *     ShopPlugin::make()->site('main', ...)->bundle(ProductBundle::make()->except([ExtraResource::class]));
 *     ShopPlugin::make()->site('main', ...)->bundle(ProductBundle::make()->except([CategoryPage::class => 'shop-tree']));
 *
 * The category tree the product form picks from is part of the bundle (the
 * category package's management page), so it lives in the same partition as
 * the products and follows the bundle suffix. A consumer that already runs
 * its own tree excludes the page and re-routes the relation to that partition.
 *
 * The product package owns no site, so it registers nothing by itself.
 */
final class ProductBundle extends ResourceBundle
{
    public static function make(): static
    {
        return parent::make()
            ->resources([
                ProductResource::class,
                ExtraResource::class,
                ProductCurrencyPricingResource::class,
                ExtraCurrencyPricingResource::class,
            ])
            ->pages([
                CategoryPage::class => [
                    'navigation_label' => 'sn-product::product.category_page.navigation_label',
                    'navigation_sort' => 3,
                ],
            ])
            // What a product mounts lives in the same partition as the product:
            // its extras and the category tree the form picks from
            ->relates(ProductResource::class, [
                'extras' => ExtraResource::class,
                'categories' => CategoryPage::class,
            ]);
    }
}
