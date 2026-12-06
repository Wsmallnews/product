<?php

namespace Wsmallnews\Product\Filament\Resources\Products\Pages;

use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Wsmallnews\Product\Enums\ProductStatus;
use Wsmallnews\Product\Filament\Resources\Products\ProductResource;
use Wsmallnews\Product\Support\ExtraItemService;
use Wsmallnews\Product\Support\ProductSpecService;
use Wsmallnews\Support\Features\Money\CurrencyResolver;
use Wsmallnews\Support\Filament\Resources\Concerns\Pages\ForwardsResourceScope;

class EditProduct extends EditRecord
{
    use ForwardsResourceScope;

    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    /**
     * 回填表单时，从产品记录构建规格 / 变体 / 附加项编辑器 state
     * （详情内容由表单的 contentTypeGroup 通过 content 关联自动回填；
     * 附加项为双层结构：挂载行按组聚合回填）。
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        // 主表价格不是表单字段：Fill 会把记录属性（Money 对象，无法被 Livewire 序列化）带进表单状态，
        // 而价格由 ProductSpecService::save 按最低规格价同步，这里直接剔除
        unset($data['price'], $data['original_price']);

        return array_merge(
            $data,
            ProductSpecService::toFormState($this->getRecord()),
            ExtraItemService::toFormState($this->getRecord()),
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $record = $this->getRecord();

        if (in_array($data['status'], [ProductStatus::Up, ProductStatus::Hidden], true) && blank($record->published_at)) {
            $data['published_at'] = now();
        }

        // 详情内容存 morphOne 关联表（sn_contents），由表单的 contentTypeGroup 自动保存
        return ExtraItemService::strip(ProductSpecService::strip($data));
    }

    /**
     * 保存产品后，全量替换规格树 / 变体列表 / 附加项挂载（钩子由 EditRecord::save 触发）。
     */
    protected function afterSave(): void
    {
        // 使用 rawState：规格/变体字段的 visible 在脱水阶段可能被跳过，
        // 而 rawState 始终保留完整表单数据
        $state = $this->form->getRawState();

        // rawState 是脱水前的十进制串：币种必须取本资源所属站点（面板自身没有站点上下文）
        $baseCurrency = CurrencyResolver::forSite(static::getSite())['default'];

        ProductSpecService::save($this->getRecord(), $state, $baseCurrency);
        ExtraItemService::save($this->getRecord(), $state, $baseCurrency);
    }
}
