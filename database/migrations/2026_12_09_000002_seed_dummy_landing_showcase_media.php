<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('landing_media_items')->count() > 0) {
            return;
        }

        $now = now();

        DB::table('landing_media_items')->insert([
            [
                'media_type' => 'photo',
                'title' => 'Rekam Aktivitas Harian dari Rumah',
                'caption' => 'Cukup gunakan kamera HP dengan pencahayaan yang jelas.',
                'author_name' => null,
                'file_path' => 'public/assets/figma/steps-01.png',
                'thumbnail_path' => null,
                'external_url' => null,
                'is_featured' => false,
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'media_type' => 'photo',
                'title' => 'Proses QC & Verifikasi Terstruktur',
                'caption' => 'Setiap laporan video dicek oleh tim QC secara transparan.',
                'author_name' => null,
                'file_path' => 'public/assets/figma/steps-03.png',
                'thumbnail_path' => null,
                'external_url' => null,
                'is_featured' => false,
                'sort_order' => 2,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'media_type' => 'photo',
                'title' => 'Pencairan Mingguan Tepat Waktu',
                'caption' => 'Pantau estimasi cuan dan riwayat pembayaran langsung dari dashboard.',
                'author_name' => null,
                'file_path' => 'public/assets/figma/hero-07.png',
                'thumbnail_path' => null,
                'external_url' => null,
                'is_featured' => false,
                'sort_order' => 3,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'media_type' => 'video',
                'title' => 'Cerita Kontributor: Mulai dari Rumah',
                'caption' => 'Video highlight kontributor KameraKita.',
                'author_name' => 'Asha Aulia • Kontributor',
                'file_path' => null,
                'thumbnail_path' => 'public/assets/figma/cta-05.png',
                'external_url' => 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerBlazes.mp4',
                'is_featured' => true,
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'media_type' => 'video',
                'title' => 'Tips Lolos QC Tanpa Revisi',
                'caption' => 'Panduan singkat framing dan pencahayaan.',
                'author_name' => 'Tim QC • KameraKita',
                'file_path' => null,
                'thumbnail_path' => 'public/assets/figma/cta-06.png',
                'external_url' => 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerEscapes.mp4',
                'is_featured' => false,
                'sort_order' => 2,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        DB::table('landing_media_items')
            ->where('file_path', 'like', 'public/assets/figma/%')
            ->orWhere('thumbnail_path', 'like', 'public/assets/figma/%')
            ->delete();
    }
};
