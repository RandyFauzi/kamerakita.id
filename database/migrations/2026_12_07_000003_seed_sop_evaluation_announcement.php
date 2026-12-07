<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('announcements')->insert([
            'title' => 'Pembaruan Sistem & Penyesuaian SOP Perekaman',
            'badge_label' => 'EVALUASI SOP & KEBIJAKAN AKUN',
            'type' => 'info',
            'body' => '<p>Halo Rekan Partner,</p><p>Sehubungan dengan standar review dari pihak Atlas yang saat ini semakin ketat, tim kami sedang melakukan <b>tahap evaluasi dan penyesuaian SOP perekaman</b> serta struktur penggunaan akun (termasuk penonaktifan skema Akun Induk / multiple account).</p><ul><li>Langkah ini dilakukan untuk memastikan seluruh hasil rekaman Anda tetap memenuhi standar QC klien dan <b>aman dalam proses pembayaran</b>.</li><li>Mohon tetap tenang dan pastikan Anda hanya merekam menggunakan akun yang sudah berstatus aktif/disetujui sesuai arahan terbaru.</li></ul><p>Jika ada pembaruan SOP lebih lanjut, akan kami informasikan secara resmi melalui dashboard ini. Terima kasih atas kerja samanya!</p>',
            'cta_label' => 'Baca Panduan',
            'cta_url' => '/panduan',
            'target_roles' => json_encode(['all']),
            'frequency' => 'daily',
            'condition_type' => 'none',
            'priority' => 50,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('announcements')
            ->where('title', 'Pembaruan Sistem & Penyesuaian SOP Perekaman')
            ->delete();
    }
};
