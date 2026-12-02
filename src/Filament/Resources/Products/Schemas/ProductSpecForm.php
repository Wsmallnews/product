<?php

namespace Wsmallnews\Product\Filament\Resources\Products\Schemas;

use Closure;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Livewire\Component;
use Wsmallnews\Product\Enums\ProductSpecType;
use Wsmallnews\Product\Enums\ProductStockType;
use Wsmallnews\Product\Support\SpecMatrix;
use Wsmallnews\Support\Filament\Forms\FormComponents as SupportFormComponents;

/**
 * 产品规格共享表单编辑器。
 *
 * 四种规格类型复用同一套组件，类型间的差异只从 ProductSpecType 的类型策略读取
 * （是否用规格编辑器 / 规格名是否锁定 / 最多几组主规格 / 是否有附加规格 /
 * 主规格值是否携带属性），这里不做类型分支：
 * - specTypeField()       规格类型切换（规格名锁定的类型切换时归一化规格名）
 * - singleSpecFieldset()  单规格：变体属性平铺为一级字段（variant.*）
 * - specsRepeaters()      规格项编辑器（主多规格时拆为「主规格项」+「附加规格项」，
 *                         主规格的规格值直接携带变体属性，所有含该规格值的组合共享此属性）
 * - variantsRepeater()    规格组合编辑器（笛卡尔积自动生成；主多规格时属性列只读）
 *
 * 实现说明：
 * - 类型判断统一通过 type($livewire) 从 Livewire data 层读取原始值，不经 `$get()`
 *   读组件 state —— 嵌套 repeater 场景下组件 state 求值会引发递归。
 * - 读 data 层与 $set() 都不会重入 updatedInteractsWithSchemas（实测逐字段更新链路：
 *   嵌套字段更新 → 子 repeater 钩子 → 冒泡到父 repeater 钩子，顺序执行、不嵌套），
 *   所以这里不设重入保护，也不持有任何静态状态（兼容 Octane / Swoole 常驻进程）。
 * - 规格值表 / 规格组合表的字段与表头由列定义（ProductSpecColumns）同源生成，
 *   保证顺序与数量严格对齐（table repeater 按顺序对应字段与表头，错开即列错位）。
 * - 组合重算的算法在 SpecMatrix（纯算法，保存服务共用其分组规则）。
 */
class ProductSpecForm
{
    /**
     * 规格类型切换后重算规格组合；规格名锁定的类型（多单位）归一化规格名。
     */
    public static function specTypeField(): ToggleButtons
    {
        return ToggleButtons::make('spec_type')
            ->label(__('sn-product::product.spec_form.spec_type'))
            ->default(ProductSpecType::Single->value)
            ->inline()
            ->grouped()
            ->options(ProductSpecType::class)
            ->live()
            // 编辑/查看页（record 已存在）禁止切换规格类型；
            // disabled 字段不参与脱水，保存时以数据库中的 spec_type 为准
            ->disabled(fn (?Model $record): bool => $record !== null)
            ->afterStateUpdated(function (Component $livewire, Set $set): void {
                $lockedName = static::type($livewire)?->lockedSpecName();

                if ($lockedName !== null) {
                    // 切换时归一化已有项（保留 key 与 children）
                    $specs = (array) data_get($livewire, 'data.specs');

                    foreach ($specs as $key => $item) {
                        $specs[$key] = [...(array) $item, 'name' => $lockedName];
                    }

                    $set('specs', $specs);
                }

                static::recompute(0)($livewire, $set);
            })
            ->columnSpanFull();
    }

    /**
     * 单规格：变体属性平铺显示（一级字段），保存时写入唯一一条 variant 记录。
     */
    public static function singleSpecFieldset(): Fieldset
    {
        return Fieldset::make(__('sn-product::product.spec_form.single_fieldset'))
            ->schema([
                ProductSpecFields::price('variant.price')->required(),
                ProductSpecFields::stock('variant.stock')
                    ->required()
                    ->visible(fn (Component $livewire): bool => static::is($livewire, ProductSpecType::Single)
                        && ProductStockType::tryFrom((string) data_get($livewire, 'data.stock_type')) !== ProductStockType::Infinite),
                ProductSpecFields::productSn('variant.product_sn'),
                ProductSpecFields::weight('variant.weight'),
            ])
            ->columns(2)
            ->visible(fn (Component $livewire): bool => static::is($livewire, ProductSpecType::Single))
            ->columnSpanFull();
    }

