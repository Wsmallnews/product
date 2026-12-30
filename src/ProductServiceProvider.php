<?php

namespace Wsmallnews\Product;

use Filament\Forms\Components\TextInput;
use Filament\Support\Assets\AlpineComponent;
use Filament\Support\Assets\Css;
use Filament\Support\Facades\FilamentAsset;
use Filament\Support\Facades\FilamentIcon;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Filesystem\Filesystem;
use Livewire\Livewire;
use Money\Money;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Wsmallnews\Product\Commands\ProductInstallCommand;
use Wsmallnews\Product\Enums\ProductSpecType;
use Wsmallnews\Product\Enums\ProductStatus;
use Wsmallnews\Product\Models\Extra as ExtraModel;
use Wsmallnews\Product\Models\ExtraItem as ExtraItemModel;
use Wsmallnews\Product\Models\Product as ProductModel;
use Wsmallnews\Product\Models\Spec as SpecModel;
use Wsmallnews\Product\Models\Variant as VariantModel;
use Wsmallnews\Support\Concerns\RegistersSnConfig;
use Wsmallnews\Support\Exceptions\InvalidSiteException;
use Wsmallnews\Support\Facades\PriceableRegistry;
use Wsmallnews\Support\Facades\ScheduledTask;
use Wsmallnews\Support\Features\Modules\Module;
use Wsmallnews\Support\Features\Modules\ModuleRegistry;
use Wsmallnews\Support\Features\Money\CurrencyResolver;
use Wsmallnews\Support\Features\Money\Pricing\Priceable;
use Wsmallnews\Support\Features\Money\Pricing\PriceField;
use Wsmallnews\Support\Features\Money\Pricing\PriceGroup;
use Wsmallnews\Support\Features\Permission\PermissionGroup;
use Wsmallnews\Support\Features\Permission\PermissionRegistry;
use Wsmallnews\Support\Features\Site\SiteRegistry;

class ProductServiceProvider extends PackageServiceProvider
{
    use RegistersSnConfig;

    public static string $name = 'sn-product';

    public static string $viewNamespace = 'sn-product';

    public function configurePackage(Package $package): void
    {
        $package->name(static::$name)
            ->hasCommands($this->getCommands())
            ->hasMigrations($this->getMigrations())
            ->hasTranslations()
            ->hasViews(static::$viewNamespace);
    }

    public function packageRegistered(): void
    {
        $this->registerSnConfig();
        // 模块身份登记（ModuleRegistry 单一事实源：类反查/存在性校验/插件实例）
        ModuleRegistry::register(new Module(
            id: static::$name,
            namespace: 'Wsmallnews\\Product',
            plugin: null,
        ));

        // 多币种定价登记：商品（规格 + 附加项覆盖价）与附加项库选项。
        // 基准价（站点默认货币）所在列同时用于站点默认货币变更时的换算命令；
        // 商品主表的 price / original_price 是最低规格价的缓存列，不展示，但同样需要换算。
        PriceableRegistry::register(
            Priceable::make(ProductModel::class)
                ->label(fn (ProductModel $product): string => (string) $product->title)
                ->query(fn ($query) => $query->whereHas('variants')->oldest('id'))
                ->editQuery(fn ($query) => $query->with(['extraItems.extra']))
                ->groups([
                    PriceGroup::make('variants', '规格', [
                        new PriceField('price', '售价', column: 'price'),
                        new PriceField('original_price', '划线价', column: 'original_price'),
                    ])
                        ->rowLabel(fn (VariantModel $variant): string => implode(',', array_filter($variant->product_spec_text ?? [])) ?: '默认规格'),
                    PriceGroup::make('extraItems', '附加项覆盖价', [
                        new PriceField(
                            'price',
                            '覆盖价',
                            column: 'price_override',
                            base: fn (ExtraItemModel $item): ?Money => $item->price_override ?? $item->extra?->price,
                        ),
                    ])
                        ->query(fn ($query) => $query->whereNotNull('price_override'))
                        ->rowLabel(fn (ExtraItemModel $item): string => ($item->extra?->parent?->name ?: '') . ' / ' . ($item->extra?->name ?: '#' . $item->extra_id)),
                    PriceGroup::make(null, '缓存价格', [
                        new PriceField('price', '售价', column: 'price'),
                        new PriceField('original_price', '划线价', column: 'original_price'),
                    ])->hidden(),
                ]),
        );

        PriceableRegistry::register(
            Priceable::make(ExtraModel::class)
                ->label(fn (ExtraModel $extra): string => ($extra->parent?->name ?: '') . ' / ' . $extra->name)
                ->query(fn ($query) => $query->where('parent_id', '>', 0)->orderBy('order_column'))
                ->editQuery(fn ($query) => $query->with('parent'))
                ->groups([
                    PriceGroup::make(null, '选项价格', [
                        new PriceField('price', '价格', column: 'price'),
                    ])->rowLabel(fn (ExtraModel $extra): string => $extra->name),
                ]),
        );
    }

