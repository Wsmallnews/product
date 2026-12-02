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
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Wsmallnews\Product\Commands\ProductInstallCommand;
use Wsmallnews\Product\Enums\ProductSpecType;
use Wsmallnews\Product\Enums\ProductStatus;
use Wsmallnews\Product\Models\Product as ProductModel;
use Wsmallnews\Product\Models\Spec as SpecModel;
use Wsmallnews\Product\Models\Variant as VariantModel;
use Wsmallnews\Support\Facades\ScheduledTask;
use Wsmallnews\Support\Features\Modules\Module;
use Wsmallnews\Support\Features\Modules\ModuleRegistry;

class ProductServiceProvider extends PackageServiceProvider
{
    public static string $name = 'sn-product';

    public static string $viewNamespace = 'sn-product';

    public function configurePackage(Package $package): void
    {
        $package->name(static::$name)
            ->hasCommands($this->getCommands())
            ->hasConfigFile()
            ->hasMigrations($this->getMigrations())
            ->hasTranslations()
            ->hasViews(static::$viewNamespace);
    }

    public function packageRegistered(): void
    {
        // 模块身份登记（ModuleRegistry 单一事实源：类反查/存在性校验/插件实例）
        ModuleRegistry::register(new Module(
            id: static::$name,
            namespace: 'Wsmallnews\\Product',
            plugin: null,
        ));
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
        ]);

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
                // 注册时声明自定义字段（价格 / 原价）
                'forms' => fn () => [
                    TextInput::make('price')->label('促销价')->numeric()->required(),
                    TextInput::make('original_price')->label('原价')->numeric(),
                ],
                // 统一改价：SPU 价格快照 + 多规格时全部变体同步（表单十进制元，MoneyCast 转分）
                'handler' => function ($task, ?array $payload): bool {
                    $product = $task->schedulable;

                    $updates = array_filter([
                        'price' => $payload['price'] ?? null,
                        'original_price' => $payload['original_price'] ?? null,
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
