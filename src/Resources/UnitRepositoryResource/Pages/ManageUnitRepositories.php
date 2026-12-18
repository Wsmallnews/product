<?php

namespace Wsmallnews\Product\Resources\UnitRepositoryResource\Pages;

use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;
use Wsmallnews\Product\Resources\UnitRepositoryResource;
use Wsmallnews\Support\Filament\Resources\Concerns\Pages\ForwardsResourceDataSpace;

class ManageUnitRepositories extends ManageRecords
{
    use ForwardsResourceDataSpace;

    protected static string $resource = UnitRepositoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->mutateFormDataUsing(function (array $data): array {
                    return array_merge($data, $this->getDataSpace());
                }),
        ];
    }
}
