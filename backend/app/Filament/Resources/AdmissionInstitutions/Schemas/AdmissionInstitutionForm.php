<?php

namespace App\Filament\Resources\AdmissionInstitutions\Schemas;

use App\Models\AdmissionInstitution;
use App\Models\AdmissionUnit;
use App\Models\User;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class AdmissionInstitutionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('University or cluster')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name_en')->label('Name (English)')->required()->maxLength(255),
                        TextInput::make('name_bn')->label('Name (বাংলা)')->required()->maxLength(255),
                        TextInput::make('short_en')->label('Short name (English)')->placeholder('DU')->maxLength(30),
                        TextInput::make('short_bn')->label('Short name (বাংলা)')->placeholder('ঢাবি')->maxLength(30),
                        TextInput::make('code')
                            ->label('Code (web address)')
                            ->helperText('Lower case, e.g. "du". Students’ saved targets use it, so do not change it later.')
                            ->required()
                            ->alphaDash()
                            ->maxLength(30)
                            ->unique(ignoreRecord: true)
                            ->dehydrateStateUsing(fn (?string $state): string => Str::lower((string) $state)),
                        Select::make('admission_type')
                            ->label('Admission')
                            ->options(AdmissionInstitution::TYPES)
                            ->default('own_test')
                            ->required(),
                        TextInput::make('official_url')->label('Official admission site')->url()->maxLength(255)->helperText('Only a link you have checked. Leave empty if unsure.'),
                        TextInput::make('total_seats')->label('Total seats')->numeric()->minValue(0),
                        TextInput::make('application_note')->label('Application dates (note)')->maxLength(255)->columnSpanFull(),
                        Textarea::make('note')->label('Note shown to students')->rows(2)->columnSpanFull(),
                        Toggle::make('is_active')->label('Show in the admission portal')->default(true),
                        TextInput::make('sort')->numeric()->default(0)->helperText('Lower comes first.'),
                    ]),

                Section::make('Units')
                    ->description('Each unit has its own admission test. Dates show to students as tentative (সম্ভাব্য) until confirmed.')
                    ->schema([
                        Repeater::make('units')
                            ->relationship()
                            ->hiddenLabel()
                            ->orderColumn('sort')
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => trim(($state['name_en'] ?? '').(filled($state['exam_date'] ?? null) ? ' · '.$state['exam_date'] : '')) ?: null)
                            ->schema([
                                Grid::make(3)->schema([
                                    TextInput::make('code')->required()->maxLength(30)->placeholder('SCIENCE or A'),
                                    TextInput::make('short')->label('Letter')->maxLength(10)->placeholder('A'),
                                    DatePicker::make('exam_date')->label('Test date')->native(false),
                                    TextInput::make('name_en')->label('Name (English)')->required()->columnSpan(2),
                                    Select::make('date_status')->label('Date is')->options(AdmissionUnit::STATUSES)->default('verify')->required(),
                                    TextInput::make('name_bn')->label('Name (বাংলা)')->required()->columnSpan(2),
                                    Select::make('groups_status')->label('Groups are')->options(AdmissionUnit::STATUSES)->default('verify')->required(),
                                ]),
                                CheckboxList::make('usual_groups')
                                    ->label('HSC groups that usually sit it (advice only, never blocks a student)')
                                    ->options(array_combine(User::HSC_GROUPS, ['Science', 'Humanities', 'Business Studies']))
                                    ->columns(3),
                                Textarea::make('covers')->label('Faculties / subjects it covers')->rows(2),
                                Textarea::make('note')->label('Note shown to students')->rows(2),
                            ]),
                    ]),

                Section::make('Universities in this cluster')
                    ->description('Only for a cluster: the universities that admit students through its shared test.')
                    ->collapsed()
                    ->schema([
                        Repeater::make('members')
                            ->relationship()
                            ->hiddenLabel()
                            ->orderColumn('sort')
                            ->columns(4)
                            ->schema([
                                TextInput::make('name_en')->label('Name (English)')->required()->columnSpan(2),
                                TextInput::make('name_bn')->label('Name (বাংলা)')->required()->columnSpan(2),
                                TextInput::make('seats')->numeric()->minValue(0),
                                TextInput::make('seats_note')->label('Seats note')->placeholder('over 450')->columnSpan(3),
                            ]),
                    ]),
            ]);
    }
}
