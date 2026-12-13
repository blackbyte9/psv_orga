<?php

namespace App\Filament\Resources\MembershipContracts\RelationManagers;

use App\Enums\MandateStatus;
use App\Models\MembershipMandate;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class MandatesRelationManager extends RelationManager
{
    protected static string $relationship = 'mandates';

    protected static ?string $title = 'Bankdaten / Mandatsnachweise';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('account_holder')->label('Kontoinhaber laut Papiermandat')
                ->helperText('Kann vom Vertragsinhaber abweichen; keine Mitgliedschaft oder Familienbeziehung erforderlich.')->maxLength(255),
            TextInput::make('iban')->label('IBAN laut Papiermandat')->maxLength(34),
            TextInput::make('bic')->label('BIC (optional)')->maxLength(11),
            TextInput::make('mandate_reference')->label('Mandatsreferenz')->maxLength(255),
            DatePicker::make('signed_at')->label('Vom Kontoinhaber unterschrieben am')->maxDate(today()),
            TextInput::make('evidence_reference')->label('Externer Belegverweis')->maxLength(255)
                ->helperText('Ablageort des unterschriebenen Papiermandats für genau diesen Vertrag und dieses Konto. Kein Upload.'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('mandate_reference')
            ->description('Entwürfe sind nicht freigegeben. Vor Freigabe muss die Verwaltung den Papiernachweis für diesen Vertrag, Kontoinhaber und dieses Konto prüfen. Geprüfte Nachweise sind unveränderlich; bei Kontowechsel alten Nachweis widerrufen und einen neuen erfassen. Keine Zahlungsabwicklung oder rechtssichere Vollprüfung.')
            ->columns([
                TextColumn::make('account_holder')->label('Kontoinhaber'),
                TextColumn::make('iban')->label('Konto (gekürzt)')
                    ->formatStateUsing(fn (?string $state): ?string => filled($state) ? '…'.substr($state, -4) : null),
                TextColumn::make('mandate_reference')->label('Mandatsreferenz'),
                TextColumn::make('signed_at')->label('Unterzeichnet')->date('d.m.Y'),
                TextColumn::make('evidence_reference')->label('Belegverweis'),
                TextColumn::make('status')->label('Status')->formatStateUsing(fn (MandateStatus $state): string => $state->label()),
                TextColumn::make('verifier.name')->label('Geprüft durch'),
                TextColumn::make('verified_at')->label('Geprüft am')->dateTime('d.m.Y H:i'),
                TextColumn::make('revoked_at')->label('Widerrufen am')->date('d.m.Y'),
            ])
            ->defaultSort('id', 'desc')
            ->headerActions([
                CreateAction::make()->label('Neuen Mandatsnachweis erfassen'),
            ])
            ->recordActions([
                ViewAction::make()->label('Nachweis / Bankdaten ansehen'),
                EditAction::make()->label('Entwurf bearbeiten'),
                DeleteAction::make()->label('Entwurf löschen'),
                Action::make('activate')->label('Papiernachweis prüfen und freigeben')
                    ->visible(fn (MembershipMandate $record): bool => $record->status === MandateStatus::Draft)
                    ->authorize(fn (): bool => Gate::allows('update', $this->getOwnerRecord()))
                    ->requiresConfirmation()
                    ->modalDescription(fn (MembershipMandate $record): string => 'Ich habe den Papiernachweis geprüft: '
                        .$record->account_holder.' hat für das Konto '.$record->iban.' und genau den Vertrag '
                        .$this->getOwnerRecord()->contract_number.' unterschrieben. Beleg: '.$record->evidence_reference
                        .'. Referenz: '.$record->mandate_reference.'.')
                    ->action(function (MembershipMandate $record, Action $action): void {
                        try {
                            $record->activate(auth()->user());
                        } catch (ValidationException $exception) {
                            Notification::make()->danger()->title('Mandat nicht freigegeben')
                                ->body(implode(' ', $exception->errors()['mandate']))->send();
                            $action->halt();
                        }

                        Notification::make()->success()->title('Papiernachweis geprüft und freigegeben')->send();
                    }),
                Action::make('revoke')->label('Widerruf erfassen')
                    ->visible(fn (MembershipMandate $record): bool => $record->status === MandateStatus::Active)
                    ->authorize(fn (): bool => Gate::allows('update', $this->getOwnerRecord()))
                    ->schema([
                        DatePicker::make('revoked_at')->label('Widerrufen am')->required()
                            ->minDate(fn (MembershipMandate $record) => $record->signed_at)->maxDate(today()),
                    ])
                    ->action(function (MembershipMandate $record, array $data, Action $action): void {
                        try {
                            $record->revoke(auth()->user(), Carbon::parse($data['revoked_at']));
                        } catch (ValidationException $exception) {
                            Notification::make()->danger()->title('Widerruf nicht gespeichert')
                                ->body(implode(' ', $exception->errors()['mandate']))->send();
                            $action->halt();
                        }

                        Notification::make()->success()->title('Widerruf gespeichert')->send();
                    }),
            ]);
    }
}
