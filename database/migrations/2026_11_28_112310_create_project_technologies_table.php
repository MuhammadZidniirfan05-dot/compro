
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_technologies', function (Blueprint $table) {

            $table->id();

            // ADMINISTRATOR PENGELOLA

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // INFORMASI UTAMA

            $table->string('title');

            $table->string('slug')->unique();

            $table->text('excerpt')->nullable();

            $table->longText('description')->nullable();

            // INFORMASI IMPLEMENTASI

            $table->string('client')->nullable();

            $table->string('location')->nullable();

            // SPESIFIKASI TEKNOLOGI

            $table->longText('specifications')->nullable();

            $table->json('technologies')->nullable();

            // DOKUMENTASI PROYEK

            $table->string('thumbnail')->nullable();

            $table->json('gallery')->nullable();

            $table->string('video_url', 2048)->nullable();

            $table->string('project_url', 2048)->nullable();

            // WAKTU PELAKSANAAN

            $table->date('started_at')->nullable();

            $table->date('completed_at')->nullable();

            // STATUS PENGEMBANGAN TEKNOLOGI

            $table->string('development_status')
                ->default('concept');

            // STATUS PUBLIKASI WEBSITE

            $table->string('status')
                ->default('draft');

            $table->timestamp('published_at')->nullable();

            // SEO

            $table->string('seo_title')->nullable();

            $table->text('seo_description')->nullable();

            // STATISTIK

            $table->unsignedBigInteger('views_count')
                ->default(0);

            $table->timestamps();

            // INDEX

            $table->index(['status', 'published_at']);

            $table->index('development_status');

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_technologies');
    }
};