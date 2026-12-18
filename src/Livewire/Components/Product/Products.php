<?php

namespace Wsmallnews\Product\Livewire\Components\Product;

use Illuminate\Support\Collection;
use Livewire\WithoutUrlPagination;
use Wsmallnews\Product\Enums\VariantStatus;
use Wsmallnews\Product\Livewire\Components\Base;
use Wsmallnews\Product\Support\Pricing;
use Wsmallnews\Product\Support\Utils;
use Wsmallnews\Support\Livewire\Concerns\CanBeContained;
use Wsmallnews\Support\Livewire\Concerns\CanPagination;
use Wsmallnews\Support\Livewire\Concerns\HasCustomRoutes;

class Products extends Base
{
    use CanBeContained;
    use CanPagination;
    use HasCustomRoutes;
    use WithoutUrlPagination;

    public Collection $products;

    public function mount()
    {
        $this->products = $this->products ?? collect([]);
    }

    protected function getCurrents()
    {
        return $this->products;
    }

    public function render()
    {
        // 内容型排序：order_column desc（新 = 大），与后台默认排序一致
        // 主图从 image JSON 列经 MediaValue 解析（mainImageUrl），无需预加载媒体关系
        $query = Utils::getProductModel()::query()
            ->siteContext($this->partition())
            ->up()
            // 列表价 = 最低可售变体在展示币种下的报价（variants.prices 预加载避免逐个反查专属价）
            ->with(['variants' => fn ($variants) => $variants->where('status', VariantStatus::Up), 'variants.prices'])
            ->orderBy('order_column', 'desc')
            ->orderBy('id', 'desc');

        $this->products = $this->withPagination($query, $this->getFingerprint());

        // 列表循环读主图：一次 whereIn 预热 path → media 缓存，渲染期零反查
        media_resolve($this->products, ['image']);

        $pricing = app(Pricing::class);

        return view('sn-product::livewire.components.product.products', [
            'paginatorLink' => $this->links,
            'displayPrices' => $this->products->mapWithKeys(fn ($product): array => [
                $product->id => $pricing->money($pricing->product($product)),
            ])->all(),
        ]);
    }

    public function getDetailUrl($product): ?string
    {
        return $this->routeUrl('detail', ['id' => $product->id]);
    }

    protected function getFingerprint(): string
    {
        return md5(serialize([
            'customRoutes' => $this->customRoutes,
            ...['site' => $this->siteKey(), 'partition' => $this->partition()],
        ]));
    }
}
