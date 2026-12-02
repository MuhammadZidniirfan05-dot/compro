
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table(
            'social_media_publications',
            function (Blueprint $table) {

                $table->string(
                    'container_fingerprint',
                    64
                )->nullable();

            }
        );
    }

    public function down(): void
    {
        Schema::table(
            'social_media_publications',
            function (Blueprint $table) {

                $table->dropColumn(
                    'container_fingerprint'
                );

            }
        );
    }
};
