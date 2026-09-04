<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('worker_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employer_id')->constrained()->cascadeOnDelete();
            $table->string('status', 30)->default('scheduled')->index();
            $table->dateTime('planned_start');
            $table->dateTime('planned_end');
            $table->dateTime('checked_in_at')->nullable();
            $table->dateTime('checked_out_at')->nullable();
            $table->string('check_in_note', 500)->nullable();
            $table->string('check_out_note', 500)->nullable();
            $table->unsignedSmallInteger('break_minutes')->default(0);
            // Recorded from the worker clock; approved is what the employer signed off.
            $table->decimal('recorded_hours', 6, 2)->nullable();
            $table->decimal('approved_hours', 6, 2)->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('approval_notes', 1000)->nullable();
            $table->timestamps();

            $table->index(['employer_id', 'status']);
            $table->index(['worker_profile_id', 'status']);
        });

        Schema::create('attendance_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_record_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requested_by')->constrained('users');
            // correction_request | approval | adjustment
            $table->string('kind', 30);
            $table->string('reason', 1000);
            $table->json('previous_values')->nullable();
            $table->json('proposed_values')->nullable();
            $table->string('status', 20)->default('open');
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['attendance_record_id', 'status']);
        });

        Schema::create('earning_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('worker_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('attendance_record_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('pay_amount');
            $table->string('pay_basis', 12);
            $table->decimal('approved_hours', 6, 2)->nullable();
            // Tracked earning only. Phase 1 applies no tax, deduction or bonus.
            $table->unsignedInteger('gross_amount');
            $table->string('status', 20)->default('approved')->index();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->unique('booking_id', 'earning_booking_unique');
            $table->index(['worker_profile_id', 'status']);
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('employer_id')->constrained()->cascadeOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->unsignedBigInteger('total_amount')->default(0);
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('issued_at')->nullable();
            $table->date('due_on')->nullable();
            $table->timestamp('settled_at')->nullable();
            $table->string('notes', 1000)->nullable();
            $table->timestamps();

            $table->index(['employer_id', 'status']);
        });

        Schema::create('employer_cost_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staffing_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('attendance_record_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('pay_amount');
            $table->string('pay_basis', 12);
            $table->decimal('approved_hours', 6, 2)->nullable();
            $table->unsignedInteger('amount');
            $table->string('status', 20)->default('approved')->index();
            $table->timestamps();

            $table->unique('booking_id', 'cost_booking_unique');
            $table->index(['employer_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employer_cost_records');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('earning_records');
        Schema::dropIfExists('attendance_adjustments');
        Schema::dropIfExists('attendance_records');
    }
};
