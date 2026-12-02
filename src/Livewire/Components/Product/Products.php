<?php

namespace Wsmallnews\Product\Livewire\Components\Product;

use Illuminate\Support\Collection;
use Livewire\WithoutUrlPagination;
use Wsmallnews\Product\Livewire\Components\Base;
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
            ->forScopeable($this->getScopeable())
            ->up()
            ->orderBy('order_column', 'desc')
            ->orderBy('id', 'desc');

        $this->products = $this->withPagination($query, $this->getFingerprint());

        // 列表循环读主图：一次 whereIn 预热 path → media 缓存，渲染期零反查
        media_resolve($this->products, ['image']);

        return view('sn-product::livewire.components.product.products', [
            'paginatorLink' => $this->links,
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
            ...$this->getScopeable(),
        ]));
    }
}
