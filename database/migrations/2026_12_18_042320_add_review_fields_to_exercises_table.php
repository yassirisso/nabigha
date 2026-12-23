<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exercises', function (Blueprint $table) {

            $table->timestamp('submitted_at')->nullable();

            $table->timestamp('reviewed_at')->nullable();

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('review_note')->nullable();

            $table->timestamp('first_published_at')->nullable();
        });

        DB::table('exercises')
            ->whereNotNull('published_at')
            ->update([
                'first_published_at' => DB::raw('published_at'),
            ]);
    }

    public function down(): void
    {
        Schema::table('exercises', function (Blueprint $table) {

            $table->dropConstrainedForeignId('reviewed_by');

            $table->dropColumn([
                'submitted_at',
                'reviewed_at',
                'review_note',
                'first_published_at',
            ]);
        });
    }
};
