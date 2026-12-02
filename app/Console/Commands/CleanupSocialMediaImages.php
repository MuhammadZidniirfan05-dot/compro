<?php

namespace App\Console\Commands;

use App\Models\ItProject;
use App\Models\News;
use App\Models\ProjectTechnology;
use App\Models\Publication;
use App\Models\SocialMediaPublication;
use FilesystemIterator;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class CleanupSocialMediaImages extends Command
{
    protected $signature = 'social-media:cleanup-images
        {--apply : Lakukan penghapusan setelah konfirmasi}';

    protected $description =
        'Memeriksa dan membersihkan gambar hasil konversi media sosial BATANI.';

    /**
     * Direktori khusus gambar hasil konversi.
     */
    private const GENERATED_DIRECTORY =
        'social-media/generated';

    /**
     * Retensi minimum gambar.
     */
    private const RETENTION_DAYS = 30;

    /**
     * Maksimal kandidat dalam satu proses.
     */
    private const MAX_FILES = 100;

    /**
     * Menjalankan pemeriksaan gambar.
     */
    public function handle(): int
    {
        $apply = (bool) $this->option('apply');

        $lock = null;

        $acquired = false;

        try {

            // Pastikan hanya disk lokal yang digunakan.

            if (
                config(
                    'filesystems.disks.public.driver'
                ) !== 'local'
            ) {

                $this->error(
                    'Media Cleanup hanya mendukung disk public lokal.'
                );

                return self::FAILURE;
            }

            // Mencegah beberapa proses cleanup
            // berjalan secara bersamaan.

            $lock = Cache::lock(
                'batani:social-media:cleanup-images',
                600
            );

            $acquired = $lock->get();

            if (! $acquired) {

                $this->warn(
                    'Pemeriksaan gambar sedang berlangsung.'
                );

                return self::SUCCESS;
            }

            $this->info(
                $apply
                    ? 'Mode penghapusan dengan konfirmasi.'
                    : 'Mode DRY RUN. Tidak ada file yang dihapus.'
            );

            // VALIDASI DIREKTORI

            $directory = $this->resolveDirectory();

            if ($directory === null) {

                $this->info(
                    'Direktori gambar hasil konversi belum tersedia.'
                );

                return self::SUCCESS;
            }

            // MEMERIKSA KANDIDAT FILE

            $cutoff = now()
                ->subDays(self::RETENTION_DAYS)
                ->getTimestamp();

            $candidates = $this->findCandidates(
                $directory,
                $cutoff
            );

            if ($candidates === []) {

                $this->info(
                    'Tidak ada kandidat gambar yang memenuhi ketentuan cleanup.'
                );

                return self::SUCCESS;
            }

            // MENAMPILKAN HASIL PEMERIKSAAN

            $this->displayCandidates(
                $candidates
            );

            // DRY RUN TIDAK MENGHAPUS FILE

            if (! $apply) {

                $this->info(
                    'Pemeriksaan selesai. Seluruh file tetap tersimpan.'
                );

                return self::SUCCESS;
            }

            // VALIDASI KEAMANAN PENGHAPUSAN

            $this->assertCleanupAllowed();

            $this->warn(
                'Pastikan scheduler dan seluruh queue worker telah dihentikan serta backup tersedia.'
            );

            if (! $this->confirm(
                'Apakah Anda telah menghentikan worker, memeriksa kandidat, dan menyetujui penghapusan file tersebut?',
                false
            )) {

                $this->info(
                    'Penghapusan dibatalkan.'
                );

                return self::SUCCESS;
            }

            // MELAKUKAN PENGHAPUSAN

            $deleted = 0;

            $skipped = 0;

            $failed = 0;

            $releasedBytes = 0;

            foreach ($candidates as $candidate) {

                // Periksa kembali kondisi sistem
                // sebelum menghapus setiap file.

                $this->assertCleanupAllowed();

                $path = $candidate['path'];

                $filename = $candidate['filename'];

                clearstatcache(
                    true,
                    $path
                );

                // Pastikan direktori tidak berubah.

                if (
                    $this->resolveDirectory()
                        !== $directory
                ) {

                    throw new RuntimeException(
                        'Direktori penyimpanan berubah.'
                    );
                }

                // Pastikan file masih memenuhi
                // ketentuan cleanup.

                if (! $this->isEligibleFile(
                    $path,
                    $directory,
                    $cutoff
                )) {

                    $skipped++;

                    continue;
                }

                // Pastikan metadata file tidak berubah
                // setelah pemeriksaan sebelumnya.

                $currentModifiedAt =
                    @filemtime($path);

                $currentSize =
                    @filesize($path);

                if (
                    $currentModifiedAt
                        !== $candidate['modified_at']

                    || $currentSize
                        !== $candidate['size']
                ) {

                    $skipped++;

                    continue;
                }

                // Periksa kembali referensi database.

                if ($this->isReferenced(
                    $filename
                )) {

                    $skipped++;

                    continue;
                }

                // Penghapusan hanya terhadap
                // file yang sudah diverifikasi.

                if (@unlink($path)) {

                    $deleted++;

                    $releasedBytes +=
                        $candidate['size'];

                } else {

                    $failed++;

                }
            }

            // HASIL PENGHAPUSAN

            $this->table(

                [
                    'Keterangan',
                    'Hasil',
                ],

                [

                    [
                        'File berhasil dihapus',
                        $deleted,
                    ],

                    [
                        'File dilewati',
                        $skipped,
                    ],

                    [
                        'File gagal dihapus',
                        $failed,
                    ],

                    [
                        'Penyimpanan dibebaskan',
                        $this->formatBytes(
                            $releasedBytes
                        ),
                    ],

                ]
            );

            return $failed > 0
                ? self::FAILURE
                : self::SUCCESS;

        } catch (Throwable $exception) {

            // Jangan menampilkan exception mentah.
            // Pemeriksaan dapat melibatkan database.

            $this->error(
                'Media Cleanup dihentikan. Periksa mode maintenance, status distribusi, database, dan direktori penyimpanan.'
            );

            return self::FAILURE;

        } finally {

            if (
                $lock !== null
                && $acquired
            ) {

                try {

                    $lock->release();

                } catch (Throwable $exception) {

                    $this->warn(
                        'Lock belum dapat dilepaskan dan akan kedaluwarsa sesuai batas waktunya.'
                    );

                }
            }
        }
    }

    /**
     * Memastikan direktori cleanup benar-benar
     * berada di dalam disk public lokal.
     */
    private function resolveDirectory(): ?string
    {
        $disk = Storage::disk('public');

        $root = realpath(
            $disk->path('')
        );

        if ($root === false) {

            throw new RuntimeException(
                'Direktori public tidak tersedia.'
            );
        }

        $parent = $root
            . DIRECTORY_SEPARATOR
            . 'social-media';

        $directory = $parent
            . DIRECTORY_SEPARATOR
            . 'generated';

        // Jangan mengikuti symbolic link.

        if (
            is_link($parent)
            || is_link($directory)
        ) {

            throw new RuntimeException(
                'Direktori cleanup tidak boleh berupa symbolic link.'
            );
        }

        if (! file_exists($directory)) {

            return null;
        }

        if (! is_dir($directory)) {

            throw new RuntimeException(
                'Lokasi cleanup bukan direktori.'
            );
        }

        $resolved = realpath(
            $directory
        );

        if (
            $resolved === false

            || $resolved !== $directory
        ) {

            throw new RuntimeException(
                'Lokasi direktori cleanup tidak valid.'
            );
        }

        return $resolved;
    }

    /**
     * Mencari kandidat file yang dapat dibersihkan.
     */
    private function findCandidates(
        string $directory,
        int $cutoff
    ): array {

        $candidates = [];

        $files = new FilesystemIterator(
            $directory,
            FilesystemIterator::SKIP_DOTS
        );

        foreach ($files as $file) {

            $path = $file->getPathname();

            if (! $this->isEligibleFile(
                $path,
                $directory,
                $cutoff
            )) {

                continue;
            }

            $filename = $file->getFilename();

            // File yang masih direferensikan
            // oleh CMS tidak boleh dihapus.

            if ($this->isReferenced(
                $filename
            )) {

                continue;
            }

            $size = @filesize($path);

            $modifiedAt = @filemtime($path);

            if (
                $size === false
                || $modifiedAt === false
            ) {

                continue;
            }

            $candidates[] = [

                'path' => $path,

                'filename' => $filename,

                'size' => $size,

                'modified_at' =>
                    $modifiedAt,

            ];

            // Batasi jumlah file dalam satu proses.

            if (
                count($candidates)
                    >= self::MAX_FILES
            ) {

                break;
            }
        }

        return $candidates;
    }

    /**
     * Memeriksa kelayakan file.
     */
    private function isEligibleFile(
        string $path,
        string $directory,
        int $cutoff
    ): bool {

        if (
            is_link($path)

            || ! is_file($path)
        ) {

            return false;
        }

        // File harus langsung berada
        // di dalam folder generated.

        $resolved = realpath($path);

        if (
            $resolved === false

            || dirname($resolved)
                !== $directory

            || $resolved !== $path
        ) {

            return false;
        }

        $filename = basename($path);

        // Hanya JPEG hasil konversi dengan
        // nama hash SHA-256 sepanjang 64 karakter.

        if (! preg_match(
            '/^[a-f0-9]{64}\.jpg$/D',
            $filename
        )) {

            return false;
        }

        // File yang baru dibuat atau diperbarui
        // tidak boleh dibersihkan.

        $modifiedAt = @filemtime($path);

        if (
            $modifiedAt === false

            || $modifiedAt >= $cutoff
        ) {

            return false;
        }

        return true;
    }

    /**
     * Memeriksa referensi gambar pada distribusi
     * media sosial dan empat Model CMS.
     */
    private function isReferenced(
        string $filename
    ): bool {

        // Nama file telah divalidasi sebagai
        // hash SHA-256 dengan ekstensi JPG.

        $pattern = '%' . $filename . '%';

        $distributionReference =
            SocialMediaPublication::query()

                ->where(
                    'media_path',
                    'like',
                    $pattern
                )

                ->exists();

        if ($distributionReference) {

            return true;
        }

        // Daftar field CMS yang dapat menyimpan
        // lokasi gambar atau referensi gambar.

        $models = [

            News::class => [
                'featured_image',
                'content',
                'excerpt',
            ],

            Publication::class => [
                'cover_image',
                'content',
                'abstract',
                'document_path',
            ],

            ItProject::class => [
                'thumbnail',
                'gallery',
                'description',
                'excerpt',
            ],

            ProjectTechnology::class => [
                'thumbnail',
                'gallery',
                'description',
                'specifications',
                'excerpt',
            ],

        ];

        foreach (
            $models as $modelClass => $fields
        ) {

            $referenced = $modelClass::query()

                ->where(
                    function (Builder $query) use (
                        $fields,
                        $pattern
                    ): void {

                        foreach (
                            $fields as $index => $field
                        ) {

                            if ($index === 0) {

                                $query->where(
                                    $field,
                                    'like',
                                    $pattern
                                );

                            } else {

                                $query->orWhere(
                                    $field,
                                    'like',
                                    $pattern
                                );

                            }
                        }
                    }
                )

                ->exists();

            if ($referenced) {

                return true;
            }
        }

        return false;
    }

    /**
     * Memastikan penghapusan dapat dilakukan
     * dalam kondisi pemeliharaan sistem.
     */
    private function assertCleanupAllowed(): void
    {
        // Publikasi otomatis wajib dinonaktifkan.

        if (config(
            'social_media.publishing.enabled',
            false
        )) {

            throw new RuntimeException(
                'Publikasi otomatis masih aktif.'
            );
        }

        // Penghapusan hanya diizinkan ketika
        // aplikasi berada dalam mode maintenance.

        if (! app()->isDownForMaintenance()) {

            throw new RuntimeException(
                'Aplikasi belum berada dalam mode maintenance.'
            );
        }

        // Jangan menghapus gambar apabila masih
        // terdapat distribusi yang belum selesai.

        $pending = SocialMediaPublication::query()

            ->where(
                function (Builder $query): void {

                    $query

                        ->whereIn('status', [

                            'scheduled',

                            'queued',

                            'publishing',

                            'uncertain',

                        ])

                        ->orWhere(
                            function (
                                Builder $containerQuery
                            ): void {

                                $containerQuery

                                    ->where(
                                        'status',
                                        '!=',
                                        'published'
                                    )

                                    ->whereNotNull(
                                        'external_container_id'
                                    )

                                    ->where(
                                        'external_container_id',
                                        '!=',
                                        ''
                                    );
                            }
                        );
                }
            )

            ->exists();

        if ($pending) {

            throw new RuntimeException(
                'Masih terdapat distribusi atau container yang belum selesai.'
            );
        }
    }

    /**
     * Menampilkan daftar kandidat cleanup.
     */
    private function displayCandidates(
        array $candidates
    ): void {

        $rows = [];

        $totalBytes = 0;

        foreach ($candidates as $candidate) {

            $totalBytes +=
                $candidate['size'];

            $rows[] = [

                $candidate['filename'],

                $this->formatBytes(
                    $candidate['size']
                ),

                date(
                    'd/m/Y H:i',
                    $candidate['modified_at']
                ),

            ];
        }

        $this->table(

            [
                'Nama File',
                'Ukuran',
                'Terakhir Diubah',
            ],

            $rows
        );

        $this->line(
            'Jumlah kandidat: '
            . count($candidates)
        );

        $this->line(
            'Potensi penghematan: '
            . $this->formatBytes($totalBytes)
        );

        $this->line(
            'Retensi minimum: '
            . self::RETENTION_DAYS
            . ' hari.'
        );
    }

    /**
     * Mengonversi ukuran file.
     */
    private function formatBytes(
        int $bytes
    ): string {

        if ($bytes >= 1073741824) {

            return number_format(
                $bytes / 1073741824,
                2
            ) . ' GB';
        }

        if ($bytes >= 1048576) {

            return number_format(
                $bytes / 1048576,
                2
            ) . ' MB';
        }

        if ($bytes >= 1024) {

            return number_format(
                $bytes / 1024,
                2
            ) . ' KB';
        }

        return $bytes . ' B';
    }
}
