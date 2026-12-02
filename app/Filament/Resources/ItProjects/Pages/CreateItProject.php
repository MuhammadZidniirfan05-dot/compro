<?php

namespace App\Filament\Resources\ItProjects\Pages;

use App\Filament\Resources\ItProjects\ItProjectResource;
use App\Filament\Shared\Concerns\InteractsWithSocialMediaPublishing;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;

class CreateItProject extends CreateRecord
{
    use InteractsWithSocialMediaPublishing;

    protected ?bool $hasDatabaseTransactions = true;

    protected static string $resource =
        ItProjectResource::class;

    protected static ?string $title =
        'Tambah Project IT';

    /**
     * Menetapkan administrator pengelola.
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
        return 'Project IT berhasil ditambahkan';
    }

    /**
     * Kembali ke halaman daftar proyek.
     */
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
