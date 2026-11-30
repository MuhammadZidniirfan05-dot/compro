<?php

namespace App\Filament\Resources\News\Pages;

use App\Filament\Resources\News\NewsResource;
use App\Filament\Shared\Concerns\InteractsWithSocialMediaPublishing;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;

class CreateNews extends CreateRecord
{
    use InteractsWithSocialMediaPublishing;

    protected ?bool $hasDatabaseTransactions = true;

    protected static string $resource =
        NewsResource::class;

    protected static ?string $title =
        'Tambah Berita';

    /**
     * Menetapkan penulis berita.
     */
    protected function mutateFormDataBeforeCreate(
        array $data
    ): array {

        $data['user_id'] = Filament::auth()->id();

        return $data;
    }

    /**
     * Notifikasi setelah berita dibuat.
     */
    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Berita berhasil ditambahkan';
    }

    /**
     * Kembali ke halaman daftar berita.
     */
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
