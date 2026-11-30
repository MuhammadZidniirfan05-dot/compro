<?php

namespace App\Filament\Resources\News\Pages;

use App\Filament\Resources\News\NewsResource;
use App\Filament\Shared\Concerns\InteractsWithSocialMediaPublishing;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditNews extends EditRecord
{
    use InteractsWithSocialMediaPublishing;

    protected ?bool $hasDatabaseTransactions = true;

    protected static string $resource =
        NewsResource::class;

    protected static ?string $title =
        'Edit Berita';

    /**
     * Aksi pada halaman edit.
     */
    protected function getHeaderActions(): array
    {
        return [

            DeleteAction::make()
                ->label('Hapus Berita'),

        ];
    }

    /**
     * Mempertahankan identitas penulis awal.
     */
    protected function mutateFormDataBeforeSave(
        array $data
    ): array {

        unset($data['user_id']);

        return $data;
    }

    /**
     * Notifikasi setelah berita diperbarui.
     */
    protected function getSavedNotificationTitle(): ?string
    {
        return 'Berita berhasil diperbarui';
    }

    /**
     * Kembali ke halaman daftar berita.
     */
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
