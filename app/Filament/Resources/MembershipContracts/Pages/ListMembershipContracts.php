<?php

namespace App\Filament\Resources\MembershipContracts\Pages;

use App\Filament\Resources\MembershipContracts\MembershipContractResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMembershipContracts extends ListRecords
{
    protected static string $resource = MembershipContractResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
