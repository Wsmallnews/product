<?php

namespace Wsmallnews\Product\Filament\Resources\Products;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;
use Wsmallnews\Product\Enums\FormLayout;
use Wsmallnews\Product\Filament\Resources\Products\Schemas\ProductForm;
use Wsmallnews\Product\Filament\Resources\Products\Tables\ProductTable;
use Wsmallnews\Product\Support\Utils;
use Wsmallnews\Support\Features\Money\CurrencyResolver;
use Wsmallnews\Support\Filament\Resources\Concerns\ScopedQueries;
use Wsmallnews\Support\Filament\Resources\ResourceConfiguration;

abstract class BaseResource extends Resource
{
    use ScopedQueries;

    protected static ?string $configurationClass = ResourceConfiguration::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static string | BackedEnum | null $activeNavigationIcon = Heroicon::ShoppingBag;

    protected static ?string $slug = 'products';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?int $navigationSort = 1;

    public static function getModel(): string
    {
        return Utils::getProductModel();
    }

    public static function getModelLabel(): string
    {
        return static::$modelLabel ?? __('sn-product::product.product_resource.model_label');
    }

    public static function getPluralModelLabel(): string
    {
        return static::$pluralModelLabel ?? __('sn-product::product.product_resource.plural_model_label');
    }

    public static function getNavigationLabel(): string
    {
        return static::$navigationLabel ?? __('sn-product::product.product_resource.navigation_label');
    }

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return static::$navigationGroup ?? __('sn-product::product.global_default.navigation_group');
    }

    /**
     * 表单布局是资源类级的选择：默认读配置文件（全局兜底），
     * 使用方自建的资源子类可覆盖成别的布局，form() 与子类自建 Pages 的页面类都按它走。
     */
    public static function getFormLayout(): FormLayout
    {
        return ProductForm::defaultLayout();
    }

    public static function form(Schema $schema): Schema
    {
        return ProductForm::configure($schema, static::getFormLayout());
    }

    public static function table(Table $table): Table
    {
        // 面板没有站点上下文：币种从本资源注册的站点取（列表只展示站点默认币种的缓存价）
        return ProductTable::configure($table, CurrencyResolver::forSite(static::getSite())['default']);
    }

    public static function getEloquentQuery(): Builder
    {
        return static::applyScopeToQuery(parent::getEloquentQuery())
            ->with(['categories'])
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
