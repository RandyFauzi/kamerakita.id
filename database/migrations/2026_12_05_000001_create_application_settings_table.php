<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('application_settings', function (Blueprint $table): void {
            $table->string('key')->primary();
            $table->boolean('enabled');
            $table->unsignedBigInteger('revision')->default(1);
        });

        DB::table('application_settings')->insert(['key' => 'main_account', 'enabled' => true]);
    }

    public function down(): void
    {
        Schema::dropIfExists('application_settings');
    }
};
