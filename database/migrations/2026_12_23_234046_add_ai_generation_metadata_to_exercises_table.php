<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exercises', function (Blueprint $table) {
            $table->string('ai_generation_key', 120)
                ->nullable()
                ->unique();

            $table->string('ai_model')
                ->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('exercises', function (Blueprint $table) {
            $table->dropUnique(['ai_generation_key']);

            $table->dropColumn([
                'ai_generation_key',
                'ai_model',
            ]);
        });
    }
};
