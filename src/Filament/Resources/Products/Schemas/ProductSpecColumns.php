<?php

namespace Wsmallnews\Product\Filament\Resources\Products\Schemas;

use Closure;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Livewire\Component;
use Wsmallnews\Media\Filament\Forms\MediaPicker;
use Wsmallnews\Product\Enums\ProductSpecType;

/**
 * 规格值表 / 规格组合表的列定义（表单字段与表头的唯一来源）。
 *
 * table 模式 repeater 按顺序把 schema 字段对应到表头，所以字段与表列必须由
 * 同一份定义生成（交给 support 的 FormComponents::tableRepeater）。被用户隐藏的列
 * 不进 schema，其 state 仍留在表单数据层，已填的值不会丢。
 */
class ProductSpecColumns
{
    /**
     * 规格值表的列定义。
     *
     * @param  bool  $withAttributes  规格值是否携带变体属性（仅主多规格的主规格项）
     * @param  Closure(int $levels): Closure  $recompute  规格值变更后的组合重算回调工厂
     * @return array<string, array<string, mixed>>
     */
    public static function specValues(bool $withAttributes, Closure $recompute): array
    {
        $withAttributesVisible = fn (Component $livewire): bool => $withAttributes
            && ProductSpecForm::is($livewire, ProductSpecType::MainMultiple);

        return [
            'name' => [
                'label' => __('sn-product::product.spec_form.columns.name'),
                'field' => fn (): TextInput => TextInput::make('name')
                    ->label(__('sn-product::product.spec_form.columns.name'))
                    ->placeholder(__('sn-product::product.spec_form.spec_value_placeholder'))
                    ->required()
                    ->live(onBlur: true)
                    ->afterStateUpdated($recompute(4)),
            ],
            'image' => [
                'label' => __('sn-product::product.spec_form.columns.image'),
                'width' => '6rem',
                'field' => fn (): MediaPicker => ProductSpecFields::image('image')
                    ->afterStateUpdated($recompute(4)),
            ],
            'price' => [
                'label' => __('sn-product::product.spec_form.columns.price'),
                'toggleable' => true,
                'visible' => $withAttributesVisible,
                'field' => fn (): TextInput => ProductSpecFields::price('price'),
            ],
            'stock' => [
                'label' => __('sn-product::product.spec_form.columns.stock'),
                'toggleable' => true,
                'visible' => $withAttributesVisible,
                'field' => fn (): TextInput => ProductSpecFields::stock('stock'),
            ],
            'product_sn' => [
                'label' => __('sn-product::product.spec_form.columns.product_sn'),
                'toggleable' => true,
                'visible' => $withAttributesVisible,
                'field' => fn (): TextInput => ProductSpecFields::productSn('product_sn'),
            ],
            'weight' => [
                'label' => __('sn-product::product.spec_form.columns.weight'),
                'toggleable' => true,
                'visible' => $withAttributesVisible,
                'field' => fn (): TextInput => ProductSpecFields::weight('weight'),
            ],
        ];
    }

    /**
     * 规格组合表的列定义。
     *
     * 规格列以纯文本展示（TextEntry 不脱水，保存时由 ProductSpecService 重建）；
     * 组合图是「该规格组合的实物图」，每个组合单独上传（主多规格时取主规格值的图，只读），
     * 没传就是 null，不落兜底图——兜底由展示层按「组合图 ?? 规格值图 ?? 主图」推导。
     *
     * @return array<string, array<string, mixed>>
     */
    public static function variants(): array
    {
        return [
            'spec' => [
                'label' => __('sn-product::product.spec_form.columns.spec'),
                'field' => fn (): TextEntry => TextEntry::make('product_spec_text')->hiddenLabel(),
            ],
            'image' => [
                'label' => __('sn-product::product.spec_form.columns.image'),
                'width' => '6rem',
                'field' => fn (bool $readOnly): MediaPicker => ProductSpecFields::image('image')->disabled($readOnly),
            ],
            'product_sn' => [
                'label' => __('sn-product::product.spec_form.columns.product_sn'),
                'toggleable' => true,
                'field' => fn (bool $readOnly): TextInput => ProductSpecFields::productSn('product_sn')->disabled($readOnly),
            ],
            'price' => [
                'label' => __('sn-product::product.spec_form.columns.price'),
                'toggleable' => true,
                'field' => fn (bool $readOnly): TextInput => ProductSpecFields::price('price')->disabled($readOnly),
            ],
            'stock' => [
                'label' => __('sn-product::product.spec_form.columns.stock'),
                'toggleable' => true,
                'field' => fn (bool $readOnly): TextInput => ProductSpecFields::stock('stock')->disabled($readOnly),
            ],
            'weight' => [
                'label' => __('sn-product::product.spec_form.columns.weight'),
                'toggleable' => true,
                'field' => fn (bool $readOnly): TextInput => ProductSpecFields::weight('weight')->disabled($readOnly),
            ],
            'stock_convert_num' => [
                'label' => __('sn-product::product.spec_form.columns.stock_convert_num'),
                'toggleable' => true,
                'visible' => fn (Component $livewire): bool => ProductSpecForm::is($livewire, ProductSpecType::Unit),
                'field' => fn (bool $readOnly): TextInput => ProductSpecFields::stockConvertNum('stock_convert_num'),
            ],
        ];
    }
}
