<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exercises', function (Blueprint $table) {
            $table->id();

            $table->foreignId('chapter_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('author_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('title_fr')->nullable();
            $table->string('title_ar')->nullable();
            $table->string('slug');

            $table->text('description_fr')->nullable();
            $table->text('description_ar')->nullable();

            $table->string('difficulty')->default('easy');
            $table->string('kind')->default('practice');
            $table->string('status')->default('draft');

            $table->unsignedInteger('duration_minutes')
                ->nullable();

            $table->timestamp('published_at')->nullable();

            $table->unique(['chapter_id', 'slug']);
            $table->timestamps();
        });

        Schema::create('questions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('exercise_id')
                ->constrained()
                ->restrictOnDelete();

            $table->longText('question_fr')->nullable();
            $table->longText('question_ar')->nullable();

            $table->string('type')->default('multiple_choice');

            $table->longText('explanation_fr')->nullable();
            $table->longText('explanation_ar')->nullable();

            $table->string('image_path')->nullable();

            $table->unsignedSmallInteger('points')->default(1);
            $table->unsignedInteger('position')->default(1);

            $table->timestamps();
        });

        Schema::create('answer_options', function (Blueprint $table) {
            $table->id();

            $table->foreignId('question_id')
                ->constrained()
                ->restrictOnDelete();

            $table->text('answer_fr')->nullable();
            $table->text('answer_ar')->nullable();
            $table->boolean('is_correct')->default(false);

            $table->unsignedInteger('position')->default(1);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('answer_options');
        Schema::dropIfExists('questions');
        Schema::dropIfExists('exercises');
    }
};
