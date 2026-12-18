<?php

namespace Wsmallnews\Product\Filament\Resources\Products\Schemas;

use CodeWithDennis\FilamentSelectTree\SelectTree;
use Filament\Forms;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use Wsmallnews\Media\Filament\Forms\FormComponents as MediaFormComponents;
use Wsmallnews\Media\Filament\Forms\MediaPicker;
use Wsmallnews\Product\Enums\ExtraStatus;
use Wsmallnews\Product\Enums\FormLayout;
use Wsmallnews\Product\Enums\ProductStatus;
use Wsmallnews\Product\Enums\ProductStockType;
use Wsmallnews\Product\Support\Utils;
use Wsmallnews\Support\Facades\ScheduledTask;
use Wsmallnews\Support\Features\Money\CurrencyResolver;
use Wsmallnews\Support\Filament\Forms\FormComponents;
use Wsmallnews\Support\Support\Utils as SupportUtils;

class ProductForm
{
    // ========================= 布局 =========================

    /**
     * 配置文件里的默认布局（全局兜底）。资源类经 BaseResource::getFormLayout() 取用，子类可覆盖。
     */
    public static function defaultLayout(): FormLayout
    {
        return FormLayout::tryFrom(Utils::getConfig('form_layout.layout', FormLayout::Plain->value)) ?? FormLayout::Plain;
    }

    /**
     * 配置 schema
     *
     * wizard 布局由页面的 HasWizard trait 渲染（见 wizardSteps()），这里只处理 tabs 和 plain。
     *
     * @param  FormLayout|null  $layout  传入资源类的布局；null 时回落配置文件默认布局
     */
    public static function configure(Schema $schema, ?FormLayout $layout = null): Schema
    {
        return match ($layout ?? static::defaultLayout()) {
            FormLayout::Wizard => $schema->components(static::allFields()),
            FormLayout::Tabs => $schema->components([static::tabsComponent()]),
            default => $schema->components([static::plainLayout()]),
        };
    }

    /**
     * 表单区块（唯一来源）：三种布局都从这里取，字段分组只改这一处。
     *
     * group 对应 groups() 的键，决定区块归哪个标签页 / 向导步骤。
     *
     * @return list<array{group: string, component: Section}>
     */
    public static function sections(): array
    {
        return [
            ['group' => 'base', 'component' => Section::make(__('sn-product::product.product_form.section_base'))->schema(static::baseInfoFields())->columns(2)],
            ['group' => 'base', 'component' => Section::make(__('sn-product::product.product_form.section_gallery'))->schema(static::galleryInfoFields())->columns(2)],
            ['group' => 'base', 'component' => Section::make(__('sn-product::product.product_form.section_scheduled'))->schema([ScheduledTask::scheduleRepeater('sn_product')])->columns(1)],

            ['group' => 'stock', 'component' => Section::make(__('sn-product::product.product_form.section_stock_info'))->schema(static::stockInfoFields())->columns(2)],
            ['group' => 'stock', 'component' => Section::make(__('sn-product::product.product_form.section_spec'))->schema(static::specInfoFields())],
            ['group' => 'stock', 'component' => Section::make(__('sn-product::product.product_form.extras_section'))->schema(static::extraInfoFields())->columns(2)],

            ['group' => 'detail', 'component' => Section::make(__('sn-product::product.product_form.section_params'))->schema(static::paramsInfoFields())],
            ['group' => 'detail', 'component' => Section::make(__('sn-product::product.product_form.section_detail'))->schema(static::detailInfoFields())],
        ];
    }

    /**
     * 标签页 / 向导步骤的分组定义：键 → [标题, 图标]。
     *
     * @return array<string, array{0: string, 1: Heroicon}>
     */
    protected static function groups(): array
    {
        return [
            'base' => [__('sn-product::product.product_form.section_base'), Heroicon::OutlinedDocumentText],
            'stock' => [__('sn-product::product.product_form.group_stock'), Heroicon::OutlinedTag],
            'detail' => [__('sn-product::product.product_form.section_detail'), Heroicon::OutlinedClipboardDocumentList],
        ];
    }

    /**
     * @return list<Section>
     */
    protected static function sectionComponents(string $group): array
    {
        return collect(static::sections())
            ->where('group', $group)
            ->pluck('component')
            ->values()
            ->all();
    }

