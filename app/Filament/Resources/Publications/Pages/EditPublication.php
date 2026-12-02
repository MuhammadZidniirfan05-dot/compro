<?php

namespace App\Filament\Resources\Publications\Pages;

use App\Filament\Resources\Publications\PublicationResource;
use App\Filament\Shared\Concerns\InteractsWithSocialMediaPublishing;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPublication extends EditRecord
{
    use InteractsWithSocialMediaPublishing;

    protected ?bool $hasDatabaseTransactions = true;

    protected static string $resource =
        PublicationResource::class;

    protected static ?string $title =
        'Edit Publikasi Riset';

    /**
     * Aksi pada halaman edit.
     */
    protected function getHeaderActions(): array
    {
        return [

            DeleteAction::make()
                ->label('Hapus Publikasi Riset'),

        ];
    }

    /**
     * Mempertahankan administrator pengelola awal.
     */
    protected function mutateFormDataBeforeSave(
        array $data
    ): array {

        unset($data['user_id']);

        return $data;
    }

    /**
     * Notifikasi setelah publikasi diperbarui.
     */
    protected function getSavedNotificationTitle(): ?string
    {
        return 'Publikasi Riset berhasil diperbarui';
    }

    /**
     * Kembali ke halaman daftar publikasi.
     */
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
