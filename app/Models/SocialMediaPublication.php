<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

class SocialMediaPublication extends Model
{
    use HasFactory;

    /**
     * Status distribusi media sosial.
     */
    public const STATUSES = [
        'draft' => 'Draft',
        'scheduled' => 'Terjadwal',
        'queued' => 'Dalam Antrean',
        'publishing' => 'Sedang Dipublikasikan',
        'published' => 'Berhasil Dipublikasikan',
        'failed' => 'Gagal',
        'uncertain' => 'Perlu Verifikasi',
        'cancelled' => 'Dibatalkan',
    ];

    /**
     * Sumber pembuatan caption.
     */
    public const CAPTION_SOURCES = [
        'manual' => 'Manual',
        'template' => 'Template PHP',
        'gemini' => 'Gemini AI',
    ];

    protected $fillable = [
        'caption',
        'caption_source',
        'media_path',
        'media_type',
    ];

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
            'scheduled_at' => 'datetime',
            'queued_at' => 'datetime',
            'processing_started_at' => 'datetime',
            'published_at' => 'datetime',
            'last_attempt_at' => 'datetime',
            'next_retry_at' => 'datetime',
            'attempt_count' => 'integer',
        ];
    }

    /**
     * Membuat identitas unik setiap distribusi.
     */
    protected static function booted(): void
    {
        static::creating(
            function (SocialMediaPublication $publication): void {

                if (blank($publication->idempotency_key)) {

                    $publication->idempotency_key =
                        (string) Str::uuid();

                }
            }
        );
    }

    /**
     * Relasi dengan sumber konten:
     * News, Publication, ItProject,
     * dan ProjectTechnology.
     */
    public function publishable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Akun Facebook atau Instagram tujuan.
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(
            SocialMediaAccount::class,
            'social_media_account_id'
        );
    }

    /**
     * Administrator yang menyetujui publikasi.
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'approved_by'
        );
    }

    /**
     * Riwayat percobaan pengiriman.
     */
    public function logs(): HasMany
    {
        return $this->hasMany(
            SocialMediaPublishLog::class
        );
    }

    /**
     * Riwayat pembuatan caption AI.
     */
    public function aiGenerationLogs(): HasMany
    {
        return $this->hasMany(
            AiGenerationLog::class
        );
    }

    /**
     * Mengambil distribusi yang telah disetujui.
     */
    public function scopeApproved(
        Builder $query
    ): Builder {

        return $query
            ->whereNotNull('approved_at')
            ->whereNotNull('approved_by');
    }

    /**
     * Mengambil kandidat distribusi yang
     * sudah jatuh tempo.
     */
    public function scopeDue(
        Builder $query
    ): Builder {

        return $query

            ->where('status', 'scheduled')

            ->whereNotNull('approved_at')

            ->whereNotNull('approved_by')

            ->whereNotNull('scheduled_at')

            ->where(
                'scheduled_at',
                '<=',
                now()
            )

            ->whereNull('external_post_id')

            ->whereHas(
                'account',
                function (Builder $query): void {

                    $query->where(
                        'is_active',
                        true
                    );

                }
            );
    }

    /**
     * Mengambil distribusi yang sudah berhasil.
     */
    public function scopePublished(
        Builder $query
    ): Builder {

        return $query->where(
            'status',
            'published'
        );
    }

    /**
     * Mendapatkan label status distribusi.
     */
    public function getStatusLabel(): string
    {
        return self::STATUSES[
            $this->status
        ] ?? (string) $this->status;
    }
}
