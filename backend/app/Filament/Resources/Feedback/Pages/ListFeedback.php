<?php

namespace App\Filament\Resources\Feedback\Pages;

use App\Filament\Resources\Feedback\FeedbackResource;
use App\Filament\Resources\Feedback\Widgets\RatingBreakdown;
use App\Filament\Resources\Feedback\Widgets\ReviewStats;
use App\Models\Feedback;
use App\Models\Setting;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListFeedback extends ListRecords
{
    protected static string $resource = FeedbackResource::class;

    protected ?string $subheading = 'What visitors and students say: site reviews from the popup, "was this page helpful?", the feedback button and ratings after exams.';

    protected function getHeaderWidgets(): array
    {
        return [ReviewStats::class, RatingBreakdown::class];
    }

    protected function getHeaderActions(): array
    {
        $asking = (bool) Setting::get('review_prompt_enabled');

        return [
            Action::make('askForReviews')
                ->label('Ask visitors for a review')
                ->icon(Heroicon::OutlinedMegaphone)
                ->color('success')
                ->visible(! $asking)
                ->requiresConfirmation()
                ->modalDescription('Visitors and students who stay 3 minutes on the site will see a popup asking them to rate bd3schools (never during a quiz, exam or practice). Everyone is asked once per round, including people who answered an earlier round.')
                ->action(function (): void {
                    Setting::put(['review_prompt_enabled' => true, 'review_prompt_round' => (int) Setting::get('review_prompt_round') + 1]);
                    Notification::make()->title('The review popup is on')->success()->send();
                }),
            Action::make('stopAsking')
                ->label('Stop asking for reviews')
                ->icon(Heroicon::OutlinedPause)
                ->color('gray')
                ->visible($asking)
                ->action(function (): void {
                    Setting::put(['review_prompt_enabled' => false]);
                    Notification::make()->title('The review popup is off')->send();
                }),
        ];
    }

    public function getTabs(): array
    {
        $count = fn (string $kind): int => Feedback::query()->where('kind', $kind)->count();

        return [
            'all' => Tab::make('All'),
            ...collect(Feedback::KINDS)->mapWithKeys(fn (string $label, string $kind): array => [
                $kind => Tab::make($label)
                    ->badge($count($kind) ?: null)
                    ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('kind', $kind)),
            ])->all(),
            'with_message' => Tab::make('With a message')
                ->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereNotNull('message')),
        ];
    }
}
