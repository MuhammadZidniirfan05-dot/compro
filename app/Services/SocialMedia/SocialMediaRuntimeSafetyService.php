<?php

namespace App\Services\SocialMedia;

use App\Models\SocialMediaAccount;
use App\Models\SocialMediaPublication;
use App\Models\User;
use Carbon\CarbonInterface;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

class SocialMediaRuntimeSafetyService
{
    /**
     * Memastikan publikasi otomatis diizinkan.
     */
    public function assertPublishingEnabled(): void
    {
        if (! config(
            'social_media.publishing.enabled',
            false
        )) {

            throw new MetaApiException(
                'publishing_disabled',
                'Publikasi otomatis belum diaktifkan.'
            );
        }
    }

    /**
     * Memeriksa kondisi distribusi terbaru.
     */
    public function assertCurrentPublication(
        SocialMediaPublication $publication
    ): SocialMediaPublication {

        $this->assertPublishingEnabled();

        if (! $publication->exists) {

            throw new MetaApiException(
                'publication_not_ready',
                'Distribusi tidak tersedia.'
            );
        }

        $current = SocialMediaPublication::query()
            ->whereKey(
                $publication->getKey()
            )
            ->first();

        if (
            $current === null

            || $current->status !== 'publishing'

            || $current->attempt_count
                !== $publication->attempt_count

            || $current->approved_at === null

            || $current->approved_by === null

            || $current->scheduled_at === null

            || $current->scheduled_at->isFuture()

            || filled($current->external_post_id)
        ) {

            throw new MetaApiException(
                'publication_not_ready',
                'Distribusi tidak lagi memenuhi persyaratan pengiriman.'
            );
        }

        // Pastikan distribusi yang digunakan worker
        // masih sama dengan data yang tersimpan.

        $fields = [

            'publishable_type',

            'publishable_id',

            'social_media_account_id',

            'caption',

            'media_path',

            'media_type',

            'source_url',

            'content_fingerprint',

            'container_fingerprint',

            'external_container_id',

            'approved_by',

            'approved_at',

            'scheduled_at',

        ];

        foreach ($fields as $field) {

            if (
                $current->getRawOriginal($field)

                !== $publication->getRawOriginal($field)
            ) {

                throw new MetaApiException(
                    'publication_not_ready',
                    'Data distribusi berubah selama proses pengiriman.'
                );
            }
        }

        return $current;
    }

    /**
     * Memeriksa kesiapan akun dan usia verifikasi.
     */
    public function assertAccountReady(
        SocialMediaAccount $account,
        string $platform
    ): void {

        $this->assertPublishingEnabled();

        if (
            $account->platform !== $platform

            || ! $account->isConfigured()

            || ! $account->is_active

            || $account->connected_at === null

            || $account->tokenHasExpired()
        ) {

            throw new MetaApiException(
                'account_not_ready',
                'Akun tujuan belum memenuhi persyaratan pengiriman.'
            );
        }

        // Memeriksa identitas akun tujuan.

        $expectedId = match ($platform) {

            'facebook' => config(
                'social_media.meta.facebook.page_id'
            ),

            'instagram' => config(
                'social_media.meta.instagram.account_id'
            ),

            default => null,
        };

        if (
            blank($expectedId)

            || ! ctype_digit(
                (string) $account->external_account_id
            )

            || (string) $expectedId
                !== (string) $account->external_account_id
        ) {

            throw new MetaApiException(
                'account_mismatch',
                'Identitas akun tidak sesuai konfigurasi BATANI.'
            );
        }

        // Membatasi usia verifikasi akun.

        $maxAge = (int) config(
            'meta_token.max_verification_age_minutes',
            120
        );

        if ($maxAge <= 0) {

            throw new MetaApiException(
                'account_not_ready',
                'Konfigurasi batas usia verifikasi tidak valid.'
            );
        }

        $verifiedAt = $account->connected_at;

        if (
            ! ($verifiedAt instanceof CarbonInterface)

            || $verifiedAt->isFuture()

            || $verifiedAt->lte(
                now()->subMinutes($maxAge)
            )
        ) {

            throw new MetaApiException(
                'account_not_ready',
                'Usia verifikasi akun telah melewati batas yang diizinkan. Lakukan verifikasi ulang.'
            );
        }
    }

    /**
     * Memeriksa validitas persetujuan publikasi.
     */
    public function assertApprovalReady(
        SocialMediaPublication $publication,
        Model $content
    ): void {

        $this->assertPublishingEnabled();

        if (
            $publication->approved_at === null

            || $publication->approved_by === null

            || $publication->approved_at->isFuture()

            || blank(
                $publication->content_fingerprint
            )
        ) {

            throw new MetaApiException(
                'approval_outdated',
                'Persetujuan publikasi belum tersedia atau tidak valid.'
            );
        }

        // Pemeriksaan batas awal persetujuan produksi.

        $approvalNotBefore =
            $this->approvalNotBefore();

        if (
            $publication->approved_at
                ->lt($approvalNotBefore)
        ) {

            throw new MetaApiException(
                'approval_outdated',
                'Persetujuan dibuat sebelum batas aktivasi produksi. Konten harus ditinjau kembali.'
            );
        }

        // Memeriksa administrator pemberi persetujuan.

        $approver = User::query()
            ->whereKey(
                $publication->approved_by
            )
            ->first();

        if (
            $approver === null

            || ! $approver->is_active

            || ! Gate::forUser($approver)->allows(
                'update',
                $content
            )
        ) {

            throw new MetaApiException(
                'approval_outdated',
                'Administrator pemberi persetujuan tidak lagi memiliki kewenangan.'
            );
        }
    }

    /**
     * Membaca batas persetujuan produksi.
     *
     * Konfigurasi menggunakan UTC dan wajib tersedia.
     */
    private function approvalNotBefore(): DateTimeImmutable
    {
        $value = config(
            'social_media_safety.approval_not_before'
        );

        if (
            ! is_string($value)

            || blank($value)
        ) {

            throw new MetaApiException(
                'approval_outdated',
                'Batas awal persetujuan produksi belum dikonfigurasi.'
            );
        }

        $format = 'Y-m-d\TH:i:s\Z';

        $date = DateTimeImmutable::createFromFormat(

            '!' . $format,

            $value,

            new DateTimeZone('UTC')

        );

        if (
            $date === false

            || $date->format($format) !== $value
        ) {

            throw new MetaApiException(
                'approval_outdated',
                'Format batas awal persetujuan produksi tidak valid.'
            );
        }

        if (
            $date->getTimestamp()
                > now()->getTimestamp()
        ) {

            throw new MetaApiException(
                'approval_outdated',
                'Waktu aktivasi persetujuan produksi belum tercapai.'
            );
        }

        return $date;
    }
}
