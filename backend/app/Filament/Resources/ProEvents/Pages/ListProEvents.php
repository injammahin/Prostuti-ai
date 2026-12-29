<?php

namespace App\Filament\Resources\ProEvents\Pages;

use App\Filament\Resources\ProEvents\ProEventResource;
use App\Filament\Resources\ProEvents\Widgets\ProActivityStats;
use Filament\Resources\Pages\ListRecords;

class ListProEvents extends ListRecords
{
    protected static string $resource = ProEventResource::class;

    protected ?string $subheading = 'Every Pro-related action, newest first: popups seen or closed, "Get Pro" clicks on banners, blog posts and locked pages, visits to the payment page, copied numbers and sent TrxIDs. Filter by action or by logged-in students only.';

    protected function getHeaderWidgets(): array
    {
        return [ProActivityStats::class];
    }
}
