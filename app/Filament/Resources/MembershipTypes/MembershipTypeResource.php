<?php

namespace App\Filament\Resources\MembershipTypes;

use App\Enums\MembershipCategory;
use App\Filament\Resources\MembershipTypes\Pages\ManageMembershipTypes;
use App\Models\MembershipType;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class MembershipTypeResource extends Resource
{
    protected static ?string $model = MembershipType::class;

    protected static ?string $modelLabel = 'Mitgliedsart';

    protected static ?string $pluralModelLabel = 'Mitgliedsarten & Beiträge';

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCurrencyEuro;

    protected static string|UnitEnum|null $navigationGroup = 'Konfiguration';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('manage prices') ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->label('Bezeichnung')->required(),
                Select::make('category')->label('Kategorie')->options(MembershipCategory::options())->required(),
                TextInput::make('annual_fee_cents')
                    ->label('Jahresbeitrag (€)')
                    ->numeric()
                    ->minValue(0)
                    ->step(0.01)
                    ->required()
                    ->formatStateUsing(fn (?int $state): ?float => $state === null ? null : $state / 100)
                    ->dehydrateStateUsing(fn ($state): int => (int) round(((float) $state) * 100)),
                Select::make('vat_rate')
                    ->label('Umsatzsteuer')
                    ->options(['0' => 'steuerfrei (0 %)', '7' => '7 %', '19' => '19 %'])
                    ->default('0')
                    ->required(),
                Toggle::make('is_active')->label('Aktiv')->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Bezeichnung')->searchable(),
                TextColumn::make('category')->label('Kategorie')->badge(),
                TextColumn::make('annual_fee_cents')->label('Jahresbeitrag')
                    ->formatStateUsing(fn (int $state): string => number_format($state / 100, 2, ',', '.').' €'),
                TextColumn::make('vat_rate')->label('USt.')->suffix(' %'),
                IconColumn::make('is_active')->label('Aktiv')->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageMembershipTypes::route('/'),
        ];
    }
}
