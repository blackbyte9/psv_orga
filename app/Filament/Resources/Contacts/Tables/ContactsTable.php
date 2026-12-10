<?php

namespace App\Filament\Resources\Contacts\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class ContactsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('last_name')->label('Nachname')->searchable()->sortable(),
                TextColumn::make('first_name')->label('Vorname')->searchable()->sortable(),
                TextColumn::make('birth_date')->label('Geburtsdatum')->date('d.m.Y')->sortable(),
                TextColumn::make('email')->label('E-Mail')->searchable(),
                TextColumn::make('city')->label('Ort')->toggleable(),
                TextColumn::make('user.email')->label('Login')->toggleable(),
            ])
            ->defaultSort('last_name')
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
