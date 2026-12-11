<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `partners` MODIFY `partner_role` ENUM('worker', 'mitra', 'rekruter', 'main_account', 'business_owner') NOT NULL");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `partners` MODIFY `partner_role` ENUM('worker', 'mitra', 'rekruter', 'main_account') NOT NULL");
        }
    }
};
