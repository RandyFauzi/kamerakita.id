<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Keep only 1 highlighted dummy video active
        DB::table('landing_media_items')
            ->where('media_type', 'video')
            ->where('thumbnail_path', 'public/assets/figma/cta-06.png')
            ->delete();

        // Add 1 static spotlight photo (non-carousel) on the far-right editorial slot
        $hasSpotlight = DB::table('landing_media_items')
            ->where('media_type', 'photo')
            ->where('is_featured', true)
            ->exists();

        if (! $hasSpotlight) {
            DB::table('landing_media_items')->insert([
                'media_type' => 'photo',
                'title' => 'Suasana Perekaman Kontributor',
                'caption' => 'Aktivitas perekaman santai dari rumah dengan panduan terstruktur.',
                'author_name' => 'Dokumentasi KameraKita',
                'file_path' => 'public/assets/figma/cta-06.png',
                'thumbnail_path' => null,
                'external_url' => null,
                'is_featured' => true,
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('landing_media_items')
            ->where('media_type', 'photo')
            ->where('file_path', 'public/assets/figma/cta-06.png')
            ->where('is_featured', true)
            ->delete();
    }
};
