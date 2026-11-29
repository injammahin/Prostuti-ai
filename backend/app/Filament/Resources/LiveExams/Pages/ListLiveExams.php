<?php

namespace App\Filament\Resources\LiveExams\Pages;

use App\Filament\Resources\LiveExams\LiveExamResource;
use App\Filament\Resources\LiveExams\Widgets\LiveExamStats;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLiveExams extends ListRecords
{
    protected static string $resource = LiveExamResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            LiveExamStats::class,
        ];
    }
}
