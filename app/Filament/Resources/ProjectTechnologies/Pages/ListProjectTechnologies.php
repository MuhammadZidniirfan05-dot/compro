<?php

namespace App\Filament\Resources\ProjectTechnologies\Pages;

use App\Filament\Resources\ProjectTechnologies\ProjectTechnologyResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListProjectTechnologies extends ListRecords
{
    protected static string $resource =
        ProjectTechnologyResource::class;

    protected static ?string $title =
        'Project Teknologi';

    /**
     * Aksi pada bagian header halaman.
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Project Teknologi'),
        ];
    }
}