    /**
     * 规格项编辑器集合（主规格项 + 仅主多规格显示的附加规格项）。
     *
     * @return array<int, Repeater>
     */
    public static function specsRepeaters(): array
    {
        return [
            static::specsRepeater(),
            static::extraSpecsRepeater(),
        ];
    }

    /**
     * 主规格项编辑器：规格名占半行，规格值 table 独占一行。
     * 主多规格时其规格值直接携带变体属性（限 1 项）；多单位时规格名锁定（限 1 项）。
     */
    public static function specsRepeater(): Repeater
    {
        return SupportFormComponents::cardsRepeater('specs', 'name')
            ->label(fn (Component $livewire): string => static::type($livewire)?->hasExtraSpecs()
                ? __('sn-product::product.spec_form.main_specs_label')
                : __('sn-product::product.spec_form.specs_label'))
            ->hint(fn (Component $livewire): ?string => static::type($livewire)?->mainValuesCarryAttributes()
                ? __('sn-product::product.spec_form.main_specs_hint')
                : null)
            ->hintColor('warning')
            ->default([])
            ->schema([
                // 数据库记录 id：保存 diff 的匹配键（新项无 id → 新增记录）
                Hidden::make('id'),
                TextInput::make('name')
                    ->label(__('sn-product::product.spec_form.spec_name'))
                    ->placeholder(__('sn-product::product.spec_form.spec_name_placeholder'))
                    ->required()
                    ->live(onBlur: true)
                    ->default(fn (Component $livewire): ?string => static::type($livewire)?->lockedSpecName())
                    ->formatStateUsing(fn (Component $livewire, ?string $state): ?string => static::type($livewire)?->lockedSpecName() ?? $state)
                    ->disabled(fn (Component $livewire): bool => static::type($livewire)?->lockedSpecName() !== null),
                static::specValuesRepeater(withAttributes: true),
            ])
            ->itemLabel(fn (Component $livewire, array $state): HtmlString => static::specItemLabel($livewire, $state))
            ->collapsible()
            ->addActionLabel(fn (Component $livewire): string => static::type($livewire)?->hasExtraSpecs()
                ? __('sn-product::product.spec_form.set_main_spec')
                : __('sn-product::product.spec_form.add_spec'))
            ->maxItems(fn (Component $livewire): ?int => static::type($livewire)?->maxMainSpecs())
            ->afterStateUpdated(static::recompute(0))
            ->columnSpanFull();
    }

    /**
     * 附加规格项编辑器（仅主多规格显示）。
     *
     * 附加规格只用于扩展组合，其规格值不携带变体属性。
     */
    protected static function extraSpecsRepeater(): Repeater
    {
        return SupportFormComponents::cardsRepeater('extra_specs', 'name')
            ->label(__('sn-product::product.spec_form.extra_specs_label'))
            ->default([])
            ->schema([
                Hidden::make('id'),
                TextInput::make('name')
                    ->label(__('sn-product::product.spec_form.spec_name'))
                    ->placeholder(__('sn-product::product.spec_form.spec_name_placeholder'))
                    ->required()
                    ->live(onBlur: true),
                static::specValuesRepeater(withAttributes: false),
            ])
            ->itemLabel(fn (Component $livewire, array $state): HtmlString => static::specItemLabel($livewire, $state))
            ->collapsible()
            ->addActionLabel(__('sn-product::product.spec_form.add_extra_spec'))
            ->visible(fn (Component $livewire): bool => static::is($livewire, ProductSpecType::MainMultiple))
            ->afterStateUpdated(static::recompute(0))
            ->columnSpanFull();
    }

    /**
     * 规格项卡头标签：规格值计数徽章（规格名本身由 headerField inline 渲染在卡头）。
     */
    protected static function specItemLabel(Component $livewire, array $state): HtmlString
    {
        return new HtmlString('<span class="sn-spec-item-count">'
            . e(__('sn-product::product.spec_form.spec_value_count', ['count' => count($state['children'] ?? [])]))
            . '</span>');
    }

