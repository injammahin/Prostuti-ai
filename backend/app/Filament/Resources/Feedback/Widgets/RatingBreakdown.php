<?php

namespace App\Filament\Resources\Feedback\Widgets;

use App\Models\Feedback;
use Filament\Widgets\ChartWidget;

/** How many 1–5 star reviews the site and the exams got. */
class RatingBreakdown extends ChartWidget
{
    protected ?string $pollingInterval = null;

    protected ?string $heading = 'Ratings by stars';

    protected ?string $maxHeight = '220px';

    protected int|string|array $columnSpan = 'full';

    protected function getData(): array
    {
        $count = fn (string $kind): array => collect(range(1, 5))
            ->map(fn (int $stars): int => Feedback::query()->where('kind', $kind)->where('rating', $stars)->count())->all();

        return [
            'datasets' => [
                ['label' => 'Site reviews', 'data' => $count('site'), 'backgroundColor' => '#f59e0b'],
                ['label' => 'After exams', 'data' => $count('exam'), 'backgroundColor' => '#2563eb'],
            ],
            'labels' => ['★ 1', '★ 2', '★ 3', '★ 4', '★ 5'],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
