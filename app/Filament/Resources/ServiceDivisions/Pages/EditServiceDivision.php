<?php

namespace App\Filament\Resources\ServiceDivisions\Pages;

use App\Filament\Resources\ServiceDivisions\ServiceDivisionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditServiceDivision extends EditRecord
{
    protected static string $resource = ServiceDivisionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->label('Hapus'),
        ];
    }
}
