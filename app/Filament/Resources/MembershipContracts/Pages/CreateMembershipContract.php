<?php

namespace App\Filament\Resources\MembershipContracts\Pages;

use App\Filament\Resources\MembershipContracts\MembershipContractResource;
use Filament\Resources\Pages\CreateRecord;

class CreateMembershipContract extends CreateRecord
{
    protected static string $resource = MembershipContractResource::class;
}
