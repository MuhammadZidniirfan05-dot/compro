<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiGenerationLog extends Model
{
    use HasFactory;

    public const PROVIDERS = [
        'template' => 'PHP Template Generator',
        'gemini' => 'Google Gemini Free Tier',
    ];

    public const STATUSES = [
        'success' => 'Berhasil',
        'failed' => 'Gagal',
        'quota_exceeded' => 'Kuota Habis',
        'unavailable' => 'Tidak Tersedia',
    ];

    protected $fillable = [
        'social_media_publication_id',
        'requested_by',
        'platform',
        'provider',
        'model',
        'tone',
        'status',
        'input_tokens',
        'output_tokens',
        'duration_ms',
        'is_fallback',
        'error_code',
    ];

    protected function casts(): array
    {
        return [
            'input_tokens' => 'integer',
            'output_tokens' => 'integer',
            'duration_ms' => 'integer',
            'is_fallback' => 'boolean',
        ];
    }

    /**
     * Relasi dengan distribusi media sosial.
     */
    public function publication(): BelongsTo
    {
        return $this->belongsTo(
            SocialMediaPublication::class,
            'social_media_publication_id'
        );
    }

    /**
     * Administrator yang menjalankan generator.
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'requested_by'
        );
    }

    /**
     * Mengambil penggunaan Gemini.
     */
    public function scopeGemini(
        Builder $query
    ): Builder {
        return $query->where(
            'provider',
            'gemini'
        );
    }

    /**
     * Mengambil aktivitas generator hari ini.
     */
    public function scopeToday(
        Builder $query
    ): Builder {
        return $query->whereBetween(
            'created_at',
            [
                now()->startOfDay(),
                now()->endOfDay(),
            ]
        );
    }

    /**
     * Mendapatkan nama penyedia generator.
     */
    public function getProviderLabel(): string
    {
        return self::PROVIDERS[
            $this->provider
        ] ?? $this->provider;
    }
}
