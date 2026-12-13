<?php

namespace App\Filament\Resources\MembershipTypes\Pages;

use App\Filament\Resources\MembershipTypes\MembershipTypeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageMembershipTypes extends ManageRecords
{
    protected static string $resource = MembershipTypeResource::class;

    public function getSubheading(): ?string
    {
        return 'Bestehende Kategorien, Jahresbeiträge, Umsatzsteuer und Aktivierung pflegen. Keine automatische Familienbeitragsberechnung.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