    /**
     * Boot the package services.
     *
     * @return void
     */
    public function packageBooted()
    {
        // 注册模型别名
        Relation::enforceMorphMap([
            'sn_product' => ProductModel::class,
            'sn_product_spec' => SpecModel::class,
            'sn_product_variant' => VariantModel::class,
            'sn_product_extra' => ExtraModel::class,
            'sn_product_extra_item' => ExtraItemModel::class,
        ]);

        $registry = $this->app->make(PermissionRegistry::class);

        $registry->register(PermissionGroup::crud(
            module: static::$name,
            key: 'product',
            label: fn (): string => __('sn-product::product.product_resource.plural_model_label'),
            abilities: ['viewAny', 'view', 'create', 'update', 'delete', 'deleteAny', 'restore', 'restoreAny', 'forceDelete', 'forceDeleteAny', 'reorder'],
        ));

        $registry->register(PermissionGroup::crud(
            module: static::$name,
            key: 'extra',
            label: fn (): string => __('sn-product::product.extra_resource.plural_model_label'),
            abilities: ['viewAny', 'view', 'create', 'update', 'delete', 'deleteAny', 'restore', 'restoreAny', 'forceDelete', 'forceDeleteAny', 'reorder'],
        ));

        $registry->register(PermissionGroup::crud(
            module: static::$name,
            key: 'product_currency_pricing',
            label: fn (): string => __('sn-product::product.currency_pricing.product_plural_model_label'),
            abilities: ['viewAny', 'view', 'update'],
        ));

        $registry->register(PermissionGroup::crud(
            module: static::$name,
            key: 'extra_currency_pricing',
            label: fn (): string => __('sn-product::product.currency_pricing.extra_plural_model_label'),
            abilities: ['viewAny', 'view', 'update'],
        ));

        // 注册 livewire 命名空间（自动发现 src/Livewire/ 下的组件：
        // sn-product::components.product.products / sn-product::components.product.product）
        Livewire::addNamespace(
            namespace: 'sn-product',
            classNamespace: 'Wsmallnews\\Product\\Livewire'
        );

        // Asset Registration
        FilamentAsset::register(
            $this->getAssets(),
            $this->getAssetPackageName()
        );

        FilamentAsset::registerScriptData(
            $this->getScriptData(),
            $this->getAssetPackageName()
        );

        // Icon Registration
        FilamentIcon::register($this->getIcons());

        // Handle Stubs
        if (app()->runningInConsole()) {
            foreach (app(Filesystem::class)->files(__DIR__ . '/../stubs/') as $file) {
                $this->publishes([
                    $file->getRealPath() => base_path("stubs/product/{$file->getFilename()}"),
                ], 'product-stubs');
            }
        }

        // 注册 Product 的定时调度动作（publish / unpublish / price_change）
        ScheduledTask::registers('sn_product', [
            [
                'action' => 'publish',
                'label' => '定时上架',
                'forms' => fn () => [],
                'handler' => fn ($task, ?array $payload): bool => $task->schedulable->update([
                    'status' => ProductStatus::Up,
                    'published_at' => $task->schedulable->published_at ?? now(),
                ]),
            ],
            [
                'action' => 'unpublish',
                'label' => '定时下架',
                'forms' => fn () => [],
                'handler' => fn ($task, ?array $payload): bool => $task->schedulable->update([
                    'status' => ProductStatus::Down,
                ]),
            ],
            [
                'action' => 'price_change',
                'label' => '定时改价',
                // TODO(money): 定时改价待统一重做——目前只按商品定价币种改主表价 + 全部变体同一价，
                // 未覆盖：多币种专属价（sn_prices）、划线价语义、与「主表价 = 最低变体价」口径的一致性、
                // 执行时商品币种已变更的情况。本段先保持可用，后续与订单币种一起处理。
                // 注册时声明自定义字段（价格 / 原价，十进制元，按商品定价币种入库）
                'forms' => fn () => [
                    TextInput::make('price')->label('促销价')->numeric()->required(),
                    TextInput::make('original_price')->label('原价')->numeric(),
                ],
                // 统一改价：SPU 价格快照 + 多规格时全部变体同步（保持「SPU 价 = 最低变体价」口径）
                'handler' => function ($task, ?array $payload): bool {
                    $product = $task->schedulable;

                    // The amount belongs to the product's own site, not to whatever context the
                    // scheduler runs in: resolve it from the row's site column.
                    $site = app(SiteRegistry::class)->get((string) $product->site);

                    if ($site === null) {
                        throw InvalidSiteException::noCurrentSite('scheduled price change of [' . $product->getKey() . ']');
                    }

                    $currency = CurrencyResolver::forSite($site)['default'];

                    $updates = array_filter([
                        'price' => isset($payload['price']) ? sn_money()->fromDecimal((string) $payload['price'], $currency) : null,
                        'original_price' => isset($payload['original_price']) ? sn_money()->fromDecimal((string) $payload['original_price'], $currency) : null,
                    ], fn ($v) => $v !== null);

                    if ($updates === []) {
                        return false;
                    }

                    $product->update($updates);

                    if ($product->spec_type !== ProductSpecType::Single) {
                        // 多规格/多单位：变体统一改价，保持「SPU 价 = 最低变体价」口径
                        $product->variants()->update($updates);
                    }

                    return true;
                },
            ],
        ]);
    }

