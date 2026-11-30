<?php

namespace App\Models;

use App\Models\Concerns\HasSocialMediaPublications;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectTechnology extends Model
{
    use HasFactory;
    use HasSocialMediaPublications;

    protected $table = 'project_technologies';

    /**
     * Daftar status pengembangan teknologi.
     */
    public const DEVELOPMENT_STATUSES = [
        'concept' => 'Konsep',
        'research' => 'Riset dan Pengembangan',
        'prototype' => 'Prototipe',
        'testing' => 'Pengujian',
        'implementation' => 'Implementasi',
        'completed' => 'Selesai',
    ];

    /**
     * Daftar status publikasi website.
     */
    public const PUBLICATION_STATUSES = [
        'draft' => 'Draft',
        'published' => 'Published',
    ];

    protected $fillable = [
        'user_id',
        'title',
        'slug',
        'excerpt',
        'description',
        'client',
        'location',
        'specifications',
        'technologies',
        'thumbnail',
        'gallery',
        'video_url',
        'project_url',
        'started_at',
        'completed_at',
        'development_status',
        'status',
        'published_at',
        'seo_title',
        'seo_description',
    ];

    protected function casts(): array
    {
        return [
            'gallery' => 'array',
            'technologies' => 'array',
            'started_at' => 'date',
            'completed_at' => 'date',
            'published_at' => 'datetime',
            'views_count' => 'integer',
        ];
    }

    /**
     * Relasi dengan administrator pengelola.
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'user_id'
        );
    }

    /**
     * Menggunakan slug sebagai route key.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Mengambil proyek teknologi yang sudah
     * dapat ditampilkan pada website publik.
     */
    public function scopePublished(
        Builder $query
    ): Builder {
        return $query
            ->where('status', 'published')
            ->where(function (Builder $query) {
                $query
                    ->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });
    }

    /**
     * Mengambil proyek teknologi berstatus draft.
     */
    public function scopeDraft(
        Builder $query
    ): Builder {
        return $query->where('status', 'draft');
    }

    /**
     * Mengambil proyek teknologi yang
     * dijadwalkan untuk dipublikasikan.
     */
    public function scopeScheduled(
        Builder $query
    ): Builder {
        return $query
            ->where('status', 'published')
            ->where('published_at', '>', now());
    }

    /**
     * Mengambil proyek berdasarkan
     * status pengembangan teknologi.
     */
    public function scopeDevelopmentStatus(
        Builder $query,
        string $status
    ): Builder {
        return $query->where(
            'development_status',
            $status
        );
    }

    /**
     * Mendapatkan label status pengembangan.
     */
    public function getDevelopmentStatusLabel(): string
    {
        return self::DEVELOPMENT_STATUSES[
            $this->development_status
        ] ?? 'Tidak diketahui';
    }
}
