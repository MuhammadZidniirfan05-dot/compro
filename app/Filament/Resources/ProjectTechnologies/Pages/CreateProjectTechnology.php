<?php

namespace App\Filament\Resources\ProjectTechnologies\Pages;

use App\Filament\Resources\ProjectTechnologies\ProjectTechnologyResource;
use App\Filament\Shared\Concerns\InteractsWithSocialMediaPublishing;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;

class CreateProjectTechnology extends CreateRecord
{
    use InteractsWithSocialMediaPublishing;

    protected ?bool $hasDatabaseTransactions = true;

    protected static string $resource =
        ProjectTechnologyResource::class;

    protected static ?string $title =
        'Tambah Project Teknologi';

    /**
     * Menetapkan administrator pembuat proyek.
     */
    protected function mutateFormDataBeforeCreate(
        array $data
    ): array {

        $data['user_id'] = Filament::auth()->id();

        return $data;
    }

    /**
     * Notifikasi setelah proyek dibuat.
     */
    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Project Teknologi berhasil ditambahkan';
    }

    /**
     * Kembali ke halaman daftar proyek.
     */
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
