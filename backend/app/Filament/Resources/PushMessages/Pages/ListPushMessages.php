<?php

namespace App\Filament\Resources\PushMessages\Pages;

use App\Filament\Actions\SendPushAction;
use App\Filament\Resources\PushMessages\PushMessageResource;
use App\Filament\Resources\PushMessages\Widgets\PushStats;
use Filament\Resources\Pages\ListRecords;

class ListPushMessages extends ListRecords
{
    protected static string $resource = PushMessageResource::class;

    protected ?string $subheading = 'Notifications on phones and computers that allowed them. New notices go out by themselves to people who follow that exam; daily quiz and live exam reminders too. Each browser gets at most 3 automatic ones a day.';

    protected function getHeaderWidgets(): array
    {
        return [PushStats::class];
    }

    protected function getHeaderActions(): array
    {
        return [SendPushAction::make()];
    }
}
