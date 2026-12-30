<?php

namespace App\Console\Commands;

use App\Services\BkashPayments;
use App\Services\PageShell;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/** After the Pro launch price ends, every cached page is rebuilt once so blog Pro boxes show the new price. */
class ProLaunchEnded extends Command
{
    protected $signature = 'pro:launch-ended';

    protected $description = 'Rebuild cached pages once after the Pro launch price ends';

    public function handle(): int
    {
        $ends = BkashPayments::launchEnds();
        $key = 'pro-launch-ended-refreshed-'.$ends?->toDateString();
        if ($ends === null || $ends->isFuture() || Cache::has($key)) {
            return self::SUCCESS;
        }

        PageShell::refreshFromConsole();
        Cache::forever($key, true);
        $this->info('The launch price ended: pages are rebuilt with ৳'.BkashPayments::price().'.');

        return self::SUCCESS;
    }
}
