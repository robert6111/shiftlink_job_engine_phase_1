<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('worker_availabilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('worker_profile_id')->constrained()->cascadeOnDelete();
            // "recurring" uses day_of_week; "date" uses available_on.
            $table->string('kind', 12);
            $table->unsignedTinyInteger('day_of_week')->nullable();
            $table->date('available_on')->nullable();
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('is_available')->default(true);
            $table->timestamps();

            $table->index(['worker_profile_id', 'kind']);
            $table->index(['worker_profile_id', 'available_on']);
            $table->index(['worker_profile_id', 'day_of_week']);
        });

        Schema::create('worker_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('worker_profile_id')->constrained()->cascadeOnDelete();
            $table->string('type', 32)->index();
            $table->string('title')->nullable();
            // Private storage path with a randomised filename. Never public.
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedInteger('size_bytes');
            // Encrypted at rest; never exposed to employers.
            $table->text('reference_number')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->date('expires_on')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_notes', 1000)->nullable();
            $table->timestamps();

            $table->index(['worker_profile_id', 'status']);
        });

        Schema::create('verification_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('destination', 190)->index();
            $table->string('channel', 12);
            $table->string('purpose', 32);
            $table->string('code_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();

            $table->index(['destination', 'purpose']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verification_codes');
        Schema::dropIfExists('worker_documents');
        Schema::dropIfExists('worker_availabilities');
    }
};
