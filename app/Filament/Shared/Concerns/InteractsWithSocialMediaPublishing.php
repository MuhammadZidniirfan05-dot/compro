<?php

namespace App\Filament\Shared\Concerns;

use App\Models\ItProject;
use App\Models\News;
use App\Models\ProjectTechnology;
use App\Models\Publication;
use App\Models\User;
use App\Services\SocialMedia\SocialMediaPublicationManager;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

trait InteractsWithSocialMediaPublishing
{
    /**
     * Sidik jari data yang telah ditinjau administrator.
     */
    #[Locked]
    public ?string $socialMediaReviewHash = null;

    /**
     * Field media sosial yang dibaca dari state Form.
     */
    private const SOCIAL_MEDIA_FIELDS = [

        'social_facebook_enabled',

        'social_instagram_enabled',

        'social_facebook_caption',

        'social_instagram_caption',

        'social_caption_provider',

        'social_approved',

    ];

    /**
     * Mengambil konfigurasi media sosial
     * sebelum Form Edit diisi.
     */
    protected function mutateFormDataBeforeFill(
        array $data
    ): array {

        $data = parent::mutateFormDataBeforeFill(
            $data
        );

        $record = $this->getRecord();

        $this->socialMediaReviewHash = null;

        $socialMediaState = app(
            SocialMediaPublicationManager::class
        )->hydrate($record);

        return array_replace(
            $data,
            $socialMediaState
        );
    }

    /**
     * Mencatat data yang telah ditinjau.
     */
    public function captureSocialMediaReview(): void
    {
        $state = $this->data ?? [];

        if (! ($state['social_approved'] ?? false)) {

            $this->socialMediaReviewHash = null;

            return;
        }

        $this->socialMediaReviewHash =
            $this->makeSocialMediaReviewHash(
                $state
            );
    }

    /**
     * Memeriksa perubahan setelah persetujuan.
     */
    protected function beforeValidate(): void
    {
        $state = $this->data ?? [];

        if (! ($state['social_approved'] ?? false)) {

            return;

        }

        $currentHash =
            $this->makeSocialMediaReviewHash(
                $state
            );

        if (
            $this->socialMediaReviewHash === null
            || ! hash_equals(
                $this->socialMediaReviewHash,
                $currentHash
            )
        ) {

            $this->data['social_approved'] = false;

            $this->socialMediaReviewHash = null;

            throw ValidationException::withMessages([

                'data.social_approved' =>
                    'Konten berubah setelah persetujuan. Tinjau kembali caption dan berikan persetujuan ulang.',

            ]);
        }
    }

    /**
     * Sinkronisasi setelah konten baru dibuat.
     */
    protected function afterCreate(): void
    {
        $this->syncSocialMediaPublications();
    }

    /**
     * Sinkronisasi setelah konten diperbarui.
     */
    protected function afterSave(): void
    {
        $this->syncSocialMediaPublications();
    }

    /**
     * Menyimpan konfigurasi distribusi media sosial.
     */
    protected function syncSocialMediaPublications(): void
    {
        $record = $this->getRecord();

        $user = Filament::auth()->user();

        abort_unless(
            $user instanceof User,
            403
        );

        abort_unless(
            $record instanceof News
            || $record instanceof Publication
            || $record instanceof ItProject
            || $record instanceof ProjectTechnology,
            403
        );

        $state = Arr::only(
            $this->data ?? [],
            self::SOCIAL_MEDIA_FIELDS
        );

        app(
            SocialMediaPublicationManager::class
        )->sync(
            $record,
            $state,
            $user
        );

        // Persetujuan baru diperlukan
        // untuk perubahan berikutnya.

        $this->socialMediaReviewHash = null;

        $this->data['social_approved'] = false;
    }

    /**
     * Membuat hash dari data Form yang ditinjau.
     */
    private function makeSocialMediaReviewHash(
        array $state
    ): string {

        $fields = [

            'title',

            'slug',

            'excerpt',

            'abstract',

            'content',

            'description',

            'specifications',

            'authors',

            'publisher',

            'publication_date',

            'client',

            'location',

            'technologies',

            'development_status',

            'featured_image',

            'cover_image',

            'thumbnail',

            'gallery',

            'project_url',

            'demo_url',

            'video_url',

            'started_at',

            'completed_at',

            'status',

            'published_at',

            'social_facebook_enabled',

            'social_instagram_enabled',

            'social_facebook_caption',

            'social_instagram_caption',

        ];

        $source = Arr::only(
            $state,
            $fields
        );

        ksort($source);

        return hash(
            'sha256',
            json_encode(
                $this->normalizeReviewState(
                    $source
                ),
                JSON_UNESCAPED_UNICODE
                | JSON_UNESCAPED_SLASHES
                | JSON_THROW_ON_ERROR
            )
        );
    }

    /**
     * Menormalisasi state Form,
     * termasuk file upload.
     */
    private function normalizeReviewState(
        mixed $value
    ): mixed {

        if ($value instanceof UploadedFile) {

            return [
                'temporary_file' =>
                    $value->getFilename(),
            ];

        }

        if ($value instanceof \DateTimeInterface) {

            return $value->format(
                DATE_ATOM
            );

        }

        if (is_array($value)) {

            $normalized = [];

            foreach ($value as $key => $item) {

                $normalized[$key] =
                    $this->normalizeReviewState(
                        $item
                    );

            }

            return $normalized;
        }

        return $value;
    }
}
