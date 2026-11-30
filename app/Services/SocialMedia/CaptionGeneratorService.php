<?php

namespace App\Services\SocialMedia;

use App\Models\News;
use App\Models\Publication;
use App\Models\ItProject;
use App\Models\ProjectTechnology;
use Illuminate\Support\Str;
use InvalidArgumentException;

class CaptionGeneratorService
{
    /**
     * Platform media sosial yang didukung.
     */
    public const PLATFORMS = [
        'facebook' => 'Facebook',
        'instagram' => 'Instagram',
    ];

    /**
     * Pilihan gaya bahasa caption.
     */
    public const TONES = [
        'professional' => 'Profesional',
        'academic' => 'Akademis',
        'informative' => 'Informatif',
        'promotional' => 'Promosional',
    ];

    /**
     * Menghasilkan caption berdasarkan
     * sumber konten dan platform tujuan.
     */
    public function generate(
        News|Publication|ItProject|ProjectTechnology $content,
        string $platform,
        string $tone = 'professional'
    ): array {

        $this->validateOptions(
            $platform,
            $tone
        );

        $type = $content->getSocialMediaContentType();

        $title = Str::limit(
            $this->plainText(
                $content->getSocialMediaTitle()
            ),
            255
        );

        if (blank($title)) {
            throw new InvalidArgumentException(
                'Judul konten harus diisi.'
            );
        }

        $summary = Str::limit(
            $content->getSocialMediaSummary(),
            450
        );

        $sourceUrl = $this->resolveSourceUrl(
            $content
        );

        $intro = $this->getIntroduction(
            $type,
            $tone
        );

        $hashtags = $this->getHashtags(
            $type
        );

        $caption = match ($platform) {

            'facebook' => $this->generateFacebookCaption(
                $title,
                $summary,
                $intro,
                $sourceUrl,
                $hashtags,
                $tone
            ),

            'instagram' => $this->generateInstagramCaption(
                $title,
                $summary,
                $intro,
                $sourceUrl,
                $hashtags,
                $tone
            ),

        };

        return [
            'platform' => $platform,
            'tone' => $tone,
            'caption' => $caption,
            'caption_source' => 'template',
            'provider' => 'template',
            'source_url' => $sourceUrl,
        ];
    }

    /**
     * Menghasilkan caption untuk kedua platform.
     */
    public function generateForAllPlatforms(
        News|Publication|ItProject|ProjectTechnology $content,
        string $tone = 'professional'
    ): array {

        return [

            'facebook' => $this->generate(
                $content,
                'facebook',
                $tone
            ),

            'instagram' => $this->generate(
                $content,
                'instagram',
                $tone
            ),

        ];
    }

    /**
     * Validasi pilihan platform dan gaya bahasa.
     */
    private function validateOptions(
        string $platform,
        string $tone
    ): void {

        if (! array_key_exists(
            $platform,
            self::PLATFORMS
        )) {
            throw new InvalidArgumentException(
                'Platform media sosial tidak didukung.'
            );
        }

        if (! array_key_exists(
            $tone,
            self::TONES
        )) {
            throw new InvalidArgumentException(
                'Gaya bahasa caption tidak valid.'
            );
        }
    }

    /**
     * Menghasilkan caption Facebook.
     */
    private function generateFacebookCaption(
        string $title,
        string $summary,
        string $intro,
        ?string $sourceUrl,
        string $hashtags,
        string $tone
    ): string {

        $parts = [
            $intro,
            $title,
            $summary,
            $this->getCallToAction(
                'facebook',
                $tone,
                $sourceUrl
            ),
            $hashtags,
        ];

        return $this->joinCaptionParts(
            $parts
        );
    }

    /**
     * Menghasilkan caption Instagram.
     */
    private function generateInstagramCaption(
        string $title,
        string $summary,
        string $intro,
        ?string $sourceUrl,
        string $hashtags,
        string $tone
    ): string {

        $summary = Str::limit(
            $summary,
            350
        );

        $parts = [
            $title,
            $summary,
            $intro,
            $this->getCallToAction(
                'instagram',
                $tone,
                $sourceUrl
            ),
            $hashtags,
        ];

        return $this->joinCaptionParts(
            $parts
        );
    }

