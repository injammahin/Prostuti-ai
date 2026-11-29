<?php

namespace App\Filament\Resources\ShareLinks;

use App\Filament\Resources\ShareLinks\Pages\CreateShareLink;
use App\Filament\Resources\ShareLinks\Pages\EditShareLink;
use App\Filament\Resources\ShareLinks\Pages\ListShareLinks;
use App\Models\Exam;
use App\Models\ShareLink;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class ShareLinkResource extends Resource
{
    protected static ?string $model = ShareLink::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShare;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Share links';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Social media share link')
                    ->description('Create a custom link to share on Facebook, WhatsApp, or Telegram. Visitors see your message, sign in with Google, and land directly on the chosen panel.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label('Headline / proposal title')
                            ->placeholder('e.g. NSI Question Bank & Full Model Test 2026')
                            ->required()
                            ->maxLength(200)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (?string $state, Set $set, ?ShareLink $record): void {
                                if ($record === null && filled($state)) {
                                    $set('slug', Str::slug($state));
                                }
                            }),
                        TextInput::make('slug')
                            ->label('Link slug')
                            ->placeholder('e.g. nsi-2026-prep')
                            ->helperText('Shareable URL will be: /go/<slug>')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->alphaDash()
                            ->maxLength(120),
                        Textarea::make('description')
                            ->label('Your message / proposal content')
                            ->placeholder('e.g. বিগত এনএসআই পরীক্ষার সকল প্রশ্ন সমাধান ও পূর্ণাঙ্গ মডেল টেস্ট ফ্রি প্র্যাকটিস করুন।')
                            ->rows(3)
                            ->columnSpanFull(),
                        Select::make('exam_slug')
                            ->label('Target exam')
                            ->options(fn (): array => Exam::query()->orderBy('id')->pluck('name', 'slug')->all())
                            ->default('nsi')
                            ->required()
                            ->searchable(),
                        Select::make('target_path')
                            ->label('Redirect panel after login')
                            ->options([
                                '/app/bcs-papers' => 'Previous Questions / Question Bank (/app/bcs-papers)',
                                '/app/model-test' => 'Model Tests (/app/model-test)',
                                '/app/practice' => 'Practice Questions (/app/practice)',
                                '/app' => 'Student Dashboard (/app)',
                                '/app/notices' => 'Job Notices (/app/notices)',
                                '/app/plan' => 'Study Routine (/app/plan)',
                            ])
                            ->default('/app/bcs-papers')
                            ->required(),
                        Toggle::make('require_login')
                            ->label('Require Google login before redirecting')
                            ->default(true),
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->limit(40),
                TextColumn::make('exam_slug')
                    ->label('Exam')
                    ->badge(),
                TextColumn::make('target_path')
                    ->label('Panel')
                    ->badge()
                    ->color('info'),
                TextColumn::make('share_url')
                    ->label('Share link (click to copy)')
                    ->state(fn (ShareLink $record): string => $record->shareUrl())
                    ->copyable()
                    ->copyMessage('Share link copied!')
                    ->limit(45),
                TextColumn::make('clicks')
                    ->numeric()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShareLinks::route('/'),
            'create' => CreateShareLink::route('/create'),
            'edit' => EditShareLink::route('/{record}/edit'),
        ];
    }
}
