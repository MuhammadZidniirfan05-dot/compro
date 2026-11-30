<?php

namespace App\Models\Concerns;

use App\Models\News;
use App\Models\Publication;
use App\Models\ItProject;
use App\Models\ProjectTechnology;
use App\Models\SocialMediaPublication;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Str;
use LogicException;

trait HasSocialMediaPublications
{
    /**
     * Relasi dengan distribusi media sosial.
     */
    public function socialMediaPublications(): MorphMany
    {
        return $this->morphMany(
            SocialMediaPublication::class,
            'publishable'
        );
    }

    /**
     * Mendapatkan jenis konten publikasi.
     */
    public function getSocialMediaContentType(): string
    {
        return match (true) {
            $this instanceof News => 'news',
            $this instanceof Publication => 'publication',
            $this instanceof ItProject => 'it_project',
            $this instanceof ProjectTechnology => 'technology_project',

            default => throw new LogicException(
                'Jenis konten tidak didukung.'
            ),
        };
    }

    /**
     * Mendapatkan label jenis publikasi.
     */
    public function getSocialMediaContentLabel(): string
    {
        return match ($this->getSocialMediaContentType()) {
            'news' => 'Berita',
            'publication' => 'Publikasi Riset',
            'it_project' => 'Project IT',
            'technology_project' => 'Project Teknologi',
        };
    }

    /**
     * Mendapatkan judul sumber konten.
     */
    public function getSocialMediaTitle(): string
    {
        return Str::squish(
            (string) $this->getAttribute('title')
        );
    }

    /**
     * Mendapatkan ringkasan konten.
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
     * Mendapatkan isi konten untuk generator caption.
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
     * Mendapatkan nama route halaman detail.
     */
    public function getSocialMediaRouteName(): string
    {
        return match ($this->getSocialMediaContentType()) {
            'news' => 'news.show',

            'publication' => 'publications.show',

            'it_project' => 'projects.show',

            'technology_project' => 'technology-projects.show',
        };
    }

    /**
     * Mendapatkan path halaman detail website.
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
     * Memeriksa apakah konten sudah dapat
     * ditampilkan pada website publik.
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
