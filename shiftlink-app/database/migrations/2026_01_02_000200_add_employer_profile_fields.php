<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additional company fields shown on the approved Company Registration and
 * Company Profile screens, plus the private business documents an
 * administrator reviews during employer approval.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employers', function (Blueprint $table) {
            $table->string('trading_name')->nullable()->after('name');
            $table->string('company_size', 40)->nullable()->after('tin');
            $table->unsignedSmallInteger('established_year')->nullable()->after('company_size');
            $table->boolean('flexible_work_only_confirmed')->default(false)->after('about');
        });

        Schema::create('employer_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users');
            // business_registration | tin_certificate | contact_person_id | other
            $table->string('type', 40)->index();
            $table->string('title')->nullable();
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedInteger('size_bytes');
            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_notes', 1000)->nullable();
            $table->timestamps();

            $table->index(['employer_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employer_documents');

        Schema::table('employers', function (Blueprint $table) {
            $table->dropColumn(['trading_name', 'company_size', 'established_year', 'flexible_work_only_confirmed']);
        });
    }
};
