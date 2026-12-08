<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_boards', function (Blueprint $table) {
            $table->id();
            $table->string('name', 180);
            $table->text('description')->nullable();
            $table->string('color', 30)->default('blue');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('admin_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('board_id')->constrained('admin_boards')->cascadeOnDelete();
            $table->string('title', 255);
            $table->longText('description')->nullable();
            $table->string('status', 30)->default('backlog');
            $table->string('priority', 20)->default('normal');
            $table->unsignedInteger('position')->default(0);
            $table->date('start_date')->nullable();
            $table->date('due_date')->nullable();
            $table->json('labels')->nullable();
            $table->foreignId('pic_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['board_id', 'status', 'position'], 'admin_tasks_board_status_pos_idx');
            $table->index(['board_id', 'start_date', 'due_date'], 'admin_tasks_board_dates_idx');
        });

        Schema::create('admin_task_checklists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('admin_tasks')->cascadeOnDelete();
            $table->string('title', 255);
            $table->boolean('is_done')->default(false);
            $table->foreignId('pic_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('due_date')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['task_id', 'position'], 'admin_task_checklists_task_pos_idx');
        });

        Schema::create('admin_task_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('admin_tasks')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('admin_task_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('board_id')->constrained('admin_boards')->cascadeOnDelete();
            $table->foreignId('task_id')->nullable()->constrained('admin_tasks')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 50);
            $table->text('message');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['board_id', 'created_at'], 'admin_task_activities_board_time_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_task_activities');
        Schema::dropIfExists('admin_task_comments');
        Schema::dropIfExists('admin_task_checklists');
        Schema::dropIfExists('admin_tasks');
        Schema::dropIfExists('admin_boards');
    }
};
