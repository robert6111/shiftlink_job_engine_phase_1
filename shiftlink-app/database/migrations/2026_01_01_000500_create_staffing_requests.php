<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staffing_requests', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('employer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employer_branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->constrained('users');
            $table->string('title');
            $table->foreignId('work_category_id')->constrained();
            // Only the six approved flexible work types exist in work_types.
            $table->foreignId('work_type_id')->constrained();
            $table->text('description');
            $table->foreignId('location_id')->constrained();
            $table->string('area')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->date('work_date');
            $table->time('start_time');
            $table->time('end_time');
            // End time may fall on the following day for night shifts.
            $table->boolean('ends_next_day')->default(false);
            $table->unsignedSmallInteger('headcount');
            $table->unsignedSmallInteger('positions_filled')->default(0);
            $table->unsignedSmallInteger('min_experience_months')->default(0);
            // Pay is never stored without its basis.
            $table->unsignedInteger('pay_amount');
            $table->string('pay_basis', 12);
            $table->text('instructions')->nullable();
            $table->string('status', 40)->default('draft')->index();
            $table->string('moderation_status', 20)->default('pending')->index();
            $table->foreignId('moderated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('moderated_at')->nullable();
            $table->string('moderation_notes', 1000)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason', 500)->nullable();
            $table->timestamps();

            $table->index(['status', 'moderation_status', 'work_date']);
            $table->index(['employer_id', 'status']);
            $table->index(['location_id', 'work_date']);
            $table->index(['work_category_id', 'work_type_id']);
        });

        Schema::create('staffing_request_skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staffing_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_required')->default(true);
            $table->unique(['staffing_request_id', 'skill_id'], 'srs_unique');
        });

        Schema::create('staffing_request_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staffing_request_id')->constrained()->cascadeOnDelete();
            // "document" requirements name a worker document type; "other" is free text.
            $table->string('kind', 20)->default('document');
            $table->string('document_type', 32)->nullable();
            $table->string('description', 500);
            $table->boolean('is_mandatory')->default(true);
            $table->timestamps();

            $table->index('staffing_request_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staffing_request_requirements');
        Schema::dropIfExists('staffing_request_skills');
        Schema::dropIfExists('staffing_requests');
    }
};