    /**
     * Tabs 组件
     */
    public static function tabsComponent(): Tabs
    {
        $tabs = Tabs::make('product_form')
            ->tabs(collect(static::groups())
                ->map(fn (array $group, string $key): Tab => Tab::make($group[0])
                    ->icon($group[1])
                    ->schema(static::sectionComponents($key)))
                ->values()
                ->all())
            ->columnSpanFull();

        if (Utils::getConfig('form_layout.tabs.scrollable', false)) {
            $tabs->scrollable();
        }

        if (Utils::getConfig('form_layout.tabs.vertical', false)) {
            $tabs->vertical();
        }

        $activeTab = (int) Utils::getConfig('form_layout.tabs.active_tab', 1);
        if ($activeTab > 1) {
            $tabs->activeTab($activeTab);
        }

        $persistTab = Utils::getConfig('form_layout.tabs.persist_tab', 'tab');
        if ($persistTab) {
            $tabs->persistTabInQueryString($persistTab);
        }

        return $tabs;
    }

    /**
     * Plain 布局（Section 依次铺开）
     */
    public static function plainLayout(): Grid
    {
        return Grid::make(2)
            ->schema([
                Group::make()
                    ->schema(static::allFields())
                    ->columnSpan(2),
            ])
            ->columns(2)
            ->columnSpanFull();
    }

    /**
     * Wizard 步骤（供 HasWizard trait 使用）
     *
     * @return Wizard\Step[]
     */
    public static function wizardSteps(): array
    {
        return collect(static::groups())
            ->map(fn (array $group, string $key): Wizard\Step => Wizard\Step::make($group[0])
                ->icon($group[1])
                ->completedIcon(Heroicon::HandThumbUp)
                ->schema(static::sectionComponents($key)))
            ->values()
            ->all();
    }

    /**
     * 全部区块依次铺开
     *
     * @return list<Section>
     */
    public static function allFields(): array
    {
        return collect(static::sections())->pluck('component')->values()->all();
    }

    // ========================= 字段组合方法 =========================

    /**
     * 基础信息字段
     */
    public static function baseInfoFields(): array
    {
        return [
            static::titleField()->columnSpan(2),
            static::subtitleField()->columnSpan(2),
            static::categoriesField()->columnSpanFull(),
            static::statusField(),
            static::orderField(),
        ];
    }

    /**
     * 产品图集字段（主图 + 分组轮播图，独立成卡与基础信息分离）
     */
    public static function galleryInfoFields(): array
    {
        return [
            static::imageField()->columnSpan(2),
            static::imagesField()->columnSpan(2),
        ];
    }

    /**
     * 库存信息字段
     */
    public static function stockInfoFields(): array
    {
        return [
            static::stockTypeField(),
            static::stockUnitField(),
        ];
    }

    /**
     * 规格信息字段（四种规格类型复用 ProductSpecForm 共享编辑器）
     */
    public static function specInfoFields(): array
    {
        return [
            ProductSpecForm::specTypeField(),

            // 单规格：变体属性平铺为一级字段
            ProductSpecForm::singleSpecFieldset(),

            // 多规格 / 主多规格 / 多单位：规格项编辑器（主多规格拆为主规格 + 附加规格项）+ 规格组合
            Group::make()
                ->schema([
                    ...ProductSpecForm::specsRepeaters(),
                    ProductSpecForm::variantsRepeater(),
                ])
                ->visible(fn (Component $livewire): bool => ProductSpecForm::hasSpecs($livewire))
                ->columnSpanFull(),
        ];
    }

    /**
     * 参数信息字段
     */
    public static function paramsInfoFields(): array
    {
        return [
            static::paramsField()->columnSpanFull(),
        ];
    }

