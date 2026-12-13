<?php

namespace App\Filament\Resources\Contacts\Tables;

use App\Models\Contact;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ContactsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with('user.roles')
                ->withExists(['memberships', 'heldContracts', 'guardians', 'dependants'])
                ->withMin('memberships', 'joined_at'))
            ->columns([
                TextColumn::make('last_name')->label('Nachname')->searchable()->sortable(),
                TextColumn::make('first_name')->label('Vorname')->searchable()->sortable(),
                TextColumn::make('birth_date')->label('Geburtsdatum')->date('d.m.Y')->sortable(),
                TextColumn::make('email')->label('E-Mail')->searchable()->toggleable(),
                TextColumn::make('city')->label('Ort')->toggleable(),
                TextColumn::make('user.email')->label('Login')->toggleable(),
                IconColumn::make('has_contract')->label('Mit Vertrag')->boolean()
                    ->state(fn (Contact $record): bool => $record->memberships_exists || $record->held_contracts_exists)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('user.roles.name')->label('Benutzerrollen')->listWithLineBreaks()
                    ->placeholder('Keine Rolle / kein Konto')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('age')->label('Alter (volle Jahre)')
                    ->state(fn (Contact $record): ?int => $record->birth_date === null ? null : (int) $record->birth_date->diffInYears(today()))
                    ->placeholder('Unbekannt')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('memberships_min_joined_at')->label('Frühester Eintritt')->date('d.m.Y')
                    ->sortable()->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('guardians_exists')->label('Mit Eltern')->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('dependants_exists')->label('Mit Kindern')->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('last_name')
            ->filters([
                TrashedFilter::make(),
                TernaryFilter::make('has_contract')->label('Vertragszuordnung')
                    ->trueLabel('Mit Vertrag')->falseLabel('Ohne Vertrag')
                    ->queries(
                        true: fn (Builder $query) => $query->where(fn (Builder $query) => $query
                            ->whereHas('memberships')->orWhereHas('heldContracts')),
                        false: fn (Builder $query) => $query->whereDoesntHave('memberships')->whereDoesntHave('heldContracts'),
                    ),
                SelectFilter::make('user_roles')->label('Benutzerrolle')
                    ->relationship('user.roles', 'name', fn (Builder $query) => $query->where('guard_name', 'web'))
                    ->multiple()->searchable()->preload(),
                Filter::make('age')->label('Alter')
                    ->schema([
                        Select::make('operator')->label('Altersvergleich')
                            ->options(['>' => 'Größer als (>)', '<' => 'Kleiner als (<)'])->default('>')->requiredWith('years'),
                        TextInput::make('years')->label('Alter in vollen Jahren')
                            ->integer()->minValue(0)->maxValue(today()->year - 1),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        if (blank($data['years'] ?? null)) {
                            return $query;
                        }

                        return ($data['operator'] ?? '>') === '<'
                            ? $query->whereDate('birth_date', '>', today()->subYearsNoOverflow((int) $data['years']))
                                ->whereDate('birth_date', '<=', today())
                            : $query->whereDate('birth_date', '<=', today()->subYearsNoOverflow(((int) $data['years']) + 1));
                    })
                    ->indicateUsing(fn (array $data): ?string => filled($data['years'] ?? null)
                        ? 'Alter (volle Jahre) '.($data['operator'] ?? '>').' '.$data['years'] : null),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
