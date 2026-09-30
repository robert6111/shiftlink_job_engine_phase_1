<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Payout evidence.
 *
 * The earning status could already say "paid", but nothing recorded how, when
 * or against which provider reference, so a payment could not be reconciled or
 * proven afterwards. A worker also had nowhere to record the wallet they are
 * paid on.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('worker_profiles', function (Blueprint $table) {
            // The wallet a worker is paid on. Separate from the sign-in phone
            // number, because the two are often not the same person's handset.
            $table->string('payout_wallet', 20)->nullable()->after('longitude');
            $table->string('payout_msisdn', 20)->nullable()->after('payout_wallet');
            $table->string('payout_account_name', 120)->nullable()->after('payout_msisdn');
        });

        Schema::table('earning_records', function (Blueprint $table) {
            // Stable per earning, so a retry can never pay the same shift twice.
            $table->string('payout_idempotency_key', 64)->nullable()->unique();
            $table->string('payout_gateway', 40)->nullable();
            $table->string('payout_wallet', 20)->nullable();
            $table->string('payout_reference', 120)->nullable()->index();
            $table->timestamp('payout_instructed_at')->nullable();
            $table->timestamp('payout_settled_at')->nullable();
            $table->string('payout_failure_reason', 500)->nullable();
            $table->unsignedSmallInteger('payout_attempts')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('earning_records', function (Blueprint $table) {
            $table->dropUnique(['payout_idempotency_key']);
            $table->dropIndex(['payout_reference']);
            $table->dropColumn([
                'payout_idempotency_key', 'payout_gateway', 'payout_wallet',
                'payout_reference', 'payout_instructed_at', 'payout_settled_at',
                'payout_failure_reason', 'payout_attempts',
            ]);
        });

        Schema::table('worker_profiles', function (Blueprint $table) {
            $table->dropColumn(['payout_wallet', 'payout_msisdn', 'payout_account_name']);
        });
    }
};
