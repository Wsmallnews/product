<?php

namespace Wsmallnews\Product\Filament\Resources\Products\Pages;

use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Wsmallnews\Product\Filament\Resources\Products\ProductResource;
use Wsmallnews\Support\Filament\Resources\Concerns\Pages\ForwardsResourceDataSpace;
use Wsmallnews\Support\Filament\Resources\ScheduledTasks\Widgets\ScheduledTasks as ScheduledTasksWidget;

class ViewProduct extends ViewRecord
{
    use ForwardsResourceDataSpace;

    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }

    protected function getFooterWidgets(): array
    {
        $dataSpace = static::getDataSpace();

        return [
            ScheduledTasksWidget::make([
                'site' => $dataSpace['site'],
                'moduleId' => static::getModuleId(),
                'partition' => $dataSpace['partition'],
            ]),
        ];
    }
}