    /**
     * 子规格 repeater（原生 table 模式）：名称 + 图片，主规格值额外携带变体属性。
     *
     * 容器 ≥36rem 为表格（表头一行、单元格内字段免 label），
     * 之下自动降级为卡片形态（字段自带 label）——两态均为原生行为。
     *
     * @param  bool  $withAttributes  规格值是否携带变体属性（主多规格的主规格项）
     */
    protected static function specValuesRepeater(bool $withAttributes): Repeater
    {
        // 列定义按运行时状态生成（主多规格才带变体属性列），交给 tableRepeater 同源生成字段与表头
        $columns = fn (): array => ProductSpecColumns::specValues($withAttributes, fn (int $levels): Closure => static::recompute($levels));

        return SupportFormComponents::tableRepeater('children', $columns, fields: [
            // 数据库记录 id：保存 diff 的匹配键（新项无 id → 新增记录）
            Hidden::make('id'),
        ])
            ->label(__('sn-product::product.spec_form.spec_values'))
            ->default([])
            ->addActionLabel(__('sn-product::product.spec_form.add_spec_value'))
            ->afterStateUpdated(static::recompute(2));
    }

    /**
     * 规格组合编辑器（原生 table 模式；多规格 / 主多规格 / 多单位共用）。
     *
     * 行由规格项自动生成（不可手动增删排序）；规格列以纯文本展示
     * （TextEntry 不脱水，保存时由 ProductSpecService 从 spec_names 重建）；
     * 组合图每个组合单独上传；主多规格时变体属性列（含组合图）只读
     * （属性在主规格的规格值上统一设置）；多单位时额外提供换算比例列。
     */
    public static function variantsRepeater(): Repeater
    {
        return SupportFormComponents::tableRepeater('variants', ProductSpecColumns::variants(), context: [
            // 列定义里所有 visible / field 闭包的尾参：主多规格时属性列只读
            fn (Component $livewire): bool => static::type($livewire)?->mainValuesCarryAttributes() ?? false,
        ], fields: [
            // 数据库记录 id（回填携带，供识别记录身份）
            Hidden::make('id'),
        ])
            ->label(__('sn-product::product.spec_form.variants'))
            ->default([])
            ->addable(false)
            ->deletable(false)
            ->reorderable(false)
            ->hint(fn (Component $livewire): string => static::type($livewire)?->mainValuesCarryAttributes()
                ? __('sn-product::product.spec_form.variants_main_hint')
                : __('sn-product::product.spec_form.variants_hint'))
            ->columnSpanFull();
    }

    // ========================= 类型判断 =========================

    /**
     * 当前是否使用规格编辑器（多规格 / 主多规格 / 多单位）。
     */
    public static function hasSpecs(Component $livewire): bool
    {
        return static::type($livewire)?->usesSpecEditor() ?? false;
    }

    /**
     * 当前表单的规格类型是否命中指定集合。
     */
    public static function is(Component $livewire, ProductSpecType ...$types): bool
    {
        $current = static::type($livewire);

        return $current !== null && in_array($current, $types, true);
    }

    /**
     * 当前表单的规格类型，从 Livewire data 层读取。
     */
    public static function type(Component $livewire): ?ProductSpecType
    {
        return SpecMatrix::resolveType(data_get($livewire, 'data.spec_type'));
    }

    // ========================= 重算 =========================

    /**
     * 构建组合重算回调：规格项发生任何变更（改名 / 增删 / 排序 / 换图）后，
     * 按笛卡尔积重建 variants（见 SpecMatrix::computeVariants）。
     *
     * @param  int  $levels  当前组件相对表单根的层级数（每个 `../` 剥一层 state path）：
     *                       0 = 根级组件；2 = repeater item 内组件；4 = 嵌套 repeater item 内组件
     */
    protected static function recompute(int $levels): Closure
    {
        $prefix = str_repeat('../', $levels);

        return function (Component $livewire, Set $set) use ($prefix): void {
            // 规格类型先于重算读取：主多规格的组合属性取自主规格值，重算时要带上类型
            $specType = static::type($livewire);

            $set(
                $prefix . 'variants',
                SpecMatrix::computeVariants(
                    array_merge(
                        (array) data_get($livewire, 'data.specs'),
                        (array) data_get($livewire, 'data.extra_specs'),
                    ),
                    (array) data_get($livewire, 'data.variants'),
                    $specType,
                ),
            );
        };
    }
}
