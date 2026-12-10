<?php

namespace App\Filament\Resources\Contacts\RelationManagers;

use App\Filament\Resources\MembershipContracts\MembershipContractResource;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MembershipsRelationManager extends RelationManager
{
    protected static string $relationship = 'memberships';

    protected static ?string $title = 'Mitgliedschaften / Verträge';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('member_number')
            ->columns([
                TextColumn::make('member_number')->label('Nr.'),
                TextColumn::make('contract.contract_number')->label('Vertrag'),
                TextColumn::make('contract.holder.full_name')->label('Vertragsinhaber'),
                TextColumn::make('membershipType.name')->label('Mitgliedsart'),
                TextColumn::make('joined_at')->label('Eintritt')->date('d.m.Y'),
                TextColumn::make('left_at')->label('Austritt')->date('d.m.Y'),
            ])
            ->recordActions([
                Action::make('contract')
                    ->label('Zum Vertrag')
                    ->url(fn ($record): string => MembershipContractResource::getUrl('edit', ['record' => $record->membership_contract_id])),
            ]);
    }
}
