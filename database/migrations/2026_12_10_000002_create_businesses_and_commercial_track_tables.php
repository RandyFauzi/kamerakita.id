<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('businesses')) {
            Schema::create('businesses', function (Blueprint $table) {
                $table->id();
                $table->string('code', 32)->unique();
                $table->uuid('owner_partner_id')->nullable()->index();
                $table->uuid('mitra_partner_id')->nullable()->index();
                $table->string('business_name');
                $table->string('business_category', 64)->default('other');
                $table->string('legal_entity_type', 32)->default('perorangan');
                $table->string('nib_number', 64)->nullable();
                $table->string('pic_name')->nullable();
                $table->string('pic_phone', 32)->nullable();
                $table->string('province', 120)->nullable();
                $table->string('city', 120)->nullable();
                $table->string('district', 120)->nullable();
                $table->text('full_address')->nullable();
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->decimal('gps_accuracy_meters', 8, 2)->nullable();
                $table->string('operating_hours', 120)->nullable();
                $table->json('allowed_activity_groups')->nullable();
                $table->timestamp('site_permission_signed_at')->nullable();
                $table->string('site_permission_signer_name')->nullable();
                $table->string('site_permission_ip', 45)->nullable();
                $table->string('verification_status', 32)->default('approved')->index();
                $table->timestamp('verified_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('partners', function (Blueprint $table) {
            if (! Schema::hasColumn('partners', 'project_track')) {
                $table->string('project_track', 32)->default('household')->after('partner_role')->index();
            }
            if (! Schema::hasColumn('partners', 'business_id')) {
                $table->unsignedBigInteger('business_id')->nullable()->after('household_id')->index();
            }
            if (! Schema::hasColumn('partners', 'narration_language')) {
                $table->string('narration_language', 16)->nullable()->default('id')->after('project_track');
            }
            if (! Schema::hasColumn('partners', 'commercial_consent_signed_at')) {
                $table->timestamp('commercial_consent_signed_at')->nullable()->after('gps_captured_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('partners', function (Blueprint $table) {
            foreach (['commercial_consent_signed_at', 'narration_language', 'business_id', 'project_track'] as $col) {
                if (Schema::hasColumn('partners', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::dropIfExists('businesses');
    }
};
