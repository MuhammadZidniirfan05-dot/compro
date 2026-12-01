
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLE =
        'social_media_publications';

    private const INDEX =
        'social_publications_account_post_unique';

    /**
     * Menambahkan perlindungan terhadap
     * duplikasi External Post ID.
     */
    public function up(): void
    {
        // Pastikan publikasi otomatis tidak aktif
        // ketika struktur database diperbarui.

        if (config(
            'social_media.publishing.enabled',
            false
        )) {

            throw new \RuntimeException(
                'Nonaktifkan publikasi otomatis sebelum menjalankan migration.'
            );

        }

        // Periksa apakah terdapat External Post ID
        // yang digunakan oleh lebih dari satu
        // distribusi pada akun yang sama.

        $duplicates = DB::table(self::TABLE)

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

        $duplicateExists = DB::query()

            ->fromSub(
                $duplicates,
                'duplicate_posts'
            )

            ->exists();

        if ($duplicateExists) {

            throw new \RuntimeException(
                'Ditemukan duplikasi External Post ID. Lakukan rekonsiliasi data sebelum menambahkan unique index.'
            );

        }

        // Tambahkan composite unique index.

        Schema::table(
            self::TABLE,
            function (Blueprint $table): void {

                $table->unique(

                    [
                        'social_media_account_id',
                        'external_post_id',
                    ],

                    self::INDEX

                );
            }
        );
    }

    /**
     * Menghapus index tanpa menghapus
     * data distribusi media sosial.
     */
    public function down(): void
    {
        Schema::table(
            self::TABLE,
            function (Blueprint $table): void {

                $table->dropUnique(
                    self::INDEX
                );

            }
        );
    }
};
