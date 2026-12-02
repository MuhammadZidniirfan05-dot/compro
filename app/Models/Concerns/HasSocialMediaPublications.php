<?php

namespace App\Models\Concerns;

use App\Models\News;
use App\Models\Publication;
use App\Models\ItProject;
use App\Models\ProjectTechnology;
use App\Models\SocialMediaPublication;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;

trait HasSocialMediaPublications
{
    /**
     * Relasi distribusi media sosial.
     */
    public function socialMediaPublications(): MorphMany
    {
        return $this->morphMany(
            SocialMediaPublication::class,
            'publishable'
        );
    }

    /**
     * Melindungi penyimpanan konten yang sudah ada.
     */
    public function save(array $options = []): bool
    {
        // Konten baru belum mempunyai distribusi.
        if (! $this->exists) {
            return parent::save($options);
        }

        return $this->getConnection()->transaction(
            function () use ($options): bool {

                // Mengunci konten sumber terlebih dahulu.
                $source = $this->newModelQuery()
                    ->whereKey($this->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                // Memeriksa apakah konten sedang dikirim.
                $source->assertSocialMediaEditable();

                // Statistik kunjungan bukan perubahan substansi.
                $changedFields = array_diff(
                    array_keys($this->getDirty()),
                    [
                        'views_count',
                        'downloads_count',
                        'updated_at',
                    ]
                );

                $saved = parent::save($options);

                if ($saved && ! empty($changedFields)) {

                    // Distribusi lama harus ditinjau kembali.
                    $source->invalidatePendingSocialMedia();

                }

                return $saved;
            }
        );
    }

    /**
     * Melindungi penghapusan konten.
     */
    public function delete(): ?bool
    {
        if (! $this->exists) {
            return parent::delete();
        }

        return $this->getConnection()->transaction(
            function (): ?bool {

                // Urutan penguncian sama dengan worker.
                $source = $this->newModelQuery()
                    ->whereKey($this->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $source->assertSocialMediaDeletable();

                $deleted = parent::delete();

                if ($deleted) {

                    // Batalkan distribusi yang belum dikirim.
                    $source->cancelPendingSocialMedia();

                }

                return $deleted;
            }
        );
    }

    /**
     * Memeriksa apakah konten sedang dikirim.
     */
    public function hasActiveSocialMediaPublishing(): bool
    {
        return $this->socialMediaPublications()
            ->where('status', 'publishing')
            ->exists();
    }

    /**
     * Menolak perubahan konten selama pengiriman.
     *
     * Dipanggil di dalam transaksi yang telah
     * mengunci konten sumber.
     */
    public function assertSocialMediaEditable(): void
    {
        $publishing = $this->socialMediaPublications()
            ->where('status', 'publishing')
            ->lockForUpdate()
            ->first(['id']);

        if ($publishing !== null) {

            throw ValidationException::withMessages([
                'data.title' =>
                    'Konten sedang dikirim ke media sosial. Tunggu hingga proses pengiriman selesai sebelum mengedit.',
            ]);

        }
    }

    /**
     * Menolak penghapusan ketika pengiriman
     * berlangsung atau hasilnya belum dipastikan.
     */
    public function assertSocialMediaDeletable(): void
    {
        $blocked = $this->socialMediaPublications()
            ->whereIn('status', [
                'publishing',
                'uncertain',
            ])
            ->lockForUpdate()
            ->first(['id', 'status']);

        if ($blocked !== null) {

            $message = $blocked->status === 'uncertain'
                ? 'Hasil pengiriman belum dipastikan. Lakukan verifikasi sebelum menghapus konten.'
                : 'Konten sedang dikirim ke media sosial dan belum dapat dihapus.';

            throw ValidationException::withMessages([
                'data.title' => $message,
            ]);

        }
    }

    /**
     * Membatalkan persetujuan lama setelah
     * substansi konten berubah.
     */
    private function invalidatePendingSocialMedia(): void
    {
        $publications = $this->socialMediaPublications()
            ->whereIn('status', [
                'scheduled',
                'queued',
            ])
            ->whereNull('external_post_id')
            ->lockForUpdate()
            ->get();

        foreach ($publications as $publication) {

            $publication->forceFill([
                'status' => 'draft',
                'approved_by' => null,
                'approved_at' => null,
                'content_fingerprint' => null,
                'external_container_id' => null,
                'container_fingerprint' => null,
                'scheduled_at' => null,
                'queued_at' => null,
                'processing_started_at' => null,
                'next_retry_at' => null,
                'last_error_code' => null,
                'last_error_message' => null,
            ])->save();

            $publication->logs()->create([
                'platform' =>
                    $publication->account?->platform
                    ?? 'unknown',

                'action' => 'cancel',

                'status' => 'success',

                'attempt_number' =>
                    $publication->attempt_count,

                'message' =>
                    'Persetujuan sebelumnya dibatalkan karena substansi konten berubah. Distribusi dikembalikan ke Draft.',
            ]);
        }
    }

    /**
     * Membatalkan distribusi ketika konten
     * website dihapus.
     *
     * Riwayat posting yang telah terbit dipertahankan.
     */
    private function cancelPendingSocialMedia(): void
    {
        $publications = $this->socialMediaPublications()
            ->whereIn('status', [
                'draft',
                'scheduled',
                'queued',
            ])
            ->whereNull('external_post_id')
            ->lockForUpdate()
            ->get();

        foreach ($publications as $publication) {

            $publication->forceFill([
                'status' => 'cancelled',
                'approved_by' => null,
                'approved_at' => null,
                'content_fingerprint' => null,
                'external_container_id' => null,
                'container_fingerprint' => null,
                'scheduled_at' => null,
                'queued_at' => null,
                'processing_started_at' => null,
                'next_retry_at' => null,
            ])->save();

            $publication->logs()->create([
                'platform' =>
                    $publication->account?->platform
                    ?? 'unknown',

                'action' => 'cancel',

                'status' => 'success',

                'attempt_number' =>
                    $publication->attempt_count,

                'message' =>
                    'Distribusi dibatalkan karena sumber konten website telah dihapus.',
            ]);
        }
    }

    /**
     * Mendapatkan jenis sumber publikasi.
     */
    public function getSocialMediaContentType(): string
    {
        return match (true) {

            $this instanceof News =>
                'news',

            $this instanceof Publication =>
                'publication',

            $this instanceof ItProject =>
                'it_project',

            $this instanceof ProjectTechnology =>
                'technology_project',

            default => throw new LogicException(
                'Jenis konten tidak didukung.'
            ),
        };
    }

    /**
     * Mendapatkan label pilar publikasi.
     */
    public function getSocialMediaContentLabel(): string
    {
        return match (
            $this->getSocialMediaContentType()
        ) {

            'news' => 'Berita',

            'publication' => 'Publikasi Riset',

            'it_project' => 'Project IT',

            'technology_project' =>
                'Project Teknologi',
        };
    }

    /**
     * Mendapatkan judul sumber caption.
     */
    public function getSocialMediaTitle(): string
    {
        return Str::squish(
            (string) $this->getAttribute('title')
        );
    }

    /**
     * Mendapatkan ringkasan publikasi.
     */
    public function getSocialMediaSummary(): string
    {
        $content = match (true) {

            $this instanceof News =>
                $this->excerpt ?: $this->content,

            $this instanceof Publication =>
                $this->abstract ?: $this->content,

            $this instanceof ItProject =>
                $this->excerpt ?: $this->description,

            $this instanceof ProjectTechnology =>
                $this->excerpt
                    ?: $this->description
                    ?: $this->specifications,

            default => '',
        };

        return Str::limit(
            $this->normalizeSocialMediaText($content),
            600
        );
    }

    /**
     * Mendapatkan substansi publikasi untuk AI.
     */
    public function getSocialMediaContent(): string
    {
        $content = match (true) {

            $this instanceof News =>
                $this->content ?: $this->excerpt,

            $this instanceof Publication =>
                $this->content ?: $this->abstract,

            $this instanceof ItProject =>
                $this->description ?: $this->excerpt,

            $this instanceof ProjectTechnology =>
                implode("\n\n", array_filter([
                    $this->description,
                    $this->specifications,
                ])) ?: $this->excerpt,

            default => '',
        };

        return Str::limit(
            $this->normalizeSocialMediaText($content),
            6000
        );
    }

    /**
     * Mendapatkan gambar utama publikasi.
     */
    public function getSocialMediaImagePath(): ?string
    {
        $path = match (true) {

            $this instanceof News =>
                $this->featured_image,

            $this instanceof Publication =>
                $this->cover_image,

            $this instanceof ItProject =>
                $this->thumbnail,

            $this instanceof ProjectTechnology =>
                $this->thumbnail,

            default => null,
        };

        return filled($path)
            ? (string) $path
            : null;
    }

    /**
     * Mendapatkan nama route detail publikasi.
     */
    public function getSocialMediaRouteName(): string
    {
        return match (
            $this->getSocialMediaContentType()
        ) {

            'news' =>
                'news.show',

            'publication' =>
                'publications.show',

            'it_project' =>
                'projects.show',

            'technology_project' =>
                'technology-projects.show',
        };
    }

    /**
     * Mendapatkan path detail publikasi website.
     */
    public function getSocialMediaSourcePath(): string
    {
        return route(
            $this->getSocialMediaRouteName(),
            [
                'slug' => $this->slug,
            ],
            false
        );
    }

    /**
     * Memeriksa status publikasi website.
     */
    public function isPublishedOnWebsite(): bool
    {
        if (! $this->exists) {
            return false;
        }

        return $this->status === 'published'
            && (
                $this->published_at === null
                || $this->published_at->lte(now())
            );
    }

    /**
     * Membersihkan HTML dari sumber caption.
     */
    protected function normalizeSocialMediaText(
        ?string $content
    ): string {

        if (blank($content)) {
            return '';
        }

        $content = preg_replace(
            '/<[^>]+>/u',
            ' ',
            $content
        ) ?? '';

        $content = html_entity_decode(
            $content,
            ENT_QUOTES | ENT_HTML5,
            'UTF-8'
        );

        return Str::squish(
            strip_tags($content)
        );
    }
}
