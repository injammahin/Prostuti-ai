<?php

namespace App\Filament\Resources\ProPayments\Pages;

use App\Filament\Resources\ProPayments\ProPaymentResource;
use App\Filament\Resources\ProPayments\Widgets\ProStats;
use Filament\Resources\Pages\ListRecords;

class ListProPayments extends ListRecords
{
    protected static string $resource = ProPaymentResource::class;

    protected ?string $subheading = 'Every TrxID students sent. Ones that matched a bKash SMS turned Pro on by themselves. "Waiting" ones need you: check the TrxID in your bKash app, then approve or reject. To give or end Pro by hand, open the student in Users.';

    protected function getHeaderWidgets(): array
    {
        return [ProStats::class];
    }
}
