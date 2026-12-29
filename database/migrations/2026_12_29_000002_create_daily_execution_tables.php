<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('plan_date');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'plan_date']);
        });
        Schema::create('daily_plan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('mit_slot')->nullable();
            $table->string('title');
            $table->string('priority', 12);
            $table->unsignedInteger('estimated_duration');
            $table->unsignedInteger('actual_duration')->nullable();
            $table->text('notes')->nullable();
            $table->text('obstacles')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->date('rescheduled_to')->nullable();
            $table->timestamps();
            $table->unique(['daily_plan_id', 'task_id']);
            $table->unique(['daily_plan_id', 'mit_slot']);
        });
        Schema::create('user_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('timezone', 64);
            $table->json('schedules');
            $table->text('subscription')->nullable();
            $table->timestamps();
        });
        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 32);
            $table->date('local_date');
            $table->timestamp('scheduled_at');
            $table->timestamp('read_at')->nullable();
            $table->timestamp('notified_at')->nullable();
            $table->string('push_status', 16)->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'type', 'local_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
        Schema::dropIfExists('user_reminders');
        Schema::dropIfExists('daily_plan_items');
        Schema::dropIfExists('daily_plans');
    }
};