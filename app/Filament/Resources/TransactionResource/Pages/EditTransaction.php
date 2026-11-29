<?php

namespace App\Filament\Resources\TransactionResource\Pages;

use App\Filament\Resources\TransactionResource;
use App\Filament\Support\Trash;
use Filament\Resources\Pages\EditRecord;

class EditTransaction extends EditRecord
{
    protected static string $resource = TransactionResource::class;

    protected function afterSave(): void
    {
        TransactionResource::recalculateTotals($this->record);
    }

    protected function getHeaderActions(): array
    {
        return [
            ...Trash::pageActions(),
        ];
    }
}
