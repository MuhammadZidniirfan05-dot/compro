<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_divisions', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('code', 10)->default('01');
            $table->string('short_label', 100);
            $table->string('name');
            $table->text('summary')->nullable();
            $table->string('image')->nullable();
            $table->json('services');
            $table->json('highlights')->nullable();
            $table->string('layout_variant', 50)->default('overlap-right');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_divisions');
    }
};
