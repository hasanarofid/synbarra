<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['user_id', 'year']);
            $table->index(['user_id', 'is_active']);
        });

        Schema::create('mandala_areas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vision_id')->constrained('visions')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->string('icon', 64)->default('Target');
            $table->string('color', 32)->default('#04D2C5');
            $table->unsignedTinyInteger('priority')->default(1);
            $table->unsignedTinyInteger('position')->default(1);
            $table->text('annual_target')->nullable();
            $table->decimal('current_progress', 5, 2)->default(0);
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'vision_id', 'status']);
            $table->index(['vision_id', 'position']);
        });

        Schema::create('goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vision_id')->constrained('visions')->cascadeOnDelete();
            $table->foreignId('mandala_area_id')->nullable()->constrained('mandala_areas')->nullOnDelete();
            $table->foreignId('parent_goal_id')->nullable()->constrained('goals')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->enum('period_type', ['yearly', 'quarterly', 'monthly', 'weekly', 'custom'])->default('yearly');
            $table->enum('goal_type', ['measurable', 'non_measurable'])->default('measurable');
            $table->enum('progress_mode', ['manual', 'tasks', 'milestones'])->default('manual');
            $table->date('start_date')->nullable();
            $table->date('due_date')->nullable();
            $table->decimal('target_value', 15, 2)->nullable();
            $table->decimal('current_value', 15, 2)->default(0);
            $table->string('unit', 64)->nullable();
            $table->decimal('progress_percentage', 5, 2)->default(0);
            $table->enum('priority', ['low', 'medium', 'high', 'critical'])->default('medium');
            $table->enum('status', ['not_started', 'in_progress', 'on_hold', 'completed', 'cancelled'])->default('not_started');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'vision_id', 'status']);
            $table->index(['mandala_area_id', 'status']);
            $table->index(['parent_goal_id']);
            $table->index(['due_date']);
        });

        Schema::create('milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('goal_id')->constrained('goals')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('due_date')->nullable();
            $table->boolean('is_completed')->default(false);
            $table->timestamp('completed_at')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['goal_id', 'is_completed']);
        });

        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('goal_id')->nullable()->constrained('goals')->nullOnDelete();
            $table->foreignId('milestone_id')->nullable()->constrained('milestones')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('start_date')->nullable();
            $table->date('due_date')->nullable();
            $table->enum('priority', ['low', 'medium', 'high', 'critical'])->default('medium');
            $table->enum('status', ['pending', 'in_progress', 'completed', 'cancelled'])->default('pending');
            $table->unsignedInteger('estimated_duration')->nullable();
            $table->unsignedInteger('actual_duration')->nullable();
            $table->timestamp('completion_date')->nullable();
            $table->boolean('is_priority_focus')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'status', 'due_date']);
            $table->index(['goal_id', 'status']);
            $table->index(['user_id', 'is_priority_focus']);
        });

        Schema::create('habits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('mandala_area_id')->nullable()->constrained('mandala_areas')->nullOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('frequency', ['daily', 'weekdays', 'weekly', 'custom'])->default('daily');
            $table->unsignedInteger('target_duration')->nullable();
            $table->unsignedInteger('target_count')->default(1);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'is_active']);
        });

        Schema::create('habit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('habit_id')->constrained('habits')->cascadeOnDelete();
            $table->date('log_date');
            $table->enum('status', ['completed', 'skipped', 'missed'])->default('completed');
            $table->boolean('completed')->default(true);
            $table->unsignedInteger('actual_duration')->nullable();
            $table->unsignedInteger('actual_count')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['habit_id', 'log_date']);
            $table->index(['user_id', 'log_date', 'status']);
        });

        Schema::create('progress_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('goal_id')->constrained('goals')->cascadeOnDelete();
            $table->decimal('previous_value', 15, 2)->nullable();
            $table->decimal('new_value', 15, 2)->nullable();
            $table->decimal('previous_percentage', 5, 2)->default(0);
            $table->decimal('new_percentage', 5, 2)->default(0);
            $table->enum('source', ['manual', 'task_auto', 'milestone_auto'])->default('manual');
            $table->text('notes')->nullable();
            $table->timestamp('logged_at')->useCurrent();
            $table->timestamps();

            $table->index(['user_id', 'goal_id', 'logged_at']);
        });

        Schema::create('journal_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('related_goal_id')->nullable()->constrained('goals')->nullOnDelete();
            $table->string('title');
            $table->longText('content');
            $table->enum('entry_type', [
                'daily',
                'weekly_reflection',
                'monthly_reflection',
                'lessons_learned',
                'achievement',
                'personal_notes',
            ])->default('daily');
            $table->date('entry_date');
            $table->string('mood', 32)->nullable();
            $table->json('tags')->nullable();
            $table->boolean('is_private')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'entry_type', 'entry_date']);
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vision_id')->nullable()->constrained('visions')->nullOnDelete();
            $table->enum('review_type', ['weekly', 'monthly', 'quarterly'])->default('weekly');
            $table->string('period_label', 64);
            $table->date('period_start');
            $table->date('period_end');
            $table->json('answers')->nullable();
            $table->unsignedTinyInteger('overall_rating')->nullable();
            $table->text('summary')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'review_type', 'period_start']);
        });

        Schema::create('financial_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['income', 'expense', 'savings', 'investment']);
            $table->enum('category', [
                'salary',
                'freelance_income',
                'synbarra_income',
                'saas_income',
                'investment_income',
                'living_expenses',
                'business_expenses',
                'savings',
                'investment_contributions',
            ]);
            $table->string('title');
            $table->decimal('amount', 15, 2);
            $table->date('record_date');
            $table->boolean('is_personal')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'type', 'record_date']);
            $table->index(['user_id', 'category']);
        });

        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->enum('asset_type', ['asset', 'liability'])->default('asset');
            $table->string('category', 64)->default('cash');
            $table->decimal('amount', 15, 2);
            $table->date('valuation_date');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'asset_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assets');
        Schema::dropIfExists('financial_records');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('journal_entries');
        Schema::dropIfExists('progress_logs');
        Schema::dropIfExists('habit_logs');
        Schema::dropIfExists('habits');
        Schema::dropIfExists('tasks');
        Schema::dropIfExists('milestones');
        Schema::dropIfExists('goals');
        Schema::dropIfExists('mandala_areas');
        Schema::dropIfExists('visions');
    }
};
