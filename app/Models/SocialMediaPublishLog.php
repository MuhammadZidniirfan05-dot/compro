<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocialMediaPublishLog extends Model
{
    use HasFactory;

    public const ACTIONS = [
        'schedule' => 'Penjadwalan',
        'queue' => 'Antrean',
        'publish' => 'Publikasi',
        'retry' => 'Percobaan Ulang',
        'verify' => 'Verifikasi',
        'cancel' => 'Pembatalan',
    ];

    public const STATUSES = [
        'pending' => 'Menunggu',
        'success' => 'Berhasil',
        'failed' => 'Gagal',
        'uncertain' => 'Perlu Verifikasi',
        'skipped' => 'Dilewati',
    ];

    protected $fillable = [
        'social_media_publication_id',
        'platform',
        'action',
        'status',
        'attempt_number',
        'http_status',
        'external_post_id',
        'error_code',
        'message',
        'duration_ms',
    ];

    protected function casts(): array
    {
        return [
            'attempt_number' => 'integer',
            'http_status' => 'integer',
            'duration_ms' => 'integer',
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
     * Mendapatkan label status aktivitas.
     */
    public function getStatusLabel(): string
    {
        return self::STATUSES[
            $this->status
        ] ?? $this->status;
    }

    /**
     * Mendapatkan label aktivitas.
     */
    public function getActionLabel(): string
    {
        return self::ACTIONS[
            $this->action
        ] ?? $this->action;
    }
}
