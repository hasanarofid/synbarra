<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Stage 2: 4-Skill Profile, Placement Assessment, Learning Path, and 5-Track Curriculum.
     */
    public function up(): void
    {
        Schema::table('english_coach_profiles', function (Blueprint $table) {
            $table->unsignedTinyInteger('business_writing_score')->nullable()->after('english_level');
            $table->string('business_writing_level', 32)->default('beginner')->after('business_writing_score');
            $table->unsignedTinyInteger('listening_score')->nullable()->after('business_writing_level');
            $table->string('listening_level', 32)->default('beginner')->after('listening_score');
            $table->unsignedTinyInteger('speaking_score')->nullable()->after('listening_level');
            $table->string('speaking_level', 32)->default('beginner')->after('speaking_score');
            $table->unsignedTinyInteger('vocabulary_score')->nullable()->after('speaking_level');
            $table->string('vocabulary_level', 32)->default('beginner')->after('vocabulary_score');
            $table->timestamp('last_assessed_at')->nullable()->after('onboarding_completed_at');
        });

        Schema::create('english_coach_tracks', function (Blueprint $table) {
            $table->id();
            $table->string('code', 8)->unique();
            $table->string('slug', 64)->unique();
            $table->string('title', 120);
            $table->string('subtitle', 255)->nullable();
            $table->string('target_skill', 32); // business_writing, listening, speaking, vocabulary
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('english_coach_lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('track_id')->constrained('english_coach_tracks')->cascadeOnDelete();
            $table->unsignedSmallInteger('lesson_number')->default(1);
            $table->string('slug', 120)->unique();
            $table->string('title', 160);
            $table->string('difficulty', 32)->default('intermediate');
            $table->string('lesson_type', 32)->default('business_chat'); // business_chat, listening, speaking, roleplay
            $table->unsignedSmallInteger('estimated_minutes')->default(6);
            $table->text('situation_brief');
            $table->text('client_prompt_text');
            $table->string('audio_url')->nullable();
            $table->text('transcript_text')->nullable();
            $table->json('key_phrases_json')->nullable();
            $table->text('ai_system_instruction')->nullable();
            $table->string('status', 24)->default('published'); // draft, published, archived
            $table->timestamps();

            $table->index(['track_id', 'lesson_number']);
            $table->index(['status', 'lesson_type']);
        });

        Schema::create('english_coach_lesson_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained('english_coach_lessons')->cascadeOnDelete();
            $table->string('status', 24)->default('in_progress'); // not_started, in_progress, completed
            $table->unsignedTinyInteger('best_score')->nullable();
            $table->unsignedSmallInteger('attempts_count')->default(0);
            $table->text('last_response_text')->nullable();
            $table->text('last_better_response')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'lesson_id']);
        });

        Schema::create('english_coach_assessment_items', function (Blueprint $table) {
            $table->id();
            $table->string('module_type', 32); // business_chat, listening, speaking, client_meeting, vocabulary
            $table->string('title', 160);
            $table->text('prompt_text');
            $table->string('question_text')->nullable();
            $table->string('audio_url')->nullable();
            $table->string('context_role', 120)->nullable();
            $table->json('expected_criteria')->nullable();
            $table->json('options')->nullable();
            $table->string('correct_answer')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['module_type', 'is_active']);
        });

        Schema::create('english_coach_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 24)->default('in_progress'); // in_progress, completed, abandoned
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->json('summary_json')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::create('english_coach_assessment_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained('english_coach_assessments')->cascadeOnDelete();
            $table->foreignId('assessment_item_id')->constrained('english_coach_assessment_items')->cascadeOnDelete();
            $table->text('user_response_text');
            $table->unsignedTinyInteger('ai_score')->default(0);
            $table->json('ai_rubric_json')->nullable();
            $table->timestamps();

            $table->unique(['assessment_id', 'assessment_item_id'], 'ec_assessment_answer_unique');
        });

        Schema::create('english_coach_learning_paths', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('priority_rank');
            $table->string('focus_skill', 32);
            $table->foreignId('track_id')->constrained('english_coach_tracks')->cascadeOnDelete();
            $table->foreignId('recommended_lesson_id')->nullable()->constrained('english_coach_lessons')->nullOnDelete();
            $table->string('reason_text', 255);
            $table->string('status', 24)->default('active'); // active, completed, dismissed
            $table->timestamps();

            $table->index(['user_id', 'status', 'priority_rank'], 'ec_learning_path_user_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('english_coach_learning_paths');
        Schema::dropIfExists('english_coach_assessment_answers');
        Schema::dropIfExists('english_coach_assessments');
        Schema::dropIfExists('english_coach_assessment_items');
        Schema::dropIfExists('english_coach_lesson_progress');
        Schema::dropIfExists('english_coach_lessons');
        Schema::dropIfExists('english_coach_tracks');

        Schema::table('english_coach_profiles', function (Blueprint $table) {
            $table->dropColumn([
                'business_writing_score',
                'business_writing_level',
                'listening_score',
                'listening_level',
                'speaking_score',
                'speaking_level',
                'vocabulary_score',
                'vocabulary_level',
                'last_assessed_at',
            ]);
        });
    }
};