    /**
     * 附加项挂载（双层结构：先选组，再挑组内选项）：数组状态经 ExtraItemService
     * 拍平为选项粒度挂载行落库；选过的组兄弟行禁选；换组自动清空已挑选项。
     */
    public static function extraInfoFields(): array
    {
        return [
            // 挂载组卡：组选择（Select）提升进卡头（headerField），
            // itemLabel 换成已选选项计数徽标；卡身只剩组内选项表
            FormComponents::cardsRepeater('extra_groups', 'group_id')
                ->hiddenLabel()
                ->schema([
                    // 组选择：同组已在其他行选过则禁选
                    Forms\Components\Select::make('group_id')
                        ->label(__('sn-product::product.product_form.extra_group'))
                        ->options(fn (Component $livewire): array => static::extraGroupOptions($livewire))
                        // A group may be offline after being mounted: keep its label readable.
                        ->getOptionLabelUsing(fn (Component $livewire, $value): ?string => static::extraQuery($livewire, withTrashed: true)->whereKey($value)->value('name'))
                        ->searchable()
                        ->required()
                        ->live()
                        ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                        ->afterStateUpdated(fn (Set $set) => $set('options', [])),

                    // 组内选项：默认选中 + 覆盖价；支持行内直建（自动归入当前组）
                    Repeater::make('options')
                        ->label(__('sn-product::product.product_form.extra_options'))
                        ->schema([
                            Forms\Components\Select::make('extra_id')
                                ->label(__('sn-product::product.product_form.extra_option'))
                                ->options(function (Get $get, Component $livewire) {
                                    $groupId = (int) $get('../../group_id');

                                    return $groupId > 0 ? static::extraOptionsOfGroup($livewire, $groupId) : [];
                                })
                                // An option may be offline after being mounted: keep its label readable.
                                ->getOptionLabelUsing(function (Component $livewire, $value): ?string {
                                    $extra = static::extraQuery($livewire, withTrashed: true)->whereKey($value)->first();

                                    return $extra ? $extra->name . '（' . static::formatBasePrice($livewire, $extra->getRawOriginal('price')) . '）' : null;
                                })
                                ->searchable()
                                ->required()
                                ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                ->createOptionForm([
                                    Forms\Components\TextInput::make('name')
                                        ->label(__('sn-product::product.product_form.extra_option'))
                                        ->required(),
                                    // 行内直建的选项按站点默认货币定价
                                    FormComponents::money('price')
                                        ->label(__('sn-product::product.product_form.extra_price'))
                                        ->required(),
                                ])
                                ->createOptionUsing(function (array $data, Get $get, Component $livewire) {
                                    $extraModel = Utils::getExtraModel();

                                    // 行内直建：归属（站点分区 + 租户）随所在组，否则库里这条选项查不到
                                    $group = static::extraQuery($livewire)->find((int) $get('../../group_id'));

                                    return $extraModel::create([
                                        'team_id' => $group?->team_id,
                                        'site' => $group?->site,
                                        'partition' => (string) ($group?->partition ?? 'main'),
                                        'parent_id' => (int) $get('../../group_id'),
                                        'name' => $data['name'],
                                        'price' => $data['price'],
                                        'status' => ExtraStatus::Up,
                                    ])->getKey();
                                }),

                            Forms\Components\Toggle::make('is_default')
                                ->label(__('sn-product::product.product_form.extra_is_default')),

                            FormComponents::money('price_override')
                                ->label(__('sn-product::product.product_form.extra_price_override'))
                                ->helperText(__('sn-product::product.product_form.extra_price_override_helper')),
                        ])
                        ->table([
                            TableColumn::make(__('sn-product::product.product_form.extra_option')),
                            TableColumn::make(__('sn-product::product.product_form.extra_is_default'))->width('6rem'),
                            FormComponents::hintedTableColumn(
                                __('sn-product::product.product_form.extra_price_override'),
                                __('sn-product::product.product_form.extra_price_override_helper'),
                            )->width('11rem'),
                        ])
                        ->defaultItems(0)
                        ->addActionLabel(__('sn-product::product.product_form.extra_add_option'))
                        ->reorderable()
                        ->columnSpanFull(),
                ])
                ->defaultItems(0)
                ->addActionLabel(__('sn-product::product.product_form.extra_add_group'))
                ->itemLabel(fn (array $state): string => __('sn-product::product.product_form.extra_option_count', ['count' => count($state['options'] ?? [])]))
                ->cloneable(false)
                ->columnSpanFull(),
        ];
    }

    /**
     * 附加项库查询：限定在「附加项」关联分区（getRelatedPartition('extras')，
     * 分区随资源注册走，product 包不假设附加项注册在哪）。
     */
    protected static function extraQuery(Component $livewire, bool $withTrashed = false): Builder
    {
        $extraModel = Utils::getExtraModel();

        return $extraModel::query()
            ->when($withTrashed, fn (Builder $query): Builder => $query->withTrashed())
            ->siteContext($livewire::getRelatedPartition('extras'));
    }

