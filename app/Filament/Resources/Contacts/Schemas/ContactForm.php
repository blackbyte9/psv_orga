<?php

namespace App\Filament\Resources\Contacts\Schemas;

use App\Models\Contact;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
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
                TextInput::make('email_2')->label('E-Mail 2')->email(),
                Select::make('primary_email')->label('Haupt-E-Mail (Sammelmails)')->options([1 => 'E-Mail', 2 => 'E-Mail 2'])->default(1)->required(),
                TextInput::make('phone')->label('Telefon 1')->tel(),
                TextInput::make('phone_2')->label('Telefon 2')->tel(),
                TextInput::make('street')->label('Straße, Hausnr.'),
                TextInput::make('postal_code')->label('PLZ')->maxLength(10),
                TextInput::make('city')->label('Ort'),
                Select::make('user_id')
                    ->label('Benutzerkonto (Login)')
                    ->helperText('Leer lassen: Das Konto wird beim Speichern automatisch angelegt.')
                    ->relationship('user', 'email')
                    ->searchable()
                    ->preload()
                    ->unique(ignoreRecord: true),
                TextEntry::make('resolved_address')->label('Adresse (inkl. übernommen von Eltern)')
                    ->state(fn (?Contact $record): ?string => $record?->resolvedAddress())
                    ->visibleOn('edit'),
                TextEntry::make('resolved_emails')->label('E-Mail-Adressen (inkl. Eltern, Haupt-Mail fett)')
                    ->state(fn (?Contact $record): ?string => $record ? collect($record->resolvedEmails())->map(fn (array $e): string => ($e['is_main'] ? '★ ' : '').$e['address'].' ('.$e['source'].')')->implode(', ') : null)
                    ->visibleOn('edit'),
                TextEntry::make('resolved_phones')->label('Telefonnummern (inkl. Eltern)')
                    ->state(fn (?Contact $record): ?string => $record ? collect($record->resolvedPhones())->map(fn (array $p): string => $p['number'].' ('.$p['source'].')')->implode(', ') : null)
                    ->visibleOn('edit'),
                Textarea::make('notes')->label('Notizen')->columnSpanFull(),
            ]);
    }
}
