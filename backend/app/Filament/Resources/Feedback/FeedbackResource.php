<?php

namespace App\Filament\Resources\Feedback;

use App\Filament\Resources\Feedback\Pages\ListFeedback;
use App\Filament\Resources\Feedback\Tables\FeedbackTable;
use App\Models\Feedback;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class FeedbackResource extends Resource
{
    protected static ?string $model = Feedback::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    protected static string|UnitEnum|null $navigationGroup = 'Students & activity';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Reviews & feedback';

    protected static ?string $modelLabel = 'review';

    protected static ?string $pluralModelLabel = 'Reviews & feedback';

    protected static ?string $slug = 'reviews';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $new = Feedback::query()->where('status', 'new')->whereNotNull('message')->count();

        return $new ? (string) $new : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'New messages';
    }

    public static function table(Table $table): Table
    {
        return FeedbackTable::configure($table);
    }

    /** "★★★★☆" for a rating of 4. */
    public static function stars(?int $rating): string
    {
        return $rating ? str_repeat('★', $rating).str_repeat('☆', 5 - $rating) : '—';
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFeedback::route('/'),
        ];
    }
}
