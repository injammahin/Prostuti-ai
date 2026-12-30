<?php

namespace App\Filament\Resources\LiveExams;

use App\Filament\Resources\LiveExams\Pages\CreateLiveExam;
use App\Filament\Resources\LiveExams\Pages\EditLiveExam;
use App\Filament\Resources\LiveExams\Pages\ListLiveExams;
use App\Filament\Resources\LiveExams\Pages\ViewLiveExam;
use App\Filament\Resources\LiveExams\RelationManagers\InterestsRelationManager;
use App\Filament\Resources\LiveExams\RelationManagers\RegistrationsRelationManager;
use App\Filament\Resources\LiveExams\RelationManagers\SubmissionsRelationManager;
use App\Models\LiveExam;
use App\Models\ModelTest;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use UnitEnum;

class LiveExamResource extends Resource
{
    protected static ?string $model = LiveExam::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Live exams';

    protected static ?string $modelLabel = 'live exam';

    private const TZ = 'Asia/Dhaka';

    private const DATE_FORMAT = 'D, d M Y · g:i A';

    public static function shareUrl(LiveExam|string $exam): string
    {
        $slug = $exam instanceof LiveExam ? $exam->slug : $exam;

        return rtrim((string) config('app.frontend_url'), '/').'/live-exam/'.$slug;
    }

    /** Date pickers keep their state in the app timezone (UTC) and only show it in Bangladesh time. */
    private static function stateTime(string $value): Carbon
    {
        return Carbon::parse($value, config('app.timezone'));
    }

    /** Set the start, then the end (start + the paper's duration) and the result time (end + 30 min). */
    private static function applySchedule(Carbon $start, Get $get, Set $set): void
    {
        $testId = $get('model_test_id');
        $minutes = $testId ? (ModelTest::find($testId)?->duration_minutes ?: 120) : 120;
        $start = $start->copy()->timezone(config('app.timezone'));
        $end = $start->copy()->addMinutes($minutes);

        $set('starts_at', $start->toDateTimeString());
        $set('ends_at', $end->toDateTimeString());
        $set('results_at', $end->copy()->addMinutes(30)->toDateTimeString());
    }

    private static function step(int $number, string $title): HtmlString
    {
        return new HtmlString('<span class="pa-step"><span class="pa-step-n">'.$number.'</span>'.e($title).'</span>');
    }