    /**
     * Menentukan pengantar sesuai jenis konten.
     */
    private function getIntroduction(
        string $type,
        string $tone
    ): string {

        $introductions = [

            'news' => [
                'professional' =>
                    'Informasi terbaru dari BATANI.',

                'academic' =>
                    'Informasi dan perkembangan kegiatan BATANI.',

                'informative' =>
                    'Simak informasi terbaru BATANI.',

                'promotional' =>
                    'Kenali lebih dekat kegiatan dan perkembangan BATANI.',
            ],

            'publication' => [
                'professional' =>
                    'Publikasi riset BATANI.',

                'academic' =>
                    'Publikasi penelitian dan kajian ilmiah BATANI.',

                'informative' =>
                    'Simak publikasi dan hasil kajian BATANI.',

                'promotional' =>
                    'Jelajahi publikasi riset BATANI.',
            ],

            'it_project' => [
                'professional' =>
                    'Portofolio pengembangan teknologi informasi BATANI.',

                'academic' =>
                    'Pengembangan sistem dan teknologi informasi BATANI.',

                'informative' =>
                    'Kenali Project IT BATANI.',

                'promotional' =>
                    'Jelajahi portofolio dan inovasi digital BATANI.',
            ],

            'technology_project' => [
                'professional' =>
                    'Portofolio inovasi teknologi BATANI.',

                'academic' =>
                    'Riset dan pengembangan teknologi BATANI.',

                'informative' =>
                    'Kenali pengembangan teknologi BATANI.',

                'promotional' =>
                    'Jelajahi inovasi teknologi BATANI.',
            ],

        ];

        return $introductions[$type][$tone]
            ?? 'Informasi BATANI.';
    }

    /**
     * Menentukan call to action.
     */
    private function getCallToAction(
        string $platform,
        string $tone,
        ?string $sourceUrl
    ): string {

        $cta = match ($tone) {

            'academic' =>
                'Informasi selengkapnya tersedia pada website BATANI.',

            'informative' =>
                'Baca informasi selengkapnya di website BATANI.',

            'promotional' =>
                'Temukan informasi dan portofolio lainnya di website BATANI.',

            default =>
                'Selengkapnya melalui website resmi BATANI.',

        };

        if ($platform === 'facebook' && filled($sourceUrl)) {

            return $cta . "\n" . $sourceUrl;

        }

        return $cta;
    }

    /**
     * Hashtag berdasarkan empat pilar publikasi.
     */
    private function getHashtags(
        string $type
    ): string {

        return match ($type) {

            'news' =>
                '#BATANI #Berita #Informasi',

            'publication' =>
                '#BATANI #Riset #Penelitian #PublikasiRiset',

            'it_project' =>
                '#BATANI #ProjectIT #TeknologiInformasi #InovasiDigital',

            'technology_project' =>
                '#BATANI #ProjectTeknologi #Riset #Inovasi #Teknologi',

            default =>
                '#BATANI',

        };
    }

    /**
     * Menghasilkan URL sumber konten
     * berdasarkan konfigurasi aplikasi.
     */
    private function resolveSourceUrl(
        News|Publication|ItProject|ProjectTechnology $content
    ): ?string {

        if (blank($content->slug)) {
            return null;
        }

        $baseUrl = rtrim(
            (string) config('app.url'),
            '/'
        );

        if (! filter_var(
            $baseUrl,
            FILTER_VALIDATE_URL
        )) {
            return null;
        }

        $scheme = parse_url(
            $baseUrl,
            PHP_URL_SCHEME
        );

        if (! in_array(
            $scheme,
            ['http', 'https'],
            true
        )) {
            return null;
        }

        return $baseUrl . '/' . ltrim(
            $content->getSocialMediaSourcePath(),
            '/'
        );
    }

    /**
     * Membersihkan teks dari markup HTML.
     */
    private function plainText(
        string $value
    ): string {

        return Str::squish(
            strip_tags(
                html_entity_decode(
                    $value,
                    ENT_QUOTES | ENT_HTML5,
                    'UTF-8'
                )
            )
        );
    }

    /**
     * Menggabungkan komponen caption.
     */
    private function joinCaptionParts(
        array $parts
    ): string {

        $parts = array_filter(
            $parts,
            fn ($part) => filled($part)
        );

        return implode(
            "\n\n",
            $parts
        );
    }
}
