<?php

namespace App\Filament\Resources\Contacts\RelationManagers;

use App\Filament\Actions\MemberDepartureActions;
use App\Filament\Resources\MembershipContracts\MembershipContractResource;
use App\Models\Member;
use App\Models\MembershipContract;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MembershipsRelationManager extends RelationManager
{
    protected static string $relationship = 'memberships';

    protected static ?string $title = 'Mitgliedschaften / Verträge';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('membership_contract_id')
                    ->label('Mitgliedsvertrag')
                    ->relationship('contract', 'contract_number')
                    ->getOptionLabelFromRecordUsing(fn (MembershipContract $record): string => $record->contract_number.' – '.$record->holder?->full_name)
                    ->searchable(['contract_number'])
                    ->preload()
                    ->required()
                    ->createOptionForm([
                        TextInput::make('contract_number')->label('Vertragsnummer')->required()->unique('membership_contracts', 'contract_number'),
                        Select::make('holder_id')
                            ->label('Vertragsinhaber')
                            ->relationship('holder', 'last_name')
                            ->getOptionLabelFromRecordUsing(fn ($record): string => $record->full_name)
                            ->searchable(['first_name', 'last_name'])
                            ->default(fn (): int => $this->getOwnerRecord()->id)
                            ->required(),
                        Toggle::make('is_family')->label('Familienmitgliedschaft'),
                        Select::make('membership_type_id')->label('Vertragsart')->relationship('membershipType', 'name'),
                        DatePicker::make('starts_at')->label('Vertragsbeginn')->required()->default(now()),
                    ]),
                Select::make('membership_type_id')->label('Mitgliedsart')->relationship('membershipType', 'name')->required(),
                TextInput::make('member_number')->label('Mitgliedsnummer')
                    ->helperText('Leer lassen: bei Anlage automatisch vergeben, bei Bearbeitung bestehende Nummer behalten.')
                    ->maxLength(255)->unique(ignoreRecord: true),
                DatePicker::make('joined_at')->label('Eintritt')->required()
                    ->maxDate(fn (?Member $record) => $record?->left_at),
                TextEntry::make('departure')->label('Austritt (über Austrittsaktion verwalten)')
                    ->state(fn (?Member $record): string => $record?->left_at?->format('d.m.Y') ?? 'Nicht vorgemerkt')
                    ->visibleOn('edit'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('member_number')
            ->columns([
                TextColumn::make('member_number')->label('Nr.'),
                TextColumn::make('contract.contract_number')->label('Vertrag'),
                TextColumn::make('contract.holder.full_name')->label('Vertragsinhaber'),
                IconColumn::make('contract.is_family')->label('Familienvertrag')->boolean(),
                TextColumn::make('contract.members.contact.full_name')->label('Personen im selben Vertrag')->listWithLineBreaks(),
                TextColumn::make('membershipType.name')->label('Mitgliedsart'),
                TextColumn::make('joined_at')->label('Eintritt')->date('d.m.Y'),
                TextColumn::make('left_at')->label('Austritt')->date('d.m.Y'),
            ])
            ->headerActions([
                CreateAction::make()->label('Mitgliedschaft hinzufügen'),
            ])
            ->recordActions([
                EditAction::make(),
                ...MemberDepartureActions::make(),
                DeleteAction::make(),
                Action::make('contract')
                    ->label('Zum Vertrag')
                    ->url(fn ($record): string => MembershipContractResource::getUrl('edit', ['record' => $record->membership_contract_id])),
            ]);
    }
}
