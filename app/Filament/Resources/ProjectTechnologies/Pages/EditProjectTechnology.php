<?php

namespace App\Filament\Resources\ProjectTechnologies\Pages;

use App\Filament\Resources\ProjectTechnologies\ProjectTechnologyResource;
use App\Filament\Shared\Concerns\InteractsWithSocialMediaPublishing;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProjectTechnology extends EditRecord
{
    use InteractsWithSocialMediaPublishing;

    protected ?bool $hasDatabaseTransactions = true;

    protected static string $resource =
        ProjectTechnologyResource::class;

    protected static ?string $title =
        'Edit Project Teknologi';

    /**
     * Aksi pada halaman edit.
     */
    protected function getHeaderActions(): array
    {
        return [

            DeleteAction::make()
                ->label('Hapus Project Teknologi'),

        ];
    }

    /**
     * Mempertahankan administrator pembuat proyek.
     */
    protected function mutateFormDataBeforeSave(
        array $data
    ): array {

        unset($data['user_id']);

        return $data;
    }

    /**
     * Notifikasi setelah proyek diperbarui.
     */
    protected function getSavedNotificationTitle(): ?string
    {
        return 'Project Teknologi berhasil diperbarui';
    }

    /**
     * Kembali ke halaman daftar proyek.
     */
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
