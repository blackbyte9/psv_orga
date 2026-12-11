<?php

namespace App\Filament\Resources\MembershipContracts\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class MembershipContractsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('contract_number')->label('Vertrag')->searchable()->sortable(),
                TextColumn::make('holder.full_name')->label('Vertragsinhaber'),
                IconColumn::make('is_family')->label('Familie')->boolean(),
                TextColumn::make('membershipType.name')->label('Vertragsart'),
                TextColumn::make('members_count')->label('Mitglieder')->counts('members'),
                TextColumn::make('starts_at')->label('Beginn')->date('d.m.Y')->sortable(),
                TextColumn::make('ends_at')->label('Ende')->date('d.m.Y')->toggleable(),
            ])
            ->defaultSort('contract_number')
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
