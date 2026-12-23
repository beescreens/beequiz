<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quizzes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 6)->unique();
            $table->string('owner_token_hash', 64);
            $table->string('title');
            $table->text('description')->nullable();
            $table->json('settings');
            $table->json('questions');
            $table->string('status', 16)->default('active')->index();
            $table->unsignedSmallInteger('current_question')->nullable();
            $table->timestamps();
        });

        Schema::create('quiz_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->uuid('participant_id');
            $table->unsignedSmallInteger('question_index');
            $table->text('answer');
            $table->timestamps();

            $table->unique(['quiz_id', 'participant_id', 'question_index']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_responses');
        Schema::dropIfExists('quizzes');
    }
};
