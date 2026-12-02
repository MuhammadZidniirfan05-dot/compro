<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Throwable;

class SocialMediaAccount extends Model
{
    use HasFactory;

    public const PLATFORMS = [
        'facebook' => 'Facebook',
        'instagram' => 'Instagram',
    ];

    public const VERIFICATION_STATUSES = [
        'pending' => 'Menunggu Verifikasi',
        'valid' => 'Valid',
        'invalid' => 'Tidak Valid',
        'unavailable' => 'Pemeriksaan Terganggu',
    ];

    protected $fillable = [
        'platform',
        'name',
        'username',
        'profile_url',
    ];

    /**
     * Melindungi Access Token dari serialisasi.
     */
    protected $hidden = [
        'access_token',
    ];

    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'token_expires_at' => 'datetime',
            'data_access_expires_at' => 'datetime',
            'connected_at' => 'datetime',
            'last_verification_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Relasi distribusi media sosial.
     */
    public function publications(): HasMany
    {
        return $this->hasMany(
            SocialMediaPublication::class
        );
    }

    /**
     * Memeriksa kesiapan akun untuk publikasi.
     */
    public function isConfigured(): bool
    {
        return $this->is_active

            && $this->hasValidVerification();
    }

    /**
     * Memeriksa validitas koneksi tanpa
     * mensyaratkan akun sudah aktif.
     *
     * Digunakan sebelum aktivasi akun.
     */
    public function hasValidVerification(): bool
    {
        try {

            return array_key_exists(
                $this->platform,
                self::PLATFORMS
            )

                && filled(
                    $this->external_account_id
                )

                && filled(
                    $this->access_token
                )

                && $this->verification_status === 'valid'

                && $this->hasFreshVerification()

                && ! $this->tokenHasExpired()

                && ! $this->dataAccessHasExpired();

        } catch (Throwable $exception) {

            // Token yang tidak dapat didekripsi
            // tidak boleh digunakan.

            return false;
        }
    }

    /**
     * Memeriksa kedaluwarsa Access Token.
     */
    public function tokenHasExpired(): bool
    {
        return $this->token_expires_at !== null

            && $this->token_expires_at->lte(now());
    }

    /**
     * Memeriksa kedaluwarsa akses data Meta.
     */
    public function dataAccessHasExpired(): bool
    {
        return $this->data_access_expires_at !== null

            && $this->data_access_expires_at->lte(now());
    }

    /**
     * Memeriksa usia verifikasi terakhir.
     */
    public function hasFreshVerification(): bool
    {
        $maxAge = (int) config(
            'meta_token.max_verification_age_minutes',
            120
        );

        if ($maxAge <= 0) {
            return false;
        }

        return $this->connected_at !== null

            && ! $this->connected_at->isFuture()

            && $this->connected_at->gt(
                now()->subMinutes($maxAge)
            );
    }

    /**
     * Mengambil kandidat akun yang siap digunakan.
     *
     * Pemeriksaan akhir tetap menggunakan
     * isConfigured() setelah Model dimuat.
     */
    public function scopeReadyForPublishing(
        Builder $query
    ): Builder {

        $maxAge = (int) config(
            'meta_token.max_verification_age_minutes',
            120
        );

        if ($maxAge <= 0) {

            return $query->whereRaw('1 = 0');
        }

        return $query

            ->whereIn(
                'platform',
                array_keys(self::PLATFORMS)
            )

            ->where('is_active', true)

            ->where(
                'verification_status',
                'valid'
            )

            ->whereNotNull('access_token')

            ->whereNotNull('external_account_id')

            ->where(
                'external_account_id',
                '!=',
                ''
            )

            ->where(
                'connected_at',
                '>',
                now()->subMinutes($maxAge)
            )

            ->where(
                'connected_at',
                '<=',
                now()
            )

            ->where(
                function (Builder $query): void {

                    $query

                        ->whereNull('token_expires_at')

                        ->orWhere(
                            'token_expires_at',
                            '>',
                            now()
                        );
                }
            )

            ->where(
                function (Builder $query): void {

                    $query

                        ->whereNull(
                            'data_access_expires_at'
                        )

                        ->orWhere(
                            'data_access_expires_at',
                            '>',
                            now()
                        );
                }
            );
    }

    /**
     * Mendapatkan label platform.
     */
    public function getPlatformLabel(): string
    {
        return self::PLATFORMS[
            $this->platform
        ] ?? $this->platform;
    }

    /**
     * Mendapatkan label pemeriksaan token.
     */
    public function getVerificationStatusLabel(): string
    {
        return self::VERIFICATION_STATUSES[
            $this->verification_status
        ] ?? 'Tidak Diketahui';
    }
}
