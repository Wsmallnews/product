<?php

namespace Wsmallnews\Product\Filament\Resources\Products;

use Closure;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Wsmallnews\Product\Enums\FormLayout;
use Wsmallnews\Product\Filament\Resources\Products\Pages\CreateProduct;
use Wsmallnews\Product\Filament\Resources\Products\Pages\CreateProductWizard;
use Wsmallnews\Product\Filament\Resources\Products\Pages\EditProduct;
use Wsmallnews\Product\Filament\Resources\Products\Pages\EditProductWizard;
use Wsmallnews\Product\Filament\Resources\Products\Pages\ListProducts;
use Wsmallnews\Product\Filament\Resources\Products\Pages\ViewProduct;
use Wsmallnews\Support\Filament\Concerns\CanBeConfigured;

final class ProductResource extends BaseResource
{
    use CanBeConfigured;

    public static function getPages(): array
    {
        // 布局是资源类级选择（getPages 不区分注册实例）：本资源跟随 BaseResource::getFormLayout()（默认读配置文件）
        return match (self::getFormLayout()) {
            FormLayout::Wizard => [
                'index' => ListProducts::route('/'),
                'create' => CreateProductWizard::route('/create'),
                'edit' => EditProductWizard::route('/{record}/edit'),
                'view' => ViewProduct::route('/{record}'),
            ],
            default => [
                'index' => ListProducts::route('/'),
                'create' => CreateProduct::route('/create'),
                'edit' => EditProduct::route('/{record}/edit'),
                'view' => ViewProduct::route('/{record}'),
            ],
        };
    }

    public static function form(Schema $schema): Schema
    {
        $resolveForm = self::resolveCustomProperty('form');

        return $resolveForm instanceof Closure ? $resolveForm($schema, self::class) : parent::form($schema);
    }

    public static function table(Table $table): Table
    {
        $resolveTable = self::resolveCustomProperty('table');

        return $resolveTable instanceof Closure ? $resolveTable($table, self::class) : parent::table($table);
    }
}
