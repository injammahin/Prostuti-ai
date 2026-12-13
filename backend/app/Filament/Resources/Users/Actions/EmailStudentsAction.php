<?php

namespace App\Filament\Resources\Users\Actions;

use App\Jobs\SendEmailCampaign;
use App\Mail\CampaignMail;
use App\Models\EmailCampaign;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;

/**
 * "Send email" on the Students list: write (or pick a ready-made or earlier) email with a button, and send it to the
 * selected students. A test goes only to the admin first, if asked.
 */
class EmailStudentsAction
{
    /**
     * @param  'users'|'subscribers'  $audience
     */
    public static function make(string $audience = 'users'): BulkAction
    {
        $who = $audience === 'subscribers' ? 'subscriber' : 'student';

        return BulkAction::make('email')
            ->label('Send email')
            ->icon(Heroicon::OutlinedEnvelope)
            ->color('primary')
            ->modalHeading(fn (Collection $records): string => 'Email '.$records->count()." selected {$who}".($records->count() === 1 ? '' : 's'))
            ->modalDescription($audience === 'subscribers'
                ? 'Subscribers have no name, so {name} becomes “শিক্ষার্থী”. Subscribers who unsubscribed are skipped.'
                : 'Write {name} anywhere to put in each student\'s first name. Students who unsubscribed are skipped.')
            ->modalSubmitActionLabel('Send')
            ->modalWidth('2xl')
            ->deselectRecordsAfterCompletion()
            ->schema([
                Select::make('template')
                    ->label('Start from')
                    ->placeholder('Blank email')
                    ->options(fn (): array => [
                        'Ready-made' => Arr::mapWithKeys(EmailCampaign::PRESETS, fn (array $preset, string $key): array => ["preset:{$key}" => $preset['label']]),
                        'Sent before' => EmailCampaign::query()->latest()->limit(15)->get()
                            ->mapWithKeys(fn (EmailCampaign $c): array => ["campaign:{$c->id}" => $c->created_at->format('j M').' · '.$c->subject])->all(),
                    ])
                    ->live()
                    ->afterStateUpdated(function (?string $state, Set $set): void {
                        $fields = self::template($state);
                        foreach (['subject', 'heading', 'body', 'button_text', 'button_url'] as $field) {
                            $set($field, $fields[$field] ?? null);
                        }
                    }),
                TextInput::make('subject')->label('Email subject')->required()->maxLength(150),
                TextInput::make('heading')->label('Heading inside the email')->required()->maxLength(200),
                Textarea::make('body')->label('Message')->required()->rows(6)->helperText('Leave an empty line between paragraphs.'),
                TextInput::make('button_text')->label('Button text')->maxLength(80)->requiredWith('button_url'),
                TextInput::make('button_url')->label('Button link')->maxLength(500)->requiredWith('button_text')
                    ->placeholder('/current-affairs  or  https://…')
                    ->helperText('A site page like /current-affairs/week/2026-11-29, or any full link.')
                    ->rule('regex:#^(/|https?://)#'),
                Toggle::make('test_only')->label("Send a test to me only (not to {$who}s)")->default(true),
            ])
            ->action(function (Collection $records, array $data, BulkAction $action) use ($audience, $who): void {
                $content = Arr::only($data, ['subject', 'heading', 'body', 'button_text', 'button_url']);

                if ($data['test_only']) {
                    $admin = auth()->user();
                    Mail::to($admin->email)->send(new CampaignMail(new EmailCampaign($content), $admin));
                    Notification::make()->success()->title("Test sent to {$admin->email}")->body('Check it, then send again with the test switch off.')->send();
                    $action->halt();
                }

                $campaign = EmailCampaign::query()->create([...$content, 'recipients' => $records->count(), 'sent_by' => auth()->id()]);
                SendEmailCampaign::dispatch($campaign->id, $records->modelKeys(), $audience)->afterResponse();

                Notification::make()->success()
                    ->title("Sending to {$records->count()} {$who}s")
                    ->body('It goes out in the background. See the results in Students & activity → Email campaigns.')
                    ->send();
            });
    }

    /**
     * @return array<string, string|null>
     */
    private static function template(?string $choice): array
    {
        [$kind, $key] = array_pad(explode(':', (string) $choice, 2), 2, null);

        return match ($kind) {
            'preset' => EmailCampaign::PRESETS[$key] ?? [],
            'campaign' => EmailCampaign::query()->find($key)?->only(['subject', 'heading', 'body', 'button_text', 'button_url']) ?? [],
            default => [],
        };
    }
}
