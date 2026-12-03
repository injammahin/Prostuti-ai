<?php

namespace App\Filament\Resources\AdmissionInstitutions\Pages;

use App\Filament\Resources\AdmissionInstitutions\AdmissionInstitutionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAdmissionInstitutions extends ListRecords
{
    protected static string $resource = AdmissionInstitutionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
