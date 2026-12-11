<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activation_codes', function (Blueprint $table) {
            if (! Schema::hasColumn('activation_codes', 'target_role')) {
                $table->string('target_role', 32)->default('worker')->after('group_name');
            }
            if (! Schema::hasColumn('activation_codes', 'project_track')) {
                $table->string('project_track', 32)->default('household')->after('target_role');
            }
        });
    }

    public function down(): void
    {
        Schema::table('activation_codes', function (Blueprint $table) {
            foreach (['project_track', 'target_role'] as $col) {
                if (Schema::hasColumn('activation_codes', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
