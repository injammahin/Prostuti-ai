<?php

namespace App\Filament\Resources\CurrentAffairs;

use App\Filament\Resources\CurrentAffairs\Pages\CreateCurrentAffair;
use App\Filament\Resources\CurrentAffairs\Pages\EditCurrentAffair;
use App\Filament\Resources\CurrentAffairs\Pages\ListCurrentAffairs;
use App\Models\CurrentAffair;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

/**
 * Weekly current affairs, added every Sunday. Each question gets its own page; each week gets a page and a blog post.
 */
class CurrentAffairResource extends Resource
{
    protected static ?string $model = CurrentAffair::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAsiaAustralia;

    protected static string|\UnitEnum|null $navigationGroup = 'Website';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Current affairs';

    protected static ?string $recordTitleAttribute = 'question';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Question')->columns(2)->columnSpanFull()->schema([
                Select::make('scope')->options(CurrentAffair::SCOPES)->required()->default('national'),
                DatePicker::make('week_start')->label('Week (any day; saved as its Sunday)')->required()->default(fn () => CurrentAffair::weekOf(now()))
                    ->dehydrateStateUsing(fn ($state) => $state ? CurrentAffair::weekOf($state)->toDateString() : null),
                Textarea::make('question')->label('Question (Bangla)')->required()->rows(2)->columnSpanFull()
                    ->helperText('Write it the way students search, e.g. "২০২৬ সালের বুকার পুরস্কার পেয়েছেন কে?"'),
                TextInput::make('answer')->label('Answer (Bangla)')->required()->maxLength(500),
                TextInput::make('topic')->maxLength(60)->placeholder('পুরস্কার, খেলা, অর্থনীতি …'),
                Textarea::make('detail')->label('Explanation (Bangla)')->required()->rows(4)->columnSpanFull(),
            ]),
            Section::make('English, date and source')->columns(2)->columnSpanFull()->collapsed()->schema([
                Textarea::make('question_en')->label('Question (English)')->rows(2),
                TextInput::make('answer_en')->label('Answer (English)')->maxLength(500),
                TextInput::make('slug')->label('Page address')->prefix('/current-affairs/')->required()->unique(ignoreRecord: true)
                    ->regex('/^[a-z0-9]+(-[a-z0-9]+)*$/')->notIn(['week'])->maxLength(120)
                    ->helperText('English words with hyphens, e.g. booker-prize-2026-winner'),
                DatePicker::make('event_date'),
                TextInput::make('source_name')->maxLength(120),
                TextInput::make('source_url')->url()->maxLength(500),
                TextInput::make('position')->numeric()->default(0),
                Toggle::make('is_published')->label('On website')->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort(fn ($query) => $query->orderByDesc('week_start')->orderBy('scope')->orderBy('position'))
            ->columns([
                TextColumn::make('week_start')->label('Week')->date('j M Y')->sortable(),
                TextColumn::make('scope')->badge()->formatStateUsing(fn (string $state): string => CurrentAffair::SCOPES[$state] ?? $state),
                TextColumn::make('question')->searchable(['question', 'answer', 'question_en'])->wrap()
                    ->description(fn (CurrentAffair $record): string => 'উত্তর: '.Str::limit($record->answer, 80)),
                ToggleColumn::make('is_published')->label('On website'),
            ])
            ->filters([
                SelectFilter::make('scope')->options(CurrentAffair::SCOPES),
            ])
            ->recordActions([
                Action::make('view')->label('View')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                    ->url(fn (CurrentAffair $record): string => rtrim(config('app.frontend_url'), '/').$record->path(), shouldOpenInNewTab: true),
                EditAction::make(),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])])
            ->emptyStateHeading('No current affairs yet');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCurrentAffairs::route('/'),
            'create' => CreateCurrentAffair::route('/create'),
            'edit' => EditCurrentAffair::route('/{record}/edit'),
        ];
    }
}
