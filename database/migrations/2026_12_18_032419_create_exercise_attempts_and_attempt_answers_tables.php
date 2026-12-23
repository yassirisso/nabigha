<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exercise_attempts', function (Blueprint $table) {

            $table->id();

            $table->foreignId('student_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->foreignId('exercise_id')
                ->nullable()
                ->constrained('exercises')
                ->nullOnDelete();

            $table->foreignId('author_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('exercise_title_fr')->nullable();
            $table->string('exercise_title_ar')->nullable();

            $table->uuid('submission_token');

            $table->unsignedInteger('score')->default(0);
            $table->unsignedInteger('total_points')->default(0);
            $table->unsignedInteger('correct_answers')->default(0);
            $table->unsignedInteger('question_count')->default(0);

            $table->timestamp('completed_at');

            $table->timestamps();

            $table->unique(['student_id', 'submission_token']);
            $table->index(['student_id', 'completed_at']);
            $table->index(['author_id', 'completed_at']);
        });

        Schema::create('attempt_answers', function (Blueprint $table) {

            $table->id();

            $table->foreignId('exercise_attempt_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('question_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->foreignId('answer_option_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->text('question_fr')->nullable();
            $table->text('question_ar')->nullable();

            $table->text('selected_answer_fr')->nullable();
            $table->text('selected_answer_ar')->nullable();

            $table->text('correct_answer_fr')->nullable();
            $table->text('correct_answer_ar')->nullable();

            $table->boolean('is_correct')->default(false);

            $table->unsignedInteger('earned_points')->default(0);
            $table->unsignedInteger('possible_points')->default(0);

            $table->timestamps();

            $table->unique(['exercise_attempt_id', 'question_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attempt_answers');
        Schema::dropIfExists('exercise_attempts');
    }
};
