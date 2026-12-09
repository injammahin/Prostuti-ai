<?php

namespace App\Filament\Resources\SearchLogs\Pages;

use App\Filament\Resources\SearchLogs\SearchLogResource;
use App\Filament\Resources\SearchLogs\Widgets\SearchStats;
use Filament\Resources\Pages\ListRecords;

class ListSearchLogs extends ListRecords
{
    protected static string $resource = SearchLogResource::class;

    protected ?string $subheading = 'What visitors type into the search boxes. "No results" shows what people look for and the site does not have yet.';

    protected function getHeaderWidgets(): array
    {
        return [SearchStats::class];
    }
}
