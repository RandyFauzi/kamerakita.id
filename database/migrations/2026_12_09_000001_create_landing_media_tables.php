<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('landing_showcase_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_enabled')->default(true);
            $table->string('eyebrow', 80)->default('GALERI & VIDEO');
            $table->string('title', 255)->default('Momen Kontributor & Video Highlight');
            $table->text('subtitle')->nullable();
            $table->string('cta_label', 80)->nullable()->default('Gabung Sekarang');
            $table->string('cta_url', 255)->nullable()->default('/register');
            $table->timestamps();
        });

        DB::table('landing_showcase_settings')->insert([
            'is_enabled' => true,
            'eyebrow' => 'GALERI & VIDEO',
            'title' => 'Momen Kontributor & Video Highlight',
            'subtitle' => 'Cuplikan dokumentasi nyata aktivitas kontributor di lapangan serta video cerita dan panduan singkat dari tim KameraKita.',
            'cta_label' => 'Gabung Sekarang',
            'cta_url' => '/register',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::create('landing_media_items', function (Blueprint $table) {
            $table->id();
            $table->string('media_type', 20); // photo, video
            $table->string('title')->nullable();
            $table->string('caption', 500)->nullable();
            $table->string('author_name', 120)->nullable();
            $table->string('file_path')->nullable();
            $table->string('thumbnail_path')->nullable();
            $table->string('external_url', 500)->nullable();
            $table->boolean('is_featured')->default(false);
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['media_type', 'is_active', 'sort_order'], 'landing_media_type_active_order_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('landing_media_items');
        Schema::dropIfExists('landing_showcase_settings');
    }
};
