<?php

namespace App\Filament\Resources\Contacts\RelationManagers;

use App\Filament\Resources\MembershipContracts\MembershipContractResource;
use App\Models\MembershipContract;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class HeldContractsRelationManager extends RelationManager
{
    protected static string $relationship = 'heldContracts';

    protected static ?string $title = 'Verträge als Vertragsinhaber';

    public function table(Table $table): Table
    {
        return $table
            ->description('Auch ohne eigene Mitgliedschaft sichtbar. Vertragszugehörigkeit begründet keine persönliche Beziehung oder gemeinsamen Haushalt.')
            ->columns([
                TextColumn::make('contract_number')->label('Vertrag')
                    ->url(fn (MembershipContract $record): string => MembershipContractResource::getUrl('edit', ['record' => $record])),
                IconColumn::make('is_family')->label('Familienvertrag')->boolean(),
                TextColumn::make('members.contact.full_name')->label('Personen im Vertrag')->listWithLineBreaks(),
                TextColumn::make('starts_at')->label('Beginn')->date('d.m.Y'),
                TextColumn::make('ends_at')->label('Ende')->date('d.m.Y'),
            ]);
    }
}
