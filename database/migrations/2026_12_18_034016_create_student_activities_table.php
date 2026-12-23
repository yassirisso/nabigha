<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_activities', function (Blueprint $table) {

            $table->id();

            $table->foreignId('student_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->date('activity_date');

            $table->unsignedInteger('quiz_seconds')->default(0);
            $table->unsignedInteger('browsing_seconds')->default(0);

            $table->unsignedBigInteger('last_slot')->default(0);

            $table->timestamps();

            $table->unique(['student_id', 'activity_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_activities');
    }
};
