<?php

namespace Wsmallnews\Product\Filament\Resources\Products\Schemas;

use Filament\Forms\Components\TextInput;
use Livewire\Component;
use Wsmallnews\Media\Filament\Forms\MediaPicker;
use Wsmallnews\Support\Filament\Forms\FormComponents;
use Wsmallnews\Support\Support\Utils as SupportUtils;

/**
 * 规格表单的变体属性字段（规格组合、主多规格的主规格值、单规格平铺字段共用）。
 *
 * 价格字段经 FormComponents::money()：按真实金额输入、带币种符号、限制币种小数位；
 * 价格是站点默认货币的金额（页面已绑定站点），其他币种的专属价在「商品多币种定价」中设置。
 */
class ProductSpecFields
{
    /**
     * 规格值图片：素材库选择器，小号正方形触发器（仅 + 号，表格内联）。
     *
     * storePath()：列是 string（路径直存），值对象只在弹窗 / 预览里用——
     * 这样规格值、规格组合、订单快照都不用改存储契约。
     */
    public static function image(string $name): MediaPicker
    {
        return MediaPicker::make($name)
            ->label(__('sn-product::product.spec_form.columns.image'))
            ->directory(SupportUtils::getFileDirectory('product/products/specs'))
            ->acceptImages()
            ->ratio(1)
            ->storePath()
            ->triggerSize(64)
            ->previewInfo(false)
            ->live();
    }

    public static function price(string $name): TextInput
    {
        return FormComponents::money($name)
            ->label(__('sn-product::product.spec_form.columns.price'))
            ->placeholder('0.00');
    }

    public static function stock(string $name): TextInput
    {
        return TextInput::make($name)
            ->label(__('sn-product::product.spec_form.columns.stock'))
            ->numeric()
            ->minValue(0)
            ->default(0);
    }

    public static function productSn(string $name): TextInput
    {
        return TextInput::make($name)
            ->label(__('sn-product::product.spec_form.columns.product_sn'))
            ->maxLength(64);
    }

    public static function weight(string $name): TextInput
    {
        return TextInput::make($name)
            ->label(__('sn-product::product.spec_form.columns.weight'))
            ->numeric()
            ->minValue(0);
    }

    /**
     * 换算比例（多单位）：1 当前单位 = ? 基准库存单位。
     */
    public static function stockConvertNum(string $name): TextInput
    {
        return TextInput::make($name)
            ->label(__('sn-product::product.spec_form.columns.stock_convert_num'))
            ->numeric()
            ->minValue(0)
            ->default(1)
            ->helperText(fn (Component $livewire): string => __(
                'sn-product::product.spec_form.convert_num_helper',
                ['unit' => data_get($livewire, 'data.stock_unit')],
            ));
    }
}
