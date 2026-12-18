<?php

namespace Wsmallnews\Product\Filament\Resources\Extras\Pages;

use Filament\Resources\Pages\CreateRecord;
use Wsmallnews\Product\Filament\Resources\Extras\ExtraResource;
use Wsmallnews\Support\Filament\Resources\Concerns\Pages\ForwardsResourceDataSpace;

class CreateExtra extends CreateRecord
{
    use ForwardsResourceDataSpace;

    protected static string $resource = ExtraResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // 组行落当前资源数据空间（选项行随 children 关联继承库归属，数据空间留空）
        return array_merge($data, $this->getDataSpace());
    }
}
