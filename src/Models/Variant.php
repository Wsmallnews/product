<?php

namespace Wsmallnews\Product\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Wsmallnews\Media\Casts\MediaCast;
use Wsmallnews\Product\Enums\ProductSpecType;
use Wsmallnews\Product\Enums\VariantStatus;
use Wsmallnews\Support\Casts\ImplodeCast;
use Wsmallnews\Support\Casts\MoneyCast;
use Wsmallnews\Support\Models\Concerns\HasPrices;
use Wsmallnews\Support\Models\SupportModel;
use Wsmallnews\Support\Support\Utils as SupportUtils;

/**
 * A sellable combination of spec values. It is the pricing subject: its price columns hold the
 * site default currency amount, currency-specific prices live in sn_prices (HasPrices).
 */
class Variant extends SupportModel
{
    use HasPrices;

    protected $table = 'sn_product_variants';

    protected $casts = [
        'product_spec_text' => ImplodeCast::class,
        'spec_type' => ProductSpecType::class,
        'price' => MoneyCast::class,
        'original_price' => MoneyCast::class,
        'image' => MediaCast::class . ':path',
        'status' => VariantStatus::class,
    ];

    public function scopeUp($query)
    {
        return $query->where('status', VariantStatus::Up);
    }

    public function scopeDown($query)
    {
        return $query->where('status', VariantStatus::Down);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id', 'id');
    }

    /**
     * 组合中包含的规格值（子规格，parent_id > 0）。
     */
    public function specs(): BelongsToMany
    {
        return $this->belongsToMany(Spec::class, 'sn_product_spec_variants', 'variant_id', 'spec_id');
    }

    /**
     * 归属租户：面板启用租户时，Filament 的创建钩子按此关系自动关联。
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(SupportUtils::getTenantModel());
    }
}
