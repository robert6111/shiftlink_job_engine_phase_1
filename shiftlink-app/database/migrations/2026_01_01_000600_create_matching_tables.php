<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Deterministic Phase 1 matching. matching_scores holds the current score for
 * a worker/request pair; matching_score_histories is an append-only record of
 * every calculation for audit and troubleshooting.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('matching_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staffing_request_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('worker_profile_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('triggered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('trigger', 60);
            $table->unsignedInteger('pairs_evaluated')->default(0);
            $table->unsignedInteger('duration_ms')->default(0);
            $table->timestamps();

            $table->index('created_at');
        });

        Schema::create('matching_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staffing_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('worker_profile_id')->constrained()->cascadeOnDelete();
            $table->decimal('total_score', 5, 2);
            $table->decimal('skills_score', 5, 2);
            $table->decimal('experience_score', 5, 2);
            $table->decimal('availability_score', 5, 2);
            $table->decimal('location_score', 5, 2);
            $table->decimal('documents_score', 5, 2);
            $table->decimal('rating_score', 5, 2);
            $table->json('explanation');
            $table->timestamp('calculated_at');
            $table->timestamps();

            $table->unique(['staffing_request_id', 'worker_profile_id'], 'ms_pair_unique');
            $table->index(['staffing_request_id', 'total_score']);
            $table->index(['worker_profile_id', 'total_score']);
        });

        Schema::create('matching_score_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('matching_run_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('staffing_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('worker_profile_id')->constrained()->cascadeOnDelete();
            $table->decimal('total_score', 5, 2);
            $table->decimal('skills_score', 5, 2);
            $table->decimal('experience_score', 5, 2);
            $table->decimal('availability_score', 5, 2);
            $table->decimal('location_score', 5, 2);
            $table->decimal('documents_score', 5, 2);
            $table->decimal('rating_score', 5, 2);
            $table->json('explanation');
            $table->string('trigger', 60);
            $table->timestamp('calculated_at');

            $table->index(['staffing_request_id', 'calculated_at'], 'msh_request_idx');
            $table->index(['worker_profile_id', 'calculated_at'], 'msh_worker_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('matching_score_histories');
        Schema::dropIfExists('matching_scores');
        Schema::dropIfExists('matching_runs');
    }
};
