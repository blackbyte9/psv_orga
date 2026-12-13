<?php

namespace App\Filament\Actions;

use App\Models\Member;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Illuminate\Support\Facades\Gate;

class MemberDepartureActions
{
    /** @return array<Action> */
    public static function make(): array
    {
        return [
            Action::make('recordDeparture')
                ->label(fn (Member $record): string => $record->left_at === null ? 'Austritt vormerken / erfassen' : 'Austritt korrigieren')
                ->authorize(fn (Member $record): bool => Gate::allows('update', $record))
                ->schema([
                    DatePicker::make('left_at')->label('Austrittsdatum')
                        ->helperText('Jahresende ist nur ein Vorschlag. Zukünftige und rückwirkende Termine sind möglich; bis einschließlich dieses Tages bleibt die Mitgliedschaft aktiv.')
                        ->default(fn (Member $record) => $record->left_at ?? today()->endOfYear()->startOfDay())
                        ->minDate(fn (Member $record) => $record->joined_at)
                        ->required(),
                ])
                ->action(function (Member $record, array $data): void {
                    Gate::authorize('update', $record);
                    $record->update(['left_at' => $data['left_at']]);
                }),
            Action::make('cancelDeparture')
                ->label('Austritt zurücknehmen')
                ->visible(fn (Member $record): bool => $record->left_at !== null)
                ->authorize(fn (Member $record): bool => Gate::allows('update', $record))
                ->requiresConfirmation()
                ->modalDescription('Nur das Austrittsdatum dieser Mitgliedschaft wird entfernt. Andere Mitglieder und der Vertrag bleiben unverändert.')
                ->action(function (Member $record): void {
                    Gate::authorize('update', $record);
                    $record->update(['left_at' => null]);
                }),
        ];
    }
}
