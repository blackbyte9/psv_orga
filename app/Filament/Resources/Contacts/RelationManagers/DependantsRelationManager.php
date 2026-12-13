<?php

namespace App\Filament\Resources\Contacts\RelationManagers;

use App\Filament\Resources\Contacts\ContactResource;
use App\Models\Contact;
use Filament\Actions\DetachAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DependantsRelationManager extends RelationManager
{
    protected static string $relationship = 'dependants';

    protected static ?string $inverseRelationship = 'guardians';

    protected static ?string $title = 'Kinder';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitle(fn (Contact $record): string => $record->full_name)
            ->description('Alle verknüpften Kinder, unabhängig von Haushalt und Vertrag. Neue Zuordnungen werden beim Kind unter Eltern erfasst.')
            ->columns([
                TextColumn::make('full_name')->label('Name')
                    ->url(fn (Contact $record): string => ContactResource::getUrl('edit', ['record' => $record])),
                TextColumn::make('birth_date')->label('Geburtsdatum')->date('d.m.Y'),
                TextColumn::make('pivot.relationship')->label('Eigene Beziehung zum Kind'),
                IconColumn::make('pivot.is_legal_guardian')->label('Erziehungsberechtigt')->boolean(),
                IconColumn::make('pivot.is_household')->label('Kind wohnt hier')->boolean(),
            ])
            ->recordActions([
                DetachAction::make()->label('Eltern-Kind-Zuordnung lösen')->requiresConfirmation(),
            ]);
    }
}
