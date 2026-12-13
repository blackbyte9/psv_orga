<?php

namespace App\Filament\Resources\Contacts\RelationManagers;

use App\Filament\Resources\Contacts\ContactResource;
use App\Models\Contact;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PartnersRelationManager extends RelationManager
{
    protected static string $relationship = 'partners';

    protected static ?string $title = 'Partner / Partnerin';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitle(fn (Contact $record): string => $record->full_name)
            ->description('Persönliche Beziehung zwischen Erwachsenen: kein gemeinsamer Haushalt, Vertrag oder offizieller Status erforderlich. Keine Übernahme von Kontaktdaten.')
            ->columns([
                TextColumn::make('full_name')->label('Name')
                    ->url(fn (Contact $record): string => ContactResource::getUrl('edit', ['record' => $record])),
                TextColumn::make('email')->label('E-Mail'),
                TextColumn::make('phone')->label('Telefon'),
            ])
            ->headerActions([
                Action::make('linkPartner')
                    ->label('Partner / Partnerin verknüpfen')
                    ->authorize(fn (): bool => Gate::allows('update', $this->getOwnerRecord()))
                    ->schema([
                        Select::make('partner_id')->label('Erwachsener Kontakt')
                            ->helperText('Volljährigkeit anhand des hinterlegten Geburtsdatums; Eltern-Kind-Beziehungen werden getrennt erfasst.')
                            ->searchable()
                            ->getSearchResultsUsing(fn (string $search): array => Contact::query()
                                ->whereKeyNot($this->getOwnerRecord()->id)
                                ->whereDate('birth_date', '<=', today()->subYears(18))
                                ->whereDoesntHave('partners', fn (Builder $query) => $query->whereKey($this->getOwnerRecord()->id))
                                ->where(fn (Builder $query) => $query->where('first_name', 'like', "%{$search}%")
                                    ->orWhere('last_name', 'like', "%{$search}%")
                                    ->orWhere('email', 'like', "%{$search}%"))
                                ->limit(50)->get()->mapWithKeys(fn (Contact $contact): array => [$contact->id => $contact->full_name])->all())
                            ->getOptionLabelUsing(fn ($value): ?string => Contact::find($value)?->full_name)
                            ->required()
                            ->exists('contacts', 'id'),
                    ])
                    ->action(function (array $data): void {
                        $owner = $this->getOwnerRecord();
                        $partner = Contact::findOrFail($data['partner_id']);
                        Gate::authorize('update', $owner);
                        Gate::authorize('update', $partner);
                        try {
                            $owner->linkPartner($partner);
                        } catch (ValidationException $exception) {
                            throw ValidationException::withMessages([
                                $this->getMountedActionSchema()->getStatePath().'.partner_id' => $exception->errors()['partner_id'],
                            ]);
                        }
                    }),
            ])
            ->recordActions([
                Action::make('unlinkPartner')->label('Beziehung beidseitig lösen')
                    ->requiresConfirmation()
                    ->authorize(fn (Contact $record): bool => Gate::allows('update', $this->getOwnerRecord()) && Gate::allows('update', $record))
                    ->action(function (Contact $record): void {
                        Gate::authorize('update', $this->getOwnerRecord());
                        Gate::authorize('update', $record);
                        $this->getOwnerRecord()->unlinkPartner($record);
                    }),
            ]);
    }
}
