<?php

namespace App\Filament\Resources\BkashSms\Pages;

use App\Filament\Resources\BkashSms\BkashSmsResource;
use Filament\Resources\Pages\ListRecords;

class ListBkashSms extends ListRecords
{
    protected static string $resource = BkashSmsResource::class;

    protected ?string $subheading = 'Money-received SMS your phone forwarded (the balance is cut out). "Nobody yet" means the sender has not typed the TrxID on the site.';
}
