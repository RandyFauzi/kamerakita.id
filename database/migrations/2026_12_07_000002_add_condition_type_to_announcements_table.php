<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->string('condition_type', 40)->default('none')->after('frequency');
        });

        DB::table('announcements')->insert([
            'title' => 'Tolong Masukkan NIK Anda',
            'badge_label' => 'Data Profil Belum Lengkap',
            'type' => 'warning',
            'body' => '<p>Nomor Induk Kependudukan (NIK) Anda masih kosong. Mohon segera lengkapi NIK pada halaman Profil demi kelancaran administrasi, perpajakan, dan proses pembayaran.</p>',
            'cta_label' => 'Isi NIK Sekarang',
            'cta_url' => '/profile?focus=nik#nik',
            'target_roles' => json_encode(['worker', 'mitra', 'rekruter']),
            'frequency' => 'always',
            'condition_type' => 'missing_nik_wni',
            'priority' => 100,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('announcements')->where('condition_type', 'missing_nik_wni')->delete();

        Schema::table('announcements', function (Blueprint $table) {
            $table->dropColumn('condition_type');
        });
    }
};
