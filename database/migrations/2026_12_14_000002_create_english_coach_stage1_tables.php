<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Stage 1: Google social linking and English Coach learner profile.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'avatar')) {
                $table->string('avatar')->nullable()->after('email');
            }
            $table->string('password')->nullable()->change();
        });

        Schema::create('user_social_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('provider', 32); // e.g., 'google'
            $table->string('provider_subject', 191); // stable Google `sub`
            $table->string('email')->nullable();
            $table->string('avatar_url')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();

            $table->unique(['provider', 'provider_subject']);
            $table->index(['user_id', 'provider']);
        });

        Schema::create('english_coach_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('english_level', 32)->default('intermediate'); // beginner, intermediate, advanced
            $table->string('learning_goal', 64)->default('professional_communication');
            $table->unsignedSmallInteger('daily_target_minutes')->default(20);
            $table->string('feedback_language', 16)->default('id'); // id, en
            $table->string('preferred_accent', 64)->default('American English');
            $table->timestamp('onboarding_completed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('english_coach_profiles');
        Schema::dropIfExists('user_social_accounts');

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'avatar')) {
                $table->dropColumn('avatar');
            }
        });
    }
};
