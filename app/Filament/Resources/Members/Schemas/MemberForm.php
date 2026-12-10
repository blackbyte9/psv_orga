<?php

namespace App\Filament\Resources\Members\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class MemberForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('member_number')->label('Mitgliedsnummer')->required()->unique(ignoreRecord: true),
                TextInput::make('first_name')->label('Vorname')->required(),
                TextInput::make('last_name')->label('Nachname')->required(),
                DatePicker::make('birth_date')->label('Geburtsdatum'),
                TextInput::make('email')->label('E-Mail')->email(),
                TextInput::make('phone')->label('Telefon')->tel(),
                TextInput::make('street')->label('Straße'),
                TextInput::make('postal_code')->label('PLZ')->maxLength(10),
                TextInput::make('city')->label('Ort'),
                Select::make('membership_type_id')
                    ->label('Mitgliedsart')
                    ->relationship('membershipType', 'name')
                    ->required()
                    ->createOptionForm([
                        TextInput::make('name')->label('Name')->required()->unique(),
                        TextInput::make('annual_fee_cents')->label('Jahresbeitrag (Cent)')->numeric()->required()->default(0),
                        TextInput::make('vat_rate')->label('Umsatzsteuer (%)')->numeric()->required()->default(0),
                    ]),
                DatePicker::make('joined_at')->label('Eintritt')->required(),
                DatePicker::make('left_at')->label('Austritt'),
                TextInput::make('wlsb_id')->label('WLSB-ID'),
                Textarea::make('notes')->label('Notizen')->columnSpanFull(),
            ]);
    }
}