    public static function form(Schema $schema): Schema
    {
        $defaultStart = LiveExam::defaultNextSaturdayNinePm();
        $defaultEnd = $defaultStart->copy()->addMinutes(120);
        $defaultResults = $defaultEnd->copy()->addMinutes(30);

        $picker = fn (string $name): DateTimePicker => DateTimePicker::make($name)
            ->timezone(self::TZ)
            ->native(false)
            ->seconds(false)
            ->minutesStep(5)
            ->displayFormat('D d M, g:i A')
            ->required();

        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                Group::make([
                    Section::make(self::step(1, 'Question paper'))
                        ->description('Pick the model test whose questions, marks and time this live exam uses.')
                        ->schema([
                            Select::make('model_test_id')
                                ->hiddenLabel()
                                ->placeholder('Search and pick a model test…')
                                ->prefixIcon(Heroicon::OutlinedDocumentText)
                                ->options(fn (): array => ModelTest::query()
                                    ->orderByDesc('id')
                                    ->get(['id', 'title', 'total_questions', 'total_marks', 'duration_minutes'])
                                    ->mapWithKeys(fn (ModelTest $m): array => [
                                        $m->id => "{$m->title} — {$m->total_questions} Q · ".(int) $m->total_marks." marks · {$m->duration_minutes} min",
                                    ])
                                    ->all())
                                ->required()
                                ->searchable()
                                ->live()
                                ->helperText('The end time and result time update automatically from the test duration.')
                                ->afterStateUpdated(function ($state, Get $get, Set $set): void {
                                    if ($state && ($start = $get('starts_at'))) {
                                        self::applySchedule(self::stateTime($start), $get, $set);
                                    }
                                }),
                        ]),

                    Section::make(self::step(2, 'Name & share link'))
                        ->description('What students see on the registration page and on social media.')
                        ->columns(['default' => 1, 'md' => 2])
                        ->schema([
                            TextInput::make('title')
                                ->label('Title (English)')
                                ->placeholder('e.g. BCS 200 Marks Weekly Live Exam')
                                ->required()
                                ->maxLength(200)
                                ->live(onBlur: true)
                                ->afterStateUpdated(function (?string $state, Set $set, ?LiveExam $record): void {
                                    if ($record === null && filled($state)) {
                                        $set('slug', Str::slug($state));
                                    }
                                }),
                            TextInput::make('title_bn')
                                ->label('Title (Bangla)')
                                ->hint('Optional')
                                ->placeholder('e.g. সাপ্তাহিক বিসিএস ২০০ নম্বরের লাইভ পরীক্ষা')
                                ->maxLength(200),
                            TextInput::make('slug')
                                ->label('Link')
                                ->prefix('/live-exam/')
                                ->placeholder('bcs-200-saturday-live')
                                ->helperText('Filled in from the title. Letters, numbers and dashes only.')
                                ->required()
                                ->unique(ignoreRecord: true)
                                ->alphaDash()
                                ->maxLength(140)
                                ->live(onBlur: true)
                                ->columnSpanFull(),
                            Textarea::make('description')
                                ->label('Instructions for students')
                                ->hint('Optional')
                                ->placeholder('e.g. Syllabus: full BCS preliminary. Negative marking 0.5 per wrong answer.')
                                ->rows(3)
                                ->autosize()
                                ->columnSpanFull(),
                        ]),

                    Section::make(self::step(3, 'Schedule (Bangladesh time)'))
                        ->description('Students can start any time between the start and the end.')
                        ->afterHeader([
                            Action::make('presetTomorrow')
                                ->label('Tomorrow 9 PM')
                                ->link()
                                ->action(fn (Get $get, Set $set) => self::applySchedule(now(self::TZ)->addDay()->setTime(21, 0), $get, $set)),
                            Action::make('presetSaturday')
                                ->label('Next Saturday 9 PM')
                                ->link()
                                ->action(fn (Get $get, Set $set) => self::applySchedule(LiveExam::defaultNextSaturdayNinePm()->timezone(self::TZ), $get, $set)),
                        ])
                        ->columns(['default' => 1, 'md' => 3])
                        ->schema([
                            $picker('starts_at')
                                ->label('Starts')
                                ->default($defaultStart)
                                ->live()
                                ->afterStateUpdated(function ($state, Get $get, Set $set): void {
                                    if ($state) {
                                        self::applySchedule(self::stateTime($state), $get, $set);
                                    }
                                }),
                            $picker('ends_at')
                                ->label('Ends')
                                ->default($defaultEnd)
                                ->after('starts_at')
                                ->live()
                                ->afterStateUpdated(function ($state, Set $set): void {
                                    if ($state) {
                                        $set('results_at', self::stateTime($state)->addMinutes(30)->toDateTimeString());
                                    }
                                }),
                            $picker('results_at')
                                ->label('Results & ranks emailed')
                                ->default($defaultResults)
                                ->afterOrEqual('ends_at'),
                        ]),

                    Section::make('Confirmation email')
                        ->icon(Heroicon::OutlinedEnvelope)
                        ->description('Optional. Leave blank to send the standard confirmation email.')
                        ->collapsed()
                        ->schema([
                            TextInput::make('custom_email_subject')
                                ->label('Subject')
                                ->placeholder('Default: Registration Confirmed: <exam title>')
                                ->maxLength(240),
                            Textarea::make('custom_email_body')
                                ->label('Extra message')
                                ->placeholder('Extra instructions, syllabus highlights or social links…')
                                ->rows(4)
                                ->autosize(),
                        ]),
                ])->columnSpan(['default' => 1, 'lg' => 2]),

                Group::make([
                    Section::make('Visibility')
                        ->icon(Heroicon::OutlinedEye)
                        ->schema([
                            Toggle::make('is_published')
                                ->label('Show on the website')
                                ->helperText('Listed under Live exams and its link works.')
                                ->onIcon(Heroicon::Check)
                                ->default(true)
                                ->live(),
                            Toggle::make('registration_open')
                                ->label('Accept registrations')
                                ->helperText('Turn off to close sign-ups early.')
                                ->onIcon(Heroicon::Check)
                                ->default(true)
                                ->live(),
                        ]),
                    Section::make('Summary')
                        ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                        ->schema([
                            Html::make(fn (Get $get): HtmlString => self::summary($get)),
                        ]),
                ])->columnSpan(1)->extraAttributes(['class' => 'pa-sticky-aside']),
            ]);
    }

    /** The live "what will happen" card next to the form. */
    private static function summary(Get $get): HtmlString
    {
        $test = ($id = $get('model_test_id')) ? ModelTest::find($id) : null;
        $date = fn (?string $value): ?string => $value ? self::stateTime($value)->timezone(self::TZ)->format(self::DATE_FORMAT) : null;
        $row = fn (string $label, ?string $value, string $empty = 'Not set'): string => '<div class="pa-sum-row"><dt>'.e($label).'</dt><dd'.($value ? '' : ' class="pa-sum-empty"').'>'.e($value ?? $empty).'</dd></div>';

        $start = $get('starts_at');
        $end = $get('ends_at');
        $window = ($start && $end) ? self::stateTime($start)->diffInMinutes(self::stateTime($end)) : null;

        $chips = ($get('is_published') ? '<span class="pa-chip is-ok">Visible</span>' : '<span class="pa-chip">Hidden</span>')
            .($get('registration_open') ? '<span class="pa-chip is-ok">Registration open</span>' : '<span class="pa-chip is-warning">Registration closed</span>');

        $slug = trim((string) $get('slug'));

        return new HtmlString(
            '<div class="pa-sum">'
            .'<p class="pa-sum-title">'.e($get('title') ?: 'Untitled live exam').'</p>'
            .'<div class="pa-sum-chips">'.$chips.'</div>'
            .'<dl>'
            .$row('Paper', $test ? "{$test->total_questions} questions · ".(int) $test->total_marks." marks · {$test->duration_minutes} min" : null, 'Pick a model test')
            .$row('Starts', $date($start))
            .$row('Ends', $date($end))
            .$row('Open for', $window ? ($window >= 60 ? intdiv($window, 60).' h '.($window % 60 ? ($window % 60).' min' : '') : "{$window} min") : null)
            .$row('Results', $date($get('results_at')))
            .'</dl>'
            .($slug !== '' ? '<p class="pa-sum-link">'.e(self::shareUrl($slug)).'</p>' : '')
            .'<p class="pa-sum-note">Emails go out automatically: confirmation on sign-up, a reminder 1 hour before, and ranks at the result time.</p>'
            .'</div>'
        );
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Schedule & Question Paper')
                    ->icon('heroicon-o-calendar-days')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('title')
                            ->label('Live Exam Title')
                            ->weight('bold'),
                        TextEntry::make('modelTest.title')
                            ->label('Model Test Paper')
                            ->icon('heroicon-o-document-text'),
                        TextEntry::make('share_url')
                            ->label('Shareable Registration Link (click to copy)')
                            ->state(fn (LiveExam $record): string => self::shareUrl($record))
                            ->icon('heroicon-o-link')
                            ->badge()
                            ->color('primary')
                            ->copyable()
                            ->copyMessage('Registration link copied!')
                            ->columnSpanFull(),
                        TextEntry::make('starts_at')
                            ->label('Starts (BD Time)')
                            ->timezone(self::TZ)
                            ->dateTime(self::DATE_FORMAT),
                        TextEntry::make('ends_at')
                            ->label('Ends (BD Time)')
                            ->timezone(self::TZ)
                            ->dateTime(self::DATE_FORMAT),
                    ]),

                Section::make('Email Automation Logs')
                    ->icon('heroicon-o-envelope')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('results_at')
                            ->label('Scheduled Result Publish (BD)')
                            ->timezone(self::TZ)
                            ->dateTime(self::DATE_FORMAT)
                            ->columnSpanFull(),
                        TextEntry::make('reminder_sent_at')
                            ->label('1-Hour Reminder Batch')
                            ->timezone(self::TZ)
                            ->dateTime('d M Y · g:i A')
                            ->badge()
                            ->color(fn ($state): string => $state ? 'success' : 'gray')
                            ->placeholder('Pending (auto 1h before)'),
                        TextEntry::make('results_sent_at')
                            ->label('Result & Rank Email Batch')
                            ->timezone(self::TZ)
                            ->dateTime('d M Y · g:i A')
                            ->badge()
                            ->color(fn ($state): string => $state ? 'success' : 'gray')
                            ->placeholder('Pending (auto 30m after)'),
                        TextEntry::make('custom_email_subject')
                            ->label('Custom Confirmation Subject')
                            ->placeholder('Default confirmation subject')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('Live exam')
                    ->searchable()
                    ->weight('bold')
                    ->limit(48)
                    ->tooltip(fn (LiveExam $record): string => $record->title)
                    ->description(fn (LiveExam $record): string => Str::limit((string) $record->modelTest?->title, 44)),
                TextColumn::make('phase')
                    ->label('Status')
                    ->badge()
                    ->state(fn (LiveExam $record): string => $record->phase())
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'live' => 'Live now',
                        'upcoming' => 'Upcoming',
                        'awaiting_results' => 'Results soon',
                        default => 'Completed',
                    })
                    ->icon(fn (string $state): Heroicon => match ($state) {
                        'live' => Heroicon::Signal,
                        'upcoming' => Heroicon::OutlinedClock,
                        'awaiting_results' => Heroicon::OutlinedEnvelope,
                        default => Heroicon::OutlinedCheckCircle,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'live' => 'danger',
                        'upcoming' => 'info',
                        'awaiting_results' => 'warning',
                        default => 'success',
                    }),
                TextColumn::make('starts_at')
                    ->label('When (BD time)')
                    ->timezone(self::TZ)
                    ->dateTime('D, d M · g:i A')
                    ->description(fn (LiveExam $record): string => $record->starts_at->diffForHumans())
                    ->sortable(),
                TextColumn::make('interests_count')
                    ->counts('interests')
                    ->label('Interested')
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('registrations_count')
                    ->counts('registrations')
                    ->label('Registered')
                    ->numeric()
                    ->weight('bold')
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('submissions_count')
                    ->counts('submissions')
                    ->label('Took it')
                    ->numeric()
                    ->alignCenter()
                    ->description(fn (LiveExam $record): ?string => $record->registrations_count > 0
                        ? round($record->submissions_count / $record->registrations_count * 100).'%'
                        : null)
                    ->sortable(),
                ToggleColumn::make('is_published')
                    ->label('On site')
                    ->alignCenter(),
            ])
            ->defaultSort('starts_at', 'desc')
            ->recordUrl(fn (LiveExam $record): string => ViewLiveExam::getUrl([$record]))
            ->recordActions([
                Action::make('copyLink')
                    ->label('Copy link')
                    ->icon(Heroicon::OutlinedLink)
                    ->color('gray')
                    ->button()
                    ->size('sm')
                    ->alpineClickHandler(fn (LiveExam $record): string => 'window.navigator.clipboard.writeText('.e(json_encode(self::shareUrl($record))).'); $tooltip(\'Link copied\', { timeout: 1500 })'),
                ActionGroup::make([
                    ViewAction::make()->label('Students & logs')->icon(Heroicon::OutlinedUsers),
                    Action::make('openPage')
                        ->label('Open public page')
                        ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->url(fn (LiveExam $record): string => self::shareUrl($record), shouldOpenInNewTab: true),
                    EditAction::make(),
                    DeleteAction::make(),
                ])->tooltip('More'),
            ])
            ->emptyStateIcon(Heroicon::OutlinedTrophy)
            ->emptyStateHeading('No live exams here')
            ->emptyStateDescription('Schedule one in under a minute: pick a model test and a time.')
            ->emptyStateActions([
                CreateAction::make()->label('New live exam')->icon(Heroicon::Plus),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RegistrationsRelationManager::class,
            SubmissionsRelationManager::class,
            InterestsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLiveExams::route('/'),
            'create' => CreateLiveExam::route('/create'),
            'view' => ViewLiveExam::route('/{record}'),
            'edit' => EditLiveExam::route('/{record}/edit'),
        ];
    }
}
