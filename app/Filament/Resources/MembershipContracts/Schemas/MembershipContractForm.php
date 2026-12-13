<?php

namespace App\Filament\Resources\MembershipContracts\Schemas;

use App\Enums\PaymentMethod;
use App\Models\MembershipContract;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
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
                Select::make('payment_method')->label('Zahlungsart')->options(PaymentMethod::options())
                    ->placeholder('Nicht festgelegt')->helperText('Nur für Lastschrift: Bankdaten und Papiernachweis nach dem Speichern im Mandatsbereich erfassen; die Zahlungsart allein ist keine Freigabe. Bar und Überweisung benötigen kein Lastschriftmandat.'),
                TextEntry::make('direct_debit_status')->label('Lastschriftfreigabe für diesen Vertrag')
                    ->state(fn (?MembershipContract $record): string => $record?->isDirectDebitAuthorized()
                        ? 'Geprüfter aktiver Nachweis vorhanden (keine Zahlungsabwicklung)'
                        : 'Nicht freigegeben / Zahlungsart nicht Lastschrift')
                    ->visibleOn('edit'),
                Section::make('Bisherige Bank-/Mandatsangaben (keine Freigabe)')
                    ->description('Altangaben bleiben erhalten. Ohne externen Beleg und ausdrückliche Prüfung entsteht kein aktiver Mandatsnachweis. Neue Bankdaten ausschließlich im Mandatsbereich erfassen.')
                    ->visible(fn (?MembershipContract $record): bool => $record !== null
                        && collect([$record->account_holder, $record->iban, $record->bic, $record->mandate_reference, $record->mandate_signed_at])->contains(fn ($value): bool => filled($value)))
                    ->schema([
                        TextInput::make('account_holder')->label('Kontoinhaber (Altangabe)')->disabled()->dehydrated(false),
                        TextInput::make('iban')->label('IBAN (Altangabe)')->disabled()->dehydrated(false),
                        TextInput::make('bic')->label('BIC (Altangabe)')->disabled()->dehydrated(false),
                        TextInput::make('mandate_reference')->label('Mandatsreferenz (Altangabe)')->disabled()->dehydrated(false),
                        DatePicker::make('mandate_signed_at')->label('Unterschrieben am (Altangabe)')->disabled()->dehydrated(false),
                    ]),
                Textarea::make('notes')->label('Notizen')->columnSpanFull(),
            ]);
    }
}
