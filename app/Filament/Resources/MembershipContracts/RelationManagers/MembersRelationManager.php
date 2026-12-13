<?php

namespace App\Filament\Resources\MembershipContracts\RelationManagers;

use App\Filament\Actions\MemberDepartureActions;
use App\Models\Contact;
use App\Models\Member;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MembersRelationManager extends RelationManager
{
    protected static string $relationship = 'members';

    protected static ?string $title = 'Mitglieder im Vertrag';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('contact_id')
                    ->label('Kontakt')
                    ->relationship('contact', 'last_name')
                    ->getOptionLabelFromRecordUsing(fn (Contact $record): string => $record->full_name)
                    ->searchable(['first_name', 'last_name', 'email'])
                    ->preload()
                    ->required()
                    ->createOptionForm([
                        TextInput::make('first_name')->label('Vorname')->required(),
                        TextInput::make('last_name')->label('Nachname')->required(),
                        DatePicker::make('birth_date')->label('Geburtsdatum'),
                        TextInput::make('email')->label('E-Mail')->email(),
                    ]),
                Select::make('membership_type_id')
                    ->label('Mitgliedsart')
                    ->relationship('membershipType', 'name')
                    ->default(fn () => $this->getOwnerRecord()->membership_type_id)
                    ->required(),
                TextInput::make('member_number')->label('Mitgliedsnummer')
                    ->helperText('Leer lassen: bei Anlage automatisch vergeben, bei Bearbeitung bestehende Nummer behalten.')
                    ->maxLength(255)->unique(ignoreRecord: true),
                DatePicker::make('joined_at')->label('Eintritt')->required()
                    ->maxDate(fn (?Member $record) => $record?->left_at),
                TextEntry::make('departure')->label('Austritt (über Austrittsaktion verwalten)')
                    ->state(fn (?Member $record): string => $record?->left_at?->format('d.m.Y') ?? 'Nicht vorgemerkt')
                    ->visibleOn('edit'),
                TextInput::make('wlsb_id')->label('WLSB-ID'),
                Textarea::make('notes')->label('Notizen')->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('member_number')
            ->columns([
                TextColumn::make('member_number')->label('Nr.')->searchable(),
                TextColumn::make('contact.full_name')->label('Name'),
                TextColumn::make('membershipType.name')->label('Mitgliedsart'),
                TextColumn::make('joined_at')->label('Eintritt')->date('d.m.Y'),
                TextColumn::make('left_at')->label('Austritt')->date('d.m.Y'),
                IconColumn::make('guardian_missing')
                    ->label('Eltern fehlen')
                    ->boolean()
                    ->state(fn ($record): bool => $record->contact->isMinorOn(now()) && $record->contact->guardians()->doesntExist())
                    ->trueColor('danger')
                    ->falseIcon(''),
            ])
            ->headerActions([
                CreateAction::make()->label('Mitglied hinzufügen'),
            ])
            ->recordActions([
                EditAction::make(),
                ...MemberDepartureActions::make(),
                DeleteAction::make(),
            ]);
    }
}
