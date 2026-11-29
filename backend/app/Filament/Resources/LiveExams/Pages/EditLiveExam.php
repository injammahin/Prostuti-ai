<?php

namespace App\Filament\Resources\LiveExams\Pages;

use App\Filament\Resources\LiveExams\LiveExamResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditLiveExam extends EditRecord
{
    protected static string $resource = LiveExamResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
