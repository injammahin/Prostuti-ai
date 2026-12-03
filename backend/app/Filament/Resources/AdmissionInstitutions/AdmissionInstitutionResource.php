<?php

namespace App\Filament\Resources\AdmissionInstitutions;

use App\Filament\Resources\AdmissionInstitutions\Pages\CreateAdmissionInstitution;
use App\Filament\Resources\AdmissionInstitutions\Pages\EditAdmissionInstitution;
use App\Filament\Resources\AdmissionInstitutions\Pages\ListAdmissionInstitutions;
use App\Filament\Resources\AdmissionInstitutions\Schemas\AdmissionInstitutionForm;
use App\Filament\Resources\AdmissionInstitutions\Tables\AdmissionInstitutionsTable;
use App\Models\AdmissionInstitution;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Universities and clusters of the admission portal (/uni), with their units and cluster members.
 */
class AdmissionInstitutionResource extends Resource
{
    protected static ?string $model = AdmissionInstitution::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static string|UnitEnum|null $navigationGroup = 'University admission';

    protected static ?string $navigationLabel = 'Universities & units';

    protected static ?string $modelLabel = 'university or cluster';

    protected static ?string $pluralModelLabel = 'Universities & clusters';

    protected static ?string $recordTitleAttribute = 'name_en';

    public static function form(Schema $schema): Schema
    {
        return AdmissionInstitutionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AdmissionInstitutionsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAdmissionInstitutions::route('/'),
            'create' => CreateAdmissionInstitution::route('/create'),
            'edit' => EditAdmissionInstitution::route('/{record}/edit'),
        ];
    }
}
