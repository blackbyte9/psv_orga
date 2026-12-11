<?php

namespace App\Filament\Resources\Contacts\RelationManagers;

use App\Models\Contact;
use Filament\Actions\AttachAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DetachAction;
use Filament\Actions\DetachBulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class GuardiansRelationManager extends RelationManager
{
    protected static string $relationship = 'guardians';

    protected static ?string $inverseRelationship = 'dependants';

    protected static ?string $title = 'Eltern / Erziehungsberechtigte';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitle(fn (Contact $record): string => $record->full_name)
            ->columns([
                TextColumn::make('full_name')->label('Name'),
                TextColumn::make('pivot.relationship')->label('Beziehung'),
                IconColumn::make('pivot.is_legal_guardian')->label('Erziehungsberechtigt')->boolean(),
                IconColumn::make('pivot.is_household')->label('Haushalt')->boolean(),
                TextColumn::make('email')->label('E-Mail'),
                TextColumn::make('phone')->label('Telefon'),
            ])
            ->headerActions([
                AttachAction::make()
                    ->label('Elternteil verknüpfen')
                    ->recordSelectSearchColumns(['first_name', 'last_name', 'email'])
                    ->schema(fn (AttachAction $action): array => [
                        $action->getRecordSelect(),
                        Select::make('relationship')->label('Beziehung')->options([
                            'Mutter' => 'Mutter',
                            'Vater' => 'Vater',
                            'Sonstige' => 'Sonstige',
                        ]),
                        Toggle::make('is_legal_guardian')->label('Erziehungsberechtigt')->default(true),
                        Toggle::make('is_household')->label('Kind wohnt hier (Adresse/E-Mail werden übernommen)'),
                    ]),
            ])
            ->recordActions([
                DetachAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DetachBulkAction::make(),
                ]),
            ]);
    }
}
