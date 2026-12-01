<?php

namespace App\Console\Commands;

use App\Models\SocialMediaAccount;
use App\Models\SocialMediaPublication;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class AuditSocialMediaReadiness extends Command
{
    protected $signature =
        'social-media:audit-readiness';

    protected $description =
        'Memeriksa kesiapan dan keamanan integrasi media sosial BATANI sebelum aktivasi.';

    private array $checks = [];

    private int $blockers = 0;

    private int $warnings = 0;

    /**
     * Menjalankan audit kesiapan backend.
     */
    public function handle(): int
    {
        $this->checks = [];

        $this->blockers = 0;

        $this->warnings = 0;

        $this->info(
            'BATANI — Social Media Readiness Audit'
        );

        $this->line(
            'Audit lokal tanpa request API dan tanpa perubahan data.'
        );

        $this->newLine();

        try {

            $this->auditPublishingSwitch();

            $this->auditDatabase();

            $this->auditConfiguration();

            $this->auditQueue();

            $this->auditImageSupport();

            $this->auditAccounts();

            $this->auditPublications();

        } catch (Throwable $exception) {

            // Jangan menampilkan exception mentah
            // yang mungkin mengandung informasi rahasia.

            $this->addCheck(

                'Pelaksanaan audit',

                'BLOCKED',

                'Audit tidak dapat diselesaikan. Periksa konfigurasi dan struktur database.'

            );
        }

        $this->displayResults();

        return $this->blockers > 0
            ? self::FAILURE
            : self::SUCCESS;
    }

    /**
     * Memastikan sakelar publikasi otomatis
     * masih dinonaktifkan.
     */
    private function auditPublishingSwitch(): void
    {
        $enabled = (bool) config(
            'social_media.publishing.enabled',
            false
        );

        $this->addCheck(

            'Publishing Switch',

            $enabled ? 'BLOCKED' : 'PASS',

            $enabled

                ? 'Publikasi otomatis masih aktif.'

                : 'Publikasi otomatis dinonaktifkan.'

        );
    }

    /**
     * Memeriksa tabel, kolom, dan index.
     */
    private function auditDatabase(): void
    {
        $tables = [

            'social_media_accounts',

            'social_media_publications',

            'social_media_publish_logs',

            'ai_generation_logs',

            'jobs',

            'failed_jobs',

        ];

        foreach ($tables as $table) {

            $exists = Schema::hasTable($table);

            $this->addCheck(

                'Database: ' . $table,

                $exists ? 'PASS' : 'BLOCKED',

                $exists

                    ? 'Tabel tersedia.'

                    : 'Tabel belum tersedia.'

            );
        }

        if (! Schema::hasTable(
            'social_media_publications'
        )) {

            return;
        }

        $columns = [

            'content_fingerprint',

            'container_fingerprint',

            'external_post_id',

            'external_post_url',

            'approved_at',

            'approved_by',

            'scheduled_at',

            'processing_started_at',

            'next_retry_at',

        ];

        foreach ($columns as $column) {

            $exists = Schema::hasColumn(

                'social_media_publications',

                $column

            );

            $this->addCheck(

                'Kolom: ' . $column,

                $exists ? 'PASS' : 'BLOCKED',

                $exists

                    ? 'Kolom tersedia.'

                    : 'Kolom belum tersedia.'

            );
        }

        // Memeriksa composite unique index.

        $uniqueIndex = Schema::hasIndex(

            'social_media_publications',

            [
                'social_media_account_id',
                'external_post_id',
            ],

            'unique'

        );

        $this->addCheck(

            'Unique External Post ID',

            $uniqueIndex ? 'PASS' : 'BLOCKED',

            $uniqueIndex

                ? 'Unique index tersedia.'

                : 'Unique index belum tersedia.'

        );
    }

    /**
     * Memeriksa konfigurasi tanpa menampilkan
     * API Key, Access Token, atau App Secret.
     */
    private function auditConfiguration(): void
    {
        $required = [

            'Meta App ID' =>
                'social_media.meta.app_id',

            'Meta App Secret' =>
                'meta_token.app_secret',

            'Facebook Page ID' =>
                'social_media.meta.facebook.page_id',

            'Instagram Account ID' =>
                'social_media.meta.instagram.account_id',

        ];

        foreach (
            $required as $label => $key
        ) {

            $value = config($key);

            $available = is_scalar($value)

                && filled($value)

                && ! str_contains(
                    strtoupper((string) $value),
                    'TEMPEL_'
                );

            $this->addCheck(

                $label,

                $available ? 'PASS' : 'BLOCKED',

                $available

                    ? 'Konfigurasi tersedia.'

                    : 'Konfigurasi belum tersedia.'

            );
        }

        // VERIFIKASI KONFIGURASI TOKEN LIFECYCLE

        $interval = (int) config(
            'meta_token.verification_interval_minutes',
            0
        );

        $maxAge = (int) config(
            'meta_token.max_verification_age_minutes',
            0
        );

        $retry = (int) config(
            'meta_token.retry_interval_minutes',
            0
        );

        $validIntervals =

            $interval > 0

            && $retry > 0

            && $retry <= $interval

            && $maxAge > $interval;

        $this->addCheck(

            'Token Lifecycle Configuration',

            $validIntervals ? 'PASS' : 'BLOCKED',

            $validIntervals

                ? 'Konfigurasi interval pemeriksaan konsisten.'

                : 'Periksa interval verifikasi, retry, dan batas usia verifikasi.'

        );

        // WEBSITE URL

        $url = (string) config('app.url');

        $host = strtolower(
            (string) parse_url(
                $url,
                PHP_URL_HOST
            )
        );

        $publicUrl =

            filter_var(
                $url,
                FILTER_VALIDATE_URL
            ) !== false

            && parse_url(
                $url,
                PHP_URL_SCHEME
            ) === 'https'

            && str_contains($host, '.')

            && ! filter_var(
                $host,
                FILTER_VALIDATE_IP
            )

            && ! preg_match(
                '/(^localhost$|\.(test|local|localhost|invalid|example|internal)$)/',
                $host
            )

            && parse_url(
                $url,
                PHP_URL_USER
            ) === null

            && parse_url(
                $url,
                PHP_URL_QUERY
            ) === null

            && parse_url(
                $url,
                PHP_URL_FRAGMENT
            ) === null;

        $this->addCheck(

            'Public Website URL',

            $publicUrl ? 'PASS' : 'WARNING',

            $publicUrl

                ? 'Format domain HTTPS sesuai. Akses publik belum diuji.'

                : 'Domain lokal atau non-HTTPS belum sesuai untuk publikasi produksi.'

        );

        // PRODUCTION DEBUG

        $debug = (bool) config(
            'app.debug'
        );

        $this->addCheck(

            'Application Debug',

            $debug ? 'WARNING' : 'PASS',

            $debug

                ? 'Debug masih aktif. Wajar untuk lokal, wajib dinonaktifkan sebelum produksi.'

                : 'Debug dinonaktifkan.'

        );

        // GEMINI FREE TIER

        $geminiEnabled = (bool) config(
            'social_media.gemini.enabled'
        );

        $freeTier = (bool) config(
            'social_media.gemini.free_tier_confirmed'
        );

        $geminiKey = filled(
            config(
                'social_media.gemini.api_key'
            )
        );

        $dailyLimit = (int) config(
            'social_media.gemini.daily_limit',
            0
        );

        if (! $geminiEnabled) {

            $this->addCheck(

                'Gemini AI',

                'PASS',

                'Gemini dinonaktifkan. Template PHP tersedia sebagai alternatif.'

            );

        } else {

            $geminiConfigured =

                $freeTier

                && $geminiKey

                && $dailyLimit >= 1

                && $dailyLimit <= 10;

            $this->addCheck(

                'Gemini AI Free Tier',

                $geminiConfigured

                    ? 'PASS'

                    : 'BLOCKED',

                $geminiConfigured

                    ? 'Konfigurasi lokal Free Tier dan batas harian tersedia.'

                    : 'Periksa API Key, konfirmasi Free Tier, dan batas penggunaan harian.'

            );
        }
    }

    /**
     * Memeriksa konfigurasi antrean Laravel.
     */
    private function auditQueue(): void
    {
        $connection = config(
            'queue.default'
        );

        $this->addCheck(

            'Queue Connection',

            $connection === 'database'

                ? 'PASS'

                : 'BLOCKED',

            $connection === 'database'

                ? 'Database queue tersedia.'

                : 'Queue connection harus menggunakan database.'

        );

        $retryAfter = (int) config(
            'queue.connections.database.retry_after',
            0
        );

        $this->addCheck(

            'Queue Retry After',

            $retryAfter >= 180

                ? 'PASS'

                : 'BLOCKED',

            $retryAfter >= 180

                ? 'Retry after minimal 180 detik terpenuhi.'

                : 'Retry after harus minimal 180 detik.'

        );

        if (Schema::hasTable('jobs')) {

            $queuedJobs = DB::table('jobs')

                ->where(
                    'queue',
                    'social-media'
                )

                ->count();

            $this->addCheck(

                'Pending Social Media Jobs',

                $queuedJobs === 0

                    ? 'PASS'

                    : 'BLOCKED',

                'Jumlah job media sosial: '
                    . $queuedJobs

            );
        }
    }

    /**
     * Memeriksa dukungan pengolahan gambar.
     */
    private function auditImageSupport(): void
    {
        $gdReady =

            extension_loaded('gd')

            && function_exists(
                'imagecreatefromjpeg'
            )

            && function_exists(
                'imagecreatefrompng'
            )

            && function_exists(
                'imagecreatefromwebp'
            )

            && function_exists(
                'imagejpeg'
            );

        $this->addCheck(

            'PHP GD',

            $gdReady ? 'PASS' : 'BLOCKED',

            $gdReady

                ? 'Dukungan JPEG, PNG, dan WebP tersedia.'

                : 'Ekstensi GD atau dukungan format gambar belum lengkap.'

        );

        $this->addCheck(

            'Public Storage Link',

            is_dir(public_path('storage'))

                ? 'PASS'

                : 'WARNING',

            is_dir(public_path('storage'))

                ? 'Direktori public/storage ditemukan.'

                : 'Public storage belum tersedia.'

        );
    }

    /**
     * Memeriksa kesiapan akun berdasarkan
     * informasi yang tersimpan secara lokal.
     */
    private function auditAccounts(): void
    {
        if (! Schema::hasTable(
            'social_media_accounts'
        )) {

            return;
        }

        foreach (
            SocialMediaAccount::PLATFORMS
            as $platform => $label
        ) {

            try {

                $account = SocialMediaAccount::query()

                    ->where(
                        'platform',
                        $platform
                    )

                    ->first();

                if ($account === null) {

                    $this->addCheck(

                        'Akun ' . $label,

                        'WARNING',

                        'Akun belum dikonfigurasi.'

                    );

                    continue;
                }

                $ready = $account->isConfigured();

                $this->addCheck(

                    'Akun ' . $label,

                    $ready ? 'PASS' : 'WARNING',

                    $ready

                        ? 'Memenuhi pemeriksaan kesiapan Model secara lokal.'

                        : 'Akun belum aktif atau belum memenuhi persyaratan verifikasi.'

                );

            } catch (Throwable $exception) {

                $this->addCheck(

                    'Akun ' . $label,

                    'BLOCKED',

                    'Konfigurasi atau token akun tidak dapat diperiksa.'

                );
            }
        }
    }

    /**
     * Memeriksa distribusi yang membutuhkan
     * penanganan sebelum aktivasi.
     */
    private function auditPublications(): void
    {
        if (! Schema::hasTable(
            'social_media_publications'
        )) {

            return;
        }

        $statuses = [

            'draft',

            'scheduled',

            'queued',

            'publishing',

            'published',

            'failed',

            'uncertain',

            'cancelled',

        ];

        foreach ($statuses as $status) {

            $count = SocialMediaPublication::query()

                ->where(
                    'status',
                    $status
                )

                ->count();

            $level = match (true) {

                $count === 0 =>
                    'PASS',

                in_array(
                    $status,
                    [
                        'scheduled',
                        'queued',
                        'publishing',
                        'uncertain',
                    ],
                    true
                ) =>
                    'BLOCKED',

                $status === 'failed' =>
                    'WARNING',

                default =>
                    'PASS',

            };

            $this->addCheck(

                'Distribusi: ' . $status,

                $level,

                'Jumlah distribusi: '
                    . $count

            );
        }

        // Mendeteksi data Published
        // tanpa External Post ID.

        $invalidPublished =
            SocialMediaPublication::query()

                ->where(
                    'status',
                    'published'
                )

                ->where(function ($query): void {

                    $query

                        ->whereNull(
                            'external_post_id'
                        )

                        ->orWhere(
                            'external_post_id',
                            ''
                        );

                })

                ->count();

        $this->addCheck(

            'Published tanpa Post ID',

            $invalidPublished === 0

                ? 'PASS'

                : 'BLOCKED',

            'Jumlah distribusi bermasalah: '
                . $invalidPublished

        );

        // Mendeteksi duplikasi identitas posting.

        $duplicates = DB::table(
            'social_media_publications'
        )

            ->select(
                'social_media_account_id',
                'external_post_id'
            )

            ->whereNotNull(
                'external_post_id'
            )

            ->groupBy(
                'social_media_account_id',
                'external_post_id'
            )

            ->havingRaw(
                'COUNT(*) > 1'
            );

        $duplicateCount = DB::query()

            ->fromSub(
                $duplicates,
                'duplicate_posts'
            )

            ->count();

        $this->addCheck(

            'Duplicate External Post ID',

            $duplicateCount === 0

                ? 'PASS'

                : 'BLOCKED',

            'Jumlah kelompok Post ID duplikat: '
                . $duplicateCount

        );
    }

    /**
     * Menyimpan hasil pemeriksaan.
     */
    private function addCheck(
        string $component,
        string $status,
        string $message
    ): void {

        $this->checks[] = [

            $component,

            $status,

            $message,

        ];

        if ($status === 'BLOCKED') {

            $this->blockers++;

        }

        if ($status === 'WARNING') {

            $this->warnings++;

        }
    }

    /**
     * Menampilkan hasil akhir audit.
     */
    private function displayResults(): void
    {
        $this->table(

            [

                'Komponen',

                'Status',

                'Keterangan',

            ],

            $this->checks

        );

        $this->newLine();

        $this->line(

            'Jumlah pemeriksaan: '
                . count($this->checks)

        );

        $this->line(

            'Blocker: '
                . $this->blockers

        );

        $this->line(

            'Warning: '
                . $this->warnings

        );

        if ($this->blockers > 0) {

            $this->error(
                'Masih terdapat blocker. Jangan aktifkan publikasi otomatis.'
            );

        } else {

            $this->info(
                'Tidak ditemukan blocker pada ruang lingkup audit lokal.'
            );
        }

        $this->warn(
            'Hasil audit bukan persetujuan aktivasi. Pengujian fungsional, keamanan, API, dan deployment tetap diperlukan.'
        );

        $this->line(
            'Tidak ada perubahan data atau pengiriman postingan.'
        );
    }
}
