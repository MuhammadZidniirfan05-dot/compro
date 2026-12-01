
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table(
            'social_media_accounts',
            function (Blueprint $table) {

                $table->timestamp(
                    'data_access_expires_at'
                )->nullable();

                $table->timestamp(
                    'last_verification_at'
                )->nullable();

                $table->string(
                    'verification_status',
                    30
                )->default('pending');

            }
        );
    }

    public function down(): void
    {
        Schema::table(
            'social_media_accounts',
            function (Blueprint $table) {

                $table->dropColumn([
                    'data_access_expires_at',
                    'last_verification_at',
                    'verification_status',
                ]);

            }
        );
    }
};
