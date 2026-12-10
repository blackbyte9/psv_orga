<?php

namespace App\Filament\Resources\Members\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class MembersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('member_number')->label('Nr.')->searchable()->sortable(),
                TextColumn::make('last_name')->label('Nachname')->searchable()->sortable(),
                TextColumn::make('first_name')->label('Vorname')->searchable()->sortable(),
                TextColumn::make('membershipType.name')->label('Mitgliedsart')->sortable(),
                TextColumn::make('joined_at')->label('Eintritt')->date('d.m.Y')->sortable(),
                TextColumn::make('left_at')->label('Austritt')->date('d.m.Y')->toggleable(),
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
