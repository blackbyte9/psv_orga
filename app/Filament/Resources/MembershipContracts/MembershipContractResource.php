<?php

namespace App\Filament\Resources\MembershipContracts;

use App\Filament\Resources\MembershipContracts\Pages\CreateMembershipContract;
use App\Filament\Resources\MembershipContracts\Pages\EditMembershipContract;
use App\Filament\Resources\MembershipContracts\Pages\ListMembershipContracts;
use App\Filament\Resources\MembershipContracts\RelationManagers\MandatesRelationManager;
use App\Filament\Resources\MembershipContracts\RelationManagers\MembersRelationManager;
use App\Filament\Resources\MembershipContracts\Schemas\MembershipContractForm;
use App\Filament\Resources\MembershipContracts\Tables\MembershipContractsTable;
use App\Models\MembershipContract;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class MembershipContractResource extends Resource
{
    protected static ?string $model = MembershipContract::class;

    protected static ?string $modelLabel = 'Mitgliedsvertrag';

    protected static ?string $pluralModelLabel = 'Mitgliedsverträge';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    public static function form(Schema $schema): Schema
    {
        return MembershipContractForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MembershipContractsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            MembersRelationManager::class,
            MandatesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMembershipContracts::route('/'),
            'create' => CreateMembershipContract::route('/create'),
            'edit' => EditMembershipContract::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
