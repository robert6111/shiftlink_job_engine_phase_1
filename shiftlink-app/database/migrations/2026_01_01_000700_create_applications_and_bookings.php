<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staffing_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('worker_profile_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('applied')->index();
            // Snapshot of the match score at the moment the worker applied.
            $table->decimal('match_score', 5, 2)->nullable();
            $table->string('cover_note', 1000)->nullable();
            $table->timestamp('applied_at');
            $table->timestamp('status_changed_at')->nullable();
            $table->foreignId('status_changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status_reason', 500)->nullable();
            $table->timestamps();

            $table->unique(['staffing_request_id', 'worker_profile_id'], 'app_pair_unique');
            $table->index(['staffing_request_id', 'status']);
            $table->index(['worker_profile_id', 'status']);
        });

        Schema::create('shortlists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staffing_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('worker_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('added_by')->constrained('users');
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            $table->unique(['staffing_request_id', 'worker_profile_id'], 'shortlist_pair_unique');
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('staffing_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('worker_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('application_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 30)->default('confirmed')->index();
            // Pay terms are frozen onto the booking so later edits to the
            // request cannot silently change what a booked worker was promised.
            $table->unsignedInteger('pay_amount');
            $table->string('pay_basis', 12);
            $table->dateTime('scheduled_start');
            $table->dateTime('scheduled_end');
            $table->text('instructions')->nullable();
            $table->foreignId('confirmed_by')->constrained('users');
            $table->timestamp('confirmed_at');
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancel_reason', 500)->nullable();
            $table->timestamps();

            $table->unique(['staffing_request_id', 'worker_profile_id'], 'booking_pair_unique');
            $table->index(['employer_id', 'status']);
            $table->index(['worker_profile_id', 'status']);
            $table->index(['scheduled_start', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('shortlists');
        Schema::dropIfExists('applications');
    }
};
