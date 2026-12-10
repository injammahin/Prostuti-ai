<?php

namespace App\Filament\Resources\PushMessages\Widgets;

use App\Models\PushMessage;
use App\Models\PushSubscription;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PushStats extends StatsOverviewWidget
{
    protected ?string $pollingInterval = '60s';

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $topics = collect(PushSubscription::TOPICS)
            ->map(fn (array $topic, string $key): array => [$topic[0], PushSubscription::query()->whereJsonContains('topics', $key)->count()])
            ->sortByDesc(1)
            ->filter(fn (array $topic): bool => $topic[1] > 0)
            ->take(4)
            ->map(fn (array $topic): string => "{$topic[0]} {$topic[1]}")
            ->implode(' · ');
        $week = PushMessage::query()->where('sent_at', '>=', now()->subDays(7));
        $sent = (int) (clone $week)->sum('sent');
        $opened = (int) (clone $week)->sum('clicks');
        $ready = filled(config('services.webpush.public_key')) && filled(config('services.webpush.private_key'));

        return [
            Stat::make('Browsers with notifications on', number_format(PushSubscription::query()->count()))
                ->description('+'.number_format(PushSubscription::query()->where('created_at', '>=', now()->subDays(7))->count()).' this week')
                ->icon(Heroicon::OutlinedDevicePhoneMobile)
                ->color('success'),
            Stat::make('Most followed', $topics ?: '—')
                ->icon(Heroicon::OutlinedTag),
            Stat::make('Sent · opened (7 days)', number_format($sent).' · '.number_format($opened))
                ->description($sent ? round($opened / $sent * 100, 1).'% opened' : 'Nothing sent yet')
                ->icon(Heroicon::OutlinedCursorArrowRays)
                ->color('primary'),
            Stat::make('Status', $ready ? 'Ready' : 'Keys missing')
                ->description($ready ? 'VAPID keys are set' : 'Run php artisan push:vapid and add the keys to .env')
                ->icon($ready ? Heroicon::OutlinedCheckCircle : Heroicon::OutlinedExclamationTriangle)
                ->color($ready ? 'success' : 'danger'),
        ];
    }
}
