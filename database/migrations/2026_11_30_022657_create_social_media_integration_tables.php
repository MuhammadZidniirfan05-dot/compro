
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | SOCIAL MEDIA ACCOUNTS
        |--------------------------------------------------------------------------
        */

        Schema::create('social_media_accounts', function (Blueprint $table) {

            $table->id();

            $table->string('platform', 30)->unique();

            $table->string('name');

            $table->string('external_account_id')->nullable();

            $table->string('username')->nullable();

            $table->string('profile_url', 2048)->nullable();

            // Token disimpan menggunakan encrypted cast pada Model.

            $table->text('access_token')->nullable();

            $table->timestamp('token_expires_at')->nullable();

            $table->timestamp('connected_at')->nullable();

            $table->boolean('is_active')->default(false);

            $table->timestamps();

        });

        /*
        |--------------------------------------------------------------------------
        | SOCIAL MEDIA PUBLICATIONS
        |--------------------------------------------------------------------------
        */

        Schema::create('social_media_publications', function (Blueprint $table) {

            $table->id();

            // Relasi dengan empat pilar publikasi.

            $table->morphs(
                'publishable',
                'smp_publishable_index'
            );

            // Akun tujuan.

            $table->foreignId('social_media_account_id')
                ->constrained('social_media_accounts')
                ->restrictOnDelete();

            // Konten media sosial.

            $table->longText('caption')->nullable();

            $table->string('caption_source', 30)
                ->default('manual');

            $table->string('media_path')->nullable();

            $table->string('media_type', 30)
                ->default('image');

            $table->string('source_url', 2048)->nullable();

            // Persetujuan publikasi.

            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('approved_at')->nullable();

            $table->string('content_fingerprint', 64)
                ->nullable();

            // Penjadwalan publikasi.

            $table->timestamp('scheduled_at')->nullable();

            $table->timestamp('queued_at')->nullable();

            $table->timestamp('processing_started_at')
                ->nullable();

            $table->timestamp('published_at')->nullable();

            // Status pengiriman.

            $table->string('status', 30)
                ->default('draft');

            // Pencegahan pengiriman ganda.

            $table->uuid('idempotency_key')->unique();

            // Identitas publikasi pada platform tujuan.

            $table->string('external_container_id')
                ->nullable();

            $table->string('external_post_id')
                ->nullable();

            $table->string('external_post_url', 2048)
                ->nullable();

            // Percobaan ulang dan penanganan kegagalan.

            $table->unsignedInteger('attempt_count')
                ->default(0);

            $table->timestamp('last_attempt_at')->nullable();

            $table->timestamp('next_retry_at')->nullable();

            $table->string('last_error_code', 100)
                ->nullable();

            $table->string('last_error_message', 500)
                ->nullable();

            $table->timestamps();

            // Satu distribusi awal per konten dan akun.

            $table->unique(
                [
                    'publishable_type',
                    'publishable_id',
                    'social_media_account_id',
                ],
                'smp_content_account_unique'
            );

            $table->index(
                ['status', 'scheduled_at'],
                'smp_status_schedule_index'
            );

            $table->index(
                ['status', 'next_retry_at'],
                'smp_status_retry_index'
            );

        });

        /*
        |--------------------------------------------------------------------------
        | SOCIAL MEDIA PUBLISH LOGS
        |--------------------------------------------------------------------------
        */

        Schema::create('social_media_publish_logs', function (Blueprint $table) {

            $table->id();

            $table->foreignId('social_media_publication_id')
                ->constrained('social_media_publications')
                ->restrictOnDelete();

            $table->string('platform', 30);

            $table->string('action', 50);

            $table->string('status', 30);

            $table->unsignedInteger('attempt_number')
                ->default(1);

            $table->unsignedSmallInteger('http_status')
                ->nullable();

            $table->string('external_post_id')->nullable();

            $table->string('error_code', 100)->nullable();

            $table->string('message', 500)->nullable();

            $table->unsignedInteger('duration_ms')
                ->nullable();

            $table->timestamps();

            $table->index(['platform', 'status']);

        });

        /*
        |--------------------------------------------------------------------------
        | AI GENERATION LOGS
        |--------------------------------------------------------------------------
        */

        Schema::create('ai_generation_logs', function (Blueprint $table) {

            $table->id();

            $table->foreignId('social_media_publication_id')
                ->nullable()
                ->constrained('social_media_publications')
                ->nullOnDelete();

            $table->foreignId('requested_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('platform', 30);

            $table->string('provider', 50);

            $table->string('model')->nullable();

            $table->string('tone', 50)->nullable();

            $table->string('status', 30);

            $table->unsignedInteger('input_tokens')
                ->nullable();

            $table->unsignedInteger('output_tokens')
                ->nullable();

            $table->unsignedInteger('duration_ms')
                ->nullable();

            $table->boolean('is_fallback')
                ->default(false);

            $table->string('error_code', 100)->nullable();

            $table->timestamps();

            $table->index(['provider', 'created_at']);

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_generation_logs');

        Schema::dropIfExists('social_media_publish_logs');

        Schema::dropIfExists('social_media_publications');

        Schema::dropIfExists('social_media_accounts');
    }
};
