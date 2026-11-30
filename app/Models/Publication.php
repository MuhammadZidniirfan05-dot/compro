<?php

namespace App\Models;

use App\Models\Concerns\HasSocialMediaPublications;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Publication extends Model
{
    use HasFactory;
    use HasSocialMediaPublications;

    protected $fillable = [
        'user_id',
        'title',
        'slug',
        'abstract',
        'content',
        'authors',
        'publisher',
        'publication_date',
        'cover_image',
        'document_path',
        'status',
        'published_at',
        'seo_title',
        'seo_description',
        'views_count',
        'downloads_count',
    ];

    protected function casts(): array
    {
        return [
            'publication_date' => 'date',
            'published_at' => 'datetime',
            'views_count' => 'integer',
            'downloads_count' => 'integer',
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
     * Mengambil publikasi riset yang sudah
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
     * Mengambil publikasi berstatus draft.
     */
    public function scopeDraft(
        Builder $query
    ): Builder {
        return $query->where('status', 'draft');
    }

    /**
     * Mengambil publikasi dengan jadwal
     * penayangan yang belum tercapai.
     */
    public function scopeScheduled(
        Builder $query
    ): Builder {
        return $query
            ->where('status', 'published')
            ->where('published_at', '>', now());
    }
}
