<?php

namespace Wsmallnews\Product\Livewire\Components\Product;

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

    public function render()
    {
        // 主图从 image JSON 列经 MediaValue 解析（media_url），不查 sn_media
        $query = Utils::getProductModel()::query()
            ->siteContext($this->partition())
            ->up()
            // 列表价 = 最低可售变体在展示币种下的报价（variants.prices 预加载避免逐个反查专属价）
            ->with(['variants' => fn ($variants) => $variants->where('status', VariantStatus::Up), 'variants.prices'])
            ->orderBy('order_column', 'desc')
            ->orderBy('id', 'desc');

        $pagination = $this->snPaginate($query);
        $products = $pagination->items;

        $pricing = app(Pricing::class);

        return view('sn-product::livewire.components.product.products', [
            'products' => $products,
            'pagination' => $pagination,
            'displayPrices' => $products->mapWithKeys(fn ($product): array => [
                $product->id => $pricing->money($pricing->product($product)),
            ])->all(),
        ]);
    }

    public function getDetailUrl($product): ?string
    {
        return $this->routeUrl('detail', ['id' => $product->id]);
    }
}
