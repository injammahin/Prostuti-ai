<?php

namespace App\Filament\Resources\AdmissionInstitutions\Pages;

use App\Filament\Resources\AdmissionInstitutions\AdmissionInstitutionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAdmissionInstitution extends EditRecord
{
    protected static string $resource = AdmissionInstitutionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
