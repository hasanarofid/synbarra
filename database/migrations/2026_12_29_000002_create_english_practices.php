<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('english_practices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('goal_id')->constrained()->cascadeOnDelete();
            $table->uuid('session_id');
            $table->date('day');
            $table->unsignedInteger('seconds')->default(0);
            $table->string('term', 100)->nullable();
            $table->text('note')->nullable();
            $table->unique(['user_id', 'session_id']);
            $table->unique(['goal_id', 'term']);
            $table->index(['goal_id', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('english_practices');
    }
};