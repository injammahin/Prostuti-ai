<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Website settings the admin can change without touching code.
 *
 * @property-read Schema $form
 */
class SiteSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Site settings';

    protected ?string $subheading = 'Changes go live on the website immediately.';

    protected string $view = 'filament.pages.site-settings';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(Setting::values());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Announcement bar')
                    ->description('A message shown at the top of every page — for example a new circular or exam date.')
                    ->icon(Heroicon::OutlinedMegaphone)
                    ->schema([
                        Toggle::make('announcement_enabled')
                            ->label('Show the announcement bar')
                            ->live(),
                        Textarea::make('announcement_text')
                            ->label('Message')
                            ->rows(2)
                            ->maxLength(200)
                            ->required(fn (Get $get): bool => (bool) $get('announcement_enabled'))
                            ->placeholder('e.g. 47th BCS preliminary date announced — 12 December'),
                        TextInput::make('announcement_link')
                            ->label('Link (optional)')
                            ->placeholder('/app/notices or https://…')
                            ->maxLength(255),
                        ToggleButtons::make('announcement_tone')
                            ->label('Colour')
                            ->options(['info' => 'Blue', 'success' => 'Green', 'warning' => 'Orange'])
                            ->colors(['info' => 'info', 'success' => 'success', 'warning' => 'warning'])
                            ->inline(),
                    ]),
                Section::make('New feature popup')
                    ->description('Opens in the student portal (/app) for guests and users. Each visitor sees it once; after that it never comes back on that browser.')
                    ->icon(Heroicon::OutlinedSparkles)
                    ->columns(2)
                    ->schema([
                        Toggle::make('feature_popup_enabled')
                            ->label('Show the popup')
                            ->live()
                            ->columnSpanFull(),
                        TextInput::make('feature_popup_title')
                            ->label('Title')
                            ->helperText('A new title is a new popup: everyone sees it once again. Changing only the other fields does not show it again.')
                            ->maxLength(90)
                            ->required(fn (Get $get): bool => (bool) $get('feature_popup_enabled')),
                        TextInput::make('feature_popup_badge')
                            ->label('Small label above the title (optional)')
                            ->maxLength(30),
                        Textarea::make('feature_popup_text')
                            ->label('Short description (optional)')
                            ->rows(2)
                            ->maxLength(300)
                            ->columnSpanFull(),
                        Repeater::make('feature_popup_points')
                            ->label('What is inside')
                            ->simple(TextInput::make('point')->maxLength(120)->required())
                            ->addActionLabel('Add a point')
                            ->maxItems(6)
                            ->defaultItems(0)
                            ->columnSpanFull(),
                        TextInput::make('feature_popup_button')
                            ->label('Button text')
                            ->maxLength(30)
                            ->required(fn (Get $get): bool => filled($get('feature_popup_link'))),
                        TextInput::make('feature_popup_link')
                            ->label('Button link (optional)')
                            ->helperText('A page of this website (/app/…) or a full https:// address. Empty: the popup only has a close button.')
                            ->regex('~^(/(?!/)|https://)~')
                            ->validationMessages(['regex' => 'Start with / or https://'])
                            ->maxLength(255)
                            ->live(onBlur: true),
                    ]),
                Section::make('Exam countdown & Pro trust')
                    ->description('The countdown shows on the BCS Target, its topics and the Pro page. Use real dates only.')
                    ->icon(Heroicon::OutlinedClock)
                    ->columns(2)
                    ->schema([
                        Toggle::make('exam_countdown_enabled')
                            ->label('Show the exam countdown')
                            ->columnSpanFull(),
                        TextInput::make('exam_name')
                            ->label('Exam name')
                            ->maxLength(40)
                            ->required(),
                        DatePicker::make('exam_apply_until')
                            ->label('Last day to apply')
                            ->helperText('Hidden after this day.'),
                        DatePicker::make('exam_prelim_date')
                            ->label('Preliminary exam date')
                            ->helperText('The countdown ends on this day.'),
                        Toggle::make('exam_prelim_approx')
                            ->label('The date is not official yet')
                            ->helperText('Shows "~" before the days left. Turn off when PSC publishes the date.'),
                        TextInput::make('students_count')
                            ->label('Students preparing with you')
                            ->helperText('Shown as "৪০০+ শিক্ষার্থী আমাদের সাথে প্রস্তুতি নিচ্ছেন". 0 hides it.')
                            ->numeric()
                            ->minValue(0)
                            ->required(),
                        TextInput::make('pro_users_min')
                            ->label('Show the Pro student count from')
                            ->helperText('The real number of students with Pro now is shown once it reaches this.')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(1000)
                            ->required(),
                    ]),
                Section::make('Practice')
                    ->icon(Heroicon::OutlinedAcademicCap)
                    ->columns(2)
                    ->schema([
                        TextInput::make('daily_goal')
                            ->label('Daily goal (questions per day)')
                            ->helperText('Shown on every student\'s Home page.')
                            ->numeric()
                            ->minValue(5)
                            ->maxValue(200)
                            ->required(),
                        TextInput::make('daily_quiz_size')
                            ->label('Daily quiz length')
                            ->helperText('Questions in the public daily quiz. Applies from the next quiz.')
                            ->numeric()
                            ->minValue(5)
                            ->maxValue(30)
                            ->required(),
                    ]),
            ]);
    }

    public function save(): void
    {
        $values = $this->form->getState();
        $values['daily_goal'] = (int) $values['daily_goal'];
        $values['daily_quiz_size'] = (int) $values['daily_quiz_size'];
        $values['pro_users_min'] = (int) $values['pro_users_min'];
        $values['students_count'] = (int) $values['students_count'];

        Setting::put($values);

        Notification::make()->success()->title('Settings saved')->body('The website is updated.')->send();
    }
}
