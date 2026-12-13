<?php

namespace App\Filament\Resources\Contacts\Pages;

use App\Filament\Resources\Contacts\ContactResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Components\Attributes\Exposed;

class ListContacts extends ListRecords
{
    protected static string $resource = ContactResource::class;

    #[Exposed]
    public function applyTableFilters(): void
    {
        $this->getTableFiltersForm()->validate();

        parent::applyTableFilters();
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
