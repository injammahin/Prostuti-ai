<?php

namespace App\Filament\Resources\AdEvents\Pages;

use App\Filament\Resources\AdEvents\AdEventResource;
use App\Filament\Resources\AdEvents\Widgets\AdStats;
use Filament\Resources\Pages\ListRecords;

class ListAdEvents extends ListRecords
{
    protected static string $resource = AdEventResource::class;

    protected ?string $subheading = 'Our own banners (Nexolio IT): each time one is seen on screen or clicked. Google AdSense stats are in your AdSense account.';

    protected function getHeaderWidgets(): array
    {
        return [AdStats::class];
    }
}
