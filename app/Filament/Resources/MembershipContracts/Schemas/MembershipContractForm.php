<?php

namespace App\Filament\Resources\MembershipContracts\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class MembershipContractForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('contract_number')->label('Vertragsnummer')->required()->unique(ignoreRecord: true),
                Select::make('holder_id')
                    ->label('Vertragsinhaber (Kontakt)')
                    ->relationship('holder', 'last_name')
                    ->getOptionLabelFromRecordUsing(fn ($record): string => $record->full_name)
                    ->searchable(['first_name', 'last_name', 'email'])
                    ->preload()
                    ->required(),
                Select::make('membership_type_id')->label('Vertragsart (Mitgliedsart / Beitrag)')->relationship('membershipType', 'name', fn ($query) => $query->where('is_active', true))->searchable()->preload(),
                Toggle::make('is_family')->label('Familienmitgliedschaft'),
                DatePicker::make('starts_at')->label('Vertragsbeginn')->required(),
                DatePicker::make('ends_at')->label('Vertragsende'),
                TextInput::make('account_holder')->label('Kontoinhaber'),
                TextInput::make('iban')->label('IBAN')->maxLength(34),
                TextInput::make('bic')->label('BIC')->maxLength(11),
                TextInput::make('mandate_reference')->label('SEPA-Mandatsreferenz'),
                DatePicker::make('mandate_signed_at')->label('SEPA-Mandat unterschrieben am'),
                Textarea::make('notes')->label('Notizen')->columnSpanFull(),
            ]);
    }
}
