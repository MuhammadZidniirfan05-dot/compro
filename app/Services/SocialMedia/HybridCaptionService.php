<?php

namespace App\Services\SocialMedia;

use App\Models\AiGenerationLog;
use App\Models\ItProject;
use App\Models\News;
use App\Models\ProjectTechnology;
use App\Models\Publication;
use Throwable;

class HybridCaptionService
{
    public function __construct(
        private readonly CaptionGeneratorService $template,
        private readonly GeminiCaptionService $gemini
    ) {
    }

    /**
     * Menghasilkan caption Facebook dan Instagram.
     */
    public function generate(
        News|Publication|ItProject|ProjectTechnology $content,
        string $tone = 'professional',
        bool $useAi = true,
        bool $allowExternalProcessing = false,
        ?int $requestedBy = null
    ): array {

        // Generator PHP selalu tersedia.

        $results = $this->template
            ->generateForAllPlatforms(
                $content,
                $tone
            );

        if (! $useAi) {

            return $this->templateResult(
                $results,
                $tone,
                $requestedBy,
                false,
                'Caption dibuat menggunakan template PHP.'
            );
        }

        // Jangan mengirim data ke AI eksternal
        // tanpa persetujuan administrator.

        if (! $allowExternalProcessing) {

            return $this->templateResult(
                $results,
                $tone,
                $requestedBy,
                true,
                'Pemrosesan AI eksternal belum disetujui.'
            );
        }

        // Periksa konfigurasi Gemini Free Tier.

        if (! $this->gemini->isAvailable()) {

            return $this->templateResult(
                $results,
                $tone,
                $requestedBy,
                true,
                'Gemini belum tersedia. Caption menggunakan template PHP.'
            );
        }

        try {

            $captions = $this->gemini->generate(
                $content,
                $tone,
                $requestedBy
            );

            // Gunakan URL resmi dari aplikasi,
            // bukan URL yang dibuat oleh AI.

            $sourceUrl =
                $results['facebook']['source_url'];

            if (filled($sourceUrl)) {

                $captions['facebook'] .=
                    "\n\n" . $sourceUrl;

                $captions['instagram'] .=
                    "\n\n" . $sourceUrl;

            }

            foreach (
                ['facebook', 'instagram']
                as $platform
            ) {

                $results[$platform]['caption'] =
                    $captions[$platform];

                $results[$platform]['caption_source'] =
                    'gemini';

                $results[$platform]['provider'] =
                    'gemini';

            }

            return [
                'facebook' => $results['facebook'],

                'instagram' => $results['instagram'],

                'provider' => 'gemini',

                'is_fallback' => false,

                'message' =>
                    'Caption Facebook dan Instagram berhasil dibuat menggunakan AI.',

                'requires_review' => true,
            ];

        } catch (Throwable $exception) {

            // Tidak melakukan retry API otomatis.
            // Tidak beralih ke penyedia berbayar.

            return $this->templateResult(
                $results,
                $tone,
                $requestedBy,
                true,
                'Gemini tidak tersedia atau batas penggunaan tercapai. Tinjau caption cadangan sebelum publikasi.'
            );
        }
    }

    /**
     * Mengembalikan hasil generator PHP.
     */
    private function templateResult(
        array $results,
        string $tone,
        ?int $requestedBy,
        bool $isFallback,
        string $message
    ): array {

        try {

            AiGenerationLog::create([
                'requested_by' => $requestedBy,

                'platform' => 'both',

                'provider' => 'template',

                'tone' => $tone,

                'status' => 'success',

                'is_fallback' => $isFallback,
            ]);

        } catch (Throwable $exception) {

            // Gangguan pencatatan log tidak boleh
            // menghalangi penggunaan template PHP.

        }

        return [
            'facebook' => $results['facebook'],

            'instagram' => $results['instagram'],

            'provider' => 'template',

            'is_fallback' => $isFallback,

            'message' => $message,

            'requires_review' => true,
        ];
    }
}
