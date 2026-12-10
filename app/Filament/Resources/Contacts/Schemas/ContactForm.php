<?php

namespace App\Filament\Resources\Contacts\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ContactForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('first_name')->label('Vorname')->required(),
                TextInput::make('last_name')->label('Nachname')->required(),
                Select::make('gender')->label('Geschlecht')->options([
                    'female' => 'Weiblich',
                    'male' => 'Männlich',
                    'diverse' => 'Divers',
                ]),
                DatePicker::make('birth_date')->label('Geburtsdatum'),
                TextInput::make('email')->label('E-Mail')->email(),
                TextInput::make('phone')->label('Telefon 1')->tel(),
                TextInput::make('phone_2')->label('Telefon 2')->tel(),
                TextInput::make('street')->label('Straße, Hausnr.'),
                TextInput::make('postal_code')->label('PLZ')->maxLength(10),
                TextInput::make('city')->label('Ort'),
                TextInput::make('weight_kg')->label('Gewicht (kg)')->numeric(),
                TextInput::make('height_cm')->label('Größe (cm)')->numeric(),
                TextInput::make('riding_experience')->label('Reiterfahrung'),
                Select::make('user_id')
                    ->label('Benutzerkonto (Login)')
                    ->relationship('user', 'email')
                    ->searchable()
                    ->preload()
                    ->unique(ignoreRecord: true),
                Textarea::make('notes')->label('Notizen')->columnSpanFull(),
            ]);
    }
}
