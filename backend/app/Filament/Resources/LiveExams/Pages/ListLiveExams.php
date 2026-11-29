<?php

namespace App\Filament\Resources\LiveExams\Pages;

use App\Filament\Resources\LiveExams\LiveExamResource;
use App\Filament\Resources\LiveExams\Widgets\LiveExamStats;
use App\Models\LiveExam;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListLiveExams extends ListRecords
{
    protected static string $resource = LiveExamResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New live exam')->icon(Heroicon::Plus),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            LiveExamStats::class,
        ];
    }

    /** Quick filters by lifecycle: what's coming, what's running, what's done. */
    public function getTabs(): array
    {
        $scopes = [
            'upcoming' => fn (Builder $query) => $query->where('starts_at', '>', now()),
            'live' => fn (Builder $query) => $query->where('starts_at', '<=', now())->where('ends_at', '>=', now()),
            'completed' => fn (Builder $query) => $query->where('ends_at', '<', now()),
        ];

        return [
            'all' => Tab::make('All'),
            'upcoming' => Tab::make('Upcoming')
                ->icon(Heroicon::OutlinedClock)
                ->badge(fn () => $scopes['upcoming'](LiveExam::query())->count() ?: null)
                ->modifyQueryUsing($scopes['upcoming']),
            'live' => Tab::make('Live now')
                ->icon(Heroicon::Signal)
                ->badge(fn () => $scopes['live'](LiveExam::query())->count() ?: null)
                ->badgeColor('danger')
                ->modifyQueryUsing($scopes['live']),
            'completed' => Tab::make('Finished')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->modifyQueryUsing($scopes['completed']),
        ];
    }
}
