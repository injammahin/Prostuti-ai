<?php

namespace App\Filament\Actions;

use App\Models\Notice;
use App\Models\Post;
use App\Models\PushMessage;
use App\Models\PushSubscription;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * "Send push notification": a short title, a line of text and the page it opens, to the browsers that follow the chosen
 * topics. On a notice or blog post the fields start filled in from it.
 */
class SendPushAction
{
    public static function make(string $name = 'sendPush'): Action
    {
        return Action::make($name)
            ->label('Send push notification')
            ->icon(Heroicon::OutlinedBellAlert)
            ->color('warning')
            ->modalHeading('Send a push notification')
            ->modalDescription(fn (): string => number_format(PushSubscription::query()->count()).' browsers have notifications on. Send at most 1–3 a day: too many and people turn them off.')
            ->modalSubmitActionLabel('Send now')
            ->modalWidth('xl')
            ->fillForm(fn (?Model $record): array => self::defaults($record))
            ->schema([
                TextInput::make('title')->label('Title')->required()->maxLength(120)->helperText('Shown in bold. Keep it short: about 50 characters show on a phone.'),
                Textarea::make('body')->label('Text')->required()->maxLength(180)->rows(2),
                TextInput::make('url')->label('Opens')->required()->maxLength(255)->placeholder('/notices/…  or  /blog/…')->rule('regex:#^/#')->helperText('A page of this site, starting with /.'),
                CheckboxList::make('topics')->label('Send to')->required()->columns(2)
                    ->options(['all' => 'Everyone', ...collect(PushSubscription::TOPICS)->map(fn (array $topic): string => "{$topic[0]} · {$topic[1]}")->all()])
                    ->helperText('People who follow any of the ticked topics. "Everyone" ignores the rest.'),
            ])
            ->action(function (array $data, ?Model $record): void {
                $message = PushMessage::query()->create([
                    ...$data,
                    'topics' => array_values($data['topics']),
                    'automatic' => false,
                    'source_type' => $record ? Str::snake(class_basename($record)) : null,
                    'source_id' => $record?->getKey(),
                    'created_by' => auth()->id(),
                ]);
                $message->sendAfterResponse();

                Notification::make()->success()->title('Sending now')->body('It goes out in the background. See how it did under Website → Push notifications.')->send();
            });
    }

    /**
     * @return array<string, mixed>
     */
    private static function defaults(?Model $record): array
    {
        return match (true) {
            $record instanceof Notice => [
                'title' => Str::limit($record->title_bn ?: $record->title, 120),
                'body' => Str::limit((string) ($record->summary_bn ?: $record->summary), 180),
                'url' => "/notices/{$record->slug}",
                'topics' => [in_array($record->category, ['govt', 'autonomous', 'others'], true) || blank($record->category) ? 'govt' : $record->category],
            ],
            $record instanceof Post => [
                'title' => Str::limit($record->title, 120),
                'body' => Str::limit((string) $record->excerpt, 180),
                'url' => "/blog/{$record->slug}",
                'topics' => ['all'],
            ],
            default => ['topics' => ['all']],
        };
    }

    /** Only for something visitors can open. */
    public static function visibleFor(): Closure
    {
        return fn (Model $record): bool => (bool) $record->is_published;
    }
}