    protected function getAssetPackageName(): ?string
    {
        return 'wsmallnews/product';
    }

    /**
     * @return array<Asset>
     */
    protected function getAssets(): array
    {
        return [
            // 详情页购买盒（本地规格选择/计价）与锚点 tab：Filament 资产管线注册（x-load 按需加载），
            // 不在组件视图内联脚本（嵌套组件内联 Alpine 经 Livewire 水合后不生效）
            AlpineComponent::make('sn-product-components-product-buy', __DIR__ . '/../resources/dist/components/product-buy.js'),
            AlpineComponent::make('sn-product-components-product-tabs', __DIR__ . '/../resources/dist/components/product-tabs.js'),
            // Css::make('product-styles', __DIR__ . '/../resources/dist/product.css')->loadedOnRequest(),
            // Js::make('product-scripts', __DIR__ . '/../resources/dist/product.js'),
        ];
    }

    /**
     * @return array<class-string>
     */
    protected function getCommands(): array
    {
        return [
            ProductInstallCommand::class,
        ];
    }

    /**
     * @return array<string>
     */
    protected function getIcons(): array
    {
        return [];
    }

    /**
     * @return array<string>
     */
    protected function getRoutes(): array
    {
        return [];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getScriptData(): array
    {
        return [];
    }

    /**
     * @return array<string>
     */
    protected function getMigrations(): array
    {
        return [
            // '2025_01_20_113316_create_sn_product_attributes_table',
            // '2025_01_20_113316_create_sn_product_unit_repositories_table',
            'create_sn_products_table',
            'create_sn_product_specs_table',
            'create_sn_product_variants_table',
            'create_sn_product_extras_table',
            'create_sn_category_product_table',
        ];
    }
}
