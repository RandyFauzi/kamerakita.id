<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('atlas_worker_rejection_summaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('atlas_worker_id')->constrained('atlas_workers')->cascadeOnDelete();
            $table->unsignedSmallInteger('cycle_number')->nullable();
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('total_hours', 10, 4)->default(0);
            $table->decimal('billable_hours', 10, 4)->default(0);
            $table->decimal('pending_hours', 10, 4)->default(0);
            $table->decimal('rejected_hours', 10, 4)->default(0);
            $table->decimal('rejected_processing_hours', 10, 4)->default(0);
            $table->decimal('rejected_autoqa_hours', 10, 4)->default(0);
            $table->json('reasons')->nullable();
            $table->string('main_reason')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->unique(['atlas_worker_id', 'period_start', 'period_end'], 'aw_rej_summary_worker_period_unique');
            $table->index(['period_start', 'period_end'], 'aw_rej_summary_period_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('atlas_worker_rejection_summaries');
    }
};
