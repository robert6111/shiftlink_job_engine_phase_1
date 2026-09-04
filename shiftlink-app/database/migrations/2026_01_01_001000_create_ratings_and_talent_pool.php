<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One ratings table covers both directions. rater_role records which side
 * submitted it, and the unique key guarantees at most one rating per side per
 * completed booking.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('worker_profile_id')->constrained()->cascadeOnDelete();
            $table->string('rater_role', 12);
            $table->foreignId('rater_user_id')->constrained('users');
            $table->unsignedTinyInteger('score');
            $table->unsignedTinyInteger('punctuality')->nullable();
            $table->unsignedTinyInteger('professionalism')->nullable();
            $table->unsignedTinyInteger('communication')->nullable();
            $table->string('comment', 1000)->nullable();
            $table->boolean('would_work_again')->nullable();
            $table->timestamps();

            $table->unique(['booking_id', 'rater_role'], 'rating_side_unique');
            $table->index(['worker_profile_id', 'rater_role']);
            $table->index(['employer_id', 'rater_role']);
        });

        Schema::create('talent_pool_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('worker_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('added_by')->constrained('users');
            $table->string('notes', 500)->nullable();
            $table->unsignedSmallInteger('engagements_count')->default(0);
            $table->date('last_worked_on')->nullable();
            $table->decimal('average_rating', 3, 2)->nullable();
            $table->timestamps();

            $table->unique(['employer_id', 'worker_profile_id'], 'talent_pair_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('talent_pool_entries');
        Schema::dropIfExists('ratings');
    }
};
