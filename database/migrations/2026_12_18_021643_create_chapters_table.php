<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chapters', function (Blueprint $table) {
            $table->id();

            $table->foreignId('curriculum_subject_id')
                ->constrained('curriculum_subjects')
                ->restrictOnDelete();

            $table->foreignId('semester_id')
                ->constrained('semesters')
                ->restrictOnDelete();

            $table->string('name_fr');
            $table->string('name_ar');
            $table->string('slug');

            $table->longText('summary_fr')->nullable();
            $table->longText('summary_ar')->nullable();

            $table->unsignedInteger('position')->default(1);
            $table->string('status')->default('draft');

            $table->unique([
                'curriculum_subject_id',
                'slug'
            ]);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chapters');
    }
};
