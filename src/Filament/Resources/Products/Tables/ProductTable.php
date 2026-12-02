<?php

namespace Wsmallnews\Product\Filament\Resources\Products\Tables;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms;
use Filament\Schemas;
use Filament\Support\Enums\Width;
use Filament\Tables;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Wsmallnews\Product\Enums\ProductSpecType;
use Wsmallnews\Product\Enums\ProductStatus;
use Wsmallnews\Support\Filament\Actions\ActionComponents;
use Wsmallnews\Support\Filament\Filters\FilterComponents;
use Wsmallnews\Support\Filament\Resources\ScheduledTasks\Concerns\ViewScheduledTasksAction;
use Wsmallnews\Support\Filament\Tables\ColumnComponents;

class ProductTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                static::IDColumn(),
                static::productInfoColumn(),
                static::categoriesColumn(),
                // static::originalPriceColumn(),
                // static::priceColumn(),
                // static::viewNumColumn(),
                static::statusColumn(),
                static::createdAtColumn(),
                static::updatedAtColumn(),
            ])
            ->reorderable('order_column', direction: 'desc')
            ->defaultSort('order_column', 'desc')
            ->searchPlaceholder(__('sn-product::product.product_resource.table.search_placeholder'))
            ->filtersFormWidth(Width::Medium)
            ->filters([
                static::statusFilter(),
                static::specTypeFilter(),
                static::priceRangeFilter(),
                ...FilterComponents::createUpdateRangeFilter(),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ...ActionComponents::recordActions([
                    ViewAction::make(),
                    EditAction::make(),
                    ViewScheduledTasksAction::make()->color('info'),
                    DeleteAction::make(),
                    ForceDeleteAction::make()
                        ->before(function (Model $record) {
                            // 强制删除时，先解除关联的分类（只解绑，不删分类本身）
                            $record->categories()->detach();
                        }),
                    RestoreAction::make(),
                ]),
            ])
            ->toolbarActions([
                ...ActionComponents::toolbarActions([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make()
                        ->before(function (Collection $records) {
                            // 强制删除时，先解除关联的分类（只解绑，不删分类本身）
                            $records->each(function (Model $record): void {
                                $record->categories()->detach();
                            });
                        }),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->emptyStateActions([
                CreateAction::make(),
            ])
            ->striped();
    }

    // ========================= Columns =========================

    protected static function IDColumn(): Tables\Columns\TextColumn
    {
        return Tables\Columns\TextColumn::make('id')
            ->label('ID')
            ->sortable()
            ->alignCenter()
            ->toggleable();
    }

    protected static function productInfoColumn(): Tables\Columns\TextColumn
    {
        return ColumnComponents::modelColumn(
            'title',
            '产品信息',
            fn ($record) => $record,
        )->searchable(['title', 'subtitle']);
    }

    /**
     * 商品分类（多对多，分类树在关联分区；关联随列表查询预加载）。
     */
    protected static function categoriesColumn(): Tables\Columns\TextColumn
    {
        return Tables\Columns\TextColumn::make('categories.name')
            ->label(__('sn-product::product.product_resource.table.categories'))
            ->badge()
            ->listWithLineBreaks()
            ->placeholder('-')
            ->toggleable();
    }

    // protected static function originalPriceColumn(): Tables\Columns\TextColumn
    // {
    //     return Tables\Columns\TextColumn::make('original_price')
    //         ->label('原价')
    //         ->sortable()
    //         ->alignLeft()
    //         ->toggleable()
    //         ->extraAttributes(['style' => 'text-decoration-line: line-through']);
    // }

    // protected static function priceColumn(): Tables\Columns\TextColumn
    // {
    //     return Tables\Columns\TextColumn::make('price')
    //         ->label('售价')
    //         ->sortable()
    //         ->alignLeft()
    //         ->toggleable();
    // }

    // protected static function viewNumColumn(): Tables\Columns\TextColumn
    // {
    //     return Tables\Columns\TextColumn::make('view_num')
    //         ->label('浏览量')
    //         ->sortable()
    //         ->alignLeft()
    //         ->toggleable();
    // }

    protected static function createdAtColumn(): Tables\Columns\TextColumn
    {
        return Tables\Columns\TextColumn::make('created_at')
            ->label(__('sn-product::product.product_resource.table.created_at'))
            ->toggleable()
            ->sortable();
    }

    protected static function updatedAtColumn(): Tables\Columns\TextColumn
    {
        return Tables\Columns\TextColumn::make('updated_at')
            ->label(__('sn-product::product.product_resource.table.updated_at'))
            ->toggleable()
            ->sortable();
    }

    protected static function statusColumn(): Tables\Columns\TextColumn
    {
        return Tables\Columns\TextColumn::make('status')
            ->label(__('sn-product::product.product_resource.table.status'))
            ->badge()
            ->toggleable();
    }

    // ========================= Filters =========================

    protected static function statusFilter(): Tables\Filters\SelectFilter
    {
        return FilterComponents::statusFilter(ProductStatus::class)
            ->multiple();
    }

    protected static function specTypeFilter(): Tables\Filters\SelectFilter
    {
        return Tables\Filters\SelectFilter::make('spec_type')
            ->label(__('sn-product::product.product_resource.filter.spec_type'))
            ->options(ProductSpecType::class);
    }

    protected static function priceRangeFilter(): Tables\Filters\Filter
    {
        return Tables\Filters\Filter::make('price_range')
            ->label('价格区间')
            ->schema([
                Schemas\Components\Group::make([
                    Forms\Components\TextInput::make('price_start')
                        ->label('最低价')
                        ->numeric()
                        ->rules(['regex:/^\d{1,8}(\.\d{0,2})?$/']),
                    Forms\Components\TextInput::make('price_end')
                        ->label('最高价')
                        ->numeric()
                        ->rules(['regex:/^\d{1,8}(\.\d{0,2})?$/']),
                ])->columns(2),
            ])
            ->query(function (Builder $query, array $data): Builder {
                return $query
                    ->when(
                        $data['price_start'],
                        fn (Builder $query, string $priceStart): Builder => $query->where('price', '>=', round((float) $priceStart * 100)),
                    )
                    ->when(
                        $data['price_end'],
                        fn (Builder $query, string $priceEnd): Builder => $query->where('price', '<=', round((float) $priceEnd * 100)),
                    );
            });
    }
}
