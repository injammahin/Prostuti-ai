<?php

namespace App\Filament\Resources\PushSubscriptions\Pages;

use App\Filament\Resources\PushMessages\Widgets\PushStats;
use App\Filament\Resources\PushSubscriptions\PushSubscriptionResource;
use Filament\Resources\Pages\ListRecords;

class ListPushSubscriptions extends ListRecords
{
    protected static string $resource = PushSubscriptionResource::class;

    protected ?string $subheading = 'Browsers that turned notifications on. Signed-in students show their name; guests are only known by their device.';

    protected function getHeaderWidgets(): array
    {
        return [PushStats::class];
    }
}
