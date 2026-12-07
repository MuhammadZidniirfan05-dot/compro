<?php

namespace App\Filament\Resources\ServiceDivisions\Pages;

use App\Filament\Resources\ServiceDivisions\ServiceDivisionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListServiceDivisions extends ListRecords
{
    protected static string $resource = ServiceDivisionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah Divisi Layanan'),
        ];
    }
}
