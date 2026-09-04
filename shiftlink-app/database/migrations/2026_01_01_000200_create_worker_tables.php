<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('worker_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('headline')->nullable();
            $table->text('bio')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('gender', 20)->nullable();
            $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
            $table->string('area')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedSmallInteger('max_travel_km')->default(15);
            $table->unsignedSmallInteger('total_experience_months')->default(0);
            $table->string('verification_status', 20)->default('unverified')->index();
            $table->timestamp('verification_submitted_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('verification_notes', 1000)->nullable();
            $table->timestamp('profile_completed_at')->nullable();
            $table->decimal('rating_average', 3, 2)->nullable();
            $table->unsignedInteger('rating_count')->default(0);
            $table->unsignedInteger('shifts_completed')->default(0);
            $table->timestamps();

            $table->index(['verification_status', 'location_id']);
        });

        Schema::create('worker_skill', function (Blueprint $table) {
            $table->id();
            $table->foreignId('worker_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('years_experience')->default(0);
            $table->string('proficiency', 20)->default('intermediate');
            $table->timestamps();

            $table->unique(['worker_profile_id', 'skill_id']);
        });

        Schema::create('worker_experiences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('worker_profile_id')->constrained()->cascadeOnDelete();
            $table->string('role_title');
            $table->string('organisation')->nullable();
            $table->foreignId('work_category_id')->nullable()->constrained()->nullOnDelete();
            $table->date('started_on');
            $table->date('ended_on')->nullable();
            $table->boolean('is_current')->default(false);
            $table->string('summary', 1000)->nullable();
            $table->timestamps();

            $table->index(['worker_profile_id', 'started_on']);
        });

        Schema::create('worker_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('worker_profile_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('minimum_hourly_rate')->nullable();
            $table->boolean('accepts_night_shifts')->default(false);
            $table->boolean('accepts_weekends')->default(true);
            $table->unsignedSmallInteger('notice_hours')->default(12);
            $table->timestamps();
        });

        Schema::create('worker_preferred_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('worker_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('work_category_id')->constrained()->cascadeOnDelete();
            $table->unique(['worker_profile_id', 'work_category_id'], 'wpc_unique');
        });

        Schema::create('worker_preferred_work_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('worker_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('work_type_id')->constrained()->cascadeOnDelete();
            $table->unique(['worker_profile_id', 'work_type_id'], 'wpwt_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('worker_preferred_work_types');
        Schema::dropIfExists('worker_preferred_categories');
        Schema::dropIfExists('worker_preferences');
        Schema::dropIfExists('worker_experiences');
        Schema::dropIfExists('worker_skill');
        Schema::dropIfExists('worker_profiles');
    }
};
