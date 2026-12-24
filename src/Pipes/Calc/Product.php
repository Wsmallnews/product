<?php

namespace Wsmallnews\Product\Pipes\Calc;

use Closure;
use Wsmallnews\Order\Contracts\Pipes\CalcPipeInterface;
use Wsmallnews\Order\Features\Fee\FeeLine;
use Wsmallnews\Order\OrderRocket;
use Wsmallnews\Product\Support\Pricing;

/** 商品计价管道（整数分口径，运算走 sn_money）：产出商品单价与订单级商品费用树。 */
class Product implements CalcPipeInterface
{
    public function calc(OrderRocket $rocket, Closure $next): OrderRocket
    {
        $relateItems = $rocket->getRelateItems();
        $currency = $rocket->getCurrency();

        $originalChildren = [];
        $productChildren = [];
        $totalOriginalProductAmount = 0;
        $totalProductAmount = 0;
        $totalNum = 0;

        foreach ($relateItems as $key => &$buyInfo) {
            $product = $buyInfo['product'];
            $currentVariant = $buyInfo['current_variant'];
            $num = (int) $buyInfo['relate_num'];

            $pricing = app(Pricing::class);
            $quote = $pricing->variant($currentVariant, $currency);
            $price = $pricing->minor($quote);
            $originalPrice = $quote?->originalPrice !== null ? sn_money()->minor($quote->originalPrice) : $price;

            $originalProductAmount = $originalPrice * $num;
            $productAmount = $price * $num;

            $buyInfo['relate_original_price'] += $originalPrice;
            $buyInfo['relate_price'] += $price;

            $buyInfo['original_product_price'] = $originalPrice;
            $buyInfo['product_price'] = $price;
            $buyInfo['original_product_amount'] = $originalProductAmount;
            $buyInfo['product_amount'] = $productAmount;
            $buyInfo['relate_weight'] = round((float) $currentVariant->weight * $num, 2);
            $buyInfo['relate_sn'] = $currentVariant->product_sn;

            $originalChildren[] = FeeLine::child($key, $originalProductAmount);
            $productChildren[] = FeeLine::child($key, $productAmount);
            $totalOriginalProductAmount += $originalProductAmount;
            $totalProductAmount += $productAmount;
            $totalNum += $num;
        }
        unset($buyInfo);
        $rocket->setRelateItems($relateItems);

        if ($productChildren !== []) {
            $rocket->addFee(FeeLine::original(
                'original_product_amount',
                $totalOriginalProductAmount,
                labelKey: 'sn-product::product.order_fields.original_product_amount',
                orderColumn: 1,
                children: $originalChildren,
            ));
            $rocket->addFee(FeeLine::relate(
                'product_amount',
                $totalProductAmount,
                labelKey: 'sn-product::product.order_fields.product_amount',
                descKey: 'sn-product::product.order_fields.desc_items',
                descParams: ['num' => $totalNum],
                orderColumn: 1,
                highLight: true,
                children: $productChildren,
            ));
        }

        return $next($rocket);
    }
}
