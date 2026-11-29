<?php

namespace App\Filament\Resources\LiveExams;

use App\Filament\Resources\LiveExams\Pages\CreateLiveExam;
use App\Filament\Resources\LiveExams\Pages\EditLiveExam;
use App\Filament\Resources\LiveExams\Pages\ListLiveExams;
use App\Filament\Resources\LiveExams\Pages\ViewLiveExam;
use App\Filament\Resources\LiveExams\RelationManagers\RegistrationsRelationManager;
use App\Filament\Resources\LiveExams\RelationManagers\SubmissionsRelationManager;
use App\Models\LiveExam;
use App\Models\ModelTest;
use BackedEnum;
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
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use UnitEnum;

class LiveExamResource extends Resource
{
    protected static ?string $model = LiveExam::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Live exams';

    public static function form(Schema $schema): Schema
    {
        $defaultStart = LiveExam::defaultNextSaturdayNinePm();
        $defaultEnd = $defaultStart->copy()->addMinutes(120);
        $defaultResults = $defaultEnd->copy()->addMinutes(30);

        return $schema
            ->components([
                Section::make('Live Exam Schedule & Question Paper')
                    ->description('Schedule a national live exam, pick any Model Test for its questions, and share the registration link on social media.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label('Live exam title')
                            ->placeholder('e.g. BCS 200 Marks Weekly Live Exam')
                            ->required()
                            ->maxLength(200)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (?string $state, Set $set, ?LiveExam $record): void {
                                if ($record === null && filled($state)) {
                                    $set('slug', Str::slug($state));
                                }
                            }),
                        TextInput::make('slug')
                            ->label('Shareable registration slug')
                            ->placeholder('e.g. bcs-200-saturday-live')
                            ->helperText('Public URL: /live-exam/<slug>')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->alphaDash()
                            ->maxLength(140),
                        TextInput::make('title_bn')
                            ->label('Title (Bangla, optional)')
                            ->placeholder('e.g. সাপ্তাহিক বিসিএস ২০০ নম্বরের লাইভ পরীক্ষা')
                            ->maxLength(200),
                        Select::make('model_test_id')
                            ->label('Select Model Test (Questions & Duration)')
                            ->options(fn (): array => ModelTest::query()
                                ->orderByDesc('id')
                                ->get(['id', 'title', 'total_questions', 'total_marks', 'duration_minutes'])
                                ->mapWithKeys(fn (ModelTest $m): array => [
                                    $m->id => "{$m->title} ({$m->total_questions} Q · " . (int) $m->total_marks . " marks · {$m->duration_minutes}m)",
                                ])
                                ->all())
                            ->required()
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(function ($state, Get $get, Set $set): void {
                                if (! $state) {
                                    return;
                                }
                                $test = ModelTest::find($state);
                                if (! $test) {
                                    return;
                                }
                                $startRaw = $get('starts_at');
                                if ($startRaw) {
                                    $start = Carbon::parse($startRaw, 'Asia/Dhaka');
                                    $end = $start->copy()->addMinutes($test->duration_minutes ?: 60);
                                    $set('ends_at', $end->toDateTimeString());
                                    $set('results_at', $end->copy()->addMinutes(30)->toDateTimeString());
                                }
                            }),
                        Textarea::make('description')
                            ->label('Public description / instructions')
                            ->placeholder('Optional instructions shown on the registration page...')
                            ->rows(2)
                            ->columnSpanFull(),
                        DateTimePicker::make('starts_at')
                            ->label('Exam starts at (BD Time)')
                            ->timezone('Asia/Dhaka')
                            ->default($defaultStart)
                            ->required()
                            ->live()
                            ->afterStateUpdated(function ($state, Get $get, Set $set): void {
                                if (! $state) {
                                    return;
                                }
                                $testId = $get('model_test_id');
                                $minutes = $testId ? (ModelTest::find($testId)?->duration_minutes ?? 120) : 120;
                                $start = Carbon::parse($state, 'Asia/Dhaka');
                                $end = $start->copy()->addMinutes($minutes);
                                $set('ends_at', $end->toDateTimeString());
                                $set('results_at', $end->copy()->addMinutes(30)->toDateTimeString());
                            }),
                        DateTimePicker::make('ends_at')
                            ->label('Exam ends at (BD Time)')
                            ->timezone('Asia/Dhaka')
                            ->default($defaultEnd)
                            ->required(),
                        DateTimePicker::make('results_at')
                            ->label('Result & Rank email at (BD Time)')
                            ->helperText('Default is 30 minutes after the exam ends.')
                            ->timezone('Asia/Dhaka')
                            ->default($defaultResults)
                            ->required(),
                        Toggle::make('registration_open')
                            ->label('Registration open')
                            ->default(true),
                        Toggle::make('is_published')
                            ->label('Published')
                            ->default(true),
                    ]),

                Section::make('Confirmation Email Template (Optional)')
                    ->description('Customize the confirmation email sent immediately when a visitor registers.')
                    ->collapsed()
                    ->schema([
                        TextInput::make('custom_email_subject')
                            ->label('Custom confirmation email subject')
                            ->placeholder('Leave blank for default: Registration Confirmed: <Exam Title>')
                            ->maxLength(240),
                        Textarea::make('custom_email_body')
                            ->label('Custom message inside confirmation email')
                            ->placeholder('Write any extra instructions, syllabus highlights, or social links...')
                            ->rows(4),
                    ]),
            ]);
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
                            ->state(fn (LiveExam $record): string => rtrim((string) config('app.frontend_url'), '/') . '/live-exam/' . $record->slug)
                            ->icon('heroicon-o-link')
                            ->badge()
                            ->color('primary')
                            ->copyable()
                            ->copyMessage('Registration link copied!')
                            ->columnSpanFull(),
                        TextEntry::make('starts_at')
                            ->label('Starts (BD Time)')
                            ->timezone('Asia/Dhaka')
                            ->dateTime('D, d M Y · g:i A'),
                        TextEntry::make('ends_at')
                            ->label('Ends (BD Time)')
                            ->timezone('Asia/Dhaka')
                            ->dateTime('D, d M Y · g:i A'),
                    ]),

                Section::make('Email Automation Logs')
                    ->icon('heroicon-o-envelope')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('results_at')
                            ->label('Scheduled Result Publish (BD)')
                            ->timezone('Asia/Dhaka')
                            ->dateTime('D, d M Y · g:i A')
                            ->columnSpanFull(),
                        TextEntry::make('reminder_sent_at')
                            ->label('1-Hour Reminder Batch')
                            ->timezone('Asia/Dhaka')
                            ->dateTime('d M Y · g:i A')
                            ->badge()
                            ->color(fn ($state): string => $state ? 'success' : 'gray')
                            ->placeholder('Pending (auto 1h before)'),
                        TextEntry::make('results_sent_at')
                            ->label('Result & Rank Email Batch')
                            ->timezone('Asia/Dhaka')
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
                    ->searchable()
                    ->weight('bold')
                    ->limit(32),
                TextColumn::make('phase_badge')
                    ->label('Status')
                    ->badge()
                    ->state(fn (LiveExam $record): string => match ($record->phase()) {
                        'live' => 'LIVE NOW',
                        'upcoming' => 'Upcoming',
                        'awaiting_results' => 'Awaiting Results',
                        default => 'Completed',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'LIVE NOW' => 'danger',
                        'Upcoming' => 'info',
                        'Awaiting Results' => 'warning',
                        default => 'success',
                    }),
                TextColumn::make('modelTest.title')
                    ->label('Model Test')
                    ->limit(28),
                TextColumn::make('starts_at')
                    ->label('Starts (BD)')
                    ->timezone('Asia/Dhaka')
                    ->dateTime('D, d M Y · g:i A')
                    ->sortable(),
                TextColumn::make('share_url')
                    ->label('Registration link (click to copy)')
                    ->state(fn (LiveExam $record): string => rtrim((string) config('app.frontend_url'), '/') . '/live-exam/' . $record->slug)
                    ->copyable()
                    ->copyMessage('Registration link copied!')
                    ->wrap(),
                TextColumn::make('registrations_count')
                    ->counts('registrations')
                    ->label('Registered')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                TextColumn::make('submissions_count')
                    ->counts('submissions')
                    ->label('Joined')
                    ->badge()
                    ->color('success')
                    ->sortable(),
                IconColumn::make('is_published')
                    ->label('Live')
                    ->boolean(),
            ])
            ->defaultSort('starts_at', 'desc')
            ->recordActions([
                ViewAction::make()->label('Logs & Users'),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RegistrationsRelationManager::class,
            SubmissionsRelationManager::class,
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
