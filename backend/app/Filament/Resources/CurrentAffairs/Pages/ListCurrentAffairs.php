<?php

namespace App\Filament\Resources\CurrentAffairs\Pages;

use App\Filament\Resources\CurrentAffairs\CurrentAffairResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCurrentAffairs extends ListRecords
{
    protected static string $resource = CurrentAffairResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
