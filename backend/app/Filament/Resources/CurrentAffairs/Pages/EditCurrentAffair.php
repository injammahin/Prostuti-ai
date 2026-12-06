<?php

namespace App\Filament\Resources\CurrentAffairs\Pages;

use App\Filament\Resources\CurrentAffairs\CurrentAffairResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCurrentAffair extends EditRecord
{
    protected static string $resource = CurrentAffairResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