    /**
     * 附加项库组（仅上架，scope 隔离；组选择器数据源）。
     *
     * @return array<int, string>
     */
    protected static function extraGroupOptions(Component $livewire): array
    {
        return static::extraQuery($livewire)
            ->where('parent_id', 0)
            ->where('status', ExtraStatus::Up)
            ->orderBy('order_column')->orderBy('id')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * 指定组的选项（仅上架；含价格展示；组内选项选择器数据源）。
     *
     * @return array<int, string>
     */
    protected static function extraOptionsOfGroup(Component $livewire, int $groupId): array
    {
        $group = static::extraQuery($livewire)->find($groupId);

        if (! $group) {
            return [];
        }

        return $group->children()
            ->where('status', ExtraStatus::Up)
            ->orderBy('order_column')->orderBy('id')
            ->get()
            ->mapWithKeys(fn ($option) => [$option->id => $option->name . '（' . static::formatBasePrice($livewire, $option->getRawOriginal('price')) . '）'])
            ->all();
    }

    /**
     * 面板页所属站点的默认币种。
     */
    protected static function panelCurrency(): string
    {
        return app(CurrencyResolver::class)->default();
    }

    /**
     * 库里存的基准价（最小单位整数）按面板币种展示。
     */
    protected static function formatBasePrice(Component $livewire, mixed $amount): string
    {
        return $amount === null
            ? '—'
            : sn_money()->format(sn_money()->fromMinor((int) $amount, static::panelCurrency()));
    }

    /**
     * 产品详情字段
     */
    public static function detailInfoFields(): array
    {
        return [
            FormComponents::contentTypeGroup(
                types: Utils::getConfig('contents.product.types'),
                defaultType: Utils::getConfig('contents.product.default_type'),
                directory: SupportUtils::getFileDirectory('product/contents'),
                label: '商品详情'
            )->columnSpanFull(),
        ];
    }

    // ========================= 单个字段方法 =========================

    /**
     * 产品标题
     */
    public static function titleField(): Forms\Components\TextInput
    {
        return Forms\Components\TextInput::make('title')
            ->label('产品标题')
            ->placeholder('请输入产品标题')
            ->required();
    }

    /**
     * 产品副标题
     */
    public static function subtitleField(): Forms\Components\TextInput
    {
        return Forms\Components\TextInput::make('subtitle')
            ->label('产品副标题')
            ->placeholder('请输入产品副标题');
    }

    /**
     * 商品分类（多对多）：分类树由 ProductBundle 内的 CategoryPage 承载，与商品同分区，
     * 经 getRelatedPartition('categories') 取数；使用方排除分类页时关联改道到它自己的分区。
     */
    public static function categoriesField(): SelectTree
    {
        return SelectTree::make('categories')
            ->label(__('sn-product::product.product_form.categories'))
            ->relationship(
                relationship: 'categories',
                titleAttribute: 'name',
                parentAttribute: 'parent_id',
                modifyQueryUsing: fn (Builder $query, Component $livewire): Builder => $query
                    ->siteContext($livewire::getRelatedPartition('categories')),
                modifyChildQueryUsing: fn (Builder $query, Component $livewire): Builder => $query
                    ->siteContext($livewire::getRelatedPartition('categories')),
            )
            ->searchable()
            ->enableBranchNode()
            ->withCount()
            ->placeholder(__('sn-product::product.product_form.categories_placeholder'))
            ->emptyLabel(__('sn-product::product.product_form.categories_empty'));
    }

    /**
     * 产品状态
     */
    public static function statusField(): Forms\Components\ToggleButtons
    {
        return FormComponents::enumsToggleButtons(ProductStatus::class);
    }

    /**
     * 排序
     */
    public static function orderField(): Forms\Components\TextInput
    {
        return FormComponents::orderColumnInput();
    }

    /**
     * 产品主图（media 值对象，正方形大触发器：+ 图标 +「选择图片」文案）
     */
    public static function imageField(): MediaPicker
    {
        return MediaPicker::make('image')
            ->label('产品主图')
            // 落盘目录（Filament 原生上传与 media 管道共用；日期由 getFileDirectory 补齐）
            ->directory(SupportUtils::getFileDirectory('product/products'))
            ->acceptImages()
            ->ratio(1)
            ->required();
    }

    /**
     * 产品轮播图（分组图集编辑器：repeater 直连 images 字段，组内多图）。
     */
    public static function imagesField(): Repeater
    {
        return MediaFormComponents::groupedMediaGallery('images', '产品轮播图', fn (MediaPicker $picker): MediaPicker => $picker
            ->directory(SupportUtils::getFileDirectory('product/products'))
            ->acceptImages()
            ->ratio(1)
            ->triggerSize(96));
    }

    /**
     * 库存类型
     */
    public static function stockTypeField(): Forms\Components\Select
    {
        return Forms\Components\Select::make('stock_type')
            ->label('库存类型')
            ->options(ProductStockType::class)
            ->default(ProductStockType::Infinite)
            ->live()
            ->required();
    }

    /**
     * 库存单位（多单位模式下为基准单位，变体按换算比例折算）
     */
    public static function stockUnitField(): Forms\Components\TextInput
    {
        return Forms\Components\TextInput::make('stock_unit')
            ->label('库存单位')
            ->placeholder('件/个/箱')
            ->live(onBlur: true);
    }

    /**
     * 商品参数
     */
    public static function paramsField(): Forms\Components\KeyValue
    {
        return Forms\Components\KeyValue::make('params')
            ->label('商品参数')
            ->keyLabel('参数名')
            ->keyPlaceholder('请输入参数名')
            ->valueLabel('参数值')
            ->valuePlaceholder('请输入参数值')
            ->addActionLabel('添加参数')
            ->required()
            ->reorderable();
    }
}
