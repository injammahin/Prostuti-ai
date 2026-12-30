<?php

namespace App\Filament\Resources\ProPayments\Widgets;

use App\Models\BkashSms;
use App\Models\PageView;
use App\Models\ProPayment;
use App\Models\User;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ProStats extends StatsOverviewWidget
{
    protected ?string $pollingInterval = '30s';

    protected function getColumns(): int
    {
        return 5;
    }

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $month = now()->startOfMonth();
        $approved = ProPayment::query()->where('status', 'approved')->where('approved_at', '>=', $month);
        $allApproved = ProPayment::query()->where('status', 'approved');
        $waiting = ProPayment::query()->where('status', 'pending')->count();
        $visitors = PageView::query()->where('path', '/app/pro')->where('created_at', '>=', now()->subDays(30))->distinct()->count('visitor_id');
        $buyers = ProPayment::query()->where('created_at', '>=', now()->subDays(30))->distinct()->count('user_id');

        return [
            Stat::make('Pro students now', number_format(User::query()->where('pro_until', '>', now())->count()))
                ->description('Pro has not ended yet')
                ->icon(Heroicon::OutlinedStar)
                ->color('success'),
            Stat::make('Waiting for you', number_format($waiting))
                ->description(number_format(BkashSms::query()->whereNull('pro_payment_id')->count()).' bKash SMS with no claim yet')
                ->icon(Heroicon::OutlinedClock)
                ->color($waiting > 0 ? 'warning' : 'gray'),
            Stat::make('Earned this month', 'Tk '.number_format((float) (clone $approved)->sum('amount')))
                ->description(number_format((clone $approved)->count()).' payments approved')
                ->icon(Heroicon::OutlinedBanknotes)
                ->color('success'),
            Stat::make('Earned in total', 'Tk '.number_format((float) (clone $allApproved)->sum('amount')))
                ->description(number_format((clone $allApproved)->count()).' payments since the start')
                ->icon(Heroicon::OutlinedBanknotes)
                ->color('success'),
            Stat::make('Opened the Pro page', number_format($visitors))
                ->description(number_format($buyers).' sent a TrxID · last 30 days')
                ->icon(Heroicon::OutlinedEye),
        ];
    }
}
