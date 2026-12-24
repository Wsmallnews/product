<?php

namespace Wsmallnews\Product\Pipes\Calc;

use Closure;
use Wsmallnews\Order\Contracts\Pipes\CalcPipeInterface;
use Wsmallnews\Order\Features\Fee\FeeLine;
use Wsmallnews\Order\OrderRocket;
use Wsmallnews\Product\Support\ExtraManager;

/** 附加项计价管道：单份加价 × 数量，产出附加项单价与订单级附加费用树。 */
class Extra implements CalcPipeInterface
{
    public function calc(OrderRocket $rocket, Closure $next): OrderRocket
    {
        $relateItems = $rocket->getRelateItems();
        $manager = new ExtraManager;

        $originalChildren = [];
        $extraChildren = [];
        $totalOriginalExtraAmount = 0;
        $totalExtraAmount = 0;

        foreach ($relateItems as $key => &$buyInfo) {
            if (empty($buyInfo['buy_extras'])) {
                continue;
            }

            $num = (int) $buyInfo['relate_num'];
            [$extraPrice, $extraTexts] = $manager->buyCalc($buyInfo['buy_extras']);
            $extraAmount = $extraPrice * $num;

            $buyInfo['relate_original_price'] += $extraPrice;
            $buyInfo['relate_price'] += $extraPrice;

            $buyInfo['original_extra_price'] = $extraPrice;
            $buyInfo['extra_price'] = $extraPrice;
            $buyInfo['original_extra_amount'] = $extraAmount;
            $buyInfo['extra_amount'] = $extraAmount;
            $buyInfo['extra_texts'] = $extraTexts;

            $originalChildren[] = FeeLine::child($key, $extraAmount);
            $extraChildren[] = FeeLine::child($key, $extraAmount);
            $totalOriginalExtraAmount += $extraAmount;
            $totalExtraAmount += $extraAmount;
        }
        unset($buyInfo);
        $rocket->setRelateItems($relateItems);

        if ($extraChildren !== []) {
            $rocket->addFee(FeeLine::original(
                'original_extra_amount',
                $totalOriginalExtraAmount,
                labelKey: 'sn-product::product.order_fields.original_extra_amount',
                orderColumn: 2,
                children: $originalChildren,
            ));
            $rocket->addFee(FeeLine::relate(
                'extra_amount',
                $totalExtraAmount,
                labelKey: 'sn-product::product.order_fields.extra_amount',
                orderColumn: 2,
                children: $extraChildren,
            ));
        }

        return $next($rocket);
    }
}
