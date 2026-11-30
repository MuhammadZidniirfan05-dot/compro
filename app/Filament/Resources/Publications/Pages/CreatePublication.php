<?php

namespace App\Filament\Resources\Publications\Pages;

use App\Filament\Resources\Publications\PublicationResource;
use App\Filament\Shared\Concerns\InteractsWithSocialMediaPublishing;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;

class CreatePublication extends CreateRecord
{
    use InteractsWithSocialMediaPublishing;

    protected ?bool $hasDatabaseTransactions = true;

    protected static string $resource =
        PublicationResource::class;

    protected static ?string $title =
        'Tambah Publikasi Riset';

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
     * Notifikasi setelah publikasi dibuat.
     */
    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Publikasi Riset berhasil ditambahkan';
    }

    /**
     * Kembali ke halaman daftar publikasi.
     */
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
