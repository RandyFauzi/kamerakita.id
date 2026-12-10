<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('households', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name');
            $table->string('province', 120);
            $table->string('city', 120);
            $table->string('district', 120)->nullable();
            $table->text('address');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->float('accuracy_meters')->nullable();
            $table->decimal('quota_hours', 6, 2)->default(50.00);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['province', 'city'], 'households_region_idx');
            $table->index(['latitude', 'longitude'], 'households_coords_idx');
        });

        Schema::table('partners', function (Blueprint $table) {
            $table->foreignId('household_id')->nullable()->after('mitra_parent_id')->constrained('households')->nullOnDelete();
            $table->string('province', 120)->nullable()->after('full_address');
            $table->string('city', 120)->nullable()->after('province');
            $table->string('district', 120)->nullable()->after('city');
            $table->decimal('latitude', 10, 7)->nullable()->after('district');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->float('gps_accuracy_meters')->nullable()->after('longitude');
            $table->timestamp('gps_captured_at')->nullable()->after('gps_accuracy_meters');
        });

        if (Schema::hasTable('announcements')) {
            DB::table('announcements')->insert([
                'title' => 'Lengkapi Alamat Lengkap & Lokasi GPS Anda',
                'badge_label' => 'Data Lokasi Belum Lengkap',
                'type' => 'info',
                'body' => '<p>Mohon lengkapi <b>Detail Alamat</b> dan aktifkan <b>GPS Lokasi Rumah</b> Anda di halaman Profil. Data ini diperlukan untuk pemetaan kuota rekaman per rumah (maksimal 50 jam approved).</p>',
                'cta_label' => 'Isi Alamat & GPS Sekarang',
                'cta_url' => '/profile?focus=address#address',
                'target_roles' => json_encode(['worker', 'mitra', 'rekruter']),
                'frequency' => 'always',
                'condition_type' => 'missing_address_gps',
                'priority' => 95,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('announcements')) {
            DB::table('announcements')->where('condition_type', 'missing_address_gps')->delete();
        }

        Schema::table('partners', function (Blueprint $table) {
            $table->dropConstrainedForeignId('household_id');
            $table->dropColumn([
                'province',
                'city',
                'district',
                'latitude',
                'longitude',
                'gps_accuracy_meters',
                'gps_captured_at',
            ]);
        });

        Schema::dropIfExists('households');
    }
};
