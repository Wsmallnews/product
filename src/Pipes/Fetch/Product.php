<?php

namespace Wsmallnews\Product\Pipes\Fetch;

use Closure;
use Wsmallnews\Order\Contracts\Pipes\FetchPipeInterface;
use Wsmallnews\Order\Exceptions\OrderFlowException;
use Wsmallnews\Order\OrderRocket;
use Wsmallnews\Product\Enums\VariantStatus;
use Wsmallnews\Product\Models\Product as ProductModel;

/**
 * 商品取数管道：relate_items → 带模型实体的购买信息。
 *
 * 前置：按 scope 查询商品（可购买态 = 上架 + 隐藏；隐藏品可直达可买，列表不可见）
 * 后置：解析 current_variant（购买规格），供 Check/Calc/Summary 消费。
 */
class Product implements FetchPipeInterface
{
    public function fetch(OrderRocket $rocket, Closure $next): OrderRocket
    {
        // The data space is bound and validated once by the order entry (OrderFlow::forDataSpace), so it is always present here.
        $dataSpace = $rocket->getDataSpace();

        $relateItems = $rocket->getRelateItems();

        foreach ($relateItems as $key => &$buyInfo) {
            // 可购买态与详情页同口径：上架 + 隐藏（隐藏 = 不列表展示，直达链接可买）
            $product = ProductModel::query()
                ->purchasable()
                ->forSite($dataSpace['site'], $dataSpace['partition'])
                ->with(['variants', 'extraItems.extra.parent'])
                ->findOrFail($buyInfo['product_id'] ?? 0);

            $buyInfo['product'] = $product;
        }
        $rocket->setRelateItems($relateItems);

        $response = $next($rocket);

        // ============================== 后置：全部取数管道完成后解析购买规格 ==============================
        $relateItems = $rocket->getRelateItems();
        foreach ($relateItems as $key => &$buyInfo) {
            $productVariantId = (int) ($buyInfo['product_variant_id'] ?? 0);

            $buyInfo['current_variant'] = $buyInfo['product']->variants
                ->first(fn ($variant) => $variant->id === $productVariantId && $variant->status === VariantStatus::Up);

            if (blank($buyInfo['current_variant'])) {
                throw (new OrderFlowException(__('sn-product::product.pipes.variant_not_found')))
                    ->setRocket($rocket);
            }
        }
        $rocket->setRelateItems($relateItems);

        return $response;
    }
}
