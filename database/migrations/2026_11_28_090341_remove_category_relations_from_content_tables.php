<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menghapus seluruh relasi kategori dari
     * tabel konten BATANI.
     */
    public function up(): void
    {
        // ==========================================
        // 1. HAPUS FOREIGN KEY DAN KOLOM NEWS
        // ==========================================

        Schema::table('news', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
        });

        Schema::table('news', function (Blueprint $table) {
            $table->dropColumn('category_id');
        });

        // ==========================================
        // 2. HAPUS FOREIGN KEY DAN KOLOM PUBLICATIONS
        // ==========================================

        Schema::table('publications', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
        });

        Schema::table('publications', function (Blueprint $table) {
            $table->dropColumn('category_id');
        });

        // ==========================================
        // 3. HAPUS FOREIGN KEY DAN KOLOM IT PROJECTS
        // ==========================================

        Schema::table('it_projects', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
        });

        Schema::table('it_projects', function (Blueprint $table) {
            $table->dropColumn('category_id');
        });

        // ==========================================
        // 4. HAPUS TABEL KATEGORI
        // ==========================================

        Schema::dropIfExists('news_categories');

        Schema::dropIfExists('publication_categories');

        Schema::dropIfExists('project_categories');
    }

    /**
     * Mengembalikan struktur tabel kategori
     * apabila migration di-rollback.
     *
     * Catatan:
     * Data kategori lama tidak dapat dipulihkan
     * secara otomatis melalui rollback ini.
     */
    public function down(): void
    {
        // ==========================================
        // 1. BUAT KEMBALI TABEL NEWS CATEGORIES
        // ==========================================

        Schema::create('news_categories', function (Blueprint $table) {
            $table->id();

            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();

            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });

        // ==========================================
        // 2. BUAT KEMBALI TABEL PUBLICATION CATEGORIES
        // ==========================================

        Schema::create('publication_categories', function (Blueprint $table) {
            $table->id();

            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();

            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });

        // ==========================================
        // 3. BUAT KEMBALI TABEL PROJECT CATEGORIES
        // ==========================================

        Schema::create('project_categories', function (Blueprint $table) {
            $table->id();

            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();

            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });

        // ==========================================
        // 4. KEMBALIKAN KOLOM DAN FOREIGN KEY NEWS
        // ==========================================

        Schema::table('news', function (Blueprint $table) {
            $table->foreignId('category_id')
                ->nullable()
                ->constrained('news_categories')
                ->nullOnDelete();
        });

        // ==========================================
        // 5. KEMBALIKAN KOLOM DAN FOREIGN KEY PUBLICATIONS
        // ==========================================

        Schema::table('publications', function (Blueprint $table) {
            $table->foreignId('category_id')
                ->nullable()
                ->constrained('publication_categories')
                ->nullOnDelete();
        });

        // ==========================================
        // 6. KEMBALIKAN KOLOM DAN FOREIGN KEY IT PROJECTS
        // ==========================================

        Schema::table('it_projects', function (Blueprint $table) {
            $table->foreignId('category_id')
                ->nullable()
                ->constrained('project_categories')
                ->nullOnDelete();
        });
    }
};
